<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\File;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<File>
 */
class FileFactory extends Factory
{
    /** @var class-string<File> */
    protected $model = File::class;

    /** @var list<array{string, string}> name, MIME type */
    private const array FILES = [
        ['smlouva-o-pripojeni.pdf', 'application/pdf'],
        ['prihlaska-clena.pdf', 'application/pdf'],
        ['predavaci-protokol.pdf', 'application/pdf'],
        ['antena-na-strese.jpg', 'image/jpeg'],
        ['rozvadec-pred-opravou.jpg', 'image/jpeg'],
        ['schema-zapojeni.png', 'image/png'],
        ['zapis-ze-schuze.docx', 'application/vnd.openxmlformats-officedocument'],
        ['cenik-prispevku.xlsx', 'application/vnd.ms-excel'],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$name, $mime] = Czech::pick(self::FILES);

        return [
            'name' => $name,
            'mime' => $mime,
            'size' => Czech::faker()->numberBetween(20_000, 4_000_000),
            'hash' => '\x'.bin2hex(random_bytes(20)),
        ];
    }
}
