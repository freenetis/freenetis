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
 * @property integer $transfer_id
 * @property Transfer_Model $transfer
 * @property integer $invoice_id
 * @property Invoice_Model $invoice
 * @property string $phone_number
 * @property double $services_price
 * @property double $services_no_tax_price
 * @property double $services_tax
 * @property double $fees_price
 * @property double $fees_tax 
 * @property boolean $locked
 * @property ORM_Iterator $phone_connections
 * @property ORM_Iterator $phone_calls
 * @property ORM_Iterator $phone_fixed_calls
 * @property ORM_Iterator $phone_pays
 * @property ORM_Iterator $phone_thirdparty_pays
 * @property ORM_Iterator $phone_roaming_sms_messages
 * @property ORM_Iterator $phone_sms_messages
 * @property ORM_Iterator $phone_vpn_calls
 */
class Phone_invoice_user_Model extends ORM
{
	protected $belongs_to = array
	(
		'phone_invoice', 'transfer', 'invoice', 'contact'
	);
	
	protected $has_many = array
	(
		'phone_connections', 'phone_calls', 'phone_fixed_calls', 'phone_pays',
		'phone_roaming_sms_messages', 'phone_sms_messages', 'phone_vpn_calls',
		'phone_thirdparty_pays'
	);

	/**
	 * Gets all users phone invoices
	 * @param integer $user_id
	 * @return Mysql_Result
	 */
	public function get_company_phone_invoices_of_user($user_id)
	{
		return $this->db->query("
				SELECT id, locked, filled, billing_period_from,	billing_period_to,
					transfer_id, number, price_private,
					(services_cost + fees_cost - price_private) AS price_company
				FROM
				(
					SELECT piu.id, pi.locked, piu.locked AS filled,
						pi.billing_period_from,
						pi.billing_period_to, uc.user_id, piu.transfer_id,
						piu.phone_number AS number,
						(services_price + services_tax) AS services_cost,
						(fees_price + fees_tax) AS fees_cost,
						((
							(SELECT IFNULL(SUM( price ), 0)
							FROM phone_calls
							WHERE phone_invoice_user_id =piu.id AND private = 1)
							+
							(SELECT IFNULL(SUM( price ), 0)
							FROM phone_fixed_calls
							WHERE phone_invoice_user_id =piu.id AND private = 1)
							+
							(SELECT IFNULL(SUM( price ), 0)
							FROM phone_vpn_calls
							WHERE phone_invoice_user_id =piu.id AND private = 1)
							+
							(SELECT IFNULL(SUM( price ), 0)
							FROM phone_sms_messages
							WHERE phone_invoice_user_id =piu.id AND private = 1)
							+
							(SELECT IFNULL(SUM( price ), 0)
							FROM phone_roaming_sms_messages
							WHERE phone_invoice_user_id =piu.id AND private = 1)
							+
							(SELECT IFNULL(SUM( price ), 0)
							FROM phone_connections
							WHERE phone_invoice_user_id =piu.id AND private = 1)
							+
							(SELECT IFNULL(SUM( price ), 0)
							FROM phone_thirdparty_pays
							WHERE phone_invoice_user_id =piu.id AND private = 1)
						)  * (1 + vr.vat_rate)
						+
						(SELECT IFNULL(SUM( price ), 0)
						FROM phone_pays
						WHERE phone_invoice_user_id =piu.id AND private = 1)
					) AS price_private
					 FROM phone_invoice_users piu
					 LEFT JOIN phone_groups_contacts pgc ON pgc.contact_id = piu.contact_id
					 LEFT JOIN phone_groups pg ON pg.id = pgc.phone_group_id
					 LEFT JOIN phone_invoices pi ON piu.phone_invoice_id = pi.id
					 LEFT JOIN vat_rates vr ON vr.id = pi.vat_rate_id
					 LEFT JOIN users_contacts uc ON uc.contact_id = piu.contact_id
					 WHERE pg.type = ? AND uc.user_id = ?
				) a
		", Phone_group_Model::TYPE_COMPANY, $user_id);
	}

	/**
	 * Gets all users phone invoices
	 * @param integer $user_id
	 * @return Mysql_Result
	 */
	public function get_private_phone_invoices_of_user($user_id)
	{
		return $this->db->query("
				SELECT p.id, pi.billing_period_from,
					pi.billing_period_to, uc.user_id, p.invoice_id,
					p.phone_number AS number,
					(p.services_price + p.services_tax + p.fees_price +
						p.fees_tax) AS price_private
				 FROM phone_invoice_users p
				 LEFT JOIN phone_groups_contacts pgc ON pgc.contact_id = p.contact_id
				 LEFT JOIN phone_groups pg ON pg.id = pgc.phone_group_id
				 LEFT JOIN transfers t ON p.transfer_id = t.id
				 LEFT JOIN phone_invoices pi ON p.phone_invoice_id = pi.id
				 LEFT JOIN users_contacts uc ON uc.contact_id = p.contact_id
				 WHERE pg.type = ? AND uc.user_id = ?
		", Phone_group_Model::TYPE_PRIVATE, $user_id);
	}
	
	/**
	 * Gets info about each phone group in invoice.
	 * Calculates total price for each group.
	 * @param integer $invoice_id
	 * @return Mysql_Result
	 */
	public function get_all_invoice_groups($invoice_id)
	{
		// madness query to calculate price for each user invoicee
		return $this->db->query("
			SELECT id, member_name, member_id, phone_group_id, 
					phone_group_name, type,
					services_cost, fees_cost, price_private,
					IF (type = ?, services_cost + fees_cost - price_private, 0 
						) AS price_company
			FROM (
				SELECT pg.id,			
					m.name AS member_name, 
					m.id AS member_id, 
					pg.id AS phone_group_id, 
					pg.name AS phone_group_name,
					pg.type,
					SUM(services_price + services_tax + services_no_tax_price) AS services_cost,
					SUM(fees_price + fees_tax) AS fees_cost,
					IF (pg.type = ?, 
						SUM(
							(
								(SELECT IFNULL(SUM( price ), 0)
								FROM phone_calls
								WHERE phone_invoice_user_id =piu.id AND private = 1)
								+
								(SELECT IFNULL(SUM( price ), 0)
								FROM phone_fixed_calls
								WHERE phone_invoice_user_id =piu.id AND private = 1)
								+
								(SELECT IFNULL(SUM( price ), 0)
								FROM phone_vpn_calls
								WHERE phone_invoice_user_id =piu.id AND private = 1)
								+
								(SELECT IFNULL(SUM( price ), 0)
								FROM phone_sms_messages
								WHERE phone_invoice_user_id =piu.id AND private = 1)
								+
								(SELECT IFNULL(SUM( price ), 0)
								FROM phone_roaming_sms_messages
								WHERE phone_invoice_user_id =piu.id AND private = 1)
								+
								(SELECT IFNULL(SUM( price ), 0)
								FROM phone_thirdparty_pays
								WHERE phone_invoice_user_id =piu.id AND private = 1)
								+
								(SELECT IFNULL(SUM( price ), 0)
								FROM phone_connections
								WHERE phone_invoice_user_id =piu.id AND private = 1)
							)  * (1 + vr.vat_rate)
							+
							(SELECT IFNULL(SUM( price ), 0)
							FROM phone_pays
							WHERE phone_invoice_user_id =piu.id AND private = 1)
						),
						SUM(
							piu.services_price + piu.services_tax + piu.fees_price + 
							piu.fees_tax
						)
					) AS price_private
				FROM phone_invoice_users piu
				LEFT JOIN phone_invoices p ON p.id =  piu.phone_invoice_id
				LEFT JOIN phone_groups_contacts pgc ON piu.contact_id = pgc.contact_id
				LEFT JOIN phone_groups pg ON pg.id = pgc.phone_group_id
				LEFT JOIN members m ON m.id = pg.member_id
				LEFT JOIN vat_rates vr ON vr.id = p.vat_rate_id
				WHERE piu.phone_invoice_id = ?
				GROUP BY pg.id
			) a
		", array(Phone_group_Model::TYPE_COMPANY, 
					Phone_group_Model::TYPE_COMPANY, $invoice_id
			)
		);
	}

	/**
	 * Gets info about each phone group's user in invoice.
	 * Calculates total price for each user.
	 * @param integer $invoice_id
	 * @return Mysql_Result
	 */
	public function get_all_invoice_group_users($invoice_id, $phone_group_id)
	{
		$phone_group = new Phone_group_Model($phone_group_id);
		
		if ($phone_group->type == Phone_group_Model::TYPE_COMPANY)
		{

			$price_private = '(
								(
									(SELECT IFNULL(SUM( price ), 0)
									FROM phone_calls
									WHERE phone_invoice_user_id =piu.id AND private = 1)
									+
									(SELECT IFNULL(SUM( price ), 0)
									FROM phone_fixed_calls
									WHERE phone_invoice_user_id =piu.id AND private = 1)
									+
									(SELECT IFNULL(SUM( price ), 0)
									FROM phone_vpn_calls
									WHERE phone_invoice_user_id =piu.id AND private = 1)	
									+
									(SELECT IFNULL(SUM( price ), 0)
									FROM phone_sms_messages
									WHERE phone_invoice_user_id =piu.id AND private = 1)
									+
									(SELECT IFNULL(SUM( price ), 0)
									FROM phone_roaming_sms_messages
									WHERE phone_invoice_user_id =piu.id AND private = 1)
									+
									(SELECT IFNULL(SUM( price ), 0)
									FROM phone_pays
									WHERE phone_invoice_user_id =piu.id AND private = 1)
									+
									(SELECT IFNULL(SUM( price ), 0)
									FROM phone_connections
									WHERE phone_invoice_user_id =piu.id AND private = 1)
								) * (1 + vr.vat_rate)
								+
								(SELECT IFNULL(SUM( price ), 0)
								FROM phone_thirdparty_pays
								WHERE phone_invoice_user_id =piu.id AND private = 1)
							)';
			$price_company = '(services_price + services_tax + fees_price + 
								fees_tax - price_private)';
		}
		else
		{
			$price_private = '(services_price + services_tax + fees_price + fees_tax)';
			$price_company = '0';
		}
		
