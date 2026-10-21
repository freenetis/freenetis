<?php

declare(strict_types=1);

namespace App\Ui\Envelope;

/**
 * Závažnost hlášky tak, jak ji čte frontend.
 *
 * Čísla jsou převzatá ze staré verze (`application/helpers/status.php`)
 * a jsou součástí zmrazeného kontraktu — frontend podle nich vybírá barvu.
 */
enum StatusMessageType: int
{
    case Success = 0;
    case Warning = 1;
    case Error = 2;
    case Info = 3;
}
