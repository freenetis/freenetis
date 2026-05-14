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
 * Task receives SMS messages from GSM gw.
 * 
 * @author Ondrej Fibich, Roman Sevcik
 * @package Task
 */
class Sms_Receive_Task extends KO7_Minion_Task
{
	protected function _execute(array $params)
	{
	    // SMS are disabled
        if (!Settings::get('sms_enabled') || !Sms::enabled())
            return $this->_warning('SMS are disabled');
            
        $sms_model = new Sms_message_Model();
	
    	$active_drivers = Sms::get_active_drivers();
     
        $count = 0;
     
        try
        {
            $sms_model->transaction_start();
            
           	// for each active driver
           	foreach ($active_drivers as $key => $driver)
           	{
          		// create driver
          		$sms = Sms::factory($key);
          		
          		if (!$sms)
           		{
                    $this->_warning('Failed to create SMS driver for ' . $key);
           			continue;
           		}
          		
          		// sets vars to driver
          		$sms->set_hostname(Settings::get('sms_hostname' . $key));
          		$sms->set_user(Settings::get('sms_user' . $key));
          		$sms->set_password(Settings::get('sms_password' . $key));
          		
          		// try to receive messages
          		if (!$sms->receive())
          			continue;
          		
     			// get messages
     			$messages = $sms->get_received_messages();
     			
     			foreach ($messages as $message)
     			{
    				$recipient = Settings::get('sms_sim_card_number' . $key);
    				
    				if ($recipient == null || $recipient == '')
    				{
       					$recipient = Settings::get('sms_sender_number');
    				}
    
    				// save message to database
    				$sms_model->clear();
    				$sms_model->user_id = 1;
    				$sms_model->stamp = $message->date;
    				$sms_model->send_date = $message->date;
    				$sms_model->text = htmlspecialchars($message->text);
    				$sms_model->sender = $message->sender;
    				$sms_model->receiver = $recipient;
    				$sms_model->driver = $key;
    				$sms_model->type = Sms_message_Model::RECEIVED;
    				$sms_model->state = Sms_message_Model::RECEIVED_UNREAD;
    				$sms_model->save_throwable();
        
                    $count++;
     			}
           	}
            
            $sms_model->transaction_commit();
            
            $this->_success('Successfully received ' . $count . ' SMS.');
        }
        catch (Exception $e)
        {
            $sms_model->transaction_rollback();
            
            $this->_error('Cannot receive SMS.', $e);
        }
	}
}
