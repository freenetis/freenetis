<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The two legacy tables of file rights go away.
 *
 * `files_permissions` is empty in production and per-file rights are not
 * introduced. `file_categories_permissions` has six rows, all for one group;
 * the conversion turns them into the global `files.view/edit/delete`.
 *
 * Both hung on `aro_group_id`; without `aro_groups` they would survive the
 * conversion as a second truth about file access that nobody asks.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('file_categories_permissions');
        Schema::dropIfExists('files_permissions');
    }

    public function down(): void
    {
        Schema::create('files_permissions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('file_id');
            $table->bigInteger('aro_group_id');
            $table->smallInteger('edit')->default(0);
            $table->index('aro_group_id');
            $table->index('file_id');
            $table->foreign('file_id')->references('id')->on('files')->cascadeOnDelete();
        });

        Schema::create('file_categories_permissions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('file_category_id');
            $table->bigInteger('aro_group_id');
            $table->boolean('edit');
            $table->index('aro_group_id');
            $table->index('file_category_id');
            $table->foreign('file_category_id')->references('id')->on('file_categories')->cascadeOnDelete();
        });
    }
};
