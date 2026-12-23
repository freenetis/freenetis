<?php

declare(strict_types=1);

namespace App\Http\History;

use App\Domain\Addresses\Queries\AddressText;
use App\Models\Member;
use App\Models\User;

/** The fields of a member's page; the audit log is read by who may see any member, so an `own` right adds nothing. */
final class MemberHistory implements History
{
    public function fields(User $reader): array
    {
        $labels = [
            'name' => __('members.fields.name'),
            'address_point_id' => __('members.groups.address'),
            'locked' => __('members.fields.locked'),
            'notification_by_redirection' => __('memberships.fields.notification_by_redirection'),
            'notification_by_email' => __('memberships.fields.notification_by_email'),
            'notification_by_sms' => __('memberships.fields.notification_by_sms'),
            'organization_identifier' => $reader->can('viewOrganizationIdentifier', Member::class) ? __('members.fields.organization_identifier') : null,
            'vat_organization_identifier' => $reader->can('viewVatOrganizationIdentifier', Member::class) ? __('members.fields.vat_organization_identifier') : null,
            'comment' => $reader->can('viewAnyComment', Member::class) ? __('members.fields.comment') : null,
        ];

        return array_filter($labels, is_string(...));
    }

    public function value(string $column, mixed $value): string|int|float|bool|null
    {
        return match (true) {
            $column === 'address_point_id' && is_numeric($value) => app(AddressText::class)->of((int) $value),
            is_scalar($value) => $value,
            default => null,
        };
    }
}
