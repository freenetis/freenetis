<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * Čeho se číselná řada týká (`Sequence_Model`).
 */
enum SequenceKind: int
{
    case Invoice = 1;
    case Member = 2;
    case Key = 3;
}
