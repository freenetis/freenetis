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
 * Controller performs logic of queue of SMS
 *
 * @see Scheduler_Controller
 * @see Notification_Controller
 * @package Controller
 */
class Sms_messages_Controller extends Controller
{
	/**
	 * Constructor, only test if email is enabled
	 *
	 * @author Michal Kliment
	 */
	public function __construct()
	{
		parent::__construct();

		if (!Settings::get('sms_enabled'))
			Controller::error (ACCESS);
	}

	/**
	 * Index redirects to show all
	 */
	public function index()
	{
		$this->redirect('show_all');
	}

	/**
	 * This function show all messages in database
	 *
	 * @author Roman Sevcik
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param mixed $page_word
	 * @param string $page
	 */
	public function show_all(
			$limit_results = 50, $order_by = 'send_date',
			$order_by_direction = 'desc', $page_word = null, $page = 1)
	{
		// access
		if (!$this->acl_check_view('Sms_messages_Controller', 'sms_message'))
		{
			Controller::error(ACCESS);
		}

	    // get new selector
	    if (is_numeric($this->input->post('record_per_page')))
		{
			$limit_results = (int) $this->input->post('record_per_page');
		}

	    // parameters control
	    $allowed_order_type = array
		(
			'id', 'user_id', 'sender_id', 'receiver_id', 'send_date', 'text', 'type',
			'state', 'parts'
		);

	    if (!in_array(strtolower($order_by), $allowed_order_type))
	    {
			$order_by = 'id';
		}

	    if (strtolower($order_by_direction) != 'asc')
	    {
			$order_by_direction = 'desc';
		}

		$filter_form = self::create_filter_form();

		$filter_sql = $filter_form->as_sql();

	    $sms_message_model = new Sms_message_Model();

	    $total_sms_messages = $sms_message_model->count_all_messages(
			$filter_sql
		);
		
		$total_sum_sms_messages_parts = $sms_message_model->sum_all_parts(
			$filter_sql
		);

	    if (($sql_offset = ($page - 1) * $limit_results) > $total_sms_messages)
	    {
			$sql_offset = 0;
		}

	    $all_sms_message = $sms_message_model->get_all_sms_messages(
				$sql_offset, $limit_results,
				$order_by, $order_by_direction,
				$filter_sql
		);

		$query_string = server::query_string();

	    $grid = new Grid('sms_messages', '', array
		(
			'use_paginator'				=> true,
			'use_selector'				=> true,
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min'				=> 50,
			'selector_max_multiplier'   => 10,
			'base_url'					=> Config::get('lang').'/sms_messages/show_all/'
										. $limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> $total_sms_messages,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form,
			'labels'					=> array
			(
				__('Total sum of parts') . ': ' . $total_sum_sms_messages_parts
			)
	    ));

	    if ($this->acl_check_new('Sms_messages_Controller', 'sms_message'))
		{
			$grid->add_new_button(
				'sms_messages/write',
				__('Write new SMS message'),
				array
				(
					'class' => 'popup_link',
					'title' => __('Write new SMS message')
				)
			);
		}

		if ($this->acl_check_new('Sms_messages_Controller', 'sms_message') &&
			$query_string != ''
		)
		{
			$grid->add_new_button(
				'sms_messages/send/' . $query_string,
				__('Send selected SMS messages')
			);
		}

	    $grid->order_field('id')
				->label('ID');
				
		$grid->order_link_field('user_id')
			->link('users/show', 'user_name')
			->label('Author');

		$grid->order_callback_field('sender_id')
				->label('Sender')
				->callback('callback::sms_sender_field');

		$grid->order_callback_field('receiver_id')
				->label('Receiver')
				->callback('callback::sms_receiver_field');

	    $grid->order_callback_field('send_date')
				->callback('callback::datetime');
            
	    $grid->order_callback_field('delivered_date')
                                ->label("delivery date")
				->callback('callback::datetime');

	    $grid->order_callback_field('text')
				->callback('callback::limited_text');
				
		$grid->order_field('parts')
			->label('Count of parts')
			->class('center');

	    $grid->order_callback_field('type')
				->callback('callback::sms_type')
				->class('center');

	    $grid->order_callback_field('state')
				->callback('callback::sms_state');


		$actions = $grid->grouped_action_field();

		$actions->add_action()
				->icon_action('show')
				->url('sms_messages/show');

		$actions->add_conditional_action()
				->condition('is_type_sent')
				->icon_action('mail_send')
				->url('sms_messages/send')
				->label('Send');

		$actions->add_conditional_action()
				->condition('is_type_received_and_state_is_unread')
				->icon_action('activate')
				->url('sms_messages/read')
				->label('Mark as read');

		$actions->add_conditional_action()
				->condition('is_type_received_and_state_is_read')
				->icon_action('new')
				->url('sms_messages/unread')
				->label('Mark as unread');

	    $grid->datasource($all_sms_message);

		$title = __('List of all SMS messages');

	    $view = new View('main');
	    $view->title = $title;
	    $view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->breadcrumbs = __('SMS messages');
	    $view->render(TRUE);
	}

