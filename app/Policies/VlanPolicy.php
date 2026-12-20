<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\AnswersForModules;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use Illuminate\Auth\Access\Response;

/**
 * A VLAN has no owner, so the `.own` variants of the catalogue mean nothing here. The legacy controller refuses
 * every page while the networks module is off. A VLAN has no archive: it is deleted for good, as in legacy.
 */
class VlanPolicy
{
    use AnswersForModules;

    public function __construct(private readonly Modules $modules) {}

    public function viewAny(User $user): Response
    {
        return $this->behind(Module::Networks, $user->can('vlans.vlan.view'));
    }

    public function view(User $user): Response
    {
        return $this->behind(Module::Networks, $user->can('vlans.vlan.view'));
    }

    public function create(User $user): Response
    {
        return $this->behind(Module::Networks, $user->can('vlans.vlan.new'));
    }

    public function update(User $user): Response
    {
        return $this->behind(Module::Networks, $user->can('vlans.vlan.edit'));
    }

    public function forceDelete(User $user): Response
    {
        return $this->behind(Module::Networks, $user->can('vlans.vlan.delete'));
    }
}
