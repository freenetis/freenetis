<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use App\Domain\Activity\Actions\ForgetPerson;
use App\Models\Activity;
use App\Models\Member;
use App\Models\TableView;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserFavouritePage;
use App\Models\Vlan;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use App\Support\Tenancy\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** What the view "Vše" reads across tenants, each by the reader's rights in it, and what a user keeps in every tenant. */
class AcrossTenantsTest extends TestCase
{
    use RefreshDatabase, UserWithPermissions;

    private Tenant $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'cs');
        $this->other = Tenant::factory()->createOne(['slug' => 'firma']);
        app(Settings::class)->set(Module::Networks->setting(), true);
    }

    /** A role in a tenant is no right to its listing. */
    public function test_a_listing_leaves_out_a_tenant_where_the_reader_may_not_read_it(): void
    {
        $reader = $this->userWith('vlans.vlan.view');
        $this->in($this->other, fn (): User => $this->grant($reader));
        Vlan::factory()->createOne(['name' => 'Moje']);
        $this->in($this->other, static fn (): Vlan => Vlan::factory()->createOne(['name' => 'Cizí']));

        $this->actingAs($reader)->getJson('/app/v1/vlans')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Moje');
    }

    /** In "Vše" a listing of tenant data says whose each row is and picks rows by it; in one tenant it does not. */
    public function test_a_listing_of_every_tenant_names_the_tenant_of_each_row(): void
    {
        $this->tenant->update(['name' => 'Sdružení']);
        $this->other->update(['name' => 'Firma']);
        $reader = $this->userWith('vlans.vlan.view');
        $this->in($this->other, fn (): User => $this->grant($reader, 'vlans.vlan.view'));
        Vlan::factory()->createOne(['name' => 'Moje']);
        $this->in($this->other, static fn (): Vlan => Vlan::factory()->createOne(['name' => 'Cizí']));

        $all = $this->actingAs($reader)->getJson('/app/v1/vlans?sort=name')->assertOk();
        $this->assertContains('tenant', $all->collect('meta.columns')->pluck('name')->all());
        $this->assertSame(['Cizí' => 'Firma', 'Moje' => 'Sdružení'], $all->collect('data')->pluck('tenant', 'name')->all());

        $this->actingAs($reader)->getJson('/app/v1/vlans?filter[tenant][is][0]='.$this->other->id)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Cizí');

        $one = $this->actingAs($reader)->getJson('/app/v1/t/firma/vlans')->assertOk();
        $this->assertNotContains('tenant', $one->collect('meta.columns')->pluck('name')->all());
        $one->assertJsonMissingPath('data.0.tenant');
    }

    public function test_the_counts_add_up_over_the_tenants_where_the_reader_may_read_them(): void
    {
        $reader = $this->userWith('members.view');
        Member::factory()->count(2)->create(['type' => Member::APPLICANT]);
        $this->in($this->other, static fn () => Member::factory()->count(3)->create(['type' => Member::APPLICANT]));

        $this->in($this->other, fn (): User => $this->grant($reader));
        $this->counts($reader, 2);

        $this->in($this->other, fn (): User => $this->grant($reader, 'members.view'));
        $this->counts($reader, 5);
    }

    public function test_the_users_of_a_tenant_are_those_of_its_members_and_its_guests(): void
    {
        $reader = $this->userWith('users.view');
        $ours = User::factory()->createOne(['login' => 'nas']);
        $theirs = $this->in($this->other, static fn (): User => User::factory()->createOne(['login' => 'jejich']));
        $guest = $this->in($this->other, static fn (): User => User::factory()->createOne(['login' => 'host']));
        $this->grant($guest);

        $logins = $this->actingAs($reader)->getJson('/app/v1/users?per_page=100')->assertOk()->collect('data')->pluck('login')->all();

        $this->assertContains($ours->login, $logins);
        $this->assertContains($guest->login, $logins);
        $this->assertNotContains($theirs->login, $logins);
    }

    public function test_a_record_of_the_audit_log_is_seen_in_the_tenant_it_was_written_in(): void
    {
        $this->actingAs($this->userWith('vlans.vlan.new'))->postJson('/app/v1/vlans', ['name' => 'Kamery', 'tag_802_1q' => 5])->assertCreated();

        $this->assertNotSame(0, Activity::query()->count());
        $this->assertSame([$this->tenant->id], Activity::query()->pluck('tenant_id')->unique()->values()->all());
        $this->assertSame(0, $this->in($this->other, static fn (): int => Activity::query()->count()));
    }

    /** A person deleted for good is forgotten in every tenant, a user being everybody's. */
    public function test_a_person_is_forgotten_in_every_tenant(): void
    {
        $person = $this->in($this->other, fn (): User => $this->userWith('vlans.vlan.new'));
        $this->actingAs($person)->postJson('/app/v1/vlans', ['name' => 'Kamery', 'tag_802_1q' => 5])->assertCreated();
        $caused = fn (): int => $this->in($this->other, static fn (): int => Activity::query()->where('causer_id', $person->id)->count());
        $this->assertNotSame(0, $caused());

        app(ForgetPerson::class)->handle($person);

        $this->assertSame(0, $caused());
    }

    public function test_a_public_view_is_seen_in_its_tenant_and_an_own_one_in_every_tenant(): void
    {
        $reader = $this->userWith('members.view');
        $this->in($this->other, fn (): User => $this->grant($reader, 'members.view'));
        TableView::factory()->for($reader)->createOne(['table' => 'members', 'name' => 'Moje']);
        $this->in($this->other, static fn (): TableView => TableView::factory()->public()->createOne(['table' => 'members', 'name' => 'Firmy']));

        $this->actingAs($reader)->getJson('/app/v1/t/sdruzeni/table-views/members')->assertOk()->assertJsonPath('data.*.name', ['Moje']);
        $this->actingAs($reader)->getJson('/app/v1/t/firma/table-views/members')->assertOk()->assertJsonPath('data.*.name', ['Moje', 'Firmy']);
    }

    public function test_a_view_is_published_in_one_tenant(): void
    {
        $publisher = $this->userWith('members.view', 'filter_queries.edit');
        $this->in($this->other, fn (): User => $this->grant($publisher, 'members.view', 'filter_queries.edit'));
        $asked = ['name' => 'Pro všechny', 'is_public' => true, 'definition' => [
            'sort' => '-id', 'search' => '', 'filters' => [], 'columns' => ['shown' => [], 'hidden' => []], 'per_page' => 50,
        ]];

        $this->actingAs($publisher)->postJson('/app/v1/table-views/members', $asked)->assertConflict();
        $this->actingAs($publisher)->postJson('/app/v1/t/firma/table-views/members', $asked)->assertCreated();

        $this->assertSame([$this->other->id], app(Tenancy::class)->everywhere(static fn () => TableView::query()->pluck('tenant_id')->all()));
    }

    public function test_a_favourite_page_leads_under_the_address_of_its_tenant(): void
    {
        $user = $this->userWith();
        UserFavouritePage::factory()->createOne(['user_id' => $user->id, 'page' => 'vlans', 'tenant_id' => $this->other->id, 'default_page' => true]);

        $this->actingAs($user)->getJson('/app/v1/session')
            ->assertOk()
            ->assertJsonPath('data.favourites.0.tenant', 'firma')
            ->assertJsonPath('data.landing', 't/firma/vlans');
        $this->actingAs($user)->getJson('/app/v1/dashboard/widgets/favourite_pages')
            ->assertOk()
            ->assertJsonFragment(['target' => 't/firma/vlans']);
    }

    public function test_the_session_names_the_tenants_to_switch_between(): void
    {
        $this->tenant->update(['name' => 'Sdružení']);
        $this->other->update(['name' => 'Firma']);
        $reader = $this->userWith();
        $this->in($this->other, fn (): User => $this->grant($reader));

        $this->actingAs($reader)->getJson('/app/v1/session')
            ->assertOk()
            ->assertJsonPath('data.tenants', [['slug' => 'firma', 'name' => 'Firma'], ['slug' => $this->tenant->slug, 'name' => 'Sdružení']])
            ->assertJsonPath('data.tenant', null)
            ->assertJsonPath('data.home_tenant', $this->tenant->slug);
        $this->actingAs($reader)->getJson('/app/v1/t/firma/session')->assertJsonPath('data.tenant', 'firma');
    }

    public function test_a_new_record_in_the_view_of_every_tenant_asks_where_it_goes(): void
    {
        $writer = $this->userWith('vlans.vlan.new');
        $this->in($this->other, fn (): User => $this->grant($writer));

        $this->actingAs($writer)->getJson('/app/v1/vlans/create')->assertOk()->assertJsonMissingPath('meta.choose_tenant');

        $this->in($this->other, fn (): User => $this->grant($writer, 'vlans.vlan.new'));
        $this->actingAs($writer)->getJson('/app/v1/vlans/create')->assertOk()->assertJsonCount(2, 'meta.choose_tenant');
        $this->actingAs($writer)->getJson('/app/v1/t/firma/vlans/create')->assertOk()->assertJsonMissingPath('meta.choose_tenant');
    }

    private function counts(User $reader, int $applicants): void
    {
        $this->actingAs($reader)->getJson('/app/v1/navigation/counts')
            ->assertOk()
            ->assertJsonFragment(['name' => 'registered_applicants', 'count' => $applicants]);
    }

    /**
     * @template T
     *
     * @param  \Closure(): T  $callback
     * @return T
     */
    private function in(Tenant $tenant, \Closure $callback): mixed
    {
        return app(Tenancy::class)->within($tenant, $callback);
    }
}
