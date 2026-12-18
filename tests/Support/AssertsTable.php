<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Checks what every listing answer has to keep, whatever it lists.
 *
 * The frontend draws a listing from `meta` alone, so a label that is still
 * a translation key, a default order by a column nobody declared or an
 * action leading to an address the backend does not serve is a broken page
 * no test of one listing would think to look for.
 */
trait AssertsTable
{
    /** @param  TestResponse<JsonResponse>  $answer */
    protected function assertTableAnswer(TestResponse $answer): void
    {
        $answer->assertOk()->assertJsonStructure([
            'data',
            'links' => ['first', 'last', 'prev', 'next'],
            'meta' => [
                'current_page', 'last_page', 'per_page', 'total',
                'key', 'per_page_options', 'default_sort', 'columns', 'filters', 'actions', 'summary', 'mobile', 'chosen_columns',
            ],
        ]);

        $meta = self::record($answer->json('meta'));
        $columns = self::records($meta['columns'] ?? null);

        $this->assertLabelled($columns, 'column');
        $this->assertLabelled(self::records($meta['filters'] ?? null), 'filter');
        $this->assertLabelled(self::records($meta['actions'] ?? null), 'action');
        $this->assertLabelled(self::records($meta['summary'] ?? null), 'summary value');
        $this->assertDefaultSortIsDeclared($meta, $columns);
        $this->assertMobileCardIsDeclared($meta, $columns);
        $this->assertPageSizeIsOffered($meta);

        $actions = self::records($meta['actions'] ?? null);

        foreach ($actions as $action) {
            $this->assertActionLeadsSomewhere($action);
        }

        $this->assertRowsListDescribedActions(self::records($answer->json('data')), $actions);
    }

    /**
     * An action's address exists in this backend, so the frontend is never
     * handed a button that answers 404.
     *
     * @param  array<string, mixed>  $action
     */
    protected function assertActionLeadsSomewhere(array $action): void
    {
        $name = self::text($action['name'] ?? null);
        $kind = self::text($action['kind'] ?? null);

        if ($kind === 'navigate') {
            $resource = self::text(self::record($action['to'] ?? null)['resource'] ?? null);

            Assert::assertTrue(
                $this->routeExists('GET', $resource) || $this->routeExists('GET', $resource.'/1'),
                "Action `{$name}` goes to `{$resource}`, which has neither a listing nor a record route.",
            );

            return;
        }

        Assert::assertContains($kind, ['form', 'request', 'download'], "Action `{$name}` has an unknown kind.");

        $method = $kind === 'request' ? self::text($action['method'] ?? null) : 'GET';
        $uri = self::text($action['uri'] ?? null);
        $path = (string) preg_replace('/\{[^}]+\}/', '1', explode('?', $uri, 2)[0]);

        Assert::assertTrue($this->routeExists($method, $path), "Action `{$name}` leads to `{$method} {$uri}`, which no route serves.");
    }

    private function routeExists(string $method, string $path): bool
    {
        if ($method === '' || $path === '') {
            return false;
        }

        try {
            Route::getRoutes()->match(Request::create('/app/v1/'.ltrim($path, '/'), $method));
        } catch (HttpExceptionInterface) {
            return false;
        }

        return true;
    }

    /** @param  list<array<string, mixed>>  $described */
    private function assertLabelled(array $described, string $what): void
    {
        foreach ($described as $one) {
            $name = self::text($one['name'] ?? null);
            $label = self::text($one['label'] ?? null);

            Assert::assertNotSame('', $name, "A {$what} has no name.");
            Assert::assertNotSame('', trim($label), "The {$what} `{$name}` has no label.");
            Assert::assertDoesNotMatchRegularExpression(
                '/^[a-z0-9_]+(\.[a-z0-9_]+)+$/',
                $label,
                "The {$what} `{$name}` is labelled with its translation key.",
            );

            foreach (self::records($one['options'] ?? null) as $option) {
                Assert::assertArrayHasKey('value', $option, "An option of the {$what} `{$name}` has no value.");
                Assert::assertNotSame('', trim(self::text($option['label'] ?? null)), "An option of the {$what} `{$name}` has no label.");
            }
        }
    }

