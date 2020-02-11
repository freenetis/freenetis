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
 * Descriptions of Phone_invoice_user_Model
 *
 * @author Ondřej Fibich
 * @package Model
 *
 * @property integer $id
 * @property integer $contact_id
 * @property Contact_Model $contact
 * @property integer $phone_invoice_id
 * @property Phone_invoice_Model $phone_invoice
 * @property integer $phone_group_id
 * @property Phone_group_Model $phone_group
 * @property integer $transfer_id
 * @property Transfer_Model $transfer
 * @property integer $invoice_id
 * @property Invoice_Model $invoice
 * @property boolean $locked
 * @property ORM_Iterator $phone_invoice_user_items
 */
class Phone_invoice_user_Model extends ORM
{
	protected $belongs_to = array
	(
		'contact',
		'phone_invoice',
		'phone_group',
		'transfer',
		'invoice',
	);

	protected $has_many = array
	(
		'phone_invoice_user_items',
	);

	protected $has_and_belongs_to_many = array
	(
		'invoice_items'
	);

	public function __toString()
	{
		if ($this->contact_id)
		{
			$str = $this->contact->value;

			$user = $this->contact->users->current();

			if ($user && $user->id)
				$str .= ' (' . $user->surname . ' ' . $user->name . ')';
		}
		else
			$str = __('Unassigned pays');

		return $str;
	}

	public function is_editable()
	{
		return (!$this->locked && $this->contact_id);
	}

	public function is_unlockable()
	{
		return (count($this->invoice_items) == 0);
	}

	/**
	 * Returns all items in given interval to invoicing
	 *
	 * @author Michal Kliment
	 * @param date $start_date
	 * @param date $end_date
	 * @param integer $members_fee_id
	 * @return MySQL_Iterator
	 */
	public function get_all_items_to_invoicing($start_date, $end_date, $members_fee_id = NULL)
	{
		$where = "";

		if ($members_fee_id)
			$where .= " AND mf.id = " . intval($members_fee_id);

		return $this->db->query("
			SELECT piu.*
			FROM phone_invoice_users piu
			JOIN phone_invoices pi ON piu.phone_invoice_id = pi.id
			JOIN phone_groups_contacts pgc ON pgc.contact_id = piu.contact_id
			JOIN phone_groups pg ON pgc.phone_group_id = pg.id AND pg.type = ?
			JOIN members_fees mf ON mf.phone_group_id = pg.id AND mf.activation_date <= pi.billing_period_to AND mf.deactivation_date >= pi.billing_period_from
			LEFT JOIN invoice_items_phone_invoice_users iipiu ON iipiu.phone_invoice_user_id = piu.id
			WHERE iipiu.invoice_item_id IS NULL AND pi.billing_period_to >= ? AND pi.billing_period_from <= ? $where
			GROUP BY piu.id
		", array
		(
			Phone_group_Model::TYPE_PRIVATE,
			$start_date,
			$end_date
		));
	}

