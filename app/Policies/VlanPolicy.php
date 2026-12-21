<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Activity;
use App\Models\User;
use App\Models\Vlan;
use App\Policies\Concerns\AnswersForModules;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use Illuminate\Auth\Access\Response;

/**
 * A VLAN has no owner, so the `.own` variants of the catalogue mean nothing here. The legacy controller refuses
 * every page while the networks module is off. Legacy `delete` archives; the archive is seen, restored from and
 * deleted from for good by rights of the new version (docs/deleting.md), each beside the right to see it.
 * A VLAN in the wrong state for the question is not there to the reader (404).
 */
class VlanPolicy
{
    use AnswersForModules;

    public function __construct(private readonly Modules $modules) {}

    public function viewAny(User $user): Response
    {
        return $this->behind(Module::Networks, $user->can('vlans.vlan.view'));
    }

    public function view(User $user, Vlan $vlan): Response
    {
        $answer = $this->behind(Module::Networks, $user->can('vlans.vlan.view'));

        return $answer->allowed() && $vlan->trashed() && ! $user->can('vlans.vlan.view_archived')
            ? Response::denyAsNotFound()
            : $answer;
    }

    /** The history of the VLAN, read by whom may see it and the audit log; an archived one's too. */
    public function viewHistory(User $user, Vlan $vlan): Response
    {
        $answer = $this->view($user, $vlan);

        return $answer->allowed() ? $user->can('viewAny', Activity::class) ? Response::allow() : Response::deny() : $answer;
    }

    public function create(User $user): Response
    {
        return $this->behind(Module::Networks, $user->can('vlans.vlan.new'));
    }

    public function update(User $user, Vlan $vlan): Response
    {
        return $this->inUse($this->behind(Module::Networks, $user->can('vlans.vlan.edit')), $vlan);
    }

    /** Archives. */
    public function delete(User $user, Vlan $vlan): Response
    {
        return $this->inUse($this->behind(Module::Networks, $user->can('vlans.vlan.delete')), $vlan);
    }

    public function viewTrashed(User $user): Response
    {
        return $this->behind(Module::Networks, $this->seesArchive($user));
    }

    public function restore(User $user, Vlan $vlan): Response
    {
        return $this->archived(
            $this->behind(Module::Networks, $this->seesArchive($user) && $user->can('vlans.vlan.restore')),
            $vlan,
        );
    }

    /** Deletes for good, from the archive only. */
    public function forceDelete(User $user, Vlan $vlan): Response
    {
        return $this->archived(
            $this->behind(Module::Networks, $this->seesArchive($user) && $user->can('vlans.vlan.delete_permanently')),
            $vlan,
        );
    }

    private function seesArchive(User $user): bool
    {
        return $user->can('vlans.vlan.view') && $user->can('vlans.vlan.view_archived');
    }

    private function inUse(Response $answer, Vlan $vlan): Response
    {
        return $answer->allowed() && $vlan->trashed() ? Response::denyAsNotFound() : $answer;
    }

    private function archived(Response $answer, Vlan $vlan): Response
    {
        return $answer->allowed() && ! $vlan->trashed() ? Response::denyAsNotFound() : $answer;
    }
}
