<?php

declare(strict_types=1);

namespace App\Http\History;

use App\Domain\Members\Queries\MemberTypes;
use App\Models\Member;
use App\Models\Sequence;
use App\Models\User;
use Illuminate\Support\Facades\App;

/** The fields of a membership as the member's page shows them. */
final class AffiliationHistory implements History
{
    /** @var array<int, string>|null */
    private ?array $types = null;

    public function fields(User $reader): array
    {
        $money = $reader->can('viewAnyBalance', Member::class);
        $numbered = $reader->can('viewAnySequenceNumber', Member::class);
        $labels = [
            'kind' => __('members.fields.kind'),
            'type' => __('members.fields.type'),
            'registration' => __('members.fields.registration'),
            'entrance_date' => $reader->can('viewAnyEntranceDate', Member::class) ? __('members.fields.entrance_date') : null,
            'leaving_date' => $reader->can('viewAnyLeavingDate', Member::class) ? __('members.fields.leaving_date') : null,
            'entrance_fee' => $money ? __('members.fields.entrance_fee') : null,
            'debt_payment_rate' => $money ? __('members.fields.debt_payment_rate') : null,
            'sequence_id' => $numbered ? __('members.fields.sequence_id') : null,
            'sequence_number' => $numbered ? __('members.fields.sequence_number') : null,
        ];

        return array_filter($labels, is_string(...));
    }

    public function value(string $column, mixed $value): string|int|float|bool|null
    {
        if (! is_scalar($value)) {
            return null;
        }

        return match ($column) {
            'kind' => (string) __('members.kinds.'.$value),
            'type' => $this->types()[(int) $value] ?? $value,
            'sequence_id' => Sequence::query()->find((int) $value)->name ?? $value,
            'entrance_date', 'leaving_date' => substr((string) $value, 0, 10),
            default => $value,
        };
    }

    /** @return array<int, string> */
    private function types(): array
    {
        return $this->types ??= app(MemberTypes::class)->all(App::getLocale());
    }
}
