<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `logs` is not partitioned; it is purged by time.
 *
 * The legacy app dropped daily partitions after 31 days; the scheduled
 * `DELETE … WHERE time < now() - interval '31 days'` would read the whole
 * table without an index on `time`.
 *
 * The plain index on `id` goes: the legacy table had no primary key, the
 * baseline made `id` one, and two indexes on the same column are too many
 * for the most written table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('logs', function (Blueprint $table): void {
            $table->dropIndex(['id']);
            $table->index('time');
        });
    }

    public function down(): void
    {
        Schema::table('logs', function (Blueprint $table): void {
            $table->dropIndex(['time']);
            $table->index('id');
        });
    }
};
