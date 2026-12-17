<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Application settings, replacing the legacy key/value table `config`.
 *
 * It stays key/value because an administrator changes 144 keys at runtime
 * and a column for each would mean a migration per change. Type, default
 * and secrecy of a key live in code (`database/seeders/data/settings.php`):
 * a `'0'` in a text column could not be told from a switched-off toggle.
 * A secret is stored encrypted; the legacy table kept it in the clear.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->string('name')->primary();
            $table->text('value')->nullable();
            $table->timestampTz('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
