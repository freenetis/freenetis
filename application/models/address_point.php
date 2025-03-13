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
 * Address point specified point on map with address and GPS.
 * 
 * @package Model
 * 
 * @property integer $id
 * @property Country_Model $country
 * @property integer $country_id
 * @property Town_Model $town
 * @property integer $town_id
 * @property Street_Model $street
 * @property integer $street_id
 * @property integer $street_number
 * @property mixed $gps
 * @property string $adm_code
 * @property int $cto_connection_type
 * @property int $dwelling_count
 * @property ORM_Iterator $members
 * @property ORM_Iterator $devices
 */
class Address_point_Model extends ORM
{
	protected $has_many = array('members', 'devices');
	protected $belongs_to = array('town', 'street', 'country', 'fee_group');
        
	/**
	 * @author Ondrej Fibich
	 * @return	string reprezentation of address point
	 */
	public function __toString()
	{
		if (!$this->id)
			return '';
		
		$str = '';
		
		if ($this->name)
		{
			$str .= '&bdquo;' . $this->name . '&ldquo;, ';
		}
		
		if ($this->street_id && $this->street_number)
		{
			$str .= $this->street->street.' '.$this->street_number.', ';
		}
		else if ($this->street_id)
		{
			$str .= $this->street->street.', ';
		}
		else if ($this->street_number)
		{
			$str .= $this->street_number.', ';
		}
		
		$str .= $this->town->town;
		$str .= ($this->town->quarter!='') ? '-'.$this->town->quarter.', ' : ', ';
		$str .= $this->town->zip_code;
		$str .= ', ' . $this->country->country_name;
		
		return $str;
	}
	
	public static function str($name, $street, $street_number, $town, $quarter, $zip_code)
	{
		$str = $street ? $street : $quarter;

		if(!$str)
		{
			$str = $town;
		}

		if($street_number)
		{
			$str .= ' ' . $street_number;
		}

		$str .= ', ';

		if($quarter && $street && $quarter != $street && $quarter != $town)
		{
			$str .= $quarter . ', ';
		}

		$str .= $zip_code ? $zip_code . ' ' : '';

		$str .= $town;
		
		return $str;
	}

