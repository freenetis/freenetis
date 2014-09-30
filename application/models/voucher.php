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
 * Voucher
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $member_id
 * @property Member_Model $partner
 * @property integer $account_id
 * @property Account_Model $account
 * @property integer $cash_id
 * @property Account_Model $cash
 * @property integer $rounding_transfer_id
 * @property Transfer_Model $rounding_transfer
 * @property string $partner_company
 * @property string $partner_name
 * @property string $partner_street
 * @property string $partner_street_number
 * @property string $partner_town
 * @property string $partner_zip_code
 * @property string $partner_country_id
 * @property Country_Model $partner_country
 * @property string $partner_organization_identifier
 * @property string $partner_vat_organization_identifier
 * @property string $assoc_name
 * @property string $assoc_street
 * @property string $assoc_street_number
 * @property string $assoc_town
 * @property string $assoc_zip_code
 * @property string $assoc_country_id
 * @property Country_Model $assoc_country
 * @property string $assoc_organization_identifier
 * @property string $assoc_vat_organization_identifier
 * @property string $assoc_phone_number
 * @property string $assoc_email
 * @property integer $sequence_id
 * @property Sequence_Model $sequence
 * @property string $voucher_nr
 * @property integer $voucher_type
 * @property integer $automatically_generated
 * @property date $date_issued
 * @property date $date_paid
 * @property string $currency
 * @property string $text
 * @property string $note
 * @property integer $issuer_id
 * @property User_Model $issuer
 * @property ORM_Iterator $voucher_items
 */
class Voucher_Model extends ORM
{
	protected $belongs_to = array('partner' => 'member',
									'partner_country' => 'country',
									'assoc_country' => 'country',
									'sequence' => 'sequence',
									'account' => 'account',
									'cash' => 'account',
									'rounding_transfer' => 'transfer',
									'issuer' => 'user'
								);
	
	protected $has_many = array('voucher_items');
	
	/** Type of voucher: received */
	const TYPE_RECEIPT = 1;
	/** Type of voucher: issuing */
	const TYPE_ISSUING = 2;
	
	/** Type of export: html */
	const EXPORT_HTML = 1;
	/** Type of export: pdf */
	const EXPORT_PDF = 2;
	/** Type of export: xml */
	const EXPORT_PXML = 3;
	
	/**
	* Types of voucher
	* 
	* @var array
	*/
	private static $types = array
	(
		self::TYPE_RECEIPT		=> 'Receipt',
		self::TYPE_ISSUING		=> 'Issuing'
	);
	
	/**
	* Types of export
	* 
	* @var array
	*/
	private static $exports = array
	(
		self::EXPORT_HTML		=> 'Html',
		self::EXPORT_PDF		=> 'Pdf',
		self::EXPORT_PXML		=> 'Pohoda XML'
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
	 * Return translated voucher type array
	 *
	 * @author Jan Dubina
	 * @return array
	 */
	public static function types()
	{
		return array
		(
			self::TYPE_RECEIPT => __('Receipt'),
			self::TYPE_ISSUING => __('Issuing')
		);
	}
	
	/**
	 * Return translated voucher export type array
	 *
	 * @author Jan Dubina
	 * @return array
	 */
	public static function exports()
	{
		return array
		(
			self::EXPORT_HTML => __('Html'),
			self::EXPORT_PDF => __('Pdf'),
			self::EXPORT_PXML => __('Pohoda XML')
		);
	}
	
	/**
	 * Returns ORM_Iterator of all vouchers
	 * 
	 * @author Jan Dubina
	 * @param $limit_from
	 * @param $limit_results
	 * @param $order_by
	 * @param $order_by_direction
	 * @return Mysql_Result
	 */
	public function get_all_vouchers(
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
					SELECT v.id, partner_company, partner_name, partner_street, 
						partner_street_number, partner_town, partner_zip_code, 
						co.country_name AS partner_country_name, 
						partner_organization_identifier, 
						partner_vat_organization_identifier, voucher_nr, 
						voucher_type, date_issued, date_paid, currency, text, 
						note, automatically_generated, issuer, 
						COUNT(vi.id) AS comments_count,
						GROUP_CONCAT(DISTINCT vi.name ORDER BY vi.name SEPARATOR '\n') AS comments,
						ROUND(
							SUM(
								IF(vat_included = 1, 
									((price * quantity) / ROUND((vat_rate + 1), 4)),
									price * quantity)
								), 2) AS price, 
						CEIL(
							SUM(
								IF(vat_included = 1,
									price * quantity, 
									price * quantity * (1 + vat_rate))
								)) AS price_vat
					FROM vouchers v
					LEFT JOIN 
					(
						SELECT id, CONCAT(name, ' ', surname) as issuer
						FROM users us
					) u ON u.id = v.issuer_id
					LEFT JOIN 
					(
						SELECT vi.id, vi.name, price, quantity, vat_included, 
							vat_rate, voucher_id
						FROM voucher_items vi
						LEFT JOIN vat_rates vr
						ON vr.id = vi.vat_rate_id
					) vi ON v.id = vi.voucher_id
					LEFT JOIN countries co ON v.partner_country_id = co.id
					GROUP BY v.id
				) vo $where
				ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
			");
	}

