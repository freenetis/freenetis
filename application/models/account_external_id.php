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
 * Account external ids
 * 
 * @author Jan Dubina
 * @package Model
 * 
 * @property int $id
 * @property int $account_id
 * @property string $pohoda
 */
class Account_external_id_Model extends ORM
{
	protected $belongs_to = array('account');

}
