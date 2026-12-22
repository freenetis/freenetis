<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Preflight\Checks\Sample;
use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Preflight;
use App\Legacy\Preflight\Rows;
use App\Legacy\Preflight\Severity;
use App\Legacy\Resolutions;
use App\Legacy\Schema\HtmlLayers;
use App\Legacy\Schema\SchemaMap;
use Closure;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\LegacyTestDatabase;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/**
 * Values the target type refuses or gives another meaning. Each test builds
 * a pair of `probe` tables, in the target and in the legacy database.
 */
class ValueChecksTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase, RunsAsMaintenance;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpLegacyDatabase();
        $this->legacySchemaVersion();
    }

    public function test_a_value_other_than_zero_or_one_cannot_become_a_boolean(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->boolean('active')->nullable(), 'active tinyint(1)', [['id' => 1, 'active' => 1], ['id' => 2, 'active' => 3]]);

        $this->assertFinding('value.not_boolean', Severity::Blocker, 1, [2]);
    }

    /**
     * The zero need not be the whole date: with its empty `sql_mode` MySQL
     * took `2011-05-00` too, and Postgres refuses it like `0000-00-00`.
     */
    public function test_a_date_with_a_zero_month_or_day_is_found_too(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->date('born')->nullable(), 'born date', [['id' => 1, 'born' => '2011-05-00'], ['id' => 2, 'born' => '2011-06-15']]);

        $this->assertFinding('value.zero_date', Severity::Info, 1, [1]);
    }

    /**
     * `double` holds far more than `numeric(14,2)`: without a finding `COPY`
     * would fail mid-import on "numeric field overflow", balances and transfer
     * amounts included.
     */
    public function test_a_number_too_big_for_the_target_blocks(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->decimal('amount', 14, 2)->nullable(), 'amount double', [['id' => 1, 'amount' => 1.0e13], ['id' => 2, 'amount' => 10.0]]);

        $this->assertFinding('value.out_of_range', Severity::Blocker, 1, [1]);
    }

    /**
     * MySQL allows a NUL byte in text, Postgres does not: without a finding
     * the import would pass the other tables and fail on this row, an hour of
     * work lost in the switchover window.
     */
    public function test_a_nul_byte_in_text_blocks_before_anything_is_written(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->text('note')->nullable(), 'note text', [['id' => 1, 'note' => 'v pořádku'], ['id' => 2, 'note' => "nul \0 bajt"]]);

        $this->assertFinding('value.nul_byte', Severity::Blocker, 1, [2]);
    }

    public function test_a_comment_escaped_for_html_is_found_in_every_form_the_conversion_decodes(): void
    {
        $this->commentsOf(['&lt;', '&gt;', '&quot;', '&amp;', '&#039;', '&#39;', '&#60;', '&#x27;', '&#X3E;', 'a &amp;lt; b']);

        $finding = $this->escaped()[0];

        $this->assertSame(Severity::Info, $finding->severity);
        $this->assertSame(10, $finding->count);
        $this->assertSame([1, 2, 3, 4, 5], $finding->sample);
    }

    public function test_text_the_conversion_would_not_change_is_not_counted_as_escaped(): void
    {
        $this->commentsOf(['a & b', '&nbsp;', '&LT;', '&apos;', '&lt', '&#65;', '&#390;', '<b> "x"', '']);

        $this->assertSame([], $this->escaped());
    }

    public function test_an_entity_in_a_column_nobody_listed_is_decoded_whole(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->text('note')->nullable(), 'note text', [['id' => 1, 'note' => '&lt;b&gt;'], ['id' => 2, 'note' => 'a & b']]);

        $this->assertFinding('value.escaped_html_repeatedly', Severity::Info, 1, [1]);
        $this->assertNoFinding('value.escaped_html');
    }

    public function test_an_entity_in_a_column_that_holds_html_is_left_alone(): void
    {
        $this->legacyTable('CREATE TABLE tickets (id int NOT NULL PRIMARY KEY, title varchar(255), comment text)');
        $this->legacyRows('tickets', [['id' => 1, 'title' => 'Rychlost', 'comment' => '<p>ping &lt; 5</p>']]);

        $this->assertSame([], $this->escaped());
        $this->assertSame([], $this->escaped('value.escaped_html_repeatedly'));
    }

    public function test_the_history_of_a_ticket_is_found_by_the_column_it_is_about(): void
    {
        $this->legacyTable('CREATE TABLE tickets_changes_details (id int NOT NULL PRIMARY KEY, attribute varchar(50) NOT NULL, new_value text NOT NULL)');
        $this->legacyRows('tickets_changes_details', array_map(
            static fn (int $index, string $attribute): array => ['id' => $index + 1, 'attribute' => $attribute, 'new_value' => 'a &lt; b'],
            [0, 1, 2, 3],
            ['title', 'comment', 'added_comment', 'email'],
        ));

        $this->assertSame([1], $this->escaped()[0]->sample);
        $this->assertSame([4], $this->escaped('value.escaped_html_repeatedly')[0]->sample);
    }

    public function test_the_subject_of_a_received_email_is_not_taken_for_an_escaped_one(): void
    {
        $this->legacyTable('CREATE TABLE email_queues (id int NOT NULL PRIMARY KEY, subject varchar(255), message_id text, state int NOT NULL)');
        $this->legacyRows('email_queues', [
            ['id' => 1, 'subject' => 'A &amp; B', 'message_id' => null, 'state' => 1],
            ['id' => 2, 'subject' => 'A &amp; B', 'message_id' => '<reply@x>', 'state' => 1],
            ['id' => 3, 'subject' => 'A &amp; B', 'message_id' => '<received@x>', 'state' => 4],
        ]);

        $this->assertSame([1, 2], $this->escaped('value.escaped_html_repeatedly')[0]->sample);
    }

    /** MySQL refuses a binary collation on a number, which would fail the whole check. */
    public function test_a_number_that_becomes_text_is_not_searched_for_entities(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->text('var_sym')->nullable(), 'var_sym double', [['id' => 1, 'var_sym' => 123]]);

        $this->assertNoFinding('value.escaped_html_repeatedly');
        $this->assertSame([], $this->escaped('check.failed'));
    }

    public function test_an_entity_inside_json_is_reported_and_left(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->jsonb('values')->nullable(), '`values` text', [['id' => 1, 'values' => '{"name":"a &quot;b&quot;"}'], ['id' => 2, 'values' => '{"name":"a"}']]);

        $this->assertFinding('value.escaped_html_in_json', Severity::Warning, 1, [1]);
        $this->assertNoFinding('value.escaped_html_repeatedly');
    }

    /** The condition of the finding and the decoding are two implementations of one rule. */
    public function test_the_finding_and_the_decoding_agree_on_what_an_entity_is(): void
    {
        $texts = [];

        foreach (['amp', 'AMP', 'lt', 'gt', 'quot', 'apos', 'nbsp', '#', '#x', '#x3g', '# 39', '#+39', '#-39'] as $name) {
            $texts[] = "&{$name};";
        }

        foreach (range(0, 130) as $code) {
            $texts[] = "&#{$code};";
            $texts[] = "&#00{$code};";
            $texts[] = sprintf('&#x%x;', $code);
            $texts[] = sprintf('&#X0%X;', $code);
            $texts[] = "&#{$code}";
        }

        $this->commentsOf($texts);

        $changed = array_filter($texts, static fn (string $text): bool => HtmlLayers::One->decode($text) !== $text);
        $this->assertSame($changed, array_filter($texts, static fn (string $text): bool => HtmlLayers::Many->decode($text) !== $text));

        $this->assertSame(count($changed), $this->escaped()[0]->count);
        $this->assertSame(
            array_map(static fn (int $index): int => $index + 1, array_keys($changed)),
            $this->escapedIds(),
        );
    }

    public function test_money_with_more_than_cents_is_rounded_and_logged(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->decimal('amount', 14, 2)->nullable(), 'amount double', [['id' => 1, 'amount' => 0.1], ['id' => 2, 'amount' => 55.295999]]);

        $this->assertFinding('value.rounded', Severity::Info, 1, [2]);
    }

    public function test_single_precision_noise_is_not_taken_for_extra_decimals(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->decimal('hours', 12, 3)->nullable(), 'hours float', [['id' => 1, 'hours' => 0.1], ['id' => 2, 'hours' => 2.75]]);

        $this->assertNoFinding('value.rounded');
    }

    public function test_an_invoice_number_kept_as_double_must_be_whole(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->bigInteger('invoice_nr')->nullable(), 'invoice_nr double', [['id' => 1, 'invoice_nr' => 2026001], ['id' => 2, 'invoice_nr' => 12.5]]);

        $this->assertFinding('value.not_whole', Severity::Blocker, 1, [2]);
    }

    public function test_a_number_too_big_for_the_target_type_blocks(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->smallInteger('kind')->nullable(), 'kind int', [['id' => 1, 'kind' => 40000]]);

        $this->assertFinding('value.out_of_range', Severity::Blocker, 1, [1]);
    }

    public function test_text_longer_than_the_target_column_blocks(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->string('name', 5)->nullable(), 'name varchar(50)', [['id' => 1, 'name' => 'krátké'], ['id' => 2, 'name' => 'abc']]);

        $this->assertFinding('value.too_long', Severity::Blocker, 1, [1]);
    }

    public function test_an_empty_address_becomes_null_and_a_bad_one_blocks(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->macAddress('mac')->nullable(), 'mac varchar(20)', [
            ['id' => 1, 'mac' => ''],
            ['id' => 2, 'mac' => '08:00:2b:01:02:03'],
            ['id' => 3, 'mac' => 'win 98 neviim'],
        ]);

        $this->assertFinding('value.empty_as_null', Severity::Info, 1, [1]);
        $this->assertFinding('value.invalid_address', Severity::Blocker, 1, [3]);
    }

    public function test_an_ipv6_cut_to_fifteen_characters_becomes_null(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->ipAddress('ip')->nullable(), 'ip varchar(15)', [
            ['id' => 1, 'ip' => '10.0.0.1'],
            ['id' => 2, 'ip' => '2a05:2100:87a0:'],
        ]);

        $this->assertFinding('value.truncated_ipv6', Severity::Info, 1, [2]);
        $this->assertNoFinding('value.invalid_address');
    }

    /**
     * `alpha30` widened the column to `varchar(45)` but the truncated
     * addresses stayed, so the finding is on the value, not the column width.
     */
    public function test_an_ipv6_cut_by_the_old_column_is_found_after_it_was_widened(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->ipAddress('ip')->nullable(), 'ip varchar(45)', [
            ['id' => 1, 'ip' => '2a05:2100:87a0:'],
            ['id' => 2, 'ip' => '2a05:2100:87a0:1234:5678:9abc:def0:1'],
        ]);

        $this->assertFinding('value.truncated_ipv6', Severity::Info, 1, [1]);
        $this->assertNoFinding('value.invalid_address');
    }

    /**
     * Fifteen characters alone do not make a truncated address; it must be
     * the start of a valid IPv6. Otherwise a readable value
     * (`192.168.10.1:80`) would become NULL unasked.
     */
    public function test_fifteen_characters_that_do_not_begin_an_address_are_not_a_cut_ipv6(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->ipAddress('ip')->nullable(), 'ip varchar(45)', [
            ['id' => 1, 'ip' => 'no-address:xyz1'],
            ['id' => 2, 'ip' => '192.168.10.1:80'],
            ['id' => 3, 'ip' => 'deadbeef:cafe:1'],
        ]);

        $this->assertFinding('value.invalid_address', Severity::Blocker, 3, [1, 2, 3]);
        $this->assertNoFinding('value.truncated_ipv6');
    }

    /** The cut happened at fifteen characters; no shorter or longer value comes from it. */
    public function test_a_cut_ipv6_is_exactly_fifteen_characters_long(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->ipAddress('ip')->nullable(), 'ip varchar(45)', [
            ['id' => 1, 'ip' => '2a05:2100:87a0'],
            ['id' => 2, 'ip' => '2a05:2100:87a0:1'],
        ]);

        $this->assertFinding('value.invalid_address', Severity::Blocker, 2, [1, 2]);
        $this->assertNoFinding('value.truncated_ipv6');
    }

    public function test_a_cut_ipv6_in_capitals_is_found_too(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->ipAddress('ip')->nullable(), 'ip varchar(45)', [
            ['id' => 1, 'ip' => '2A05:2100:87A0:'],
        ]);

        $this->assertFinding('value.truncated_ipv6', Severity::Info, 1, [1]);
    }

    /** `macaddr` has colons too; fifteen characters there mean no truncated address. */
    public function test_only_an_address_column_has_a_cut_ipv6(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->macAddress('mac')->nullable(), 'mac varchar(45)', [
            ['id' => 1, 'mac' => '2a05:2100:87a0:'],
        ]);

        $this->assertFinding('value.invalid_address', Severity::Blocker, 1, [1]);
        $this->assertNoFinding('value.truncated_ipv6');
    }

    /**
     * A cut that ended on `::` gives a valid address, only of another prefix
     * than the login came from. The conversion leaves it alone.
     */
    public function test_a_cut_ipv6_that_still_parses_is_taken_as_an_address(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->ipAddress('ip')->nullable(), 'ip varchar(45)', [
            ['id' => 1, 'ip' => '2a09:bac0:114::'],
        ]);

        $this->assertNoFinding('value.truncated_ipv6');
        $this->assertNoFinding('value.invalid_address');
    }

    public function test_a_network_is_checked_together_with_its_mask(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->cidr('network_address')->nullable(), 'network_address varchar(15), netmask varchar(15)', [
            ['id' => 1, 'network_address' => '10.143.48.224', 'netmask' => '255.255.255.224'],
            ['id' => 2, 'network_address' => '91.202.4.0', 'netmask' => '255.255.253.0'],
        ]);

        $this->assertFinding('value.invalid_address', Severity::Blocker, 1, [2]);
    }

    public function test_text_that_is_not_json_cannot_become_jsonb(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->jsonb('settings')->nullable(), 'settings text', [
            ['id' => 1, 'settings' => '{"a":1}'],
            ['id' => 2, 'settings' => '{nedokončené'],
            ['id' => 3, 'settings' => ''],
        ]);

        $this->assertFinding('value.invalid_json', Severity::Blocker, 1, [2]);
        $this->assertFinding('value.empty_as_null', Severity::Info, 1, [3]);
    }

    public function test_an_empty_value_where_the_target_requires_one_blocks_instead_of_becoming_null(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->jsonb('settings'), 'settings text NOT NULL', [
            ['id' => 1, 'settings' => ''],
        ]);

        $this->assertFinding('value.empty_required', Severity::Blocker, 1, [1]);
        $this->assertNoFinding('value.empty_as_null');
    }

    public function test_a_cut_ipv6_where_the_target_requires_an_address_blocks(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->ipAddress('ip'), 'ip varchar(15) NOT NULL', [
            ['id' => 1, 'ip' => '2a05:2100:87a0:'],
        ]);

        $this->assertFinding('value.truncated_ipv6', Severity::Blocker, 1, [1]);
    }

    public function test_the_autumn_hour_that_happens_twice_takes_its_first_occurrence(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->timestampTz('at')->nullable(), 'at datetime', [
            ['id' => 1, 'at' => '2025-10-26 02:30:00'],
            ['id' => 2, 'at' => '2025-03-30 02:30:00'],
            ['id' => 3, 'at' => '2025-06-01 02:30:00'],
        ]);

        $this->assertFinding('time.ambiguous', Severity::Info, 1, [1]);
        $this->assertFinding('time.nonexistent', Severity::Blocker, 1, [2]);
    }

    /**
     * `TIMESTAMP` is an instant in UTC, not local time; in `email_queues` it
     * looked like hundreds of times in an hour that does not exist.
     */
    public function test_a_timestamp_has_no_local_hour_to_be_missing(): void
    {
        $this->probe(static fn (Blueprint $t) => $t->timestampTz('at')->nullable(), 'at timestamp NULL', [['id' => 1, 'at' => '2025-03-30 02:30:00']]);

        $this->assertNoFinding('time.nonexistent');
    }

    /**
     * @param  Closure(Blueprint): mixed  $target
     * @param  list<array<string, mixed>>  $rows
     */
    private function probe(Closure $target, string $legacyColumns, array $rows): void
    {
        Schema::create('probe', static function (Blueprint $table) use ($target): void {
            $table->bigIncrements('id');
            $target($table);
        });
        $this->legacyTable("CREATE TABLE probe (id int NOT NULL PRIMARY KEY, {$legacyColumns})");
        $this->legacyRows('probe', $rows);
    }

    /** @param  list<string>  $texts */
    private function commentsOf(array $texts): void
    {
        $this->legacyTable('CREATE TABLE comments (id int NOT NULL PRIMARY KEY, text text NOT NULL)');
        $this->legacyRows('comments', array_map(
            static fn (int $index, string $text): array => ['id' => $index + 1, 'text' => $text],
            array_keys($texts),
            $texts,
        ));
    }

    /** @return list<Finding> */
    private function escaped(string $code = 'value.escaped_html'): array
    {
        $report = app(Preflight::class)->run(app(SchemaMap::class), Resolutions::none());

        return array_values(array_filter($report->findings, static fn (Finding $f): bool => $f->code === $code));
    }

    /** @return list<int|string> */
    private function escapedIds(): array
    {
        $rows = $this->escaped()[0]->rows;
        $this->assertInstanceOf(Rows::class, $rows);

        return Sample::column(DB::connection('legacy')->select("SELECT id AS v FROM comments WHERE {$rows->where} ORDER BY id", $rows->bindings));
    }

    /** @return list<Finding> */
    private function findings(string $code): array
    {
        $report = app(Preflight::class)->run(app(SchemaMap::class), Resolutions::none());

        return array_values(array_filter($report->findings, static fn (Finding $f): bool => $f->code === $code && $f->table === 'probe'));
    }

    /** @param  list<int>  $sample */
    private function assertFinding(string $code, Severity $severity, int $count, array $sample): void
    {
        $found = $this->findings($code);

        $this->assertCount(1, $found, "Čekal jsem nález {$code}.");
        $this->assertSame($severity, $found[0]->severity);
        $this->assertSame($count, $found[0]->count);
        $this->assertSame($sample, $found[0]->sample);
    }

    private function assertNoFinding(string $code): void
    {
        $this->assertSame([], $this->findings($code));
    }
}
