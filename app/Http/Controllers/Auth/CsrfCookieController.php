<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * The very first POST, the login, needs a CSRF token but has had no response
 * with a cookie to take it from. This empty response brings the session and
 * `XSRF-TOKEN`.
 */
class CsrfCookieController extends Controller
{
    public function __invoke(): Response
    {
        return response()->noContent();
    }
}
