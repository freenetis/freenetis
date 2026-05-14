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
 * Task notifies new interrupted members and redirect all of them.
 *
 * @author Ondrej Fibich
 * @package Task
 */
class Notification_UpdateInterruptedMembers_Task extends KO7_Minion_Task
{
    const TIME = '00:09';
    
	protected function _execute(array $params)
	{
	    if (!Settings::get('membership_interrupt_enabled'))
	        return $this->_warning('Membership interrupt is disabled.');
									
		if (!module::e('notification'))
	        return $this->_warning('Notification is disabled.');
	    
        if (date('H:i') != self::TIME && !Valid::true($params['force']))
            return $this->_warning("Skipped, required time " . self::TIME . ". Use --force=true to force execution");
    
  		$m_model = new Member_Model();
  		
  		try
  		{
            $m_model->transaction_start();
        
 			// get messages
 			$i_message = ORM::factory('message')->get_message_by_type(
   					Message_Model::INTERRUPTED_MEMBERSHIP_MESSAGE
 			);
 			$bi_message = ORM::factory('message')->get_message_by_type(
   					Message_Model::INTERRUPTED_MEMBERSHIP_BEGIN_NOTIFY_MESSAGE
 			);
 			$ei_message = ORM::factory('message')->get_message_by_type(
   					Message_Model::INTERRUPTED_MEMBERSHIP_END_NOTIFY_MESSAGE
 			);
 			// get members
 			$interr_members = $m_model->get_interrupted_members_on(
   					date('Y-m-d')
 			);
 			$begin_interr_members = $m_model->get_interrupted_members_on(
   					date('Y-m-d'), 2
 			);
 			$end_interr_members = $m_model->get_interrupted_members_on(
   					date('Y-m-d', strtotime('-1 day')), 3
 			);
 			// redirect all interrupt members
 			Notifications_Controller::notify(
   					$i_message, $interr_members, NULL, NULL,
   					TRUE, FALSE, FALSE, TRUE, FALSE, FALSE, TRUE
 			);
 			// inform interrupted members which is interupted from today
 			Notifications_Controller::notify(
   					$bi_message, $begin_interr_members, NULL, NULL,
   					FALSE, TRUE, TRUE, FALSE, FALSE, FALSE, TRUE
 			);
 			// inform interrupted members which was interupted yesterday
 			Notifications_Controller::notify(
   					$ei_message, $end_interr_members, NULL, NULL,
   					FALSE, TRUE, TRUE, FALSE, FALSE, FALSE, TRUE
 			);
    
            $m_model->transaction_commit();
            
            $this->_success('Interrupted members updated successfully.');
  		}
  		catch (Exception $e)
  		{
            $m_model->transaction_rollback();
 			
            $this->_error('Cannot update interrupted members.', $e);
  		}
	}
}
