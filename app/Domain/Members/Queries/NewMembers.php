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

        return $tenant === null ? [] : $this->ofTenant($tenant);
    }

    /** @return array<int, string> */
    public function ofTenant(int $tenant): array
    {
        return array_intersect_key(
            $this->operators->names(),
            array_filter($this->operators->all(), static fn (array $operator): bool => $operator['tenant'] === $tenant),
        );
    }

    /**
     * A member already stored, with the operators they are not affiliated with yet.
     *
     * @return array<int, string>
     */
    public function offeredTo(Member $member): array
    {
        return array_diff_key($this->ofTenant($member->tenant_id), $member->affiliations->keyBy('operator_id')->all());
    }

    /** What a member is to become to one of those operators, not saved yet; null while there is a choice to make. */
    public function another(Member $member, ?int $operator): ?Affiliation
    {
        $offered = $this->offeredTo($member);
        $chosen = count($offered) === 1 ? array_key_first($offered) : $operator;

        return $chosen === null || ! isset($offered[$chosen])
            ? null
            : new Affiliation(['operator_id' => $chosen, 'kind' => $this->prevailing($chosen)])->setRelation('member', $member);
    }

    private function prevailing(int $operator): AffiliationKind
    {
        $kind = Affiliation::query()->where('operator_id', $operator)
            ->groupBy('kind')->orderByRaw('count(*) DESC')->toBase()->value('kind');

        return AffiliationKind::tryFrom(is_string($kind) ? $kind : '') ?? AffiliationKind::Member;
    }
}
