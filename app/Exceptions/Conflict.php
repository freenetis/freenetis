<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

/** The reason is a translated sentence the reader is shown. */
final class Conflict extends HttpException
{
    public function __construct(string $reason)
    {
        parent::__construct(409, $reason);
    }
}
