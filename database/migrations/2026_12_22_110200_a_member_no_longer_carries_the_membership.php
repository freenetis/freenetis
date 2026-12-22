<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** A member stays the person or the company; their membership lies on the affiliation. */
return new class extends Migration
{
    private const array MOVED = [
        'type' => 'smallint',
        'registration' => 'boolean',
        'entrance_date' => 'date',
        'leaving_date' => 'date',
        'entrance_fee' => 'numeric(14, 2)',
        'entrance_fee_left' => 'numeric(14, 2)',
        'entrance_fee_date' => 'date',
        'debt_payment_rate' => 'numeric(14, 2)',
        'entrance_form_received' => 'date',
        'entrance_form_accepted' => 'date',
        'applicant_registration_datetime' => 'timestamptz',
        'applicant_connected_from' => 'date',
        'sequence_id' => 'bigint',
        'sequence_number' => 'varchar(255)',
    ];

    public function up(): void
    {
        foreach (array_keys(self::MOVED) as $column) {
            DB::statement("ALTER TABLE members DROP COLUMN {$column}");
        }
    }

    /** The type and the application of the operator itself do not come back; `up` had nowhere to keep them. */
    public function down(): void
    {
        if (DB::table('operators')->groupBy('tenant_id')->havingRaw('count(*) > 1')->select('tenant_id')->exists()) {
            throw new RuntimeException('A tenant has several operators: before this migration the accounts said nothing of whose they are, so rolling it back would mix them.');
        }

        foreach (self::MOVED as $column => $type) {
            DB::statement("ALTER TABLE members ADD COLUMN {$column} {$type}");
        }

        $columns = implode(', ', array_map(static fn (string $column): string => "{$column} = first.{$column}", array_keys(self::MOVED)));
        DB::statement("UPDATE members SET {$columns}"
            .' FROM (SELECT DISTINCT ON (member_id) * FROM affiliations ORDER BY member_id, operator_id) first WHERE first.member_id = members.id');
        DB::statement('UPDATE members SET entrance_date = founded_on FROM operators WHERE operators.member_id = members.id');
        DB::statement('UPDATE members SET registration = false WHERE registration IS NULL');
        DB::statement('ALTER TABLE members ALTER COLUMN registration SET NOT NULL');
        DB::statement('ALTER TABLE members ADD CONSTRAINT members_sequence_number_unique UNIQUE (tenant_id, sequence_number)');
        DB::statement('ALTER TABLE members ADD CONSTRAINT members_sequence_id_foreign FOREIGN KEY (sequence_id) REFERENCES sequences (id) ON DELETE SET NULL');
        DB::statement('CREATE INDEX members_sequence_id_index ON members (sequence_id)');
    }
};
