<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Members\ListMemberIpAddressesRequest;
use App\Http\Resources\IpAddressResource;
use App\Http\Resources\MemberListingAbilities;
use App\Http\Resources\Table\TableField;
use App\Http\Resources\Table\TableFields;
use App\Models\IpAddress;
use App\Models\Member;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * The addresses of a member, and the redirections standing on them.
 *
 * Over this many addresses the old version refuses to offer the bulk
 * activation at all (`members.php:1984`), so the page is told whether it
 * may offer it.
 */
final class MemberIpAddressController extends Controller
{
    private const int PER_PAGE = 50;

    private const int TOO_MANY_TO_REDIRECT = 1000;

    public function index(
        ListMemberIpAddressesRequest $request,
        Member $member,
        MemberListingAbilities $abilities,
    ): AnonymousResourceCollection {
        $fields = $this->fields();
        $query = $this->of($member);
        $addresses = $this->rows($request, $query->clone(), $fields);

        // A second count, and deliberately so: the button asks how many
        // addresses the member **has**, not how many are on screen after a
        // filter — the old version's threshold is a statement about the
        // member (`members.php:1984`).
        $total = $query->clone()->toBase()->getCountForPagination();

        // The whitelist is asked per address by the old version, with the
        // member of the address **and** the member of the device's user.
        // No address in the production copy has two different ones of
        // those, so it is a state of the member and one value answers for
        // the whole listing.
        return IpAddressResource::collection($addresses)->additional(['meta' => [
            'fields' => $fields->toMeta(),
            'whitelisted' => $member->whitelistState(),
            'abilities' => $abilities->ipAddresses(
                $this->userOf($request),
                $total < self::TOO_MANY_TO_REDIRECT,
            ),
        ]]);
    }

    /**
     * The page of addresses the reader asked for.
     *
     * The message that stands on an address is the one that cancels
     * itself, and of those the oldest. Loaded in that order, it is the
     * first of them.
     *
     * @param  Builder<IpAddress>  $query
     * @return LengthAwarePaginator<int, IpAddress>
     */
    private function rows(
        ListMemberIpAddressesRequest $request,
        Builder $query,
        TableFields $fields,
    ): LengthAwarePaginator {
        return QueryBuilder::for($query)
            ->allowedFilters(...$fields->filters())
            ->allowedSorts(...$fields->sorts())
            ->defaultSort('ip_address')
            ->with(['messages' => fn ($messages) => $messages
                ->orderByDesc('messages.self_cancel')
                ->orderBy('messages_ip_addresses.datetime')])
            ->paginate($request->integer('per_page', self::PER_PAGE))
            ->appends($request->query());
    }

    /**
     * Both ways an address belongs to a member: it is theirs, or it hangs
     * on a device of one of their users. The old version joins its way
     * there and then has to undo the rows the joins multiply; asking
     * whether such a device exists keeps one row per address.
     *
     * @return Builder<IpAddress>
     */
    private function of(Member $member): Builder
    {
        return IpAddress::query()->where(fn (Builder $either): Builder => $either
            ->where('ip_addresses.member_id', $member->id)
            ->orWhereHas(
                'iface.device.user',
                fn (Builder $user): Builder => $user->where('users.member_id', $member->id),
            ));
    }

    private function fields(): TableFields
    {
        return TableFields::of(
            TableField::make('id')->sortable(),
            TableField::make('ip_address')->sortable()->searchable(),
            TableField::make('redirection'),
        );
    }
}
