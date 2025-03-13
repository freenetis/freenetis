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
 * Defines fees
 *
 * @package Model
 *
 * @property integer $id
 * @property boolean $readonly
 * @property boolean $enabled
 * @property integer $type_id
 * @property Enum_type_Model $type
 * @property string $name
 * @property integer $special_type_id
 * @property double $default_amount
 * @property boolean $default_duration
 * @property boolean $default_invoicing
 * @property boolean $default_invoicing_auto
 * @property integer $default_invoicing_period
 * @property integer $default_invoicing_type
 * @property integer $default_invoicing_grouped_type
 * @property boolean $default_invoicing_with_date
 * @property integer $default_account_assignment_id
 * @property Account_assignment_Model $default_account_assignment
 * @property integer $default_order_id
 * @property Order_Model $default_order
 * @property integer $default_speed_class_id
 * @property Speed_class_Model $default_speed_class
 * @property integer $default_cto_connection_type
 */
class Fee_group_Model extends ORM
{
	protected $belongs_to = array
	(
		'cto_connection_type'
	);

	protected $has_many = array
	(
		'address_points',
	);
	
	protected $has_and_belongs_to_many = array
	(
		'fees',
	);
	
	/**
	* Returns string representation of object, returns name
	*
	* @return string
	*/
	public function __toString()
	{
		return $this->name;
	}
	
	/**
	* Get all fee groups
	*
	* @author Michal Kliment 
	* @param integer $limit_from Offset for pagination
	* @param integer $limit_results Number of results per page
	* @param string $order_by Column to order by
	* @param string $order_by_direction Direction of ordering (ASC/DESC)
	* @param string $filter_sql Additional SQL filter conditions
	* @return Database_Result Set of fee groups with connection type details
	*/
	public function get_all_fee_groups($limit_from = NULL, $limit_results = NULL, $order_by = NULL, $order_by_direction = NULL, $filter_sql = '')
	{
		return $this->db->query("
			SELECT
				fg.id,
				fg.name,
				fg.cto_connection_type_id,
				cct.name AS cto_connection_type_name
			FROM fee_groups fg
			JOIN cto_connection_types cct ON fg.cto_connection_type_id = cct.id
		");
	}
	
	/**
	* Count all fee groups
	*
	* @author Michal Kliment 
	* @param string $filter_sql Additional SQL filter conditions
	* @return Database_Result Set of fee groups with connection type details
	*/
	public function count_all_fee_groups($filter_sql = '')
	{
		return $this->get_all_fee_groups(NULL, NULL, NULL, NULL, $filter_sql)->count();
	}
	
	
	/**
	* Retrieves all address points for fee group.
	*
	* @author Michal Kliment
	* @param string $order_by Column to order by
	* @param string $ascending_direction Is direction of ordering ascending
	* @return Database_Result Set of fees
	*/
	public function get_all_fees($order_by = 'name', $ascending_direction = TRUE)
	{
		$order_by_direction = $ascending_direction ? 'ASC' : 'DESC';
		
		return $this->join('fee_groups_fees', 'fee_group_id', $this->id)
			->join('fees', 'fee_id', 'fees.id')
			->join('enum_types', 'fees.type_id', 'enum_types.id')
			->join('speed_classes', 'speed_class_id', 'speed_classes.id')
			->select(
				'fees.id',
				'enabled',
				'readonly',
				'fees.name',
				'enum_types.value AS type',
				'default_amount',
				'speed_class_id',
				'speed_classes.name AS speed_class_name'
			)
			->orderby($order_by, $order_by_direction)
			->groupby('fees.id')
			->find_all();
	}
	
	/**
	* Retrieves all address points for fee group.
	*
	* @author Michal Kliment
	* @param string $order_by Column to order by
	* @param string $order_by_direction Direction of ordering (ASC/DESC)
	* @param integer $limit_from Offset for pagination
	* @param integer $limit_results Number of results per page
	* @param Filter_form $filter_form Filter form object (optional)
	* @return Database_Result Set of address points
	*/
	public function get_all_address_points($order_by, $order_by_direction, $limit_from, $limit_results, $filter_form = NULL)
	{
		$query = $this->join('address_points', 'fee_group_id', $this->id)
			->join('countries', 'country_id', 'countries.id')
			->join('towns', 'town_id', 'towns.id')
			->join('streets', 'street_id', 'streets.id', 'LEFT')
			->select(
				'address_points.id',
				'adm_code',
				'address_points.name',
				'country_name',
				'town',
				'quarter',
				'zip_code',
				'street',
				'CAST(street_number AS signed) AS street_number',
				'IFNULL(CONCAT(X(address_points.gps), " ", Y(address_points.gps)),"") AS gps'
			)
			->orderby($order_by, $order_by_direction)
			->limit($limit_results, $limit_from)
			->groupby('address_points.id');
			
		if ($filter_form)
			$filter_form->update_query($query);
			
		return $query->find_all();
	}
}
