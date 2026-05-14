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
 * Task autochecks electricity planned outages
 * 
 * @author Jakub Juracka
 * @package Task
 */
class TicketSystem_CheckElectricityOutages_Task extends KO7_Minion_Task
{
    protected function _execute(array $params)
	{
	    // ticket system is disabled
	    if (!Settings::get('ticket_system_enabled'))
			return $this->_warning('Ticket system is disabled');
			
		if(!Settings::get('ticket_eon_outages', FALSE))
			return $this->_warning('Electricity outages are not enabled');
			
		if(!Settings::get("networks_enabled"))
			return $this->_warning('Networks are not enabled');
			
		if(!Settings::get('ticket_eon_outage_type'))
			return $this->_warning('Electricity outage type is not set');
			
		if(!Settings::get('default_member_fast_add'))
			return $this->_warning('Default member fast add is not set');
		

		$ticket_type = Settings::get('ticket_eon_outage_type');
		$member_name = __('Electricity outage');
		
		$ticket_model = new Ticket_Model();
		
		try
		{
    		$eon = new Eon();
    
    		// First, proccess all already saved outages tickets
    		$outages_tickets = $ticket_model->where(array
    			(
    				'remote_identifier !=' => "NULL",
    				'member_id' => Settings::get('default_member_fast_add'),
    				'type'		=> Settings::get('ticket_eon_outage_type')
    			))
    			->find_all();
    
    		foreach($outages_tickets as $ticket)
    		{
    			$from = strtotime($ticket->agreed_date);
    			$to = $from;
    			$time = date::parse_time($ticket->duration);
    
    			if($time->hours)
    			{
    				$to = strtotime("+$time->hours hours", $to);
    			}
    			if($time->minutes)
    			{
    				$to = strtotime("+$time->minutes minutes", $to);
    			}
    
    			// Change ticket state by date
    			$now = strtotime('now');
    
    			if($now > $from)
    			{
    				$ticket->state = $now >= $to ? Ticket_Model::STATE_DONE : Ticket_Model::STATE_IN_PROGRESS;
    				$ticket->done_date = $ticket->agreed_date;
    				$ticket->save_throwable();
    			}
    		}
    
    		// Get all device's towns
    		$device_model = new Device_Model();
    		$aps = $device_model->get_all_assigned_towns_streets();
    		$outages = [];
    
    		foreach($aps as $ap)
    		{
    			$filter = new Eon_filter();
    
    			$filter->town($ap->town)
    				->zip_code($ap->zip_code)
    				->street($ap->street)
    				->to(strtotime('+1 months'));
    
    			$data = $eon->get_outages($filter);
    
    			foreach($data as $row)
    			{
    				$outages[] = $row;
    			}
    		}
    
    		$ap_model = new Address_point_Model();
    
    		// Make new tickets for outages
    		foreach($outages as $outage)
    		{
    			foreach($outage->terms as $term)
    			{
    				foreach($outage->address_points as $outage_ap)
    				{
    					// Find address point
    					$ap = $ap_model->get_by_string($outage_ap->town, $outage_ap->district, $outage_ap->street, null, $outage_ap->zip_code);
    					
    					// Update GPS coordinates
    					$gpsx = doubleval($outage_ap->gpsx);
    					$gpsy = doubleval($outage_ap->gpsy);
    
    					if (gps::is_valid_degrees_coordinate($gpsy))
    					{
    						$gpsy = gps::degrees2real($gpsy);
    					}
    
    					if (gps::is_valid_degrees_coordinate($gpsx))
    					{
    						$gpsx = gps::degrees2real($gpsx);
    					}
    
    					// $ap_model->update_gps_coordinates($ap->id, $gpsx, $gpsy);
    
    					// Check if ticket already exists
    					$ticket = ORM::factory('ticket')->where(array
    						(
    							'remote_identifier' => $outage->number,
    							'address_point_id' => $ap->id,
    							'type' => $ticket_type,
    							'name' => $member_name
    						))
    						->find();
    
    					$exists = $ticket->id ? TRUE : FALSE;
    
    					// Update/create record
    					$ticket->remote_identifier = $outage->number;
    					$ticket->state = $ticket->id ? $ticket->state : Ticket_Model::STATE_AGREED;
    					$ticket->type = $ticket_type;
    					$ticket->planned_date_start = date('Y-m-d', $term->from);
    					$ticket->planned_date_end = date('Y-m-d', $term->to);
    					$ticket->agreed_date = date('Y-m-d H:i', $term->from);
    					$ticket->duration = date('H:i', $term->to - $term->from - 3600);
    					$ticket->member_id = Settings::get('default_member_fast_add');
    					$ticket->user_id = NULL;
    					$ticket->address_point_id = $ap->id;
    					$ticket->name = $member_name;
    					$ticket->email = null;
    					$ticket->phone = null;
    					$ticket->priority = Ticket_Model::PRIORITY_HIGH;
    					
    					// Specify comment with outage detail
    					if(date('d.m.Y', $term->from) == date('d.m.Y', $term->to))
    					{
    						$ticket->comment = date('H:i', $term->from) . ' - ' . date('H:i', $term->to);
    					}
    					else
    					{
    						$ticket->comment = date('d.m.Y H:i', $term->from) . ' - ' . date('d.m.Y H:i', $term->to);
    					}
    
    					$ticket->comment .= "\n<br/>" . $outage->description;
    
    					if(count($outage_ap->street_numbers))
    					{
    						$ticket->comment .= "\n<br/><br/>" . __("street numbers") . ': ' . implode(', ', $outage_ap->street_numbers);
    					}
    					
    					$ticket->save_throwable();
    
    					// Send notifications about new ticket
    					if(!$exists)
    					{
    						// Send notif to watchers?
    						if(Settings::get('ticket_watching_enabled') || Settings::get('ticket_notification_technicians'))
    						{
    							$aro_group_id = Settings::get('ticket_watching_aro_group_id');
    
    							$watcher = new Watcher_Model();
    							$message_model = new Message_Model();
    
    							// Set new watching rule
    							$watcher->add_group_to_object($aro_group_id, Watcher_Model::TICKET, $ticket->id);
    
    							$message_data = array
    							(
    								'user'	=> $ticket->user->name . ' ' . $ticket->user->surname,
    								'name'	=> $ticket->name,
    								'address' => $ticket->address_point,
    								'contact' => html::anchor("tel:$ticket->phone", $ticket->phone) . ' ; ' . html::anchor("mailto:$ticket->email", $ticket->email),
    								'type'	=> $ticket->get_ticket_type($ticket->type),
    								'comment'	=> $ticket->comment,
    								'priority'	=> $ticket->get_ticket_priority($ticket->priority),
    								'state'	=> $ticket->get_ticket_state($ticket->state),
    								'planned_date_start' => $ticket->planned_date_start ? date('d.m.Y', strtotime($ticket->planned_date_start)) : __('Not set'),
    								'planned_date_end' => $ticket->planned_date_end ? date('d.m.Y', strtotime($ticket->planned_date_end)) : __('Not set'),
    								'agreed_date' => $ticket->agreed_date ? date('d.m.Y H:i', strtotime($ticket->agreed_date)) : __('Not set'),
    								'done_date' => $ticket->done_date ? date('d.m.Y', strtotime($ticket->done_date)) : __('Not set'),
    								'duration'	=> $ticket->duration ? $ticket->duration . 'h' : __('Not set'),
    								'link'	=> html::anchor(url_lang::base() . 'ticket_system/show/' . $ticket->id, 'Link'),
    								'techs'	=> ''
    							);
    
    							// Send info about new ticket if required
    							if(Settings::get('ticket_watching_enabled') && Settings::get("ticket_watching_add"))
    							{
    								$message_new = $message_model->get_message_by_type(Message_Model::TICKET_NEW);
    								$tm = new Ticket_Model();
    	
    								$email_subject = "#$ticket->id - " . $tm->get_ticket_type($ticket->type);
    
    								// Send notification about new ticket added
    								$watcher->send_messages_by_object(
    									Watcher_Model::TICKET, 
    									$ticket->id, 
    									$email_subject,
    									$message_new, 
    									$message_data, 
    									True);
    							}
    						}
    
    						// Send phone notifications
    						// if(module::e('mobile_app') && Settings::get('notification_phone_enabled'))
    						// {
    						// 	$api_account_token_model = new Api_account_device_Model();
    						// 	$notification_model = new Phone_notifications();
    
    						// 	$user_model = new User_Model();
    						// 	$users = $user_model->select_list_to_ticket();
    
    						// 	// Get tokens
    						// 	$all_tokens = $api_account_token_model->get_users_tokens(array_flip($users), $api_account_token_model::T_INFORM);
    
    						// 	// Define notification body data
    						// 	$data = array
    						// 	(
    						// 		'id' => $ticket->id,
    						// 		'author' => __("Planned electricity outage") 
    						// 	);
    
    						// 	$body =  $ticket->get_ticket_type($ticket->type) . ": " . date('d.m.Y H:i', strtotime($ticket->agreed_date));
    
    						// 	$notification_model->send_notifications($ticket->address_point->to_str() . ' [' . $ticket->id . ']', $body, Phone_notifications::T_TICKET, $data, $all_tokens);
    						// }
    					}
    				}
    			}
    		}
      
            $this->_success('Electricity outages checked successfully');
		
		}
		catch(Exception $e)
		{
			$this->_error('Cannot check electricity outages', $e);
		}
	}
}
