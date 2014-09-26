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
 * Sequences
 * 
 * @package Model
 * 
 * @property integer $id
 * @property string $name
 * @property string $prefix
 * @property integer $starting_value
 * @property integer $num_length
 * @property integer $active
 * @property integer $type
 */
class Sequence_Model extends ORM
{	
	/* Type: invoice */
	const TYPE_INVOICE = 1;
	/* Type: voucher */
	const TYPE_VOUCHER = 2;
	
	/**
	* Types for sequence
	* 
	* @var array
	*/
	private static $types = array
	(
		self::TYPE_INVOICE => 'Invoice',
		self::TYPE_VOUCHER => 'Voucher',
	);
	
	/**
	 * Returns type in string from integer
	 * 
	 * @author Jan Dubina
	 * @param integer|string $type
	 * @return string 
	 */
	public static function get_type ($type)
	{
		if (isset(self::$types[$type]))
			return __(self::$types[$type]);
		else
			return $type;
	}
	
	/**
	 * Returns translatedarray with types
	 * 
	 * @author Jan Dubina
	 * @return array 
	 */
	public static function get_types ()
	{
		return array
		(
			self::TYPE_INVOICE => __('Invoice'),
			self::TYPE_VOUCHER => __('Voucher'),
		);
	}
	
    /**
     * Returns ORM_Iterator of all sequences
	 * 
     * @author Jan Dubina
     * @param integer $limit_from
     * @param integer $limit_results
     * @param string $order_by
     * @param string $order_by_direction
     * @return Mysql_Result
     */
	public function get_all_sequences(
			$limit_from = 0, $limit_results = 50,
			$order_by = 'id', $order_by_direction = 'ASC')
    {
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}
		// query
        return $this->db->query("
				SELECT *
				FROM sequences 
				ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
				LIMIT " . intval($limit_from) . ", " . intval($limit_results)
		);
    }
	
	/**
	 * Returns all active sequences with given type
	 *
	 * @return Mysql_Result
	 */
	public function get_active_sequences($type = null)
	{
		$filter = '';
		
		if (!empty($type))
			$filter = " AND type = $type";
		
		// query
        return $this->db->query("
				SELECT id, name, prefix
				FROM sequences 
				WHERE active = 1
				$filter
		");
	}
	
}
