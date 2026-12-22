<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Models\Affiliation;
use App\Models\EnumType;
use App\Models\EnumTypeName;

/** The types of a membership, which an administrator adds to; an applicant and a former member are states, not choices. */
final class MemberTypes
{
    /** @return array<int, string> */
    public function all(string $locale): array
    {
        return EnumType::query()
            ->where('type_id', EnumTypeName::MEMBER_TYPES)
            ->with('translations')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(static fn (EnumType $type): array => [$type->id => $type->translatedIn($locale)])
            ->all();
    }

    /** @return array<int, string> */
    public function toChoose(string $locale): array
    {
        return array_diff_key($this->all($locale), [Affiliation::APPLICANT => true, Affiliation::FORMER => true]);
    }
}
