<?php

declare(strict_types=1);

namespace App\Domain\Members;

use App\Ui\Callbacks\CallbackName;
use App\Ui\Grid\Rows\BackendCallbacks;

/** The type is an id into `enum_types` whose name is looked up and translated by the listing's query, so the cell only reads `type_name`. */
final class MemberCallbacks
{
    public static function register(BackendCallbacks $callbacks): void
    {
        $callbacks->register(
            CallbackName::MemberTypeField,
            /**
             * The legacy callback's " (I)" branch for an interrupted membership is unreachable, so it is not ported.
             *
             * @param  array<string, mixed>  $row
             */
            static fn (mixed $value, array $row): mixed => $row['type_name'] ?? $value,
        );

        $callbacks->register(
            CallbackName::TicketTypeField,
            /** @param  array<string, mixed>  $row */
            static fn (mixed $value, array $row): mixed => $row['type_name'] ?? $value,
        );
    }
}
