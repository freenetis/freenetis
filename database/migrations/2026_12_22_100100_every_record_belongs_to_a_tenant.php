<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every table of the data of a tenant carries `tenant_id`, filled from the
 * connection variable `freenetis.tenant`, so no row is written without a
 * tenant in the context; a unique value is unique within its tenant.
 *
 * Existing data goes to one first tenant, which is made only when there is any.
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

    /** @var array<string, list<string>> */
    private const array UNIQUE = [
        'ip_addresses' => ['ip_address'],
        'keys' => ['name'],
        'local_subnets' => ['network_address'],
        'members' => ['sequence_number'],
        'variable_symbols' => ['variable_symbol'],
    ];

    public function up(): void
    {
        $first = $this->firstTenantForExistingData();

        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ADD COLUMN tenant_id bigint");
            if ($first !== null) {
                DB::table($table)->update(['tenant_id' => $first]);
            }
            DB::statement("ALTER TABLE {$table} ALTER COLUMN tenant_id SET DEFAULT NULLIF(current_setting('freenetis.tenant', true), '')::bigint");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN tenant_id SET NOT NULL");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_tenant_id_foreign FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE RESTRICT");
        }

        foreach (self::UNIQUE as $table => $columns) {
            $name = $table.'_'.implode('_', $columns).'_unique';
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT {$name}");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} UNIQUE (tenant_id, ".implode(', ', $columns).')');
        }

        DB::statement('DROP INDEX vlans_tag_802_1q_unique');
        DB::statement('CREATE UNIQUE INDEX vlans_tag_802_1q_unique ON vlans (tenant_id, tag_802_1q) WHERE deleted_at IS NULL');
    }

    /** The tenants are merged into the first one, as the full indexes would refuse the same value twice. */
    public function down(): void
    {
        DB::statement('DROP INDEX vlans_tag_802_1q_unique');
        DB::statement('CREATE UNIQUE INDEX vlans_tag_802_1q_unique ON vlans (tag_802_1q) WHERE deleted_at IS NULL');

        foreach (self::UNIQUE as $table => $columns) {
            $name = $table.'_'.implode('_', $columns).'_unique';
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT {$name}");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} UNIQUE (".implode(', ', $columns).')');
        }

        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} DROP COLUMN tenant_id");
        }
    }

    private function firstTenantForExistingData(): ?int
    {
        $hasData = array_any(self::TABLES, static fn (string $table): bool => DB::table($table)->exists());
        if (! $hasData) {
            return null;
        }

        $type = DB::table('tenant_types')->insertGetId([
            'name' => 'Poskytovatel připojení',
            'modules' => json_encode(['allowed_subnets', 'approval', 'connection_request', 'finance', 'ipv6', 'keys',
                'membership_interrupt', 'monitoring', 'networks', 'notification', 'qos', 'redirection', 'snmp',
                'ticket_system', 'works']),
        ]);
        $title = DB::table('settings')->where('name', 'title')->value('value');

        return DB::table('tenants')->insertGetId([
            'slug' => 'sdruzeni',
            'name' => is_string($title) && $title !== '' ? $title : 'Sdružení',
            'tenant_type_id' => $type,
        ]);
    }
};
