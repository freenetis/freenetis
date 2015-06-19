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
			$limit_results = 50, $order_by = 'id',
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
			'id', 'name', 'user_id', 'send_date', 'type', 'sender_id',
			'receiver_id', 'sender_type', 'receiver_type'
		);
		
	    if (!in_array(strtolower($order_by), $allowed_order_type))
	    {
			$order_by = 'user_id';
		}
		
	    if (strtolower($order_by_direction) != 'asc')
	    {
			$order_by_direction = 'desc';
		}
		
		$filter_form = self::create_filter_form();

	    $sms_message_model = new Sms_message_Model();

	    $total_sms_messages = $sms_message_model->count_all_messages(
			$filter_form->as_sql()
		);
		
	    if (($sql_offset = ($page - 1) * $limit_results) > $total_sms_messages)
	    {
			$sql_offset = 0;
		}

	    $all_sms_message = $sms_message_model->get_all_sms_messages(
				$sql_offset, $limit_results,
				$order_by, $order_by_direction,
				$filter_form->as_sql()
		);
		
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
			'filter'					=> $filter_form->html()
	    ));

	    if ($this->acl_check_new('Sms_Controller', 'sms'))
		{
			$grid->add_new_button('sms/send', __('Send SMS message'));
		}
		
		if ($this->acl_check_new('Sms_Controller', 'sms'))
		{
			$grid->add_new_button('sms_messages/receive', __('Receive SMS messages'));
		}
		
	    $grid->order_field('id');
		
		$grid->order_callback_field('sender_id')
				->label('Sender')
				->callback('callback::sms_sender_field');
		
		$grid->order_callback_field('sender_type')
				->callback('callback::member_type_field');
		
		$grid->order_callback_field('receiver_id')
				->label('Receiver')
				->callback('callback::sms_receiver_field');
		
		$grid->order_callback_field('receiver_type')
				->callback('callback::member_type_field');
		
	    $grid->order_callback_field('send_date')
				->callback('callback::datetime');
		
	    $grid->order_callback_field('text')
				->callback('callback::limited_text');
		
	    $grid->order_callback_field('type')
				->callback('callback::sms_type')
				->class('center');
		
	    $grid->callback_field('state')
				->callback('callback::sms_state');
		
		$actions = $grid->grouped_action_field();
		
		$actions->add_action()
				->icon_action('show')
				->url('sms_messages/show');
		
		$actions->add_action()
				->icon_action('mail_send')
				->label('Send again')
				->url('sms_messages/send');
		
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

		// received
	    if ($sms_message->type == Sms_message_Model::RECEIVED)
		{
			$answer_sms = $sms_message->sms_message;
			
			if ($answer_sms->id == null)
			{
				$answer = html::anchor(
						'sms/send/' . $sms_message->sender . '/' . $sms_message->id,
						__('Answer to this message')
				);
			}
			else
			{
				$answer = html::anchor(
						'sms/show/' . $answer_sms->id,
						__('Show answer for this message')
				);
			}
		}
		// send
		else if ($sms_message->type == Sms_message_Model::SENT)
		{
			if ($sms_message->sms_message_id != null)
			{
				$answer = html::anchor(
						'sms/show/' . $sms_message->sms_message_id,
						__('Show parent for this message')
				);
			}
			else
			{
				$answer = ' - ';
			}
		}

		// find phone prefix
		$code = ORM::factory('country')->find_phone_country_code($sms_message->receiver);
	    $number = substr($sms_message->receiver, strlen($code));

		// try to find owner of number
	    $ru = $sms_message->user->get_user_by_phone_number_country_code($number, $code);

		// receiver founded?
	    if ($ru && $ru->id)
		{
			$receiver = html::anchor('users/show/'.$ru->id, $code.$number, array
			(
				'title' => $ru->name . ' ' . $ru->surname
			));
		}
		// display number
	    else
	    {
			$receiver = $sms_message->receiver;
		}
		
		$breadcrumbs = breadcrumbs::add()
				->link('sms_messages/show_all', 'SMS messages')
				->disable_translation()
				->text($sms_message);
		
		$links = array();
		
		if ($sms_message->type == Sms_message_Model::RECEIVED)
		{
			$links[] = html::anchor(
				'sms_messages/read/'.$sms_message->id,
				'Mark as readed'
			);
		}
	    
	    $view = new View('main');
	    $view->title = __('Show SMS message');
	    $view->content = new View('sms_message/show');
		$view->breadcrumbs = $breadcrumbs->html();
	    $view->content->headline = __('SMS message');
	    $view->content->sms_message = $sms_message;
	    $view->content->answer = $answer;
	    $view->content->receiver = $receiver;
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
			
			status::success('SMS message has been successfully marked as readed.');
		}
		catch (Exception $e)
		{
			$sms_message->transaction_rollback();
			status::error('Error - Cannot mark SMS message as readed.');
		}
		
		$this->redirect('show', $sms_message->id);
	}
	
	/**
	 * Send SMS message
	 * 
	 * @author Michal Kliment
	 * @param integer $sms_message_id
	 */
	public function send($sms_message_id = NULL)
	{
		// bad parameter
		if (!$sms_message_id)
			Controller::warning (PARAMETER);
		
		$sms_message = new Sms_message_Model($sms_message_id);
		
		// record doesn't exist
		if (!$sms_message->id || $sms_message->type != Sms_message_Model::SENT)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_new('Sms_messages_Controller', 'sms_message'))
			Controller::error (ACCESS);
		
		try
		{
			$state = self::_send($sms_message);
			
			if ($state)
				status::success('SMS message has been successfully sent.');
			else
				status::error('Error - Cannot sent SMS message.');
		}
		catch (Exception $e)
		{
			status::error('Error - Cannot sent SMS message.');
		}
		
		$this->redirect('show_all');
	}
	
	/**
	 * Receive new SMS messages
	 * 
	 * @author Michal Kliment
	 */
	public function receive()
	{			
		// access control
		if (!$this->acl_check_new('Sms_messages_Controller', 'sms_message'))
			Controller::error (ACCESS);
		
		try
		{
			$received_messages_count = self::_receive();
			
			status::success(
				'SMS messages has been successfully received, new messages count: %d.',
				TRUE,
				array ($received_messages_count)
			);
		}
		catch (Exception $e)
		{
			status::error('Error - Cannot receive SMS messages.');
		}
		
		$this->redirect('show_all');
	}
	
	/**
	 * Really send given SMS message
	 * 
	 * @param Sms_message_Model $sms_message
	 * @throws Exception
	 */
	public static function _send(Sms_message_Model $sms_message)
	{
		try
		{
			$sms_message->transaction_start();
			
			// enabled operator?
			if (Phone_operator_Model::is_sms_enabled_for($sms_message->receiver))
			{
				$driver = Sms::factory($sms_message->driver);

				// driver is OK
				if ($driver)
				{
					// set hostname
					$driver->set_hostname(
						Settings::get('sms_hostname' . $sms_message->driver)
					);
					
					// set user
					$driver->set_user(
						Settings::get('sms_user' . $sms_message->driver)
					);
					
					// set password
					$driver->set_password(
						Settings::get('sms_password' . $sms_message->driver)
					);
					
					// set test mode
					$driver->set_test(
						(Settings::get('sms_test_mode' . $sms_message->driver) == 1)
					);

					// prepare message
					$text = htmlspecialchars_decode($sms_message->text);
					
					// sends SMS
					$state = $driver->send(
						$sms_message->sender,
						$sms_message->receiver,
						$text
					);

					// state is OK
					if ($state)
					{
						$sms_message->state = Sms_message_Model::SENT_OK;
						$sms_message->message = $driver->get_status();
					}
					else
					{
						$sms_message->state = Sms_message_Model::SENT_FAILED;
						$sms_message->message = $driver->get_error();
					}

					// save message
					$sms_message->save_throwable();
				}
				else
				{
					$sms_message->state = Sms_message_Model::SENT_FAILED;
					$sms_message->message = __('Unknown driver');
					$sms_message->save_throwable();
				}
			}
			else
			{
				$sms_message->state = Sms_message_Model::SENT_FAILED;
				$sms_message->message = 'Phone operator of number is not enabled for sending SMS';
				$sms_message->save_throwable();
			}
			
			$sms_message->transaction_commit();
			
			return $state;
		}
		catch (Exception $e)
		{
			$sms_message->transaction_rollback();
			throw new Exception($e);
		}
	}
	
	/**
	 * Downloads new SMS messages from all drivers and store them to DB
	 * 
	 * @author Michal Kliment
	 * @return int
	 * @throws Exception
	 */
	public static function _receive()
	{
		$sms_message_model = new Sms_message_Model();
		
		try
		{
			$sms_message_model->transaction_start();
			
			$new_messages_count = 0;
			
			$active_drivers = Sms::get_active_drivers();

			// for each active driver
			foreach ($active_drivers as $key => $driver)
			{
				// create driver
				$driver = Sms::factory($key);

				// bad driver
				if (!$driver)
				{
					continue;
				}

				// set hostname
				$driver->set_hostname(
					Settings::get('sms_hostname' . $key)
				);
				
				// set user
				$driver->set_user(
					Settings::get('sms_user' . $key)
				);
				
				// set password
				$driver->set_password(
					Settings::get('sms_password' . $key)
				);

				// receive
				if (!$driver->receive())
					continue;
				
				// get messages
				$messages = $driver->get_received_messages();

				foreach ($messages as $message)
				{	
					$recipient = Settings::get('sms_sim_card_number' . $key);

					if ($recipient == null || $recipient == '')
					{
						$recipient = Settings::get('sms_sender_number');
					}

					// save message to database
					$sms_message_model->clear();
					$sms_message_model->user_id = 1;
					$sms_message_model->stamp = $message->date;
					$sms_message_model->send_date = $message->date;
					$sms_message_model->text = htmlspecialchars($message->text);
					$sms_message_model->sender = $message->sender;
					$sms_message_model->receiver = $recipient;
					$sms_message_model->driver = $key;
					$sms_message_model->type = Sms_message_Model::RECEIVED;
					$sms_message_model->state = Sms_message_Model::RECEIVED_UNREAD;
					$sms_message_model->save_throwable();
					
					$new_messages_count++;
				}
			}
			
			$sms_message_model->transaction_commit();
			
			return $new_messages_count;
		}
		catch (Exception $e)
		{
			$sms_message_model->transaction_rollback();
			throw new Exception($e);
		}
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
				->type('date');
		
		$filter_form->add('sender')
				->label('Telephone number of sender')
				->callback('json/user_phone');
		
		$filter_form->add('receiver')
				->label('Telephone number of receiver')
				->callback('json/user_phone');
		
		return $filter_form;
	}
}