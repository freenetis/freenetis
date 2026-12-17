<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use Illuminate\Auth\Access\Response;

/**
 * A reader without the right is refused whatever the module; one with it gets 404 while the module is off.
 *
 * @property-read Modules $modules
 */
trait AnswersForModules
{
    private function behind(Module $module, bool $allowed): Response
    {
        return $this->behindAll([$module], $allowed);
    }

    /** @param  list<Module>  $modules */
    private function behindAll(array $modules, bool $allowed): Response
    {
        if (! $allowed) {
            return Response::deny();
        }

        foreach ($modules as $module) {
            if (! $this->modules->enabled($module)) {
                return Response::denyAsNotFound();
            }
        }

        return Response::allow();
    }
}
