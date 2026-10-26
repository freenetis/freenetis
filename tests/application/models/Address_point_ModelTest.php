<?php

/*
 *  This file is part of open source system FreenetIS
 *  and it is release under GPLv3 licence.
 *
 *  More info about licence can be found:
 *  http://www.gnu.org/licenses/gpl-3.0.html
 *
 *  More info about project can be found:
 *  http://www.freenetis.org/
 */

/**
 * Integration test of address point model.
 *
 * @author Michal Kliment
 * @since 1.2
 */
class Address_point_ModelTest extends AbstractModelItCase
{

	/**
	 * Filter by member used non existing column member_id.
	 *
	 * @covers Address_point_Model::count_all_address_points
	 * @covers Address_point_Model::get_all_address_points
	 */
	public function test_address_points_of_member()
	{
		$country = new Country_Model();
		$country->country_name = 'Testland';
		$country->country_iso = 'TST';
		$country->country_code = '999';
		$country->save_throwable();

		$town = new Town_Model();
		$town->town = 'Test town';
		$town->zip_code = '99999';
		$town->save_throwable();

		$ap_member = $this->add_address_point($country, $town, '1');
		$ap_other = $this->add_address_point($country, $town, '2');

		$member = new Member_Model();
		$member->name = 'Test member';
		$member->address_point_id = $ap_member->id;
		$member->save_throwable();

		$model = new Address_point_Model();

		$this->assertEquals(1, $model->count_all_address_points($member->id));
		$aps = $model->get_all_address_points(0, 10, 'id', 'asc', $member->id);
		$this->assertCount(1, $aps);
		$this->assertEquals($ap_member->id, $aps->current()->id);

		// without member filter both address points are counted
		$this->assertGreaterThanOrEqual(2, $model->count_all_address_points());
		$this->assertNotEquals($ap_member->id, $ap_other->id);
	}

	private function add_address_point($country, $town, $street_number)
	{
		$ap = new Address_point_Model();
		$ap->country_id = $country->id;
		$ap->town_id = $town->id;
		$ap->street_number = $street_number;
		$ap->save_throwable();
		return $ap;
	}

}
