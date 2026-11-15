<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;

/**
 * `meta.fields` is what a page builds its column menu from, so a field it
 * leaves out is a column nobody can ever show, and one it names that no row
 * carries is a column that would always be empty.
 */
trait AssertsTableFields
{
    /** @param  TestResponse<JsonResponse>  $answer */
    protected function assertFieldsDescribeTheRows(TestResponse $answer): void
    {
        $rows = (array) $answer->json('data');
        $this->assertNotEmpty($rows, 'Výpis nemá řádek, na kterém by se to dalo ověřit.');

        $declared = $this->namesOf((array) $answer->json('meta.fields'));
        $first = null;

        foreach ($rows as $row) {
            $this->assertIsArray($row);
            $carried = array_map(static fn (int|string $key): string => (string) $key, array_keys($row));
            $first ??= $carried;

            $this->assertSame(
                [],
                array_values(array_diff($carried, $declared)),
                'Řádek nese pole, které `meta.fields` nejmenuje.',
            );
        }

        $this->assertSame(
            [],
            array_values(array_diff($declared, $first ?? [])),
            '`meta.fields` jmenuje pole, které řádek nenese.',
        );
    }

    /**
     * @param  array<mixed>  $fields
     * @return list<string>
     */
    private function namesOf(array $fields): array
    {
        return array_values(array_map(
            static fn (mixed $field): string => is_array($field) && is_string($field['name'] ?? null)
                ? $field['name']
                : '',
            $fields,
        ));
    }
}
