<?php

declare(strict_types=1);

namespace App\Http\Controllers\Dashboard;

use App\Domain\Dashboard\DashboardCatalog;
use App\Domain\Dashboard\Queries\FavouritePages;
use App\Domain\Dashboard\WidgetRegistry;
use App\Http\Controllers\Controller;
use App\Http\Resources\FavouritePageResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * A widget the user may not see does not exist: 404, not an empty list, like the route of a disabled module.
 * A list widget answers its rows with `meta.kind`.
 */
final class WidgetController extends Controller
{
    public function __invoke(string $widget, DashboardCatalog $catalog, FavouritePages $favourites, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        abort_unless($catalog->allows($user, $widget), 404);

        return match ($widget) {
            WidgetRegistry::FAVOURITE_PAGES => FavouritePageResource::collection($favourites->of($user))
                ->additional(['meta' => ['kind' => 'list']]),
            default => abort(404),
        };
    }
}
