<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What lies beside the data of a tenant names its tenant, or none:
 * - a record of the audit log, the tenant it was written in (none for the
 *   installation), seen only by the tenants read;
 * - a public saved view, the tenant it was published in; an own view is its
 *   user's in every tenant; a listing opens with one public default per tenant;
 * - a favourite page, the tenant under whose address it lies (none for "Vše"),
 *   kept apart from the path so a new slug does not break it; a user's own,
 *   listed in every tenant.
 * What is there already belongs to the first tenant, where the data went.
 */
return new class extends Migration
{
    private const array RULED = ['activity_log', 'table_views'];

    private const string VISIBLE = "tenant_id IS NULL OR tenant_id = ANY (string_to_array(NULLIF(current_setting('freenetis.tenants', true), ''), ',')::bigint[])";

    public function up(): void
    {
        foreach ([...self::RULED, 'user_favourite_pages'] as $table) {
            Schema::table($table, static function (Blueprint $blueprint) use ($table): void {
                $blueprint->unsignedBigInteger('tenant_id')->nullable();
                $blueprint->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();
                if (in_array($table, self::RULED, true)) {
                    $blueprint->index('tenant_id');
                }
            });
        }

        $first = DB::table('tenants')->min('id');
        if ($first !== null) {
            DB::table('activity_log')->update(['tenant_id' => $first]);
            DB::table('table_views')->where('is_public', true)->update(['tenant_id' => $first]);
            DB::table('user_favourite_pages')->update(['tenant_id' => $first]);
        }

        DB::statement('DROP INDEX table_views_one_public_default');
        DB::statement('CREATE UNIQUE INDEX table_views_one_public_default ON table_views ("table", tenant_id) WHERE is_public_default');

        foreach (self::RULED as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY tenant_rows ON {$table} USING (".self::VISIBLE.') WITH CHECK ('.self::VISIBLE.')');
        }
    }

    public function down(): void
    {
        foreach (self::RULED as $table) {
            DB::statement("DROP POLICY tenant_rows ON {$table}");
            DB::statement("ALTER TABLE {$table} NO FORCE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
        }

        DB::statement('DROP INDEX table_views_one_public_default');
        DB::statement('UPDATE table_views SET is_public_default = false WHERE id NOT IN (SELECT min(id) FROM table_views WHERE is_public_default GROUP BY "table")');
        DB::statement('CREATE UNIQUE INDEX table_views_one_public_default ON table_views ("table") WHERE is_public_default');

        foreach ([...self::RULED, 'user_favourite_pages'] as $table) {
            Schema::table($table, static function (Blueprint $blueprint) use ($table): void {
                $blueprint->dropForeign(['tenant_id']);
                if (in_array($table, self::RULED, true)) {
                    $blueprint->dropIndex(['tenant_id']);
                }
                $blueprint->dropColumn('tenant_id');
            });
        }
    }
};
