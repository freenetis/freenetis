<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Everything of the accounts says whose they are, and what belongs to a membership hangs on the affiliation.
 *
 * The keys over a pair of columns let nothing of one operator refer to a record of another; the plain keys beside
 * them say what happens when a record is deleted. `docs/operators.md` names the links left to the application.
 */
return new class extends Migration
{
    private const array OWNED = ['accounts', 'variable_symbols', 'fees', 'members_fees', 'transfers', 'invoices', 'membership_transfers'];

    private const int CREDIT = 221100;

    private const int KEYS = 3;

    /** @var list<array{string, string, string}> table, its column and the table referred to, of the same operator */
    private const array SAME_OPERATOR = [
        ['variable_symbols', 'account_id', 'accounts'],
        ['members_fees', 'fee_id', 'fees'],
        ['members_fees', 'affiliation_id', 'affiliations'],
        ['operator_default_fees', 'fee_id', 'fees'],
        ['transfers', 'origin_id', 'accounts'],
        ['transfers', 'destination_id', 'accounts'],
        ['invoices', 'sequence_id', 'sequences'],
        ['affiliations', 'sequence_id', 'sequences'],
        ['membership_transfers', 'from_affiliation_id', 'affiliations'],
        ['membership_transfers', 'to_affiliation_id', 'affiliations'],
    ];

    public function up(): void
    {
        $this->createDefaultFees();
        $this->own();
        $this->affiliateAccounts();
        $this->affiliateMemberships();

        DB::statement('ALTER TABLE variable_symbols DROP CONSTRAINT variable_symbols_variable_symbol_unique');
        DB::statement('ALTER TABLE variable_symbols ADD CONSTRAINT variable_symbols_variable_symbol_unique UNIQUE (operator_id, variable_symbol)');

        foreach (['accounts', 'fees', 'sequences'] as $table) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_id_operator_id_unique UNIQUE (id, operator_id)");
        }
        foreach (self::SAME_OPERATOR as [$table, $column, $parent]) {
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_{$column}_same_operator FOREIGN KEY ({$column}, operator_id) REFERENCES {$parent} (id, operator_id)");
        }
    }

    public function down(): void
    {
        foreach (self::SAME_OPERATOR as [$table, $column]) {
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT {$table}_{$column}_same_operator");
        }

        $this->returnToMembers();

        DB::statement('ALTER TABLE accounts DROP COLUMN affiliation_id');
        DB::statement('ALTER TABLE variable_symbols DROP CONSTRAINT variable_symbols_variable_symbol_unique');
        DB::statement('ALTER TABLE variable_symbols ADD CONSTRAINT variable_symbols_variable_symbol_unique UNIQUE (tenant_id, variable_symbol)');
        DB::statement('DROP TABLE operator_default_fees');
        foreach ([...self::OWNED, 'bank_accounts', 'sequences'] as $table) {
            DB::statement("ALTER TABLE {$table} DROP COLUMN operator_id");
        }
    }

    /** What the legacy application kept as the fees of the association itself: the fee of whoever has none of their own. */
    private function createDefaultFees(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE operator_default_fees (
                id bigserial PRIMARY KEY,
                tenant_id bigint NOT NULL DEFAULT NULLIF(current_setting('freenetis.tenant', true), '')::bigint,
                operator_id bigint NOT NULL,
                fee_id bigint NOT NULL,
                activation_date date NOT NULL,
                deactivation_date date,
                priority integer NOT NULL DEFAULT 1,
                comment text NOT NULL,
                CONSTRAINT operator_default_fees_tenant_id_foreign FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE RESTRICT,
                CONSTRAINT operator_default_fees_operator_id_foreign FOREIGN KEY (operator_id) REFERENCES operators (id) ON DELETE RESTRICT,
                CONSTRAINT operator_default_fees_fee_id_foreign FOREIGN KEY (fee_id) REFERENCES fees (id) ON DELETE CASCADE
            )
            SQL);
        DB::statement('CREATE INDEX operator_default_fees_operator_id_index ON operator_default_fees (operator_id)');
        DB::statement('CREATE INDEX operator_default_fees_fee_id_index ON operator_default_fees (fee_id)');

        $visible = "tenant_id = ANY (string_to_array(NULLIF(current_setting('freenetis.tenants', true), ''), ',')::bigint[])";
        DB::statement('ALTER TABLE operator_default_fees ENABLE ROW LEVEL SECURITY');
        DB::statement('ALTER TABLE operator_default_fees FORCE ROW LEVEL SECURITY');
        DB::statement("CREATE POLICY tenant_rows ON operator_default_fees USING ({$visible}) WITH CHECK ({$visible})");

        DB::statement('INSERT INTO operator_default_fees (tenant_id, operator_id, fee_id, activation_date, deactivation_date, priority, comment)'
            .' SELECT members_fees.tenant_id, operators.id, fee_id, activation_date, deactivation_date, priority, comment'
            .' FROM members_fees JOIN operators ON operators.member_id = members_fees.member_id ORDER BY members_fees.id');
        DB::statement('DELETE FROM members_fees USING operators WHERE operators.member_id = members_fees.member_id');
    }

    /** Fees and accounts of a tenant without an operator stop the migration at `SET NOT NULL`: nobody can say whose they are. */
    private function own(): void
    {
        foreach ([...self::OWNED, 'bank_accounts', 'sequences'] as $table) {
            DB::statement("ALTER TABLE {$table} ADD COLUMN operator_id bigint");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_operator_id_foreign FOREIGN KEY (operator_id) REFERENCES operators (id) ON DELETE RESTRICT");
            DB::statement("CREATE INDEX {$table}_operator_id_index ON {$table} (operator_id)");
        }
        foreach (self::OWNED as $table) {
            DB::statement("UPDATE {$table} SET operator_id = operators.id FROM operators WHERE operators.tenant_id = {$table}.tenant_id");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN operator_id SET NOT NULL");
        }

        DB::statement('UPDATE bank_accounts SET operator_id = operators.id FROM operators WHERE operators.member_id = bank_accounts.member_id');
        DB::statement('UPDATE sequences SET operator_id = operators.id FROM operators WHERE operators.tenant_id = sequences.tenant_id AND sequences.type <> '.self::KEYS);
        DB::statement('ALTER TABLE sequences ADD CONSTRAINT sequences_operator_id_check CHECK ((type = '.self::KEYS.') = (operator_id IS NULL))');
    }

    private function affiliateAccounts(): void
    {
        DB::statement('ALTER TABLE accounts ADD COLUMN affiliation_id bigint');
        DB::statement('UPDATE accounts SET affiliation_id = affiliations.id FROM affiliations'
            .' WHERE affiliations.member_id = accounts.member_id AND accounts.account_attribute_id = '.self::CREDIT);
        // Deferred: an account written and its member deleted in one transaction is checked between the two deletions otherwise.
        DB::statement('ALTER TABLE accounts ADD CONSTRAINT accounts_affiliation_id_foreign FOREIGN KEY (affiliation_id) REFERENCES affiliations (id)'
            .' ON DELETE SET NULL DEFERRABLE INITIALLY DEFERRED');
        DB::statement('ALTER TABLE accounts ADD CONSTRAINT accounts_affiliation_id_same_member FOREIGN KEY (affiliation_id, operator_id, member_id) REFERENCES affiliations (id, operator_id, member_id)');
        DB::statement('CREATE INDEX accounts_affiliation_id_index ON accounts (affiliation_id)');
    }

    private function affiliateMemberships(): void
    {
        foreach ($this->memberships() as [$table, $member, $affiliation]) {
            DB::statement("ALTER TABLE {$table} ADD COLUMN {$affiliation} bigint");
            DB::statement("UPDATE {$table} SET {$affiliation} = affiliations.id FROM affiliations WHERE affiliations.member_id = {$table}.{$member}");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$affiliation} SET NOT NULL");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_{$affiliation}_foreign FOREIGN KEY ({$affiliation}) REFERENCES affiliations (id) ON DELETE CASCADE");
            DB::statement("CREATE INDEX {$table}_{$affiliation}_index ON {$table} ({$affiliation})");
            DB::statement("ALTER TABLE {$table} DROP COLUMN {$member}");
        }
    }

    private function returnToMembers(): void
    {
        foreach ($this->memberships() as [$table, $member, $affiliation]) {
            DB::statement("ALTER TABLE {$table} ADD COLUMN {$member} bigint");
            DB::statement("UPDATE {$table} SET {$member} = affiliations.member_id FROM affiliations WHERE affiliations.id = {$table}.{$affiliation}");
            DB::statement("ALTER TABLE {$table} ALTER COLUMN {$member} SET NOT NULL");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_{$member}_foreign FOREIGN KEY ({$member}) REFERENCES members (id) ON DELETE CASCADE");
            DB::statement("CREATE INDEX {$table}_{$member}_index ON {$table} ({$member})");
            DB::statement("ALTER TABLE {$table} DROP COLUMN {$affiliation}");
        }

        DB::statement('INSERT INTO members_fees (tenant_id, operator_id, member_id, fee_id, activation_date, deactivation_date, priority, comment)'
            .' SELECT defaults.tenant_id, defaults.operator_id, operators.member_id, fee_id, activation_date, deactivation_date, priority, comment'
            .' FROM operator_default_fees defaults JOIN operators ON operators.id = defaults.operator_id ORDER BY defaults.id');
    }

    /** @return list<array{string, string, string}> table, its column of the member and of the affiliation in its place */
    private function memberships(): array
    {
        return [
            ['members_fees', 'member_id', 'affiliation_id'],
            ['membership_interrupts', 'member_id', 'affiliation_id'],
            ['membership_transfers', 'from_member_id', 'from_affiliation_id'],
            ['membership_transfers', 'to_member_id', 'to_affiliation_id'],
        ];
    }
};