	/**
	 * This function show message in database
	 *
	 * @author Roman Sevcik, Michal Kliment
	 * @param integer $sms_id
	 */
	public function show($sms_id = null)
	{
		// bad parameter
		if (!$sms_id)
			Controller::warning (PARAMETER);

		// access control
		if (!$this->acl_check_view('Sms_messages_Controller', 'sms_message'))
			Controller::error(ACCESS);

	    $sms_message = new Sms_message_Model($sms_id);

		// record doesn't exist
	    if (!$sms_message->id)
			Controller::error(RECORD);

		$links = array();

		// received
	    if ($sms_message->type == Sms_message_Model::RECEIVED)
		{
			if ($sms_message->state == Sms_Message_Model::RECEIVED_UNREAD)
			{
				$links[] = html::anchor(
					'sms_messages/read/'.$sms_message->id,
					__('Mark as read')
				);
			}
			else
			{
				$links[] = html::anchor(
					'sms_messages/unread/'.$sms_message->id,
					__('Mark as unread')
				);
			}

			if ($sms_message->sms_message_id)
			{
				$links[] = html::anchor(
					'sms_messages/show/' . $sms_message->sms_message_id,
					__('Show answer for this message')
				);
			}
			else
			{
				$links[] = html::anchor(
					'sms_messages/write/' . $sms_message->sender_number . '/' . $sms_message->id,
					__('Answer to this message')
				);
			}
		}
		// send
		else if ($sms_message->type == Sms_message_Model::SENT)
		{
			$links[] = html::anchor(
				'sms_messages/send/'.$sms_message->id,
				__('Send')
			);

			if ($sms_message->sms_message_id)
			{
				$links[] = html::anchor(
					'sms_messages/show/' . $sms_message->sms_message_id,
					__('Show parent for this message')
				);
			}
		}

		$breadcrumbs = breadcrumbs::add()
				->link('sms_messages/show_all', 'SMS messages')
				->disable_translation()
				->text($sms_message);

	    $view = new View('main');
	    $view->title = __('Show SMS message');
	    $view->content = new View('sms_message/show');
		$view->breadcrumbs = $breadcrumbs->html();
	    $view->content->headline = __('SMS message');
	    $view->content->sms_message = $sms_message;
	    $view->content->user = $sms_message->user;
		$view->content->links = $links;
	    $view->render(true);
	}

	/**
	 * This function set message as read
	 *
	 * @author Michal Kliment
	 * @param integer $sms_message_id
	 */
	public function read($sms_message_id = null)
	{
		// bad parameter
		if (!$sms_message_id)
			Controller::warning (PARAMETER);

		// access control
		if (!$this->acl_check_view('Sms_messages_Controller', 'sms_message'))
			Controller::error(ACCESS);

	    $sms_message = new Sms_message_Model($sms_message_id);

		// record doesn't exist
	    if (!$sms_message->id ||
			$sms_message->type != Sms_message_Model::RECEIVED ||
			$sms_message->state != Sms_message_Model::RECEIVED_UNREAD)
		{
			Controller::error(RECORD);
		}

		try
		{
			$sms_message->transaction_start();

			$sms_message->state = Sms_message_Model::RECEIVED_READ;
			$sms_message->save_throwable();

			$sms_message->transaction_commit();

			status::success('SMS message has been successfully marked as read.');
		}
		catch (Exception $e)
		{
			$sms_message->transaction_rollback();
			status::error('Error - Cannot mark SMS message as read.');
		}

		$this->redirect('show', $sms_message->id);
	}

