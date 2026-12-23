<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Members;

use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\PlaceOffer;
use App\Models\Town;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\ContractSchema;
use Tests\Support\MakesAddresses;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/** Legacy `Json_Controller::load_member_data_from_ares`. */
class AresSubjectControllerTest extends TestCase
{
    use MakesAddresses;
    use RefreshDatabase;
    use UserWithPermissions;

    private const array FIRM = [
        'ico' => '27074358',
        'obchodniJmeno' => 'Příkladná s.r.o.',
        'pravniForma' => '112',
        'dic' => 'CZ27074358',
        'sidlo' => ['psc' => 76321, 'nazevObce' => 'Slavičín', 'nazevCastiObce' => 'Slavičín', 'nazevUlice' => 'Horní náměstí', 'cisloDomovni' => 367, 'cisloOrientacni' => 5],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'cs');
        $this->country();
    }

    public function test_a_firm_is_found_by_its_identifier_with_our_town_and_street(): void
    {
        $town = $this->town('Slavičín', '76321');
        $street = $this->street($town, 'Horní náměstí');
        Http::fake(['ares.gov.cz/*' => Http::response(['pocetCelkem' => 1, 'ekonomickeSubjekty' => [self::FIRM]])]);

        $answer = $this->ask(['organization_identifier' => '270 743 58'])->assertOk()->assertJsonPath('notice', null);
        ContractSchema::assertMatches('app/filledValues', (string) $answer->getContent());

        $this->assertSame([
            'organization_name' => ['value' => 'Příkladná s.r.o.'],
            'organization_identifier' => ['value' => '27074358'],
            'vat_organization_identifier' => ['value' => 'CZ27074358'],
            'town_id' => ['value' => $town->id, 'label' => 'Slavičín, 76321'],
            'street_id' => ['value' => $street->id, 'label' => 'Horní náměstí'],
            'street_number' => ['value' => '367/5'],
            'country_id' => ['value' => $this->country()->id, 'label' => 'Česko'],
            'gps' => ['value' => null],
            'allow_invalid' => ['value' => false],
        ], $answer->json('values'));
        Http::assertSent(static fn (Request $request): bool => $request['ico'] === ['27074358'] && $request['pocet'] === 1);
    }

    public function test_a_person_brings_a_name_and_no_vat_identifier(): void
    {
        Http::fake(['ares.gov.cz/*' => Http::response(['ekonomickeSubjekty' => [[...self::FIRM, 'pravniForma' => '101', 'obchodniJmeno' => 'Jan Maria Nový']]])]);

        $values = (array) $this->ask(['organization_identifier' => '27074358'])->json('values');

        $this->assertSame([['value' => 'Jan'], ['value' => 'Nový']], [$values['name'], $values['surname']]);
        $this->assertSame(['value' => null], $values['vat_organization_identifier'], 'The identifier of the one found before is emptied.');
    }

    /** A village has no streets, so its part stands for one; places we do not have are offered and not created. */
    public function test_a_place_we_do_not_have_comes_as_an_offer(): void
    {
        Http::fake(['ares.gov.cz/*' => Http::response(['ekonomickeSubjekty' => [[...self::FIRM, 'sidlo' => ['psc' => 11150, 'nazevObce' => 'Vymyšlená', 'nazevCastiObce' => 'Horní Vymyšlená', 'cisloDomovni' => 12]]]])]);

        $values = (array) $this->ask(['organization_identifier' => '27074358'])->json('values');
        $found = new FoundTown('11150', 'Vymyšlená', 'Horní Vymyšlená');

        $this->assertEquals($found, app(PlaceOffer::class)->readTown(data_get($values, 'town_id.value')));
        $this->assertSame('Horní Vymyšlená', app(PlaceOffer::class)->readStreet(data_get($values, 'street_id.value'), $found));
        $this->assertSame('12', data_get($values, 'street_number.value'));
        $this->assertFalse(Town::query()->where('town', 'Vymyšlená')->exists());
    }

    public function test_a_name_is_looked_for_in_the_town_first_and_then_anywhere(): void
    {
        $town = $this->town('Slavičín', '76321');
        Http::fake(['ares.gov.cz/*' => Http::sequence()->push(['ekonomickeSubjekty' => []])->push(['ekonomickeSubjekty' => [self::FIRM]])]);

        $this->ask(['name' => 'Příkladná', 'town_id' => (string) $town->id])->assertJsonPath('values.organization_identifier.value', '27074358');

        Http::assertSentInOrder([
            static fn (Request $request): bool => $request['obchodniJmeno'] === 'Příkladná' && $request['sidlo'] === ['textovaAdresa' => 'Slavičín'],
            static fn (Request $request): bool => ! isset($request->data()['sidlo']),
        ]);
    }

    public function test_nothing_found_differs_from_the_register_not_answering(): void
    {
        Http::fake(['ares.gov.cz/*' => Http::sequence()
            ->push(['ekonomickeSubjekty' => []])
            ->push(['kod' => 'CHYBA_VSTUPU'], 400)
            ->push(['ekonomickeSubjekty' => [[...self::FIRM, 'ico' => '00000001']]])]);

        for ($asked = 0; $asked < 3; $asked++) {
            $this->ask(['organization_identifier' => '27074358'])->assertOk()->assertExactJson(['values' => null, 'notice' => 'V registru ARES se nic nenašlo.']);
        }
    }

    public function test_a_name_nothing_was_found_by_may_be_too_common(): void
    {
        Http::fake(['ares.gov.cz/*' => Http::response(['kod' => 'CHYBA_VSTUPU'], 400)]);

        $this->ask(['name' => 'Novák'])->assertJsonPath('notice', 'V registru ARES se nic nenašlo, nebo názvu odpovídá příliš mnoho subjektů. Zadejte IČO.');
    }

    public function test_what_is_not_a_text_is_refused(): void
    {
        $this->ask(['name' => "\xC3("])->assertUnprocessable();
        $this->actingAs($this->userWith('members.new'))->getJson('/app/v1/ares-subjects?name[]=a')->assertUnprocessable();
    }

    public function test_the_register_not_answering_is_said(): void
    {
        Http::fake(static fn (): never => throw new ConnectionException('timeout'));

        $this->ask(['organization_identifier' => '27074358'])->assertOk()
            ->assertExactJson(['values' => null, 'notice' => 'Registr ARES teď neodpovídá. Zkuste to později, nebo údaje vyplňte ručně.']);
    }

    public function test_only_who_adds_or_edits_a_member_asks(): void
    {
        Http::fake(['ares.gov.cz/*' => Http::response(['ekonomickeSubjekty' => []])]);

        $this->actingAs($this->userWith('members.view'))->getJson('/app/v1/ares-subjects?name=a')->assertForbidden();
        $this->actingAs($this->userWith('members.edit', 'members.organization_id.edit'))->getJson('/app/v1/ares-subjects?name=a')->assertOk();
    }

    /**
     * @param  array<string, string>  $question
     * @return TestResponse<Response>
     */
    private function ask(array $question): TestResponse
    {
        return $this->actingAs($this->userWith('members.new'))->getJson('/app/v1/ares-subjects?'.http_build_query($question));
    }
}
