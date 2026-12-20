<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Forms;

use App\Http\Forms\Schema\When;
use App\Models\Enums\UserKind;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ContractSchema;
use Tests\TestCase;

/** The backend half of the conditions; the frontend's `when.ts` runs the same cases. */
class WhenTest extends TestCase
{
    private const string CASES = __DIR__.'/../../../Contract/when-cases.json';

    /**
     * @param  array<mixed>  $when
     * @param  array<mixed>  $values
     */
    #[DataProvider('cases')]
    public function test_it_reads_a_case_of_the_shared_table_as_the_frontend_does(array $when, array $values, bool $holds): void
    {
        $this->assertSame($holds, When::fromArray($when)->holds($values));
    }

    /** @return array<string, array{array<mixed>, array<mixed>, bool}> */
    public static function cases(): array
    {
        $table = json_decode((string) file_get_contents(self::CASES), true);
        $cases = [];

        foreach (is_array($table) && is_array($table['cases'] ?? null) ? $table['cases'] : [] as $case) {
            if (is_array($case) && is_string($case['name'] ?? null)) {
                $cases[$case['name']] = [(array) $case['when'], (array) $case['values'], (bool) $case['holds']];
            }
        }

        return $cases;
    }

    public function test_the_committed_table_is_the_frontends(): void
    {
        $source = dirname(ContractSchema::appSource()).'/when-cases.json';

        if (! is_file($source)) {
            $this->markTestSkipped('The frontend is not beside this repository; `FREENETIS_FRONTEND` says where it is.');
        }

        $this->assertSame((string) file_get_contents($source), (string) file_get_contents(self::CASES), 'Copy contract/app/when-cases.json of the frontend to tests/Contract/.');
    }

    public function test_an_enum_compares_by_its_value_on_both_sides(): void
    {
        $when = When::field('type')->in([UserKind::MainUser]);

        $this->assertSame(['field' => 'type', 'in' => [UserKind::MainUser->value]], $when->toMeta());
        $this->assertTrue($when->holds(['type' => UserKind::MainUser]));
        $this->assertTrue($when->holds(['type' => (string) UserKind::MainUser->value]));
    }

    public function test_a_null_asked_for_is_the_empty_value_a_field_holding_null_has(): void
    {
        $when = When::field('x')->equals(null);

        $this->assertTrue($when->holds(['x' => null]));
        $this->assertFalse($when->holds(['x' => 'a']));
        $this->assertSame(['field' => 'x', 'equals' => ''], $when->toMeta());
        $this->assertTrue(When::field('x')->in([null, 'a'])->holds(['x' => []]));
    }

    public function test_the_description_reads_back_as_the_same_condition(): void
    {
        $when = When::any(When::all(When::field('kind')->equals(1), When::field('member_id')->empty()), When::field('kind')->notIn([2]));

        $this->assertSame($when->toMeta(), When::fromArray($when->toMeta())->toMeta());
    }

    public function test_a_condition_without_a_field_is_a_mistake_of_the_declaration(): void
    {
        $this->expectException(InvalidArgumentException::class);

        When::fromArray(['equals' => 1]);
    }
}