	/**
	 * Returns ORM_Iterator of members vouchers
	 * 
	 * @author Jan Dubina
	 * @param $member_id
	 * @param $limit_from
	 * @param $limit_results
	 * @param $order_by
	 * @param $order_by_direction
	 * @return Mysql_Result
	 */
	public function get_members_vouchers(
			$member_id, $limit_from = 0, $limit_results = 50,
			$order_by = 'id', $order_by_direction = 'ASC')
	{
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}
		
		// query
		return $this->db->query("
				SELECT v.id, voucher_nr, voucher_type, date_issued, text, 
					COUNT(vi.id) AS comments_count,
					GROUP_CONCAT(DISTINCT vi.name ORDER BY vi.name SEPARATOR '\n') AS comments,
					ROUND(
						SUM(
							IF(vat_included = 1, 
								((price * quantity) / ROUND((vat_rate + 1), 4)),
								price * quantity)
							), 2) AS price, 
					CEIL(
						SUM(
							IF(vat_included = 1,
								price * quantity, 
								price * quantity * (1 + vat_rate))
							)) AS price_vat
				FROM vouchers v
				LEFT JOIN 
				(
					SELECT id, CONCAT(name, ' ', surname) as issuer
					FROM users us
				) u ON u.id = v.issuer_id
				LEFT JOIN 
				(
					SELECT vi.id, vi.name, price, quantity, vat_included, 
						vat_rate, voucher_id
					FROM voucher_items vi
					LEFT JOIN vat_rates vr
					ON vr.id = vi.vat_rate_id
				) vi ON v.id = vi.voucher_id
				WHERE member_id = ? AND voucher_type = ?
				GROUP BY v.id
				ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
			", $member_id, self::TYPE_RECEIPT);
	}
	
