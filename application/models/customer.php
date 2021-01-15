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
				SELECT c.id, c.member_id, m.name as member_name, c.name, c.username, c.enabled
				FROM customers c
				LEFT JOIN members m ON m.id = c.member_id
			) as tab
			$where
			ORDER BY $order_by $order_by_direction
			LIMIT $sql_offset, $limit_results	
		");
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
				SELECT c.id, c.member_id, m.name as member_name, c.name, c.username, c.enabled
				FROM customers c
				LEFT JOIN members m ON m.id = c.member_id
			) as tab
			$where
		")->current()->count;
	}
	
	/**
	 * Returns all unassgned members for adding new accounts
	 * 
	 * @return ORM_iterator
	 */
	public function get_all_unassigned_members()
	{
		$data = $this->db->query('
			SELECT m.id, m.name
			FROM members m
			LEFT JOIN customers c ON c.member_id = m.id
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

	/**
	 * Returns customer emails
	 * 
	 * @return array|null
	 */
	public function get_emails()
	{
		if(!$this->id)
		{
			return null;
		}

		$emails = explode(';', $this->email);
		$res = [];

		foreach($emails as $e)
		{
			if($e && $e !== '')
			{
				$res[] = $e;
			}
		}

		return $res;
	}
}
