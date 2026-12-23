<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Concerns\BelongsToOperator;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Enums\AffiliationKind;
use App\Models\Enums\AffiliationState;
use Carbon\CarbonInterface;
use Database\Factories\AffiliationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * What a subject is to an operator, one for each pair: a return after leaving opens the same one again.
 *
 * @property int $id
 * @property int $member_id
 * @property AffiliationKind $kind
 * @property int|null $type
 * @property bool $registration
 * @property CarbonInterface|null $entrance_date
 * @property CarbonInterface|null $leaving_date
 * @property string|null $entrance_fee
 * @property string|null $entrance_fee_left
 * @property CarbonInterface|null $entrance_fee_date
 * @property string|null $debt_payment_rate
 * @property CarbonInterface|null $entrance_form_received
 * @property CarbonInterface|null $entrance_form_accepted
 * @property CarbonInterface|null $applicant_registration_datetime
 * @property CarbonInterface|null $applicant_connected_from
 * @property int|null $sequence_id
 * @property string|null $sequence_number
 */
class Affiliation extends Model
{
    /** @use HasFactory<AffiliationFactory> */
    use Audited, BelongsToOperator, BelongsToTenant, HasFactory;

    /**
     * `type` stays an integer: it references `enum_types`, where an administrator
     * adds types, and the data hold values no constant names. Only those the
     * code decides by are named.
     */
    public const int APPLICANT = 1;

    /** What an applicant becomes. */
    public const int REGULAR = 2;

    public const int FORMER = 15;

    protected $table = 'affiliations';

    /** @var list<string> */
    protected $fillable = [
        'member_id',
        'operator_id',
        'kind',
        'type',
        'registration',
        'entrance_date',
        'leaving_date',
        'entrance_fee',
        'entrance_fee_left',
        'entrance_fee_date',
        'debt_payment_rate',
        'entrance_form_received',
        'entrance_form_accepted',
        'applicant_registration_datetime',
        'applicant_connected_from',
        'sequence_id',
        'sequence_number',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'kind' => AffiliationKind::Member->value,
        'registration' => false,
    ];

    public function state(): AffiliationState
    {
        return AffiliationState::ofType($this->type);
    }

    /** Buys services and is no member, so what they are is called a relation. */
    public function isCustomer(): bool
    {
        return $this->kind === AffiliationKind::Customer;
    }

    public function isApplicant(): bool
    {
        return $this->state() === AffiliationState::Applicant;
    }

    public function isFormer(): bool
    {
        return $this->state() === AffiliationState::Former;
    }

    /** The last day of a membership that is to end; the member is still one on it. */
    public function endsOn(): ?CarbonInterface
    {
        return $this->leaving_date !== null && ! $this->isFormer() && $this->leaving_date->toDateString() >= now()->toDateString()
            ? $this->leaving_date
            : null;
    }

    /**
     * An archived member is not there, so neither is what they are to an operator.
     *
     * @param  Builder<$this>|Relation<$this, *, *>  $query
     * @param  mixed  $value
     * @param  string|null  $field
     * @return Builder<$this>|Relation<$this, *, *>
     */
    public function resolveRouteBindingQuery($query, $value, $field = null): Builder|Relation
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)->whereHas('member');
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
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

    /** @return BelongsTo<Sequence, $this> */
    public function sequence(): BelongsTo
    {
        return $this->belongsTo(Sequence::class);
    }

    /** @return HasMany<Account, $this> */
    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    /**
     * Nothing forbids a second credit account, and legacy takes the first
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

    /** @return HasMany<MembersFee, $this> */
    public function membersFees(): HasMany
    {
        return $this->hasMany(MembersFee::class);
    }

    /** @return HasMany<MembershipInterrupt, $this> */
    public function membershipInterrupts(): HasMany
    {
        return $this->hasMany(MembershipInterrupt::class);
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

    /** @return HasMany<MembershipTransfer, $this> */
    public function incomingMembershipTransfers(): HasMany
    {
        return $this->hasMany(MembershipTransfer::class, 'to_affiliation_id');
    }

    /** @return HasMany<MembershipTransfer, $this> */
    public function outgoingMembershipTransfers(): HasMany
    {
        return $this->hasMany(MembershipTransfer::class, 'from_affiliation_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'member_id' => 'integer',
            'operator_id' => 'integer',
            'kind' => AffiliationKind::class,
            'type' => 'integer',
            'registration' => 'boolean',
            'entrance_date' => 'date:Y-m-d',
            'leaving_date' => 'date:Y-m-d',
            'entrance_fee' => 'decimal:2',
            'entrance_fee_left' => 'decimal:2',
            'entrance_fee_date' => 'date:Y-m-d',
            'debt_payment_rate' => 'decimal:2',
            'entrance_form_received' => 'date:Y-m-d',
            'entrance_form_accepted' => 'date:Y-m-d',
            'applicant_registration_datetime' => 'datetime',
            'applicant_connected_from' => 'date:Y-m-d',
            'sequence_id' => 'integer',
        ];
    }
}