	/**
	 * Returns ORM_Iterator of all vouchers
	 * 
	 * @author Jan Dubina
	 * @param $limit_from
	 * @param $limit_results
	 * @param $order_by
	 * @param $order_by_direction
	 * @return Mysql_Result
	 */
	public function get_all_vouchers_export($filter_sql = '')
	{
		$where = '';

		if ($filter_sql != '')
			$where = "WHERE $filter_sql";
		
		// query
		return $this->db->query("
				SELECT * 
				FROM
				(
					SELECT v.id, partner_company, partner_name, partner_street, 
						partner_street_number, partner_town, partner_zip_code, 
						co.country_name AS partner_country_name, 
						partner_organization_identifier, 
						partner_vat_organization_identifier,assoc_name, 
						assoc_street, assoc_street_number, assoc_town, 
						assoc_zip_code, ca.country_name AS assoc_country_name, 
						assoc_organization_identifier, 
						assoc_vat_organization_identifier, assoc_phone_number,						
						assoc_email, voucher_nr, voucher_type, date_issued, 
						date_paid, currency, text, note, automatically_generated, 
						issuer_id, issuer,
						ea.pohoda AS account_pohoda,
						ec.pohoda AS cash_pohoda,
						ROUND(
							SUM(
								IF(vat_included = 1, 
									((price * quantity) / ROUND((vat_rate + 1), 4)),
									price * quantity)
								), 2) AS price, 
						CEIL(
							SUM(
								IF(vat_included = 1,
									price * quantity, 
									price * quantity * (1 + vat_rate))
								)) AS price_vat
					FROM vouchers v
					LEFT JOIN 
					(
						SELECT id, CONCAT(name, ' ', surname) AS issuer
						FROM users us
					) u ON u.id = v.issuer_id
					LEFT JOIN 
					(
						SELECT vi.id, vi.name, price, quantity, vat_included, 
							vat_rate, voucher_id
						FROM voucher_items vi
						LEFT JOIN vat_rates vr
						ON vr.id = vi.vat_rate_id
					) vi ON v.id = vi.voucher_id
					LEFT JOIN countries co ON v.partner_country_id = co.id
					LEFT JOIN countries ca ON v.assoc_country_id = ca.id
					LEFT JOIN account_external_ids ea ON ea.account_id = v.account_id
					LEFT JOIN account_external_ids ec ON ec.account_id = v.cash_id
					GROUP BY v.id
				) vo $where
				ORDER BY vo.id
			");
	}
	
	/**
	 * Function counts all vouchers.
	 * 
	 * !!!!!! SECURITY WARNING !!!!!!
	 * Be careful when you using this method, param $filter_sql is unprotected
	 * for SQL injections, security should be made at controller site using
	 * Filter_form class.
	 * !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
	 * 
	 * @param string $filter_values
	 * @return integer
	 */
	public function count_all_vouchers($filter_sql = "")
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
				SELECT count(*) AS total 
				FROM
				(
					SELECT v.id, partner_company, partner_name, partner_street, 
						partner_street_number, partner_town, partner_zip_code, 
						co.country_name AS partner_country_name, 
						partner_organization_identifier, 
						partner_vat_organization_identifier, voucher_nr, 
						voucher_type, date_issued, date_paid, currency, text, 
						note, automatically_generated, issuer,
						ROUND(
							SUM(
								IF(vat_included = 1, 
									((price * quantity) / ROUND((vat_rate + 1), 4)),
									price * quantity)
								), 2) AS price, 
						CEIL(
							SUM(
								IF(vat_included = 1,
									price * quantity, 
									price * quantity * (1 + vat_rate))
								)) AS price_vat
					FROM vouchers v
					LEFT JOIN 
					(
						SELECT id, CONCAT(name, ' ', surname) as issuer
						FROM users us
					) u ON u.id = v.issuer_id
					LEFT JOIN 
					(
						SELECT vi.id, vi.name, price, quantity, vat_included, 
							vat_rate, voucher_id
						FROM voucher_items vi
						LEFT JOIN vat_rates vr
						ON vr.id = vi.vat_rate_id
					) vi ON v.id = vi.voucher_id
					LEFT JOIN countries co ON v.partner_country_id = co.id
					GROUP BY v.id
				) vo $where
			")->current()->total;
	}
	
