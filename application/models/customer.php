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
 * Customer model
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $member_id
 * @property string $name
 * @property string $email
 * @property string $phone
 * @property string $username
 * @property string $temp_password
 * @property string $password
 * @property boolean $enabled
 * @property boolean $validated
 * 
 * @property Member_Model $member
 * @property ORM_iterator $customer_requests
 * @property ORM_iterator $email_queues
 */
class Customer_Model extends ORM
{
	protected $has_one = array
	(
		'member'
	);

	protected $has_many = array
	(
		'customer_requests',
		'email_queues'
	);
	
	/**
	 * Returns all accounts
	 * 
	 * @return ORM_iterator
	 */
	public function get_all_accounts($sql_offset = 0, $limit_results = 40, $order_by = 'id', 
		$order_by_direction = 'DESC', $filter_form = NULL)
	{
		$where = '';

		if($filter_form)
		{
			$where = 'WHERE ' . $filter_form;
		}

		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT c.id, c.member_id, m.name as member_name, c.name, c.username, c.enabled, c.email, c.phone
				FROM customers c
				LEFT JOIN members m ON m.id = c.member_id
			) as tab
			$where
			ORDER BY $order_by $order_by_direction
			LIMIT $sql_offset, $limit_results	
		");
	}

	/**
	 * Returns all customer logs
	 * 
	 * @param int $customer_id
	 * @param int $sql_offset
	 * @param int $limit_result
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $filter_sql
	 * 
	 */
	public function get_all_logs($customer_id, $sql_offset = 0, $limit_result = 20, $order_by = 'create_date',
		$order_by_direction = 'DESC', $filter_sql = NULL)
	{
		$where = '';

		if($filter_sql)
		{
			$where = 'AND ' . $filter_sql;
		}

		if(strtoupper($order_by_direction) !== 'ASC')
		{
			$order_by_direction = 'DESC';
		}
		else
		{
			$order_by_direction = "ASC";
		}

		return $this->db->query("
			SELECT *
			FROM customer_authentications ca
			WHERE customer_id = ? $where
			ORDER BY $order_by $order_by_direction
			LIMIT $sql_offset, $limit_result
		", array($customer_id));
	}

	/**
	 * Returns all customer logs
	 * 
	 * @param string $filter_sql
	 * 
	 */
	public function count_all_logs($customer_id, $filter_sql = NULL)
	{
		$where = '';

		if($filter_sql)
		{
			$where = 'AND ' . $filter_sql;
		}

		return $this->db->query("
			SELECT COUNT(*) as count
			FROM customer_authentications ca
			WHERE customer_id = ? $where
		", array($customer_id))->current()->count;
	}

	/**
	 * Returns count of all accounts
	 * 
	 * @return ORM_iterator
	 */
	public function count_all_accounts($filter_form = NULL)
	{
		$where = '';

		if($filter_form)
		{
			$where = 'WHERE ' . $filter_form;
		}

		return $this->db->query("
			SELECT COUNT(*) as count
			FROM (
				SELECT c.id, c.member_id, m.name as member_name, c.name, c.username, c.enabled, c.email, c.phone
				FROM customers c
				LEFT JOIN members m ON m.id = c.member_id
			) as tab
			$where
		")->current()->count;
	}
	
	/**
	 * Returns all members accounts
	 * 
	 * @param int $member_id
	 * 
	 * @return ORM_iterator
	 */
	public function get_all_member_accounts($member_id)
	{
		return $this->db->query("
			SELECT *
			FROM customers
			WHERE member_id = ?
		", array($member_id));
	}
	
	/**
	 * Returns all unassgned members for adding new accounts
	 * - ONLY MEMBERS WITH APPROVED EMAIL AND PHONE
	 * 
	 * @return ORM_iterator
	 */
	public function get_all_unassigned_members()
	{
		$data = $this->db->query('
			SELECT DISTINCT m.id, m.name
			FROM members m
			LEFT JOIN customers c ON c.member_id = m.id
			JOIN users u ON u.member_id = m.id
			JOIN users_contacts uc ON uc.user_id = u.id AND uc.verified IS NOT NULL AND uc.verified != 0
			JOIN contacts con ON con.id = uc.contact_id AND con.type = 20
			JOIN users_contacts uc1 ON uc1.user_id = u.id AND uc1.verified IS NOT NULL AND uc1.verified != 0
			JOIN contacts con1 ON con1.id = uc1.contact_id AND con1.type = 21
			WHERE c.id IS NULL
			ORDER BY name
		');

		return arr::from_objects($data);
	}

	/**
	 * Returns customer for given email
	 * 
	 * @param string $email
	 * 
	 * @return Customer_Model
	 */
	public function find_by_email($email)
	{
		$t = $this->db->query('
			SELECT id
			FROM customers
			WHERE email LIKE ?
		', array($email))->current();

		if($t)
		{
			return new Customer_Model($t->id);
		}
		else
		{
			return new Customer_Model();
		}
	}

	/**
	 * Checks, if given email is assigned to customer group (by member)
	 * 
	 * @param string $email
	 * 
	 * @return bool|null
	 */
	public function check_customer_email($email)
	{
		if(!$this->id)
		{
			return null;
		}

		$t = $this->db->query('
			SELECT id
			FROM customers c
			WHERE member_id != ? AND email LIKE ?
		', array($this->member_id, $email))->current();

		if($t && $t->id)
		{
			return false;
		}

		return True;
	}


	/**
	 * Login function
	 *
	 * @param string $username
	 * @param string $password
	 * @return int
	 */
	public function login_request($username = '', $password = '', $login_temp_password = False)
	{
		if(!$login_temp_password)
		{
			$exists = $this->where(array
				(
					'username' => $username,
					'password' => sha1($password)
				))->find();

			if($exists->id)
			{
				return $exists->id;
			}

			return False;
		}
		else
		{
			$exists = $this->where(array
			(
				'username' => $username,
				'temp_password' => sha1($password)
			))
			->find();

			if($exists->id)
			{
				return $exists->id;
			}

			return False;
		}
	}
}
