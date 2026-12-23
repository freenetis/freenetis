<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Contacts\ReachedBy;
use App\Http\Resources\Concerns\DescribesArchive;
use App\Http\Resources\Concerns\ListsActions;
use App\Models\Affiliation;
use App\Models\Contact;
use App\Models\Member;
use App\Models\Operator;
use App\Models\User;
use Carbon\CarbonInterface;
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
    use DescribesArchive, ListsActions;

    /** @var list<string> */
    private array $mainUserActions = [];

    private bool $numbersMembers = false;

    /** @var array<int, array{tenant: int, member_id: int, name: string}> */
    private array $operators = [];

    /** @var array<int, list<string>> */
    private array $affiliationActions = [];

    private ?ReachedBy $reached = null;

    private ?CarbonInterface $lastChange = null;

    public function reachedBy(ReachedBy $reached): self
    {
        $this->reached = $reached;

        return $this;
    }

    public function lastChangedAt(?CarbonInterface $at): self
    {
        $this->lastChange = $at;

        return $this;
    }

    /** @param  array<int, list<string>>  $actions  the affiliation => the names of what may be done with it */
    public function withAffiliationActions(array $actions): self
    {
        $this->affiliationActions = $actions;

        return $this;
    }

    /** @param  list<string>  $names */
    public function withMainUserActions(array $names): self
    {
        $this->mainUserActions = $names;

        return $this;
    }

    /** Whether this installation numbers its members at all. */
    public function numbered(bool $numbersMembers): self
    {
        $this->numbersMembers = $numbersMembers;

        return $this;
    }

    /**
     * The operators to tell apart where the member's tenant has several, so that each affiliation says whose it is.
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
            'name' => $this->name,
            'is_operator' => $this->isOperator(),
            'founded_on' => $this->when(
                $this->operator instanceof Operator && $reader?->can('viewFoundedOn', $this->resource) === true,
                fn (): ?string => $this->operator?->founded_on?->toDateString(),
            ),
            // Of no longer anyone's member; the leading affiliation says the rest.
            'is_former' => $this->isFormer(),
            'locked' => $this->locked,
            'archived' => $this->archived($this->resource, $request),
            'last_changed_at' => $this->moment($this->lastChange),
            'contacts' => $this->contacts(),
            'affiliations' => $this->rankedAffiliations()->map(fn (Affiliation $affiliation): AffiliationResource => AffiliationResource::make($affiliation)
                ->numbered($this->numbersMembers)
                ->among($this->operators)
                ->ofArchived($this->resource->trashed())
                ->withActions($this->affiliationActions[$affiliation->id] ?? []))->all(),
            ...$this->restricted($reader),
            ...$this->people($request),
            ...$this->places(),
            'sections' => $this->sections($reader),
            'actions' => $this->actions(),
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
    private function people(Request $request): array
    {
        return [
            'main_user' => $this->whenLoaded(
                'mainUser',
                fn (): mixed => $this->mainUser instanceof User
                    ? UserResource::make($this->mainUser)->withActions($this->mainUserActions)
                    : null,
            ),
            'added_by' => $this->whenLoaded(
                'user',
                fn (): mixed => $this->user instanceof User && $request->user()?->can('view', $this->user) === true
                    ? UserResource::make($this->user)
                    : null,
            ),
        ];
    }

    /** @return array{phone: ContactResource|null, email: ContactResource|null, others: int} */
    private function contacts(): array
    {
        $contact = static fn (?Contact $one): ?ContactResource => $one instanceof Contact ? ContactResource::make($one) : null;

        return [
            'phone' => $contact($this->reached?->phone),
            'email' => $contact($this->reached?->email),
            'others' => $this->reached->others ?? 0,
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
            'activities' => $may('viewHistory'),
        ];
    }
}
