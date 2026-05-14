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
 * Task sends notification of down hosts or hosts which returned from down state
 * 
 * @author Michal Kliment
 * @package Task
 */
class Monitoring_Notification_Task extends KO7_Minion_Task
{
	protected function _execute(array $params)
	{
        if (!module::e('monitoring'))
            return $this->_warning('Monitoring is disabled.');
            
        if (!Settings::get('monitoring_notification'))
            return $this->_warning('Monitoring notification is disabled.');
            
        $update_last = intval(Settings::get('monitoring_notification_update_last'));
        $interval = intval(Settings::get('monitoring_notification_interval')) * 60;
	
    	if (($update_last + $interval) > time() && !Valid::true($params['force']))
    	    return $this->_warning('Monitoring notification interval has not elapsed yet. Use --force=true to force execution.');
  		
        // prepare models
  		$monitor_host_model	= new Monitor_host_Model();
  		$message_model		= new Message_Model();
  		$api_account_notif_model = new Api_account_device_Model();
  		$phone_notifications = new Phone_notifications();

  		//get tokens for notifications
  		if(module::e('mobile_app') && Settings::get('notification_phone_enabled'))
  		{
 			$mobile_tokens_online = $api_account_notif_model->get_monitoring_tokens($api_account_notif_model::T_MONITORING_ONLINE);
 			$mobile_tokens_offline = $api_account_notif_model->get_monitoring_tokens($api_account_notif_model::T_MONITORING_OFFLINE);
  		}

  		try
  		{
 			$monitor_host_model->transaction_start();

 			// find message for host down
 			$monitoring_host_down_message = $message_model->
   					where('type', Message_Model::MONITORING_HOST_DOWN)->find();

 			// find all down hosts
 			$down_hosts = $monitor_host_model->get_all_hosts_by_state(
   					Monitor_host_Model::STATE_DOWN);

 			if(count($down_hosts))
 			{
				Message_Model::send_email(
   					$monitoring_host_down_message,
   					Settings::get('monitoring_email_to'),
   					NULL,
   					FALSE,
   					array('hosts' => $down_hosts->as_array())
				);

				// Send notifications to mobile phones if enabled
				if(count($mobile_tokens_offline))
				{
   					// Make body
   					$body = '';
   					if(count($down_hosts) > 1)
   					{
  						for($i = 0; $i < 3 && $i < count($down_hosts); $i++)
  						{
 							$body .= $down_hosts[$i]->device_name . ', ';
  						}

  						$body = text::rtrim(text::trim($body), ',');

  						if(count($down_hosts) > 3)
  						{
 							$body .= ' ' . __('and another') . ' ' . (count($down_hosts) - 3) . ' ' . strtolower(__('devices'));
  						}
   					}
   					else
   					{
  						$body = $down_hosts[0]->device_name;
   					}

   					$phone_notifications->send_notifications(__('Device offline'), $body, Phone_notifications::T_MONITORING, array(), $mobile_tokens_offline);
				}
 			}

 			// find message for host up
 			$monitoring_host_up_message = $message_model->
   					where('type', Message_Model::MONITORING_HOST_UP)->find();

 			// find all up hosts
 			$up_hosts = $monitor_host_model->get_all_hosts_by_state(
   					Monitor_host_Model::STATE_UP);

 			if(count($up_hosts))
 			{
				Message_Model::send_email(
  						$monitoring_host_up_message,
  						Settings::get('monitoring_email_to'),
  						NULL,
  						FALSE,
  						array('hosts' => $up_hosts->as_array())
				);

				// Send notifications to mobile phones if enabled
				if(count($mobile_tokens_online))
				{
   					// Make body
   					$body = '';
   					if(count($up_hosts) > 1)
   					{
  						for($i = 0; $i < 3 && $i < count($up_hosts); $i++)
  						{
 							$body .= $up_hosts[$i]->device_name . ', ';
  						}

  						$body = text::rtrim(text::trim($body), ',');

  						if(count($up_hosts) > 3)
  						{
 							$body .= ' ' . __('and another') . ' ' . (count($up_hosts) - 3) . ' ' . strtolower(__('devices'));
  						}
   					}
   					else
   					{
  						$body = $up_hosts[0]->device_name;
   					}

   					$phone_notifications->send_notifications(__('Device online'), $body, Phone_notifications::T_MONITORING, array(), $mobile_tokens_online);
				}
 			}
            
            Settings::set('monitoring_notification_update_last', time());

 			$monitor_host_model->transaction_commit();
    
            $this->_success('Succesfully sent notifications about ' . count($up_hosts) . ' online devices and ' . count($down_hosts) . ' offline devices.');
            
  		}
  		catch (Exception $e)
  		{
 			$monitor_host_model->transaction_rollback();
 			
            $this->_error('Monitoring notification failed.', $e);
  		}

  	
	}
}
