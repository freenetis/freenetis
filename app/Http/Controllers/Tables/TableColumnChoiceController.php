<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tables;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateTableColumnChoiceRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;

/**
 * The columns a user added to or hid from a listing; the listing sends them back in `meta.chosen_columns`.
 */
final class TableColumnChoiceController extends Controller
{
    public function update(UpdateTableColumnChoiceRequest $request, string $table, #[CurrentUser] User $user): Response
    {
        $shown = $request->names('shown');
        $hidden = $request->names('hidden');

        if ($shown === [] && $hidden === []) {
            $user->tableColumnChoices()->where('table', $table)->delete();
        } else {
            $user->tableColumnChoices()->updateOrCreate(
                ['table' => $table],
                ['choice' => ['v' => 1, 'shown' => $shown, 'hidden' => $hidden]],
            );
        }

        return response()->noContent();
    }
}
