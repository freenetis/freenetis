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
 * Pivot table for connecting users and theirs contacts, also containts
 * whitelisted column for defining whitelist of contact in notification.
 *
 * @param int $user_id 
 * @param int $contact_id 
 * @param int $mail_redirection 
 * @param int $verified 
 * 
 * @package Model
 */
class Users_contacts_Model extends Model
{

	/**
	 * Returns all contacts of members by type
	 *
	 * @author Michal Kliment, Ondrej Fibich
	 * @param integer|array $member_id Member ID or array of member IDs
	 * @param integer $type
	 * @param boolean $ignore_whitelisted
	 * @param boolean $notify_former_members Can be former members notified?
	 * @param boolean $notify_interrupted_members Can be interrupted members notified?
	 * @param boolean $ignore_member_notif_settings Should be member notification setting ignored?
	 * @return Mysql_Result
	 */
	public function get_contacts_by_member_and_type (
			$member_id, $type, $ignore_whitelisted = FALSE,
			$notify_former_members = FALSE, $notify_interrupted_members = FALSE,
			$ignore_member_notif_settings = FALSE)
	{
		/* where */
		if (!is_array($member_id))
		{
			$where = 'm.id = ' . intval($member_id);
		}
		else if (count($member_id))
		{
			$where = 'm.id IN (' . implode(',', array_map('intval', $member_id)) . ')';
		}
		else // empty (non sense condition)
		{
			$where = '1 = 2';
		}

		/* whitelist */
		$whitelisted = '';

		if (!$ignore_whitelisted)
		{
			$whitelisted = " AND m.id NOT IN
				(
					SELECT mw.member_id
					FROM members_whitelists mw
					WHERE mw.member_id = " . intval($member_id) . "
						AND mw.since <= CURDATE()
						AND mw.until >= CURDATE()
				)";
		}

		/* member whitelist - member notification settings */
		$member_whitelisted = '';

		if (!$ignore_member_notif_settings)
		{
			switch ($type)
			{
				case Contact_Model::TYPE_EMAIL:
					$member_whitelisted = " AND m.notification_by_email > 0 ";
					break;
				case Contact_Model::TYPE_PHONE:
					$member_whitelisted = " AND m.notification_by_sms > 0 ";
					break;
			}
		}

		/* former members */
		$former = '';

		if (!$notify_former_members)
		{
			$former = ' AND m.type <> ' . intval(Member_Model::TYPE_FORMER);
		}

		/* interrupted members */
		$interrupted = '';

		if (!$notify_interrupted_members)
		{
			$interrupted = " AND m.id NOT IN
				(
					SELECT mi.member_id
					FROM membership_interrupts mi
					JOIN members_fees mf ON mi.members_fee_id = mf.id
					WHERE mi.member_id = " . intval($member_id) . "
						AND mf.activation_date <= CURDATE()
						AND mf.deactivation_date >= CURDATE()
				) ";
		}

		/* query */
		return$this->db->query("
			SELECT c.value, IFNULL(a.balance, 0) AS balance, m.id AS member_id,
			m.name AS member_name,
				(
					SELECT GROUP_CONCAT(vs.symbol) AS variable_symbol
					FROM symbols vs
					WHERE vs.member_id = m.id AND type = ?
				) AS variable_symbol, u.login, cou.country_code
			FROM members m
			JOIN users u ON u.member_id = m.id
			JOIN users_contacts uc ON uc.user_id = u.id
			JOIN contacts c ON uc.contact_id = c.id AND c.type = ?
			LEFT JOIN contacts_countries cc ON cc.contact_id = c.id
			LEFT JOIN countries cou ON cou.id = cc.country_id
			LEFT JOIN accounts a ON a.member_id = m.id
			WHERE $where $former $whitelisted $member_whitelisted $interrupted
			GROUP BY c.id
		", array(Symbol_Model::TYPE_VARIABLE, $type));
	}

	/**
	 * Returns all contacts of invoices member by type
	 *
	 * @author David Raska
	 * @param integer|array $invoice_id Invoice ID or array of invoice IDs
	 * @param integer $type
	 * @param boolean $ignore_whitelisted
	 * @param boolean $notify_former_members Can be former members notified?
	 * @param boolean $notify_interrupted_members Can be interrupted members notified?
	 * @param boolean $ignore_member_notif_settings Should be member notification setting ignored?
	 * @return Mysql_Result
	 */
	public function get_contacts_by_invoice_and_type (
		$invoice_id, $type, $ignore_whitelisted = FALSE,
		$notify_former_members = FALSE, $notify_interrupted_members = FALSE,
		$ignore_member_notif_settings = FALSE)
	{
		/* where */
		if (!is_array($invoice_id))
		{
			$where = 'iv.id = ' . intval($invoice_id);
		}
		else if (count($invoice_id))
		{
			$where = 'iv.id IN (' . implode(',', array_map('intval', $invoice_id)) . ')';
		}
		else // empty (non sense condition)
		{
			$where = '1 = 2';
		}

		/* whitelist */
		$whitelisted = '';

		if (!$ignore_whitelisted)
		{
			$whitelisted = " AND m.id NOT IN
				(
					SELECT mw.member_id
					FROM members_whitelists mw
					WHERE mw.member_id = " . intval($invoice_id) . "
						AND mw.since <= CURDATE()
						AND mw.until >= CURDATE()
				)";
		}

		/* member whitelist - member notification settings */
		$member_whitelisted = '';

		if (!$ignore_member_notif_settings)
		{
			switch ($type)
			{
				case Contact_Model::TYPE_EMAIL:
					$member_whitelisted = " AND m.notification_by_email > 0 ";
					break;
				case Contact_Model::TYPE_PHONE:
					$member_whitelisted = " AND m.notification_by_sms > 0 ";
					break;
			}
		}

		/* former members */
		$former = '';

		if (!$notify_former_members)
		{
			$former = ' AND m.type <> ' . intval(Member_Model::TYPE_FORMER);
		}

		/* interrupted members */
		$interrupted = '';

		if (!$notify_interrupted_members)
		{
			$interrupted = " AND m.id NOT IN
				(
					SELECT mi.member_id
					FROM membership_interrupts mi
					JOIN members_fees mf ON mi.members_fee_id = mf.id
					WHERE mi.member_id = " . intval($invoice_id) . "
						AND mf.activation_date <= CURDATE()
						AND mf.deactivation_date >= CURDATE()
				) ";
		}

		/* query */
		return $this->db->query("
			SELECT c.value, a.balance, m.id AS member_id, m.name AS member_name,
				(
					SELECT GROUP_CONCAT(vs.symbol) AS variable_symbol
					FROM symbols vs
					WHERE vs.member_id = m.id AND type = ?
				) AS variable_symbol, u.login, cou.country_code,
				iv.invoice_nr, iv.account_nr,
				ROUND(
					SUM(
						IF(it.vat_included = 1,
							((it.price * it.quantity) / ROUND((it.vat_rate + 1), 4)),
							it.price * it.quantity)
						) * (1 - discount),
					2) AS price,
				ROUND(
					SUM(
						IF(it.vat_included = 1,
							it.price * it.quantity,
							it.price * it.quantity * (1 + it.vat_rate))
						)* (1 - discount),
					2) AS price_vat
			FROM invoices iv
			LEFT JOIN
			(
				SELECT it.id, it.name, price, quantity, vat_included,
					vr.vat_rate, invoice_id
				FROM invoice_items it
				LEFT JOIN vat_rates vr
				ON vr.id = it.vat_rate_id
			) it ON iv.id = it.invoice_id
			JOIN members m ON m.id = iv.member_id
			JOIN accounts a ON a.member_id = m.id
			JOIN users u ON u.member_id = m.id
			JOIN users_contacts uc ON uc.user_id = u.id
			JOIN contacts c ON uc.contact_id = c.id AND c.type = ?
			LEFT JOIN contacts_countries cc ON cc.contact_id = c.id
			LEFT JOIN countries cou ON cou.id = cc.country_id
			WHERE $where $former $whitelisted $member_whitelisted $interrupted
			GROUP BY c.id
		", array(Symbol_Model::TYPE_VARIABLE, $type));
	}

	/**
	 * Returns all contacts of users by type
	 *
	 * @author Michal Kliment, Ondrej Fibich
	 * @param integer|array $user_id User ID or array of user IDs
	 * @param integer $type
	 * @param boolean $ignore_whitelisted
	 * @param boolean $notify_former_members Can be former members notified?
	 * @param boolean $notify_interrupted_members Can be interrupted members notified?
	 * @param boolean $ignore_member_notif_settings Should be member notification setting ignored?
	 * @return Mysql_Result
	 */
	public function get_contacts_by_user_and_type (
			$user_id, $type, $ignore_whitelisted = FALSE,
			$notify_former_members = FALSE, $notify_interrupted_members = FALSE,
			$ignore_member_notif_settings = FALSE)
	{
		/* where */
		if (!is_array($user_id))
		{
			$where = 'u.id = ' . intval($user_id);
		}
		else if (count($user_id))
		{
			$where = 'u.id IN (' . implode(',', array_map('intval', $user_id)) . ')';
		}
		else // empty (non sense condition)
		{
			$where = '1 = 2';
		}

		/* whitelist */
		$whitelisted = '';

		if (!$ignore_whitelisted)
		{
			$whitelisted = " AND m.id NOT IN
				(
					SELECT mw.member_id
					FROM members_whitelists mw
					WHERE mw.member_id = " . intval($user_id) . "
						AND mw.since <= CURDATE()
						AND mw.until >= CURDATE()
				)";
		}

		/* member whitelist - member notification settings */
		$member_whitelisted = '';

		if (!$ignore_member_notif_settings)
		{
			switch ($type)
			{
				case Contact_Model::TYPE_EMAIL:
					$member_whitelisted = " AND m.notification_by_email > 0 ";
					break;
				case Contact_Model::TYPE_PHONE:
					$member_whitelisted = " AND m.notification_by_sms > 0 ";
					break;
			}
		}

		/* former members */
		$former = '';

		if (!$notify_former_members)
		{
			$former = ' AND m.type <> ' . intval(Member_Model::TYPE_FORMER);
		}

		/* interrupted members */
		$interrupted = '';

		if (!$notify_interrupted_members)
		{
			$interrupted = " AND m.id NOT IN
				(
					SELECT mi.member_id
					FROM membership_interrupts mi
					JOIN members_fees mf ON mi.members_fee_id = mf.id
					WHERE mi.member_id = " . intval($user_id) . "
						AND mf.activation_date <= CURDATE()
						AND mf.deactivation_date >= CURDATE()
				) ";
		}

		/* query */
		return $this->db->query("
			SELECT c.value, a.balance, m.id AS member_id, m.name AS member_name,
				(
					SELECT GROUP_CONCAT(vs.variable_symbol) AS variable_symbol
					FROM variable_symbols vs
					WHERE vs.account_id = a.id
				) AS variable_symbol, u.login, cou.country_code
			FROM members m
			JOIN accounts a ON a.member_id = m.id
			JOIN users u ON u.member_id = m.id
			JOIN users_contacts uc ON uc.user_id = u.id
			JOIN contacts c ON uc.contact_id = c.id AND c.type = ?
			LEFT JOIN contacts_countries cc ON cc.contact_id = c.id
			LEFT JOIN countries cou ON cou.id = cc.country_id
			WHERE $where $former $whitelisted $member_whitelisted $interrupted
			GROUP BY c.id
		", $type);
	}

	/**
	 * Returns all contacts by given type
	 *
	 * @author Michal Kliment
	 * @param integer $type
	 * @param bool $ignore_whitelisted
	 * @return Mysql_Result
	 */
	public function get_all_contacts_by_type ($type, $ignore_whitelisted = FALSE)
	{
		$whitelisted = '';

		if (!$ignore_whitelisted)
		{
			$whitelisted = "AND m.id NOT IN
				(
					SELECT mw.member_id
					FROM members_whitelists mw
					WHERE mw.since <= CURDATE() AND mw.until >= CURDATE()
				)";
		}

		return $this->db->query("
			SELECT c.value, a.balance, m.id AS member_id, m.name AS member_name,
				(
					SELECT GROUP_CONCAT(vs.variable_symbol) AS variable_symbol
					FROM variable_symbols vs
					WHERE vs.account_id = a.id
				) AS variable_symbol, u.login, cou.country_code
			FROM contacts c
			JOIN users_contacts uc ON uc.contact_id = c.id
			JOIN users u ON uc.user_id = u.id
			JOIN members m ON u.member_id = m.id
			JOIN accounts a ON a.member_id = m.id
			LEFT JOIN contacts_countries cc ON cc.contact_id = c.id
			LEFT JOIN countries cou ON cou.id = cc.country_id
			WHERE m.type <> ? AND c.type = ? $whitelisted AND m.id NOT IN
			(
				SELECT mi.member_id
				FROM membership_interrupts mi
				JOIN members_fees mf ON mi.members_fee_id = mf.id
				WHERE mf.activation_date <= CURDATE() AND
					mf.deactivation_date >= CURDATE()
			)
			GROUP BY c.id
		", array(Member_Model::TYPE_FORMER, $type));
	}

	/**
	 * Finds e-mail boxes of the given user on which the inner user mail may
	 * be redirected.
	 *
	 * @param int $user_id User ID
	 * @return Mysql_Result Email contacts
	 */
	public function get_redirected_email_boxes_of($user_id) {
		return $this->db->query("
			SELECT c.*
			FROM users_contacts uc
			JOIN contacts c ON c.id = uc.contact_id
			WHERE uc.user_id = ? AND c.type = ? AND uc.mail_redirection = 1
		", $user_id, Contact_Model::TYPE_EMAIL);
	}

	/**
	 * Gets ID of user who owns given contact.
	 *
	 * @param int $contact_id
	 * @return int|null User ID or null
	 */
	public function get_user_of_contact($contact_id)
	{
		$result = $this->db->query("
				SELECT user_id
				FROM users_contacts
				WHERE contact_id = ?
		", $contact_id);

		if ($result && $result->count() == 1)
		{
			return $result->current()->user_id;
		}

		return null;
	}

	/**
	 * Checks, if user has given contact
	 * 
	 * @param int $user_id
	 * @param int $contact_id
	 * 
	 * @return boolean
	 */
	public function user_has_contact($user_id, $contact_id)
	{
		$result = $this->db->query('
			SELECT tab.*
			FROM
			(
				SELECT uc.*
				FROM users_contacts uc
				JOIN contacts c ON c.id = uc.contact_id
				JOIN users u ON u.id = uc.user_id
			) as tab
			WHERE tab.user_id = ? AND contact_id = ?
			', array($user_id, $contact_id))->current();

		if($result && $result->user_id)
		{
			return TRUE;
		}

		return FALSE;
	}

	/**
	 * Set all user's contacts (for given type) as unverified
	 * 
	 * @param int $user_id
	 * @param int $contact_type
	 * 
	 * @author Jakub Juracka
	 */
	public function unverify_user_contacts_by_type($user_id, $contact_type)
	{
		if(!Contact_Model::is_valid_type($contact_type))
		{
			throw new Exception('Invalid contact type.');
		}

		return $this->db->query('
			UPDATE users_contacts 
			SET verified = NULL
			WHERE user_id = ? AND contact_id IN 
			(
				SELECT id
				FROM contacts
				WHERE type = ?
			)
		', array($user_id, $contact_type));
	}

	/**
	 * Set contact as verified
	 * 
	 * @param int $user_id
	 * @param int $contact_id
	 * 
	 * @author Jakub Juracka
	 */
	public function verify_contact($user_id, $contact_id)
	{
		return $this->db->query('
			UPDATE users_contacts
			SET verified = 1
			WHERE user_id = ? AND contact_id = ?
		', array($user_id, $contact_id));
	}

	/**
	 * Checks, if user contact is verified
	 * 
	 * @param int $user_id
	 * @param int $contact_id
	 * 
	 * @return boolean
	 */
	public function is_contact_verified($user_id, $contact_id)
	{
		$detail = $this->db->query('
			SELECT *
			FROM users_contacts
			WHERE user_id = ? AND contact_id = ?
			LIMIT 1
		', array($user_id, $contact_id))->current();

		if($detail && $detail->verified)
		{
			return True;
		}

		return False;
	}

	/**
	 * Returns verified contact
	 * 
	 * @param int $user_id
	 * @param int $contact_type
	 * 
	 * @return string
	 */
	public function get_verified_contact($user_id, $contact_type)
	{
		$detail =  $this->db->query('
			SELECT c.value
			FROM users_contacts uc
			JOIN contacts c ON c.id = uc.contact_id AND uc.user_id = ?
			WHERE c.type = ? AND uc.verified IS NOT NULL
			LIMIT 1
		', array($user_id, $contact_type))->current();

		if(!$detail || !$detail->value)
		{
			return null;
		}

		return $detail->value;
	}
}
