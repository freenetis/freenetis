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

}
