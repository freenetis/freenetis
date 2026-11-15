<?php

declare(strict_types=1);

namespace App\Http\Requests\Members;

/**
 * The users of one member. What a reader then sees of each user is decided
 * by the resource, field by field.
 */
final class ListMemberUsersRequest extends MemberListingRequest {}
