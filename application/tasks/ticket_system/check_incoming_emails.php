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
 * Task creates new tickets from incoming emails
 * 
 * @author Jakub Juracka
 * @package Task
 */
class TicketSystem_CheckIncomingEmails_Task extends KO7_Minion_Task
{
    protected function _execute(array $params)
	{
	    if(!Settings::get('imap_enabled'))
			return $this->_warning('IMAP is not enabled');
			
		if(!Settings::get('imap_autocreate_ticket'))
			return $this->_warning('IMAP autocreate ticket is not enabled');
		
        if(!Settings::get('ticket_system_enabled'))
			return $this->_warning('Ticket system is not enabled');
        
       	$contact_model = new Contact_Model();
       	$eq_id = NULL;
        
       	try
       	{
      		$contact_model->transaction_start();
        
      		$imap = new imap();
        
      		$imap->open();
        
      		$overview = $imap->fetch_overview();
        
      		$bl = Settings::get('imap_ticket_blacklist');
        
      		$blacklist = $bl ? explode(';', $bl) : [];
        
      		foreach($overview as $t)
      		{
     			$eq_id = NULL;
     			$date = $t->udate;
        
     			if((Settings::get('imap_ticket_from_time') && $date < Settings::get('imap_ticket_from_time')) ||  
        				(Settings::get('imap_ticket_only_unseen') && $t->seen))
     			{
        				continue;
     			}
        
     			// Check if exists
     			$exists = ORM::factory('email_queue')->where(array
        				(
       					'message_id' => $t->message_id
        				))->find();
        
     			if($exists && $exists->id)
     			{
        				continue;
     			}
        
     			$key = $imap->get_msg_index_by_uid($t->uid);
        
     			$email = $imap->get_message($key);
        
     			if(in_array($email->sender_email, $blacklist))
     			{
        				continue;
     			}
        
     			$email_text = $email->get_email_content();
        
     			// Is it VOIP message?
     			if(Settings::get('imap_ticket_voip_enabled') && 
        				Settings::get('imap_ticket_voip_address') == $email->sender_email)
     			{
        				$contact_model = new Contact_Model();
        
        				//Get phone number from subject
        				preg_match('/[\s+\+]\d+\s+/', $email->subject, $matches);
        
        				$phone = $msg_phone = NULL;
        
        				if(!count($matches))
        				{
       					continue; // No phone number found
        				}
        				else
        				{
       					$phone = $msg_phone = text::trim($matches[0]);
        				}
        
        				// try iterably find
        				$limit = (strlen($phone)-7);
        				for($i = 1; $i <= $limit; $i++)
        				{
       					$record_id = $contact_model->find_contact_id(Contact_Model::TYPE_PHONE, $phone);
        
       					if($record_id > 0)
       					{
      						break;
       					}
       					else
       					{
      						$phone = substr($phone,1); // Remove one starting character
       					}
        				}
        
        				$record = new Contact_Model($record_id ? $record_id : NULL);
        				$assigned_users = $record->get_assigned_users();
        				
        				if(!count($assigned_users) && Settings::get('imap_ticket_only_known_hosts'))
        				{
       					continue;
        				}
        
        				if(count($assigned_users))
        				{
       					$member = new Member_Model($assigned_users[0]->member_id);
        				}
        				else
        				{
       					$member = new Member_Model(Settings::get('imap_ticket_voip_default_member'));
        				}
        
        				if(!$member->id)
        				{
       					continue;
        				}
        
        				// Add email to queue
        				$email_queue = new Email_queue_Model();
        
        				$email_queue->prev_email_queue_id = null;
        				$email_queue->message_id = $email->message_id;
        				$email_queue->from = $email->sender_email;
        				$email_queue->from_name = $email->sender_name;
        				$email_queue->to = $email->receiver_email;
        				$email_queue->to_name = $email->receiver_name;
        				$email_queue->subject = $email->subject;
        				$email_queue->body = $email_text;
        				$email_queue->body_plain_text = $email->get_email_content(TRUE, TRUE);
        				$email_queue->state = Email_queue_Model::STATE_RECEIVED;
        				$email_queue->access_time = date('Y-m-d H:i:s', strtotime($email->date ?? ""));
        				$email_queue->create_date = date('Y-m-d H:i:s', strtotime($email->date ?? ""));
        
        				$email_queue->save_throwable();
        
        				$eq_id = $email_queue->id;
        
        				// Save attachments
        				$attach = $email->get_attachments();
        
        				if(count($attach))
        				{
       					$path = 'media/files/emails/' . $email_queue->id . '/';
       					// Check folder structure
       					if(!file_exists($path))
       					{
      						mkdir($path, 0777, TRUE);
       					}
        
       					foreach($attach as $p)
       					{
      						if(!$p->filename)
      						{
     							continue;
      						}
        
      						$filepath = $path . $p->filename;
        
      						// If exists, create new random name
      						if(file_exists($filepath))
      						{
     							$filepath = $path . uniqid("attach_") . "." . pathinfo($p->filename, PATHINFO_EXTENSION);
      						}
        
      						$file = fopen($filepath, 'w');
      						fwrite($file, $p->content);
      						fclose($file);
      						
      						// Make DB file record
      						$file_db = new File_Model();
        
      						$file_db->name = $p->filename;
      						$file_db->mime = $p->mime;
      						$file_db->hash = sha1_file($filepath, true);
      						$file_db->size = $p->bytes;
      						$file_db->path = $filepath;
      						$file_db->file_category_id = File_category_Model::T_EMAIL_ATTACHMENT;
      						$file_db->email_queue_id = $email_queue->id;
        
      						$file_db->save_throwable();
       					}
        				}
        
        				// Update message text
        				$email_queue->body = $email_text;
        				$email_queue->save_throwable();
        
        				// save ticket
        				$comment = "<b>" . __("Subject") . "</b>:" . $email->subject . '<br><br>';
        				$comment .= strip_tags(preg_replace("/<([a-z][a-z0-9]*)[^>]*?(\/?)>/si",'<$1$2>', $email_text), '<p><br><br/>');
        
        				$ticket = new Ticket_Model();
        
        				$ticket->state = Ticket_Model::STATE_NEW;
        				$ticket->email_queue_id = $email_queue->id;
        				$ticket->create_date = date('Y-m-d H:i:s', strtotime($email->date ?? ""));
        				$ticket->planned_date_end = NULL;
        				$ticket->planned_date_start = NULL;
        				$ticket->agreed_date = NULL;
        				$ticket->done_date = NULL;
        				$ticket->user_id = 1;
        				$ticket->address_point_id = $member->address_point_id;
        				$ticket->comment =  $comment;
        				$ticket->type = Settings::get('imap_ticket_default_type');
        				$ticket->member_id = $member->id;
        				$ticket->priority = Ticket_Model::PRIORITY_HIGH;
        				$ticket->duration = NULL;
        				$ticket->name = $member->name;
        				$ticket->phone = $msg_phone;
        				$ticket->email = $email->sender_email;
        
        				$ticket->save_throwable();
        
        				continue;
     			} // ELSE process message
        
     			// Reply on message from system?
     			$exists_parent = null;
     			if($email->in_reply_to)
     			{
        				$exists_parent = ORM::factory('email_queue')->where(array
        				(
       					'message_id' => $email->in_reply_to,
       					'create_date !=' => date('Y-m-d H:i:s', strtotime($email->date ?? ""))
        				))->find();
     			}
        
     			// if not exists, check if exists with similar subject
     			if(!$exists_parent || !$exists_parent->id)
     			{
        				$exists_parent = ORM::factory('email_queue')->find_parent_email($email->sender_email, $email->subject, $email->date);
     			}
        
     			$from = $email->sender_email;
        
     			if(!$exists_parent)
     			{
        				// Check, if sender has account
        				$contact_id = $contact_model->find_contact_id(Contact_Model::TYPE_EMAIL, $from);
        				$contact = new Contact_Model($contact_id);
        
        				$users = $contact->get_assigned_users();
        
        				if(!is_countable($users) || !count($users))
        				{
       					continue;
        				}
     			}
        
     			// Add email to queue
     			$email_queue = new Email_queue_Model();
        
     			$email_queue->prev_email_queue_id = $exists_parent && $exists_parent->id ? $exists_parent->id : null;
     			$email_queue->message_id = $email->message_id;
     			$email_queue->from = $email->sender_email;
     			$email_queue->from_name = $email->sender_name;
     			$email_queue->to = $email->receiver_email;
     			$email_queue->to_name = $email->receiver_name;
     			$email_queue->subject = $email->subject;
     			$email_queue->body = $email_text;
     			$email_queue->body_plain_text = $email->get_email_content(TRUE, TRUE);
     			$email_queue->state = Email_queue_Model::STATE_RECEIVED;
     			$email_queue->access_time = date('Y-m-d H:i:s', strtotime($email->date ?? ""));
     			$email_queue->create_date = date('Y-m-d H:i:s', strtotime($email->date ?? ""));
        
     			$email_queue->save_throwable();
        
     			$eq_id = $email_queue->id;
        
     			// Save all inline pictures (text viewed)
     			$pictures = $email->get_parts_by_type(TYPEIMAGE, TRUE);
        
     			if(is_countable($pictures) && count($pictures))
     			{
        				$path = 'media/files/emails/' . $email_queue->id . '/';
        				// Check folder structure
        				if(!file_exists($path))
        				{
       					mkdir($path, 0777, TRUE);
        				}
        
        				foreach($pictures as $p)
        				{
       					$filepath = $path . $p->filename;
        
       					// If exists, create new random name
       					if(file_exists($filepath))
       					{
      						$filepath = $path . uniqid("attach_") . "." . pathinfo($p->filename, PATHINFO_EXTENSION);
       					}
        
       					$file = fopen($filepath, 'w');
       					fwrite($file, $p->content);
       					fclose($file);
       					
       					// Make DB file record
       					$file_db = new File_Model();
        
       					$file_db->name = $p->filename;
       					$file_db->mime = $p->mime;
       					$file_db->hash = sha1_file($filepath, true);
       					$file_db->size = filesize($filepath);
       					$file_db->path = $filepath;
       					$file_db->file_category_id = File_category_Model::T_EMAIL_ATTACHMENT;
        
       					$file_db->save_throwable();
        
       					// Update path in message text if required
       					if($p->id)
       					{
      						$pid = text::trim($p->id, '<>');
      						$email_text = str_replace('src="cid:' . $pid . '"',
     							'src="' . url::base() . $filepath . '"', $email_text);
       					}
        				}
     			}
        
     			// Save attachments
     			$attach = $email->get_attachments();
        
     			if(count($attach))
     			{
        				$path = 'media/files/emails/' . $email_queue->id . '/';
        				// Check folder structure
        				if(!file_exists($path))
        				{
       					mkdir($path, 0777, TRUE);
        				}
        
        				foreach($attach as $p)
        				{
       					if(!$p->filename)
       					{
      						continue;
       					}
        
       					$filepath = $path . $p->filename;
        
       					// If exists, create new random name
       					if(file_exists($filepath))
       					{
      						$filepath = $path . uniqid("attach_") . "." . pathinfo($p->filename, PATHINFO_EXTENSION);
       					}
        
       					$file = fopen($filepath, 'w');
       					fwrite($file, $p->content);
       					fclose($file);
       					
       					// Make DB file record
       					$file_db = new File_Model();
        
       					$file_db->name = $p->filename;
       					$file_db->mime = $p->mime;
       					$file_db->hash = sha1_file($filepath, true);
       					$file_db->size = $p->bytes;
       					$file_db->path = $filepath;
       					$file_db->file_category_id = File_category_Model::T_EMAIL_ATTACHMENT;
       					$file_db->email_queue_id = $email_queue->id;
        
       					$file_db->save_throwable();
        				}
     			}
        
     			// Update message text
     			$email_queue->body = $email_text;
     			$email_queue->save_throwable();
        
     			if(!$exists_parent)
     			{
        				// Assigned ticket to first contact
        				$user = new User_Model($users[0]->id);
        				$member = $user->member;
        
        				// Make new ticket
        				$ticket = new Ticket_Model();
        
        				$comment = "<b>" . __("Subject") . "</b>:" . $email->subject . '<br><br>';
        				$comment .= strip_tags(preg_replace("/<([a-z][a-z0-9]*)[^>]*?(\/?)>/si",'<$1$2>', $email_text ?? ""), '<p><br><br/>');
        
        				$ticket->state = Ticket_Model::STATE_NEW;
        				$ticket->email_queue_id = $email_queue->id;
        				$ticket->create_date = date('Y-m-d H:i:s', strtotime($email->date ?? ""));
        				$ticket->planned_date_end = NULL;
        				$ticket->planned_date_start = NULL;
        				$ticket->agreed_date = NULL;
        				$ticket->done_date = NULL;
        				$ticket->user_id = 1;
        				$ticket->address_point_id = $member->address_point_id;
        				$ticket->comment =  $comment;
        				$ticket->type = Settings::get('imap_ticket_default_type');
        				$ticket->member_id = $member->id;
        				$ticket->priority = Ticket_Model::PRIORITY_HIGH;
        				$ticket->duration = NULL;
        				$ticket->name = $member->name;
        				$ticket->phone = NULL;
        				$ticket->email = $from;
        
        				$ticket->save_throwable();
     			}
      		}
        
      		Settings::set('imap_ticket_from_time', strtotime("now"));
        
      		$contact_model->transaction_commit();
       	}
       	catch(Exception $e)
       	{
      		// Delete attachments if exists
      		$path = "media/files/emails/" . $eq_id;
      		if(file_exists($path) && $eq_id)
      		{
     			// Delete folder content
     			array_map('unlink', glob($path . '/*.*', GLOB_BRACE));
     			// Finally, delete folder
     			rmdir($path);
      		}
        
      		$contact_model->transaction_rollback();
        
            $this->_error('Cannot save ticket from incoming e-mail', $e);
       	}
	}
}
