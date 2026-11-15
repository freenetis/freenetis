<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Enums\UserKind;
use Database\Factories\MemberFactory;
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
    use HasFactory, SoftDeletes;

    /**
     * Typy členů, na které se kód ptá (`Member_Model`).
     *
     * `type` zůstává číslem: je to odkaz do `enum_types`, kam správce
     * přidává vlastní typy, a v datech jsou hodnoty, které žádná konstanta
     * nejmenuje (F3.2). Jmenované jsou jen ty dvě, podle kterých se kód
     * rozhoduje — žadatel má vlastní výpis, bývalý člen se po letech smí
     * smazat.
     */
    public const int APPLICANT = 1;

    public const int FORMER = 15;

    /**
     * Člen číslo 1 je spolek sám (`Member_Model::ASSOCIATION`).
     *
     * Není to člověk ani domácnost, takže se mu nepočítá zůstatek, nenabízí
     * se mu převod členství ani export přihlášky — detail i výpis se na to
     * ptají.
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
     * Whether the member is on the whitelist right now: permanent 1,
     * temporary 2, off it 0 — the numbers the old version sends.
     *
     * A permanent entry wins over a temporary one because it is the
     * stronger state; the old version leaves the choice to `GROUP BY` and
     * takes whichever row comes back.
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
     * The interrupts of this membership that are running today.
     *
     * An interrupt lasts as long as the fee period it hangs on, so the
     * dates come from `members_fees`, not from the interrupt itself
     * (`members.php:1646`).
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
     * The kind of member, as a row an administrator may add to
     * (`enum_types`). It stays a foreign key rather than an enum: the
     * data hold values no constant names.
     *
     * @return BelongsTo<EnumType, $this>
     */
    public function memberType(): BelongsTo
    {
        return $this->belongsTo(EnumType::class, 'type');
    }

    /**
     * The member's main user — the one whose record the detail shows beside
     * the member itself. A member has at most one (`User_Model::MAIN_USER`).
     *
     * @return HasOne<User, $this>
     */
    public function mainUser(): HasOne
    {
        return $this->hasOne(User::class)->where('type', UserKind::MainUser);
    }

    /**
     * The credit account the balance and the variable symbols belong to.
     *
     * One member in the production copy has two of them, so which one is
     * not a detail: the old version takes the first by id
     * (`->orderBy('id')->first()`). A plain `hasOne()` would keep the
     * **last** row of the eager-loaded set instead, which is the other one,
     * so the choice is made in the relation.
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
     * point. The row in between carries nothing else.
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
     * Spočítaná kvóta je jeden řádek na člena (`models/member.php:98`).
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
     * Člen má jednu adresu bydliště — stará verze ji deklaruje jako
     * `has_one` (`models/member.php:98`) a tak s ní i zachází: jeden
     * řádek založí, přepíše, nebo smaže, když je shodná s adresou
     * přípojného místa (`controllers/members.php:3399`). Na kopii
     * produkce je 967 řádků na 967 členů.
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
