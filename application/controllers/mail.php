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
 * Controller for mail messages.
 * Mail messages are inner system for communication between users and system.
 * 
 * 
 * @author	Michal Kliment
 * @package Controller
 */
class Mail_Controller extends Mail_messages_Controller
{
	/**
	 * Mail sections, for rendering menu
	 *
	 * @var array[string]
	 */
	protected $sections = array
	(
		'mail/inbox'			=> 'Mail inbox',
		'mail/sent'				=> 'Mail sent',
		'mail/write_message'	=> 'Write new message'
	);

	private function breadcrumbs($current = NULL)
	{
		$breadcrumbs = breadcrumbs::add()->link('mail/inbox', 'Mail');

		if ($current)
		{
			$breadcrumbs->text($current);
		}

		return $breadcrumbs;
	}

	/**
	 * index redirects to inbox
	 */
	public function index()
	{
		url::redirect('mail/inbox');
	}

	/**
	 * Function to get all inbox messages of user
	 * 
	 * @author Michal Kliment
	 * @param number $limit_results
	 * @param string $page_word
	 * @param number $page
	 */
	public function inbox($limit_results = 10, $page_word = null, $page = 1)
	{	
		$limit_results = max(1, (int) $limit_results);
		$page = max(1, (int) $page);

		$mail_message_model = new Mail_message_Model();
		
		$total_messages = $mail_message_model->count_all_inbox_messages_by_user_id(
				$this->user_id
		);

		if (is_numeric($this->input->post('record_per_page')))
		{
			$limit_results = (int) $this->input->post('record_per_page');
		}

		if (($sql_offset = ($page - 1) * $limit_results) > $total_messages)
		{
			$sql_offset = 0;
		}

		// finds all user's inbox messages
		// materialized to a plain array (instead of the raw Mysqli_Result) so
		// the subject expansion below actually reaches $grid->datasource() -
		// Grid re-fetches straight from the mysqli buffer otherwise, which
		// would silently discard any mutation made on this result's objects
		$messages = $mail_message_model->get_all_inbox_messages_by_user_id(
				$this->user_id, $sql_offset, (int) $limit_results
		)->as_array();

		// finds ids of all messages - for javascript mark-all function
		$arr_ids = array();

		foreach ($messages as $message)
		{
			// expands formated system message subjects (e.g.
			// "#####request_delete_subject") into their translated text
			if (mail_message::is_formated($message->subject))
			{
				$message->subject = mail_message::printf($message->subject);
			}

			$arr_ids[] = $message->id;
		}
		
		// mail redirection
		if (Settings::get('email_enabled') && $this->acl_check_edit(
				'Users_Controller', 'additional_contacts', $this->member_id
			))
		{
				$uc_model = new Users_contacts_Model();
				$email_redirections = $uc_model->get_redirected_email_boxes_of($this->user_id);
				$contacts_url = url_lang::site('/contacts/show_by_user/' . $this->user_id);
				$contacts_link = '<a href="' . html::specialchars($contacts_url, FALSE) . '">'
						. __('here') . '</a>';

			if (count($email_redirections))
			{
				$emails = '';
				foreach ($email_redirections as $e)
				{
					$emails .= $e->value . ', ';
				}

				status::minfo('Your inner mail is redirected to your following e-mail '
						. 'addresses %s you can disable this %s.', TRUE,
						array(substr($emails, 0, -2), $contacts_link));
			}
			else
			{
				status::minfo('You can redirect your inner mail to your e-mail box '
						. 'by editing your e-mail %s.', TRUE, array($contacts_link));
			}
		}

		// create grid
		$grid = new Grid('mail/inbox', '', array
		(
			'use_paginator'				=> true,
			'use_selector'				=> true,
			'total_items'				=>  $total_messages,
			'current'					=> $limit_results,
			'base_url'					=> Config::get('lang') . '/mail/inbox/'
										. $limit_results,
			'uri_segment'				=> 'page',
			'items_per_page' 			=> $limit_results,
			'style'						=> 'classic',
			'limit_results'				=> $limit_results,
		));
		
		$grid->add_new_button(
			'mail/mark_inbox_read', 'Mark all messages as read',
			html::with_frontend_class(array(), 'async_link')
		);

		$grid->selectable();
		$grid->add_bulk_action(
			'mail/bulk_delete_messages/inbox', 'Delete selected messages',
			array('class' => 'delete_link')
		);
		$grid->add_bulk_action(
			'mail/bulk_mark_messages/read', 'Mark selected messages as read'
		);
		$grid->add_bulk_action(
			'mail/bulk_mark_messages/unread', 'Mark selected messages as unread'
		);

		$grid->form_field('delete')
				->order(false)
				->type('checkbox');
		
		$grid->callback_field('from_id')
				->label(__('From'))
				->class('grid_mail_from')
				->order(false)
				->callback('mail_from_field');

		$grid->callback_field('subject')
				->label(__('Subject'))
				->class('grid_mail_subject')
				->order(false)
				->callback('mail_subject_field');

		$grid->callback_field('time')
				->label(__('Time'))
				->class('grid_mail_time')
				->order(false)
				->callback('mail_time_field');

		$actions = $grid->grouped_action_field();
		$actions->add_action()
				->icon_action('show')
				->url('mail/show_message');
		$actions->add_action()
				->icon_action('delete')
				->url('mail/delete_message')
				->class('delete_link');

		// adds extra buttons for messages administration
		$grid->form_extra_buttons = array
		(
			form::checkbox(
					'mark_all','on', False,
					'onclick="mark_all_checkboxs(\'delete\', new Array(\''.
					implode('\',\'',$arr_ids).'\'))"'
			).form::label(
					'mark_all', __('Mark all'),
					'class="mark_all_label"'
			),
			form::dropdown('operation', array
			(
				'delete'	=> __('Delete selected messages'),
			    'read'		=> __('Mark selected messages as read'),
			    'unread'	=> __('Mark selected messages as unread')
			))
		);
		
		$grid->form_submit_value = __('Perform');
		$grid->datasource($messages);

		// form is post
		if ($_POST && count($_POST) && isset($_POST['operation']))
		{
			$operation = $_POST['operation'];
			$user_id = $this->session->get('user_id');
			$mail_message_model = new Mail_message_Model();
			// for each checked messages
			if (isset($_POST['delete']) && is_array($_POST['delete']))
			{
				foreach ($_POST['delete'] as $message_id => $true)
				{
					$message = $mail_message_model->where('id', $message_id)->find();

					// message doesn't exist
					if (!$message->id)
						continue;

					// deletes message
					if ($operation == 'delete')
					{
						// check if message is really from user inbox
						if ($message->to_id == $user_id)
						{
							if ($message->from_deleted || $message->from_id == $user_id)
								$message->delete();
							else
							{
								$message->to_deleted = 1;
								$message->readed = 1;
								$message->save();
							}
						}
					}
					// marks as read
					else if ($operation == 'read')
					{
						$message->readed = 1;
						$message->save();
					}
					// marks as unread
					else if ($operation == 'unread')
					{
						$message->readed = 0;
						$message->save();
					}
				}
			}
			$this->redirect_json_aware(url::base(TRUE).url::current(TRUE));
		}

			$view = new View('main');
			$view->title = __('Mail inbox');
			$view->breadcrumbs = $this->breadcrumbs('Mail inbox');
			$view->content = new View('mail/main');
		$view->content->title = __('Mail inbox');
		$view->content->content = $grid;
		$view->content->grid = $grid;
		$view->render(TRUE);
	}

