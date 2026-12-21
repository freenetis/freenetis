<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\UserKind;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use BelongsToTenant, HasFactory, SoftDeletes;

    /**
     * `type` stays an integer: it references `enum_types`, where an administrator
     * adds types, and the data hold values no constant names. Only the two the
     * code decides by are named.
     */
    public const int APPLICANT = 1;

    public const int FORMER = 15;

    /**
     * Member 1 is the association itself: no balance, no membership transfer, no
     * application export.
     */
    public const int ASSOCIATION = 1;

    protected $table = 'members';

    /** @var list<string> */
    protected $fillable = [
        'user_id',
        'sequence_id',
        'sequence_number',
        'registration',
        'name',
        'address_point_id',
        'type',
        'external_type',
        'organization_identifier',
        'vat_organization_identifier',
        'entrance_fee',
        'debt_payment_rate',
        'entrance_fee_left',
        'entrance_fee_date',
        'entrance_date',
        'entrance_form_received',
        'entrance_form_accepted',
        'leaving_date',
        'applicant_registration_datetime',
        'applicant_connected_from',
        'locked',
        'comment',
        'notification_by_redirection',
        'notification_by_email',
        'notification_by_sms',
    ];

    /**
     * Former members who left at least that many years ago; one with no leaving date is not among them.
     *
     * @param  Builder<$this>  $query
     * @return Builder<$this>
     */
    #[Scope]
    protected function formerPastLimit(Builder $query, int $years): Builder
    {
        return $query
            ->where($query->qualifyColumn('type'), self::FORMER)
            ->where($query->qualifyColumn('leaving_date'), '<=', now()->subYears($years)->toDateString());
    }

    /** @return BelongsTo<AddressPoint, $this> */
    public function addressPoint(): BelongsTo
    {
        return $this->belongsTo(AddressPoint::class);
    }

    /** @return BelongsTo<Sequence, $this> */
    public function sequence(): BelongsTo
    {
        return $this->belongsTo(Sequence::class);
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
     * An interrupt lasts as long as the fee period it hangs on, so the dates
     * come from `members_fees`, not from the interrupt.
     *
     * @return HasMany<MembershipInterrupt, $this>
     */
    public function runningInterrupts(): HasMany
    {
        return $this->membershipInterrupts()->whereHas(
            'membersFee',
            fn (Builder $fee): Builder => $fee
                ->whereDate('activation_date', '<=', now())
                ->whereDate('deactivation_date', '>=', now()),
        );
    }

    /**
     * A foreign key to `enum_types` rather than an enum: the data hold values
     * no constant names.
     *
     * @return BelongsTo<EnumType, $this>
     */
    public function memberType(): BelongsTo
    {
        return $this->belongsTo(EnumType::class, 'type');
    }

    /**
     * A member has at most one main user (`User_Model::MAIN_USER`).
     *
     * @return HasOne<User, $this>
     */
    public function mainUser(): HasOne
    {
        return $this->hasOne(User::class)->where('type', UserKind::MainUser);
    }

    /**
     * One production member has two credit accounts and legacy takes the first
     * by id; a plain `hasOne()` would keep the last eager-loaded row instead.
     *
     * @return HasOne<Account, $this>
     */
    public function creditAccount(): HasOne
    {
        return $this->hasOne(Account::class)->ofMany(
            ['id' => 'min'],
            fn (Builder $account): Builder => $account->where('account_attribute_id', AccountAttribute::CREDIT),
        );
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

    /**
     * The computed quota is one row per member.
     *
     * @return HasOne<AllowedSubnetsCount, $this>
     */
    public function allowedSubnetsCount(): HasOne
    {
        return $this->hasOne(AllowedSubnetsCount::class);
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

    /** @return HasMany<MembershipTransfer, $this> */
    public function incomingMembershipTransfers(): HasMany
    {
        return $this->hasMany(MembershipTransfer::class, 'to_member_id');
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

    /** @return HasMany<MembersFee, $this> */
    public function membersFees(): HasMany
    {
        return $this->hasMany(MembersFee::class);
    }

    /** @return HasMany<MembersWhitelist, $this> */
    public function membersWhitelists(): HasMany
    {
        return $this->hasMany(MembersWhitelist::class);
    }

    /** @return HasMany<MembershipInterrupt, $this> */
    public function membershipInterrupts(): HasMany
    {
        return $this->hasMany(MembershipInterrupt::class);
    }

    /** @return HasMany<MembershipTransfer, $this> */
    public function outgoingMembershipTransfers(): HasMany
    {
        return $this->hasMany(MembershipTransfer::class, 'from_member_id');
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
            'sequence_id' => 'integer',
            'registration' => 'boolean',
            'address_point_id' => 'integer',
            'type' => 'integer',
            'external_type' => 'integer',
            'entrance_fee' => 'decimal:2',
            'debt_payment_rate' => 'decimal:2',
            'entrance_fee_left' => 'decimal:2',
            'entrance_fee_date' => 'date:Y-m-d',
            'entrance_date' => 'date:Y-m-d',
            'entrance_form_received' => 'date:Y-m-d',
            'entrance_form_accepted' => 'date:Y-m-d',
            'leaving_date' => 'date:Y-m-d',
            'applicant_registration_datetime' => 'datetime',
            'applicant_connected_from' => 'date:Y-m-d',
            'locked' => 'boolean',
            'notification_by_redirection' => 'boolean',
            'notification_by_email' => 'boolean',
            'notification_by_sms' => 'boolean',
        ];
    }
}
