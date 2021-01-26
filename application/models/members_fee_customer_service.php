<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is release under GPLv3 licence.
 *
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 *
 * More info about project can be found:
 * http://www.freenetis.org/
 *
 */

/**
 *
 * @author Jakub Juracka
 * @package Model
 *
 * @property integer $id
 * @property integer $customer_service_id
 * @property Customer_service_Model $customer_service
 * @property string $name
 */
class Members_fee_customer_service_Model extends ORM
{
	protected $belongs_to = array
	(
		'customer_service',
	);
	
}
