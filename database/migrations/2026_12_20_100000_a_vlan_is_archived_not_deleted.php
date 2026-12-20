<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A VLAN is archived; the archived one gives its tag up, so the tag is unique among the VLANs in use only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vlans', function (Blueprint $table): void {
            $table->softDeletesTz();
            $table->dropUnique(['tag_802_1q']);
        });

        DB::statement('CREATE UNIQUE INDEX vlans_tag_802_1q_unique ON vlans (tag_802_1q) WHERE deleted_at IS NULL');
    }

    /** The archived VLANs are deleted for good, with their place on the ports, as the full index would refuse them. */
    public function down(): void
    {
        DB::statement('DROP INDEX vlans_tag_802_1q_unique');
        DB::table('vlans')->whereNotNull('deleted_at')->delete();

        Schema::table('vlans', function (Blueprint $table): void {
            $table->dropSoftDeletesTz();
            $table->unique('tag_802_1q');
        });
    }
};
