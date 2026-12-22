<?php

declare(strict_types=1);

namespace App\Domain\Tenants;

/** The colours an organization is told by; none of them is a tone (success, warning, danger, info) of the interface. */
enum TenantColor: string
{
    case Indigo = 'indigo';
    case Teal = 'teal';
    case Fuchsia = 'fuchsia';
    case Cyan = 'cyan';
    case Violet = 'violet';
    case Lime = 'lime';
    case Slate = 'slate';
}
