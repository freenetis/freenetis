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
        $pm = new Preprocessor_Model();

        KO7::$response->body(json_encode(array
        (
            "currency" => Settings::get("currency"),
            "ip_address" => server::remote_addr(),
            'member_account_id' => $pm->get_first_member_account_id($member_id),
            'member_id' => $member_id,
            'user_full_name' => Session::instance()->get('user_full_name'),
            'user_id' => Session::instance()->get('user_id'),
            'user_type' => Session::instance()->get('user_type'),
            'username' => Session::instance()->get('username'),
        )));
    }
}
