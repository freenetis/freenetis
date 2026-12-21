<?php

declare(strict_types=1);

namespace App\Console\Commands\Tenants;

use App\Models\TenantType;
use App\Support\Modules\Module;
use Illuminate\Console\Command;

final class TenantTypeCommand extends Command
{
    protected $signature = 'freenetis:tenant:type
        {name : název typu}
        {--module=* : modul, který typ nabízí; bez voleb všechny}';

    protected $description = 'Založí typ tenanta, nebo mu nastaví nabízené moduly.';

    protected $help = <<<'TEXT'
    Typ nabízí moduly; tenant si je v nastavení zapíná a vypíná jen
    v rámci té nabídky. Moduly instalace (api, email, forgotten_password,
    sms) se nenabízejí, platí pro celou instalaci.
    TEXT;

    public function handle(): int
    {
        $offered = array_map(static fn (Module $module): string => $module->value, Module::ofTenants());
        $asked = $this->option('module');
        $modules = is_array($asked) && $asked !== [] ? array_values(array_filter($asked, is_string(...))) : $offered;
        $unknown = array_diff($modules, $offered);

        if ($unknown !== []) {
            $this->error('Takové moduly tenant mít nemůže: '.implode(', ', $unknown).'. Může: '.implode(', ', $offered).'.');

            return self::FAILURE;
        }

        $name = $this->argument('name');
        $type = TenantType::query()->updateOrCreate(['name' => is_string($name) ? $name : ''], ['modules' => $modules]);
        $this->info("Typ {$type->name} nabízí: ".($modules === [] ? 'nic' : implode(', ', $modules)).'.');

        return self::SUCCESS;
    }
}
