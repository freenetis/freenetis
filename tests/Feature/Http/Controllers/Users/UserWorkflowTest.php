<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Users;

use App\Domain\Auth\Actions\EndSessions;
use App\Domain\Users\Queries\WhatHoldsUsers;
use App\Models\Account;
use App\Models\Activity;
use App\Models\Comment;
use App\Models\CommentsThread;
use App\Models\Contact;
use App\Models\Country;
use App\Models\Device;
use App\Models\DeviceAdmin;
use App\Models\DeviceEngineer;
use App\Models\Enums\UserKind;
use App\Models\EnumType;
use App\Models\EnumTypeName;
use App\Models\Member;
use App\Models\PrivateUsersContact;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UsersKey;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use App\Support\Tenancy\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use ReflectionClassConstant;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** A user of a member: their page, passwords, contacts, SSH keys and archive, legacy `users/*` and `contacts/*`. */
class UserWorkflowTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    private const string PASSWORD = 'Nove-Heslo-2026';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'cs');
        app(Settings::class)->set(Module::Networks->setting(), true);
        app(Settings::class)->set(Module::Email->setting(), true);
        app(Settings::class)->set('security_password_length', 8);

        DB::statement("select setval('enum_type_names_id_seq', 1000), setval('enum_types_id_seq', 1000)");
        $kinds = EnumTypeName::query()->find(EnumTypeName::CONTACT_TYPES) ?? EnumTypeName::query()->forceCreate(['id' => EnumTypeName::CONTACT_TYPES, 'type_name' => 'Contact type']);
        foreach ([Contact::ICQ => 'ICQ', Contact::EMAIL => 'E-mail', Contact::PHONE => 'Phone'] as $id => $value) {
            EnumType::query()->find($id) ?? EnumType::query()->forceCreate(['id' => $id, 'type_id' => $kinds->id, 'value' => $value]);
        }
    }

    public function test_the_page_tells_the_user_and_the_parts_the_reader_may_open(): void
    {
        $member = Member::factory()->createOne(['name' => 'Novákovi']);
        $main = User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);
        $main->contacts()->attach(Contact::factory()->createOne(['type' => Contact::PHONE, 'value' => '777111222']));
        $user = $this->subject(['member_id' => $member->id, 'comment' => 'Volat večer', 'login' => 'novakova']);
        $user->assignRole(Role::findOrCreate('Člen'));

        $all = $this->asReader('users.view', 'users.comment.view', 'members.view', 'logs.view', 'devices.admin.view', 'aro_groups.aro_group.view', 'users.edit')
            ->getJson("/app/v1/users/{$user->id}")->assertOk()
            ->assertJsonPath('data.login', 'novakova')
            ->assertJsonPath('data.comment', 'Volat večer')
            ->assertJsonPath('data.roles', ['Člen'])
            ->assertJsonPath('data.member.phone.value', '777111222')
            ->assertJsonPath('data.member.may_open', true)
            ->assertJsonPath('data.actions', ['edit'])
            ->assertJsonPath('data.sections', [
                'contacts' => true, 'private_contacts' => false, 'ssh_keys' => true, 'comments' => true, 'devices' => true, 'activities' => true, 'application_password' => false,
            ]);
        ContractSchema::assertMatches('app/user', (string) $all->getContent());
        $this->assertStringNotContainsString((string) $user->application_password, (string) $all->getContent());

        $bare = $this->asReader('users.view')->getJson("/app/v1/users/{$user->id}")->assertOk()
            ->assertJsonMissingPath('data.comment')->assertJsonPath('data.roles', ['Člen'])
            ->assertJsonPath('data.member.may_open', false)->assertJsonPath('data.actions', []);
        ContractSchema::assertMatches('app/user', (string) $bare->getContent());

        $this->asReader('members.view')->getJson("/app/v1/users/{$user->id}")->assertForbidden();
    }

    /** Whose member is of an organization the reader does not read is told by the name and the login only. */
    public function test_a_guest_shows_only_who_they_are(): void
    {
        $guest = app(Tenancy::class)->within(Tenant::factory()->createOne(['slug' => 'firma']), fn (): User => $this->subject(['comment' => 'Tajné']));
        $this->grant($guest, 'members.view');

        $answer = $this->asReader('users.view', 'users.comment.view', 'users.edit')->getJson("/app/v1/users/{$guest->id}")->assertOk()
            ->assertJsonPath('data.guest', true)->assertJsonPath('data.member', null)
            ->assertJsonMissingPath('data.birthday')->assertJsonMissingPath('data.comment')
            ->assertJsonPath('data.actions', []);
        ContractSchema::assertMatches('app/user', (string) $answer->getContent());

        $this->getJson("/app/v1/users/{$guest->id}/contacts")->assertForbidden();
        $stranger = app(Tenancy::class)->within(Tenant::query()->where('slug', 'firma')->firstOrFail(), fn (): User => $this->subject());
        $this->getJson("/app/v1/users/{$stranger->id}")->assertNotFound();
    }

    public function test_a_user_is_added_to_a_member_with_a_role_and_a_password(): void
    {
        $member = Member::factory()->createOne();
        $role = Role::findOrCreate('Člen');
        app(Settings::class)->set('member_role_id', $role->id);
        $reader = $this->asReader('users.new', 'users.login.new', 'users.comment.new');
        $form = $reader->getJson("/app/v1/members/{$member->id}/users/create")->assertOk();
        ContractSchema::assertMatches('app/form', (string) $form->getContent());

        $values = ['name' => 'Jana', 'surname' => 'Nová', 'birthday' => '1990-05-04', 'login' => 'novajana', 'comment' => 'Dcera',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD];
        $this->postJson("/app/v1/members/{$member->id}/users", ['password' => 'kratke'] + $values)->assertJsonValidationErrors('password');
        $id = $this->number($this->postJson("/app/v1/members/{$member->id}/users", $values)->assertCreated()
            ->assertJsonMissingPath('meta.warnings')->assertJsonMissingPath('meta.one_time_password'));

        $added = User::query()->findOrFail($id);
        $this->assertSame([$member->id, UserKind::Other, 'novajana', 'Dcera'], [$added->member_id, $added->type, $added->login, $added->comment]);
        $this->assertTrue(Hash::check(self::PASSWORD, (string) $added->password));
        $this->assertTrue($added->hasRole($role));
        $this->assertNotEmpty($added->application_password);

        $this->postJson("/app/v1/members/{$member->id}/users", $values)->assertJsonValidationErrors('login');
    }

    /** Without the right to a login the old version adds a user who never signs in. */
    public function test_a_user_added_without_the_right_to_a_login_has_none(): void
    {
        $member = Member::factory()->createOne();
        $answer = $this->asReader('users.new')->postJson("/app/v1/members/{$member->id}/users", [
            'name' => 'Jana', 'surname' => 'Nová', 'birthday' => '1990-05-04', 'login' => 'nikdo', 'generate_password' => true,
        ])->assertCreated()->assertHeader('Cache-Control', 'no-store, private');

        $added = User::query()->findOrFail($this->number($answer));
        $this->assertNull($added->login);
        $this->assertTrue(Hash::check($this->text($answer, 'meta.one_time_password'), (string) $added->password));
        $this->assertTrue((bool) $added->password_is_onetime);
        $this->assertNotEmpty($answer->json('meta.warnings'), 'No role for new members is set.');

        $this->asReader('users.view')->postJson("/app/v1/members/{$member->id}/users", [])->assertForbidden();
    }

    public function test_a_user_is_edited_only_in_what_the_reader_may(): void
    {
        $user = $this->subject(['login' => 'puvodni', 'comment' => 'Původní']);
        $target = Member::factory()->createOne();
        $values = ['name' => 'Eva', 'surname' => 'Nová', 'birthday' => '1980-01-02', 'login' => 'novaeva', 'comment' => 'Nový', 'member_id' => $target->id];

        $this->saved($this->asReader('users.edit'), "users/{$user->id}", $values)->assertOk();
        $user->refresh();
        $this->assertSame(['Eva', 'puvodni', 'Původní'], [$user->name, $user->login, $user->comment]);
        $this->assertNotSame($target->id, $user->member_id);

        $this->saved($this->asReader('users.edit', 'users.login.edit', 'users.comment.edit', 'users.member.edit'), "users/{$user->id}", $values)->assertOk();
        $user->refresh();
        $this->assertSame(['novaeva', 'Nový', $target->id], [$user->login, $user->comment, $user->member_id]);

        $this->asReader('users.view')->putJson("/app/v1/users/{$user->id}", $values)->assertForbidden();
    }

    /** A date is a day, whatever the time zone of the application is. */
    public function test_the_edit_opens_with_the_day_of_birth(): void
    {
        config(['app.timezone' => 'Europe/Prague']);
        date_default_timezone_set('Europe/Prague');
        $user = $this->subject(['birthday' => '1959-06-14']);

        $this->asReader('users.edit')->getJson("/app/v1/users/{$user->id}/edit")
            ->assertOk()->assertJsonPath('data.birthday', '1959-06-14');
    }

    /** What they made elsewhere would go with them, and who deletes them does not see it. */
    public function test_records_in_another_tenant_keep_the_user(): void
    {
        $user = $this->subject();
        $firm = Tenant::factory()->createOne(['slug' => 'firma']);
        $comment = app(Tenancy::class)->within($firm, static fn (): Comment => Comment::factory()->createOne([
            'user_id' => $user->id, 'comments_thread_id' => CommentsThread::factory()->createOne(['type' => 'job'])->id,
        ]));
        $reader = $this->userWith('users.view', 'users.delete', 'users.view_archived', 'users.restore', 'users.delete_permanently');
        $this->actingAs($reader);

        $this->deleteJson("/app/v1/users/{$user->id}")->assertOk();
        $this->deleteJson("/app/v1/users/{$user->id}/permanently")->assertConflict()
            ->assertJsonPath('message', 'Uživatele nejde trvale smazat, odkazuje na něj: záznamy v jiné organizaci.');
        $this->assertTrue(app(Tenancy::class)->within($firm, static fn (): bool => Comment::query()->whereKey($comment->id)->exists()));

        $working = $this->subject();
        app(Tenancy::class)->within($firm, static fn () => Device::factory()->createOne(['user_id' => $working->id]));
        $this->deleteJson("/app/v1/users/{$working->id}")->assertConflict();
    }

    /** Whatever the database would delete with a user is named as holding them, or said here to be only theirs. */
    public function test_every_record_deleted_with_a_user_is_known(): void
    {
        $theirs = ['login_logs', 'private_users_contacts', 'table_column_choices', 'table_view_defaults', 'table_views', 'user_dashboards', 'user_favourite_pages', 'users_contacts', 'users_keys'];
        $known = [];
        /** @var array<string, list<string>> $held */
        $held = new ReflectionClassConstant(WhatHoldsUsers::class, 'HELD')->getValue();

        foreach ($held as $table => $columns) {
            array_push($known, ...array_map(static fn (string $column): string => "{$table}.{$column}", $columns));
        }

        $deleted = collect(DB::select(<<<'SQL'
            SELECT keys.conrelid::regclass::text || '.' || columns.attname AS name, keys.conrelid::regclass::text AS "table"
            FROM pg_constraint keys JOIN pg_attribute columns ON columns.attrelid = keys.conrelid AND columns.attnum = keys.conkey[1]
            WHERE keys.contype = 'f' AND keys.confrelid = 'users'::regclass AND keys.confdeltype <> 'n'
            SQL))->whereNotIn('table', $theirs)->pluck('name');

        $this->assertNotEmpty($deleted);
        $this->assertSame([], $deleted->diff($known)->values()->all());
    }

    /** An administrator of the installation is of no tenant, and what they have is of one. */
    public function test_a_user_of_no_member_changes_their_own_contacts_and_keys(): void
    {
        $user = $this->grant($this->subject(['member_id' => null]), 'users.view');
        $contact = Contact::factory()->createOne(['type' => Contact::PHONE, 'value' => '777000111']);
        $user->contacts()->attach($contact);
        $key = UsersKey::factory()->createOne(['user_id' => $user->id]);
        $uri = "/app/v1/users/{$user->id}";

        $this->asReader('users.view', 'users.additional_contacts.edit', 'users.additional_contacts.delete', 'users.keys.edit');
        $this->getJson("{$uri}/contacts/{$contact->id}/edit")->assertForbidden();
        $this->deleteJson("{$uri}/contacts/{$contact->id}")->assertForbidden();
        $this->getJson("{$uri}/ssh-keys/{$key->id}/edit")->assertForbidden();

        $this->actingAs($user);
        $this->getJson("{$uri}/contacts/{$contact->id}/edit")->assertOk();
        $this->getJson("{$uri}/ssh-keys/{$key->id}/edit")->assertOk();
        $this->deleteJson("{$uri}/ssh-keys/{$key->id}")->assertOk();
    }

    public function test_an_address_confirmed_by_somebody_archived_is_not_confirmed_for_another(): void
    {
        $contact = Contact::factory()->createOne(['type' => Contact::EMAIL, 'value' => 'jana@example.cz', 'verify' => true]);
        $archived = $this->subject();
        $archived->contacts()->attach($contact);
        $archived->delete();
        $user = $this->subject();

        $this->asReader('users.additional_contacts.new')
            ->postJson("/app/v1/users/{$user->id}/contacts", ['type' => Contact::EMAIL, 'email' => 'jana@example.cz'])->assertCreated();
        $this->assertFalse($user->contacts()->sole()->verify);
    }

    public function test_a_password_keeps_its_spaces(): void
    {
        $user = $this->grant($this->subject(['password' => Hash::make(' stare heslo ')]), 'users.password.edit.own', 'users.application_password.edit.own');
        $this->actingAs($user);

        $this->putJson("/app/v1/users/{$user->id}/application-password", ['application_password' => ' ab cd ', 'application_password_confirmation' => ' ab cd '])->assertOk();
        $this->assertSame(' ab cd ', $user->refresh()->application_password);
        $this->putJson("/app/v1/users/{$user->id}/password", ['old_password' => ' stare heslo ', 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])->assertOk();
    }

    public function test_the_private_phone_book_is_read_by_who_may(): void
    {
        $user = $this->subject();
        $this->asReader('users.view', 'private_phone_contacts.contacts.view')
            ->getJson("/app/v1/users/{$user->id}")->assertOk()->assertJsonPath('data.sections.private_contacts', false);

        $number = Contact::factory()->createOne(['type' => Contact::PHONE, 'value' => '777000222']);
        PrivateUsersContact::factory()->createOne(['user_id' => $user->id, 'contact_id' => $number->id, 'description' => 'Soused']);
        $this->getJson("/app/v1/users/{$user->id}")->assertJsonPath('data.sections.private_contacts', true);
        $listed = $this->getJson("/app/v1/users/{$user->id}/private-contacts")->assertOk()
            ->assertJsonPath('data.0.description', 'Soused')->assertJsonPath('data.0.value', '777000222');
        $this->getJson("/app/v1/users/{$user->id}/private-contacts?filter[search]=sous")->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/app/v1/users/{$user->id}/private-contacts?filter[search]=nikdo")->assertOk()->assertJsonCount(0, 'data');
        ContractSchema::assertMatches('app/userPrivateContacts', $listed->getContent());

        $this->asReader('users.view')->getJson("/app/v1/users/{$user->id}/private-contacts")->assertForbidden();
    }

    /** Who added and who removed a key is what the history of it is for. */
    public function test_the_history_keeps_a_deleted_key(): void
    {
        $user = $this->subject();
        $this->asReader('users.view', 'logs.view', 'users.keys.new', 'users.keys.edit', 'users.keys.delete');
        $id = $this->number($this->postJson("/app/v1/users/{$user->id}/ssh-keys", ['key' => 'ssh-ed25519 AAAA jana@pc'])->assertCreated());
        $told = fn (): int => count((array) $this->getJson("/app/v1/users/{$user->id}/activities")->assertOk()->json('data'));
        $this->saved($this, "users/{$user->id}/ssh-keys/{$id}", ['key' => 'ssh-ed25519 BBBB jana@pc'])->assertOk();
        $before = $told();
        $this->deleteJson("/app/v1/users/{$user->id}/ssh-keys/{$id}")->assertOk();
        UsersKey::factory()->createOne(['user_id' => $this->subject()->id])->delete();

        $this->assertSame($before + 1, $told());
    }

    /** A user goes only to a member the reader reads. */
    public function test_a_user_is_not_moved_to_a_member_of_another_tenant(): void
    {
        $user = $this->subject();
        $foreign = app(Tenancy::class)->within(Tenant::factory()->createOne(['slug' => 'firma']), static fn (): Member => Member::factory()->createOne());

        $this->saved($this->asReader('users.edit', 'users.member.edit'), "users/{$user->id}", [
            'name' => 'Eva', 'surname' => 'Nová', 'birthday' => '1980-01-02', 'member_id' => $foreign->id,
        ])->assertJsonValidationErrors('member_id');
    }

    public function test_members_to_move_a_user_to_are_searched_by_who_moves_users(): void
    {
        $member = Member::factory()->createOne(['name' => 'Hledaní']);
        Member::factory()->createOne(['name' => 'Jiní']);

        $this->asReader('users.edit', 'users.member.edit')->getJson('/app/v1/members/options?search=hledan')->assertOk()
            ->assertJsonCount(1)->assertJsonPath('0.value', $member->id)->assertJsonPath('0.label', "Hledaní ({$member->id})");
        $this->asReader('users.edit')->getJson('/app/v1/members/options')->assertForbidden();
    }

    /** One's own password asks for the old one and leaves the session it was changed in. */
    public function test_ones_own_password_is_changed_with_the_old_one(): void
    {
        Config::set('session.driver', 'database');
        $user = $this->grant($this->subject(['password' => Hash::make('stare-heslo')]), 'users.password.edit.own');
        $this->signedIn($user, 'jinde');
        $this->actingAs($user);
        $new = ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD];

        $this->getJson("/app/v1/users/{$user->id}/password/edit")->assertOk()->assertJsonPath('meta.groups.0.fields.0.name', 'old_password');
        $this->putJson("/app/v1/users/{$user->id}/password", ['old_password' => 'spatne'] + $new)->assertJsonValidationErrors('old_password');
        $this->putJson("/app/v1/users/{$user->id}/password", ['old_password' => 'stare-heslo'] + $new)->assertOk()->assertJsonMissingPath('meta.one_time_password');

        $this->assertTrue(Hash::check(self::PASSWORD, (string) $user->refresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'jinde']);
    }

    public function test_the_session_the_password_is_changed_in_goes_on(): void
    {
        Config::set('session.driver', 'database');
        [$user, $other] = [$this->subject(), $this->subject()];
        $this->signedIn($user, 'tady');
        $this->signedIn($user, 'jinde');
        $this->signedIn($other, 'cizi');

        app(EndSessions::class)->handle($user, 'tady');

        $this->assertEqualsCanonicalizing(['tady', 'cizi'], DB::table('sessions')->pluck('id')->all());
    }

    public function test_the_old_password_is_not_guessed(): void
    {
        $user = $this->grant($this->subject(['password' => Hash::make('stare-heslo')]), 'users.password.edit.own');
        $this->actingAs($user);
        $new = ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->putJson("/app/v1/users/{$user->id}/password", ['old_password' => 'spatne'] + $new)->assertUnprocessable();
        }

        $this->putJson("/app/v1/users/{$user->id}/password", ['old_password' => 'stare-heslo'] + $new)->assertUnprocessable()
            ->assertJsonPath('errors.old_password.0', 'Příliš mnoho pokusů. Zkuste to znovu za 5 min.');
        $this->assertTrue(Hash::check('stare-heslo', (string) $user->refresh()->password));
    }

    public function test_the_password_of_somebody_else_is_generated_for_one_use(): void
    {
        Config::set('session.driver', 'database');
        $user = $this->subject();
        $this->signedIn($user, 'prihlaseny');

        $answer = $this->asReader('users.password.edit')->putJson("/app/v1/users/{$user->id}/password", ['generate_password' => true])->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
        $user->refresh();
        $this->assertTrue(Hash::check($this->text($answer, 'meta.one_time_password'), (string) $user->password));
        $this->assertTrue((bool) $user->password_is_onetime);
        $this->assertDatabaseMissing('sessions', ['id' => 'prihlaseny']);

        $administrator = $this->grant($this->subject(), 'aro_groups.aro_group.edit');
        $this->putJson("/app/v1/users/{$administrator->id}/password", ['generate_password' => true])->assertForbidden();
    }

    public function test_the_application_password_is_told_only_where_asked_for(): void
    {
        $user = $this->subject(['application_password' => 'radius1']);

        $shown = $this->asReader('users.application_password.view')->getJson("/app/v1/users/{$user->id}/application-password")->assertOk()
            ->assertJsonPath('data.application_password', 'radius1')->assertHeader('Cache-Control', 'no-store, private');
        ContractSchema::assertMatches('app/userApplicationPassword', (string) $shown->getContent());
        $this->asReader('users.view')->getJson("/app/v1/users/{$user->id}/application-password")->assertForbidden();

        $this->asReader('users.application_password.edit');
        $form = $this->getJson("/app/v1/users/{$user->id}/application-password/edit")->assertOk();
        $this->assertStringNotContainsString('radius1', (string) $form->getContent());
        $this->putJson("/app/v1/users/{$user->id}/application-password", ['application_password' => 'nove', 'application_password_confirmation' => 'jine'])
            ->assertJsonValidationErrors('application_password');
        $this->putJson("/app/v1/users/{$user->id}/application-password", ['application_password' => 'nove', 'application_password_confirmation' => 'nove'])->assertOk();
        $this->assertSame('nove', $user->refresh()->application_password);
        $this->assertStringNotContainsString('nove', (string) Activity::query()->latest('id')->firstOrFail()->toJson());
    }

    public function test_contacts_are_added_changed_and_deleted(): void
    {
        $country = Country::query()->where('country_code', '420')->first() ?? Country::factory()->createOne(['country_iso' => 'CZ', 'country_code' => '420']);
        $user = $this->subject();
        $this->asReader('users.view', 'users.additional_contacts.new', 'users.additional_contacts.edit', 'users.additional_contacts.delete');
        $form = $this->getJson("/app/v1/users/{$user->id}/contacts/create")->assertOk();
        ContractSchema::assertMatches('app/form', (string) $form->getContent());

        $phone = $this->number($this->postJson("/app/v1/users/{$user->id}/contacts", ['type' => Contact::PHONE, 'phone_country_id' => $country->id, 'phone' => '777 111 222', 'comment' => 'Práce'])
            ->assertCreated());
        $email = $this->number($this->postJson("/app/v1/users/{$user->id}/contacts", ['type' => Contact::EMAIL, 'email' => 'jana@example.cz', 'mail_redirection' => true])
            ->assertCreated());
        $this->postJson("/app/v1/users/{$user->id}/contacts", ['type' => Contact::ICQ, 'value' => '123456'])->assertCreated();
        $this->postJson("/app/v1/users/{$user->id}/contacts", ['type' => Contact::EMAIL, 'email' => 'neni to e-mail'])->assertJsonValidationErrors('email');

        $rows = $this->getJson("/app/v1/users/{$user->id}/contacts")->assertOk()->assertJsonCount(3, 'data');
        ContractSchema::assertMatches('app/userContacts', (string) $rows->getContent());
        $this->assertSame(['create', 'edit', 'verify', 'delete'], array_column((array) $rows->json('meta.actions'), 'name'));

        Contact::query()->findOrFail($email)->update(['verify' => true]);
        $changed = $this->number($this->saved($this, "users/{$user->id}/contacts/{$email}", ['email' => 'nova@example.cz', 'mail_redirection' => true])->assertOk());
        $this->assertNotSame($email, $changed);
        $this->assertDatabaseMissing('contacts', ['id' => $email]);
        $this->assertDatabaseHas('contacts', ['id' => $changed, 'value' => 'nova@example.cz', 'verify' => false]);
        $this->assertDatabaseHas('users_contacts', ['contact_id' => $changed, 'user_id' => $user->id, 'mail_redirection' => true]);

        $this->putJson("/app/v1/users/{$user->id}/contacts/{$changed}/verification")->assertOk();
        $this->assertTrue((bool) Contact::query()->findOrFail($changed)->verify);
        $this->putJson("/app/v1/users/{$user->id}/contacts/{$changed}/verification")->assertForbidden();

        $this->deleteJson("/app/v1/users/{$user->id}/contacts/{$phone}")->assertConflict();
        $second = $this->number($this->postJson("/app/v1/users/{$user->id}/contacts", ['type' => Contact::PHONE, 'phone_country_id' => $country->id, 'phone' => '608111222']));
        $this->deleteJson("/app/v1/users/{$user->id}/contacts/{$phone}")->assertOk();
        $this->assertDatabaseMissing('contacts', ['id' => $phone]);
        $this->assertDatabaseHas('contacts', ['id' => $second]);
    }

    /** The address names whose contact or key it is, so somebody else's is not there. */
    public function test_a_contact_and_a_key_of_somebody_else_are_not_found(): void
    {
        $user = $this->subject();
        $other = $this->subject();
        $other->contacts()->attach($contact = Contact::factory()->createOne(['type' => Contact::PHONE]));
        $key = UsersKey::factory()->createOne(['user_id' => $other->id]);
        $this->asReader('users.additional_contacts.edit', 'users.additional_contacts.delete', 'users.keys.edit', 'users.keys.delete');

        $this->getJson("/app/v1/users/{$user->id}/contacts/{$contact->id}/edit")->assertNotFound();
        $this->deleteJson("/app/v1/users/{$user->id}/contacts/{$contact->id}")->assertNotFound();
        $this->getJson("/app/v1/users/{$user->id}/ssh-keys/{$key->id}/edit")->assertNotFound();
        $this->deleteJson("/app/v1/users/{$user->id}/ssh-keys/{$key->id}")->assertNotFound();
        $this->getJson("/app/v1/users/{$other->id}/ssh-keys/{$key->id}/edit")->assertOk();
    }

    public function test_ssh_keys_are_added_changed_and_deleted_and_a_private_one_is_refused(): void
    {
        $user = $this->subject();
        $this->asReader('users.keys.view', 'users.keys.new', 'users.keys.edit', 'users.keys.delete');

        $this->postJson("/app/v1/users/{$user->id}/ssh-keys", ['key' => "-----BEGIN OPENSSH PRIVATE KEY-----\nabc"])->assertJsonValidationErrors('key');
        $id = $this->number($this->postJson("/app/v1/users/{$user->id}/ssh-keys", ['key' => 'ssh-ed25519 AAAA jana@pc'])->assertCreated());
        $this->saved($this, "users/{$user->id}/ssh-keys/{$id}", ['key' => 'ssh-ed25519 BBBB jana@pc'])->assertOk();

        $rows = $this->getJson("/app/v1/users/{$user->id}/ssh-keys")->assertOk()->assertJsonPath('data.0.key', 'ssh-ed25519 BBBB jana@pc');
        ContractSchema::assertMatches('app/userSshKeys', (string) $rows->getContent());

        $this->deleteJson("/app/v1/users/{$user->id}/ssh-keys/{$id}")->assertOk();
        $this->assertDatabaseMissing('users_keys', ['id' => $id]);
    }

    public function test_devices_and_comments_of_the_user_are_listed(): void
    {
        $user = $this->subject();
        $owner = $this->subject(['name' => 'Karel', 'surname' => 'Majitel']);
        [$administered, $serviced] = [Device::factory()->createOne(['user_id' => $owner->id]), Device::factory()->createOne(['user_id' => $owner->id])];
        DeviceAdmin::factory()->createOne(['device_id' => $administered->id, 'user_id' => $user->id]);
        DeviceEngineer::factory()->createOne(['device_id' => $serviced->id, 'user_id' => $user->id]);
        Comment::factory()->createOne(['user_id' => $user->id, 'text' => 'Neplatí', 'comments_thread_id' => CommentsThread::factory()->createOne(['type' => 'request'])->id]);
        Comment::factory()->createOne();
        $this->asReader('users.view', 'devices.admin.view');

        foreach (['administered-devices' => $administered, 'engineered-devices' => $serviced] as $part => $device) {
            $rows = $this->getJson("/app/v1/users/{$user->id}/{$part}")->assertOk()->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $device->id)->assertJsonPath('data.0.owner_name', 'Majitel Karel');
            ContractSchema::assertMatches('app/userDevices', (string) $rows->getContent());
        }

        $comments = $this->getJson("/app/v1/users/{$user->id}/comments")->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.text', 'Neplatí')->assertJsonPath('data.0.target', 'Požadavek');
        ContractSchema::assertMatches('app/userComments', (string) $comments->getContent());
    }

    public function test_what_a_comment_is_about_is_opened_by_who_may(): void
    {
        $user = $this->subject();
        $member = Member::factory()->createOne();
        $thread = CommentsThread::factory()->createOne(['type' => 'account']);
        Account::factory()->createOne(['member_id' => $member->id, 'comments_thread_id' => $thread->id]);
        Comment::factory()->createOne(['user_id' => $user->id, 'comments_thread_id' => $thread->id]);
        $uri = "/app/v1/users/{$user->id}/comments";

        $this->asReader('users.view');
        $this->getJson($uri)->assertOk()->assertJsonPath('data.0.member_id', null);
        $this->asReader('users.view', 'members.view');
        $this->getJson($uri)->assertOk()->assertJsonPath('data.0.member_id', $member->id);
    }

    public function test_the_history_tells_what_changed_and_conceals_the_passwords(): void
    {
        $user = $this->subject(['name' => 'Jana']);
        $reader = $this->asReader('users.view', 'logs.view', 'users.edit', 'users.password.edit');
        $this->saved($reader, "users/{$user->id}", ['name' => 'Eva', 'surname' => 'Nová', 'birthday' => '1980-01-02'])->assertOk();
        $this->putJson("/app/v1/users/{$user->id}/password", ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])->assertOk();

        $history = $this->getJson("/app/v1/users/{$user->id}/activities")->assertOk();
        ContractSchema::assertMatches('app/userActivities', (string) $history->getContent());
        $this->assertStringContainsString('Eva', (string) $history->getContent());
        $this->assertStringNotContainsString((string) $user->refresh()->password, (string) $history->getContent());
        $this->assertStringNotContainsString(self::PASSWORD, (string) $history->getContent());
    }

    public function test_a_user_is_archived_restored_and_deleted_for_good(): void
    {
        Config::set('session.driver', 'database');
        $user = $this->subject();
        $user->contacts()->attach($contact = Contact::factory()->createOne());
        UsersKey::factory()->createOne(['user_id' => $user->id]);
        $this->signedIn($user, 'prihlaseny');
        $this->asReader('users.view', 'users.delete', 'users.view_archived', 'users.restore', 'users.delete_permanently');

        $this->getJson("/app/v1/users/{$user->id}/archival/create")->assertOk();
        $this->deleteJson("/app/v1/users/{$user->id}", ['deleted_note' => 'Odstěhoval se'])->assertOk();
        $this->assertSoftDeleted($user);
        $this->assertDatabaseMissing('sessions', ['id' => 'prihlaseny']);
        $this->getJson('/app/v1/users?filter[id][eq][0]='.$user->id)->assertJsonCount(0, 'data');
        $archived = $this->getJson('/app/v1/users?filter[archive][is][0]=archived')->assertOk()->assertJsonPath('data.0.archived.note', 'Odstěhoval se')
            ->assertJsonPath('data.0.actions', ['show', 'restore', 'delete']);
        ContractSchema::assertMatches('app/users', (string) $archived->getContent());
        ContractSchema::assertMatches('app/user', (string) $this->getJson("/app/v1/users/{$user->id}")->assertOk()->getContent());

        $this->putJson("/app/v1/users/{$user->id}/restoration")->assertOk();
        $this->assertNotSoftDeleted($user);

        $this->deleteJson("/app/v1/users/{$user->id}")->assertOk();
        $this->deleteJson("/app/v1/users/{$user->id}/permanently")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);
        $this->assertDatabaseMissing('users_keys', ['user_id' => $user->id]);
    }

    /** What the log says of somebody deleted for good is that it happened, not who they were. */
    public function test_a_user_deleted_for_good_leaves_nothing_of_theirs(): void
    {
        $this->asReader('users.view', 'users.edit', 'users.delete', 'users.view_archived', 'users.restore', 'users.delete_permanently', 'users.keys.new', 'users.keys.delete', 'users.additional_contacts.new');
        $user = $this->subject(['surname' => 'Zapomenutá', 'login' => 'zapomenuta']);
        $uri = "/app/v1/users/{$user->id}";
        $key = $this->number($this->postJson("{$uri}/ssh-keys", ['key' => 'ssh-ed25519 AAAA zapomenuta@pc'])->assertCreated());
        $this->deleteJson("{$uri}/ssh-keys/{$key}")->assertOk();
        $this->postJson("{$uri}/ssh-keys", ['key' => 'ssh-ed25519 BBBB zapomenuta@pc'])->assertCreated();
        $this->postJson("{$uri}/contacts", ['type' => Contact::EMAIL, 'email' => 'zapomenuta@example.cz'])->assertCreated();
        $private = Contact::factory()->createOne(['type' => Contact::PHONE, 'value' => '777000333']);
        PrivateUsersContact::factory()->createOne(['user_id' => $user->id, 'contact_id' => $private->id]);
        $shared = Contact::factory()->createOne(['type' => Contact::PHONE, 'value' => '777000444']);
        $user->contacts()->attach($shared);
        $this->subject()->contacts()->attach($shared);

        $this->deleteJson($uri)->assertOk();
        $this->deleteJson("{$uri}/permanently")->assertOk();

        $this->assertSame([$shared->id], Contact::query()->pluck('id')->all());
        $this->assertTrue(Activity::query()->where('subject_type', 'users')->where('subject_id', $user->id)->where('event', 'deleted')->exists());
        $logged = mb_strtolower((string) Activity::query()->get()->toJson(JSON_UNESCAPED_UNICODE));
        foreach (['zapomenut', 'aaaa', 'bbbb', '777000333'] as $theirs) {
            $this->assertStringNotContainsString($theirs, $logged);
        }
    }

    /** In the view of all tenants a role is of none of them, so none is told rather than said to be missing. */
    public function test_a_user_of_no_member_is_not_said_to_have_no_role(): void
    {
        $user = $this->grant($this->subject(['member_id' => null]), 'users.view');
        app(Tenancy::class)->within(Tenant::factory()->createOne(['slug' => 'firma']), fn (): User => $this->grant($user, 'users.view'));

        $this->actingAs($user)->getJson("/app/v1/users/{$user->id}")->assertOk()->assertJsonMissingPath('data.roles');
    }

    public function test_the_history_reads_each_member_once(): void
    {
        [$from, $to] = Member::factory()->count(2)->create()->all();
        $user = $this->subject(['member_id' => $from->id]);
        $reader = $this->userWith('users.view', 'logs.view');
        $this->actingAs($reader);
        $asked = function () use ($user): int {
            app()->forgetScopedInstances();
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson("/app/v1/users/{$user->id}/activities")->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $user->update(['member_id' => $to->id]);
        $one = $asked();
        foreach ([$from, $to, $from, $to] as $member) {
            $user->update(['member_id' => $member->id]);
        }

        $this->assertSame($one, $asked());
    }

    public function test_a_user_with_a_device_or_a_role_elsewhere_or_of_an_archived_member_stays_as_they_are(): void
    {
        $this->asReader('users.view', 'users.delete', 'users.view_archived', 'users.restore');

        $owner = $this->subject();
        Device::factory()->createOne(['user_id' => $owner->id]);
        $this->assertStringContainsString('zařízení', mb_strtolower($this->text($this->deleteJson("/app/v1/users/{$owner->id}")->assertConflict(), 'message')));

        $worker = $this->subject();
        app(Tenancy::class)->within(Tenant::factory()->createOne(['slug' => 'firma']), fn (): User => $this->grant($worker, 'members.view'));
        $this->deleteJson("/app/v1/users/{$worker->id}")->assertForbidden();
        $both = $this->userWith('users.view', 'users.delete', 'users.view_archived', 'users.restore');
        app(Tenancy::class)->within(Tenant::query()->where('slug', 'firma')->sole(), fn (): User => $this->grant($both, 'members.view'));
        $this->actingAs($both)->deleteJson("/app/v1/users/{$worker->id}")->assertConflict();

        $orphan = $this->subject();
        $orphan->delete();
        Member::query()->findOrFail($orphan->member_id)->delete();
        $this->putJson("/app/v1/users/{$orphan->id}/restoration")->assertConflict();
        $this->assertSoftDeleted($orphan);
    }

    /** @param  array<string, mixed>  $attributes */
    private function subject(array $attributes = []): User
    {
        return User::factory()->createOne(['member_id' => Member::factory(), 'type' => UserKind::Other, ...$attributes]);
    }

    private function asReader(string ...$permissions): static
    {
        return $this->actingAs($this->userWith(...$permissions));
    }

    /**
     * Saves with the version the opened form gave.
     *
     * @param  array<string, mixed>  $values
     * @return TestResponse<Response>
     */
    private function saved(self $as, string $record, array $values): TestResponse
    {
        $version = $as->getJson("/app/v1/{$record}/edit")->assertOk()->json('meta.version');

        return $as->putJson("/app/v1/{$record}", $values, ['If-Match' => '"'.(is_string($version) ? $version : '').'"']);
    }

    /** @param  TestResponse<Response>  $answer */
    private function number(TestResponse $answer, string $key = 'data.id'): int
    {
        $value = $answer->json($key);
        $this->assertIsInt($value);

        return $value;
    }

    /** @param  TestResponse<Response>  $answer */
    private function text(TestResponse $answer, string $key): string
    {
        $value = $answer->json($key);
        $this->assertIsString($value);

        return $value;
    }

    private function signedIn(User $user, string $id): void
    {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);
    }
}
