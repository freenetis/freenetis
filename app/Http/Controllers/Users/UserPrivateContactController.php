<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Tables\Users\UserPrivateContactTable;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** The private phone book of a user, whose editor went with the phone invoices. */
final class UserPrivateContactController extends Controller
{
    public function index(Request $request, User $user, #[CurrentUser] User $reader): AnonymousResourceCollection
    {
        $table = UserPrivateContactTable::for($reader, $user);

        return $table->answer($table->rows($user->privateContacts()->with(['contactType.translations', 'countries']), $request));
    }
}