	/**
	 * Returns all duplicities by address points and GPS coordinates
	 * 
	 * @return ORM_iterator
	 */
	public function get_duplicities()
	{
		return $this->db->query('
			SELECT country_id, town_id, street_id, street_number, gps, count(*), group_concat(id) as ids
			FROM address_points 
			GROUP BY country_id, town_id, street_id, street_number
			HAVING count(*) > 1 AND street_number != ""
			
			UNION

			SELECT country_id, town_id, street_id, street_number, gps, count(*), group_concat(id) as ids
					FROM address_points 
					WHERE (street_number = "" OR street_number IS NULL) AND gps IS NOT NULL  AND gps != ""
					GROUP BY gps
					HAVING count(*) > 1  
			ORDER BY `street_number` ASC
		');
	}

	/**
	 * Joins address points
	 * 
	 * @param int $ap1
	 * @param int $ap2
	 * 
	 * @author Jakub Juracka
	 */
	public function join_address_points($ap1, $ap2)
	{
		// Check if exists
		$address_point_1 = new Address_point_Model($ap1);
		$address_point_2 = new Address_point_Model($ap2);

		if(!$address_point_1->id || !$address_point_2->id)
		{
			throw new Exception('Invalid address point.');
		}

		// Get all tables with column 'address_point_id'
		$tables = $this->db->query('
			SELECT DISTINCT TABLE_NAME as name 
			FROM INFORMATION_SCHEMA.COLUMNS 
			WHERE COLUMN_NAME IN ("address_point_id") AND TABLE_SCHEMA="' . Settings::get('db_name') . '"
		');

		// Change all address_point_ids
		foreach($tables as $t)
		{
			$table_name = $t->name;

			$this->db->query('
				UPDATE ' . $table_name . '
				SET `address_point_id` = ?
				WHERE `address_point_id` = ?
			', array($ap1, $ap2));
		}

		// Finally delete old address_point
		$address_point_2->delete_throwable();
	}

	/**
	 * Get string value
	 * 
	 * @return string
	 */
	public function to_str()
	{
		if(!$this->id)
		{
			return '';
		}

		$res = ($this->street && $this->street->street) ? $this->street->street : $this->town->quarter;

		if(!$res)
		{
			$res = $this->town->town;
		}

		if($this->street_number)
		{
			$res .= ' ' . $this->street_number;
		}

		$res .= ', ';

		if($this->town->quarter && 
			$this->street && $this->street->street && 
			$this->town->quarter != $this->street->street &&
			$this->town->quarter != $this->town->town)
		{
			$res .= $this->town->quarter . ', ';
		}

		$res .= $this->town->zip_code ? $this->town->zip_code . ' ' : '';

		$res .= $this->town->town;

		return $res;
	}
        
	/**
	 * Check if address point exists
	 * 
	 * Exists		return it with correct ID
	 * Not exists	create it and set with given values (without GPS) and
	 *				return it with zero ID
	 * 
	 * @author Michal Kliment
	 * @param integer $country_id
	 * @param integer $town_id
	 * @param integer $street_id
	 * @param integer $street_number
	 * @param float $gpsx
	 * @param float $gpsy
	 * @return Address_point_Model
	 */
	public function get_address_point(
			$country_id = NULL, $town_id = NULL,
			$street_id = NULL, $street_number = NULL,
			$gpsx = NULL, $gpsy = NULL)
	{
		$where = "WHERE ";
		// country
		if ($country_id == 0 || empty($country_id))
		{
			$where .= "country_id IS NULL ";
		}
		else
		{
			$where .= "country_id = " . $this->db->escape($country_id);
		}
		// town
		if ($town_id == 0 || empty($town_id))
		{
			$where .= " AND town_id IS NULL ";
		}
		else
		{
			$where .= " AND town_id = " . $this->db->escape($town_id);
		}
		// street
		if ($street_id == 0 || empty($street_id))
		{
			$where .= " AND street_id IS NULL ";
		}
		else
		{
			$where .= " AND street_id = " . $this->db->escape($street_id);
		}
		// street number
		if ($street_number == 0 || empty($street_number))
		{
			$where .= " AND (street_number IS NULL OR street_number LIKE '')";
		}
		else
		{
			$where .= " AND street_number = " . $this->db->escape($street_number);
		}
		// GPS coordinates can be affected by round errors => make interval for search
		if (!empty($gpsx) && !empty($gpsy))
		{
			$where .= " AND X(gps) > " . $this->db->escape($gpsx - 0.000002)
					. " AND X(gps) < " . $this->db->escape($gpsx + 0.000002)
					. " AND Y(gps) > " . $this->db->escape($gpsy - 0.000001)
					. " AND Y(gps) < " . $this->db->escape($gpsy + 0.000001);
		}
		else
		{
			$where .= " AND (gps IS NULL OR gps LIKE '%')";
		}
                                
                // query
		$result = $this->db->query("
				SELECT id
				FROM address_points
				$where
		");
		
		// founded?
		if ($result && $result->count())
		{
			return new Address_point_Model($result->current()->id);
		}
		
		/* @var $ap Address_point_Model */
		$ap = new Address_point_Model();
		$ap->country_id = $country_id;
		$ap->town_id = $town_id;
		$ap->street_id = $street_id;
		$ap->street_number = $street_number;
		
		return $ap;
	}
        
        /* Returns town codes for autoimport address points
         *
         * @Author Jakub Juračka 
         */
        
        public function get_town_codes()
        {
                return $this->db->query('SELECT DISTINCT town_code, town '
                        . 'FROM towns '
                        . 'WHERE town_code IS NOT NULL AND town_code != ""');
        }
        
        
        /* Finds address_point
         *
         * @Author Jakub Juračka 
         */
        
        public function find_address_point($town, $quarter, $zip_code, $street, $street_num, $country_iso = "CZE")
        {
                $country_iso = trim($country_iso) == '' ? 'CZE' : trim($country_iso);
                $country = ORM::factory('country')->where('country_iso', strtoupper($country_iso))
                        ->find();
                
                if(!$country)
                        throw new Exception('Bad country ISO.');
                
                if(!$country->enabled)
                        throw new Exception('Country ' . $country->country_name . ' is not enabled.');
                                
                if(trim($quarter) == '')
                {
                        $town_model = ORM::factory('town')->where(array
                                (
                                    'town' => $town,
                                    'quarter' => $street)
                                )
                                ->find();
                        
                        if($town_model)
                                $street = '';
                        
                        else
                                $town_model = ORM::factory('town')->where(array
                                        (
                                            'town' => $town,
                                            'quarter' => $town)
                                        )
                                        ->find();
                }
                else
                      $town_model = ORM::factory('town')->where(array
                                (
                                    'town' => $town,
                                    'quarter' => $quarter)
                                )
                                ->find();  
                
                if(!$town_model->id)
                {
                        $town_model->clear();
                        $town_model->town = $town;
                        $town_model->quarter = $quarter != '' ? $quarter : $town;
                        $town_model->zip_code = $zip_code;
                        $town_model->post_office = $town;
                        
                        $town_model->save_throwable();
                        
                        //Save street
                        
                        $street_model = new Street_Model();
                        $street_model->town_id = $town_model->id;
                        $street_model->street = $street;
                        
                        $street_model->save_throwable();
                        
                        //Save address point
                        
                        $address_point = new Address_point_Model();
                        $address_point->country_id = $country->id;
                        $address_point->town_id = $town_model->id;
                        $address_point->street_id = $street_model->id;
                        $address_point->street_number = $street_num;
                        
                        $address_point->save_throwable();
                        
                        return $address_point->id;
                }
                
                $street_model = ORM::factory('street')->where(array
                        (
                            'town_id' => $town_model->id,
                            'street'    => $street
                        ))
                        ->find();
                        
                if(!$street_model->id && $street != '')
                {
                        $street_model->clear();
                        $street_model->town_id = $town_model->id;
                        $street_model->street = $street;

                        $street_model->save_throwable();

                        //Save address point

                        $address_point = new Address_point_Model();
                        $address_point->country_id = $country->id;
                        $address_point->town_id = $town_model->id;
                        $address_point->street_id = $street_model->id;
                        $address_point->street_number = $street_num;

                        $address_point->save_throwable();

                        return $address_point->id;
                }
                
                if($street == '')
                        $street_id = NULL;
                else
                        $street_id = $street_model->id;
                
                $address_point = ORM::factory('address_point')->where(array
                        (
                            'country_id'    => $country->id,
                            'town_id'       => $town_model->id,
                            'street_id'     => $street_id,
                            'street_number' => $street_num
                        ))
                        ->find();
                                
                if(!$address_point->id)
                {
                        //Save address point

                        $address_point = new Address_point_Model();
                        $address_point->country_id = $country->id;
                        $address_point->town_id = $town_model->id;
                        $address_point->street_id = $street_id;
                        $address_point->street_number = $street_num;

                        $address_point->save_throwable();
                }
                
                return $address_point->id;
        }
        
        
        
        /* Returns APs for given gps coordinates
         * 
         * @Author Jakub Juračka 
         */
        public function get_address_point_by_gps($gpsx, $gpsy)
        {
                $where = "WHERE X(gps) > " . $this->db->escape($gpsx - 0.000002)
                                            . " AND X(gps) < " . $this->db->escape($gpsx + 0.000002)
                                            . " AND Y(gps) > " . $this->db->escape($gpsy - 0.000001)
                                            . " AND Y(gps) < " . $this->db->escape($gpsy + 0.000001);

                $result = $this->db->query('SELECT id FROM address_points ' . $where);
                
                if ($result && $result->count())
		{
			return new Address_point_Model($result->current()->id);
		}
                
                $ap = new Address_point_Model();
                
		return $ap;
        }

        
        public function rewrite_table()
        {
                //Get all quarters
                $quarters = ORM::factory('town')
                        ->where(array(
                                'quarter IS NOT ' => NULL,
                                'quarter !=' => ''
                        ))
                        ->select_list('id', 'quarter');
                
                
                foreach($quarters as $town_id => $quarter_name)
                {
                    $street_ids = $this->db->query('SELECT st.id FROM streets st WHERE st.street = ?', array($quarter_name));
                    
                    if(!count($street_ids))
                        continue;
                    
                    $ids = array();
                    foreach($street_ids as $id)
                        $ids[] = $id->id;
                    
                    
                    //Get all address points with street
                    $APs = $this->db->query('SELECT id FROM address_points WHERE street_id IN ' . '(\'' . implode("','",$ids) . '\')');
                    
                    $ids = array();
                    foreach($APs as $ap)
                        $ids[] = $ap->id;
                                        
                    $this->db->query('UPDATE address_points SET street_id = NULL, town_id = ? WHERE id IN ' . '(\'' . implode("','",$ids) . '\')', array($town_id));
                    
                }
                
                $this->db->query('UPDATE towns SET quarter = town WHERE quarter IS NULL OR quarter = ""');
        }
        
        
        public function delete_old_adms()
        {
                return $this->db->query('UPDATE address_points SET adm_code = NULL WHERE 1');
        }
        
        
	/**
	 * Returns all address points
	 * 
	 * !!!!!! SECURITY WARNING !!!!!!
	 * Be careful when you using this method, param $filter_sql is unprotected
	 * for SQL injections, security should be made at controller site using
	 * Filter_form class.
	 * !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
	 * 
	 * @author Michal Kliment
	 * @param integer $limit_from
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $member_id
	 * @param string $filter_sql
	 * @return Mysql_Result
	 */
	public function get_all_address_points(
			$limit_from = 0, $limit_results = 50,
			$order_by = 'id', $order_by_direction = 'asc',
			$member_id = NULL, $filter_sql = '')
	{
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}
		
		// filter
		$where = '';
		if ($filter_sql != '')
			$where = "WHERE $filter_sql";
		
		$member_where = '';
		if ($member_id && is_numeric($member_id))
			$member_where = "WHERE member_id = ".intval($member_id);
		
		// query
		return $this->db->query("
			SELECT * FROM
			(
				SELECT
						ap.id,
						ap.name,
						s.street,
						ap.street_number,
						t.town, t.quarter,
						t.zip_code,
						IFNULL(CONCAT(X(ap.gps), ' ', Y(ap.gps)),'') AS gps,
						c.country_name,
						COUNT(ap.id) AS items_count,
						GROUP_CONCAT(item_name SEPARATOR ', \n') AS items_count_title,
						ap.adm_code,
						IFNULL(ap.fee_group_id, 0) AS fee_group_id,
						CONCAT(fg.name) AS fee_group_name
				FROM
				(
					SELECT ap.*, m.id AS member_id, CONCAT(?,' ',m.name) AS item_name
					FROM address_points ap
					JOIN members m ON m.address_point_id = ap.id
					UNION ALL
					SELECT ap.*, md.member_id, CONCAT(?,' ',m.name) AS item_name
					FROM address_points ap
					JOIN members_domiciles md ON md.address_point_id = ap.id
					JOIN members m ON md.member_id = m.id
					UNION ALL
					SELECT ap.*, u.member_id, CONCAT(?,' ',d.name) AS item_name
					FROM address_points ap
					JOIN devices d ON d.address_point_id = ap.id
					JOIN users u ON d.user_id = u.id
					ORDER BY item_name
				) ap
				LEFT JOIN countries c ON ap.country_id = c.id
				LEFT JOIN streets s ON ap.street_id = s.id
				LEFT JOIN towns t ON ap.town_id = t.id
				LEFT JOIN members m ON ap.member_id = m.id
				LEFT JOIN fee_groups fg ON ap.fee_group_id = fg.id
				$member_where
				GROUP BY ap.id
			) ap
			$where
			ORDER BY ".$this->db->escape_column($order_by)." $order_by_direction
			LIMIT " . intval($limit_from) . ", " . intval($limit_results) . "
		", array
		(
			settings::get('currency'),
			url_lang::lang('texts.Member'),
			url_lang::lang('texts.Member'),
			url_lang::lang('texts.Device')
		));
	}
	
	/**
	 * Counts all address points
	 * 
	 * !!!!!! SECURITY WARNING !!!!!!
	 * Be careful when you using this method, param $filter_sql is unprotected
	 * for SQL injections, security should be made at controller site using
	 * Filter_form class.
	 * !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
	 * 
	 * @author Michal Kliment, Ondřej Fibich
	 * @param integer	$member_id		Member who use this address point
	 * @param string	$filter_sql		Search filter
	 * @return integer					Count of all address points
	 */
	public function count_all_address_points($member_id = NULL, $filter_sql = '')
	{
		// filter
		$where = '';
		if ($filter_sql != '')
			$where = "WHERE $filter_sql";
		
		$member_where = '';
		if ($member_id && is_numeric($member_id))
			$member_where = "WHERE member_id = ".intval($member_id);
		
		// optimalization
		if (empty($where) && empty($member_where))
		{
			return $this->count_all();
		}
		
		// query
		return $this->db->query("
			SELECT COUNT(*) AS total FROM
			(
				SELECT
						ap.id,
						ap.name,
						ap.adm_code,
						s.street,
						ap.street_number,
						t.town, t.quarter,
						t.zip_code,
						IFNULL(CONCAT(X(ap.gps), ' ', Y(ap.gps)),'') AS gps,
						c.country_name,
						COUNT(ap.id) AS items_count,
						IFNULL(ap.fee_group_id, 0) AS fee_group_id
				FROM
				(
					SELECT ap.*, m.id AS member_id
					FROM address_points ap
					JOIN members m ON m.address_point_id = ap.id
					UNION ALL
					SELECT ap.*, md.member_id
					FROM address_points ap
					JOIN members_domiciles md ON md.address_point_id = ap.id
					JOIN members m ON md.member_id = m.id
					UNION ALL
					SELECT ap.*, u.member_id
					FROM address_points ap
					JOIN devices d ON d.address_point_id = ap.id
					JOIN users u ON d.user_id = u.id
				) ap
				LEFT JOIN countries c ON ap.country_id = c.id
				LEFT JOIN streets s ON ap.street_id = s.id
				LEFT JOIN towns t ON ap.town_id = t.id
				LEFT JOIN members m ON ap.member_id = m.id
				$member_where
				GROUP BY ap.id
			) ap
			$where
		")->current()->total;
	}

	/**
	 * Count all items (members or devices) belongs to address point
	 * 
	 * @author Michal Kliment
	 * @param integer $address_point_id
	 * @return integer
	 */
	public function count_all_items_by_address_point_id($address_point_id)
	{
		$result = $this->db->query("
				SELECT (member_count+device_count+members_domicile_count) AS count FROM
				(
						SELECT count(id) AS member_count
						FROM members m
						WHERE address_point_id = ?
				) AS a,
				(
						SELECT count(id) AS device_count
						FROM devices d
						WHERE address_point_id = ?
				) AS b,
				(
						SELECT COUNT(id) AS members_domicile_count
						FROM members_domiciles
						WHERE address_point_id = ?
				) AS c
		", array($address_point_id, $address_point_id, $address_point_id));

		return ($result && $result->current()) ? $result->current()->count : 0;
	}

	/**
	 * Get GPS coordinates from given address point
	 * 
	 * @author Ondřej Fibich
	 * @param integer $address_point_id
	 * @return object GPS separated to x and y part to fields named as: gpsx, gpsy
	 */
	public function get_gps_coordinates($address_point_id = NULL)
	{
		if (empty($address_point_id))
		{
			$address_point_id = $this->id;
		}
		
		$result = $this->db->query("
				SELECT X(gps) AS gpsx, Y(gps) AS gpsy
				FROM address_points
				WHERE id = ? AND gps NOT LIKE ''
		", array($address_point_id));

		return ($result && $result->current()) ? $result->current() : NULL;
	}

	/**
	 * Update GPS coordinates in address point
	 * 
	 * @author Ondřej Fibich
	 * @param integer $address_point_id
	 * @param double  $gpsx
	 * @param double  $gpsy
	 * @return boolean
	 */
	public function update_gps_coordinates($address_point_id, $gpsx, $gpsy)
	{
		return $this->db->query("
			UPDATE address_points
			SET gps = POINT(?, ?)
			WHERE id = ?
		", array(floatval($gpsx), floatval($gpsy), $address_point_id));
	}
        
        
        public function update_data($address_point_id, $gpsx, $gpsy, $adm)
        {
                return $this->db->query("
                            UPDATE address_points
                            SET gps = POINT(?, ?), 
                                adm_code = ?
                            WHERE id = ? ",
                        array(floatval($gpsy), floatval($gpsx), $adm, $address_point_id));
        }

	/**
	 * Returns all members on this address point
	 *
	 * @author Michal Kliment
	 * @return Mysql_Result
	 */
	public function get_all_members()
	{
		return $this->db->query("
				(
					SELECT m.id AS member_id, m.name AS member_name,
						IF(md.id IS NULL, 1,2) AS type
					FROM members m
					LEFT JOIN members_domiciles md ON md.member_id = m.id
					WHERE m.address_point_id = ?
				)
				UNION
				(
					SELECT m.id AS member_id, m.name AS member_name, 1 AS type
					FROM members_domiciles md
					JOIN members m ON md.member_id = m.id
					WHERE md.address_point_id = ?
				)
				ORDER BY member_id
		", $this->id, $this->id);
	}

	/**
	 * Returns all devices on this address point
	 *
	 * @author Michal Kliment
	 * @return Mysql_Result
	 */
	public function get_all_devices()
	{
		return $this->db->query("
				SELECT d.id AS device_id, d.name AS device_name, u.id AS user_id,
					CONCAT(u.name,' ',u.surname) AS user_name, m.id AS member_id,
					m.name AS member_name
				FROM devices d
				JOIN users u ON d.user_id = u.id
				JOIN members m ON u.member_id = m.id
				WHERE d.address_point_id = ?
		", array($this->id));
	}
	
	/**
	 * Returns all GPS by given like
	 * 
	 * @author Michal Kliment
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_gps ($like)
	{
		return $this->db->query("
			SELECT * FROM 
			(
				SELECT CONCAT(X(ap.gps), ' ', Y(ap.gps)) AS gps
				FROM address_points ap
			) ap
			WHERE gps IS NOT NULL AND gps LIKE ".$this->db->escape("%$like%"));
	}
	
	/**
	 * Return only 1 address point with GPS by given street, street number, town
	 * and country
	 * 
	 * @author Michal Kliment
	 * @param integer $street_id
	 * @param integer $sreet_number
	 * @param integer $town_id
	 * @param integer $country_id
	 * @return Address_point_Model
	 */
	public function get_address_point_with_gps_by_street_street_number_town_country (
			$street_id, $street_number, $town_id, $country_id)
	{
		$where = " AND country_id = ".intval($country_id)." AND town_id = ".intval($town_id);
		
		if ($street_id)
			$where .= " AND street_id = ".intval($street_id);
		else
			$where .= " AND street_id IS NULL";
		
		if ($street_number)
			$where .= " AND street_number = ".intval($street_number);
		else
			$where .= " AND street_number IS NULL";
		
		$result = $this->db->query("
			SELECT
				ap.*, CONCAT(X(ap.gps), ' ', Y(ap.gps)) AS gps
			FROM address_points ap
			WHERE CONCAT(X(ap.gps), ' ', Y(ap.gps)) IS NOT NULL
			$where
		");
		
		if ($result && $result->count() >= 1)
			return $result->current();
		else
			return NULL;
	}
	
	public function get_address_point_with_gps_by_country_id_town_district_street_zip(
		$country_id, $town, $district, $street, $number, $zip)
	{
		$where = " AND country_id = '".intval($country_id).
				"' AND town LIKE '".mysql_real_escape_string($town)."'".
				" AND street LIKE '".mysql_real_escape_string($street)."'".
				" AND street_number LIKE '".mysql_real_escape_string($number)."'".
				" AND t.zip_code LIKE '".mysql_real_escape_string($zip)."'";
		
		if ($district)
		{
			$where .= " AND quarter LIKE '".mysql_real_escape_string($district)."'";
		}
		else
		{
			$where .= " AND quarter IS NULL";
		}
		
		$result = $this->db->query("
			SELECT
				ap.*, CONCAT(X(ap.gps), ' ', Y(ap.gps)) AS gps
			FROM address_points ap
			LEFT JOIN towns t ON t.id = ap.town_id
			LEFT JOIN streets s ON s.id = ap.street_id
			WHERE CONCAT(X(ap.gps), ' ', Y(ap.gps)) IS NOT NULL
			$where
		");
		
		if ($result && $result->count() >= 1)
			return $result->current();
		else
			return NULL;
	}
	
	/**
	 * Returns all address point with empty GPS coords
	 * 
	 * @author Michal Kliment
	 * @return Mysql_Result object 
	 */
	public function get_all_address_points_with_empty_gps ()
	{
		return $this->db->query("
			SELECT ap.id, s.street, ap.street_number, t.town, t.quarter,
				t.zip_code, c.country_name
			FROM address_points ap
			JOIN streets s ON ap.street_id = s.id
			JOIN towns t ON ap.town_id = t.id
			JOIN countries c ON ap.country_id = c.id
			WHERE country_id IS NOT NULL
				AND ap.town_id IS NOT NULL
				AND street_id IS NOT NULL
				AND street_number IS NOT NULL
				AND X(ap.gps) IS NULL
				AND Y(ap.gps) IS NULL
		");
	}
	
	/**
	 * Returns all address points with non null name
	 * 
	 * @author Michal Kliment
	 * @return MySQL Iterator object 
	 */
	public function get_all_address_point_names ()
	{
		$address_points = $this->db->query("
			SELECT ap.id, ap.name
			FROM address_points ap
			WHERE ap.name IS NOT NULL AND ap.name <> ''
			ORDER BY ap.name
		");
		
		$arr_address_points = array();
		foreach ($address_points as $address_point)
			$arr_address_points[$address_point->id] = $address_point->name;
		
		return $arr_address_points;
	}

	/**
	 * Returns address point by given names
	 * If not exists, then makes new one
	 * 
	 * 
	 * @param string $town
	 * @param string $district
	 * @param string $street
	 * @param string $street_number
	 * @param string $zip_code
	 * 
	 * @return Address_point_Model
	 */
	public function get_by_string($town = null, $district = null, $street = null, $street_number = null, $zip_code = null, $country_id = NULL)
	{
		if(!$town)
		{
			throw new Exception('Invalid town.');
		}

		$country = new Country_Model($country_id);

		if(!$country->id)
		{
			$country = new Country_Model(Settings::get('default_country'));
		}

		$town_params = array('town' => $town);

		if($district)
		{
			$town_params['quarter'] = $district;
		}
		if($zip_code)
		{
			$town_params['zip_code'] = $zip_code;
		}

		// Find town
		$town_o = ORM::factory('town')->where($town_params)->find();

		// Make new record
		if(!$town_o->id)
		{
			if(!$zip_code)
			{
				throw new Exception('Invalid zip code.');
			}

			$town_o = new Town_Model();

			$town_o->town = $town;
			$town_o->quarter = $district ? $district : null;
			$town_o->zip_code = $zip_code;

			$town_o->save_throwable();
		}

		if($street)
		{
			// Find street
			$street_o = ORM::factory('street')->where(array
			(
				'town_id' 	=> $town_o->id,
				'street' 	=> $street
			))->find();

			// Make new record
			if(!$street_o->id)
			{
				$street_o = new Street_Model();

				$street_o->town_id = $town_o->id;
				$street_o->street = $street;

				$street_o->save_throwable();
			}
		}


		// Find address point
		$ap = $this->where(array
		(
			'country_id' 	=> $country->id,
			'town_id'		=> $town_o->id,
			'street_id'		=> isset($street_o) && $street_o->id ? $street_o->id : null,
			'street_number'	=> $street_number
		))->find();

		if(!$ap->id)
		{
			// Add new
			$ap = new Address_point_Model();

			$ap->country_id = $country->id;
			$ap->town_id = $town_o->id;
			$ap->street_id = isset($street_o) && $street_o->id ? $street_o->id : null;
			$ap->street_number = $street_number;
			
			$ap->save_throwable();
		}

		return $ap;
	}
        
        
	public function convert_coordinates_JTSK_TO_WGS84($x, $y, $H = 200)
	{              
		if($x == 0 || $y == 0)
			return array('x' => NULL, 'y' => NULL);
		
		/*Vypocet zemepisnych souradnic z rovinnych souradnic*/
		$a=6377397.15508; 
		$e=0.081696831215303;
		$n=0.97992470462083; 
		$konst_u_ro=12310230.12797036;
		$sinUQ=0.863499969506341; 
		$cosUQ=0.504348889819882;
		$sinVQ=0.420215144586493; 
		$cosVQ=0.907424504992097;
		$alfa=1.000597498371542; 
		$k=1.003419163966575;
		
		$ro=sqrt($x*$x+$y*$y);
		$epsilon=2*atan($y/($ro+$x));
		$D=$epsilon/$n; 
		$S=2*atan(exp(1/$n*log($konst_u_ro/$ro)))-M_PI_2;
		$sinS=sin($S);
		$cosS=cos($S);
		$sinU=$sinUQ*$sinS-$cosUQ*$cosS*cos($D);
		$cosU=sqrt(1-$sinU*$sinU);
		$sinDV=sin($D)*$cosS/$cosU; 
		$cosDV=sqrt(1-$sinDV*$sinDV);
		$sinV=$sinVQ*$cosDV-$cosVQ*$sinDV; 
		$cosV=$cosVQ*$cosDV+$sinVQ*$sinDV;
		$Ljtsk=2*atan($sinV/(1+$cosV))/$alfa;
		$t=exp(2/$alfa*log((1+$sinU)/$cosU/$k));
		$pom=($t-1)/($t+1);
		
		do 
		{
				$sinB=$pom;
				$pom=$t*exp($e*log((1+$e*$sinB)/(1-$e*$sinB))); 
				$pom=($pom-1)/($pom+1);
		} 
		while (abs($pom-$sinB)>0.000000000000001);
		
		$Bjtsk=atan($pom/sqrt(1-$pom*$pom));


		/* Pravoúhlé souřadnice ve S-JTSK */   
		$a=6377397.15508; 
		$f_1=299.152812853;
		$e2=1-(1-1/$f_1)*(1-1/$f_1); 
		$ro=$a/sqrt(1-$e2*sin($Bjtsk)*sin($Bjtsk));
		$x=($ro+$H)*cos($Bjtsk)*cos($Ljtsk);  
		$y=($ro+$H)*cos($Bjtsk)*sin($Ljtsk);  
		$z=((1-$e2)*$ro+$H)*sin($Bjtsk);

		/* Pravoúhlé souřadnice v WGS-84*/
		$dx=570.69; 
		$dy=85.69; 
		$dz=462.84; 
		$wz=-5.2611/3600*M_PI/180;
		$wy=-1.58676/3600*M_PI/180;
		$wx=-4.99821/3600*M_PI/180; 
		$m=3.543*pow(10,-6); 
		$xn=$dx+(1+$m)*($x+$wz*$y-$wy*$z); 
		$yn=$dy+(1+$m)*(-$wz*$x+$y+$wx*$z); 
		$zn=$dz+(1+$m)*($wy*$x-$wx*$y+$z);
		
		/* Geodetické souřadnice v systému WGS-84*/
		$a=6378137.0; 
		$f_1=298.257223563;
		$a_b=$f_1/($f_1-1); 
		$p=sqrt($xn*$xn+$yn*$yn); 
		$e2=1-(1-1/$f_1)*(1-1/$f_1);
		$theta=atan($zn*$a_b/$p); 
		$st=sin($theta); 
		$ct=cos($theta);
		$t=($zn+$e2*$a_b*$a*$st*$st*$st)/($p-$e2*$a*$ct*$ct*$ct);
		$B=atan($t);  
		$L=2*atan($yn/($p+$xn));  
		$H=sqrt(1+$t*$t)*($p-$a/sqrt(1+(1-$e2)*$t*$t));

		/* Formát výstupních hodnot */   
		$B=$B/M_PI*180;                   
		//$sirka="N";
		if ($B<0){
			$B=-$B; 
			//$sirka="S";
		}
		
		$L=$L/M_PI*180;  
		//$delka="E";         
		if ($L<0){
			$L=-$L; 
			//$delka="W";
		}
		
		return array
				('y' => $B,
					'x' => $L
				);
		
		$stsirky=floor($B);  
		$B=($B-$stsirky)*60; 
		$minsirky=floor($B);
		$B=($B-$minsirky)*60; 
		$vtsirky=round($B*1000)/1000;
		//$sirka=$sirka+$stsirky+"°"+$minsirky+"'"+$vtsirky;

		
		$stdelky=floor($L);  
		//$L=($L-$stdelky)*60; 
		$mindelky=floor($L);
		$L=($L-$mindelky)*60; 
		$vtdelky=round($L*1000)/1000;
		//$delka=$delka+$stdelky+"°"+$mindelky+"'"+$vtdelky;
		
		$gps = $stsirky.' '.$minsirky.' '.$vtsirky . ' '.$stdelky.' '.$mindelky.' '.$vtdelky;

		return $gps;
	}
	
	public function select_list_with_adm($fee_group_id = NULL)
	{
		$where = array('adm_code IS NOT' => NULL);
		
		if ($fee_group_id)
			$where['fee_group_id'] = (int) $fee_group_id;
		
		$address_points = $this->where($where)
			->join('streets', 'streets.id', 'address_points.street_id', 'LEFT')
			->join('towns', 'towns.id', 'address_points.town_id', 'LEFT')
			->select('address_points.id', 'name', 'street', 'CAST(street_number AS signed) AS street_number', 'town', 'quarter', 'zip_code')
			->orderby(array('town' => 'ASC', 'quarter' => 'ASC', 'street_number' => 'ASC'))
			->find_all();
		
		$list = [];
		
		foreach ($address_points as $address_point)
		{
			$list[$address_point->id] = self::str(
				$address_point->name,
				$address_point->street,
				$address_point->street_number,
				$address_point->town,
				$address_point->quarter,
				$address_point->zip_code
			);
		}
		
		return $list;
	}
}
