<?php

declare(strict_types=1);

namespace App\Http\Controllers\Members;

use App\Models\Member;
use App\Models\User;

/**
 * Právo na záznam člena, včetně varianty „na vlastního".
 *
 * Stará verze předává do skoro každé kontroly na detailu člena jeho id
 * (`acl_check_view($sekce, $hodnota, $member->id)`) a `AclService::can()`
 * pak přijme i právo `*_own`, když se čtenář dívá na svého vlastního
 * člena (`services/core/AclService.php:58`). Bez toho přijde o půlku
 * stránky každý, kdo má jen `own` — v produkci jsou tak udělená práva na
 * práce (12 skupin), zařízení, požadavky o připojení, datum vstupu,
 * aplikační heslo i vlastní převody členství.
 *
 * Obě jména se píšou vypsaná, aby šlo strojem ověřit, že jsou
 * v katalogu: na jméno, které v něm není, odpoví spatie „nesmí", takže
 * by překlep vypadal jako fungující autorizace. Stejně to dělá
 * `MemberPolicy`.
 */
final readonly class MemberRights
{
    public function may(User $viewer, Member $member, string $all, string $own): bool
    {
        if ($viewer->can($all)) {
            return true;
        }

        return $this->isOwn($viewer, $member) && $viewer->can($own);
    }

    /** Čtenář se dívá na svého vlastního člena. */
    public function isOwn(User $viewer, Member $member): bool
    {
        return $viewer->member_id === $member->id;
    }
}
