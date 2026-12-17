<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `requests.comments_thread_id` points at a thread, not at a comment.
 *
 * The legacy schema declared the key against `comments`, though the column
 * holds a thread and the application uses it as one; the baseline copied
 * the mistake.
 *
 * Left as it was, `ON DELETE SET NULL` would detach a request's thread when
 * a comment of the same id is deleted, and a thread whose id is no comment's
 * would be refused. In the production copy 14 of 59 requests have a value
 * and all 14 exist in `comments_threads`, so the conversion is not held up.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requests', function (Blueprint $table): void {
            $table->dropForeign(['comments_thread_id']);
            $table->foreign('comments_thread_id')->references('id')->on('comments_threads')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('requests', function (Blueprint $table): void {
            $table->dropForeign(['comments_thread_id']);
            $table->foreign('comments_thread_id')->references('id')->on('comments')->nullOnDelete();
        });
    }
};
