<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An archived VLAN says who archived it and why; a deleted user leaves the who empty. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vlans', function (Blueprint $table): void {
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('deleted_note', 254)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vlans', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('deleted_by');
            $table->dropColumn('deleted_note');
        });
    }
};
