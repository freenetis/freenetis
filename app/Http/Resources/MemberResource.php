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
            'registration' => $this->registration,
            'locked' => $this->locked,
            'sequence_number' => $this->sequence_number,
            'external_type' => $this->external_type,
            'entrance_fee' => $this->entrance_fee,
            'debt_payment_rate' => $this->debt_payment_rate,
            ...$this->restricted($reader),
            ...$this->membership($reader),
            ...$this->people($request),
            ...$this->places(),
            'credit_account' => AccountResource::make($this->whenLoaded('creditAccount')),
            'abilities' => $this->abilities($reader),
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
                    ? UserResource::make($this->mainUser)->forMember($this->resource)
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

    /**
     * What the reader may do with this member. The page decides from these
     * which buttons it draws; the addresses behind them are its own.
     *
     * @return array<string, bool>
     */
    private function abilities(?User $reader): array
    {
        return [
            'update' => $reader?->can('update', $this->resource) === true,
            'delete' => $reader?->can('delete', $this->resource) === true,
            'manage_variable_symbols' => $reader?->can('manageVariableSymbols', $this->resource) === true,
            'view_application_password' => $reader?->can('viewApplicationPassword', $this->resource) === true,
        ];
    }

    /**
     * The kind of member in the reader's language.
     *
     * The old version keeps these translations in a table, because the
     * values are rows an administrator adds (`translations`). Untranslated,
     * the value stands for itself.
     */
    private function typeName(): ?string
    {
        $type = $this->memberType;

        if ($type === null) {
            return null;
        }

        $translated = $type->translations
            ->firstWhere('lang', app()->getLocale())?->translated_term;

        return is_string($translated) && $translated !== '' ? $translated : $type->value;
    }
}
