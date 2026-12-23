<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Models\Affiliation;
use App\Models\Device;
use App\Models\DnsZone;
use App\Models\Iface;
use App\Models\IpAddress;
use App\Models\Member;
use App\Models\SubnetsOwner;
use App\Models\User;
use App\Support\Settings\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** What a member has in the network, and which former members keep it longer than the settings let them. */
final readonly class MembersDevices
{
    public function __construct(private Settings $settings) {}

    /** @return Builder<Device> */
    public function devices(Member $member): Builder
    {
        return Device::query()->whereIn('user_id', User::withTrashed()->where('member_id', $member->id)->select('id'));
    }

    /** @return Builder<IpAddress> an address a DNS zone runs on stays */
    public function addresses(Member $member): Builder
    {
        return $this->free(IpAddress::query()->where(fn (Builder $any): Builder => $any
            ->where('member_id', $member->id)
            ->orWhereIn('iface_id', Iface::withTrashed()->whereIn('device_id', $this->devices($member)->select('id'))->select('id'))));
    }

    /** @return Builder<SubnetsOwner> */
    public function subnets(Member $member): Builder
    {
        return SubnetsOwner::query()->where('member_id', $member->id);
    }

    /** Whether the time a former member keeps their devices for is over. */
    public function areDue(Member $member, CarbonImmutable $today): bool
    {
        $left = $member->affiliations->max(static fn (Affiliation $affiliation): ?string => $affiliation->leaving_date?->toDateString());

        return $this->settings->bool('former_member_auto_device_remove') && $member->isFormer() && is_string($left)
            && CarbonImmutable::parse($left)->addMonthsNoOverflow($this->delay())->lessThan($today->startOfDay());
    }

    /** @return Builder<Member> the former members who left some day and still have something to take away */
    public function formerWithAny(): Builder
    {
        return Member::query()->whereDoesntHave('operator')
            ->whereHas('affiliations')
            ->whereDoesntHave('affiliations', static fn (Builder $kept): Builder => $kept->whereNull('type')->orWhere('type', '<>', Affiliation::FORMER))
            ->where(fn (Builder $any): Builder => $any
                ->whereHas('users', static fn (Builder $user): Builder => $user->withTrashed()->whereHas('devices'))
                ->orWhereIn('id', SubnetsOwner::query()->select('member_id'))
                ->orWhereIn('id', $this->free(IpAddress::query()->whereNotNull('member_id'))->select('member_id')));
    }

    /**
     * @param  Builder<IpAddress>  $addresses
     * @return Builder<IpAddress>
     */
    private function free(Builder $addresses): Builder
    {
        return $addresses
            ->whereNotIn('id', DnsZone::query()->whereNotNull('ip_address_id')->select('ip_address_id'))
            ->whereNotIn('id', DB::table('dns_zones_map')->whereNotNull('ip_address_id')->select('ip_address_id'));
    }

    private function delay(): int
    {
        return max(0, $this->settings->int('former_member_auto_device_remove_delay'));
    }
}
