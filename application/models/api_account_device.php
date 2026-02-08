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
 * Model for managing tokens which are used for sending notifications
 * to the mobile app Freenetis.
 * 
 * 
 * @property int $id
 * @property int $api_account_id
 * @property string $token - token for sending notifications
 * @property int $enabled - Indicates, if account is enabled and notifications can be send
 * --- USER SETTINGS ---
 * @property int $notification_enabled - If user has enabled notifications on given device
 * @property int $notification_ticket_new - If user wants to be notified about all new tickets
 * @property int $notification_ticket_edit - If user wants to be notified about all changes in tickets
 * @property int $notification_ticket_comment - If user wants to be notified about all new comments in tickets
 * @property int $notification_ticket_own - If user wants to be notified about all changes in tickets assigned to him
 * @property int $notification_monitoring_online - If user wants to be notified about device state changed to ONLINE
 * @property int $notification_monitoring_offline - If user wants to be notified about device state changed to OFFLINE
 * @property datetime $last_change
 * 
 * @author Jakub Juračka
 */
class Api_account_device_Model extends ORM
{
	protected $belongs_to = array('api_account');

	// Enabled/disabled settings constants
	const DISABLED = 0;
	const ENABLED = 1;

	/**
	 * Notification permission types
	 */
	const T_INFORM = 1;
	const T_TICKET_NEW = 2;
	const T_TICKET_EDIT = 3;
	const T_TICKET_COMMENT = 4;
	const T_TICKET_OWN = 5;
	const T_MONITORING_ONLINE = 6;
	const T_MONITORING_OFFLINE = 7;
	
	/**
	 * Creates model without logging.
	 * 
	 * @param integer $id 
	 */
	public function __construct($id = NULL)
	{
		parent::__construct($id);

		// disable action log
		$this->set_logger(FALSE);
	}

	/**
	 * Returns all tokens for monitoring info messages
	 * 
	 * @return array
	 */
	public function get_monitoring_tokens($type = self::T_MONITORING_OFFLINE)
	{
		$suffix = 'offline';

		if($type == self::T_MONITORING_ONLINE)
		{
			$suffix = 'online';
		}

		return $this->where(array
			(
				'enabled' => self::ENABLED,
				'notification_enabled' => self::ENABLED,
				'notification_monitoring_' . $suffix => self::ENABLED
			))
			->select_list('id', 'token');
	}

	// /**
	//  * Returns all tokens for ticket adding messages
	//  * 
	//  * @return array
	//  */
	// public function get_ticket_add_tokens()
	// {
	// 	return $this->where(array
	// 		(
	// 			'enabled' => self::ENABLED,
	// 			'notification_enabled' => self::ENABLED,
	// 			'notification_ticket_new' => self::ENABLED
	// 		))
	// 		->select_list('id', 'token');
	// }

	/**
	 * Returns all tokens for given users
	 * 
	 * @param $user_ids
	 * 
	 * @return array
	 */
	public function get_owners_tokens($user_ids)
	{
		// ids must be array
		if (!is_array($user_ids))
			$user_ids = array($user_ids);

		$data = $this->db->query('
			SELECT ad.id, ad.token
			FROM api_account_devices ad
			JOIN api_accounts aa ON aa.id = ad.api_account_id
			WHERE aa.user_id IN ("' . implode('","', $user_ids) . '") AND 
				aa.enabled = ? AND ad.enabled = ? AND ad.notification_enabled = ? AND ad.notification_ticket_own = ?
			',
			array(self::ENABLED, self::ENABLED, self::ENABLED, self::ENABLED)
		);

		return arr::from_objects($data, 'token');
	}
	
	/**
	 * Function for getting all notification tokens.
	 * 
	 * @return array Notification tokens
	 */
	public function get_all_tokens()
	{
		$tokens = $this->find_all();
		
		$result = array();
		
		foreach($tokens as $t)
		{
			$result[] = $t->token;
		}
		
		return $result;
	}

	/**
	 * Returns tokens for given api account id and given permissions
	 * 
	 * @param int $api_account_id
	 * @param int|array $types - Const from Phone_notifications class (e.g. T_MONITORING)
	 * 
	 * @return array
	 */
	public function get_api_account_tokens($api_account_id, $types = array(self::T_INFORM))
	{
		$where = ' enabled = ' . self::ENABLED . ' AND notification_enabled = ' . self::ENABLED;

		if(!is_array($types))
		{
			$types = array($types);
		}

		$w = 'AND (0';
		
		if(in_array(self::T_MONITORING_ONLINE, $types))
		{
			$w .= ' OR notification_monitoring_online = ' . self::ENABLED;
		}
		if(in_array(self::T_MONITORING_OFFLINE, $types))
		{
			$w .= ' OR notification_monitoring_offline = ' . self::ENABLED;
		}
		if(in_array(self::T_TICKET_OWN, $types))
		{
			$w .= ' OR notification_ticket_own = ' . self::ENABLED;
		}
		if(in_array(self::T_TICKET_NEW, $types))
		{
			$w .= ' OR notification_ticket_new = ' . self::ENABLED;
		}
		if(in_array(self::T_TICKET_EDIT, $types))
		{
			$w .= ' OR notification_ticket_edit = ' . self::ENABLED;
		}
		if (in_array(self::T_TICKET_COMMENT, $types))
		{
			$w .= ' OR notification_ticket_comment = ' . self::ENABLED;
		}

		$w .= ')';

		// If empty, then clear
		$w = str_replace('AND (0)', '', $w);

		return $this->db->query(
			"SELECT token 
			FROM api_account_devices
			WHERE $where $w AND api_account_id = ?",
			array
			(
				$api_account_id
			)
		);
	}

	/**
	 * Returns tokens for given user ids and type
	 * 
	 * @param array $user_ids
	 * @param int $type
	 * 
	 * @return array
	 */
	public function get_users_tokens($user_ids, $type)
	{
		$tokens = array();
		$api_acc_model = new Api_account_Model();

		// Must be array
		if(!is_array($user_ids))
			$user_ids = array($user_ids);

		// Must be uniuque!
		$user_ids = array_unique($user_ids);

		foreach($user_ids as $id)
		{
			$api_accounts = $api_acc_model->get_by_user_id($id);

			// For all api accounts, find valid tickets
			foreach($api_accounts as $aa)
			{
				$ts = $this->get_api_account_tokens($aa->id, $type);

				foreach($ts as $t)
				{
					$tokens[] = $t->token;
				}
			}
		}

		return $tokens;
	}

	/**
	 * Filters users with valid tokens
	 * 
	 * @param array $user_ids
	 */
	public function filter_users($user_ids = NULL)
	{
		if(!$user_ids)
		{
			$user_ids = ORM::factory('api_account')->select_list('id', 'user_id');
		}

		$rows = $this->db->query(
			'SELECT aa.user_id, CONCAT(u.name, " ", u.surname) as name
			FROM api_accounts aa
			JOIN users u ON u.id = aa.user_id
			JOIN api_account_devices at ON at.api_account_id = aa.id
			WHERE aa.user_id IN ("' . implode('","', $user_ids) . '") AND at.enabled = ? AND notification_enabled = ?'
			, array
			(
				self::ENABLED,
				self::ENABLED
			)
		);

		$result = [];

		foreach($rows as $r)
		{
			$result[$r->user_id] = $r->name;
		}

		return $result;
	}
	
}
