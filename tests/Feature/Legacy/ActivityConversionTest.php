<?php

declare(strict_types=1);

namespace Tests\Feature\Legacy;

use App\Legacy\Activity\ActivityConversion;
use App\Models\Activity;
use App\Models\User;
use App\Models\Vlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LegacyTestDatabase;
use Tests\Support\RunsAsMaintenance;
use Tests\TestCase;

/** Legacy `logs` into the audit log: the new values only, as legacy wrote them, and no secret. */
class ActivityConversionTest extends TestCase
{
    use LegacyTestDatabase;
    use RefreshDatabase, RunsAsMaintenance;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpLegacyDatabase();
        $this->legacySchemaVersion();
        $this->legacyTable("CREATE TABLE logs (id int(11) NOT NULL AUTO_INCREMENT, table_name varchar(255) NOT NULL, `values` text, time datetime NOT NULL, action tinyint(2) NOT NULL DEFAULT '1', object_id int(11) NOT NULL, user_id int(11) NOT NULL, KEY id (id))");
    }

    public function test_every_action_arrives_as_its_event(): void
    {
        User::factory()->createOne(['id' => 3]);
        User::factory()->createOne(['id' => 4]);
        Vlan::factory()->createOne(['id' => 7]);
        $this->legacyRows('logs', [
            ['table_name' => 'vlans', 'values' => '{"name":"Páteř","tag_802_1q":"100"}', 'time' => '2026-07-01 10:00:00', 'action' => 1, 'object_id' => 7, 'user_id' => 3],
            ['table_name' => 'vlans', 'values' => '{"name":"Páteř A"}', 'time' => '2026-07-02 10:00:00', 'action' => 3, 'object_id' => 7, 'user_id' => 3],
            ['table_name' => 'phone_invoices', 'values' => null, 'time' => '2026-07-03 10:00:00', 'action' => 2, 'object_id' => 9, 'user_id' => 4],
        ]);

        $result = app(ActivityConversion::class)->run();

        $this->assertSame([3, 3], [$result->read, $result->written]);
        $records = Activity::query()->orderBy('id')->get();
        [$created, $updated, $deleted] = $records->all();
        $this->assertSame(['created', 'updated', 'deleted'], $records->pluck('event')->all());
        $this->assertSame(['vlans', 'vlans', 'phone_invoices'], $records->pluck('subject_type')->all(), 'A dropped module keeps its table as the name.');
        $this->assertSame([3, 3, 4], $records->pluck('causer_id')->all());
        $this->assertSame(['attributes' => ['name' => 'Páteř A']], $updated->attribute_changes?->all(), 'Legacy kept no old values.');
        $this->assertNull($deleted->attribute_changes);
        $this->assertSame('2026-07-01T08:00:00+00:00', $created->created_at?->utc()->toIso8601String(), 'A naive legacy time is Prague time.');
    }

    public function test_a_secret_is_said_to_have_changed_never_with_its_value(): void
    {
        User::factory()->createOne(['id' => 3]);
        User::factory()->createOne(['id' => 7]);
        $this->legacyRows('logs', [
            ['table_name' => 'users', 'values' => '{"login":"novak","password":"5baa61e4c9b93f3f0682250b6cf8331b7ee68fd8"}', 'time' => '2026-07-01 10:00:00', 'action' => 1, 'object_id' => 7, 'user_id' => 3],
        ]);

        $result = app(ActivityConversion::class)->run();

        $record = Activity::query()->sole();
        $this->assertSame(['login' => 'novak', 'password' => null], $record->attribute_changes?->get('attributes'));
        $this->assertSame(['password'], $record->getProperty('concealed'));
        $this->assertSame(['logs.values (secret left out)' => 1], $result->changes);
    }

    public function test_a_record_or_a_person_that_is_gone_lends_its_id_to_nobody(): void
    {
        User::factory()->createOne(['id' => 3]);
        $this->legacyRows('logs', [
            ['table_name' => 'vlans', 'values' => '{"name":"Zrušená"}', 'time' => '2026-07-01 10:00:00', 'action' => 1, 'object_id' => 57, 'user_id' => 3],
            ['table_name' => 'users', 'values' => '{"login":"odesel"}', 'time' => '2026-07-01 11:00:00', 'action' => 1, 'object_id' => 80, 'user_id' => 81],
        ]);

        $result = app(ActivityConversion::class)->run();

        [$vlan, $user] = Activity::query()->orderBy('id')->get()->all();
        $this->assertNull($vlan->subject_id);
        $this->assertSame(57, $vlan->getProperty('legacy_subject_id'));
        $this->assertSame(['name' => 'Zrušená'], $vlan->attribute_changes?->get('attributes'), 'A thing that is gone keeps what it was.');
        $this->assertSame(3, $vlan->causer_id);
        $this->assertNull($user->attribute_changes, 'A person that is gone is forgotten.');
        $this->assertNull($user->causer_id);
        $this->assertNull($user->causer_type);
        $this->assertSame(2, $result->changes['logs.object_id (record gone, kept aside)']);
        $this->assertSame(0, Activity::query()->forSubject(Vlan::factory()->createOne(['id' => 57]))->count());
    }

    public function test_a_value_is_decoded_as_the_column_it_was_written_to(): void
    {
        User::factory()->createOne(['id' => 3]);
        $this->legacyRows('logs', array_map(static fn (string $table, string $values): array => [
            'table_name' => $table, 'values' => $values, 'time' => '2026-07-01 10:00:00', 'action' => 1, 'object_id' => 7, 'user_id' => 3,
        ], ['mail_messages', 'tickets', 'phone_invoices'], [
            '{"subject":"Re: A &amp;amp; B","body":"<p>A &amp; B</p>","readed":0}',
            '{"title":"&amp;lt;","comment":"a &lt; b"}',
            '{"note":"a &lt; b"}',
        ]));

        $result = app(ActivityConversion::class)->run();

        [$mail, $ticket, $dropped] = Activity::query()->orderBy('id')->get()->map(static fn (Activity $record): mixed => $record->attribute_changes?->get('attributes'))->all();
        $this->assertEquals(['subject' => 'Re: A & B', 'body' => '<p>A &amp; B</p>', 'readed' => 0], $mail);
        $this->assertEquals(['title' => '&lt;', 'comment' => 'a &lt; b'], $ticket);
        $this->assertSame(['note' => 'a &lt; b'], $dropped, 'Nobody read the columns of a dropped module.');
        $this->assertSame(2, $result->changes['logs.values (unescaped from HTML)']);
    }
}
