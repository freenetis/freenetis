<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\IpAddress;
use App\Models\User;
use App\Policies\Concerns\AnswersForModules;
use App\Support\Modules\Module;
use App\Support\Modules\Modules;
use Illuminate\Auth\Access\Response;

/** Both answers read the messages the listing loaded with the address, so a row costs no query. */
class IpAddressPolicy
{
    use AnswersForModules;

    public function __construct(private readonly Modules $modules) {}

    public function cancelRedirection(User $user, IpAddress $address): Response
    {
        return $this->behind(Module::Redirection, $this->isRedirected($address) && $user->can('redirect.delete'));
    }

    public function previewRedirection(User $user, IpAddress $address): Response
    {
        return $this->behind(
            Module::Redirection,
            $this->isRedirected($address) && $user->can('messages.member.view'),
        );
    }

    private function isRedirected(IpAddress $address): bool
    {
        return $address->relationLoaded('messages') && $address->messages->isNotEmpty();
    }
}
