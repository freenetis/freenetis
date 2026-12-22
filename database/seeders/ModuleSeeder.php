<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\Settings\Settings;
use Illuminate\Database\Seeder;

/**
 * Switches on the modules whose seeded data would otherwise stay hidden.
 *
 * Tickets, membership interrupts and redirection are off by default, so
 * their pages would answer that the installation does not run them; the
 * search in the Czech register of addresses is off as well.
 */
class ModuleSeeder extends Seeder
{
    /** @var list<string> */
    private const array ENABLED = [
        'approval_enabled',
        'cuzk_whisper_enabled',
        'email_enabled',
        'finance_enabled',
        'membership_interrupt_enabled',
        'networks_enabled',
        'notification_enabled',
        'redirection_enabled',
        'sms_enabled',
        'ticket_system_enabled',
        'works_enabled',
    ];

    public function run(): void
    {
        $settings = app(Settings::class);

        foreach (self::ENABLED as $name) {
            $settings->set($name, true);
        }
    }
}
