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

use PHPUnit\Framework\TestCase;

// load SNMP drivers (factory defines SNMP_CLASS_PATH and loads abstract driver)
class_exists('Snmp_Factory');
require_once SNMP_CLASS_PATH . 'Mikrotik_Snmp.php';
require_once SNMP_CLASS_PATH . 'Juniper_Snmp.php';

/**
 * Responses of SNMP walks used by fake drivers.
 */
class ARP_Table_Snmp_Fixture
{
	/**
	 * Responses of SNMP walk indexed by root OID
	 *
	 * @var array
	 */
	public static $walks = array
	(
		// ifName
		'iso.3.6.1.2.1.31.1.1.1.1' => array
		(
			'iso.3.6.1.2.1.31.1.1.1.1.1' => 'ether1',
			'iso.3.6.1.2.1.31.1.1.1.1.2' => 'ether2',
		),
		// ipNetToMediaPhysAddress
		'iso.3.6.1.2.1.4.22.1.2' => array
		(
			'iso.3.6.1.2.1.4.22.1.2.1.10.0.0.1'		=> "\x00\x11\x22\x33\x44\x55",
			'iso.3.6.1.2.1.4.22.1.2.2.192.168.1.20'	=> "\xaa\xbb\xcc\xdd\xee\xff",
			// unknown interface
			'iso.3.6.1.2.1.4.22.1.2.9.172.16.0.3'	=> "\x01\x02\x03\x04\x05\x06",
		),
	);

	/**
	 * Returns fixture response of SNMP walk.
	 *
	 * @param string $oid Root OID
	 * @return array
	 */
	public static function walk($oid)
	{
		if (!array_key_exists($oid, self::$walks))
		{
			throw new Exception('Unexpected SNMP walk of ' . $oid);
		}

		return self::$walks[$oid];
	}
}

/**
 * Mikrotik driver without network access.
 */
class Fake_Mikrotik_Snmp extends Mikrotik_Snmp
{
	protected function realWalk($oid)
	{
		return ARP_Table_Snmp_Fixture::walk($oid);
	}
}

/**
 * Juniper driver without network access.
 */
class Fake_Juniper_Snmp extends Juniper_Snmp
{
	protected function realWalk($oid)
	{
		return ARP_Table_Snmp_Fixture::walk($oid);
	}
}

/**
 * Tests for obtaining ARP table and MAC addresses from ARP table
 * of SNMP drivers (see #1282).
 *
 * @author Michal Kliment
 * @since 1.2
 */
class ARP_Table_SnmpTest extends TestCase
{

	/**
	 * Creates fake driver of given class.
	 *
	 * @param string $class
	 * @return Abstract_Snmp
	 */
	private static function create_driver($class)
	{
		$driver = new $class();
		$driver->setDeviceIp('10.0.0.254');

		return $driver;
	}

	public static function drivers_provider()
	{
		return array
		(
			'Mikrotik'	=> array('Fake_Mikrotik_Snmp'),
			'Juniper'	=> array('Fake_Juniper_Snmp'),
		);
	}

	/**
	 * @covers Mikrotik_Snmp::getARPMacAddressOf
	 * @covers Juniper_Snmp::getARPMacAddressOf
	 * @dataProvider drivers_provider
	 */
	public function testGetARPMacAddressOf($class)
	{
		$driver = self::create_driver($class);

		$this->assertSame(
			'00:11:22:33:44:55', $driver->getARPMacAddressOf('10.0.0.1')
		);
		$this->assertSame(
			'aa:bb:cc:dd:ee:ff', $driver->getARPMacAddressOf('192.168.1.20')
		);
	}

	/**
	 * @covers Mikrotik_Snmp::getARPMacAddressOf
	 * @covers Juniper_Snmp::getARPMacAddressOf
	 * @dataProvider drivers_provider
	 */
	public function testGetARPMacAddressOfMissingIp($class)
	{
		$driver = self::create_driver($class);

		$this->expectException(Exception::class);
		$this->expectExceptionMessage('not in ARP table');

		$driver->getARPMacAddressOf('10.0.0.99');
	}

	/**
	 * @covers Mikrotik_Snmp::getARPMacAddressOf
	 * @covers Juniper_Snmp::getARPMacAddressOf
	 * @dataProvider drivers_provider
	 */
	public function testGetARPMacAddressOfInvalidIp($class)
	{
		$driver = self::create_driver($class);

		$this->expectException(InvalidArgumentException::class);

		$driver->getARPMacAddressOf('not an IP');
	}

	/**
	 * @covers Mikrotik_Snmp::getARPTable
	 * @covers Juniper_Snmp::getARPTable
	 * @dataProvider drivers_provider
	 */
	public function testGetARPTableIndexedByIp($class)
	{
		$table = self::create_driver($class)->getARPTable();

		$this->assertArrayHasKey('10.0.0.1', $table);
		$this->assertArrayHasKey('192.168.1.20', $table);

		$item = $table['192.168.1.20'];

		$this->assertSame('192.168.1.20', $item->ip_address);
		$this->assertSame('aa:bb:cc:dd:ee:ff', $item->mac_address);
		$this->assertSame('ether2', $item->iface_name);
	}

	/**
	 * Mikrotik skips ARP records of unknown interfaces.
	 *
	 * @covers Mikrotik_Snmp::getARPTable
	 */
	public function testMikrotikGetARPTableSkipsUnknownIface()
	{
		$table = self::create_driver('Fake_Mikrotik_Snmp')->getARPTable();

		$this->assertSame(array('10.0.0.1', '192.168.1.20'), array_keys($table));
	}

	/**
	 * Juniper keeps ARP records of unknown interfaces without interface name.
	 *
	 * @covers Juniper_Snmp::getARPTable
	 */
	public function testJuniperGetARPTableKeepsUnknownIface()
	{
		$table = self::create_driver('Fake_Juniper_Snmp')->getARPTable();

		$this->assertCount(3, $table);
		$this->assertSame('01:02:03:04:05:06', $table['172.16.0.3']->mac_address);
		$this->assertNull($table['172.16.0.3']->iface_name);
	}

}
