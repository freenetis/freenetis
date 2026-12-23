<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Settings\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

/**
 * The cases every listing of `/app/v1` has to pass, whatever it lists.
 *
 * The test of one listing says where it lives, who may read it and how to
 * fill it; the cases here ask the same questions of each of them.
 */
trait ListingCases
{
    use AssertsTable;

    /** The address of a listing that holds this many rows. */
    abstract protected function listingWith(int $rows): string;

    /** A reader who may read the listing and nothing more. */
    abstract protected function listingReader(): User;

    /** How many queries one answer may cost, however many rows it carries. */
    abstract protected function queryCeiling(): int;

    /** @return list<int> the sizes of a page the listing offers */
    protected function pageSizes(): array
    {
        return [25, 50, 100];
    }

    /** The one it begins with. */
    protected function pageSize(): int
    {
        return $this->pageSizes()[0];
    }

    public function test_a_guest_is_asked_to_sign_in(): void
    {
        $this->getJson($this->listingWith(1))->assertUnauthorized();
    }

    public function test_it_answers_400_for_a_sort_it_does_not_declare(): void
    {
        $this->read($this->listingWith(1), 'sort=password')->assertStatus(400);
    }

    public function test_it_answers_400_for_a_filter_it_does_not_declare(): void
    {
        $this->read($this->listingWith(1), 'filter[password][contains][0]=x')->assertStatus(400);
    }

    public function test_it_answers_400_for_a_column_it_does_not_declare(): void
    {
        $this->read($this->listingWith(1), 'columns=id,password')->assertStatus(400);
    }

    public function test_it_answers_400_for_a_page_size_it_does_not_offer(): void
    {
        $uri = $this->listingWith(1);

        $this->read($uri, 'per_page=2')->assertStatus(400);
        $this->read($uri, 'per_page=5000')->assertStatus(400);
        $this->read($uri, 'per_page=many')->assertStatus(400);
    }

    public function test_it_takes_every_page_size_and_column_it_offers(): void
    {
        $uri = $this->listingWith(1);
        $meta = $this->read($uri)->assertJsonPath('meta.per_page', $this->pageSize())->json('meta');
        $this->assertIsArray($meta);
        $this->assertSame($this->pageSizes(), $meta['per_page_options']);

        foreach ($this->pageSizes() as $size) {
            $this->read($uri, 'per_page='.$size)->assertOk()->assertJsonPath('meta.per_page', $size);
        }

        $this->read($uri, 'columns='.implode(',', $this->names($meta['columns'])))->assertOk();
    }

    public function test_the_description_is_complete_in_both_languages(): void
    {
        $uri = $this->listingWith(2);

        foreach (['cs', 'en'] as $language) {
            $this->assertTableAnswer($this->read($uri, 'lang='.$language));
        }
    }

    /** No action is declared until the address it leads to exists in this backend. */
    public function test_every_row_says_which_actions_hold_for_it(): void
    {
        $answer = $this->read($this->listingWith(2))->assertJsonCount(2, 'data');

        $answer->assertJsonPath('data.0.actions', [])
            ->assertJsonPath('data.1.actions', [])
            ->assertJsonPath('meta.actions', [])
            ->assertJsonMissingPath('meta.abilities')
            ->assertJsonMissingPath('meta.fields');
    }

    public function test_it_pages_the_rows_and_says_how_many_there_are(): void
    {
        $size = $this->pageSize();
        $uri = $this->listingWith($size + 2);

        $this->read($uri)->assertJsonCount($size, 'data')
            ->assertJsonPath('meta.total', $size + 2)
            ->assertJsonPath('meta.last_page', 2);

        $second = $this->read($uri, 'page=2')->assertJsonCount(2, 'data')->assertJsonPath('meta.current_page', 2);

        $this->assertNull($second->json('links.next'));
        $this->assertIsString($second->json('links.prev'));
    }

    /** A relation reached for per row would show here as a count that grows with the rows. */
    public function test_the_number_of_queries_does_not_grow_with_the_rows(): void
    {
        $small = $this->listingWith(2);
        $large = $this->listingWith(12);

        // What the application reads once and keeps (settings, the permission cache) is paid before counting.
        $this->read($small)->assertOk();

        $few = $this->queriesOf($small);
        $many = $this->queriesOf($large);

        $this->assertSame($few, $many, "Two rows cost {$few} queries and twelve cost {$many}.");
        $this->assertLessThanOrEqual($this->queryCeiling(), $many, "The listing asked {$many} queries.");
    }

    /** @return TestResponse<JsonResponse> */
    protected function read(string $uri, string $query = '', ?User $reader = null): TestResponse
    {
        // A browser sends what is not ASCII encoded, and a raw byte would not survive the parsing of the address.
        $query = (string) preg_replace_callback(
            '/[^\x00-\x7F]+/',
            static fn (array $match): string => rawurlencode($match[0]),
            $query,
        );

        return $this->actingAs($reader ?? $this->listingReader())->getJson($uri.($query === '' ? '' : '?'.$query));
    }

    /**
     * The values one key has down the rows of an answer.
     *
     * @param  TestResponse<JsonResponse>  $answer
     * @return list<mixed>
     */
    protected function column(TestResponse $answer, string $key): array
    {
        $answer->assertOk();
        $values = [];

        foreach ((array) $answer->json('data') as $row) {
            $values[] = is_array($row) ? ($row[$key] ?? null) : null;
        }

        return $values;
    }

    /**
     * @param  mixed  $described  a list of columns, filters or actions from `meta`
     * @return list<string>
     */
    protected function names(mixed $described): array
    {
        $names = [];

        foreach (is_array($described) ? $described : [] as $one) {
            $names[] = is_array($one) && is_string($one['name'] ?? null) ? $one['name'] : '';
        }

        return $names;
    }

    /**
     * One column or filter of `meta` by its name.
     *
     * @param  TestResponse<JsonResponse>  $answer
     * @return array<mixed>
     */
    protected function described(TestResponse $answer, string $list, string $name): array
    {
        foreach ((array) $answer->json('meta.'.$list) as $one) {
            if (is_array($one) && ($one['name'] ?? null) === $name) {
                return $one;
            }
        }

        $this->fail("`meta.{$list}` does not describe `{$name}`.");
    }

    protected function enable(Module ...$modules): void
    {
        foreach ($modules as $module) {
            app(Settings::class)->set($module->setting(), true);
        }
    }

    protected function disable(Module ...$modules): void
    {
        foreach ($modules as $module) {
            app(Settings::class)->set($module->setting(), false);
        }
    }

    private function queriesOf(string $uri): int
    {
        $reader = $this->listingReader();
        $queries = 0;
        DB::listen(static function () use (&$queries): void {
            $queries++;
        });

        $before = $queries;
        $this->actingAs($reader)->getJson($uri)->assertOk();

        return $queries - $before;
    }
}
