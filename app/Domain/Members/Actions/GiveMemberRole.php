<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Tenants\Actions\GiveRole;
use App\Models\User;
use App\Support\Settings\Settings;
use Spatie\Permission\Models\Role;

/** The role of a member in place of the one of an applicant, both chosen by the settings of the tenant. */
final readonly class GiveMemberRole
{
    public function __construct(private GiveRole $roles, private Settings $settings) {}

    /** @return bool false where the settings name no role */
    public function handle(User $user, int $tenant): bool
    {
        $applicant = Role::query()->find($this->settings->int('applicant_role_id'));
        $member = Role::query()->find($this->settings->int('member_role_id'));

        if (! $member instanceof Role) {
            return false;
        }

        if ($applicant instanceof Role && $applicant->id !== $member->id) {
            $this->roles->handle($user, $applicant, $tenant, take: true);
        }

        $this->roles->handle($user, $member, $tenant);

        return true;
    }
}
