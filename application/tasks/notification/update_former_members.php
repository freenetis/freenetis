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
 * Task updates former members and redirect them or if enabled devices of todays
 * former members are deleted.
 *
 * @author Ondrej Fibich
 */
class Notification_UpdateFormerMembers_Task extends KO7_Minion_Task
{
    const TIME = '00:09';
    
	protected function _execute(array $params)
	{
        if (date('H:i') != self::TIME && !Valid::true($params['force']))
            return $this->_warning("Skipped, required time " . self::TIME . ". Use --force=true to force execution");
    	
  		$member_model = new Member_Model();
  		
  		try
  		{
            $member_model->transaction_start();
        
 			// get message
 			$message = ORM::factory('message')->get_message_by_type(
   					Message_Model::FORMER_MEMBER_MESSAGE
 			);
 			// gets today former members
 			$today_former_members = $member_model->get_today_former_members();
 			// adds new former members
 			$member_model->add_today_former_members();
 			// gets all former members
 			$former_members = $member_model->get_all_former_members();
 			
            // remove devices of todays members if enabled
 			if (Settings::get('former_member_auto_device_remove'))
 			{
				$mids = array();
				// get member IDs
				foreach ($today_former_members as $m)
				{
					$mids[] = $m->member_id;
				}
				// delete
				$member_model->delete_members_devices($mids);
 			}
 			
            // only if notification enabled
 			if (module::e('notification'))
 			{
				// redirect all former members
				Notifications_Controller::notify(
  						$message, $former_members, NULL, NULL,
  						TRUE, FALSE, FALSE, TRUE
				);
				// inform new former members (email and sms)
				Notifications_Controller::notify(
  						$message, $today_former_members, NULL, NULL,
  						FALSE, TRUE, TRUE, FALSE, FALSE, TRUE
				);
 			}
    
            $member_model->transaction_commit();
            
            $this->_success('Former members updated successfully.');
  		}
  		catch (Exception $e)
  		{
            $member_model->transaction_rollback();
        
            $this->_error('Cannot update former members.', $e);
  		}
	}
}
