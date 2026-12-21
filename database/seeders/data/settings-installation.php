<?php

declare(strict_types=1);

/*
 * Settings of the installation, the same for every tenant: the backup, the
 * mail server, the uploads, passwords and logins (a user is everybody's),
 * the address of the installation, the map tokens and the register of
 * addresses, the daemons, the gateways and the keeping of the audit log.
 * Every other key of the catalogue (`settings.php`) is a tenant's own.
 */

return [
    'activity_log_keep_days',
    'address_point_url',
    'api_auth_type',
    'api_enabled',
    'backup_disks',
    'backup_enabled',
    'backup_encrypt',
    'backup_include_files',
    'backup_keep_archives',
    'backup_keep_days',
    'backup_password',
    'backup_path',
    'backup_schedule',
    'cuzk_whisper_enabled',
    'cuzk_whisper_url',
    'db_trans_deadlock_repeats_count',
    'db_trans_deadlock_repeats_timeout',
    'dhcp_server_reload_timeout',
    'dns_server_reload_timeout',
    'domain',
    'email_driver',
    'email_enabled',
    'email_encryption',
    'email_hostname',
    'email_password',
    'email_port',
    'email_username',
    'forgotten_password',
    'google_maps_token',
    'grid_hide_on_first_load',
    'index_page',
    'last_mobile_app_version_notified',
    'logging_state',
    'mapycz_token',
    'module_status_timeout',
    'notification_server_token',
    'notification_server_url',
    'protocol',
    'ruian_url',
    'security_password_length',
    'security_password_level',
    'sms_enabled',
    'suffix',
    'syslog_ng_mysql_api_enabled',
    'syslog_ng_mysql_api_url',
    'upgrade_midpoint_error',
    'upload_create_directories',
    'upload_directory',
    'upload_remove_spaces',
    'use_javascript',
    'user_email_duplicities_enabled',
    'user_phone_duplicities_enabled',
    'username_regex',
];
