<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/** Models are named by their table in polymorphic columns (`App\Models\MorphMap`), roles and permissions included. */
return new class extends Migration
{
    public function up(): void
    {
        $this->rename('App\Models\User', 'users');
    }

    public function down(): void
    {
        $this->rename('users', 'App\Models\User');
    }

    private function rename(string $from, string $to): void
    {
        foreach (['model_has_roles', 'model_has_permissions'] as $table) {
            DB::table($table)->where('model_type', $from)->update(['model_type' => $to]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
