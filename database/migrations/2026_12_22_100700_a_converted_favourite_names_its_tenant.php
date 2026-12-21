<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** A favourite written without its tenant, as the conversion writes it, belongs to the tenant written into. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE user_favourite_pages ALTER COLUMN tenant_id SET DEFAULT NULLIF(current_setting('freenetis.tenant', true), '')::bigint");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE user_favourite_pages ALTER COLUMN tenant_id DROP DEFAULT');
    }
};
