<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Domain\Users\Queries\DevicesOfUser;
use App\Http\Controllers\Controller;
use App\Http\Tables\Users\UserDeviceTable;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** The devices a user administers. */
final class AdministeredDeviceController extends Controller
{
    public function index(Request $request, User $user, DevicesOfUser $devices, #[CurrentUser] User $reader): AnonymousResourceCollection
    {
        $table = UserDeviceTable::for($reader, $user);

        return $table->answer($table->rows($devices->administered($user), $request));
    }
}
