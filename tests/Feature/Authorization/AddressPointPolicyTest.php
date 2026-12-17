<?php

declare(strict_types=1);

namespace Tests\Feature\Authorization;

use App\Models\AddressPoint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\UserWithPermissions;
use Tests\TestCase;

class AddressPointPolicyTest extends TestCase
{
    use RefreshDatabase;
    use UserWithPermissions;

    /** The old member page links an address point by the plain right, asked without a record. */
    public function test_an_address_point_is_opened_by_the_plain_right(): void
    {
        $point = AddressPoint::factory()->createOne();

        $this->assertTrue($this->userWith('address_points.address_point.view')->can('view', $point));
        $this->assertFalse($this->userWith('address_points.address_point.view.own')->can('view', $point));
        $this->assertFalse($this->userWith('members.view', 'address_points.town.view')->can('view', $point));
    }
}
