<?php

declare(strict_types=1);

namespace Tests\Feature\Users;

use App\Models\Contact;
use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\User;
use App\Support\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `users/show_all` — výpis uživatelů podle `Users_Controller::show_all`.
 *
 * Ten, kdo se dívá, je sám uživatel, takže je ve výpisu taky; testy ho
 * proto zakládají jednou a počítají s ním.
 */
class UserGridTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    private ?User $reader = null;

    public function test_without_the_permission_the_list_is_refused(): void
    {
        $this->actingAs($this->userWith())->getJson('/app/v1/users/show_all')->assertForbidden();
    }

    public function test_it_lists_users_with_the_name_of_their_member(): void
    {
        $member = Member::factory()->createOne(['name' => 'Novákovi']);
        $listed = User::factory()->createOne([
            'member_id' => $member->id,
            'surname' => 'Novák',
            'name' => 'Jan',
        ]);

        $this->list()
            ->assertOk()
            ->assertJsonPath('_view.name', 'show_all')
            ->assertJsonPath('data.table.data.id', 'users-show-all-grid')
            ->assertJsonPath('data.table.data.datasource.0.id', $listed->id)
            ->assertJsonPath('data.table.data.datasource.0.surname', 'Novák')
            ->assertJsonPath('data.table.data.datasource.0.member_name', 'Novákovi')
            ->assertJsonPath('data.table.data.datasource.0.member_id', $member->id);
    }

    /**
     * Díra z kapitoly 5.2: stará verze posílá heslo i aplikační heslo.
     *
     * `SELECT u.*` a serializace celého řádku ORM znamenají, že je v JSONu
     * výpisu najde každý, kdo smí vidět seznam uživatelů. Test se dívá do
     * celé odpovědi, ne jen do sloupců — kdyby se heslo dostalo do
     * odpovědi jinou cestou (relací, `reads()`), kontrola sloupců by
     * mlčela.
     */
    public function test_the_list_carries_neither_password_nor_application_password(): void
    {
        User::factory()->createOne([
            'member_id' => Member::factory(),
            'password' => 'tajne-heslo-v-hashi',
            'application_password' => 'otevrene-aplikacni-heslo',
        ]);

        $answer = (string) $this->list()->getContent();

        $this->assertStringNotContainsString('tajne-heslo-v-hashi', $answer);
        $this->assertStringNotContainsString('otevrene-aplikacni-heslo', $answer);
        $this->assertStringNotContainsString('application_password', $answer);
        $this->assertStringNotContainsString('password', $answer);
    }

    public function test_it_sorts_by_surname_when_asked(): void
    {
        foreach (['Zeman', 'Adam'] as $surname) {
            User::factory()->createOne(['member_id' => Member::factory(), 'surname' => $surname]);
        }

        $this->list('?g[users-show-all-grid][sort]=surname&g[users-show-all-grid][dir]=asc')
            ->assertJsonPath('data.table.data.datasource.0.surname', 'Adam');
    }

    /** Jméno člena je ze spojené tabulky, takže nekvalifikované by Postgres odmítl. */
    public function test_filtering_by_the_members_name_narrows_the_list(): void
    {
        $wanted = Member::factory()->createOne(['name' => 'Svobodovi']);
        $other = Member::factory()->createOne(['name' => 'Dvořákovi']);
        User::factory()->createOne(['member_id' => $wanted->id, 'surname' => 'Svoboda']);
        User::factory()->createOne(['member_id' => $other->id, 'surname' => 'Dvořák']);

        $answer = $this->filtered('member_name', 'contains', 'svobod');

        $answer->assertOk()->assertJsonCount(1, 'data.table.data.datasource');
        $answer->assertJsonPath('data.table.data.datasource.0.surname', 'Svoboda');
    }

    /**
     * Stará verze vybere přes `GROUP BY u.id` jeden náhodný kontakt, takže
     * filtr druhý e-mail uživatele nenajde. Slitý řetězec najde oba.
     */
    public function test_filtering_by_a_second_e_mail_finds_the_user_too(): void
    {
        $listed = User::factory()->createOne(['member_id' => Member::factory()]);

        foreach (['prvni@example.org', 'druhy@example.org'] as $value) {
            $this->giveContact($listed, Contact::EMAIL, $value);
        }

        $answer = $this->filtered('email', 'contains', 'druhy@');

        $answer->assertOk()->assertJsonCount(1, 'data.table.data.datasource');
        $answer->assertJsonPath('data.table.data.datasource.0.id', $listed->id);
    }

    public function test_a_phone_contact_does_not_answer_a_filter_on_e_mail(): void
    {
        $listed = User::factory()->createOne(['member_id' => Member::factory()]);
        $this->giveContact($listed, Contact::PHONE, '+420777111222');

        $this->filtered('email', 'contains', '420777')->assertJsonCount(0, 'data.table.data.datasource');
        $this->filtered('phone', 'contains', '420777')->assertJsonCount(1, 'data.table.data.datasource');
    }

    /**
     * Uživatele bez e-mailu „neobsahuje“ nesmí vyhodit.
     *
     * Stará verze vybírá `IFNULL(email.value,'')`, takže prázdný řetězec
     * podmínce vyhoví a uživatel ve výpisu zůstane; `NULL NOT ILIKE`
     * je `NULL` a vyhodil by ho.
     */
    public function test_a_user_with_no_e_mail_survives_a_not_contains_filter(): void
    {
        $withMail = User::factory()->createOne(['member_id' => Member::factory()]);
        $this->giveContact($withMail, Contact::EMAIL, 'kdosi@example.org');

        $answer = $this->filtered('email', 'not_contains', 'kdosi');

        $answer->assertOk()->assertJsonCount(1, 'data.table.data.datasource');
        $answer->assertJsonPath('data.table.data.datasource.0.id', $this->reader()->id);
    }

    /** A „je prázdné" ho najít musí — ve staré verzi je to `LIKE ""` nad `IFNULL(…,'')`. */
    public function test_a_user_with_no_e_mail_is_what_the_empty_filter_finds(): void
    {
        $withMail = User::factory()->createOne(['member_id' => Member::factory()]);
        $this->giveContact($withMail, Contact::EMAIL, 'kdosi@example.org');

        $answer = $this->filtered('email', 'is_null', null);

        $answer->assertOk()->assertJsonCount(1, 'data.table.data.datasource');
        $answer->assertJsonPath('data.table.data.datasource.0.id', $this->reader()->id);
    }

    public function test_the_filter_can_pick_main_users_from_the_others(): void
    {
        User::factory()->createOne(['member_id' => Member::factory(), 'type' => UserKind::Other]);

        $this->filtered('type', 'eq', UserKind::Other->value)
            ->assertJsonCount(1, 'data.table.data.datasource');

        $this->filtered('type', 'eq', UserKind::MainUser->value)
            ->assertJsonCount(1, 'data.table.data.datasource');
    }

    /** Smazaný uživatel ve výpisu není, i když dotaz stojí na odvozené tabulce. */
    public function test_a_deleted_user_is_not_in_the_list(): void
    {
        $listed = User::factory()->createOne(['member_id' => Member::factory()]);

        $this->list()->assertJsonCount(2, 'data.table.data.datasource');

        $listed->delete();

        $this->list()->assertJsonCount(1, 'data.table.data.datasource');
    }

    public function test_a_reader_gets_only_the_action_that_shows_the_user(): void
    {
        $actions = $this->list()->json('data.table.data.datasource.0.actions');

        $this->assertIsArray($actions);
        $this->assertSame(['users/show'], array_map(
            static fn (mixed $action): string => is_array($action) && is_string($action['url'] ?? null) ? dirname($action['url']) : '',
            $actions,
        ));
    }

    public function test_someone_who_may_see_devices_gets_the_way_to_them(): void
    {
        $reader = $this->userWith('users.view', 'devices.view');

        $this->actingAs($reader)->getJson('/app/v1/users/show_all')
            ->assertJsonCount(2, 'data.table.data.datasource.0.actions')
            ->assertJsonPath(
                'data.table.data.datasource.0.actions.1.url',
                'devices/show_by_user/'.$reader->id,
            );
    }

    /** Práce jsou modul: bez něj se akce nenabízí ani tomu, kdo na ni má právo. */
    public function test_works_stay_out_of_the_actions_while_the_module_is_off(): void
    {
        $reader = $this->userWith('users.view', 'works.work.view');

        $this->actingAs($reader)->getJson('/app/v1/users/show_all')
            ->assertJsonCount(1, 'data.table.data.datasource.0.actions');

        app(Settings::class)->set('approval_enabled', true);
        app(Settings::class)->set('works_enabled', true);

        $this->actingAs($reader)->getJson('/app/v1/users/show_all')
            ->assertJsonCount(2, 'data.table.data.datasource.0.actions');
    }

    /**
     * Na velké instalaci si správce nechá tabulku skrytou, dokud se
     * uživatel nezeptá (#442) — a export, který by nad ní nic neznamenal,
     * se s ní skryje taky.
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
            ->assertJsonCount(1, 'data.table.data.buttons');
    }

    public function test_the_page_has_the_shape_the_frontend_has_frozen(): void
    {
        ContractSchema::assertMatches('page', (string) $this->list()->getContent());
    }

    private function giveContact(User $user, int $type, string $value): void
    {
        $contact = Contact::factory()->createOne(['type' => $type, 'value' => $value]);

        DB::table('users_contacts')->insert([
            'user_id' => $user->id,
            'contact_id' => $contact->id,
            'mail_redirection' => false,
        ]);
    }

    /** @return TestResponse<JsonResponse> */
    private function list(string $query = ''): TestResponse
    {
        return $this->actingAs($this->reader())->getJson('/app/v1/users/show_all'.$query);
    }

    /** @return TestResponse<JsonResponse> */
    private function filtered(string $field, string $operator, mixed $value): TestResponse
    {
        return $this->list('?'.http_build_query([
            'g' => ['users-show-all-grid' => ['filter' => [
                'match' => 'all',
                'conditions' => [['field' => $field, 'op' => $operator, 'value' => $value]],
            ]]],
        ]));
    }

    private function reader(): User
    {
        return $this->reader ??= $this->userWith('users.view');
    }
}
