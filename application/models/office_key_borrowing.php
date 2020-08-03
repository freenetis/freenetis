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
 * Ticket comment model.
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $key_id
 * @property integer $user_id
 * @property string $name
 * @property string $note
 * @property integer $active
 * @property string $borrow_datetime
 * @property string $return_datetime
 * 
 * @property Ticket_Model $ticket
 * @property User_Model $user
 */

class Office_key_borrowing_Model extends ORM
{       
	protected $belongs_to = array
	(
		'user', 
		'office_key'
	);


	
}   