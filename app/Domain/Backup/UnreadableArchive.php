<?php

declare(strict_types=1);

namespace App\Domain\Backup;

use RuntimeException;

final class UnreadableArchive extends RuntimeException {}
