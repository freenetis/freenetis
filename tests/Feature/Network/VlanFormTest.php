<?php

declare(strict_types=1);

namespace Tests\Feature\Network;

use App\Models\User;
use App\Models\Vlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\Support\ContractSchema;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `vlans/add` — první skutečný formulář nové verze (DoD fáze 2), věrně
 * podle `Vlans_Controller::add`. Neprošlý formulář se vrací celý znovu,
 * s tím, co uživatel napsal, a s chybou u pole — tak ho frontend kreslí.
 */
class VlanFormTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->userWith('vlans.vlan.view', 'vlans.vlan.new');
    }

    public function test_without_the_permission_the_form_is_refused(): void
    {
        $this->actingAs($this->userWith('vlans.vlan.view'))->getJson('/app/v1/vlans/add')->assertForbidden();
        $this->actingAs($this->userWith('vlans.vlan.view'))->postJson('/app/v1/vlans/add', [])->assertForbidden();
    }

    public function test_the_form_carries_the_rules_of_the_old_version(): void
    {
        $answer = $this->actingAs($this->user)->getJson('/app/v1/vlans/add')->assertOk();

        ContractSchema::assertMatches('page', (string) $answer->getContent());
        $answer->assertJsonPath('_view.name', 'form')
            ->assertJsonPath('data.form._instance', 'Forge')
            ->assertJsonPath('data.form.data.inputs.0.children.0.rules', ['required', 'length[3,250]'])
            ->assertJsonPath('data.form.data.inputs.0.children.1.rules', ['required', 'valid_digit'])
            ->assertJsonPath('data.form.data.inputs.0.children.2.rules', ['length[0,254]']);
    }

    public function test_a_valid_vlan_is_saved_and_the_reader_goes_to_its_detail(): void
    {
        $answer = $this->submit(['name' => 'Klienti', 'tag_802_1q' => '100', 'comment' => ''])->assertOk();

        $vlan = Vlan::query()->sole();
        $this->assertSame(100, $vlan->tag_802_1q);
        $this->assertNull($vlan->comment);

        ContractSchema::assertMatches('redirectOnly', (string) $answer->getContent());
        $answer->assertJsonPath('data.redirect', 'vlans/show/'.$vlan->id)
            ->assertJsonPath('_global.status_messages.0.message', 'VLAN byl úspěšně uložen.');
    }

    public function test_an_incomplete_form_comes_back_with_what_was_typed_and_the_rule_that_failed(): void
    {
        $answer = $this->submit(['name' => 'Klienti', 'tag_802_1q' => ''])->assertUnprocessable();

        ContractSchema::assertMatches('page', (string) $answer->getContent());
        $answer->assertJsonPath('data.form.data.inputs.0.children.0.data.value', 'Klienti')
            ->assertJsonPath('data.form.data.inputs.0.children.0.error_messages', [])
            ->assertJsonPath('data.form.data.inputs.0.children.1.errors', ['required'])
            ->assertJsonPath('data.form.data.inputs.0.children.1.is_valid', false);
        $this->assertSame(0, Vlan::query()->count());
    }

    public function test_a_tag_that_is_not_a_number_is_refused_before_it_reaches_the_database(): void
    {
        $this->submit(['name' => 'Klienti', 'tag_802_1q' => 'abc'])
            ->assertUnprocessable()
            ->assertJsonPath('data.form.data.inputs.0.children.1.errors', ['valid_digit']);
    }

    public function test_a_tag_that_is_taken_says_so_in_the_readers_language(): void
    {
        Vlan::factory()->createOne(['tag_802_1q' => 100]);

        $this->submit(['name' => 'Klienti', 'tag_802_1q' => '100'])
            ->assertUnprocessable()
            ->assertJsonPath('data.form.data.inputs.0.children.1.error_messages', ['Již existuje nějaký VLAN s tímto tagem.']);
    }

    public function test_a_name_shorter_than_three_letters_is_refused(): void
    {
        $this->submit(['name' => 'ab', 'tag_802_1q' => '5'])
            ->assertUnprocessable()
            ->assertJsonPath('data.form.data.inputs.0.children.0.errors', ['min_length']);
    }

    /**
     * @param  array<string, string>  $values
     * @return TestResponse<JsonResponse>
     */
    private function submit(array $values): TestResponse
    {
        return $this->actingAs($this->user)
            ->withHeader('Accept-Language', 'cs')
            ->postJson('/app/v1/vlans/add', $values);
    }
}
