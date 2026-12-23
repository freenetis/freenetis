<?php

declare(strict_types=1);

namespace App\Http\Forms\Members;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\When;
use App\Models\Affiliation;
use App\Models\Enums\SequenceKind;
use App\Models\Sequence;
use App\Rules\FreeSequenceNumber;
use Illuminate\Validation\Rule;

/** The sequence of an affiliation and the number in it: one asks for the other. */
final class SequenceFields
{
    /**
     * @param  string  $source  where the number of a chosen sequence is asked for
     * @return list<Field> none where the operator has no sequence to choose
     */
    public static function of(Affiliation $affiliation, string $sequence, string $number, string $source): array
    {
        /** @var array<int, string> $sequences */
        $sequences = Sequence::query()
            ->where('operator_id', $affiliation->operator_id)
            ->where('type', SequenceKind::Member)
            ->where(fn ($query) => $query->where('active', true)->orWhere('id', $affiliation->sequence_id))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();

        return $sequences === [] ? [] : [
            Field::select($sequence)->options($sequences)
                ->texts('members.sequence_id')->stored($affiliation->sequence_id)
                ->rules(['nullable', Rule::in(array_keys($sequences))])
                ->rulesWhen(['required'], When::field($number)->empty(false)),
            Field::text($number)
                ->texts('members.sequence_number')->stored($affiliation->sequence_number)
                ->deriveFrom($source, ['sequence' => $sequence])
                ->rules(['nullable', 'string', 'max:255', new FreeSequenceNumber($affiliation, $sequence)])
                ->rulesWhen(['required'], When::field($sequence)->empty(false)),
        ];
    }
}
