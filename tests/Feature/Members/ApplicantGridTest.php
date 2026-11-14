<?php

declare(strict_types=1);

namespace Tests\Feature\Members;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\AddressPoint;
use App\Models\Member;
use App\Models\Town;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `members/applicants` — zájemci o členství.
 */
class ApplicantGridTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    private ?User $reader = null;

    public function test_without_the_permission_the_list_is_refused(): void
    {
        $this->actingAs($this->userWith())->getJson('/app/v1/members/applicants')->assertForbidden();
    }

    /** Výpis je zúžený na typ „zájemce“, takže členy neukazuje. */
    public function test_only_applicants_are_listed(): void
    {
        $applicant = Member::factory()->createOne(['type' => Member::APPLICANT, 'name' => 'Zájemce']);
        Member::factory()->createOne(['type' => 2, 'name' => 'Řádný člen']);

        $this->list()
            ->assertOk()
            ->assertJsonPath('data.table.data.id', 'members-applicants-grid')
            ->assertJsonCount(1, 'data.table.data.datasource')
            ->assertJsonPath('data.table.data.datasource.0.id', $applicant->id)
            ->assertJsonPath('data.table.data.datasource.0.name', 'Zájemce');
    }

    /**
     * Zúžení je uvnitř odvozené tabulky, takže ho filtr nerozšíří.
     *
     * Uložený pohled ani adresa v prohlížeči nesmí z výpisu zájemců udělat
     * výpis všech členů (5.2.4).
     */
    public function test_a_filter_cannot_widen_the_list_to_every_member(): void
    {
        Member::factory()->createOne(['type' => Member::APPLICANT]);
        Member::factory()->createOne(['type' => 2]);

        $this->list('?'.http_build_query([
            'g' => ['members-applicants-grid' => ['filter' => [
                'match' => 'any',
                'conditions' => [['field' => 'id', 'op' => 'gte', 'value' => 1]],
            ]]],
        ]))->assertJsonCount(1, 'data.table.data.datasource');
    }

    /**
     * Datum a čas odcházejí tak, jak je posílala stará verze — tvarem
     * i hodinou.
     *
     * Buňka bez callbacku hodnotu jen vypíše, takže Eloquentní
     * `2026-03-01T08:30:00.000000Z` by se v tabulce ukázal i s těmi
     * mikrosekundami. Hodina je pražská: uloženo je v UTC, ale stará
     * verze psala i zobrazovala pražský čas, a nová taky: `app.timezone`
     * i sezení Postgresu jsou `Europe/Prague`, takže se 8:30 zapíše jako
     * okamžik 7:30 UTC a přečte zase jako 8:30. Čtení se o pásmo sezení
     * neopírá — `serializeDate()` převádí výslovně.
     */
    public function test_the_list_carries_the_dates_and_the_comment_the_old_version_shows(): void
    {
        $town = Town::factory()->createOne(['town' => 'Luhačovice']);
        $point = AddressPoint::factory()->createOne(['town_id' => $town->id, 'street_number' => '7']);

        Member::factory()->createOne([
            'type' => Member::APPLICANT,
            'address_point_id' => $point->id,
            'applicant_registration_datetime' => '2026-03-01 08:30:00',
            'applicant_connected_from' => '2026-03-15',
            'comment' => 'Chce připojit chalupu',
            'registration' => true,
        ]);

        $this->list()
            ->assertJsonPath('data.table.data.datasource.0.town', 'Luhačovice')
            ->assertJsonPath('data.table.data.datasource.0.street_number', '7')
            ->assertJsonPath('data.table.data.datasource.0.applicant_connected_from', '2026-03-15')
            ->assertJsonPath(
                'data.table.data.datasource.0.applicant_registration_datetime',
                '2026-03-01 08:30:00',
            )
            ->assertJsonPath('data.table.data.datasource.0.comment', 'Chce připojit chalupu')
            ->assertJsonPath('data.table.data.datasource.0.registration', true);
    }

    /**
     * Řádek nese jen deklarované sloupce.
     *
     * Dotaz staré verze vybírá i účet, jeho variabilní symboly a
     * komentáře, ale její grid pro ně nemá sloupec — čtyři spojení za
     * hodnoty, které nikdo neuvidí. Tady tím pádem nejsou vůbec.
     */
    public function test_the_row_carries_nothing_the_list_does_not_show(): void
    {
        $applicant = Member::factory()->createOne(['type' => Member::APPLICANT]);
        Account::factory()->createOne([
            'member_id' => $applicant->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => 311000]),
            'balance' => '40.00',
        ]);

        $row = $this->list()->json('data.table.data.datasource.0');

        $this->assertIsArray($row);
        $this->assertSame([
            'id', 'name', 'street', 'street_number', 'town',
            'applicant_registration_datetime', 'applicant_connected_from',
            'registration', 'comment', 'actions',
        ], array_keys($row));
    }

    public function test_the_page_says_what_the_actions_in_it_do(): void
    {
        $this->list()->assertJsonPath('data.description', [
            'Registered applicants can be approved using action button (placed in each line).',
            'Delete applicants for refusing of their request.',
        ]);
    }

    public function test_a_reader_gets_only_the_action_that_shows_the_applicant(): void
    {
        Member::factory()->createOne(['type' => Member::APPLICANT, 'registration' => true]);

        $this->assertSame(['members/show'], $this->actionTargets($this->list()));
    }

    /** Schválit jde zájemce, který podal přihlášku — a jen on. */
    public function test_approving_is_offered_only_where_the_application_arrived(): void
    {
        Member::factory()->createOne(['type' => Member::APPLICANT, 'registration' => true]);
        Member::factory()->createOne(['type' => Member::APPLICANT, 'registration' => false]);
        $admin = $this->userWith('members.view', 'members.edit', 'members.delete');

        $rows = (array) $this->actingAs($admin)->getJson('/app/v1/members/applicants')
            ->json('data.table.data.datasource');

        $this->assertSame(
            ['members/show', 'members/approve_applicant', 'members/delete_applicant'],
            $this->targetsOfRow($rows[0] ?? null),
        );
        $this->assertSame(
            ['members/show', 'members/delete_applicant'],
            $this->targetsOfRow($rows[1] ?? null),
        );
    }

    public function test_the_page_has_the_shape_the_frontend_has_frozen(): void
    {
        Member::factory()->createOne(['type' => Member::APPLICANT]);

        ContractSchema::assertMatches('page', (string) $this->list()->getContent());
    }

    /**
     * @param  TestResponse<JsonResponse>  $answer
     * @return list<string>
     */
    private function actionTargets(TestResponse $answer): array
    {
        return $this->targetsOfRow($answer->json('data.table.data.datasource.0'));
    }

    /** @return list<string> */
    private function targetsOfRow(mixed $row): array
    {
        return array_values(array_map(
            static fn (mixed $action): string => is_array($action) && is_string($action['url'] ?? null)
                ? dirname($action['url'])
                : '',
            is_array($row) ? (array) ($row['actions'] ?? []) : [],
        ));
    }

    /** @return TestResponse<JsonResponse> */
    private function list(string $query = ''): TestResponse
    {
        return $this->actingAs($this->reader())->getJson('/app/v1/members/applicants'.$query);
    }

    private function reader(): User
    {
        return $this->reader ??= $this->userWith('members.view');
    }
}
