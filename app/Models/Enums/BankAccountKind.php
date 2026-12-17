<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * The bank statements are downloaded from (`Bank_account_Model`).
 */
enum BankAccountKind: int
{
    case Other = 0;
    case Fio = 1;
    case UniCredit = 2;
    case Raiffeisenbank = 3;
    case TatraBanka = 4;
}
