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
 * Task auto-close tickets, which should be closed
 * 
 * @author Jakub Juracka
 * @package Task
 */
class TicketSystem_AutoCloseTickets_Task extends KO7_Minion_Task
{
    protected function _execute(array $params)
	{
	    // ticket system is disabled
	    if (!Settings::get('ticket_system_enabled'))
			return $this->_warning('Ticket system is disabled');
	
		$ts = new Ticket_Model();

		try
		{
			$to_close = $ts->get_closing_tickets();

			foreach($to_close as $ticket)
			{
				// Set new state and save
				$ticket->state = $ts::STATE_DONE;
				$ticket->done_date = date('Y-m-d');
				
				// Get changes
				$ticket_changes = $ticket->get_ticket_changes();
				
				$ticket->save_throwable();

				$ticket_changes_model = new Tickets_change_Model();
				$ticket_changes_model->ticket_id = $ticket->id;
				$ticket_changes_model->user_id = NULL;
				$ticket_changes_model->save_throwable();

				// Save changes detail
				foreach($ticket_changes as $attr => $values)
				{
					$ticket_change_detail = new Tickets_changes_detail_Model();

					$ticket_change_detail->tickets_change_id = $ticket_changes_model->id;
					$ticket_change_detail->attribute = $attr;
					$ticket_change_detail->old_value = $values['old'];
					$ticket_change_detail->new_value = $values['new'];

					$ticket_change_detail->save_throwable();
				}
			}

			// Inform admins about auto-closed tickets
			if(!count($to_close))
			    return $this->_warning('No tickets to close');
			
			$mm = new Message_Model();
			$message = $mm->get_message_by_type($mm::TICKET_AUTO_CLOSE);
			$text = $message->email_text;

			$text = str_replace('{{total}}', count($to_close), $text);
			$list = [];

			foreach($to_close as $ticket)
			{
				$last = $ticket->get_last_update_info();

				$list[] = html::anchor(url_lang::base().'ticket_system/show/'.$ticket->id, $ticket->name ?? $ticket->member->name, ['target'=>'_blank']).
					": ". $ticket->get_ticket_type($ticket->type).' - [' . __("last update") . ': ' . date('Y-m-d', strtotime($last->create_date)). 
					'/' .$last->username . ']';
			}

			$text = str_replace('{{ticket_list}}', implode('<br/>', $list), $text);

			// Finally, send email
			$aro = new Aro_group_Model();
			$users = $aro->get_aros(Settings::get('ticket_watching_aro_group_id'));

			foreach($users as $user)
			{
				Mail_message_Model::create(Member_Model::ASSOCIATION, $user->id, __('Auto-closing tickets'), $text);
			}
			
			$this->_success('Auto-closed ' . count($to_close) . ' tickets');
		}
		catch(Exception $e)
		{
			$this->_error('Cannot close tickets', $e);
		}
	}
}
