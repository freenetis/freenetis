<?php

declare(strict_types=1);

namespace App\Http\Controllers\Dashboard;

use App\Domain\Dashboard\DashboardCatalog;
use App\Domain\Dashboard\Queries\FavouritePages;
use App\Domain\Dashboard\WidgetRegistry;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserFavouritePage;
use App\Ui\Dashboard\ListWidgetPayload;
use App\Ui\Envelope\UiView;
use Illuminate\Http\Request;

/**
 * Data jednoho widgetu úvodní stránky.
 *
 * Widget, který uživatel nesmí vidět, **neexistuje** (5.17): odpověď je
 * 404, ne prázdný seznam, stejně jako routa vypnutého modulu.
 */
class WidgetController extends Controller
{
    public function __invoke(Request $request, string $widget, DashboardCatalog $catalog, FavouritePages $favourites): UiView
    {
        $user = $request->user();
        abort_unless($user instanceof User && $catalog->allows($user, $widget), 404);

        return UiView::make('dashboard_widget', match ($widget) {
            WidgetRegistry::FAVOURITE_PAGES => (new ListWidgetPayload(array_values($favourites->of($user)->map(
                static fn (UserFavouritePage $page): array => ['label' => $page->title, 'target' => $page->page],
            )->all())))->toUiArray(),
            default => abort(404),
        });
    }
}
