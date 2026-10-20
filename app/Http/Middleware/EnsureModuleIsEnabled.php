<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `->middleware('module:finance')` — routa vypnutého modulu neodpoví (5.5).
 *
 * Stará verze se na modul ptá uvnitř akce, takže se na to dá zapomenout
 * a endpoint vypnutého modulu odpoví. Tady to drží routa.
 */
class EnsureModuleIsEnabled
{
    public function __construct(private readonly Modules $modules) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        if (! $this->modules->enabled(Module::from($module))) {
            abort(404);
        }

        return $next($request);
    }
}
