<?php

declare(strict_types=1);

/*
 * Permissions the legacy app lacks and the new one needs.
 *
 * The generated catalogue (`permissions.php`) can only derive what the
 * legacy app checks in code or has granted in production. These are
 * decisions of the new version, written by hand and granted by the
 * conversion like any other.
 */

return [
    /*
     * File access asks the policy of the record the file belongs to, with
     * these three global permissions above it. The legacy app has no `axo`
     * for them: `Files_Controller` checks `files`, but neither
     * `axo_doc.xml` nor the production `axo` has such a row, so only
     * `file_categories_permissions` decided. Those are dropped and
     * converted into these.
     */
    'files.view',
    'files.edit',
    'files.delete',

    'members.view_archived',
    'members.restore',
    'members.delete_permanently',

    'users.view_archived',
    'users.restore',
    'users.delete_permanently',

    'vlans.vlan.view_archived',
    'vlans.vlan.restore',
    'vlans.vlan.delete_permanently',
];
