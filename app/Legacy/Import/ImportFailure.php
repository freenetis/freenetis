<?php

declare(strict_types=1);

namespace App\Legacy\Import;

use RuntimeException;

/**
 * The import met something preflight did not report or that cannot be
 * done. The table in progress is rolled back, finished ones stay and the
 * next run resumes.
 */
final class ImportFailure extends RuntimeException {}
