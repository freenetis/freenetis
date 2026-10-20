<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline, skupina d — tikety, práce, žádosti, hlasování a schvalování.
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
        Schema::create('tickets', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('remote_identifier', 50)->nullable();
            $table->bigInteger('user_id')->nullable();
            $table->bigInteger('member_id')->nullable();
            $table->bigInteger('address_point_id')->nullable();
            $table->bigInteger('email_queue_id')->nullable();
            $table->integer('type');
            $table->string('title', 40)->nullable();
            $table->string('name', 100);
            $table->string('email', 100);
            $table->string('phone', 20)->nullable();
            $table->text('comment');
            $table->string('duration', 10)->nullable();
            $table->integer('state');
            $table->integer('priority');
            $table->date('planned_date_start')->nullable();
            $table->date('planned_date_end')->nullable();
            $table->timestampTz('agreed_date')->nullable();
            $table->timestampTz('done_date')->nullable();
            $table->date('auto_close_date')->nullable();
            $table->timestampTz('create_date')->useCurrent();
            $table->softDeletesTz();
            $table->index('address_point_id');
            $table->index('email_queue_id');
            $table->index('member_id');
            $table->index('user_id');
        });

        Schema::create('tickets_changes', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('ticket_id');
            $table->bigInteger('user_id')->nullable();
            $table->timestampTz('create_date')->useCurrent();
            $table->index('ticket_id');
            $table->index('user_id');
        });

        Schema::create('tickets_changes_details', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('tickets_change_id');
            $table->string('attribute', 50);
            $table->text('old_value');
            $table->text('new_value');
            $table->index('tickets_change_id');
        });

        Schema::create('tickets_comments', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('ticket_id');
            $table->bigInteger('user_id')->nullable();
            $table->text('comment');
            $table->timestampTz('create_date')->nullable()->useCurrent();
            $table->index('ticket_id');
            $table->index('user_id');
        });

        Schema::create('tickets_files', function (Blueprint $table): void {
            $table->bigInteger('ticket_id');
            $table->bigInteger('file_id');
            $table->primary(['ticket_id', 'file_id']);
            $table->index('file_id');
            $table->index('ticket_id');
        });

        Schema::create('tickets_reminders', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('ticket_id');
            $table->bigInteger('user_id');
            $table->integer('minutes')->nullable();
            $table->integer('hours')->nullable();
            $table->integer('days')->nullable();
            $table->smallInteger('state');
            $table->boolean('self_created')->nullable()->default(false);
            $table->timestampTz('create_date')->useCurrent();
            $table->timestampTz('update_date')->nullable()->useCurrent();
            $table->index('ticket_id');
            $table->index('user_id');
        });

        Schema::create('tickets_users', function (Blueprint $table): void {
            $table->bigInteger('ticket_id');
            $table->bigInteger('user_id');
            $table->primary(['ticket_id', 'user_id']);
            $table->index('ticket_id');
            $table->index('user_id');
        });

        Schema::create('materials', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 255)->collation('cs-CZ-x-icu');
            $table->string('default_units', 10);
            $table->string('ean', 70)->nullable();
            $table->string('serial_number', 255)->nullable();
            $table->string('part_number', 255)->nullable();
            $table->decimal('default_unit_price', 14, 2)->nullable();
            $table->boolean('is_default')->nullable();
        });

        Schema::create('jobs', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('job_report_id')->nullable();
            $table->bigInteger('ticket_id')->nullable();
            $table->bigInteger('user_id');
            $table->bigInteger('previous_rejected_work_id')->nullable();
            $table->bigInteger('added_by_id')->nullable();
            $table->bigInteger('approval_template_id')->nullable();
            $table->text('description')->nullable();
            $table->integer('suggest_amount')->nullable();
            $table->date('date')->nullable();
            $table->timestampTz('create_date')->nullable();
            $table->decimal('hours', 12, 3)->nullable();
            $table->integer('km')->nullable();
            $table->smallInteger('state')->nullable();
            $table->bigInteger('transfer_id')->nullable();
            $table->bigInteger('comments_thread_id')->nullable();
            $table->index('added_by_id');
            $table->index('approval_template_id');
            $table->index('comments_thread_id');
            $table->index('job_report_id');
            $table->index('previous_rejected_work_id');
            $table->index('ticket_id');
            $table->index('transfer_id');
            $table->index('user_id');
        });

        Schema::create('job_reports', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->bigInteger('ticket_id')->nullable();
            $table->bigInteger('added_by_id')->nullable();
            $table->bigInteger('transfer_id')->nullable();
            $table->bigInteger('approval_template_id')->nullable();
            $table->text('description');
            $table->char('type', 7)->nullable();
            $table->smallInteger('state')->nullable();
            $table->decimal('price_per_hour', 14, 2);
            $table->decimal('price_per_km', 14, 2);
            $table->boolean('concept')->default(false);
            $table->boolean('payment_type')->default(false);
            $table->index('added_by_id');
            $table->index('approval_template_id');
            $table->index('ticket_id');
            $table->index('transfer_id');
            $table->index('user_id');
        });

        Schema::create('job_report_materials', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('material_id');
            $table->bigInteger('job_report_id');
            $table->bigInteger('added_by_id')->nullable();
            $table->bigInteger('last_edit_by_id')->nullable();
            $table->text('comment')->nullable();
            $table->decimal('quantity', 12, 3)->nullable();
            $table->string('units', 10)->nullable();
            $table->string('ean', 70)->nullable();
            $table->string('serial_number', 255)->nullable();
            $table->string('part_number', 255)->nullable();
            $table->decimal('unit_price', 14, 2)->nullable();
            $table->timestampTz('create_date')->useCurrent();
            $table->index('added_by_id');
            $table->index('job_report_id');
            $table->index('last_edit_by_id');
            $table->index('material_id');
        });

        Schema::create('requests', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->bigInteger('approval_template_id')->nullable();
            $table->smallInteger('type')->default(0);
            $table->text('description')->nullable();
            $table->decimal('suggest_amount', 14, 2);
            $table->date('date');
            $table->smallInteger('state');
            $table->bigInteger('comments_thread_id')->nullable();
            $table->index('approval_template_id');
            $table->index('comments_thread_id');
            $table->index('user_id');
        });

        Schema::create('votes', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->integer('type');
            $table->bigInteger('fk_id');
            $table->bigInteger('aro_group_id');
            $table->integer('priority');
            $table->smallInteger('vote')->nullable();
            $table->timestampTz('time')->nullable();
            $table->text('comment');
            $table->index('aro_group_id');
            $table->index('fk_id');
            $table->index('user_id');
        });

        Schema::create('approval_templates', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 100);
            $table->text('comment');
            $table->integer('state');
        });

        Schema::create('approval_template_items', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('approval_template_id')->nullable();
            $table->bigInteger('approval_type_id');
            $table->integer('priority');
            $table->index('approval_template_id');
            $table->index('approval_type_id');
        });

        Schema::create('approval_types', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 100);
            $table->text('comment');
            $table->integer('type');
            $table->integer('majority_percent');
            $table->bigInteger('aro_group_id');
            $table->timestampTz('interval')->nullable();
            $table->smallInteger('default_vote')->nullable();
            $table->integer('min_suggest_amount');
            $table->boolean('one_vote')->default(false);
        });

        Schema::create('connection_requests', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('member_id');
            $table->bigInteger('added_user_id')->nullable();
            $table->bigInteger('decided_user_id')->nullable();
            $table->integer('state')->nullable()->default(0);
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('decided_at')->nullable();
            $table->ipAddress('ip_address');
            $table->bigInteger('subnet_id');
            $table->macAddress('mac_address');
            $table->bigInteger('device_id')->nullable();
            $table->bigInteger('device_type_id')->nullable();
            $table->bigInteger('device_template_id')->nullable();
            $table->text('comment')->nullable();
            $table->bigInteger('comments_thread_id')->nullable();
            $table->index('added_user_id');
            $table->index('comments_thread_id');
            $table->index('decided_user_id');
            $table->index('device_id');
            $table->index('device_template_id');
            $table->index('device_type_id');
            $table->index('member_id');
            $table->index('subnet_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('connection_requests');
        Schema::dropIfExists('approval_types');
        Schema::dropIfExists('approval_template_items');
        Schema::dropIfExists('approval_templates');
        Schema::dropIfExists('votes');
        Schema::dropIfExists('requests');
        Schema::dropIfExists('job_report_materials');
        Schema::dropIfExists('job_reports');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('materials');
        Schema::dropIfExists('tickets_users');
        Schema::dropIfExists('tickets_reminders');
        Schema::dropIfExists('tickets_files');
        Schema::dropIfExists('tickets_comments');
        Schema::dropIfExists('tickets_changes_details');
        Schema::dropIfExists('tickets_changes');
        Schema::dropIfExists('tickets');
    }
};
