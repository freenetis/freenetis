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
 * Contract template defines template for exporting contracts.
 *
 * @author	David Raška
 * @package Model
 *
 * @property integer $id
 * @property string $name
 * @property string $template
 */
class Contract_template_Model extends ORM
{
	/**
	 * Function to return all contract templates
	 *
	 * @author David Raška
	 * @param number $limit_from
	 * @param number $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @return Mysql_Result object
	 */
	public function get_all_contract_templates(
		$limit_from = 0, $limit_results = 50, $order_by = 'id',
		$order_by_direction = 'ASC')
	{
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}

		// query
		return $this->db->query("
				SELECT *
				FROM contract_templates at
				ORDER BY ".$this->db->escape_column($order_by)." $order_by_direction 
				LIMIT " . intval($limit_from) . ", " . intval($limit_results) . "
		");
	}
}
