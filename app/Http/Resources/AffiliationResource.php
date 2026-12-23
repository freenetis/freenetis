<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ListsActions;
use App\Models\Affiliation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What a member is to one operator. A field the reader may not see is absent, and nothing here starts a query of its own.
 *
 * @mixin Affiliation
 *
 * @property Affiliation $resource
 */
final class AffiliationResource extends JsonResource
{
    use ListsActions;

    private bool $numbersMembers = false;

    private bool $ofArchived = false;

    /** @var array<int, array{tenant: int, member_id: int, name: string}> */
    private array $operators = [];

    /** Whether this installation numbers its members at all. */
    public function numbered(bool $numbersMembers): self
    {
        $this->numbersMembers = $numbersMembers;

        return $this;
    }

    /** What hangs on an archived member has no address until they are restored (`Affiliation::resolveRouteBindingQuery()`). */
    public function ofArchived(bool $archived): self
    {
        $this->ofArchived = $archived;

        return $this;
    }

    /**
     * The operators to tell apart (`OperatorsRead`); none where there is no choice, and then the operator is not said.
     *
     * @param  array<int, array{tenant: int, member_id: int, name: string}>  $operators
     */
    public function among(array $operators): self
    {
        $this->operators = $operators;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $reader = $request->user();

        return [
            'id' => $this->id,
            'operator' => $this->when(isset($this->operators[$this->operator_id]), fn (): array => [
                'member_id' => $this->operators[$this->operator_id]['member_id'],
                'name' => $this->operators[$this->operator_id]['name'],
            ]),
            'kind' => $this->kind->value,
            // `type` is a row id an administrator may add to, so the page branches on the state instead.
            'state' => $this->state()->value,
            'type' => $this->type,
            'type_name' => $this->whenLoaded('memberType', fn (): ?string => $this->memberType?->translatedIn(app()->getLocale())),
            'registration' => $this->registration,
            ...$this->kept(),
            ...$this->dates($reader),
            ...$this->membership($reader),
            'sections' => ['account' => ! $this->ofArchived && $reader?->can('viewAccount', $this->resource) === true],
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
     * Dates, not moments, so they go out without the zone a `Carbon` would add.
     *
     * @return array<string, mixed>
     */
    private function dates(?User $reader): array
    {
        return [
            'entrance_date' => $this->when(
                $reader?->can('viewEntranceDate', $this->resource) === true,
                fn (): ?string => $this->entrance_date?->toDateString(),
            ),
            'leaving_date' => $this->when(
                $reader?->can('viewLeavingDate', $this->resource) === true,
                fn (): ?string => $this->leaving_date?->toDateString(),
            ),
            'ends_on' => $this->when(
                $reader?->can('viewLeavingDate', $this->resource) === true,
                fn (): ?string => $this->endsOn()?->toDateString(),
            ),
        ];
    }

    /** @return array<string, mixed> */
    private function membership(?User $reader): array
    {
        $seesTransfers = $reader?->can('viewMembershipTransfers', $this->resource) === true;

        return [
            'interrupted' => $this->whenLoaded('runningInterrupts', fn (): bool => $this->runningInterrupts->isNotEmpty()),
            'ending_after_interrupt' => $this->whenLoaded(
                'runningInterrupts',
                fn (): bool => $this->runningInterrupts->contains(
                    fn (object $interrupt): bool => (bool) $interrupt->end_after_interrupt_end,
                ),
            ),
            'membership_transfer_in' => $this->when(
                $seesTransfers,
                fn (): mixed => MembershipTransferResource::collection($this->whenLoaded('incomingMembershipTransfers')),
            ),
            'membership_transfer_out' => $this->when(
                $seesTransfers,
                fn (): mixed => MembershipTransferResource::collection($this->whenLoaded('outgoingMembershipTransfers')),
            ),
        ];
    }
}
