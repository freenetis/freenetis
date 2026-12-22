<?php

declare(strict_types=1);

namespace App\Domain\Operators\Queries;

use App\Models\Operator;

/** The operators of the tenants read, in one query. Their names are said only where a tenant has several to tell apart. */
final class OperatorsRead
{
    /** @var array<int, array{tenant: int, member_id: int, name: string}>|null */
    private ?array $operators = null;

    /** Whether one of the tenants read, or the one named, has several operators. */
    public function severalInATenant(?int $tenant = null): bool
    {
        $counts = array_count_values(array_column($this->all(), 'tenant'));

        return ($tenant === null ? max([0, ...$counts]) : $counts[$tenant] ?? 0) > 1;
    }

    /** @return array<int, string> the name of each operator by its id, the oldest first */
    public function names(): array
    {
        return array_map(static fn (array $operator): string => $operator['name'], $this->all());
    }

    /** @return array<int, array{tenant: int, member_id: int, name: string}> */
    public function all(): array
    {
        if ($this->operators === null) {
            $this->operators = [];

            foreach (Operator::query()->withAggregate('member as name', 'name')->orderBy('id')->get() as $operator) {
                $name = $operator->getAttribute('name');
                $this->operators[$operator->id] = [
                    'tenant' => $operator->tenant_id,
                    'member_id' => $operator->member_id,
                    'name' => is_string($name) ? $name : '',
                ];
            }
        }

        return $this->operators;
    }
}
