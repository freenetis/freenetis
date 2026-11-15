<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AccountAttribute;
use App\Models\ApprovalType;
use App\Models\Country;
use App\Models\EnumType;
use App\Models\EnumTypeName;
use App\Models\Fee;
use App\Models\FileCategory;
use App\Models\Sequence;
use App\Models\SpeedClass;
use App\Models\SpeedGroup;
use App\Models\Street;
use App\Models\Town;
use App\Models\Translation;
use Illuminate\Database\Seeder;

/**
 * Číselníky, na které se všechno ostatní odkazuje.
 *
 * Běží první: typ člena, stát nebo účetní atribut je něco, co správce
 * zavádí jednou a pak se to jen vybírá. Hodnoty se drží těch, které má
 * stará verze, aby se dalo porovnávat.
 */
class CatalogueSeeder extends Seeder
{
    use ContinuesSequences;

    /** Druhy, na které se kód ptá jménem (`Member_Model`, `Contact_Model`). */
    public const array MEMBER_TYPES = [
        1 => 'Žadatel',
        2 => 'Řádný člen',
        3 => 'Čestný člen',
        4 => 'Sympatizující člen',
        15 => 'Bývalý člen',
    ];

    public const array CONTACT_TYPES = [
        20 => 'E-mail',
        21 => 'Telefon',
        22 => 'ICQ',
        23 => 'Jabber',
        24 => 'Skype',
    ];

    public const array TICKET_TYPES = [
        30 => 'Porucha',
        31 => 'Požadavek',
        32 => 'Stížnost',
    ];

    public function run(): void
    {
        $this->enums();
        $this->continueAfter('enum_types');
        $this->places();
        $this->money();

        SpeedClass::factory()->count(3)->create();
        SpeedGroup::factory()->count(2)->create();
        ApprovalType::factory()->count(2)->create();
        FileCategory::factory()->count(3)->create();
        Sequence::factory()->count(2)->create();
    }

    /**
     * Číselníky jsou v jedné tabulce rozdělené podle „jména typu", a jejich
     * hodnoty se nepřekládají souborem, ale řádkem v `translations` — to
     * jsou hodnoty, které správce přidává a žádný jazykový soubor je znát
     * nemůže.
     */
    private function enums(): void
    {
        foreach ([
            'member types' => self::MEMBER_TYPES,
            'contact types' => self::CONTACT_TYPES,
            'ticket types' => self::TICKET_TYPES,
        ] as $name => $values) {
            $group = EnumTypeName::query()->firstOrCreate(['type_name' => $name]);

            foreach ($values as $id => $value) {
                EnumType::query()->firstOrCreate(['id' => $id], [
                    'type_id' => $group->id,
                    'value' => $value,
                    'read_only' => true,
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
        Country::query()->firstOrCreate(['country_iso' => 'CZ'], [
            'country_name' => 'Česko',
            'country_code' => '+420',
        ]);
        Country::query()->firstOrCreate(['country_iso' => 'SK'], [
            'country_name' => 'Slovensko',
            'country_code' => '+421',
        ]);

        foreach ([['763 21', 'Slavičín', 'Hrádek'], ['760 01', 'Zlín', null]] as [$zip, $town, $quarter]) {
            $place = Town::query()->firstOrCreate(['town' => $town, 'zip_code' => $zip], [
                'quarter' => $quarter,
            ]);

            foreach (['Osvobození', 'Nádražní'] as $street) {
                Street::query()->firstOrCreate(['town_id' => $place->id, 'street' => $street]);
            }
        }
    }

    private function money(): void
    {
        foreach ([
            AccountAttribute::CREDIT => 'Kreditní účet člena',
            221000 => 'Provozní účet sdružení',
        ] as $id => $name) {
            AccountAttribute::query()->firstOrCreate(['id' => $id], ['name' => $name]);
        }

        $this->continueAfter('account_attributes');

        Fee::factory()->count(2)->create(['type_id' => EnumType::query()->value('id')]);
    }
}
