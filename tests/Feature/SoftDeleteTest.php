<?php

declare(strict_types=1);

use App\Models\Device;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\BaselineBrief;

/**
 * Stará verze maže natvrdo a smazaný řádek nikam neukládá — `logs` u smazání
 * zaznamená jen to, že nastalo. Rodiče, jejichž smazání kaskáduje dál, proto
 * mažou měkce.
 */
dataset('soft deleted models', fn (): array => array_map(
    static fn (string $name): array => ['App\\Models\\'.Str::studly(Str::singular($name))],
    BaselineBrief::softDeletedTables(),
));

it('keeps the row when a record is deleted', function (string $class): void {
    /** @var class-string<Model> $class */
    $model = Factory::factoryForModel($class)->createOne();
    $table = $model->getTable();
    $key = $model->getKey();

    $model->delete();

    expect($class::find($key))->toBeNull()
        ->and(DB::table($table)->where('id', $key)->exists())->toBeTrue();
})->with('soft deleted models');

it('brings a deleted record back', function (): void {
    $device = Device::factory()->createOne();
    $device->delete();

    $deleted = Device::withTrashed()->where('id', $device->getKey())->firstOrFail();
    $deleted->restore();

    expect(Device::find($device->getKey()))->not->toBeNull();
});

it('uses the trait on every table the brief marks', function (string $class): void {
    expect(in_array(SoftDeletes::class, class_uses_recursive($class), true))->toBeTrue();
})->with('soft deleted models');

it('keeps a deleted login reserved', function (): void {
    $login = 'jan.novak';

    // `login` je nullable, takže ho továrna sama nevyplňuje.
    User::factory()->createOne(['login' => $login])->delete();

    expect(fn () => User::factory()->createOne(['login' => $login]))
        ->toThrow(UniqueConstraintViolationException::class);
});
