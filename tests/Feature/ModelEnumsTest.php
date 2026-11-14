<?php

declare(strict_types=1);

use App\Models\Enums\DeviceLinkTarget;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\ModelEnums;

/**
 * Výčty místo čísel ve sloupcích (fáze 3, F3.2).
 *
 * Cast na výčet je tvrzení o datech: hodnota, která ve výčtu není, shodí
 * čtení celého záznamu. Testy proto jdou přes databázi, ne přes `::from()`.
 *
 * Testy se týkají výčtů v `App\Models\Enums`, tedy sloupců převedeného
 * schématu; výčty nové vrstvy UI (`App\Ui\Grid\Views\ViewKind`) sem nepatří.
 */

/** Výčty, které nejsou castem žádného sloupce — a proč. */
const WITHOUT_CAST = [
    // Rozlišovač ve spojovací tabulce `device_active_links_map`; vztahy ho
    // používají ve `wherePivot`, cast na pivotu není.
    DeviceLinkTarget::class,
];

/**
 * Který výčet patří kterému sloupci. Že je výčet castovaný *někde*, nestačí:
 * cast na jiném sloupci, než pro který výčet je, by projel — a všimlo by si
 * toho jen místo, které ten sloupec čte, což u většiny z nich zatím není.
 */
it('casts each enum on the column it belongs to, and nowhere else', function (): void {
    $pairs = array_map(ModelEnums::label(...), ModelEnums::pairs());

    expect($pairs)->toBe([
        'ActivityRule -> BankAccountsAutomaticalDownload::type',
        'ActivityRule -> MessagesAutomaticalActivation::type',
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
        'LogAction -> Log::action',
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
    ]);
});

it('casts a column to every enum there is', function (): void {
    $cast = [];
    foreach (ModelEnums::pairs() as $pair) {
        $cast[] = $pair['enum'];
    }
    $cast = array_values(array_unique($cast));
    $expected = array_values(array_diff(ModelEnums::classes(), WITHOUT_CAST));

    sort($cast);
    sort($expected);

    expect($cast)->toBe($expected);
});

/**
 * Výčet ve sloupci typu `boolean` je past: Postgres z něj vrátí `true`
 * nebo `false` a cast na číselný výčet se o ně rozbije. Přesně to se stalo
 * u `job_reports.payment_type`, kde kód má tři hodnoty a baseline udělala
 * příznak podle dat ze snímku.
 */
it('keeps every enum column a number, not a flag', function (): void {
    $flags = [];
    foreach (ModelEnums::pairs() as $pair) {
        $table = (new $pair['model'])->getTable();
        $type = DB::scalar(<<<'SQL'
            SELECT data_type
            FROM information_schema.columns
            WHERE table_schema = current_schema() AND table_name = ? AND column_name = ?
            SQL, [$table, $pair['column']]);

        if (! in_array($type, ['smallint', 'integer', 'bigint'], true)) {
            $flags[] = ModelEnums::label($pair).': '.(is_string($type) ? $type : 'bez sloupce');
        }
    }

    expect($flags)->toBe([]);
});

it('reads back every case the enum offers', function (string $label): void {
    $pair = ModelEnums::byLabel($label);

    foreach (ModelEnums::casesOf($pair['enum']) as $case) {
        $model = Factory::factoryForModel($pair['model'])->createOne([$pair['column'] => $case]);
        $read = $model->fresh();

        expect($read)->not->toBeNull()
            ->and($read?->getAttribute($pair['column']))->toBe($case);
    }
})->with(fn (): array => array_map(
    static fn (array $pair): array => [ModelEnums::label($pair)],
    ModelEnums::pairs(),
));

/**
 * A naopak: sloupce, které výčet **nedostaly**, i když pro ně stará verze
 * konstanty má. Seznam je rozhodnutí, ne stav — kdo ho změní, musí vědět,
 * co dělá, a odečet v plánu u F3.2 má zůstat pravdivý.
 *
 * @param  array<string, string>  $reasons  model::sloupec => důvod, proč ne
 */
it('leaves a plain number where an enum would be a lie', function (array $reasons): void {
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

    expect($wrong)->toBe([]);
})->with([[[
    // Odkaz do `enum_types`, což je katalog, do kterého správce přidává.
    // U typu člena, zařízení, tiketu a atributu účtu jsou v datech hodnoty,
    // které žádná konstanta nejmenuje (103 a 105 u 3 171 z 5 017 členů), takže
    // by cast shodil čtení. `contacts.type` je výjimka — tam jsou dnes všechny
    // hodnoty konstanty staré verze a výčet by prošel; zůstává číslem proto,
    // že do katalogu může správce přidat další typ kontaktu, ne proto, že by
    // se čtení rozbilo.
    'Member::type' => 'enum_types (type_id 1)',
    'Device::type' => 'enum_types (type_id 2)',
    'Contact::type' => 'enum_types (type_id 4), rozšiřitelný katalog',
    'Ticket::type' => 'enum_types (type_id 17)',
    'AccountAttribute::type' => 'enum_types (type_id 5)',
    // V datech je nula, kterou výčet staré verze nezná: cast by shodil
    // čtení těch řádků.
    'Iface::type' => '14 rozhraní s nulou',
    'Iface::wireless_mode' => 'jedno rozhraní s nulou',
    'Iface::wireless_antenna' => '44 rozhraní s nulou',
    'Iface::port_mode' => 'dvě rozhraní s nulou',
    'Link::wireless_norm' => '21 spojů s nulou',
    'Link::wireless_polarization' => '47 spojů s nulou',
    'Ticket::priority' => 'jeden tiket s nulou',
    // Význam sloupce závisí na jiném sloupci, takže jeden výčet na něj nestačí.
    'SmsMessage::state' => 'u přijaté SMS přečteno, u odeslané výsledek',
    // Dvě konstanty staré verze si berou totéž číslo (`BIG_DEBTOR_MESSAGE`
    // a `VERIFY_CONTACT_MESSAGE` jsou 20) a v datech jsou pod ním dvě zprávy.
    'Message::type' => 'dvě konstanty na hodnotě 20',
    // Modul autobackup se ruší (kapitola 8.2), sloupce zůstávají jako
    // historie; výčet pro zrušenou funkci by byl na nic.
    'Device::autobackup_state' => 'modul autobackup se ruší',
    'Device::autobackup_type' => 'modul autobackup se ruší',
]]]);

/**
 * Čísla jsou daná starou verzí — jsou v databázi a čtou je i exporty a
 * šablony staré řady, takže se nesmí přečíslovat. Který případ má které
 * číslo, drží jen tenhle výpis a revize; test pozná, že se sada změnila,
 * ne že si dva případy prohodily jména.
 */
it('numbers every case the way the old version did', function (): void {
    $numbers = [];
    foreach (ModelEnums::classes() as $enum) {
        $values = [];
        foreach (ModelEnums::casesOf($enum) as $case) {
            $values[] = $case instanceof BackedEnum ? $case->value : null;
        }
        $numbers[class_basename($enum)] = $values;
    }

    expect($numbers)->toBe([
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
        'LogAction' => [1, 2, 3],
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
    ]);
});
