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
 * Integration test of monitor host model.
 *
 * @author Michal Kliment
 * @since 1.2
 */
class Monitor_host_ModelTest extends AbstractModelItCase
{

	/**
	 * @covers Monitor_host_Model::insert_hosts
	 */
	public function test_insert_hosts()
	{
		$device = new Device_Model();
		$device->user_id = 1;
		$device->name = 'Test device';
		$device->type = 1;
		$device->save_throwable();

		$model = new Monitor_host_Model();
		$count = self::count_rows('monitor_hosts');

		// invalid values are skipped (used to fail on incorrect integer value)
		$model->insert_hosts(array());
		$model->insert_hosts(array('aaa', '-1', '0'));
		$model->insert_hosts('aaa');
		$this->assertEquals($count, self::count_rows('monitor_hosts'));

		$model->insert_hosts(array($device->id, 'aaa'));
		$this->assertEquals($count + 1, self::count_rows('monitor_hosts'));

		$host = $model->get_host($device->id);
		$this->assertNotEmpty($host);
		$this->assertEquals(0, $host->state);
	}

}
