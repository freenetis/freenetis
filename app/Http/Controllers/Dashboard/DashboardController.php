<?php

declare(strict_types=1);

namespace App\Http\Controllers\Dashboard;

use App\Domain\Dashboard\Actions\SaveDashboardLayout;
use App\Domain\Dashboard\DashboardCatalog;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateDashboardRequest;
use App\Http\Resources\DashboardWidgetResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Each widget's data loads separately (`WidgetController`), so a slow widget does not block the others.
 */
final class DashboardController extends Controller
{
    public function show(DashboardCatalog $catalog, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        return DashboardWidgetResource::collection($catalog->for($user));
    }

    public function update(
        UpdateDashboardRequest $request,
        SaveDashboardLayout $save,
        DashboardCatalog $catalog,
        #[CurrentUser] User $user,
    ): AnonymousResourceCollection {
        $save->handle($user, $request->layout());

        return DashboardWidgetResource::collection($catalog->for($user));
    }
}
