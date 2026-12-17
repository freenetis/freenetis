<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\DeviceActiveLink;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeviceActiveLink>
 */
class DeviceActiveLinkFactory extends Factory
{
    /** @var class-string<DeviceActiveLink> */
    protected $model = DeviceActiveLink::class;

    /** @var list<array{string, string}> name, URL pattern */
    private const array LINKS = [
        ['Webový management', 'http://{ip_address}'],
        ['Webový management (HTTPS)', 'https://{ip_address}'],
        ['SSH', 'ssh://{ip_address}'],
        ['Winbox', 'winbox://{ip_address}'],
        ['Domácí router', 'http://{ip_address}:8080'],
    ];

    /** @return array<string, mixed> */
    public function definition(): array
    {
        [$name, $pattern] = Czech::pick(self::LINKS);

        return [
            'url_pattern' => $pattern,
            'name' => $name,
            'title' => $name,
            'show_in_user_grid' => Czech::faker()->boolean(),
            'show_in_grid' => Czech::faker()->boolean(),
            'as_form' => false,
        ];
    }
}
