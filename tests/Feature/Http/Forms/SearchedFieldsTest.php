<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Forms;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Form;
use App\Http\Forms\Schema\Group;
use App\Http\Forms\Schema\When;
use App\Models\Vlan;
use Closure;
use Illuminate\Support\Facades\Lang;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ContractSchema;
use Tests\TestCase;

/** Fields whose options are searched for or whose value follows others, and what fills several of them at once. */
class SearchedFieldsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app()->setLocale('cs');
        Lang::addLines([
            'searched.groups.place' => 'Místo',
            'searched.fields.town' => 'Město',
            'searched.fields.street' => 'Ulice',
            'searched.fields.day' => 'Den',
            'elsewhere.fields.gps' => 'Poloha',
            'elsewhere.help.gps' => 'Šířka a délka.',
        ], 'cs');
    }

    public function test_the_description_says_where_to_search_and_what_follows_from_what(): void
    {
        $meta = $this->form($this->place(...))->describe();

        ContractSchema::assertMatches('app/formMeta', $meta);
        $group = (array) $meta['groups'][0];
        $fields = array_column((array) $group['fields'], null, 'name');

        $this->assertSame(['towns', [['value' => 3, 'label' => 'Slavičín']]], [data_get($fields, 'town.options_from'), data_get($fields, 'town.selected')]);
        $this->assertArrayNotHasKey('options_with', (array) $fields['town']);
        $this->assertSame([['town' => 'town'], []], [data_get($fields, 'street.options_with'), data_get($fields, 'street.selected')]);
        $this->assertSame(['uri' => 'address-coordinates', 'params' => ['town' => 'town', 'street' => 'street']], data_get($fields, 'gps.derive_from'));
        $this->assertSame(['coordinates', 'Poloha', 'Šířka a délka.', 'date'], [data_get($fields, 'gps.type'), data_get($fields, 'gps.label'), data_get($fields, 'gps.help'), data_get($fields, 'day.type')]);
        $this->assertSame(['uri' => 'address-lookup', 'label' => 'Najít', 'fills' => ['town_id' => 'town']], $group['lookup']);
        $this->assertSame(['label' => 'Prohodit', 'fields' => ['town' => 'street'], 'visible_if' => ['field' => 'day', 'empty' => false]], $group['swap']);
    }

    public function test_a_field_that_is_no_attribute_says_what_the_record_holds(): void
    {
        $this->assertSame(['town' => 3, 'street' => null, 'gps' => '49.1, 17.9', 'day' => null], $this->form($this->place(...))->data());
    }

    /** @param  callable(): Group  $schema */
    #[DataProvider('unknownFields')]
    public function test_it_names_only_fields_it_has(callable $schema): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The form names nowhere, which it does not have.');

        $this->form($schema)->describe();
    }

    /** @return array<string, array{callable(): Group}> */
    public static function unknownFields(): array
    {
        $place = static fn (Field $field): Group => Group::make('place')->fields($field);

        return [
            'a search' => [static fn (): Group => $place(Field::select('street')->searchVia('streets', ['town' => 'nowhere']))],
            'a derived value' => [static fn (): Group => $place(Field::text('street')->deriveFrom('address-coordinates', ['town' => 'nowhere']))],
            'a lookup' => [static fn (): Group => $place(Field::text('street'))->lookup('address-lookup', 'Najít', ['town_id' => 'nowhere'])],
            'a swap' => [static fn (): Group => $place(Field::text('street'))->swap('Prohodit', ['street' => 'nowhere'])],
        ];
    }

    private function place(): Group
    {
        return Group::make('place')
            ->lookup('address-lookup', 'Najít', ['town_id' => 'town'])
            ->swap('Prohodit', ['town' => 'street'], When::field('day')->empty(false))
            ->fields(
                Field::select('town')->searchVia('towns', selected: [3 => 'Slavičín'])->stored(3)->rules(['required']),
                Field::select('street')->searchVia('streets', ['town' => 'town'])->stored(null)->rules(['nullable']),
                Field::coordinates('gps')->texts('elsewhere.gps')->stored('49.1, 17.9')
                    ->deriveFrom('address-coordinates', ['town' => 'town', 'street' => 'street'])->rules(['nullable', 'string']),
                Field::date('day')->stored(null)->rules(['nullable', 'date_format:Y-m-d']),
            );
    }

    /** @param  callable(): Group  $group */
    private function form(callable $group): Form
    {
        $record = new Vlan;
        $record->forceFill(['id' => 7]);
        $record->exists = true;

        $form = new class($record) extends Form
        {
            protected string $translations = 'searched';

            /** @var (Closure(): Group)|null */
            public ?Closure $group = null;

            public function submit(): array
            {
                return ['method' => 'PUT', 'uri' => 'places/7'];
            }

            protected function schema(): array
            {
                return $this->group instanceof Closure ? [($this->group)()] : [];
            }
        };
        $form->group = $group(...);

        return $form;
    }
}
