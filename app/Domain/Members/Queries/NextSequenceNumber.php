<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Domain\Members\SequenceNumber;
use App\Models\Affiliation;
use App\Models\Sequence;

/** The lowest free number of a sequence (legacy `Sequence_Model::get_sequence_number()`). */
final class NextSequenceNumber
{
    /**
     * @param  Affiliation|null  $for  keeps the number it has in the sequence
     * @return string|null null once every number of that many digits is taken
     */
    public function of(Sequence $sequence, ?Affiliation $for = null): ?string
    {
        if ($for instanceof Affiliation && $for->sequence_id === $sequence->id && $for->sequence_number !== null) {
            return $for->sequence_number;
        }

        $taken = Affiliation::query()
            ->where('operator_id', $sequence->operator_id)
            ->whereNotNull('sequence_number')
            ->pluck('sequence_number')
            ->flip();

        for ($value = $sequence->starting_value; strlen((string) $value) <= $sequence->num_length; $value++) {
            $number = SequenceNumber::write($sequence, $value);

            if (! $taken->has($number)) {
                return $number;
            }
        }

        return null;
    }
}
