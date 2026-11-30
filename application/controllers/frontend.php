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
 * Provides all frontend info - cannot be accessed by web browser
 * 
 * PHP8.1-tested
 *  
 * @author Jakub Juracka
 * @package	Controller
 */
class Frontend_Controller extends Controller
{
	/**
	 * Constructor
	 */
	public function __construct()
	{		
		parent::__construct();
        
        if(Request::$accept_type == 'text/html')
        {
            Controller::error(ACCESS);
        }
	}

    /**
     * Returns information about currently logged in user
     * 
     * @author Jakub Juracka
     */
    public function user_info()
    {
        $member_id = Session::instance()->get('member_id');
        $user_id = Session::instance()->get('user_id');
        $pm = new Preprocessor_Model();

        KO7::$response->body(json_encode(array
        (
            "currency" => Settings::get("currency"),
            'favourites' => $this->get_user_favourites($pm, $user_id),
            'home_page' => $this->get_home_page($user_id, $member_id),
            "ip_address" => server::remote_addr(),
            // Mapy.cz API key - managed by administrator in Settings, sent to
            // the frontend at runtime so the built image is not bound to it.
            "mapycz_token" => Settings::get("mapycz_token"),
            'member_account_id' => $pm->get_first_member_account_id($member_id),
            'member_id' => $member_id,
            'menu_badges' => $this->get_menu_badges($pm, $user_id, $member_id),
            'max_upload_size' => self::max_upload_size(),
            'user_full_name' => Session::instance()->get('user_full_name'),
            'user_id' => $user_id,
            'user_type' => Session::instance()->get('user_type'),
            'username' => Session::instance()->get('username'),
        )));
    }

    /**
     * The largest file this server will take, in bytes, so the new frontend
     * can say so before a reader waits for an upload that cannot be accepted.
     * The smaller of the two caps decides: a single file cannot be larger
     * than the whole request it travels in.
     *
     * @return integer
     */
    private static function max_upload_size()
    {
        $sizes = array_filter(array_map(
                array(__CLASS__, 'ini_bytes'),
                array(ini_get('upload_max_filesize'), ini_get('post_max_size'))
        ));

        return $sizes ? min($sizes) : 0;
    }

    /**
     * An ini size such as "16M" as a number of bytes. Zero means no limit,
     * which PHP allows for post_max_size.
     *
     * @param string $value
     * @return integer
     */
    private static function ini_bytes($value)
    {
        $value = trim((string) $value);
        $number = (int) $value;
        $unit = strtolower(substr($value, -1));

        switch ($unit)
        {
            case 'g':
                return $number * 1024 * 1024 * 1024;
            case 'm':
                return $number * 1024 * 1024;
            case 'k':
                return $number * 1024;
            default:
                return $number;
        }
    }

    /**
     * Where the new frontend's logo leads: the page a user reaches by
     * signing in. Login_Controller::index() decides it this way, and the
     * frontend cannot reach that decision without going through the login
     * screen itself.
     *
     * @param integer $user_id
     * @param integer $member_id
     * @return string
     */
    private function get_home_page($user_id, $member_id)
    {
        $favourite = ORM::factory('user_favourite_pages')
                ->get_user_default_page($user_id);

        if ($favourite)
        {
            return $favourite->page;
        }

        if (Session::instance()->get('username') == Session::instance()->get('member_login'))
        {
            return 'members/show/' . $member_id;
        }

        return 'users/show/' . $user_id;
    }

    /**
     * Returns the version of FreenetIS, so that a client can check it works
     * with this backend.
     */
    public function version()
    {
        KO7::$response->body(json_encode(array
        (
            'version' => Version::get_version(),
        )));
    }

    /**
     * Returns favourite pages used by frontend menu and header star.
     *
     * @param Preprocessor_Model $pm
     * @param integer $user_id
     * @return array
     */
    private function get_user_favourites($pm, $user_id)
    {
        $result = array();
        $favourites = $pm->get_users_favourites($user_id);

        foreach ($favourites as $favourite)
        {
            $result[] = array(
                'id' => intval($favourite->id),
                'title' => $favourite->title,
                'page' => $favourite->page,
                'default_page' => intval($favourite->default_page) == 1,
            );
        }

        return $result;
    }

