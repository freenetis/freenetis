<?php

declare(strict_types=1);

namespace App\Ui;

/**
 * Verze kontraktu, kterým tahle vrstva mluví (5.3, „Kompatibilita").
 *
 * Podle ní frontend pozná, že s tímhle backendem funguje: stejná major
 * a stejná nebo vyšší minor, než potřebuje. Číslo je převzaté z
 * `frontend/contract/index.ts` a nesou ho `$id` kopií schémat — že se
 * obojí shoduje, hlídá `ContractVersionTest`.
 */
final class ContractVersion
{
    public const string VERSION = '0.11.0';
}