		return $this->db->query("
				SELECT id, transfer_id, invoice_id,	locked, filled, user_name, 
					user_id, phone_number, services_price, fees_price,
					(services_price + services_tax) AS services_price_tax,
					(fees_price + fees_tax) AS fees_price_tax,
					(services_price + fees_price) AS total_price,
					(services_tax + fees_tax) AS total_vat,
					(services_price + services_tax + services_no_tax_price + fees_price + fees_tax) AS total_price_vat,
					services_no_tax_price,
					price_private,
					$price_company AS price_company, IFNULL(SUM(tpp), 0) AS total_price_no_vat
				FROM
				(
					SELECT piu.id, piu.transfer_id, piu.invoice_id,	
						piu.locked AS filled, p.locked,			
						CONCAT_WS(' ', u.name, u.surname) AS user_name, 
						u.id AS user_id, IFNULL(c.value, piu.phone_number) AS phone_number,
						services_price, services_no_tax_price, services_tax,
						fees_price, fees_tax, tpp.price as tpp,
						$price_private AS price_private
					FROM phone_invoice_users piu
					LEFT JOIN phone_invoices p ON p.id =  piu.phone_invoice_id
					LEFT JOIN contacts c ON piu.contact_id = c.id
					LEFT JOIN phone_groups_contacts pgc ON piu.contact_id = pgc.contact_id
					LEFT JOIN users_contacts uc ON uc.contact_id = piu.contact_id
					LEFT JOIN users u ON u.id = uc.user_id
					LEFT JOIN vat_rates vr ON vr.id = p.vat_rate_id
					LEFT JOIN (
						SELECT phone_invoice_user_id as id, price
						FROM phone_thirdparty_pays
					) tpp ON tpp.id = piu.id
					WHERE piu.phone_invoice_id = ? AND pgc.phone_group_id = ?
				) a
				GROUP BY phone_number
				ORDER BY phone_number
		", array($invoice_id, $phone_group_id));
	}
	
