<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline, skupina a — členové, uživatelé, kontakty, adresy a RÚIAN.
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
        Schema::create('countries', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('country_name', 100)->collation('cs-CZ-x-icu');
            $table->char('country_iso', 3);
            $table->string('country_code', 4);
            $table->boolean('enabled')->default(true);
        });

        Schema::create('towns', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('zip_code', 10);
            $table->string('town', 50)->collation('cs-CZ-x-icu');
            $table->string('quarter', 50)->nullable()->collation('cs-CZ-x-icu');
            $table->geometry('gps', 'polygon', 4326)->nullable();
            $table->index('town');
            $table->index('zip_code');
        });

        Schema::create('streets', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('town_id')->nullable();
            $table->string('street', 30)->collation('cs-CZ-x-icu');
            $table->geometry('gps', 'polygon', 4326)->nullable();
            $table->index('street');
            $table->index('town_id');
        });

        Schema::create('address_points', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 255)->nullable()->collation('cs-CZ-x-icu');
            $table->bigInteger('country_id');
            $table->bigInteger('town_id');
            $table->bigInteger('street_id')->nullable();
            $table->string('street_number', 50)->nullable();
            $table->geometry('gps', 'point', 4326)->nullable();
            $table->softDeletesTz();
            $table->index('country_id');
            $table->index('street_id');
            $table->index('town_id');
        });

        Schema::create('address_points_contacts', function (Blueprint $table): void {
            $table->bigInteger('address_point_id');
            $table->bigInteger('contact_id');
            $table->string('comment', 255)->nullable();
            $table->primary(['address_point_id', 'contact_id']);
            $table->index('contact_id');
        });

        Schema::create('address_points_files', function (Blueprint $table): void {
            $table->bigInteger('address_point_id');
            $table->bigInteger('file_id');
            $table->primary(['address_point_id', 'file_id']);
            $table->index('address_point_id');
            $table->index('file_id');
        });

        Schema::create('contacts', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->integer('type');
            $table->citext('value')->nullable();
            $table->boolean('verify')->default(false);
            $table->index('type');
            $table->index('value');
        });

        Schema::create('contacts_countries', function (Blueprint $table): void {
            $table->bigInteger('contact_id');
            $table->bigInteger('country_id');
            $table->primary(['contact_id', 'country_id']);
            $table->index('country_id');
        });

        Schema::create('members', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('user_id')->nullable();
            $table->bigInteger('sequence_id')->nullable();
            $table->string('sequence_number', 255)->nullable();
            $table->boolean('registration');
            $table->string('name', 100)->collation('cs-CZ-x-icu');
            $table->bigInteger('address_point_id');
            $table->smallInteger('type')->nullable();
            $table->smallInteger('external_type')->nullable();
            $table->string('organization_identifier', 20)->nullable();
            $table->string('vat_organization_identifier', 30)->nullable();
            $table->decimal('entrance_fee', 14, 2)->nullable();
            $table->decimal('debt_payment_rate', 14, 2)->nullable();
            $table->decimal('entrance_fee_left', 14, 2)->nullable();
            $table->date('entrance_fee_date')->nullable();
            $table->date('entrance_date')->nullable();
            $table->date('entrance_form_received')->nullable();
            $table->date('entrance_form_accepted')->nullable();
            $table->date('leaving_date')->nullable();
            $table->timestampTz('applicant_registration_datetime')->nullable();
            $table->date('applicant_connected_from')->nullable();
            $table->boolean('locked')->default(false);
            $table->string('comment', 250)->nullable();
            $table->boolean('notification_by_redirection')->default(false);
            $table->boolean('notification_by_email')->default(true);
            $table->boolean('notification_by_sms')->default(true);
            $table->softDeletesTz();
            $table->unique('sequence_number');
            $table->index('address_point_id');
            $table->index('sequence_id');
            $table->index('user_id');
        });

        Schema::create('members_domiciles', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('member_id');
            $table->bigInteger('address_point_id');
            $table->index('address_point_id');
            $table->index(['member_id', 'address_point_id']);
        });

        Schema::create('members_whitelists', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('member_id');
            $table->boolean('permanent');
            $table->date('since')->nullable();
            $table->date('until');
            $table->text('comment')->nullable();
            $table->bigInteger('user_id')->nullable();
            $table->index('member_id');
            $table->index('since');
            $table->index('until');
            $table->index('user_id');
        });

        Schema::create('membership_interrupts', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('member_id');
            $table->bigInteger('members_fee_id')->nullable();
            $table->string('comment', 255)->nullable();
            $table->smallInteger('end_after_interrupt_end');
            $table->index('member_id');
            $table->index('members_fee_id');
        });

        Schema::create('membership_transfers', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('from_member_id');
            $table->bigInteger('to_member_id');
            $table->index('from_member_id');
            $table->index('to_member_id');
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->bigInteger('member_id');
            $table->bigIncrements('id');
            $table->string('name', 30)->nullable()->collation('cs-CZ-x-icu');
            $table->string('middle_name', 30)->nullable()->collation('cs-CZ-x-icu');
            $table->string('surname', 60)->nullable()->collation('cs-CZ-x-icu');
            $table->string('pre_title', 40)->nullable();
            $table->string('post_title', 30)->nullable();
            $table->date('birthday')->nullable();
            $table->citext('login')->nullable();
            $table->string('password', 255)->nullable();
            $table->string('password_request', 10)->nullable();
            $table->boolean('password_is_onetime');
            $table->smallInteger('type');
            $table->string('comment', 250)->nullable();
            $table->string('application_password', 50);
            $table->jsonb('settings');
            $table->softDeletesTz();
            $table->unique('login');
            $table->index('member_id');
            $table->index('name');
            $table->index('surname');
        });

        Schema::create('users_contacts', function (Blueprint $table): void {
            $table->bigInteger('user_id');
            $table->bigInteger('contact_id');
            $table->boolean('mail_redirection')->default(false);
            $table->string('comment', 255)->nullable();
            $table->primary(['user_id', 'contact_id']);
            $table->index('contact_id');
        });

        Schema::create('users_keys', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->text('key');
            $table->index('user_id');
        });

        Schema::create('private_users_contacts', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->bigInteger('contact_id');
            $table->string('description', 255)->nullable();
            $table->index('contact_id');
            $table->index(['user_id', 'contact_id']);
        });

        Schema::create('user_favourite_pages', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('user_id');
            $table->string('title', 50);
            $table->string('page', 255);
            $table->boolean('default_page')->nullable();
            $table->index('user_id');
        });

        Schema::create('keys', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->citext('name')->nullable()->collation('cs-CZ-x-icu');
            $table->bigInteger('sequence_id');
            $table->bigInteger('address_point_id')->nullable();
            $table->string('sequence_number', 255);
            $table->text('note')->nullable();
            $table->bigInteger('user_id')->nullable();
            $table->timestampTz('datetime')->useCurrent();
            $table->unique('name');
            $table->index('address_point_id');
            $table->index('sequence_id');
            $table->index('sequence_number');
            $table->index('user_id');
        });

        Schema::create('key_borrowings', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->bigInteger('key_id')->nullable();
            $table->bigInteger('user_id');
            $table->text('note');
            $table->timestampTz('borrow_datetime')->useCurrent();
            $table->timestampTz('return_datetime')->nullable();
            $table->index('key_id');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('key_borrowings');
        Schema::dropIfExists('keys');
        Schema::dropIfExists('user_favourite_pages');
        Schema::dropIfExists('private_users_contacts');
        Schema::dropIfExists('users_keys');
        Schema::dropIfExists('users_contacts');
        Schema::dropIfExists('users');
        Schema::dropIfExists('membership_transfers');
        Schema::dropIfExists('membership_interrupts');
        Schema::dropIfExists('members_whitelists');
        Schema::dropIfExists('members_domiciles');
        Schema::dropIfExists('members');
        Schema::dropIfExists('contacts_countries');
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('address_points_files');
        Schema::dropIfExists('address_points_contacts');
        Schema::dropIfExists('address_points');
        Schema::dropIfExists('streets');
        Schema::dropIfExists('towns');
        Schema::dropIfExists('countries');
    }
};
