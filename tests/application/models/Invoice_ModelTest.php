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
 * Integration test of invoice model.
 *
 * @author Michal Kliment
 * @since 1.2
 */
class Invoice_ModelTest extends AbstractModelItCase
{

	/**
	 * Provider of filters on phone/e-mail columns which are joined only if
	 * filter contains them (filter at position 0 was not detected).
	 *
	 * @return array
	 */
	public static function provider_filters()
	{
		return array
		(
			array("`iv`.`phone` LIKE '%123%'"),
			array("(`iv`.`phone` LIKE '%123%')"),
			array("`iv`.`email` LIKE '%@%'"),
			array("(`iv`.`email` LIKE '%@%')"),
		);
	}

	/**
	 * @covers Invoice_Model::count_all_invoices
	 * @covers Invoice_Model::get_all_invoices
	 * @dataProvider provider_filters
	 */
	public function test_phone_and_email_filters($filter)
	{
		$model = new Invoice_Model();

		$this->assertIsNumeric($model->count_all_invoices($filter));
		$this->assertIsIterable($model->get_all_invoices(0, 10, 'id', 'asc', $filter));
	}

}
