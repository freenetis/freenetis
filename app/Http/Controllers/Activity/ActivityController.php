<?php

declare(strict_types=1);

namespace App\Http\Controllers\Activity;

use App\Domain\Activity\Queries\ActivityOverview;
use App\Http\Controllers\Controller;
use App\Http\History\ReadableHistories;
use App\Http\Tables\Activity\ActivityTable;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Legacy `Logs_Controller::show_all`: the audit log of the whole installation. */
final class ActivityController extends Controller
{
    public function index(Request $request, ActivityOverview $activities, ReadableHistories $readable, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $table = ActivityTable::for($user);
        $rows = $table->rows($activities->query(), $request);
        $readable->prepare($rows->items(), $user);

        return $table->answer($rows);
    }
}
