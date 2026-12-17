<?php

declare(strict_types=1);

use App\Http\Controllers\VersionController;
use Illuminate\Support\Facades\Route;

// Outside the `web` group, so the answer creates no session or cookie for anyone: the frontend calls it on start, as do
// foreign systems and machines, and nginx passes it straight to the backend.

Route::get('version', VersionController::class)
    ->name('version')
    ->withoutAuthorization('discovery je veřejné — říká, co server umí, nic o datech');
