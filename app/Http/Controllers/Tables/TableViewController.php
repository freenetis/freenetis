<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tables;

use App\Domain\Archive\Actions\DeleteRecord;
use App\Domain\Tables\Actions\SaveTableView;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tables\StoreTableViewRequest;
use App\Http\Requests\Tables\UpdateTableViewRequest;
use App\Http\Resources\TableViewResource;
use App\Http\Resources\WriteAnswer;
use App\Http\Tables\Schema\ViewCheck;
use App\Http\Tables\Tables;
use App\Models\TableView;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use LogicException;

/**
 * The views a reader saved of a listing and the public ones; which one the listing opens with is `meta.default_view`.
 */
final class TableViewController extends Controller
{
    public function index(string $table, #[CurrentUser] User $user, Tenancy $tenancy): AnonymousResourceCollection
    {
        $check = $this->check($table, $user);
        $views = TableView::query()->where('table', $table)->visibleTo($user)->get()
            ->sortBy([
                static fn (TableView $one, TableView $other): int => $other->isOwnedBy($user) <=> $one->isOwnedBy($user),
                static fn (TableView $one, TableView $other): int => strnatcasecmp($one->name, $other->name),
            ])
            ->values();

        $own = $views->firstWhere('id', $user->tableViewDefaults()->where('table', $table)->value('table_view_id'));
        $public = $tenancy->writing();
        $default = $own ?? $views->first(static fn (TableView $view): bool => $view->is_public_default && $view->tenant_id === $public);

        return new AnonymousResourceCollection(
            $views->map(static fn (TableView $view): TableViewResource => new TableViewResource($view)->checkedBy($check)),
            TableViewResource::class,
        )->additional(['meta' => [
            'default_view' => $default?->id,
            'own_default' => $own?->id,
            'actions' => $public !== null && $user->can('publish', TableView::class) ? ['create', 'publish'] : ['create'],
        ]]);
    }

    public function store(StoreTableViewRequest $request, string $table, SaveTableView $save, #[CurrentUser] User $user): JsonResponse
    {
        $view = $save->handle(new TableView(['table' => $table, 'user_id' => $user->id]), [
            'name' => $request->validated('name'),
            'definition' => $request->definition(),
            'is_public' => $request->boolean('is_public'),
            'is_public_default' => $request->boolean('is_public_default'),
        ], $request->boolean('default') ? $user->id : null);

        return new TableViewResource($view)->checkedBy($this->check($table, $user))
            ->additional(['meta' => ['message' => __('table_views.saved')]])
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateTableViewRequest $request, string $table, TableView $tableView, SaveTableView $save, #[CurrentUser] User $user): TableViewResource
    {
        $view = $save->handle($tableView, $request->changes());

        return new TableViewResource($view)->checkedBy($this->check($table, $user))
            ->additional(['meta' => ['message' => __('table_views.updated')]]);
    }

    public function destroy(string $table, TableView $tableView, DeleteRecord $delete): WriteAnswer
    {
        $delete->handle($tableView);

        return WriteAnswer::withoutRecord((string) __('table_views.deleted'));
    }

    private function check(string $table, User $user): ViewCheck
    {
        $listing = Tables::withViewsOf($table) ?? throw new LogicException('The route takes only a listing that keeps saved views.');

        return $listing::for($user)->viewCheck();
    }
}
