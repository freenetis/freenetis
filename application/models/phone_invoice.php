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
 * @property double $total_price
 * @property double $tax
 * @property double $vat_rate_id
 * @property Vat_rate_Model $vat_rate
 * @property boolean $locked
 * @property ORM_Iterator $phone_invoice_users
 */
class Phone_invoice_Model extends ORM
{

    protected $has_many = array('phone_invoice_users');
	protected $belongs_to = array('vat_rate');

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
				AND variable_symbol = ? 
				AND date_of_issuance = ?;
		", array(
			$this->billing_period_from,
			$this->billing_period_to,
			$this->specific_symbol,
			$this->variable_symbol,
			$this->date_of_issuance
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
			$limit_from = 0, $limit_results = 20,
			$order_by = 'billing_period_from',
			$order_by_direction = 'desc')
    {
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}
		// query
		return $this->db->query("
				SELECT pi.id, date_of_issuance, billing_period_from,
					billing_period_to, variable_symbol, specific_symbol,
					(total_price+tax) AS price, pi.locked,
					COUNT(DISTINCT pg.id) AS comments_count,
					GROUP_CONCAT(DISTINCT pg.name ORDER BY  pg.name SEPARATOR '\n') AS comments
				FROM phone_invoices pi
				LEFT JOIN phone_invoice_users piu ON piu.phone_invoice_id = pi.id
				LEFT JOIN phone_groups_contacts pgc ON pgc.contact_id = piu.contact_id
				LEFT JOIN phone_groups pg ON pg.id = pgc.phone_group_id
				GROUP BY pi.id
				ORDER BY ".$this->db->escape_column($order_by)." $order_by_direction
				LIMIT ".intval($limit_from).", ".intval($limit_results)."
		");
    }

}
