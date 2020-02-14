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
 * Items from phone invoices
 * 
 * @author Ondřej Fibich
 * @package Model
 *
 * @property integer $id
 * @property integer $phone_invoice_user_id
 * @property Phone_invoice_user_Model $phone_invoice_user
 * @property integer $vat_rate_id
 * @property Vat_rate_Model $vat_rate
 * @property integer $type
 * @property Datitime $datetime
 * @property string $description
 * @property float $price
 * @property boolean $private
 * @property Date $length
 * @property integer $transfered
 * @property string $number
 * @property string $period
 * @property string $apn
 * @property string $roaming_zone
 */
class Phone_invoice_user_item_Model extends ORM
{
	protected $belongs_to = array
	(
		'phone_invoice_user',
		'vat_rate'
	);
	
	const TYPE_CALL					= 1;
	const TYPE_FIXED_CALL			= 2;
	const TYPE_VPN_CALL				= 3;
	const TYPE_SMS_MESSAGE			= 4;
	const TYPE_MMS_MESSAGE			= 5;
	const TYPE_CONNECTION			= 6;
	const TYPE_PAY					= 7;
	const TYPE_THIRDPARTY_PAY		= 8;
	const TYPE_ROAMING_CALL			= 9;
	const TYPE_ROAMING_FIXED_CALL	= 10;
	const TYPE_ROAMING_SMS_MESSAGE	= 11;
	const TYPE_ROAMING_MMS_MESSAGE	= 12;
	const TYPE_ROAMING_CONNECTION	= 13;
	
	private static $types = array
	(
		self::TYPE_CALL					=> 'calls',
		self::TYPE_FIXED_CALL			=> 'fixed calls',
		self::TYPE_VPN_CALL				=> 'VPN calls',
		self::TYPE_SMS_MESSAGE			=> 'SMS messages',
		self::TYPE_MMS_MESSAGE			=> 'MMS messages',
		self::TYPE_CONNECTION			=> 'connections',
		self::TYPE_PAY					=> 'pays',
		self::TYPE_THIRDPARTY_PAY		=> 'third party pays',
		self::TYPE_ROAMING_CALL			=> 'roaming calls',
		self::TYPE_ROAMING_FIXED_CALL	=> 'roaming fixed calls',
		self::TYPE_ROAMING_SMS_MESSAGE	=> 'roaming SMS messages',
		self::TYPE_ROAMING_MMS_MESSAGE	=> 'roaming MMS messages',
		self::TYPE_ROAMING_CONNECTION	=> 'roaming connections',
	);
	
	public static function get_types()
	{
		return array_map('__', self::$types);
	}
	
	public static function get_type($type)
	{
		if (array_key_exists($type, self::$types))
		{
			return __(self::$types[$type]);
		}
		else
		{
			return FALSE;
		}
	}
	
	public function __toString()
	{
		if ($this->description != '')
			$str = $this->description;
		else
			$str = self::get_type ($this->type);
		
		$str .= ' (' . $this->datetime .')';
		
		return $str;
	}
	
	public function is_editable()
	{
		return (!$this->phone_invoice_user->contact_id);
	}
	
	public function get_all_phone_invoice_user_items_by_phone_invoice_user(
		$phone_invoice_user_id,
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
					piui.id,
					piui.vat_rate_id,
					IFNULL(vr.name, '') AS vat_rate_name,
					piui.type,
					piui.datetime,
					piui.description,
					IFNULL(piui.number, '') AS number,
					ROUND(IFNULL(piui.price,0), 2) AS price,
					ROUND(IFNULL(piui.price,0) * vr.vat_rate, 2) AS vat,
					ROUND(
						IFNULL(piui.price,0) * (1 + vr.vat_rate), 2
					) AS price_vat,
					IFNULL(length, '') AS length,
					IFNULL(transfered, 0) AS transfered,
					IFNULL(period, 0) AS period,
					IFNULL(apn, '') AS apn,
					IFNULL(roaming_zone, '') AS roaming_zone,
					piu.locked,
					vr.vat_rate_perc
				FROM phone_invoice_user_items piui
				JOIN phone_invoice_users piu ON piui.phone_invoice_user_id = piu.id
				LEFT JOIN vat_rates vr ON piui.vat_rate_id = vr.id
				WHERE piui.phone_invoice_user_id = ?
			) p
			$where
			$order
			$limit
		", array($phone_invoice_user_id));
	}
	
	public function count_all_phone_invoice_user_items_by_phone_invoice_user(
		$phone_invoice_user_id,
		$filter_sql = ''
	)
	{
		return $this->get_all_phone_invoice_user_items_by_phone_invoice_user(
			$phone_invoice_user_id,
			NULL,
			NULL,
			NULL,
			NULL,
			$filter_sql
		)->count();
	}
	
	public function get_totals_of_calls($user_id)
	{
		return $this->db->query("
		SELECT SEC_TO_TIME( SUM( TIME_TO_SEC( `length` ) ) ) AS total_length, SUM(price) AS total_price, SUM(price_vat) AS total_price_vat
			FROM
			(
				SELECT
					piui.id,
					piui.description,
					IFNULL(piui.number, '') AS number,
					ROUND(IFNULL(piui.price,0), 2) AS price,
					ROUND(IFNULL(piui.price,0) * vr.vat_rate, 2) AS vat,
					ROUND(
						IFNULL(piui.price,0) * (1 + vr.vat_rate), 2
					) AS price_vat,
					IFNULL(length, '') AS length
				FROM phone_invoice_user_items piui
				JOIN phone_invoice_users piu ON piui.phone_invoice_user_id = piu.id
				LEFT JOIN vat_rates vr ON piui.vat_rate_id = vr.id
				WHERE piui.phone_invoice_user_id = ?
			) p
		", $user_id);
	}
	public function get_totals_of_sms($user_id)
	{
		$type = Phone_invoice_user_item_Model::TYPE_SMS_MESSAGE;
		
		return $this->db->query("
			SELECT *
			FROM phone_invoice_user_items piui
			WHERE piui.phone_invoice_user_id = ? AND piui.type = ?
		", $user_id, $type)->count();
	}
}
