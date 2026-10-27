<?php

declare(strict_types=1);

namespace App\Http\Controllers\Dashboard;

use App\Domain\Dashboard\DashboardCatalog;
use App\Domain\Dashboard\Placement;
use App\Domain\Dashboard\SaveDashboardLayout;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateDashboardRequest;
use App\Models\User;
use App\Ui\Dashboard\DashboardPayload;
use App\Ui\Envelope\UiView;
use Illuminate\Http\Request;

/**
 * Úvodní stránka (5.17): které widgety uživatel má a v jakém pořadí.
 * Data každého widgetu se načítají zvlášť (`WidgetController`), takže
 * pomalý widget neblokuje ostatní.
 */
class DashboardController extends Controller
{
    public function show(Request $request, DashboardCatalog $catalog): UiView
    {
        return $this->view($catalog, $this->userOf($request));
    }

    public function update(UpdateDashboardRequest $request, SaveDashboardLayout $save, DashboardCatalog $catalog): UiView
    {
        $user = $this->userOf($request);
        $save($user, $request->layout());

        return $this->view($catalog, $user);
    }

    private function view(DashboardCatalog $catalog, User $user): UiView
    {
        return UiView::make('dashboard', (new DashboardPayload(array_map(
            static fn (Placement $placement): array => [
                'id' => $placement->widget->id,
                'kind' => $placement->widget->kind,
                'hidden' => $placement->hidden,
            ],
            $catalog->for($user),
        )))->toUiArray());
    }

    private function userOf(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        return $user;
    }
}
