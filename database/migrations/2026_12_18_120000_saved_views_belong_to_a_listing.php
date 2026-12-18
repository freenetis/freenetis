<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Saved views of a listing, which replace `filter_queries`, and the view each reader opens a listing with.
 *
 * A view is the reader's own or public; there is no draft of the last state. The default a reader chose is
 * theirs, not the view's, as several readers may open with one public view.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Nothing was ever saved through the old shape: the legacy saved filters are converted later (F2b.9).
        Schema::drop('grid_views');

        Schema::create('table_views', function (Blueprint $table): void {
            $table->id();
            $table->string('table');
            // Only a view converted from the legacy saved filters has no owner, and that one is public.
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->jsonb('definition');
            $table->boolean('is_public')->default(false);
            $table->boolean('is_public_default')->default(false);
            $table->timestampsTz();

            $table->index(['table', 'user_id']);
        });

        DB::statement('CREATE UNIQUE INDEX table_views_one_name ON table_views ("table", user_id, name) NULLS NOT DISTINCT');
        DB::statement('CREATE UNIQUE INDEX table_views_one_public_default ON table_views ("table") WHERE is_public_default');
        DB::statement('ALTER TABLE table_views ADD CONSTRAINT table_views_public_default_is_public CHECK (is_public OR NOT is_public_default)');
        DB::statement('ALTER TABLE table_views ADD CONSTRAINT table_views_owned_unless_public CHECK (is_public OR user_id IS NOT NULL)');

        Schema::create('table_view_defaults', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('table');
            $table->foreignId('table_view_id')->constrained()->cascadeOnDelete();
            $table->timestampsTz();

            $table->unique(['user_id', 'table']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_view_defaults');
        Schema::dropIfExists('table_views');

        Schema::create('grid_views', function (Blueprint $table): void {
            $table->id();
            $table->string('grid_id');
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->jsonb('definition');
            $table->string('visibility')->default('private');
            $table->string('kind')->default('saved');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_org_default')->default(false);
            $table->timestampsTz();

            $table->index(['grid_id', 'user_id']);
        });

        DB::statement("CREATE UNIQUE INDEX grid_views_one_draft ON grid_views (grid_id, user_id) WHERE kind = 'draft'");
        DB::statement('CREATE UNIQUE INDEX grid_views_one_default ON grid_views (grid_id, user_id) WHERE is_default');
        DB::statement('CREATE UNIQUE INDEX grid_views_one_org_default ON grid_views (grid_id) WHERE is_org_default AND user_id IS NULL');
    }
};