	/**
	 * Function counts members vouchers
	 * 
	 * @param integer $member_id
	 * @return integer
	 */
	public function count_members_vouchers($member_id)
	{
		return $this->db->query("
				SELECT COUNT(*) AS total
				FROM vouchers
				WHERE member_id = ? AND voucher_type = ?
			", $member_id, self::TYPE_RECEIPT)->current()->total;
	}
	
	/**
	 * Returns all partner names by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_names ($like)
	{
		return $this->db->query("
			SELECT DISTINCT partner_name
			FROM vouchers
			WHERE partner_name LIKE ".$this->db->escape("%$like%"));
	}
	
	/**
	 * Returns all streets by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_streets ($like)
	{
		return $this->db->query("
			SELECT DISTINCT partner_street
			FROM vouchers
			WHERE partner_street LIKE ".$this->db->escape("%$like%"));
	}
	
	/**
	 * Returns all towns by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_towns ($like)
	{
		return $this->db->query("
			SELECT DISTINCT partner_town
			FROM vouchers
			WHERE partner_town LIKE ".$this->db->escape("%$like%"));
	}
	
	/**
	 * Returns all zip codes by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_zip_codes ($like)
	{
		return $this->db->query("
			SELECT DISTINCT partner_zip_code
			FROM vouchers
			WHERE partner_zip_code LIKE ".$this->db->escape("%$like%"));
	}
	
	/**
	 * Returns all street numbers by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_street_numbers ($like)
	{
		return $this->db->query("
			SELECT DISTINCT partner_street_number
			FROM vouchers
			WHERE partner_street_number LIKE ".$this->db->escape("%$like%"));
	}
	
	/**
	 * Returns all countries by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_countries ($like)
	{
		return $this->db->query("
			SELECT DISTINCT partner_country_name
			FROM vouchers v
			LEFT JOIN 
			(
				SELECT id, country_name AS partner_country_name
				FROM countries
			) co ON v.partner_country_id = co.id
			WHERE partner_country_name LIKE ".$this->db->escape("%$like%"));
	}
	
	/**
	 * Returns all organization ids by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_organization_ids ($like)
	{
		return $this->db->query("
			SELECT DISTINCT organization_identifier
			FROM vouchers
			WHERE organization_identifier IS NOT NULL AND organization_identifier LIKE " . 
				$this->db->escape("%$like%"));
	}
	
	/**
	 * Returns all VAT organization ids by given like
	 * 
	 * @author Michal Kliment
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_vat_organization_ids ($like)
	{
		return $this->db->query("
			SELECT DISTINCT vat_organization_identifier
			FROM vouchers
			WHERE vat_organization_identifier IS NOT NULL AND vat_organization_identifier LIKE " . 
				$this->db->escape("%$like%"));
	}
	
	/**
	 * Returns all emails by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_emails ($like)
	{
		return $this->db->query("
			SELECT DISTINCT email
			FROM vouchers
			WHERE email IS NOT NULL AND email LIKE " . 
				$this->db->escape("%$like%"));
	}
	
	/**
	 * Returns all phone numbers by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_phone_numbers ($like)
	{
		return $this->db->query("
			SELECT DISTINCT phone_number 
			FROM vouchers
			WHERE phone_number IS NOT NULL AND phone_number LIKE " . 
				$this->db->escape("%$like%"),
				array(Contact_Model::TYPE_PHONE));
	}
	
	/**
	 * Returns all companies by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_companies ($like)
	{
		return $this->db->query("
			SELECT DISTINCT partner_company
			FROM vouchers
			WHERE partner_company LIKE ".$this->db->escape("%$like%"));
	}	
	
	/**
	 * Returns all voucher numbers by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_voucher_numbers ($like)
	{
		return $this->db->query("
			SELECT DISTINCT voucher_nr
			FROM vouchers
			WHERE voucher_nr LIKE ".$this->db->escape("%$like%"));
	}	
	
	/**
	 * Returns all issuers by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_issuers ($like)
	{
		return $this->db->query("
			SELECT DISTINCT issuer
			FROM vouchers v
			LEFT JOIN
			(
				SELECT id, CONCAT(name, ' ', surname) AS issuer
				FROM users
			) u ON v.issuer_id = u.id
			WHERE issuer LIKE ".$this->db->escape("%$like%"));
	}
	
	/**
	 * Returns all texts by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_texts ($like)
	{
		return $this->db->query("
			SELECT DISTINCT text
			FROM vouchers
			WHERE text LIKE ".$this->db->escape("%$like%"));
	}
}
