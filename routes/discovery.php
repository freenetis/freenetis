<?php

declare(strict_types=1);

use App\Http\Controllers\VersionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Discovery — co server umí
|--------------------------------------------------------------------------
|
| Mimo skupinu `web`: odpověď nezakládá session ani cookie. Volá ji
| frontend při startu, cizí systémy a stroje; nginx ji pouští rovnou
| na backend (15.3).
|
*/

Route::get('version', VersionController::class)
    ->name('version')
    ->withoutAuthorization('discovery je veřejné — říká, co server umí, nic o datech');
