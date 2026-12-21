<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A tenant is the boundary of the data; its type says which modules it has.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_types', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 100)->collation('cs-CZ-x-icu')->unique();
            $table->jsonb('modules')->default('[]');
        });

        Schema::create('tenants', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('slug', 50)->unique();
            $table->string('name', 100)->collation('cs-CZ-x-icu');
            $table->foreignId('tenant_type_id')->constrained('tenant_types')->restrictOnDelete();
            $table->bigInteger('customer_member_id')->nullable();
            $table->softDeletesTz();
        });
    }

    public function down(): void
    {
        Schema::drop('tenants');
        Schema::drop('tenant_types');
    }
};
