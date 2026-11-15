<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Member;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One member, as their own page reads them.
 *
 * Every field the old version blanks for a reader without the right is
 * `when()`ed here against a policy ability, so a field the reader may not
 * see is **absent** rather than present and false. The page asks whether
 * the key is there; `abilities` tells it what it may offer, and the links
 * themselves are the page's to build.
 *
 * Relations are `whenLoaded()`: what the controller did not load does not
 * appear, and nothing here can start a query of its own.
 *
 * @mixin Member
 *
 * @property Member $resource
 */
final class MemberResource extends JsonResource
{
    /** @var array<string, bool> */
    private array $abilities = [];

    /** @var array<string, bool> */
    private array $sections = [];

    /** @var array<string, bool> */
    private array $userAbilities = [];

    private bool $numbersMembers = false;

    /**
     * What the reader may do on this page, and which of its listings are
     * there at all.
     *
     * The controller works both out and hands them over, rather than the
     * resource reaching into the container for the settings and modules it
     * would need.
     *
     * @param  array<string, bool>  $abilities
     * @param  array<string, bool>  $sections
     * @param  array<string, bool>  $userAbilities
     * @param  bool  $numbersMembers  whether this installation numbers its members at all
     */
    public function withAbilities(
        array $abilities,
        array $sections,
        array $userAbilities = [],
        bool $numbersMembers = false,
    ): self {
        $this->abilities = $abilities;
        $this->sections = $sections;
        $this->userAbilities = $userAbilities;
        $this->numbersMembers = $numbersMembers;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $reader = $request->user();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'type_name' => $this->whenLoaded('memberType', fn (): ?string => $this->typeName()),
            'is_association' => $this->id === Member::ASSOCIATION,
            // The page branches on these; `type` is a row id an
            // administrator may add to, so the numbers behind them are not
            // the page's to know.
            'is_former' => $this->type === Member::FORMER,
            'is_applicant' => $this->type === Member::APPLICANT,
            'registration' => $this->registration,
            'locked' => $this->locked,
            ...$this->kept(),
            'entrance_fee' => $this->entrance_fee,
            'debt_payment_rate' => $this->debt_payment_rate,
            ...$this->restricted($reader),
            ...$this->membership($reader),
            ...$this->people($request),
            ...$this->places(),
            'credit_account' => AccountResource::make($this->whenLoaded('creditAccount')),
            'abilities' => $this->abilities,
            'sections' => $this->sections,
        ];
    }

    /**
     * Fields an installation may or may not keep.
     *
     * Neither is behind a right; both are behind whether there is
     * anything to say. A sequence number exists only where the
     * installation numbers its members, and the old version puts it in
     * front of the member's name wherever a name is composed
     * (`models/member.php:133`). The date an applicant was connected is
     * written by the enterprise branch when a device of theirs is set up
     * (`controllers/devices.php:1610`), so it outlives the
     * self-registration module it used to be shown behind.
     *
     * @return array<string, mixed>
     */
    private function kept(): array
    {
        return [
            'sequence_number' => $this->when(
                $this->numbersMembers && $this->sequence_number !== null,
                fn (): mixed => $this->sequence_number,
            ),
            'applicant_connected_from' => $this->when(
                $this->applicant_connected_from !== null,
                fn (): ?string => $this->applicant_connected_from?->toDateString(),
            ),
        ];
    }

    /**
     * Fields with a right of their own.
     *
     * @return array<string, mixed>
     */
    private function restricted(?User $reader): array
    {
        return [
            // A cast attribute is a `Carbon`, and a `Carbon` serializes
            // itself in ISO-8601 with a zone. These are dates, not moments,
            // so the resource says how they go out.
            'entrance_date' => $this->when(
                $reader?->can('viewEntranceDate', $this->resource) === true,
                fn (): ?string => $this->entrance_date?->toDateString(),
            ),
            'leaving_date' => $this->when(
                $reader?->can('viewLeavingDate', $this->resource) === true,
                fn (): ?string => $this->leaving_date?->toDateString(),
            ),
            'comment' => $this->when(
                $reader?->can('viewComment', $this->resource) === true,
                fn (): ?string => $this->comment,
            ),
            'organization_identifier' => $this->when(
                $reader?->can('viewOrganizationIdentifier', Member::class) === true,
                fn (): ?string => $this->organization_identifier,
            ),
            'vat_organization_identifier' => $this->when(
                $reader?->can('viewVatOrganizationIdentifier', Member::class) === true,
                fn (): ?string => $this->vat_organization_identifier,
            ),
        ];
    }

    /**
     * The state of the membership: interrupted now, and ending when the
     * interrupt does. The old version marks both with a star in the title.
     *
     * @return array<string, mixed>
     */
    private function membership(?User $reader): array
    {
        return [
            'interrupted' => $this->whenLoaded('runningInterrupts', fn (): bool => $this->runningInterrupts->isNotEmpty()),
            'ending_after_interrupt' => $this->whenLoaded(
                'runningInterrupts',
                fn (): bool => $this->runningInterrupts->contains(
                    fn (object $interrupt): bool => (bool) $interrupt->end_after_interrupt_end,
                ),
            ),
            'membership_transfer_in' => $this->when(
                $reader?->can('viewMembershipTransfers', $this->resource) === true,
                fn (): mixed => MembershipTransferResource::collection($this->whenLoaded('incomingMembershipTransfers')),
            ),
            'membership_transfer_out' => $this->when(
                $reader?->can('viewMembershipTransfers', $this->resource) === true,
                fn (): mixed => MembershipTransferResource::collection($this->whenLoaded('outgoingMembershipTransfers')),
            ),
        ];
    }

    /**
     * The member's own user, and the one who entered the member.
     *
     * Both carry fields keyed on **this** member's rights, which is why
     * they are told which member's page they are on.
     *
     * @return array<string, mixed>
     */
    private function people(Request $request): array
    {
        return [
            'main_user' => $this->whenLoaded(
                'mainUser',
                fn (): mixed => $this->mainUser instanceof User
                    ? UserResource::make($this->mainUser)->forMember($this->resource, $this->userAbilities)
                    : null,
            ),
            'added_by' => $this->whenLoaded(
                'user',
                fn (): mixed => $this->user instanceof User && $this->mayReach($request->user(), $this->user)
                    ? UserResource::make($this->user)->forMember($this->resource)
                    : null,
            ),
        ];
    }

    /**
     * The user who entered the member belongs to a member of their own, and
     * that is the one the right is asked with (`members.php:2396`) — usually
     * a member of the staff. Asked with the viewed member instead, a reader
     * holding only `users.view.own` would meet an administrator's record on
     * their own page.
     */
    private function mayReach(?User $reader, User $addedBy): bool
    {
        if (! $reader instanceof User) {
            return false;
        }

        if ($reader->can('users.view')) {
            return true;
        }

        return $reader->member_id === $addedBy->member_id && $reader->can('users.view.own');
    }

    /** @return array<string, mixed> */
    private function places(): array
    {
        return [
            'address_point' => AddressPointResource::make($this->whenLoaded('addressPoint')),
            'domicile' => AddressPointResource::make($this->whenLoaded('domicile')),
        ];
    }

    /** The kind of member in the reader's language. */
    private function typeName(): ?string
    {
        return $this->memberType?->translatedIn(app()->getLocale());
    }
}
