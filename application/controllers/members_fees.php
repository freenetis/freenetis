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
 * Members fees controller defines tariffs (groups fees and members).
 *
 * @author  Kliment Michal
 * @package Controller
 */
class Members_fees_Controller extends Controller
{
	/**
	 * Count of members recalculated at once by worker_recalculate_invoices()
	 */
	const RECALCULATE_CHUNK_SIZE = 500;

	/** End of discount is given by exact date */
	const DISCOUNT_END_DATE = 1;
	/** End of discount is given by length in months from activation date */
	const DISCOUNT_END_MONTHS = 2;

	protected $_members_fee = NULL;

	protected $_member_id = NULL;


	/**
	 * Constructor, only test if finance is enabled
	 */
	public function __construct()
	{		
		parent::__construct();
		
		if (!Settings::get('finance_enabled'))
			Controller::error (ACCESS);
	}
	
	/**
	 * Index method, only redirects to list of all tariffs
	 * 
	 * @author Michal Kliment
	 */
	public function index()
	{
		$this->redirect('show_all');
	}
	
	/**
	 * Shows list of all tariffs
	 * 
	 * @author Michal Kliment
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $page_word
	 * @param integer $page
	 */
	public function show_all($limit_results = 40, $order_by = 'activation_date',
			$order_by_direction = 'DESC', $page_word = 'page', $page = 1)
	{
		// access control
		if (!$this->acl_check_view('Members_Controller', 'fees'))
			Controller::error(ACCESS);
		
		$filter_form = self::create_filter_form();
		
		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');
		
		$members_fee_Model = new Members_fee_Model();
		
		$total_members_fees = $members_fee_Model->count_all_fees($filter_form->as_sql());
		
		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_members_fees)
			$sql_offset = 0;
		
		$members_fees = $members_fee_Model->get_all_fees(
			$sql_offset, $limit_results, $order_by, $order_by_direction,
			$filter_form->as_sql()
		);
		
