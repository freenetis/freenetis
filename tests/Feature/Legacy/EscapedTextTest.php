<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Schema\EscapedText;
use App\Legacy\Schema\HtmlLayers;
use App\Legacy\Schema\SchemaMap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LegacyTestDatabase;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/** The verdict on every legacy text column that is converted. */
class EscapedTextTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase, RunsAsMaintenance;

    private const string SNAPSHOT = __DIR__.'/../../../docs/schema-baseline/legacy-schema.json';

    /**
     * A new text column, or a misspelt exception, changes one of the lists: whoever changes it says whether the
     * column holds plain text or HTML.
     */
    public function test_every_converted_text_column_has_its_verdict(): void
    {
        $this->setUpLegacyDatabase();
        $this->legacySnapshot();
        $verdicts = ['once' => [], 'repeatedly' => [], 'by row' => [], 'left' => []];

        foreach (app(SchemaMap::class)->allColumns() as $pair) {
            if (! $pair->legacy->isText() || ! in_array($pair->target->typeName, ['varchar', 'text', 'citext', 'jsonb'], true)) {
                continue;
            }

            $rows = EscapedText::rows($pair->table, $pair->name());
            $verdict = match (true) {
                $rows === [] => 'left',
                count($rows) > 1 || $rows[0][1] !== 'TRUE' => 'by row',
                $rows[0][0] === HtmlLayers::One => 'once',
                default => 'repeatedly',
            };
            $verdicts[$verdict][$pair->table][] = $pair->name();
        }

        $this->assertSame(require __DIR__.'/fixtures/escaped-text-verdicts.php', array_map($this->sorted(...), $verdicts));
    }

    public function test_the_history_of_a_ticket_follows_the_column_it_is_about(): void
    {
        $history = static fn (?string $attribute): array => EscapedText::decoded('tickets_changes_details', [
            ...($attribute === null ? [] : ['attribute' => $attribute]),
            'new_value' => '&amp;lt;b',
        ]);

        $this->assertSame('&lt;b', $history('title')['new_value']);
        $this->assertSame('<b', $history('email')['new_value']);
        $this->assertSame('&amp;lt;b', $history('comment')['new_value']);
        $this->assertSame('&amp;lt;b', $history('added_comment')['new_value']);
        $this->assertSame('&amp;lt;b', $history(null)['new_value'], 'Without the attribute nobody knows what the value is.');
    }

    public function test_only_the_subject_of_a_sent_email_was_escaped(): void
    {
        $subject = static fn (int|string|null $state): mixed => EscapedText::decoded('email_queues', ['subject' => 'A &amp; B', 'message_id' => '<1@x>', 'state' => $state])['subject'];

        $this->assertSame('A & B', $subject('1'));
        $this->assertSame('A & B', $subject(1), 'A reply is sent through a form and has an id too.');
        $this->assertSame('A &amp; B', $subject('4'));
        $this->assertSame('A &amp; B', $subject(null), 'Without the state nobody knows which it is.');
    }

    /** The legacy tables as the snapshot describes them, their text columns only. */
    private function legacySnapshot(): void
    {
        /** @var array{tables: list<array{name: string, is_view: bool, columns: list<array{name: string, column_type: string, data_type: string}>}>} $snapshot */
        $snapshot = json_decode((string) file_get_contents(self::SNAPSHOT), true, flags: JSON_THROW_ON_ERROR);

        foreach ($snapshot['tables'] as $table) {
            $columns = array_filter($table['columns'], static fn (array $column): bool => preg_match('/char|text/', $column['data_type']) === 1);

            if (! $table['is_view'] && $columns !== []) {
                $this->legacyTable("CREATE TABLE `{$table['name']}` (".implode(', ', array_map(
                    static fn (array $column): string => "`{$column['name']}` {$column['column_type']}",
                    $columns,
                )).')');
            }
        }
    }

    /**
     * @param  array<string, list<string>>  $tables
     * @return array<string, list<string>>
     */
    private function sorted(array $tables): array
    {
        ksort($tables);

        return array_map(static function (array $columns): array {
            sort($columns);

            return $columns;
        }, $tables);
    }
}
