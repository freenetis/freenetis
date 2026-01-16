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
 * Street is part of address point, each street belongs to town.
 * 
 * @author Michal Kliment, Ondřej Fibich
 * @package Model
 * 
 * @property integer $id
 * @property integer $town_id
 * @property Town_Model $town
 * @property string $street
 * @property blob $gps
 * @property ORM_Iterator $address_points
 */
class Street_Model extends ORM
{
	protected $has_many = array('address_points');
	protected $belongs_to = array('town', 'street');

	/**
	 * Prepare data for JSON parser
	 * 
	 * @return array
	 */
	public function jsonSerialize() : mixed
    {
		if ($this->gps != NULL)
		{
		    $gps_result = $this->get_gps_coordinates($this->id);
		}

		return array
		(
			'id' => $this->id,
			'town_id' => $this->town_id,
			'town' => $this->town,
			'street' => $this->street,
			'gps' => isset($gps_result) ? array
			(
				'gpsx' => $gps_result->gpsx,
				'gpsy' => $gps_result->gpsy,
			) : null
		);
	}

	/**
	 * Check if street exists
	 * Exists - return it
	 * Not exists - create it a return it
	 * 
	 * @author Michal Kliment
	 * @param string $street	name of street
	 * @param integer $town_id	ID of town which owns street
	 * @return Mysql_Result|Street_Model|null	street object
	 */
	public function get_street($street = NULL, $town_id = NULL)
	{
		$streets = $this->db->query("
			SELECT *
			FROM streets
			WHERE town_id = ? AND LOWER(street) = ?
		", $town_id, strtolower($street));
		
		if (count($streets) == 0)
		{
			$this->clear();
			$this->street = $street;
			$this->town_id = $town_id;
			$this->save();
			return $this;
		}
		else if (count($streets) == 1)
		{
			return $streets->current();
		}
		else
		{
			return NULL;
		}
	}

	/**
	 * Get all streets
	 *
	 * @param integer $limit_from
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param array $filter_values
	 * @return Mysql_Result
	 */
	public function get_all_streets(
			$limit_from = 0, $limit_results = 50, $order_by = 'id',
			$order_by_direction = 'asc', $filter_values = array())
	{
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}
		// query
		return $this->db->query("
				SELECT s.id, s.street, s.town_id, CONCAT(
						COALESCE(town, ''),
						COALESCE(IF(
							quarter IS NULL OR quarter LIKE '',
							NULL, CONCAT(' - ', quarter)
						), ''), ', ', zip_code
					) AS town
				FROM streets s
				LEFT JOIN towns t ON t.id = s.town_id
				ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
				LIMIT ".intval($limit_from).", ".intval($limit_results)."
		");
	}


	/**
	 * Returns all duplicities
	 * 
	 * @return ORM_Iterator
	 */
	public function get_duplicities()
	{
		$data = $this->db->query('
			SELECT town_id, street, count(*), group_concat(id) as ids
			FROM streets
			GROUP BY town_id, street
			HAVING count(*) > 1
		');

		$result = [];

		foreach($data as $row)
		{
			$result[] = explode(',', $row->ids);
		}

		return $result;
	}

	/**
	 * Returns all streets assigned to given country id
	 * 
	 * @param int $country_id
	 * 
	 * @return ORM_Iterator
	 */
	public function get_country_streets($country_id)
	{
		return $this->db->query('
			SELECT DISTINCT s.*
			FROM streets s
			JOIN address_points ap ON ap.street_id = s.id AND ap.country_id = ? 
		', array($country_id));
	}

	/**
	 * Returns all streets non-assigned to any address point
	 * 
	 * @return ORM_Iterator
	 */
	public function get_empty_streets()
	{
		return $this->db->query('
			SELECT DISTINCT s.*
			FROM streets s
			LEFT JOIN address_points ap ON ap.street_id = s.id
			WHERE ap.id IS NULL
		');
	}

}
