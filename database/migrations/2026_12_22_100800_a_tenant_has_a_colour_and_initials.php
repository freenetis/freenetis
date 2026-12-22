<?php

declare(strict_types=1);

use App\Domain\Tenants\Queries\TenantMark;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** What a reader of several organizations tells them by. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('color', 20)->nullable();
            $table->string('short', 3)->nullable()->unique();
        });

        $mark = new TenantMark;
        foreach (DB::table('tenants')->orderBy('id')->pluck('name', 'id') as $id => $name) {
            DB::table('tenants')->where('id', $id)->update([
                'color' => $mark->color()->value,
                'short' => $mark->free(is_string($name) ? $name : ''),
            ]);
        }

        Schema::table('tenants', function (Blueprint $table): void {
            $table->string('color', 20)->nullable(false)->change();
            $table->string('short', 3)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn(['color', 'short']);
        });
    }
};
