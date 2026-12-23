<?php

declare(strict_types=1);

namespace App\Http\Tables\Members;

use App\Http\Resources\IpAddressResource;
use App\Http\Tables\Schema\Column;
use App\Http\Tables\Schema\Mobile;
use App\Http\Tables\Schema\Table;
use App\Models\Member;

/**
 * The whitelist is a state of the member, so one value answers for the whole listing.
 *
 * @extends Table<Member>
 */
final class MemberIpAddressTable extends Table
{
    protected string $key = 'members.ip_addresses';

    protected string $translations = 'ip_addresses';

    protected string $resource = IpAddressResource::class;

    protected int $perPage = 20;

    protected array $perPageOptions = [20, 40, 60, 80, 100];

    protected array $defaultSort = ['ip_address', 'id'];

    protected function columns(): array
    {
        return [
            Column::number('id')->sortable(),
            Column::text('ip_address')->sortable()->searchable(),
            Column::text('redirection')->hideable(),
        ];
    }

    protected function summary(): array
    {
        $state = $this->parent->whitelistState();
        $name = [1 => 'permanent', 2 => 'temporary'][$state] ?? 'none';

        return [array_filter([
            'name' => 'whitelisted',
            'label' => (string) __('ip_addresses.summary.whitelisted'),
            'value' => (string) __('ip_addresses.whitelist.'.$name),
            'tone' => $state === 0 ? null : 'success',
        ], static fn (?string $value): bool => $value !== null)];
    }

    protected function mobile(): Mobile
    {
        return Mobile::card(title: 'ip_address', identifier: 'id')->lines('redirection');
    }
}
