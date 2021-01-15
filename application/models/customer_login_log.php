<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is released under GPLv3 licence.
 * 
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 * 
 * More info about project can be found:
 * http://www.freenetis.org/
 * 
 */

/**
 * Customer login log model
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $customer_id
 * @property string $datetime
 * @property string $ip_address
 * 
 * @property Customer_Model $customer
 */
class Customer_login_log_Model extends ORM
{
	protected $has_one = array
	(
		'customer'
	);
}
