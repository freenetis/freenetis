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
 * Handles double-entry transfers and special actions 
 * with transfers like deducting fees etc.
 * 
 * @author Jiri Svitak
 * @package Controller
 */
class Transfers_Controller extends Controller
{
	/**
	 * Constructor, only test if finance is enabled
	 */
	public function __construct()
	{		
		parent::__construct();
		
		if (!Settings::get('finance_enabled'))
		{
			self::error(ACCESS);
		}
	}
	
	/**
	 * By default, it redirects user to day book - list of all double-entry transfers.
	 * 
	 * @author Jiri Svitak
	 * @return unknown_type
	 */
	public function index()
	{
		url::redirect('transfers/show_all');
	}

	/**
	 * It shows all double-entry transfers. They are shown in day book.
	 * 
	 * @author Jiri Svitak
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 */
	public function show_all(
			$limit_results = 50, $order_by = 'datetime',
			$order_by_direction = 'desc', $page_word = null, $page = 1)
	{
		if (!$this->acl_check_view('Accounts_Controller', 'transfers'))
		{
			self::error(ACCESS);
		}

		// get new selector
		if (is_numeric($this->input->post('record_per_page')))
		{
			$limit_results = (int) $this->input->post('record_per_page');
		}

		// parameters control
		$allowed_order_type = array
		(
			'id', 'oa_name', 'da_name', 'oa_attribute', 'da_attribute',
			'datetime', 'text', 'amount'
		);
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
		{
			$order_by = 'id';
		}

		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'desc';
		}

		// there are two groups of transfers
		$arr_groups[Transfer_Model::OUTER_TRANSFERS] = __('Outer transfers');
		$arr_groups[Transfer_Model::INNER_TRANSFERS] = __('Inner transfers');
		
		// Create filter form
		$filter_form = new Filter_form();
		
		$filter_form->add('oa_name')
				->label('Origin account')
				->callback('json/bank_account_name');
		
		$filter_form->add('datetime')
				->label('Date and time')
				->type('date')
				->default(Filter_form::OPER_GREATER_OR_EQUAL, date('Y-m-d', time() - 3600*24*7));
		
		$filter_form->add('da_name')
				->label('Destination account')
				->callback('json/bank_account_name');
		
		$filter_form->add('amount')
				->label('Amount')
				->type('number');
		
		$filter_form->add('text');
		
		$filter_form->add('transfer')
				->label('Group')
				->type('select')
				->values($arr_groups);
		
		// model
		$model_transfer = new Transfer_Model();
		$total_transfers = $model_transfer->count_all_transfers(
				$filter_form->as_sql(array('datetime', 'amount', 'text')),
				$filter_form->as_sql(array('oa_name', 'da_name', 'transfer'))
		);
		
		if (($sql_offset = ($page - 1) * $limit_results) > $total_transfers)
		{
			$sql_offset = 0;
		}

		$alltransfers = $model_transfer->get_all_transfers(
				$sql_offset, (int) $limit_results, $order_by,
				$order_by_direction,
				$filter_form->as_sql(array('datetime', 'amount', 'text')),
				$filter_form->as_sql(array('oa_name', 'da_name', 'transfer'))
		);
		
		$headline = __('Day book');
		
		$grid = new Grid(url_lang::base() . 'transfers', null, array
		(
			'use_paginator'				=> true,
			'use_selector'				=> true,
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min'				=> 50,
			'selector_max_multiplier'	=> 10,
			'base_url'					=> Config::get('lang') . '/transfers/show_all/'
										. $limit_results . '/' . $order_by . '/' . $order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> $total_transfers,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));
		
		if ($this->acl_check_edit('Accounts_Controller', 'transfers'))
		{
			$deduct_day = (Settings::get('deduct_day') + 1) % 32;
			$link_opt = array();
			
			// automaticall deduction
			if (Settings::get('deduct_fees_automatically_enabled'))
			{
				$auto_m = 'Automatically deduction is enabled, this operation ' .
						'should be use only if automatical deduction has failed.';
				$link_opt = array
				(
					'title'	=> __($auto_m),
					'class'	=> 'deprecated help'
				);
			}
			
			$grid->add_new_button(
					'transfers/add', __('Add new transfer'),
					array(), help::hint('add_new_transfer')
			);
			
			$grid->add_new_button(
					'transfers/deduct_member_fees', __('Deduction of member fees'),
					$link_opt + array('class' => 'popup_link'),
					help::hint('deduct_member_fees', $deduct_day)
			);
			
			$grid->add_new_button(
					'transfers/deduct_entrance_fees',
					__('Deduction of entrance fees'),
					$link_opt + array('class' => 'popup_link'),
					help::hint('deduct_entrance_fees', $deduct_day)
			);
			
			$grid->add_new_button(
					'transfers/deduct_device_fees',
					__('Deduction of device repayments'),
					$link_opt + array('class' => 'popup_link'),
					help::hint('deduct_device_repayments')
			);
		}
		
		$grid->order_field('id')
				->label('ID');
		
		$grid->order_link_field('oa_id')
				->link('transfers/show_by_account', 'oa_name')
				->label('Origin account');
		
		$grid->order_field('oa_attribute')
				->label(__('Type'));
		
		
		$grid->order_link_field('da_id')
				->link('transfers/show_by_account', 'da_name')
				->label('Destination account');
		
		$grid->order_field('da_attribute')
				->label(__('Type'));
		
		$grid->order_field('datetime')
				->label(__('Date and time'));
		
		$grid->order_field('text')
				->label(__('Text'));
		
		$grid->order_callback_field('daybook_amount')
				->label(__('Amount'))
				->callback('callback::money');
		
		if ($this->acl_check_view('Accounts_Controller', 'transfers'))
		{
			$grid->grouped_action_field()
					->add_action('id')
					->icon_action('show')
					->url('transfers/show')
					->label('Show transfer');
		}
		
