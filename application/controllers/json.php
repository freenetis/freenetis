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
 * Controller contains methods which are accessed by AJAX and returned as 
 * JSON document. 
 * 
 * PHP8.1-tested
 * 
 * @author	Michal Kliment
 * @package Controller
 */
class Json_Controller extends Controller
{
	const CUZK_WHISPER_URL = "http://ags.cuzk.cz/arcgis/rest/services/RUIAN/Vyhledavaci_sluzba_nad_daty_RUIAN/MapServer/exts/GeocodeSOE/findAddressCandidates";
	const CUZK_WHISPER_TYPE_ADDRESS_POINT = 'AdresniMisto';
    const CUZK_WHISPER_TYPE_PARCEL_POINT = 'ParcelaDefinicniBod';
    const CUZK_WHISPER_TYPE_DISTRICT = 'CastObce';
	
	/**
	 * Send headers for JSON
	 * 
	 * @author Ondřej Fibich
	 */
	public static function send_json_headers()
	{
		@header('Cache-Control: no-cache, must-revalidate');
		@header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
		@header('Content-type: application/json');
	}
	
	/**
	 * 	Send headers for each function
	 */
	public function __construct()
	{
		parent::__construct();
		// self::send_json_headers();
	}
	
	/**
	 * @see MY_Controller#is_preprocesor_enabled()
	 */
	protected function is_preprocesor_enabled()
	{
		return FALSE;
	}
	
	/**
	 * The text a search field was typed into, and how many rows it wants.
	 *
	 * Every search endpoint below reads its input the same way (WHISPER-01):
	 * an empty query answers with nothing rather than with the first thirty
	 * rows of the table, so opening a form asks for no data at all.
	 *
	 * @return array|NULL  array(query, limit), or NULL when there is nothing
	 *                     to search for
	 */
	private function search_input()
	{
		$query = trim((string) $this->input->get('query'));
		$limit = intval($this->input->get('limit'));

		if ($limit <= 0 || $limit > 100)
		{
			$limit = 30;
		}

		if ($query === '')
		{
			return NULL;
		}

		return array($query, $limit);
	}

	/**
	 * The id a search field is asking to have named, if it is asking for one.
	 *
	 * @return integer|NULL
	 */
	private function search_id()
	{
		$id = trim((string) $this->input->get('id'));

		return ($id !== '' && ctype_digit($id)) ? intval($id) : NULL;
	}

	/**
	 * Answers a search field with the options it asked for.
	 *
	 * @param array $rows  rows carrying `id` and `label`
	 */
	private function search_answer($rows)
	{
		$result = array();

		foreach ($rows as $row)
		{
			$result[] = array(
				'id' => (string) $row->id,
				'label' => $row->label
			);
		}

		echo json_encode($result);
	}

