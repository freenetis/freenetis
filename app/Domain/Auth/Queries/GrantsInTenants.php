<?php

declare(strict_types=1);

namespace App\Domain\Auth\Queries;

use App\Models\User;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Support\Facades\Config;

/**
 * What users may do in each tenant, through their roles and granted to them directly, in one query.
 * A tenant where they have a role without permissions is there with none.
 */
final readonly class GrantsInTenants
{
    public function __construct(private ConnectionResolverInterface $database) {}

    /**
     * @param  list<int>  $users
     * @return array<int, array<int, array<string, true>>> user => tenant (0 for the installation) => permission names
     */
    public function ofAll(array $users): array
    {
        $guard = Config::string('auth.defaults.guard', 'web');
        $type = (new User)->getMorphClass();
        $asked = '{'.implode(',', $users).'}';

        /** @var list<object{model_id: int, tenant_id: int, name: string|null}> $rows */
        $rows = $this->database->connection()->select(<<<'SQL'
            SELECT r.model_id, r.tenant_id, p.name
            FROM model_has_roles r
            LEFT JOIN role_has_permissions rp ON rp.role_id = r.role_id
            LEFT JOIN permissions p ON p.id = rp.permission_id AND p.guard_name = ?
            WHERE r.model_type = ? AND r.model_id = ANY(?::bigint[])
            UNION
            SELECT d.model_id, d.tenant_id, p.name
            FROM model_has_permissions d
            JOIN permissions p ON p.id = d.permission_id AND p.guard_name = ?
            WHERE d.model_type = ? AND d.model_id = ANY(?::bigint[])
            SQL, [$guard, $type, $asked, $guard, $type, $asked]);

        $grants = array_fill_keys($users, []);

        foreach ($rows as $row) {
            $grants[$row->model_id][$row->tenant_id] ??= [];

            if (is_string($row->name)) {
                $grants[$row->model_id][$row->tenant_id][$row->name] = true;
            }
        }

        return $grants;
    }
}
