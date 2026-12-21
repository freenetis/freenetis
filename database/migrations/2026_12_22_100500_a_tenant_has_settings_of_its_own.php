<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A setting belongs to a tenant, or with no tenant to the installation
 * (`settings-installation.php` says which keys). What is set already belongs
 * to the first tenant, where the data went, except the keys of the
 * installation. The row rule lets the rows of the installation through to
 * every tenant.
 */
return new class extends Migration
{
    private const string VISIBLE = "tenant_id IS NULL OR tenant_id = ANY (string_to_array(NULLIF(current_setting('freenetis.tenants', true), ''), ',')::bigint[])";

    public function up(): void
    {
        Schema::table('settings', static function (Blueprint $table): void {
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();
        });

        /** @var list<string> $installation */
        $installation = require database_path('seeders/data/settings-installation.php');
        $ofTenant = DB::table('settings')->whereNotIn('name', $installation);

        if ($ofTenant->exists()) {
            $first = DB::table('tenants')->min('id') ?? $this->firstTenant();
            $ofTenant->update(['tenant_id' => $first]);
        }

        DB::statement('ALTER TABLE settings DROP CONSTRAINT settings_pkey');
        DB::statement('ALTER TABLE settings ADD CONSTRAINT settings_tenant_id_name_unique UNIQUE NULLS NOT DISTINCT (tenant_id, name)');

        DB::statement('ALTER TABLE settings ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE settings FORCE ROW LEVEL SECURITY');
        DB::statement('CREATE POLICY tenant_rows ON settings USING ('.self::VISIBLE.') WITH CHECK ('.self::VISIBLE.')');
    }

    public function down(): void
    {
        DB::statement('DROP POLICY tenant_rows ON settings');
        DB::statement('ALTER TABLE settings NO FORCE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE settings DISABLE ROW LEVEL SECURITY');

        DB::statement('DELETE FROM settings a USING settings b WHERE a.name = b.name AND a.ctid > b.ctid');
        DB::statement('ALTER TABLE settings DROP CONSTRAINT settings_tenant_id_name_unique');
        DB::statement('ALTER TABLE settings ADD PRIMARY KEY (name)');

        Schema::table('settings', static function (Blueprint $table): void {
            $table->dropForeign(['tenant_id']);
            $table->dropColumn('tenant_id');
        });
    }

    /** Settings set before any data came: they are the first tenant's, made as the conversion makes it. */
    private function firstTenant(): int
    {
        now();
        $type = DB::table('tenant_types')->insertGetId([
            'name' => 'Poskytovatel připojení',
            'modules' => json_encode($this->modules()),
        ]);
        $title = DB::table('settings')->where('name', 'title')->value('value');

        return DB::table('tenants')->insertGetId([
            'slug' => 'sdruzeni',
            'name' => is_string($title) && trim($title) !== '' ? trim($title) : 'Sdružení',
            'tenant_type_id' => $type,
        ]);
    }

    /** @return list<string> every module a type of a tenant may offer, as of this migration */
    private function modules(): array
    {
        return ['allowed_subnets', 'approval', 'connection_request', 'finance', 'ipv6', 'keys', 'membership_interrupt',
            'monitoring', 'networks', 'notification', 'qos', 'redirection', 'snmp', 'ticket_system', 'works'];
    }
};
