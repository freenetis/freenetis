<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Addresses;

use App\Domain\Addresses\Coordinates;
use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\PlaceOffer;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Tests\Support\ContractSchema;
use Tests\Support\MakesAddresses;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** What an address is filled from: towns, streets, points we have, the Czech register and the map. */
class AddressLookupTest extends TestCase
{
    use MakesAddresses;
    use RefreshDatabase;
    use UserWithPermissions;

    private const array FILLS = ['members.edit', 'members.address.edit'];

    protected function setUp(): void
    {
        parent::setUp();

        app(Settings::class)->set('cuzk_whisper_enabled', true);
        $this->withHeader('Accept-Language', 'cs');
        $this->country();
    }

    public function test_only_who_fills_an_address_searches_what_it_is_filled_from(): void
    {
        foreach (['towns/options', 'streets/options', 'address-lookup', 'address-coordinates'] as $address) {
            $this->getJson("/app/v1/{$address}")->assertUnauthorized();
            $this->actingAs($this->userWith('members.view', 'members.edit'))->getJson("/app/v1/{$address}")->assertForbidden();
            $this->actingAs($this->userWith(...self::FILLS))->getJson("/app/v1/{$address}")->assertOk();
            $this->actingAs($this->userWith('members.new'))->getJson("/app/v1/{$address}")->assertOk();
            app()->make('auth')->forgetGuards();
        }
    }

    public function test_a_town_is_found_by_its_name_quarter_and_post_code_without_accents(): void
    {
        $bylnice = $this->town('Brumov-Bylnice', '76331', 'Bylnice');
        $this->town('Slavičín', '76321');
        $reader = $this->actingAs($this->userWith(...self::FILLS));

        foreach (['bylnice', '76331', 'brumov bylnice', 'Brumov-Bylnice - Bylnice, 76331'] as $search) {
            $answer = $reader->getJson('/app/v1/towns/options?search='.urlencode($search))->assertOk()
                ->assertExactJson([['value' => $bylnice->id, 'label' => 'Brumov-Bylnice - Bylnice, 76331']]);
            ContractSchema::assertMatches('app/fieldOptions', (string) $answer->getContent());
        }

        $reader->getJson('/app/v1/towns/options?search=slavicin')->assertJsonFragment(['label' => 'Slavičín, 76321']);
    }

    public function test_only_streets_of_the_town_are_offered(): void
    {
        $town = $this->town('Slavičín', '76321');
        $street = $this->street($town, 'Osvobození');
        $this->street($this->town('Zlín', '76001'), 'Osvoboditelů');
        $reader = $this->actingAs($this->userWith(...self::FILLS));

        $reader->getJson("/app/v1/streets/options?town={$town->id}&search=osvob")->assertExactJson([['value' => $street->id, 'label' => 'Osvobození']]);
        $reader->getJson('/app/v1/streets/options?search=osvob')->assertExactJson([]);
        $offer = urlencode(app(PlaceOffer::class)->town(new FoundTown('76322', 'Haluzice')));
        $reader->getJson("/app/v1/streets/options?town={$offer}")->assertExactJson([]);
    }

    public function test_our_points_come_first_and_the_register_names_what_we_know(): void
    {
        $point = $this->point('367/5', new Coordinates(49.088, 17.8735), name: 'Radnice');
        $this->register(['Horní náměstí 367/5, 76321 Slavičín' => [17.8735, 49.088]], ['Horní náměstí, 76321 Slavičín' => 'Ulice']);

        $answer = $this->actingAs($this->userWith(...self::FILLS, ...['address_points.address_point.view']))
            ->getJson('/app/v1/address-lookup?search='.urlencode('horni nam 367'))->assertOk();

        ContractSchema::assertMatches('app/fieldLookup', (string) $answer->getContent());
        $this->assertSame([
            ['Radnice (Horní náměstí 367/5, Slavičín, 76321)', 'ours'],
            ['Horní náměstí 367/5, Slavičín, 76321', 'register'],
        ], array_map(static fn (mixed $found): array => [data_get($found, 'label'), data_get($found, 'source')], (array) $answer->json('data')));
        $answer->assertJsonPath('data.0.values.point_name.value', 'Radnice')->assertJsonPath('data.1.values.point_name.value', null);
        $this->assertSame(
            Arr::except((array) $answer->json('data.0.values'), 'point_name'),
            Arr::except((array) $answer->json('data.1.values'), 'point_name'),
        );
        $answer->assertJsonPath('data.1.values.town_id', ['value' => $point->town_id, 'label' => 'Slavičín, 76321'])
            ->assertJsonPath('data.1.values.gps.value', '49.088, 17.8735')
            ->assertJsonPath('meta.notice', null);
    }

    public function test_who_may_not_see_our_points_is_offered_the_register_only(): void
    {
        $this->point();
        $this->register(['č.p. 12, 76322 Haluzice' => [17.85, 49.15]]);

        $answer = $this->actingAs($this->userWith(...self::FILLS))->getJson('/app/v1/address-lookup?search=horni')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.label', 'Haluzice 12, Haluzice, 76322')
            ->assertJsonPath('data.0.values.street_number.value', '12');

        $offers = app(PlaceOffer::class);
        $town = $offers->readTown($answer->json('data.0.values.town_id.value'));
        $this->assertSame('Haluzice', $town?->town);
        $this->assertSame('Haluzice', $offers->readStreet($answer->json('data.0.values.street_id.value'), $town));
        $this->assertDatabaseMissing('towns', ['town' => 'Haluzice']);
    }

