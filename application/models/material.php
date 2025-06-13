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
 * 
 * @author Jakub Juracka
 * 
 * @property int $id
 * @property string $name
 * @property string $default_units
 * @property string $ean
 * @property string $serial_number
 * @property string $part_number
 * @property float $default_unit_price
 * @property boolean $is_default
 * @property Job_report_material_Model[] $job_report_materials
 * 
 */
class Material_Model extends ORM
{
	/**
	 * Material units
	 */
	private static $units = array
	(
		'm' => 'm',
		'ks' => 'ks',
		'kg' => 'kg',
		'l' => 'l',
		'm2' => 'm2',
		'km' => 'km',
	);


	protected $has_many = array
	(
		'job_report_materials'
	);


	/**
	 * Returns all units
	 */
	public static function get_units()
	{
		return self::$units;
	}

	/**
	 * Checks, if units are valid
	 * 
	 * @param string $units
	 * 
	 * @return boolean
	 */
	public static function valid_units($units)
	{
		return in_array($units, self::$units);
	}

	/**
	 * Returns material name
	 * 
	 * @return string
	 */
	public function __toString()
	{
		return $this->id ? $this->name : '';
	}


	/**
	 * Counts all material
	 * 
	 * @param string $filter_sql
	 */
	public function count_all_materials($filter_sql)
	{
		$where = '';

		if($filter_sql)
		{
			$where = 'WHERE ' . $filter_sql;
		}

		return $this->db->query("
			SELECT COUNT(*) as count
			FROM
			(
				SELECT m.id,m.name, m.default_units, m.ean, m.serial_number,
					m.part_number, m.default_unit_price, IFNULL(is_default, 0) as is_default, t.count
				FROM materials m
				LEFT JOIN (
					SELECT material_id as id, COUNT(*) as count
					FROM job_report_materials
					GROUP BY material_id
				) as t ON t.id = m.id
			) as t
			$where
		")->current()->count;
	}

	/**
	 * Returns all material items
	 * 
	 * @param int $offset
	 * @param int $limit
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $filter_sql
	 * 
	 */
	public function get_all_materials($offset = 0, $limit = 50, $order_by = 'id', $order_by_direction = 'asc',
		$filter_sql = null)
	{
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}
		// where
		$where = '';
		if (!empty($filter_sql))
		{
			$where = 'WHERE ' . $filter_sql; 
		}

		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT m.id, m.name, m.default_units, m.ean, m.serial_number,
					m.part_number, m.default_unit_price, IFNULL(is_default, 0) as is_default, t.count
				FROM materials m
				LEFT JOIN (
					SELECT material_id as id, COUNT(*) as count
					FROM job_report_materials
					GROUP BY material_id
				) as t ON t.id = m.id
			) as t
			$where
			ORDER BY $order_by $order_by_direction
			LIMIT $offset,$limit
		");
	}

	/**
	 * Returns material data by query (WHISPER)
	 * 
	 * @param string $query
	 */
	public function get_whisper_data($query)
	{
		$query = "%$query%";

		return $this->db->query('
			SELECT DISTINCT *
			FROM materials
			WHERE name LIKE ? OR ean LIKE ? OR serial_number LIKE ? OR part_number LIKE ?
		', array($query, $query, $query, $query));
	}
}
