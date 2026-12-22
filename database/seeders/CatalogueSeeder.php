<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AccountAttribute;
use App\Models\ApprovalType;
use App\Models\Country;
use App\Models\Enums\ApprovalRule;
use App\Models\Enums\FileCategoryKind;
use App\Models\Enums\SequenceKind;
use App\Models\EnumType;
use App\Models\EnumTypeName;
use App\Models\Fee;
use App\Models\FileCategory;
use App\Models\Operator;
use App\Models\Sequence;
use App\Models\SpeedClass;
use App\Models\SpeedGroup;
use App\Models\Street;
use App\Models\Town;
use App\Models\Translation;
use Database\Factories\Support\Czech;
use Illuminate\Database\Seeder;

/**
 * The enumerations everything else points at, with the ids the legacy installation gives them.
 */
class CatalogueSeeder extends Seeder
{
    use ContinuesSequences;

    public const array MEMBER_TYPES = [
        1 => 'Žadatel',
        2 => 'Řádný člen',
        3 => 'Čestný člen',
        4 => 'Sympatizující člen',
        5 => 'Nečlen',
        6 => 'Řádný člen bez příspěvků',
        15 => 'Bývalý člen',
    ];

    public const array DEVICE_TYPES = [
        7 => 'PC',
        8 => 'klient',
        9 => 'router',
        10 => 'switch',
        17 => 'notebook',
        24 => 'domácí AP',
        26 => 'VoIP',
        66 => 'AP',
    ];

    public const array CONTACT_TYPES = [
        18 => 'ICQ',
        19 => 'Jabber',
        20 => 'E-mail',
        21 => 'Telefon',
        22 => 'Skype',
        23 => 'MSN',
        25 => 'Web',
    ];

    public const array FEE_TYPES = [
        35 => 'členský příspěvek',
        36 => 'vstupní příspěvek',
        37 => 'poplatek za převod',
        38 => 'bankovní poplatek',
        39 => 'penále',
    ];

    /** Ticket types are the administrator's own rows, so their ids only have to stay clear of the fixed ones. */
    public const array TICKET_TYPES = [
        110 => 'Nová přípojka',
        111 => 'Oprava zařízení',
        112 => 'Výměna zařízení',
        114 => 'Problém s připojením',
        123 => 'Stěhování přípojky',
        127 => 'Konfigurace',
    ];

    /** The rows a legacy installation holds; the code of both versions names the ids (`Enum_type_Model::*_TYPE_ID`). */
    public const array ENUM_NAMES = [
        1 => 'Member types',
        2 => 'Device types',
        3 => 'User types',
        4 => 'Contact types',
        5 => 'Account types',
        6 => 'Fees types',
        7 => 'Wireless modes',
        8 => 'Wireless norms',
        9 => 'Antennas',
        10 => 'Polarizations',
        11 => 'Media',
        12 => 'Redirect duration',
        14 => 'Redirect action',
        15 => 'backup platform',
        17 => 'Ticket types',
    ];

    public const int REGULAR_FEE = 35;

    public const int ENTRANCE_FEE = 36;

    /** `Fee_Model::MEMBERSHIP_INTERRUPT` of the legacy app. */
    public const int INTERRUPT_FEE = 1;

    /** @var list<string> the towns whose streets are on record; a village has house numbers only */
    private const array TOWNS_WITH_STREETS = ['Slavičín', 'Brumov'];

    public function run(): void
    {
        $this->enums();
        $this->continueAfter('enum_types');
        $this->places();
        $this->call(OperatorSeeder::class);
        $this->money();
        $this->speeds();
        $this->office();
    }

    /** The values of an enumeration are translated by a row in `translations`, not by a language file. */
    private function enums(): void
    {
        foreach (self::ENUM_NAMES as $id => $name) {
            EnumTypeName::query()->firstOrCreate(['id' => $id], ['type_name' => $name]);
        }

        $this->continueAfter('enum_type_names');

        foreach ([
            1 => self::MEMBER_TYPES,
            2 => self::DEVICE_TYPES,
            4 => self::CONTACT_TYPES,
            6 => self::FEE_TYPES,
            17 => self::TICKET_TYPES,
        ] as $name => $values) {
            $group = EnumTypeName::query()->findOrFail($name);

            foreach ($values as $id => $value) {
                EnumType::query()->firstOrCreate(['id' => $id], [
                    'type_id' => $group->id,
                    'value' => $value,
                    'read_only' => $values !== self::TICKET_TYPES,
                ]);

                Translation::query()->firstOrCreate([
                    'original_term' => $value,
                    'lang' => 'cs',
                ], ['translated_term' => $value]);
            }
        }
    }

