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
 * Model for working with details of ticket changes.
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $tickets_change_id
 * @property integer $attribute
 * @property datetime $old_value
 * @property datetime $new_value
 */

class Tickets_changes_detail_Model extends ORM
{       
	protected $belongs_to = array
	(
		'tickets_change'
	);
}   