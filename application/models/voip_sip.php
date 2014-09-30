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
 * VoIP SIP account
 * 
 * @package Model
 *
 * @property integer $id
 * @property integer $user_id
 * @property User_Model $user
 * @property string $name
 * @property string $accountcode
 * @property string $amaflags
 * @property string $callgroup
 * @property string $callerid
 * @property string $canreinvite
 * @property string $context
 * @property string $defaultip
 * @property string $dtmfmode
 * @property string $fromuser
 * @property string $fromdomain
 * @property string $fullcontact
 * @property string $host
 * @property string $insecure
 * @property string $language
 * @property string $mailbox
 * @property string $md5secret
 * @property string $nat
 * @property string $deny
 * @property string $permit
 * @property string $mask
 * @property string $pickupgroup
 * @property string $port
 * @property string $qualify
 * @property string $restrictcid
 * @property string $rtptimeout
 * @property string $rtpholdtimeout
 * @property string $secret
 * @property string $type
 * @property string $username
 * @property string $disallow
 * @property string $allow
 * @property string $musiconhold
 * @property integer $regseconds
 * @property string $ipaddr
 * @property string $regexten
 * @property string $cancallforward
 * @property string $setvar
 * @property string $auth
 * @property integer $provider
 */
class Voip_sip_Model extends ORM
{
	protected $belongs_to = array('user');
	
	/**
	 * provider names
	 */
	const NFX_NAME = 'NFX';
	const IPEX_NAME = 'IPEX';
	
	/*
	 *  provider types
	 */
	const NFX_TYPE = 1;
	const IPEX_TYPE = 2;
	
	/*
	 *  voice forwarding options
	 */
	const FWD_OFF = 1;
	const FWD_VOICEMAIL = 2;
	const FWD_PHONE_NUMBER = 3;
	
	/**
	 *	providers array
	 */
	private static $providers = array(
										self::NFX_TYPE	=> self::NFX_NAME,
										self::IPEX_TYPE	=> self::IPEX_NAME
	);
	
	/**
	 *	providers array
	 */
	private static $voice_fwd = array(
										self::FWD_OFF	=> 'Off',
										self::FWD_VOICEMAIL	=> 'Voicemail',
										self::FWD_PHONE_NUMBER => 'Phone number'
	);
	
	/**
	 * Returns providers name
	 * 
	 * @param integer $provider
	 * 
	 * @return string
	 */
	public static function get_providers_name($provider)
	{
		if (isset(self::$providers[$provider]))
		{
			return self::$providers[$provider];
		}
		
		return $provider;
	}
	
	/**
	 * Returns array with providers 
	 * 
	 * @return array		provider type => provider name
	 */
	public static function get_providers()
	{
		return self::$providers;
	}
	
	/**
	 * Returns translated array with forwarding types
	 * 
	 * @return array
	 */
	public static function get_fwd_types()
	{
		return array(
						self::FWD_OFF			=> __(self::$voice_fwd[self::FWD_OFF]),
						self::FWD_VOICEMAIL		=> __(self::$voice_fwd[self::FWD_VOICEMAIL]),
						self::FWD_PHONE_NUMBER	=> __(self::$voice_fwd[self::FWD_PHONE_NUMBER])
						
		);
	}
	
