<?php

declare(strict_types=1);

namespace App\Http\Forms\Members;

use App\Http\Forms\Addresses\AddressFields;
use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\Group;
use App\Http\Forms\Schema\Span;
use App\Http\Forms\Schema\When;

/** Where a member is connected and where they live, each searched for at once, with a button that swaps the two. */
final class MemberAddresses
{
    /**
     * @param  When  $differs  when the member lives elsewhere
     * @param  bool  $differing  whether the one stored does
     * @return list<Group>
     */
    public static function groups(AddressFields $point, AddressFields $domicile, When $differs, bool $differing): array
    {
        $pairs = array_combine(array_values($point->fills()), array_values($domicile->fills()));

        return [
            Group::make('address')->lookup('address-lookup', (string) __('addresses.lookup'), $point->fills())->fields(...$point->fields()),
            Group::make('domicile')
                ->lookup('address-lookup', (string) __('addresses.lookup'), $domicile->fills(), $differs)
                ->swap((string) __('members.swap_addresses'), $pairs, $differs)
                ->fields(
                    Field::checkbox('domicile_use')->span(Span::Full)->stored($differing)->default($differing)->rules(['boolean']),
                    ...$domicile->fields(),
                ),
        ];
    }
}
