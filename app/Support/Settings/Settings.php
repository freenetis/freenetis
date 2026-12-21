<?php

declare(strict_types=1);

namespace App\Support\Settings;

use App\Support\Tenancy\Tenancy;
use App\Support\Tenancy\TenantMissing;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Over the `settings` table, not `config()`: the administrator changes these keys at runtime. An unknown key throws.
 *
 * A key of the installation is one for all; any other is the tenant's own, read in the tenant the question is
 * about. In the view "Vše" of several tenants, outside a record, a key of a tenant reads as its default.
 */
final class Settings
{
    /** The cache's key for the settings of the installation. */
    private const int INSTALLATION = 0;

    /** @var array<int, array<string, bool|int|string>> tenant, or 0 for the installation => values */
    private array $values = [];

    public function __construct(private readonly SettingCatalogue $catalogue, private readonly Tenancy $tenancy) {}

    public function bool(string $key): bool
    {
        return (bool) $this->valueOf($key, SettingType::Bool);
    }

    public function int(string $key): int
    {
        return (int) $this->valueOf($key, SettingType::Int);
    }

    public function string(string $key): string
    {
        return (string) $this->valueOf($key, SettingType::String);
    }

    public function set(string $key, bool|int|string $value): void
    {
        $definition = $this->catalogue->get($key);
        $tenant = $definition->installation ? null : ($this->tenancy->current() ?? throw TenantMissing::forSetting($key));
        $stored = $definition->type->toStorage($value);

        if ($definition->secret) {
            $stored = Crypt::encryptString($stored);
        }

        DB::table('settings')->upsert(
            [['tenant_id' => $tenant, 'name' => $key, 'value' => $stored, 'updated_at' => now()]],
            ['tenant_id', 'name'],
            ['value', 'updated_at'],
        );

        $this->forget();
    }

    public function forget(): void
    {
        $this->values = [];
    }

    private function valueOf(string $key, SettingType $expected): bool|int|string
    {
        $definition = $this->catalogue->get($key);

        if ($definition->type !== $expected) {
            throw new InvalidArgumentException(
                "Nastavení `{$key}` je `{$definition->type->value}`, ne `{$expected->value}`."
            );
        }

        if ($definition->installation) {
            return $this->load(null)[$key] ?? $definition->default;
        }

        $tenant = $this->tenancy->current();

        return $tenant === null ? $definition->default : ($this->load($tenant)[$key] ?? $definition->default);
    }

    /** @return array<string, bool|int|string> */
    private function load(?int $tenant): array
    {
        $scope = $tenant ?? self::INSTALLATION;
        if (isset($this->values[$scope])) {
            return $this->values[$scope];
        }

        $rows = $tenant === null
            ? DB::table('settings')->whereNull('tenant_id')->pluck('value', 'name')
            : DB::table('settings')->where('tenant_id', $tenant)->pluck('value', 'name');

        $values = [];
        foreach ($rows as $name => $value) {
            $key = (string) $name;
            if (! $this->catalogue->has($key) || ! is_string($value)) {
                continue;
            }

            $definition = $this->catalogue->get($key);
            if ($definition->installation !== ($tenant === null)) {
                continue;
            }
            $values[$key] = $this->decoded($definition, $value);
        }

        return $this->values[$scope] = $values;
    }

    private function decoded(SettingDefinition $definition, string $stored): bool|int|string
    {
        if ($definition->secret) {
            try {
                $stored = Crypt::decryptString($stored);
            } catch (DecryptException $failed) {
                throw new RuntimeException("Nastavení `{$definition->key}` nejde rozšifrovat; `APP_KEY` je jiný, než když se ukládalo.", $failed->getCode(), previous: $failed);
            }
        }

        try {
            return $definition->type->fromStorage($stored);
        } catch (InvalidArgumentException $wrongType) {
            throw new InvalidArgumentException("Nastavení `{$definition->key}`: ".$wrongType->getMessage(), $wrongType->getCode(), previous: $wrongType);
        }
    }
}
