<?php

declare(strict_types=1);

namespace App\Models\Enums;

/** What a subject is to an operator: a member pays from their credit, a customer is invoiced. */
enum AffiliationKind: string
{
    case Member = 'member';
    case Customer = 'customer';
}
