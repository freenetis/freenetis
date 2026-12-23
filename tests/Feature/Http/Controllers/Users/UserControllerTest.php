<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Users;

use App\Domain\Users\Queries\UserTenants;
use App\Models\Contact;
use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\ContractSchema;
use Tests\Support\ListingCases;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/users`, the listing of all users. The reader is a user too and is listed.
 */
class UserControllerTest extends TestCase
{
    use ListingCases;
    use RefreshDatabase;
    use UserWithPermissions;

    private ?User $reader = null;

    /** @return list<int> */
    protected function pageSizes(): array
    {
        return range(50, 500, 50);
    }

    public function test_every_row_says_which_actions_hold_for_it(): void
    {
        $uri = $this->listingWith(1);
        $all = ['users.view', 'users.edit', 'users.delete', 'users.view_archived', 'users.restore', 'users.delete_permanently'];

        $this->read($uri)->assertJsonPath('data.0.actions', ['show']);
        $id = User::factory()->createOne(['member_id' => Member::factory(), 'type' => UserKind::Other])->id;
        $this->read($uri, "filter[id][eq][0]={$id}", $this->userWith(...$all))->assertJsonPath('data.0.actions', ['show', 'edit', 'archive']);
    }

    public function test_it_forbids_a_reader_who_may_not_list_users(): void
    {
        $this->read('/app/v1/users', reader: $this->userWith('members.view'))->assertForbidden();
    }

    public function test_it_lists_users_with_the_name_of_their_member(): void
    {
        $this->listingReader();
        $member = Member::factory()->createOne(['name' => 'Novákovi']);
        $listed = User::factory()->createOne([
            'member_id' => $member->id, 'pre_title' => 'Ing.', 'name' => 'Jan', 'middle_name' => 'Amos', 'surname' => 'Novák', 'post_title' => 'Ph.D.',
        ]);

        $this->read('/app/v1/users', 'filter[id][eq][0]='.$listed->id)
            ->assertJsonPath('data.0.full_name', 'Ing. Jan Amos Novák, Ph.D.')
            ->assertJsonMissingPath('data.0.name')
            ->assertJsonPath('data.0.member_name', 'Novákovi')
            ->assertJsonPath('data.0.member_id', $member->id);
    }

    /** Legacy reads the listing with `SELECT u.*`, password hash and plain application password included. */
    public function test_the_list_carries_neither_password_nor_application_password(): void
    {
        $this->listingReader();
        User::factory()->createOne([
            'password' => 'tajne-heslo-v-hashi',
            'application_password' => 'otevrene-aplikacni-heslo',
        ]);

        $answer = (string) $this->read('/app/v1/users')->getContent();

        $this->assertStringNotContainsString('tajne-heslo-v-hashi', $answer);
        $this->assertStringNotContainsString('otevrene-aplikacni-heslo', $answer);
        $this->assertStringNotContainsString('password', $answer);
    }

    public function test_the_member_is_a_link_only_for_a_reader_who_may_list_members(): void
    {
        $uri = $this->listingWith(1);

        $this->assertSame(['resource' => 'members', 'key' => 'member_id'], $this->described($this->read($uri, reader: $this->userWith('users.view', 'members.view')), 'columns', 'member_name')['link']);
        $this->assertSame('text', $this->described($this->read($uri), 'columns', 'member_name')['type']);
    }

    /** The full name is sorted by the surname first, then by the name, and searched whole. */
    public function test_it_sorts_the_full_name_by_the_surname_and_searches_it_and_the_member(): void
    {
        $this->listingReader();
        User::query()->update(['surname' => 'Bílý']);
        $first = User::factory()->createOne(['pre_title' => 'Bc.', 'name' => 'Zdeněk', 'surname' => 'Adámek', 'member_id' => Member::factory()->createOne(['name' => 'Hledaní, z. s.'])]);
        $third = User::factory()->createOne(['pre_title' => null, 'name' => 'Zdena', 'middle_name' => null, 'surname' => 'Bažant']);
        $second = User::factory()->createOne(['pre_title' => 'Mgr.', 'name' => 'Adam', 'middle_name' => null, 'surname' => 'Bažant']);
        $nameless = User::factory()->createOne(['pre_title' => null, 'name' => '', 'middle_name' => null, 'surname' => 'Bažantová', 'post_title' => null]);

        $answer = $this->read('/app/v1/users', 'sort=full_name');
        $this->assertSame([$first->id, $second->id, $third->id, $nameless->id], array_slice($this->column($answer, 'id'), 0, 4));
        $this->assertSame('Bažantová', $answer->json('data.3.full_name'));
        $this->assertSame([$first->id], $this->column($this->read('/app/v1/users', 'filter[search]=zdenek adamek'), 'id'));
        $this->read('/app/v1/users', 'sort=surname')->assertStatus(400);
        $this->assertSame([$first->id], $this->column($this->read('/app/v1/users', 'filter[search]=hledani'), 'id'));
    }

    public function test_it_filters_by_the_members_name(): void
    {
        $this->listingReader();
        $listed = User::factory()->createOne(['member_id' => Member::factory()->createOne(['name' => 'Svobodovi'])]);

        $this->assertSame([$listed->id], $this->column($this->read('/app/v1/users', 'filter[member_name][contains][0]=svobod'), 'id'));
    }

    /** Each contact is compared on its own, so a second e-mail is found and `is` matches one whole. */
    public function test_a_contact_filter_compares_every_contact_of_its_type_on_its_own(): void
    {
        $this->listingReader();
        $listed = User::factory()->createOne();
        $this->giveContact($listed, Contact::EMAIL, 'prvni@example.org');
        $this->giveContact($listed, Contact::EMAIL, 'druhy@example.org');
        $this->giveContact(User::factory()->createOne(), Contact::PHONE, 'druhy@example.org');

        $this->assertSame([$listed->id], $this->column($this->read('/app/v1/users', 'filter[email][contains][0]=druhy@'), 'id'));
        $this->assertSame([$listed->id], $this->column($this->read('/app/v1/users', 'filter[email][is][0]=DRUHY@example.org'), 'id'));
        $this->assertSame([], $this->column($this->read('/app/v1/users', 'filter[email][is][0]=druhy'), 'id'));
    }

    public function test_a_user_without_the_contact_is_kept_by_a_negation_and_found_by_empty(): void
    {
        $reader = $this->listingReader();
        $withMail = User::factory()->createOne();
        $this->giveContact($withMail, Contact::EMAIL, 'kdosi@example.org');

        $this->assertSame([$reader->id], $this->column($this->read('/app/v1/users', 'filter[email][not_contains][0]=kdosi'), 'id'));
        $this->assertSame([$reader->id], $this->column($this->read('/app/v1/users', 'filter[email][is_not][0]=kdosi@example.org'), 'id'));
        $this->assertSame([$reader->id], $this->column($this->read('/app/v1/users', 'filter[email][empty][0]=1'), 'id'));
        $this->assertSame([$withMail->id], $this->column($this->read('/app/v1/users', 'filter[email][not_empty][0]=1'), 'id'));

        $this->giveContact($reader, Contact::EMAIL, '');
        $this->assertSame([$reader->id], $this->column($this->read('/app/v1/users', 'filter[email][empty][0]=1'), 'id'));
    }

    public function test_it_filters_by_the_type_and_the_birthday(): void
    {
        $reader = $this->listingReader();
        User::query()->update(['type' => UserKind::MainUser, 'birthday' => null]);
        $other = User::factory()->createOne(['type' => UserKind::Other, 'birthday' => '1990-05-01']);

        $this->assertSame([$other->id], $this->column($this->read('/app/v1/users', 'filter[type][is][0]='.UserKind::Other->value), 'id'));
        $this->assertSame([$reader->id], $this->column($this->read('/app/v1/users', 'filter[type][is][0]='.UserKind::MainUser->value), 'id'));
        $this->assertSame([$other->id], $this->column($this->read('/app/v1/users', 'filter[birthday][lt][0]=2000-01-01'), 'id'));
        $this->assertSame([$reader->id], $this->column($this->read('/app/v1/users', 'filter[birthday][empty][0]=1'), 'id'));
    }

    /** The query stands on a derived table, which the soft-delete scope still has to reach. */
    public function test_a_deleted_user_is_not_listed(): void
    {
        $reader = $this->listingReader();
        User::factory()->createOne()->delete();

        $this->assertSame([$reader->id], $this->column($this->read('/app/v1/users'), 'id'));
    }

    public function test_the_answer_has_the_shape_the_frontend_reads(): void
    {
        $uri = $this->listingWith(2);

        ContractSchema::assertMatches('app/users', $this->read($uri)->getContent());
    }

    /** Who works here and is a member elsewhere is asked about with the others, not one by one. */
    public function test_guests_do_not_cost_a_query_each(): void
    {
        $reader = $this->listingReader();
        $firm = Tenant::factory()->createOne(['slug' => 'firma']);
        $guests = function (int $count) use ($firm): void {
            foreach (app(Tenancy::class)->within($firm, static fn () => User::factory()->count($count)->create(['member_id' => Member::factory()])) as $guest) {
                $this->grant($guest, 'members.view');
            }
        };
        $asked = function () use ($reader): int {
            app()->forgetInstance(UserTenants::class);
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->read('/app/v1/users', reader: $reader)->assertOk();
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        $guests(1);
        $one = $asked();
        $guests(6);

        $this->assertSame($one, $asked());
        $this->assertContains(['show'], $this->column($this->read('/app/v1/users', reader: $reader), 'actions'));
    }

    protected function listingWith(int $rows): string
    {
        $this->listingReader();

        while (User::query()->count() < $rows) {
            User::factory()->createOne(['member_id' => Member::factory()]);
        }

        return '/app/v1/users';
    }

    protected function listingReader(): User
    {
        return $this->reader ??= $this->userWith('users.view');
    }

    protected function queryCeiling(): int
    {
        return 8;
    }

    private function giveContact(User $user, int $type, string $value): void
    {
        $contact = Contact::factory()->createOne(['type' => $type, 'value' => $value]);

        DB::table('users_contacts')->insert(['user_id' => $user->id, 'contact_id' => $contact->id, 'mail_redirection' => false]);
    }
}
