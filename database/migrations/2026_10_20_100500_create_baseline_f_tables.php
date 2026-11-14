<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline, skupina f — soubory, logy, nastavení a API.
 *
 * Cílové schéma podle `docs/schema-baseline/`; typy, nullabilita, primární
 * klíče a indexy jsou tam rozhodnuté se zdrojem. Tabulky ani sloupce se
 * nepřejmenovávají (5.8).
 *
 * Cizí klíče zakládá až poslední migrace baseline — `members.user_id`
 * a `users.member_id` míří na sebe navzájem, takže na pořadí tabulek je
 * nelze navázat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('files', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 255);
            $table->string('comment', 255)->nullable();
            $table->bigInteger('file_id')->nullable();
            $table->string('mime', 50);
            $table->bigInteger('size');
            $table->binary('hash');
            $table->string('path', 255);
            $table->timestampTz('created')->useCurrent();
            $table->bigInteger('creator_id')->nullable();
            $table->timestampTz('edited')->nullable();
            $table->bigInteger('file_category_id')->nullable();
            $table->bigInteger('email_queue_id')->nullable();
            $table->softDeletesTz();
            $table->unique('path');
            $table->index('creator_id');
            $table->index('email_queue_id');
            $table->index('file_category_id');
            $table->index('file_id');
        });

        Schema::create('files_permissions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('file_id');
            $table->bigInteger('aro_group_id');
            $table->smallInteger('edit')->default(0);
            $table->index('aro_group_id');
            $table->index('file_id');
        });

        Schema::create('file_categories', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 255);
            $table->smallInteger('type');
            $table->bigInteger('file_category_id')->nullable();
            $table->timestampTz('created')->useCurrent();
            $table->bigInteger('creator_id')->nullable();
            $table->timestampTz('edited')->nullable();
            $table->index('creator_id');
            $table->index('file_category_id');
        });

        Schema::create('file_categories_permissions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('file_category_id');
            $table->bigInteger('aro_group_id');
            $table->boolean('edit');
            $table->index('aro_group_id');
            $table->index('file_category_id');
        });

        Schema::create('logs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('table_name', 255);
            $table->jsonb('values')->nullable();
            $table->timestampTz('time')->nullable();
            $table->smallInteger('action')->default(1);
            $table->bigInteger('object_id');
            $table->bigInteger('user_id');
            $table->index('id');
            $table->index('object_id');
            $table->index('table_name');
            $table->index('user_id');
        });

        Schema::create('log_queues', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->smallInteger('type');
            $table->smallInteger('state');
            $table->timestampTz('created_at')->nullable();
            $table->bigInteger('closed_by_user_id')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->text('description');
            $table->text('exception_backtrace')->nullable();
            $table->bigInteger('comments_thread_id')->nullable();
            $table->index('closed_by_user_id');
            $table->index('comments_thread_id');
        });

        Schema::create('login_logs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->timestampTz('time')->nullable();
            $table->ipAddress('IP_address')->nullable();
            $table->index('time');
            $table->index('user_id');
        });

        Schema::create('translations', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('original_term', 254);
            $table->string('translated_term', 254);
            $table->string('lang', 50);
            $table->index('original_term');
        });

        Schema::create('enum_types', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('type_id');
            $table->string('value', 254)->nullable();
            $table->boolean('read_only')->nullable()->default(false);
            $table->index('type_id');
        });

        Schema::create('enum_type_names', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('type_name', 255);
        });

        Schema::create('api_accounts', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->citext('username');
            $table->char('token', 32);
            $table->string('notification_token', 255)->nullable();
            $table->boolean('enabled')->default(true);
            $table->boolean('readonly')->default(false);
            $table->text('allowed_paths');
            $table->bigInteger('user_id')->nullable();
            $table->unique('username');
        });

        Schema::create('api_account_logs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('api_account_id');
            $table->integer('type');
            $table->timestampTz('date')->nullable();
            $table->text('description')->nullable();
            $table->bigInteger('responsible_user_id')->nullable();
            $table->index('api_account_id');
            $table->index('date');
            $table->index('responsible_user_id');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_account_logs');
        Schema::dropIfExists('api_accounts');
        Schema::dropIfExists('enum_type_names');
        Schema::dropIfExists('enum_types');
        Schema::dropIfExists('translations');
        Schema::dropIfExists('login_logs');
        Schema::dropIfExists('log_queues');
        Schema::dropIfExists('logs');
        Schema::dropIfExists('file_categories_permissions');
        Schema::dropIfExists('file_categories');
        Schema::dropIfExists('files_permissions');
        Schema::dropIfExists('files');
    }
};
