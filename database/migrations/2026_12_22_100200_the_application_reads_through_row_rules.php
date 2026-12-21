<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/**
 * A row of a tenant is seen and written only while its tenant is among those
 * the connection variable `freenetis.tenants` names: a backstop to the filter
 * of the application, which a forgotten scope or a query of its own would slip
 * past. The application connects as a role the rules hold; the role that owns
 * the schema (`maintenance`) is a superuser or has BYPASSRLS, as the conversion,
 * the backup and the migrations need.
 *
 * An installation that connects as the owner for both has the rules, but they
 * do not hold it.
 */
return new class extends Migration
{
    private const array TABLES = [
        'accounts', 'accounts_bank_accounts', 'address_points_contacts', 'address_points_files',
        'allowed_subnets', 'allowed_subnets_counts', 'api_account_logs', 'api_accounts',
        'approval_template_items', 'approval_templates', 'approval_types', 'bank_accounts',
        'bank_accounts_automatical_downloads', 'bank_statements', 'bank_transfers', 'clouds',
        'clouds_subnets', 'clouds_users', 'comments', 'comments_threads', 'connection_requests',
        'contacts', 'contacts_countries', 'device_active_links', 'device_active_links_map',
        'device_admins', 'device_engineers', 'devices', 'dhcp_leases', 'dns_records', 'dns_zones',
        'dns_zones_map', 'email_queues', 'fees', 'file_categories', 'files', 'ifaces',
        'ifaces_relationships', 'ifaces_vlans', 'invoice_items', 'invoices', 'ip_addresses',
        'job_report_materials', 'job_reports', 'jobs', 'key_borrowings', 'keys', 'links',
        'local_subnets', 'log_queues', 'mail_messages', 'materials', 'members', 'members_domiciles',
        'members_fees', 'members_whitelists', 'membership_interrupts', 'membership_transfers',
        'messages', 'messages_automatical_activations', 'messages_ip_addresses', 'monitor_hosts',
        'private_users_contacts', 'requests', 'sequences', 'sms_messages', 'speed_classes',
        'speed_groups', 'subnets', 'subnets_owners', 'tickets', 'tickets_changes',
        'tickets_changes_details', 'tickets_comments', 'tickets_files', 'tickets_reminders',
        'tickets_users', 'transfers', 'users_contacts', 'users_keys', 'variable_symbols', 'vlans',
        'votes', 'watchers',
    ];

    private const string VISIBLE = "tenant_id = ANY (string_to_array(NULLIF(current_setting('freenetis.tenants', true), ''), ',')::bigint[])";

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY tenant_rows ON {$table} USING (".self::VISIBLE.') WITH CHECK ('.self::VISIBLE.')');
        }

        $this->grantTheApplication();
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            DB::statement("DROP POLICY tenant_rows ON {$table}");
            DB::statement("ALTER TABLE {$table} NO FORCE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
        }
    }

    /** The role of the application may read and write data, nothing else; it is made when it is not there. */
    private function grantTheApplication(): void
    {
        $role = Config::string('database.connections.pgsql.username');
        $owner = DB::scalar('SELECT current_user');
        if ($role === '' || $role === $owner) {
            return;
        }

        $name = '"'.str_replace('"', '""', $role).'"';
        $password = DB::getPdo()->quote(Config::string('database.connections.pgsql.password'));
        $exists = DB::scalar('SELECT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = ?)', [$role]);
        $verb = $exists === true ? 'ALTER' : 'CREATE';

        DB::statement("{$verb} ROLE {$name} LOGIN NOSUPERUSER NOBYPASSRLS NOCREATEDB NOCREATEROLE PASSWORD {$password}");
        DB::statement('GRANT CONNECT ON DATABASE "'.str_replace('"', '""', DB::getDatabaseName())."\" TO {$name}");
        DB::statement("GRANT USAGE ON SCHEMA public TO {$name}");
        DB::statement("GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO {$name}");
        DB::statement("GRANT USAGE, SELECT, UPDATE ON ALL SEQUENCES IN SCHEMA public TO {$name}");
        DB::statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO {$name}");
        DB::statement("ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT, UPDATE ON SEQUENCES TO {$name}");
    }
};