	/**
	 * Creates function for VoIP views
	 * 
	 * @author Ondřej Fibich
	 * @see Voip_sip_Model#create_views
	 */
	public static function create_functions()
	{
		$db = Database::instance();
		$db->query("DROP FUNCTION IF EXISTS getstate;");
		$db->query("
			CREATE FUNCTION `getstate`(state INT) RETURNS varchar(255) CHARSET utf8
				NO SQL
			IF state = 0 THEN
				return \"active\";
			ELSE
				return \"blocked\";
			END IF
		");
		$db->query("DROP FUNCTION IF EXISTS gettype;");
		$db->query("
			CREATE FUNCTION `gettype`(type INT) RETURNS varchar(255) CHARSET utf8
				NO SQL
			IF type = 0 THEN
			   return \"prepaid\";
			ELSE
			  return \"postpaid\";
			END IF
		");
	}
	
	/**
	 * Creates views for VoIP synchronization to SIP server
	 * 
	 * @author Ondřej Fibich
	 */
	public static function create_views()
	{
		$db = Database::instance();
		
		/* Add view voip_lbilling_accounts */
		
		$db->query("DROP VIEW IF EXISTS voip_lbilling_accounts;");
		$db->query("
			CREATE VIEW `voip_lbilling_accounts` AS
			select
				`u`.`id` AS `id`,
				`m`.`id` AS `userid`,
				`v`.`name` AS `cid`,
				`getstate`(`m`.`locked`) AS `state`,
				_utf8'0' AS `limit`,
				_utf8'unart-basic' AS `tarif`,
				concat(`m`.`name`,_utf8' - ',`u`.`login`) AS `descr`
			from
			(
				(
					`members` `m` join `users` `u` on
					(
						(
							`u`.`member_id` = `m`.`id`
						)
					)
				) join `voip_sips` `v` on
				(
					(
						`v`.`user_id` = `u`.`id`
					)
				)
			) where (`m`.`type` <> _utf8'15' && `v`.`provider` = ?);
		", self::NFX_TYPE);

		/* Add view voip_lbilling_payments */
		
		$db->query("DROP VIEW IF EXISTS voip_lbilling_payments;");
		$db->query("
			CREATE VIEW `voip_lbilling_payments` AS
			select
				`t`.`id` AS `id`,
				`m`.`id` AS `userid`,
				unix_timestamp(`t`.`creation_datetime`) AS `date`,
				`t`.`amount` AS `value`,
				`t`.`type` AS `state`,
				`t`.`text` AS `descr`
			from 
			(
				(
					`transfers` `t` join `accounts` `a` on
					(
						(
							`t`.`origin_id` = `a`.`id`
						)
					)
				) join `members` `m` on
				(
					(
						`m`.`id` = `a`.`member_id`
					)
				)
			) where (`t`.`type` = _utf8'3');
		");
		
		/* Add view voip_lbilling_users */
		
		$db->query("DROP VIEW IF EXISTS `voip_lbilling_users`;");
		$db->query("
			CREATE VIEW `voip_lbilling_users` AS
			select
				distinct `m`.`id` AS `id`,
				`m`.`voip_billing_type` AS `type`,
				`getstate`(`m`.`locked`) AS `state`,
				`m`.`voip_billing_limit` AS `limit`,
				_utf8'CZK' AS `currency`,
				`m`.`name` AS `descr`
			from 
			(
				(
					`members` `m` join `users` `u` on
					(
						(
							`u`.`member_id` = `m`.`id`
						)
					)
				) join `voip_sips` `v` on
				(
					(
						`v`.`user_id` = `u`.`id`
					)
				)
			) where (`m`.`type` <> _utf8'15' && `v`.`provider` = ?) order by `m`.`id`;
		", self::NFX_TYPE);
	}

	/**
	 * Checks pre requirements for VoIP
	 *
	 * @author Ondřej Fibich
	 * @return boolean
	 */
	public function check_pre_requirements()
	{
		return ($this->function_exists('getstate') &&
				$this->function_exists('gettype') &&
				$this->table_exists('voip_lbilling_accounts') &&
				$this->table_exists('voip_lbilling_payments') &&
				$this->table_exists('voip_lbilling_users'));
	}
	
    /**
     * Function counts all records.
	 * 
     * @return integer
     */
	public function count_all_records_grouped_by_member($filter_sql = "")
	{
		// optimalization
		$where = '';
		
		if (!empty($filter_sql))
		{
			$where = "WHERE $filter_sql";
		}
		
		// query
		return $this->db->query("
				SELECT COUNT(*) AS total
				FROM 
				(
					SELECT users.member_id AS member_id,
						members.name AS mname,
						voip_sips.provider
					FROM voip_sips
					INNER JOIN users ON voip_sips.user_id = users.id
					INNER JOIN members ON users.member_id = members.id
					GROUP BY members.id, provider
				) vs $where
		")->current()->total;
	}

    /**
	 * Function gets one record by user.
	 * 
	 * @param integer $user_id
	 * @return Mysql_Result
	 */
	public function get_record_by_user_limited($user_id)
	{
		return $this->db->query("
				SELECT id, name, user_id, provider
				FROM voip_sips WHERE user_id=?
		", $user_id);
	}

    /**
	 * Function gets one record by user.
	 * 
	 * @param integer $user_id
	 * @return Mysql_Result
	 */
	public function get_record_by_user($user_id)
	{
		return $this->db->query("
				SELECT *
				FROM voip_sips
				WHERE user_id=?
		", $user_id);
	}

	/**
	 * Function gets all records by member.
	 * 
	 * @param integer $limit_from
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @return Mysql_Result
	 */
	public function get_all_records_grouped_by_member(
			$limit_from = 0, $limit_results = 20,
			$order_by = 'name', $order_by_direction = 'asc', $filter_sql = '')
	{
		// order by direction check
		$order_by_direction = strtolower($order_by_direction);
		if ($order_by_direction != 'desc')
		{
			$order_by_direction = 'asc';
		}
		
		//filter
		$where = '';
		
		if ($filter_sql != '')
		{
			$where = 'WHERE ' . $filter_sql;
		}
		
		// query
		return $this->db->query("
				SELECT * 
				FROM 
				(
					SELECT voip_sips.id,
						users.member_id AS member_id,
						members.name AS mname,
						voip_sips.provider,
						COUNT(*) AS comments_count,
						GROUP_CONCAT(CONCAT(voip_sips.name, ' - ', users.name, ' ', users.surname)
										ORDER BY voip_sips.name ASC SEPARATOR '\n') AS comments,
						members.locked AS locked
					FROM voip_sips
					INNER JOIN users ON voip_sips.user_id = users.id
					INNER JOIN members ON users.member_id = members.id
					GROUP BY members.id, provider
					ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
					LIMIT " . intval($limit_from) . ", " . intval($limit_results) ."
				) vs $where
		");
	}
	
	/**
	 * Function gets members records grouped by provider.
	 * 
	 * @param integer $member_id
	 * @return Mysql_Result
	 */
	public function get_members_records_grouped_by_provider($member_id)
	{	
		// query
		return $this->db->query("
				SELECT * 
				FROM 
				(
					SELECT voip_sips.id,
						voip_sips.provider,
						COUNT(*) AS comments_count,
						GROUP_CONCAT(CONCAT(voip_sips.name, ' - ', users.name, ' ', users.surname)
										ORDER BY voip_sips.name ASC SEPARATOR '\n') AS comments
					FROM voip_sips
					INNER JOIN users ON voip_sips.user_id = users.id
					INNER JOIN members ON users.member_id = members.id
					WHERE users.member_id = ?
					GROUP BY provider
				) vs 
		", $member_id);
	}

    /**
	 * Function gets all records by member
	 * 
	 * @param integer $member_id
	 * @param integer $provider
	 * @return Mysql_Result
	 */
	public function get_all_record_by_member_limited($member_id, $provider)
	{
		return $this->db->query("
				SELECT v.id, v.name AS phone_number, v.user_id, 
					CONCAT(u.name, ' ', u.surname) AS user_name
				FROM voip_sips v
				INNER JOIN users u ON v.user_id = u.id
				WHERE u.member_id = ? AND v.provider = ?
		", $member_id, $provider);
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
			SELECT DISTINCT name 
			FROM voip_sips
			WHERE name LIKE " . 
				$this->db->escape("%$like%"));
	}
	
	/**
	 * Returns all user names by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_users ($like)
	{
		return $this->db->query("
			SELECT DISTINCT us.name 
			FROM voip_sips vs
			LEFT JOIN 
			(
				SELECT id, CONCAT(u.name, ' ', u.surname) AS name
				FROM users u
			) us
			ON us.id = vs.user_id
			WHERE us.name LIKE " . 
				$this->db->escape("%$like%"));
	}
	
	/**
	 * Returns all member names by given like
	 * 
	 * @author Jan Dubina
	 * @param string $like
	 * @return MySQL_Result 
	 */
	public function get_all_members ($like)
	{
		return $this->db->query("
			SELECT DISTINCT m.name
			FROM voip_sips vs
			LEFT JOIN users u ON vs.user_id = u.id
			LEFT JOIN members m ON u.member_id = m.id
			WHERE m.name LIKE " . 
				$this->db->escape("%$like%"));
	}
	
	/**
	 * Returns members providers
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $member_id
	 * @return array 
	 */
	public function get_members_providers ($member_id)
	{
		$result = $this->db->query("
						SELECT provider
						FROM voip_sips vs
						LEFT JOIN users u ON vs.user_id = u.id
						LEFT JOIN members m ON u.member_id = m.id
						WHERE m.id = ?",
						$member_id);
		
		$return = array();
		
		foreach ($result as $r)
			$return[] = $r->provider;
		
		return $return;
	}
}
