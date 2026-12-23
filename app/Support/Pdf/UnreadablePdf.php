<?php

declare(strict_types=1);

namespace App\Support\Pdf;

use RuntimeException;

/** The PDF to be appended is damaged, encrypted, or of a form the free parser does not read. */
final class UnreadablePdf extends RuntimeException {}
