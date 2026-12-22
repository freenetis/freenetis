<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Enums\AffiliationKind;
use App\Models\Enums\AffiliationState;
use App\Models\Enums\DeviceLinkTarget;
use BackedEnum;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\ModelEnums;
use Tests\TestCase;

/**
 * A cast to an enum is a claim about the data, since a value the enum lacks
 * fails the read of the whole record, so these tests go through the database
 * and not through `::from()`.
 */
final class ModelEnumsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Enums that are the cast of no column.
     *
     * @var list<class-string>
     */
    private const array WITHOUT_CAST = [
        // The discriminator of the pivot `device_active_links_map`, which the
        // relations use in `wherePivot` and which has no cast on the pivot.
        DeviceLinkTarget::class,
        // Read from the type of the affiliation, which stays a row of `enum_types`.
        AffiliationState::class,
    ];

    /**
     * That an enum is cast somewhere is not enough: a cast on another column
     * than the one it is for would pass unnoticed until something reads it.
     */
    public function test_it_casts_each_enum_on_the_column_it_belongs_to_and_nowhere_else(): void
    {
        $pairs = array_map(ModelEnums::label(...), ModelEnums::pairs());

        $this->assertSame([
            'ActivityRule -> BankAccountsAutomaticalDownload::type',
            'ActivityRule -> MessagesAutomaticalActivation::type',
            'AffiliationKind -> Affiliation::kind',
            'ApiRequestKind -> ApiAccountLog::type',
            'ApprovalRule -> ApprovalType::type',
            'ApprovalState -> Job::state',
            'ApprovalState -> Request::state',
            'BankAccountKind -> BankAccount::type',
            'ConnectionRequestState -> ConnectionRequest::state',
            'EmailState -> EmailQueue::state',
            'FileCategoryKind -> FileCategory::type',
            'InvoiceDirection -> Invoice::invoice_type',
            'JobReportPayment -> JobReport::payment_type',
            'JobReportState -> JobReport::state',
            'LinkMedium -> Link::medium',
            'LogQueueSeverity -> LogQueue::type',
            'LogQueueState -> LogQueue::state',
            'MonitorState -> MonitorHost::state',
            'ReminderState -> TicketsReminder::state',
            'RequestKind -> Request::type',
            'SelfCancel -> Message::self_cancel',
            'SequenceKind -> Sequence::type',
            'SmsDirection -> SmsMessage::type',
            'TicketState -> Ticket::state',
            'TransferKind -> Transfer::type',
            'UserKind -> User::type',
            'VoteChoice -> Vote::vote',
            'VotedKind -> Vote::type',
            'WatchedKind -> Watcher::type',
            'WatcherSubject -> Watcher::aro_type',
        ], $pairs);
    }

    public function test_it_casts_a_column_to_every_enum_there_is(): void
    {
        $cast = [];
        foreach (ModelEnums::pairs() as $pair) {
            $cast[] = $pair['enum'];
        }
        $cast = array_values(array_unique($cast));
        $expected = array_values(array_diff(ModelEnums::classes(), self::WITHOUT_CAST));

        sort($cast);
        sort($expected);

        $this->assertSame($expected, $cast);
    }

    /**
     * A string backs an enum the legacy app had no number for. An enum on a `boolean` column is a trap: Postgres returns `true` or
     * `false` and the cast to a numeric enum breaks on them, as happened to
     * `job_reports.payment_type`.
     */
    public function test_it_keeps_no_enum_in_a_flag(): void
    {
        $flags = [];
        foreach (ModelEnums::pairs() as $pair) {
            $table = (new $pair['model'])->getTable();
            $type = DB::scalar(<<<'SQL'
                SELECT data_type
                FROM information_schema.columns
                WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?
                SQL, [$table, $pair['column']]);

            if (! in_array($type, ['smallint', 'integer', 'bigint', 'character varying'], true)) {
                $flags[] = ModelEnums::label($pair).': '.(is_string($type) ? $type : 'bez sloupce');
            }
        }

        $this->assertSame([], $flags);
    }

    #[DataProvider('pairLabels')]
    public function test_it_reads_back_every_case_the_enum_offers(string $label): void
    {
        $pair = ModelEnums::byLabel($label);

        foreach (ModelEnums::casesOf($pair['enum']) as $case) {
            $model = Factory::factoryForModel($pair['model'])->createOne([$pair['column'] => $case]);
            $read = $model->fresh();

            $this->assertNotNull($read);
            $this->assertSame($case, $read->getAttribute($pair['column']));
        }
    }

    /** @return array<string, array{string}> */
    public static function pairLabels(): array
    {
        $labels = [];
        foreach (ModelEnums::pairs() as $pair) {
            $label = ModelEnums::label($pair);
            $labels[$label] = [$label];
        }

        return $labels;
    }

    /**
     * The list is a decision, not a state: whoever changes it has to know
     * why the column got no enum although the old version has constants for it.
     *
     * @param  array<string, string>  $reasons  model::column => why not
     */
    #[DataProvider('columnsWithoutEnum')]
    public function test_it_leaves_a_plain_number_where_an_enum_would_be_a_lie(array $reasons): void
    {
        $enums = ModelEnums::classes();
        $wrong = [];

        foreach (array_keys($reasons) as $where) {
            [$model, $column] = explode('::', $where);
            $class = 'App\\Models\\'.$model;
            if (! is_subclass_of($class, Model::class)) {
                throw new RuntimeException($class.' není model.');
            }

            $table = (new $class)->getTable();
            if (! Schema::hasColumn($table, $column)) {
                $wrong[] = $where.': sloupec v schématu není';

                continue;
            }

            $cast = (new $class)->getCasts()[$column] ?? null;
            if (is_string($cast) && in_array($cast, $enums, true)) {
                $wrong[] = $where.' => '.$cast;
            }
        }

        $this->assertSame([], $wrong);
    }

    /** @return array<string, array{array<string, string>}> */
    public static function columnsWithoutEnum(): array
    {
        return ['columns without an enum' => [[
            // A reference into `enum_types`, a catalogue the administrator
            // extends, so the data hold values no constant names and a cast
            // would fail the read; `contacts.type` would pass today and stays
            // a number only because the catalogue can grow.
            'Affiliation::type' => 'enum_types (type_id 1)',
            'Device::type' => 'enum_types (type_id 2)',
            'Contact::type' => 'enum_types (type_id 4), rozšiřitelný katalog',
            'Ticket::type' => 'enum_types (type_id 17)',
            'AccountAttribute::type' => 'enum_types (type_id 5)',
            // The data hold a zero the old version's enum does not know, so
            // a cast would fail the read of those rows.
            'Iface::type' => '14 rozhraní s nulou',
            'Iface::wireless_mode' => 'jedno rozhraní s nulou',
            'Iface::wireless_antenna' => '44 rozhraní s nulou',
            'Iface::port_mode' => 'dvě rozhraní s nulou',
            'Link::wireless_norm' => '21 spojů s nulou',
            'Link::wireless_polarization' => '47 spojů s nulou',
            'Ticket::priority' => 'jeden tiket s nulou',
            // The meaning depends on another column, so one enum cannot cover it.
            'SmsMessage::state' => 'u přijaté SMS přečteno, u odeslané výsledek',
            // Two constants of the old version share the number 20, and the
            // data hold two messages under it.
            'Message::type' => 'dvě konstanty na hodnotě 20',
            // The autobackup module is being removed and its columns stay
            // only as history.
            'Device::autobackup_state' => 'modul autobackup se ruší',
            'Device::autobackup_type' => 'modul autobackup se ruší',
        ]]];
    }

    /**
     * The numbers are in the database and read by the old line's exports and
     * templates, so they must not be renumbered.
     */
    public function test_it_numbers_every_case_the_way_the_old_version_did(): void
    {
        $numbers = [];
        foreach (ModelEnums::classes() as $enum) {
            // The old version had no affiliations, so nothing there numbers them.
            if (in_array($enum, [AffiliationKind::class, AffiliationState::class], true)) {
                continue;
            }

            $values = [];
            foreach (ModelEnums::casesOf($enum) as $case) {
                $values[] = $case instanceof BackedEnum ? $case->value : null;
            }
            $numbers[class_basename($enum)] = $values;
        }

        $this->assertSame([
            'ActivityRule' => [1, 2, 3, 4, 5, 6],
            'ApiRequestKind' => [1, 2, 3, 4, 5, 6, 7],
            'ApprovalRule' => [1, 2],
            'ApprovalState' => [0, 1, 2, 3],
            'BankAccountKind' => [0, 1, 2, 3, 4],
            'ConnectionRequestState' => [0, 1, 2],
            'DeviceLinkTarget' => [1, 2],
            'EmailState' => [0, 1, 2, 3, 4],
            'FileCategoryKind' => [1, 2, 3, 4, 5, 6],
            'InvoiceDirection' => [0, 1],
            'JobReportPayment' => [0, 1, 2],
            'JobReportState' => [1, 2, 3, 4],
            'LinkMedium' => [1, 2, 3, 4, 5],
            'LogQueueSeverity' => [0, 1, 2, 3],
            'LogQueueState' => [0, 1],
            'MonitorState' => [0, 1, 2],
            'ReminderState' => [1, 2, 3],
            'RequestKind' => [0, 1],
            'SelfCancel' => [0, 1, 2],
            'SequenceKind' => [1, 2, 3],
            'SmsDirection' => [0, 1],
            'TicketState' => [1, 2, 3, 4, 5, 6, 7, 8],
            'TransferKind' => [1, 2, 3, 4, 5],
            'UserKind' => [1, 2],
            'VoteChoice' => [-1, 0, 1],
            'VotedKind' => [1, 2, 3],
            'WatchedKind' => [1, 2, 3, 4],
            'WatcherSubject' => [1, 2],
        ], $numbers);
    }
}
