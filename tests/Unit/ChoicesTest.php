<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Legacy\Preflight\Finding;
use App\Legacy\Preflight\Severity;
use App\Legacy\Schema\TargetColumn;
use App\Legacy\Wizard\Choices;
use Tests\TestCase;

/**
 * The wizard offers only what the conversion can do and the target column
 * takes.
 *
 * A finding on a composite key names several columns (`a,b`), which match
 * no single target column; that used to bypass the nullability check and
 * offer to empty a required column.
 */
class ChoicesTest extends TestCase
{
    public function test_a_composite_key_is_not_offered_emptying_a_required_column(): void
    {
        $choices = Choices::for($this->finding('a,b'), [
            $this->column('a', nullable: true),
            $this->column('b', nullable: false),
        ]);

        $this->assertArrayNotHasKey('set-null', $choices);
        $this->assertArrayHasKey('delete-rows', $choices);
    }

    public function test_a_composite_key_whose_columns_may_all_be_empty_is(): void
    {
        $choices = Choices::for($this->finding('a,b'), [
            $this->column('a', nullable: true),
            $this->column('b', nullable: true),
        ]);

        $this->assertArrayHasKey('set-null', $choices);
    }

    public function test_a_column_the_target_does_not_know_is_not_offered_emptying_either(): void
    {
        $this->assertArrayNotHasKey('set-null', Choices::for($this->finding('a'), [null]));
    }

    private function finding(string $column): Finding
    {
        return new Finding('reference.orphan', Severity::Blocker, 'osiřelá vazba', 'probe', $column, 1);
    }

    private function column(string $name, bool $nullable): TargetColumn
    {
        return new TargetColumn($name, 'int8', 'bigint', $nullable, false);
    }
}
