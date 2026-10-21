<?php

declare(strict_types=1);

namespace App\Domain\Backup;

use RuntimeException;

/** Archiv, který se nedá použít — špatný formát, porušený obsah, jiné schéma. */
final class UnreadableArchive extends RuntimeException {}
