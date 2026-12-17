<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * What an API account requested, or what happened to it
 * (`Api_account_log_Model`).
 */
enum ApiRequestKind: int
{
    case ReadRequest = 1;
    case CreateRequest = 2;
    case EditRequest = 3;
    case DeleteRequest = 4;
    case AccountCreated = 5;
    case DetailsChanged = 6;
    case TokenChanged = 7;
}
