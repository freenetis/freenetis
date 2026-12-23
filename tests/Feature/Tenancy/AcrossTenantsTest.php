<?php

declare(strict_types=1);

namespace Tests\Feature\Tenancy;

use App\Domain\Activity\Actions\ForgetPerson;
use App\Http\Middleware\NarrowTenants;
use App\Models\Activity;
use App\Models\Affiliation;
use App\Models\TableView;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserFavouritePage;
use App\Models\Vlan;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use App\Support\Tenancy\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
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
            ->assertJsonPath('data.0.name', 'Moje')
            ->assertJsonPath('meta.columns.0.name', 'tenant')
            ->assertJsonPath('data.0.tenant', $this->tenant->slug);
    }

    /** In "Vše" a listing of tenant data says whose each row is and picks rows by it; in one tenant it does not. */
    public function test_a_listing_of_every_tenant_names_the_tenant_of_each_row(): void
    {
        $this->tenant->update(['name' => 'Sdružení']);
        $this->other->update(['name' => 'Firma']);
        $ours = $this->tenant->slug;
        $reader = $this->userWith('vlans.vlan.view');
        $this->in($this->other, fn (): User => $this->grant($reader, 'vlans.vlan.view'));
        Vlan::factory()->createOne(['name' => 'Moje']);
        $this->in($this->other, static fn (): Vlan => Vlan::factory()->createOne(['name' => 'Cizí']));

        $all = $this->actingAs($reader)->getJson('/app/v1/vlans?sort=name')->assertOk();
        $all->assertJsonPath('meta.columns.0.name', 'tenant')->assertJsonPath('meta.columns.0.type', 'organization')->assertJsonPath('meta.columns.0.hideable', false);
        $this->assertSame(['Cizí' => 'firma', 'Moje' => $ours], $all->collect('data')->pluck('tenant', 'name')->all());

        $names = fn (string $query): array => $this->actingAs($reader)->getJson('/app/v1/vlans?'.$query)->assertOk()->collect('data')->pluck('name')->all();
        $this->assertSame(['Cizí'], $names('filter[tenant][is][0]=firma'));
        $this->assertSame(['Moje'], $names('filter[tenant][is_not][0]=firma'));
        $this->assertSame(['Cizí', 'Moje'], $names('sort=tenant'));
        $this->assertSame(['Moje', 'Cizí'], $names('sort=-tenant'));

        $one = $this->actingAs($reader)->getJson('/app/v1/t/firma/vlans')->assertOk();
        $this->assertNotContains('tenant', $one->collect('meta.columns')->pluck('name')->all());
        $one->assertJsonMissingPath('data.0.tenant');
    }

    /** A view saved in "Vše" keeps what the listing offers there, the tenant filter included. */
    public function test_a_view_saved_in_every_tenant_keeps_the_tenant_filter(): void
    {
        $reader = $this->userWith('vlans.vlan.view');
        $this->in($this->other, fn (): User => $this->grant($reader, 'vlans.vlan.view'));

        $this->actingAs($reader)->postJson('/app/v1/table-views/vlans', ['name' => 'Firemní', 'definition' => [
            'sort' => 'name',
            'search' => '',
            'filters' => [['name' => 'tenant', 'conditions' => [['operation' => 'is', 'value' => 'firma']]]],
            'columns' => ['shown' => [], 'hidden' => []],
            'per_page' => 50,
        ]])->assertCreated()
            ->assertJsonPath('data.definition.filters.0.name', 'tenant');
    }

    /** In "Vše" a column shows only where every tenant listed lets the reader see it; a new record is offered where one does. */
    public function test_a_column_of_one_tenant_is_not_shown_to_the_rows_of_another(): void
    {
        $reader = $this->userWith('members.view', 'members.comment.view', 'vlans.vlan.view', 'vlans.vlan.new');
        $this->in($this->other, fn (): User => $this->grant($reader, 'members.view', 'vlans.vlan.view'));
        $columns = fn (string $uri): array => $this->actingAs($reader)->getJson($uri)->assertOk()->collect('meta.columns')->pluck('name')->all();
        $actions = fn (string $uri): array => $this->actingAs($reader)->getJson($uri)->assertOk()->collect('meta.actions')->pluck('name')->all();

        $this->assertNotContains('comment', $columns('/app/v1/members'));
        $this->assertContains('comment', $columns('/app/v1/t/'.$this->tenant->slug.'/members'));
        $this->assertContains('create', $actions('/app/v1/vlans'));
        $this->assertNotContains('create', $actions('/app/v1/t/firma/vlans'));
    }

    /** In "Vše" the save is narrowed as the form is: one tenant allows the new record, so it goes there. */
    public function test_a_new_record_allowed_in_one_tenant_of_every_tenant_is_saved_there(): void
    {
        $writer = $this->userWith('vlans.vlan.view', 'vlans.vlan.new');
        $this->in($this->other, fn (): User => $this->grant($writer, 'vlans.vlan.view'));

        $this->actingAs($writer)->getJson('/app/v1/vlans/create')->assertOk()
            ->assertJsonMissingPath('meta.choose_tenant')
            ->assertHeader(NarrowTenants::RECORD, $this->tenant->slug);
        $this->actingAs($writer)->postJson('/app/v1/vlans', ['name' => 'Nová', 'tag_802_1q' => 3001])->assertCreated();

        $this->assertSame($this->tenant->id, Vlan::query()->where('name', 'Nová')->value('tenant_id'));
    }

    /** A change made while reading several tenants is logged in the tenant of what changed. */
    public function test_a_change_made_in_every_tenant_is_logged_in_the_tenant_of_its_record(): void
    {
        $vlan = $this->in($this->other, static fn (): Vlan => Vlan::factory()->createOne());
        $this->actingAs($this->userWith());

        app(Tenancy::class)->among([$this->tenant->id, $this->other->id], static fn (): bool => $vlan->update(['name' => 'Přejmenovaná']));

        $this->assertSame($this->other->id, app(Tenancy::class)->everywhere(static fn (): mixed => Activity::query()
            ->where('subject_type', 'vlans')->where('subject_id', $vlan->id)->where('event', 'updated')->value('tenant_id')));
    }

    /** Each tenant opens with its own public default; "Vše" with none of them, and nothing is published there. */
    public function test_a_public_default_opens_its_own_tenant_only(): void
    {
        $reader = $this->userWith('members.view', 'filter_queries.edit');
        $this->in($this->other, fn (): User => $this->grant($reader, 'members.view', 'filter_queries.edit'));
        $ours = TableView::factory()->public()->createOne(['table' => 'members', 'is_public_default' => true]);
        $theirs = $this->in($this->other, static fn (): TableView => TableView::factory()->public()->createOne(['table' => 'members', 'is_public_default' => true]));
        $index = fn (string $uri): TestResponse => $this->actingAs($reader)->getJson($uri)->assertOk();

        $index('/app/v1/t/firma/table-views/members')->assertJsonPath('meta.default_view', $theirs->id)->assertJsonPath('meta.actions', ['create', 'publish']);
        $index('/app/v1/t/'.$this->tenant->slug.'/table-views/members')->assertJsonPath('meta.default_view', $ours->id);
        $index('/app/v1/table-views/members')->assertJsonPath('meta.default_view', null)->assertJsonPath('meta.actions', ['create']);
    }

    public function test_the_counts_add_up_over_the_tenants_where_the_reader_may_read_them(): void
    {
        $reader = $this->userWith('members.view');
        Affiliation::factory()->count(2)->create(['type' => Affiliation::APPLICANT]);
        $this->in($this->other, static fn () => Affiliation::factory()->count(3)->create(['type' => Affiliation::APPLICANT]));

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
            'sort' => '-id', 'search' => '', 'filters' => [], 'columns' => ['shown' => [], 'hidden' => []], 'per_page' => 80,
        ]];

        $this->actingAs($publisher)->postJson('/app/v1/table-views/members', $asked)->assertConflict();
        $this->actingAs($publisher)->postJson('/app/v1/t/firma/table-views/members', $asked)->assertCreated();

        $this->assertSame([$this->other->id], app(Tenancy::class)->everywhere(static fn () => TableView::query()->pluck('tenant_id')->all()));
    }

    /** For a reader of several tenants; a reader of one keeps their addresses without it. */
    public function test_a_favourite_page_leads_under_the_address_of_its_tenant(): void
    {
        $user = $this->userWith();
        $this->in($this->other, fn (): User => $this->grant($user));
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
            ->assertJsonPath('data.tenants', [$this->other->shown(), $this->tenant->shown()])
            ->assertJsonPath('data.tenant', null)
            ->assertJsonPath('data.home_tenant', $this->tenant->slug);
        $this->actingAs($reader)->getJson('/app/v1/t/firma/session')->assertJsonPath('data.tenant', 'firma');
    }

    /** Only in "Vše" of several tenants: in one tenant the reader knows whose the record is. */
    public function test_the_answer_about_a_record_says_whose_it_is_among_several_tenants(): void
    {
        $reader = $this->userWith('vlans.vlan.view', 'vlans.vlan.edit');
        $this->in($this->other, fn (): User => $this->grant($reader, 'vlans.vlan.view', 'vlans.vlan.edit'));
        $one = $this->userWith('vlans.vlan.view');
        $theirs = $this->in($this->other, static fn (): Vlan => Vlan::factory()->createOne());
        $ours = Vlan::factory()->createOne();
        $get = fn (string $uri, User $as): TestResponse => $this->actingAs($as)->getJson('/app/v1/'.$uri)->assertOk();

        $get("vlans/{$theirs->id}", $reader)->assertHeader(NarrowTenants::RECORD, 'firma');
        $get("vlans/{$theirs->id}/edit", $reader)->assertHeader(NarrowTenants::RECORD, 'firma');
        $get("t/firma/vlans/{$theirs->id}", $reader)->assertHeaderMissing(NarrowTenants::RECORD);
        $get('vlans', $reader)->assertHeaderMissing(NarrowTenants::RECORD);
        $get("vlans/{$ours->id}", $one)->assertHeaderMissing(NarrowTenants::RECORD);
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
