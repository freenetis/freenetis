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
 * Sends mobile notifications about new mobile app version
 * 
 * @author Jakub Juracka
 * @package Task
 */
class MobileApp_NotifyNewVersion_Task extends KO7_Minion_Task
{
    /**
     * Enable scheduler support
     */
    protected $_scheduler_support = TRUE;
    
	protected function _execute(array $params)
	{
	    $last_mobile_app_version_notified = Settings::get('last_mobile_app_version_notified');
		$current_mobile_version = Version::get_mobile_version();
	
		// skip notification if current version is already notified
	    if ($last_mobile_app_version_notified == $current_mobile_version && !Valid::true($params['force']))
			return $this->_warning('Skipping notification - current version is already notified. Use --force=true to force execution');
      		
  		try
  		{
 			$api_account_token_model = new Api_account_device_Model();
 			$notification_model = new Phone_notifications();
    
 			$tokens = $api_account_token_model->get_all_tokens();
    
 			$notification_model->send_notifications(
    				__('New app version'), 
    				__('New app version was just released.'),
    				Phone_notifications::T_MESSAGE, 
    				array(), 
    				$tokens);
        
            Settings::set("last_mobile_app_version_notified", $current_mobile_version);
            
            $this->_success('Notification sent successfully.');
  		}
  		catch(Exception $e)
  		{
  			$this->_error('Cannot send notification about new mobile app version.', $e);
  		}
	}
}
