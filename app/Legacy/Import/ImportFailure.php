<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use RuntimeException;

/**
 * Import narazil na něco, co preflight nehlásil, nebo co nejde provést.
 * Rozpracovaná tabulka se vrátí, hotové zůstávají a další běh pokračuje.
 */
final class ImportFailure extends RuntimeException {}
