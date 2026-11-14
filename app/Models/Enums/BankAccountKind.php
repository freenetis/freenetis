<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Banka, ze které se stahují výpisy (`Bank_account_Model`).
 */
enum BankAccountKind: int
{
    case Other = 0;
    case Fio = 1;
    case UniCredit = 2;
    case Raiffeisenbank = 3;
    case TatraBanka = 4;
}
