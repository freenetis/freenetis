<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Models\Contact;
use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UsersKey;
use App\Policies\UserPolicy;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use App\Support\Tenancy\Tenancy;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use ReflectionMethod;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** What may be done with a user: the right, whose member they are of, how much they may themselves and where they work. */
class UserPolicyTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    /** What nobody who may less than the user gets, as it lets into their account. */
    private const array KEPT_FROM_WHO_MAY_LESS = [
        'editLogin', 'editPassword', 'resetPassword', 'viewApplicationPassword', 'editApplicationPassword', 'createEmail', 'createKey',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set(Module::Networks->setting(), true);
    }

    /** @param  list<string>  $beside */
    #[DataProvider('pairs')]
    public function test_a_right_to_any_reaches_a_stranger_and_a_right_to_own_the_users_of_ones_member(string $ability, string $all, array $beside = []): void
    {
        $stranger = $this->subject();
        $this->assertTrue($this->userWith($all, ...$beside)->can($ability, $stranger), 'The right to any does not reach a stranger.');
        $this->assertFalse($this->userWith(...$beside)->can($ability, $stranger), 'No right is needed.');

        $own = $this->userWith($all.'.own', ...$beside);
        $this->assertTrue($own->can($ability, $own), 'The right to own does not reach oneself.');
        $this->assertTrue($own->can($ability, $this->subject($own->member)), 'The right to own does not reach another user of the member.');
        $this->assertFalse($own->can($ability, $stranger), 'The right to own reaches a stranger.');
    }

    /** @return array<string, array{0: string, 1: string, 2?: list<string>}> */
    public static function pairs(): array
    {
        return [
            'view' => ['view', 'users.view'],
            'viewName' => ['viewName', 'users.view'],
            'viewParts' => ['viewParts', 'users.view'],
            'update' => ['update', 'users.edit'],
            'editLogin' => ['editLogin', 'users.login.edit', ['users.edit']],
            'viewComment' => ['viewComment', 'users.comment.view'],
            'editComment' => ['editComment', 'users.comment.edit', ['users.edit']],
            'editPassword' => ['editPassword', 'users.password.edit'],
            'viewApplicationPassword' => ['viewApplicationPassword', 'users.application_password.view'],
            'editApplicationPassword' => ['editApplicationPassword', 'users.application_password.edit'],
            'viewContacts' => ['viewContacts', 'users.additional_contacts.view'],
            'viewContacts with the page' => ['viewContacts', 'users.view'],
            'createContact' => ['createContact', 'users.additional_contacts.new'],
            'createEmail' => ['createEmail', 'users.additional_contacts.new'],
            'viewPrivateContacts' => ['viewPrivateContacts', 'private_phone_contacts.contacts.view'],
            'viewKeys' => ['viewKeys', 'users.keys.view'],
            'viewKeys with the page' => ['viewKeys', 'users.view'],
            'createKey' => ['createKey', 'users.keys.new'],
        ];
    }

    /** @param  list<string>  $permissions */
    #[DataProvider('rightsToAny')]
    public function test_the_rest_takes_the_right_to_any(string $ability, array $permissions): void
    {
        $stranger = $this->subject();
        $this->assertTrue($this->userWith(...$permissions)->can($ability, $stranger));

        foreach ($permissions as $missing) {
            $this->assertFalse($this->userWith(...array_diff($permissions, [$missing]))->can($ability, $stranger), "`{$missing}` is not needed.");
        }
    }

    /** @return array<string, array{string, list<string>}> */
    public static function rightsToAny(): array
    {
        return [
            'viewHistory' => ['viewHistory', ['users.view', 'logs.view']],
            'editMember' => ['editMember', ['users.edit', 'users.member.edit']],
            'resetPassword' => ['resetPassword', ['users.password.edit']],
            'viewDevices' => ['viewDevices', ['users.view', 'devices.admin.view']],
            'viewRoles' => ['viewRoles', ['users.view']],
        ];
    }

    /** @param  list<string>  $permissions */
    #[DataProvider('rightsWithoutAUser')]
    public function test_a_question_without_a_user_asks_only_for_the_permission(string $ability, array $permissions): void
    {
        $this->assertTrue($this->userWith(...$permissions)->can($ability, User::class));
        $this->assertFalse($this->userWith('members.view')->can($ability, User::class));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function rightsWithoutAUser(): array
    {
        return [
            'viewAny' => ['viewAny', ['users.view']],
            'viewOptions' => ['viewOptions', ['users.view']],
            'viewAnyComment' => ['viewAnyComment', ['users.comment.view']],
            'viewTrashed' => ['viewTrashed', ['users.view', 'users.view_archived']],
        ];
    }

    /** A member keeps its main user, nobody archives themselves and one's own password asks for the old one. */
    public function test_what_the_reader_and_the_kind_of_the_user_decide(): void
    {
        $admin = $this->userWith('users.view', 'users.edit', 'users.member.edit', 'users.delete', 'users.password.edit');
        $main = $this->subject(kind: UserKind::MainUser);
        $other = $this->subject();

        $this->assertTrue($admin->can('delete', $other));
        $this->assertFalse($admin->can('delete', $main));
        $this->assertTrue($admin->can('editMember', $other));
        $this->assertFalse($admin->can('editMember', $main));

        $admin->type = UserKind::Other;
        $this->assertFalse($admin->can('delete', $admin));
        $this->assertTrue($admin->can('editPassword', $admin));
        $this->assertFalse($admin->can('resetPassword', $admin));

        $own = $this->userWith('users.delete.own', 'users.password.edit.own');
        $this->assertTrue($own->can('delete', $this->subject($own->member)));
        $this->assertFalse($own->can('resetPassword', $this->subject($own->member)));
        $this->assertFalse($own->can('delete', $other));
    }

    public function test_the_account_of_who_may_more_stays_closed(): void
    {
        $administrator = $this->grant($this->subject(), 'aro_groups.aro_group.edit');
        $rights = ['users.view', 'users.edit', 'users.login.edit', 'users.password.edit', 'users.application_password.view',
            'users.application_password.edit', 'users.additional_contacts.new', 'users.keys.new'];
        $less = $this->userWith(...$rights);
        $equal = $this->userWith(...$rights, ...['aro_groups.aro_group.edit']);

        foreach (self::KEPT_FROM_WHO_MAY_LESS as $ability) {
            $this->assertFalse($less->can($ability, $administrator), "{$ability} opens the account of who may more.");
            $this->assertTrue($equal->can($ability, $administrator), $ability);
        }

        $this->assertTrue($less->can('update', $administrator));
        $this->assertTrue($less->can('createContact', $administrator));
    }

    public function test_an_archived_user_is_seen_restored_and_deleted_and_nothing_more(): void
    {
        $archive = ['users.view', 'users.view_archived', 'users.restore', 'users.delete_permanently'];
        $archivist = $this->userWith(...$archive, ...['users.edit', 'users.keys.new', 'users.additional_contacts.new', 'users.password.edit', 'users.delete']);
        $subject = $this->subject();

        foreach (['restore', 'forceDelete'] as $ability) {
            $this->assertSame(404, Gate::forUser($archivist)->inspect($ability, $subject)->status());
        }

        $subject->delete();

        foreach (['view' => true, 'restore' => true, 'forceDelete' => true, 'viewParts' => false, 'update' => false, 'createKey' => false,
            'createContact' => false, 'editPassword' => false, 'delete' => false] as $ability => $may) {
            $this->assertSame($may, $archivist->can($ability, $subject), $ability);
        }

        $this->assertSame(404, Gate::forUser($this->userWith('users.view'))->inspect('view', $subject)->status());
        $this->assertFalse($this->userWith('users.view', 'users.view_archived')->can('restore', $subject));

        $main = $this->subject(kind: UserKind::MainUser);
        $main->delete();
        $this->assertFalse($archivist->can('restore', $main), 'The main user comes back with their member.');
        $this->assertFalse($archivist->can('forceDelete', $main));
    }

    /** The rights of the reader in their own organization say nothing about a user of another one. */
    public function test_a_user_of_another_tenant_is_judged_there(): void
    {
        $other = Tenant::factory()->createOne(['slug' => 'firma']);
        $theirs = $this->within($other, fn (): User => $this->subject());
        $reader = $this->userWith('users.view', 'users.edit', 'users.password.edit');
        $this->within($other, fn (): User => $this->grant($reader, 'users.view'));

        app(Tenancy::class)->among([$this->tenant()->id, $other->id], function () use ($reader, $theirs): void {
            $this->assertTrue($reader->can('view', $theirs));
            $this->assertFalse($reader->can('update', $theirs));
            $this->assertFalse($reader->can('editPassword', $theirs));
        });
        app(Tenancy::class)->among([$this->tenant()->id], function () use ($reader, $theirs): void {
            $this->assertFalse($reader->can('view', $theirs));
        });
    }

    /** Who only works here is seen, and nothing about them is shown or changed. */
    public function test_a_guest_is_seen_and_nothing_more(): void
    {
        $other = Tenant::factory()->createOne(['slug' => 'firma']);
        $guest = $this->grant($this->within($other, fn (): User => $this->subject()), 'members.view');
        $reader = $this->userWith('users.view', 'users.edit', 'users.password.edit', 'users.delete', 'logs.view');

        app(Tenancy::class)->among([$this->tenant()->id], function () use ($reader, $guest): void {
            $this->assertTrue($reader->can('view', $guest));

            foreach (['viewParts', 'viewHistory', 'viewContacts', 'viewKeys', 'update', 'editPassword', 'delete'] as $ability) {
                $this->assertFalse($reader->can($ability, $guest), $ability);
            }

            $this->assertFalse($this->userWith('members.view')->can('view', $guest));
        });
    }

    public function test_a_user_of_no_member_is_their_own_only(): void
    {
        $nobodys = User::factory()->createOne(['member_id' => null]);
        $admin = $this->userWith('users.view', 'users.edit', 'users.password.edit', 'users.delete');

        foreach (['view', 'update', 'editPassword', 'viewKeys', 'createKey', 'createContact', 'createEmail'] as $ability) {
            $this->assertTrue($nobodys->can($ability, $nobodys), $ability);
            $this->assertFalse($admin->can($ability, $nobodys), $ability);
        }

        $contact = Contact::factory()->createOne(['type' => Contact::EMAIL]);
        $key = UsersKey::factory()->createOne(['user_id' => $nobodys->id]);

        foreach (['update', 'delete'] as $ability) {
            $this->assertTrue($nobodys->can($ability, [$contact, $nobodys]), $ability);
            $this->assertTrue($nobodys->can($ability, [$key, $nobodys]), $ability);
            $this->assertFalse($this->userWith()->can($ability, [$contact, $nobodys]), $ability);
            $this->assertFalse($this->userWith()->can($ability, [$key, $nobodys]), $ability);
        }

        $this->assertFalse($nobodys->can('delete', $nobodys));
        $this->assertFalse($nobodys->can('viewHistory', $nobodys));
        $this->assertFalse($nobodys->can('viewAny', User::class));
    }

    public function test_devices_wait_for_their_module(): void
    {
        app(Settings::class)->set(Module::Networks->setting(), false);

        $this->assertSame(404, Gate::forUser($this->userWith('users.view', 'devices.admin.view'))->inspect('viewDevices', $this->subject())->status());
    }

    public function test_every_method_of_the_policy_has_a_case_here(): void
    {
        $covered = [
            'delete', 'restore', 'forceDelete',
            ...array_column(self::pairs(), 0), ...array_column(self::rightsToAny(), 0), ...array_column(self::rightsWithoutAUser(), 0),
        ];
        $declared = array_map(
            static fn (ReflectionMethod $method): string => $method->name,
            array_filter(new ReflectionClass(UserPolicy::class)->getMethods(ReflectionMethod::IS_PUBLIC), static fn (ReflectionMethod $method): bool => ! $method->isConstructor()),
        );

        $this->assertSame([], array_values(array_diff($declared, $covered)));
    }

    private function subject(?Member $member = null, UserKind $kind = UserKind::Other): User
    {
        return User::factory()->createOne(['member_id' => $member->id ?? Member::factory(), 'type' => $kind]);
    }

    private function tenant(): Tenant
    {
        return Tenant::query()->orderBy('id')->firstOrFail();
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $do
     * @return T
     */
    private function within(Tenant $tenant, Closure $do): mixed
    {
        return app(Tenancy::class)->within($tenant, $do);
    }
}
