<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Who archived a VLAN and why move from its own columns to its `archived` record in the audit log; an archived VLAN
 * keeps only `deleted_at`.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('SET LOCAL TIME ZONE '.DB::getPdo()->quote(Config::string('app.timezone')));
        DB::statement(<<<'SQL'
            INSERT INTO activity_log (log_name, description, subject_type, subject_id, event, causer_type, causer_id, attribute_changes, properties, created_at, updated_at)
            SELECT 'default', 'archived', 'vlans', v.id, 'archived',
                CASE WHEN v.deleted_by IS NULL THEN NULL ELSE 'users' END, v.deleted_by,
                jsonb_build_object('attributes', jsonb_build_object('deleted_at', v.deleted_at)),
                CASE WHEN v.deleted_note IS NULL THEN '{}'::jsonb ELSE jsonb_build_object('note', v.deleted_note) END,
                v.deleted_at, v.deleted_at
            FROM vlans v
            WHERE v.deleted_at IS NOT NULL
            SQL);

        Schema::table('vlans', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('deleted_by');
            $table->dropColumn('deleted_note');
        });
    }

    public function down(): void
    {
        Schema::table('vlans', function (Blueprint $table): void {
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('deleted_note', 254)->nullable();
        });

        DB::statement(<<<'SQL'
            UPDATE vlans v SET deleted_by = a.causer_id, deleted_note = a.properties->>'note'
            FROM (
                SELECT DISTINCT ON (subject_id) subject_id, causer_id, properties
                FROM activity_log
                WHERE subject_type = 'vlans' AND event = 'archived'
                ORDER BY subject_id, id DESC
            ) a
            WHERE v.id = a.subject_id AND v.deleted_at IS NOT NULL
            SQL);
    }
};
