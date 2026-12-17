<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Account;
use App\Models\VariableSymbol;
use Database\Factories\Support\Czech;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VariableSymbol>
 */
class VariableSymbolFactory extends Factory
{
    /** @var class-string<VariableSymbol> */
    protected $model = VariableSymbol::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'variable_symbol' => Czech::faker()->unique()->numerify('2#######'),
        ];
    }
}
