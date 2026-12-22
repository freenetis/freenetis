<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** A village without streets gives its own name to one, and the register of addresses has names longer than 30 letters. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE streets ALTER COLUMN street TYPE varchar(50)');
    }

    public function down(): void
    {
        if (DB::table('streets')->whereRaw('length(street) > 30')->exists()) {
            throw new RuntimeException('A street has a name longer than 30 letters: rolling this back would cut it.');
        }

        DB::statement('ALTER TABLE streets ALTER COLUMN street TYPE varchar(30)');
    }
};