	/**
	 * Function to get all inbox messages of user
	 * 
	 * @author Michal Kliment
	 * @param number $limit_results
	 * @param string $page_word
	 * @param number $page
	 */
	public function sent($limit_results = 10, $page_word = null, $page = 1)
	{
		$limit_results = max(1, (int) $limit_results);
		$page = max(1, (int) $page);

		$mail_message_model = new Mail_message_Model();
		
		$total_messages = $mail_message_model->count_all_sent_messages_by_user_id(
				$this->session->get('user_id')
		);

		if (is_numeric($this->input->post('record_per_page')))
		{
			$limit_results = (int) $this->input->post('record_per_page');
		}

		if (($sql_offset = ($page - 1) * $limit_results) > $total_messages)
		{
			$sql_offset = 0;
		}

		// finds all user's sent messages
		// materialized to a plain array, see inbox() for why
		$messages = $mail_message_model->get_all_sent_messages_by_user_id(
				$this->session->get('user_id'), $sql_offset, (int) $limit_results
		)->as_array();

		// finds ids of all messages - for javascript mark-all function
		$arr_ids = array();

		foreach ($messages as $message)
		{
			// expands formated system message subjects, see inbox()
			if (mail_message::is_formated($message->subject))
			{
				$message->subject = mail_message::printf($message->subject);
			}

			$arr_ids[] = $message->id;
		}

		// create grid
		$grid = new Grid('mail/sent', '', array
		(
			'use_paginator'				=> true,
			'use_selector'				=> true,
			'total_items'				=> $total_messages,
			'current'					=> $limit_results,
			'base_url'					=> Config::get('lang').'/mail/sent/'
										. $limit_results,
			'uri_segment'				=> 'page',
			'items_per_page' 			=> $limit_results,
			'style'						=> 'classic',
			'limit_results'				=> $limit_results,
		));

		$grid->selectable();
		$grid->add_bulk_action(
			'mail/bulk_delete_messages/sent', 'Delete selected messages',
			array('class' => 'delete_link')
		);

		$grid->form_field('delete')
				->order(false)
				->type('checkbox');

		$grid->callback_field('to_id')
				->label(__('To'))
				->class('grid_mail_to')
				->order(false)
				->callback('mail_to_field');

		$grid->callback_field('subject')
				->class('grid_mail_subject')
				->order(false)
				->callback('mail_subject_field');

		$grid->callback_field('time')
				->class('grid_mail_time')
				->order(false)
				->callback('mail_time_field');

		$actions = $grid->grouped_action_field();
		$actions->add_action()
				->icon_action('show')
				->url('mail/show_message');
		$actions->add_action()
				->icon_action('delete')
				->url('mail/delete_message')
				->class('delete_link');

		// adds extra buttons for messages administration
		$grid->form_extra_buttons = array(
			form::checkbox(
					'mark_all','on', False,
					'onclick="mark_all_checkboxs(\'delete\', new Array(\''.
					implode('\',\'',$arr_ids).'\'))"'
			) . form::label(
					'mark_all', __('Mark all'),
					'class="mark_all_label"'
			),
			form::dropdown('operation', array
			(
			    'delete' => __('Delete selected messages')
			))
		);

		$grid->form_submit_value = __('Submit');
		$grid->datasource($messages);

		// form is post
		if ($_POST && count($_POST) && isset($_POST['operation']))
		{
			$operation = $_POST['operation'];
			$user_id = $this->session->get('user_id');
			$mail_message_model = new Mail_message_Model();
			// for each checked messages
			if (isset($_POST['delete']) && is_array($_POST['delete']))
			{
				foreach ($_POST['delete'] as $message_id => $true)
				{
					$message = $mail_message_model->where('id', $message_id)->find();

					// message doesn't exist
					if (!$message->id)
						continue;

					// deletes message
					if ($operation == 'delete')
					{
						// check if message is really from user inbox
						if ($message->from_id == $user_id)
						{
							if ($message->to_deleted || $message->to_id == $user_id)
								$message->delete();
							else
							{
								$message->from_deleted = 1;
								$message->save();
							}
						}
					}
				}
			}
			$this->redirect_json_aware(url::base(TRUE).url::current(TRUE));
		}

			$view = new View('main');
			$view->title = __('Mail sent');
			$view->breadcrumbs = $this->breadcrumbs('Mail sent');
			$view->content = new View('mail/main');
		$view->content->title = __('Mail sent');
		$view->content->content = $grid;
		$view->content->grid = $grid;
		$view->render(TRUE);
	}

