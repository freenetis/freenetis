<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Ui\Form\FieldType;
use App\Ui\Form\FormDefinition;
use App\Ui\Form\RuleTranslator;
use Tests\Support\ContractSchema;
use Tests\Support\PayloadReader;
use Tests\TestCase;

/**
 * Formulář jako metadata a `FormRequest` jako jediný zdroj pravdy
 * o validaci (kapitola 5.2).
 *
 * Stará verze má pravidla ručně psaná v controlleru **a ještě jednou**
 * ve frontendu, takže se tiše rozcházejí.
 */
class FormContractTest extends TestCase
{
    private function form(): FormDefinition
    {
        $form = FormDefinition::withRules([
            'name' => ['required', 'string', 'min:1', 'max:60'],
            'email' => ['nullable', 'email'],
            'type' => ['required', 'in:1,2,3'],
            'password' => ['required', 'string', 'min:8'],
            'password_again' => ['required', 'same:password'],
            'speed' => ['required', 'integer'],
        ], 'members/add');

        $form->group('Základní údaje');
        $form->field('name')->label('Jméno');
        $form->field('email')->label('E-mail')->help('Kontaktní e-mail');
        $form->field('type', FieldType::Dropdown)->label('Typ člena')->options([1 => 'Řádný']);
        $form->hidden('member_id', 0);

        return $form->submit('Uložit');
    }

    public function test_the_payload_has_the_shape_the_frontend_has_frozen(): void
    {
        ContractSchema::assertMatches('forge', json_encode($this->form()->toUiArray()));
        ContractSchema::assertMatches('wrappedForge', json_encode($this->form()->wrapped()->toUiArray()));
    }

    public function test_a_rule_written_once_in_the_request_reaches_the_browser(): void
    {
        $this->assertSame(
            ['required', 'length[1,60]'],
            RuleTranslator::of(['required', 'string', 'min:1', 'max:60'])['rules'],
        );
        $this->assertSame(['valid_email'], RuleTranslator::of(['nullable', 'email'])['rules']);
        $this->assertSame(['required', 'allow[1,2,3]'], RuleTranslator::of(['required', 'in:1,2,3'])['rules']);
        $this->assertSame(['valid_digit'], RuleTranslator::of(['integer'])['rules']);
        $this->assertSame(['valid_numeric'], RuleTranslator::of(['numeric'])['rules']);
    }

    /** `matches` je vedle pravidel, protože se ptá jiného pole. */
    public function test_a_field_that_has_to_equal_another_names_it_rather_than_describing_it(): void
    {
        $translated = RuleTranslator::of(['required', 'same:password']);

        $this->assertSame(['required'], $translated['rules']);
        $this->assertSame(['password'], $translated['matches']);
    }

    /**
     * `length[n]` je přesná délka, ne minimum — kdyby se minimum bez
     * maxima poslalo takhle, prohlížeč by odmítal všechno delší.
     */
    public function test_a_minimum_without_a_maximum_is_left_to_the_server(): void
    {
        $this->assertSame(['required'], RuleTranslator::of(['required', 'min:8'])['rules']);
        $this->assertSame(['length[0,30]'], RuleTranslator::of(['max:30'])['rules']);
    }

    /**
     * Na čísle je `max` hranice hodnoty, ne délky.
     *
     * `length[0,4094]` by u VLAN tagu pustilo `99999` a hlídalo počet
     * znaků; token pro rozsah kontrakt nemá, takže pravidlo zůstane na
     * serveru.
     */
    public function test_a_limit_on_a_number_is_not_sent_as_a_length(): void
    {
        foreach ([['integer', 'max:4094'], ['numeric', 'min:1', 'max:4094']] as $rules) {
            $lengths = array_values(array_filter(
                RuleTranslator::of($rules)['rules'],
                static fn (string $token): bool => str_starts_with($token, 'length['),
            ));

            $this->assertSame([], $lengths, implode(' + ', $rules).' poslalo délku.');
        }
    }

    public function test_every_rule_the_translator_can_send_is_one_the_browser_knows(): void
    {
        $known = json_decode((string) file_get_contents(__DIR__.'/../../Contract/frontend-rules.json'), true);
        $this->assertIsArray($known);

        $names = array_map(static fn (mixed $one): string => is_string($one) ? $one : '', $known);
        $emitted = [];

        foreach ([['required'], ['numeric'], ['integer'], ['email'], ['url'], ['ip'],
            ['mac_address'], ['in:a,b'], ['min:1', 'max:5'], ['max:5']] as $rules) {
            foreach (RuleTranslator::of($rules)['rules'] as $token) {
                $emitted[] = (string) strtok($token, '[');
            }
        }

        $this->assertSame([], array_values(array_diff(array_unique($emitted), $names)));
    }

    public function test_a_rule_with_no_counterpart_is_not_invented(): void
    {
        $translated = RuleTranslator::of(['required', 'gps_coordinates', 'valid_azimuth_like']);

        $this->assertSame(['required'], $translated['rules']);
    }

    public function test_fields_of_a_group_travel_inside_it(): void
    {
        $reader = PayloadReader::of($this->form()->toUiArray());

        $this->assertSame('group', $reader->at('inputs.0.data.type'));
        $this->assertCount(3, $reader->listAt('inputs.0.children'));
        $this->assertSame('name', $reader->at('inputs.0.children.0.data.name'));
    }

    public function test_a_hidden_field_travels_apart_from_the_visible_ones(): void
    {
        $reader = PayloadReader::of($this->form()->toUiArray());

        $this->assertCount(1, $reader->listAt('hidden'));
        $this->assertSame('member_id', $reader->at('hidden.0.data.name'));
    }

    public function test_the_form_says_where_it_submits_and_with_what_button(): void
    {
        $reader = PayloadReader::of($this->form()->toUiArray());

        $this->assertSame(
            ['action' => 'members/add', 'method' => 'post', 'class' => 'form'],
            $reader->objectAt('attr'),
        );
        $this->assertSame('submit', $reader->at('inputs.1.data.type'));
        $this->assertSame('Uložit', $reader->at('inputs.1.data.value'));
    }

    /**
     * Frontend nevykresluje jako pole jen to, co nemá jméno. Tlačítko se
     * jménem se v prohlížeči ukázalo jako textový vstup s nápisem „Uložit“.
     */
    public function test_the_submit_button_has_no_name_so_it_is_not_drawn_as_a_field(): void
    {
        $reader = PayloadReader::of($this->form()->toUiArray());

        $this->assertSame(['type' => 'submit', 'class' => 'submit', 'value' => 'Uložit'], $reader->objectAt('inputs.1.data'));
    }

    public function test_a_connector_the_frontend_already_understands_travels_with_the_field(): void
    {
        $form = FormDefinition::withRules([], 'members/add');
        $form->field('birthday')->css('date')->visibleIf('type', 1);

        $reader = PayloadReader::of($form->toUiArray());

        $this->assertSame(['field' => 'type', 'equals' => 1], $reader->objectAt('inputs.0.data.visible_if'));
        $this->assertSame('date', $reader->at('inputs.0.data.class'));
    }
}