		$grid = new Grid(NULL, '', array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 40,
			'selector_min' 				=> 40,
			'selector_max_multiplier'   => 25,
			'base_url'					=> Config::get('lang') . '/members_fees/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
				. $page,
			'uri_segment'				=> 'page',
			'total_items'				=> isset($total_members_fees) ? $total_members_fees : 0,
			'items_per_page' 			=> $limit_results,
			'style'		  				=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));
		
		// access control
		if ($this->acl_check_new('Members_Controller', 'fees'))
		{
			$grid->add_new_button(
				'members_fees/add',
				'Add new tariff'
			);
		}
		
		$grid->order_field('id')
			->label('ID')
			->class('center');

		$grid->order_link_field('member_id')
			->link('members/show', 'member_name')
			->label('Member');

		$grid->order_callback_field('name');
		
		$grid->order_callback_field('type')
			->callback('type_field');
		
		$grid->order_callback_field('amount')
			->callback('money');

		$grid->order_callback_field('activation_state')
			->callback('activation_state_field')
			->class('center');
		
		$grid->order_field('activation_date')
			->class('center');
		
		$grid->order_callback_field('deactivation_date')
			->callback('infinity_date_field')
			->class('center');
		
		$grid->order_callback_field('invoicing')
			->callback('enabled_field')
			->class('center');
		
		$grid->order_callback_field('invoicing_auto')
			->label('Automatic invoicing')
			->callback('enabled_field')
			->class('center');
		
		$grid->order_callback_field('invoicing_period')
			->callback('invoicing_period_field');
			
		$grid->order_callback_field('invoicing_type')
			->callback('invoicing_type_field');

		$grid->order_callback_field('contract_id')
			->callback('callback::contract_field')
			->url('contracts/show')
			->label('Contract');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Members_Controller', 'fees'))
		{
			$actions->add_action('id')
				->icon_action('show')
				->url('members_fees/show')
				->label('Show');
		}
		
		// access control
		if ($this->acl_check_edit('Members_Controller', 'fees'))
		{
			$actions->add_action('id')
				->icon_action('edit')
				->url('members_fees/edit')
				->label('Edit');
		}
		
		// access control
		if ($this->acl_check_delete('Members_Controller', 'fees'))
		{
			$actions->add_action('id')
				->icon_action('delete')
				->url('members_fees/delete')
				->label('Delete')
				->class('delete_link');
		}

		// access control
		if ($this->acl_check_new('Members_Controller', 'fees'))
		{
			$actions->add_conditional_action('id')
				->condition('is_infinity')
				->icon_action('new')
				->url('members_fees/add')
				->label('Duplicate tariff');
		}

		// access control
		if ($this->acl_check_new('Members_Controller', 'fees'))
		{
			$actions->add_conditional_action('id')
				->condition('is_not_infinity')
				->icon_action('new')
				->url('members_fees/add')
				->label('Append tariff');
		}

		// access control
		if ($this->acl_check_edit('Members_Controller', 'fees'))
		{
			$actions->add_conditional_action('id')
				->condition('is_infinity')
				->icon_action('disconnect')
				->url('members_fees/end')
				->label('End tariff');
		}

		// access control
		if ($this->acl_check_edit('Members_Controller', 'fees'))
		{
			$actions->add_conditional_action('id')
				->condition('is_not_infinity')
				->icon_action('disconnect')
				->url('members_fees/restore')
				->label('Restore tariff');
		}

		$grid->datasource($members_fees);
		
		$title = __('List of all tariffs');
		
		$view = new View('main');
		$view->breadcrumbs = __('Tariffs');
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Function to show tariffs of member
	 * For each fee type shows independent grid
	 * 
	 * @author Michal Kliment
	 * @param number $member_id	if of member to show his tariff
	 */
	public function show_by_member ($member_id = NULL)
	{
		// bad parameter
		if (!$member_id)
			Controller::warning(PARAMETER);

		$member = new Member_Model($member_id);

		// record doesn't exist
		if (!$member->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_view('Members_Controller', 'fees', $member_id))
			Controller::error(ACCESS);
		
		$members_fee_Model = new Members_fee_Model();

		$groups = [
			[
				'label' => 'Active tariffs',
				'states' => [
					Members_fee_Model::ACTIVATION_STATE_FUTURE,
					Members_fee_Model::ACTIVATION_STATE_PRESENT
				],
				'can_add' => TRUE
			],
			[
				'label' => 'Inactive tariffs',
				'states' => [
					Members_fee_Model::ACTIVATION_STATE_PAST
				],
				'can_add' => FALSE
			]
		];

		// Fill missing OKU codes if any
		ORM::factory('members_fee')->fill_missing_oku_codes($member->id);

		$grids = array();

		foreach ($groups as $group)
		{
			$members_fees = $members_fee_Model
				->get_all_fees_by_member($member_id, $group['states']);

			$grids[$group['label']] = new Grid(NULL, '', array
			(
				'use_paginator'	   			=> false,
				'use_selector'	   			=> false,
				'total_items'				=> count($members_fees)
			));

			// access control
			if ($group['can_add'] && $this->acl_check_new('Members_Controller', 'fees'))
			{
				$grids[$group['label']]->add_new_button(
					'members_fees/add/0/' . $member_id,
					'Add new tariff'
				);
			}
			
			$grids[$group['label']]->field('id')
				->label('ID')
				->class('center');

			$grids[$group['label']]->callback_field('name');
			
			$grids[$group['label']]->callback_field('type')
				->callback('type_field');
			
			$grids[$group['label']]->callback_field('amount')
				->callback('callback::members_fee_amount_field');

			$grids[$group['label']]->callback_field('activation_state')
				->callback('activation_state_field')
				->class('center');
			
			$grids[$group['label']]->field('activation_date')
				->class('center');
			
			$grids[$group['label']]->callback_field('deactivation_date')
				->callback('infinity_date_field')
				->class('center');
			
			$grids[$group['label']]->callback_field('invoicing')
				->callback('enabled_field')
				->class('center');
			
			$grids[$group['label']]->callback_field('invoicing_auto')
				->label('Automatic invoicing')
				->callback('enabled_field')
				->class('center');
			
			$grids[$group['label']]->callback_field('invoicing_period')
				->callback('invoicing_period_field');
				
			$grids[$group['label']]->callback_field('invoicing_type')
				->callback('invoicing_type_field');

			$grids[$group['label']]->callback_field('oku_code')
				->callback('callback::oku_code')
				->label('OKU code');

			$grids[$group['label']]->callback_field('contract_id')
				->callback('callback::contract_field')
				->url('contracts/show')
				->label('Contract');
			
			$actions = $grids[$group['label']]->grouped_action_field();
			
			// access control
			if ($this->acl_check_view('Members_Controller', 'fees'))
			{
				$actions->add_action('id')
					->icon_action('show')
					->url('members_fees/show')
					->label('Show');
			}
			
			// access control
			if ($this->acl_check_edit('Members_Controller', 'fees'))
			{
				$actions->add_action('id')
					->icon_action('edit')
					->url('members_fees/edit')
					->label('Edit');
			}
			
			// access control
			if ($this->acl_check_delete('Members_Controller', 'fees'))
			{
				$actions->add_action('id')
					->icon_action('delete')
					->url('members_fees/delete')
					->label('Delete')
					->class('delete_link');
			}

			// access control
			if ($this->acl_check_new('Members_Controller', 'fees'))
			{
				$actions->add_conditional_action('id')
					->condition('is_infinity')
					->icon_action('new')
					->url('members_fees/add')
					->label('Duplicate tariff');
			}

			// access control
			if ($this->acl_check_new('Members_Controller', 'fees'))
			{
				$actions->add_conditional_action('id')
					->condition('is_not_infinity')
					->icon_action('new')
					->url('members_fees/add')
					->label('Append tariff');
			}

			// access control
			if ($this->acl_check_edit('Members_Controller', 'fees'))
			{
				$actions->add_conditional_action('id')
					->condition('is_infinity')
					->icon_action('disconnect')
					->url('members_fees/end')
					->label('End tariff');
			}

			// access control
			if ($this->acl_check_edit('Members_Controller', 'fees'))
			{
				$actions->add_conditional_action('id')
					->condition('is_not_infinity')
					->icon_action('disconnect')
					->url('members_fees/restore')
					->label('Restore tariff');
			}
			
			$grids[$group['label']]->datasource($members_fees);
		}
		
		$title = __('List of all tariffs of member');

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('members/show_all', 'Members',
					$this->acl_check_view('Members_Controller', 'members'))
			->disable_translation()
			->link('members/show/'.$member->id,
					$member,
					$this->acl_check_view(
							'Members_Controller', 'members',
							$member->id
					)
			)->enable_translation()
			->text('Tariffs');
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('members_fees/show_by_member');
		$view->content->headline = $title;
		$view->content->grids = $grids;
		$view->render(TRUE);
	}

	/**
	 * Generates new OKU code if missing
	 * 
	 * @param int $members_fee_id
	 * 
	 * @author Jakub Juracka
	 */
	public function generate_oku($members_fee_id = null)
	{
		if(!$members_fee_id)
		{
			Controller::warning(PARAMETER);
		}

		$mf = new Members_fee_Model($members_fee_id);

		if(!$mf->id)
		{
			Controller::error(RECORD);
		}

		if (!$this->acl_check_edit('Members_Controller', 'fees', $mf->member_id))
			Controller::error (ACCESS);

		try
		{
			$code = $mf->get_oku_code();

			if($code === null)
			{
				throw new Exception('Cannot generate OKU code.');
			}

			// save
			$mf->oku_code = $code;
			$mf->save_throwable();
			status::success('New OKU code added to tariff.');
		}
		catch(Exception $e)
		{
			status::error('Cannot add OKU code.', $e);
		}

		$this->redirect(Path::instance()->previous());
	}
	
	/**
	 * Shows detail of tariff
	 * 
	 * @author Michal Kliment
	 * @param type $members_fee_id
	 */
	public function show($members_fee_id = NULL)
	{
		// bad parameter
		if (!$members_fee_id)
			Controller::warning (PARAMETER);
		
		$members_fee = new Members_fee_Model($members_fee_id);
		
		// record doesn't exist
		if (!$members_fee->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_view('Members_Controller', 'fees', $members_fee->member_id))
			Controller::error (ACCESS);
		
		$title = __('Show detail of tariff');

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->disable_translation()
				->link('members/show/'.$members_fee->member_id,
						$members_fee->member,
						$this->acl_check_view(
								'Members_Controller', 'members', $members_fee->member_id
						)
				)
				->enable_translation()
				->link('members_fees/show_by_member/' . $members_fee->member_id, 'Tariffs',
						$this->acl_check_view('Members_Controller', 'fees', $members_fee->member_id))
				->text($members_fee);

		// print invocing months only for tariff with invoicing
		if ($members_fee->invoicing && ($members_fee->activation_date != '0000-00-00'))
		{
			$invoicing_periods = $members_fee
				->get_all_invoicing_periods(
					(date('Y') - 10) . "-01-01",
					(date('Y') + 10) . "-12-31"
			);

			$grid = new Grid(NULL, '', array
			(
				'use_paginator' => FALSE
			));

			$grid->field('year');

			$grid->field('number')
				->class('center');

			$grid->field('from');

			$grid->field('to');
			
			$grid->callback_field('number')
				->label('Invoice')
				->callback('members_fee_invoice_field');

			$grid->datasource($invoicing_periods);
		}
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->action_logs = action_logs::object_last_modif($members_fee, $members_fee_id);
		$view->title = $title;
		$view->content = new View('members_fees/show');
		$view->content->headline = $title;
		$view->content->members_fee = $members_fee;
		$view->content->grid = isset($grid) ? $grid : NULL;
		$view->render(TRUE);
	}


	/**
	 * Sends OKU code to the assigned member
	 * 
	 * @param int $members_fee_id
	 * 
	 * @author Jakub Juracka
	 */
	public function send_oku_code($members_fee_id = null)
	{
		// parameter is wrong
		if (!$members_fee_id || !is_numeric($members_fee_id))
			Controller::warning(PARAMETER);

		$members_fee = new Members_fee_Model($members_fee_id);

		// member doesn't exist
		if (!$members_fee->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_view('Members_Controller', 'fees', $members_fee->member_id))
			Controller::error (ACCESS);

		$member = $members_fee->member;

		// finds main user of member
		$user = ORM::factory('user')->where(array
		(
			'member_id' => $member->id,
			'type' => User_Model::MAIN_USER
		))->find();

		// contacts of main user of member
		$contacts = ORM::factory('contact')->find_all_users_contacts($user->id);

		if($_POST)
		{
			try
			{
				$members_fee->transaction_start();

				$emails = $_POST['emails'];
				$phones = $_POST['phones'];

				// Find proper message
				$oku_message = ORM::factory('message')
						->where('type', Message_Model::OKU_CODE_NOTIF)
						->find();

				// Send emails
				$total_emails = 0;
				$total_sms = 0;
				foreach($emails as $contact_id => $email_data)
				{
					if(!isset($email_data['checked']) || !$email_data['checked'])
					{
						continue;
					}

					Message_Model::send_email(
						$oku_message,
						$email_data['value'],
						["oku_code" => $members_fee->oku_code],
						FALSE,
						__('Your OKU code'),
						null
					);

					$total_emails++;
				}

				// Send SMS
				foreach($phones as $contact_id => $phone_data)
				{
					if(!isset($phone_data['checked']) || !$phone_data['checked'])
					{
						continue;
					}

					Message_Model::send_sms_message(
						$oku_message,
						$phone_data['value'],
						["oku_code" => $members_fee->oku_code],
						$user->id
					);

					$total_sms++;
				}

				$members_fee->transaction_commit();

				if($total_emails)
					status::success('Total %d e-mails successfully sent.', true, array($total_emails));
				if($total_sms)
					status::success('Total %d sms messages successfully sent.', true, array($total_sms));

				if(!$total_emails && !$total_sms)
					status::warning('No message was sent.');
			}
			catch(Exception $e)
			{
				$members_fee->transaction_rollback();
				status::error('Cannot send OKU code messages.', $e);
			}

			$this->redirect(Path::instance()->previous());
		}

		$headline = __('Send OKU code');

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
		->link('members/show_all', 'Members',
				$this->acl_check_view('Members_Controller','members'))
		->disable_translation()
		->link('members/show/'.$member->id,
				$member,
				$this->acl_check_view(
					'Members_Controller', 'members', $member->id
				)
		)
		->link("members_fees/show/" . $members_fee->id,
				__("Tariff") . ': ' . $members_fee,
				$this->acl_check_view('Members_Controller', 'fees', $members_fee->member_id)
				)
		->enable_translation()
		->text($headline);

		
		// view
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('members_fees/send_oku');
		$view->title = $headline;
		$view->content->headline = $headline;
		$view->content->mf = $members_fee;
		$view->content->contacts = $contacts;
		$view->render(TRUE);
	}
	
	/**
	 * Adds new tariff
	 * 
	 * @author Michal Kliment
	 * @param integer $member_id
	 * @param integer $fee_type_id
	 */
	public function add($members_fee_id = NULL, $member_id = NULL, $phone_group_id = NULL)
	{
		if ($members_fee_id)
		{
			// bad parameter
			if (!is_numeric($members_fee_id))
				Controller::warning (PARAMETER);

			$members_fee = new Members_fee_Model($members_fee_id);

			// record doesn't exist
			if (!$members_fee->id)
				Controller::error (RECORD);

			$type_id = $members_fee->fee->type_id;
			$minimal_invoice_amount = $members_fee->minimal_invoice_amount;
			$minimal_fulfilment_amount = $members_fee->minimal_fulfilment_amount;				
			$speed_class_id = $members_fee->fee->speed_class_id;
			$cto_connection_type_id = $members_fee->fee->cto_connection_type_id;
			$phone_group_id = $members_fee->phone_group_id;
			$contract_id = $members_fee->contract_id;
			$comment = $members_fee->comment;
			$invoicing = $members_fee->invoicing;
			$invoicing_auto = $members_fee->invoicing_auto;
			$invoicing_period = $members_fee->invoicing_period;
			$invoicing_type = $members_fee->invoicing_type;
			$due_days = $members_fee->due_days;
			$account_assignment_id = $members_fee->account_assignment_id;
			$order_id = $members_fee->order_id;
			$invoicing_grouped = $members_fee->invoicing_grouped;
			$invoicing_with_date = $members_fee->invoicing_with_date;
			$invoicing_with_number = $members_fee->invoicing_with_number;

			if (!$members_fee->is_infinity())
			{
				$activation_date = strtotime($members_fee->deactivation_date) + date::DAY_SECONDS;
				
				$title = __('Append tariff'). ' ' . $members_fee;
				$text = __('Append');
			}
			else
			{
				$activation_date = strtotime($members_fee->activation_date);
				
				$title = __('Duplicate tariff'). ' ' . $members_fee;
				$text = __('Duplicate');
			}

			if (!$member_id)
				$member_id = $members_fee->member_id;
		}
		else
		{
			$type_id = NULL;
			$minimal_invoice_amount = NULL;
			$minimal_fulfilment_amount = NULL;
			$activation_date = time();
			$speed_class_id = NULL;
			$cto_connection_type_id = NULL;
			$phone_group_id = NULL;
			$contract_id = NULL;
			$comment = NULL;
			$invoicing = NULL;
			$invoicing_auto = NULL;
			$invoicing_period = NULL;
			$invoicing_type = NULL;
			$due_days = Settings::get('automatic_invoicing_due_days');
			$account_assignment_id = NULL;
			$order_id = NULL;
			$invoicing_grouped = FALSE;
			$invoicing_with_date = TRUE;
			$invoicing_with_number = TRUE;
			
			$title = __('Add new tariff');
			$text = __('Add');
		}

		// time-limited discount is not copied to appended/duplicated tariff
		$discount_members_fee = NULL;

		if ($member_id)
		{
			// bad parameter
			if (!is_numeric($member_id))
				Controller::warning (PARAMETER);
			
			$member = new Member_Model($member_id);
			
			// member doesn't exist
			if (!$member->id)
				Controller::error (RECORD);
			
			// access control
			if  (!$this->acl_check_new('Members_Controller', 'fees', $member->id))
				Controller::error (ACCESS);
		}
			
		if ($phone_group_id)
		{
			// bad parameter
			if (!is_numeric($phone_group_id))
				Controller::warning (PARAMETER);

			$phone_group = new Phone_group_Model($phone_group_id);

			// phone group doesn't exist or doesn't belong to given member
			if (!$phone_group->id || $phone_group->member_id != $member_id)
				Controller::error (RECORD);
		}
		
		$speed_class_model = new Speed_class_Model();
		
		$members_default_class = $speed_class_model->get_members_default_class();
		
		$members_default_class_id = $members_default_class ? $members_default_class->id : NULL;
		
		$types = array
		(
			NULL => '-----' . __('Select type') . ' -----'
		) + ORM::factory('enum_type')->get_values(Enum_type_Model::FEE_TYPE_ID);

		$members = array
		(
			NULL => '----- ' . __('Select member') . ' -----'
		) + ORM::factory('member')->select_list_grouped();

		$fees = array
		(
			NULL => '----- ' . __('Select fee') . ' -----'
		) + ORM::factory('fee')->select_list();
		
		$speed_classes = array
		(
			NULL => '----- ' . __('Select speed class') . ' -----'
		) + $speed_class_model->orderby('d_ceil', 'DESC')->select_list();

		$cto_connection_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + ORM::factory('cto_connection_type')
				->where('enabled', TRUE)
				->select_list('id', 'short_name');
		
		$phone_groups = array
		(
			NULL => '----- ' . __('Select phone group') . ' -----'
		) + ORM::factory('phone_group')->select_member_list($member_id);
		
		$contracts = array
		(
			NULL => '---- ' . __('Select contract') . ' -----'
		) + ORM::factory('contract')->select_type_member_list(NULL, $member_id);
		
		$invoicing_periods = array
		(
			NULL => '---- ' . __('Select period') . ' -----'
		) + Members_fee_Model::get_invoicing_periods();
		
		$invoicing_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + Members_fee_Model::get_invoicing_types();
		
		$account_assignments = array
		(
			NULL => '----- ' . __('Select account assignment') . ' -----'
		) + ORM::factory('account_assignment')->select_list();

		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();
		
		$form = new Forge();

		$form->group('Basic data');
		
		$form->dropdown('member_id')
			->options($members)
			->selected($member_id)
			->label('Member')
			->class('combobox')
			->rules('required');
			
		$form->dropdown('type_id')
			->label('Type')
			->class('combobox')
			->options($types)
			->selected($type_id)
			->rules('required');

		$form->dropdown('cto_connection_type_id')
			->label('Connection type according to CTO')
			->class('combobox')
			->options($cto_connection_types)
			->selected($cto_connection_type_id)
			->callback(array($this, 'valid_cto_connection_type'));
	
		$form->dropdown('speed_class_id')
			->label('Speed class')
			->class('combobox')
			->options($speed_classes)
			->selected($speed_class_id)
			->callback(array($this, 'valid_speed_class'))
			->add_button('speed_classes');

		$form->dropdown('fee_id')
			->options($fees)
			->label('Fee')
			->class('combobox')
			->rules('required')
			->callback(array($this, 'valid_fee'))
			->add_button('fees');

		$form->input('amount')
			->rules('valid_numeric');
		
		$form->input('minimal_invoice_amount')
			->value($minimal_invoice_amount)
			->rules('valid_numeric')
			->value(Settings::get('automatic_invoicing_minimum_price'));
		
		$form->input('minimal_fulfilment_amount')
			->value($minimal_fulfilment_amount)
			->rules('valid_numeric');

		$form->date('activation_date')
			->label('Activation date')
			->value($activation_date)
			->rules('required')
			->callback(array($this, 'valid_activation_date'));

		$form->date('deactivation_date')
			->label('Deactivation date')
			->value(0)
			->callback(array($this, 'valid_deactivation_date'));

		$form->dropdown('phone_group_id')
			->label('Phone group')
			->class('combobox')
			->options($phone_groups)
			->selected($phone_group_id)
			->callback(array($this, 'valid_phone_group'))
			->add_button('phone_groups', 'add', $member_id);

		$form->dropdown('contract_id')
			->label('Contract')
			->class('combobox')
			->options($contracts)
			->selected($contract_id)
			->callback(array($this, 'valid_contract'))
			->add_button('contracts', 'add', "0/" . $member_id);

		$form->input('ip_address')
			->label('IP address')
			->callback(array($this, 'valid_ip_address'));			
		
		$form->textarea('comment')
			->value($comment);

		$this->_add_discount_fields($form, $discount_members_fee);

		$invoicing_group = $form->group('Invoicing');

		$invoicing_group->checkbox('invoicing')
			->checked($invoicing)
			->label('Invoicing');

		$invoicing_group->checkbox('invoicing_auto')
			->checked($invoicing_auto)
			->label('Automatic invoicing');

		$invoicing_group->dropdown('invoicing_period')
			->class('combobox')
			->options($invoicing_periods)
			->selected($invoicing_period)
			->callback(array($this, 'valid_invoicing_period'));

		$invoicing_group->dropdown('invoicing_type')
			->class('combobox')
			->options($invoicing_types)
			->selected($invoicing_type)
			->callback(array($this, 'valid_invoicing_type'));

		$invoicing_group->input('due_days')
			->label('Due days')
			->value($due_days)
			->callback(array($this, 'valid_due_days'));

		$invoicing_group->dropdown('account_assignment_id')
			->class('combobox')
			->options($account_assignments)
			->selected($account_assignment_id)
			->label('Account assignment')
			->add_button('account_assignments');

		$invoicing_group->dropdown('order_id')
			->class('combobox')
			->options($orders)
			->selected($order_id)
			->label('Order2')
			->add_button('orders');

		$invoicing_group->checkbox('invoicing_grouped')
			->checked($invoicing_grouped)
			->label('Grouping items')
			->help('members_fees_invoicing_grouped');

		$invoicing_group->checkbox('invoicing_with_date')
			->checked($invoicing_with_date)
			->label('Invoicing with date')
			->help('members_fees_invoicing_with_date');
		
		$invoicing_group->checkbox('invoicing_with_number')
			->checked($invoicing_with_number)
			->label('Invoicing with number')
			->help('members_fees_invoicing_with_number');

		$form->submit('Submit');
			
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$members_fee = new Members_fee_Model();
			$contract = new Contract_Model($form_data["contract_id"]);

			$fee = new Fee_Model($form_data["fee_id"]);
			
			$has_phone_group = in_array(
				$fee->type_id,
				array
				(
					Settings::get('fee_type_vpn'),
					Settings::get('fee_type_voip')
				)
			);
		
			try
			{
				$members_fee->transaction_start();

				$members_fee->member_id = $form_data["member_id"];
				$members_fee->fee_id = $form_data["fee_id"];
				$members_fee->contract_id = $form_data["contract_id"];
				$members_fee->activation_date = date("Y-m-d", $form_data["activation_date"]);

				if ($form_data["deactivation_date"])
					$members_fee->deactivation_date = date("Y-m-d", $form_data["deactivation_date"]);
				else
					$members_fee->deactivation_date = date::INFINITY_DATE;

				// Check activation and deactivation dates validity
				if($contract->id && $contract->end_date && $contract->end_date !== date::INFINITY_DATE && $contract->end_date !== '2033-12-31')
				{
					if(!$contract->auto_switch_to_indefinite && $members_fee->deactivation_date == date::INFINITY_DATE )
					{
						$members_fee->deactivation_date = $contract->end_date;
						status::warning(__("Tarif deactivation date was automatically set to %s as parent contract ends.", array($contract->end_date)));
					}

					if(!$contract->auto_switch_to_indefinite && strtotime($contract->end_date) < $form_data['deactivation_date'])
					{
						throw new Exception(__('Cannot set deactivation date (%s) after the assigned contract planned end (%s).', 
							array(
								date('Y-m-d', $form_data['deactivation_date']), 
								$contract->end_date
							)
						));
					}
				}
				
				$members_fee->amount = $form_data["amount"];
				$members_fee->comment = $form_data["comment"];

				$this->_set_discount($members_fee, $form_data);
				$members_fee->minimal_invoice_amount = $form_data["minimal_invoice_amount"];
				$members_fee->minimal_fulfilment_amount = $form_data["minimal_fulfilment_amount"];

				if($contract->type == Contract_Model::TYPE_AMENDMENT_PUBLIC_IP)
				{
					$members_fee->data = $form_data["ip_address"];
				}

				if ($has_phone_group)
				{
					$members_fee->phone_group_id = $form_data["phone_group_id"];
				}

				$members_fee->invoicing = $form_data["invoicing"];

				if ($members_fee->invoicing)
				{
					$members_fee->invoicing_auto = $form_data["invoicing_auto"];
					$members_fee->invoicing_period = $form_data["invoicing_period"];
					$members_fee->invoicing_type = $form_data["invoicing_type"];
					$members_fee->invoicing_grouped = (int) $form_data["invoicing_grouped"];
					$members_fee->invoicing_with_date = (int) $form_data["invoicing_with_date"];
					$members_fee->account_assignment_id = $form_data["account_assignment_id"];
					$members_fee->order_id = $form_data["order_id"];
					$members_fee->due_days = $form_data["due_days"];
					
					if ($has_phone_group)
					{
						$members_fee->invoicing_with_number = (int) $form_data["invoicing_with_number"];
					}
				}

				// Add OKU code
				$members_fee->oku_code = $members_fee->get_oku_code();
				$members_fee->save_throwable();

				$members_fee->transaction_commit();

				status::success('Tariff has been successfully added.');
				
				if (Path::instance()->uri(TRUE)->previous(0, 1) == 'phone_groups')
					$this->redirect('phone_groups/show', $members_fee->phone_group_id);
				else
					$this->redirect('show', $members_fee->id);
			}
			catch (Exception $e)
			{
				$members_fee->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - Cannot add tariff.', $e);
				
				$this->redirect('show_all');
			}
		}
		else
		{
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add();

			if ($member_id)
			{
				$breadcrumbs
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members'))
					->disable_translation()
					->link('members/show/'.$member->id,
							$member,
							$this->acl_check_view(
									'Members_Controller', 'members',
									$member->id
							)
					)->enable_translation()
					->link('members_fees/show_by_member/' . $member->id, 'Tariffs',
							$this->acl_check_view(
									'Members_Controller', 'fees',
									$member->id
							)
					);
			}
			else
			{
				$breadcrumbs
					->link('members_fees/show_all', 'Tariffs',
						$this->acl_check_view('Members_Controller', 'fees')
					);
			}
			
			$breadcrumbs->text($text);

			$view = new View('main');
			$view->title = $title;
			$view->breadcrumbs = $breadcrumbs;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}
	
	/**
	 * Edits given tariff
	 * 
	 * @author Michal Kliment
	 * @param integer $members_fee_id
	 */
	public function edit($members_fee_id = NULL)
	{
		// bad parameter
		if (!$members_fee_id)
			Controller::warning(PARAMETER);

		$members_fee = new Members_fee_Model($members_fee_id);
		
		// record doesn't exist
		if (!$members_fee->id || $members_fee->fee->special_type_id == Fee_Model::MEMBERSHIP_INTERRUPT)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_edit('Members_Controller', 'fees', $members_fee->member->id))
			Controller::error (ACCESS);

		$discount_members_fee = $members_fee;
		
		$members = array
		(
			NULL => '----- ' . __('Select member') . ' -----'
		) + ORM::factory('member')->select_list_grouped();
		
		$types = array
		(
			NULL => '-----' . __('Select type') + ' -----'
		) + ORM::factory('enum_type')->get_values(Enum_type_Model::FEE_TYPE_ID);
		
		$fees = array
		(
			NULL => '----- ' . __('Select fee') . ' -----'
		) + ORM::factory('fee')->select_list_without_membership_interrupt();
		
		$speed_classes = array
		(
			NULL => '----- ' . __('Select speed class') . ' -----'
		) + ORM::factory('speed_class')->orderby('d_ceil', 'DESC')->select_list();

		$cto_connection_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + ORM::factory('cto_connection_type')
				->where('enabled', TRUE)
				->select_list('id', 'short_name');
		
		$phone_groups = array
		(
			NULL => '----- ' . __('Select phone group') . ' -----'
		) + ORM::factory('phone_group')
				->select_member_list($members_fee->member_id);
		
		$contracts = array
		(
			NULL => '---- ' . __('Select contract') . ' -----'
		) + ORM::factory('contract')
				->select_type_member_list(NULL, $members_fee->member_id);
		
		$invoicing_periods = array
		(
			NULL => '---- ' . __('Select period') . ' -----'
		) + Members_fee_Model::get_invoicing_periods();
		
		$invoicing_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + Members_fee_Model::get_invoicing_types();
		
		$account_assignments = array
		(
			NULL => '----- ' . __('Select account assignment') . ' -----'
		) + ORM::factory('account_assignment')->select_list();
		
		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();
		
		$form = new Forge();
		
		$this->_members_fee = $members_fee;

		$form->group('Basic data');

		$form->dropdown('member_id')
			->options($members)
			->selected($members_fee->member_id)
			->label('Member')
			->class('combobox')
			->rules('required');
			
		$form->dropdown('type_id')
			->label('Type')
			->class('combobox')
			->options($types)
			->selected($members_fee->fee->type_id)
			->rules('required');

		$form->dropdown('cto_connection_type_id')
			->label('Connection type according to CTO')
			->class('combobox')
			->options($cto_connection_types)
			->selected($members_fee->fee->cto_connection_type_id)
			->callback(array($this, 'valid_cto_connection_type'));

		$form->dropdown('speed_class_id')
			->label('Speed class')
			->class('combobox')
			->options($speed_classes)
			->selected($members_fee->fee->speed_class_id)
			->callback(array($this, 'valid_speed_class'))
			->add_button('speed_classes');
		
		$form->dropdown('fee_id')
			->options($fees)
			->selected($members_fee->fee_id)
			->label('Fee')
			->class('combobox')
			->rules('required')
			->callback(array($this, 'valid_fee'))
			->add_button('fees');

		$form->input('amount')
			->value($members_fee->amount)
			->rules('valid_numeric');
		
		$form->input('minimal_invoice_amount')
			->value($members_fee->minimal_invoice_amount)
			->rules('valid_numeric')
			->value(Settings::get('automatic_invoicing_minimum_price'));
		
		$form->input('minimal_fulfilment_amount')
			->value($members_fee->minimal_fulfilment_amount)
			->rules('valid_numeric');

		$form->date('activation_date')
			->label('Activation date')
			->value(strtotime($members_fee->activation_date))
			->rules('required')
			->callback(array($this, 'valid_activation_date'));

		$form->date('deactivation_date')
			->label('Deactivation date')
			->value(!date::is_infinity($members_fee->deactivation_date) ? strtotime($members_fee->deactivation_date) : 0)
			->callback(array($this, 'valid_deactivation_date'));

		$form->dropdown('phone_group_id')
			->label('Phone group')
			->class('combobox')
			->options($phone_groups)
			->selected($members_fee->phone_group_id)
			->callback(array($this, 'valid_phone_group'))
			->add_button('phone_groups', 'add', $members_fee->member_id);

		$form->dropdown('contract_id')
			->label('Contract')
			->class('combobox')
			->options($contracts)
			->selected($members_fee->contract_id)
			->callback(array($this, 'valid_contract'))
			->add_button('contracts', 'add', "0/" . $members_fee->member_id);

		$form->input('ip_address')
			->label('IP address')
			->value($members_fee->contract->type == Contract_Model::TYPE_AMENDMENT_PUBLIC_IP ? $members_fee->data : '')
			->callback(array($this, 'valid_ip_address'));	
		
		$form->textarea('comment')
			->value($members_fee->comment);

		$this->_add_discount_fields($form, $discount_members_fee);

		$invoicing_group = $form->group('Invoicing');

		$invoicing_group->checkbox('invoicing')
			->checked($members_fee->invoicing)
			->label('Invoicing');

		$invoicing_group->checkbox('invoicing_auto')
			->checked($members_fee->invoicing_auto)
			->label('Automatic invoicing');

		$invoicing_group->dropdown('invoicing_period')
			->class('combobox')
			->options($invoicing_periods)
			->selected($members_fee->invoicing_period)
			->callback(array($this, 'valid_invoicing_period'));

		$invoicing_group->dropdown('invoicing_type')
			->class('combobox')
			->options($invoicing_types)
			->selected($members_fee->invoicing_type)
			->callback(array($this, 'valid_invoicing_type'));

		$invoicing_group->input('due_days')
			->label('Due days')
			->value($members_fee->due_days)
			->callback(array($this, 'valid_due_days'));

		$invoicing_group->dropdown('account_assignment_id')
			->class('combobox')
			->options($account_assignments)
			->selected($members_fee->account_assignment_id)
			->label('Account assignment')
			->add_button('account_assignments');

		$invoicing_group->dropdown('order_id')
			->class('combobox')
			->options($orders)
			->selected($members_fee->order_id)
			->label('Order2')
			->add_button('orders');

		$invoicing_group->checkbox('invoicing_grouped')
			->checked($members_fee->invoicing_grouped)
			->label('Grouping items')
			->help('members_fees_invoicing_grouped');

		$invoicing_group->checkbox('invoicing_with_date')
			->checked($members_fee->invoicing_with_date)
			->label('Invoicing with date')
			->help('members_fees_invoicing_with_date');
		
		$invoicing_group->checkbox('invoicing_with_number')
			->checked($members_fee->invoicing_with_number)
			->label('Invoicing with number')
			->help('members_fees_invoicing_with_number');
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$fee = new Fee_Model($form_data["fee_id"]);
				
			$has_phone_group = in_array(
				$fee->type_id,
				array
				(
					Settings::get('fee_type_vpn'),
					Settings::get('fee_type_voip')
				)
			);
			
			try
			{
				$members_fee->transaction_start();
				
				$members_fee->member_id = $form_data["member_id"];
				$members_fee->fee_id = $form_data["fee_id"];
				$members_fee->contract_id = $form_data["contract_id"];
				$members_fee->activation_date = date("Y-m-d", $form_data["activation_date"]);
				
				if ($form_data["deactivation_date"])
					$members_fee->deactivation_date = date("Y-m-d", $form_data["deactivation_date"]);
				else
					$members_fee->deactivation_date = date::INFINITY_DATE;

				$cont = new Contract_Model($members_fee->contract_id);
				
				// Check activation and deactivation date validity
				if(!$cont->auto_switch_to_indefinite && $cont->end_date && strtotime($cont->end_date) <= strtotime('+3 years') && 
					($members_fee->deactivation_date == date::INFINITY_DATE || strtotime($cont->end_date) < $form_data["deactivation_date"]))
				{
					status::error(__('Deactivation date of the tarif must not be after end date of the contract.') . ' ' . 
						__('Please correct the deactivation date of a new tarif.'));
				}

				$members_fee->amount = $form_data["amount"];
				$members_fee->comment = $form_data["comment"];

				$this->_set_discount($members_fee, $form_data);
				$members_fee->minimal_invoice_amount = $form_data["minimal_invoice_amount"];
				$members_fee->minimal_fulfilment_amount = $form_data["minimal_fulfilment_amount"];

				if($cont->type == Contract_Model::TYPE_AMENDMENT_PUBLIC_IP)
				{
					$members_fee->data = $form_data['ip_address'];
				}
				else
				{
					$members_fee->data = NULL;
				}

				if ($has_phone_group)
				{
					$members_fee->phone_group_id = $form_data["phone_group_id"];
				}
				else
				{
					$members_fee->phone_group_id = NULL;
				}

				$members_fee->invoicing = $form_data["invoicing"];

				if ($members_fee->invoicing)
				{
					$members_fee->invoicing_auto = $form_data["invoicing_auto"];
					$members_fee->invoicing_period = $form_data["invoicing_period"];
					$members_fee->invoicing_type = $form_data["invoicing_type"];
					$members_fee->invoicing_grouped = $form_data["invoicing_grouped"];
					$members_fee->invoicing_with_date = $form_data["invoicing_with_date"];
					$members_fee->account_assignment_id = $form_data["account_assignment_id"];
					$members_fee->order_id = $form_data["order_id"];
					$members_fee->due_days = $form_data["due_days"];
					
					if ($has_phone_group)
					{
						$members_fee->invoicing_with_number = (int) $form_data["invoicing_with_number"];
					}
					else
					{
						$members_fee->invoicing_with_number = NULL;
					}
				}
				else
				{
					$members_fee->invoicing_auto = 0;
					$members_fee->invoicing_period = NULL;
					$members_fee->invoicing_type = NULL;
					$members_fee->invoicing_grouped = NULL;
					$members_fee->invoicing_with_date = NULL;
					$members_fee->account_assignment_id = NULL;
					$members_fee->order_id = NULL;
					$members_fee->invoicing_with_number = NULL;
				}

				// Finally, update OKU code if required
				$old_code = $members_fee->oku_code;

				$code = $members_fee->get_oku_code(true);

				if($code === null)
				{
					throw new Exception('Cannot generate OKU code.');
				}

				// Inform about change if occure
				if($old_code && $code != $old_code)
				{
					status::warning('OKU code has been changed, please check the contract validity.');
				}

				$members_fee->oku_code = $code;
				
				$members_fee->save_throwable();
				
				$members_fee->transaction_commit();
				
				status::success('Tariff has been successfully updated.');
			}
			catch (Exception $e)
			{
				$members_fee->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - Cannot update tariff.', $e);
			}
			
			if (Path::instance()->uri(TRUE)->previous(0, 1) == 'phone_groups')
				$this->redirect('phone_groups/show', $members_fee->phone_group_id);
			else
				$this->redirect('show', $members_fee->id);
		}
		else
		{
			$title = __('Edit tariff of member'). ' ' . $members_fee->member->name;
			
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members'))
					->disable_translation()
					->link('members/show/'.$members_fee->member->id,
							$members_fee->member,
							$this->acl_check_view(
									'Members_Controller', 'members',
									$members_fee->member->id
							)
					)->enable_translation()
					->link('members_fees/show_by_member/' . $members_fee->member->id, 'Tariffs',
							$this->acl_check_view(
									'Members_Controller', 'fees',
									$members_fee->member->id
							)
					)->link('members_fees/show/' . $members_fee->id, $members_fee,
							$this->acl_check_view(
									'Members_Controller', 'fees',
									$members_fee->member->id
							)
					)->text('Edit');

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs;
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}

		
	/**
	 * Ends given tariff
	 * 
	 * @author Michal Kliment
	 * @param integer $members_fee_id
	 */
	public function end($members_fee_id = NULL)
	{
		// bad parameter
		if (!$members_fee_id)
			Controller::warning(PARAMETER);

		$members_fee = new Members_fee_Model($members_fee_id);
		
		// record doesn't exist
		if (!$members_fee->id || $members_fee->fee->special_type_id == Fee_Model::MEMBERSHIP_INTERRUPT)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_edit('Members_Controller', 'fees', $members_fee->member->id))
			Controller::error (ACCESS);
		
		$form = new Forge();
		
		$this->_members_fee = $members_fee;
		
		$form->group('Basic data');

		$form->hidden('member_id')
			->value($members_fee->member_id);

		$form->hidden('activation_date')
			->value($members_fee->activation_date);
		
		$form->date('deactivation_date')
			->label('Deactivation date')
			->rules('required')
			->value(0)
			->callback(array($this, 'valid_deactivation_date'));
		
		$form->textarea('comment')
			->value($members_fee->comment);
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$members_fee->transaction_start();
				
				$members_fee->deactivation_date = date("Y-m-d", $form_data["deactivation_date"]);
				$members_fee->comment = $form_data["comment"];
				
				$members_fee->save_throwable();
				
				$members_fee->transaction_commit();
				
				status::success('Tariff has been successfully ended.');
			}
			catch (Exception $e)
			{
				$members_fee->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - Cannot end tariff.', $e);
			}
			
			if (Path::instance()->uri(TRUE)->previous(0, 1) == 'phone_groups')
				$this->redirect('phone_groups/show', $members_fee->phone_group_id);
			else
				$this->redirect('show', $members_fee->id);
		}
		else
		{
			$title = __('End tariff of member'). ' ' . $members_fee->member->name;
			
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members'))
					->disable_translation()
					->link('members/show/'.$members_fee->member->id,
							$members_fee->member,
							$this->acl_check_view(
									'Members_Controller', 'members',
									$members_fee->member->id
							)
					)->enable_translation()
					->link('members_fees/show_by_member/' . $members_fee->member->id, 'Tariffs',
							$this->acl_check_view(
									'Members_Controller', 'fees',
									$members_fee->member->id
							)
					)->link('members_fees/show/' . $members_fee->id, $members_fee,
							$this->acl_check_view(
									'Members_Controller', 'fees',
									$members_fee->member->id
							)
					)->text('End');

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs;
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}

	/**
	 * Restores given tariff
	 * 
	 * @author Michal Kliment
	 * @param integer $members_fee_id
	 */
	public function restore($members_fee_id = NULL)
	{
		// bad parameter
		if (!$members_fee_id)
			Controller::warning(PARAMETER);

		$members_fee = new Members_fee_Model($members_fee_id);
		
		// record doesn't exist
		if (!$members_fee->id || $members_fee->fee->special_type_id == Fee_Model::MEMBERSHIP_INTERRUPT)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_edit('Members_Controller', 'fees', $members_fee->member_id))
			Controller::error (ACCESS);
			
		try
		{
			$members_fee->transaction_start();

			$is_appended = $members_fee
				->join('fees', 'members_fees.fee_id', 'fees.id')
				->where(array
				(
					'member_id' => $members_fee->member_id,
					'fees.type_id' => $members_fee->fee->type_id,
					'activation_date > ' => $members_fee->deactivation_date
				))
				->find_all()
				->count();

			if ($is_appended)
				throw new Exception("Cannot restore appended tariff.");
			
			$members_fee->deactivation_date = date::INFINITY_DATE;
			
			$members_fee->save_throwable();
			
			$members_fee->transaction_commit();
			
			status::success('Tariff has been successfully restored.');
		}
		catch (Exception $e)
		{
			$members_fee->transaction_rollback();
			Log::add_exception($e);
			status::error('Error - Cannot restore tariff.', $e);
		}
		
		if (Path::instance()->uri(TRUE)->previous(0, 1) == 'phone_groups')
			$this->redirect('phone_groups/show', $members_fee->phone_group_id);
		else
			$this->redirect('show', $members_fee->id);
	}

	/**
	 * Function to delete tariffs
	 * 
	 * @author Michal Kliment
	 * @param integer $members_fee_id
	 */
	public function delete ($members_fee_id = NULL)
	{
		// wrong parameter?
		if (!$members_fee_id || !is_numeric($members_fee_id))
			Controller::warning(PARAMETER);

		$members_fee = new Members_fee_Model($members_fee_id);

		// record doesnt'exist
		if (!$members_fee->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_delete('Members_Controller', 'fees', $members_fee->member->id))
			Controller::error(ACCESS);

		// read-only tariff cannot be edited
		if ($members_fee->fee->special_type_id == Fee_Model::MEMBERSHIP_INTERRUPT)
		{
			status::warning('Read-only tariff cannot be deleted.');
			url::redirect('members_fees/show_by_member/'.$members_fee->member_id);
		}
		
		$member_id = $members_fee->member_id;
		
		$phone_group_id = $members_fee->phone_group_id;
		
		try
		{
			$members_fee->transaction_start();
			
			// stores member to later redirect to list of his tariffs
			$member = new Member_Model($members_fee->member_id);
			
			// deletes tariff
			$members_fee->delete_throwable();
			
			Accounts_Controller::recalculate_member_fees(
				$member->get_credit_account()->id
			);	

			ORM::factory ('member')
				->reactivate_messages($member->id);
			
			$members_fee->transaction_commit();
			status::success('Tariff has been successfully deleted.');
		}
		catch (Exception $e)
		{
			$members_fee->transaction_rollback();
			Log::add_exception($e);
			status::error('Error - Cannot delete tariff.', $e);
		}

		if (Path::instance()->uri(TRUE)->previous(0, 1) == 'phone_groups')
			$this->redirect('phone_groups/show', $phone_group_id);
		else
			$this->redirect('show_by_member', $member_id);
	}
	
	/**
	 * Creates form for filter
	 * 
	 * @author Michal Kliment
	 * @return \Filter_form
	 */
	public static function create_filter_form($member = TRUE)
	{
		$filter_form = new Filter_form();

		$activation_state_filter = $filter_form->add('activation_state')
			->type('select')
			->values(Members_fee_Model::get_activation_states());
		
		if ($member)
		{
			$filter_form->add('member_name')
				->callback('json/member_name');
		}
		
		$filter_form->add('type')
			->type('select')
			->values(
				ORM::factory('enum_type')
					->get_values(Enum_type_Model::FEE_TYPE_ID)
			);
		
		$filter_form->add('amount')
			->label('Amount')
			->type('number');
		
		$filter_form->add('name');
		
		$filter_form->add('activation_date')
			->type('date');
		
		$filter_form->add('deactivation_date')
			->type('date');
		
		$filter_form->add('invoicing')
			->type('select')
			->values(arr::bool());
		
		$filter_form->add('invoicing_auto')
			->label('Automatic invoicing')
			->type('select')
			->values(arr::bool());
		
		$filter_form->add('invoicing_period')
			->type('select')
			->values(Members_fee_Model::get_invoicing_periods());
		
		$filter_form->add('invoicing_type')
			->type('select')
			->values(Members_fee_Model::get_invoicing_types());
		
		$filter_form->add('order_id')
			->label('Order2')
			->type('select')
			->values(ORM::factory('order')->select_list());
		
		return $filter_form;
	}

	/* ----------- CALLBACK FUNCTIONS --------------------------------------- */
	
	public function valid_fee ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$fee = new Fee_Model((int) $input->value);
		$member_id = (int) $this->input->post('member_id');
		
		if ($fee->id)
		{
			$activation_date = $this->input->post('activation_date');
			$deactivation_date = $this->input->post('deactivation_date');

			$members_fee_model = new Members_fee_Model();
			
			$where = array
			(
				'member_id' => $member_id,
				'fees.type_id' => $fee->type_id,
				'deactivation_date >= ' => $activation_date
			);

			if ($deactivation_date)
			{
				$where['activation_date <= '] = $deactivation_date;
			}
			
			if ($this->_members_fee)
			{
				$where["members_fees.id <> "] = $this->_members_fee->id;
			}

			$members_fees = $members_fee_model
				->join('fees', 'members_fees.fee_id', 'fees.id')
				->where($where)
				->find_all();

			if(count($members_fees))
			{
				$input->add_error('required', __('This member has already set up this fee type for this interval.'));
			}
		}
	}
	
	public function valid_activation_date ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$deactivation_time = strtotime($this->input->post('deactivation_date'));
		
		if ($deactivation_time && $input->value > $deactivation_time)
		{
			$input->add_error('required', __('Date of activation cannot be greater than date of deactivation.'));
		}
	}
	
	/**
	 * Adds fields of time-limited discount to given form
	 *
	 * @param Forge $form
	 * @param Members_fee_Model $members_fee Tariff to prefill values from
	 */
	private function _add_discount_fields(Forge $form, $members_fee = NULL)
	{
		$has_discount = ($members_fee && $members_fee->has_discount());

		$discount_group = $form->group('Discount');

		$discount_group->checkbox('discount')
			->checked($has_discount)
			->label('Time-limited discount');

		$discount_group->input('discount_amount')
			->label('Price after discount')
			->value($has_discount ? $members_fee->discount_amount : '')
			->rules('valid_numeric')
			->callback(array($this, 'valid_discount_amount'));

		$discount_group->dropdown('discount_end_type')
			->label('End of discount')
			->options(array
			(
				self::DISCOUNT_END_DATE		=> __('Exact date'),
				self::DISCOUNT_END_MONTHS	=> __('Length in months')
			))
			->selected(self::DISCOUNT_END_DATE);

		$discount_group->date('discount_end_date')
			->label('Discount valid until')
			->value($has_discount ? strtotime($members_fee->discount_end_date) : 0)
			->callback(array($this, 'valid_discount_end_date'));

		$discount_group->input('discount_months')
			->label('Discount length in months')
			->help('members_fees_discount_months')
			->callback(array($this, 'valid_discount_months'));
	}

	/**
	 * Sets time-limited discount of tariff from submitted form data.
	 * Activation date of tariff has to be already set.
	 *
	 * @param Members_fee_Model $members_fee
	 * @param array $form_data
	 */
	private function _set_discount(Members_fee_Model $members_fee, $form_data)
	{
		if (empty($form_data['discount']))
		{
			$members_fee->discount_amount = NULL;
			$members_fee->discount_end_date = NULL;
			return;
		}

		$members_fee->discount_amount = $form_data['discount_amount'];

		if ($form_data['discount_end_type'] == self::DISCOUNT_END_MONTHS)
		{
			$members_fee->discount_end_date = Members_fee_Model::calculate_discount_end_date(
				$members_fee->activation_date,
				$form_data['discount_months']
			);
		}
		else
		{
			$members_fee->discount_end_date = date('Y-m-d', $form_data['discount_end_date']);
		}
	}

	/**
	 * Callback function to validate price after discount
	 *
	 * @param object $input
	 */
	public function valid_discount_amount ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		if (!$this->input->post('discount'))
		{
			return;
		}

		if (!strlen(trim($input->value)))
		{
			$input->add_error('required', __('This field is required.'));
		}
		else if ($input->value < 0)
		{
			$input->add_error('required', __('Price after discount cannot be negative.'));
		}
	}

	/**
	 * Callback function to validate end date of discount
	 *
	 * @param object $input
	 */
	public function valid_discount_end_date ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		if (!$this->input->post('discount') ||
			$this->input->post('discount_end_type') != self::DISCOUNT_END_DATE)
		{
			return;
		}

		$activation_time = strtotime($this->input->post('activation_date'));

		if (!$input->value)
		{
			$input->add_error('required', __('This field is required.'));
		}
		else if ($activation_time && $input->value < $activation_time)
		{
			$input->add_error('required', __('End of discount cannot be before activation date.'));
		}
	}

	/**
	 * Callback function to validate length of discount in months
	 *
	 * @param object $input
	 */
	public function valid_discount_months ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		if (!$this->input->post('discount') ||
			$this->input->post('discount_end_type') != self::DISCOUNT_END_MONTHS)
		{
			return;
		}

		if (!preg_match('/^[0-9]+$/', trim($input->value)) || (int) $input->value < 1)
		{
			$input->add_error('required', __('Enter positive whole number of months.'));
		}
	}

	public function valid_deactivation_date ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$activation_time = strtotime($this->input->post('activation_date'));
		
		if ($input->value && $input->value < $activation_time)
		{
			$input->add_error('required', __('Date of deactivation cannot be smaller than date of activation.'));
		}
	}
	
	public function valid_speed_class ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$speed_class_id = (int) $input->value;
		
		$fee = new Fee_Model((int) $this->input->post('fee_id'));
		
		if (in_array($fee->type_id, explode(';', Settings::get('fee_types_internet'))) && !$speed_class_id)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}

	/**
	 * Validates value of connection type according to CTO
	 * 
	 * @author Michal Kliment
	 * @param object $input
	 */
	public function valid_cto_connection_type ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$cto_connection_type_id = (int) $input->value;
		
		$fee = new Fee_Model((int) $this->input->post('fee_id'));
		
		if (in_array($fee->type_id, explode(';', Settings::get('fee_types_internet'))) && !$cto_connection_type_id)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}
	
	public function valid_phone_group ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$phone_group_id = (int) $input->value;
		
		$member_id = (int) $this->input->post('member_id');
		$fee = new Fee_Model((int) $this->input->post('fee_id'));
		
		if (
			in_array(
				$fee->type_id,
				array
				(
					Settings::get('fee_type_vpn'),
					Settings::get('fee_type_voip')
				)
			) && !$phone_group_id
		)
		{
			$input->add_error('required', __('This field is required.'));
		}

		$phone_group = new Phone_group_Model($phone_group_id);

		if ($phone_group_id && $phone_group->member_id != $member_id)
		{
			$input->add_error('required', __('Phone group does not belong to given member.'));
		}
	}

	public function valid_contract ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$contract = new Contract_Model((int) $input->value);
		$member_id = (int) $this->input->post('member_id');

		if ($contract->id && $contract->member_id != $member_id)
		{
			$input->add_error('required', __('Contract does not belong to given member.'));
		}
	}
	
	public function valid_invoicing_period ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$invoicing = (int) $this->input->post('invoicing');
		
		$invoicing_period = (int) $input->value;
		
		if ($invoicing && !$invoicing_period)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}
	
	public function valid_due_days ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$invoicing = (int) $this->input->post('invoicing');
		
		$due_days = (int) $input->value;
		
		if ($invoicing && !$due_days)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}
	
	public function valid_invoicing_type ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$invoicing = (int) $this->input->post('invoicing');
		
		$invoicing_type = (int) $input->value;
		
		if ($invoicing)
		{
			if (!$invoicing_type)
			{
				$input->add_error('required', __('This field is required.'));
			}

			$fee_type_id = (int) $this->input->post('fee_type_id');

			if (
				in_array(
					$fee_type_id,
					array
					(
						Settings::get('fee_type_vpn'),
						Settings::get('fee_type_voip')
					)
				) && $invoicing_type == Members_fee_Model::TYPE_FORWARD
			)
			{
				$input->add_error('required', __('Forward invoicing is not possible with this fee type.'));
			}
		}
	}
	
	public function valid_invoicing_grouped_type ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$invoicing = (int) $this->input->post('invoicing');
		
		$invoicing_grouped_type = (int) $input->value;
		
		if ($invoicing && !$invoicing_grouped_type)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}
	
	/**
	 * Callback function to validate invoicing type
	 * 
	 * @author Jan Dubina
	 * @param object $input
	 */
	public function valid_type ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$provider_fees = array();
		
		foreach (Voip_sip_Model::get_providers() as $provider)
		{
			$settings = Voip_Settings::factory($provider);
			$settings->load_data(Settings::get('voip_settings_' . strtolower($provider)));
			
			if (!empty($settings->fee))
				$provider_fees[] = $settings->fee;
		}
		
		if (in_array($this->input->post('fee_id'), $provider_fees) &&
				$input->value == Members_fee_Model::TYPE_FORWARD)
			$input->add_error('required', __('Forward invoicing is not possible with VoIP tariffs.'));
	}
	
	/**
	 * Returns array of items to invoicing in given year and invoicing period number
	 * 
	 * @author Michal Kliment
	 * @param Members_fee_Model $members_fee
	 * @param integer $year
	 * @param integer $invoicing_period_number
	 * @param boolean $check_minimal_amount Return FALSE if total price is not
	 *                                      greater than minimal invoice amount
	 * @return string
	 */
	public static function get_items_to_invoicing(
		Members_fee_Model $members_fee,
		$year,
		$invoicing_period_number,
		$check_minimal_amount = TRUE
	)
	{
		if (!$members_fee->invoicing)
			return FALSE;
			
		static $fees = array();
		static $vat_rates = array();
		static $invoice_item_model = NULL;
		static $phone_invoice_user_model = NULL;
		static $vat_rate_model = NULL;
		
		$items = array();
		
		// models are used only for queries, so they are created only once
		// (it is called for each invoicing period of each tariff)
		if ($invoice_item_model === NULL)
		{
			$invoice_item_model = new Invoice_item_Model();
			$phone_invoice_user_model = new Phone_invoice_user_Model();
			$vat_rate_model = new Vat_rate_Model();
		}
		
		if (!array_key_exists($members_fee->fee_id, $fees))
		{
			$fees[$members_fee->fee_id] = array
			(
				'name' => $members_fee->fee->name,
				'type_id' => $members_fee->fee->type_id,
				'vat_rate_type' => $members_fee->fee->vat_rate_type
			);
		}
		
		$fee_name = $fees[$members_fee->fee_id]['name'];
		$fee_type_id = $fees[$members_fee->fee_id]['type_id'];
		$vat_rate_type = $fees[$members_fee->fee_id]['vat_rate_type'];
		
		$is_iptv_skylink = (
			Settings::get('iptv_skylink_enabled') &&
			$fee_type_id == Settings::get('fee_type_iptv_skylink')
		);
		
		$invoicing_period_months = $members_fee->get_invoicing_period_months(
			$year,
			$invoicing_period_number
		);
		
		$data = array
		(
			Invoice_item_Model::TYPE_MEMBERS_FEE => array(),
			Invoice_item_Model::TYPE_PHONE_INVOICE => array(),
			Invoice_item_Model::TYPE_MINIMAL_FULFILMENT => array()
		);
		
		$fee_months = array();
		
		foreach ($invoicing_period_months as $month => $month_data)
		{
			foreach ($data as $type => $type_data)
			{
				if (!array_key_exists($vat_rate_type, $data[$type]))
					$data[$type][$vat_rate_type] = array();
			}
			
			if (!array_key_exists($vat_rate_type, $vat_rates))
			{
				$vat_rates[$vat_rate_type] = [];
			}
			
			if (!array_key_exists($month_data['start_date'], $vat_rates[$vat_rate_type]))
			{
				$vat_rates[$vat_rate_type][$month_data['start_date']] = $vat_rate_model->get_active_vat_rate_id(
					$vat_rate_type,
					$month_data['start_date']
				);
			}
		
			$vat_rate_id = $vat_rates[$vat_rate_type][$month_data['start_date']];
		
			$price = $members_fee->get_price_for_days(
				$month,
				$year,
				$month_data['days_count'],
				$month_data['start_date'],
				$month_data['end_date']
			);
			
			// IPTV Skylink
			if ($is_iptv_skylink)
			{
				$skylink_api = IPTV_Skylink_API::instance(
					Settings::get('iptv_skylink_certificate'),
					Settings::get('iptv_skylink_username'),
					Settings::get('iptv_skylink_password'),
					Settings::get('iptv_skylink_partner_hash')
				);

				$price += $skylink_api->get_billed_price(
					$members_fee->member_id,
					$month_data['start_date'],
					$month_data['end_date']
				);
			}
			
			$invoiced_price = (float) $invoice_item_model->get_invoiced_price(
				$members_fee->member_id,
				$fee_type_id,
				$month_data["start_date"],
				$month_data["end_date"]
			);
			
			// items are created after all months are known (see below)
			$fee_months[$month] = array
			(
				'price'			=> $price,
				'invoiced_price'	=> $invoiced_price,
				'vat_rate_id'	=> $vat_rate_id,
				'start_date'	=> $month_data['start_date'],
				'end_date'		=> $month_data['end_date']
			);
		
			if ($members_fee->phone_group_id)
			{
				$price = 0;
				
				$phone_invoice_users = $phone_invoice_user_model->get_items_to_invoicing(
					$members_fee->id,
					$month_data['start_date'],
					$month_data['end_date']
				);
				
				if (!count($phone_invoice_users))
					return FALSE;
		
				foreach ($phone_invoice_users as $phone_invoice_user)
				{
					if ($fee_type_id == Settings::get('fee_type_vpn'))
					{
						if ($phone_invoice_user->vat_rate_type != Vat_rate_Model::ZERO_RATE)
							$name = Settings::get('vpn_invoicing_telecommunication_services_text');
						else
							$name = Settings::get('vpn_invoicing_thirdparty_services_text');
					}
					elseif ($fee_type_id == Settings::get('fee_type_voip'))
					{
						$name = Settings::get('voip_invoicing_text');
					}
		
					if ($members_fee->invoicing_with_number)
						$name .= ' ' .$phone_invoice_user->number;
						
					if (!array_key_exists($phone_invoice_user->vat_rate_type, $data[Invoice_item_Model::TYPE_PHONE_INVOICE]))
						$data[Invoice_item_Model::TYPE_PHONE_INVOICE][$phone_invoice_user->vat_rate_type] = array();
		
					if (!array_key_exists($name, $data[Invoice_item_Model::TYPE_PHONE_INVOICE][$phone_invoice_user->vat_rate_type]))
						$data[Invoice_item_Model::TYPE_PHONE_INVOICE][$phone_invoice_user->vat_rate_type][$name] = array();
		
					$data[Invoice_item_Model::TYPE_PHONE_INVOICE][$phone_invoice_user->vat_rate_type][$name][] = arr::to_object(array
					(
						'account_assignment_id' => $members_fee->account_assignment_id,
						'order_id' => $members_fee->order_id,
						'fee_type_id' => $fee_type_id,
						'type' => Invoice_item_Model::TYPE_PHONE_INVOICE,
						'start_date' => $month_data['start_date'],
						'end_date' => $month_data['end_date'],
						'name' => $name,
						'quantity' => 1,
						'service' => TRUE,
						'price' => $phone_invoice_user->price,
						'vat_rate_id' => $phone_invoice_user->vat_rate_id,
						'months' => array($month),
						'phone_invoice_users' => array($phone_invoice_user->id)
					), 'stdClass', FALSE);
		
					$price += $phone_invoice_user->price;
				}
		
				$minimal_fulfilment_debt = ($members_fee->minimal_fulfilment_amount - $price);
				
				if ($minimal_fulfilment_debt > 0)
				{
					$name = Settings::get('invoice_minimal_fulfilment_debt_text');
					
					$data[Invoice_item_Model::TYPE_MINIMAL_FULFILMENT][$vat_rate_type][$name][] = arr::to_object(array
					(
						'account_assignment_id' => $members_fee->account_assignment_id,
						'order_id' => $members_fee->order_id,
						'fee_type_id' => $fee_type_id,
						'type' => Invoice_item_Model::TYPE_MINIMAL_FULFILMENT,
						'start_date' => $month_data['start_date'],
						'end_date' => $month_data['end_date'],
						'name' => $name,
						'quantity' => 1,
						'service' => TRUE,
						'price' => $minimal_fulfilment_debt,
						'vat_rate_id' => $vat_rate_id,
						'months' => array($month),
						'phone_invoice_users' => array()
					), 'stdClass', FALSE);
				}
			}
		}
		
		if (count($fee_months))
		{
			self::add_members_fee_items(
				$data[Invoice_item_Model::TYPE_MEMBERS_FEE][$vat_rate_type],
				$fee_months,
				$members_fee,
				$fee_type_id,
				$fee_name
			);
		}
		
		$total_price = 0;
		
		// transform to 1-dimensional array
		foreach ($data as $type => $data)
		{
			foreach ($data as $vat_rate => $data)
			{
				foreach ($data as $name => $data)
				{
					if ($members_fee->invoicing_grouped)
					{
						while (count($data))
						{
							$item = array_shift($data);
		
							foreach ($data as $i => $another_item)
							{
								if ($item->end_date == $another_item->end_date ||
									date::append_days($item->end_date, 1) == $another_item->start_date)
								{
									$item->end_date = $another_item->end_date;
									$item->price += $another_item->price;
		
									$item->months = array_unique(
										array_merge(
											$item->months,
											$another_item->months
										)
									);
		
									$item->phone_invoice_users = array_unique(
										array_merge(
											$item->phone_invoice_users,
											$another_item->phone_invoice_users
										)
									);
		
									unset($data[$i]);
								}
							}
		
							$total_price += $item->price;
		
							$items[] = $item;
						}
					}
					else
					{
						foreach ($data as $item)
						{
							$total_price += $item->price;
		
							$items[] = $item;
						}
					}
				}
			}
		}
		
		// not greater than minimal amount of invoice of tariff, credit notes
		// (negative invoices) are never generated
		if ($check_minimal_amount &&
			round($total_price, 2) <= max(0, (float) $members_fee->minimal_invoice_amount))
			return FALSE;
		
		foreach ($items as $i => $item)
		{
			// append year and month(s) to name
			if ($members_fee->invoicing_with_date)
			{
				$item->name .= " (" .$year . "/" . min($item->months);
		
				if (count($item->months) > 1)
					$item->name .= "-" . max($item->months);
		
				$item->name .= ")";
			}
		
			unset ($item->months);
		
			$items[$i] = $item;
		}
		
		return $items;
	}

	/**
	 * Adds tariff items of months of invoicing period to items to invoicing.
	 *
	 * Month without invoiced price gets item with its price. Already
	 * invoiced price is subtracted from price of month and the difference
	 * is invoiced as compensation. Invoiced items which do not match months
	 * (grouped items for more months) are split to months by days with
	 * rounding, so the differences of months are not zero although nothing
	 * has been changed and their sum differs from zero by rounding. So
	 * compensations of consecutive invoiced months are not invoiced if their
	 * sum is not greater than possible error of rounding (0.01 per month).
	 *
	 * @param array $items Items grouped by names (VAT rate of tariff)
	 * @param array $fee_months Month => price, invoiced_price, vat_rate_id,
	 *                          start_date, end_date
	 * @param Members_fee_Model $members_fee
	 * @param integer $fee_type_id
	 * @param string $fee_name
	 */
	private static function add_members_fee_items(
		&$items, $fee_months, $members_fee, $fee_type_id, $fee_name)
	{
		// split months to runs of consecutive months with and without
		// invoiced price
		$runs = array();
		$run = NULL;
		$last_end_date = NULL;

		foreach ($fee_months as $month => $fee_month)
		{
			$invoiced = (bool) $fee_month['invoiced_price'];

			if ($run === NULL || $run['invoiced'] != $invoiced ||
				date::append_days($last_end_date, 1) != $fee_month['start_date'])
			{
				if ($run !== NULL)
				{
					$runs[] = $run;
				}

				$run = array
				(
					'invoiced'	=> $invoiced,
					'months'	=> array()
				);
			}

			$last_end_date = $fee_month['end_date'];
			$run['months'][$month] = $fee_month;
		}

		if ($run !== NULL)
		{
			$runs[] = $run;
		}

		$compensation_name = Settings::get('invoicing_compensation_text');

		foreach ($runs as $run)
		{
			if ($run['invoiced'])
			{
				$compensation = 0;

				foreach ($run['months'] as $fee_month)
				{
					$compensation += $fee_month['price'] - $fee_month['invoiced_price'];
				}

				// only differences of rounding
				if (abs($compensation) <= 0.01 * count($run['months']) + 0.000001)
				{
					continue;
				}
			}

			foreach ($run['months'] as $month => $fee_month)
			{
				$price = $fee_month['price'] - $fee_month['invoiced_price'];

				if ($price)
				{
					self::add_members_fee_item(
						$items, $members_fee, $fee_type_id,
						$fee_month['invoiced_price'] ? $compensation_name : $fee_name,
						$price, $fee_month['vat_rate_id'],
						$fee_month['start_date'], $fee_month['end_date'],
						array($month)
					);
				}
			}
		}
	}

	/**
	 * Adds tariff item to items to invoicing grouped by names
	 *
	 * @see add_members_fee_items()
	 */
	private static function add_members_fee_item(
		&$items, $members_fee, $fee_type_id, $name, $price, $vat_rate_id,
		$start_date, $end_date, $months)
	{
		if (!array_key_exists($name, $items))
			$items[$name] = array();

		$items[$name][] = arr::to_object(array
		(
			'account_assignment_id' => $members_fee->account_assignment_id,
			'order_id' => $members_fee->order_id,
			'fee_type_id' => $fee_type_id,
			'type' => Invoice_item_Model::TYPE_MEMBERS_FEE,
			'start_date' => $start_date,
			'end_date' => $end_date,
			'name' => $name,
			'quantity' => 1,
			'service' => TRUE,
			'price' => $price,
			'vat_rate_id' => $vat_rate_id,
			'months' => $months,
			'phone_invoice_users' => array()
		), 'stdClass', FALSE);
	}
	
	/**
	 * Recalculates invoices of all invoiced tariffs of member from given year:
	 * tariff items of unsent automatically generated invoices are generated
	 * again according to current setting of tariffs and differences
	 * of already sent invoices are invoiced as compensations.
	 *
	 * @param integer $member_id
	 */
	public function recalculate_invoices($member_id = NULL)
	{
		// bad parameter
		if (!$member_id || !is_numeric($member_id))
			Controller::warning(PARAMETER);

		$member = new Member_Model($member_id);

		// member doesn't exist
		if (!$member->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_new('Invoices_Controller', 'invoices', $member->id) ||
			!$this->acl_check_delete('Invoices_Controller', 'invoices', $member->id))
		{
			Controller::error(ACCESS);
		}

		$current_year = (int) date('Y');
		$first_year = $current_year - 1;

		foreach (ORM::factory('members_fee')->where('member_id', $member->id)->find_all() as $members_fee)
		{
			if ($members_fee->invoicing &&
				$members_fee->activation_date != '0000-00-00')
			{
				$first_year = min(
					$first_year,
					(int) date('Y', strtotime($members_fee->activation_date))
				);
			}
		}

		$years = array();

		for ($year = $current_year; $year >= $first_year; $year--)
		{
			$years[$year] = $year;
		}

		$form = new Forge();

		$form->group('Recalculate invoices');

		$form->dropdown('from_year')
			->label('Recalculate from year')
			->options($years)
			->selected($current_year - 1)
			->rules('required')
			->help(help::hint('members_fees_recalculate_invoices'));

		$form->submit('Recalculate');

		if ($form->validate())
		{
			$form_data = $form->as_array();

			try
			{
				$stats = self::worker_recalculate_invoices(
					((int) $form_data['from_year']) . '-01-01',
					$member->id
				);

				status::success(
					'Invoices have been recalculated: %d unsent invoices updated, ' .
					'%d invoices with new items, %d empty invoices deleted.',
					TRUE,
					array
					(
						$stats['updated'],
						$stats['generated'],
						$stats['deleted']
					)
				);
			}
			catch (Exception $e)
			{
				if ($e->getCode() == Invoices_Controller::INVOICING_LOCKED)
				{
					status::warning($e->getMessage(), FALSE);
				}
				else
				{
					Log::add_exception($e);
					status::error('Error - cannot recalculate invoices.', $e);
				}
			}

			$this->redirect('invoices/show_by_member/' . $member->id);
		}
		else
		{
			$title = __('Recalculate invoices');

			$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->disable_translation()
				->link('members/show/' . $member->id,
						$member,
						$this->acl_check_view(
								'Members_Controller', 'members',
								$member->id
						)
				)->enable_translation()
				->link('invoices/show_by_member/' . $member->id, 'Issued invoices',
						$this->acl_check_view(
								'Invoices_Controller', 'invoices',
								$member->id
						)
				)->text('Recalculate invoices');

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs;
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}

	/**
	 * Recalculates invoices of invoiced tariffs of given member (or of all
	 * members) from given date (has to be the first day of a year, invoicing
	 * periods are aligned to years). For each member:
	 *
	 * 1. Tariff items starting from given date are removed from unsent
	 *    automatically generated invoices of member.
	 * 2. For every invoicing period of tariff from given date until the end
	 *    of the last period which has been already invoiced, items are
	 *    generated again (already invoiced price is subtracted, so the
	 *    differences of sent invoices become compensations). Items of period
	 *    are not invoiced if their sum is not greater than minimal amount
	 *    of invoice of tariff (or zero) as in automatic invoicing. They are
	 *    appended to the unsent invoice with the same VAT date or a new
	 *    invoice is created.
	 * 3. Unsent invoices which remained empty are deleted.
	 *
	 * Error of one member does not stop recalculation of other members,
	 * IDs of failed members are returned in stats (error of single member
	 * is thrown).
	 *
	 * @param string $from_date Y-m-d
	 * @param integer $member_id Member to recalculate, NULL for all members
	 * @param callable $progress Called with count of processed members and
	 *                           count of all members (after each member)
	 * @return array Counts of recalculated members, updated, generated
	 *               and deleted invoices and errors of failed members
	 *               (member ID => error message)
	 */
	public static function worker_recalculate_invoices(
		$from_date, $member_id = NULL, $progress = NULL)
	{
		$invoice_item_model = new Invoice_item_Model();

		$stats = array
		(
			'members'	=> 0,
			'updated'	=> 0,
			'generated'	=> 0,
			'deleted'	=> 0,
			'failed'	=> array()
		);

		// members with invoiced tariffs
		$member_ids = array();

		$result = Database::instance()->query("
			SELECT DISTINCT member_id
			FROM members_fees
			WHERE
				invoicing = 1
				AND invoicing_period > 0
				AND deactivation_date >= ?
				AND activation_date <> '0000-00-00'
				" . ($member_id ? 'AND member_id = ' . intval($member_id) : '') . "
			ORDER BY member_id
		", array($from_date));

		foreach ($result as $row)
		{
			$member_ids[] = (int) $row->member_id;
		}

		if (!count($member_ids))
		{
			return $stats;
		}

		// does not run at the same time as another recalculation or
		// automatic invoicing
		Invoices_Controller::lock_invoicing();

		$members_count = count($member_ids);
		$processed_count = 0;

		if ($progress)
		{
			call_user_func($progress, 0, $members_count);
		}

		try
		{
			// members are processed in chunks (memory is not filled
			// by data of all members)
			foreach (array_chunk($member_ids, self::RECALCULATE_CHUNK_SIZE) as $chunk)
			{
				// tariffs to recalculate grouped by members
				$members_fees = array();

				$chunk_members_fees = ORM::factory('members_fee')
					->where(array
					(
						'invoicing'				=> TRUE,
						'deactivation_date >='	=> $from_date,
						'activation_date <>'	=> '0000-00-00'
					))
					->in('member_id', $chunk)
					->find_all();

				foreach ($chunk_members_fees as $members_fee)
				{
					if ($members_fee->invoicing_period)
					{
						$members_fees[$members_fee->member_id][] = $members_fee;
					}
				}

				// end of the last already invoiced period of each fee type
				// of members (including unsent invoices whose items are
				// generated again)
				$last_invoiced_dates = $invoice_item_model->get_last_invoiced_dates($chunk);

				// tariff items of unsent automatically generated invoices which
				// are generated again
				$unsent_items = $invoice_item_model->get_unsent_members_fee_items(
					$from_date, $chunk
				);

				// invoiced prices are computed from cache which does not
				// contain items of unsent invoices which are generated again
				// (so it is not changed by recalculation of any member)
				$invoice_item_model->load_invoiced_items_cache($from_date, $chunk, TRUE);

				foreach ($chunk as $chunk_member_id)
				{
					try
					{
						if (isset($members_fees[$chunk_member_id]))
						{
							$member_stats = self::recalculate_member_invoices(
								new Member_Model($chunk_member_id),
								$members_fees[$chunk_member_id],
								$from_date,
								isset($last_invoiced_dates[$chunk_member_id]) ?
										$last_invoiced_dates[$chunk_member_id] : array(),
								isset($unsent_items[$chunk_member_id]) ?
										$unsent_items[$chunk_member_id] : array()
							);

							foreach ($member_stats as $key => $value)
							{
								$stats[$key] += $value;
							}
						}

						$stats['members']++;
					}
					catch (Exception $e)
					{
						if ($member_id)
						{
							throw $e;
						}

						Log::add_exception($e);

						$stats['failed'][$chunk_member_id] = $e->getMessage();
					}

					if ($progress)
					{
						call_user_func($progress, ++$processed_count, $members_count);
					}
				}

				Invoice_item_Model::clear_invoiced_items_cache();

				unset($members_fees, $chunk_members_fees, $last_invoiced_dates, $unsent_items);
			}
		}
		catch (Exception $e)
		{
			Invoice_item_Model::clear_invoiced_items_cache();
			Invoices_Controller::unlock_invoicing();

			throw $e;
		}

		Invoices_Controller::unlock_invoicing();

		return $stats;
	}


	/**
	 * Recalculates invoices of given tariffs of member, see
	 * worker_recalculate_invoices()
	 *
	 * @param Member_Model $member
	 * @param array $members_fees Invoiced tariffs of member
	 * @param string $from_date Y-m-d
	 * @param array $last_invoiced_dates Fee type ID => end of the last
	 *                                   invoiced tariff item
	 * @param array $unsent_items Items of unsent invoices to generate again
	 * @return array Counts of updated, generated and deleted invoices
	 */
	private static function recalculate_member_invoices(
		Member_Model $member, $members_fees, $from_date,
		$last_invoiced_dates, $unsent_items)
	{
		$stats = array
		(
			'updated'	=> 0,
			'generated'	=> 0,
			'deleted'	=> 0
		);

		$fee_types = array();

		foreach ($members_fees as $members_fee)
		{
			$fee_types[$members_fee->fee->type_id] = TRUE;
		}

		// items of already invoiced periods are generated first (invoiced
		// prices are taken from cache which does not contain items of
		// unsent invoices which are removed below)
		$data = array();

		foreach ($members_fees as $members_fee)
		{
			$fee_type_id = $members_fee->fee->type_id;

			$to_date = isset($last_invoiced_dates[$fee_type_id]) ?
					$last_invoiced_dates[$fee_type_id] : NULL;

			// nothing has been invoiced yet
			if (empty($to_date) || $to_date < $from_date)
			{
				continue;
			}

			$invoicing_periods = date::invoicing_periods(
				$members_fee->invoicing_period,
				$members_fee->invoicing_type,
				$members_fee->activation_date,
				$members_fee->deactivation_date,
				$from_date,
				$to_date
			);

			foreach ($invoicing_periods as $invoicing_period)
			{
				$items = self::get_items_to_invoicing(
					$members_fee,
					$invoicing_period['year'],
					$invoicing_period['number'],
					FALSE
				);

				if ($items === FALSE)
				{
					continue;
				}

				$date_vat = $members_fee->get_vat_date(
					$invoicing_period['year'],
					$invoicing_period['number']
				);

				// only tariff items are recalculated
				$period_items = array();
				$period_price = 0;

				foreach ($items as $item)
				{
					if ($item->type == Invoice_item_Model::TYPE_MEMBERS_FEE)
					{
						$period_items[] = $item;
						$period_price += $item->price;
					}
				}

				// as automatic invoicing: items of period are not invoiced if
				// their sum is not greater than minimal amount of invoice
				// of tariff (credit notes are never generated)
				if (round($period_price, 2) <= max(0, (float) $members_fee->minimal_invoice_amount))
				{
					continue;
				}

				foreach ($period_items as $item)
				{
					if (!array_key_exists($date_vat, $data))
					{
						$data[$date_vat] = array
						(
							'items'		=> array(),
							'due_days'	=> $members_fee->due_days
						);
					}

					$data[$date_vat]['items'][] = $item;
				}
			}
		}

		// all changes of member are done in one transaction (nothing is
		// changed if any of them fails)
		$transaction = new Invoice_item_Model();

		try
		{
			$transaction->transaction_start();

			// 1. remove tariff items from unsent automatically generated
			//    invoices
			$touched_invoice_ids = array();

			foreach ($unsent_items as $unsent_item)
			{
				if (!isset($fee_types[$unsent_item->fee_type_id]))
				{
					continue;
				}

				$invoice_item = new Invoice_item_Model($unsent_item->id);

				Transfer_Model::delete_transfers_for_invoice_item($invoice_item);

				$invoice_item->delete_throwable();

				$touched_invoice_ids[$unsent_item->invoice_id] = $unsent_item->invoice_id;
			}

			$stats['updated'] = count($touched_invoice_ids);

			// 2. add generated items to unsent invoices or to new ones
			$date_inv = date('Y-m-d');

			foreach ($data as $date_vat => $vat_date_data)
			{
				$invoice = Invoices_Controller::worker_generate_invoice(
					$member,
					$vat_date_data['items'],
					Settings::get('automatic_invoicing_issuer'),
					$date_inv,
					date::append_days($date_inv, (int) $vat_date_data['due_days']),
					$date_vat,
					Settings::get('invoice_text'),
					'',
					NULL,
					NULL,
					NULL,
					NULL,
					FALSE
				);

				if (!array_key_exists($invoice->id, $touched_invoice_ids))
				{
					$stats['generated']++;
				}

				unset($touched_invoice_ids[$invoice->id]);
			}

			// 3. delete emptied unsent invoices, update rounding of the others
			foreach ($touched_invoice_ids as $invoice_id)
			{
				$invoice = new Invoice_Model($invoice_id);

				if (count($invoice->invoice_items))
				{
					Transfer_Model::update_rounding_transfer_for_invoice($invoice);
				}
				else
				{
					Transfer_Model::delete_rounding_transfer_for_invoice($invoice);

					$invoice->delete_throwable();

					$stats['updated']--;
					$stats['deleted']++;
				}
			}

			$transaction->transaction_commit();
		}
		catch (Exception $e)
		{
			$transaction->transaction_rollback();

			throw $e;
		}

		return $stats;
	}

	/**
	 * Generates invoice and invoice items for given tariff, year and invoicing period number
	 * 
	 * @author Michal Kliment
	 * @param type $members_fee_id
	 * @param type $year
	 * @param type $invoicing_period_number
	 */
	public function generate_invoice($members_fee_id = NULL, $year = NULL, $invoicing_period_number = NULL)
	{
		// bad parameters
		if (!$members_fee_id || !$year || !$invoicing_period_number)
			Controller::warning (PARAMETER);
		
		$members_fee = new Members_fee_Model($members_fee_id);
		
		// record doesn't exist
		if (!$members_fee->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_new('Invoices_Controller', 'invoices', $members_fee->member_id))
			Controller::error (ACCESS);
		
		$date_inv = date('Y-m-d');

		$date_due = date::append_days(
			$date_inv,
			$members_fee->due_days
		);
		
		$sequences = array
		(
			NULL => '----- ' . __('Select sequence') . ' -----'
		) + ORM::factory('sequence')
			->where(array
			(
				'active' => TRUE,
				'type' => Sequence_Model::TYPE_INVOICE
			))
			->select_list();
			
		$bank_accounts = array
		(
			NULL => '----- ' . __('Select account') . ' -----'
		) + ORM::factory('bank_account')
			->where('member_id', Member_Model::ASSOCIATION)
			->select_list();
		
		$account_assignments = array
		(
			NULL => '----- ' . __('Select account assignment') . ' -----'
		) + ORM::factory('account_assignment')->select_list();
		
		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();
		
		$users = array
		(
			NULL => '----- ' . __('Select user') . ' -----'
		) + ORM::factory('user')->select_list_grouped();
		
		$interval_times = $members_fee->get_invoicing_period_interval_times(
			$year,
			$invoicing_period_number
		);
		
		$note = "";
		
		if ($members_fee->contract->id &&
			$members_fee->contract->auto_switch_to_indefinite &&
			$members_fee->contract->is_ending_in_interval(
				$interval_times['start_time'],
				$interval_times['end_time']
			))
		{
			$note = text::object_format(
				$members_fee->contract->get_with_pretty_dates(),
				Settings::get('invoice_warning_contract_end_text')
			);
		}
		
		if ($members_fee->fee->note)
			$note .= ($note ? "\n\n" : "") . $members_fee->fee->note;
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$form->dropdown('sequence_id')
			->options($sequences)
			->label('sequence')
			->class('combobox');
			
		$form->dropdown('bank_account_id')
			->options($bank_accounts)
			->label('Bank account')
			->class('combobox');
		
		$form->dropdown('account_assignment_id')
			->options($account_assignments)
			->selected($members_fee->account_assignment_id)
			->label('Account assignment')
			->class('combobox');
		
		$form->dropdown('order_id')
			->options($orders)
			->selected($members_fee->order_id)
			->label('Order2')
			->class('combobox');
		
		$form->date('date_inv')
			->value(strtotime($date_inv))
			->label('Date of issue')
			->rules('required');
		
		$form->date('date_due')
			->value(strtotime($date_due))
			->label('Due date')
			->rules('required');
		
		$form->date('date_vat')
			->value(
				strtotime(
					$members_fee->get_vat_date(
						$year,
						$invoicing_period_number
					)
				)
			)
			->label('Date vat')
			->rules('required');
		
		$form->dropdown('user_id')
			->options($users)
			->selected(Settings::get('automatic_invoicing_issuer'))
			->rules('required')
			->label('Issued by')
			->class('combobox');
		
		$form->textarea('text')
			->value(Settings::get('invoice_text'))
			->rules('required')
			->style('width: 500px; height: 150px;');
		
		$form->textarea('note')
			->label('Note')
			->value($note)
			->style('width: 500px; height: 150px;');
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$items = self::get_items_to_invoicing(
				$members_fee,
				$year,
				$invoicing_period_number
			);
			
			if ($items !== FALSE)
			{			
				try
				{
					$invoice = Invoices_Controller::worker_generate_invoice(
						$members_fee->member,
						$items,
						$form_data['user_id'],
						date('Y-m-d', $form_data['date_inv']),
						date('Y-m-d', $form_data['date_due']),
						date('Y-m-d', $form_data['date_vat']),
						$form_data['text'],
						$form_data['note'],
						$form_data['sequence_id'],
						$form_data['bank_account_id'],
						$form_data['account_assignment_id'],
						$form_data['order_id']
					);

					status::success(
						'Invoice with number %s has been successfully generated To view it, click %s.',
						TRUE,
						array
						(
							$invoice->invoice_nr,
							html::anchor('invoices/show/'.$invoice->id, __('here'))
						)
					);
				}
				catch (Exception $e)
				{
					status::error('Error - Cannot generate invoice.', $e);
				}
			}
			else
			{
				status::warning('Cannot generate invoice: there are no items to invoicing.');
			}

			$this->redirect('members_fees/show/'.$members_fee_id);
		}
		else
		{
			$title = __('Generate invoice for tariff');
			
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members'))
					->disable_translation()
					->link('members/show/'.$members_fee->member->id,
							$members_fee->member,
							$this->acl_check_view(
									'Members_Controller', 'members',
									$members_fee->member->id
							)
					)->enable_translation()
					->link('members_fees/show_by_member/' . $members_fee->member->id, 'Tariffs',
							$this->acl_check_view(
									'Members_Controller', 'fees',
									$members_fee->member->id
							)
					)->link('members_fees/show/' . $members_fee->id, $members_fee,
							$this->acl_check_view(
									'Members_Controller', 'fees',
									$members_fee->member->id
							)
					)->text('Generate invoice');

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs;
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}

	
	/**
	 * Callback function to validate ip address input
	 *
	 * @author Jakub Juracka
	 * @param type $input
	 */
	public function valid_ip_address ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		if (!isset($_POST['ip_address']) || empty($_POST['ip_address']))
		{
			return;
		}

		$ip_address = $_POST['ip_address'];

		if (!preg_match('/^(?:[0-9]{1,3}\.){3}[0-9]{1,3}$/', $ip_address))
		{
			$input->add_error('required', __('Invalid IP address.'));
		}
	}
}