	/**
	 * Function to get message
	 * 
	 * @author Michal Kliment
	 * @param number $message_id
	 */
	public function show_message($message_id = NULL)
	{
		// bad parameter
		if (!$message_id || !is_numeric($message_id))
			Controller::warning(PARAMETER);

		$message = new Mail_message_Model($message_id);

		// message doen't exist
		if (!$message->id)
			Controller::error(RECORD);

		$user_id = $this->session->get('user_id');

		// access control
		if ($message->from_id != $user_id && $message->to_id != $user_id)
			Controller::error(ACCESS);

		$from_user = NULL;
		$to_user = NULL;
		$current = NULL;

		// message is not from user
		if ($message->from_id != $user_id)
			$from_user = new User_Model($message->from_id);
		else
		// message is un user's sent messages
			$current = 'mail/sent';

		// message is not to user
		if ($message->to_id != $user_id)
			$to_user = new User_Model($message->to_id);
		// message is un user's inbox messages
		else
		{
			$current = 'mail/inbox';
			// marks message as read
			$message->readed = 1;
			$message->save();
		}

		// expands formated system message subject/body (e.g.
		// "#####request_delete_subject") into their translated text - done
		// in-memory only (after the readed save() above) so it's never
		// persisted back over the original templated value
		if (mail_message::is_formated($message->subject))
		{
			$message->subject = mail_message::printf($message->subject);
		}
		if (mail_message::is_formated($message->body))
		{
			$message->body = mail_message::printf($message->body);
		}

		// links for the new frontend - the legacy view (mail/show.php) builds
		// its own Reply/Delete anchors inline, this is a flat, JSON-only copy
		$links = array();

		if ($from_user && $from_user->id != User_Model::ASSOCIATION)
		{
			$links[] = html::anchor(
				'mail/write_message/0/' . $message->id, __('Reply'),
				array('class' => 'button_link')
			);
		}

		$links[] = html::anchor(
			'mail/delete_message/' . $message->id, __('Delete'),
			array('class' => 'button_link delete_link')
		);

			$view = new View('main');
			$view->title = __('Show mail message');
			$view->breadcrumbs = $this->breadcrumbs('Show mail message');
			$view->content = new View('mail/main');
		$view->content->current = $current;
		$view->content->title = __('Show mail message');
		$view->content->links = $links;
		$view->content->message = $message;
		$view->content->from_user = $from_user;
		$view->content->to_user = $to_user;
		$view->content->content = new View('mail/show');
		$view->content->content->message = $message;
		$view->content->content->from_user = $from_user;
		$view->content->content->to_user = $to_user;
		$view->render(TRUE);
	}

