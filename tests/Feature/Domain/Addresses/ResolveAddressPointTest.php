<?php

declare(strict_types=1);

namespace Tests\Feature\Domain\Addresses;

use App\Domain\Addresses\Actions\ResolveAddressPoint;
use App\Domain\Addresses\AddressInput;
use App\Domain\Addresses\Coordinates;
use App\Domain\Addresses\FoundTown;
use App\Domain\Addresses\PlaceOffer;
use App\Models\AddressPoint;
use App\Models\Street;
use App\Models\Town;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\MakesAddresses;
use Tests\TestCase;

/** An address stands for a point we have wherever one fits; a point others share is never changed under them. */
class ResolveAddressPointTest extends TestCase
{
    use MakesAddresses;
    use RefreshDatabase;

    public function test_an_address_left_as_it_was_keeps_its_point_even_among_others_of_the_address(): void
    {
        $this->point(place: new Coordinates(49.1, 17.9));
        $current = $this->point(name: 'Kovárna');
        $this->point(place: new Coordinates(49.2, 17.9));

        $this->assertSame($current->id, $this->resolve($this->asking($current), $current)->id);
        $this->assertDatabaseCount('address_points', 3);
        $this->assertSame('Kovárna', $current->refresh()->name);
    }

    public function test_the_same_address_is_the_point_we_have_the_located_one_first(): void
    {
        $this->point();
        $located = $this->point(place: new Coordinates(49.1, 17.9));

        $this->assertSame($located->id, $this->resolve($this->asking($located))->id);
        $this->assertDatabaseCount('address_points', 2);
    }

    public function test_coordinates_find_the_point_they_are_near_to(): void
    {
        $this->point(place: new Coordinates(49.1, 17.9));
        $near = $this->point(place: new Coordinates(49.2, 17.9));

        $this->assertSame($near->id, $this->resolve($this->asking($near, new Coordinates(49.2000015, 17.9000005)))->id);
    }

    public function test_a_complete_point_without_coordinates_gets_them(): void
    {
        $bare = $this->point(name: 'Kovárna');
        $resolved = $this->resolve($this->asking($bare, new Coordinates(49.088, 17.8735)), $bare);

        $this->assertSame($bare->id, $resolved->id);
        $this->assertSame('49.088, 17.8735', $this->placeOf($bare));
        $this->assertSame('Kovárna', $bare->refresh()->name);
    }

    public function test_an_incomplete_point_is_not_located_for_others(): void
    {
        $bare = $this->point(number: null);
        $resolved = $this->resolve($this->asking($bare, new Coordinates(49.088, 17.8735)), $bare);

        $this->assertNotSame($bare->id, $resolved->id);
        $this->assertNull($this->placeOf($bare));
        $this->assertSame('49.088, 17.8735', $this->placeOf($resolved));
    }

    public function test_other_coordinates_are_another_point_and_the_shared_one_does_not_move(): void
    {
        $shared = $this->point(place: new Coordinates(49.1, 17.9));
        $resolved = $this->resolve($this->asking($shared, new Coordinates(49.3, 17.9)), $shared);

        $this->assertNotSame($shared->id, $resolved->id);
        $this->assertSame('49.1, 17.9', $this->placeOf($shared));
        $this->assertSame($shared->street_id, $resolved->street_id);
    }

    public function test_coordinates_taken_away_stay_on_the_point(): void
    {
        $located = $this->point(place: new Coordinates(49.1, 17.9));

        $this->assertSame($located->id, $this->resolve($this->asking($located), $located)->id);
        $this->assertSame('49.1, 17.9', $this->placeOf($located));
    }

    public function test_an_empty_number_is_the_same_as_none(): void
    {
        $empty = $this->point(number: '');

        $this->assertSame($empty->id, $this->resolve($this->asking($empty))->id);
    }

    public function test_an_archived_point_is_not_offered_again(): void
    {
        $archived = $this->point();
        $archived->delete();

        $this->assertNotSame($archived->id, $this->resolve($this->asking($archived))->id);
    }

