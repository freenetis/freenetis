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
 * @property string $name
 * @property string $description
 * @property string $active_since
 * @property string $active_until
 * @property integer $minimum_duration
 * @property integer $maximum_duration
 * @property integer $free_storno
 * @property integer $default_order_id
 * @property Order_Model $default_order
 * @property integer $default_invoicing_type
 * @property integer $default_invoicing_period
 * @property integer $default_due_days
 * @property integer $default_account_assignment_id
 * @property integer $default_invoicing_with_date
 * @property integer $default_invoicing_with_number
 * @property integer $default_invoicing_grouped
 * @property integer $default_speed_class_id
 * @property Speed_class_Model $default_speed_class
 * @property float $amount
 * @property integer $benefit_duration
 * @property integer $benefit_amount
 * @property integer $invoicing_start
 * @property string $create_date
 * @property bool $visibility
 * 
 */
class Customer_service_Model extends ORM
{
	protected $belongs_to = array
	(
		'default_order' => 'order',
		'default_speed_class' => 'speed_class'
	);

	/**
	 * Invoicing start types
	 * 
	 * Indicates, when to start invoice new service after activation
	 */
	const S_TYPE_IMMEDIATELY = 1;
	const S_TYPE_NEW_MONTH = 2;

	/**
	 * Valid start types
	 */
	private static $enum_s_types = array
	(
		self::S_TYPE_IMMEDIATELY => 'Immediately',
		self::S_TYPE_NEW_MONTH => 'First day in next month'
	);

	/**
	 * Returns all valid start types
	 * 
	 * @return array
	 */
	public static function get_all_invoicing_start_types()
	{
		return self::$enum_s_types;
	}

	/**
	 * Returns all valid start types
	 * 
	 * @param int $type
	 * 
	 * @return array
	 */
	public static function get_enum_invoicing_start_type($type)
	{
		if(!array_key_exists($type, self::$enum_s_types))
		{
			return NULL;
		}

		return __(self::$enum_s_types[$type]);
	}

	/**
	 * Returns service default price
	 * 
	 * @return float|null
	 */
	public function get_sum_price()
	{
		if(!$this || !$this->id)
		{
			return null;
		}

		$service_fees_model = new Customer_service_fee_Model();
		$fees = $service_fees_model->where(
			array
			(
				'type' => Customer_service_fee_Model::TYPE_STARNDARD,
				'customer_service_id' => $this->id
			))
			->find_all();

		$total = 0;
		foreach($fees as $f)
		{
			$total += $f->fee->default_amount ? $f->fee->default_amount : 0;
		}	

		return $total;
	}

