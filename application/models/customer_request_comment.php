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
 * Customer request comment model
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $customer_request_id
 * @property integer $user_id
 * @property string $text
 * @property string $create_date
 * 
 * @property User_Model $user
 * @property Customer_request_Model $customer_request
 */
class Customer_request_comment_Model extends ORM
{
	protected $has_one = array
	(
		'customer_request',
		'user'
	);

}
