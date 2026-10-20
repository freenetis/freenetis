<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline, skupina b — finance.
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
        Schema::create('account_attributes', function (Blueprint $table): void {
            $table->bigInteger('id')->default(0);
            $table->string('name', 230)->nullable();
            $table->smallInteger('type')->nullable();
            $table->smallInteger('kind')->nullable();
            $table->boolean('activity')->nullable();
            $table->boolean('track_balance')->nullable();
            $table->smallInteger('line')->nullable();
            $table->smallInteger('line_short')->nullable();
            $table->smallInteger('line_credits')->nullable();
            $table->smallInteger('line_credits_short')->nullable();
            $table->string('comment', 255)->nullable();
            $table->primary('id');
        });

        Schema::create('accounts', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('member_id')->nullable();
            $table->string('name', 100)->nullable();
            $table->bigInteger('account_attribute_id');
            $table->decimal('balance', 14, 2)->nullable()->default(0);
            $table->string('comment', 254)->nullable();
            $table->bigInteger('comments_thread_id')->nullable();
            $table->index('account_attribute_id');
            $table->index('balance');
            $table->index('comments_thread_id');
            $table->index('member_id');
        });

        Schema::create('accounts_bank_accounts', function (Blueprint $table): void {
            $table->bigInteger('account_id');
            $table->bigInteger('bank_account_id');
            $table->primary(['account_id', 'bank_account_id']);
            $table->index('bank_account_id');
        });

        Schema::create('bank_accounts', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 254);
            $table->bigInteger('member_id')->nullable();
            $table->string('account_nr', 254)->nullable();
            $table->string('bank_nr', 20)->nullable();
            $table->integer('type')->default(0);
            $table->jsonb('settings')->nullable();
            $table->string('IBAN', 254)->nullable();
            $table->string('SWIFT', 254)->nullable();
            $table->index('member_id');
        });

        Schema::create('bank_accounts_automatical_downloads', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('bank_account_id');
            $table->smallInteger('type');
            $table->string('attribute', 255)->nullable();
            $table->boolean('email_enabled')->default(false);
            $table->boolean('sms_enabled')->default(false);
            $table->index('bank_account_id');
        });

        Schema::create('bank_statements', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('bank_account_id');
            $table->bigInteger('user_id')->nullable();
            $table->integer('statement_number')->nullable();
            $table->string('type', 40)->nullable();
            $table->timestampTz('from')->nullable();
            $table->timestampTz('to')->nullable();
            $table->decimal('opening_balance', 14, 2)->nullable();
            $table->decimal('closing_balance', 14, 2)->nullable();
            $table->index('bank_account_id');
            $table->index('user_id');
        });

        Schema::create('bank_transfers', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('origin_id')->nullable();
            $table->bigInteger('destination_id')->nullable();
            $table->bigInteger('transfer_id')->nullable();
            $table->bigInteger('bank_statement_id')->nullable();
            $table->bigInteger('transaction_code')->nullable();
            $table->integer('number')->nullable();
            $table->bigInteger('variable_symbol')->nullable();
            $table->bigInteger('constant_symbol')->nullable();
            $table->bigInteger('specific_symbol')->nullable();
            $table->string('comment', 250)->nullable();
            $table->index('bank_statement_id');
            $table->index('destination_id');
            $table->index(['number', 'variable_symbol']);
            $table->index('origin_id');
            $table->index('transfer_id');
        });

        Schema::create('transfers', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('origin_id')->nullable();
            $table->bigInteger('destination_id')->nullable();
            $table->bigInteger('previous_transfer_id')->nullable();
            $table->bigInteger('member_id')->nullable();
            $table->bigInteger('user_id')->nullable();
            $table->smallInteger('type')->nullable();
            $table->timestampTz('datetime')->nullable();
            $table->timestampTz('creation_datetime')->nullable();
            $table->string('text', 254)->nullable();
            $table->decimal('amount', 14, 2);
            $table->index(['datetime', 'text']);
            $table->index('destination_id');
            $table->index('member_id');
            $table->index('origin_id');
            $table->index('user_id');
        });

        Schema::create('variable_symbols', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('account_id');
            $table->text('variable_symbol');
            $table->unique('variable_symbol');
            $table->index('account_id');
        });

        Schema::create('sequences', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 100);
            $table->string('prefix', 20);
            $table->integer('starting_value')->default(0);
            $table->smallInteger('num_length')->default(5);
            $table->boolean('active')->default(true);
            $table->smallInteger('type');
        });

        Schema::create('fees', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->boolean('readonly');
            $table->decimal('fee', 14, 2);
            $table->date('from');
            $table->date('to');
            $table->bigInteger('type_id');
            $table->string('name', 100)->nullable();
            $table->smallInteger('special_type_id')->nullable();
            $table->index('type_id');
        });

        Schema::create('members_fees', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('fee_id');
            $table->bigInteger('member_id');
            $table->date('activation_date');
            $table->date('deactivation_date')->nullable();
            $table->integer('priority')->default(1);
            $table->text('comment');
            $table->index(['activation_date', 'deactivation_date']);
            $table->index('fee_id');
            $table->index('member_id');
        });

        Schema::create('invoices', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('member_id')->nullable();
            $table->bigInteger('sequence_id')->nullable();
            $table->string('partner_company', 100)->nullable();
            $table->string('partner_name', 100)->nullable();
            $table->string('partner_street', 30)->nullable();
            $table->string('partner_street_number', 50)->nullable();
            $table->string('partner_town', 50)->nullable();
            $table->string('partner_zip_code', 10)->nullable();
            $table->string('partner_country', 100)->nullable();
            $table->string('organization_identifier', 20)->nullable();
            $table->string('vat_organization_identifier', 30)->nullable();
            $table->string('phone_number', 15)->nullable();
            $table->string('email', 255)->nullable();
            $table->bigInteger('invoice_nr');
            $table->boolean('invoice_type');
            $table->string('account_nr', 254)->nullable();
            $table->text('var_sym');
            $table->text('con_sym')->nullable();
            $table->date('date_inv');
            $table->date('date_due');
            $table->date('date_vat');
            $table->boolean('vat');
            $table->bigInteger('order_nr')->nullable();
            $table->string('currency', 3);
            $table->string('note', 240)->nullable();
            $table->index('member_id');
            $table->index('sequence_id');
        });

        Schema::create('invoice_items', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('invoice_id');
            $table->string('name', 255);
            $table->string('code', 100);
            $table->decimal('quantity', 12, 3);
            $table->decimal('author_fee', 14, 2);
            $table->decimal('contractual_increase', 14, 2);
            $table->boolean('service');
            $table->decimal('price', 14, 2);
            $table->decimal('vat', 14, 2);
            $table->index('invoice_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('members_fees');
        Schema::dropIfExists('fees');
        Schema::dropIfExists('sequences');
        Schema::dropIfExists('variable_symbols');
        Schema::dropIfExists('transfers');
        Schema::dropIfExists('bank_transfers');
        Schema::dropIfExists('bank_statements');
        Schema::dropIfExists('bank_accounts_automatical_downloads');
        Schema::dropIfExists('bank_accounts');
        Schema::dropIfExists('accounts_bank_accounts');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('account_attributes');
    }
};
