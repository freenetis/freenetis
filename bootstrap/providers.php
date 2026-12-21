<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use App\Providers\BackupServiceProvider;
use App\Providers\LegacyServiceProvider;
use App\Providers\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    BackupServiceProvider::class,
    LegacyServiceProvider::class,
    TenancyServiceProvider::class,
];
