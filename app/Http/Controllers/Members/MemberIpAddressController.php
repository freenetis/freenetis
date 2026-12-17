<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Http\Controllers\Controller;
use App\Http\Tables\Members\MemberIpAddressTable;
use App\Models\IpAddress;
use App\Models\Member;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The addresses of a member with the redirection on each.
 */
final class MemberIpAddressController extends Controller
{
    public function index(Request $request, Member $member, #[CurrentUser] User $user): AnonymousResourceCollection
    {
        $table = MemberIpAddressTable::for($user, $member);

        // The message an address is redirected by is the one that cancels
        // itself last, and among those the oldest.
        $addresses = IpAddress::query()->ofMember($member)->with(['messages' => fn ($messages) => $messages
            ->orderByDesc('messages.self_cancel')
            ->orderBy('messages_ip_addresses.datetime')]);

        return $table->answer($table->rows($addresses, $request));
    }
}
