<?php

declare(strict_types=1);

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (): Factory|View => view('welcome'))
    ->withoutAuthorization('kořen backendu jen ukazuje, že aplikace běží; uživatelské rozhraní je frontend');
