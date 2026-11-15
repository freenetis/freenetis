<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Domain\Members\AddressDescription;
use App\Domain\Members\Queries\MemberDetail;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Support\Scalars;
use App\Ui\Envelope\UiView;
use Illuminate\Http\Request;

/**
 * Dvě adresy člena vedle sebe — `Members_Controller::show_address_summary`.
 *
 * Je to stránka sama o sobě, i když ji skoro vždy načítá karta adresy na
 * detailu; proto stojí vedle detailu, ne v něm.
 */
class MemberAddressController extends Controller
{
    /**
     * Karta adresy na detailu si o ně řekne sama a čte `connecting`
     * a `domicile` (`shared/content/detail/memberAddressCard.tsx`); vedle
     * toho jde i `detail`, aby stránka dávala smysl i otevřená napřímo.
     */
    public function show(
        Request $request,
        Member $member,
        MemberDetail $detail,
        AddressDescription $addresses,
    ): UiView {
        $connecting = $this->addressWithPoint($addresses->of($member->addressPoint), $member->address_point_id);
        $domicile = $detail->domicile($member)?->addressPoint;

        return UiView::make('members/show_address_summary', [
            'title' => (string) $member->name,
            'headline' => (string) $member->name,
            'connecting' => $connecting,
            'domicile' => $this->addressWithPoint($addresses->of($domicile), $domicile?->id),
            'detail' => ['sections' => [['rows' => [
                ['label' => __('members.address.connecting'), 'value' => $this->addressLine($connecting)],
                ['label' => __('members.address.domicile'), 'value' => $this->addressLine(
                    $this->addressWithPoint($addresses->of($domicile), $domicile?->id)
                )],
            ]]]],
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $address
     * @return array<string, mixed>|null
     */
    private function addressWithPoint(?array $address, ?int $point): ?array
    {
        return $address === null ? null : [...$address, 'address_point_id' => $point];
    }

    /** @param array<string, mixed>|null $address */
    private function addressLine(?array $address): string
    {
        if ($address === null) {
            return '';
        }

        return trim(implode(' ', array_filter([
            Scalars::string($address['address'] ?? null),
            Scalars::string($address['town'] ?? null),
            Scalars::string($address['country'] ?? null),
        ])));
    }
}
