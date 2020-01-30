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
 * Descriptions of Phone_invoice_Model
 *
 * @author Ondřej Fibich
 * @package Model
 *
 * @property integer $id
 * @property Date $billing_period_from
 * @property Date $billing_period_to
 * @property string $specific_symbol
 * @property Date $date_of_issuance
 * @property string $variable_symbol
 * @property string $specific_symbol
 * @property boolean $locked
 * @property ORM_Iterator $phone_invoice_users
 */
class Phone_invoice_Model extends ORM
{
	const TYPE_VODAFONE = 1;
	const TYPE_VOIPEX = 2;
	
	protected $has_many = array
	(
		'phone_invoice_users'
	);
	
	private static $invoice_types = array
	(
		self::TYPE_VODAFONE => 'Vodafone',
		self::TYPE_VOIPEX => 'VoIPEX',
	);
	
	public static function get_invoice_types()
	{
		return array_map('__', self::$invoice_types);
	}
	
	/**
	 * Prints object as string
	 * 
	 * @author Michal Kliment
	 * @return string
	 */
	public function __toString()
	{
		return __('Phone invoice') . ' (' . $this->id . ')';
	}
	
	public function is_lockable()
	{
		$unassigned_phone_invoice_user = $this
			->get_unassigned_phone_invoice_user();
		
		return ($unassigned_phone_invoice_user->id == 0);
	}
	
	public function is_unlockable()
	{
		$unlockable = TRUE;
		
		foreach ($this->phone_invoice_users as $phone_invoice_user)
		{
			if (!$phone_invoice_user->is_unlockable())
				$unlockable = FALSE;
		}
		
		return $unlockable;
	}

