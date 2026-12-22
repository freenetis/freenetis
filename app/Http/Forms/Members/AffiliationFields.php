<?php

declare(strict_types=1);

namespace App\Http\Forms\Members;

use App\Domain\Members\Queries\MemberTypes;
use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Span;
use App\Http\Forms\Schema\When;
use App\Models\Affiliation;
use App\Models\Enums\SequenceKind;
use App\Models\Sequence;
use App\Rules\FreeSequenceNumber;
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
        return array_values(array_filter([
            $this->may('editType') ? $this->type() : null,
            ...$this->may('editSequence') ? $this->sequence() : [],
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

    /** @return list<Field> none where the operator has no sequence to choose */
    private function sequence(): array
    {
        /** @var array<int, string> $sequences */
        $sequences = Sequence::query()
            ->where('operator_id', $this->affiliation->operator_id)
            ->where('type', SequenceKind::Member)
            ->where(fn ($query) => $query->where('active', true)->orWhere('id', $this->affiliation->sequence_id))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        if ($sequences === []) {
            return [];
        }

        [$sequence, $number] = [$this->name('sequence_id'), $this->name('sequence_number')];

        return [
            $this->field(Field::select($sequence), 'sequence_id')->options($sequences)
                ->rules(['nullable', Rule::in(array_keys($sequences))])
                ->rulesWhen(['required'], When::field($number)->empty(false)),
            $this->field(Field::text($number), 'sequence_number')
                ->deriveFrom("affiliations/{$this->affiliation->id}/sequence-number", ['sequence' => $sequence])
                ->rules(['nullable', 'string', 'max:255', new FreeSequenceNumber($this->affiliation, $sequence)])
                ->rulesWhen(['required'], When::field($sequence)->empty(false)),
        ];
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
