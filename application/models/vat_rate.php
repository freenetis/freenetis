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
 * Invoice
 * 
 * @package Model
 * 
 * @property integer $id
 * @property string $name
 * @property date $valid_from
 * @property date $valid_to
 * @property integer $type
 * @property double $vat_rate
 * @property double $vat_rate_perc
 */
class Vat_rate_Model extends ORM
{
	protected $has_many = array('invoice_items');
	
	/** Zero vat rate */
	const ZERO_RATE = 1;
	/** Reduced vat rate */
	const REDUCED_RATE = 2;
	/** Strandard vat rate */
	const STANDARD_RATE = 3;
	
	/**
	* Vat rate types
	* 
	* @var array
	*/
	private static $types = array
	(
		self::ZERO_RATE => 'Zero vat rate',
		self::REDUCED_RATE => 'Reduced vat rate',
		self::STANDARD_RATE => 'Standard vat rate',
	);

	/**
	 * Returns array of possible vat rate types
	 * 
	 * @author Jan Dubina
	 * @return mixed
	 */
	public static function get_vat_rate_types ()
	{
		return array(
						self::ZERO_RATE => __(self::$types[self::ZERO_RATE]),
						self::REDUCED_RATE => __(self::$types[self::REDUCED_RATE]),
						self::STANDARD_RATE => __(self::$types[self::STANDARD_RATE]),
		);
	}
	
	/**
	 * Returns vat rate type as string
	 * 
	 * @author Jan Dubina
	 * @param integer|string $method
	 * @return string 
	 */
	public static function get_vat_rate_type ($type)
	{
		if (isset(self::$types[$type]))
			return __(self::$types[$type]);
		else
			return $type;
	}
	
	/**
	 * Returns ORM_Iterator of all invoices
	 * 
	 * @author Jan Dubina
	 * @param $limit_from
	 * @param $limit_results
	 * @param $order_by
	 * @param $order_by_direction
	 * @return Mysql_Result
	 */
	public function get_all_vat_rates(
			$limit_from = 0, $limit_results = 50,
			$order_by = 'active', $order_by_direction = 'ASC')
	{
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}
		
		// query
		return $this->db->query("
				SELECT id, name, valid_from, valid_to, type, vat_rate, 
					vat_rate_perc, 
					IF (CURDATE() <= valid_to AND CURDATE() >= valid_from, 1, 0) AS active
				FROM vat_rates
				ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
				LIMIT " . intval($limit_from) . ", " . intval($limit_results)
			);
	}
	
	/**
	 * Returns active vat rates with given type.
	 * 
	 * @author Jan Dubina
	 * @param date $date
	 * @param integer $type
	 * @return MySQL_Result 
	 */
	public function get_active_vat_rates ($date = null, $type = null)
	{
		$type_filter = '';
		
		if (!empty($type))
			$type_filter = ' AND type = ' . $type;
		
		if (empty($date))
			$date = date('Y-m-h');

		return $this->db->query("
			SELECT *
			FROM vat_rates
			WHERE \"$date\" <= valid_to AND \"$date\" >= valid_from $type_filter
			ORDER BY vat_rate_perc
		");
	}
	
	/**
	 * Returns id of active vat rate with given type.
	 * 
	 * @author Jan Dubina
	 * @param date $date
	 * @param integer $type
	 * @return integer
	 */
	public function get_active_vat_rate_id ($date = null, $type = null)
	{
		$type_filter = '';
		
		if (!empty($type))
			$type_filter = ' AND type = ' . $type;
		
		if (empty($date))
			$date = date('Y-m-h');

		$q = $this->db->query("
			SELECT *
			FROM vat_rates
			WHERE \"$date\" <= valid_to AND \"$date\" >= valid_from $type_filter
			ORDER BY vat_rate_perc
		");
		
		return ($q->count() == 0) ? 0 : $q->current()->id;
	}
}
?>