    /**
     * Returns dynamic counts used by frontend menu badges.
     *
     * @param Preprocessor_Model $pm
     * @param integer $user_id
     * @param integer $member_id
     * @return array
     */
    private function get_menu_badges($pm, $user_id, $member_id)
    {
        $badges = array();
        $former_limit_years = intval(Settings::get('member_former_limit_years'));
        $registered_applicants = intval($pm->count_of_registered_members());

        if ($this->acl_check_delete('Members_Controller', 'members'))
        {
            $badges['former_members'] = array(
                'count' => intval($pm->count_of_former_members_to_delete($former_limit_years)),
                'color' => 'red'
            );
        }

        if ((Settings::get('self_registration') || $registered_applicants > 0) &&
            $this->acl_check_view('Members_Controller', 'members'))
        {
            $badges['registered_applicants'] = array(
                'count' => $registered_applicants
            );
        }

        $badges['unread_mail'] = array(
            'count' => intval($pm->count_all_unread_inbox_messages_by_user_id($user_id))
        );

        if (Settings::get('phone_invoices_enabled') &&
            $member_id != 1 &&
            $pm->has_phone_invoices($user_id))
        {
            $badges['my_phone_invoices'] = array(
                'count' => intval($pm->count_unfilled_phone_invoices($user_id))
            );
        }

        if (Settings::get('ticket_system_enabled') &&
            $this->acl_check_view('Ticket_system_Controller', 'ticket'))
        {
            $badges['my_unfinished_tickets'] = array(
                'count' => intval($pm->count_my_unfinished_tickets($user_id)),
                'color' => 'red'
            );
            $badges['unfinished_tickets'] = array(
                'count' => intval($pm->count_unfinished_tickets()),
                'color' => 'red'
            );
        }

        if (Settings::get('finance_enabled') &&
            $this->acl_check_view('Accounts_Controller', 'unidentified_transfers'))
        {
            $badges['unidentified_transfers'] = array(
                'count' => intval($pm->scount_unidentified_transfers())
            );
        }

        if (Settings::get('works_enabled') &&
            $this->acl_check_view('Works_Controller', 'work'))
        {
            $badges['unvoted_works'] = array(
                'count' => intval($pm->get_count_of_unvoted_works_of_voter($user_id))
            );
        }

        if (Settings::get('works_enabled') &&
            $this->acl_check_view('Work_reports_Controller', 'work_report'))
        {
            $badges['unvoted_work_reports'] = array(
                'count' => intval($pm->get_count_of_unvoted_work_reports_of_voter($user_id))
            );
        }

        if (Settings::get('approval_enabled') &&
            $this->acl_check_view('Requests_Controller', 'request'))
        {
            $badges['unvoted_requests'] = array(
                'count' => intval($pm->get_count_of_unvoted_requests_of_voter($user_id))
            );
        }

        if (Settings::get('connection_request_enable') &&
            $this->acl_check_view('Connection_Requests_Controller', 'request'))
        {
            $badges['undecided_connection_requests'] = array(
                'count' => intval($pm->count_undecided_requests())
            );
        }

        if (Settings::get('monitoring_enabled') &&
            $this->acl_check_view('Monitoring_Controller', 'monitoring'))
        {
            $badges['off_down_devices'] = array(
                'count' => intval($pm->count_off_down_devices()),
                'color' => 'red'
            );
        }

        if (Settings::get('networks_enabled') &&
            $this->acl_check_view('Devices_Controller', 'devices'))
        {
            $badges['inactive_dhcp_servers'] = array(
                'count' => intval($pm->count_inactive_dhcp_servers()),
                'color' => 'red'
            );
        }

        if ($this->acl_check_view('Log_queues_Controller', 'log_queue'))
        {
            $badges['unclosed_logs'] = array(
                'count' => intval($pm->count_of_unclosed_logs()),
                'color' => 'red'
            );
        }

        return $badges;
    }
}