	/**
	 * Users matching what was typed - by login, by name, by surname, and by
	 * the two ways a full name gets written.
	 *
	 * @param string $query
	 * @param integer $limit
	 * @param string $login_prefix  what stands between the name and the login
	 * @param string $login_suffix  what closes the login off, if anything -
	 *                              each form labels a user its own way
	 * @return Database_Result
	 */
	private static function search_users($query, $limit, $login_prefix = ' - ',
			$login_suffix = '', $extra_where = '')
	{
		$like = Database::instance()->escape('%' . $query . '%');
		$prefix = Database::instance()->escape($login_prefix);
		$suffix = Database::instance()->escape($login_suffix);

		return Database::instance()->query("
			SELECT u.id, CONCAT(
					COALESCE(u.surname, ''), ' ', COALESCE(u.name, ''),
					" . $prefix . ", COALESCE(u.login, ''), " . $suffix . "
				) AS label
			FROM users u
			WHERE (u.login LIKE " . $like . "
				OR u.name LIKE " . $like . "
				OR u.surname LIKE " . $like . "
				OR CONCAT(u.name, ' ', u.surname) LIKE " . $like . "
				OR CONCAT(u.surname, ' ', u.name) LIKE " . $like . ")
				" . $extra_where . "
			ORDER BY u.surname, u.name
			LIMIT " . $limit . "
		");
	}

	/**
	 * Members matching what was typed - by name or by id, since the id is
	 * what appears on payments and in most of the printed paperwork.
	 *
	 * @param string $query
	 * @param integer $limit
	 * @return Database_Result
	 */
	private static function search_members($query, $limit)
	{
		$like = Database::instance()->escape('%' . $query . '%');

		return Database::instance()->query("
			SELECT m.id, CONCAT(COALESCE(m.name, ''), ' (#', m.id, ')') AS label
			FROM members m
			WHERE m.name LIKE " . $like . "
				OR m.id LIKE " . $like . "
			ORDER BY m.name
			LIMIT " . $limit . "
		");
	}

	/**
	 * A condition that holds when every word typed is found somewhere in the
	 * columns given, whatever order they came in.
	 *
	 * One LIKE over the whole query asks for the words together and in the
	 * order they were typed, so a device named "Slavicin Pilot - router" is
	 * not found by "router slavicin"; and the columns carry a Czech
	 * collation, which reads 'c' and the accented one as different letters,
	 * so the accents have to be typed as well. Each word is matched on its
	 * own here, against any of the columns, under a collation that reads a
	 * letter and its accented form as the same.
	 *
	 * A word may also be found by a condition of its own, such as a
	 * subquery over the rows a device has, in which `:matches(column)`
	 * stands for that column matching the word.
	 *
	 * @param string $query
	 * @param array $columns     column names or SQL expressions
	 * @param array $conditions  SQL conditions with `:matches(column)`
	 * @return string            SQL condition, true when there is nothing to ask
	 */
	private static function matches_every_word($query, array $columns,
			array $conditions = array())
	{
		// preg_split answers FALSE, not an array, for a query that is not
		// valid UTF-8 - a stray %C3 in the address bar would take the whole
		// endpoint down with it.
		$words = preg_split('/\s+/u', trim((string) $query), -1, PREG_SPLIT_NO_EMPTY);

		if (!is_array($words) || !count($words) || !count($columns))
		{
			return '1';
		}

		$per_word = array();

		foreach ($words as $word)
		{
			$like = Database::instance()->escape('%' . $word . '%');
			$anywhere = array();

			foreach ($columns as $column)
			{
				$anywhere[] = self::matches_like($column, $like);
			}

			foreach ($conditions as $condition)
			{
				$anywhere[] = preg_replace_callback(
						'/:matches\(((?:[^()]++|\((?1)\))*)\)/',
						function ($match) use ($like)
						{
							return self::matches_like($match[1], $like);
						},
						$condition
				);
			}

			$per_word[] = '(' . implode(' OR ', $anywhere) . ')';
		}

		return '(' . implode(' AND ', $per_word) . ')';
	}

	/**
	 * A column matching an escaped LIKE pattern, accents ignored.
	 *
	 * @param string $column
	 * @param string $like
	 * @return string
	 */
	private static function matches_like($column, $like)
	{
		return 'CONVERT(' . $column . ' USING utf8) '
				. 'COLLATE utf8_general_ci LIKE ' . $like;
	}

	/**
	 * Devices matching what was typed - by name, by id, or by the name of
	 * the user who owns them.
	 *
	 * @param string $query
	 * @param integer $limit
	 * @return Database_Result
	 */
	private static function search_devices($query, $limit)
	{
		$where = self::matches_every_word($query, array(
			'd.name', 'd.id',
			"CONCAT(COALESCE(u.name, ''), ' ', COALESCE(u.surname, ''))"
		));

		return Database::instance()->query("
			SELECT d.id, CONCAT(
					COALESCE(d.name, ''), ' (#', d.id, ')'
				) AS label
			FROM devices d
			LEFT JOIN users u ON u.id = d.user_id
			WHERE " . $where . "
			ORDER BY d.name
			LIMIT " . $limit . "
		");
	}

	/**
	 * Accounts matching what was typed - by the account name, by its id, or
	 * by the id of the member it belongs to, labelled the way the transfer
	 * forms label an account.
	 *
	 * @param string $query
	 * @param integer $limit
	 * @param mixed $attribute_id  restricts the search to one kind of account
	 * @return Database_Result
	 */
	private static function search_accounts($query, $limit, $attribute_id = NULL)
	{
		$like = Database::instance()->escape('%' . $query . '%');
		$account_id_label = Database::instance()->escape(' - ' . __('Account ID') . ' ');
		$member_id_label = Database::instance()->escape(' - ' . __('Member ID') . ' ');
		$of_attribute = ($attribute_id === NULL)
				? ''
				: ' AND a.account_attribute_id = ' .
						Database::instance()->escape($attribute_id);

		return Database::instance()->query("
			SELECT a.id, CONCAT(
					COALESCE(a.name, ''), " . $account_id_label . ", a.id,
					" . $member_id_label . ", COALESCE(a.member_id, '')
				) AS label
			FROM accounts a
			WHERE (a.name LIKE " . $like . "
				OR a.id LIKE " . $like . "
				OR a.member_id LIKE " . $like . ")" . $of_attribute . "
			ORDER BY a.name
			LIMIT " . $limit . "
		");
	}

	/**
	 * Address points matching what was typed - by their own name, by street
	 * and number, or by town.
	 *
	 * @param string $query
	 * @param integer $limit
	 * @return Database_Result
	 */
	private static function search_address_points($query, $limit)
	{
		// The only field this serves is `named_address_point`, which has
		// always offered named places only - searching the other four
		// thousand would change what the field means.
		$like = Database::instance()->escape('%' . $query . '%');

		// Labelled by name alone, the way the field's own options always were -
		// street and town are searched, not shown, so a place reads the same
		// whether it arrived with the form or came back from here.
		return Database::instance()->query("
			SELECT ap.id, ap.name AS label
			FROM address_points ap
			LEFT JOIN streets s ON s.id = ap.street_id
			LEFT JOIN towns t ON t.id = ap.town_id
			WHERE ap.name IS NOT NULL AND ap.name <> ''
			AND (
				ap.name LIKE " . $like . "
				OR s.street LIKE " . $like . "
				OR t.town LIKE " . $like . "
				OR CONCAT(COALESCE(s.street, ''), ' ', COALESCE(ap.street_number, '')) LIKE " . $like . "
			)
			ORDER BY t.town, s.street, ap.street_number
			LIMIT " . $limit . "
		");
	}

	/**
	 * VLANs matching what was typed - by name or by tag number.
	 *
	 * @param string $query
	 * @param integer $limit
	 * @return Database_Result
	 */
	private static function search_vlans($query, $limit)
	{
		$where = self::matches_every_word($query, array(
			'v.name', 'v.tag_802_1q'
		));

		return Database::instance()->query("
			SELECT v.id, CONCAT(COALESCE(v.name, ''), ' (', v.tag_802_1q, ')') AS label
			FROM vlans v
			WHERE " . $where . "
			ORDER BY v.name
			LIMIT " . $limit . "
		");
	}

	/**
	 * The one VLAN a field asks for by id.
	 *
	 * A field that has just had a VLAN created behind it knows the new
	 * record's id and nothing else - the label it has to show is the one
	 * thing the browser cannot have. Asking for it as text works where the
	 * id is part of what the field searches, as it is for members and
	 * devices; a VLAN's numbers are its tag, so searching "1103" there means
	 * tag 1103, not the record.
	 *
	 * @param integer $id
	 * @return Database_Result
	 */
	private static function vlan_by_id($id)
	{
		return Database::instance()->query("
			SELECT v.id, CONCAT(COALESCE(v.name, ''), ' (', v.tag_802_1q, ')') AS label
			FROM vlans v
			WHERE v.id = " . intval($id) . "
		");
	}
	
	/**
	 * Function to return accounts belong to account type. Returned array has
	 * name of account as key and its ID as a value due to JSON eval order bug.
	 * 
	 * @author Michal Kliment
	 * @param number $origin_account_id
	 */
	public function get_accounts_by_type($origin_account_id = NULL)
	{
		// access control
		$origin_account = new Account_Model($origin_account_id);
		
		if ($origin_account->id == 0)
		{
			Controller::error(RECORD);
		}

		if (!$this->acl_check_new('Accounts_Controller', 'transfers', $origin_account->member_id))
		{
			Controller::error(ACCESS);
		}

		$id = $this->input->get('id');
		
		$accounts = $origin_account->get_some_doubleentry_account_names_grouped(
				$origin_account_id, $id
		);
		
		$arr_accounts = array();

		foreach ($accounts as $i => $account)
		{	// hack fliping because of JSON order browser bug
			$arr_accounts[$i] = array_flip($account);
		}

		echo json_encode($arr_accounts);
	}

	/**
	 * Returns grouped double-entry account options for frontend search fields.
	 *
	 * @param integer $origin_account_id
	 */
	public function transfer_account_options($origin_account_id = NULL)
	{
		$origin_account = new Account_Model($origin_account_id);

		if ($origin_account->id == 0)
		{
			Controller::error(RECORD);
		}

		if (!$this->acl_check_new('Accounts_Controller', 'transfers', $origin_account->member_id))
		{
			Controller::error(ACCESS);
		}

		$query = trim((string) $this->input->get('query'));
		$limit = intval($this->input->get('limit'));

		if ($limit <= 0 || $limit > 100)
		{
			$limit = 30;
		}

		$allowed_types = array(
			Account_attribute_Model::CREDIT,
			Account_attribute_Model::OPERATING,
			Account_attribute_Model::PROJECT,
			Account_attribute_Model::MEMBER_FEES
		);

		$where = array(
			'a.id <> ' . intval($origin_account_id),
			'a.account_attribute_id IN (' . implode(', ', array_map('intval', $allowed_types)) . ')'
		);

		$keys = array(__('Association'), __('Members'));
		$groups = array(
			$keys[0] => array(),
			$keys[1] => array()
		);

		if ($query === '')
		{
			echo json_encode(array('groups' => $groups));
			return;
		}

		$like = Database::instance()->escape('%' . $query . '%');
		$where[] = '('
			. 'a.name LIKE ' . $like
			. ' OR m.name LIKE ' . $like
			. ' OR a.id LIKE ' . $like
			. ' OR a.account_attribute_id LIKE ' . $like
			. ' OR a.member_id LIKE ' . $like
			. ' OR CONCAT(a.name, \' (\', a.id, \', \', '
			. 'a.account_attribute_id, \', \', a.member_id, \')\') LIKE '
			. $like
			. ')';

		$accounts = Database::instance()->query("
			SELECT a.id, a.name, a.member_id, m.name AS member_name,
				a.account_attribute_id
			FROM accounts a
			JOIN members m ON a.member_id = m.id
			WHERE " . implode(' AND ', $where) . "
			ORDER BY a.name, a.id
			LIMIT " . $limit . "
		");

		foreach ($accounts as $account)
		{
			$group_key = $account->member_id == Member_Model::ASSOCIATION
				? $keys[0]
				: $keys[1];

			$groups[$group_key][] = array(
				'id' => (string) $account->id,
				'label' => $account->name . ' (' . $account->id . ', '
					. $account->account_attribute_id . ', '
					. $account->member_id . ')'
			);
		}

		echo json_encode(array('groups' => $groups));
	}

	/**
	 * Returns users that can be assigned as a new engineer of the given
	 * device (i.e. not already an engineer of it), for frontend search
	 * fields.
	 *
	 * @param integer $device_id
	 */
	public function device_engineer_options($device_id = NULL)
	{
		if (!$this->acl_check_new('Devices_Controller', 'engineer'))
		{
			Controller::error(ACCESS);
		}

		$device_id = (int) $device_id;

		if (!$device_id)
		{
			Controller::warning(PARAMETER);
		}

		$query = trim((string) $this->input->get('query'));
		$limit = intval($this->input->get('limit'));

		if ($limit <= 0 || $limit > 100)
		{
			$limit = 30;
		}

		if ($query === '')
		{
			echo json_encode(array());
			return;
		}

		$like = Database::instance()->escape('%' . $query . '%');

		$users = Database::instance()->query("
			SELECT u.id, CONCAT(
					COALESCE(u.surname, ''), ' ', COALESCE(u.name, ''),
					' (', COALESCE(u.login, ''), ')'
				) AS label
			FROM users u
			WHERE u.id NOT IN (
					SELECT de.user_id FROM device_engineers de
					WHERE de.device_id = " . $device_id . "
				)
				AND (u.login LIKE " . $like . "
					OR u.name LIKE " . $like . "
					OR u.surname LIKE " . $like . "
					OR CONCAT(u.name, ' ', u.surname) LIKE " . $like . "
					OR CONCAT(u.surname, ' ', u.name) LIKE " . $like . ")
			ORDER BY u.surname, u.name
			LIMIT " . $limit . "
		");

		$result = array();

		foreach ($users as $user)
		{
			$result[] = array(
				'id' => (string) $user->id,
				'label' => $user->label
			);
		}

		echo json_encode($result);
	}

	/**
	 * Returns users that can be assigned as a new admin of the given
	 * device (i.e. not already an admin of it), for frontend search
	 * fields.
	 *
	 * @param integer $device_id
	 */
	public function device_admin_options($device_id = NULL)
	{
		if (!$this->acl_check_new('Devices_Controller', 'admin'))
		{
			Controller::error(ACCESS);
		}

		$device_id = (int) $device_id;

		if (!$device_id)
		{
			Controller::warning(PARAMETER);
		}

		$input = $this->search_input();

		if ($input === NULL)
		{
			echo json_encode(array());
			return;
		}

		// Labelled `surname name - login`, the same way the field's own
		// options are, so a user reads the same whether it arrived with the
		// form or came back from a search.
		$this->search_answer(self::search_users(
				$input[0], $input[1], ' - ', '',
				"AND u.id NOT IN (
					SELECT da.user_id FROM device_admins da
					WHERE da.device_id = " . $device_id . "
				)"
		));
	}

	/**
	 * Returns members for frontend search fields (ticket_system/edit
	 * "Member" field), instead of loading the whole members table into a
	 * plain dropdown.
	 */
	public function member_options()
	{
		if (!$this->acl_check_view('Members_Controller', 'members'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_member_search();
	}

	/**
	 * The member search behind every member-picking field, once its own
	 * endpoint has checked that this user may use it.
	 */
	private function answer_member_search()
	{
		$input = $this->search_input();

		if ($input === NULL)
		{
			echo json_encode(array());
			return;
		}

		$this->search_answer(self::search_members($input[0], $input[1]));
	}

	/**
	 * Members that can be picked as the partner of an invoice.
	 */
	public function invoice_member_options()
	{
		if (!$this->acl_check_edit('Accounts_Controller', 'invoices') &&
			!$this->acl_check_new('Accounts_Controller', 'invoices'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_member_search();
	}

	/**
	 * Members that can be picked as the owner of an account.
	 */
	public function account_member_options()
	{
		if (!$this->acl_check_edit('Accounts_Controller', 'accounts') &&
			!$this->acl_check_new('Accounts_Controller', 'accounts'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_member_search();
	}

	/**
	 * Members that can be picked as the member a user belongs to.
	 */
	public function user_member_options()
	{
		if (!$this->acl_check_edit('Users_Controller', 'users') &&
			!$this->acl_check_new('Users_Controller', 'users'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_member_search();
	}

	/**
	 * Members that can be picked in the system settings.
	 */
	public function settings_member_options()
	{
		// The same check settings/ticket_system itself makes, not the nearest
		// similar one - the ACL of a search endpoint has to match the form
		// that uses it (the lesson of PAGE-03).
		if (!module::e('ticket_system') ||
			!$this->acl_check_edit('Settings_Controller', 'sms_settings'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_member_search();
	}

	public function device_owner_options()
	{
		if (!$this->acl_check_edit('Devices_Controller', 'devices') &&
			!$this->acl_check_new('Devices_Controller', 'devices'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_user_search(' (', ')');
	}

	/**
	 * The user search behind every user-picking field, once its own endpoint
	 * has checked that this user may use it.
	 *
	 * @param string $login_prefix
	 * @param string $login_suffix
	 */
	private function answer_user_search($login_prefix = ' - ', $login_suffix = '',
			$extra_where = '')
	{
		$input = $this->search_input();

		if ($input === NULL)
		{
			echo json_encode(array());
			return;
		}

		$this->search_answer(self::search_users(
				$input[0], $input[1], $login_prefix, $login_suffix, $extra_where
		));
	}

	/**
	 * Users that can be picked as the engineer of a device.
	 */
	public function device_engineer_user_options()
	{
		if (!$this->acl_check_edit('Devices_Controller', 'engineer') &&
			!$this->acl_check_new('Devices_Controller', 'engineer'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_user_search();
	}

	/**
	 * Returns worker options for the work report forms.
	 *
	 * The add form used to be handed every user in the database up front.
	 */
	public function work_report_user_options()
	{
		if (!$this->acl_check_new('Work_reports_Controller', 'work_report') &&
			!$this->acl_check_edit('Work_reports_Controller', 'work_report'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_user_search();
	}

	/**
	 * Users that can be picked as the one who added a member.
	 */
	public function member_user_options()
	{
		if (!$this->acl_check_edit('Members_Controller', 'members') &&
			!$this->acl_check_new('Members_Controller', 'members'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_user_search();
	}

	/**
	 * Users that can be picked as the one a work belongs to.
	 */
	public function work_user_options()
	{
		if (!$this->acl_check_edit('Works_Controller', 'work') &&
			!$this->acl_check_new('Works_Controller', 'work'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_user_search();
	}

	/**
	 * Users that can be picked as the one a request belongs to.
	 */
	public function request_user_options()
	{
		if (!$this->acl_check_edit('Requests_Controller', 'request') &&
			!$this->acl_check_new('Requests_Controller', 'request'))
		{
			Controller::error(ACCESS);
		}

		// The association itself cannot file a request against itself, so the
		// form never offered its users - and neither does the search.
		$this->answer_user_search(' - ', '', 'AND u.member_id <> ' .
				Database::instance()->escape(Member_Model::ASSOCIATION));
	}

	/**
	 * Accounts that can be picked in a bank transfer.
	 */
	public function bank_transfer_account_options()
	{
		if (!$this->acl_check_edit('Accounts_Controller', 'bank_transfers') &&
			!$this->acl_check_new('Accounts_Controller', 'bank_transfers'))
		{
			Controller::error(ACCESS);
		}

		$input = $this->search_input();

		if ($input === NULL)
		{
			echo json_encode(array());
			return;
		}

		$this->search_answer(self::search_accounts(
				$input[0], $input[1], Account_attribute_Model::CREDIT
		));
	}

	/**
	 * Address points that can be picked as the place a device stands at.
	 */
	public function address_point_options()
	{
		if (!$this->acl_check_view('Address_points_Controller', 'address_point'))
		{
			Controller::error(ACCESS);
		}

		$input = $this->search_input();

		if ($input === NULL)
		{
			echo json_encode(array());
			return;
		}

		$this->search_answer(self::search_address_points($input[0], $input[1]));
	}

	/**
	 * VLANs that can be picked for an interface.
	 */
	public function vlan_options()
	{
		// Every field this serves sits in an interface form, so editing an
		// interface has to be enough - a user allowed to open the form but not
		// to browse VLANs would otherwise face a field that answers nothing.
		if (!$this->acl_check_view('Vlans_Controller', 'vlan') &&
			!$this->acl_check_new('Ifaces_Controller', 'iface') &&
			!$this->acl_check_edit('Ifaces_Controller', 'iface'))
		{
			Controller::error(ACCESS);
		}

		$id = $this->search_id();

		if ($id !== NULL)
		{
			$this->search_answer(self::vlan_by_id($id));
			return;
		}

		$input = $this->search_input();

		if ($input === NULL)
		{
			echo json_encode(array());
			return;
		}

		$this->search_answer(self::search_vlans($input[0], $input[1]));
	}

	public function subnet_options()
	{
		if (!$this->acl_check_new('Ip_addresses_Controller', 'ip_address') &&
			!$this->acl_check_edit('Ip_addresses_Controller', 'ip_address') &&
			!$this->acl_check_new('Devices_Controller', 'devices') &&
			!$this->acl_check_edit('Devices_Controller', 'devices'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_subnet_search();
	}

	/**
	 * The QoS ceiling of a speed group, as the speed field writes it.
	 *
	 * views/js/speed_groups.php fills the ceiling from whichever parent group
	 * is picked - unless the user has typed their own, which it tracks by
	 * hand. get_speed_group() answers with the group's every column, so it
	 * cannot be derived from directly; this answers with the one value the
	 * field wants (JS-03).
	 */
	public function speed_group_ceil()
	{
		if (!$this->acl_check_new('Speed_groups_Controller', 'speed_groups') &&
			!$this->acl_check_edit('Speed_groups_Controller', 'speed_groups'))
		{
			Controller::error(ACCESS);
		}

		$speed_group = new Speed_group_Model((int) $this->input->get('speed_group_id'));

		if (!$speed_group->id)
		{
			echo json_encode(NULL);
			return;
		}

		// Worked out the way get_speed_group() does rather than through
		// Speed_group_Model::get_ceil(), whose property_exists() checks do not
		// see an ORM row's columns and answer with an empty string.
		$ceil = network::speed($speed_group->d_ceil);

		if ($speed_group->d_ceil != $speed_group->u_ceil)
		{
			$ceil = network::speed($speed_group->u_ceil) . '/' .
					network::speed($speed_group->d_ceil);
		}

		echo json_encode($ceil);
	}

	/**
	 * Device templates of one type, for the connection request forms.
	 *
	 * The legacy view reloads the template dropdown by hand whenever the type
	 * changes (views/js/connection_requests.php); this is the same list, asked
	 * for declaratively (JS-03). get_device_templates_by_type() stays where it
	 * is - the old frontend and devices_add still call it, and it has no
	 * permission check of its own to tighten without changing what they can
	 * already do.
	 */
	public function connection_request_device_template_options()
	{
		if (!$this->acl_check_new('Connection_Requests_Controller', 'request') &&
			!$this->acl_check_edit('Connection_Requests_Controller', 'request'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_device_template_options();
	}

	/**
	 * The same list for the device form, which picks a template the same way
	 * (views/js/devices_add.php reloads it on a type change too) - its own
	 * endpoint, because its own permission guards it.
	 */
	public function device_template_options()
	{
		if (!$this->acl_check_new('Devices_Controller', 'devices') &&
			!$this->acl_check_edit('Devices_Controller', 'devices'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_device_template_options();
	}

	/**
	 * Device templates of one type, once an endpoint of its own has checked
	 * that this user may ask.
	 */
	private function answer_device_template_options()
	{
		$query = trim((string) $this->input->get('query'));
		$templates = ORM::factory('device_template')
				->where('enum_type_id', $this->input->get('type'));

		if ($query !== '')
		{
			$templates->like('name', $query);
		}

		$templates = $templates->orderby('name')->find_all();

		$options = array();

		foreach ($templates as $template)
		{
			$options[] = array
			(
				'id'	=> (string) $template->id,
				'label'	=> $template->name
			);
		}

		echo json_encode($options);
	}

	/**
	 * The template devices/add picks when the device type changes.
	 *
	 * views/js/devices_add.php reloads the template list for the type and
	 * selects the one flagged as default - and since that list has no empty
	 * option, the browser leaves the first one selected when none is.
	 */
	public function device_default_template()
	{
		if (!$this->acl_check_new('Devices_Controller', 'devices'))
		{
			Controller::error(ACCESS);
		}

		$type = $this->input->get('type');

		$template = ORM::factory('device_template')
				->where('enum_type_id', $type)
				->where('default', 1)
				->find();

		if (!$template->id)
		{
			$template = ORM::factory('device_template')
					->where('enum_type_id', $type)
					->orderby('name')
					->find();
		}

		if (!$template->id)
		{
			echo json_encode(NULL);
			return;
		}

		echo json_encode(array
		(
			'id'	=> (string) $template->id,
			'label'	=> $template->name
		));
	}

	/**
	 * The device name devices/add shows after the type changes.
	 *
	 * views/js/devices_add.php renames the device only while its name has at
	 * most two words - the owner's surname and the type it was given last -
	 * and then keeps the first of them with the new type's name after it.
	 */
	public function device_name_for_type()
	{
		if (!$this->acl_check_new('Devices_Controller', 'devices'))
		{
			Controller::error(ACCESS);
		}

		$name = (string) $this->input->get('name');
		$parts = explode(' ', $name);

		if (count($parts) > 2)
		{
			echo json_encode(NULL);
			return;
		}

		$enum_type = new Enum_type_Model();
		$types = $enum_type->get_values(Enum_type_Model::DEVICE_TYPE_ID);
		$type = $this->input->get('type');
		$text = isset($types[$type]) ? $types[$type] : '';

		echo json_encode(trim($parts[0] . ($text ? ' ' . $text : '')));
	}

	/**
	 * The device template a connection request should hold for a given type.
	 *
	 * The legacy view reloads the list and then selects the template the
	 * record already has if it is still among them, and the one flagged as
	 * default otherwise. `current` is what the field arrived holding, so
	 * switching the type away and back keeps the original choice rather than
	 * replacing it with the default (JS-03).
	 */
	public function connection_request_default_device_template()
	{
		if (!$this->acl_check_new('Connection_Requests_Controller', 'request') &&
			!$this->acl_check_edit('Connection_Requests_Controller', 'request'))
		{
			Controller::error(ACCESS);
		}

		$type = $this->input->get('type');
		$current = $this->input->get('current');

		if ($current)
		{
			$kept = ORM::factory('device_template')
					->where('enum_type_id', $type)
					->where('id', $current)
					->find();

			if ($kept->id)
			{
				echo json_encode(array
				(
					'id'	=> (string) $kept->id,
					'label'	=> $kept->name
				));
				return;
			}
		}

		$template = ORM::factory('device_template')
				->where('enum_type_id', $type)
				->where('default', 1)
				->find();

		if (!$template->id)
		{
			echo json_encode(NULL);
			return;
		}

		echo json_encode(array
		(
			'id'	=> (string) $template->id,
			'label'	=> $template->name
		));
	}

	/**
	 * Subnets that can be picked for a cloud.
	 */
	public function cloud_subnet_options($cloud_id = NULL)
	{
		if (!$this->acl_check_edit('Clouds_Controller', 'clouds') &&
			!$this->acl_check_new('Clouds_Controller', 'clouds'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_subnet_search($cloud_id);
	}

	/**
	 * Subnets that can be picked for a speed group.
	 */
	public function speed_group_subnet_options()
	{
		if (!$this->acl_check_edit('Speed_groups_Controller', 'speed_groups') &&
			!$this->acl_check_new('Speed_groups_Controller', 'speed_groups'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_subnet_search();
	}

	/**
	 * The subnet search behind every subnet-picking field, once its own
	 * endpoint has checked that this user may use it.
	 *
	 * Answers in groups, the shape the searching dropdown reads.
	 */
	/**
	 * Devices the user does not administer yet - the set device_admins/edit_user
	 * offers, searched rather than listed (WHISPER-01).
	 *
	 * @param integer $user_id
	 */
	public function device_admin_device_options($user_id = NULL)
	{
		if (!$this->acl_check_new('Devices_Controller', 'admin'))
		{
			Controller::error(ACCESS);
		}

		$user_id = (int) $user_id;

		if (!$user_id)
		{
			Controller::warning(PARAMETER);
		}

		$input = $this->search_input();

		if ($input === NULL)
		{
			echo json_encode(array());
			return;
		}

		list ($query, $limit) = $input;
		$where = self::matches_every_word($query, array(
			'd.name', 'd.id',
			"CONCAT(COALESCE(u.name, ''), ' ', COALESCE(u.surname, ''))"
		));

		$this->search_answer(Database::instance()->query("
			SELECT d.id, CONCAT(COALESCE(d.name, ''), ' (#', d.id, ')') AS label
			FROM devices d
			LEFT JOIN users u ON u.id = d.user_id
			WHERE d.id NOT IN (
					SELECT da.device_id FROM device_admins da
					WHERE da.user_id = " . $user_id . "
				)
				AND " . $where . "
			ORDER BY d.name
			LIMIT " . $limit . "
		"));
	}

	/**
	 * Users for an ACL group's member list.
	 */
	public function aro_group_user_options()
	{
		if (!$this->acl_check_edit('Aro_groups_Controller', 'aro_group'))
		{
			Controller::error(ACCESS);
		}

		$input = $this->search_input();

		if ($input === NULL)
		{
			echo json_encode(array());
			return;
		}

		$this->search_answer(self::search_users($input[0], $input[1], ' - '));
	}

	/**
	 * Users a cloud can still be given as admins. With a cloud in the URL the
	 * ones it already has are left out, the way the list it replaces did.
	 *
	 * @param integer $cloud_id
	 */
	public function cloud_admin_options($cloud_id = NULL)
	{
		if (!$this->acl_check_edit('Clouds_Controller', 'clouds') &&
			!$this->acl_check_new('Clouds_Controller', 'clouds'))
		{
			Controller::error(ACCESS);
		}

		$input = $this->search_input();

		if ($input === NULL)
		{
			echo json_encode(array());
			return;
		}

		$extra = '';

		if ($cloud_id !== NULL && is_numeric($cloud_id))
		{
			$extra = "AND u.id NOT IN (
					SELECT cu.user_id FROM clouds_users cu
					WHERE cu.cloud_id = " . intval($cloud_id) . "
				)";
		}

		$this->search_answer(
				self::search_users($input[0], $input[1], ' - ', '', $extra)
		);
	}

	/**
	 * Devices an active link can be attached to.
	 */
	public function device_active_link_device_options()
	{
		if (!$this->acl_check_new('Device_active_links_Controller', 'active_links') &&
			!$this->acl_check_edit('Device_active_links_Controller', 'active_links'))
		{
			Controller::error(ACCESS);
		}

		$input = $this->search_input();

		if ($input === NULL)
		{
			echo json_encode(array());
			return;
		}

		$this->search_answer(self::search_devices($input[0], $input[1]));
	}

	/**
	 * Members, for the fields that pick one. Each form has its own endpoint
	 * because each has its own ACL (WHISPER-01) - the set is the same.
	 */
	public function address_point_member_options()
	{
		// The field is the filter on address_points/show_all, so viewing the
		// listing is the right bar rather than editing a record.
		if (!$this->acl_check_view('Address_points_Controller', 'address_point'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_member_search();
	}

	public function bank_account_member_options()
	{
		if (!$this->acl_check_new('Accounts_Controller', 'bank_accounts') &&
			!$this->acl_check_edit('Accounts_Controller', 'bank_accounts'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_member_search();
	}

	public function members_fee_member_options()
	{
		if (!$this->acl_check_new('Members_Controller', 'fees') &&
			!$this->acl_check_edit('Members_Controller', 'fees'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_member_search();
	}

	public function subnet_owner_member_options()
	{
		if (!$this->acl_check_new('Subnets_Controller', 'subnet') &&
			!$this->acl_check_edit('Subnets_Controller', 'subnet'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_member_search();
	}

	/**
	 * Accounts for transfers/add, where both ends are picked by hand and
	 * neither is fixed by the URL - unlike transfer_account_options.
	 */
	public function transfer_add_account_options()
	{
		if (!$this->acl_check_new('Accounts_Controller', 'transfers'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_account_search();
	}

	/**
	 * Members a membership can be transferred from: former members without
	 * debt that have not transferred their membership already.
	 *
	 * The two fields of membership_transfers do not offer members, they offer
	 * two narrow sets, and an endpoint that ignored that would offer people
	 * the form then refuses (WHISPER-01).
	 */
	public function membership_transfer_from_options()
	{
		if (!$this->acl_check_new('Membership_transfers_Controller', 'membership_transfer'))
		{
			Controller::error(ACCESS);
		}

		$this->answer_membership_member_search(
				"m.type = " . intval(Member_Model::TYPE_FORMER) . "
					AND EXISTS (
						SELECT 1 FROM accounts a
						WHERE a.member_id = m.id AND a.balance >= 0
					)
					AND m.id NOT IN (
						SELECT mt.from_member_id FROM membership_transfers mt
					)"
		);
	}

	/**
	 * Members a membership can be transferred to: everyone the "from" set
	 * leaves out, minus those that have already received one. Editing a
	 * transfer keeps its own recipient on offer, the way the form does.
	 *
	 * @param integer $membership_transfer_id
	 */
	public function membership_transfer_to_options($membership_transfer_id = NULL)
	{
		if (!$this->acl_check_new('Membership_transfers_Controller', 'membership_transfer') &&
			!$this->acl_check_edit('Membership_transfers_Controller', 'membership_transfer'))
		{
			Controller::error(ACCESS);
		}

		$keep = '';

		if ($membership_transfer_id !== NULL && is_numeric($membership_transfer_id))
		{
			$keep = "m.id = (
					SELECT mt.to_member_id FROM membership_transfers mt
					WHERE mt.id = " . intval($membership_transfer_id) . "
				) OR ";
		}

		// Mirrors the form's own test: `not former` there means not in the
		// former-without-debt set, so a former member in debt does pass.
		$this->answer_membership_member_search(
				"(" . $keep . "(
					NOT (
						m.type = " . intval(Member_Model::TYPE_FORMER) . "
						AND EXISTS (
							SELECT 1 FROM accounts a
							WHERE a.member_id = m.id AND a.balance >= 0
						)
					)
					AND m.id NOT IN (
						SELECT mt.to_member_id FROM membership_transfers mt
					)
				))"
		);
	}

	/**
	 * Members for the membership transfer fields, labelled exactly the way
	 * Member_Model::get_all_members_to_dropdown() labels them.
	 *
	 * @param string $condition  what narrows the set, as SQL
	 */
	private function answer_membership_member_search($condition)
	{
		$input = $this->search_input();

		if ($input === NULL)
		{
			echo json_encode(array());
			return;
		}

		list ($query, $limit) = $input;
		$like = Database::instance()->escape('%' . $query . '%');
		// What the field shows. Searching this rather than the raw columns
		// means what is typed always appears in what comes back - a company
		// is found by its own name, a person by theirs either way round.
		$name = "IF(
				CONCAT(u.name, ' ', u.surname) = m.name,
				CONCAT(u.surname, ' ', u.name),
				m.name
			)";

		$this->search_answer(Database::instance()->query("
			SELECT m.id, CONCAT(" . $name . ", ' (ID ', m.id, ')') AS label
			FROM members m
			JOIN users u ON u.member_id = m.id AND u.type = " .
				intval(User_Model::MAIN_USER) . "
			WHERE " . $condition . "
				AND (" . $name . " LIKE " . $like . "
					OR m.id LIKE " . $like . "
					OR CONCAT(u.name, ' ', u.surname) LIKE " . $like . ")
			ORDER BY label
			LIMIT " . $limit . "
		"));
	}

	/**
	 * Interfaces a link can be extended with, grouped by their device.
	 *
	 * An air link takes wireless interfaces only, the way the list this
	 * replaces narrowed itself (Ifaces_Controller::add_iface_to_link) - and
	 * without that narrowing the field offered every interface there is.
	 *
	 * @param integer $link_id
	 */
	public function link_iface_options($link_id = NULL)
	{
		if (!$this->acl_check_edit('Ifaces_Controller', 'iface'))
		{
			Controller::error(ACCESS);
		}

		$link = new Link_Model((int) $link_id);

		if (!$link->id)
		{
			Controller::error(RECORD);
		}

		$groups = array();
		$input = $this->search_input();

		if ($input === NULL)
		{
			echo json_encode(array('groups' => new stdClass()));
			return;
		}

		list ($query, $limit) = $input;
		$where = self::matches_every_word($query, array(
			'i.name', 'i.mac', 'd.name'
		));
		$of_type = ($link->medium == Link_Model::MEDIUM_AIR)
				? ' AND i.type = ' . intval(Iface_Model::TYPE_WIRELESS)
				: '';

		$ifaces = Database::instance()->query("
			SELECT i.id, i.name, COALESCE(d.name, '') AS device_name
			FROM ifaces i
			LEFT JOIN devices d ON d.id = i.device_id
			WHERE " . $where . $of_type . "
			ORDER BY d.name, i.name
			LIMIT " . $limit . "
		");

		foreach ($ifaces as $iface)
		{
			$group = $iface->device_name;

			if (!isset($groups[$group]))
			{
				$groups[$group] = array();
			}

			$groups[$group][] = array(
				'id' => (string) $iface->id,
				'label' => $iface->name
			);
		}

		echo json_encode(array('groups' => $groups ? $groups : new stdClass()));
	}

	/**
	 * Interfaces, grouped by their device, for ip_addresses/add when it is
	 * opened without a device or an interface - the only branch that would
	 * otherwise list all 26 808 of them.
	 */
	public function ip_address_iface_options()
	{
		if (!$this->acl_check_new('Ip_addresses_Controller', 'ip_address'))
		{
			Controller::error(ACCESS);
		}

		$groups = array();
		$input = $this->search_input();

		if ($input === NULL)
		{
			echo json_encode(array('groups' => new stdClass()));
			return;
		}

		list ($query, $limit) = $input;
		$where = self::matches_every_word($query, array(
			'i.name', 'i.mac', 'd.name'
		));

		$ifaces = Database::instance()->query("
			SELECT i.id, i.name, COALESCE(d.name, '') AS device_name
			FROM ifaces i
			LEFT JOIN devices d ON d.id = i.device_id
			WHERE " . $where . "
			ORDER BY d.name, i.name
			LIMIT " . $limit . "
		");

		foreach ($ifaces as $iface)
		{
			$group = $iface->device_name;

			if (!isset($groups[$group]))
			{
				$groups[$group] = array();
			}

			$groups[$group][] = array(
				'id' => (string) $iface->id,
				'label' => $iface->name
			);
		}

		echo json_encode(array('groups' => $groups ? $groups : new stdClass()));
	}

	/**
	 * Accounts, grouped into the association's and the members' the way the
	 * fields that list them do.
	 *
	 */
	private function answer_account_search()
	{
		$keys = array(__('Association'), __('Members'));
		$groups = array($keys[0] => array(), $keys[1] => array());
		$input = $this->search_input();

		if ($input === NULL)
		{
			echo json_encode(array('groups' => $groups));
			return;
		}

		list ($query, $limit) = $input;
		$like = Database::instance()->escape('%' . $query . '%');
		$account_id_label = Database::instance()->escape(' - ' . __('Account ID') . ' ');
		$member_id_label = Database::instance()->escape(' - ' . __('Member ID') . ' ');

		$accounts = Database::instance()->query("
			SELECT a.id, a.member_id, CONCAT(
					COALESCE(a.name, ''), " . $account_id_label . ", a.id,
					" . $member_id_label . ", COALESCE(a.member_id, '')
				) AS label
			FROM accounts a
			JOIN members m ON m.id = a.member_id
			WHERE (a.name LIKE " . $like . "
				OR a.id LIKE " . $like . "
				OR a.member_id LIKE " . $like . ")
			ORDER BY a.name
			LIMIT " . $limit . "
		");

		foreach ($accounts as $account)
		{
			$key = ($account->member_id == Member_Model::ASSOCIATION)
					? $keys[0] : $keys[1];

			$groups[$key][] = array(
				'id' => (string) $account->id,
				'label' => $account->label
			);
		}

		echo json_encode(array('groups' => $groups));
	}

	private function answer_subnet_search($not_in_cloud_id = NULL)
	{
		$input = $this->search_input();
		$groups = array(__('Subnets') => array());

		if ($input === NULL)
		{
			echo json_encode(array('groups' => $groups));
			return;
		}

		list ($query, $limit) = $input;

		$cidr_expr = "CONCAT(s.network_address, '/', " .
			"32-log2((~inet_aton(s.netmask) & 0xffffffff) + 1))";
		$where = self::matches_every_word($query, array(
			's.name', 's.network_address', 's.id', $cidr_expr,
			"CONCAT(" . $cidr_expr . ", ': ', s.name)"
		));
		$contains_ip = '';

		if (valid::ip($query))
		{
			$ip_expr = "INET_ATON(" . Database::instance()->escape($query) . ")";
			$contains_ip = "OR (" . $ip_expr . " >= INET_ATON(s.network_address)
					AND " . $ip_expr . " < INET_ATON(s.network_address) +
						((~INET_ATON(s.netmask) & 0xffffffff) + 1))";
		}

		// A field that offers what a record does not have yet must not offer
		// what it already has - the search has to narrow the same way the
		// list it replaced did (Cloud_Model::select_list_of_subnets_not_in).
		$exclude = '';

		if ($not_in_cloud_id !== NULL && is_numeric($not_in_cloud_id))
		{
			$exclude = "AND s.id NOT IN (
					SELECT cs.subnet_id
					FROM clouds_subnets cs
					WHERE cs.cloud_id = " . intval($not_in_cloud_id) . "
				)";
		}

		$subnets = Database::instance()->query("
			SELECT s.id, s.name, s.network_address,
				32-log2((~inet_aton(s.netmask) & 0xffffffff) + 1) AS mask
			FROM subnets s
			WHERE (" . $where . " " . $contains_ip . ") " . $exclude . "
			ORDER BY INET_ATON(s.network_address), s.id
			LIMIT " . $limit . "
		");

		foreach ($subnets as $subnet)
		{
			$groups[__('Subnets')][] = array
			(
				'id' => (string) $subnet->id,
				'label' => $subnet->network_address . '/' . $subnet->mask .
					': ' . $subnet->name
			);
		}

		echo json_encode(array('groups' => $groups));
	}

	/**
	 * The device an IP address is already assigned to, in the sense of the
	 * ip_address_check validator: an address of an interface, not of a
	 * member. The device is named only to a reader allowed to see devices.
	 *
	 * @param string $ip_address
	 * @return array|NULL  device_id and device, empty when not to be named
	 */
	private function ip_address_taken_by($ip_address)
	{
		$taken = Database::instance()->query("
			SELECT d.id, d.name
			FROM ip_addresses ip
			LEFT JOIN ifaces i ON i.id = ip.iface_id
			LEFT JOIN devices d ON d.id = i.device_id
			WHERE ip.ip_address = ? AND ip.member_id IS NULL
			ORDER BY d.id IS NULL, ip.id
			LIMIT 1
		", $ip_address)->current();

		if (!$taken)
		{
			return NULL;
		}

		$named = $taken->id && $this->acl_check_view('Devices_Controller', 'devices');

		return array
		(
			'device_id' => $named ? (string) $taken->id : '',
			'device' => $named ? (string) $taken->name : ''
		);
	}

	/**
	 * Finds the best matching subnet for a typed IPv4 address, and says
	 * whether the address is already assigned (taken).
	 */
	public function subnet_for_ip()
	{
		if (!$this->acl_check_new('Ip_addresses_Controller', 'ip_address') &&
			!$this->acl_check_edit('Ip_addresses_Controller', 'ip_address') &&
			!$this->acl_check_new('Devices_Controller', 'devices'))
		{
			Controller::error(ACCESS);
		}

		$ip_address = trim((string) $this->input->get('ip_address'));

		if ($ip_address === '')
		{
			echo json_encode(array('state' => false));
			return;
		}

		if (valid::ip($ip_address))
		{
			$subnet_model = new Subnet_Model();
			$subnets = array_filter(array(
					$subnet_model->get_subnet_containing_ip($ip_address)
			));
		}
		else
		{
			$range_expr = "((~INET_ATON(s.netmask) & 0xffffffff) + 1)";
			$subnets = Database::instance()->query("
				SELECT s.id, s.name, s.network_address,
					32-log2(" . $range_expr . ") AS mask
				FROM subnets s
				WHERE s.network_address LIKE " . Database::instance()->escape($ip_address . '%') . "
				ORDER BY INET_ATON(s.network_address), s.id
				LIMIT 1
			");
		}

		foreach ($subnets as $subnet)
		{
			$label = $subnet->network_address . '/' . $subnet->mask .
				': ' . $subnet->name;

			echo json_encode(array
			(
				'state' => true,
				'option' => array
				(
					'id' => (string) $subnet->id,
					'key' => (string) $subnet->id,
					'label' => $label
				),
				'taken' => valid::ip($ip_address)
						? $this->ip_address_taken_by($ip_address) : NULL
			));
			return;
		}

		echo json_encode(array('state' => false));
	}
	
	/**
	 * Whisper towns from remote server
	 * 
	 * @author Jakub Juracka
	 */
	public function whisper_town()
	{
		$town = $this->input->get('town');
		$term = $this->input->get('term');

		if(!$town && $term)
		{
			$town = $term;
		}

		$ruian = new Ruian();

		if($ruian->is_connected())
		{
			$data = $ruian->whisper_town($town);
			echo json_encode($data);
		}
	}
	
	/**
	 * Whisper districts from remote server
	 * 
	 * @author Jakub Juracka
	 */
	public function whisper_district()
	{
		$town = trim((string) $this->input->get('town'));
		$district = trim((string) $this->input->get('district'));

		$term = trim((string) $this->input->get('term'));

		if(!$district && $term)
		{
			$district = $term;
		}

		$ruian = new Ruian();

		if($ruian->is_connected())
		{
			$data = $ruian->whisper_district($district, $town);
			echo json_encode($data);
		}
	}

	public function change_ticket_state()
	{
		$ticket_id = $this->input->post('id');
		$state = $this->input->post('state_id');
		$agreed = $this->input->post('agreed_date');
		$done = $this->input->post('done_date');
		$planned_from = $this->input->post('planned_from');
		$planned_to = $this->input->post('planned_to');
		$auto_close = $this->input->post('auto_close_date');
		$priority = $this->input->post('priority_id');
		$comment = $this->input->post('comment');
		$duration = $this->input->post('duration');

		$ticket = new Ticket_Model($ticket_id);

		if (!$ticket->id)
		{
			header("HTTP/1.1 404 Not Found");
			die;
		}

		$user_model = new User_Model();
		$all_users = $user_model->select_list_to_ticket();

		//Get assigned users
		$assigned_users = array();

		// Get planned datetime
		$planned_date_start = $planned_from ? date("Y-m-d", strtotime($planned_from)) : null;
		$planned_date_end = $planned_to ? date("Y-m-d", strtotime($planned_to)) : null;

		// Agreed date
		$agreed_date = $agreed ? date('Y-m-d H:i:s', strtotime($agreed)) : null;

		// Get datetime of done work
		$done_date = $done ? date('Y-m-d H:i:s', strtotime($done)) : null;

		// Get auto-close date
		$auto_close_date = $auto_close ? date("Y-m-d", strtotime($auto_close)) : null;

		// Check data validity
		$errors = [];
		// Save dates by state
		if ($state == Ticket_Model::STATE_PLANNED)
		{
			if(!$planned_from)
			{
				header("HTTP/1.1 404 Not Found");
				echo __('Invalid date') . ": " . $planned_from;
				die;
			}
			if(!$planned_to)
			{
				header("HTTP/1.1 404 Not Found");
				echo __('Invalid date') . ": " . $planned_to;
				die;
			}
		}
		else if ($state == Ticket_Model::STATE_AGREED || $state == Ticket_Model::STATE_IN_PROGRESS)
		{
			if(!$agreed)
			{
				header("HTTP/1.1 404 Not Found");
				echo __('Invalid date') . ": " . $agreed;
				die;
			}
		}
		else if ($state == Ticket_Model::STATE_DONE || 
				$state == Ticket_Model::STATE_FOR_INVOICING ||
				$state == Ticket_Model::STATE_MAKE_CONTRACT)
		{
			if(!$done)
			{
				header("HTTP/1.1 404 Not Found");
				echo __('Invalid date') . ": " . $done;
				die;
			}
		}
		else if($state == Ticket_Model::STATE_WAITING)
		{
			if(!$auto_close)
			{
				header("HTTP/1.1 404 Not Found");
				echo __('Invalid date') . ": " . $auto_close;
				die;
			}
		}

		try
		{
			$old_ticket = clone $ticket;

			$ticket->transaction_start();

			// Save dates by state
			if ($state == Ticket_Model::STATE_NEW)
			{
				$ticket->planned_date_start = NULL;
				$ticket->planned_date_end = NULL;
				$ticket->agreed_date = NULL;
				$ticket->done_date = NULL;
			}
			else if ($state == Ticket_Model::STATE_PLANNED)
			{
				$ticket->planned_date_start = $planned_date_start;
				$ticket->planned_date_end = $planned_date_end;
				$ticket->done_date = NULL;
				$ticket->agreed_date = NULL;
			}
			else if($state == Ticket_Model::STATE_IN_PROGRESS)
			{
				$ticket->done_date = NULL;
				$ticket->agreed_date = $ticket->state == Ticket_Model::STATE_AGREED ? $ticket->agreed_date : NULL;
			}
			else if ($state == Ticket_Model::STATE_AGREED)
			{
				$ticket->agreed_date = $agreed_date;
				$ticket->done_date = NULL;
			}
			else if ($state == Ticket_Model::STATE_DONE || 
					$state == Ticket_Model::STATE_FOR_INVOICING || 
					$state == Ticket_Model::STATE_MAKE_CONTRACT)
			{
				$ticket->done_date = $done_date;
			}
			else if ($state == Ticket_Model::STATE_WAITING)
			{
				$ticket->auto_close_date = $auto_close_date;
			}
			else
			{
				throw new Exception("Wrong ticket state.");
			}

			$duration = explode(':', $duration);
			if(count($duration) > 1)
			{
				$duration = (intval($duration[0]) < 10 ? '0'.intval($duration[0]) : intval($duration[0])) . ':' .
					(intval($duration[1]) < 10 ? '0'.intval($duration[1]) : intval($duration[1]));
			}
			else
			{
				$duration = '02:00';
			}

			// Save another data
			$ticket->state = $state;
			$ticket->priority = $priority;
			$ticket->duration = $duration;

			// Get changes and save them
			$ticket_changes = $ticket->get_ticket_changes();

			$ticket->save_throwable();

			// Add comment if set
			if($comment && trim(strval($comment)) !== '')
			{
				// Add ticket edit info to the comment
				$adj_comment = __('Ticket state change') . ': <b>' . $ticket->get_ticket_state($ticket->state) . "</b>\n\n<br/>" . __("Comment") . ': ' . $comment;

				$ticket_comment = new Tickets_comment_Model();

				$ticket_comment->ticket_id = $ticket->id;
				$ticket_comment->comment = $adj_comment;
				$ticket_comment->user_id = $this->session->get('user_id');

				$ticket_comment->save_throwable();

				// Add info to the changes
				if(count($ticket_changes))
				{
					$ticket_changes['added_comment'] = array
					(
						'old' => '',
						'new' => $comment
					);
				}
			}
			
			if(count($ticket_changes))
			{
				$ticket_changes_model = new Tickets_change_Model();
				$ticket_changes_model->ticket_id = $ticket->id;
				$ticket_changes_model->user_id = $this->session->get('user_id');

				$ticket_changes_model->save_throwable();

				// Save changes detail
				foreach($ticket_changes as $attr => $values)
				{
					$ticket_change_detail = new Tickets_changes_detail_Model();

					$ticket_change_detail->tickets_change_id = $ticket_changes_model->id;
					$ticket_change_detail->attribute = $attr;
					$ticket_change_detail->old_value = $values['old'];
					$ticket_change_detail->new_value = $values['new'];

					$ticket_change_detail->save_throwable();
				}
			}


			// Send notification users watching current ticket
			if(FALSE && count($ticket_changes))
			{
				$watcher = new Watcher_Model();
				$ts_c = new Ticket_system_Controller();

				// Send info about ticket editing
				$message_model = new Message_Model();
				$message = $message_model->get_message_by_type(Message_Model::TICKET_EDIT);

				$ap = ($ticket->address_point->street ? $ticket->address_point->street->street : $ticket->address_point->town->quarter)
						. ' ' . $ticket->address_point->street_number . ', ' . $ticket->address_point->town->town;

				$message_data = $ts_c->get_ticket_changes_to_message($old_ticket, $ticket, $assigned_users, $assigned_users);
				$message_data['address'] = $ap;

				$ticket_title = !$ticket->title ? ($ticket->name ? $ticket->name : $ticket->member->name) : htmlspecialchars_decode($ticket->title);
				$email_subject = "#$ticket->id - $ticket_title";

				$watcher->send_messages_by_object(
					Watcher_Model::TICKET, 
					$ticket->id, 
					$email_subject,
					$message, 
					$message_data, 
					Settings::get('ticket_watching_enabled') && Settings::get("ticket_watching_edit"));
			}

			$ticket->transaction_commit();
		}
		catch (Exception $ex)
		{
			$ticket->transaction_rollback();
			header("HTTP/1.1 404 Not Found");
			echo $ex->getMessage();
			die;
		}

		// Return updated ticket detail
		$this->calendar_tickets($ticket->id);
	}

	/**
	 * Loads data to the ticket calendar
	 */
	public function calendar_tickets($id = NULL)
	{
		if($id)
		{
			$tickets = [new Ticket_Model($id)];
		}
		else
		{
			$from = $this->input->get('from');
			$to = $this->input->get('to') ? $this->input->get('to') : null;

			$tickets = ORM::factory('ticket')->get_calendar_events($from, $to);
		}

		$json = [];

		foreach($tickets as $t)
		{
			$duration = explode(':', $t->duration ? $t->duration : "");
			if(count($duration) == 2)
				$shift = intval($duration[0]) * 3600 + intval($duration[1])*60;
			else
				$shift = 2*3600; // Default 2 hours

			// Set datetime
			if(!empty($t->agreed_date))
			{
				$start = $t->agreed_date;
			}
			else if (!empty($t->done_date))
			{
				$start = $t->done_date;
			}
			else
			{
				continue; // No way, how to show in the calendar
			}

			$end = date('Y-m-d H:i', strtotime($start) + $shift);

			// Contact
			$member = ORM::factory('member', $t->member_id);
			$ap = ORM::factory('address_point', $t->address_point_id);
			$u = ORM::factory('user', $t->user_id);

			$street = ($ap->street->street ? $ap->street->street : $ap->town->quarter);
			$street_num = $ap->street_number;

			$json[] = array
				(
					'id' => $t->id,
					'start_date' => $start,
					'end_date'	 => $end,
					'contact' 	 => [
					"name" => $t->name ? $t->name : $member->name,
					"address" => $ap->__toString(),
					"short_address" => $ap->id ? $ap->town->town . ($street ? ", $street" : "") . ($street_num ? " $street_num" : "") : '',
					"phone"		=> $t->phone,
					"e-mail"	=> $t->email
				],
				'text'		 => $t->comment,
				"author"	 => $u->name . ' ' . $u->surname,
				"subject"	 => $t->title,
				"type"		 => Ticket_Model::get_ticket_type($t->type),
				"type_id"	 => $t->type,
				"priority"	 => Ticket_Model::get_ticket_priority($t->priority),
				"priority_id"=> $t->priority,
				"state"		 => Ticket_Model::get_ticket_state($t->state),
				"state_id"	 => $t->state,
				"duration"	 => $t->duration,
				'create_date' => $t->create_date,
				'planned_from' => $t->planned_date_start,
				'planned_to' => $t->planned_date_end,
				'agreed_date' => $t->agreed_date,
				'auto_close_date' => $t->auto_close_date,
				'done_date' => $t->done_date,
				'color' => 		Ticket_Model::$ticket_colors[$t->state]
			);
		}

		echo json_encode($json);
		die();
	}
	
	/**
	 * Whisper streets from remote server
	 * 
	 * @author Jakub Juracka
	 */
	public function whisper_street()
	{
		$town = trim((string) $this->input->get('town'));
		$district = trim((string) $this->input->get('district'));
		$street = trim((string) $this->input->get('street'));

		$term = trim((string) $this->input->get('term'));

		if(!$street && $term)
		{
			$street = $term;
		}

		$ruian = new Ruian();

		if($ruian->is_connected())
		{
			$data = $ruian->whisper_street($street, $town, $district);
			echo json_encode($data);
		}
	}

	/**
	 * Returns whisper data of material
	 * 
	 */
	public function get_report_material()
	{
		$material = trim((string) $this->input->get('material'));

		if(!$material)
		{
			return;
		}

		$result = [];

		try
		{
			$material_model = new Job_report_material_Model();
			$result = $material_model->get_name_whisper_data($material);
		}
		catch(Exception $e)
		{
			$result = [];
		}

		echo json_encode($result);
	}
	
	/**
	 * Returns fee details in json format
	 *
	 * @author David Raška
	 */
	public function get_fee_by_id()
	{
		// access control
		if (!$this->acl_check_view('Fees_Controller', 'fees'))
			Controller::Error(ACCESS);

		$id = (int) $this->input->get('id');

		$fee_model = new Fee_Model($id);

		$fee = array(
			'id' =>		$fee_model->id,
			'from' =>	$fee_model->from,
			'to' =>		$fee_model->to,
			'type' =>	$fee_model->type_id
		);

		echo json_encode($fee);
	}

	/**
	 * Returns email detail
	 * 
	 * @author Jakub Juracka
	 */
	public function get_email_detail()
	{
		// access control (same as email/show_communication which uses it)
		if (!$this->acl_check_view('Email_queues_Controller', 'email_queue'))
			Controller::Error(ACCESS);

		$id = (int) $this->input->get('id');

		$email = new Email_queue_Model($id);

		if(!$email->id)
		{
			return null;
		}

		echo json_encode(array
		(
			'id' 	=> $email->id,
			// values are inserted into the page as HTML by JS
			'from' 	=> html::specialchars($email->from),
			'to'	=> html::specialchars($email->to),
			'subject' => html::specialchars($email->subject),
			'body'	=> html::purify($email->body),
			'respond_body' => email::make_history_text(
				html::purify($email->body),
				$email->from,
				html::specialchars($email->from_name ?: $email->from),
				$email->to,
				html::specialchars($email->to_name ?: $email->to),
				$email->create_date,
				html::specialchars($email->subject))
		));
	}

	/**
	 * Returns all fees belongs to fee type in json format
	 *
	 * @author Michal Kliment
	 */
	public function get_fees_by_type()
	{
		// access control
		if (!$this->acl_check_view('Fees_Controller', 'fees'))
			Controller::Error(ACCESS);

		$id = (int) $this->input->get('id');

		$fee_model = new Fee_Model();

		if ($id)
			$fees = $fee_model->get_all_fees_by_fee_type_id($id);
		else
			$fees = $fee_model->get_all_fees();

		$arr_fees = array();
		$arr_fees[0] = '----- ' . __('Select fee') . ' -----';

		foreach ($fees as $fee)
		{
			// tariff of membership interrupt can be add only by adding
			// of new membership interrupt
			if ($fee->special_type_id == Fee_Model::MEMBERSHIP_INTERRUPT)
				continue;

			// name is optional, uses it only if it is not empthy
			$name = ($fee->readonly) ? __('' . $fee->name) : $fee->name;
			$name = ($name != '') ? "- $name " : "";

			$from = text::str_replace('-', '/', $fee->from);
			$to = text::str_replace('-', '/', $fee->to);
			$arr_fees[$fee->id] = "$fee->fee " . __($this->settings->get('currency')) . " $name($from-$to)";
		}

		echo json_encode($arr_fees);
	}

	/**
	 *  Callback AJAX function to filter's whisper for member name
	 *
	 * @author Michal Kliment
	 */
	public function member_name()
	{
		$term = $this->input->get('term');

		$member_model = new Member_Model();

		$members = $member_model->like('name', $term)
				->orderby('name')
				->find_all()
				->select_list();

		echo json_encode(array_values($members));
	}

	/**
	 * Callback AJAX funxtion to obtain MAC address from given IP and subnet.
	 * 
	 * @author Ondřej Fibich
	 */
	public function obtain_mac_address()
	{
		$subnet_id = $this->input->get('subnet_id');
		$ip_address = $this->input->get('ip_address');
		
		$ip_address_model = new Ip_address_Model();
		
		// find gateway of subnet
		$gateway = $ip_address_model->get_gateway_of_subnet($subnet_id);

		if ($gateway && $gateway->id && valid::ip($ip_address))
		{
			$iface = new Iface_Model($gateway->iface_id);
			$service_ip_address = $iface->device->get_service_ip_address();

			$gateway_ip_address = $service_ip_address ? $service_ip_address : $gateway->ip_address;

			$mac_address = '';
			
			// first try CGI scripts
			if (module::e('cgi'))
			{
				$vars = arr::to_object(array
				(
					'GATEWAY_IP_ADDRESS'	=> $gateway_ip_address,
					'IP_ADDRESS'			=> $ip_address
				));
				
				$url = text::object_format($vars, Settings::get('cgi_arp_url'));
				
				$mac_address = trim((string) @file_get_contents($url));
			}
			
			// now try SNMP
			if (!valid::mac_address($mac_address) && module::e('snmp'))
			{
				try
				{
					$snmp = Snmp_Factory::factoryForDevice($gateway_ip_address);

					// try find MAC address in DHCP
					$mac_address = $snmp->getDHCPMacAddressOf($ip_address);
				}
				// MAC table is not in DHCP
				catch (DHCPMacAddressException $e)
				{
					try
					{
						// try find MAC address in ARP table
						$mac_address = $snmp->getARPMacAddressOf($ip_address);
					}
					catch(Exception $e)
					{
						Log::add_exception($e);
					}
				}
				catch (Exception $e)
				{
					Log::add_exception($e);
				}
			}
				
			if (valid::mac_address($mac_address))
			{
				die(json_encode(array
				(
					'state' => 1,
					'mac' => $mac_address
				)));
			}
			else
			{
				die(json_encode(array
				(
					'state' => 0,
					'message' => __('MAC not found')
				)));
			}
		}
		else
		{
			die(json_encode(array
			(
				'state' => 0,
				'message' => __('Invalid input data')
			)));
		}
	}

	/**
	 * Get network map devices
	 */
	public function get_network_map_devices()
	{
		$deviceModel = new Device_Model();
		$enum_model = new Enum_type_Model();
        $monitor_model = new Monitor_host_Model();

		$type_ids = $this->input->get('type_ids');

		if(!$type_ids)
		{
			return;
		}

		$type_ids = explode(',', $type_ids);
		$json_devices = null;

		try
		{
			$data = $deviceModel->get_by_types($type_ids);

			$result = [];
			$last_arr = [];

			$last_gps = network_map::address_point_gps(new Address_point_Model());

			foreach($data as $device)
			{
				$d = new Device_Model($device->id);
				$gps = network_map::address_point_gps($d->address_point);
				$monitor = $monitor_model->where('device_id', $d->id)->find();

				$bearing = $d->beam_angle_data();

				$status = __('Unknown');
				$downtime = '';

				if(!$gps->gpsx || !$gps->gpsy)
				{
					continue;
				}

				// get status
				if($monitor->id)
				{
					$status = __($monitor_model->get_label($monitor->state));
					if($monitor->state == Monitor_host_Model::STATE_DOWN)
					{
						$downtime = network_map::seconds_to_time(strtotime($monitor->last_attempt_date) - strtotime($monitor->state_changed_date));
					}
				}

				if(network_map::compare_gps($gps, $last_gps))
				{
					$last_arr[] = array
					(
						'id' => $d->id,
						'name' => $d->name,
						'type_id' => $d->type,
						'type' => ucfirst($enum_model->get_value($d->type)),
						'status' => ucfirst($status),
						'downtime' => $downtime,
						'address_point_id' => $d->address_point_id,
						'address' => network_map::address_point_string($d->address_point),
						'bearing_available' => count($bearing) ? 1 : 0
					);
					continue;
				}

				if(count($last_arr))
				{
					$result[] = array
					(
						'gps' => $last_gps,
						'data' => $last_arr
					);
				}

				$last_arr = [
					array
					(
						'id' => $d->id,
						'name' => $d->name,
						'type_id' => $d->type,
						'type' => ucfirst($enum_model->get_value($d->type)),
						'status' => ucfirst($status),
						'downtime' => $downtime,
						'address_point_id' => $d->address_point_id,
						'address' => network_map::address_point_string($d->address_point),
						'bearing_available' => count($bearing) ? 1 : 0
					)
				];

				$last_gps = $gps;
			}

			if(count($last_arr))
			{
				$result[] = array
				(
					'gps' => $last_gps,
					'data' => $last_arr
				);
			}

			$json_devices = json_encode($result);
		}
		catch(Exception $e)
		{
		}

		echo $json_devices;
	}

	/**
	 * Callback AJAX function for getting info
	 * about device beam angle
	 */
	public function get_device_beam_angle_data()
	{
		$device_id = $this->input->get('id');
		$device = new Device_Model($device_id);

		$data = $device->beam_angle_data();

		echo json_encode($data);
	}

	/**
	 * Callback AJAX function for getting info
	 * about device beam angle
	 */
	public function get_connected_devices()
	{
		$device_id = $this->input->get('id');
		$realtime = $this->input->get('realtime');
		$device = new Device_Model($device_id);
		$monitor_model = new Monitor_host_Model();

		$local_connected = $device->get_all_detail_wireless_connected_to_device($device->id);

		$data = [];
		$realtime_data = [];

		if($realtime) // If required, get realtime data
		{
			try
			{
				$ip = $device->get_service_ip_address();
				// Init client
				$t = new Ssh_ubiquiti($ip, $device->login, $device->password);

				if(!$t->is_reachable())
				{
					throw new Exception('Device is unreachable.');
				}

				// Get connected devices
				$r = $t->get_connected();

				// Parse data by ip_address
				foreach($r as $row)
				{
					$ip = $row->ap->link->ip_address;
					$d = $device->get_by_id_address($ip);

					if(!$d || !$d->id)
					{
						continue;
					}

					$realtime_data[$d->id] = $row;
				}
			}
			catch(Exception $e) // unreachable device, missing ssh2 extension, ...
			{

			}
		}


		foreach($local_connected as $row)
		{
			if(isset($data[$row->connected_to_device_id]))
			{
				continue;
			}

			$monitor = $monitor_model->where('device_id', $row->id)->find();

			$status = __('Unknown');
			$downtime = '';

			// get status
			if($monitor->id)
			{
				$status = __($monitor_model->get_label($monitor->state));
				if($monitor->state == Monitor_host_Model::STATE_DOWN)
				{
					$downtime = network_map::seconds_to_time(strtotime($monitor->last_attempt_date) - strtotime($monitor->state_changed_date));
				}
			}

			$t = array
			(
				'id' => $row->connected_to_device_id,
				'name' => $row->connected_to_device_name,
				'iface_id' => $row->connected_to_iface_id,
				'iface_name' => $row->connected_to_iface_name,
				'type' => $row->connected_to_device_type,
				'type_id' => $row->connected_to_device_type_id,
				'ip_address' => $device->get_service_ip_address($row->connected_to_device_id),
				'address' => $row->address,
				'status' => $status,
				'downtime' => $downtime,
				'gps' => array
				(
					'gpsx' => $row->gpsx,
					'gpsy' => $row->gpsy
				)
			);

			if(isset($realtime_data[$row->connected_to_device_id]))
			{
				$t['realtime_data'] = $realtime_data[$row->connected_to_device_id];
			}
			else
			{
				$t['realtime_data'] = null;
			}

			$data[$row->connected_to_device_id] = $t;
		}

		echo json_encode($data);
	}

	/**
	 * Callback AJAX function for getting info
	 * about device beam angle
	 */
	public function gm_get_device_detail()
	{
		$device_id = $this->input->get('id');
		$device = new Device_Model($device_id);

		if(!$device->id)
		{
			return;
		}
		
		$enum_type = new Enum_type_Model($device->type);

		$data = array
		(
			'id' => $device->id,
			'name' => $device->name,
			'gps' => $device->address_point->get_gps_coordinates(),
			'type' => $enum_type->value,
			'type_id' => $device->type,
			'address' => $device->address_point->to_str(),
			'address_point_id' => $device->address_point_id,
		);

		echo json_encode($data);
	}

	/**
	 * Callback AJAX function for getting info
	 * about device link
	 */
	public function get_device_link_data()
	{
		echo json_encode(network_map::device_link($this->input->get('id')));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for domain names
	 *
	 * @author David Raska
	 */
	public function dns_zone()
	{
		$term = $this->input->get('term');

		$dns_model = new Dns_zone_Model();

		$zones = $dns_model->like('zone', $term)
				->groupby('zone')
				->orderby('zone')
				->find_all()
				->select_list('id', 'zone');

		echo json_encode(array_values($zones));
	}

	/**
	 * Callback AJAX function to filter's whisper for primary DNS server
	 *
	 * @author David Raska
	 */
	public function primary_dns_server()
	{
		$term = $this->input->get('term');

		$ip_model = new Ip_address_Model();

		$ips = $ip_model->like('ip_address', $term)
				->where('dns', '1')
				->orderby('ip_address')
				->find_all()
				->select_list('id', 'ip_address');

		echo json_encode(array_values($ips));
	}

	/**
	 * Callback AJAX function to filter's whisper for organization identifier
	 *
	 * @author Michal Kliment
	 */
	public function organization_identifier()
	{
		$term = $this->input->get('term');

		$member_model = new Member_Model();

		$members = $member_model->where('organization_identifier !=', '')
				->like('organization_identifier', $term)
				->groupby('organization_identifier')
				->orderby('organization_identifier')
				->find_all()
				->select_list('id', 'organization_identifier');

		echo json_encode(array_values($members));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for VAT organization identifier
	 *
	 * @author Michal Kliment
	 */
	public function vat_organization_identifier()
	{
		$term = $this->input->get('term');

		$member_model = new Member_Model();

		$members = $member_model->where('vat_organization_identifier !=', '')
				->like('vat_organization_identifier', $term)
				->groupby('vat_organization_identifier')
				->orderby('vat_organization_identifier')
				->find_all()
				->select_list('id', 'vat_organization_identifier');

		echo json_encode(array_values($members));
	}

	/**
	 * Callback AJAX function to filter's whisper for variable symbol
	 *
	 * @author Michal Kliment
	 */
	public function variable_symbol()
	{
		$term = $this->input->get('term');
		
		$variable_symbol_model = new Variable_Symbol_Model();
		
		$variable_symbols = $variable_symbol_model->like('variable_symbol', $term)
				->orderby('variable_symbol')
				->find_all()
				->select_list('id', 'variable_symbol');

		echo json_encode(array_values($variable_symbols));
	}

	/**
	 * Callback AJAX function to filter's whisper for town name
	 *
	 * @author Michal Kliment
	 */
	public function town_name()
	{
		$term = $this->input->get('term');

		$town_model = new Town_Model();

		$towns = $town_model->like('town', $term)
				->orderby('town')
				->groupby('town')
				->find_all()
				->select_list('id', 'town');

		echo json_encode(array_values($towns));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for quarter name
	 *
	 * @author Michal Kliment
	 */
	public function quarter_name()
	{
		$term = $this->input->get('term');

		$town_model = new Town_Model();

		$towns = $town_model->like('quarter', $term)
				->orderby('quarter')
				->groupby('quarter')
				->find_all()
				->select_list('id', 'quarter');

		echo json_encode(array_values($towns));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for ZIP code
	 *
	 * @author Michal Kliment
	 */
	public function zip_code()
	{
		$term = $this->input->get('term');

		$town_model = new Town_Model();

		$towns = $town_model->like('zip_code', $term)
				->orderby('zip_code')
				->groupby('zip_code')
				->find_all()
				->select_list('id', 'zip_code');

		echo json_encode(array_values($towns));
	}

	/**
	 * Callback AJAX function to filter's whisper for street name
	 *
	 * @author Michal Kliment
	 */
	public function street_name()
	{
		$term = $this->input->get('term');

		$street_model = new Street_Model();

		$streets = $street_model->like('street', $term)
				->orderby('street')
				->find_all()
				->select_list('id', 'street');

		echo json_encode(array_values($streets));
	}

	/**
	 * Callback AJAX function to filter's whisper for user name
	 *
	 * @author Michal Kliment
	 */
	public function user_name()
	{
		$term = $this->input->get('term');

		$user_model = new User_Model();

		$users = $user_model->like('name', $term)
				->groupby('name')
				->orderby('name')
				->find_all()
				->select_list();

		echo json_encode(array_values($users));
	}

	/**
	 * Callback AJAX function to filter's whisper for user surname
	 *
	 * @author Michal Kliment
	 */
	public function user_surname()
	{
		$term = $this->input->get('term');

		$user_model = new User_Model();

		$users = $user_model->like('surname', $term)
				->groupby('surname')
				->orderby('surname')
				->find_all()
				->select_list('id', 'surname');

		echo json_encode(array_values($users));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for user fullname
	 * 
	 * @author Michal Kliment
	 */
	public function user_fullname()
	{
		$term = $this->input->get('term');

		$user_model = new User_Model();

		$users = $user_model->get_usernames($term);

		$arr_users = array();
		foreach ($users as $user)
			$arr_users[] = $user->username;

		echo json_encode($arr_users);
	}

	/**
	 * Callback AJAX function to filter's whisper for user login
	 *
	 * @author Michal Kliment
	 */
	public function user_login()
	{
		$term = $this->input->get('term');

		$user_model = new User_Model();

		$users = $user_model->like('login', $term)
				->groupby('login')
				->orderby('login')
				->find_all()
				->select_list('id', 'login');

		echo json_encode(array_values($users));
	}

	/**
	 * Callback AJAX function to filter's whisper for user e-mail
	 *
	 * @author Michal Kliment
	 */
	public function user_email()
	{
		$term = $this->input->get('term');

		$contact_model = new Contact_Model();

		$contacts = $contact_model->where('type', Contact_Model::TYPE_EMAIL)
				->like('value', $term)
				->groupby('value')
				->orderby('value')
				->find_all()
				->select_list('id', 'value');

		echo json_encode(array_values($contacts));
	}

	/**
	 * Callback AJAX function to filter's whisper for user phone
	 *
	 * @author Michal Kliment
	 */
	public function user_phone()
	{
		$term = $this->input->get('term');

		$contact_model = new Contact_Model();

		$contacts = $contact_model->where('type', Contact_Model::TYPE_PHONE)
				->like('value', $term)
				->groupby('value')
				->orderby('value')
				->find_all()
				->select_list('id', 'value');

		echo json_encode(array_values($contacts));
	}

	/**
	 * Callback AJAX function to filter's whisper for user ICQ
	 *
	 * @author Michal Kliment
	 */
	public function user_icq()
	{
		$term = $this->input->get('term');

		$contact_model = new Contact_Model();

		$contacts = $contact_model->where('type', Contact_Model::TYPE_ICQ)
				->like('value', $term)
				->groupby('value')
				->orderby('value')
				->find_all()
				->select_list('id', 'value');

		echo json_encode(array_values($contacts));
	}

	/**
	 * Callback AJAX function to filter's whisper for user jabber
	 *
	 * @author Michal Kliment
	 */
	public function user_jabber()
	{
		$term = $this->input->get('term');

		$contact_model = new Contact_Model();

		$contacts = $contact_model->where('type', Contact_Model::TYPE_JABBER)
				->like('value', $term)
				->groupby('value')
				->orderby('value')
				->find_all()
				->select_list('id', 'value');

		echo json_encode(array_values($contacts));
	}
	
	/**
	 * Performs action of mac_address_check jQuery form validator.
	 * Checks whether the MAC is unique on subnet.
	 *
	 * @author Ondrej Fibich 
	 */
	public function mac_address_check()
	{
		$mac = trim((string) $this->input->get('mac'));
		$subnet = new Subnet_Model($this->input->get('subnet_id'));
		$ip_address_id = $this->input->get('ip_address_id');
		
		if (!$subnet || !$subnet->id)
		{
			die(json_encode(array
			(
				'state'		=> false,
				'message'	=> __('Subnet not exists.')
			)));
		}
		
		if ($subnet->is_mac_unique_in_subnet($mac, $ip_address_id))
		{
			die(json_encode(array('state' => true)));
		}
		else
		{
			$link = html::anchor(
					'/subnets/show/' . $subnet->id,
					__('subnet', NULL, 1), 'target="_blank"'
			);
			
			$m = 'MAC address of this interface is already in the '
				. 'selected %s assigned to another interface';
			
			die(json_encode(array
			(
				'state'		=> false,
				'message'	=> __($m, $link)
			)));
		}
	}
	
	/**
	 * Performs action of ip_address_check jQuery form validator.
	 *
	 * @author Ondrej Fibich 
	 */
	public function ip_address_check()
	{
		$edit_id = intval($this->input->get('ip_address_id'));
		$subnet_id = intval($this->input->get('subnet_id'));
		$ip_str = trim((string) $this->input->get('ip_address'));
		
		if (!$subnet_id && !$ip_str)
		{
			die(json_encode(array('state' => true)));
		}
		
		$ip_model = new Ip_address_Model();
		$subnet_model = new Subnet_Model($subnet_id);
		
		if (!$subnet_model || !$subnet_model->id)
		{
			die(json_encode(array
			(
				'state'		=> false,
				'message'	=> __('Subnet not exists.')
			)));
		}
		
		$subnet = $subnet_model->get_net_and_mask_of_subnet();
		
		// checks mask
		if (!valid::ip_check_subnet(ip2long($ip_str), $subnet->net + 0, ip2long($subnet->netmask)))
		{
			die(json_encode(array
			(
				'state'		=> false,
				'message'	=> __('IP address does not match the subnet/mask.')
			)));
		}
		
		// checks if exists this ip in database		
		$ips = $ip_model->where(array
		(
			'ip_address'	=> $ip_str,
			'member_id'		=> NULL
		))->find_all();

		foreach ($ips as $ip)
		{
			// only for edit: check if ip_address is not still same 
			if ($edit_id && ($edit_id == $ip->id))
			{
				continue;
			}
			
			die(json_encode(array
			(
				'state'		=> false,
				'message'	=> __('IP address already exists.')
			)));
		}
		
		echo json_encode(array('state' => true));
	}

	/**
	 * Callback AJAX function to filter's whisper for IP addresses
	 * 
	 * @author Michal Kliment
	 */
	public function ip_addresses()
	{
		$term = $this->input->get('term');

		$ip_address_model = new Ip_address_Model();

		$ip_addresses = $ip_address_model->like('ip_address', $term)
			->groupby('ip_address')
			->orderby('ip_address')
			->find_all()
			->select_list('id', 'ip_address');

		echo json_encode(array_values($ip_addresses));
	}

	/**
	 * Callback AJAX function to filter's whisper for iface MAC address
	 * 
	 * @author Michal Kliment
	 */
	public function iface_mac()
	{
		$term = $this->input->get('term');

		$iface_model = new Iface_Model();

		$ifaces = $iface_model->like('mac', $term)
				->groupby('mac')
				->orderby('mac')
				->find_all()
				->select_list('id', 'mac');

		echo json_encode(array_values($ifaces));
	}

	/**
	 * Callback AJAX function to filter's whisper for link name
	 * 
	 * @author Michal Kliment
	 */
	public function link_name()
	{
		$term = $this->input->get('term');

		$link_model = new Link_Model();

		$links = $link_model->like('name', $term)
				->groupby('name')
				->orderby('name')
				->find_all()
				->select_list();

		echo json_encode(array_values($links));
	}

	/**
	 * Callback AJAX function to filter's whisper for device name
	 * 
	 * @author Michal Kliment
	 */
	public function device_name()
	{
		$term = $this->input->get('term');

		$device_model = new device_Model();

		$devices = $device_model->like('name', $term)
				->groupby('name')
				->orderby('name')
				->find_all()
				->select_list();

		echo json_encode(array_values($devices));
	}

	/**
	 * Callback AJAX function to filter's whisper for subnet name
	 * 
	 * @author Michal Kliment
	 */
	public function subnet_name()
	{
		$term = $this->input->get('term');

		$subnet_model = new subnet_Model();

		$subnets = $subnet_model->like('name', $term)
				->groupby('name')
				->orderby('name')
				->find_all()
				->select_list();

		echo json_encode(array_values($subnets));
	}

	/**
	 * Callback AJAX function to filter's whisper for device login
	 * 
	 * @author Michal Kliment
	 */
	public function device_login()
	{
		$term = $this->input->get('term');

		$device_model = new Device_Model();

		$devices = $device_model->like('login', $term)
				->groupby('login')
				->orderby('login')
				->find_all()
				->select_list('id', 'login');

		echo json_encode(array_values($devices));
	}

	/**
	 * Callback AJAX function to filter's whisper for device password
	 * 
	 * @author Michal Kliment
	 */
	public function device_password()
	{
		$term = $this->input->get('term');

		$device_model = new Device_Model();

		$devices = $device_model->like('password', $term)
				->groupby('password')
				->orderby('password')
				->find_all()
				->select_list('id', 'password');

		echo json_encode(array_values($devices));
	}

	/**
	 * Callback AJAX function to filter's whisper for device trade name
	 * 
	 * @author Michal Kliment
	 */
	public function device_trade_name()
	{
		$term = $this->input->get('term');

		$device_model = new Device_Model();

		$devices = $device_model->like('trade_name', $term)
				->groupby('trade_name')
				->orderby('trade_name')
				->find_all()
				->select_list('id', 'trade_name');

		echo json_encode(array_values($devices));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for country name
	 * 
	 * @author Michal Kliment
	 */
	public function country_name()
	{
		$term = $this->input->get('term');

		$country_model = new Country_Model();

		$countries = $country_model->like('country_name', $term)
				->groupby('country_name')
				->orderby('country_name')
				->find_all()
				->select_list('id', 'country_name');

		echo json_encode(array_values($countries));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for GPS
	 * 
	 * @author Michal Kliment
	 */
	public function gps()
	{
		$term = $this->input->get('term');

		$address_point_model = new Address_point_Model();

		$agps = $address_point_model->get_all_gps($term);

		$arr_gps = array();
		foreach ($agps as $gps)
			$arr_gps[] = $gps->gps;

		echo json_encode($arr_gps);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for address point name
	 * 
	 * @author Michal Kliment
	 */
	public function address_point_name()
	{
		$term = $this->input->get('term');

		$address_point_model = new Address_point_Model();

		$address_points = $address_point_model->like('name',$term)
				->groupby('name')
				->orderby('name')
				->find_all()
				->select_list();

		echo json_encode(array_values($address_points));
	}
	
	public function bank_account_name()
	{
		$term = $this->input->get('term');

		$bam = new Bank_account_Model();

		$bank_accounts = $bam->like('name', $term)
				->groupby('name')
				->orderby('name')
				->find_all()
				->select_list();

		echo json_encode(array_values($bank_accounts));
	}
	
	/**
	 * Callback AJAX function to return link by iface id
	 * 
	 * @author Ondřej Fibich
	 */
	public function get_link_by_iface()
	{
		$iface = new Iface_Model($this->input->get('iface_id'));
		
		if ($iface->id && $iface->link_id)
		{
			$arr = $iface->link->as_array();
			$arr['bitrate'] = network::bytes2str($arr['bitrate'], 'M');
			die(json_encode($arr));
		}
		else
		{
			die(json_encode(null));
		}
	}
	
	/**
	 * Callback AJAX function to return iface and device that are connected
	 * to given iface.
	 * 
	 * @author Ondřej Fibich
	 */
	public function get_iface_and_device_connected_to_iface()
	{
		$iface = new Iface_Model($this->input->get('iface_id'));
		$parent_iface = new Iface_Model($this->input->get('parent_iface_id'));
		
		if ($iface->id)
		{
			$connected_iface = $iface->get_iface_connected_to_iface();
			
			if ($connected_iface && (!$parent_iface->id || $parent_iface->id != $connected_iface->id))
			{
				die(json_encode(array
				(
					'iface'		=> $connected_iface->as_array(),
					'device'	=> $connected_iface->device->as_array()
				)));
			}
		}
		
		die(json_encode(null));
	}
	
	/**
	 * Callback AJAX function to filter's whisper for SSID
	 * 
	 * @author Michal Kliment
	 */
	public function ssid()
	{
		$term = $this->input->get('term');

		$link_model = new Link_Model();

		$ssids = $link_model->like('wireless_ssid',$term)
			->orderby('wireless_ssid')
			->find_all()
			->select_list('id', 'wireless_ssid');

		echo json_encode(array_values($ssids));
	}
	
	/**
	 * Callback AJAX function for getting if device name
	 * 
	 * @author Ondřej Fibich
	 */
	public function get_device_name()
	{
		$device_id = $this->input->get('device_id');

		$device_model = new Device_Model($device_id);

		if ($device_model && $device_model->id && !empty($device_model->name))
		{
			die(json_encode(array
			(
				'name' => $device_model->name
			)));
		}

		die(json_encode(array
		(
			'name' => $device_id
		)));
	}
	
	/**
	 * Callback AJAX function to get value of device template
	 * 
	 * @author Ondřej Fibich 
	 */
	public function get_device_template_value()
	{
		$device_template_id = $this->input->get('device_template_id');
		$device_template = new Device_template_Model($device_template_id);
		
		if ($device_template && $device_template->id)
		{
			echo $device_template->values;
		}
		else
		{
			echo json_encode(array());
		}
	}

	/**
	 * Callback AJAX function to get autobackup type of device template
	 * 
	 * @author Jakub Juracka
	 */
	public function get_device_template_autobackup_type()
	{
		$device_template_id = $this->input->get('device_template_id');
		$device_template = new Device_template_Model($device_template_id);

		if ($device_template && $device_template->id)
		{
			echo json_encode(array
			(
				'type' => $device_template->autobackup_type
			), true);
		}
		else
		{
			echo json_encode(array());
		}
	}
	
	/**
	 * AJAX function for loading device template active links
	 * 
	 * @author David Raška
	 */
	public function get_device_template_active_links()
	{
		$template_id = $this->input->get('template');
		$device_active_link_model = new Device_active_link_Model();
		
		$result = $device_active_link_model->get_device_active_links(
				$template_id,
				Device_active_link_Model::TYPE_TEMPLATE
		);
		
		$templates = $result ? $result->result_array() : array();
		
		echo json_encode($templates);
	}
	
	/**
	 * Callback AJAX function to get only device templates of choosen type of 
	 * device to dropdown
	 * 
	 * @author Ondřej Fibich 
	 */
	public function get_device_templates_by_type()
	{
		$type = $this->input->get('type');
		$device_template = new Device_template_Model();
		
		$types = $device_template->where('enum_type_id', $type)->orderby('name')->find_all();
		$arr_types = array();
		
		foreach ($types as $type)
		{
			$arr_types[] = array
			(
				'id'		=> $type->id,
				'name'		=> $type->name,
				'isDefault'	=> $type->default
			);
		}
		
		echo json_encode($arr_types);
	}

	/**
     * Finds candidate addresses for given string
     * 
     * @param string $value
     * 
     * @return array
     */
    private function cuzk_whisper($value, $type=self::CUZK_WHISPER_TYPE_ADDRESS_POINT)
    {
		// Proccess data
		$data = array();

		if (Settings::get('cuzk_whisper_enabled'))
		{
			$params = array
			(
				'f' => 'pjson',
				'SingleLine' => $value,
			);
			
			$curl = new Curl_HTTP_Client();
			$curl->set_header_params(array
			(
				'Content-Type: application/json',
			));

			$result = $curl->fetch_url(self::CUZK_WHISPER_URL . "?" . http_build_query($params));

			if($result === false)
			{
				return [];
			}

			$result = json_decode($result);

			if(!$result || !property_exists($result, 'candidates'))
			{
				return [];
			}

			$result = $result->candidates;

			foreach($result as $item)
			{
				if($item->attributes->Type != $type)
					continue;

				$gps = gps::transform(
					$item->location->x,
					$item->location->y,
					gps::CO_WGS84,
					gps::CO_KROVAK
				);

				$address = explode(", ", $item->address);
				$street = explode(" ", array_shift($address));

				$street_number = count($street) > 1 ? array_pop($street) : '';

				if (count($street) && in_array($street[count($street)-1], array('č.p.', 'ev.č.', 'č.ev.')))
				{
					$part = array_pop($street);
					
					if (in_array($part, array('ev.č.', 'č.ev.')))
						$street_number = $part . " " . $street_number;
				}

				$town = explode(" ", array_pop($address));
				$zip_code = array_shift($town);
				$town = implode(" ", $town);

				$data[] = array
				(
					'address' => $item->address,
					'street' => count($street) ? implode(" ", $street) : $town,
					'street_number' => $street_number,
					'town' => $town,
					'district' => count($address) ? $address[0] : $town,
					'zip_code' => $zip_code,
					'gpsx' => $gps ? gps::real2degrees($gps->x, false) : '',
					'gpsy' => $gps ? gps::real2degrees($gps->y, false) : '',
				);
			}
		}

        return $data;
    }
	
	/**
	 * Returns address from address server
	 *
	 * @author David Raška, Jakub Juračka, Michal Kliment
	 */
	public function get_address()
	{
		if (Settings::get('cuzk_whisper_enabled'))
		{
			$ap = trim((string) ($this->input->get('ap') ?: $this->input->get('query')));

			$data = $this->cuzk_whisper($ap);
			die(json_encode($data));
		}
		else
			die(json_encode(array()));
	}
	 
	/**
	 * Returns address point data in JSON format.
	 *
	 * Takes one of three parameters:
	 * 	- id: address point ID
	 *  - member_id: member ID
	 *  - user_id: user ID
	 *
	 * Returns address point data which includes:
	 * 	- name: address point name
	 *  - town: name of town
	 *  - town_id: town ID
	 *  - quarter: name of quarter
	 *  - zip: zip code
	 *  - street: street name
	 *  - street_id: street ID
	 *  - street_number: street number
	 *  - country_id: country ID
	 *  - gpsx: GPS coordinates X
	 *  - gpsy: GPS coordinates Y
	 *
	 * If GPS coordinates are not set, gpsx and gpsy are set to empty strings.
	 *
	 * @author David Raška, Michal Kliment
	 */
	public function get_address_point()
	{
		$id = (int) $this->input->get('id');
		$member_id = (int) $this->input->get('member_id');
		$user_id = (int) $this->input->get('user_id');
		$country_id = (int) $this->input->get('country_id');
		$town_id = (int) $this->input->get('town_id');
		$street_id = (int) $this->input->get('street_id');
		$street_number = $this->input->get('street_number');
		$gpsx = $this->input->get('gpsx') ? gps::degrees2real($this->input->get('gpsx')) : NULL;
		$gpsy = $this->input->get('gpsy') ? gps::degrees2real($this->input->get('gpsy')) : NULL;

		$apm = new Address_point_Model($id);

		if($member_id)
		{
			$member = new Member_Model($member_id);
			$apm = $member->address_point;
		}
		elseif($user_id)
		{
			$user = new User_Model($user_id);
			$apm = $user->member->address_point;
		}
		elseif($country_id)
		{
			$address_point_model = new Address_point_Model();

			$apm = $address_point_model->get_address_point(
				$country_id,
				$town_id,
				$street_id,
				$street_number,
				$gpsx,
				$gpsy
			);

			if (!$apm)
				$apm = new Address_point_Model();
		}

		$gps_result = $apm->get_gps_coordinates($apm->id);

		if (!empty($gps_result))
		{
			$gpsx = gps::real2degrees($gps_result->gpsx, false);
			$gpsy = gps::real2degrees($gps_result->gpsy, false);
		}
		else
		{
			$gpsx = '';
			$gpsy = '';
		}
		
		$result = array
		(
			'id' => $apm->id,
			'name' => $apm->name,
			'town' => ($apm->town_id !== NULL ? $apm->town->town : ''),
			'town_id' => $apm->town_id,
			'quarter' => ($apm->town_id !== NULL ? $apm->town->quarter : ''),
			'zip' => ($apm->town_id !== NULL ? $apm->town->zip_code : ''),
			'street' => ($apm->street_id !== NULL ? $apm->street->street : ''),
			'street_id' => $apm->street_id,
			'street_number' => ($apm->street_number !== NULL ? $apm->street_number : ''),
			'country_id' => $apm->country_id ? $apm->country_id : Settings::get('default_country'),
			'gpsx' => $gpsx,
			'gpsy' => $gpsy,
		);
		
		echo json_encode($result);
	}

	/**
	 * Help AJAX function to fill GPS by street, street_id, town and country
	 *
	 * @author Michal Kliment, Ondřej Fibich
	 */
	public function get_gps_by_address()
	{
		$street_id = (int) $this->input->get('street_id');
		$street_number = (int) $this->input->get('street_number');
		$town_id = (int) $this->input->get('town_id');
		$country_id = (int) $this->input->get('country_id');

		// first try find in already exist address points
		$address_point = ORM::factory('address_point')
			->get_address_point_with_gps_by_street_street_number_town_country(
				$street_id,
				$street_number,
				$town_id,
				$country_id
			);

		// success, we end
		if ($address_point && strlen($address_point->gps))
		{
			die(json_encode(array
			(
				'gpsx' => gps::real2degrees($address_point->gpsx, false),
				'gpsy' => gps::real2degrees($address_point->gpsy, false)
			)));
		}
		
		// try find by google API
		$street_model = new Street_Model($street_id);
		$town_model= new Town_Model($town_id);
		$country_model = new Country_Model($country_id);

		$street = $street_model ? $street_model->street : '';
		$town = $town_model ? $town_model->town : '';
		$quarter = $town_model ? $town_model->quarter : '';
		$zip_code = $town_model ? $town_model->zip_code : '';
		$country = $country_model ? $country_model->country_name : '';

		if (!$street_number || $town == '' || $country == '')
			die(json_encode(null));

		$data = Address_points_Controller::get_geocode_from_nomanatim (
			$street,
			$street_number,
			$town,
			$quarter,
			$zip_code,
			$country
		);

		if (!$data)
			die(json_encode(null));

		/* return only precise GPS coordinates
		 *
		 * Valid location types: class=place
		 */
		
		die(json_encode(array
		(
			'gpsx' => gps::real2degrees($data->lat, false),
			'gpsy' => gps::real2degrees($data->lon, false),
		)));
	}

	/**
	 * Returns towns matching the given query, for frontend search fields.
	 * Unlike get_towns(), this is filtered and limited - get_towns() is kept
	 * as-is since it's used to refresh a dropdown with the complete list.
	 */
	public function town_options()
	{
		$query = trim((string) $this->input->get('query'));
		$limit = intval($this->input->get('limit'));

		if ($limit <= 0 || $limit > 100)
		{
			$limit = 30;
		}

		$id = intval($this->input->get('id'));

		if ($id > 0)
		{
			$towns = Database::instance()->query("
				SELECT id, town, quarter, zip_code
				FROM towns
				WHERE id = ?
			", $id);
		}
		else if ($query === '')
		{
			echo json_encode(array());
			return;
		}
		else
		{
			$like = Database::instance()->escape('%' . $query . '%');

			$towns = Database::instance()->query("
				SELECT id, town, quarter, zip_code
				FROM towns
				WHERE town LIKE " . $like . "
					OR quarter LIKE " . $like . "
					OR zip_code LIKE " . $like . "
				ORDER BY town
				LIMIT " . $limit . "
			");
		}

		$result = array();

		foreach ($towns as $town)
		{
			$result[] = array(
				'id' => (string) $town->id,
				'label' => $town->town . ($town->quarter ? ' - ' . $town->quarter : '') . ', ' . $town->zip_code
			);
		}

		echo json_encode($result);
	}

	/**
	 * Callback AJAX function to get all towns to dropdown
	 *
	 * @author Michal Kliment
	 */
	public function get_towns()
	{	
		$towns = ORM::factory('town')
			->orderby('town')
			->find_all();

		$result = array();

		foreach ($towns as $town)
		{
			$result[] = array
			(
				'value' => $town->id,
				'text' => $town->town . ($town->quarter ? ' - ' : '') . $town->quarter . ', ' . $town->zip_code
			);
		}
		
		echo json_encode($result);
	}

	/**
	 * Callback AJAX function to get all streets to dropdown
	 * 
	 * @author Michal Kliment
	 */
	public function get_streets()
	{	
		$town_id = (int) $this->input->get('town_id');
		
		$streets = ORM::factory('street')
			->where('town_id', $town_id)
			->find_all();

		$result = array();

		foreach ($streets as $street)
		{
			$result[] = array
			(
				'value' => $street->id,
				'text' => $street->street,
			);
		}
		
		echo json_encode($result);
	}

	/**
	 * Callback AJAX function to get or create town
	 * 
	 * @author Michal Kliment
	 * @param bool $create If TRUE, create town if not exists
	 */
	public function get_town($create = FALSE)
	{
		echo json_encode(self::find_town(
				$this->input->get('town'),
				$this->input->get('district'),
				$this->input->get('street'),
				$this->input->get('zip_code'),
				$create
		)->as_array());
	}

	/**
	 * The town an address names, created if it is not on record yet.
	 *
	 * @param string $town
	 * @param string $district  the quarter, as the source of the address
	 *                          calls it - looked up when it repeats the town
	 * @param string $street    only used for that lookup
	 * @param string $zip_code
	 * @param bool $create
	 * @return Town_Model
	 */
	private static function find_town($town, $district, $street, $zip_code, $create)
	{
		if ($district == $town)
		{
			$quarter = Address_points_Controller::get_quarter_from_nomanatim(
				$street,
				$town
			);
		}
		else
			$quarter = $district;

		$town_model = new Town_Model();
		$town_model->where(array
		(
			'town' => $town,
			'quarter' => $quarter,
			'zip_code' => $zip_code,
		))->find();

		if (!$town_model->id && $create)
		{
			$town_model->clear();
			$town_model->town = $town;
			$town_model->quarter = $quarter;
			$town_model->zip_code = $zip_code;
			$town_model->save_throwable();
		}

		return $town_model;
	}


	/**
	 * Get or create street by town ID and street name.
	 *
	 * @param bool $create If TRUE, create street if not exists
	 */
	public function get_street($create = FALSE)
	{
		echo json_encode(self::find_street(
				(int) $this->input->get('town_id'),
				$this->input->get('street'),
				$create
		)->as_array());
	}

	/**
	 * The street of a town, created if it is not on record yet.
	 *
	 * @param integer $town_id
	 * @param string $street
	 * @param bool $create
	 * @return Street_Model
	 */
	private static function find_street($town_id, $street, $create)
	{
		$town = new Town_Model($town_id);

		$street_model = new Street_Model();
		$street_model->where(array
		(
			'town_id' => $town->id,
			'street' => $street
		))->find();

		if (!$street_model->id && $create && $town->id)
		{
			$street_model->clear();
			$street_model->town_id = $town_id;
			$street_model->street = $street;
			$street_model->save_throwable();
		}

		return $street_model;
	}
	
	/**
	 * Gets suggestion for connecting one type of interface on location given by
	 * member address point or by given GPS.
	 * 
	 * @author Ondřej Fibich
	 * @see Devices_Controller#add 
	 */
	public function get_suggestion_for_connecting_to()
	{
		// filter
		$filter = new Filter_form();
		$filter->autoload();
		
		// vars
		$user_id = $this->input->get('user_id');
		$gpsx = $this->input->get('gpsx');
		$gpsy = $this->input->get('gpsy');
		$wmode = $this->input->get('wmode');
		$gps = array();
		
		if ($user_id)
		{
			if ($gpsx && $gpsy)
			{
				$gps = array('x' => $gpsx, 'y' => $gpsy);
			}
			
			$im = new Iface_Model();
			
			echo json_encode(array
			(
				Iface_Model::TYPE_WIRELESS	=> $im->get_iface_for_connecting_to_iface(
						$user_id, Iface_Model::TYPE_WIRELESS, $gps, $filter->as_sql(), $wmode
				),
				Iface_Model::TYPE_ETHERNET	=> $im->get_iface_for_connecting_to_iface(
						$user_id, Iface_Model::TYPE_ETHERNET, $gps, $filter->as_sql()
				),
				Iface_Model::TYPE_PORT		=> $im->get_iface_for_connecting_to_iface(
						$user_id, Iface_Model::TYPE_PORT, $gps, $filter->as_sql()
				)
			));
		}
		else
		{
			echo json_encode(array());
		}
	}
	
	/**
	 * Returns all members in JSON format
	 * 
	 * @author Michal Kliment 
	 */
	public function get_members()
	{
		$arr_members = array();
		
		$members = ORM::factory('member')
				->get_all_members_to_dropdown();
		
		foreach ($members as $member)
			$arr_members[] = arr::from_object($member);
		
		echo json_encode($arr_members);
	}
        
        
	/**
	 * Returns member detail by ID
	 * 
	 * @param integer $id
	 * 
	 * @author Jakub Juračka
	 */
	public function get_member_detail()
	{
        $id = (int) $this->input->get('id');
		
		if(!$id)
		{
			echo json_encode(array());
			return;
		}

		$member = new Member_Model($id);

		if(!$member->id)
		{
			echo json_encode(array());
			return;
		}

		$us_cont_model = new Users_contacts_Model();

		$phones = $emails = array();

		$phones_db = $us_cont_model->get_contacts_by_member_and_type($member->id, Contact_Model::TYPE_PHONE, TRUE, TRUE, TRUE, TRUE);
		$emails_db = $us_cont_model->get_contacts_by_member_and_type($member->id, Contact_Model::TYPE_EMAIL, TRUE, TRUE, TRUE, TRUE);

		foreach($phones_db as $phone)
		{
			$phones[] = $phone->value;
		}

		foreach($emails_db as $email)
		{
			$emails[] = $email->value;
		}

		$phones = array_unique($phones);
		$emails = array_unique($emails);

		$data = array
		(
			'id'            => $member->id,
			'name'          => $member->name,
			'street_id'     => $member->address_point->street_id,
			'street'        => $member->address_point->street->street,
			'street_number' => $member->address_point->street_number,
			'town_id'       => $member->address_point->town_id,
			'town'          => $member->address_point->town->town,
			'quarter'       => $member->address_point->town->quarter,
			'zip_code'      => $member->address_point->town->zip_code,
			// The town as the town dropdown spells it (Town_Model's
			// select_list_with_quater). The new frontend's town field is an
			// autocomplete and cannot look a label up for a key it never
			// fetched, so it rides along with the id (JS-07); the legacy
			// script ignores it.
			'town_label'    => $member->address_point->town->town
					. (empty($member->address_point->town->quarter)
							? '' : ' - ' . $member->address_point->town->quarter)
					. ', ' . $member->address_point->town->zip_code,
			'phones'        => array_values($phones),
			'emails'        => array_values($emails),
			'address_points' => self::member_address_points($member)
		);

		echo json_encode($data);
	}

	/**
	 * Addresses of the given member that a ticket can take over.
	 *
	 * @param Member_Model $member
	 * @return array
	 */
	private static function member_address_points($member)
	{
		$address_points = array();

		$candidates = array
		(
			array(__('Connecting place'), $member->address_point),
			array(__('Domicile'), $member->members_domicile->address_point)
		);

		foreach ($candidates as $candidate)
		{
			list($title, $address_point) = $candidate;

			if (!$address_point->id || ($address_points &&
				$address_points[0]['id'] == $address_point->id))
			{
				continue;
			}

			$address_points[] = array
			(
				'id'            => $address_point->id,
				'title'         => $title,
				'label'         => $address_point->to_str(),
				'town_id'       => $address_point->town_id,
				'street_id'     => $address_point->street_id,
				'street_number' => $address_point->street_number
			);
		}

		return $address_points;
	}
	
	/**
	 * 
	 * @return bool
	 */
	public function set_ticket_datetime()
	{
		$start = $this->input->post('start'); 
		$end = $this->input->post('end'); 
		$ticket_id = $this->input->post('ticket_id');
		
		$ticket = new Ticket_Model($ticket_id);

		if(!$ticket_id || !$ticket->id || ($start && !$end) || ($end && !$start))
		{
			echo 'false';
			return;
		}

		// Not set START AND END -> set as NEW
		if($start == 'null' && $end == 'null')
		{
			try
			{
				$ticket->transaction_start();

				$ticket->planned_date_start = NULL;
				$ticket->planned_date_end = NULL;
				$ticket->agreed_date = NULL;
				$ticket->done_date = NULL;
				$ticket->state = Ticket_Model::STATE_NEW;

				// Save ticket changes
				$ticket_changes = $ticket->get_ticket_changes();

				if (count($ticket_changes)) 
				{
					$ticket_changes_model = new Tickets_change_Model();
					$ticket_changes_model->ticket_id = $ticket->id;
					$ticket_changes_model->user_id = $this->session->get('user_id');

					$ticket_changes_model->save_throwable();

					// Save changes detail
					foreach ($ticket_changes as $attr => $values)
					{
						$ticket_change_detail = new Tickets_changes_detail_Model();

						$ticket_change_detail->tickets_change_id = $ticket_changes_model->id;
						$ticket_change_detail->attribute = $attr;
						$ticket_change_detail->old_value = $values['old'];
						$ticket_change_detail->new_value = $values['new'];

						$ticket_change_detail->save_throwable();
					}
				}

				$ticket->save_throwable();

				$ticket->transaction_commit();

				echo 'true';
				return;
			}
			catch(Exception $ex)
			{
				$ticket->transaction_rollback();
				echo($ex->getMessage());
				return;
			}
		}
		
		$start_time = strtotime($start);
		$end_time	= strtotime($end);
		
		
		if($end_time < $start_time)
		{
			echo 'false';
			return;
		}
		
		try
		{
			$ticket->transaction_start();

			if($ticket->state == Ticket_Model::STATE_PLANNED)
			{
				$ticket->planned_date_start = date('Y-m-d', $start_time);
				$ticket->planned_date_end = date('Y-m-d', $end_time);
				$ticket->done_date = NULL;
				$ticket->agreed_date = NULL;
			}
			else
			{
				$ticket->agreed_date = date('Y-m-d H:i', $start_time);
				$ticket->done_date = NULL;
				$ticket->duration = round(($end_time - $start_time) / 3600, 1);
			}

			$ticket->state = $ticket->state == Ticket_Model::STATE_NEW ? Ticket_Model::STATE_AGREED : $ticket->state;

			// Save ticket changes
			$ticket_changes = $ticket->get_ticket_changes();

			if (count($ticket_changes)) {
				$ticket_changes_model = new Tickets_change_Model();
				$ticket_changes_model->ticket_id = $ticket->id;
				$ticket_changes_model->user_id = $this->session->get('user_id');

				$ticket_changes_model->save_throwable();

				// Save changes detail
				foreach ($ticket_changes as $attr => $values) {
					$ticket_change_detail = new Tickets_changes_detail_Model();

					$ticket_change_detail->tickets_change_id = $ticket_changes_model->id;
					$ticket_change_detail->attribute = $attr;
					$ticket_change_detail->old_value = $values['old'];
					$ticket_change_detail->new_value = $values['new'];

					$ticket_change_detail->save_throwable();
				}
			}

			$ticket->save_throwable();
			
			$ticket->transaction_commit();
		} 
		catch (Exception $ex) {
			$ticket->transaction_rollback();
			echo($ex->getMessage());
			return;
		}
		
		
		echo 'true';
	}
	
	/**
	 * Returns all devices of member in JSON format
	 * 
	 * @author Michal Kliment
	 */
	public function get_devices()
	{
		$member_id = (int) $this->input->get('data');
		
		$arr_devices = array();		
		$devices = ORM::factory('device')
				->get_all_devices_by_member($member_id);
		
		foreach ($devices as $device)
			$arr_devices[] = arr::from_object($device);
		
		echo json_encode($arr_devices);
	}
	
	/**
	 * Returns filtered devices in JSON format
	 * 
	 * @author Ondřej Fibich
	 * @see Device_Controller#add
	 * @see Filter_form
	 */
	public function get_filtered_devices()
	{
		// filter
		$filter = new Filter_form();
        $filter->autoload();
		
		// data
		$dm = new Device_Model();
		$devices = $dm->select_list_filtered_device_with_user($filter->as_sql());
		
		$out_devices = array();
		foreach ($devices AS $user_name => $device)
		{
			$out_devices[] = array('user_name' => $user_name, 'devices' => $device);
		}
		// output
		echo json_encode($out_devices);
	}
	
	/**
	 * What an interface being added can be connected to, as devices with
	 * their interfaces - one field in place of a device and then one of its
	 * interfaces, for the "connected to" of devices/add in the new frontend.
	 *
	 * The interfaces are those json/get_ifaces offers for the device: of a
	 * type that connects to `itype`, and for a wireless one in the opposite
	 * mode to `wmode`. A device that matches but has no such interface is
	 * listed too, after those that have one, so that one can be added to
	 * it.
	 *
	 * Every word typed has to be found in the device's name, in the name of
	 * one of those interfaces, or in the name of the device's owner - its
	 * member or user, the association's own devices excepted, as they all
	 * belong to one user. A device whose name holds every word comes first,
	 * then one whose name and interfaces hold them, then the rest; within
	 * each, the devices with an address in `subnet_id`, and the
	 * association's before the members', which is what the legacy device
	 * filter starts with. The interfaces that hold a word come first in
	 * their device.
	 *
	 * `id` asks for one interface by its id, whatever it is, to name an
	 * interface that has just been added.
	 */
	public function connection_options()
	{
		if (!$this->acl_check_view('Devices_Controller', 'devices'))
		{
			Controller::error(ACCESS);
		}

		$db = Database::instance();
		$itype = $this->input->get('itype');
		$types = is_numeric($itype) ? Iface_Model::get_can_connect_to($itype) : array();
		$id = $this->search_id();

		if ($id === NULL && !count($types))
		{
			echo json_encode(array('devices' => array()));
			return;
		}

		$name_expr = "IF(:alias.name IS NULL OR :alias.name = '',
				IF(:alias.type = " . Iface_Model::TYPE_PORT . ",
					CONCAT(" . $db->escape(__('Port') . ' ') . ", :alias.number),
					NULL),
				:alias.name)";
		$iface_hit = '';
		$by_name = '1';
		$by_iface = '1';

		if ($id !== NULL)
		{
			$iface_where = 'i.id = ' . $id;
			$device_where = 'd.id = (SELECT device_id FROM ifaces WHERE id = ' . $id . ')';
			$limit = 1;
		}
		else
		{
			$input = $this->search_input();

			if ($input === NULL)
			{
				echo json_encode(array('devices' => array()));
				return;
			}

			list ($query, $limit) = $input;
			$limit = min($limit, 15);
			$iface_where = ':alias.type IN (' . implode(', ', array_map('intval', $types)) . ')';
			$wmode = $this->input->get('wmode');

			if ($itype == Iface_Model::TYPE_WIRELESS && is_numeric($wmode))
			{
				$opposite = ($wmode == Iface_Model::WIRELESS_MODE_AP)
						? Iface_Model::WIRELESS_MODE_CLIENT
						: Iface_Model::WIRELESS_MODE_AP;
				$iface_where .= ' AND :alias.wireless_mode = ' . intval($opposite);
			}

			$iface_name = str_replace(':alias', 'ii', $name_expr);
			$in_iface = "EXISTS (SELECT 1
					FROM ifaces ii
					WHERE ii.device_id = d.id
						AND " . str_replace(':alias', 'ii', $iface_where) . "
						AND :matches(" . $iface_name . "))";
			$by_owner = "(u.member_id <> " . Member_Model::ASSOCIATION . "
					AND (:matches(u.name) OR :matches(u.surname) OR :matches(m.name)))";

			$by_name = self::matches_every_word($query, array('d.name'));
			$by_iface = self::matches_every_word($query, array('d.name'), array($in_iface));
			$device_where = self::matches_every_word($query, array('d.name'), array
			(
				$in_iface, $by_owner
			));

			$words = preg_split('/\s+/u', trim((string) $query), -1, PREG_SPLIT_NO_EMPTY);
			$hits = array();

			foreach (is_array($words) ? $words : array() as $word)
			{
				$hits[] = self::matches_like(
						str_replace(':alias', 'i', $name_expr),
						$db->escape('%' . $word . '%')
				);
			}

			if (count($hits))
			{
				$iface_hit = '(' . implode(' OR ', $hits) . ') DESC, ';
			}
		}

		$iface_where = str_replace(':alias', 'i', $iface_where);
		$subnet_id = intval($this->input->get('subnet_id'));
		$in_subnet = $subnet_id ? "EXISTS (SELECT 1
				FROM ifaces ii
				JOIN ip_addresses ip ON ip.iface_id = ii.id
				WHERE ii.device_id = d.id AND ip.subnet_id = " . $subnet_id . ") DESC," : '';

		$devices = $db->query("
			SELECT d.id, d.name, u.member_id,
				CONCAT_WS(' ', u.name, u.surname) AS owner
			FROM devices d
			LEFT JOIN users u ON u.id = d.user_id
			LEFT JOIN members m ON m.id = u.member_id
			WHERE " . $device_where . "
			ORDER BY CASE
					WHEN " . $by_name . " THEN 0
					WHEN " . $by_iface . " THEN 1
					ELSE 2
				END, " . $in_subnet . "
				EXISTS (SELECT 1 FROM ifaces i
					WHERE i.device_id = d.id AND " . $iface_where . ") DESC,
				(u.member_id = " . Member_Model::ASSOCIATION . ") DESC,
				d.name, d.id
			LIMIT " . intval($limit) . "
		")->result_array(FALSE);

		if (!count($devices))
		{
			echo json_encode(array('devices' => array()));
			return;
		}

		$link_model = new Link_Model();
		$roaming_id = intval($link_model->get_roaming());
		$device_ids = array();

		foreach ($devices as $device)
		{
			$device_ids[] = intval($device['id']);
		}

		// Who else an ethernet or a port is linked to: picking it takes the
		// link over, and the save detaches them.
		$ifaces = $db->query("
			SELECT i.id, i.device_id, i.name, i.mac, i.type, i.number,
				i.wireless_mode, l.wireless_ssid,
				IF(i.type IN (" . Iface_Model::TYPE_ETHERNET . ", " . Iface_Model::TYPE_PORT . ")
						AND i.link_id IS NOT NULL AND i.link_id <> " . $roaming_id . ",
					(SELECT GROUP_CONCAT(DISTINCT d2.name SEPARATOR ', ')
						FROM ifaces i2
						JOIN devices d2 ON d2.id = i2.device_id
						WHERE i2.link_id = i.link_id AND i2.id <> i.id),
					NULL) AS linked_to
			FROM ifaces i
			LEFT JOIN links l ON l.id = i.link_id
			WHERE i.device_id IN (" . implode(', ', $device_ids) . ")
				AND " . $iface_where . "
			ORDER BY " . $iface_hit . "i.type, i.number, i.name, i.id
		")->result_array(FALSE);

		$wireless_modes = Iface_Model::get_wireless_modes();
		$by_device = array();

		foreach ($ifaces as $iface)
		{
			$name = $iface['name'];

			if ($name === NULL || $name === '')
			{
				$name = ($iface['type'] == Iface_Model::TYPE_PORT)
						? __('Port') . ' ' . $iface['number']
						: (string) $iface['mac'];
			}

			$detail = array();

			if ($iface['type'] == Iface_Model::TYPE_WIRELESS)
			{
				if (isset($wireless_modes[$iface['wireless_mode']]))
				{
					$detail[] = $wireless_modes[$iface['wireless_mode']];
				}

				if ($iface['wireless_ssid'] !== NULL && $iface['wireless_ssid'] !== '')
				{
					$detail[] = $iface['wireless_ssid'];
				}
			}
			else if ($iface['mac'] && $iface['mac'] !== $name)
			{
				$detail[] = $iface['mac'];
			}

			$by_device[$iface['device_id']][] = array
			(
				'id' => (string) $iface['id'],
				'name' => $name,
				'detail' => implode(', ', $detail),
				'linked_to' => $iface['linked_to'] === NULL ? '' : $iface['linked_to']
			);
		}

		$result = array();

		foreach ($devices as $device)
		{
			$result[] = array
			(
				'id' => (string) $device['id'],
				'name' => $device['name'],
				'owner' => ($device['member_id'] == Member_Model::ASSOCIATION)
						? '' : (string) $device['owner'],
				'ifaces' => isset($by_device[$device['id']])
						? $by_device[$device['id']] : array()
			);
		}

		echo json_encode(array('devices' => $result));
	}

	/**
	 * Search_options callback for the "connected to (device)" autocomplete
	 * on the interface edit form - searches devices by name or ID instead of
	 * loading the whole device list into the dropdown up front.
	 */
	public function device_options()
	{
		if (!$this->acl_check_view('Devices_Controller', 'devices'))
		{
			Controller::error(ACCESS);
		}

		$query = trim((string) $this->input->get('query'));
		$limit = intval($this->input->get('limit'));

		if ($limit <= 0 || $limit > 100)
		{
			$limit = 30;
		}

		if ($query === '')
		{
			echo json_encode(array('groups' => new stdClass()));
			return;
		}

		$device_model = new Device_Model();
		// Not the owner's name: nearly every device on an installation
		// belongs to the association itself, so a word of its name matches
		// all of them and buries what was actually being looked for.
		$groups = $device_model->select_list_filtered_device_with_user(
				self::matches_every_word($query, array(
					'df.device_name', 'df.device_id', 'df.ip_address'
				)),
				TRUE
		);

		$out_groups = array();
		$total = 0;

		foreach ($groups as $user_name => $devices)
		{
			if ($total >= $limit)
			{
				break;
			}

			$devices = array_slice($devices, 0, $limit - $total);

			// shown up front since the search matches on id too - without it
			// there is no way to tell which result matched by id vs by name
			foreach ($devices as &$device)
			{
				$device['name'] = $device['id'] . ' - ' . $device['name'];
			}
			unset($device);

			$out_groups[$user_name] = $devices;
			$total += count($out_groups[$user_name]);
		}

		echo json_encode(array('groups' => $out_groups));
	}

	/**
	 * Returns all ifaces in in JSON format
	 *
	 * @author Michal Kliment, Ondrej Fibich
	 */
	public function get_ifaces()
	{
		$device_id = (int) $this->input->get('data');
		$itype = $this->input->get('itype');
		$wmode = $this->input->get('wmode');
		$ifaces = array();
		$arr_ifaces = array();
		$concat = 'CONCAT(IFNULL(mac, \'- \'),\': \',IFNULL(name,\'\'))';
		// The new frontend's field searches as it is typed into; the legacy
		// scripts ask for the whole list and send nothing to narrow it by.
		$search = self::matches_every_word(
				$this->input->get('query'), array('name', 'mac')
		);
		
		if ($device_id && is_numeric($itype))
		{
			$itypes = Iface_Model::get_can_connect_to($itype);
			
			if (count($itypes))
			{
				if (is_numeric($wmode) && ($itype == Iface_Model::TYPE_WIRELESS))
				{
					// select oposite mode
					if ($wmode == Iface_Model::WIRELESS_MODE_AP)
					{
						$wmode = Iface_Model::WIRELESS_MODE_CLIENT;
					}
					else
					{
						$wmode = Iface_Model::WIRELESS_MODE_AP;
					}
					
					$ifaces = ORM::factory('iface')
						->where('device_id', $device_id)
						->where('wireless_mode', $wmode)
						->where($search)
						->in('type', $itypes)
						->select_list('id', $concat);
				}
				else
				{
					$ifaces = ORM::factory('iface')
						->where('device_id', $device_id)
						->where($search)
						->in('type', $itypes)
						->select_list('id', $concat);
				}
			}
		}
		
		foreach ($ifaces as $id => $name)
		{
			$arr_ifaces[] = array
			(
				'id' => $id,
				'name' => $name
			);
		}
		
		echo json_encode($arr_ifaces);
	}
	
	/**
	 * Function return address of given user
	 * 
	 * @author David Raska
	 */
	public function get_user_address()
	{
		$user_id = (int) $this->input->get('user_id');
		
		if ($user_id)
		{
			$um = new User_Model($user_id);
			
			$result = array(
				'country_id' => $um->member->address_point->country_id,
				'town_id' => $um->member->address_point->town_id,
				'street_id' => $um->member->address_point->street_id,
				'street_number' => $um->member->address_point->street_number,
			);

			echo json_encode($result);
		}
	}
	
	/**
	 * Calculated additional of applicant
	 * 
	 * @author Ondřej Fibich
	 * @see Members_Controller#approve_applicant
	 */
	public function calculate_additional_payment_of_applicant()
	{
		$entrance_date = $this->input->get('entrance_date');
		$connected_from = $this->input->get('connected_from');
		$data = array('amount' => 0);
		
		if (preg_match('/^\d{4}\-\d{1,2}\-\d{1,2}$/', $entrance_date ? $entrance_date : "") !== FALSE &&
			preg_match('/^\d{4}\-\d{1,2}\-\d{1,2}$/', $connected_from ? $connected_from : "") !== FALSE &&
			$entrance_date != '0000-00-00' &&
			$connected_from != '0000-00-00')
		{
			$mf = new Members_fee_Model();
			$data['amount'] = $mf->calculate_additional_payment_of_applicant($connected_from, $entrance_date);
		}
		
		echo json_encode($data);
	}
	
	/**
	 * Prints all free IP addresses similar to given IP address
	 * 
	 * @author Michal Kliment
	 */
	public function get_free_ip_addresses()
	{
		$ip_address = $this->input->get('term');
		
		$ip_address_model = new Ip_address_Model();
		
		try
		{
			$ip_addresses = $ip_address_model->get_free_ip_addresses($ip_address);
		}
		catch (Exception $e)
		{
			$ip_addresses = array();
		}
		
		echo json_encode($ip_addresses);
	}

	/**
	 * Callback AJAX function to filter's whisper for name
	 *
	 * @author Jan Dubina
	 */
	public function invoice_name()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_names($term);
		
		$names = array();
		foreach ($invoices as $invoice)
			$names[] = $invoice->partner;
		
		echo json_encode($names);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for street
	 *
	 * @author Jan Dubina
	 */
	public function invoice_street()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_streets($term);
		
		$streets = array();
		foreach ($invoices as $invoice)
			$streets[] = $invoice->street;
		
		echo json_encode($streets);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for town
	 *
	 * @author Jan Dubina
	 */
	public function invoice_town()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_towns($term);
		
		$towns = array();
		foreach ($invoices as $invoice)
			$towns[] = $invoice->town;
		
		echo json_encode($towns);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for zip code
	 *
	 * @author Jan Dubina
	 */
	public function invoice_zip_code()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_zip_codes($term);
		
		$zip_codes = array();
		foreach ($invoices as $invoice)
			$zip_codes[] = $invoice->zip_code;
		
		echo json_encode($zip_codes);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for street name
	 *
	 * @author Jan Dubina
	 */
	public function invoice_street_number()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_street_numbers($term);
		
		$street_numbers = array();
		foreach ($invoices as $invoice)
			$street_numbers[] = $invoice->street_number;
		
		echo json_encode($street_numbers);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for company
	 *
	 * @author Jan Dubina
	 */
	public function invoice_company()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_companies($term);
		
		$companies = array();
		foreach ($invoices as $invoice)
			$companies[] = $invoice->partner_company;
		
		echo json_encode($companies);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for country
	 *
	 * @author Jan Dubina
	 */
	public function invoice_country()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_countries($term);
		
		$countries = array();
		foreach ($invoices as $invoice)
			$countries[] = $invoice->country;
		
		echo json_encode($countries);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for organization identifier
	 *
	 * @author Jan Dubina
	 */
	public function invoice_organization_id()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_organization_ids($term);
		
		$organization_ids = array();
		foreach ($invoices as $invoice)
			$organization_ids[] = $invoice->organization_identifier;
		
		echo json_encode($organization_ids);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for organization identifier
	 *
	 * @author Jan Dubina
	 */
	public function invoice_vat_organization_id()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_vat_organization_ids($term);
		
		$vat_organization_ids = array();
		foreach ($invoices as $invoice)
			$vat_organization_ids[] = $invoice->vat_organization_identifier;
		
		echo json_encode($vat_organization_ids);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for account number
	 *
	 * @author Jan Dubina
	 */
	public function invoice_account_nr()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_account_nrs($term);
		
		$account_nrs = array();
		foreach ($invoices as $invoice)
			$account_nrs[] = $invoice->account_nr;
		
		echo json_encode($account_nrs);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for phone number
	 *
	 * @author Jan Dubina
	 */
	public function invoice_phone_nr()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_phone_numbers($term);
		
		$phone_nrs = array();
		foreach ($invoices as $invoice)
			$phone_nrs[] = $invoice->phone_number;
		
		echo json_encode($phone_nrs);
	}
	
	/**
	 * Callback AJAX function to filter's whisper for email
	 *
	 * @author Jan Dubina
	 */
	public function invoice_email()
	{
		$term = $this->input->get('term');
		
		$invoice_model = new Invoice_Model();
		$invoices = $invoice_model->get_all_emails($term);
		
		$emails = array();
		foreach ($invoices as $invoice)
			$emails[] = $invoice->email;
		
		echo json_encode($emails);
	}

	/**
	 * Callback AJAX function to filter's whisper for email
	 */
	public function get_speed_group()
	{
		$speed_group_id = (int) $this->input->get('speed_group_id');
		$speed_group = new Speed_group_Model($speed_group_id);

		if ($speed_group->id)
		{
			$data = $speed_group->as_array();

			$data["ceil"] = network::speed($speed_group->d_ceil);
			
			if ($speed_group->d_ceil != $speed_group->u_ceil)
			{
				$data["ceil"] = network::speed($speed_group->u_ceil) . '/' . network::speed($speed_group->d_ceil);
			}

			echo json_encode($data);
		}
	}
	
	/**
	 * Callback AJAX funxtion to get device and iface to which is device connected.
	 * 
	 * @author Michal Kliment
	 */
	public function get_connected_to_device_and_iface()
	{
		$subnet_id = $this->input->get('subnet_id');
		$mac_address = $this->input->get('mac_address');
		
		$port_nr = 0;
		
		$ip_address_model = new Ip_address_Model();
		
		// find gateway of subnet
		$gateway_ip_address = $ip_address_model
			->where(array
			(
				'subnet_id' => $subnet_id,
				'gateway' => 1
			))->find();
		
		// IP is on VLAN iface  => take physical (parent) interface
		if ($gateway_ip_address->iface->type == Iface_Model::TYPE_VLAN)
			$iface = $gateway_ip_address->iface->ifaces_relationships->current()->parent_iface;
		// IP is on normal iface
		else
			$iface = $gateway_ip_address->iface;
		
		$device = $iface->device;
		
		$x = 100;
		
		while (true)
		{
			$x--;
			
			// unending loop protection
			if ($x == 0)
				break;
			
			// device is not connected to any device or is not connected to any association device
			if ($iface->get_iface_connected_to_iface() === NULL ||
				$iface->get_iface_connected_to_iface()->device->user->member_id != Member_Model::ASSOCIATION)
			{
				// we end
				break;
			}
			
			// take device to which is our device connected
			$device = $iface->get_iface_connected_to_iface()->device;
			
			// find IP address of device
			$ip_address = $ip_address_model
				->get_ip_addresses_of_device($device->id)->current();
			
			# only for switch
			if ($device->has_ports() && $ip_address)
			{
				if (module::e('snmp'))
				{
					try
					{
						$snmp = Snmp_Factory::factoryForDevice($ip_address->ip_address);

						// try find port number
						$port_nr = $snmp->getPortNumberOf($mac_address);
					}
					catch (Exception $e)
					{
						die(json_encode(array
						(
							'state' => 0,
							'message' => $e->getMessage()
						)));
					}
				}
				else
				{
					die(json_encode(array
					(
						'state' => 0,
						'message' => __('SNMP not enabled')
					)));
				}

				// and try find port in database
				$iface = ORM::factory('iface')
					->where(array
					(
						'type'		=> Iface_Model::TYPE_PORT,
						'device_id'	=> $device->id,
						'number'	=> $port_nr
					))
					->find();
			}
			else
			{
				$found = FALSE;
				
				// for each ifaces of device
				foreach ($device->ifaces as $device_iface)
				{
					// take first iface with unending loop detection
					if ($device_iface->get_iface_connected_to_iface()
						&& $device_iface->get_iface_connected_to_iface()->id != $iface->id)
					{
						$iface = $device_iface;
						
						$found = TRUE;
						
						break;
					}
				}
				
				// this device has not any iface to which we can connect
				if (!$found)
				{
					die(json_encode(array
					(
						'state' => 0,
						'message' => __('Error - cannot find device')
					)));
				}
			}
		}
		
		// we know port number which is not im db
		if ($device->id && $port_nr && $iface->device_id != $device->id)
		{	
			// try create it
			try
			{
				$iface->transaction_start();
				
				$iface->clear();
				$iface->type = Iface_Model::TYPE_PORT;
				$iface->device_id = $device->id;
				$iface->number = $port_nr;
				$iface->name = __('Port').' '.$port_nr;
				$iface->save_throwable();
				
				$iface->transaction_commit();
			}
			catch (Exception $e)
			{
				$iface->transaction_rollback();
			}
		}
		
		// success, return device and iface
		if ($device->id && $iface->id)
		{
			// The names ride along for the new frontend: its dropdowns are
			// autocompletes, and one has no way to look up a label for a key
			// it never fetched, so a bare id would be all it could show
			// (JS-05). The legacy script ignores them.
			die(json_encode(array
			(
				'state' => 1,
				'device_id' => $device->id,
				'iface_id' => $iface->id,
				'device_name' => $device->name,
				'iface_name' => $iface->name,
				'connection_label' => Devices_Controller::connection_label(
						$device, $iface
				)
			)));
		}
		// fail
		else
		{
			die(json_encode(array
			(
				'state' => 0,
				'message' => __('Error - cannot find device')
			)));
		}
	}
	
	/**
	 * Sends request to ARES API
	 * 
	 * The new API is REST from 2023
	 * 
	 * @author Michal Kliment & Lukáš Dulík
	 * @param type $type
	 * @param type $params
	 * @return type
	 */
	private function send_ares_request($type, $params)
	{
		$data = array(
			'start' => 0, 'pocet' => 1,
			'razeni' => array('ico')
		);
		$url = 'https://ares.gov.cz/ekonomicke-subjekty-v-be/rest/ekonomicke-subjekty/vyhledat' ;
		switch ($type)
		{
			// find by name and optionally town
			case 'standard':

				$data["obchodniJmeno"] = $params['name'];

				if (isset($params['town']))
					$data["sidlo"] = array('textovaAdresa' => $params['town']);

				break;

			// find by organization identifier
			case 'basic':

				$data["ico"] = array($params['organization_identifier']);

				break;

			default:
				return array
				(
					'state' => 0,
					'Unknown ARES request type'
				);
		}

		$options = array(
		  'http' => array(
			'method'  => 'POST',
			'content' => json_encode( $data ),
			'header'=>  "Content-Type: application/json\r\n" .
						"Accept: application/json\r\n"
			)
		);

		$context  = stream_context_create( $options );
		$result = file_get_contents( $url, false, $context );


		if ($result)
		{
			$response = json_decode( $result );

			if ($response)
			{

				// return data
				return array
				(
					'state' => 1,
					'data'	=> $response
				);
			}
			else
			{
				// bad output data
				return array
				(
					'state' => 0,
					'text'	=> __('Invalid output data')
				);
			}
		}
		else
		{
			// some problem with ARES
			return array
			(
				'state' => 0,
				'text'	=> __('ARES is probably down')
			);
		}
	}
	
	/**
	 * Performs action of zone_name_check.
	 *
	 * @author David Raška
	 */
	public function zone_name_check()
	{
		$zone = $this->input->get('zone');
		$zone_id = $this->input->get('zone_id');
		
		if (!$zone)
		{
			die(json_encode(array('state' => true)));
		}
		
		$dns_zone_model = new Dns_zone_Model();
		
		if ($zone_id)
		{
			$count = $dns_zone_model->where(array('zone' => $zone, 'id <>' => $zone_id))->count_all();
		}
		else
		{
			$count = $dns_zone_model->where(array('zone' => $zone))->count_all();
		}
		
		if ($count > 0)
		{
			die(json_encode(array
			(
				'state'		=> false,
				'message'	=> __('Zone already exists.')
			)));
		}
		
		echo json_encode(array('state' => true));
	}

	/**
	 * Reads all the info from the decoded JSON array - adresses etc.
	 * Saves it into our data structure - result variable
	 *
	 * @author Lukas Dulik
	 * @param result $result // decoded json response
	 * @param es $es // ekonomical subject
	 * @return result
	 */
	private function parse_ares_response($result, $es)
	{
		$result['name'] = $es->obchodniJmeno;
		// found record is person
		if ($es->pravniForma == "101")
		{
			// split name in firstname and surname
			$names = explode(" ", $result['name']);

			$result['firstname'] = array_shift($names);
			$result['lastname'] = array_pop($names);
		}
		else if (property_exists($es, "dic"))
		{
			$result['vat_organization_identifier'] = strval($es->dic);
		}

		$result['organization_identifier'] = strval($es->ico);

		$hq = $es->sidlo;
		// address
		$result['zip_code'] = strval($hq->psc);
		$result['town'] = strval($hq->nazevObce);
		$result['quarter'] = strval($hq->nazevCastiObce);

		if (property_exists($hq, 'nazevUlice'))
		{
			$result['street'] = strval($hq->nazevUlice);
		}
		elseif(property_exists($hq, 'nazevCastiObce'))
		{
			$result['street'] = strval($hq->nazevCastiObce);	
		}
		else
		{
			$result['street'] = "";
		}

		$result['street_number'] = strval($hq->cisloDomovni);
		
		if (property_exists($hq, 'cisloOrientacni'))
		{
			$result['street_number'] .= '/' . strval($hq->cisloOrientacni);
		}

		return $result;
	}

	/**
	 * Modifies the ares result to mark an error
	 *
	 * @author Lukas Dulik
	 * @param result $result // decoded json response
	 * @return result
	 */
	private function modify_ares_response_not_found($result)
	{
		$result['state'] = 0;
		$result['text'] = __('Item not found');
		return $result;
	}

	/**
	 * Checks if Ares found an entry
	 *
	 * @author Lukas Dulik
	 * @param result $result // decoded json response
	 * @return result
	 */
	private function check_ares_response($result)
	{
		// no error in request
		if ($result['state'])
		{
			if (count($result['data']->ekonomickeSubjekty) == 0)
		   	{
				$result = $this->modify_ares_response_not_found($result);
			}

		}
		return $result;
	}
	
	/**
	 * Loads data about member from ARES
	 * 
	 * @author Michal Kliment
	 */
	public function load_member_data_from_ares($resolve_address = FALSE)
	{
		$result = array
		(
			'state' => 0,
			'text'	=> __('Invalid input data')
		);

		$organization_identifier = $this->input->get('organization_identifier');

		// option 1) organization identifier is set

		$req = array();
		if ($organization_identifier != '')
		{
			$req['organization_identifier'] = $organization_identifier;

			// find data by organization identifier
			$result = $this->send_ares_request('basic', $req);
			// check if the request was successful
			$result = $this->check_ares_response($result);

			// no error in request
			if ($result['state'])
			{
				// the subject
				$es = $result['data']->ekonomickeSubjekty[0];

				// record was found
				if ($es->ico == $organization_identifier)
				{
					$result = $this->parse_ares_response($result, $es);
				}
				else
				{
					// record not found
					$result = $this->modify_ares_response_not_found($result);
				}
			}
		}

		// option 2) search by name and town

		else
		{
			$name = $this->input->get('name');
			$town = new Town_Model((int) $this->input->get('town_id'));
			// name is set
			if ($name != '')
			{
				// town is set
				if ($town && $town->id)
				{

					$req['name'] = $name;
					$req['town'] = $town->town;

					// find data by name and town
					$result = $this->send_ares_request('standard', $req);
					$result = $this->check_ares_response($result);

					// no error in request
					if ($result['state'])
					{
						$es = $result['data']->ekonomickeSubjekty[0];
						$result = $this->parse_ares_response($result, $es);
					}
				}

				// option 3) record not found by name and town, try only by name
				if (!$result['state'])
				{
					$req = array('name' => $name);
					$result = $this->send_ares_request('standard', $req);
					$result = $this->check_ares_response($result);

					// no error in request
					if ($result['state'])
					{
						$es = $result['data']->ekonomickeSubjekty[0];
						$result = $this->parse_ares_response($result, $es);
					}
				}
			}
		}

		// record was found
		if ($result['state'])
		{	
			// unset useless variables
			unset($result['ns']);
			unset($result['data']);

			if ($resolve_address)
			{
				$result = self::resolve_ares_address($result);
			}
		}
		
		die(json_encode($result));
	}

	/**
	 * The town and street of an ARES answer, as the ids a form field holds.
	 *
	 * ARES names a place; the address fields hold records. views/js/__pieces/
	 * address_points.php's update_address() walks that gap in the browser with
	 * two more requests to get_town/1 and get_street/1, which is also where
	 * the place gets put on record if it is new. Answering with the ids means
	 * a field can be filled from here directly. Only asked for when the caller
	 * says so (`json/load_member_data_from_ares/1`, the same convention
	 * get_town/1 uses), so the legacy script is left exactly as it was -
	 * including not paying for a lookup it is about to make itself.
	 *
	 * @param array $result  a parsed ARES answer
	 * @return array
	 */
	private static function resolve_ares_address($result)
	{
		$town = self::find_town(
				@$result['town'], @$result['quarter'], @$result['street'],
				@$result['zip_code'], TRUE
		);

		if (!$town->id)
		{
			return $result;
		}

		$result['town_id'] = $town->id;
		$result['town_label'] = $town->town
				. ($town->quarter ? ' - ' . $town->quarter : '')
				. ', ' . $town->zip_code;

		// The street is not always a street: where ARES has no street name,
		// parse_ares_response() falls back to the name of the quarter (see
		// there), and get_town has just resolved that same quarter - putting
		// it on record as a street would only duplicate it. The whisper does
		// the same check for the same reason.
		if (@$result['street'] === '' ||
			mb_strtolower(trim((string) @$result['street'])) === mb_strtolower(trim((string) $town->quarter)))
		{
			return $result;
		}

		$street = self::find_street($town->id, $result['street'], TRUE);

		if ($street->id)
		{
			$result['street_id'] = $street->id;
			$result['street_label'] = $street->street;
		}

		return $result;
	}

	/**
	 * Callback AJAX function to filter's whisper for hostnames from DHCP leases
	 * 
	 * @author Michal Kliment
	 */
	public function dhcp_lease_hostnames()
	{
		$term = $this->input->get('term');

		$dhcp_lease_model = new Dhcp_lease_Model();

		$hostnames = $dhcp_lease_model
			->like('hostname', $term)
			->select_list('id', 'hostname');

		die(json_encode(array_values($hostnames)));
	}

	/**
	 * Returns sequence number to given sequence ID
	 * 
	 * @author Michal Kliment
	 */
	public function get_sequence_number()
	{
		$number = NULL;
		
		$sequence_id = (int) $this->input->get('sequence_id');
		$sequence_number = $this->input->get('sequence_number');
		
		if ($sequence_id)
		{
			$sequence = new Sequence_Model($sequence_id);

			if ($sequence->id)
			{
				$number = $sequence->get_sequence_number($sequence_number);
			}
		}
		
		die(json_encode($number));
	}
}