	/**
	 * Returns assigned fees
	 * 
	 * @param int $fee_type
	 */
	public function get_active_fees($fee_type = Customer_service_fee_Model::TYPE_STARNDARD)
	{
		if(!$this->id || !Customer_service_fee_Model::is_valid($fee_type))
		{
			return NULL;
		}

		return $this->db->query('
			SELECT f.*, CONCAT(f.name, " (", f.default_amount, " Kč)") as name
			FROM fees f
			JOIN customer_service_fees c ON c.fee_id = f.id AND c.customer_service_id = ? AND c.type = ?
		', array($this->id, $fee_type));
	}

	/**
	 * Returns all customer services which can be ordered
	 * 
	 * @param int customer_id
	 * 
	 * @return ORM_iterator
	 */
	public function get_customer_avail_services($customer_id)
	{
		$customer = new Customer_Model($customer_id);

		if(!$customer->id)
		{
			return null;
		}

		return $this->db->query('
			SELECT cs.*, 1 as available
			FROM customer_services cs
			LEFT JOIN 
			(
				SELECT * 
				FROM customer_service_fees
				WHERE type = ?
				GROUP BY customer_service_id
			) as t ON t.customer_service_id = cs.id
			WHERE t.type IS NULL AND visibility = 1
				AND (? BETWEEN active_since AND active_until OR (? > active_since AND active_until IS NULL))

			UNION

			SELECT *
			FROM (
				SELECT cs.*,
				CASE WHEN MAX(CASE WHEN t2.id IS NULL THEN 1 ELSE 0 END) = 0
						THEN MAX(t2.id)
				END as available
				FROM customer_services cs
				JOIN 
				(
					SELECT *
					FROM customer_service_fees
					WHERE type = ?
				) as t ON t.customer_service_id = cs.id
				LEFT JOIN (
					SELECT *
					FROM members_fees
					WHERE member_id = ?
				) as t2 ON t2.fee_id = t.fee_id
				WHERE visibility = 1 AND (? BETWEEN active_since AND active_until OR (? > active_since AND active_until IS NULL))
				GROUP BY cs.id
			) as t1
			WHERE available IS NOT NULL
		', array
		(
			Customer_service_fee_Model::TYPE_REQUIREMENT, 
			date('Y-m-d H:i:s'),
			date('Y-m-d H:i:s'), 
			Customer_service_fee_Model::TYPE_REQUIREMENT, 
			$customer->member_id,
			date('Y-m-d H:i:s'),
			date('Y-m-d H:i:s')
		));
	}

	/**
	 * Returns all customer services
	 */
	public function get_all_services($sql_offset = 0, $limit_results = 40, $order_by = 'id', $order_by_direction = 'ASC', $filter_sql = NULL)
	{
		$where = '';
		if($filter_sql)
		{
			$where = 'WHERE ' . $filter_sql;
		}

		return $this->db->query("
			SELECT *
			FROM customer_services cs
			LEFT JOIN (
				SELECT customer_service_id, COUNT(customer_service_id) as assigned_fees
				FROM customer_service_fees
				WHERE type = ?
				GROUP BY customer_service_id
				) as a ON a.customer_service_id = cs.id
			LEFT JOIN (
				SELECT customer_service_id, COUNT(customer_service_id) as required_fees
				FROM customer_service_fees
				WHERE type = ?
				GROUP BY customer_service_id
				) as b ON b.customer_service_id = cs.id
			$where
			ORDER BY $order_by $order_by_direction
			LIMIT $sql_offset, $limit_results
		", array(Customer_service_fee_Model::TYPE_STARNDARD, Customer_service_fee_Model::TYPE_REQUIREMENT));
	}

	/**
	 * Returns count of all customer services
	 */
	public function count_all_services($filter_sql = NULL)
	{
		$where = '';
		if($filter_sql)
		{
			$where = 'WHERE ' . $filter_sql;
		}

		return $this->db->query("
			SELECT COUNT(*) as count
			FROM customer_services cs
			LEFT JOIN (
				SELECT customer_service_id, COUNT(customer_service_id) as assigned_fees
				FROM customer_service_fees
				WHERE type = ?
				GROUP BY customer_service_id
				) as a ON a.customer_service_id = cs.id
			LEFT JOIN (
				SELECT customer_service_id, COUNT(customer_service_id) as required_fees
				FROM customer_service_fees
				WHERE type = ?
				GROUP BY customer_service_id
				) as b ON b.customer_service_id = cs.id
			$where
		", array(Customer_service_fee_Model::TYPE_STARNDARD, Customer_service_fee_Model::TYPE_REQUIREMENT))
			->current()->count;
	}

	/**
	 * Checks, if given customer has all conditional fees
	 * 
	 * @param int $customer_id
	 * 
	 * @return boolean
	 */
	public function has_customer_cond_fees($customer_id)
	{
		$customer = new Customer_Model($customer_id);

		if(!$customer->id || !$this->id)
		{
			return NULL;
		}

		$fees = $this->db->query('
			SELECT csf.*, t.id as tid
			FROM customer_service_fees csf
			LEFT JOIN 
			(
				SELECT id, fee_id
				FROM members_fees
				WHERE member_id = ? AND ? BETWEEN activation_date AND deactivation_date
			) as t ON t.fee_id = csf.fee_id
			WHERE csf.customer_service_id = ? AND type = ?
		', array($customer->member_id, date('Y-m-d H:i:s'), $this->id, Customer_service_fee_Model::TYPE_REQUIREMENT));

		foreach($fees as $f)
		{
			if(!$f->tid)
			{
				return FALSE;
			}
		}

		return TRUE;
	}

	/**
	 * Checks, if service is active for given customer
	 * 
	 * @param int $customer_id
	 * 
	 * @return boolean
	 */
	public function is_active_for_customer($customer_id)
	{
		$customer = new Customer_Model($customer_id);

		if(!$customer->id)
		{
			return FALSE;
		}

		$data = $this->db->query('
			SELECT *
			FROM members_fees mf
			JOIN members_fee_customer_services mfcs ON mfcs.id = mf.service_id 
			WHERE member_id = ? AND mfcs.customer_service_id = ?
				AND ? BETWEEN activation_date AND deactivation_date
		', array($customer->member_id, $this->id, date('Y-m-d H:i:s')));

		return count($data) > 0;
	}

	/**
	 * Checks, if service will be active in future for given customer
	 * 
	 * @param int $customer_id
	 * 
	 * @return int - Count of days 
	 */
	public function active_in_future($customer_id)
	{
		$customer = new Customer_Model($customer_id);

		if(!$customer->id)
		{
			return FALSE;
		}

		$data = $this->db->query('
			SELECT *
			FROM members_fees mf
			JOIN members_fee_customer_services mfcs ON mfcs.id = mf.service_id
			WHERE member_id = ? AND mfcs.customer_service_id = ?
				AND activation_date > ?
			ORDER BY activation_date ASC
		', array($customer->member_id, $this->id, date('Y-m-d H:i:s')));

		if(!count($data))
		{
			return 0;
		}

		$r = $data[0];

		$diff = strtotime($r->activation_date) - strtotime('now');

		return round($diff / (3600*24));
	}

	/**
	 * Returns all active members fees for current customer_service
	 */
	public function get_all_service_members_fees()
	{
		return $this->db->query('
			SELECT mf.*, mfcs.name, mfcs.customer_service_id, m.name as member_name
			FROM members_fees mf
			JOIN members_fee_customer_services mfcs ON mfcs.id = mf.service_id
			JOIN members m ON m.id = mf.member_id
			WHERE mfcs.customer_service_id = ?
			GROUP BY mf.member_id, mf.service_id
		', array($this->id));
	}

	/**
	 * Checks, if service is self-activable by given customer
	 * Checks, if some of new fees is not yet active for customer
	 * 
	 * @param int $customer_id
	 * 
	 * @return boolean
	 */
	public function is_self_activable_by_customer($customer_id)
	{
		$customer = new Customer_Model($customer_id);

		if(!$customer->id)
		{
			return NULL;
		}

		$new_fee_ids = ORM::factory('customer_service_fee')->where(
			array
			(
				'customer_service_id' => $this->id,
				'type' => Customer_service_fee_Model::TYPE_STARNDARD
			))
			->select_list('id', 'fee_id');

		$data = $this->db->query('
			SELECT *
			FROM members_fees
			WHERE member_id = ? AND fee_id IN (' . implode(",", $new_fee_ids) . ') 
				AND ? BETWEEN activation_date AND deactivation_date
		', array($customer->member_id, date('Y-m-d H:i:s')));

		return count($data) == 0;
	}
}