	/**
	 * This function set message as unread
	 *
	 * @author Michal Kliment
	 * @param integer $sms_message_id
	 */
	public function unread($sms_message_id = null)
	{
		// bad parameter
		if (!$sms_message_id)
			Controller::warning (PARAMETER);

		// access control
		if (!$this->acl_check_view('Sms_messages_Controller', 'sms_message'))
			Controller::error(ACCESS);

	    $sms_message = new Sms_message_Model($sms_message_id);

		// record doesn't exist
	    if (!$sms_message->id ||
			$sms_message->type != Sms_message_Model::RECEIVED ||
			$sms_message->state != Sms_message_Model::RECEIVED_READ)
		{
			Controller::error(RECORD);
		}

		try
		{
			$sms_message->transaction_start();

			$sms_message->state = Sms_message_Model::RECEIVED_UNREAD;
			$sms_message->save_throwable();

			$sms_message->transaction_commit();

			status::success('SMS message has been successfully marked as unread.');
		}
		catch (Exception $e)
		{
			$sms_message->transaction_rollback();
			status::error('Error - Cannot mark SMS message as unread.');
		}

		$this->redirect('show', $sms_message->id);
	}

	/**
	 * Function save message for send to database.
	 *
	 * @author Roman Sevcik, Michal Kliment
	 * @param string $phone
	 * @param integer $sms_id
	 *
	 */
	public function write($phone = null, $sms_id = null)
	{
		// access
		if (!$this->acl_check_new('Sms_messages_Controller', 'sms_message'))
		{
			Controller::error(ACCESS);
		}

		if (!is_numeric($phone))
		{
			$cid = Settings::get('default_country');
			$phone = ORM::factory('country', $cid)->country_code;
		}

		if (!is_numeric($sms_id))
		{
			$sms_id = null;
		}

		if ($sms_id != null)
		{
			$sms = new Sms_message_Model($sms_id);

			if (!$sms || !$sms->id)
			{
				Controller::error(RECORD);
			}
		}

		$form = new Forge();

		$form->group('About SMS');

		$drivers = array
		(
			NULL => '----- ' . __('Select driver') . ' -----'
		) + Sms::get_active_drivers();

		$form->dropdown('sms_driver')
				->label(__('Driver') . ':')
				->rules('required')
				->options($drivers)
				->selected($this->settings->get('sms_driver'));

		$form->group('Recipient information');

		$form->input('receiver_number')
				->label(__('Number of the recipient') . ':')
				->rules('length[9,13]|required|valid_phone')
				->callback(array($this, 'valid_phone_number'))
				->value($phone);

		$form->dateselect('stamp')
				->label(__('Date') . ':');

		$form->textarea('sms_text')
				->label('Text')
				->rules('length[1,760]|required')
				->style('width: 530px; height: 150px');

		$form->input('counter')
				->style('width:530px;')
				->label('<span></span>');	//use empty span element to prevent adding ":" after empty label

		$form->hidden('s_id')
				->value($sms_id);

		$form->submit('Send');

		if ($form->validate())
		{
			$form_data = $form->as_array();

			$sms_message = new Sms_message_Model();

			try
			{
				$sms_message->transaction_start();

				$receiver_number = $form_data['receiver_number'];

				$receiver = ORM::factory('user')
					->get_user_by_phone_number($receiver_number);

				if ($receiver)
				{
					$sms_message->receiver_id = $receiver->id;
				}

				$sms_message->user_id = $this->session->get('user_id');
				$sms_message->sms_message_id = $form_data['s_id'];
				$sms_message->stamp = date('Y-m-d H:i:s', time());
				$sms_message->send_date = date('Y-m-d H:i:s', $form_data['stamp']);
				$sms_message->text = $form_data['sms_text'];
				$sms_message->receiver_number = $receiver_number;
				$sms_message->driver = $form_data['sms_driver'];
				$sms_message->type = Sms_message_Model::SENT;
				$sms_message->state = Sms_message_Model::SENT_UNSENT;
				$sms_message->save_throwable();

				$sms_message->transaction_commit();
				status::success('SMS message has been successfully added to send.');

				$this->redirect('sms_messages/show/' . $sms_message->id);
			}
			catch (Exception $e)
			{
				$sms_message->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cant add new SMS message to send.', $e);

				$this->redirect('sms_messages/show_all');
			}
		}
		else
		{
			$breadcrumbs = breadcrumbs::add()
					->link('sms_messages/show_all', 'SMS messages')
					->text('Write new message');

			$headline = __('Write new message');
			$view = new View('main');
			$view->title = $headline;
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = $headline;
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Send SMS message
	 *
	 * @author Michal Kliment
	 * @param integer $sms_message_id
	 */
	public function send($sms_message_id = NULL)
	{
		$sms_message_model = new Sms_message_Model();

		$sms_messages = array();

		if ($sms_message_id)
		{
			// bad parameter
			if (!is_numeric($sms_message_id))
				Controller::warning (PARAMETER);

			$sms_message = new Sms_message_Model($sms_message_id);

			// SMS message exist
			if ($sms_message->id &&
				$sms_message->type == Sms_message_Model::SENT
			)
			{
				$sms_messages[] = $sms_message;
			}
		}
		else
		{
			$filter_form = new Filter_form();
			$filter_form->autoload();

			$filter_sql = $filter_form->as_sql();

			if ($filter_sql != '')
			{
				$messages = $sms_message_model->get_all_sms_messages(
					NULL, NULL, NULL, NULL, $filter_sql
				);

				foreach ($messages as $message)
				{
					if ($message->type == Sms_message_Model::SENT)
					{
						$sms_messages[] = new Sms_message_Model($message->id);
					}
				}
			}
		}

		// records don't exist
		if (!count($sms_messages))
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_new('Sms_messages_Controller', 'sms_message'))
			Controller::error (ACCESS);

		try
		{
			$sms_message_model->transaction_start();

			foreach ($sms_messages as $sms_message)
			{
				$sms_message->state = Sms_message_Model::SENT_UNSENT;

				$sms_message->save_throwable();
			}

			$sms_message_model->transaction_commit();
		}
		catch (Exception $e)
		{
			status::error('Error - Cannot sent SMS messages.');

			$sms_message_model->transaction_rollback();
		}

		if ($sms_message_id)
			$this->redirect('sms_messages/show/' . $sms_message_id);
		else
			$this->redirect('sms_messages/show_all');
	}

	/**
	 * Creates filter form for SMS messages
	 *
	 * @author Michal Kliment
	 * @return \Filter_form
	 */
	public static function create_filter_form()
	{
		// filter form
		$filter_form = new Filter_form();

		$filter_form->add('type')
				->type('select')
				->values(Sms_message_Model::get_types());

		$filter_form->add('state')
				->label('State')
				->type('select')
				->values(Sms_message_Model::get_states());

		$filter_form->add('send_date')
				->type('datetime');

		$filter_form->add('sender_number')
				->label('Telephone number of sender')
				->callback('json/user_phone');

		$filter_form->add('sender_name')
				->label('Name of sender')
				->callback('json/user_fullname');

		$filter_form->add('receiver_number')
				->label('Telephone number of receiver')
				->callback('json/user_phone');

		$filter_form->add('receiver_name')
				->label('Name of receiver')
				->callback('json/user_fullname');

		$filter_form->add('text');

		$filter_form->add('parts')
				->type('number')
				->label('Count of parts');

		$filter_form->add('billed')
				->type('number');

		$filter_form->add('user_id')
			->type('select')
			->values(ORM::factory('sms_message')->select_list_authors())
			->label('Author');

		return $filter_form;
	}


	/**
	 * Checks validity of phone number and check if it is enabled operator
	 * for sending SMS.
	 *
	 * @param object $input phone number
	 */
	public static function valid_phone_number($input = NULL)
	{
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$number = trim($input->value);

		if (!Phone_operator_Model::is_sms_enabled_for($number))
		{
			$input->add_error('required', __(
					'Phone operator of number is not enabled for sending SMS.'
			));
		}
	}
}
