<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Support\Settings\Settings;

/** Redirections wait for the setting that allows them. */
final class ListMemberIpAddressesRequest extends MemberListingRequest
{
    protected function available(): bool
    {
        return app(Settings::class)->bool('redirection_enabled');
    }
}