	/**
	 * Function to write message
	 * 
	 * @author Michal Kliment
	 * @param number $to_id
	 * @param number $origin_id
	 */
	public function write_message($to_id = NULL, $origin_id = NULL)
	{
		$to_value = '';
		$subject_value = '';
		$body_value = '';

		// this is reply
		if ($origin_id)
		{
			// bad parameter
			if (!is_numeric($origin_id))
				Controller::warning(PARAMETER);

			$origin = new Mail_message_Model($origin_id);

			// message doesn't exist
			if (!$origin->id || $origin->from_id == User_Model::ASSOCIATION)
					Controller::error(RECORD);

			// message is not from user
			if ($origin->from_id != $this->session->get('user_id'))
			{
			    $prev_user = $to_user = new User_Model($origin->from_id);
			}
			else
			{ // user will reply to recipient, not to himself :-)
			    $to_user = new User_Model($origin->to_id);
				$prev_user = new User_Model($origin->from_id);
			}

			// record doesn't exist
			if (!$to_user->id)
				Controller::error(RECORD);

			$to_value = $to_user->login;
			$subject_value = 'Re: '.$origin->subject;
			$body_value = '<p></p><p>'.$prev_user->name.' '.$prev_user->surname.' '
					. __('wrote on').' '.date::pretty($origin->time).', '
					. __('at').' '.date::pretty_time($origin->time)
					. ':</p> <i>'.$origin->body.'</i>';
		}
		// this is message to user
		else if ($to_id)
		{
			// bad parameter
			if (!is_numeric($to_id))
				Controller::warning(PARAMETER);

			$to_user = new User_Model($to_id);

			// record doesn't exist
			if (!$to_user->id)
				Controller::error(RECORD);

			$to_value = $to_user->login;
		}

		$form = new Forge(url::base(TRUE).url::current(TRUE));

		$form->input('to')
				->class('mail_to_field autocomplete')
				->rules('required')
				->value($to_value)
				->callback(array($this, 'valid_to_field'))
				->help(help::hint('mail_to_field'));
		
		$form->input('subject')
				->class('mail_subject_field')
				->rules('required|length[1,150]')
				->value($subject_value);
		
		$form->html_textarea('body')
				->label(__('Text').':')
				->rules('required')
				->value($body_value);

		$form->submit('Send');

		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array(FALSE);

			$recipients = explode(',', text::trim(text::trim($form_data['to']), ','));
			
			$user_model = new User_Model();

			try
			{
				$user_model->transaction_start();
				
				// sends message fo each recipients
				foreach ($recipients as $recipient)
				{
					$user = $user_model->where('login',text::trim($recipient))->find();
					
					Mail_message_Model::create(
							$this->user_id, $user->id,
							htmlspecialchars($form_data['subject']),
							html::purify($form_data['body'])
					);
				}
				
				$user_model->transaction_commit();
				status::success('Message has been successfully sent.');
				$this->redirect_json_aware('mail/sent');
			}
			catch (Exception $e)
			{
				$user_model->transaction_rollback();
				status::error('Message has not been sent.', $e);
				Log::add_exception($e);
			}
		}

		// recipient list for the new frontend's "to" picker - same data/query
		// as the legacy jQuery UI autocomplete (js.php::_js_mail_write_message())
		$users_list = array();

		if ($this->acl_check_view('Users_Controller', 'users'))
		{
			$user_list = (new User_Model())->select_list(
					'login',
					"CONCAT(surname, ' ', COALESCE(name,''), ' - ', login)",
					'surname'
			);

			foreach ($user_list as $login => $label)
			{
				$users_list[] = array('login' => $login, 'label' => $label);
			}
		}