	public function get_items_sums($private = TRUE)
	{
		return $this->db->query("
			SELECT
				type,
				COUNT(id) AS count,
				ROUND(SUM(price), 2) AS price,
				SEC_TO_TIME(SUM(TIME_TO_SEC(length))) AS length,
				SUM(transfered) AS transfered
			FROM phone_invoice_user_items
			WHERE phone_invoice_user_id = ? AND private = ?
			GROUP BY type
			ORDER BY type
		", array($this->id, $private));
	}

	public function get_total_prices($private = TRUE)
	{
		return $this->db->query("
			SELECT
				vr.id AS vat_rate_id,
				vr.type AS vat_rate_type,
				vat_rate_perc,
				ROUND(SUM(piui.price), 2) AS price,
				ROUND(SUM(piui.price * vat_rate), 2) AS vat,
				ROUND(SUM(piui.price * (vat_rate + 1)), 2) AS price_vat
			FROM phone_invoice_user_items piui
			JOIN vat_rates vr ON piui.vat_rate_id = vr.id
			WHERE phone_invoice_user_id = ? AND private = ?
			GROUP BY vr.id
			ORDER BY vr.vat_rate DESC
		", array($this->id, $private));
	}

	public function get_all_phone_invoice_users_by_phone_invoice (
		$phone_invoice_id,
		$limit_from = NULL,
		$limit_results = NULL,
		$order_by = NULL,
		$order_by_direction = NULL,
		$filter_sql = ''
	)
	{
		$where = $filter_sql != '' ? 'WHERE ' . $filter_sql : '';

		$limit = '';
		if (!is_null($limit_from) && !is_null($limit_results))
			$limit = 'LIMIT ' . $limit_from . ', ' . $limit_results;

		$order = '';
		if (!is_null($order_by) && !is_null($order_by_direction))
			$order = 'ORDER BY ' . $order_by . ' ' . $order_by_direction;

		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT
					piu.id,
					IFNULL(c.value, '') AS phone_number,
					u.id AS user_id,
					CONCAT(u.name,' ',u.surname) AS user_name,
					pg.id AS phone_group_id,
					pg.name AS phone_group_name,
					pg.type,
					ROUND(SUM(IFNULL(piui.price,0)), 2) AS price,
					ROUND(SUM(IFNULL(piui.price,0) * vr.vat_rate), 2) AS vat,
					ROUND(
						SUM(IFNULL(piui.price,0) * (1 + vr.vat_rate)), 2
					) AS price_vat,
					piu.locked
				FROM phone_invoice_users piu
				LEFT JOIN phone_invoice_user_items piui ON piui.phone_invoice_user_id = piu.id
				LEFT JOIN vat_rates vr ON piui.vat_rate_id = vr.id
				LEFT JOIN contacts c ON piu.contact_id = c.id
				LEFT JOIN users_contacts uc ON uc.contact_id = c.id
				LEFT JOIN users u ON uc.user_id = u.id
				LEFT JOIN phone_groups pg ON piu.phone_group_id = pg.id
				WHERE piu.phone_invoice_id = ?
				GROUP BY piu.id
				ORDER BY phone_group_name, phone_number
			) p
			$where
			$order
			$limit
		", array($phone_invoice_id));
	}

	public function count_all_phone_invoice_users_by_phone_invoice (
		$phone_invoice_id,
		$filter_sql = ''
	)
	{
		return $this
			->get_all_phone_invoice_users_by_phone_invoice(
				$phone_invoice_id,
				NULL,
				NULL,
				NULL,
				NULL,
				$filter_sql
			)
			->count();
	}

	/**
	* Returns all phone groups which are located on given phone invoice
	* 
	* @author Michal Kliment
	*/
	public function get_all_phone_groups_of_phone_invoice(
		$phone_invoice_id,
		$type = NULL,
		$order_by = NULL,
		$order_by_direction = NULL
	)
	{
		$type_where = !is_null($type) ? 'AND pg.type = '.intval($type) : '';
		
		$order = "";
		
		if ($order_by and $order_by_direction)
		{
			$order = "ORDER BY $order_by $order_by_direction";
		}

		return $this->db->query("
			SELECT
				pg.*,
				SUM(IFNULL(piui.price,0)) AS price,
				SUM(IFNULL(piui.price,0) * vr.vat_rate) AS vat,
				SUM(IFNULL(piui.price,0) * (1 + vr.vat_rate)) AS price_vat,
				mf.id AS members_fee_id,
				mf.invoicing_period,
				ii.invoice_id
			FROM phone_invoice_users piu
			JOIN phone_invoices pi ON piu.phone_invoice_id = pi.id
			JOIN phone_groups pg ON piu.phone_group_id = pg.id
			JOIN members m ON pg.member_id = m.id
			LEFT JOIN members_fees mf ON mf.phone_group_id = pg.id
				AND mf.invoicing = 1
				AND mf.activation_date <= pi.billing_period_to
				AND mf.deactivation_date >= pi.billing_period_from
			LEFT JOIN phone_invoice_user_items piui
				ON piui.phone_invoice_user_id = piu.id
			LEFT JOIN vat_rates vr ON piui.vat_rate_id = vr.id
			LEFT JOIN invoice_items_phone_invoice_users iiiu
				ON iiiu.phone_invoice_user_id = piu.id
			LEFT JOIN invoice_items ii ON iiiu.invoice_item_id = ii.id
			WHERE piu.phone_invoice_id = ? $type_where
			GROUP BY pg.id
			$order
		", $phone_invoice_id);
	}

	/**
	* Returns all phone invoice users to invocing
	*
	* @author Michal Kliment
	*/
	public function get_items_to_invoicing($members_fee_id, $start_date, $end_date)
	{
		return $this->db->query("
			SELECT
				piu.id,
				IFNULL(c.value, '') AS number,
				ROUND(SUM(IFNULL(piui.price,0)), 2) AS price,
				vr.type AS vat_rate_type,
				vr.id AS vat_rate_id
			FROM phone_invoice_users piu
			JOIN phone_invoices pi ON piu.phone_invoice_id = pi.id
			JOIN phone_groups pg ON piu.phone_group_id = pg.id AND pg.type = ?
			JOIN members_fees mf ON mf.phone_group_id = pg.id
				AND mf.invoicing = 1
				AND mf.activation_date <= pi.billing_period_to
				AND mf.deactivation_date >= pi.billing_period_from
			LEFT JOIN contacts c ON piu.contact_id = c.id
			LEFT JOIN contacts_countries cc ON cc.contact_id = c.id
			LEFT JOIN countries ct ON cc.country_id = ct.id
			LEFT JOIN phone_invoice_user_items piui
				ON piui.phone_invoice_user_id = piu.id
			LEFT JOIN vat_rates vr ON piui.vat_rate_id = vr.id
			WHERE
				mf.id = ?
				AND pi.billing_period_to >= ?
				AND pi.billing_period_from <= ?
				AND piu.id NOT IN
				(
					SELECT phone_invoice_user_id
					FROM invoice_items_phone_invoice_users
				)
			GROUP BY piu.id, piui.vat_rate_id
			ORDER BY number, vat_rate_type DESC
		", array
		(
			Phone_group_Model::TYPE_PRIVATE,
			$members_fee_id,
			$start_date,
			$end_date
		));
	}

	public function select_phone_invoice_list($phone_invoice_id)
	{
		$list = array();

		$phone_invoice_users = $this
			->where('phone_invoice_id', $phone_invoice_id)
			->join('contacts', 'contact_id', 'contacts.id', 'LEFT')
			->orderby('contacts.value')
			->find_all();

		foreach ($phone_invoice_users as $phone_invoice_user)
		{
			$list[$phone_invoice_user->id] = (string) $phone_invoice_user;
		}

		return $list;
	}
	
	public function get_phone_invoice_users_by_invoice($invoice_id)
	{
		return $this->db->query("
			SELECT piu.*, IFNULL(c.value, '') AS number, ii.start_date, ii.end_date
			FROM phone_invoice_users piu
			JOIN invoice_items_phone_invoice_users iipiu ON iipiu.phone_invoice_user_id = piu.id
			JOIN invoice_items ii ON iipiu.invoice_item_id = ii.id
			LEFT JOIN contacts c ON c.id = piu.contact_id
			WHERE ii.invoice_id = $invoice_id
		");
	}
	
	public function get_phone_invoice_users_by_phone_group($phone_group_id)
	{
		return $this->db->query
		("
			SELECT piu.contact_id, c.value AS number, c.id, piu.id
			FROM phone_invoice_users piu 
			JOIN contacts c ON c.id = piu.contact_id
			WHERE piu.phone_group_id = $phone_group_id
		");
	}
	
	public function get_billing_dates($phone_group_id){
		return $this->db->query
		("
			SELECT pi.billing_period_from, pi.billing_period_to 
			FROM phone_invoice_users piu
			JOIN phone_invoices pi ON pi.id = piu.phone_invoice_id
			WHERE phone_group_id = $phone_group_id
		")->current();
	}
}
