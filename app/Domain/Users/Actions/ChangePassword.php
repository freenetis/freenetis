<?php

declare(strict_types=1);

namespace App\Domain\Users\Actions;

use App\Domain\Auth\Actions\EndSessions;
use App\Domain\Users\RandomPassword;
use App\Models\User;
use App\Support\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** A new password signs the user out everywhere else and voids a link to a forgotten one. */
final readonly class ChangePassword
{
    public function __construct(private EndSessions $sessions, private Settings $settings) {}

    /**
     * @param  string|null  $password  null for one generated for a single use
     * @param  string|null  $keep  the session the user changes their own password in
     * @return string|null the generated password, told only now
     */
    public function handle(User $user, ?string $password, ?string $keep = null): ?string
    {
        $generated = $password === null ? RandomPassword::make(max(10, $this->settings->int('security_password_length'))) : null;

        DB::transaction(function () use ($user, $password, $generated, $keep): void {
            $user->update([
                'password' => Hash::make($password ?? (string) $generated),
                'password_is_onetime' => $generated !== null,
                'password_request' => null,
            ]);
            $this->sessions->handle($user, $keep);
        });

        return $generated;
    }
}