	/**
	 * Tests if company users have paid for invoice
	 *
	 * @return bool
	 */
	public function is_paid_company()
	{
		if (!$this->id)
		{
			return FALSE;
		}
		
		return $this->db->query("
			SELECT COUNT(*) AS count
			FROM phone_invoice_users piu
			LEFT JOIN phone_groups_contacts pgc
			ON pgc.contact_id = piu.contact_id
			LEFT JOIN phone_groups pg
			ON pg.id = pgc.phone_group_id
			WHERE phone_invoice_id = ? AND transfer_id IS NOT NULL 
					AND pg.type = ?
		", $this->id, Phone_group_Model::TYPE_COMPANY)->current()->count > 0;
	}
	
	/**
	 * Tests if private users have paid for invoice
	 *
	 * @return bool
	 */
	public function is_paid_private()
	{
		if (!$this->id)
		{
			return FALSE;
		}
		
		return $this->db->query("
			SELECT COUNT(*) AS count
			FROM phone_invoice_users piu
			LEFT JOIN phone_groups_contacts pgc
			ON pgc.contact_id = piu.contact_id
			LEFT JOIN phone_groups pg
			ON pg.id = pgc.phone_group_id
			WHERE phone_invoice_id = ? AND invoice_id IS NOT NULL 
					AND pg.type = ?
		", $this->id, Phone_group_Model::TYPE_PRIVATE)->current()->count > 0;
	}
	
	/**
	 * Tests if invoice has any company group
	 *
	 * @return bool
	 */
	public function has_company_group()
	{
		if (!$this->id)
		{
			return FALSE;
		}
		
		return $this->db->query("
			SELECT COUNT(*) AS count
			FROM phone_invoices pi
			LEFT JOIN phone_invoice_users piu
			ON piu.phone_invoice_id = pi.id
			LEFT JOIN phone_groups_contacts pgc
			ON pgc.contact_id = piu.contact_id
			LEFT JOIN phone_groups pg 
			ON pg.id = pgc.phone_group_id
			WHERE phone_invoice_id = ? AND pg.type = ?
		", $this->id, Phone_group_Model::TYPE_COMPANY)->current()->count > 0;
	}
	
	/**
	 * Tests if invoice has any private group
	 *
	 * @return bool
	 */
	public function has_private_group()
	{
		if (!$this->id)
		{
			return FALSE;
		}
		
		return $this->db->query("
			SELECT COUNT(*) AS count
			FROM phone_invoices pi
			LEFT JOIN phone_invoice_users piu
			ON piu.phone_invoice_id = pi.id
			LEFT JOIN phone_groups_contacts pgc
			ON pgc.contact_id = piu.contact_id
			LEFT JOIN phone_groups pg 
			ON pg.id = pgc.phone_group_id
			WHERE phone_invoice_id = ? AND pg.type = ?
		", $this->id, Phone_group_Model::TYPE_PRIVATE)->current()->count > 0;
	}
	
	/**
	 * Tests if invoice has unassigned phone numbers
	 *
	 * @return bool
	 */
	public function has_unassigned_numbers()
	{
		if (!$this->id)
		{
			return FALSE;
		}
		
		return $this->db->query("
			SELECT COUNT(*) AS count
			FROM phone_invoices pi
			LEFT JOIN phone_invoice_users piu
			ON piu.phone_invoice_id = pi.id
			LEFT JOIN phone_groups_contacts pgc
			ON pgc.contact_id = piu.contact_id
			WHERE phone_invoice_id = ? AND pgc.phone_group_id IS NULL
		", $this->id)->current()->count > 0;
	}
	
    /**
     * Test if invoice is not in database already
	 * 
     * @return bool
     */
    public function is_unique()
	{
		return ($this->db->query("
			SELECT COUNT(*) AS count FROM `phone_invoices` 
			WHERE billing_period_from = ? 
				AND billing_period_to = ? 
				AND specific_symbol = ? 
				AND variable_symbol = ?;
		", array(
			$this->billing_period_from,
			$this->billing_period_to,
			$this->specific_symbol,
			$this->variable_symbol,
		))->current()->count <= 0);
	}

    /**
     * Return al phone invoicces
	 * 
	 * @param integer $limit_from
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
     * @return Mysql_Result
     */
    public function get_all_phone_invoices(
		$limit_from = NULL,
		$limit_results = NULL,
		$order_by = NULL,
		$order_by_direction = NULL,
		$filter_sql = ''
	)
    {
		$limit = '';
		
		if (!is_null($limit_from) && !is_null($limit_results))
			$limit = 'LIMIT ' . intval($limit_from) . ', ' . intval ($limit_results);
		
		$order = '';
		
		if (!is_null($order_by) && !is_null($order_by_direction))
			$order = 'ORDER BY '.$this->db->escape_column($order_by).' '.$order_by_direction;
		
		$where = '';
		if ($filter_sql != '')
			$where = 'WHERE ' . $filter_sql;
		
		// query
		return $this->db->query("
				SELECT *
				FROM
				(
					SELECT
						pi.id,
						pi.date_of_issuance,
						pi.billing_period_from,
						pi.billing_period_to,
						pi.variable_symbol,
						pi.specific_symbol,
						pi.locked,
						pi.type,
						SUM(IFNULL(piui.price,0)) AS price,
						SUM(IFNULL(piui.price,0) * vr.vat_rate) AS vat,
						SUM(IFNULL(piui.price,0) * (1 + vr.vat_rate)) AS price_vat
					FROM phone_invoices pi
					LEFT JOIN phone_invoice_users piu ON piu.phone_invoice_id = pi.id
					LEFT JOIN phone_invoice_user_items piui ON piui.phone_invoice_user_id = piu.id
					LEFT JOIN vat_rates vr ON piui.vat_rate_id = vr.id
					GROUP BY pi.id
				) pi
				$where
				$order
				$limit
		");
    }
	
	public function count_all_phone_invoices($filter_sql = '')
    {
		return $this
			->get_all_phone_invoices(NULL, NULL, NULL, NULL, $filter_sql)
			->count();
    }
	
	/**
	 * Returns Phone_invoice_user_Model object for unassigned pays
	 * 
	 * @author Michal Kliment
	 * @return Phone_invoice_user_Model
	 */
	public function get_unassigned_phone_invoice_user()
	{	
		return ORM::factory('phone_invoice_user')
			->where(array
			(
				'phone_invoice_id' => $this->id,
				'contact_id IS' => NULL
			))
			->find();
	}
	
	public function get_total_prices($phone_invoice_id = NULL)
	{
		if (!$phone_invoice_id && $this->id)
			$phone_invoice_id = $this->id;
		
		return $this->db->query("
			SELECT 
				SUM(IFNULL(piui.price,0)) AS price,
				SUM(IFNULL(piui.price,0) * vr.vat_rate) AS vat,
				SUM(IFNULL(piui.price,0) * (1 + vr.vat_rate)) AS price_vat
			FROM phone_invoices pi
			LEFT JOIN phone_invoice_users piu ON piu.phone_invoice_id = pi.id
			LEFT JOIN phone_invoice_user_items piui ON piui.phone_invoice_user_id = piu.id
			LEFT JOIN vat_rates vr ON piui.vat_rate_id = vr.id
			WHERE pi.id = ?
		", $phone_invoice_id)->current();
	}

	public function get_vat_rate_prices($phone_invoice_id = NULL)
	{
		if (!$phone_invoice_id && $this->id)
			$phone_invoice_id = $this->id;
		
		return $this->db->query("
			SELECT
				vr.name,
				vat_rate_perc,
				SUM(IFNULL(piui.price,0)) AS price,
				SUM(IFNULL(piui.price,0) * vr.vat_rate) AS vat,
				SUM(IFNULL(piui.price,0) * (1 + vr.vat_rate)) AS price_vat
			FROM phone_invoices pi
			LEFT JOIN phone_invoice_users piu ON piu.phone_invoice_id = pi.id
			LEFT JOIN phone_invoice_user_items piui ON piui.phone_invoice_user_id = piu.id
			LEFT JOIN vat_rates vr ON piui.vat_rate_id = vr.id
			WHERE pi.id = ?
			GROUP BY vr.id
			ORDER BY vr.vat_rate_perc DESC
		", $phone_invoice_id);
	}
	
	public function check_exists_invoice($date_from, $date_to, $type)
	{
		return $this->db->query
		("
			SELECT billing_period_from, billing_period_to
			FROM phone_invoices
			WHERE billing_period_from = '$date_from' && billing_period_to = '$date_to' && type = $type
		")->count();
	}
	
	public static function get_invoice_type ($type)
	{
		if (isset(self::$invoice_types[$type]))
			return __(self::$invoice_types[$type]);
		else
			return $type;
	}
}
