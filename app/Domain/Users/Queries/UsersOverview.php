<?php

declare(strict_types=1);

namespace App\Domain\Users\Queries;

use App\Models\Contact;
use App\Models\Member;
use App\Models\User;
use App\Support\Database\TextMatch;
use App\Support\Tenancy\Tenancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * A derived table named `users`, so the listing qualifies `member_name` like a column of `users`. `full_name` is
 * composed as `User::fullName()` composes it, legacy `User_Model::get_full_name` without its spare space at a missing part; `name_order` sorts it by the
 * surname first.
 */
final readonly class UsersOverview
{
    /** @var array<string, int> filter => the contact type it searches */
    public const array CONTACT_TYPES = [
        'email' => Contact::EMAIL,
        'phone' => Contact::PHONE,
        'jabber' => Contact::JABBER,
        'icq' => Contact::ICQ,
    ];

    private const int OFFERED = 50;

    public function __construct(private Tenancy $tenancy) {}

    /**
     * A user is everybody's, so a tenant reads those whose member is its own and its guests, who have a role in it.
     *
     * @return Builder<User>
     */
    public function query(): Builder
    {
        return User::query()->fromSub($this->flattened(), 'users');
    }

    /** @return Builder<User> of an archived member those archived too */
    public function ofMember(Member $member): Builder
    {
        return $this->query()->when($member->trashed(), static fn (Builder $users) => $users->withTrashed())->where('users.member_id', $member->id);
    }

    /** @return Collection<int, User> */
    public function toChoose(string $search): Collection
    {
        $users = $this->query()->whereNull('users.deleted_at');

        foreach (preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $users->where(static function (Builder $any) use ($word): void {
                TextMatch::like($any, 'users.name_order', $word);
                TextMatch::like($any, 'users.login', $word, boolean: 'or');
            });
        }

        return $users->orderBy('name_order')->orderBy('id')->limit(self::OFFERED)->get();
    }

    /**
     * Each contact of the user is compared on its own, where legacy kept an arbitrary one per user: `is` matches
     * one of them whole, a negation and `empty` keep a user who has none, and a blank contact counts as none. So does
     * one of a guest, whose contacts this tenant does not see.
     *
     * @param  Builder<Model>  $query
     * @param  list<string>  $values  several only of those picked
     */
    public function reachedBy(Builder $query, string $filter, string $operation, array $values): void
    {
        $contacts = Contact::query()
            ->join('users_contacts', 'users_contacts.contact_id', '=', 'contacts.id')
            ->whereColumn('users_contacts.user_id', 'users.id')
            ->when($this->tenancy->visible() !== null, fn (Builder $seen): Builder => $seen->whereIn('users.member_tenant_id', $this->tenancy->visible() ?? []))
            ->where('contacts.type', self::CONTACT_TYPES[$filter]);

        match ($operation) {
            'empty', 'not_empty' => $contacts->where('contacts.value', '<>', ''),
            'one_of', 'not_one_of' => $contacts->whereIn(TextMatch::trimmed('contacts.value'), $values),
            default => TextMatch::like($contacts, 'contacts.value', $values[0], in_array($operation, ['is', 'is_not'], true) ? 'whole' : 'anywhere'),
        };

        $query->whereExists(
            $contacts->select(DB::raw('1'))->toBase(),
            not: in_array($operation, ['not_contains', 'is_not', 'not_one_of', 'empty'], true),
        );
    }

    /**
     * The contacts of the listed users but guests, each with how many of them have it.
     *
     * @param  Builder<Model>  $query
     * @return list<array{value: string, count: int}>
     */
    public function contactsAmong(Builder $query, string $filter, string $part, int $most): array
    {
        $visible = $this->tenancy->visible();
        $value = TextMatch::trimmed('contacts.value');
        $query->when($visible !== null, static fn (Builder $seen): Builder => $seen->whereIn('users.member_tenant_id', $visible ?? []));

        $contacts = Contact::query()
            ->join('users_contacts', 'users_contacts.contact_id', '=', 'contacts.id')
            ->whereIn('users_contacts.user_id', $query->toBase()->reorder()->select('users.id'))
            ->where('contacts.type', self::CONTACT_TYPES[$filter])
            ->where($value, '<>', '');

        if ($part !== '') {
            TextMatch::like($contacts, 'contacts.value', $part);
        }

        /** @var literal-string $written */
        $written = $value->getValue($contacts->getQuery()->getGrammar());

        return array_values($contacts->toBase()
            ->selectRaw($written.' AS value')->selectRaw('count(DISTINCT users_contacts.user_id) AS users')
            ->groupBy($value)->orderBy($value)->limit($most)
            ->pluck('users', 'value')
            ->map(static fn (mixed $users, int|string $value): array => ['value' => (string) $value, 'count' => is_numeric($users) ? (int) $users : 0])
            ->all());
    }

    private function flattened(): QueryBuilder
    {
        $tenants = $this->tenancy->visible();

        return DB::table('users')
            ->when($tenants !== null, static fn (QueryBuilder $users): QueryBuilder => $users->where(
                static fn (QueryBuilder $either): QueryBuilder => $either
                    ->whereIn('members.tenant_id', $tenants ?? [])
                    ->orWhereExists(static fn (QueryBuilder $roles): QueryBuilder => $roles->selectRaw('1')->from('model_has_roles')
                        ->whereColumn('model_has_roles.model_id', 'users.id')
                        ->where('model_has_roles.model_type', (new User)->getMorphClass())
                        ->whereIn('model_has_roles.tenant_id', $tenants ?? [])),
            ))
            ->leftJoin('members', 'members.id', '=', 'users.member_id')
            ->select([
                'users.id',
                'users.member_id',
                'users.name',
                'users.middle_name',
                'users.surname',
                'users.login',
                'users.type',
                'users.birthday',
                'users.deleted_at',
            ])
            ->selectRaw("concat_ws(' ', nullif(users.pre_title, ''), nullif(users.name, ''), nullif(users.middle_name, ''), nullif(users.surname, ''))"
                ." || coalesce(', ' || nullif(users.post_title, ''), '') AS full_name")
            ->selectRaw("concat_ws(' ', nullif(users.surname, ''), nullif(users.name, ''), nullif(users.middle_name, '')) AS name_order")
            ->selectRaw('members.name AS member_name, members.tenant_id AS member_tenant_id');
    }
}
