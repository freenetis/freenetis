<?php

declare(strict_types=1);

namespace App\Domain\Users\Queries;

use App\Models\Member;
use App\Models\User;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/**
 * A user is a record of the installation: they are of the tenant of their member and a guest wherever else they have a
 * role. Everything about them is decided in the tenant of their member; elsewhere they are only seen.
 */
final class UserTenants
{
    /** @var array<int, int|null> member => tenant, which a member never leaves */
    private array $homes = [];

    /** @var array<int, list<int>> user => every tenant they have a role in */
    private array $works = [];

    public function __construct(private readonly Tenancy $tenancy) {}

    /**
     * Reads the tenants of several users at once, where each would be asked about alone.
     *
     * @param  iterable<mixed>  $users
     */
    public function prepare(iterable $users): void
    {
        $users = array_filter([...$users], static fn (mixed $user): bool => $user instanceof User);
        $members = [];

        foreach ($users as $user) {
            if ($user->member_id !== null && ! array_key_exists($user->member_id, $this->homes) && $this->told($user) === null) {
                $members[] = $user->member_id;
            }
        }

        if ($members !== []) {
            $this->homes += $this->tenancy->everywhere(static fn (): array => Member::withTrashed()
                ->whereKey(array_unique($members))->get(['id', 'tenant_id'])
                ->mapWithKeys(static fn (Member $member): array => [$member->id => $member->tenant_id])->all());
        }

        $guests = array_filter($users, function (User $user): bool {
            $home = $this->homeOf($user);

            return $home !== null && ! $this->isRead($home) && ! array_key_exists($user->id, $this->works);
        });

        if ($guests !== []) {
            $this->works += $this->worksOf(array_map(static fn (User $user): int => $user->id, $guests));
        }
    }

    /** The tenant of their member, whether the reader reads it or not; null for a user without a member. */
    public function homeOf(User $user): ?int
    {
        $member = $user->member_id;

        if ($member === null) {
            return null;
        }

        return $this->homes[$member] ??= $this->told($user) ?? $this->tenancy->everywhere(
            static fn (): ?int => Member::withTrashed()->find($member, ['id', 'tenant_id'])?->tenant_id,
        );
    }

    public function isRead(int $tenant): bool
    {
        $visible = $this->tenancy->visible();

        return $visible === null || in_array($tenant, $visible, true);
    }

    /** @return list<int> the tenants read, besides that of their member, they have a role in */
    public function guestIn(User $user): array
    {
        $home = $this->homeOf($user);
        $works = $this->works[$user->id] ?? $this->worksOf([$user->id])[$user->id];

        return array_values(array_filter($works, fn (int $tenant): bool => $tenant !== $home && $this->isRead($tenant)));
    }

    /** Where a page of the user is answered: the tenant of their member, or one they are a guest of. */
    public function answeredIn(User $user): ?int
    {
        $home = $this->homeOf($user);

        return $home === null || $this->isRead($home) ? $home : ($this->guestIn($user)[0] ?? null);
    }

    /**
     * The users the tenants read know: of their members, their guests, and those of no member.
     *
     * @param  Builder<User>  $users
     */
    public function known(Builder $users): void
    {
        $visible = $this->tenancy->visible();

        if ($visible === null) {
            return;
        }

        $team = Config::string('permission.column_names.team_foreign_key');
        $roles = Config::string('permission.table_names.model_has_roles');
        $key = Config::string('permission.column_names.model_morph_key');

        $users->where(static fn (Builder $any): Builder => $any
            ->whereNull('users.member_id')
            ->orWhereIn('users.member_id', Member::withTrashed()->select('members.id'))
            ->orWhereExists(static fn (QueryBuilder $given): QueryBuilder => $given->selectRaw('1')->from($roles)
                ->whereColumn("{$roles}.{$key}", 'users.id')
                ->where("{$roles}.model_type", (new User)->getMorphClass())
                ->whereIn("{$roles}.{$team}", $visible)));
    }

    /** What the record itself knows: `UsersOverview` has read it with the row, a user reached through their member has them. */
    private function told(User $user): ?int
    {
        $read = $user->getAttribute('member_tenant_id')
            ?? ($user->relationLoaded('member') ? $user->member?->tenant_id : null);

        return is_int($read) ? $read : null;
    }

    /**
     * @param  array<int>  $users
     * @return array<int, list<int>> user => the tenants they have a role in
     */
    private function worksOf(array $users): array
    {
        $team = Config::string('permission.column_names.team_foreign_key');
        $key = Config::string('permission.column_names.model_morph_key');
        $works = array_fill_keys($users, []);

        foreach (DB::table(Config::string('permission.table_names.model_has_roles'))
            ->where('model_type', (new User)->getMorphClass())->whereIn($key, $users)->where($team, '>', 0)
            ->orderBy($team)->distinct()->get(["{$key} as user", "{$team} as tenant"]) as $role) {
            if (is_int($role->user) && is_int($role->tenant)) {
                $works[$role->user][] = $role->tenant;
            }
        }

        return $works;
    }
}
