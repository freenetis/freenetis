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
 * SMS controller.
 *
 * @author Lubomir Buben, Roman Sevcik, Ondrej Fibich
 */
class Sms_Controller extends Controller
{
	/**
	 * Contruct checks if SMS are enabled
	 */
	public function __construct()
	{
		parent::__construct();
		
	    // sms is not enabled, quit
	    if (!Settings::get('sms_enabled'))
		{
			Controller::error(ACCESS);
		}
		
		if (!Sms::enabled())
		{
			$view = new View('main');
			$view->title = __('SMS Messages');
			$view->content = new View('sms/not_enabled');
			$view->content->headline = __('Error - SMS not enabled');
			$view->render(TRUE);
			exit;
		}
	}

	/**
	 * Function save message for send to database.
	 * 
	 * @author Roman Sevcik
	 * @param string $phone
	 * @param integer $sms_id
	 * @param integer $selected_subnet .
	 *
	 */
	public function send($phone = null, $sms_id = null, $selected_subnet = null)
	{
		// access
		if (!$this->acl_check_new('Sms_Controller', 'sms'))
		{
			Controller::error(ACCESS);
		}
		
		$drivers = Sms::get_active_drivers();

		if (!count($drivers))
		{
			Controller::error(ACCESS, __('No SMS driver enabled!'));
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

		if (!is_numeric($selected_subnet))
		{
			$selected_subnet = null;
		}
		
		$subnet = new Subnet_Model();

		if ($sms_id != null)
		{
			$sms = new Sms_message_Model($sms_id);

			if (!$sms || !$sms->id)
			{
				Controller::error(RECORD);
			}

			$answer_sms = ORM::factory('sms_message')->where(array
			(
				'sms_message_id' => $sms_id
			))->find();
			
			if ($answer_sms->id)
			{
				url::redirect('sms/show/' . $answer_sms->id);
			}
		}

		$sn = $this->settings->get('sms_sender_number');
		
		$sender_number[$sn] = $sn;

		$form = new Forge('sms/send/' . $phone . '/' . $sms_id, '', 'POST', array
		(
			'name'	=> 'sms_form',
			'id'	=> 'sms_form'
		));
		
		$form->group('About SMS');
		
		$form->dropdown('sender_number')
				->label(__('Number of the sender') . ':')
				->rules('required')
				->options($sender_number);
		
		$form->dropdown('sms_driver')
				->label(__('Driver') . ':')
				->rules('required')
				->options($drivers)
				->selected($this->settings->get('sms_driver'));

		$form->group('Recipient information');

		$form->hidden('type_receiver')
				->value('number');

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
			$result = array();

			$form_data = $form->as_array();

			if ($form_data['type_receiver'] == 'number')
			{
				$result[0] = new stdClass();
				$result[0]->phone = $form_data['receiver_number'];
			}
			else if ($form_data['type_receiver'] == 'subnet')
			{
				$result = $subnet->get_phones_of_subnet($form_data['subnet_id']);
			}
			
			// no number to send
			if (!count($result))
			{
				status::warning('No SMS message has been added.');
				url::redirect('sms/send');
			}

			try
			{
				$sms = new Sms_message_Model();
				$sms->transaction_start();
				
				foreach ($result as $row)
				{
					$phone = $row->phone;

					$sms->clear();
					$sms->user_id = $this->session->get('user_id');
					$sms->sms_message_id = $form_data['s_id'];
					$sms->stamp = date('Y-m-d H:i:s', time());
					$sms->send_date = date('Y-m-d H:i:s', $form_data['stamp']);
					$sms->text = text::cs_utf2ascii($form_data['sms_text']);
					$sms->sender = $form_data['sender_number'];
					$sms->receiver = $phone;
					$sms->driver = $form_data['sms_driver'];
					$sms->type = Sms_message_Model::SENT;
					$sms->state = Sms_message_Model::SENT_UNSENT;
					$sms->save_throwable();
				}
				
				$sms->transaction_commit();
				status::success('SMS message has been successfully added.');
			}
			catch (Exception $e)
			{
				$sms->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cant add new SMS message.', $e);
			}
			
			$this->redirect('sms_messages/show_all');
		}
		else
		{
			$breadcrumbs = breadcrumbs::add()
					->link('sms/show_all', 'SMS messages')
					->text('Send message');

			$headline = __('Send SMS message');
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
