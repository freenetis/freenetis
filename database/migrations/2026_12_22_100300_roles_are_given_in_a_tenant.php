<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * spatie `teams` with the tenant as the team: a role is given to a user, and
 * a permission granted, in one tenant; the rights of the installation in
 * team 0, which is no tenant. A role itself stays defined once
 * (`roles.tenant_id` is always NULL). The grants already there belong to the
 * first tenant, where the existing data went.
 *
 * The tables carry no row rules: a reader's rights in every tenant are read
 * at once, and team 0 is in no context.
 */
return new class extends Migration
{
    private const array GRANTS = [
        'model_has_roles' => ['role_id', 'model_has_roles_role_model_type_primary'],
        'model_has_permissions' => ['permission_id', 'model_has_permissions_permission_model_type_primary'],
    ];

    public function up(): void
    {
        Schema::table('roles', static function (Blueprint $table): void {
            $table->unsignedBigInteger('tenant_id')->nullable();
        });

        $first = DB::table('tenants')->min('id');

        foreach (self::GRANTS as $table => [$key, $primary]) {
            if ($first === null && DB::table($table)->exists()) {
                throw new RuntimeException("{$table} má záznamy, ale databáze nemá tenanta, kam by patřily.");
            }

            Schema::table($table, static function (Blueprint $table): void {
                $table->unsignedBigInteger('tenant_id')->nullable();
            });
            DB::table($table)->update(['tenant_id' => $first]);

            Schema::table($table, static function (Blueprint $blueprint) use ($table, $key, $primary): void {
                $blueprint->unsignedBigInteger('tenant_id')->nullable(false)->change();
                $blueprint->dropPrimary($primary);
                $blueprint->primary(['tenant_id', $key, 'model_id', 'model_type'], $primary);
                $blueprint->index('tenant_id', $table.'_team_foreign_key_index');
            });
        }
    }

    public function down(): void
    {
        foreach (self::GRANTS as $table => [$key, $primary]) {
            DB::statement(
                "DELETE FROM {$table} a USING {$table} b WHERE a.ctid > b.ctid"
                ." AND a.{$key} = b.{$key} AND a.model_id = b.model_id AND a.model_type = b.model_type",
            );

            Schema::table($table, static function (Blueprint $blueprint) use ($table, $key, $primary): void {
                $blueprint->dropIndex($table.'_team_foreign_key_index');
                $blueprint->dropPrimary($primary);
                $blueprint->primary([$key, 'model_id', 'model_type'], $primary);
                $blueprint->dropColumn('tenant_id');
            });
        }

        Schema::table('roles', static function (Blueprint $table): void {
            $table->dropColumn('tenant_id');
        });
    }
};
