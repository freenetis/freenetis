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

	/** Settings changed by tests */
	private static $settings = array
	(
		'former_member_auto_device_remove',
		'former_member_auto_device_remove_delay',
		'former_member_auto_device_remove_last_date',
	);

	/**
	 * @var array Original values of settings
	 */
	private $original = array();

	protected function setUp(): void
	{
		parent::setUp();

		foreach (self::$settings as $key)
		{
			$this->original[$key] = Settings::get($key);
		}
	}

	protected function tearDown(): void
	{
		// restores cached values, DB is restored by rollback
		foreach ($this->original as $key => $value)
		{
			Settings::set($key, $value);
		}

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
	 * Returns only fixture IDs from given IDs, sorted.
	 *
	 * @param array $ids
	 * @return array
	 */
	private static function fixtures($ids)
	{
		$ids = array_values(array_filter($ids, function ($id)
		{
			return $id > self::ID;
		}));

		sort($ids);

		return $ids;
	}

	/**
	 * Returns IDs of fixture members whose period ended in given interval.
	 *
	 * @param string $since
	 * @param string $until
	 * @return array
	 */
	private static function to_remove($since, $until = self::TODAY)
	{
		$member = new Member_Model();

		return self::fixtures(
				$member->get_former_members_to_remove_devices($since, $until)
		);
	}

	/**
	 * Counts devices of member.
	 *
	 * @param integer $member_id
	 * @return integer
	 */
	private static function count_devices($member_id)
	{
		return (int) self::$connection->query("
			SELECT COUNT(*) AS c FROM devices d
			JOIN users u ON u.id = d.user_id
			WHERE u.member_id = ?
		", $member_id)->current()->c;
	}

	/**
	 * Counts rows of member in given table.
	 *
	 * @param string $table
	 * @param integer $member_id
	 * @return integer
	 */
	private static function count_of_member($table, $member_id)
	{
		return (int) self::$connection->query('
			SELECT COUNT(*) AS c FROM ' . self::$connection->escape_table($table) . '
			WHERE member_id = ?
		', $member_id)->current()->c;
	}

	/**
	 * Only members whose period ended in the interval are returned, never
	 * members that are not former anymore or have no leaving date.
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
		// period ended long ago (handled by earlier runs)
		self::create_member(4, $f, '2025-01-01', TRUE);
		// not former member anymore
		self::create_member(5, Member_Model::TYPE_REGULAR, '2026-05-19', TRUE);
		// former member without leaving date
		self::create_member(6, $f, '0000-00-00', TRUE);

		$this->assertEquals(array($ended), self::to_remove('2026-11-19'));
	}

	/**
	 * Members whose period ended since the last run are caught up.
	 */
	public function test_get_former_members_to_remove_devices_catch_up()
	{
		Settings::set('former_member_auto_device_remove_delay', 6);

		$f = Member_Model::TYPE_FORMER;

		// ended before last run (handled by it)
		self::create_member(1, $f, '2026-05-16', TRUE);
		// ended on day of last run and two days after it
		$a = self::create_member(2, $f, '2026-05-17', TRUE);
		$b = self::create_member(3, $f, '2026-05-18', TRUE);
		$c = self::create_member(4, $f, '2026-05-19', TRUE);
		// last day of period is today
		self::create_member(5, $f, '2026-05-20', TRUE);

		$this->assertEquals(array($a, $b, $c), self::to_remove('2026-11-17'));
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

		$this->assertEquals(array($yesterday), self::to_remove('2026-11-19'));
	}

	/**
	 * Deletion stores day of the run; the first run handles only yesterday,
	 * next runs catch up days since the last run.
	 */
	public function test_remove_devices_of_former_members()
	{
		Settings::set('former_member_auto_device_remove', 1);
		Settings::set('former_member_auto_device_remove_delay', 6);
		Settings::set('former_member_auto_device_remove_last_date', '');

		$f = Member_Model::TYPE_FORMER;

		$old = self::create_member(1, $f, '2025-01-01', TRUE, TRUE, TRUE);
		$yesterday = self::create_member(2, $f, '2026-05-19', TRUE, TRUE, TRUE);
		$later = self::create_member(3, $f, '2026-05-21', TRUE);
		$skipped = self::create_member(4, $f, '2026-05-22', TRUE);

		$member = new Member_Model();

		// first run
		$this->assertEquals(array($yesterday), self::fixtures(
				$member->remove_devices_of_former_members(self::TODAY)
		));
		$this->assertEquals(0, self::count_devices($yesterday));
		$this->assertEquals(0, self::count_of_member('ip_addresses', $yesterday));
		$this->assertEquals(0, self::count_of_member('subnets_owners', $yesterday));
		$this->assertEquals(1, self::count_devices($old));
		$this->assertEquals(self::TODAY, Settings::get('former_member_auto_device_remove_last_date'));

		// second run on the same day does nothing
		$this->assertEquals(array(), self::fixtures(
				$member->remove_devices_of_former_members(self::TODAY)
		));

		// run on 2026-11-21 and 2026-11-22 was skipped
		$this->assertEquals(array($later, $skipped), self::fixtures(
				$member->remove_devices_of_former_members('2026-11-23')
		));
		$this->assertEquals(0, self::count_devices($later));
		$this->assertEquals(0, self::count_devices($skipped));
		$this->assertEquals(1, self::count_devices($old));
	}

	/**
	 * When deletion is disabled nothing is deleted, but day of the run is
	 * stored so enabling deletion later does not delete devices of members
	 * whose period ended meanwhile.
	 */
	public function test_remove_devices_of_former_members_disabled()
	{
		Settings::set('former_member_auto_device_remove', 0);
		Settings::set('former_member_auto_device_remove_delay', 6);
		Settings::set('former_member_auto_device_remove_last_date', '2026-11-01');

		$f = Member_Model::TYPE_FORMER;

		$meanwhile = self::create_member(1, $f, '2026-05-10', TRUE);
		$after = self::create_member(2, $f, '2026-05-20', TRUE);

		$member = new Member_Model();

		$this->assertEquals(array(), self::fixtures(
				$member->remove_devices_of_former_members(self::TODAY)
		));
		$this->assertEquals(self::TODAY, Settings::get('former_member_auto_device_remove_last_date'));

		Settings::set('former_member_auto_device_remove', 1);

		$this->assertEquals(array($after), self::fixtures(
				$member->remove_devices_of_former_members('2026-11-21')
		));
		$this->assertEquals(1, self::count_devices($meanwhile));
	}

	/**
	 * Scheduler order: member with leaving date yesterday becomes former
	 * and without delay his devices are removed in the same run.
	 */
	public function test_scheduler_flow_without_delay()
	{
		Settings::set('former_member_auto_device_remove', 1);
		Settings::set('former_member_auto_device_remove_delay', 0);
		Settings::set('former_member_auto_device_remove_last_date', '');

		$today = date('Y-m-d');
		$yesterday = date('Y-m-d', strtotime('-1 day'));

		$left = self::create_member(1, Member_Model::TYPE_REGULAR, $yesterday, TRUE);
		$leaving = self::create_member(2, Member_Model::TYPE_REGULAR, $today, TRUE);

		$member = new Member_Model();
		$member->add_today_former_members();

		$this->assertEquals(array($left), self::fixtures(
				$member->remove_devices_of_former_members($today)
		));
		$this->assertEquals(Member_Model::TYPE_FORMER, (new Member_Model($left))->type);
		$this->assertEquals(Member_Model::TYPE_REGULAR, (new Member_Model($leaving))->type);
		$this->assertEquals(1, self::count_devices($leaving));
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
