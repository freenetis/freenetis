<?php

declare(strict_types=1);

namespace Tests\Feature\Http\Controllers\Tables;

use App\Http\Tables\Schema\Table;
use App\Http\Tables\Tables;
use App\Models\Member;
use App\Models\TableColumnChoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Symfony\Component\Finder\Finder;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

/**
 * `PUT /app/v1/table-columns/{table}`: the columns a user added to or hid from a listing, sent back in its `meta`.
 */
class TableColumnChoiceControllerTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    public function test_a_guest_is_asked_to_sign_in(): void
    {
        $this->putJson('/app/v1/table-columns/members', ['shown' => [], 'hidden' => []])->assertUnauthorized();
    }

    public function test_the_listing_sends_back_what_the_reader_chose(): void
    {
        $reader = $this->userWith('members.view');

        $this->listing($reader)->assertJsonPath('meta.chosen_columns', null);
        $this->choose($reader, ['town'], ['quarter'])->assertNoContent();

        $this->listing($reader)->assertJsonPath('meta.chosen_columns', ['shown' => ['town'], 'hidden' => ['quarter']]);
        $this->listing($this->userWith('members.view'))->assertJsonPath('meta.chosen_columns', null);
    }

    public function test_a_new_choice_replaces_the_old_and_an_empty_one_forgets_it(): void
    {
        $reader = $this->userWith('members.view');

        $this->choose($reader, ['town'], [])->assertNoContent();
        $this->choose($reader, [], ['town'])->assertNoContent();
        $this->listing($reader)->assertJsonPath('meta.chosen_columns', ['shown' => [], 'hidden' => ['town']]);

        $this->choose($reader, [], [])->assertNoContent();
        $this->assertSame(0, TableColumnChoice::query()->count());
        $this->listing($reader)->assertJsonPath('meta.chosen_columns', null);
    }

    public function test_a_column_the_listing_does_not_declare_to_the_reader_is_left_out(): void
    {
        $reader = $this->userWith('members.view');

        $this->choose($reader, ['entrance_date', 'town', 'gone'], ['comment'])->assertNoContent();

        $this->listing($reader)->assertJsonPath('meta.chosen_columns', ['shown' => ['town'], 'hidden' => []]);
        $this->listing($this->grant($reader, 'members.entrance_date.view'))
            ->assertJsonPath('meta.chosen_columns', ['shown' => ['entrance_date', 'town'], 'hidden' => []]);
    }

    public function test_a_column_always_shown_is_left_out_of_a_choice(): void
    {
        $reader = $this->userWith('members.view');

        $this->choose($reader, [], ['id', 'name', 'town'])->assertNoContent();

        $this->listing($reader)->assertJsonPath('meta.chosen_columns', ['shown' => [], 'hidden' => ['town']]);
    }

    public function test_nothing_left_of_a_choice_is_no_choice(): void
    {
        $reader = $this->userWith('members.view');

        $this->choose($reader, ['comment'], [])->assertNoContent();

        $this->listing($reader)->assertJsonPath('meta.chosen_columns', null);
    }

    public function test_it_keeps_a_choice_only_for_a_listing_that_exists(): void
    {
        $this->choose($this->userWith(), ['town'], [], 'passwords')->assertNotFound();
        $this->choose($this->userWith(), ['town'], [], 'membersXtickets')->assertNotFound();
        $this->choose($this->userWith(), ['town'], [], 'members.ticketsX')->assertNotFound();
    }

    public function test_it_refuses_a_column_both_shown_and_hidden_and_a_name_that_is_not_one(): void
    {
        $reader = $this->userWith();

        $this->choose($reader, ['town'], ['town'])->assertUnprocessable()->assertJsonValidationErrors('hidden.0');
        $this->choose($reader, ['town', 'town'], [])->assertUnprocessable()->assertJsonValidationErrors('shown.0');
        $this->choose($reader, ['Town; drop'], [])->assertUnprocessable()->assertJsonValidationErrors('shown.0');
        $this->choose($reader, [], [str_repeat('a', 65)])->assertUnprocessable()->assertJsonValidationErrors('hidden.0');
        $this->actingAs($reader)->putJson('/app/v1/table-columns/members', ['shown' => 'town'])
            ->assertUnprocessable()->assertJsonValidationErrors(['shown', 'hidden']);
    }

    public function test_every_listing_of_the_application_is_known(): void
    {
        $tables = [];

        foreach (Finder::create()->files()->in(app_path('Http/Tables'))->name('*Table.php') as $file) {
            $class = 'App\\Http\\Tables\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

            if (is_subclass_of($class, Table::class)) {
                $tables[] = $class;
            }
        }

        $this->assertEqualsCanonicalizing($tables, Tables::ALL);
        $this->assertSame(array_unique(Tables::keys()), Tables::keys());
    }

    /**
     * @param  list<string>  $shown
     * @param  list<string>  $hidden
     * @return TestResponse<JsonResponse>
     */
    private function choose(User $user, array $shown, array $hidden, string $table = 'members'): TestResponse
    {
        return $this->actingAs($user)->putJson('/app/v1/table-columns/'.$table, ['shown' => $shown, 'hidden' => $hidden]);
    }

    /** @return TestResponse<JsonResponse> */
    private function listing(User $reader): TestResponse
    {
        if (! Member::query()->exists()) {
            Member::factory()->createOne();
        }

        return $this->actingAs($reader)->getJson('/app/v1/members')->assertOk();
    }
}
