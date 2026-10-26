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
 * Integration test of API account model.
 *
 * @author Michal Kliment
 * @since 1.2
 */
class Api_account_ModelTest extends AbstractModelItCase
{

	/**
	 * Date of log used to be in W3C format which strict SQL mode rejects,
	 * so every API request failed.
	 *
	 * @covers Api_account_Model::create_request_log
	 */
	public function test_create_request_log()
	{
		$account = new Api_account_Model();
		$account->username = 'phpunit_test';
		$account->token = str_repeat('a', 32);
		$account->allowed_paths = '';
		$account->save_throwable();

		$log = $account->create_request_log(
				Api_account_log_Model::TYPE_RQ_READ, 'GET /test'
		);
		$this->assertMatchesRegularExpression(
				'/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $log->date
		);
		$log->save_throwable();

		$loaded = new Api_account_log_Model($log->id);
		$this->assertEquals($account->id, $loaded->api_account_id);
		$this->assertEquals($log->date, $loaded->date);
	}

}
