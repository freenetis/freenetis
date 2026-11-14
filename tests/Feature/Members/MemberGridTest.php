<?php

declare(strict_types=1);

namespace Tests\Feature\Members;

use App\Models\Account;
use App\Models\AccountAttribute;
use App\Models\AddressPoint;
use App\Models\CommentsThread;
use App\Models\Member;
use App\Models\MembersWhitelist;
use App\Models\Sequence;
use App\Models\Street;
use App\Models\Town;
use App\Models\User;
use App\Support\Settings\Settings;
use App\Support\StringKeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `members/show_all` — co výpis členů ukazuje a komu.
 *
 * Ten, kdo se dívá, je uživatel nějakého člena, takže je jeho člen ve
 * výpisu taky; testy ho zakládají jednou a počítají s ním.
 */
class MemberGridTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    private ?User $reader = null;

    public function test_without_the_permission_the_list_is_refused(): void
    {
        $this->actingAs($this->userWith())->getJson('/app/v1/members/show_all')->assertForbidden();
    }

    public function test_it_lists_members_with_the_address_the_old_version_shows(): void
    {
        $town = Town::factory()->createOne(['town' => 'Slavičín', 'quarter' => 'Hrádek']);
        $street = Street::factory()->createOne(['town_id' => $town->id, 'street' => 'Osvobození']);
        $point = AddressPoint::factory()->createOne([
            'town_id' => $town->id,
            'street_id' => $street->id,
            'street_number' => '123/4',
        ]);
        $member = Member::factory()->createOne(['name' => 'Novákovi', 'address_point_id' => $point->id]);

        $this->list()
            ->assertOk()
            ->assertJsonPath('_view.name', 'show_all')
            ->assertJsonPath('data.table.data.id', 'members-show-all-grid')
            ->assertJsonPath('data.table.data.datasource.0.id', $member->id)
            ->assertJsonPath('data.table.data.datasource.0.name', 'Novákovi')
            ->assertJsonPath('data.table.data.datasource.0.street', 'Osvobození')
            ->assertJsonPath('data.table.data.datasource.0.street_number', '123/4')
            ->assertJsonPath('data.table.data.datasource.0.town', 'Slavičín')
            ->assertJsonPath('data.table.data.datasource.0.quarter', 'Hrádek');
    }

    /**
     * Řádek nese jen deklarované sloupce — a všechna pole, na která se
     * callbacky ptají.
     *
     * `balance_field` kreslí tlačítko „přidat komentář ke stavu“ jen
     * tehdy, když v řádku najde `member_id` jiné než 1 a k tomu
     * `a_comments_thread_id` nebo `aid`. Stará verze je posílá všechny
     * tři; bez nich tlačítko z výpisu tiše zmizí a nic to nehlásí.
     */
    public function test_the_row_carries_what_the_balance_cell_needs(): void
    {
        $member = Member::factory()->createOne();
        Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]),
            'comments_thread_id' => CommentsThread::factory(),
        ]);

        $row = $this->list()->json('data.table.data.datasource.0');

        $this->assertIsArray($row);
        $this->assertSame([
            'id', 'registration', 'type', 'type_name', 'name', 'street', 'street_number',
            'town', 'quarter', 'balance', 'a_comment', 'a_comments_thread_id', 'aid',
            'member_id', 'redirect', 'redirect_text', 'whitelisted', 'actions',
        ], array_keys($row));
        $this->assertSame($member->id, $row['member_id']);
    }

    /** Karta na telefonu má svoje sloty, nezávisle na tom, co si uživatel vybral. */
    public function test_the_list_says_which_columns_carry_the_record_on_a_phone(): void
    {
        $this->list()->assertJsonPath('data.table.data.mobile_layout', [
            'title' => ['column' => 'name'],
            'badges' => [['column' => 'type'], ['column' => 'redirect'], ['column' => 'whitelisted']],
            'meta' => [['column' => 'sequence_number'], ['column' => 'town'], ['column' => 'balance']],
        ]);
    }

    /** Číselné řady jsou nastavení: bez něj výpis dva sloupce nemá. */
    public function test_the_sequence_columns_arrive_only_with_the_setting(): void
    {
        $this->assertSame([], $this->fieldsNamed('sequence_id', 'sequence_number'));

        app(Settings::class)->set('member_sequence_numbers_enabled', true);

        $this->assertSame(['sequence_id', 'sequence_number'], $this->fieldsNamed('sequence_id', 'sequence_number'));
    }

    /**
     * V buňce číselné řady je její jméno a vede do jejího detailu.
     *
     * Stará verze to umí jako `order_link_field`; frontend na to potřebuje
     * `url` a `data_name`, jinak by v buňce bylo číslo.
     */
    public function test_the_sequence_cell_is_a_link_carrying_its_name(): void
    {
        app(Settings::class)->set('member_sequence_numbers_enabled', true);
        $sequence = Sequence::factory()->createOne(['name' => 'Řada A']);
        Member::factory()->createOne(['sequence_id' => $sequence->id, 'sequence_number' => 42]);

        $answer = $this->list();
        $field = $this->fieldCalled($answer, 'sequence_id');

        $this->assertSame('sequences/show', $field['url'] ?? null);
        $this->assertSame('sequence_name', $field['data_name'] ?? null);
        $this->assertSame('Řada A', $answer->json('data.table.data.datasource.0.sequence_name'));
    }

    /** Finance jsou modul: bez něj není ani zůstatek, ani cesta k převodům. */
    public function test_the_balance_and_the_way_to_transfers_go_with_the_finance_module(): void
    {
        $member = Member::factory()->createOne();
        Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]),
            'balance' => '125.50',
        ]);

        $this->assertSame(['balance'], $this->fieldsNamed('balance'));
        $this->assertSame('125.50', $this->list()->json('data.table.data.datasource.0.balance'));

        app(Settings::class)->set('finance_enabled', false);

        $this->assertSame([], $this->fieldsNamed('balance'));
    }

    public function test_the_whitelist_column_goes_with_the_notification_module(): void
    {
        $this->assertSame(['whitelisted'], $this->fieldsNamed('whitelisted'));

        app(Settings::class)->set('notification_enabled', false);

        $this->assertSame([], $this->fieldsNamed('whitelisted'));
    }

    public function test_the_redirection_column_goes_with_its_setting(): void
    {
        $this->assertSame(['redirect'], $this->fieldsNamed('redirect'));

        app(Settings::class)->set('redirection_enabled', false);

        $this->assertSame([], $this->fieldsNamed('redirect'));
    }

    /**
     * Sloupec vypnutého modulu se nedeklaruje, takže se podle něj nedá ani
     * filtrovat — filtr smí jmenovat jen deklarovaný sloupec (5.2.4).
     */
    public function test_a_filter_on_a_column_the_module_turned_off_is_refused(): void
    {
        app(Settings::class)->set('finance_enabled', false);

        $this->filtered('balance', 'gt', 0)
            ->assertOk()
            ->assertJsonPath('data.table.data.incomplete_filter.0.reason', 'takový sloupec grid neposílá');
    }

    public function test_a_reader_gets_neither_the_add_button_nor_the_delete_action(): void
    {
        $answer = $this->list();

        $this->assertSame([], array_filter(
            (array) $answer->json('data.table.data.buttons'),
            static fn (mixed $button): bool => is_array($button) && $button['uri'] === 'members/add',
        ));
        $this->assertSame(['members/show'], $this->actionTargets($answer));
    }

    public function test_an_administrator_gets_the_add_button_and_the_exports(): void
    {
        $admin = $this->userWith('members.view', 'members.new', 'accounts.transfers.view', 'notifications.members.new');

        $buttons = (array) $this->actingAs($admin)->getJson('/app/v1/members/show_all')->json('data.table.data.buttons');

        $this->assertSame(
            ['members/add', 'export/vcard/members', 'export/csv/members', 'notifications/members'],
            array_map(static fn (mixed $button): mixed => is_array($button) ? $button['uri'] : null, $buttons),
        );
    }

    public function test_someone_who_may_see_transfers_gets_the_way_to_the_members_account(): void
    {
        $member = Member::factory()->createOne();
        $account = Account::factory()->createOne([
            'member_id' => $member->id,
            'account_attribute_id' => AccountAttribute::factory()->createOne(['id' => AccountAttribute::CREDIT]),
        ]);
        $reader = $this->userWith('members.view', 'accounts.transfers.view');

        $answer = $this->actingAs($reader)->getJson('/app/v1/members/show_all');

        $this->assertSame(
            ['members/show', 'transfers/show_by_account'],
            $this->actionTargets($answer),
        );
        $this->assertSame(
            'transfers/show_by_account/'.$account->id,
            $answer->json('data.table.data.datasource.0.actions.1.url'),
        );
    }

    /**
     * Velká instalace si tabulku nechá skrytou, dokud se uživatel nezeptá
     * (#442) — a exporty, které by nad ní nic neznamenaly, s ní.
     */
    public function test_with_the_setting_on_the_first_load_lists_nothing(): void
    {
        app(Settings::class)->set('grid_hide_on_first_load', true);

        $this->list()
            ->assertOk()
            ->assertJsonCount(0, 'data.table.data.datasource')
            ->assertJsonCount(0, 'data.table.data.buttons');

        $this->filtered('id', 'gte', 1)
            ->assertJsonCount(1, 'data.table.data.datasource')
            ->assertJsonCount(2, 'data.table.data.buttons');
    }

    /**
     * Přidat člena jde i nad skrytou tabulkou.
     *
     * Stará verze drží tlačítka pro přidání mimo `hide_grid` a uvnitř má
     * jen exporty (`members.php:148` proti `:188`) — jinak by správce na
     * velké instalaci neměl jak člena založit, dokud něco nevyfiltruje.
     */
    public function test_adding_a_member_survives_the_hidden_grid(): void
    {
        app(Settings::class)->set('grid_hide_on_first_load', true);
        $admin = $this->userWith('members.view', 'members.new');

        $buttons = (array) $this->actingAs($admin)->getJson('/app/v1/members/show_all')
            ->json('data.table.data.buttons');

        $this->assertSame(
            ['members/add'],
            array_map(static fn (mixed $button): mixed => is_array($button) ? $button['uri'] : null, $buttons),
        );
    }

    /** Filtr na bílou listinu měla stará verze taky (`members.php:4746`). */
    public function test_the_whitelist_can_be_filtered_on(): void
    {
        $member = Member::factory()->createOne();
        MembersWhitelist::factory()->createOne([
            'member_id' => $member->id,
            'permanent' => true,
            'since' => now()->subDay(),
            'until' => now()->addDay(),
        ]);

        $answer = $this->filtered('whitelisted', 'eq', 1);

        $answer->assertOk()->assertJsonCount(1, 'data.table.data.datasource');
        $answer->assertJsonPath('data.table.data.datasource.0.id', $member->id);
    }

    /**
     * Hodnota, kterou sloupec mít nemůže, je odmítnutá podmínka, ne chyba
     * serveru.
     *
     * Podmínka chodí z adresy i z uloženého pohledu, který se mezitím se
     * sloupcem rozešel, a jde do dotazu jako vázaná hodnota: `id` rovno
     * `abc` je `SQLSTATE 22P02`. `incomplete_filter` je přesně na to.
     */
    public function test_a_value_the_column_cannot_hold_is_refused_instead_of_failing(): void
    {
        $wrong = [
            ['id', 'eq', 'abc'],
            ['type', 'eq', 'abc'],
            ['whitelisted', 'eq', 'abc'],
            ['redirect_types', 'has_any', 'abc'],
            ['entrance_date', 'eq', 'abc'],
            // Co `is_numeric()` a `strtotime()` berou a sloupec ne:
            // mocnina mimo rozsah, neexistující den, posuvné „zítra“
            // a časové razítko jako `@123`.
            ['id', 'eq', '99999999999999999999'],
            ['redirect_types', 'has_any', '1.5'],
            ['entrance_date', 'eq', '2026-02-30'],
            ['entrance_date', 'eq', 'tomorrow'],
            ['entrance_date', 'eq', '@123'],
        ];

        foreach ($wrong as [$field, $operator, $value]) {
            $answer = $this->filtered($field, $operator, $value);

            $answer->assertOk()->assertJsonCount(1, 'data.table.data.incomplete_filter');
            $answer->assertJsonPath('data.table.data.incomplete_filter.0.condition.field', $field);
        }
    }

    /** A co sloupec unese, projít musí — jinak by pojistka brala i poctivé dotazy. */
    public function test_a_value_the_column_can_hold_goes_through(): void
    {
        $right = [
            ['id', 'eq', 1],
            ['balance', 'gt', '12.50'],
            ['entrance_date', 'eq', '2026-03-15'],
            ['registration', 'eq', 't'],
            ['town', 'eq', 'Luhačovice'],
            ['redirect_types', 'has_any', 3],
        ];

        foreach ($right as [$field, $operator, $value]) {
            $this->filtered($field, $operator, $value)
                ->assertOk()
                ->assertJsonCount(0, 'data.table.data.incomplete_filter');
        }
    }

    /**
     * Člen bez ulice, bez města, bez účtu a bez uživatele je pořád řádek.
     *
     * Přípojné místo i město mít musí (`NOT NULL`), ale ulici, číslo,
     * účet ani uživatele ne — a výpis stojí na samých levých spojeních,
     * takže se na takovém členovi pozná, jestli některé z nich řádek
     * nezahodí.
     */
    public function test_a_member_with_nothing_attached_is_still_listed(): void
    {
        $member = Member::factory()->createOne([
            'address_point_id' => AddressPoint::factory()->createOne([
                'street_id' => null,
                'street_number' => null,
            ]),
        ]);

        $this->list()
            ->assertOk()
            ->assertJsonPath('data.table.data.datasource.0.id', $member->id)
            ->assertJsonPath('data.table.data.datasource.0.street', null)
            ->assertJsonPath('data.table.data.datasource.0.street_number', null)
            ->assertJsonPath('data.table.data.datasource.0.balance', null)
            ->assertJsonPath('data.table.data.datasource.0.whitelisted', 0);
    }

    public function test_an_empty_list_is_an_empty_list(): void
    {
        $this->filtered('id', 'gt', 100000)
            ->assertOk()
            ->assertJsonCount(0, 'data.table.data.datasource')
            ->assertJsonPath('data.table.data.paginator.total_items', 0);
    }

    public function test_a_deleted_member_is_not_in_the_list(): void
    {
        $member = Member::factory()->createOne();

        $this->list()->assertJsonCount(2, 'data.table.data.datasource');

        $member->delete();

        $this->list()->assertJsonCount(1, 'data.table.data.datasource');
    }

    public function test_the_page_has_the_shape_the_frontend_has_frozen(): void
    {
        Member::factory()->createOne();

        ContractSchema::assertMatches('page', (string) $this->list()->getContent());
    }

    /** @return list<string> */
    private function fieldsNamed(string ...$wanted): array
    {
        $fields = (array) $this->list()->json('data.table.data.fields');

        return array_values(array_filter(
            array_map(
                static fn (mixed $field): string => is_array($field) && is_string($field['name'] ?? null) ? $field['name'] : '',
                $fields,
            ),
            static fn (string $name): bool => in_array($name, $wanted, true),
        ));
    }

    /**
     * @param  TestResponse<JsonResponse>  $answer
     * @return array<string, mixed>
     */
    private function fieldCalled(TestResponse $answer, string $name): array
    {
        foreach ((array) $answer->json('data.table.data.fields') as $field) {
            if (is_array($field) && ($field['name'] ?? null) === $name) {
                return StringKeys::of($field);
            }
        }

        return [];
    }

    /**
     * @param  TestResponse<JsonResponse>  $answer
     * @return list<string>
     */
    private function actionTargets(TestResponse $answer): array
    {
        return array_values(array_map(
            static fn (mixed $action): string => is_array($action) && is_string($action['url'] ?? null)
                ? dirname($action['url'])
                : '',
            (array) $answer->json('data.table.data.datasource.0.actions'),
        ));
    }

    /** @return TestResponse<JsonResponse> */
    private function list(string $query = ''): TestResponse
    {
        return $this->actingAs($this->reader())->getJson('/app/v1/members/show_all'.$query);
    }

    /** @return TestResponse<JsonResponse> */
    private function filtered(string $field, string $operator, mixed $value): TestResponse
    {
        return $this->list('?'.http_build_query([
            'g' => ['members-show-all-grid' => ['filter' => [
                'match' => 'all',
                'conditions' => [['field' => $field, 'op' => $operator, 'value' => $value]],
            ]]],
        ]));
    }

    private function reader(): User
    {
        return $this->reader ??= $this->userWith('members.view');
    }
}
