<?php

declare(strict_types=1);

namespace App\Domain\Tenants\Queries;

use Illuminate\Database\ConnectionResolverInterface;

/** The modules the type of each tenant offers, the archived tenants' included, in one query. */
final readonly class OfferedModules
{
    public function __construct(private ConnectionResolverInterface $database) {}

    /** @return array<int, array<string, true>> tenant => module values */
    public function all(): array
    {
        /** @var list<object{id: int, modules: string}> $rows */
        $rows = $this->database->connection()->select(
            'SELECT t.id, ty.modules FROM tenants t JOIN tenant_types ty ON ty.id = t.tenant_type_id',
        );

        $offered = [];

        foreach ($rows as $row) {
            $modules = json_decode($row->modules, true);
            $offered[$row->id] = is_array($modules) ? array_fill_keys(array_filter($modules, is_string(...)), true) : [];
        }

        return $offered;
    }
}