    /**
     * @param  array<string, mixed>  $meta
     * @param  list<array<string, mixed>>  $columns
     */
    private function assertDefaultSortIsDeclared(array $meta, array $columns): void
    {
        $declared = array_map(static fn (array $column): string => self::text($column['name'] ?? null), $columns);

        $sorts = is_array($meta['default_sort'] ?? null) ? $meta['default_sort'] : [];
        Assert::assertNotSame([], $sorts, 'The listing has no default order.');

        foreach ($sorts as $sort) {
            Assert::assertContains(
                ltrim(self::text($sort), '-'),
                $declared,
                'The default order names a column the listing does not declare.',
            );
        }
    }

    /**
     * @param  array<string, mixed>  $meta
     * @param  list<array<string, mixed>>  $columns
     */
    private function assertMobileCardIsDeclared(array $meta, array $columns): void
    {
        $mobile = self::record($meta['mobile'] ?? null);
        $declared = array_map(static fn (array $column): string => self::text($column['name'] ?? null), $columns);

        $used = [
            $mobile['title'] ?? null,
            $mobile['identifier'] ?? null,
            ...(is_array($mobile['badges'] ?? null) ? $mobile['badges'] : []),
            ...(is_array($mobile['lines'] ?? null) ? $mobile['lines'] : []),
        ];

        $hidden = array_map(
            static fn (array $column): string => self::text($column['name'] ?? null),
            array_filter($columns, static fn (array $column): bool => ($column['visible'] ?? null) === false),
        );

        foreach (array_filter($used, static fn (mixed $name): bool => $name !== null) as $name) {
            Assert::assertContains($name, $declared, 'The mobile card names a column the listing does not declare.');
            // What a card shows by default is shown on a wide screen by default too.
            Assert::assertNotContains($name, $hidden, 'The mobile card names a column hidden by default.');
        }

        $hideable = array_map(
            static fn (array $column): string => self::text($column['name'] ?? null),
            array_filter($columns, static fn (array $column): bool => ($column['hideable'] ?? null) === true),
        );

        foreach (array_filter([$mobile['title'] ?? null, $mobile['identifier'] ?? null], static fn (mixed $name): bool => $name !== null) as $name) {
            // A card is called by what is always shown.
            Assert::assertNotContains($name, $hideable, 'The mobile card is called by a column the reader may hide.');
        }
    }

    /** @param  array<string, mixed>  $meta */
    private function assertPageSizeIsOffered(array $meta): void
    {
        Assert::assertContains(
            $meta['per_page'] ?? null,
            is_array($meta['per_page_options'] ?? null) ? $meta['per_page_options'] : [],
            'The page size is not one of the sizes the listing offers.',
        );
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<array<string, mixed>>  $actions
     */
    private function assertRowsListDescribedActions(array $rows, array $actions): void
    {
        $described = array_map(static fn (array $action): string => self::text($action['name'] ?? null), $actions);

        foreach ($rows as $row) {
            Assert::assertArrayHasKey('actions', $row, 'A row does not say which actions hold for it.');
            Assert::assertIsArray($row['actions']);

            foreach ($row['actions'] as $name) {
                Assert::assertContains($name, $described, 'A row lists an action `meta.actions` does not describe.');
            }
        }
    }

    /** @return array<string, mixed> */
    private static function record(mixed $value): array
    {
        $record = [];

        foreach (is_array($value) ? $value : [] as $key => $item) {
            $record[(string) $key] = $item;
        }

        return $record;
    }

    /** @return list<array<string, mixed>> */
    private static function records(mixed $value): array
    {
        return array_values(array_map(self::record(...), array_filter(is_array($value) ? $value : [], is_array(...))));
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
