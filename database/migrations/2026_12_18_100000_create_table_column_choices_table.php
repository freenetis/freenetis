<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The columns a user added to or hid from one listing, over its defaults.
 *
 * Stored on the server because a technician reads a listing on a laptop and
 * a phone alike; `choice` carries `v` as the version of its shape.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_column_choices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('table');
            $table->jsonb('choice');
            $table->timestampsTz();

            $table->unique(['user_id', 'table']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_column_choices');
    }
};