		$grid->datasource($alltransfers);
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $headline;
		$view->content = new View('show_all');
		$view->content->headline = $headline . '&nbsp;' . help::hint('day_book');		
		$view->content->table = $grid;
		$view->render(TRUE);
	}

	/**
	 * It shows transfers of credit account.
	 * 
	 * @author Jiri Svitak
	 * @param integer $account_id
	 * @return unknown_type
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 */
	public function show_by_account(
			$account_id = NULL, $limit_results = 500, $order_by = 'datetime',
			$order_by_direction = 'desc', $page_word = null, $page = 1)
	{
		if (!isset($account_id))
		{
			url::redirect('transfers/show_all');
		}
		
		$account = new Account_Model($account_id);
		$variable_symbol_model = new Variable_Symbol_Model();
		
		$variable_symbols = 0;
		if ($account->member_id != Member_Model::ASSOCIATION)
		{
		    $variable_symbols = $variable_symbol_model->find_account_variable_symbols($account->id);
		}
		
		if (!$account->id)
		{
			self::error(RECORD);
		}

		if (!(
				$this->acl_check_view('Accounts_Controller', 'transfers', $account->member_id) ||
				$this->acl_check_view('Members_Controller', 'currentcredit')
			))
		{
			self::error(ACCESS);
		}
		
		// gets grid settings
		if (is_numeric($this->input->post('record_per_page')))
		{
			$limit_results = (int) $this->input->post('record_per_page');
		}

		// allowed order type array
		$allowed_order_type = array
		(
			'id', 'trans_type', 'name', 'datetime', 'amount', 'text'
		);
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
		{
			$order_by = 'datetime';
		}

		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'desc';
		}

		// creates fields for filtering
		$arr_types[Transfer_Model::INBOUND] = __('Inbound');
		$arr_types[Transfer_Model::OUTBOUND] = __('Outbound');
		
		// Create filter form
		$filter_form = new Filter_form('t');
		
		$filter_form->add('name')
				->table('a')
				->label('Counteraccount')
				->callback('json/bank_account_name');
		
		$filter_form->add('datetime')
				->label('Date and time')
				->type('date');
		
		$filter_form->add('amount')
				->label('Amount')
				->type('number');
		
		$filter_form->add('text');
		
		$filter_form->add('type')
				->type('select')
				->values($arr_types);
		
		// transfers on account
		$transfer_model = new Transfer_Model();
		$total_transfers = $transfer_model->count_transfers($account_id,
				$filter_form->as_sql(array
					(
						'name', 'datetime', 'amount', 'text'
					)),
				$filter_form->as_array()
		);
		
		if (($sql_offset = ($page - 1) * $limit_results) > $total_transfers)
		{
			$sql_offset = 0;
		}

		$transfers = $transfer_model->get_transfers(
				$account_id, $sql_offset, (int) $limit_results, $order_by,
				$order_by_direction,
				$filter_form->as_sql(array
					(
						'name', 'datetime', 'amount', 'text'
					)),
				$filter_form->as_array()
		);

		// total amount of inbound and outbound transfers and total balance
		$balance = $inbound = $outbound = 0;
		if (count($transfers) > 0)
		{
			// inbound and outbound amount of money are calculated from transfers of account
			$inbound = $transfers->current()->inbound;
			$outbound = $transfers->current()->outbound;
			// balance is not calculated, fast redundant value from account itself is used
			$balance = $account->balance;
		}
		// headline
		$headline = __('Transfers of double-entry account');
		// grid of transfers
		$transfers_grid = new Grid('transfers', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 500,
			'selector_min'				=> 500,
			'selector_max_multiplier'	=> 10,
			'base_url'					=> Config::get('lang') . '/transfers/show_by_account/'
										. $account_id . '/' . $limit_results . '/'
										. $order_by . '/' . $order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> $total_transfers,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'variables'					=> $account_id . '/',
			'url_array_ofset'			=> 1,
			'filter'					=> $filter_form
		));

		// payment cash link
		if ($this->acl_check_new('Accounts_Controller', 'transfers'))
		{
			$transfers_grid->add_new_button(
					'transfers/add_member_fee_payment_by_cash/' .
					$account->member->id, __('Payment by cash')
			);
		}
		
		if ($this->acl_check_new('Accounts_Controller', 'transfers', $account->member_id))
		{	
			$transfers_grid->add_new_button(
					'transfers/add_from_account/' . $account_id,
					__('Send money to other account'),
					array(), help::hint('add_from_account')
			);

			$account = ORM::factory('account')->where('id', $account_id)->find();

			if (Voip_Factory::has_prepaid_member($account->member->id))
			{
				$transfers_grid->add_new_button(
						'transfers/add_voip/' . $account_id,
						__('Recharge VoIP credit')
				);
			}
		}
		
		if ($account->account_attribute_id == Account_attribute_Model::CREDIT)
		{
			if ($this->acl_check_edit('Accounts_Controller', 'transfers'))
			{	
				$transfers_grid->add_new_button(
						'accounts/recalculate_fees/' . $account->id,
						__('Recount of fees'),
						array(),
						help::hint('recalculate_fees')
				);
			}
		}
		$transfers_grid->order_field('id')
				->label('ID');
		
		$transfers_grid->order_field('name')
				->label(__('Counteraccount'));
		
		$transfers_grid->order_field('datetime')
				->label(__('Date and time'));
		
		$transfers_grid->order_callback_field('amount')
				->label(__('Amount'))
				->callback('callback::amount_field');
		
		$transfers_grid->order_field('text')
				->label(__('Text'));
		
		$transfers_grid->order_field('variable_symbol')
				->label(__('VS'));
		
		if ($this->acl_check_view('Accounts_Controller', 'transfers', $account->member_id))
		{
			$transfers_grid->grouped_action_field()
					->add_action('id')
					->icon_action('show')
					->url('transfers/show')
					->label('Show transfer');
		}
		
		$transfers_grid->datasource($transfers);

		if ($this->acl_check_view('Members_Controller', 'comment', $account->member_id))
		{
			$comment_model = new Comment_Model();
			$comments = $comment_model->get_all_comments_by_comments_thread($account->comments_thread_id);

			$comments_grid = new Grid(url_lang::base() . 'members', null, array
			(
				'separator'		=> '<br /><br />',
				'use_paginator'	=> false,
				'use_selector'	=> false,
			));

			$url = ($account->comments_thread_id) ?
						'comments/add/' . $account->comments_thread_id :
						'comments_threads/add/account/' . $account->id;
			
			$comments_grid->add_new_button(
					$url, __('Add comment to financial state of member')
			);

			$comments_grid->field('text');
			
			$comments_grid->link_field('user_id')
					->link('users/show', 'user_name')
					->label('User');
			
			$comments_grid->field('datetime')
					->label(__('Time'));
			
			$actions = $comments_grid->grouped_action_field();
			
			$actions->add_conditional_action()
					->icon_action('edit')
					->url('comments/edit')
					->condition('is_own');
			
			$actions->add_conditional_action()
					->icon_action('delete')
					->url('comments/delete')
					->condition('is_own')
					->class('delete_link');
			
			$comments_grid->datasource($comments);
		}

		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members')
				)->disable_translation()
				->link('members/show/' . $account->member_id,
						'ID ' . $account->member->id . ' - ' . $account->member->name,
						$this->acl_check_view(
								'Members_Controller', 'members',
								$account->member_id
						)
				)->enable_translation()
				->text('Transfers');

		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('transfers/show_by_account');
		$view->content->headline = $headline;
		$view->content->account = $account;
		$view->content->balance = $balance;
		$view->content->inbound = $inbound;
		$view->content->outbound = $outbound;
		$view->content->variable_symbols = $variable_symbols;
		
		if ($account->member->type != Member_Model::TYPE_APPLICANT &&
			$account->member->type != Member_Model::TYPE_FORMER)
		{
			$view->content->expiration_date = Members_Controller::get_expiration_date($account);
		}
		
		$view->content->transfers_grid = $transfers_grid;
		
		if ($this->acl_check_view('Members_Controller', 'comment', $account->member_id))
		{
			$view->content->comments_grid = $comments_grid;
		}

		$view->render(TRUE);
	} // end of show_by_account function

	/**
	 * Function shows information of transfer including previous transfer if exists.
	 * 
	 * @author Jiri Svitak
	 * @param integer $transfer_id
	 */
	public function show($transfer_id = null)
	{
		if (!isset($transfer_id))
		{
			self::warning(PARAMETER);
		}

		if (!is_numeric($transfer_id))
		{
			self::error(RECORD);
		}

		$transfer_model = new Transfer_Model();
		$transfer = $transfer_model->get_transfer($transfer_id);
		
		if (!is_object($transfer))
		{
			self::error(RECORD);
		}

		$oa = new Account_Model($transfer->oa_id);
		$da = new Account_Model($transfer->da_id);
		
		if ($oa->member_id != Member_Model::ASSOCIATION)
		{
			$member_id = $oa->member_id;
		}
		elseif ($da->member_id != Member_Model::ASSOCIATION)
		{
			$member_id = $da->member_id;
		}
		else
		{
			$member_id = Member_Model::ASSOCIATION;
		}

		if (!$this->acl_check_view('Accounts_Controller', 'transfers', $member_id))
		{
			self::error(ACCESS);
		}

		// transfers dependent on this transfer, if this transfer is member fee payment
		$dependent_transfers = $transfer_model->get_dependent_transfers($transfer->id);
		
		// bt has to be first set to null, transfer need not to be of bank type
		$bt = null;
		
		$bt_model = ORM::factory('bank_transfer')->where(
				'transfer_id', $transfer->id
		)->find();
		
		if ($bt_model->id)
		{
			$bt = $bt_model->get_bank_transfer($transfer_id);
		}

		$headline = __('Detail of transfer number') . ' ' . $transfer->id;
		$view = new View('main');
		$view->title = $headline;
		$view->content = new View('transfers/show');
		$view->content->headline = $headline;
		$view->content->transfer = $transfer;
		$view->content->dependent_transfers = $dependent_transfers;
		$view->content->bt = $bt;
		$view->render(TRUE);
	}

	/**
	 * Adds transfers from single origin account.
	 * 
	 * @todo set of accounts choosen by account_attribute_id, must be done by ajax
	 * @author Jiri Svitak
	 * @param integer $origin_account_id
	 */
	public function add_from_account($origin_account_id = null)
	{
		if (!isset($origin_account_id) || !is_numeric($origin_account_id))
		{
			self::warning(PARAMETER);
		}

		// save for callback function valid_amount_to_send
		$this->origin = $origin_account_id;
		$oa = new Account_Model($origin_account_id);
		
		if ($oa->id == 0)
		{
			self::error(RECORD);
		}

		if (!$this->acl_check_new('Accounts_Controller', 'transfers', $oa->member_id))
		{
			self::error(ACCESS);
		}

		// destination account, instead of origin one
		$dst_accounts = $oa->get_some_doubleentry_account_names_grouped($origin_account_id);
		// default destination account
		$operating = ORM::factory('account')->where(
				'account_attribute_id', Account_attribute_Model::OPERATING
		)->find();
		// array with only one origin account
		$arr_orig_accounts[$oa->id] = $oa->name . ' ' . $oa->id;
		// account attributes for types of accounts
		$aa_model = new Account_attribute_Model();
		$account_attributes = $aa_model->get_account_attributes();
		
		foreach ($account_attributes as $aattr)
		{
			$arr_attributes[$aattr->id] = $aattr->id . ' ' . $aattr->name;
		}
		
		$arr_attributes = arr::merge(array
		(
			NULL => '----- ' . __('Select account type') . ' -----'
		), $arr_attributes);
		
		// form
		$form = new Forge('transfers/add_from_account/' . $origin_account_id);
		
		// origin account
		$form->group('Origin account');
		
		$form->dropdown('oname')
				->label('Origin account (account name, account ID)')
				->options($arr_orig_accounts)
				->rules('required')
				->style('width:450px');
		
		// destination account
		$form->group('Destination account');
		
		$form->dropdown('account_type')
				->options($arr_attributes)
				->style('width:450px');
		
		$form->dropdown('aname')
				->label('Destination account (account name, account ID)')
				->options($dst_accounts)
				->rules('required')
				->selected($operating->id)
				->style('width:450px');
		
		// other information
		$form->group('Transfer');
		
		$form->date('datetime')
				->label('Date and time')
				->years(date('Y') - 20, date('Y'))
				->rules('required');
		
		$form->input('amount')
				->rules('required|valid_numeric')
				->callback(array($this, 'valid_amount_to_send'));
		
		$form->input('text')
				->rules('required');
		
		$form->submit('Send');
		
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{	
				$db = new Transfer_Model();
				$db->transaction_start();
				
				Transfer_Model::insert_transfer(
						$form_data['oname'], $form_data['aname'], null,
						null, $this->session->get('user_id'),
						null, date('Y-m-d', $form_data['datetime']),
						date('Y-m-d H:i:s'), $form_data['text'],
						$form_data['amount']
				);
				
				$member_model = new Member_Model();
				$dst_account = new Account_Model($form_data['aname']);
				
				$member_model->reactivate_messages($oa->member_id);
				$member_model->reactivate_messages($dst_account->member_id);
				
				$db->transaction_commit();
				status::success('Transfer has been successfully added.');
			}
			catch (Exception $e)
			{
				$db->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cannot add new transfer.', $e);
			}
			url::redirect('transfers/show_by_account/' . $origin_account_id);
		}
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members')
				)->disable_translation()
				->link('members/show/' . $oa->member_id,
						'ID ' . $oa->member->id . ' - ' . $oa->member->name,
						$this->acl_check_view(
								'Members_Controller', 'members',
								$oa->member_id
						)
				)->enable_translation()
				->link('transfers/show_by_account/' . $oa->id, 'Transfers')
				->text('Add new transfer');

		$headline = __('Add new transfer');
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $headline;
		$view->content = new View('form');
		$view->content->headline = $headline;
		$view->content->form = $form->html();
		$view->content->link_back = '';
		$view->render(TRUE);
	}

	/**
	 * Function adds transfers from one arbitrary account to another arbitrary account.
	 * 
	 * @todo set of accounts choosen by account_attribute_id, must be done by ajax
	 * @author Jiri Svitak, Tomas Dulik
	 * @param integer $origin_account
	 */
	public function add()
	{
		if (!$this->acl_check_new('Accounts_Controller', 'transfers'))
		{
			self::error(ACCESS);
		}

		$a_model = new Account_Model();
		
		// array origin accounts for dropdown
		$arr_accounts = $a_model->get_some_doubleentry_account_names_grouped();
		
		// default destination account
		$operating = ORM::factory('account')->where(
				'account_attribute_id', Account_attribute_Model::OPERATING
		)->find();
		
		// form
		$form = new Forge('transfers/add');
		
		// origin account
		$form->group('Origin account');
		
		$form->dropdown('oname')
				->label('Origin account (account name, account ID)')
				->options($arr_accounts)
				->rules('required')
				->style('width:450px');
		// destination account
		$form->group('Destination account');
		
		$form->dropdown('aname')
				->label('Destination account (account name, account ID)')
				->options($arr_accounts)
				->rules('required')
				->selected($operating->id)
				->style('width:450px');
		
		// other information
		$form->group('Transfer');
		
		$form->date('datetime')
				->label('Date and time')
				->years(date('Y') - 20, date('Y'))
				->rules('required');
		
		// no amount on origin account is required, this arbitrary transfers 
		// should only admin or accountant of association who knows what is he doing
		$form->input('amount')
				->rules('required|valid_numeric')
				->callback(array($this, 'valid_amount'));
		
		$form->input('text')
				->rules('required');
		
		$form->submit('Send');
		
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$db = new Transfer_Model();
				$db->transaction_start();
				
				Transfer_Model::insert_transfer(
						$form_data['oname'], $form_data['aname'], null, null,
						$this->session->get('user_id'), null,
						date('Y-m-d', $form_data['datetime']), date('Y-m-d H:i:s'),
						$form_data['text'], $form_data['amount']
				);
				
				$db->transaction_commit();
				status::success('Transfer has been successfully added.');
			}
			catch (Exception $e)
			{
				$db->transaction_rollback();
				Log::add_exception($e);
				status::success('Transfer has not been successfully added');
			}
			url::redirect('transfers/show_all');
		}
		
		$breadcrumbs = breadcrumbs::add()
				->link('transfers/show_all', 'Day book')
				->text('Add new transfer');
		
		$headline = __('Add new transfer');
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = $headline;
		$view->content->form = $form->html();
		$view->render(TRUE);
	}

	/**
	 * Function adds VoIP transfers.
	 * 
	 * @author Roman Sevcik
	 * @param integer $origin_account
	 */
	public function add_voip($origin_account = NULL)
	{
		if (!isset($origin_account))
		{
			self::warning(PARAMETER);
		}
		
		$origin_acc = new Account_Model($origin_account);
		$member_id = $account->member_id;
		
		$voip_model = new Voip_sip_Model();
		$providers = $voip_model->get_members_providers($member_id);

		//get all members providers that are prepaid 
		if (empty($providers))
			Controller::error(RECORD);
		
		$arr_providers = Voip_sip_Model::get_providers();

		foreach ($arr_providers as $pid => $name)
		{
			if (!in_array($pid, $providers))
				unset($arr_providers[$pid]);
			else
				if (Voip_Factory::get_voip_type($member_id, $pid) != Voip_Factory::PREPAID)
					unset($arr_providers[$pid]);
		}

		if (empty($arr_providers))
			Controller::error (RECORD);
		
		if (!$this->acl_check_new('Accounts_Controller', 'transfers', $origin_acc->member_id))
		{	// does the user have rights for this?
			self::error(ACCESS);
		}
		
		if (!Billing::instance()->has_driver() ||
			!Billing::instance()->get_account($origin_acc->member_id))
		{
			self::error(RECORD);
		}
		
		$arr_orig_accounts[$origin_acc->id] =
			$origin_acc->name . ' - ' . __('Account ID') . ' ' . $origin_acc->id .
			' - ' . __('Member ID') . ' ' . $origin_acc->member_id;
		
		// form
		$form = new Forge('transfers/add_voip/' . $origin_account);
		
		$form->group('Transfer');
		
		$form->dropdown('oname')
				->label('Origin account')
				->options($arr_orig_accounts)
				->style('width:450px');
		
		$form->dropdown('provider')
				->options($arr_providers);
		
		$form->date('datetime')
				->label('Date and time')
				->years(date('Y') - 20, date('Y'))
				->rules('required');
		
		$form->input('amount')
				->label('Amount')
				->rules('required|valid_numeric')
				->callback(array($this, 'valid_amount_to_send'));
		
		$form->submit('Send');
		
		if ($form->validate())
		{
			// default destination account
			$operating = ORM::factory('account')->where(
					'account_attribute_id', Account_attribute_Model::OPERATING
			)->find();
			
			$form_data = $form->as_array();
			
			$provider = Voip_sip_Model::get_providers_name($form_data['provider']);
			$text = __('Recharging of VoIP credit') . ' ' . $provider;
		
			try
			{
				$factory = Voip_Factory::factory($provider);
			}
			catch (InvalidArgumentException $e)
			{
				status::error('Error - voip not enabled.');
				url::redirect('transfers/show_by_account/' . $origin_account);
			}
			
			//test connection
			if (!$factory->test_conn())
			{
				status::error('Connection to voip exchange has failed.');
				url::redirect('transfers/show_by_account/' . $origin_account);
			}
			
			$special_type = Voip_Factory::has_db_sync($provider) ? 
								Transfer_Model::DEDUCT_VOIP_UNNACCOUNTED_FEE : null;
			
			try
			{
				$db = new Transfer_Model();
				$db->transaction_start();
				
				if (!$factory->recharge_credit($member_id, $form_data['amount']))
					throw Exception($factory->get_error());
				
				Transfer_Model::insert_transfer(
						$form_data['oname'], $operating->id, null, null,
						$this->session->get('user_id'),
						$special_type,
						date('Y-m-d', $form_data['datetime']), date('Y-m-d H:i:s'),
						$text, $form_data['amount']
				);
				
				$db->transaction_commit();
				status::success('Transfer has been successfully added.');
			}
			catch (Exception $e)
			{
				$db->transaction_rollback();
				Log::add_exception($e);
				status::success('Transfer has not been successfully added');
			}
			url::redirect('transfers/show_by_account/' . $origin_account);
		}
		
		$headline = __('Add new VoIP transfer');
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members')
				)->disable_translation()
				->link('members/show/' . $origin_acc->member->id,
						'ID ' . $origin_acc->member->id . ' - ' . $origin_acc->member->name,
						$this->acl_check_view(
								'Members_Controller', 'members',
								$origin_acc->member->id
						)
				)->enable_translation()
				->link('transfers/show_by_account/' . $origin_account,
						'Transfers', $origin_account)
				->text($headline);
		
		$info[] = __('Information') . ' : ' . __('Transfer will be effected within 15 minutes.');
		$view = new View('main');
		$view->title = $headline;
		$view->content = new View('form');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content->headline = $headline;
		$view->content->form = $form->html();
		$view->content->aditional_info = $info;
		$view->render(TRUE);
	}

	/**
	 * Function edits double-entry transfers. They should not be edited.
	 * Wrong transfer should be solved by new transfer.
	 * 
	 * @author Jiri Svitak
	 * @param integer $transfer_id
	 */
	public function edit($transfer_id = NULL)
	{
		if (!isset($transfer_id))
		{
			self::warning(PARAMETER);
		}

		// access rights
		if (!$this->acl_check_edit('Accounts_Controller', 'transfers'))
		{
			self::error(ACCESS);
		}

		$transfer = new Transfer_Model($transfer_id);
		
		$form = new Forge('transfers/edit/' . $transfer_id);
		
		$form->group('Basic information');
		
		$form->input('text')
				->rules('required|length[3,50]')
				->value($transfer->text);
		
		$form->input('amount')
				->rules('required')
				->value($transfer->amount)
				->callback(array($this, 'valid_amount'));
		
		$form->submit('Edit');
		
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$transfer->transaction_start();
				
				Transfer_Model::edit_transfer(
						$transfer->id, $form_data['text'], $form_data['amount']
				);
				
				$transfer->transaction_commit();
				status::success('Transfer has been successfully updated.');
				url::redirect('transfers/show/' . $transfer_id);
			}
			catch (Exception $e)
			{
				$transfer->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cant update transfer.', $e);
				url::redirect('transfers/show/' . $transfer_id);
			}
		}
		else
		{
			$headline = __('Editing of transfer');
			$view = new View('main');
			$view->title = $headline;
			$view->content = new View('form');
			$view->content->headline = $headline;
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Deducts fees of all members in one month. If deduct transfer for one month and
	 * account is found, then it is ignored and skipped.
	 * 
	 * @author Jiri Svitak
	 * @return unknown_type
	 */
	public function deduct_member_fees()
	{
		// access rights
		if (!$this->acl_check_new('Accounts_Controller', 'transfers'))
		{
			self::error(ACCESS);
		}

		// content of dropdown for months
		for ($i = 1; $i <= 12; $i++)
		{
			$arr_months[$i] = $i;
		}

		$current_month = (int) date('n');
		
		// association
		$association = new Member_Model(Member_Model::ASSOCIATION);
		
		// content of dropdown for years
		$year_from = date('Y', strtotime($association->entrance_date));
		
		for ($i = $year_from; $i <= date('Y'); $i++)
		{
			$arr_years[$i] = $i;
		}
		
		$form = new Forge();
		
		$form->dropdown('year')
				->rules('required')
				->options($arr_years)
				->style('width:200px')
				->selected(date('Y'));
		
		$form->dropdown('month')
				->rules('required')
				->options($arr_months)
				->selected($current_month)
				->style('width:200px')
				->callback(array($this, 'valid_default_fee'));
		
		$form->submit('Deduct');
		
		// form validation
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			// preparation
			$month = $form_data['month'];
			$year = $arr_years[$form_data['year']];
			$user_id = $this->session->get('user_id');
			
			// perform deduction
			try
			{
				$count = self::worker_deduct_members_fees($month, $year, $user_id);
				
				status::success(
						'Fees have been successfully deducted, %d new transfers created.',
						TRUE, array($count)
				);
			}
			catch (Exception $e)
			{
				Log::add_exception($e);
				status::error('Error - some fees have not been deducted.', $e);
				url::redirect('transfers/show_all');
			}
			
			// end
			$this->redirect('transfers/show_all');		
		}
		else
		{
			if (Settings::get('deduct_fees_automatically_enabled'))
			{
				$m = 'Automatically deduction is enabled, this operation should be ' .
						'use only if automatical deduction has failed';
				status::mwarning($m);
			}

			$breadcrumbs = breadcrumbs::add()
					->link('transfers/show_all', 'Day book')
					->text('Deduction of member fees');

			$view = new View('main');
			$view->title = __('Deduction of member fees');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Deduction of member fees');
			$view->content->form = $form->html();		
			$view->render(TRUE);
		}
	}

	/**
	 * Function deducts entrance fees. This fee is deducted only one once to each member.
	 * It checks each member if his fee was deducted, and if it is not, then
	 * the fee is deducted.
	 * 
	 * @author Michal Kliment
	 */
	public function deduct_entrance_fees()
	{
		// access rights
		if (!$this->acl_check_new('Accounts_Controller', 'transfers'))
		{
			self::error(ACCESS);
		}

		// content of dropdown for months
		for ($i = 1; $i <= 12; $i++)
		{
			$arr_months[$i] = $i;
		}

		$current_month = (int) date('n');
		
		// association
		$association = new Member_Model(Member_Model::ASSOCIATION);
		
		// content of dropdown for years
		$year_from = date('Y', strtotime($association->entrance_date));
		
		for ($i = $year_from; $i <= date('Y'); $i++)
		{
			$arr_years[$i] = $i;
		}
		
		$form = new Forge();
		
		$form->dropdown('year')
				->rules('required')
				->options($arr_years)
				->style('width:200px')
				->selected(date('Y'));
		
		$form->dropdown('month')
				->rules('required')
				->options($arr_months)
				->selected($current_month)
				->style('width:200px')
				->callback(array($this, 'valid_default_fee'));
		
		$form->submit('Deduct');
		
		// form validation
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			// preparation
			$month = $form_data['month'];
			$year = $arr_years[$form_data['year']];
			$user_id = $this->session->get('user_id');
			
			// perform deduction
			try
			{
				$count = self::worker_deduct_entrance_fees($month, $year, $user_id);
				
				status::success(
						'Entrance fees have been successfully deducted, %d new transfers created.',
						TRUE, array($count)
				);
			}
			catch (Exception $e)
			{
				Log::add_exception($e);
				status::error('Error - some fees have not been deducted.', $e);
			}
			
			// end
			$this->redirect('transfers/show_all');			
		}
		else
		{
			if (Settings::get('deduct_fees_automatically_enabled'))
			{
				$m = 'Automatically deduction is enabled, this operation should be ' .
						'use only if automatical deduction has failed';
				status::mwarning($m);
			}

			$title = __('Deduction of entrance fees');

			$breadcrumbs = breadcrumbs::add()
					->link('transfers/show_all', 'Day book')
					->text($title);

			$view = new View('main');
			$view->title = $title;
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form->html();		
			$view->render(TRUE);
		}
	}

	/**
	 * Deducts repayments of devices. Special devices, like wifi clients can be sold by association.
	 * This mechanism enables repayments of these devices in case that member has not enough money to
	 * buy it immediately.
	 * 
	 * @todo dodelat
	 * @author Jiri Svitak
	 */
	public function deduct_device_fees()
	{	
		// access rights
		if (!$this->acl_check_new('Accounts_Controller', 'transfers'))
		{
			self::error(ACCESS);
		}

		// content of dropdown for months
		for ($i = 1; $i <= 12; $i++)
		{
			$arr_months[$i] = $i;
		}

		$current_month = (int) date('n');
		
		// association
		$association = new Member_Model(Member_Model::ASSOCIATION);
		
		// content of dropdown for years
		$year_from = date('Y', strtotime($association->entrance_date));
		
		for ($i = $year_from; $i <= date('Y'); $i++)
		{
			$arr_years[$i] = $i;
		}
		
		$form = new Forge();
		
		$form->dropdown('year')
				->rules('required')
				->options($arr_years)
				->style('width:200px')
				->selected(date('Y'));
		
		$form->dropdown('month')
				->rules('required')
				->options($arr_months)
				->selected($current_month)
				->style('width:200px')
				->callback(array($this, 'valid_default_fee'));
		
		$form->submit('Deduct');
		
		// form validation
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			// preparation
			$month = $form_data['month'];
			$year = $arr_years[$form_data['year']];
			$user_id = $this->session->get('user_id');
			
			$deduct_day = date::get_deduct_day_to($month, $year);
			$date = date('Y-m-d', mktime(0, 0, 0, $month, $deduct_day, $year));
			
			// perform deduction
			try
			{
				$count = self::worker_deduct_devices_fees($month, $year, $user_id);
				
				status::success(
							'Fees have been successfully deducted, %d new transfers created.',
						TRUE, array($count)
				);
				
				if (Settings::get('last_deduct_device_fees') < $date)
				{
					Settings::set('last_deduct_device_fees', $date);
				}
			}
			catch (Exception $e)
			{
				Log::add_exception($e);
				status::error('Error - some fees have not been deducted.', $e);
				url::redirect('transfers/show_all');
			}
			
			// end
			$this->redirect('transfers/show_all');			
		}
		else
		{
			if (Settings::get('deduct_fees_automatically_enabled'))
			{
				$m = 'Automatically deduction is enabled, this operation should be ' .
						'use only if automatical deduction has failed';
				status::mwarning($m);
			}

			$breadcrumbs = breadcrumbs::add()
					->link('transfers/show_all', 'Day book')
					->text('Deduction of device repayments');

			$view = new View('main');
			$view->title = __('Deduction of device repayments');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Deduction of device repayments');
			$view->content->form = $form->html();		
			$view->render(TRUE);
		}
	}

	/**
	 * Function adds member fee payment by cash.
	 * 
	 * @author Jiri Svitak
	 * @param integer $member_id
	 */
	public function add_member_fee_payment_by_cash($member_id = NULL, $amount = NULL)
	{
		// bad parameter
		if (!isset($member_id))
		{
			self::warning(PARAMETER);
		}

		$member = new Member_Model($member_id);
		
		if ($member->id == 0)
		{
			self::error(RECORD);
		}

		if (!$this->acl_check_new('Accounts_Controller', 'transfers'))
		{
			self::error(ACCESS);
		}

		$credit = ORM::factory('account')->where(array
		(
			'member_id'				=> $member_id,
			'account_attribute_id'	=> Account_attribute_Model::CREDIT
		))->find();
		
		$accounts[$credit->id] = $credit->name;
		// check if there is fee for payment, then new amount is calculated
		$fee_model = new Fee_Model();
		$fee = $fee_model->get_by_date_type(date('Y-m-d'), 'transfer fee');
		
		if (is_object($fee) && $fee->id)
		{
			$transfer_fee = $fee->fee;
		}
		else
		{
			$transfer_fee = 0;
		}

		$amount = num::decimal_point((float) $amount);
		
		// form
		$form = new Forge('transfers/add_member_fee_payment_by_cash/'.$member_id);
		
		$form->group('Transfer');
		
		$form->dropdown('credit')
				->label('Destination account')
				->options($accounts)
				->style('width:200px');
		
		$form->date('datetime')
				->label('Date and time')
				->years(date('Y') - 20, date('Y'))
				->rules('required');
		
		$form->input('amount')
				->value($amount)
				->rules('required|valid_numeric')
				->help('amount_including_transfer_fee')
				->callback(array($this, 'valid_amount'));
		
		$form->input('text')
				->value(__('Member fee payment by cash'))
				->rules('required');
		
		$form->group('Transfer fee');
		
		$form->input('transfer_fee')
				->label('Amount')
				->value($transfer_fee)
				->rules('valid_numeric')
				->callback(array($this, 'valid_fee'));
		
		$form->input('fee_text')
				->label('Text')
				->value(__('Transfer fee'));
		
		$form->submit('Add');
		
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$member_fees = ORM::factory('account')->where(
					'account_attribute_id', Account_attribute_Model::MEMBER_FEES
			)->find();
			
			$cash = ORM::factory('account')->where(
					'account_attribute_id', Account_attribute_Model::CASH
			)->find();
			
			$operating = ORM::factory('account')->where(
					'account_attribute_id', Account_attribute_Model::OPERATING
			)->find();
			
			$creation_datetime = date('Y-m-d H:i:s');
			
			$create_voucher = Settings::get('create_voucher_for_member_fee_payment');
			
			if ($create_voucher)
			{
				//get vat rate
				$vat_rate_model = new Vat_rate_Model();
				$vat_rate_id = $vat_rate_model->get_active_vat_rate_id(null, Vat_rate_Model::ZERO_RATE);
				
				if (!$vat_rate_id)
				{
					status::error('VAT rates for this date do not exist.');
					$this->redirect(Path::instance()->previous());
				}
				
				// find current regular member fee of member
				$fee = ORM::factory('fee')->get_regular_member_fee_by_member_date(
																	$member->id,
																	$creation_datetime
																);
				
				//get expiration date
				$account = ORM::factory('account')
								->where(array
								(
									'member_id' => $member->id,
									'account_attribute_id' => Account_attribute_Model::CREDIT
								))->find();
				
				$expiration_date = Members_Controller::get_expiration_date($account);
				
				//voucher
				$voucher = new Voucher_Model();
				$voucher = Vouchers_Controller::add_association_info($voucher);

				//partner info
				$voucher->member_id = $member->id;
				$voucher->partner_name = $member->name;
				$voucher->partner_street = $member->address_point->street->street;
				$voucher->partner_street_number = $member->address_point->street_number;
				$voucher->partner_town = $member->address_point->town->town;
				$voucher->partner_zip_code = $member->address_point->town->zip_code;
				$voucher->partner_country_id = $member->address_point->country_id;
				$voucher->partner_organization_identifier = $member->organization_identifier;
				$voucher->partner_vat_organization_identifier = $member->vat_organization_identifier;

				$voucher->sequence_id = Settings::get('member_fee_voucher_sequence');
				$voucher->issuer_id = Session::instance()->get('user_id');
				$voucher->voucher_type = Voucher_Model::TYPE_RECEIPT;
				$voucher->voucher_nr = Sequences_Controller::get_sequence_number($voucher->sequence_id);
				$voucher->date_issued = date("Y-m-d");
				$voucher->date_paid = date("Y-m-d");
				$voucher->currency = Settings::get('currency');
				$voucher->text = $form_data['text'];
				$voucher->account_id = $member_fees->id;
				$voucher->cash_id = $cash->id;
				$voucher->automatically_generated = 1;
				
				//item - if expiration date not empty calculates amounts for accounting years
				$items = array();
				
				if (!empty($expiration_date))
				{
					$expiration_month = date('n', strtotime($expiration_date));
					$curr_year = date('Y', strtotime($creation_datetime));
					$months_paid = ceil($form_data['amount'] / $fee);
					$months = date::months_array();
					$expiration_year = date('Y', strtotime($expiration_date));
					
					if ($expiration_month == 12)
					{
						$expiration_year++;
						$from = 1;
					}
					else
						$from = $expiration_month + 1;
					
					$to = $from + $months_paid - 1;
					$amount = $form_data['amount'];
					
					do {
						if ($to > 12)
							$to_item = 12;
						else
							$to_item = $to;
						
						//create voucher item
						$voucher_item = new Voucher_item_Model();
						$voucher_item->quantity = 1;
						$voucher_item->vat_rate_id = $vat_rate_id;
						
						//get month interval string
						if ($to_item == $from)
							$month_interval = $months[$from];
						else
							$month_interval = $months[$from] . ' - ' . $months[$to_item];
						
						$voucher_item->name = __('Member fee') . ' ' . $month_interval
												 . ' ' . $expiration_year;
						
						//check price of voucher item
						$price = $fee * ($to_item - $from + 1);
						
						if ($price > $amount)
							$voucher_item->price = $amount;
						else
							$voucher_item->price = $price;
						
						$amount -= $price;
						
						//check account assignment of voucher item
						if ($expiration_year != $curr_year)
						{
							$account_id = Accounts_Controller::get_profits_next_period_account($expiration_year);
							
							if ($account_id)
							{
								$voucher_item->account_id = $account_id;
							}
							else
							{
								status::error('Error - cant add new transfer.');
								$this->redirect(Path::instance()->previous());
							}		
						}
						
						$items[] = $voucher_item;
						
						$expiration_year++;
						$from = 1;
						$to = $to - 12;
					} while ($to > 0); 
				}
				else 
				{
					$voucher_item = new Voucher_item_Model();
					$voucher_item->quantity = 1;
					$voucher_item->price = $form_data['amount'];
					$voucher_item->vat_rate_id = $vat_rate_id;
					$items[] = $voucher_item;
				}
				
			}

			try
			{
				$db = new Transfer_Model();
				$db->transaction_start();
				
				if ($create_voucher)
				{
					$voucher->save_throwable();
					
					foreach ($items as $voucher_item)
					{
						$voucher_item->voucher_id = $voucher->id;
						$voucher_item->save_throwable();

						self::create_transfers_for_voucher_item($voucher_item->id);
						
						if (!isset($t1_id))
							$t1_id = $voucher_item->transfers->current()->id;
					}  
					
					self::update_rounding_transfer_for_voucher($voucher->id);
				}
				else
				{
					// first transfer is from member fees account to cash account
					$t1_id = Transfer_Model::insert_transfer(
							$member_fees->id, $cash->id, null, null,
							$this->session->get('user_id'), null, 
							date('Y-m-d', $form_data['datetime']),
							$creation_datetime, $form_data['text'],
							$form_data['amount']
					);
				}
				
				// second transfer is from operating account
				Transfer_Model::insert_transfer(
						$operating->id, $credit->id, $t1_id, null,
						$this->session->get('user_id'), null,
						date('Y-m-d', $form_data['datetime']),
						$creation_datetime, $form_data['text'],
						$form_data['amount']
				);
				// transfer fee, if it has to be generated
				if ($form_data['transfer_fee'] > 0)
				{
					Transfer_Model::insert_transfer(
							$credit->id, $operating->id, $t1_id, null,
							$this->session->get('user_id'), null,
							date('Y-m-d', $form_data['datetime']),
							$creation_datetime, $form_data['fee_text'],
							$form_data['transfer_fee']
					);
				}
				
				$member->reactivate_messages();
				
				$db->transaction_commit();
				status::success('Transfer has been successfully added.');
				
				if ($create_voucher)
					url::redirect ('vouchers/show/' . $voucher->id);
			}
			catch (Exception $e)
			{
				$db->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cant add new transfer.', $e);
			}
			$this->redirect(Path::instance()->previous());
		}
		else
		{
			$account = $member->get_doubleentry_account(Account_attribute_Model::CREDIT);
			
			$account_id = ($account) ? $account->id : 0; 
			
			// breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members')
					)->disable_translation()
					->link('members/show/' . $member->id,
							'ID ' . $member->id . ' - ' . $member->name,
							$this->acl_check_view(
									'Members_Controller', 'members',
									$member->id
							)
					)->enable_translation()
					->link('transfers/show_by_account/' . $account_id,
							'Transfers', $account_id)
					->text('Add member fee payment by cash');

			$headline = __('Add member fee payment by cash');
			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->title = $headline;
			$view->content = new View('form');
			$view->content->headline = $headline;
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}
	
	/**
	 * Perform payment calculator
	 * 
	 * @author Michal Kliment
	 * @param type $account_id
	 * @param type $text 
	 */
	public function payment_calculator($account_id = NULL, $text = FALSE)
	{
		// bad parameter
		if (!$account_id || !is_numeric($account_id))
		{
			self::warning(PARAMETER);
		}

		$account = new Account_Model($account_id);

		// account doesn't exist
		if (!$account->id)
		{
			self::error(RECORD);
		}

		// access control
		if (!$this->acl_check_view('Accounts_Controller', 'transfers', $account->member_id))
		{
			self::error(ACCESS);
		}

		$fee_model = new Fee_Model();
		$device_model = new Device_Model();
		$transfer_model = new Transfer_Model();

		$member_fee = $fee_model->get_regular_member_fee_by_member_date($account->member_id, date('Y-m-d'));
		$entrance_date = $account->member->entrance_date;
		$entrance_fee = $account->member->entrance_fee;
		$entrance_fee_payment_rate = $account->member->debt_payment_rate;
		$entrance_fee_paid = $transfer_model->count_entrance_fee_transfers_of_account($account->id);
		$entrance_fee_left = $entrance_fee - $entrance_fee_paid;
		$payments = array();
		
		$devices_fee = 0;
		$devices = $device_model->get_member_devices_with_debt_payments($account->member_id);
		foreach ($devices as $device)
		{
			// finds buy date of this device
			$buy_date = date_parse(date::get_closses_deduct_date_to($device->buy_date));
			
			$devices_fee += $device->price;

			// finds all debt payments of this device
			money::find_debt_payments(
					$payments, $buy_date['month'], $buy_date['year'],
					$device->price, $device->payment_rate
			);
		}
		$date = date_parse(date::get_closses_deduct_date_to(date('Y-m-d')));
		
		if (isset($payments[$date['year']][$date['month']]))
			$devices_fee_payment_rate = $payments[$date['year']][$date['month']];
		else
			$devices_fee_payment_rate = NULL;
		
		$devices_fee_paid = $transfer_model->sum_device_fee_transfers_of_account($account_id);
		$devices_fee_left = $devices_fee - $devices_fee_paid;
		
		$entrance_pd = date_parse(date::get_closses_deduct_date_to($entrance_date));
		
		if (!$entrance_fee_payment_rate)
			$entrance_fee_payment_rate = $entrance_fee;
		
		$entrance_fee_payments = array();
		// finds all debt payments of entrance fee
		money::find_debt_payments(
			$payments, $entrance_pd['month'], $entrance_pd['year'],
			$entrance_fee, $entrance_fee_payment_rate
		);
		
		$payments = arr::ksort($payments);
		
		$transfer_fee = $fee_model->get_transfer_fee_by_date(date('Y-m-d'));
	
		$form = new Forge(url::base().url::current());
		
		$form->dropdown('calculate')
			->options(array
			(
			    'expiration_date' => __('Payed to'),
			    'amount' => __('Amount')
			));
		
		$form->input('amount')
			->rules('valid_numeric')
			->callback(array($this, 'valid_calculator_item'))
			->maxlength('4');
		
		$form->input('expiration_date')
			->label('Payed to')
			->class('date')
			->callback(array($this, 'valid_calculator_item'));
		
		$form->submit('Calculate');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			switch ($form_data['calculate'])
			{
				case 'expiration_date':
					
					$date = $transfer_model->get_last_transfer_datetime_of_account($account_id);
					
					if (!$date)
						$date = $entrance_date;
					
					$date = date_parse($date);
					
					$year = $date['year'];
					$month = $date['month'];
					$day = $date['day'];
					
					$amount = ($account->balance + $form_data['amount'] - $transfer_fee);
					
					while (true)
					{
						$amount -= $fee_model->get_regular_member_fee_by_member_date($account->member_id, date::create($day, $month, $year));
						
						if (isset($payments[$year][$month]))
							$amount -= $payments[$year][$month];
						
						if ($amount < 0)
							break;
						
						date::arithmetic_arr($day, $month, $year, 'month', 1);
					}
					
					if (!$text)
						status::info('Payed to %s.', TRUE, date::create($day, $month, $year));
					else
						echo date::create($day, $month, $year);
					
					break;
				
				case 'amount':
					
					$date = date::arithmetic($transfer_model->find_last_transfer_datetime_by_type(Transfer_Model::DEDUCT_MEMBER_FEE), 'month', 1);
					
					$amount = ($account->balance + $entrance_fee_paid + $devices_fee_paid - $transfer_fee) * -1;
					
					$expiration_date = $form_data['expiration_date'];
					
					while($date <= $expiration_date)
					{						
						$amount += $fee_model->get_regular_member_fee_by_member_date($account->member_id, $date);
						
						$date = date::arithmetic($date, 'month', 1);
					}
					
					foreach ($payments as $year => $year_payments)
					{
						foreach ($year_payments as $month => $payment)
						{
							$day = date::get_deduct_day_to($month, $year);
							
							$date = date::create($day, $month, $year);
							
							if ($date <= $expiration_date)
								$amount += $payment;
						}
					}
					
					if ($amount < 0)
						$amount = 0;
					
					if (!$text)
						status::info('Amount to pay is %s %s.', TRUE, array($amount, Settings::get('currency')));
					else
						echo num::decimal_point ($amount);
					
					break;
			}
		}
		else
		{
			$view = new View('main');
			$view->title = __('Payment calculator');
			$view->content = new View('transfers/payment_calculator');
			$view->content->account = $account;
			$view->content->form = $form;
			$view->content->member_fee = $member_fee;
			$view->content->entrance_date = $entrance_date;
			$view->content->entrance_fee = $entrance_fee;
			$view->content->entrance_fee_payment_rate = $entrance_fee_payment_rate;
			$view->content->entrance_fee_left = $entrance_fee_left;
			$view->content->devices_fee = $devices_fee;
			$view->content->devices_fee_payment_rate = $devices_fee_payment_rate;
			$view->content->devices_fee_left = $devices_fee_left;
			$view->render(TRUE);
		}
	}
	
	/**
	 * Callback function to validate form inputs from payment calulator
	 * 
	 * @author Michal Kliment
	 * @param type $input 
	 */
	public function valid_calculator_item($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
			self::error(PAGE);
		
		if ($this->input->post('calculate') != $input->name && $input->value == '')
			$input->add_error('required', __('This information is required.'));
	}

	/**
	 * Function validates amount of money to send from double-entry account.
	 * 
	 * @param object $input
	 */
	public function valid_amount_to_send($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$account_model = new Account_Model();
		
		if ($input->value <= 0)
		{
			$input->add_error('required', __('Error - amount has to be positive.'));
		}
		else if (!$this->acl_check_new('Accounts_Controller', 'transfers') &&
				$account_model->get_account_balance($this->origin) < $input->value)
		{
			$input->add_error('required', __('Error - not enough money on origin account.'));
		}
	}

	/**
	 * Function validates amount of money in editing.
	 * 
	 * @param object $input
	 */
	public function valid_amount($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		if ($input->value <= 0)
		{
			$input->add_error('required', __('Error - amount has to be positive.'));
		}
	}

	/**
	 * Function validates amount of money in editing.
	 * 
	 * @param object $input
	 */
	public function valid_fee($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		if ($input->value < 0)
		{
			$input->add_error('required', __('Error - amount has to be positive.'));
		}
	}

	/**
	 * Function validates number of months in function deduct_fees.
	 * 
	 * @param object $input
	 */
	public function valid_months($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		if ($input->value + $this->input->post('month') > 13)
		{
			$input->add_error('required', __(
					'It is possible to deduct fees only in one year.'
			));
		}
	}

	/**
	 * Callback function to validate default fee
	 *
	 * @author Michal Kliment
	 * @param object $input
	 */
	public function valid_default_fee($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$year = $this->input->post('year');
		$month = $this->input->post('month');
		
		$day = date::get_deduct_day_to($month, $year);
		
		$date = date('Y-m-d', mktime(0, 0, 0, $month, $day, $year));

		// finds default fee
		$fee_model = new Fee_Model();
		$fee = $fee_model->get_default_fee_by_date_type($date, 'regular member fee');

		// default fee is not set for this month and year
		if (!$fee || !$fee->id)
		{
			$input->add_error('required', __(
					'For this month and year is not set default fee.'
			));
		}
	}
	
	/**
	 * Deduct member fees in given year and month if not deducted already.
	 * 
	 * @author Jiri Svitak, Ondrej Fibich
	 * @param integer $month Month of deduction
	 * @param integer $year Year of deduction
	 * @param integer $user_id Who is deducting
	 * @return integer Created transfers count
	 * @throws Exception On any error
	 */
	public static function worker_deduct_members_fees($month, $year, $user_id)
	{
		$deduct_day = date::get_deduct_day_to($month, $year);

		$created_transfers_count = 0;
		$total_amount = 0;
		$date = date('Y-m-d', mktime(0, 0, 0, $month, $deduct_day, $year));
		$creation_datetime = date('Y-m-d H:i:s');
		// finds default fee
		$fee_model = new Fee_Model();
		$fee = $fee_model->get_default_fee_by_date_type($date, 'regular member fee');

		if ($fee && $fee->id)
		{
			$default_fee = $fee->fee;
		}
		else
		{
			throw new Exception('Fees have not been set!');
		}

		$operating = ORM::factory('account')->where(
				'account_attribute_id', Account_attribute_Model::OPERATING
		)->find();

		$database = Database::instance();
		$account_model = new Account_Model();
		$accounts = $account_model->get_accounts_to_deduct($date);

		try
		{
			$db = new Transfer_Model();
			$db->transaction_start();
			// first sql for inserting transfers
			$sql_insert = "INSERT INTO transfers (origin_id, destination_id, ".
					"previous_transfer_id, member_id, user_id, type, datetime, ".
					"creation_datetime, text, amount) VALUES ";
			$values = array();
			// second sql for updating accounts
			$sql_update = "UPDATE accounts SET balance = CASE id ";
			$ids = array();
			// main cycle
			foreach ($accounts as $account)
			{
				// no deduct transfer for this date and account generated? then create one
				if ($account->transfer_id == 0)
				{
					$text = __('Deduction of member fee');
					if ($account->fee_is_set)
					{
						$amount = $account->fee;
						$text = ($account->fee_readonly) ? $text . ' - ' .
								__('' . $account->fee_name) : $text . ' - ' .
								$account->fee_name;
					}
					else
					{
						$amount = $default_fee;
					}
					// is amount bigger than zero?
					if ($amount > 0)
					{
						// insert
						$values[] = "($account->id, $operating->id, NULL, NULL, " .
								"$user_id, " . Transfer_Model::DEDUCT_MEMBER_FEE .
								", '$date', '$creation_datetime', '$text', $amount)";
						// update
						$sql_update .= "WHEN $account->id THEN " 
								. num::decimal_point($account->balance - $amount)
								. " ";
						$ids[] = $account->id;
						$total_amount += $amount;
						$created_transfers_count++;
					}
				}
			}
			
			if ($created_transfers_count > 0)
			{
				// single query for inserting transfers
				$sql_insert .= implode(",", $values);

				if (!$database->query($sql_insert))
					throw new Exception();

				// single query for updating credit account balances
				$ids_with_commas = implode(",", $ids);
				$sql_update .= "END WHERE id IN ($ids_with_commas)";

				if (!$database->query($sql_update))
					throw new Exception();

				// update also balance of operating account
				if (!$account_model->recalculate_account_balance_of_account($operating->id))
					throw new Exception();
			}
			
			$db->transaction_commit();
		}
		catch (Exception $e)
		{
			$db->transaction_rollback();
			throw $e;
		}
		
		return $created_transfers_count;
	}
	
	/**
	 * Deduct entrance fees.
	 * 
	 * @author Jiri Svitak, Ondrej Fibich
	 * @param integer $user_id Who is deducting
	 * @param integer $date Date of deduction [optional - default NOW]
	 * @return integer Created transfers count
	 * @throws Exception On any error
	 */
	public static function worker_deduct_entrance_fees($month, $year, $user_id)
	{
		$deduct_day = date::get_deduct_day_to($month, $year);
	
		$created_transfers_count = 0;
		$date = date('Y-m-d', mktime(0, 0, 0, $month, $deduct_day, $year));
		$creation_datetime = date('Y-m-d H:i:s');
		
		$infrastructure = ORM::factory('account')->where(
				'account_attribute_id', Account_attribute_Model::INFRASTRUCTURE
		)->find();
		
		$account_model = new Account_Model();
		$accounts = $account_model->get_accounts_to_deduct_entrance_fees(
			$date
		);
		
		try
		{
			$account_model->transaction_start();
			
			foreach ($accounts as $account)
			{
				Transfer_Model::insert_transfer(
						$account->id, $infrastructure->id, null, null,
						$user_id, Transfer_Model::DEDUCT_ENTRANCE_FEE, $date,
						$creation_datetime, __('Entrance fee'), $account->amount
				);
				$created_transfers_count++;
			}
			
			$account_model->transaction_commit();
			
			return $created_transfers_count;
		}
		catch (Exception $e)
		{
			$account_model->transaction_rollback();
			throw $e;
		}
	}
	
	/**
	 * Deduct device fees.
	 * 
	 * @author Michal Kliment
	 * @param integer $user_id Who is deducting
	 * @return integer Created transfers count
	 * @throws Exception On any error
	 */
	public static function worker_deduct_devices_fees($month, $year, $user_id)
	{
		$deduct_day = date::get_deduct_day_to($month, $year);
	
		$created_transfers_count = 0;
		$date = date('Y-m-d', mktime(0, 0, 0, $month, $deduct_day, $year));
		$creation_datetime = date('Y-m-d H:i:s');
		
		$operating = ORM::factory('account')->where(
				'account_attribute_id', Account_attribute_Model::OPERATING
		)->find();
		
		$account_model = new Account_Model();
		$accounts = $account_model->get_accounts_to_deduct_device_fees(
			$date
		);
		
		try
		{
			$account_model->transaction_start();
			
			foreach ($accounts as $account)
			{
				Transfer_Model::insert_transfer(
						$account->id, $operating->id, null, null,
						$user_id, Transfer_Model::DEDUCT_DEVICE_FEE, $date,
						$creation_datetime, __('Device repayments'),
						$account->amount
				);
				$created_transfers_count++;
			}
			
			$account_model->transaction_commit();
			
			return $created_transfers_count;
		}
		catch (Exception $e)
		{
			$account_model->transaction_rollback();
			throw $e;
		}
	}
	
	/**
	 * Creates transfers for given invoice item.
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_item_id
	 */
	public static function create_transfers_for_invoice_item($invoice_item_id)
	{
		$invoice_item = new Invoice_item_Model($invoice_item_id);
		$invoice = $invoice_item->invoice;
		
		if (empty($invoice->account_id))
		//nothing to create, no account assignment set
			return;
		
		//get item's account assignment
		$account_id = (!empty($invoice_item->account_id)) ? 
						$invoice_item->account_id : 
						$invoice->account_id;

		//check if transfers with same origin and destination exist
		$price_transfer = self::get_invoices_price_transfer($invoice, $account_id);
		$vat_transfer = self::get_invoices_vat_transfer($invoice);

		//get price and vat
		$price = money::get_price($invoice_item->price * $invoice_item->quantity,
									$invoice_item->vat_included, 
									$invoice_item->vat_rate->vat_rate,
									$invoice->discount);
		$vat = money::get_vat($invoice_item->price * $invoice_item->quantity,
									$invoice_item->vat_included, 
									$invoice_item->vat_rate->vat_rate,
									$invoice->discount);
		
		//create or edit transfers
		if (!empty($price_transfer))
		{
			//edit existing price transfer
			Transfer_Model::edit_transfer($price_transfer->id,
											$price_transfer->text,
											$price_transfer->amount + $price);

			$invoice_item->add($price_transfer);
		}
		else
		{
			//create new price transfer
			//set destination and origin for transfer
			list($orig_id, $dest_id) = self::get_accounts_for_invoices_price_transfer($invoice->invoice_type,
																						$account_id);
			
			//create transfer
			$transfer_id_price = Transfer_Model::insert_transfer(
							$orig_id, $dest_id, null, $invoice->member_id,
							null, null, $invoice->date_inv,
							date('Y-m-d H:i:s'), __('Invoice') . ' ID ' . $invoice->id,
							$price
			);
			
			$invoice_item->add(new Transfer_Model($transfer_id_price));
		}
		
		if ($vat != 0)
		{
			if (!empty($vat_transfer))
			{
				//edit existing vat transfer
				Transfer_Model::edit_transfer($vat_transfer->id,
												$vat_transfer->text,
												$vat_transfer->amount + $vat);

				$invoice_item->add($vat_transfer);
			}
			else
			{
				//create new vat transfer
				//set destination and origin for transfer
				list($orig_id, $dest_id) = self::get_accounts_for_invoices_vat_transfer($invoice->invoice_type);

				//create transfer
				$transfer_id_vat = Transfer_Model::insert_transfer(
								$orig_id, $dest_id, null, $invoice->member_id,
								null, null, $invoice->date_inv,	
								date('Y-m-d H:i:s'), 
								__('Invoice') . ' ID ' . $invoice->id, $vat
				);

				$invoice_item->add(new Transfer_Model($transfer_id_vat));
			}
		}

		$invoice_item->save_throwable();
	}
	
	/**
	 * Updates transfers for given invoice item
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_item_id
	 */
	public static function update_transfers_for_invoice_item($invoice_item_id)
	{
		$invoice_item = new Invoice_item_Model($invoice_item_id);
		$invoice = $invoice_item->invoice;
		
		//no account assignment - should have no transfers
		if (empty($invoice->account_id))
		{
			if (count($invoice_item->transfers) > 0)
				self::delete_transfers_for_invoice_item ($invoice_item->id);
			
			return;
		}
		
		//no transfers - create new ones
		if (count($invoice_item->transfers) == 0)
		{
			self::create_transfers_for_invoice_item ($invoice_item->id);
			return;
		}
		
		//update existing transfers
		//get current account assignment for invoice item
		$account_id_new = empty($invoice_item->account_id) ? 
						$invoice->account_id :
						$invoice_item->account_id;

		//get invoices vat transfer and new price transfer
		$vat_transfer = self::get_invoices_vat_transfer($invoice);
		$price_transfer_new = self::get_invoices_price_transfer($invoice, 
																$account_id_new);
		
		//look for an original price transfer and original account assignment
		$vat_id = self::get_vat_account_id();
		
		foreach ($invoice_item->transfers as $transfer)
			if ($transfer->origin_id != $vat_id && 
					$transfer->destination_id != $vat_id)
				$price_transfer = $transfer;
		
		$account_id = $invoice->invoice_type == Invoice_Model::TYPE_ISSUED ?
								$price_transfer->origin_id :
								$price_transfer->destination_id;

		//get price and vat of the item
		$item_price = money::get_price($invoice_item->price * $invoice_item->quantity,
										$invoice_item->vat_included, 
										$invoice_item->vat_rate->vat_rate,
										$invoice_item->invoice->discount);
		
		$item_vat = money::get_vat($invoice_item->price * $invoice_item->quantity,
									$invoice_item->vat_included, 
									$invoice_item->vat_rate->vat_rate,
									$invoice_item->invoice->discount);
		
		//check if account assignment has changed
		if ($account_id != $account_id_new)
		{
			//check if its possible to edit existing transfer
			$edit_possible = true;

			if (!empty($price_transfer_new) ||
					count($price_transfer->invoice_items) > 1 ||
					(!empty($invoice->rounding_transfer_id) &&
					($invoice->account_id == $account_id_new ||
					$invoice->account_id == $account_id)))
				$edit_possible = false;

			
			if ($edit_possible)
			{
				//edit existing transfer
				if ($invoice_item->invoice->invoice_type == Invoice_Model::TYPE_ISSUED)
				{
					Transfer_Model::edit_transfer($price_transfer->id, 
													$price_transfer->text,
													$item_price, 
													$account_id_new);
				}
				else
				{
					Transfer_Model::edit_transfer($price_transfer->id, 
													$price_transfer->text,
													$item_price, 
													null,
													$account_id_new);
				}
			}
			else
			{
				//delete and create new transfers
				//deleting
				if (count($price_transfer->invoice_items) == 1 &&
						$price_transfer->id != $invoice->rounding_transfer_id)
				{
					Transfer_Model::delete_transfer($price_transfer->id);
				}
				else
				{					
					$amount = self::get_transfer_amount_invoice($invoice, 
																$price_transfer);
					
					$amount -= money::get_price($invoice_item->price * $invoice_item->quantity,
													$invoice_item->vat_included, 
													$invoice_item->vat_rate->vat_rate,
													$invoice->discount);
					
					Transfer_Model::edit_transfer($price_transfer->id, 
													$price_transfer->text,
													$amount);
					
					$invoice_item->remove($price_transfer);
				}

				//create
				if (!empty($price_transfer_new))
				{
					//edit existing price transfer
					Transfer_Model::edit_transfer($price_transfer_new->id, 
													$price_transfer_new->text,
													$price_transfer_new->amount + $item_price);
					
					$invoice_item->add($price_transfer_new);
				}
				else
				{
					//create new price transfer
					//set destination and origin for transfer
					list($orig_id, $dest_id) = self::get_accounts_for_invoices_price_transfer($invoice->invoice_type,
																								$account_id_new);
			
					//create transfer
					$transfer_id_price = Transfer_Model::insert_transfer(
									$orig_id, $dest_id, null, $invoice->member_id,
									null, null, $invoice->date_inv,
									date('Y-m-d H:i:s'), 
									__('Invoice') . ' ID ' . $invoice->id, $item_price
					);
					
					$invoice_item->add(new Transfer_Model($transfer_id_price));
				}
				
				$invoice_item->save_throwable();
			}
		}
		else
		{
			//check if price has changed
			//get original price
			if (count($price_transfer->invoice_items) == 1 &&
					$invoice->rounding_transfer_id != $price_transfer->id)
				$total_price = $item_price;
			else
				$total_price = self::get_transfer_amount_invoice($invoice, 
																	$price_transfer);

			if ($price_transfer->amount != $total_price)
			{
				Transfer_Model::edit_transfer($price_transfer->id,
												$price_transfer->text,
												$total_price);
			}
		}

		//update vat transfer
		if (empty($vat_transfer))
		{
			if ($item_vat != 0)
			{
				//create vat transfer
				//set destination and origin for transfer
				list($orig_id, $dest_id) = self::get_accounts_for_invoices_vat_transfer($invoice->invoice_type);

				//create transfer
				$transfer_id_price = Transfer_Model::insert_transfer(
										$orig_id, $dest_id, null, $invoice->member_id,
										null, null, $invoice->date_inv,
										date('Y-m-d H:i:s'),
										__('Invoice') . ' ID ' . $invoice->id,
										$item_vat
				);

				$invoice_item->add(new Transfer_Model($transfer_id_price));
				$invoice_item->save_throwable();
			}
		}
		else
		{
			$belongs_to_item = false;
			
			foreach ($invoice_item->transfers as $transfer)
			{
				if ($transfer->id == $vat_transfer->id)
				{
					$belongs_to_item = true;
					break;
				}
			}
	
			if ($item_vat == 0 && $belongs_to_item)
			{
				//delete vat transfer
				if (count($vat_transfer->invoice_items) == 1)
				{
					Transfer_Model::delete_transfer($vat_transfer->id);
				}
				else
				{
					$total_vat = self::get_transfer_amount_invoice ($invoice, 
																	$vat_transfer);

					Transfer_Model::edit_transfer($vat_transfer->id, 
													$vat_transfer->text, 
													$total_vat);
				}

				$invoice_item->remove($vat_transfer);
				$invoice_item->save_throwable();
			}
			else
			{
				//check vat amount on transfer and edit if needed
				if (count($vat_transfer->invoice_items) == 1 && $belongs_to_item)
					$total_vat = $item_vat;
				else
					$total_vat = self::get_transfer_amount_invoice ($invoice, 
																	$vat_transfer);

				if (!$belongs_to_item)
				{
					$total_vat += $item_vat;
					$invoice_item->add($vat_transfer);
					$invoice_item->save_throwable();
				}
				
				if ($total_vat != $vat_transfer->amount)
				{
					Transfer_Model::edit_transfer($vat_transfer->id, 
													$vat_transfer->text, 
													$total_vat);
				}
			}
		}
	}
	
	/**
	 * Deletes transfers for given invoice item
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_item_id
	 */
	public static function delete_transfers_for_invoice_item($invoice_item_id)
	{
		$invoice_item = new Invoice_item_Model($invoice_item_id);
		
		//get vat account id
		$vat_id = self::get_vat_account_id();

		//if there are no transfers to delete
		if (count($invoice_item->transfers) == 0)
			return;
		elseif (count($invoice_item->transfers) == 1)
		//only 1 transfer with price, no vat transfer
		{
			$price_transfer = $invoice_item->transfers->current();
			$vat_transfer = NULL;
		}
		else
		// has both price and vat transfer
		{
			$price_transfer = NULL;
			$vat_transfer = NULL;
			
			foreach ($invoice_item->transfers as $transfer)
			{
				if ($transfer->origin_id == $vat_id ||
					$transfer->destination_id == $vat_id)
					$vat_transfer = $transfer;
				else
					$price_transfer = $transfer;
			}
		}

		if (count($price_transfer->invoice_items) == 1 &&
				$invoice_item->invoice->rounding_transfer_id != $price_transfer->id)
		{
			//price transfer belongs only to one invoice item
			Transfer_Model::delete_transfer($price_transfer->id);
		}
		else
		{
			//transfer belongs to more then one invoice items
			$item_price = money::get_price($invoice_item->price * $invoice_item->quantity,
											$invoice_item->vat_included,
											$invoice_item->vat_rate->vat_rate,
											$invoice_item->invoice->discount);

			Transfer_Model::edit_transfer($price_transfer->id, 
											$price_transfer->text, 
											$price_transfer->amount - $item_price);
			
			$invoice_item->remove($price_transfer);
			$invoice_item->save_throwable();
		}

		if (!empty($vat_transfer))
		{
			if (count($vat_transfer->invoice_items) == 1)
			{
				//price transfer belongs only to one invoice item
				Transfer_Model::delete_transfer($vat_transfer->id);
			}
			else
			{
				$item_vat = money::get_vat($invoice_item->price * $invoice_item->quantity,
											$invoice_item->vat_included,
											$invoice_item->vat_rate->vat_rate,
											$invoice_item->invoice->discount);

				Transfer_Model::edit_transfer($vat_transfer->id, 
												$vat_transfer->text, 
												$vat_transfer->amount - $item_vat);
				
				$invoice_item->remove($vat_transfer);
				$invoice_item->save_throwable();
			}
		}
	}
	
	/**
	 * Deletes transfers for given invoice
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_id
	 */
	public static function delete_transfers_for_invoice($invoice_id)
	{
		$invoice = new Invoice_Model($invoice_id);
		
		if (!empty($invoice->rounding_transfer_id))
		{		
			Transfer_Model::delete_transfer($invoice->rounding_transfer_id);
		}
		
		foreach ($invoice->invoice_items as $item)
			foreach ($item->transfers as $transfer)
				Transfer_Model::delete_transfer ($transfer->id);
	}
	
	/**
	 * Updates transfers for invoice items belonging to invoice when default account 
	 * assignment or/and discount is changed.
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_id
	 */
	public static function update_transfers_for_invoice_edit($invoice_id)
	{
		$invoice = new Invoice_Model($invoice_id);
		
		//check if invoice has items
		if (count($invoice->invoice_items) == 0)
			return;
		
		//check if account assignment is set
		if (empty($invoice->account_id))
		{
			self::delete_transfers_for_invoice($invoice->id);
			return;
		}
		
		//check if account assignment has changed from null
		$invoice_item = $invoice->invoice_items->current();
		
		if (count($invoice_item->transfers) == 0)
		{
			//create transfers for every item again
			foreach ($invoice->invoice_items as $item)
				self::create_transfers_for_invoice_item ($item->id);
			
			return;
		}
		
		//get VAT account id
		$vat_id = self::get_vat_account_id();
		
		//find first price transfer
		foreach ($invoice->invoice_items as $item)
			foreach ($item->transfers as $transfer)
				if ($transfer->origin_id != $vat_id  &&
						$transfer->destination_id != $vat_id &&
						$transfer->amount != 0)
				{
					$price_transfer = $transfer;
					break 2;
				}
		
		//calculate price again
		$price = self::get_transfer_amount_invoice($invoice, $price_transfer);
		
		//if discount has changed
		if ($price != $price_transfer->amount)
		{
			//recalculate transfers
			//array for already recalculated transfer ids
			$updated = array();
			
			foreach ($invoice->invoice_items as $item)
			{
				foreach ($item->transfers as $transfer)
				{
					if (in_array($transfer->id, $updated))
						continue;
					
					$amount = self::get_transfer_amount_invoice($invoice, 
																$transfer);
					
					if ($amount != $transfer->amount)
						Transfer_Model::edit_transfer($transfer->id, 
														$transfer->text, 
														$amount);
					
					$updated[] = $transfer->id;
				}
			}
		}
		
		//check if default account assignment has changed
		$price_transfer = NULL;
		$account_id = NULL;
		
		//look for an items with default account assignment and get its id
		foreach ($invoice->invoice_items as $item)
			if ($item->account_id == NULL)
			{
				foreach ($item->transfers as $transfer)
					if ($transfer->origin_id != $vat_id  &&
						$transfer->destination_id != $vat_id)
					{
						$account_id = $invoice->invoice_type == Invoice_Model::TYPE_ISSUED ? 
											$transfer->origin_id : $transfer->destination_id;
						$price_transfer = $transfer;
						break 2;
					}
			}
		
		//no items with default account assignment
		if (empty($account_id))
			return;
			
		//if default account assignment has changed
		if ($invoice->account_id != $account_id)
		{
			$price_transfer_new = self::get_invoices_price_transfer($invoice, 
																	$invoice->account_id);
			
			//get the count of items with default account assignment and calculate
			//their price + the rounding of invoice
			$count = 0;
			$amount = 0;
			
			foreach ($invoice->invoice_items as $item)
			{
				if (empty($item->account_id))
				{
					$count++;
					$amount += money::get_price($item->price * $item->quantity,
													$item->vat_included,
													$item->vat_rate->vat_rate,
													$invoice->discount);
				}
			}
			
			$total = Invoices_Controller::get_total($invoice->id);
			$amount += round(Invoices_Controller::round_price($total, $invoice->rounding_type) -
								$total, 2);
			
			if (count($price_transfer->invoice_items) == $count 
					&& empty($price_transfer_new))
			{
				//editing transfer is possible
				if ($invoice->invoice_type == Invoice_Model::TYPE_ISSUED)
					Transfer_Model::edit_transfer($price_transfer->id, 
													$price_transfer->text, 
													$price_transfer->amount,
													$invoice->account_id);
				else
					Transfer_Model::edit_transfer($price_transfer->id, 
													$price_transfer->text, 
													$price_transfer->amount,
													null,
													$invoice->account_id);		
			}
			else
			{
				//if original transfer is common for items with default and set
				//account assignment
				if (count($price_transfer->invoice_items) != $count)
				{
					foreach ($invoice->invoice_items as $item)
					{
						if (empty($item->account_id))
						{
							$item->remove($price_transfer);
							$item->save_throwable();
						}
					}
					
					//edit price on transfer
					Transfer_Model::edit_transfer($price_transfer->id, 
													$price_transfer->text, 
													$price_transfer->amount - $amount);
				}
				else
				{
					//delete transfers
					Transfer_Model::delete_transfer($price_transfer->id);
				}
				
				if (empty($price_transfer_new))
				{		
					//set destination and origin for transfer
					list($orig_id, $dest_id) = self::get_accounts_for_invoices_price_transfer($invoice->invoice_type,
																								$invoice->account_id);
					
					//create transfer
					$transfer_id = Transfer_Model::insert_transfer(
									$orig_id, $dest_id, null, $invoice->member_id,
									null, null, $invoice->date_inv,
									date('Y-m-d H:i:s'), __('Invoice') . ' ID ' . $invoice->id,
									$amount
					);

					foreach ($invoice->invoice_items as $item)
					{
						if (empty($item->account_id))
						{
							$item->add(new Transfer_Model($transfer_id));
							$item->save_throwable();
						}
					}
					
					$invoice->rounding_transfer_id = $transfer_id;
				}
				else
				{
					foreach ($invoice->invoice_items as $item)
					{
						if (empty($item->account_id))
						{
							$item->add($price_transfer_new);
							$item->save_throwable();
						}
					}
					
					//edit existing
					Transfer_Model::edit_transfer($price_transfer_new->id, 
													$price_transfer_new->text, 
													$price_transfer_new->amount + $amount);
					
					$invoice->rounding_transfer_id = $price_transfer_new->id;
				}
				
				$invoice->save_throwable();
			}
		}
	}
	
	/**
	 * Updates rounding transfer belonging to given invoice.
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_id
	 */
	public static function update_rounding_transfer_for_invoice($invoice_id)
	{
		$invoice = new Invoice_Model($invoice_id);
		
		if (empty($invoice->account_id))
		{
			if (!empty($invoice->rounding_transfer_id))
			{
				Transfer_Model::delete_transfer($invoice->rounding_transfer_id);
			}
			
			return;
		}
		
		$total = Invoices_Controller::get_total($invoice->id);
		$rounding_amount = round(Invoices_Controller::round_price($total, $invoice->rounding_type)
									- $total, 2);
		$original_r_amount = 0;
		$original_account_id = null;
		
		//if there is existing transfer with rounding amount
		if (!empty($invoice->rounding_transfer_id))
		{
			//get original rounding amount and account assignment
			if (count($invoice->rounding_transfer->invoice_items) == 0)
			{
				$original_r_amount = $invoice->rounding_transfer->amount;
			}
			else
			{
				$original_r_amount = $invoice->rounding_transfer->amount;
				
				foreach ($invoice->rounding_transfer->invoice_items as $item)
					$original_r_amount -= money::get_price($item->price * $item->quantity,
															$item->vat_included,
															$item->vat_rate->vat_rate,
															$invoice->discount);
			}
			
			$original_account_id = $invoice->invoice_type == Invoice_Model::TYPE_ISSUED ?
									$invoice->rounding_transfer->origin_id :
									$invoice->rounding_transfer->destination_id;
		}

		//if there is nothing to update - return
		if ($original_account_id == $invoice->account_id &&
				$rounding_amount == $original_r_amount)
			return;
		
		//if account assignment has changed or new rounding amount is 0
		if(!empty($invoice->rounding_transfer_id) && 
				($original_account_id != $invoice->account_id ||
				$rounding_amount == 0))
		{
			//delete existing transfer
			if (count($invoice->rounding_transfer->invoice_items) == 0)
			{
				Transfer_Model::delete_transfer($invoice->rounding_transfer_id);
			}
			else 
			{	
				Transfer_Model::edit_transfer($invoice->rounding_transfer_id,
												$invoice->rounding_transfer->text,
												$invoice->rounding_transfer->amount - $original_r_amount);
			}
			
			$invoice->rounding_transfer_id = null;
		}
		
		if ($rounding_amount != 0)
		{
			//if rounding transfer doesnt exist 
			if (empty($invoice->rounding_transfer_id))
			{
				//create new transfer or add to exisiting
				if ($rounding_amount != 0)
				{
					$existing_transfer = self::get_invoices_price_transfer($invoice, 
																			$invoice->account_id);

					if (empty($existing_transfer))
					{
						//if there is no exisiting item with same account assignment,
						//create new transfer
						list($orig_id, $dest_id) = self::get_accounts_for_invoices_price_transfer($invoice->invoice_type,
																									$invoice->account_id);

						$invoice->rounding_transfer_id = Transfer_Model::insert_transfer(
															$orig_id, $dest_id, null, 
															$invoice->member_id, null, null, 
															$invoice->date_inv,	date('Y-m-d H:i:s'), 
															__('Invoice') . ' ID ' . $invoice->id,
															$rounding_amount);
					}
					else
					{
						//add rounding amount to existing transfer
						Transfer_Model::edit_transfer($existing_transfer->id,
														$existing_transfer->text,
														$existing_transfer->amount + $rounding_amount);

						$invoice->rounding_transfer_id = $existing_transfer->id;
					}
				}
			}
			else
			{
				//if account assignment hasnt changed, but rounding amount has 
				//edit transfer with new amount
				Transfer_Model::edit_transfer($invoice->rounding_transfer->id,
												$invoice->rounding_transfer->text,
												$invoice->rounding_transfer->amount - 
													$original_r_amount + $rounding_amount);
			}
		}
		
		$invoice->save_throwable();
	}
	
	/**
	 * Shows all transfers belonging to given invoice.
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_id
	 */
	public function show_by_invoice($invoice_id)
	{
		// access rights
		if (!$this->acl_check_view('Accounts_Controller', 'transfers') ||
				!$this->acl_check_view('Invoices_Controller', 'invoices'))
			Controller::Error(ACCESS);
		
		$transfer_model = new Transfer_Model();
		$transfers = $transfer_model->get_transfers_for_invoice($invoice_id);
		
		// create grid
		$grid = new Grid('invoices', '', array
		(
				'separator'		   		=> '<br /><br />',
				'use_paginator'	   		=> false,
				'use_selector'	   		=> false
		));
		
		$grid->field('id');
		
		$grid->link_field('destination_id')
				->link('transfers/show_by_account', 'destination_account')
				->label('Drs');
		
		$grid->link_field('origin_id')
				->link('transfers/show_by_account', 'origin_account')
				->label('Crs');
		
		$grid->field('datetime')
				->label('Date and time');
		
		$grid->callback_field('amount')
				->callback('callback::price');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Accounts_Controller', 'transfers'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('transfers/show');
		}

		$grid->datasource($transfers);

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('invoices/show_all', 'Invoices',
						$this->acl_check_view('Invoices_Controller', 'invoices'))
				->link('invoices/show/' . $invoice_id, __('Invoice') . '(' . $invoice_id . ')',
						$this->acl_check_view('Invoices_Controller', 'invoices'))
				->text(__('Invoice accounting'));

		
		$view = new View('main');
		$view->title = __('Invoice accounting');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('show_all');
		$view->content->headline = __('Invoice accounting');
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Returns amount calculated from transfers invoice items and rounding amount 
	 * on invoice.
	 * 
	 * @author Jan Dubina
	 * 
	 * @param Invoice_Model $invoice
	 * $param Transfer_Model $transfer
	 * 
	 * @return double recalculated amount
	 */
	private static function get_transfer_amount_invoice($invoice, $transfer)
	{
		$amount = 0;
		$vat_transfer = false;

		$vat_id = self::get_vat_account_id();
		
		//check transfer is vat transfer
		if ($transfer->origin_id == $vat_id ||
				$transfer->destination_id == $vat_id)
			$vat_transfer = true;

		//recalculate amount
		foreach ($transfer->invoice_items as $item) {
			if ($vat_transfer)
				$amount += money::get_vat($item->price * $item->quantity,
											$item->vat_included,
											$item->vat_rate->vat_rate,
											$item->invoice->discount);
			else
				$amount += money::get_price($item->price * $item->quantity,
											$item->vat_included,
											$item->vat_rate->vat_rate,
											$item->invoice->discount);
		}
		
		if ($invoice->rounding_transfer_id == $transfer->id)
		{
			$total = Invoices_Controller::get_total($invoice->id);
			$amount += round(Invoices_Controller::round_price($total, $invoice->rounding_type)
								- $total, 2);
		}
		
		return $amount;
	}
	
	/**
	 * Returns price transfer of given invoice.
	 * 
	 * @author Jan Dubina
	 * 
	 * @param Invoice_Model $invoice
	 * $param integer $account_id
	 * 
	 * @return Transfer_Model
	 */
	private static function get_invoices_price_transfer($invoice, $account_id)
	{
		$rtransfer = null;
		
		if (!empty($invoice->rounding_transfer_id) &&
				($invoice->rounding_transfer->origin_id == $account_id ||
					$invoice->rounding_transfer->destination_id == $account_id))
			return $invoice->rounding_transfer;
		
		foreach ($invoice->invoice_items as $item)
		{
			if ($item->account_id == $account_id ||
					(empty($item->account_id) &&
					$invoice->account_id == $account_id))
			{
				foreach ($item->transfers as $transfer)
					if ($transfer->origin_id == $account_id ||
							$transfer->destination_id == $account_id)
					{
						$rtransfer = $transfer;
						break 2;
					}
			}
		}
		
		return $rtransfer;
	}
	
	/**
	 * Returns vat transfer of given invoice.
	 * 
	 * @author Jan Dubina
	 * 
	 * @param Invoice_Model $invoice
	 * 
	 * @return Transfer_Model
	 */
	private static function get_invoices_vat_transfer($invoice)
	{
		$rtransfer = null;
		
		$account_model = new Account_Model();
		$vat_id = $account_model->get_account_id_by_account_attribute_and_member(Account_attribute_Model::VAT, 
																					Member_Model::ASSOCIATION);
		
		foreach ($invoice->invoice_items as $item)
		{
				foreach ($item->transfers as $transfer)
					if ($transfer->origin_id == $vat_id ||
							$transfer->destination_id == $vat_id)
					{
						$rtransfer = $transfer;
						break 2;
					}
		}
		
		return $rtransfer;
	}
	
	/**
	 * Returns origin and destination accounts for price transfer and given invoice type.
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $invoice_type
	 * @param integer $account_id
	 * 
	 * @return array
	 */
	private static function get_accounts_for_invoices_price_transfer($invoice_type, $account_id)
	{
		$ra = array();
		$account_model = new Account_Model();
		
		if ($invoice_type == Invoice_Model::TYPE_ISSUED)
		{
			$ra[] = $account_id;
			$ra[] = $account_model->get_account_id_by_account_attribute_and_member(Account_attribute_Model::PURCHASERS,
																						Member_Model::ASSOCIATION);
		}
		else
		{
			$ra[] = $account_model->get_account_id_by_account_attribute_and_member(Account_attribute_Model::SUPPLIERS,
																						Member_Model::ASSOCIATION);
			$ra[] = $account_id;
		}
		
		return $ra;
	}
	
	/**
	 * Returns origin and destination accounts for vat transfer and given invoice type.
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $invoice_type
	 * 
	 * @return array
	 */
	private static function get_accounts_for_invoices_vat_transfer($invoice_type)
	{
		$ra = array();
		$account_model = new Account_Model();

		$vat_id = self::get_vat_account_id();

		if ($invoice_type == Invoice_Model::TYPE_ISSUED)
		{
			$ra[] = $vat_id;
			$ra[] = $account_model->get_account_id_by_account_attribute_and_member(Account_attribute_Model::PURCHASERS,
																						Member_Model::ASSOCIATION);
		}
		else
		{
			$ra[] = $account_model->get_account_id_by_account_attribute_and_member(Account_attribute_Model::SUPPLIERS,
																						Member_Model::ASSOCIATION);
			$ra[] = $vat_id;
		}
		
		return $ra;
	}
	
	/**
	 * Returns id for VAT account.
	 * 
	 * @author Jan Dubina
	 * 
	 * @return integer
	 */
	private static function get_vat_account_id()
	{
		$account_model = new Account_Model();
		return $account_model->get_account_id_by_account_attribute_and_member(Account_attribute_Model::VAT, 
																				Member_Model::ASSOCIATION);
	}
	
	/**
	 * Creates transfers for given voucher item.
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_item_id
	 */
	public static function create_transfers_for_voucher_item($voucher_item_id)
	{
		$voucher_item = new Voucher_item_Model($voucher_item_id);
		$voucher = $voucher_item->voucher;
		
		if (empty($voucher->account_id))
		//nothing to create, no account assignment set
			return;
		
		//get item's account assignment
		$account_id = (!empty($voucher_item->account_id)) ? 
						$voucher_item->account_id : 
						$voucher->account_id;

		//check if transfers with same origin and destination exist
		$price_transfer = self::get_vouchers_price_transfer($voucher, $account_id);
		$vat_transfer = self::get_vouchers_vat_transfer($voucher);

		//get price and vat
		$price = money::get_price($voucher_item->price * $voucher_item->quantity,
									$voucher_item->vat_included, 
									$voucher_item->vat_rate->vat_rate);
		$vat = money::get_vat($voucher_item->price * $voucher_item->quantity,
									$voucher_item->vat_included, 
									$voucher_item->vat_rate->vat_rate);
		
		//create or edit transfers
		if (!empty($price_transfer))
		{
			//edit existing price transfer
			Transfer_Model::edit_transfer($price_transfer->id,
											$price_transfer->text,
											$price_transfer->amount + $price);

			$voucher_item->add($price_transfer);
		}
		else
		{
			//create new price transfer
			//set destination and origin for transfer
			list($orig_id, $dest_id) = self::get_accounts_for_vouchers_price_transfer($voucher, 
																						$account_id);
			
			//create transfer
			$transfer_id_price = Transfer_Model::insert_transfer(
							$orig_id, $dest_id, null, $voucher->member_id,
							null, null, $voucher->date_issued, date('Y-m-d H:i:s'),
							__('Voucher') . ' ID ' . $voucher->id, $price
			);
			
			$voucher_item->add(new Transfer_Model($transfer_id_price));
		}
		
		if ($vat != 0)
		{
			if (!empty($vat_transfer))
			{
				//edit existing vat transfer
				Transfer_Model::edit_transfer($vat_transfer->id,
												$vat_transfer->text,
												$vat_transfer->amount + $vat);

				$voucher_item->add($vat_transfer);
			}
			else
			{
				//create new vat transfer
				//set destination and origin for transfer
				list($orig_id, $dest_id) = self::get_accounts_for_vouchers_vat_transfer($voucher);

				//create transfer
				$transfer_id_vat = Transfer_Model::insert_transfer(
								$orig_id, $dest_id, null, $voucher->member_id,
								null, null, $voucher->date_issued, date('Y-m-d H:i:s'), 
								__('Voucher') . ' ID ' . $voucher->id, $vat
				);

				$voucher_item->add(new Transfer_Model($transfer_id_vat));
			}
		}

		$voucher_item->save_throwable();
	}
	
	/**
	 * Updates transfers for given voucher item
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_item_id
	 */
	public static function update_transfers_for_voucher_item($voucher_item_id)
	{
		$voucher_item = new Voucher_item_Model($voucher_item_id);
		$voucher = $voucher_item->voucher;
		
		//no account assignment - should have no transfers
		if (empty($voucher->account_id))
		{
			if (count($voucher_item->transfers) > 0)
				self::delete_transfers_for_voucher_item ($voucher_item->id);
			
			return;
		}
		
		//no transfers - create new ones
		if (count($voucher_item->transfers) == 0)
		{
			self::create_transfers_for_voucher_item ($voucher_item->id);
			return;
		}
		
		//update existing transfers
		//get current account assignment for invoice item
		$account_id_new = empty($voucher_item->account_id) ? 
						$voucher->account_id :
						$voucher_item->account_id;

		//get invoices vat transfer and new price transfer
		$vat_transfer = self::get_vouchers_vat_transfer($voucher);
		$price_transfer_new = self::get_vouchers_price_transfer($voucher, 
																$account_id_new);

		//look for an original price transfer and original account assignment
		$vat_id = self::get_vat_account_id();
		
		foreach ($voucher_item->transfers as $transfer)
			if ($transfer->origin_id != $vat_id && 
					$transfer->destination_id != $vat_id)
				$price_transfer = $transfer;
		
		$account_id = $voucher->voucher_type == Voucher_Model::TYPE_RECEIPT ?
								$price_transfer->origin_id :
								$price_transfer->destination_id;

		//get price and vat of the item
		$item_price = money::get_price($voucher_item->price * $voucher_item->quantity,
										$voucher_item->vat_included, 
										$voucher_item->vat_rate->vat_rate);
		
		$item_vat = money::get_vat($voucher_item->price * $voucher_item->quantity,
									$voucher_item->vat_included, 
									$voucher_item->vat_rate->vat_rate);
		
		//check if account assignment has changed
		if ($account_id != $account_id_new)
		{
			//check if its possible to edit existing transfer
			$edit_possible = true;

			if (!empty($price_transfer_new) ||
					count($price_transfer->voucher_items) > 1 ||
					(!empty($voucher->rounding_transfer_id) &&
					($voucher->account_id == $account_id_new ||
					$voucher->account_id == $account_id)))
				$edit_possible = false;

			
			if ($edit_possible)
			{
				//edit existing transfer
				if ($voucher->voucher_type == Voucher_Model::TYPE_RECEIPT)
				{
					Transfer_Model::edit_transfer($price_transfer->id, 
													$price_transfer->text,
													$item_price, 
													$account_id_new);
				}
				else
				{
					Transfer_Model::edit_transfer($price_transfer->id, 
													$price_transfer->text,
													$item_price, 
													null,
													$account_id_new);
				}
			}
			else
			{
				//delete and create new transfers
				//deleting
				if (count($price_transfer->voucher_items) == 1 &&
						$price_transfer->id != $voucher->rounding_transfer_id)
				{
					Transfer_Model::delete_transfer($price_transfer->id);
				}
				else
				{					
					$amount = self::get_transfer_amount_voucher($voucher, 
																$price_transfer);
					
					$amount -= money::get_price($voucher_item->price * $voucher_item->quantity,
													$voucher_item->vat_included, 
													$voucher_item->vat_rate->vat_rate);
					
					Transfer_Model::edit_transfer($price_transfer->id, 
													$price_transfer->text,
													$amount);
					
					$voucher_item->remove($price_transfer);
				}

				//create
				if (!empty($price_transfer_new))
				{
					//edit existing price transfer
					Transfer_Model::edit_transfer($price_transfer_new->id, 
													$price_transfer_new->text,
													$price_transfer_new->amount + $item_price);
					
					$voucher_item->add($price_transfer_new);
				}
				else
				{
					//create new price transfer
					//set destination and origin for transfer
					list($orig_id, $dest_id) = self::get_accounts_for_vouchers_price_transfer($voucher,
																								$account_id_new);
			
					//create transfer
					$transfer_id_price = Transfer_Model::insert_transfer(
									$orig_id, $dest_id, null, $voucher->member_id,
									null, null, $voucher->date_issued, date('Y-m-d H:i:s'),
									__('Voucher') . ' ID ' . $voucher->id, $item_price
					);
					
					$voucher_item->add(new Transfer_Model($transfer_id_price));
				}
				
				$voucher_item->save_throwable();
			}
		}
		else
		{
			//check if price has changed
			//get original price
			if (count($price_transfer->voucher_items) == 1 &&
					$voucher->rounding_transfer_id != $price_transfer->id)
				$total_price = $item_price;
			else
				$total_price = self::get_transfer_amount_voucher($voucher,
																	$price_transfer);

			if ($price_transfer->amount != $total_price)
			{
				Transfer_Model::edit_transfer($price_transfer->id,
												$price_transfer->text,
												$total_price);
			}
		}

		//update vat transfer
		if (empty($vat_transfer))
		{
			if ($item_vat != 0)
			{
				//create vat transfer
				//set destination and origin for transfer
				list($orig_id, $dest_id) = self::get_accounts_for_vouchers_vat_transfer($voucher);

				//create transfer
				$transfer_id_price = Transfer_Model::insert_transfer(
										$orig_id, $dest_id, null, $voucher->member_id,
										null, null, $voucher->date_issued,
										date('Y-m-d H:i:s'), 
										__('Voucher') . ' ID ' . $voucher->id,
										$item_vat
				);

				$voucher_item->add(new Transfer_Model($transfer_id_price));
				$voucher_item->save_throwable();
			}
		}
		else
		{
			$belongs_to_item = false;
			
			foreach ($voucher_item->transfers as $transfer)
			{
				if ($transfer->id == $vat_transfer->id)
				{
					$belongs_to_item = true;
					break;
				}
			}
	
			if ($item_vat == 0 && $belongs_to_item)
			{
				//delete vat transfer
				if (count($vat_transfer->voucher_items) == 1)
				{
					Transfer_Model::delete_transfer($vat_transfer->id);
				}
				else
				{
					$total_vat = self::get_transfer_amount_voucher ($voucher, 
																	$vat_transfer);

					Transfer_Model::edit_transfer($vat_transfer->id, 
													$vat_transfer->text, 
													$total_vat);
				}

				$voucher_item->remove($vat_transfer);
				$voucher_item->save_throwable();
			}
			else
			{
				//check vat amount on transfer and edit if needed
				if (count($vat_transfer->voucher_items) == 1 && $belongs_to_item)
					$total_vat = $item_vat;
				else
					$total_vat = self::get_transfer_amount_voucher ($voucher, 
																	$vat_transfer);

				if (!$belongs_to_item)
				{
					$total_vat += $item_vat;
					$voucher_item->add($vat_transfer);
					$voucher_item->save_throwable();
				}
				
				if ($total_vat != $vat_transfer->amount)
				{
					Transfer_Model::edit_transfer($vat_transfer->id, 
													$vat_transfer->text, 
													$total_vat);
				}
			}
		}
	}
	
	/**
	 * Deletes transfers for given voucher item
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_item_id
	 */
	public static function delete_transfers_for_voucher_item($voucher_item_id)
	{
		$voucher_item = new Voucher_item_Model($voucher_item_id);
		
		//get vat account id
		$vat_id = self::get_vat_account_id();

		//if there are no transfers to delete
		if (count($voucher_item->transfers) == 0)
			return;
		elseif (count($voucher_item->transfers) == 1)
		//only 1 transfer with price, no vat transfer
		{
			$price_transfer = $voucher_item->transfers->current();
			$vat_transfer = NULL;
		}
		else
		// has both price and vat transfer
		{
			$price_transfer = NULL;
			$vat_transfer = NULL;
			
			foreach ($voucher_item->transfers as $transfer)
			{
				if ($transfer->origin_id == $vat_id ||
					$transfer->destination_id == $vat_id)
					$vat_transfer = $transfer;
				else
					$price_transfer = $transfer;
			}
		}

		if (count($price_transfer->voucher_items) == 1 &&
				$voucher_item->voucher->rounding_transfer_id != $price_transfer->id)
		{
			//price transfer belongs only to one invoice item
			Transfer_Model::delete_transfer($price_transfer->id);
		}
		else
		{
			//transfer belongs to more then one invoice items
			$item_price = money::get_price($voucher_item->price * $voucher_item->quantity,
											$voucher_item->vat_included,
											$voucher_item->vat_rate->vat_rate);

			Transfer_Model::edit_transfer($price_transfer->id, 
											$price_transfer->text, 
											$price_transfer->amount - $item_price);
			
			$voucher_item->remove($price_transfer);
			$voucher_item->save_throwable();
		}

		if (!empty($vat_transfer))
		{
			if (count($vat_transfer->voucher_items) == 1)
			{
				//price transfer belongs only to one invoice item
				Transfer_Model::delete_transfer($vat_transfer->id);
			}
			else
			{
				$item_vat = money::get_vat($voucher_item->price * $voucher_item->quantity,
											$voucher_item->vat_included,
											$voucher_item->vat_rate->vat_rate);

				Transfer_Model::edit_transfer($vat_transfer->id, 
												$vat_transfer->text, 
												$vat_transfer->amount - $item_vat);
				
				$voucher_item->remove($vat_transfer);
				$voucher_item->save_throwable();
			}
		}
	}
	
	/**
	 * Deletes transfers for given voucher
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_id
	 */
	public static function delete_transfers_for_voucher($voucher_id)
	{
		$voucher = new Voucher_Model($voucher_id);
		
		if (!empty($voucher->rounding_transfer_id))
		{		
			Transfer_Model::delete_transfer($voucher->rounding_transfer_id);
		}
		
		foreach ($voucher->voucher_items as $item)
			foreach ($item->transfers as $transfer)
				Transfer_Model::delete_transfer ($transfer->id);
	}
	
	/**
	 * Updates transfers for voucher items belonging to voucher when default account 
	 * assignment is changed.
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_id
	 */
	public static function update_transfers_for_voucher_edit($voucher_id)
	{
		$voucher = new Voucher_Model($voucher_id);
		
		//check if invoice has items
		if (count($voucher->voucher_items) == 0)
			return;
		
		//check if account assignment is set
		if (empty($voucher->account_id))
		{
			self::delete_transfers_for_voucher($voucher->id);
			return;
		}
		
		//check if account assignment has changed from null
		$voucher_item = $voucher->voucher_items->current();
		
		if (count($voucher_item->transfers) == 0)
		{
			//create transfers for every item again
			foreach ($voucher->voucher_items as $item)
				self::create_transfers_for_voucher_item ($item->id);
			
			return;
		}
		
		//get VAT account id
		$vat_id = self::get_vat_account_id();
		
		//check if default account assignment has changed
		$price_transfer = NULL;
		$account_id = NULL;
		$cash_id = NULL;
		
		//look for an items with default account assignment and get its id
		foreach ($voucher->voucher_items as $item)
		{
			if (empty($item->account_id))
			{
				foreach ($item->transfers as $transfer)
					if ($transfer->origin_id != $vat_id  &&
						$transfer->destination_id != $vat_id)
					{
						$account_id = $voucher->voucher_type == Voucher_Model::TYPE_RECEIPT ? 
											$transfer->origin_id : $transfer->destination_id;
						$price_transfer = $transfer;
						break 2;
					}
			}
			
			if (empty($cash_id))
			{
				$transfer = $item->transfers->current();
				
				$cash_id = $voucher->voucher_type == Voucher_Model::TYPE_RECEIPT ? 
								$transfer->destination_id : $transfer->origin_id;
			}
		}
		
		//no items with default account assignment
		if (empty($account_id))
			return;
		
		//if default account assignment has changed
		if ($voucher->account_id != $account_id)
		{
			$price_transfer_new = self::get_vouchers_price_transfer($voucher, 
																	$voucher->account_id);
			
			//get the count of items with default account assignment and calculate
			//their price + the rounding of invoice
			$count = 0;
			$amount = 0;
			
			foreach ($voucher->voucher_items as $item)
			{
				if (empty($item->account_id))
				{
					$count++;
					$amount += money::get_price($item->price * $item->quantity,
													$item->vat_included,
													$item->vat_rate->vat_rate);
				}
			}

			$amount += Vouchers_Controller::get_rounding_amount($voucher->id);
			
			if (count($price_transfer->voucher_items) == $count 
					&& empty($price_transfer_new))
			{
				//editing transfer is possible
				if ($voucher->voucher_type == Voucher_Model::TYPE_RECEIPT)
					Transfer_Model::edit_transfer($price_transfer->id, 
													$price_transfer->text, 
													$price_transfer->amount,
													$voucher->account_id);
				else
					Transfer_Model::edit_transfer($price_transfer->id, 
													$price_transfer->text, 
													$price_transfer->amount,
													null,
													$voucher->account_id);		
			}
			else
			{
				//if original transfer is common for items with default and set
				//account assignment
				if (count($price_transfer->voucher_items) != $count)
				{
					foreach ($voucher->voucher_items as $item)
					{
						if (empty($item->account_id))
						{
							$item->remove($price_transfer);
							$item->save_throwable();
						}
					}
					
					//edit price on transfer
					Transfer_Model::edit_transfer($price_transfer->id, 
													$price_transfer->text, 
													$price_transfer->amount - $amount);
				}
				else
				{
					//delete transfers
					Transfer_Model::delete_transfer($price_transfer->id);
				}
				
				if (empty($price_transfer_new))
				{		
					//set destination and origin for transfer
					list($orig_id, $dest_id) = self::get_accounts_for_vouchers_price_transfer($voucher,
																								$voucher->account_id);
					
					//create transfer
					$transfer_id = Transfer_Model::insert_transfer(
									$orig_id, $dest_id, null, $voucher->member_id,
									null, null, $voucher->date_issued,
									date('Y-m-d H:i:s'), 
									__('Voucher') . ' ID ' . $voucher->id, $amount
					);

					foreach ($voucher->voucher_items as $item)
					{
						if (empty($item->account_id))
						{
							$item->add(new Transfer_Model($transfer_id));
							$item->save_throwable();
						}
					}
					
					$voucher->rounding_transfer_id = $transfer_id;
				}
				else
				{
					foreach ($voucher->voucher_items as $item)
					{
						if (empty($item->account_id))
						{
							$item->add($price_transfer_new);
							$item->save_throwable();
						}
					}
					
					//edit existing
					Transfer_Model::edit_transfer($price_transfer_new->id, 
													$price_transfer_new->text, 
													$price_transfer_new->amount + $amount);
					
					$voucher->rounding_transfer_id = $price_transfer_new->id;
				}
				
				$voucher->save_throwable();
			}
		}
		
		//if cash has changed
		if ($voucher->cash_id != $cash_id)
		{
			$updated = array();
			
			foreach ($voucher->voucher_items as $item)
			{
				foreach ($item->transfers as $transfer)
				{
					if (!in_array($item->id, $updated))
					{
						if ($voucher->voucher_type == Voucher_Model::TYPE_RECEIPT)
							Transfer_Model::edit_transfer($transfer->id, 
															$transfer->text, 
															$transfer->amount, 
															null,
															$voucher->cash_id);
						else
							Transfer_Model::edit_transfer($transfer->id, 
															$transfer->text, 
															$transfer->amount, 
															$voucher->cash_id);
						
						$updated[] = $transfer->id;
					}
				}
			}
		}
	}
	
	/**
	 * Updates rounding transfer belonging to given voucher.
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_id
	 */
	public static function update_rounding_transfer_for_voucher($voucher_id)
	{
		$voucher = new Voucher_Model($voucher_id);
		
		if (empty($voucher->account_id))
		{
			if (!empty($voucher->rounding_transfer_id))
			{
				Transfer_Model::delete_transfer($voucher->rounding_transfer_id);
			}
			
			return;
		}
		
		$rounding_amount = Vouchers_Controller::get_rounding_amount($voucher->id);
		$original_r_amount = 0;
		$original_account_id = null;
		
		//if there is existing transfer with rounding amount
		if (!empty($voucher->rounding_transfer_id))
		{
			//get original rounding amount and account assignment
			if (count($voucher->rounding_transfer->voucher_items) == 0)
			{
				$original_r_amount = $voucher->rounding_transfer->amount;
			}
			else
			{
				$original_r_amount = $voucher->rounding_transfer->amount;
				
				foreach ($voucher->rounding_transfer->voucher_items as $item)
					$original_r_amount -= money::get_price($item->price * $item->quantity,
															$item->vat_included,
															$item->vat_rate->vat_rate);
			}
			
			$original_account_id = $voucher->voucher_type == Voucher_Model::TYPE_RECEIPT ?
									$voucher->rounding_transfer->origin_id :
									$voucher->rounding_transfer->destination_id;
		}

		//if there is nothing to update - return
		if ($original_account_id == $voucher->account_id &&
				$rounding_amount == $original_r_amount)
			return;

		//if account assignment has changed or new rounding amount is 0
		if(!empty($voucher->rounding_transfer_id) && 
				($original_account_id != $voucher->account_id ||
				$rounding_amount == 0))
		{
			//delete existing transfer
			if (count($voucher->rounding_transfer->voucher_items) == 0)
			{
				Transfer_Model::delete_transfer($voucher->rounding_transfer_id);
			}
			else 
			{	
				Transfer_Model::edit_transfer($voucher->rounding_transfer_id,
												$voucher->rounding_transfer->text,
												$voucher->rounding_transfer->amount - $original_r_amount);
			}
			
			$voucher->rounding_transfer_id = null;
		}
		
		if ($rounding_amount != 0)
		{
			//if rounding transfer doesnt exist 
			if (empty($voucher->rounding_transfer_id))
			{
				//create new transfer or add to exisiting
				if ($rounding_amount != 0)
				{
					$existing_transfer = self::get_vouchers_price_transfer($voucher, 
																			$voucher->account_id);

					if (empty($existing_transfer))
					{
						//if there is no exisiting item with same account assignment,
						//create new transfer
						list($orig_id, $dest_id) = self::get_accounts_for_vouchers_price_transfer($voucher,
																									$voucher->account_id);

						$voucher->rounding_transfer_id = Transfer_Model::insert_transfer(
															$orig_id, $dest_id, null, $voucher->member_id,
															null, null, $voucher->date_issued,
															date('Y-m-d H:i:s'), 
															__('Voucher') . ' ID ' . $voucher->id,
															$rounding_amount);
					}
					else
					{
						//add rounding amount to existing transfer
						Transfer_Model::edit_transfer($existing_transfer->id,
														$existing_transfer->text,
														$existing_transfer->amount + $rounding_amount);

						$voucher->rounding_transfer_id = $existing_transfer->id;
					}
				}
			}
			else
			{
				//if account assignment hasnt changed, but rounding amount has 
				//edit transfer with new amount
				Transfer_Model::edit_transfer($voucher->rounding_transfer->id,
												$voucher->rounding_transfer->text,
												$voucher->rounding_transfer->amount -
													$original_r_amount + $rounding_amount);
			}
		}
		
		$voucher->save_throwable();
	}
	
	/**
	 * Shows all transfers belonging to given voucher.
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_id
	 */
	public function show_by_voucher($voucher_id)
	{
		// access rights
		if (!$this->acl_check_view('Accounts_Controller', 'transfers') ||
				!$this->acl_check_view('Vouchers_Controller', 'vouchers'))
			Controller::Error(ACCESS);
		
		$transfer_model = new Transfer_Model();
		$transfers = $transfer_model->get_transfers_for_voucher($voucher_id);
		
		// create grid
		$grid = new Grid('vouchers', '', array
		(
				'separator'		   		=> '<br /><br />',
				'use_paginator'	   		=> false,
				'use_selector'	   		=> false
		));
		
		$grid->field('id');
		
		$grid->link_field('destination_id')
				->link('transfers/show_by_account', 'destination_account')
				->label('Drs');
		
		$grid->link_field('origin_id')
				->link('transfers/show_by_account', 'origin_account')
				->label('Crs');
		
		$grid->field('datetime')
				->label('Date and time');
		
		$grid->callback_field('amount')
				->callback('callback::price');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Accounts_Controller', 'transfers'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('transfers/show');
		}

		$grid->datasource($transfers);

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('vouchers/show_all', 'Vouchers',
						$this->acl_check_view('Vouchers_Controller', 'vouchers'))
				->link('vouchers/show/' . $voucher_id, __('Voucher') . '(' . $voucher_id . ')',
						$this->acl_check_view('Vouchers_Controller', 'vouchers'))
				->text(__('Voucher accounting'));
		
		$view = new View('main');
		$view->title = __('Voucher accounting');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('show_all');
		$view->content->headline = __('Voucher accounting');
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Returns amount calculated from transfers voucher items and rounding amount 
	 * on voucher.
	 * 
	 * @author Jan Dubina
	 * 
	 * @param Voucher_Model $voucher
	 * $param Transfer_Model $transfer
	 * 
	 * @return double recalculated amount
	 */
	private static function get_transfer_amount_voucher($voucher, $transfer)
	{
		$amount = 0;
		$vat_transfer = false;

		$vat_id = self::get_vat_account_id();
		
		//check transfer is vat transfer
		if ($transfer->origin_id == $vat_id ||
				$transfer->destination_id == $vat_id)
			$vat_transfer = true;

		//recalculate amount
		foreach ($transfer->voucher_items as $item) {
			if ($vat_transfer)
				$amount += money::get_vat($item->price * $item->quantity,
											$item->vat_included,
											$item->vat_rate->vat_rate);
			else
				$amount += money::get_price($item->price * $item->quantity,
											$item->vat_included,
											$item->vat_rate->vat_rate);
		}
		
		if ($voucher->rounding_transfer_id == $transfer->id)
		{
			$amount += Vouchers_Controller::get_rounding_amount($voucher->id);
		}
		
		return $amount;
	}
	
	/**
	 * Returns price transfer of given voucher.
	 * 
	 * @author Jan Dubina
	 * 
	 * @param Voucher_Model $voucher
	 * $param integer $account_id
	 * 
	 * @return Transfer_Model
	 */
	private static function get_vouchers_price_transfer($voucher, $account_id)
	{
		$rtransfer = null;

		if (!empty($voucher->rounding_transfer_id) &&
				($voucher->rounding_transfer->origin_id == $account_id ||
					$voucher->rounding_transfer->destination_id == $account_id))
			return $voucher->rounding_transfer;

		foreach ($voucher->voucher_items as $item)
		{
			if ($item->account_id == $account_id ||
					(empty($item->account_id) &&
					$voucher->account_id == $account_id))
			{
				foreach ($item->transfers as $transfer)
					if ($transfer->origin_id == $account_id ||
							$transfer->destination_id == $account_id)
					{
						$rtransfer = $transfer;
						break 2;
					}
			}
		}
		
		return $rtransfer;
	}
	
	/**
	 * Returns vat transfer of given voucher.
	 * 
	 * @author Jan Dubina
	 * 
	 * @param Voucher_Model $voucher
	 * 
	 * @return Transfer_Model
	 */
	private static function get_vouchers_vat_transfer($voucher)
	{
		$rtransfer = null;
		
		$account_model = new Account_Model();
		$vat_id = $account_model->get_account_id_by_account_attribute_and_member(Account_attribute_Model::VAT, 
																					Member_Model::ASSOCIATION);
		
		foreach ($voucher->voucher_items as $item)
		{
				foreach ($item->transfers as $transfer)
					if ($transfer->origin_id == $vat_id ||
							$transfer->destination_id == $vat_id)
					{
						$rtransfer = $transfer;
						break 2;
					}
		}
		
		return $rtransfer;
	}
	
	/**
	 * Returns origin and destination accounts for voucher's price transfer.
	 * 
	 * @author Jan Dubina
	 * 
	 * @param Voucher_Model $voucher
	 * @param integer $account_id
	 * 
	 * @return array
	 */
	private static function get_accounts_for_vouchers_price_transfer($voucher, $account_id)
	{
		$ra = array();
		
		if ($voucher->voucher_type == Voucher_Model::TYPE_ISSUING)
		{
			$ra[] = $voucher->cash_id;
			$ra[] = $account_id;;
		}
		else
		{
			$ra[] = $account_id;
			$ra[] = $voucher->cash_id;
		}
		
		return $ra;
	}
	
	/**
	 * Returns origin and destination accounts for voucher's vat transfer.
	 * 
	 * @author Jan Dubina
	 * 
	 * @param Voucher_Model $voucher
	 * 
	 * @return array
	 */
	private static function get_accounts_for_vouchers_vat_transfer($voucher)
	{
		$ra = array();

		$vat_id = self::get_vat_account_id();

		if ($voucher->voucher_type == Voucher_Model::TYPE_ISSUING)
		{
			$ra[] = $voucher->cash_id;
			$ra[] = $vat_id;
		}
		else
		{
			$ra[] = $vat_id;
			$ra[] =$voucher->cash_id;
		}
		
		return $ra;
	}
}
