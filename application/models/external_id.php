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
 * External ID is used for store custom identificators from others systems
 * 
 * @author Michal Kliment
 * @package Model
 * 
 * @property integer $type
 * @property string $value
 */
class External_id_Model extends ORM
{
	protected $has_and_belongs_to_many = array
	(
		'accounts',
		'account_assignments',
		'orders',
		'sequences'
	);
	
	/**
	 * Group for finance
	 */
	const GROUP_FINANCE = 1;
	
	/**
	 * Stormware Pohoda
	 */
	const TYPE_POHODA = 1;
	
	/**
	 * Flexibee
	 */
	const TYPE_FLEXIBEE = 2;
	
	/**
	 * Array with groups of external ID
	 * 
	 * @var array
	 */
	public static $groups = array
	(
		self::GROUP_FINANCE => array
		(
			self::TYPE_POHODA,
			self::TYPE_FLEXIBEE
		)
	);
	
	/**
	 * Array with types of external ID
	 * 
	 * @var array 
	 */
	public static $types = array
	(
		self::TYPE_POHODA => 'Pohoda',
		self::TYPE_FLEXIBEE => 'Flexibee'
	);
	
	/**
	 * Returns all types of external ID
	 * 
	 * @author Michal Kliment
	 * @return array
	 */
	public static function get_types($group = NULL)
	{
		if (is_null($group))
			return self::$types;
		
		$types = array();
		foreach (self::$groups[$group] as $type)
		{
			$types[$type] = self::get_type($type);
		}
		
		return $types;
	}
	
	/**
	 * Return type of external ID
	 * 
	 * @author Michal Kliment
	 * @param integer $type
	 * @return string
	 */
	public static function get_type($type)
	{
		if (array_key_exists($type, self::$types))
		{
			return self::$types[$type];
		}
		else
		{
			return NULL;
		}
	}
	
	/**
	 * Insert into new external ID for given type and value
	 * 
	 * @author Michal Kliment
	 * @param integer $type
	 * @param string $value
	 * @return \External_id_Model
	 * @throws Exception
	 */
	public static function insert($type, $value)
	{
		// invalid type
		if (!array_key_exists($type, self::$types))
		{
			throw new Exception('Unknown type of external ID: '.$type);
		}
		
		$external_id = new External_id_Model();
		$external_id->type = $type;
		$external_id->value = $value;
		$external_id->save_throwable();
		
		return $external_id;
	}
}
