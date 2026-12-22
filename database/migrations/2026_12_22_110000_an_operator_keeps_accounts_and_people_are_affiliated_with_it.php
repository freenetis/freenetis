<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * An operator is a subject that keeps accounts; the membership of a person lies on their affiliation with it.
 *
 * Existing data had one operator, the member with id 1: it gets the operator of its tenant and every other member
 * of that tenant an affiliation. A tenant without that member has no operator.
 */
return new class extends Migration
{
    private const array TABLES = ['operators', 'affiliations'];

    private const string VISIBLE = "tenant_id = ANY (string_to_array(NULLIF(current_setting('freenetis.tenants', true), ''), ',')::bigint[])";

    /** The columns of a membership, moved from `members` with their types. */
    private const string MEMBERSHIP = 'type, registration, entrance_date, leaving_date, entrance_fee, entrance_fee_left,'
        .' entrance_fee_date, debt_payment_rate, entrance_form_received, entrance_form_accepted,'
        .' applicant_registration_datetime, applicant_connected_from, sequence_id, sequence_number';

    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE operators (
                id bigserial PRIMARY KEY,
                tenant_id bigint NOT NULL DEFAULT NULLIF(current_setting('freenetis.tenant', true), '')::bigint,
                member_id bigint NOT NULL,
                founded_on date,
                CONSTRAINT operators_tenant_id_foreign FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE RESTRICT,
                CONSTRAINT operators_member_id_foreign FOREIGN KEY (member_id) REFERENCES members (id) ON DELETE RESTRICT,
                CONSTRAINT operators_member_id_unique UNIQUE (member_id)
            )
            SQL);
        $this->createAffiliations();

        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");
            DB::statement("CREATE POLICY tenant_rows ON {$table} USING (".self::VISIBLE.') WITH CHECK ('.self::VISIBLE.')');
        }

        DB::statement('INSERT INTO operators (tenant_id, member_id, founded_on) SELECT tenant_id, id, entrance_date FROM members WHERE id = 1');
        DB::statement('INSERT INTO affiliations (tenant_id, member_id, operator_id, '.self::MEMBERSHIP.')'
            .' SELECT members.tenant_id, members.id, operators.id, '.self::MEMBERSHIP
            .' FROM members JOIN operators ON operators.tenant_id = members.tenant_id'
            .' WHERE members.id <> operators.member_id ORDER BY members.id');
    }

    public function down(): void
    {
        DB::statement('DROP TABLE affiliations');
        DB::statement('DROP TABLE operators');
    }

    private function createAffiliations(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE affiliations (
                id bigserial PRIMARY KEY,
                tenant_id bigint NOT NULL DEFAULT NULLIF(current_setting('freenetis.tenant', true), '')::bigint,
                member_id bigint NOT NULL,
                operator_id bigint NOT NULL,
                kind varchar(20) NOT NULL DEFAULT 'member',
                type smallint,
                registration boolean NOT NULL DEFAULT false,
                entrance_date date,
                leaving_date date,
                entrance_fee numeric(14, 2),
                entrance_fee_left numeric(14, 2),
                entrance_fee_date date,
                debt_payment_rate numeric(14, 2),
                entrance_form_received date,
                entrance_form_accepted date,
                applicant_registration_datetime timestamptz,
                applicant_connected_from date,
                sequence_id bigint,
                sequence_number varchar(255),
                CONSTRAINT affiliations_tenant_id_foreign FOREIGN KEY (tenant_id) REFERENCES tenants (id) ON DELETE RESTRICT,
                CONSTRAINT affiliations_member_id_foreign FOREIGN KEY (member_id) REFERENCES members (id) ON DELETE CASCADE,
                CONSTRAINT affiliations_operator_id_foreign FOREIGN KEY (operator_id) REFERENCES operators (id) ON DELETE RESTRICT,
                CONSTRAINT affiliations_sequence_id_foreign FOREIGN KEY (sequence_id) REFERENCES sequences (id) ON DELETE SET NULL,
                CONSTRAINT affiliations_operator_id_member_id_unique UNIQUE (operator_id, member_id),
                CONSTRAINT affiliations_operator_id_sequence_number_unique UNIQUE (operator_id, sequence_number),
                CONSTRAINT affiliations_id_operator_id_member_id_unique UNIQUE (id, operator_id, member_id),
                CONSTRAINT affiliations_id_operator_id_unique UNIQUE (id, operator_id)
            )
            SQL);

        DB::statement('CREATE INDEX affiliations_member_id_index ON affiliations (member_id)');
        DB::statement('CREATE INDEX affiliations_sequence_id_index ON affiliations (sequence_id)');
    }
};
