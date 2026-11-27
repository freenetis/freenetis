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
 * Integration test of login log model.
 *
 * @author Michal Kliment
 * @since 1.2
 */
class Login_log_ModelTest extends AbstractModelItCase
{

	/**
	 * @return array
	 */
	public static function provider_ip_addresses()
	{
		return array
		(
			array('192.168.100.200'),
			array('2001:db8::1'),
			array('2001:0db8:85a3:0000:0000:8a2e:0370:7334'),
			array('::ffff:192.168.100.200'),
		);
	}

	/**
	 * IPv6 address of user did not fit into column (login failed).
	 *
	 * @dataProvider provider_ip_addresses
	 */
	public function test_save_ip_address($ip_address)
	{
		$log = new Login_log_Model();
		$log->user_id = 1;
		$log->time = date('Y-m-d H:i:s');
		$log->IP_address = $ip_address;
		$log->save_throwable();

		$loaded = new Login_log_Model($log->id);
		$this->assertEquals($ip_address, $loaded->IP_address);
	}

}
