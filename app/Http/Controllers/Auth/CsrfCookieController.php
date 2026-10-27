<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * Prázdná odpověď, se kterou přijde session a `XSRF-TOKEN`.
 *
 * Frontend sahá na `/app/v1` ze serveru Nextu a POST ve skupině `web` chce
 * CSRF token. Úplně první POST — přihlášení — ho ale nemá odkud vzít, dokud
 * nepřišla žádná odpověď s cookie. Tohle je ta odpověď.
 */
class CsrfCookieController extends Controller
{
    public function __invoke(): Response
    {
        return response()->noContent();
    }
}