			$view = new View('main');
			$view->title = __('Write new message');
			$view->breadcrumbs = $this->breadcrumbs('Write new message');
			$view->content = new View('mail/main');
		$view->content->title = __('Write new message');
		$view->content->content = $form;
		$view->content->form = $form;
		$view->content->users_list = $users_list;
		$view->render(TRUE);
	}

	/**
	 * Function to delete message
	 * 
	 * @author Michal Kliment
	 * @param number $message_id
	 */
	public function delete_message($message_id = NULL)
	{
		// bad parameter
		if (!$message_id)
			Controller::warning(PARAMETER);

		$message = new Mail_message_Model($message_id);

		// record does't exist
		if (!$message->id)
			Controller::error(RECORD);

		$user_id = $this->session->get('user_id');

		// access control
		if ($message->from_id != $user_id && $message->to_id != $user_id)
			Controller::error(ACCESS);

		// captured before the delete below, which may clear the ORM object
		$was_recipient = ($message->to_id == $user_id);

		$this->_delete_message_for_user($message, $user_id);

		status::success('Message has been successfully deleted.');
		$this->redirect_plain_for_legacy($was_recipient ? 'mail/inbox' : 'mail/sent');
	}

	/**
	 * Deletes (or asymmetrically soft-deletes) a single message on behalf of
	 * the given user - shared by delete_message() and bulk_delete_messages().
	 * Caller is responsible for access control (the message must belong to
	 * the given user as sender or recipient).
	 *
	 * @param Mail_message_Model $message
	 * @param number $user_id
	 */
	private function _delete_message_for_user($message, $user_id)
	{
		// user is recipient
		if ($message->to_id == $user_id)
		{
			if ($message->from_deleted || $message->from_id == $user_id)
				$message->delete();
			else
			{
				$message->to_deleted = 1;
				$message->save();
			}
		}
		// user is sender
		else if ($message->from_id == $user_id)
		{
			if ($message->to_deleted || $message->to_id == $user_id)
				$message->delete();
			else
			{
				$message->from_deleted = 1;
				$message->save();
			}
		}
	}

	/**
	 * Function to mark all messages as read
	 */
	public function mark_inbox_read()
	{
		$user_id = $this->session->get('user_id');
		$mail_message_model = new Mail_message_Model();

		$mail_message_model->mark_all_inbox_messages_as_read_by_user_id($user_id);

		status::success('All messages were marked as read.');
		$this->redirect('mail/inbox');
	}

	/**
	 * Deletes all messages selected via the new frontend's bulk-actions bar.
	 *
	 * @param string $context 'inbox' or 'sent', used only to pick the redirect
	 */
	public function bulk_delete_messages($context = 'inbox')
	{
		$ids = (isset($_GET['ids']) && is_array($_GET['ids'])) ? $_GET['ids'] : array();
		$user_id = $this->session->get('user_id');
		$mail_message_model = new Mail_message_Model();

		foreach ($ids as $message_id)
		{
			$message = $mail_message_model->where('id', $message_id)->find();

			// message doesn't exist or doesn't belong to user
			if (!$message->id ||
				($message->from_id != $user_id && $message->to_id != $user_id))
				continue;

			$this->_delete_message_for_user($message, $user_id);
		}

		status::success('Selected messages were successfully deleted.');
		$this->redirect_json_aware($context == 'sent' ? 'mail/sent' : 'mail/inbox');
	}

	/**
	 * Marks all messages selected via the new frontend's bulk-actions bar as
	 * read or unread. Only applicable to inbox messages (readed makes sense
	 * only for the recipient).
	 *
	 * @param string $operation 'read' or 'unread'
	 */
	public function bulk_mark_messages($operation = 'read')
	{
		$ids = (isset($_GET['ids']) && is_array($_GET['ids'])) ? $_GET['ids'] : array();
		$user_id = $this->session->get('user_id');
		$mail_message_model = new Mail_message_Model();

		foreach ($ids as $message_id)
		{
			$message = $mail_message_model->where('id', $message_id)->find();

			// message doesn't exist or user isn't the recipient
			if (!$message->id || $message->to_id != $user_id)
				continue;

			$message->readed = ($operation == 'read') ? 1 : 0;
			$message->save();
		}

		status::success($operation == 'read'
			? 'Selected messages were successfully marked as read.'
			: 'Selected messages were successfully marked as unread.');
		$this->redirect_json_aware('mail/inbox');
	}

}
