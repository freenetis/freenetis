<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Addresses;

use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\PlaceOffer;
use App\Models\Street;
use App\Models\Town;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\ContractSchema;
use Tests\Support\MakesAddresses;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** Adding a town or a street from the choice of an address: legacy `towns/add` and `streets/add`. */
class PlaceCreationTest extends TestCase
{
    use MakesAddresses;
    use RefreshDatabase;
    use UserWithPermissions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'cs');
    }

    #[DataProvider('places')]
    public function test_only_who_may_add_one_opens_and_sends_the_form(string $places, string $right, string $other): void
    {
        $this->getJson("/app/v1/{$places}/create")->assertUnauthorized();
        $this->postJson("/app/v1/{$places}")->assertUnauthorized();

        $this->actingAs($this->userWith('members.edit', $other));
        $this->getJson("/app/v1/{$places}/create")->assertForbidden();
        $this->postJson("/app/v1/{$places}")->assertForbidden();

        $this->actingAs($this->userWith($right));
        $answer = $this->getJson("/app/v1/{$places}/create")->assertOk();
        ContractSchema::assertMatches('app/form', (string) $answer->getContent());
        $this->postJson("/app/v1/{$places}")->assertUnprocessable();
    }

    /** @return array<string, array{string, string, string}> */
    public static function places(): array
    {
        return [
            'a town' => ['towns', 'address_points.town.new', 'address_points.street.new'],
            'a street' => ['streets', 'address_points.street.new', 'address_points.town.new'],
        ];
    }

    public function test_a_town_is_added_and_answered_as_the_option_to_choose(): void
    {
        $this->actingAs($this->userWith('address_points.town.new'));

        $answer = $this->postJson('/app/v1/towns', ['town' => 'Vymyšlená Lhota', 'quarter' => 'Dolní', 'zip_code' => '99901'])->assertCreated();

        ContractSchema::assertMatches('app/createdOption', (string) $answer->getContent());
        $town = Town::query()->where('town', 'Vymyšlená Lhota')->sole();
        $answer->assertExactJson([
            'data' => ['id' => $town->id],
            'meta' => ['message' => 'Obec byla přidána.', 'option' => ['value' => $town->id, 'label' => 'Vymyšlená Lhota - Dolní, 99901']],
        ]);
        $this->assertSame(['Vymyšlená Lhota', 'Dolní', '99901'], [$town->town, $town->quarter, $town->zip_code]);

        $this->postJson('/app/v1/towns', ['town' => 'Vymyšlená Ves', 'zip_code' => '99902'])->assertCreated()
            ->assertJsonPath('meta.option.label', 'Vymyšlená Ves, 99902');
    }

    public function test_a_post_code_is_taken_with_the_spaces_it_is_written_with(): void
    {
        $this->actingAs($this->userWith('address_points.town.new'));

        $this->postJson('/app/v1/towns', ['town' => 'Vymyšlená Lhota', 'zip_code' => "999\u{a0}01 "])->assertCreated()
            ->assertJsonPath('meta.option.label', 'Vymyšlená Lhota, 99901');
        $this->postJson('/app/v1/towns', ['town' => 'Vymyšlená Lhota', 'zip_code' => '999 01'])->assertOnlyJsonValidationErrors('town');
    }

    /** @param  array<string, string>  $sent */
    #[DataProvider('refusedTowns')]
    public function test_a_town_is_refused_by_the_legacy_rules(array $sent, string $field): void
    {
        $this->town('Slavičín', '76321');
        $this->actingAs($this->userWith('address_points.town.new'));
        $before = Town::query()->count();

        $this->postJson('/app/v1/towns', $sent)->assertUnprocessable()->assertOnlyJsonValidationErrors($field);

        $this->assertDatabaseCount('towns', $before);
    }

    /** @return array<string, array{array<string, string>, string}> */
    public static function refusedTowns(): array
    {
        return [
            'no name' => [['zip_code' => '76321'], 'town'],
            'no post code' => [['town' => 'Zlín'], 'zip_code'],
            'a short post code' => [['town' => 'Zlín', 'zip_code' => '7600'], 'zip_code'],
            'letters in the post code' => [['town' => 'Zlín', 'zip_code' => '7600a'], 'zip_code'],
            'a long name' => [['town' => str_repeat('a', 51), 'zip_code' => '76001'], 'town'],
            'one we have' => [['town' => 'Slavičín', 'zip_code' => '76321'], 'town'],
            'one we have in other letters' => [['town' => 'SLAVIČÍN', 'zip_code' => '76321'], 'town'],
            'one we have, its quarter told' => [['town' => 'Slavičín', 'quarter' => 'Slavičín', 'zip_code' => '76321'], 'town'],
        ];
    }

    public function test_a_street_is_added_to_the_town_chosen(): void
    {
        $town = $this->town('Slavičín', '76321');
        $this->actingAs($this->userWith('address_points.street.new'));

        $form = $this->getJson("/app/v1/streets/create?town={$town->id}")->assertOk()
            ->assertJsonPath('data.town_id', (string) $town->id)
            ->assertJsonPath('meta.groups.0.fields.0.readonly', true)
            ->assertJsonPath('meta.groups.0.fields.0.selected', [['value' => $town->id, 'label' => 'Slavičín, 76321']]);

        $answer = $this->postJson($this->sendsTo($form), ['street' => 'Nová'])->assertCreated();

        ContractSchema::assertMatches('app/createdOption', (string) $answer->getContent());
        $street = Street::query()->where('street', 'Nová')->sole();
        $answer->assertJsonPath('meta.option', ['value' => $street->id, 'label' => 'Nová']);
        $this->assertSame($town->id, $street->town_id);

        $this->postJson("/app/v1/streets?town={$town->id}", ['street' => 'nová'])->assertJsonValidationErrors(['street' => 'Tato ulice už v obci je.']);
        $this->postJson('/app/v1/streets', ['town_id' => $this->town('Zlín', '76001')->id, 'street' => 'Nová'])->assertCreated();
    }

    public function test_a_street_of_a_town_only_offered_creates_the_town_and_fits_the_offer(): void
    {
        $offer = app(PlaceOffer::class)->town(new FoundTown('99902', 'Vymyšlená Ves'));
        $this->actingAs($this->userWith('address_points.street.new', 'members.edit', 'members.address.edit'));

        $form = $this->getJson('/app/v1/streets/create?town='.urlencode($offer))->assertOk()->assertJsonPath('data.town_id', $offer);
        $this->assertDatabaseMissing('towns', ['town' => 'Vymyšlená Ves']);

        $street = $this->postJson($this->sendsTo($form), ['street' => 'Nová'])->assertCreated()->json('meta.option');

        $this->assertSame(1, Town::query()->where('town', 'Vymyšlená Ves')->count());
        $this->getJson('/app/v1/streets/options?town='.urlencode($offer))->assertExactJson([$street]);
    }

    public function test_a_town_that_does_not_exist_is_refused(): void
    {
        $this->actingAs($this->userWith('address_points.street.new'));

        $this->postJson('/app/v1/streets?town=999', ['street' => 'Nová'])->assertOnlyJsonValidationErrors('town_id');
        $this->postJson('/app/v1/streets', ['town_id' => 'new.made.up', 'street' => 'Nová'])->assertOnlyJsonValidationErrors('town_id');
    }

    /** @param  TestResponse<Response>  $form */
    private function sendsTo(TestResponse $form): string
    {
        $uri = $form->json('meta.submit.uri');
        $this->assertIsString($uri);

        return '/app/v1/'.$uri;
    }
}
