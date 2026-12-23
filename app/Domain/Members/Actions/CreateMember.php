<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Addresses\Actions\ResolveAddressPoint;
use App\Domain\Addresses\AddressInput;
use App\Domain\Contacts\Actions\GiveContact;
use App\Domain\Members\NewMember;
use App\Domain\Tenants\Actions\GiveRole;
use App\Domain\Users\RandomPassword;
use App\Models\Affiliation;
use App\Models\AllowedSubnetsCount;
use App\Models\Contact;
use App\Models\Enums\UserKind;
use App\Models\Member;
use App\Models\User;
use App\Support\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

/**
 * A new member with all legacy `members/add` gave them: the addresses, the main user with their contacts and role, and
 * the affiliation with its account. The welcome message waits for the messages (phase 5.5).
 */
final readonly class CreateMember
{
    /** @var list<string> */
    private const array USER = ['pre_title', 'name', 'middle_name', 'surname', 'post_title', 'birthday', 'login'];

    public function __construct(
        private ResolveAddressPoint $points,
        private OpenAffiliation $affiliations,
        private GiveContact $contacts,
        private GiveRole $roles,
        private Settings $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $values  what the form held
     * @param  Affiliation|null  $affiliation  the draft that says the operator, null where the tenant has none
     */
    public function handle(array $values, AddressInput $address, ?AddressInput $domicile, ?Affiliation $affiliation, User $author): NewMember
    {
        return DB::transaction(function () use ($values, $address, $domicile, $affiliation, $author): NewMember {
            $member = $this->member($values, $address, $domicile, $author);
            $generated = is_string($values['password'] ?? null) ? null : RandomPassword::make(max(10, $this->settings->int('security_password_length')));
            $user = $this->user($member, $values, $generated);

            if ($affiliation instanceof Affiliation) {
                $this->affiliations->handle($member, $affiliation, $values);
                $given = $this->give($user, $member);
            }

            return new NewMember($member, $generated, $given ?? false);
        });
    }

    /** @param  array<string, mixed>  $values */
    private function member(array $values, AddressInput $address, ?AddressInput $domicile, User $author): Member
    {
        $point = $this->points->handle($address);
        $lives = $domicile instanceof AddressInput ? $this->points->handle($domicile, $point) : $point;
        $member = Member::query()->create([
            'name' => $values['organization_name'] ?? "{$this->text($values, 'name')} {$this->text($values, 'surname')}",
            'user_id' => $author->id,
            'address_point_id' => $point->id,
            'organization_identifier' => $values['organization_identifier'] ?? null,
            'vat_organization_identifier' => $values['vat_organization_identifier'] ?? null,
            'comment' => $values['comment'] ?? null,
        ]);

        if ($lives->id !== $point->id) {
            $member->membersDomicile()->create(['address_point_id' => $lives->id]);
        }

        AllowedSubnetsCount::query()->create(['member_id' => $member->id, 'count' => $this->settings->int('allowed_subnets_default_count')]);

        return $member;
    }

    /** @param  array<string, mixed>  $values */
    private function user(Member $member, array $values, ?string $generated): User
    {
        $user = User::query()->create([
            ...array_intersect_key($values, array_flip(self::USER)),
            'member_id' => $member->id,
            'type' => UserKind::MainUser,
            'password' => Hash::make($generated ?? $this->text($values, 'password')),
            'password_is_onetime' => $generated !== null,
            'application_password' => RandomPassword::make(),
            'settings' => [],
        ]);
        $country = $values['phone_country_id'] ?? null;

        $this->contacts->handle($user, Contact::PHONE, $this->text($values, 'phone'), is_numeric($country) ? (int) $country : null);

        if ($this->text($values, 'email') !== '') {
            $this->contacts->handle($user, Contact::EMAIL, $this->text($values, 'email'));
        }

        return $user;
    }

    private function give(User $user, Member $member): bool
    {
        $role = Role::query()->find($this->settings->int('member_role_id'));

        if (! $role instanceof Role) {
            return false;
        }

        $this->roles->handle($user, $role, $member->tenant_id);

        return true;
    }

    /** @param  array<string, mixed>  $values */
    private function text(array $values, string $name): string
    {
        $value = $values[$name] ?? null;

        return is_scalar($value) ? (string) $value : '';
    }
}
