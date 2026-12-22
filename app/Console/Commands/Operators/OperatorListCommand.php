<?php

declare(strict_types=1);

namespace App\Console\Commands\Operators;

use App\Models\Operator;
use App\Support\Tenancy\Tenancy;
use Illuminate\Console\Command;

final class OperatorListCommand extends Command
{
    protected $signature = 'freenetis:operator:list';

    protected $description = 'Vypíše provozovatele všech organizací a kolik má každý členů a zákazníků.';

    public function handle(Tenancy $tenancy): int
    {
        $operators = $tenancy->everywhere(static fn () => Operator::query()
            ->with(['tenant:id,slug', 'member:id,name'])
            ->withCount('affiliations')
            ->orderBy('id')
            ->get());

        $this->table(['id', 'organizace', 'subjekt', 'název', 'členů a zákazníků'], $operators->map(static fn (Operator $operator): array => [
            $operator->id,
            $operator->tenant?->slug,
            $operator->member_id,
            $operator->member?->name,
            $operator->affiliations_count,
        ])->all());

        return self::SUCCESS;
    }
}
