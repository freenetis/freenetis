<?php

declare(strict_types=1);

namespace App\Rules;

use App\Domain\Members\SequenceNumber;
use App\Models\Affiliation;
use App\Models\Sequence;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

/** A number written as its sequence writes them and held by no one else of the operator; the stored one stands as it is. */
final class FreeSequenceNumber implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    /** @param  string  $sequence  the field the sequence is chosen in */
    public function __construct(private readonly Affiliation $affiliation, private readonly string $sequence) {}

    /** @param  array<string, mixed>  $data */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $chosen = filter_var($this->data[$this->sequence] ?? null, FILTER_VALIDATE_INT);

        if (! is_scalar($value) || $chosen === false
            || ((string) $value === $this->affiliation->sequence_number && $chosen === $this->affiliation->sequence_id)) {
            return;
        }

        $sequence = Sequence::query()->where('operator_id', $this->affiliation->operator_id)->find($chosen);

        if (! $sequence instanceof Sequence || ! SequenceNumber::fits((string) $value, $sequence)) {
            $fail('members.validation.sequence_number')->translate(['example' => $sequence instanceof Sequence ? SequenceNumber::write($sequence, $sequence->starting_value) : '']);

            return;
        }

        $taken = Affiliation::query()
            ->where('operator_id', $this->affiliation->operator_id)
            ->where('sequence_number', (string) $value)
            ->whereKeyNot($this->affiliation->id)
            ->exists();

        if ($taken) {
            $fail('members.validation.sequence_number_taken')->translate();
        }
    }
}
