<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Archives;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Contracts\Archivable;
use App\Models\Enums\UserKind;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class Member extends Model implements Archivable
{
    /** @use HasFactory<MemberFactory> */
    use Archives, BelongsToTenant, HasFactory;

    protected $table = 'members';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'name',
        'address_point_id',
        'external_type',
        'organization_identifier',
        'vat_organization_identifier',
        'locked',
        'comment',
        'notification_by_redirection',
        'notification_by_email',
        'notification_by_sms',
    ];

    /**
     * Members former everywhere who left the last of it at least that many years ago; one with a leaving date
     * missing is not among them, nor is an operator.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    #[Scope]
    protected function formerPastLimit(Builder $query, int $years): Builder
    {
        $limit = now()->subYears($years)->toDateString();

        return $query->whereDoesntHave('operator')->whereHas('affiliations')->whereDoesntHave(
            'affiliations',
            static fn (Builder $kept): Builder => $kept->where(static fn (Builder $any): Builder => $any
                ->whereNull('type')
                ->orWhere('type', '<>', Affiliation::FORMER)
                ->orWhereNull('leaving_date')
                ->orWhere('leaving_date', '>', $limit)),
        );
    }

    /**
     * What the member is to each operator, the leading one first (`AffiliationState`), then of the older operator.
     *
     * @return Collection<int, Affiliation>
     */
    public function rankedAffiliations(): Collection
    {
        return $this->affiliations->sortBy(
            static fn (Affiliation $affiliation): array => [$affiliation->state()->rank(), $affiliation->operator_id],
        )->values();
    }

    /** A row of `MembersOverview` holds a column named as the relation, so the relation is asked for by name. */
    public function isOperator(): bool
    {
        return $this->relationLoaded('operator') ? $this->getRelation('operator') !== null : $this->operator()->exists();
    }

    /** Waits for some operator to accept them. */
    public function isApplicant(): bool
    {
        return $this->affiliations->contains(static fn (Affiliation $affiliation): bool => $affiliation->isApplicant());
    }

    /** Whether the member was affiliated and no longer is with anyone; an operator goes on, whomever it left. */
    public function isFormer(): bool
    {
        return ! $this->isOperator()
            && $this->affiliations->isNotEmpty()
            && $this->affiliations->every(static fn (Affiliation $affiliation): bool => $affiliation->isFormer());
    }

    /**
     * Which of the affiliations a row of a listing is of (`affiliation_id`, `MembersOverview` and `ApplicantsOverview`);
     * one of an archived member is not there.
     *
     * @return BelongsTo<Affiliation, $this>
     */
    public function listedAffiliation(): BelongsTo
    {
        return $this->belongsTo(Affiliation::class, 'affiliation_id')->whereHas('member');
    }

    /** @return BelongsTo<AddressPoint, $this> */
    public function addressPoint(): BelongsTo
    {
        return $this->belongsTo(AddressPoint::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Permanent 1, temporary 2, off the whitelist 0, as legacy sends it.
     * Permanent wins over temporary; legacy leaves the choice to `GROUP BY`.
     */
    public function whitelistState(): int
    {
        $permanent = $this->membersWhitelists()
            ->whereDate('since', '<=', now())
            ->whereDate('until', '>=', now())
            ->orderByDesc('permanent')
            ->value('permanent');

        if ($permanent === null) {
            return 0;
        }

        return $permanent ? 1 : 2;
    }

    /**
     * A member has at most one main user (`User_Model::MAIN_USER`).
     *
     * @return HasOne<User, $this>
     */
    public function mainUser(): HasOne
    {
        return $this->hasOne(User::class)->chaperone('member')->where('type', UserKind::MainUser);
    }

    /**
     * The address the member lives at, when it differs from the connection
     * point.
     *
     * @return HasOneThrough<AddressPoint, MembersDomicile, $this>
     */
    public function domicile(): HasOneThrough
    {
        return $this->hasOneThrough(
            AddressPoint::class,
            MembersDomicile::class,
            'member_id',
            'id',
            'id',
            'address_point_id',
        );
    }

    /** Both addresses with all the page and the form read of them, the coordinates included; an archived one is still the member's. */
    public function choiceLabel(): string
    {
        return "{$this->name} ({$this->id})";
    }

    public function loadAddresses(): static
    {
        return $this->load([
            'addressPoint' => fn ($query) => $query->withTrashed()->withCoordinates()->with(['street', 'town', 'country']),
            'domicile' => fn ($query) => $query->withTrashed()->withCoordinates()->with(['street', 'town', 'country']),
        ]);
    }

    /**
     * The computed quota is one row per member.
     *
     * @return HasOne<AllowedSubnetsCount, $this>
     */
    public function allowedSubnetsCount(): HasOne
    {
        return $this->hasOne(AllowedSubnetsCount::class);
    }

    /** @return HasMany<Affiliation, $this> */
    public function affiliations(): HasMany
    {
        return $this->hasMany(Affiliation::class);
    }

    /**
     * There when the member keeps accounts that others are affiliated with.
     *
     * @return HasOne<Operator, $this>
     */
    public function operator(): HasOne
    {
        return $this->hasOne(Operator::class);
    }

    /** @return HasMany<Account, $this> */
    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    /** @return HasMany<AllowedSubnet, $this> */
    public function allowedSubnets(): HasMany
    {
        return $this->hasMany(AllowedSubnet::class);
    }

    /** @return HasMany<BankAccount, $this> */
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BankAccount::class);
    }

    /** @return HasMany<ConnectionRequest, $this> */
    public function connectionRequests(): HasMany
    {
        return $this->hasMany(ConnectionRequest::class);
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** @return HasMany<IpAddress, $this> */
    public function ipAddresses(): HasMany
    {
        return $this->hasMany(IpAddress::class);
    }

    /**
     * Legacy declares `has_one` and treats it so: one row, created, overwritten,
     * or deleted when it equals the connection point's address.
     *
     * @return HasOne<MembersDomicile, $this>
     */
    public function membersDomicile(): HasOne
    {
        return $this->hasOne(MembersDomicile::class);
    }

    /** @return HasMany<MembersWhitelist, $this> */
    public function membersWhitelists(): HasMany
    {
        return $this->hasMany(MembersWhitelist::class);
    }

    /** @return HasManyThrough<MembershipInterrupt, Affiliation, $this> */
    public function membershipInterrupts(): HasManyThrough
    {
        return $this->hasManyThrough(MembershipInterrupt::class, Affiliation::class);
    }

    /** @return HasMany<SubnetsOwner, $this> */
    public function subnetsOwners(): HasMany
    {
        return $this->hasMany(SubnetsOwner::class);
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** @return HasMany<Transfer, $this> */
    public function transfers(): HasMany
    {
        return $this->hasMany(Transfer::class);
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'address_point_id' => 'integer',
            'external_type' => 'integer',
            'locked' => 'boolean',
            'notification_by_redirection' => 'boolean',
            'notification_by_email' => 'boolean',
            'notification_by_sms' => 'boolean',
        ];
    }
}
