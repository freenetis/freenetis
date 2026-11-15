<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\Settings\Settings;
use Illuminate\Database\Seeder;

/**
 * Moduly, bez kterých by se nasypaná data nedala ukázat.
 *
 * Nastavení se jinak neseeduje — co v tabulce není, platí z výchozí
 * hodnoty katalogu. Jenže tikety, přerušení členství ani přesměrování
 * nejsou ve výchozím stavu zapnuté, takže by jejich stránky odpověděly
 * „tahle instalace to nevede" a data pod nimi by nikdo neviděl.
 */
class ModuleSeeder extends Seeder
{
    /** @var list<string> */
    private const array ENABLED = [
        'approval_enabled',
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
