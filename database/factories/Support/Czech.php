<?php

declare(strict_types=1);

namespace Database\Factories\Support;

use Faker\Generator;
use Faker\Provider\cs_CZ\Person;
use Illuminate\Support\Str;

/**
 * Czech data for factories and seeders, whatever locale the installation sets.
 */
final class Czech
{
    /** @var list<array{string, string, string}> zip code, town, quarter - unspaced, as the legacy data keeps it */
    public const array TOWNS = [
        ['76321', 'Slavičín', 'Slavičín'],
        ['76321', 'Slavičín', 'Hrádek na Vlárské dráze'],
        ['76321', 'Slavičín', 'Divnice'],
        ['76321', 'Slavičín', 'Nevšová'],
        ['76331', 'Brumov-Bylnice', 'Brumov'],
        ['76331', 'Brumov-Bylnice', 'Bylnice'],
        ['76321', 'Rokytnice', 'Rokytnice'],
        ['76323', 'Slopné', 'Slopné'],
        ['76333', 'Štítná nad Vláří-Popov', 'Štítná nad Vláří'],
        ['68767', 'Pitín', 'Pitín'],
        ['76326', 'Luhačovice', 'Luhačovice'],
        ['76601', 'Valašské Klobouky', 'Valašské Klobouky'],
    ];

    /** @var list<string> */
    public const array STREETS = [
        'Osvobození', 'Nádražní', 'Školní', 'Luhačovská', 'Mladotická', 'K Hájenkám',
        'Okružní', 'Komenského', 'Zahradní', 'Dlouhá', 'Obchodní', 'Družstevní',
        'Javorová', 'Na Vyhlídce', 'Mírová', 'Sportovní', 'Lipová', 'Pod Kaštany',
        'Hasičská', 'Ševcovská', 'Nad Cihelnou', 'Horní náměstí', 'Tržní', 'Polní',
    ];

    /** @var list<string> */
    public const array COMPANIES = [
        'Truhlářství Hlavica s.r.o.', 'Pekárna U Vláry s.r.o.', 'Autoservis Kovář', 'Penzion Na Mlýně',
        'Zemědělské družstvo Javorník', 'Elektro Šustek s.r.o.', 'Kadeřnictví Jana', 'Obec Rokytnice',
        'Základní škola Vlára', 'Lékárna U Zlatého lva', 'Stavebniny Machala s.r.o.', 'TJ Sokol Nevšová',
    ];

    /** @var list<string> places a network node is named after */
    public const array SITES = [
        'Agrol', 'Sokolovna', 'Hasičárna', 'Úřad', 'Škola', 'Kotelna', 'Vodojem', 'Kulturní dům', 'Hřbitov', 'Sloup',
    ];

    /** @var array<string, int> how many times a login was handed out in this process */
    private static array $logins = [];

    public static function faker(): Generator
    {
        return fake('cs_CZ');
    }

    /** @return array{name: string, surname: string} */
    public static function person(): array
    {
        $faker = self::faker();

        return $faker->boolean(55)
            ? ['name' => $faker->firstNameMale(), 'surname' => self::surname()]
            : ['name' => $faker->firstNameFemale(), 'surname' => self::surname(female: true)];
    }

    /** Czech surnames differ by gender, which only the Czech provider knows; the generator's `lastName()` takes no gender. */
    public static function surname(bool $female = false): string
    {
        $surname = $female ? Person::lastNameFemale() : Person::lastNameMale();

        return is_string($surname) ? $surname : 'Novák';
    }

    public static function fullName(): string
    {
        $person = self::person();

        return $person['name'].' '.$person['surname'];
    }

    /** The surname and the initial, numbered once the same login was handed out before. */
    public static function login(string $name, string $surname): string
    {
        $login = Str::lower(Str::ascii($surname.Str::substr($name, 0, 1)));
        $login = Str::limit((string) preg_replace('/[^a-z0-9]/', '', $login), 40, '');

        $taken = self::$logins[$login] ?? 0;
        self::$logins[$login] = $taken + 1;

        return $taken === 0 ? $login : $login.($taken + 1);
    }

    public static function email(?string $name = null, ?string $surname = null): string
    {
        $person = self::person();
        $local = Str::lower(Str::ascii(($name ?? $person['name']).'.'.($surname ?? $person['surname'])));

        return preg_replace('/[^a-z0-9.]/', '', $local).'@'.self::faker()->safeEmailDomain();
    }

    /** Nine digits of a Czech mobile number, the form the legacy data keeps. */
    public static function phone(): string
    {
        $prefix = self::pick(['601', '602', '603', '604', '605', '608', '720', '721', '723', '724', '731', '732', '737', '739', '773', '774', '776', '777']);

        return $prefix.self::faker()->numerify('######');
    }

    /** @return array{string, string, string} zip code, town, quarter */
    public static function town(): array
    {
        return self::pick(self::TOWNS);
    }

    public static function street(): string
    {
        return self::pick(self::STREETS);
    }

    public static function houseNumber(): string
    {
        return (string) self::faker()->numberBetween(1, 890);
    }

    public static function company(): string
    {
        return self::pick(self::COMPANIES);
    }

    /** A node of the network, such as "Slavičín Sokolovna". */
    public static function site(): string
    {
        return self::town()[2].' '.self::pick(self::SITES);
    }

    /** An address in 10.64.0.0/10, clear of the low 10.x addresses tests write by hand. */
    public static function ip(): string
    {
        $number = self::faker()->unique()->numberBetween(0, 4_000_000);

        return sprintf('10.%d.%d.%d', 64 + intdiv($number, 65_536) % 64, intdiv($number, 256) % 256, $number % 256);
    }

    /** A /24 network in 172.16.0.0/12. */
    public static function network(): string
    {
        $number = self::faker()->unique()->numberBetween(0, 4_095);

        return sprintf('172.%d.%d.0/24', 16 + intdiv($number, 256), $number % 256);
    }

    /** A unicast address under a prefix of MikroTik, Ubiquiti or TP-Link; a random first byte is multicast half the time. */
    public static function mac(): string
    {
        $prefix = self::pick(['4c:5e:0c', '64:d1:54', 'b8:69:f4', '24:a4:3c', 'fc:ec:da', '78:8a:20', '50:c7:bf', 'ec:08:6b']);

        return $prefix.Str::lower(self::faker()->regexify('(:[0-9a-f]{2}){3}'));
    }

    /**
     * @template T
     *
     * @param  list<T>  $values
     * @return T
     */
    public static function pick(array $values): mixed
    {
        return $values[array_rand($values)];
    }
}
