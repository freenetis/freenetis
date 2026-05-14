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
 * Task reminds agreed ticket to technicians
 * 
 * @author Jakub Juracka
 * @package Task
 */
class TicketSystem_RemindAgreedTickets_Task extends KO7_Minion_Task
{
    protected function _execute(array $params)
	{
	    // ticket system is disabled
	    if(!Settings::get('ticket_system_enabled'))
			return $this->_warning('Ticket system is not enabled');
	
		$reminder_model = new Tickets_reminder_Model();
		$notification_device_model = new Api_account_device_Model();

		$to_notify = $reminder_model->get_tickets_to_remind(time(), 1);
		
		if (!count($to_notify))
			return $this->_warning('No tickets to remind');
		
		$count = 0;
		
		try
		{	
    		foreach($to_notify as $reminder)
    		{		
    			$reminder = new Tickets_reminder_Model($reminder->id);
			
				$ticket = new Ticket_Model($reminder->ticket_id);

				if($reminder->state !== Tickets_reminder_Model::STATE_PENDING || $ticket->state !== Ticket_Model::STATE_AGREED)
					continue;

				$reminder_model->transaction_start();

				$ticket_title = !$ticket->title ? ($ticket->name ? $ticket->name : $ticket->member->name) : htmlspecialchars_decode($ticket->title);
				$email_subject = "#$ticket->id - $ticket_title";

				$message_model = new Message_Model();
				$message = $message_model->get_message_by_type(Message_Model::TICKET_REMINDER);

				$ap = ($ticket->address_point->street ? $ticket->address_point->street->street : $ticket->address_point->town->quarter)
							. ' ' . $ticket->address_point->street_number . ', ' . $ticket->address_point->town->town;

				$techs = arr::from_objects($ticket->get_assigned_users($ticket->id), 'name');
				$techs_text = implode(', ', $techs);

				$message_data = array
				(
					'name'	=> $ticket->name,
					'title'	=> $ticket->title,
					'address' => $ap,
					'contact' => html::anchor("tel:$ticket->phone", $ticket->phone) . ' ; ' . html::anchor("mailto:$ticket->email", $ticket->email),
					'type'	=> $ticket->get_ticket_type($ticket->type),
					'comment'	=> $ticket->comment,
					'priority'	=> $ticket->get_ticket_priority($ticket->priority),
					'state'	=> $ticket->get_ticket_state($ticket->state),
					'planned_date_start' => $ticket->planned_date_start ? date('d.m.Y', strtotime($ticket->planned_date_start)) : __('Not set'),
					'planned_date_end' => $ticket->planned_date_end ? date('d.m.Y', strtotime($ticket->planned_date_end)) : __('Not set'),
					'agreed_date' => $ticket->agreed_date ? date('d.m.Y H:i', strtotime($ticket->agreed_date)) : __('Not set'),
					'duration'	=> $ticket->duration ? $ticket->duration . 'h' : __('Not set'),
					'link'	=> html::anchor(url_lang::base() . 'ticket_system/show/' . $ticket->id, 'Link'),
					'techs'	=> $techs_text
				);

				$message_text = $message->email_text;

				foreach($message_data as $key => $value)
				{
					$message_text = str_replace("{{{$key}}}", $value ?? "", $message_text ?? "");
				}

				// Send internal message
				Mail_message_Model::create(
					User_Model::ASSOCIATION, $reminder->user_id,
					htmlspecialchars($email_subject),
					$message_text
				);

				// Send mobile notifications
				if(module::e('mobile_app') && Settings::get('notification_phone_enabled'))
				{
					$users = [$reminder->user_id];

					$tokens = $notification_device_model->get_users_tokens(
						$users, [
							$notification_device_model::T_INFORM,
							$notification_device_model::T_TICKET_OWN
						]
					);

					$tokens = array_unique($tokens);

					$notification_model = new Phone_notifications();

					// Define notification body data
					$data = array
					(
						'id' => $ticket->id,
						'author' => "System FreenetIS" 
					);

					$notification_model->send_notifications(
						__('Ticket reminder') . ' [' . $ticket->id . ': ' . $ticket_title . ']', 
						__('Agreed date') . ': ' . $message_data['agreed_date'], 
						Phone_notifications::T_TICKET, 
						$data, 
						$tokens);
				}

				$reminder->state = Tickets_reminder_Model::STATE_DONE;
				$reminder->save_throwable();

				$reminder_model->transaction_commit();
				
				$count++;
            }
            
            $this->_success("Sent {$count} ticket reminders.");
        }
		catch(Exception $e)
		{
			$reminder_model->transaction_rollback();
			
			$this->_error('Cannot send ticket reminder', $e);
		}
	}
}
