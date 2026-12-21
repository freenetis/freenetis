<?php

declare(strict_types=1);

/*
 * Rights of the installation, granted in team 0 and holding in no tenant:
 * the tenants and their types, the roles (a role is defined once for every
 * tenant, and the first administrator of a new tenant is given one by whom
 * may give any role) and the settings of the installation.
 */

return [
    'tenants.tenant.view',
    'tenants.tenant.new',
    'tenants.tenant.edit',
    'tenants.tenant.delete',
    'tenant_types.tenant_type.view',
    'tenant_types.tenant_type.new',
    'tenant_types.tenant_type.edit',
    'tenant_types.tenant_type.delete',
    'roles.role.view',
    'roles.role.new',
    'roles.role.edit',
    'roles.role.delete',
    'roles.role.assign_any',
    'settings.installation.edit',
];
