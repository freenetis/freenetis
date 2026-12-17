<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Saved grid views, replacing `filter_queries`.
 *
 * One concept holds filter, columns, sorting and page size. The legacy
 * `filter_queries` stored SQL table aliases taken from client input and
 * numeric operator codes, and had no `user_id`, so every filter was shared.
 *
 * Views live on the server because a technician works on a laptop and a
 * phone alike. The last unnamed state is a draft (`kind = draft`) of the same
 * user and grid, which makes a separate preferences table unnecessary.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grid_views', function (Blueprint $table): void {
            $table->id();
            $table->string('grid_id');
            // No owner means a shared view managed by an administrator.
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->jsonb('definition');
            $table->string('visibility')->default('private');
            $table->string('kind')->default('saved');
            $table->boolean('is_default')->default(false);
            // The default for those without a view of their own.
            $table->boolean('is_org_default')->default(false);
            $table->timestampsTz();

            $table->index(['grid_id', 'user_id']);
        });

        $this->onePerOwner('grid_views_one_draft', "kind = 'draft'", 'user_id');
        $this->onePerOwner('grid_views_one_default', 'is_default', 'user_id');
        $this->oneGlobal('grid_views_one_org_default', 'is_org_default');
    }

    /** One draft and one default view per user and grid. */
    private function onePerOwner(string $name, string $when, string $owner): void
    {
        DB::statement(
            "CREATE UNIQUE INDEX {$name} ON grid_views (grid_id, {$owner}) WHERE {$when}"
        );
    }

    /** The organization's default view is one per grid and has no owner. */
    private function oneGlobal(string $name, string $when): void
    {
        DB::statement(
            "CREATE UNIQUE INDEX {$name} ON grid_views (grid_id) WHERE {$when} AND user_id IS NULL"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('grid_views');
    }
};
