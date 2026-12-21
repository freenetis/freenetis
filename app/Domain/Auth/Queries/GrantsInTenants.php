<?php

declare(strict_types=1);

namespace App\Domain\Auth\Queries;

use App\Models\User;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Support\Facades\Config;

/**
 * What a user may do in each tenant, through their roles and granted to them directly, in one query.
 * A tenant where they have a role without permissions is there with none.
 */
final readonly class GrantsInTenants
{
    public function __construct(private ConnectionResolverInterface $database) {}

    /** @return array<int, array<string, true>> tenant (0 for the installation) => permission names */
    public function of(User $user): array
    {
        $guard = Config::string('auth.defaults.guard', 'web');
        $type = $user->getMorphClass();

        /** @var list<object{tenant_id: int, name: string|null}> $rows */
        $rows = $this->database->connection()->select(<<<'SQL'
            SELECT r.tenant_id, p.name
            FROM model_has_roles r
            LEFT JOIN role_has_permissions rp ON rp.role_id = r.role_id
            LEFT JOIN permissions p ON p.id = rp.permission_id AND p.guard_name = ?
            WHERE r.model_type = ? AND r.model_id = ?
            UNION
            SELECT d.tenant_id, p.name
            FROM model_has_permissions d
            JOIN permissions p ON p.id = d.permission_id AND p.guard_name = ?
            WHERE d.model_type = ? AND d.model_id = ?
            SQL, [$guard, $type, $user->id, $guard, $type, $user->id]);

        $grants = [];

        foreach ($rows as $row) {
            $tenant = $row->tenant_id;
            $grants[$tenant] ??= [];

            if (is_string($row->name)) {
                $grants[$tenant][$row->name] = true;
            }
        }

        return $grants;
    }
}
