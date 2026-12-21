<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `spatie/laravel-activitylog`: what was changed (`subject`, its table as the morph alias), by whom (`causer`), the
 * event and the old and new values. It replaces legacy `logs`, which the import converts into it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_log', function (Blueprint $table): void {
            $table->id();
            $table->string('log_name')->nullable();
            $table->text('description');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('event')->nullable();
            $table->string('causer_type')->nullable();
            $table->unsignedBigInteger('causer_id')->nullable();
            $table->jsonb('attribute_changes')->nullable();
            $table->jsonb('properties')->nullable();
            $table->timestampsTz();

            $table->index(['subject_type', 'subject_id', 'created_at']);
            $table->index(['causer_type', 'causer_id', 'created_at']);
            $table->index('created_at');
        });

        Schema::drop('logs');
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_log');

        Schema::create('logs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('table_name', 255);
            $table->jsonb('values')->nullable();
            $table->timestampTz('time')->nullable();
            $table->smallInteger('action')->default(1);
            $table->bigInteger('object_id');
            $table->bigInteger('user_id');
            $table->index('object_id');
            $table->index('table_name');
            $table->index('user_id');
            $table->index('time');
            $table->foreign('user_id')->references('id')->on('users');
        });
    }
};
