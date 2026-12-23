<?php

declare(strict_types=1);

namespace App\Http\Forms\Members;

use App\Domain\Members\Queries\MemberTypes;
use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Span;
use App\Models\Affiliation;
use App\Rules\SinceFounded;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** What a member is to one operator, as fields of the member's form; the id tells several affiliations of one apart. */
final readonly class AffiliationFields
{
    private const string PREFIX = 'affiliation_';

    public function __construct(private Affiliation $affiliation) {}

    /** @return list<Field> only those the reader may edit */
    public function fields(): array
    {
        $sequence = $this->may('editSequence') ? $this->sequence() : [];

        return array_values(array_filter([
            $this->may('editType') ? ($sequence === [] ? $this->type() : $this->type()->span(Span::Full)) : null,
            ...$sequence,
            $this->may('editEntranceDate') ? $this->entranceDate() : null,
            $this->may('editEntranceFee') ? $this->money('entrance_fee') : null,
            $this->may('editInstalment') ? $this->money('debt_payment_rate') : null,
            $this->may('editRegistration')
                ? $this->field(Field::checkbox($this->name('registration')), 'registration')->span(Span::Full)->rules(['boolean']) : null,
        ]));
    }

    /**
     * The values of the fields by the affiliation they are of, under the names of its columns.
     *
     * @param  array<string, mixed>  $values
     * @return array<int, array<string, mixed>>
     */
    public static function read(array $values): array
    {
        $read = [];

        foreach ($values as $name => $value) {
            if (preg_match('/^'.self::PREFIX.'(\d+)_(\w+)$/', $name, $found) === 1) {
                $read[(int) $found[1]][$found[2]] = $value;
            }
        }

        return $read;
    }

    private function type(): Field
    {
        $types = app(MemberTypes::class)->toChoose(App::getLocale());

        return $this->field(Field::select($this->name('type')), 'type')->options($types)->rules(['required', Rule::in(array_keys($types))]);
    }

    /** @return list<Field> */
    private function sequence(): array
    {
        return SequenceFields::of(
            $this->affiliation,
            $this->name('sequence_id'),
            $this->name('sequence_number'),
            "affiliations/{$this->affiliation->id}/sequence-number",
        );
    }

    private function entranceDate(): Field
    {
        return $this->field(Field::date($this->name('entrance_date')), 'entrance_date')
            ->stored($this->affiliation->entrance_date?->toDateString())
            ->rules(['required', 'date_format:Y-m-d', new SinceFounded($this->affiliation)]);
    }

    private function money(string $column): Field
    {
        $stored = $this->affiliation->getAttribute($column);

        return $this->field(Field::number($this->name($column)), $column)
            ->stored(is_numeric($stored) ? $stored + 0 : null)
            ->rules(['nullable', 'decimal:0,2', 'min:0', 'max:9999999']);
    }

    private function field(Field $field, string $column): Field
    {
        return $field->texts('members.'.$column)->stored($this->affiliation->getAttribute($column));
    }

    private function name(string $column): string
    {
        return self::PREFIX.$this->affiliation->id.'_'.$column;
    }

    private function may(string $ability): bool
    {
        return Gate::allows($ability, $this->affiliation);
    }
}
