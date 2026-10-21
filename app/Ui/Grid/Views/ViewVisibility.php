<?php

declare(strict_types=1);

namespace App\Ui\Grid\Views;

enum ViewVisibility: string
{
    case Private = 'private';
    case Shared = 'shared';
}
