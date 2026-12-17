<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `files.path` is the storage key of a file, the SHA-256 of its content.
 *
 * - Not unique: the same content uploaded twice shares one key, and may be
 *   deleted only when no record points at it. The index stays for that
 *   question.
 * - Nullable: the content was missing on disk during the conversion, and
 *   an honest "file not available" beats a vanished record.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('files', function (Blueprint $table): void {
            $table->dropUnique(['path']);
            $table->string('path')->nullable()->change();
            $table->index('path');
        });
    }

    public function down(): void
    {
        Schema::table('files', function (Blueprint $table): void {
            $table->dropIndex(['path']);
            $table->string('path')->nullable(false)->change();
            $table->unique('path');
        });
    }
};
