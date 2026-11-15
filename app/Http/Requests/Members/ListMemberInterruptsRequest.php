<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

use App\Support\Settings\Settings;

/** Interruptions of a membership wait for the setting that allows them. */
final class ListMemberInterruptsRequest extends MemberListingRequest
{
    protected function unavailable(): ?string
    {
        if (app(Settings::class)->bool('membership_interrupt_enabled')) {
            return null;
        }

        return __('members.interrupts.refused');
    }
}
