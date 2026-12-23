<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Contacts\ReachedBy;
use App\Http\Resources\Concerns\DescribesArchive;
use App\Http\Resources\Concerns\ListsActions;
use App\Models\Contact;
use App\Models\Member;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The base of a user's page. Of a guest - who has a role here and a member elsewhere - only the name and the login
 * are told, as the listing tells them. The application password has an address of its own.
 *
 * @mixin User
 *
 * @property User $resource
 */
final class UserPageResource extends JsonResource
{
    use DescribesArchive, ListsActions;

    private ?ReachedBy $reached = null;

    private ?CarbonInterface $lastChange = null;

    /** How the user's member is reached. */
    public function reachedBy(?ReachedBy $reached): self
    {
        $this->reached = $reached;

        return $this;
    }

    public function lastChangedAt(?CarbonInterface $at): self
    {
        $this->lastChange = $at;

        return $this;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $reader = $request->user();
        $may = fn (string $ability): bool => $reader?->can($ability, $this->resource) === true;
        $guest = $this->member_id !== null && ! $this->member instanceof Member;

        return [
            'id' => $this->id,
            'full_name' => $this->fullName(),
            'login' => $this->login,
            'type' => $this->type,
            'type_name' => $this->type->label(),
            'guest' => $guest,
            'birthday' => $this->when(! $guest, fn (): ?string => $this->birthday?->toDateString()),
            'comment' => $this->when($may('viewComment'), fn (): ?string => $this->comment),
            'member' => $this->member instanceof Member ? $this->ofMember($this->member, $request) : null,
            'roles' => $this->whenLoaded('roles', fn (): array => $this->roles->pluck('name')->sort()->values()->all()),
            'archived' => $this->archived($this->resource, $request),
            'last_changed_at' => $this->moment($this->lastChange),
            'sections' => [
                'contacts' => $may('viewContacts'),
                // Offered only to who has some: nobody adds to them any more.
                'private_contacts' => (bool) $this->resource->getAttribute('private_contacts_exists'),
                'ssh_keys' => $may('viewKeys'),
                'comments' => $may('viewParts'),
                'devices' => $may('viewDevices'),
                'activities' => $may('viewHistory'),
                'application_password' => $may('viewApplicationPassword'),
            ],
            'actions' => $this->actions(),
        ];
    }

    /** @return array<string, mixed> whom the user belongs to, and how that member is reached */
    private function ofMember(Member $member, Request $request): array
    {
        return [
            'id' => $member->id,
            'name' => $member->name,
            'may_open' => $request->user()?->can('view', $member) === true,
            'comment' => $this->when($request->user()?->can('viewComment', $member) === true, fn (): ?string => $member->comment),
            'address_point' => AddressPointResource::make($member->addressPoint),
            'domicile' => AddressPointResource::make($member->domicile),
            'phone' => $this->reached?->phone instanceof Contact ? ContactResource::make($this->reached->phone) : null,
            'email' => $this->reached?->email instanceof Contact ? ContactResource::make($this->reached->email) : null,
        ];
    }
}