	/**
	 * Gets phone invoices for phone group
	 * 
	 * @param integer $phone_group_id
	 * @return Mysql_Result
	 */
	public function get_all_invoices_for_group($phone_group_id)
	{
		$phone_group = new Phone_group_Model($phone_group_id);
		
		if ($phone_group->type == Phone_group_Model::TYPE_PRIVATE)
		{
			return $this->db->query("
					SELECT p.id, p.date_of_issuance, p.billing_period_to,
						p.billing_period_from, ii.invoice_id,
						SUM(piu.services_price + piu.services_tax + piu.fees_price +
							piu.fees_tax) AS price_private
					FROM phone_invoice_users piu
					LEFT JOIN phone_invoices p ON p.id =  piu.phone_invoice_id
					LEFT JOIN phone_groups_contacts pgc ON piu.contact_id = pgc.contact_id
					LEFT JOIN invoice_items_phone_invoice_users iipiu ON iipiu.phone_invoice_user_id = piu.id
					LEFT JOIN invoice_items ii ON iipiu.invoice_item_id = ii.id
					WHERE pgc.phone_group_id = ?
					GROUP BY p.id
			", array($phone_group_id));
		}
		else
		{
			return $this->db->query("
					SELECT id, transfer_id, date_of_issuance, billing_period_to,
							billing_period_from, price_private, invoice_id,
							(services + fees - price_private) AS price_company
					FROM
					(
						SELECT p.id, piu.transfer_id, p.date_of_issuance, 
							p.billing_period_to, p.billing_period_from, invoice_id,
							SUM(services_price + services_tax) AS services,
							SUM(fees_price + fees_tax) AS fees,
							SUM(
									(
										(SELECT IFNULL(SUM( price ), 0)
										FROM phone_calls
										WHERE phone_invoice_user_id =piu.id AND private = 1)
										+
										(SELECT IFNULL(SUM( price ), 0)
										FROM phone_fixed_calls
										WHERE phone_invoice_user_id =piu.id AND private = 1)
										+
										(SELECT IFNULL(SUM( price ), 0)
										FROM phone_vpn_calls
										WHERE phone_invoice_user_id =piu.id AND private = 1)
										+
										(SELECT IFNULL(SUM( price ), 0)
										FROM phone_sms_messages
										WHERE phone_invoice_user_id =piu.id AND private = 1)
										+
										(SELECT IFNULL(SUM( price ), 0)
										FROM phone_roaming_sms_messages
										WHERE phone_invoice_user_id =piu.id AND private = 1)
										+
										(SELECT IFNULL(SUM( price ), 0)
										FROM phone_thirdparty_pays
										WHERE phone_invoice_user_id =piu.id AND private = 1)
										+
										(SELECT IFNULL(SUM( price ), 0)
										FROM phone_connections
										WHERE phone_invoice_user_id =piu.id AND private = 1)
									) * (1 + vr.vat_rate / 100)
									+
									(SELECT IFNULL(SUM( price ), 0)
									FROM phone_pays
									WHERE phone_invoice_user_id =piu.id AND private = 1)
								)AS price_private
						FROM phone_invoice_users piu
						LEFT JOIN phone_invoices p ON p.id =  piu.phone_invoice_id
						LEFT JOIN phone_groups_contacts pgc ON piu.contact_id = pgc.contact_id
						LEFT JOIN vat_rates vr ON vr.id = p.vat_rate_id
						WHERE pgc.phone_group_id = ?
						GROUP BY p.id
					) a
			", array($phone_group_id));
		}
	}

	/**
	 * Vat and Out of tax price of each service
	 * @return Database_Result
	 */
	public function get_prices()
	{
		$phone_group = $this->contact->phone_groups->current();
		
		if (!empty($phone_group) && $phone_group->type == Phone_group_Model::TYPE_COMPANY)
		{
			return $this->db->query("
					SELECT (
						SELECT IFNULL(SUM(price), 0)
						FROM phone_calls
						WHERE phone_invoice_user_id=" . $this->id . " AND private=0
					) AS phone_calls_company,(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_calls
						WHERE phone_invoice_user_id=" . $this->id . " AND private=1
					) AS phone_calls_private,

					(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_fixed_calls
						WHERE phone_invoice_user_id=" . $this->id . " AND private=0
					) AS phone_fixed_calls_company,(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_fixed_calls
						WHERE phone_invoice_user_id=" . $this->id . " AND private=1
					) AS phone_fixed_calls_private,

					(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_vpn_calls
						WHERE phone_invoice_user_id=" . $this->id . " AND private=0
					) AS phone_vpn_calls_company,(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_vpn_calls
						WHERE phone_invoice_user_id=" . $this->id . " AND private=1
					) AS phone_vpn_calls_private,

					(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_pays
						WHERE phone_invoice_user_id=" . $this->id . " AND private=0
					) AS phone_pays_company,(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_pays
						WHERE phone_invoice_user_id=" . $this->id . " AND private=1
					) AS phone_pays_private,
					
					(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_thirdparty_pays
						WHERE phone_invoice_user_id=" . $this->id . " AND private=0
					) AS phone_thirdparty_pays_company,(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_thirdparty_pays
						WHERE phone_invoice_user_id=" . $this->id . " AND private=1
					) AS phone_thirdparty_pays_private,

					(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_connections
						WHERE phone_invoice_user_id=" . $this->id . " AND private=0
					) AS phone_connections_company,(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_connections
						WHERE phone_invoice_user_id=" . $this->id . " AND private=1
					) AS phone_connections_private,

					(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_roaming_sms_messages
						WHERE phone_invoice_user_id=" . $this->id . " AND private=0
					) AS phone_roaming_sms_messages_company,(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_roaming_sms_messages
						WHERE phone_invoice_user_id=" . $this->id . " AND private=1
					) AS phone_roaming_sms_messages_private,

					(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_sms_messages
						WHERE phone_invoice_user_id=" . $this->id . " AND private=0
					) AS phone_sms_messages_company,(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_sms_messages
						WHERE phone_invoice_user_id=" . $this->id . " AND private=1
					) AS phone_sms_messages_private
			")->current();
		}
		else
		{
			return $this->db->query("
					SELECT (
						SELECT IFNULL(SUM(price), 0)
						FROM phone_calls
						WHERE phone_invoice_user_id=" . $this->id . "
					) AS phone_calls_private,
					
					(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_fixed_calls
						WHERE phone_invoice_user_id=" . $this->id . "
					) AS phone_fixed_calls_private,
					
					(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_vpn_calls
						WHERE phone_invoice_user_id=" . $this->id . "
					) AS phone_vpn_calls_private,

					(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_pays
						WHERE phone_invoice_user_id=" . $this->id . "
					) AS phone_pays_private,
					
					(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_thirdparty_pays
						WHERE phone_invoice_user_id=" . $this->id . "
					) AS phone_thirdparty_pays_private,

					(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_connections
						WHERE phone_invoice_user_id=" . $this->id . "
					) AS phone_connections_private,

					(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_roaming_sms_messages
						WHERE phone_invoice_user_id=" . $this->id . "
					) AS phone_roaming_sms_messages_private,

					(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_sms_messages
						WHERE phone_invoice_user_id=" . $this->id . "
					) AS phone_sms_messages_private
			")->current();
		}
	}
	
	/**
	 * Returns private price of phone invoice user.
	 * @return double
	 */
	public function get_private_price()
	{
		return $this->db->query("
				SELECT (((
							SELECT IFNULL(SUM(price), 0)
							FROM phone_calls
							WHERE phone_invoice_user_id=" . $this->id . " AND private=1
						) +
						(
							SELECT IFNULL(SUM(price), 0)
							FROM phone_fixed_calls
							WHERE phone_invoice_user_id=" . $this->id . " AND private=1
						) +
						(
							SELECT IFNULL(SUM(price), 0)
							FROM phone_vpn_calls
							WHERE phone_invoice_user_id=" . $this->id . " AND private=1
						) +
						(
							SELECT IFNULL(SUM(price), 0)
							FROM phone_thirdparty_pays
							WHERE phone_invoice_user_id=" . $this->id . " AND private=1
						) +
						(
							SELECT IFNULL(SUM(price), 0)
							FROM phone_connections
							WHERE phone_invoice_user_id=" . $this->id . " AND private=1
						) +
						(
							SELECT IFNULL(SUM(price), 0)
							FROM phone_roaming_sms_messages
							WHERE phone_invoice_user_id=" . $this->id . " AND private=1
						) +
						(
							SELECT IFNULL(SUM(price), 0)
							FROM phone_sms_messages
							WHERE phone_invoice_user_id=" . $this->id . " AND private=1
						)
					) * (1 + 
						(
							SELECT vr.vat_rate
							FROM phone_invoices pi
							LEFT JOIN vat_rates vr ON vr.id = pi.vat_rate_id
							WHERE pi.id = " . $this->phone_invoice_id . "
						)
					)
					+
					(
						SELECT IFNULL(SUM(price), 0)
						FROM phone_pays
						WHERE phone_invoice_user_id=" . $this->id . " AND private=1
					)) AS price_private
		")->current()->price_private;
	}
	
	/**
	 * Gets info about unknown phone numbers in invoice
	 * 
	 * @param integer $invoice_id
	 * @return Mysql_Result
	 */
	public function get_all_invoices_unknown_group($invoice_id)
	{
		return $this->db->query("
				SELECT piu.id,			
					CONCAT_WS(' ', u.name, u.surname) AS user_name, 
					u.id AS user_id, piu.phone_number, 
					services_price + fees_price AS price,
					services_price + services_tax + fees_price + fees_tax AS price_vat
				FROM phone_invoice_users piu
				LEFT JOIN phone_groups_contacts pgc ON piu.contact_id = pgc.contact_id
				LEFT JOIN users_contacts uc ON uc.contact_id = piu.contact_id
				LEFT JOIN users u ON u.id = uc.user_id
				WHERE piu.phone_invoice_id = ? AND pgc.phone_group_id IS NULL
		", $invoice_id);
	}

	/**
	 * Gets info about all phone numbers in invoice
	 *
	 * @param integer $invoice_id
	 * @return Mysql_Result
	 */
	public function get_all_invoices_group($invoice_id)
	{
		return $this->db->query("
				SELECT piu.id,
					CONCAT_WS(' ', u.name, u.surname) AS user_name,
					u.id AS user_id, piu.phone_number,
					services_price + fees_price AS price,
					services_price + services_tax + fees_price + fees_tax AS price_vat
				FROM phone_invoice_users piu
				LEFT JOIN phone_groups_contacts pgc ON piu.contact_id = pgc.contact_id
				LEFT JOIN users_contacts uc ON uc.contact_id = piu.contact_id
				LEFT JOIN users u ON u.id = uc.user_id
				WHERE piu.phone_invoice_id = ?
		", $invoice_id);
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
}
