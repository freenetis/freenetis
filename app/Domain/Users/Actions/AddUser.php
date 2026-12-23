<?php

declare(strict_types=1);

namespace App\Domain\Users\Actions;

use App\Domain\Members\Actions\GiveMemberRole;
use App\Domain\Users\Events\UserAdded;
use App\Domain\Users\NewUser;
use App\Domain\Users\RandomPassword;
use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\User;
use App\Support\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Another user of a member, with the role of a member. */
final readonly class AddUser
{
    public function __construct(private GiveMemberRole $roles, private Settings $settings) {}

    /** @param  array<string, mixed>  $values  what the form held */
    public function handle(Member $member, array $values): NewUser
    {
        $password = is_string($values['password'] ?? null) ? $values['password'] : null;
        $generated = $password === null ? RandomPassword::make(max(10, $this->settings->int('security_password_length'))) : null;

        return DB::transaction(function () use ($member, $values, $password, $generated): NewUser {
            $user = User::query()->create([
                ...array_diff_key($values, ['password' => true, 'generate_password' => true]),
                'member_id' => $member->id,
                'type' => UserKind::Other,
                'password' => Hash::make($password ?? (string) $generated),
                'password_is_onetime' => $generated !== null,
                'application_password' => RandomPassword::make(),
                'settings' => [],
            ]);

            UserAdded::dispatch($user);

            return new NewUser($user, $generated, $this->roles->handle($user, $member->tenant_id));
        });
    }
}
