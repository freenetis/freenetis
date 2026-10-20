<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline, skupina e — zprávy, e-maily, SMS, sledující a komentáře.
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
        Schema::create('messages', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 100);
            $table->text('text')->nullable();
            $table->text('email_text')->nullable();
            $table->string('sms_text', 760)->nullable();
            $table->smallInteger('type')->nullable();
            $table->boolean('self_cancel')->nullable();
            $table->boolean('ignore_whitelist')->nullable()->default(false);
        });

        Schema::create('messages_automatical_activations', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('message_id');
            $table->smallInteger('type');
            $table->string('attribute', 255)->nullable();
            $table->boolean('redirection_enabled')->default(false);
            $table->boolean('email_enabled')->default(false);
            $table->boolean('sms_enabled')->default(false);
            $table->string('send_activation_to_email', 255)->nullable();
            $table->index('message_id');
        });

        Schema::create('messages_ip_addresses', function (Blueprint $table): void {
            $table->bigInteger('message_id');
            $table->bigInteger('ip_address_id');
            $table->bigInteger('user_id')->nullable();
            $table->text('comment')->nullable();
            $table->timestampTz('datetime')->nullable();
            $table->primary(['message_id', 'ip_address_id']);
            $table->index('ip_address_id');
            $table->index('user_id');
        });

        Schema::create('email_queues', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->text('message_id')->nullable();
            $table->bigInteger('prev_email_queue_id')->nullable();
            $table->string('from', 255);
            $table->string('from_name', 255)->nullable();
            $table->string('to', 255);
            $table->string('to_name', 255)->nullable();
            $table->string('subject', 255);
            $table->text('body');
            $table->text('body_plain_text')->nullable();
            $table->smallInteger('state');
            $table->timestampTz('access_time')->useCurrent();
            $table->timestampTz('create_date')->nullable();
            $table->string('hash', 50);
            $table->index('access_time');
            $table->index(['from', 'to']);
            $table->index('prev_email_queue_id');
        });

        Schema::create('mail_messages', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('from_id');
            $table->bigInteger('to_id');
            $table->string('subject', 150);
            $table->text('body');
            $table->timestampTz('time')->nullable();
            $table->boolean('readed')->default(false);
            $table->boolean('from_deleted')->default(false);
            $table->boolean('to_deleted')->default(false);
            $table->index('from_id');
            $table->index('to_id');
        });

        Schema::create('sms_messages', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->bigInteger('sms_message_id')->nullable();
            $table->timestampTz('stamp')->nullable();
            $table->timestampTz('send_date')->nullable();
            $table->string('text', 800);
            $table->string('sender', 14);
            $table->string('receiver', 14);
            $table->smallInteger('driver');
            $table->boolean('type');
            $table->smallInteger('state');
            $table->string('message', 100)->nullable();
            $table->index('receiver');
            $table->index('sender');
            $table->index('sms_message_id');
            $table->index('user_id');
        });

        Schema::create('watchers', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('aro_id');
            $table->integer('aro_type')->default(1);
            $table->integer('type');
            $table->bigInteger('fk_id');
            $table->index(['aro_id', 'type', 'fk_id']);
        });

        Schema::create('comments', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('comments_thread_id');
            $table->bigInteger('user_id');
            $table->text('text');
            $table->timestampTz('datetime')->nullable();
            $table->index('comments_thread_id');
            $table->index('user_id');
        });

        Schema::create('comments_threads', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('type', 255);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments_threads');
        Schema::dropIfExists('comments');
        Schema::dropIfExists('watchers');
        Schema::dropIfExists('sms_messages');
        Schema::dropIfExists('mail_messages');
        Schema::dropIfExists('email_queues');
        Schema::dropIfExists('messages_ip_addresses');
        Schema::dropIfExists('messages_automatical_activations');
        Schema::dropIfExists('messages');
    }
};
