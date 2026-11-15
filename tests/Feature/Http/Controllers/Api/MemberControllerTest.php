<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Api;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\AddressPoint;
use App\Models\Country;
use App\Models\Enums\UserKind;
use App\Models\EnumType;
use App\Models\Member;
use App\Models\MembersDomicile;
use App\Models\Street;
use App\Models\Town;
use App\Models\Translation;
use App\Models\User;
use App\Models\VariableSymbol;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `GET /app/v1/members/{member}` — one member.
 *
 * A field the reader may not see is **absent**, not present and empty, so
 * the assertions are about the key, not about its value.
 */
class MemberControllerTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    public function test_it_refuses_a_reader_without_the_permission(): void
    {
        $member = Member::factory()->createOne();

        $this->actingAs($this->userWith())->getJson('/app/v1/members/'.$member->id)->assertForbidden();
    }

    public function test_it_answers_404_for_a_member_that_is_not_there(): void
    {
        $this->actingAs($this->userWith('members.view'))->getJson('/app/v1/members/9999')->assertNotFound();
    }

    public function test_it_names_the_member_and_the_kind_of_membership(): void
    {
        $type = EnumType::factory()->createOne(['value' => 'Regular member']);
        Translation::factory()->createOne([
            'original_term' => 'Regular member',
            'translated_term' => 'Řádný člen',
            'lang' => 'cs',
        ]);
        $member = Member::factory()->createOne(['name' => 'Novákovi', 'type' => $type->id]);

        // The language comes from the request, so the test asks in it.
        $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/'.$member->id.'?lang=cs')
            ->assertOk()
            ->assertJsonPath('data.id', $member->id)
            ->assertJsonPath('data.name', 'Novákovi')
            ->assertJsonPath('data.type_name', 'Řádný člen');
    }

    public function test_it_leaves_out_a_date_the_reader_may_not_see(): void
    {
        $member = Member::factory()->createOne(['entrance_date' => '2019-04-01']);

        $this->detail($member)->assertJsonMissingPath('data.entrance_date');
    }

    public function test_it_sends_the_entrance_date_to_a_reader_who_may_see_it(): void
    {
        $member = Member::factory()->createOne(['entrance_date' => '2019-04-01']);
        $reader = $this->userWith('members.view', 'members.entrance_date.view');

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.entrance_date', '2019-04-01');
    }

    /**
     * The old version passes the member's id into almost every check on this
     * page, which lets an `own` right answer for the reader's own member.
     * In production those rights are granted to live groups.
     */
    public function test_the_own_right_reaches_the_readers_own_member(): void
    {
        $reader = $this->userWith('members.view', 'members.entrance_date.view.own');
        $own = Member::query()->findOrFail($reader->member_id);
        $own->update(['entrance_date' => '2019-04-01']);
        $other = Member::factory()->createOne(['entrance_date' => '2019-04-01']);

        $this->actingAs($reader)->getJson('/app/v1/members/'.$own->id)
            ->assertJsonPath('data.entrance_date', '2019-04-01');

        $this->actingAs($reader)->getJson('/app/v1/members/'.$other->id)
            ->assertJsonMissingPath('data.entrance_date');
    }

    /**
     * `gps` is a PostGIS point whose X is the longitude; the page reads a
     * latitude first. Swapped, every Czech address lands in the Arabian Sea.
     */
    public function test_it_reads_the_coordinates_latitude_first(): void
    {
        $point = AddressPoint::factory()->createOne();
        DB::table('address_points')->where('id', $point->id)->update([
            'gps' => DB::raw('ST_SetSRID(ST_MakePoint(17.8733, 49.2619), 4326)'),
        ]);
        $member = Member::factory()->createOne(['address_point_id' => $point->id]);

        $answer = $this->detail($member);

        $this->assertSame(49.2619, $answer->json('data.address_point.latitude'));
        $this->assertSame(17.8733, $answer->json('data.address_point.longitude'));
    }

    public function test_an_address_without_coordinates_sends_them_as_nothing(): void
    {
        $town = Town::factory()->createOne(['town' => 'Slavičín', 'zip_code' => '763 21']);
        $point = AddressPoint::factory()->createOne([
            'town_id' => $town->id,
            'street_id' => Street::factory()->createOne(['town_id' => $town->id, 'street' => 'Osvobození'])->id,
            'street_number' => '123',
            'country_id' => Country::factory()->createOne(['country_name' => 'Česko'])->id,
        ]);
        $member = Member::factory()->createOne(['address_point_id' => $point->id]);

        $this->detail($member)
            ->assertJsonPath('data.address_point.street', 'Osvobození')
            ->assertJsonPath('data.address_point.street_number', '123')
            ->assertJsonPath('data.address_point.town', 'Slavičín')
            ->assertJsonPath('data.address_point.country', 'Česko')
            ->assertJsonPath('data.address_point.latitude', null);
    }

    public function test_a_member_with_no_domicile_says_so(): void
    {
        $member = Member::factory()->createOne();

        $this->detail($member)->assertJsonPath('data.domicile', null);
    }

    public function test_it_carries_the_domicile_when_the_member_has_one(): void
    {
        $point = AddressPoint::factory()->createOne(['street_number' => '7']);
        $member = Member::factory()->createOne();
        MembersDomicile::factory()->createOne(['member_id' => $member->id, 'address_point_id' => $point->id]);

        $this->detail($member)->assertJsonPath('data.domicile.street_number', '7');
    }

    /**
     * The user who entered the member belongs to a member of their own, and
     * that is the member the right is asked with. Of the members in the
     * production copy, 4544 of 4588 were entered by somebody else's user.
     */
    public function test_the_own_right_does_not_reach_the_user_who_entered_the_member(): void
    {
        $reader = $this->userWith('members.view', 'users.view.own', 'users.application_password.view.own');
        $member = Member::query()->findOrFail($reader->member_id);
        $member->update(['user_id' => User::factory()->createOne(['application_password' => 'tajne'])->id]);

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.added_by', null);
    }

    public function test_the_own_right_reaches_a_user_of_the_same_member(): void
    {
        $reader = $this->userWith('members.view', 'users.view.own');
        $member = Member::query()->findOrFail($reader->member_id);
        $colleague = User::factory()->createOne(['member_id' => $member->id]);
        $member->update(['user_id' => $colleague->id]);

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.added_by.id', $colleague->id);
    }

    public function test_the_application_password_waits_for_its_own_right(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne([
            'member_id' => $member->id,
            'type' => UserKind::MainUser,
            'application_password' => 'tajne',
        ]);

        $this->detail($member)->assertJsonMissingPath('data.main_user.application_password');

        $reader = $this->userWith('members.view', 'users.application_password.view');

        $this->actingAs($reader)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.main_user.application_password', 'tajne');
    }

    public function test_the_password_of_a_user_never_leaves(): void
    {
        $member = Member::factory()->createOne();
        User::factory()->createOne(['member_id' => $member->id, 'type' => UserKind::MainUser]);

        $this->detail($member)->assertJsonMissingPath('data.main_user.password');
    }

    public function test_the_credit_account_brings_its_symbols_and_what_was_paid(): void
    {
        $member = Member::factory()->createOne();
        $account = Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT])->id,
            'balance' => '1500.00',
        ]);
        VariableSymbol::factory()->createOne(['account_id' => $account->id, 'variable_symbol' => '9001']);

        $this->detail($member)
            ->assertJsonPath('data.credit_account.balance', '1500.00')
            ->assertJsonPath('data.credit_account.variable_symbols.0.variable_symbol', '9001');
    }

    public function test_the_abilities_say_what_the_reader_may_do(): void
    {
        $member = Member::factory()->createOne();

        $this->detail($member)
            ->assertJsonPath('data.abilities.update', false)
            ->assertJsonPath('data.abilities.delete', false);

        $editor = $this->userWith('members.view', 'members.edit');

        $this->actingAs($editor)->getJson('/app/v1/members/'.$member->id)
            ->assertJsonPath('data.abilities.update', true);
    }

    public function test_the_association_is_marked_as_itself(): void
    {
        $reader = $this->userWith('members.view');
        $association = Member::query()->find(Member::ASSOCIATION)
            ?? Member::factory()->createOne(['id' => Member::ASSOCIATION]);

        $this->actingAs($reader)->getJson('/app/v1/members/'.$association->id)
            ->assertJsonPath('data.is_association', true);
    }

    /** @return TestResponse<JsonResponse> */
    private function detail(Member $member): TestResponse
    {
        return $this->actingAs($this->userWith('members.view'))
            ->getJson('/app/v1/members/'.$member->id);
    }
}
