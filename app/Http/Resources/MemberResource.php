<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ListsActions;
use App\Models\Member;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A field the reader may not see is absent, and nothing here starts a query of its own.
 *
 * @mixin Member
 *
 * @property Member $resource
 */
final class MemberResource extends JsonResource
{
    use ListsActions;

    private bool $numbersMembers = false;

    /** Whether this installation numbers its members at all. */
    public function numbered(bool $numbersMembers): self
    {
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
            // `type` is a row id an administrator may add to, so the page branches on these instead.
            'is_former' => $this->type === Member::FORMER,
            'is_applicant' => $this->type === Member::APPLICANT,
            'registration' => $this->registration,
            'locked' => $this->locked,
            ...$this->kept(),
            ...$this->restricted($reader),
            ...$this->membership($reader),
            ...$this->people($request),
            ...$this->places(),
            'sections' => $this->sections($reader),
            'actions' => $this->actions(),
        ];
    }

    /**
     * Sent only when there is something to say; neither is behind a right.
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
            // These are dates, not moments, so they go out without the zone a `Carbon` would add.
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
     * Both carry fields keyed on this member's rights, so they are told whose page they are on.
     *
     * @return array<string, mixed>
     */
    private function people(Request $request): array
    {
        return [
            'main_user' => $this->whenLoaded(
                'mainUser',
                fn (): mixed => $this->mainUser instanceof User
                    ? UserResource::make($this->mainUser)->forMember($this->resource)
                    : null,
            ),
            'added_by' => $this->whenLoaded(
                'user',
                fn (): mixed => $this->user instanceof User && $request->user()?->can('view', $this->user) === true
                    ? UserResource::make($this->user)->forMember($this->resource)
                    : null,
            ),
        ];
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

    /** @return array<string, bool> */
    private function sections(?User $reader): array
    {
        $may = fn (string $ability): bool => $reader?->can($ability, $this->resource) === true;

        return [
            'users' => true,
            'contacts' => true,
            'tickets' => $may('viewTickets'),
            'membership_interrupts' => $may('viewMembershipInterrupts'),
            'ip_addresses' => $may('viewIpAddresses'),
            'account' => $may('viewAccount'),
        ];
    }
}
