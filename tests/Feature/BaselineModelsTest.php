<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Tests\Support\BaselineBrief;

/**
 * Každá tabulka baseline má model, nebo je to spojovací tabulka, kterou
 * Eloquent obslouží vazbou `belongsToMany` (vztahy přijdou ve fázi 3).
 *
 * Továrna, která neuloží řádek, je k ničemu — proto se tu každá opravdu
 * spustí proti databázi, včetně povinných cizích klíčů, které si dotáhne.
 */
const PIVOT_TABLES = [
    'accounts_bank_accounts',
    'address_points_contacts',
    'address_points_files',
    'clouds_subnets',
    'clouds_users',
    'contacts_countries',
    'device_active_links_map',
    'dns_zones_map',
    'messages_ip_addresses',
    'tickets_files',
    'tickets_users',
    'users_contacts',
];

dataset('baseline models', fn (): array => array_map(
    static fn (string $name): array => ['App\\Models\\'.Str::studly(Str::singular($name))],
    array_values(array_diff(BaselineBrief::tableNames(), PIVOT_TABLES)),
));

it('has a model for every table that is not a pivot', function (string $class): void {
    expect(class_exists($class))->toBeTrue();
})->with('baseline models');

it('persists a record from every factory and reads it back', function (string $class): void {
    /** @var class-string<Model> $class */
    $model = Factory::factoryForModel($class)->createOne();

    expect($model->getKey())->not->toBeNull()
        ->and($model->fresh())->not->toBeNull();
})->with('baseline models');
