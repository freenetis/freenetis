<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Forms;

use App\Http\Forms\Schema\Field;
use App\Http\Forms\Schema\When;
use Tests\TestCase;

/** The bounds the frontend checks mean what Laravel reads them as. */
class RuleDescriptionTest extends TestCase
{
    public function test_the_bounds_of_a_text_count_characters(): void
    {
        $meta = Field::text('name')->rules(['required', 'string', 'between:3,20'])->toMeta('Název', null, 2);

        $this->assertSame([true, 3, 20], [$meta['required'], $meta['min_length'], $meta['max_length']]);
        $this->assertArrayNotHasKey('min', $meta);
    }

    public function test_the_bounds_of_a_text_with_a_numeric_rule_are_a_number(): void
    {
        $meta = Field::text('code')->rules(['nullable', 'numeric', 'min:3'])
            ->rulesWhen(['max:9'], When::field('code')->empty(false))
            ->toMeta('Kód', null, 2);

        $this->assertSame(3, $meta['min']);
        $this->assertArrayNotHasKey('min_length', $meta);
        $this->assertSame([['when' => ['field' => 'code', 'empty' => false], 'max' => 9]], $meta['rules_if']);
    }
}
