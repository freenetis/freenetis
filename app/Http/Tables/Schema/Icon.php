<?php

declare(strict_types=1);

namespace App\Http\Tables\Schema;

/** The frontend falls back to a neutral drawing for a key it does not know. */
enum Icon: string
{
    case Add = 'add';
    case Show = 'show';
    case Edit = 'edit';
    case Delete = 'delete';
    case Archive = 'archive';
    case Restore = 'restore';
    case Cancel = 'cancel';
    case Download = 'download';
    case Email = 'email';
    case Sms = 'sms';
}
