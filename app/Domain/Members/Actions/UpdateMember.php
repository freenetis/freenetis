<?php

declare(strict_types=1);

namespace App\Domain\Members\Actions;

use App\Domain\Addresses\Actions\ResolveAddressPoint;
use App\Domain\Addresses\AddressInput;
use App\Domain\Members\Events\MemberUpdated;
use App\Models\AddressPoint;
use App\Models\Member;
use App\Models\MembersDomicile;
use Illuminate\Support\Facades\DB;

/** The member, the addresses and what of the operator the form holds are written together, or none is. */
final readonly class UpdateMember
{
    /** @var list<string> */
    private const array COLUMNS = ['name', 'organization_identifier', 'vat_organization_identifier', 'locked', 'user_id', 'comment'];

    public function __construct(private ResolveAddressPoint $points, private UpdateAffiliations $affiliations) {}

    /**
     * @param  array<string, mixed>  $values  only what the form held; what is missing stays
     * @param  AddressInput|null  $address  null where the form had no address
     * @param  AddressInput|null  $domicile  null where the member lives at the address
     * @param  array<int, array<string, mixed>>  $affiliations  the affiliation => what the form held of it
     * @param  string|null  $agreed  the impact on the money the reader agreed to ({@see UpdateAffiliations})
     */
    public function handle(Member $member, array $values, ?AddressInput $address, ?AddressInput $domicile, array $affiliations = [], ?string $agreed = null, ?int $author = null): Member
    {
        $member->loadAddresses();

        return DB::transaction(function () use ($member, $values, $address, $domicile, $affiliations, $agreed, $author): Member {
            $member->fill(array_intersect_key($values, array_flip(self::COLUMNS)));

            if ($address instanceof AddressInput) {
                $member->address_point_id = $this->points->handle($address, $member->addressPoint, $member->domicile)->id;
                $this->live($member, $domicile);
            }

            $member->save();

            if (array_key_exists('founded_on', $values)) {
                $member->operator?->update(['founded_on' => $values['founded_on']]);
            }

            $this->affiliations->handle($member, $affiliations, $agreed, $author);
            MemberUpdated::dispatch($member);

            return $member;
        });
    }

    /** A domicile is kept only where it is another point than the address. */
    private function live(Member $member, ?AddressInput $domicile): void
    {
        $point = $domicile instanceof AddressInput ? $this->points->handle($domicile, $member->domicile, $member->addressPoint) : null;
        $stored = $member->membersDomicile;

        if (! $point instanceof AddressPoint || $point->id === $member->address_point_id) {
            $stored?->delete();

            return;
        }

        if ($stored instanceof MembersDomicile) {
            $stored->update(['address_point_id' => $point->id]);
        } else {
            $member->membersDomicile()->create(['address_point_id' => $point->id]);
        }
    }
}
