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
 * Unit test for valid helper.
 *
 * @author Michal Kliment
 * @since 1.2
 */
class validTest extends TestCase
{

	/**
	 * Credit card config used to be loaded by removed Config::item().
	 *
	 * @covers valid::credit_card
	 */
	public function test_credit_card()
	{
		$this->assertTrue(valid::credit_card('4111111111111111'));
		$this->assertTrue(valid::credit_card('4111111111111111', 'visa'));
		$this->assertFalse(valid::credit_card('4111111111111112', 'visa'));
		$this->assertFalse(valid::credit_card('4111111111111111', 'unknown'));
		$this->assertFalse(valid::credit_card(''));
	}

	/**
	 * Speed size may contain decimal numbers (#1287).
	 *
	 * @covers valid::speed_size
	 */
	public function test_speed_size()
	{
		$this->assertEquals(1, valid::speed_size('16M'));
		$this->assertEquals(1, valid::speed_size('8M/16M'));
		$this->assertEquals(1, valid::speed_size('2.5M/5M'));
		$this->assertEquals(1, valid::speed_size('1.25G'));
		$this->assertEquals(1, valid::speed_size('512k'));
		$this->assertEquals(0, valid::speed_size('2.M'));
		$this->assertEquals(0, valid::speed_size('.5M'));
		$this->assertEquals(0, valid::speed_size('2,5M'));
		$this->assertEquals(0, valid::speed_size('5M/'));
		$this->assertEquals(0, valid::speed_size(''));
	}

}
