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

/**
 * Unit test for network helper.
 *
 * @author Michal Kliment
 * @since 1.2
 */
class networkTest extends TestCase
{

	/**
	 * Speed strings with decimal numbers must not be truncated (#1287).
	 *
	 * @covers network::str2bytes
	 */
	public function test_str2bytes()
	{
		$this->assertSame(512, network::str2bytes('512'));
		$this->assertSame(16777216, network::str2bytes('16M'));
		$this->assertSame(16777216, network::str2bytes('16m'));
		$this->assertSame(2621440, network::str2bytes('2.5M'));
		$this->assertSame(1342177280, network::str2bytes('1.25G'));
		$this->assertSame(1536, network::str2bytes('1.5k'));
	}

	/**
	 * Speed shown in edit forms must be parsed back to the same value (#1287).
	 *
	 * @covers network::speed
	 * @covers network::str2bytes
	 */
	public function test_speed_round_trip()
	{
		foreach (array(2621440, 5242880, 16777216, 1048576000, 1572864) as $bytes)
		{
			$this->assertSame($bytes, network::str2bytes(network::speed($bytes)));
		}
	}

	/**
	 * @covers network::speed_size
	 */
	public function test_speed_size()
	{
		$this->assertEquals(array
		(
			'upload' => 2.5,
			'download' => 5,
			'unit' => 'M'
		), network::speed_size('2.5M/5M'));

		$this->assertEquals(array
		(
			'upload' => 1024,
			'download' => 1024,
			'unit' => 'M'
		), network::speed_size('1G'));

		$this->assertFalse(network::speed_size('2,5M'));
	}

}
