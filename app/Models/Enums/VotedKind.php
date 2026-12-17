<?php

declare(strict_types=1);

namespace App\Models\Enums;

/**
 * What is voted on (`Vote_Model`). Also the discriminator of the polymorphic
 * `fk_id`; `morphTo()` gets it through the morph map.
 */
enum VotedKind: int
{
    case Work = 1;
    case WorkReport = 2;
    case Request = 3;
}
