<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Http\Resources\Concerns\DescribesArchive;
use App\Http\Resources\Concerns\ListsActions;
use App\Models\Contact;
use App\Models\Member;
use App\Models\User;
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
        $contact = static fn (int $type): ?Contact => $member->mainUser?->contacts->where('type', $type)->sortBy('id')->first();

        return [
            'id' => $member->id,
            'name' => $member->name,
            'may_open' => $request->user()?->can('view', $member) === true,
            'comment' => $this->when($request->user()?->can('viewComment', $member) === true, fn (): ?string => $member->comment),
            'address_point' => AddressPointResource::make($member->addressPoint),
            'domicile' => AddressPointResource::make($member->domicile),
            'phone' => ContactResource::make($contact(Contact::PHONE)),
            'email' => ContactResource::make($contact(Contact::EMAIL)),
        ];
    }
}
