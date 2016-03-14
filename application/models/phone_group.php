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
 * Phone Groups
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $member_id
 * @property Member_model $member
 * @property string $name
 * @property integer $type
 * @property ORM_Iterator $contacts
 */
class Phone_group_Model extends ORM
{	
    protected $belongs_to = array
	(
		'member',
	);
	
	protected $has_and_belongs_to_many = array
	(
		'phone_groups_contacts' => 'contacts'
	);

	/* Type: company */
	const TYPE_COMPANY = 1;
	/* Type: private */
	const TYPE_PRIVATE = 2;
	
	/**
	* Phone group types
	* 
	* @var array
	*/
	private static $types = array
	(
		self::TYPE_COMPANY => 'Company',
		self::TYPE_PRIVATE => 'Private',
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
	 * Returns translated array with types
	 * 
	 * @author Jan Dubina
	 * @return array 
	 */
	public static function get_types ()
	{
		return array
		(
			self::TYPE_PRIVATE => __('Private'),
			self::TYPE_COMPANY => __('Company'),
		);
	}
	
	/**
	 * Prints object as string
	 * 
	 * @author Michal Kliment
	 * @return string
	 */
	public function __toString()
	{
		return $this->name;
	}
	
	/**
	 * Counts all phone groups
	 *
	 * @param string $filter_sql
	 * @return integer
	 */
	public function count_all_phone_groups($filter_sql = "")
	{
		// optimalization
		if (!empty($filter_sql))
		{
			$where = "WHERE $filter_sql";
		}
		else
		{
			return $this->count_all();
		}
		
		// query
		return $this->db->query("
				SELECT COUNT(*) AS total 
				FROM
				(
					SELECT
						pgr.id, name, member_id, member_name, type
					FROM phone_groups pgr
					LEFT JOIN
					(
						SELECT id, name as member_name
						FROM members ms
					) m
					ON m.id = pgr.member_id
				) pg
				$where
			")->current()->total;
	}
	
	
	/**
	 * Returns ORM_Iterator of all phone groups
	 * 
	 * @author Jan Dubina
	 * @param $limit_from
	 * @param $limit_results
	 * @param $order_by
	 * @param $order_by_direction
	 * @return Mysql_Result
	 */
	public function get_all_phone_groups(
			$limit_from = 0, $limit_results = 50,
			$order_by = 'id', $order_by_direction = 'ASC', 
			$filter_sql = '')
	{
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}
		
		$where = '';

		if ($filter_sql != '')
			$where = "WHERE $filter_sql";
		
		// query
		return $this->db->query("
				SELECT * 
				FROM
				(
					SELECT
						pgr.id, name, member_id, member_name, type
					FROM phone_groups pgr
					LEFT JOIN
					(
						SELECT id, name as member_name
						FROM members ms
					) m
					ON m.id = pgr.member_id
				) pg
				$where
				ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
			");
	}
	
	/**
	 * Returns ORM_Iterator of members phone groups
	 * 
	 * @author Jan Dubina
	 * @param $member_id
	 * @param $limit_from
	 * @param $limit_results
	 * @param $order_by
	 * @param $order_by_direction
	 * @return Mysql_Result
	 */
	public function get_members_phone_groups($member_id)
	{
		// query
		return $this->db->query("
				SELECT * 
				FROM
				(
					SELECT pgr.id, name, member_id, member_name, type 
					FROM phone_groups pgr
					LEFT JOIN
					(
						SELECT id, name as member_name
						FROM members ms
					) m
					ON m.id = pgr.member_id
				) pg
				WHERE member_id = ?
			", $member_id);
	}
	
	/**
	 * Returns phone numbers assigned to phone group
	 * 
	 * @author Jan Dubina
	 * @param integer $phone_group_id
	 * @return Mysql_Result
	 */
	public function get_numbers_in_group($phone_group_id)
	{
		// query
		return $this->db->query("
				SELECT c.id, c.value AS number, 
					CONCAT_WS(' ', u.name, u.surname) AS name,
					u.id AS user_id
				FROM phone_groups_contacts pgc
				LEFT JOIN contacts c
				ON pgc.contact_id = c.id
				LEFT JOIN users_contacts uc
				ON c.id = uc.contact_id
				LEFT JOIN users u
				ON u.id = uc.user_id
				WHERE pgc.phone_group_id = ?
		", $phone_group_id);
	}
	
	
	/**
	 * Get all phone numbers not assigned to any group
	 * 
	 * @return Mysql_result
	 */
	public function get_all_phone_numbers_without_group()
	{
		return $this->db->query("
				SELECT c.id, 
					CONCAT(c.value, ' (', CONCAT_WS(' ', u.name, u.surname), ')') AS number
				FROM contacts c
				LEFT JOIN phone_groups_contacts pgc
				ON pgc.contact_id = c.id
				LEFT JOIN users_contacts uc
				ON c.id = uc.contact_id
				LEFT JOIN users u
				ON u.id = uc.user_id
				WHERE c.type = ? AND phone_group_id IS NULL AND uc.user_id IS NOT NULL
				ORDER BY c.value
		", Contact_Model::TYPE_PHONE);
	}
	
	/**
	 * Returns all phone group names by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_names ($like)
	{
		return $this->db->query("
			SELECT DISTINCT name
			FROM phone_groups
			WHERE name LIKE ".$this->db->escape("%$like%"));
	}
	
	/**
	 * Returns all member names associated with phone groups by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_member_names ($like)
	{
		return $this->db->query("
			SELECT DISTINCT m.name
			FROM phone_groups pg
			LEFT JOIN members m
			ON m.id = pg.member_id
			WHERE m.name LIKE ".$this->db->escape("%$like%"));
	}
	
	/**
	 * Returns select list with phone groups
	 * 
	 * @author Michal Kliment
	 * @param integer $member_id Returns only groups for given member (optional)
	 * @return array
	 */
	public function select_member_list($member_id = NULL)
	{
		$list = array();
		
		if ($member_id)
		{
			$phone_groups = $this->orderby('name')
				->where('member_id', $member_id)
				->find_all();
		}
		else
		{
			$phone_groups = $this->orderby('name')
				->find_all();
		}
		
		foreach ($phone_groups as $phone_group)
		{
			$list[$phone_group->id] = (string) $phone_group;
		}
		
		return $list;
	}
}
