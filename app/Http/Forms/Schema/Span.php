<?php

declare(strict_types=1);

namespace App\Http\Forms\Schema;

/** A field as wide as its group. */
enum Span: string
{
    case Full = 'full';
}