    /** `Divnice 5` is a village of Slavičín; ours may carry its name as the quarter, the register says it as a street. */
    public function test_a_village_of_a_town_is_found_under_its_quarter(): void
    {
        $divnice = $this->town('Slavičín', '76321', 'Divnice');
        $this->town('Slavičín', '76321');
        $this->register(['Divnice 5, 76321 Slavičín' => [17.9, 49.1], 'Vinohradská 1409/12, Vinohrady, 12000 Praha 2' => [14.4, 50.1]]);

        $this->actingAs($this->userWith(...self::FILLS))->getJson('/app/v1/address-lookup?search=divnice')
            ->assertJsonPath('data.0.values.town_id.value', $divnice->id)
            ->assertJsonPath('data.1.label', 'Vinohradská 1409/12, Praha 2 - Vinohrady, 12000');
    }

    public function test_the_register_out_of_order_leaves_ours_and_says_so(): void
    {
        $this->point();
        Http::fake(['*' => Http::response('', 503)]);
        $reader = $this->actingAs($this->userWith(...self::FILLS, ...['address_points.address_point.view']));

        $reader->getJson('/app/v1/address-lookup?search=horni')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.notice', 'Registr adres teď neodpovídá. Nabízíme jen adresy ze systému.');
    }

    public function test_the_register_is_not_asked_when_switched_off_or_for_two_letters(): void
    {
        Http::fake();
        $reader = $this->actingAs($this->userWith(...self::FILLS));

        $reader->getJson('/app/v1/address-lookup?search=ho')->assertOk()->assertJsonPath('data', []);
        app(Settings::class)->set('cuzk_whisper_enabled', false);
        $reader->getJson('/app/v1/address-lookup?search=horni')->assertOk()->assertJsonPath('data', []);

        Http::assertNothingSent();
    }

    public function test_coordinates_come_from_our_point_and_else_from_the_map(): void
    {
        $point = $this->point(place: new Coordinates(49.088, 17.8735));
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([['lat' => '49.2', 'lon' => '17.5']])]);
        $asked = http_build_query(['country' => $point->country_id, 'town' => $point->town_id, 'street' => $point->street_id, 'number' => '367/5']);

        $sees = $this->actingAs($this->userWith(...self::FILLS, ...['address_points.address_point.view']))->getJson('/app/v1/address-coordinates?'.$asked);
        ContractSchema::assertMatches('app/derivedValue', (string) $sees->getContent());
        $this->assertSame('49.088, 17.8735', $sees->json('value'));
        Http::assertNothingSent();

        $this->actingAs($this->userWith(...self::FILLS))->getJson('/app/v1/address-coordinates?'.$asked)->assertJsonPath('value', '49.2, 17.5');
        Http::assertSent(static fn (Request $request): bool => $request['q'] === 'Horní náměstí 367/5, Slavičín, Czech Republic' && $request->header('User-Agent') === ['FreenetIS']);
    }

    public function test_an_address_not_known_whole_is_not_looked_for(): void
    {
        Http::fake();
        $town = $this->town('Slavičín', '76321');

        $this->actingAs($this->userWith(...self::FILLS))
            ->getJson('/app/v1/address-coordinates?'.http_build_query(['country' => $this->country()->id, 'town' => $town->id, 'number' => '5']))
            ->assertExactJson(['value' => null, 'notice' => 'Pro tuto adresu se poloha nenašla.']);

        Http::assertNothingSent();
    }

    public function test_the_map_is_asked_once_for_an_address_and_apart_from_the_register(): void
    {
        $point = $this->point();
        Http::fake(['*' => Http::response([['lat' => '49.2', 'lon' => '17.5']])]);
        $asked = '/app/v1/address-coordinates?'.http_build_query(['country' => $point->country_id, 'town' => $point->town_id, 'street' => $point->street_id, 'number' => '367/5']);
        $this->actingAs($this->userWith(...self::FILLS));

        $this->getJson($asked)->assertJsonPath('value', '49.2, 17.5');
        $left = $this->getJson($asked)->assertJsonPath('value', '49.2, 17.5')->headers->get('X-RateLimit-Remaining');
        Http::assertSentCount(1);

        $this->assertSame('58', $left);
        $this->getJson('/app/v1/address-lookup')->assertHeader('X-RateLimit-Remaining', '59');
    }

    public function test_the_map_out_of_order_says_so(): void
    {
        $point = $this->point();
        Http::fake(['*' => Http::response('', 500)]);

        $this->actingAs($this->userWith(...self::FILLS))
            ->getJson('/app/v1/address-coordinates?'.http_build_query(['country' => $point->country_id, 'town' => $point->town_id, 'street' => $point->street_id, 'number' => '367/5']))
            ->assertOk()->assertJsonPath('value', null)
            ->assertJsonPath('notice', 'Mapa teď neodpovídá. Souřadnice zadejte ručně, nebo je nechte prázdné.');
    }

    /**
     * @param  array<string, array{float, float}>  $places
     * @param  array<string, string>  $others  address => type
     */
    private function register(array $places, array $others = []): void
    {
        $candidates = [];
        foreach ($others as $address => $type) {
            $candidates[] = ['address' => $address, 'location' => ['x' => 1, 'y' => 1], 'attributes' => ['Type' => $type]];
        }
        foreach ($places as $address => [$x, $y]) {
            $candidates[] = ['address' => $address, 'location' => ['x' => $x, 'y' => $y], 'attributes' => ['Type' => 'AdresniMisto']];
        }

        Http::fake(['ags.cuzk.cz/*' => Http::response(['candidates' => $candidates])]);
    }
}
