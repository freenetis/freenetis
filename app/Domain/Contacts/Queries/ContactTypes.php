<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Queries;

use App\Models\EnumType;
use App\Models\EnumTypeName;

/** The kinds of contact, which an administrator may add to. */
final class ContactTypes
{
    /** @return array<int, string> */
    public function all(string $locale): array
    {
        return EnumType::query()
            ->where('type_id', EnumTypeName::CONTACT_TYPES)
            ->with('translations')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(static fn (EnumType $type): array => [$type->id => $type->translatedIn($locale)])
            ->all();
    }
}
