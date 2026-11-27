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
 * Integration test of ORM in strict SQL mode (MariaDB/MySQL rejects
 * INSERT without NOT NULL columns that have no default value and empty
 * strings in date columns).
 *
 * @author Michal Kliment
 * @since 1.2
 */
class ORMTest extends AbstractModelItCase
{

	/**
	 * NOT NULL columns without default (job_reports.price_per_hour,
	 * job_reports.price_per_km) which are not set must be filled by ORM.
	 *
	 * @covers ORM_Core::save
	 */
	public function test_insert_fills_not_null_columns_without_default()
	{
		$report = new Job_report_Model();
		$report->user_id = 1;
		$report->description = 'ORM test';
		$report->save_throwable();

		$this->assertNotEmpty($report->id);

		$loaded = new Job_report_Model($report->id);
		$this->assertEquals(0, $loaded->price_per_hour);
		$this->assertEquals(0, $loaded->price_per_km);
		$this->assertEquals('ORM test', $loaded->description);
	}

	/**
	 * Values set explicitly must not be overwritten by implicit defaults.
	 *
	 * @covers ORM_Core::save
	 */
	public function test_insert_keeps_set_values()
	{
		$report = new Job_report_Model();
		$report->user_id = 1;
		$report->description = 'ORM test';
		$report->price_per_hour = 150;
		$report->price_per_km = 5.5;
		$report->save_throwable();

		$loaded = new Job_report_Model($report->id);
		$this->assertEquals(150, $loaded->price_per_hour);
		$this->assertEquals(5.5, $loaded->price_per_km);
	}

	/**
	 * Empty strings from forms in date and integer columns.
	 *
	 * @covers ORM_Core::load_type
	 */
	public function test_empty_date_and_number_values()
	{
		$job = new Job_Model();
		$job->user_id = 1;
		$job->date = ''; // NOT NULL date
		$job->km = '';   // nullable int
		$job->save_throwable();

		$loaded = new Job_Model($job->id);
		$this->assertEquals('0000-00-00', $loaded->date);
		$this->assertNull($loaded->km);

		$device = new Device_Model();
		$device->user_id = 1;
		$device->type = 1;
		$device->buy_date = ''; // nullable date
		$device->save_throwable();

		$loaded = new Device_Model($device->id);
		$this->assertNull($loaded->buy_date);
	}

	/**
	 * Updates of loaded records must work as before.
	 *
	 * @covers ORM_Core::save
	 */
	public function test_update()
	{
		$report = new Job_report_Model();
		$report->user_id = 1;
		$report->description = 'ORM test';
		$report->save_throwable();

		$report->description = 'ORM test updated';
		$report->save_throwable();

		$loaded = new Job_report_Model($report->id);
		$this->assertEquals('ORM test updated', $loaded->description);
		$this->assertEquals(0, $loaded->price_per_hour);
	}

}
