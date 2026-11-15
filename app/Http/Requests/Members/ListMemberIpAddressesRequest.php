<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Support\Settings\Settings;

/** Redirections wait for the setting that allows them. */
final class ListMemberIpAddressesRequest extends MemberListingRequest
{
    protected function unavailable(): ?string
    {
        if (app(Settings::class)->bool('redirection_enabled')) {
            return null;
        }

        return __('members.redirections.refused');
    }
}
