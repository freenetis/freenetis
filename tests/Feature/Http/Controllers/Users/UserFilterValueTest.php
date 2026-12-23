<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Users;

use App\Models\Contact;
use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** `GET /app/v1/users/filters/{filter}/values`, what the old version suggested under a filter, and what is picked of it. */
class UserFilterValueTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    private User $reader;

    private User $jan;

    private User $jana;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reader = $this->userWith('users.view', 'users.delete');
        $novak = Member::factory()->createOne(['name' => 'Novákovi']);
        $this->jan = User::factory()->createOne(['member_id' => $novak->id, 'name' => 'Jan', 'surname' => 'Novák', 'login' => 'jnovak']);
        $this->jana = User::factory()->createOne(['member_id' => $novak->id, 'name' => 'Jana', 'surname' => 'Nováková', 'login' => 'jnovakova', 'type' => UserKind::Other]);
        $phone = Contact::factory()->createOne(['type' => Contact::PHONE, 'value' => '777123456']);
        $this->jan->contacts()->attach($phone);
        $this->jana->contacts()->attach($phone);
        $this->jana->contacts()->attach(Contact::factory()->createOne(['type' => Contact::EMAIL, 'value' => 'jana@example.cz']));
    }

    public function test_the_names_the_login_and_the_member_are_suggested_by_a_part_of_them(): void
    {
        $answer = $this->values('surname', 'q=nova')->assertOk();
        ContractSchema::assertMatches('app/filterValues', (string) $answer->getContent());

        $this->assertSame(['Novák', 'Nováková'], array_column((array) $answer->json('data'), 'value'));
        $this->assertSame(['Jan', 'Jana'], array_column((array) $this->values('name', 'q=jan')->json('data'), 'value'));
        $this->assertSame(['jnovak', 'jnovakova'], array_column((array) $this->values('login', 'q=novak')->json('data'), 'value'));
        $this->assertSame([['value' => 'Novákovi', 'count' => 2]], $this->values('member_name', 'q=novak')->json('data'));
    }

    public function test_a_contact_is_suggested_with_how_many_have_it_and_is_picked(): void
    {
        $this->assertSame([['value' => '777123456', 'count' => 2]], $this->values('phone', 'q=1234')->json('data'));
        $this->assertSame([], $this->values('phone', 'q=jana')->json('data'));
        $this->assertSame([['value' => '777123456', 'count' => 1]], $this->values('phone', 'filter[login][is][0]=jnovak')->json('data'));

        $this->assertSame([$this->jana->id], $this->ids('filter[email][one_of][0]=jana@example.cz'));
        $this->assertSame([$this->jan->id, $this->jana->id], $this->ids('filter[phone][one_of][0]=777123456&filter[phone][one_of][1]=1'));
        $this->assertNotContains($this->jana->id, $this->ids('filter[email][not_one_of][0]=jana@example.cz'));
        $this->assertContains($this->jan->id, $this->ids('filter[email][not_one_of][0]=jana@example.cz'));
    }

    public function test_a_filter_that_suggests_nothing_and_a_stranger_get_nothing(): void
    {
        $this->values('birthday')->assertNotFound();
        $this->values('password')->assertNotFound();
        $this->actingAs($this->userWith('members.view'))->getJson('/app/v1/users/filters/surname/values')->assertForbidden();
    }

    public function test_the_contacts_of_a_guest_are_neither_suggested_nor_found(): void
    {
        $firm = Tenant::factory()->createOne(['slug' => 'firma']);
        $guest = app(Tenancy::class)->within($firm, static fn (): User => User::factory()->createOne(['member_id' => Member::factory(), 'login' => 'host']));
        $guest->contacts()->attach(Contact::factory()->createOne(['type' => Contact::PHONE, 'value' => '700111222']));
        $this->grant($guest);

        $this->assertContains($guest->id, $this->ids(''));
        $this->assertSame([], $this->values('phone', 'q=700')->json('data'));
        $this->assertSame([], $this->ids('filter[phone][contains][0]=700111'));
        $this->assertSame([], $this->ids('filter[phone][one_of][0]=700111222'));
        $this->assertContains($guest->id, $this->ids('filter[phone][empty][0]=1'));
    }

    public function test_a_contact_kept_with_outer_spaces_is_picked_too(): void
    {
        $this->jan->contacts()->attach(Contact::factory()->createOne(['type' => Contact::EMAIL, 'value' => 'jan@example.cz ']));

        $this->assertSame([['value' => 'jan@example.cz', 'count' => 1]], $this->values('email', 'q=jan@')->json('data'));
        $this->assertSame([$this->jan->id], $this->ids('filter[email][one_of][0]=jan@example.cz'));
        $this->assertNotContains($this->jan->id, $this->ids('filter[email][not_one_of][0]=jan@example.cz'));
    }

    /** What a row offers is asked of every user on it, whose rights are then read. */
    public function test_more_rows_cost_no_more_queries(): void
    {
        $few = $this->queries();
        User::factory()->count(20)->create(['member_id' => Member::factory(), 'type' => UserKind::Other]);

        $this->assertLessThanOrEqual($few + 2, $this->queries());
    }

    private function queries(): int
    {
        app(TenantPermissions::class)->forget();
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->actingAs($this->reader)->getJson('/app/v1/users')->assertOk()->assertJsonFragment(['actions' => ['show', 'archive']]);

        return count(DB::getQueryLog());
    }

    /** @return TestResponse<JsonResponse> */
    private function values(string $filter, string $query = ''): TestResponse
    {
        return $this->actingAs($this->reader)->getJson("/app/v1/users/filters/{$filter}/values?{$query}");
    }

    /** @return list<mixed> */
    private function ids(string $query): array
    {
        return array_column((array) $this->actingAs($this->reader)->getJson('/app/v1/users?sort=id&'.$query)->assertOk()->json('data'), 'id');
    }
}
