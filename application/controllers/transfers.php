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
 * PHP8.1-tested
 * 
 * @author Jiri Svitak
 * @package Controller
 */
class Transfers_Controller extends Controller
{
	/** @var int */
	private $origin;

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
			$order_by_direction = 'asc';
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
					->label('Show transfer')
					->class(html::frontend_class('popup_link'));
		}
		
		$grid->datasource($alltransfers);
		$view = new View('main');
		$view->title = new Headline($headline);
		$view->breadcrumbs = breadcrumbs::add()->text($headline);
		$view->content = new View('show_all');
		$view->content->headline = new Headline($headline, help::hint('day_book'));		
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
			$account_id = NULL, $limit_results = 40, $order_by = 'datetime',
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
			$order_by_direction = 'asc';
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
				$filter_form->as_sql(array('name', 'datetime', 'amount', 'text')),
				$filter_form->as_array()
		);
		
		if (($sql_offset = ($page - 1) * $limit_results) > $total_transfers)
		{
			$sql_offset = 0;
		}

		$transfers_list = $transfer_model->get_transfers(
				$account_id, $sql_offset, (int) $limit_results, $order_by,
				$order_by_direction,
				$filter_form->as_sql(array('name', 'datetime', 'amount', 'text')),
				$filter_form->as_array()
		);
		
		//counting subtotal
		$transfers_list_with_subtotal = array();

		$is_credit_account = $account->account_attribute_id == Account_attribute_Model::CREDIT;

		if ($is_credit_account)
		{
			$count_transfers = $transfer_model->count_transfers($account_id);
			$temp_transfers = $transfer_model->get_transfers(
					$account_id, 0, $count_transfers, 'datetime', 'ASC'
			);

			$temp_res = array();
			$temp_subtotal = 0;

			foreach ($temp_transfers as $transfer)
			{
				$temp_subtotal += doubleval($transfer->amount);
				$temp_res[$transfer->id] = $temp_subtotal;
			}

			for ($i = 0; $i < count($transfers_list); $i++)
			{
				$transfers_list_with_subtotal[$i] = (object) array
				(
					'id' => $transfers_list[$i]->id,
					'name' => $transfers_list[$i]->name,
					'datetime' => $transfers_list[$i]->datetime,
					'amount' => $transfers_list[$i]->amount,
					'text' => $transfers_list[$i]->text,
					'variable_symbol' => $transfers_list[$i]->variable_symbol,
					'subtotal' => $temp_res[$transfers_list[$i]->id]
				);
			}
		}

		// total amount of inbound and outbound transfers and total balance
		$balance = $inbound = $outbound = 0;
		if (count($transfers_list) > 0)
		{
			// inbound and outbound amount of money are calculated from transfers of account
			$inbound = $transfers_list->current()->inbound;
			$outbound = $transfers_list->current()->outbound;
			// balance is not calculated, fast redundant value from account itself is used
			$balance = $account->balance;
		}
                
		// headline
		$headline = __('Transfers of double-entry account');
		// grid of transfers
		$transfers_grid = new Grid('transfers', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 40,
			'selector_min'				=> 40,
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
					$account->member->id, __('Payment by cash'),
					html::with_frontend_class(array(), 'popup_link')
			);
		}
		
		if ($this->acl_check_new('Accounts_Controller', 'transfers', $account->member_id))
		{	
			$transfers_grid->add_new_button(
					'transfers/add_from_account/' . $account_id,
					__('Send money to other account'),
					html::with_frontend_class(array(), 'popup_link'), help::hint('add_from_account')
			);

			$account = ORM::factory('account')->where('id', $account_id)->find();
		}
		if ($account->account_attribute_id == Account_attribute_Model::CREDIT)
		{
			if ($this->acl_check_edit('Accounts_Controller', 'transfers'))
			{	
				$transfers_grid->add_new_button(
						'accounts/recalculate_fees/' . $account->id,
						__('Recount of fees'),
						html::with_frontend_class(array(), 'async_link'),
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
		
        if ($is_credit_account)
		{
			$transfers_grid->callback_field('subtotal')
				->label('Subtotal')
				->help(help::hint('account_subtotal'))
				->callback('callback::amount_after_transfer_field');
		}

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
					->label('Show transfer')
					->class(html::frontend_class('popup_link'));
		}
		
		if($is_credit_account)
		{
			$transfers_grid->datasource($transfers_list_with_subtotal);
		}
		else
		{
			$transfers_grid->datasource($transfers_list);
		}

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
						'comments/add_thread/account/' . $account->id;
			
			$comments_grid->add_new_button(
					$url, __('Add comment to financial state of member'),
					html::with_frontend_class(array(), 'popup_link')
			);

			$comments_grid->field('text');
			
			$comments_grid->link_field('user_id')
					->link('users/show', 'user_name')
					->label('User');
			
			$comments_grid->field('datetime')
					->label(__('Time'));
			
			$actions = $comments_grid->grouped_action_field()->inline_actions();
			
			$actions->add_conditional_action()
					->icon_action('edit')
					->url('comments/edit')
					->condition('is_own')
					->class(html::frontend_class('popup_link'));
			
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
				)->disable_translation();
		if ($account->member_id) {
			$breadcrumbs->link('members/show/' . $account->member_id,
					$account->member,
					$this->acl_check_view(
							'Members_Controller', 'members',
							$account->member_id
					)
			);
		}
		$breadcrumbs->enable_translation()->text('Transfers');

		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs;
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
			$view->content->expiration_info = $this->services
					->injectMemberExpirationCalc()
					->get_expiration_info($account);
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

		$links = array();
		if ($this->acl_check_view('Accounts_Controller', 'transfers'))
		{
			$links[] = html::anchor('transfers/show_all', __('Back to day book'));
		
			if (isset($bt))
			{
				$links[] = html::anchor('bank_transfers/show_by_bank_statement/'.$bt->bank_statement_id, __('Back to bank statement'));
			}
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

		$user = new User_Model($transfer->user_id);
		$work_report_model = new Job_report_Model($transfer->job_report_id);
		$work_report = $work_report_model->get_work_report();
		$work = new Job_Model($transfer->job_id);

		$headline = __('Detail of transfer number') . ' ' . $transfer->id;
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members')
				);
		if ($member_id && $member_id != Member_Model::ASSOCIATION) {
			$member = new Member_Model($member_id);
			$breadcrumbs->disable_translation()
					->link('members/show/' . $member_id,
							$member,
							$this->acl_check_view(
									'Members_Controller', 'members',
									$member_id
							)
					)
					->enable_translation()
					->link('transfers/show_by_account/' . (
							$oa->member_id == $member_id ? $oa->id : $da->id
					), 'Transfers');
		}
		else
		{
			$breadcrumbs->link('transfers/show_all', 'Transfers',
					$this->acl_check_view('Accounts_Controller', 'transfers')
			);
		}
		$breadcrumbs->disable_translation()
				->text($headline)
				->enable_translation();

		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('transfers/show');
		$view->content->origin_account = $oa;
		$view->content->origin_bank_account = new Bank_account_Model($bt ?$bt->oba_id : null);
		$view->content->destination_account = $da;
		$view->content->destination_bank_account = new Bank_account_Model($bt ? $bt->dba_id : null);
		$view->content->acl = array
		(
			'can_view_transfer' => $this->acl_check_view('Accounts_Controller', 'transfers', $da->member_id),
			'can_view_bank_transfer' => $this->acl_check_view('Accounts_Controller', 'bank_transfers'),
			'can_view_related_transfer' => $this->acl_check_view('Accounts_Controller', 'transfers', $da->member_id),
			'can_view_member_credit' => $this->acl_check_view('Members_Controller', 'currentcredit'),
			'can_view_user' => $this->acl_check_view('Users_Controller', 'users', $user->member_id),
			'can_view_work_report' => $this->acl_check_view('Work_reports_Controller', 'work_report', $work_report_model->user->member_id),
			'can_view_work' => $this->acl_check_view('Works_Controller', 'work', $work->user->member_id)
		);
		$view->content->headline = $headline;
		$view->content->links = $links;
		$view->content->transfer = $transfer;
		$view->content->dependent_transfers = $dependent_transfers;
		$view->content->work_report = $work_report;
		$view->content->works_enabled = (bool) Settings::get('works_enabled');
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

		// default destination account
		$operating = ORM::factory('account')->where(
				'account_attribute_id', Account_attribute_Model::OPERATING
		)->find();
		$dst_accounts = array(
			NULL => '----- ' . __('Select account') . ' -----',
			$operating->id => $operating->name . ' (' . $operating->id . ', '
				. $operating->account_attribute_id . ', '
				. $operating->member_id . ')'
		);

		if (!whisper::searches())
		{
			$dst_accounts = arr::merge(array
			(
				NULL => '----- ' . __('Select account') . ' -----'
			), $oa->get_some_doubleentry_account_names_grouped($origin_account_id));
		}
		// array with only one origin account
		$arr_orig_accounts[$oa->id] = $oa->name . ' (' . $oa->id . ', '
                . $oa->account_attribute_id . ', ' . $oa->member_id . ')';
		
		// form
		$form = new Forge('transfers/add_from_account/' . $origin_account_id);
		
		// origin account
		$group_origin = $form->group('Origin account');

		$group_origin->dropdown('oname')
				->label('Origin account (name, ID, type, member ID)')
				->options($arr_orig_accounts)
				->rules('required')
				->style('width:450px');

		// destination account
		$group_destination = $form->group('Destination account');

		$group_destination->dropdown('aname')
				->label('Destination account')
				->options($dst_accounts)
				->rules('required')
				->selected($operating->id)
				->search_options(
						'json/transfer_account_options/' . $origin_account_id,
						2,
						'Search destination account by name, ID or member'
				)
				->style('width:450px')
				->filter_button('transfers');

		// other information
		$group_transfer = $form->group('Transfer');

		$group_transfer->date('datetime')
				->label('Date and time')
				->years(date('Y') - 20, date('Y'))
				->rules('required');

		$group_transfer->input('amount')
				->rules('required|valid_numeric')
				->callback(array($this, 'valid_amount_to_send'));

		$group_transfer->input('text')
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
			$this->redirect_json_aware('transfers/show_by_account/' . $origin_account_id);
		}
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members')
				)->disable_translation()
				->link('members/show/' . $oa->member_id,
						$oa->member,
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
		$group_origin = $form->group('Origin account');

		$group_origin->dropdown('oname')
				->label('Origin account (name, ID, type, member ID)')
				->options(whisper::from_list($arr_accounts))
				->rules('required')
				->search_options('json/transfer_add_account_options', 2, __('Search account by name, id or member id'))
				->style('width:450px');
		// destination account
		$group_destination = $form->group('Destination account');

		$group_destination->dropdown('aname')
				->label('Destination account (name, ID, type, member ID)')
				->options(whisper::from_list($arr_accounts, $operating->id))
				->rules('required')
				->selected($operating->id)
				->search_options('json/transfer_add_account_options', 2, __('Search account by name, id or member id'))
				->style('width:450px');

		// other information
		$group_transfer = $form->group('Transfer');

		$group_transfer->date('datetime')
				->label('Date and time')
				->years(date('Y') - 20, date('Y'))
				->rules('required');

		// no amount on origin account is required, this arbitrary transfers
		// should only admin or accountant of association who knows what is he doing
		$group_transfer->input('amount')
				->rules('required|valid_numeric')
				->callback(array($this, 'valid_amount'));

		$group_transfer->input('text')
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
			$this->redirect_json_aware('transfers/show_all');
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
		
		$group_basic = $form->group('Basic information');

		$group_basic->input('text')
				->rules('required|length[3,50]')
				->value($transfer->text);

		$group_basic->input('amount')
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
				$this->redirect_json_aware('transfers/show/' . $transfer_id);
			}
			catch (Exception $e)
			{
				$transfer->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cant update transfer.', $e);
				$this->redirect_json_aware('transfers/show/' . $transfer_id);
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
				$this->redirect_json_aware('transfers/show_all');
			}
			
			// end
			$this->redirect_plain_for_legacy('transfers/show_all');		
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
				$this->redirect_json_aware('transfers/show_all');
			}
			
			// end
			$this->redirect_plain_for_legacy('transfers/show_all');			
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
		
		$group_transfer = $form->group('Transfer');

		$group_transfer->dropdown('credit')
				->label('Destination account')
				->options($accounts)
				->style('width:200px');

		$group_transfer->date('datetime')
				->label('Date and time')
				->years(date('Y') - 20, date('Y'))
				->rules('required');

		$group_transfer->input('amount')
				->value($amount)
				->rules('required|valid_numeric')
				->help('amount_including_transfer_fee')
				->callback(array($this, 'valid_amount'));

		$group_transfer->input('text')
				->value(__('Member fee payment by cash'))
				->rules('required');

		$group_fee = $form->group('Transfer fee');

		$group_fee->input('transfer_fee')
				->label('Amount')
				->value($transfer_fee)
				->rules('valid_numeric')
				->callback(array($this, 'valid_fee'));

		$group_fee->input('fee_text')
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
			
			try
			{
				$db = new Transfer_Model();
				$db->transaction_start();
				// first transfer is from member fees account to cash account
				$t1_id = Transfer_Model::insert_transfer(
						$member_fees->id, $cash->id, null, null,
						$this->session->get('user_id'), null, 
						date('Y-m-d', $form_data['datetime']),
						$creation_datetime, $form_data['text'],
						$form_data['amount']
				);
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
							$member,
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
			$view->content->form = $form;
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
	/**
	 * One half of the payment calculator, worked out from the other.
	 *
	 * views/js/transfers_payment_calculator.php posts the whole form to the
	 * action above on every keystroke and drops the answer into the other
	 * field. The new frontend derives each field from the other instead
	 * (derive_value), and a derivation asks with a GET, sending only the
	 * field it derives from - so which half is wanted follows from which one
	 * arrives, and the answer is a bare JSON scalar (JS-08).
	 *
	 * @param integer $account_id
	 */
	public function payment_calculator_value($account_id = NULL)
	{
		$account = self::payment_calculator_account($account_id);
		$amount = $this->input->get('amount');
		$expiration_date = $this->input->get('expiration_date');

		// Which half is asked for follows from which one was given: an amount
		// says how long it lasts, a date says what to pay until then.
		if (is_numeric($amount))
		{
			$calculate = 'expiration_date';
		}
		else if (preg_match('/^[0-9]{4}-[0-9]{1,2}-[0-9]{1,2}$/',
				(string) $expiration_date))
		{
			$calculate = 'amount';
		}
		else
		{
			// Nothing to work from, so nothing to answer - the field the
			// answer would go into is left as it is.
			die(json_encode(NULL));
		}

		die(json_encode(self::payment_calculator_value_of(
				$account, self::payment_calculator_context($account),
				$calculate, $amount, $expiration_date
		)));
	}

	/**
	 * What a QR payment code for this account's member should carry.
	 *
	 * The legacy view builds the same thing as a URL to api.paylibo.com over
	 * plain HTTP and shows the image that answers; here the string is built
	 * and the frontend draws it (JS-08, and the note in JS-01).
	 *
	 * @param integer $account_id
	 */
	public function payment_calculator_qr($account_id = NULL)
	{
		$account = self::payment_calculator_account($account_id);
		$bank_account_id = Settings::get('export_header_bank_account');
		$vss = ORM::factory('variable_symbol')
				->find_account_variable_symbols($account->id);

		// Same two conditions the legacy view shows its image under: an
		// account of ours to pay to, and a variable symbol to pay under.
		if (!$bank_account_id || !$vss->count())
		{
			die(json_encode(''));
		}

		$bank_account = new Bank_account_Model($bank_account_id);

		die(json_encode(bank::czech_payment_string(
				$bank_account->account_nr, $bank_account->bank_nr,
				$this->input->get('amount'), Settings::get('currency'),
				$vss->current()->variable_symbol
		)));
	}

	/**
	 * The account a calculator request is about, or an error.
	 *
	 * @param integer $account_id
	 * @return Account_Model
	 */
	private static function payment_calculator_account($account_id)
	{
		if (!$account_id || !is_numeric($account_id))
		{
			self::warning(PARAMETER);
		}

		$account = new Account_Model($account_id);

		if (!$account->id)
		{
			self::error(RECORD);
		}

		if (!Controller::instance()->acl_check_view(
				'Accounts_Controller', 'transfers', $account->member_id))
		{
			self::error(ACCESS);
		}

		return $account;
	}

	/**
	 * Everything the payment calculator reckons with, for one account.
	 *
	 * Moved out of payment_calculator() unchanged so the same numbers can be
	 * gathered for the field-by-field calculation the new frontend does
	 * (JS-08) - the figures on the page and the figures behind the two input
	 * fields have to be the same ones.
	 *
	 * @param Account_Model $account
	 * @return array
	 */
	private static function payment_calculator_context($account)
	{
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

		$devices_fee_paid = $transfer_model->sum_device_fee_transfers_of_account($account->id);
		$devices_fee_left = $devices_fee - $devices_fee_paid;

		$entrance_pd = date_parse(date::get_closses_deduct_date_to($entrance_date));

		if (!$entrance_fee_payment_rate)
			$entrance_fee_payment_rate = $entrance_fee;

		// finds all debt payments of entrance fee
		money::find_debt_payments(
			$payments, $entrance_pd['month'], $entrance_pd['year'],
			$entrance_fee, $entrance_fee_payment_rate
		);

		$payments = arr::ksort($payments);

		$transfer_fee = $fee_model->get_transfer_fee_by_date(date('Y-m-d'));

		return array
		(
			'fee_model'					=> $fee_model,
			'transfer_model'			=> $transfer_model,
			'member_fee'				=> $member_fee,
			'entrance_date'				=> $entrance_date,
			'entrance_fee'				=> $entrance_fee,
			'entrance_fee_payment_rate'	=> $entrance_fee_payment_rate,
			'entrance_fee_paid'			=> $entrance_fee_paid,
			'entrance_fee_left'			=> $entrance_fee_left,
			'payments'					=> $payments,
			'devices_fee'				=> $devices_fee,
			'devices_fee_payment_rate'	=> $devices_fee_payment_rate,
			'devices_fee_paid'			=> $devices_fee_paid,
			'devices_fee_left'			=> $devices_fee_left,
			'transfer_fee'				=> $transfer_fee
		);
	}

	/**
	 * One half of the calculator worked out from the other, unchanged from
	 * the switch this was lifted out of.
	 *
	 * @param Account_Model $account
	 * @param array $c                from payment_calculator_context()
	 * @param string $calculate       'expiration_date' or 'amount'
	 * @param mixed $amount           what is paid, for 'expiration_date'
	 * @param mixed $expiration_date  paid until when, for 'amount'
	 * @return string
	 */
	private static function payment_calculator_value_of($account, $c,
			$calculate, $amount = NULL, $expiration_date = NULL)
	{
		$fee_model = $c['fee_model'];
		$transfer_model = $c['transfer_model'];
		$payments = $c['payments'];

		if ($calculate == 'expiration_date')
		{
			$date = $transfer_model->get_last_transfer_datetime_of_account($account->id);

			if (!$date)
				$date = $c['entrance_date'];

			$date = date::get_closses_deduct_date_to($date);

			$left = ($account->balance + $amount - $c['transfer_fee']);
			$months = 0;

			while (true)
			{
				$date_arr = date_parse($date);
				$year = $date_arr['year'];
				$month = $date_arr['month'];
				$day = $date_arr['day'];

				$left -= $fee_model->get_regular_member_fee_by_member_date($account->member_id, date::create($day, $month, $year));

				if (isset($payments[$year][$month]))
					$left -= $payments[$year][$month];

				if ($left < 0)
					break;

				// a member with no fees to pay (e.g. the association) never
				// runs out of money, so there is no date to answer
				if (++$months > 1200)
					return NULL;

				$date = date::get_next_deduct_date_to($date);
			}

			return date::create($day, $month, $year);
		}

		$last_deduct_date = $transfer_model->find_last_transfer_datetime_by_type(Transfer_Model::DEDUCT_MEMBER_FEE);

		// no member fees deducted yet, so the first deduction is the next one
		$date = $last_deduct_date
				? date::get_next_deduct_date_to($last_deduct_date)
				: date::get_closses_deduct_date_to(date('Y-m-d'));

		$sum = ($account->balance + $c['entrance_fee_paid']
				+ $c['devices_fee_paid'] - $c['transfer_fee']) * -1;

		while($date <= $expiration_date)
		{
			$sum += $fee_model->get_regular_member_fee_by_member_date($account->member_id, $date);

			$date = date::get_next_deduct_date_to($date);
		}

		foreach ($payments as $year => $year_payments)
		{
			foreach ($year_payments as $month => $payment)
			{
				$day = date::get_deduct_day_to($month, $year);

				$date = date::create($day, $month, $year);

				if ($date <= $expiration_date)
					$sum += $payment;
			}
		}

		if ($sum < 0)
			$sum = 0;

		return num::decimal_point($sum);
	}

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

		$c = self::payment_calculator_context($account);
		$fee_model = $c['fee_model'];
		$transfer_model = $c['transfer_model'];
		$member_fee = $c['member_fee'];
		$entrance_date = $c['entrance_date'];
		$entrance_fee = $c['entrance_fee'];
		$entrance_fee_payment_rate = $c['entrance_fee_payment_rate'];
		$entrance_fee_paid = $c['entrance_fee_paid'];
		$entrance_fee_left = $c['entrance_fee_left'];
		$payments = $c['payments'];
		$devices_fee = $c['devices_fee'];
		$devices_fee_payment_rate = $c['devices_fee_payment_rate'];
		$devices_fee_paid = $c['devices_fee_paid'];
		$devices_fee_left = $c['devices_fee_left'];
		$transfer_fee = $c['transfer_fee'];
	
		$form = new Forge(url::base().url::current());
		
		$form->dropdown('calculate')
			->options(array
			(
			    'expiration_date' => __('Payed to'),
			    'amount' => __('Amount')
			));
		
		$amount_input = $form->input('amount')
			->rules('valid_numeric')
			->callback(array($this, 'valid_calculator_item'))
			->maxlength('4');
		
		$expiration_input = $form->input('expiration_date')
			->label('Payed to')
			->class('date')
			->callback(array($this, 'valid_calculator_item'));

		// The legacy view hides the dropdown and the button and works each
		// field out from the other on every keystroke; declaring the same
		// thing means the form needs no script of its own (JS-08). Only for
		// the frontend that reads these - the old page keeps its own script,
		// and two of everything would fight.
		if ($this->builds_generated_rows())
		{
			$amount_input->derive_value(array
			(
				'from'	=> 'expiration_date',
				'url'	=> 'transfers/payment_calculator_value/' . $account->id,
				'param'	=> 'expiration_date',
				// The legacy script empties the other half while the
				// one typed into holds nothing it can work from.
				'clear_on_empty'	=> TRUE
			));

			$expiration_input->derive_value(array
			(
				'from'	=> 'amount',
				'url'	=> 'transfers/payment_calculator_value/' . $account->id,
				'param'	=> 'amount',
				'clear_on_empty'	=> TRUE
			));

			// What a payment for this member should carry, as the amount
			// changes. Drawn as a code rather than shown as text.
			$form->input('payment_qr')
				->label('QR payment')
				->class('qr_payment')
				->derive_value(array
				(
					'from'	=> 'amount',
					'url'	=> 'transfers/payment_calculator_qr/' . $account->id,
					'param'	=> 'amount',
					'clear_on_empty'	=> TRUE
				));

			if ($this->acl_check_new('Accounts_Controller', 'transfers'))
			{
				// The legacy view puts the same link next to the amount, with
				// the amount typed in carried into its address.
				$amount_input->add_button(
						'transfers', 'add_member_fee_payment_by_cash',
						$account->member_id . '/:amount'
				);
			}
		}
		
		$form->submit('Calculate');
		
		$calculated = $form->validate();

		// form is validate
		if ($calculated)
		{
			$form_data = $form->as_array();
			$value = self::payment_calculator_value_of(
					$account, $c, $form_data['calculate'],
					$form_data['amount'], $form_data['expiration_date']
			);
			
			if ($text)
			{
				echo $value;
			}
			else if ($form_data['calculate'] == 'expiration_date')
			{
				status::info('Payed to %s.', TRUE, $value);
			}
			else
			{
				status::info(
						'Amount to pay is %s %s.', TRUE,
						array($value, Settings::get('currency'))
				);
			}
		}

		if (!$calculated || (!$text && $this->builds_generated_rows()))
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
			// The same figures the view above prints, said declaratively so
			// the new frontend shows them too - it had the form and none of
			// the numbers the form is about (JS-08).
			$currency = Settings::get('currency');
			$view->content->detail = array
			(
				'sections' => array
				(
					array
					(
						'rows' => array
						(
							array(
								'label' => __('Current credit'),
								'value' => $account->balance . ' ' . $currency
							),
							array(
								'label' => __('Regular member fee'),
								'value' => $member_fee . ' ' . $currency
							)
						)
					),
					array
					(
						'title'		=> __('Entrance fee repayments'),
						'condition'	=> (bool) $entrance_fee_left,
						'rows'		=> array
						(
							array(
								'label' => __('Entrance date'),
								'value' => $entrance_date
							),
							array(
								'label' => __('Entrance fee'),
								'value' => $entrance_fee . ' ' . $currency
							),
							array(
								'label' => __('Monthly instalment of entrance'),
								'value' => $entrance_fee_payment_rate . ' ' . $currency
							),
							array(
								'label' => __('Amount still to be paid'),
								'value' => $entrance_fee_left . ' ' . $currency
							)
						)
					),
					array
					(
						'title'		=> __('Device repayments'),
						'condition'	=> (bool) $devices_fee_left,
						'rows'		=> array
						(
							array(
								'label' => __('Total price'),
								'value' => $devices_fee . ' ' . $currency
							),
							array(
								'label'		=> __('Monthly payment rate'),
								'value'		=> $devices_fee_payment_rate . ' ' . $currency,
								'condition'	=> (bool) $devices_fee_payment_rate
							),
							array(
								'label' => __('Amount still to be paid'),
								'value' => $devices_fee_left . ' ' . $currency
							)
						)
					)
				)
			);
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
	 * Method used for popup filtering
	 *
	 * @author David Raska
	 */
	public function filter()
	{
		// access rights
		if (!$this->acl_check_view('Accounts_Controller', 'transfers'))
		{
			self::error(ACCESS);
		}

		// account attributes for types of accounts
		$aa_model = new Account_attribute_Model();
		$account_attributes = $aa_model->get_account_attributes();

		foreach ($account_attributes as $aattr)
		{
			$arr_attributes[$aattr->id] = $aattr->id . ' ' . $aattr->name;
		}

		// create filter form
		$filter_form = new Filter_form();

		$filter_form->add('member_id')
			->label('Member ID')
			->type('number');

		$filter_form->add('mname')
			->label('Member name')
			->callback('json/member_name');

		$filter_form->add('aname')
			->label('Account name');

		$filter_form->add('id')
			->label('Account ID')
			->type('number');

		$filter_form->add('account_attribute_id')
			->label('Account type')
			->type('select')
			->values($arr_attributes);

		// filter form is submited => print only result in JSON format
		if (!$filter_form->is_first_load())
		{
			$filter_sql = $filter_form->as_sql();

			$account_model = new Account_Model();

			$accounts = $account_model->get_accounts_to_dropdown($filter_sql);

			// keys
			$keys = array(__('Association'), __('Members'));

			// result
			$grouped_accounts = array
			(
				$keys[0]	=> array(),
				$keys[1]	=> array()
			);

			// transform members from objects to array
			$x = 0;
			foreach ($accounts as $account)
			{
				if ($account->member_id == Member_Model::ASSOCIATION)
				{
					$i = 0;
				}
				else
				{
					$i = 1;
				}

				$grouped_accounts[$keys[$i]][$x++] = array
				(
					'id' => $account->id,
					'name' => $account->aname.' ('.$account->id.', '.$account->account_attribute_id.', '.$account->member_id.')'
				);
			}

			// print array with members in JSON
			die(json_encode($grouped_accounts));
		}
		// filter form is not submited => print only form
		else
		{
			$title = __('Filter accounts');

			$view = new View('main');
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $filter_form;
			$view->render(TRUE);
		}
	}
}