    private function places(): void
    {
        foreach ([['CZE', 'Czech Republic', '420'], ['SVK', 'Slovakia', '421']] as [$iso, $name, $code]) {
            Country::query()->firstOrCreate(['country_iso' => $iso], ['country_name' => $name, 'country_code' => $code]);
        }

        foreach (array_slice(Czech::TOWNS, 0, 8) as [$zip, $town, $quarter]) {
            $place = Town::query()->firstOrCreate(['town' => $town, 'quarter' => $quarter], ['zip_code' => $zip]);

            if (! in_array($quarter, self::TOWNS_WITH_STREETS, true)) {
                continue;
            }

            foreach (array_slice(Czech::STREETS, $quarter === 'Slavičín' ? 0 : 6, 6) as $street) {
                Street::query()->firstOrCreate(['town_id' => $place->id, 'street' => $street]);
            }
        }
    }

    private function money(): void
    {
        foreach ([
            211000 => 'Pokladna',
            221000 => 'Bankovní účty',
            AccountAttribute::CREDIT => 'Kreditní účty členů',
            AccountAttribute::OPERATING => 'Provozní účet',
            AccountAttribute::INFRASTRUCTURE => 'Účet infrastruktury',
            684000 => 'Přijaté členské příspěvky',
        ] as $id => $name) {
            AccountAttribute::query()->firstOrCreate(['id' => $id], ['name' => $name]);
        }

        $this->continueAfter('account_attributes');
        $operator = Operator::query()->where('member_id', OperatorSeeder::ASSOCIATION)->firstOrFail()->id;

        foreach ([
            [self::REGULAR_FEE, 'Základní', 350, false, null],
            [self::REGULAR_FEE, 'Poloviční', 175, false, null],
            [self::REGULAR_FEE, 'Přerušení členství', 0, true, self::INTERRUPT_FEE],
            [self::ENTRANCE_FEE, 'Vstupní příspěvek', 1000, false, null],
        ] as [$type, $name, $amount, $readonly, $special]) {
            Fee::query()->firstOrCreate(['operator_id' => $operator, 'type_id' => $type, 'name' => $name], [
                'fee' => $amount,
                'readonly' => $readonly,
                'special_type_id' => $special,
                'from' => '2008-01-01',
                'to' => '2040-12-31',
            ]);
        }
    }

    private function speeds(): void
    {
        foreach ([['MINI (16/8)', 16, 8], ['WIFI M (30/15)', 30, 15], ['OPTIKA S (200/100)', 200, 100]] as [$name, $down, $up]) {
            SpeedClass::query()->firstOrCreate(['name' => $name], [
                'd_ceil' => $down * 1_048_576,
                'd_rate' => (int) ($down * 1_048_576 * 0.3),
                'u_ceil' => $up * 1_048_576,
                'u_rate' => (int) ($up * 1_048_576 * 0.3),
            ]);
        }

        $whole = SpeedGroup::query()->firstOrCreate(['name' => 'Celková'], [
            'd_ceil' => 10_737_418_240,
            'u_ceil' => 10_737_418_240,
        ]);
        SpeedGroup::query()->firstOrCreate(['name' => 'spoj Slavičín Sokolovna'], [
            'speed_group_id' => $whole->id,
            'd_ceil' => 314_572_800,
            'u_ceil' => 314_572_800,
        ]);
    }

    private function office(): void
    {
        foreach ([
            ['Správní rada', 'Hlasování správní rady, rozhoduje nadpoloviční většina.', false],
            ['Podpora', 'Poskytování podpory, stačí hlas jednoho oprávněného.', true],
        ] as [$name, $comment, $oneVote]) {
            ApprovalType::factory()->createOne([
                'name' => $name,
                'comment' => $comment,
                'type' => ApprovalRule::Simple,
                'majority_percent' => 51,
                'min_suggest_amount' => 0,
                'one_vote' => $oneVote,
            ]);
        }

        foreach ([
            ['Smlouvy', FileCategoryKind::Contract],
            ['Skeny smluv', FileCategoryKind::ContractScans],
            ['Fotky zařízení', FileCategoryKind::DevicePhotos],
            ['Přílohy tiketů', FileCategoryKind::TicketAttachments],
        ] as [$name, $kind]) {
            FileCategory::factory()->createOne(['name' => $name, 'type' => $kind]);
        }

        foreach ([
            ['Členové', 'A', SequenceKind::Member],
            ['Klíče', 'K', SequenceKind::Key],
            ['Faktury', 'F', SequenceKind::Invoice],
        ] as [$name, $prefix, $kind]) {
            Sequence::factory()->createOne(['name' => $name, 'prefix' => $prefix, 'type' => $kind, 'num_length' => 3]);
        }
    }
}