    public function test_an_offered_town_and_street_are_created_once(): void
    {
        $country = $this->country();
        $offers = app(PlaceOffer::class);
        $found = new FoundTown('76322', 'Haluzice');
        $asked = new AddressInput($country->id, $offers->town($found), $offers->street('Haluzice', $found), 'č.p. 12', null);

        $first = $this->resolve($asked);
        $second = $this->resolve($asked);

        $this->assertSame($first->id, $second->id);
        $this->assertSame('12', $first->street_number);
        $this->assertSame(['Haluzice', 'Haluzice', '76322'], [$first->town?->town, $first->town?->quarter, $first->town?->zip_code]);
        $this->assertSame('Haluzice', $first->street?->street);
        $this->assertSame([1, 1], [Town::query()->count(), Street::query()->count()]);
    }

    /** A few points of the production data have a street of another town. */
    public function test_a_street_of_another_town_stays_where_it_was(): void
    {
        $odd = AddressPoint::factory()->createOne([
            'country_id' => $this->country()->id,
            'town_id' => $this->town('Slavičín', '76321')->id,
            'street_id' => $this->street($this->town('Zlín', '76001'), 'Broučkova')->id,
            'street_number' => '1',
        ]);

        $this->assertSame($odd->id, $this->resolve($this->asking($odd), $odd)->id);
    }

    /** The data converted from the old version hold numbers written this way. */
    public function test_a_number_written_another_way_is_the_same_address(): void
    {
        $stored = $this->point('č.p. 12', new Coordinates(49.1, 17.9), name: 'Kovárna');

        $this->assertSame($stored->id, $this->resolve($this->asking($stored, new Coordinates(49.1, 17.9)), $stored)->id);
        $this->assertSame($stored->id, $this->resolve(new AddressInput((int) $stored->country_id, (int) $stored->town_id, $stored->street_id, '12', null))->id);
        $this->assertDatabaseCount('address_points', 1);
    }

    public function test_an_archived_point_stays_with_the_record_that_has_it(): void
    {
        $archived = $this->point();
        $archived->delete();

        $this->assertSame($archived->id, $this->resolve($this->asking($archived), $archived)->id);
    }

    public function test_a_bare_town_is_not_taken_for_one_of_its_places(): void
    {
        $mast = $this->point(null, new Coordinates(49.1, 17.9), null, 'Vysílač');
        $named = $this->point(null, null, null, 'Kovárna');
        $resolved = $this->resolve($this->asking($mast));

        $this->assertNotContains($resolved->id, [$mast->id, $named->id]);
        $this->assertSame($resolved->id, $this->resolve($this->asking($mast))->id);
        $this->assertSame($mast->id, $this->resolve($this->asking($mast), $mast)->id);
    }

    public function test_two_addresses_changed_for_one_another_keep_their_points(): void
    {
        $this->point('12', new Coordinates(49.1, 17.9));
        $home = $this->point('12');
        $connection = $this->point('13');

        $this->assertSame($home->id, app(ResolveAddressPoint::class)->handle($this->asking($home), $connection, $home)->id);
    }

    public function test_a_village_with_a_long_name_stands_for_its_street(): void
    {
        $offers = app(PlaceOffer::class);
        $found = new FoundTown('59231', 'Nová Ves u Nového Města na Moravě');

        $this->assertSame($found->town, $this->resolve(new AddressInput($this->country()->id, $offers->town($found), $offers->street($found->town, $found), '12', null))->street?->street);
    }

    public function test_two_people_saving_a_new_place_wait_for_one_another(): void
    {
        $this->resolve($this->asking($this->point()));

        $this->assertSame(1, DB::table('pg_locks')->where('locktype', 'advisory')->whereRaw('pid = pg_backend_pid()')->count());
    }

    private function resolve(AddressInput $address, ?AddressPoint $current = null): AddressPoint
    {
        return app(ResolveAddressPoint::class)->handle($address, $current);
    }

    private function asking(AddressPoint $point, ?Coordinates $place = null): AddressInput
    {
        return new AddressInput((int) $point->country_id, (int) $point->town_id, $point->street_id, $point->street_number, $place);
    }
}
