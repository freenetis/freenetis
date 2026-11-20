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
 * Integration test of deletion of devices of former members after delay
 * (#1307).
 *
 * @author Michal Kliment
 * @since 1.2
 */
class Member_ModelTest extends AbstractModelItCase
{

	/** Base of IDs of fixtures (not used by test data) */
	const ID = 900000;

	/** Current day of tests */
	const TODAY = '2026-11-20';

	/**
	 * @var mixed Original value of delay setting
	 */
	private $original_delay;

	protected function setUp(): void
	{
		parent::setUp();
		$this->original_delay = Settings::get('former_member_auto_device_remove_delay');
	}

	protected function tearDown(): void
	{
		Settings::set('former_member_auto_device_remove_delay', $this->original_delay);
		parent::tearDown();
	}

	/**
	 * Creates member with given type and leaving date.
	 *
	 * @param integer $n Number of fixture
	 * @param integer $type Member type
	 * @param string $leaving_date
	 * @param boolean $device Create device of member
	 * @param boolean $ip Create IP address of member
	 * @param boolean $subnet Create owned subnet of member
	 * @return integer Member ID
	 */
	private static function create_member($n, $type, $leaving_date,
			$device = FALSE, $ip = FALSE, $subnet = FALSE)
	{
		$id = self::ID + $n;

		self::$connection->query("
			INSERT INTO members (id, registration, name, address_point_id,
				type, entrance_date, leaving_date)
			VALUES (?, 0, ?, 1, ?, '2020-01-01', ?)
		", $id, 'Test member ' . $n, $type, $leaving_date);

		self::$connection->query("
			INSERT INTO users (id, member_id, password_is_onetime, type,
				application_password, settings)
			VALUES (?, ?, 0, 1, '', '')
		", $id, $id);

		if ($device)
		{
			self::$connection->query("
				INSERT INTO devices (id, user_id, type) VALUES (?, ?, 1)
			", $id, $id);
		}

		if ($ip)
		{
			self::$connection->query("
				INSERT INTO ip_addresses (id, member_id) VALUES (?, ?)
			", $id, $id);
		}

		if ($subnet)
		{
			self::$connection->query("
				INSERT INTO subnets_owners (subnet_id, member_id) VALUES (?, ?)
			", $id, $id);
		}

		return $id;
	}

	/**
	 * Returns IDs of fixture members whose devices should be removed today.
	 *
	 * @return array
	 */
	private static function to_remove()
	{
		$member = new Member_Model();
		$ids = $member->get_former_members_to_remove_devices(strtotime(self::TODAY));

		$ids = array_values(array_filter($ids, function ($id)
		{
			return $id > self::ID;
		}));

		sort($ids);

		return $ids;
	}

	/**
	 * Devices are removed once the delay after leaving date is over, also
	 * for members missed by previous runs, never for members without
	 * devices or members that are not former anymore.
	 */
	public function test_get_former_members_to_remove_devices_with_delay()
	{
		Settings::set('former_member_auto_device_remove_delay', 6);

		$f = Member_Model::TYPE_FORMER;

		// period ended yesterday
		$ended = self::create_member(1, $f, '2026-05-19', TRUE);
		// last day of period is today
		self::create_member(2, $f, '2026-05-20', TRUE);
		// left recently
		self::create_member(3, $f, '2026-11-19', TRUE);
		// missed by previous runs, only IP address left
		$missed_ip = self::create_member(4, $f, '2025-01-01', FALSE, TRUE);
		// missed by previous runs, only owned subnet left
		$missed_subnet = self::create_member(5, $f, '2025-01-01', FALSE, FALSE, TRUE);
		// nothing to remove
		self::create_member(6, $f, '2025-01-01');
		// not former member anymore
		self::create_member(7, Member_Model::TYPE_REGULAR, '2025-01-01', TRUE);
		// former member without leaving date
		self::create_member(8, $f, '0000-00-00', TRUE);

		$this->assertEquals(
				array($ended, $missed_ip, $missed_subnet), self::to_remove()
		);
	}

	/**
	 * Without delay devices are removed the day after leaving date.
	 */
	public function test_get_former_members_to_remove_devices_without_delay()
	{
		Settings::set('former_member_auto_device_remove_delay', 0);

		$f = Member_Model::TYPE_FORMER;

		$yesterday = self::create_member(1, $f, '2026-11-19', TRUE);
		// leaving date is the last day of membership
		self::create_member(2, $f, self::TODAY, TRUE);

		$this->assertEquals(array($yesterday), self::to_remove());
	}

	/**
	 * Deletion removes devices, IP addresses and subnet owners so the member
	 * is not returned again.
	 */
	public function test_removed_members_are_not_returned_again()
	{
		Settings::set('former_member_auto_device_remove_delay', 6);

		$id = self::create_member(1, Member_Model::TYPE_FORMER, '2025-01-01',
				TRUE, TRUE, TRUE);

		$this->assertEquals(array($id), self::to_remove());

		$member = new Member_Model();
		$member->delete_members_devices(self::to_remove());

		$this->assertEquals(array(), self::to_remove());
	}

	/**
	 * Scheduler order: member with leaving date yesterday becomes former
	 * and without delay his devices are removed in the same run, member
	 * with leaving date today stays regular member with devices.
	 */
	public function test_scheduler_flow_without_delay()
	{
		Settings::set('former_member_auto_device_remove_delay', 0);

		$today = date('Y-m-d');
		$yesterday = date('Y-m-d', strtotime('-1 day'));

		$left = self::create_member(1, Member_Model::TYPE_REGULAR, $yesterday, TRUE);
		$leaving = self::create_member(2, Member_Model::TYPE_REGULAR, $today, TRUE);

		$member = new Member_Model();
		$member->add_today_former_members();

		$ids = array_values(array_filter(
				$member->get_former_members_to_remove_devices(time()),
				function ($id)
				{
					return $id > self::ID;
				}
		));

		$this->assertEquals(array($left), $ids);
		$this->assertEquals(Member_Model::TYPE_FORMER, (new Member_Model($left))->type);
		$this->assertEquals(Member_Model::TYPE_REGULAR, (new Member_Model($leaving))->type);
	}

	/**
	 * @return array
	 */
	public static function provider_deadline()
	{
		return array
		(
			array(6, '2026-05-19', '2026-11-19'),
			array(0, '2026-11-19', '2026-11-19'),
			// day is clamped to the end of month
			array(6, '2026-08-31', '2027-02-28'),
			array(1, '2028-01-31', '2028-02-29'),
		);
	}

	/**
	 * @dataProvider provider_deadline
	 */
	public function test_get_device_remove_deadline($delay, $leaving_date, $expected)
	{
		Settings::set('former_member_auto_device_remove_delay', $delay);

		$member = new Member_Model();

		$this->assertEquals(
				$expected, $member->get_device_remove_deadline($leaving_date)
		);
	}

}
