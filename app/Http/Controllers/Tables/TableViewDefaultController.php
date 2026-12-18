<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tables;

use App\Domain\Tables\Actions\SaveTableView;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tables\UpdateTableViewDefaultRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;

/**
 * The view a reader opens a listing with; with none, the listing opens with its public default or as it is.
 */
final class TableViewDefaultController extends Controller
{
    public function update(UpdateTableViewDefaultRequest $request, string $table, #[CurrentUser] User $user): Response
    {
        SaveTableView::choose($user->id, $table, $request->viewId());

        return response()->noContent();
    }
}
