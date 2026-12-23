<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Domain\Users\Queries\CommentsByUser;
use App\Http\Controllers\Controller;
use App\Http\Tables\Users\UserCommentTable;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** What a user wrote. */
final class UserCommentController extends Controller
{
    public function index(Request $request, User $user, CommentsByUser $comments, #[CurrentUser] User $reader): AnonymousResourceCollection
    {
        $table = UserCommentTable::for($reader, $user);

        return $table->answer($table->rows($comments->of($user), $request));
    }
}
