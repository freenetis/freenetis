<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

/**
 * The contacts of a member's main user. The right is the member's own:
 * this listing is a part of their page.
 */
final class ListMemberContactsRequest extends MemberListingRequest {}
