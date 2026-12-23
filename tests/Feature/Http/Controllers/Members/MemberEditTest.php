<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Members;

use App\Domain\Addresses\Coordinates;
use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\PlaceOffer;
use App\Http\Forms\Members\MemberForm;
use App\Models\Activity;
use App\Models\Affiliation;
use App\Models\Country;
use App\Models\Member;
use App\Models\MembersDomicile;
use App\Models\Operator;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\ContractSchema;
use Tests\Support\MakesAddresses;
use Tests\Support\MakesMembers;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** Editing a member; the membership has `MemberAffiliationEditTest`. Legacy `members/edit`, every field behind its own right. */
class MemberEditTest extends TestCase
{
    use MakesAddresses;
    use MakesMembers;
    use RefreshDatabase;
    use UserWithPermissions;

    private const array ALL = [
        'members.view', 'members.edit', 'members.name.edit', 'members.organization_id.edit', 'members.vat_organization_identifier.edit',
        'members.locked.edit', 'members.user_id.edit', 'members.address.edit', 'members.comment.edit', 'members.comment.view',
        'address_points.invalid_address_point.new',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'cs');
    }

    public function test_the_form_opens_with_what_is_stored_and_fits_the_contract(): void
    {
        $adder = User::factory()->createOne(['name' => 'Jan', 'surname' => 'Novák', 'login' => 'novak']);
        $point = $this->point(place: new Coordinates(49.088, 17.8735));
        $member = $this->member(['name' => 'Karel Dub', 'address_point_id' => $point->id, 'user_id' => $adder->id, 'comment' => 'Klíč u souseda']);

        $answer = $this->open($member);
        ContractSchema::assertMatches('app/form', (string) $answer->getContent());

        $this->assertSame(['basic', 'address', 'domicile', 'comment'], array_column((array) $answer->json('meta.groups'), 'name'));
        $answer->assertJsonPath('data.name', 'Karel Dub')
            ->assertJsonPath('data.town_id', $point->town_id)
            ->assertJsonPath('data.gps', '49.088, 17.8735')
            ->assertJsonPath('data.allow_invalid', false)
            ->assertJsonPath('data.domicile_use', false)
            ->assertJsonPath('data.comment', 'Klíč u souseda')
            ->assertJsonPath('meta.submit', ['method' => 'PUT', 'uri' => "members/{$member->id}"]);
        $this->assertSame([['value' => $adder->id, 'label' => 'Novák Jan (novak)']], $this->field($answer, 'user_id')['selected'] ?? null);
        $this->assertSame([['value' => $point->town_id, 'label' => 'Slavičín, 76321']], $this->field($answer, 'town_id')['selected'] ?? null);
        $this->assertSame(['town' => 'domicile_town_id'], $this->field($answer, 'domicile_street_id')['options_with'] ?? null);
        $this->assertSame('Ulice', $this->field($answer, 'domicile_street_id')['label'] ?? null);
    }

    /** @param  list<string>  $fields */
    #[DataProvider('rights')]
    public function test_a_field_without_its_right_is_missing_and_dropped(string $right, array $fields): void
    {
        $member = $this->member(['name' => 'Karel Dub', 'address_point_id' => $this->point()->id, 'comment' => 'Zůstane']);
        $user = $this->userWith('members.view', 'members.edit', $right);

        $this->assertSame($fields, array_slice(array_keys((array) $this->open($member, $user)->json('data')), 0, count($fields)));
        $this->save($member, ['name' => 'Jiný', 'comment' => 'Jiný', 'locked' => true], $user)->assertOk();

        $member->refresh();
        $this->assertSame($right === 'members.name.edit' ? 'Jiný' : 'Karel Dub', $member->name);
        $this->assertSame($right === 'members.comment.edit' ? 'Jiný' : 'Zůstane', $member->comment);
        $this->assertSame($right === 'members.locked.edit', $member->locked);
    }

    /** @return array<string, array{string, list<string>}> */
    public static function rights(): array
    {
        return [
            'the name' => ['members.name.edit', ['name']],
            'the company number' => ['members.organization_id.edit', ['organization_identifier']],
            'the VAT number' => ['members.vat_organization_identifier.edit', ['vat_organization_identifier']],
            'the lock' => ['members.locked.edit', ['locked']],
            'who added them' => ['members.user_id.edit', ['user_id']],
            'the comment' => ['members.comment.edit', ['comment']],
            'the address' => ['members.address.edit', ['point_name', 'town_id', 'street_id', 'street_number', 'country_id', 'gps', 'domicile_use']],
        ];
    }

    public function test_who_may_edit_no_field_or_a_former_member_gets_no_form(): void
    {
        $member = $this->member();

        $this->actingAs($this->userWith('members.view', 'members.edit'))->getJson("/app/v1/members/{$member->id}/edit")->assertForbidden();
        $this->actingAs($this->userWith('members.view', 'members.edit'))->putJson("/app/v1/members/{$member->id}", ['name' => 'Jiný'])->assertForbidden();
        $former = $this->member(['type' => Affiliation::FORMER]);
        $this->actingAs($this->userWith(...self::ALL))->getJson("/app/v1/members/{$former->id}/edit")->assertForbidden();

        $own = $this->grant(User::factory()->createOne(['member_id' => $member->id]), 'members.view.own', 'members.edit.own', 'members.name.edit.own');
        $this->actingAs($own)->getJson("/app/v1/members/{$member->id}/edit")->assertOk();
        $this->actingAs($own)->getJson("/app/v1/members/{$this->member()->id}/edit")->assertForbidden();
    }

    public function test_the_page_offers_the_edit_as_a_page(): void
    {
        $member = $this->member();

        $this->actingAs($this->userWith(...self::ALL))->getJson("/app/v1/members/{$member->id}")
            ->assertJsonPath('data.actions', ['edit'])
            ->assertJsonPath('meta.actions.0.target', 'page')
            ->assertJsonPath('meta.actions.0.uri', 'members/{id}/edit');
    }

    public function test_it_saves_the_member_and_answers_with_whom_it_saved(): void
    {
        $member = $this->member(['address_point_id' => $this->point()->id]);
        $adder = User::factory()->createOne(['member_id' => $member->id]);

        $answer = $this->save($member, [
            'name' => 'Dub a synové', 'organization_identifier' => '12345678', 'vat_organization_identifier' => 'CZ12345678',
            'locked' => true, 'user_id' => $adder->id, 'comment' => null,
        ])->assertOk()->assertJsonPath('data', ['id' => $member->id])->assertJsonPath('meta.message', 'Člen byl úspěšně uložen.');
        ContractSchema::assertMatches('app/written', (string) $answer->getContent());

        $member->refresh();
        $this->assertSame(['12345678', 'CZ12345678', true, $adder->id, null], [
            $member->organization_identifier, $member->vat_organization_identifier, $member->locked, $member->user_id, $member->comment,
        ]);
        $change = Activity::query()->where(['subject_type' => 'members', 'subject_id' => $member->id, 'event' => 'updated'])->sole();
        $this->assertSame('Dub a synové', data_get($change->attribute_changes, 'attributes.name'));
    }

    /** @param  array<string, mixed>  $input */
    #[DataProvider('refused')]
    public function test_it_refuses(array $input, string $field, string $message): void
    {
        $member = $this->member(['address_point_id' => $this->point()->id]);

        $this->save($member, $input)->assertUnprocessable()->assertJsonPath("errors.{$field}.0", $message);
    }

    /** @return array<string, array{array<string, mixed>, string, string}> */
    public static function refused(): array
    {
        return [
            'no name' => [['name' => ''], 'name', 'Pole Jméno musí být vyplněno.'],
            'a short company number' => [['organization_identifier' => '12'], 'organization_identifier', 'Pole IČ musí obsahovat min. 3 znaků.'],
            'an unknown user' => [['user_id' => 999999], 'user_id', 'Pole Přidal má neplatnou hodnotu.'],
            'no town' => [['town_id' => null], 'town_id', 'Pole Obec musí být vyplněno.'],
            'a town made up' => [['town_id' => 'new.eyJ0b3duIjpbIjEyMzQ1IiwiWCIsIlgiXX0.0123456789abcdef0123456789abcdef'], 'town_id', 'Vyberte obec z nabídky.'],
            'a street that is not there' => [['street_id' => 999999], 'street_id', 'Vyberte ulici, která patří do zvolené obce.'],
            'no street' => [['street_id' => null], 'street_id', 'Pole Ulice musí být vyplněno.'],
            'an incomplete number' => [['street_number' => 'bez čísla'], 'street_number', 'Číslo domu není úplné. Zadejte ho jako 367, 367/5 nebo ev.č.12.'],
            'coordinates that are none' => [['gps' => 'za kostelem'], 'gps', 'Zadejte souřadnice jako 49.0880, 17.8735.'],
            'a domicile without a town' => [['domicile_use' => true], 'domicile_town_id', 'Pole Obec musí být vyplněno.'],
            'a country not offered' => [['country_id' => 999999], 'country_id', 'Pole Stát musí být vybráno ze seznamu.'],
        ];
    }

    public function test_a_town_and_a_street_are_added_by_who_may_add_them(): void
    {
        $member = $this->member();

        $answer = $this->open($member, $this->userWith(...self::ALL, ...['address_points.street.new']));
        $this->assertSame([null, 'streets', 'streets'], array_map(
            fn (string $field): mixed => $this->field($answer, $field)['create_via'] ?? null,
            ['town_id', 'street_id', 'domicile_street_id'],
        ));

        $answer = $this->open($member, $this->userWith(...self::ALL, ...['address_points.town.new']));
        $this->assertSame('towns', $this->field($answer, 'town_id')['create_via'] ?? null);
        $this->assertArrayNotHasKey('create_via', $this->field($answer, 'street_id'));
    }

    public function test_a_street_must_lie_in_the_town(): void
    {
        $member = $this->member(['address_point_id' => $this->point()->id]);
        $elsewhere = $this->street($this->town('Zlín', '76001'), 'Broučkova');

        $this->save($member, ['street_id' => $elsewhere->id])->assertUnprocessable()->assertJsonValidationErrorFor('street_id');
        $this->save($member, ['town_id' => $elsewhere->town_id, 'street_id' => $elsewhere->id])->assertOk();
        $this->assertSame('Broučkova', $member->refresh()->addressPoint?->street?->street);
    }

    public function test_a_street_stored_under_two_towns_stays_with_both_addresses(): void
    {
        $point = $this->point();
        $home = $this->point('12');
        $home->update(['town_id' => $this->town('Zlín', '76001')->id]);
        $member = $this->member(['address_point_id' => $point->id]);
        $member->membersDomicile()->create(['address_point_id' => $home->id]);

        $this->save($member, ['name' => 'Jiný'])->assertOk();
        $this->assertSame([$point->id, $home->id], [$member->refresh()->address_point_id, $member->membersDomicile?->address_point_id]);
        $this->save($member, ['street_id' => $point->street_id.'abc'])->assertUnprocessable()->assertJsonValidationErrorFor('street_id');
    }

    /** Hundreds of addresses are stored incomplete; correcting a name must not stop at one. */
    public function test_an_address_stored_incomplete_is_asked_for_more_only_once_it_changes(): void
    {
        $point = $this->point(number: null, street: null);
        $member = $this->member(['address_point_id' => $point->id]);
        $plain = $this->userWith(...array_diff(self::ALL, ['address_points.invalid_address_point.new']));

        $this->save($member, ['name' => 'Opravené jméno'], $plain)->assertOk();
        $this->assertSame([$point->id, 'Opravené jméno'], [$member->refresh()->address_point_id, $member->name]);
        $this->save($member, ['town_id' => $this->town('Zlín', '76001')->id], $plain)->assertUnprocessable()
            ->assertJsonValidationErrors(['street_id', 'street_number']);

        $this->open($member)->assertJsonPath('data.allow_invalid', true);
        $this->save($member, ['allow_invalid' => false])->assertUnprocessable()->assertJsonValidationErrors(['street_id', 'street_number']);
        $this->save($member, ['town_id' => $this->town('Zlín', '76001')->id])->assertOk();
        $this->assertSame('Zlín', $member->refresh()->addressPoint?->town?->town);
    }

    public function test_a_country_switched_off_stays_with_who_has_it(): void
    {
        $point = $this->point();
        $abroad = Country::factory()->createOne(['country_name' => 'Rakousko', 'country_iso' => 'AUT', 'enabled' => false]);
        $point->update(['country_id' => $abroad->id]);

        $member = $this->member(['address_point_id' => $point->id]);
        $this->save($member, ['name' => 'Jiný'])->assertOk();

        $home = $this->point('12');
        $this->save($member, ['domicile_use' => true, 'domicile_town_id' => $home->town_id, 'domicile_street_id' => $home->street_id, 'domicile_street_number' => '12'])
            ->assertOk();
        $this->read($member)->assertJsonPath('data.domicile.country', 'Rakousko');
    }

    /** What is archived stays with who has it: a corrected name must take neither address nor the user from the member. */
    public function test_an_archived_address_and_user_stay_with_the_member(): void
    {
        [$point, $home, $adder] = [$this->point(), $this->point('12'), User::factory()->createOne()];
        $member = $this->member(['address_point_id' => $point->id, 'user_id' => $adder->id]);
        $member->membersDomicile()->create(['address_point_id' => $home->id]);
        $point->delete();
        $home->delete();
        $adder->delete();

        $this->open($member)->assertJsonPath('data.domicile_use', true)->assertJsonPath('data.town_id', $point->town_id);
        $this->save($member, ['name' => 'Opravené jméno'])->assertOk();

        $member->refresh();
        $this->assertSame([$point->id, $adder->id, $home->id], [$member->address_point_id, $member->user_id, $member->membersDomicile?->address_point_id]);
    }

    public function test_coordinates_of_an_incomplete_address_are_a_change_of_it(): void
    {
        $member = $this->member(['address_point_id' => $this->point(number: null, street: null)->id]);

        $this->save($member, ['gps' => '49.1, 17.9'], $this->userWith(...array_diff(self::ALL, ['address_points.invalid_address_point.new'])))
            ->assertUnprocessable()->assertJsonValidationErrors(['street_id', 'street_number']);
    }

    public function test_who_may_not_see_the_member_does_not_edit_them(): void
    {
        $member = $this->member(['address_point_id' => $this->point()->id]);

        $this->actingAs($this->userWith('members.edit', 'members.comment.edit'))->getJson("/app/v1/members/{$member->id}/edit")->assertForbidden();
        $this->putJson("/app/v1/members/{$member->id}", ['comment' => 'x'])->assertForbidden();
    }

    public function test_an_offered_address_is_created_with_the_member_only(): void
    {
        $member = $this->member(['address_point_id' => $this->point()->id]);
        $offers = app(PlaceOffer::class);
        $found = new FoundTown('76322', 'Haluzice');
        $address = ['town_id' => $offers->town($found), 'street_id' => $offers->street('Haluzice', $found), 'street_number' => '12', 'gps' => '49.15, 17.85'];

        $this->save($member, [...$address, 'name' => ''])->assertUnprocessable();
        $this->assertDatabaseMissing('towns', ['town' => 'Haluzice']);

        $this->save($member, $address)->assertOk();
        $this->read($member)->assertJsonPath('data.address_point.town', 'Haluzice')->assertJsonPath('data.address_point.latitude', 49.15);
        $this->assertDatabaseHas('activity_log', ['subject_type' => 'towns', 'event' => 'created']);
    }

    public function test_the_domicile_is_kept_only_where_it_differs(): void
    {
        $member = $this->member(['address_point_id' => $this->point()->id]);
        $home = $this->point('12');
        $fields = [
            'domicile_use' => true, 'domicile_town_id' => $home->town_id, 'domicile_street_id' => $home->street_id,
            'domicile_street_number' => '12', 'domicile_country_id' => $home->country_id,
        ];

        $this->save($member, $fields)->assertOk();
        $this->read($member)->assertJsonPath('data.domicile.id', $home->id);
        $this->save($member, ['domicile_street_number' => '13'])->assertOk();
        $this->read($member)->assertJsonPath('data.domicile.street_number', '13');
        $this->assertSame(1, MembersDomicile::query()->where('member_id', $member->id)->count());

        $this->save($member, ['domicile_street_number' => '367/5'])->assertOk();
        $this->read($member)->assertJsonPath('data.domicile', null);
        $this->save($member, $fields)->assertOk();
        $this->save($member, ['domicile_use' => false])->assertOk();
        $this->read($member)->assertJsonPath('data.domicile', null);
        $this->assertDatabaseHas('address_points', ['id' => $home->id, 'deleted_at' => null]);
    }

    public function test_an_operator_has_the_date_it_was_founded_and_no_lock(): void
    {
        $operator = $this->association();
        $operator->update(['address_point_id' => $this->point()->id]);

        $user = $this->userWith('members.entrance_date.edit', 'members.entrance_date.view', ...self::ALL);

        $data = (array) $this->open($operator, $user)->json('data');
        $this->assertArrayHasKey('founded_on', $data);
        $this->assertArrayNotHasKey('locked', $data);

        $this->save($operator, ['founded_on' => null], $user)->assertUnprocessable()->assertJsonValidationErrorFor('founded_on');
        $this->save($operator, ['founded_on' => '2003-05-01'], $user)->assertOk();
        $this->read($operator, $user)->assertJsonPath('data.founded_on', '2003-05-01');
        $this->assertSame('2003-05-01', Operator::query()->where('member_id', $operator->id)->sole()->founded_on?->toDateString());
        $this->assertArrayNotHasKey('founded_on', (array) $this->open($this->member(), $user)->json('data'));
    }

    public function test_a_form_opened_before_another_save_is_refused(): void
    {
        $member = $this->member(['address_point_id' => $this->point()->id]);
        $version = $this->version($member);
        $this->save($member, ['name' => 'Napřed'])->assertOk();

        $this->actingAs($this->userWith(...self::ALL))->withHeader('If-Match', $version)
            ->putJson("/app/v1/members/{$member->id}", ['name' => 'Potom'])->assertStatus(412)->assertJsonPath('data.name', 'Napřed');
    }

    public function test_users_to_choose_from_are_those_of_the_tenant(): void
    {
        $adder = User::factory()->createOne(['member_id' => $this->member()->id, 'name' => 'Jan', 'surname' => 'Čermák', 'login' => 'cermak']);
        $other = Tenant::factory()->createOne();
        $stranger = app(Tenancy::class)->within($other->id, static fn (): User => User::factory()->createOne([
            'member_id' => Member::factory()->createOne()->id, 'name' => 'Jan', 'surname' => 'Čermáček', 'login' => 'cermacek',
        ]));

        $this->actingAs($this->userWith('members.edit', 'members.user_id.edit'))->getJson('/app/v1/users/options?search='.urlencode('jan cerma'))
            ->assertOk()->assertExactJson([['value' => $adder->id, 'label' => 'Čermák Jan (cermak)']]);
        $this->actingAs($this->userWith('members.edit'))->getJson('/app/v1/users/options')->assertForbidden();
        $this->save($this->member(['address_point_id' => $this->point()->id]), ['user_id' => $stranger->id])->assertUnprocessable()->assertJsonValidationErrorFor('user_id');
    }

    /** @return TestResponse<Response> */
    private function open(Member $member, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->userWith(...self::ALL))->getJson("/app/v1/members/{$member->id}/edit")->assertOk();
    }

    /**
     * What the frontend sends: the form as it opened with the changes over it.
     *
     * @param  array<string, mixed>  $changes
     * @return TestResponse<Response>
     */
    private function save(Member $member, array $changes, ?User $user = null): TestResponse
    {
        $user ??= $this->userWith(...self::ALL);
        $form = $this->open($member, $user);
        $version = $form->json('meta.version');

        return $this->actingAs($user)->withHeader('If-Match', '"'.(is_string($version) ? $version : '').'"')
            ->putJson("/app/v1/members/{$member->id}", [...(array) $form->json('data'), ...$changes]);
    }

    /** @return TestResponse<Response> */
    private function read(Member $member, ?User $user = null): TestResponse
    {
        return $this->actingAs($user ?? $this->userWith(...self::ALL))->getJson("/app/v1/members/{$member->id}")->assertOk();
    }

    private function version(Member $member): string
    {
        $this->actingAs($this->userWith(...self::ALL));

        return '"'.MemberForm::for($member->refresh()->loadAddresses())->version().'"';
    }

    /**
     * @param  TestResponse<Response>  $answer
     * @return array<array-key, mixed>
     */
    private function field(TestResponse $answer, string $name): array
    {
        return (array) collect((array) $answer->json('meta.groups'))->flatMap(static fn (mixed $group): array => (array) data_get($group, 'fields'))->firstWhere('name', $name);
    }
}
