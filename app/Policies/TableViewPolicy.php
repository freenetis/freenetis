<?php

declare(strict_types=1);

namespace App\Policies;

use App\Http\Tables\Tables;
use App\Models\TableView;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Saved views are read by the right to read their listing. Anybody saves their own; a public view, which others
 * open their listing with, is published, changed and deleted only with the right the legacy saved filters had.
 */
class TableViewPolicy
{
    public function viewAny(User $user, string $table): Response
    {
        $listing = Tables::withViewsOf($table);
        $model = $listing === null ? null : $listing::listing();

        return $model === null ? Response::denyAsNotFound() : Gate::forUser($user)->inspect('viewAny', $model);
    }

    public function create(User $user, string $table): Response
    {
        return $this->viewAny($user, $table);
    }

    /** Makes a view public or the one a listing opens with for those who chose none. */
    public function publish(User $user): bool
    {
        return $user->can('filter_queries.edit');
    }

    public function update(User $user, TableView $view): Response
    {
        return $this->change($user, $view, 'filter_queries.edit');
    }

    public function delete(User $user, TableView $view): Response
    {
        return $this->change($user, $view, 'filter_queries.delete');
    }

    private function change(User $user, TableView $view, string $public): Response
    {
        $read = $this->viewAny($user, $view->table);

        if ($read->denied()) {
            return $read;
        }

        if ($view->is_public) {
            return $user->can($public) ? Response::allow() : Response::deny();
        }

        // Another reader's own view is not there for this one.
        return $view->isOwnedBy($user) ? Response::allow() : Response::denyAsNotFound();
    }
}
