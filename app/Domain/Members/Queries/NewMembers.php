<?php

declare(strict_types=1);

namespace App\Domain\Members\Queries;

use App\Domain\Operators\Queries\OperatorsRead;
use App\Models\Affiliation;
use App\Models\Enums\AffiliationKind;
use App\Models\Member;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\Collection;

/**
 * A member not saved yet, affiliated with the operator of the tenant it goes to. Where the tenant has several, the
 * reader says which; one with none keeps members of its network affiliated with nobody.
 */
final readonly class NewMembers
{
    public function __construct(private OperatorsRead $operators, private Tenancy $tenancy) {}

    public function draft(?int $operator): Member
    {
        $offered = $this->offered();
        $chosen = count($offered) === 1 ? array_key_first($offered) : $operator;
        $affiliations = $chosen === null || ! isset($offered[$chosen])
            ? []
            : [new Affiliation(['operator_id' => $chosen, 'kind' => $this->prevailing($chosen)])];

        return new Member()->setRelation('affiliations', new Collection($affiliations));
    }

    /** @return array<int, string> the operators still to choose from; none where there is nothing to ask */
    public function toChoose(Member $draft): array
    {
        $offered = $this->offered();

        return $draft->affiliations->isEmpty() && count($offered) > 1 ? $offered : [];
    }

    /** @return array<int, string> */
    public function offered(): array
    {
        $tenant = $this->tenancy->writing();

        return $tenant === null ? [] : array_intersect_key(
            $this->operators->names(),
            array_filter($this->operators->all(), static fn (array $operator): bool => $operator['tenant'] === $tenant),
        );
    }

    private function prevailing(int $operator): AffiliationKind
    {
        $kind = Affiliation::query()->where('operator_id', $operator)
            ->groupBy('kind')->orderByRaw('count(*) DESC')->toBase()->value('kind');

        return AffiliationKind::tryFrom(is_string($kind) ? $kind : '') ?? AffiliationKind::Member;
    }
}
