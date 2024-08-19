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
 * @property string $token token for sending notifications
 */
class Api_notification_token_Model extends ORM
{
	protected $belongs_to = array('api_account');
	
	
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
	 * Function for getting all notification tokens.
	 * 
	 * @return array Notification tokens
	 */
	public static function get_all_tokens()
        {
                $tokens = ORM::factory('api_notification_token')->select_list('id', 'token');
                
                $result = array();
                
                foreach($tokens as $t)
                {
                    $result[] = $t;
                }
                
                return $result;
        }
	
}
