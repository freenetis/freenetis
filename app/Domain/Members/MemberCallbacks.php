<?php

declare(strict_types=1);

namespace App\Domain\Members;

use App\Ui\Callbacks\CallbackName;
use App\Ui\Grid\Rows\BackendCallbacks;

/**
 * Buňky členské agendy, které musí vykreslit server.
 *
 * `member_type_field` je mezi nimi proto, že řádek sám nestačí: typ je
 * číslo v `enum_types` a jeho jméno se dohledává a překládá dotazem
 * (`docs/contract/callbacks.md`). Výpis ho má v `type_name` připravené,
 * takže tady se jen přečte.
 */
final class MemberCallbacks
{
    public static function register(BackendCallbacks $callbacks): void
    {
        $callbacks->register(
            CallbackName::MemberTypeField,
            /**
             * Stará verze má za tímhle ještě větev, která u přerušeného
             * členství vrací „ (I)“ — nedosažitelnou, protože `type_name`
             * ve výpisu vždy je a první větev se vrátí dřív
             * (`helpers/callback.php:2754`). Nová verze ji proto nemá.
             *
             * @param  array<string, mixed>  $row
             */
            static fn (mixed $value, array $row): mixed => $row['type_name'] ?? $value,
        );

        $callbacks->register(
            CallbackName::TicketTypeField,
            /**
             * Typ tiketu je taky jen odkaz do `enum_types` a stará verze
             * se na jeho jméno ptá zvlášť pro každý řádek
             * (`helpers/callback.php:3971`). Výpis ho má v `type_name`
             * připravené spojením.
             *
             * @param  array<string, mixed>  $row
             */
            static fn (mixed $value, array $row): mixed => $row['type_name'] ?? $value,
        );
    }
}
