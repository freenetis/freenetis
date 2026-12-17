<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A favourite page fits with its filters and with a Czech name.
 *
 * `page` carries the whole address with its query: a grid with one filter
 * commonly exceeds 255 characters (311 for the DHCP leases list), and MySQL
 * with an empty `sql_mode` stored it cut in the middle of the query.
 *
 * The legacy app cut `title` with `substr()` to 50 bytes, so a cut inside a
 * Czech letter made invalid UTF-8 that could not be encoded. It is cut by
 * characters at 255 now, which mostly never happens.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_favourite_pages', function (Blueprint $table): void {
            $table->text('page')->nullable(false)->change();
            $table->string('title', 255)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('user_favourite_pages', function (Blueprint $table): void {
            $table->string('page', 255)->nullable(false)->change();
            $table->string('title', 50)->nullable(false)->change();
        });
    }
};
