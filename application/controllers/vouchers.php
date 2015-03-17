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
 * Controller performs actions over vouchers.
 *
 * @author Jan Dubina
 * @package Controller
 */
class Vouchers_Controller extends Controller
{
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
	 * Index redirects to vouchers show all
	 */
	public function index()
	{
		url::redirect('vouchers/show_all');
	}

	/**
	 * Shows all vouchers table
	 * 
	 * @author Jan Dubina
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function show_all(
			$limit_results = 200, $order_by = 'date_issued', $order_by_direction = 'DESC',
			$page_word = null, $page = 1)
	{
		// access rights
		if (!$this->acl_check_view('Vouchers_Controller', 'vouchers'))
			Controller::Error(ACCESS);

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'partner', 'voucher_nr', 'voucher_type', 'date_issued', 
			'date_paid', 'issuer', 'text', 'price', 'price_vat'
		);
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'date_issued';
		
		if (strtolower($order_by_direction) != 'asc')
			$order_by_direction = 'desc';
	
		$filter_form = Vouchers_Controller::create_filter_form();
		
		$voucher_model = new Voucher_Model();

		$total_vouchers = $voucher_model->count_all_vouchers($filter_form->as_sql());

		if (($sql_offset = ($page - 1) * $limit_results) > $total_vouchers)
			$sql_offset = 0;

		$vouchers = $voucher_model->get_all_vouchers(
				$sql_offset, $limit_results, $order_by, 
				$order_by_direction, $filter_form->as_sql()
		);
		
		// path to form
		$path = Config::get('lang') . '/vouchers/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'
				. $page_word. '/' . $page;
		
		// create grid
		$grid = new Grid('vouchers', '', array
		(
				'use_paginator'				=> true,
				'use_selector'				=> true,
				'current'					=> $limit_results,
				'selector_increace'			=> 200,
				'selector_min'				=> 200,
				'selector_max_multiplier'	=> 10,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> $total_vouchers,
				'items_per_page'			=> $limit_results,
				'style'						=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
				'filter'					=> $filter_form
		));

		// access control
		if ($this->acl_check_new('Vouchers_Controller', 'vouchers'))
		{
			$grid->add_new_button('vouchers/add', __('Add new voucher'));
		}
		
		$grid->add_new_button('export/vouchers_pxml//' . server::query_string(), __('Export to XML'));
		
		$grid->order_field('id');
		
		$grid->order_callback_field('partner_name')
				->label('Partner')
				->callback('callback::partner_field');
		
		$grid->order_field('voucher_nr')
				->label('Voucher number');
		
		$grid->order_callback_field('voucher_type')
				->label('Type')
				->callback('callback::voucher_type_field');
		
		$grid->order_field('date_issued')
				->label('Date of issue');
		
		$grid->order_field('text');
		
		$grid->order_callback_field('comments_count')
				->label('Items count')
				->callback('callback::comments_field');
		
		$grid->order_callback_field('price')
				->callback('callback::money');
		
		$grid->order_callback_field('price_vat')
				->label('Price VAT')
				->callback('callback::money');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Vouchers_Controller', 'vouchers'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('vouchers/show');
		}

		// access control
		if ($this->acl_check_edit('Vouchers_Controller', 'vouchers'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('vouchers/edit');
		}

		// access control
		if ($this->acl_check_delete('Vouchers_Controller', 'vouchers'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('vouchers/delete')
					->class('delete_link');
		}
		
		$grid->datasource($vouchers);

		$view = new View('main');
		$view->title = __('List of all vouchers');
		$view->breadcrumbs = __('Vouchers');
		$view->content = new View('show_all');
		$view->content->headline = __('List of all vouchers');
		$view->content->table = $grid;
		$view->render(TRUE);
	}

	/**
	 * Shows members vouchers
	 * 
	 * @author Jan Dubina
	 * @param integer $member_id
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function show_by_member(
			$member_id = null, $limit_results = 200, $order_by = 'date_issued', 
			$order_by_direction = 'DESC', $page_word = null, $page = 1)
	{
		$member = new Member_Model($member_id);
		
		if (!$member_id && !$member->id)
			Controller::error (PARAMETER);
		
		// access rights
		if (!$this->acl_check_view('Vouchers_Controller', 'vouchers', $member->id))
			Controller::Error(ACCESS);

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'voucher_nr','date_issued', 'text', 'price', 'price_vat'
		);
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'date_issued';
		
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';
		
		$voucher_model = new Voucher_Model();

		$total_vouchers = $voucher_model->count_members_vouchers($member->id);

		if (($sql_offset = ($page - 1) * $limit_results) > $total_vouchers)
			$sql_offset = 0;

		$vouchers = $voucher_model->get_members_vouchers(
										$member->id, $sql_offset, $limit_results, 
										$order_by, $order_by_direction
		);
		
		// path to form
		$path = Config::get('lang') . '/vouchers/show_all/' . $member->id . '/'
				. $limit_results . '/' . $order_by . '/' . $order_by_direction
				. '/' . $page_word. '/' . $page;
		
		// create grid
		$grid = new Grid('vouchers', '', array
		(
				'use_paginator'				=> true,
				'use_selector'				=> true,
				'current'					=> $limit_results,
				'selector_increace'			=> 200,
				'selector_min'				=> 200,
				'selector_max_multiplier'	=> 10,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> $total_vouchers,
				'items_per_page'			=> $limit_results,
				'style'						=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results
		));
		
		$grid->order_field('id');
		
		$grid->order_field('voucher_nr')
				->label('Voucher number');
		
		$grid->order_field('date_issued')
				->label('Date of issue');
		
		$grid->order_field('text');
		
		$grid->order_callback_field('comments_count')
				->label('Items count')
				->callback('callback::comments_field');
		
		$grid->order_callback_field('price')
				->callback('callback::money');
		
		$grid->order_callback_field('price_vat')
				->label('Price VAT')
				->callback('callback::money');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Vouchers_Controller', 'vouchers', $member->id))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('vouchers/show');
		}

		// access control
		if ($this->acl_check_edit('Vouchers_Controller', 'vouchers'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('vouchers/edit');
		}

		// access control
		if ($this->acl_check_delete('Vouchers_Controller', 'vouchers'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('vouchers/delete')
					->class('delete_link');
		}
		
		$grid->datasource($vouchers);

		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->link('members/show/' . $member->id,
						'ID ' . $member->id . ' - ' . $member->name,
						$this->acl_check_view('Members_Controller', 'members', $member->id))
				->text('Receipt voucher list of member');
		
		$view = new View('main');
		$view->title = __('Receipt voucher list of member');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('show_all');
		$view->content->headline = __('Receipt voucher list of member') . 
									' ' . $member->name;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Shows one voucher
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_id	id of voucher to show
	 */
	public function show($voucher_id = NULL)
	{
		$voucher = new Voucher_Model($voucher_id);

		if (!$voucher_id || !$voucher->id)
			url::redirect('vouchers');
		
		// access rights
		if (!$this->acl_check_view('Vouchers_Controller', 'vouchers', $voucher->member_id))
			Controller::Error(ACCESS);

		$partner = NULL;
		if ($voucher->member_id)
			$partner = new Member_Model($voucher->member_id);

		$issuer = new User_Model($voucher->issuer_id);

		$voucher_item_model = new Voucher_item_Model();
		$voucher_items = $voucher_item_model->get_items_of_voucher($voucher_id);
		
		if (!empty($voucher->account_id))
			$account = new Account_Model($voucher->account_id);
		else
			$account = NULL;

		if (!empty($voucher->cash_id))
			$cash = new Account_Model($voucher->cash_id);
		else
			$cash = NULL;
		
		// create grid
		$grid = new Grid('devices', NULL, array
		(
				'use_paginator'	=> false,
				'use_selector'	=> false
		));


		$grid->order_field('id');
		
		$grid->order_field('name');
		
		$grid->order_field('code');
		
		$grid->order_callback_field('vat_rate_perc')
				->label('VAT rate')
				->callback('callback::percent');
		
		$grid->order_callback_field('price')
				->callback('callback::price');
		
		$grid->order_callback_field('vat_included')
				->label('VAT included')
				->callback('callback::boolean');
		
		$grid->order_field('quantity');
		
		$grid->order_callback_field('total_price')
				->callback('callback::price');
		
		$grid->order_callback_field('total_vat')
				->label('Total VAT')
				->callback('callback::price');
		
		$grid->order_callback_field('total_price_vat')
				->label('Total price with vat')
				->callback('callback::price');
		
		$actions = $grid->grouped_action_field();

		// access control
		if ($this->acl_check_view('Vouchers_Controller', 'vouchers', $voucher->member_id))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('voucher_items/show');
		}

		// access control
		if ($this->acl_check_edit('Vouchers_Controller', 'vouchers'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('voucher_items/edit');
		}

		// access control
		if ($this->acl_check_delete('Vouchers_Controller', 'vouchers'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('voucher_items/delete')
					->class('delete_link');
		}

		$grid->datasource($voucher_items);

		// links
		$links = array();
		
		$links[] = html::anchor('vouchers/export/' . $voucher->id, __('Export'));
		
		if ($this->acl_check_edit('Vouchers_Controller', 'vouchers'))
			$links[] = html::anchor('vouchers/edit/' . $voucher->id, __('Edit')); 
		
		if ($this->acl_check_view('Accounts_Controller', 'transfers'))
			$links[] = html::anchor('transfers/show_by_voucher/' . $voucher->id, 
									__('Show accounting'), 
									array(
											'title' => __('Show accounting'), 
											'class' => 'popup_link')
					);
		
		$links = implode(' | ', $links);
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('vouchers/show_all', 'Vouchers',
						$this->acl_check_view('Vouchers_Controller', 'vouchers'))
				->text(__('Vouchers') . ' (' . $voucher->id . ')');

		$view = new View('main');
		$view->title = __('Show voucher');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('vouchers/show');
		$view->content->headline = __('Show voucher');
		$view->content->voucher = $voucher;
		$view->content->account = $account;
		$view->content->cash = $cash;
		$view->content->partner = $partner;
		$view->content->issuer = $issuer;
		$view->content->links = $links;
		$view->content->grid = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Function to export voucher
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_id
	 */
	public function export($voucher_id = NULL)
	{
		$voucher = new Voucher_Model($voucher_id);
		
		if (!$voucher_id || !$voucher->id)
			url::redirect('vouchers');
		
		// access rights
		if (!$this->acl_check_view('Vouchers_Controller', 'vouchers', $voucher->member_id))
			Controller::Error(ACCESS);
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('vouchers/show_all', 'Vouchers',
						$this->acl_check_view('Vouchers_Controller', 'vouchers'))
				->link('vouchers/show/' . $voucher->id, 'Vouchers',
						$this->acl_check_view('Vouchers_Controller', 'vouchers', 
												$voucher->member_id))
				->text('Export voucher');

		$types = Voucher_Model::exports();

		if (!$this->acl_check_view('Vouchers_Controller', 'vouchers'))
			unset ($types[Voucher_Model::EXPORT_PXML]);
		
		$form = new Forge();

		$form->group('Select type');

		$form->dropdown('type')
				->options($types)->rules('required');

		$form->submit('Do export');

		if ($form->validate())
		{
			$form_data = $form->as_array();

			switch ($form_data['type']) {
				case Voucher_Model::EXPORT_HTML:
					url::redirect('export/voucher_html/' . $voucher_id);
					break;
				case Voucher_Model::EXPORT_PDF:
					url::redirect('export/voucher_pdf/' . $voucher_id);
					break;
				case Voucher_Model::EXPORT_PXML:
					url::redirect('export/vouchers_pxml/' . $voucher_id);
					break;
				default:
					status::error('Error - bad type');
					url::redirect('vouchers/show_all/');
					break;
			}
		}

		$view = new View('main');
		$view->title = __('Export voucher');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = __('Export voucher');
		$view->content->link_back = '';
		$view->content->form = $form->html();
		$view->render(TRUE);
	}
	
	/**
	 * Adds new voucher
	 * 
	 * @author Jan Dubina
	 */
	public function add()
	{
		// access rights
		if (!$this->acl_check_new('Vouchers_Controller', 'vouchers'))
			Controller::Error(ACCESS);

		// countries
		$arr_countries = ORM::factory('country')->where('enabled', 1)
												->select_list('id', 'country_name');
		
		//members
		$arr_members = array
		(
			0 => '--- ' . __('Non-member') . ' ---'
		) + ORM::factory('member')->select_list('id', 'name');

		//get options for sequences dropdown
		$sequence_model = new Sequence_Model();
		$sequences = $sequence_model->get_active_sequences(Sequence_Model::TYPE_VOUCHER);
		
		$arr_sequences = array(0 => __('Select sequence'));
		
		foreach ($sequences as $sequence)
		{
			$arr_sequences[$sequence->id] = $sequence->name . ' (' . 
											$sequence->prefix . ')';
		}
		
		//accounts
		$account_model = new Account_Model();
		$accounts = $account_model->get_accounts_for_profits();
		
		$arr_accounts = array(0 => __('No accounting'));
		
		foreach ($accounts as $account)
		{
			$arr_accounts[$account->id] = $account->account_attribute_id . 
											' - ' . $account->name;
		}
		
		//cash
		$cash = $account_model->get_associations_cash_accounts();
		
		$arr_cash = array(
								0 => __('Noneii')
		);
		
		foreach ($cash as $c)
		{
			$arr_cash[$c->id] = $c->account_attribute_id . 
									' - ' . $c->name;
		}
		
		// creates form	
		$this->form = new Forge('vouchers/add');

		$this->form->group('')
				->label(__('Basic information'));
		
		$this->form->dropdown('voucher_type')
				->label('Voucher type')
				->style('width:200px')
				->options(Voucher_Model::types())
				->rules('required');
		
		$this->form->dropdown('sequence')
				->style('width:200px')
				->options($arr_sequences)
				->add_button('sequences', 'add', Sequence_Model::TYPE_VOUCHER)
				->rules('required');
		
		$this->form->dropdown('account_assignment')
				->style('width:200px')
				->options($arr_accounts);
				
		
		$this->form->dropdown('cash')
				->style('width:200px')
				->options($arr_cash)
				->callback(array($this, 'cash_info'));
		
		$this->form->date('date_issued')
				->label('Date of issue')
				->months(date('m') - 1, date('m') + 1)
				->rules('required');
		
		$this->form->date('date_paid')
				->label('Date paid')
				->months(date('m') - 1, date('m') + 1)
				->rules('required')
				->callback(array($this, 'valid_date_paid'));
		
		$this->form->input('currency')
				->rules('required|length[3,3]')
				->value(Settings::get('currency'));
		
		$this->form->input('text')
				->rules('length[3,250]|required');
		
		$this->form->input('note')
				->rules('length[3,250]');
		
		$this->form->group('')
				->label(__('Contact information'));
		
		$this->form->dropdown('member_id')
				->label('Member')
				->options($arr_members)
				->style('width:200px');
		
		$this->form->input('partner_company')
				->label('Company')
				->rules('length[3,100]')
				->callback(array($this, 'company_or_name_required'));
		
		$this->form->input('partner_name')
				->label('Name')
				->rules('length[3,100]')
				->callback(array($this, 'company_or_name_required'));
		
		$this->form->input('partner_street')
				->label('Street')
				->rules('length[3,30]|required');
		
		$this->form->input('partner_street_number')
				->label('Street number')
				->rules('length[1,50]|required');
		
		$this->form->input('partner_town')
				->label('Town')
				->rules('length[3,50]|required');
		
		$this->form->input('partner_zip_code')
				->label('Zip code')
				->rules('length[3,10]|required');
		
		$this->form->dropdown('partner_country')
				->label('Country')
				->options($arr_countries)
				->style('width:200px')
				->rules('required');
		
		$this->form->input('organization_identifier')
				->rules('length[3,20]');
		
		$this->form->input('vat_organization_identifier')
				->rules('length[3,30]');
		
		$this->form->submit('Add');

		//if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();

			// creates new voucher
			$voucher = new Voucher_Model();
			
			$sequence = new Sequence_Model($form_data['sequence']);
			
			$voucher_nr = $sequence->get_sequence_number();
			
			if(!$voucher_nr)
			{
				Controller::error('Error - unable to get a number from sequence');
				url::redirect('sequence/show' . $form_data['sequence']);
			}
			
			$voucher->sequence_id = $form_data['sequence'];
			$voucher->issuer_id = Session::instance()->get('user_id');
			$voucher->voucher_type = $form_data['voucher_type'];
			$voucher->voucher_nr = $voucher_nr;
			$voucher->date_issued = date("Y-m-d", $form_data['date_issued']);
			$voucher->date_paid = date("Y-m-d", $form_data['date_paid']);
			$voucher->currency = $form_data['currency'];
			$voucher->text = $form_data['text'];
			$voucher->note = $form_data['note'];
			
			if (!empty($form_data['account_assignment']))
				$voucher->account_id = $form_data['account_assignment'];
			
			if (!empty($form_data['cash']))
				$voucher->cash_id = $form_data['cash'];
			
			//partner info
			$voucher->partner_street = $form_data['partner_street'];
			$voucher->partner_street_number = $form_data['partner_street_number'];
			$voucher->partner_town = $form_data['partner_town'];
			$voucher->partner_zip_code = $form_data['partner_zip_code'];
			$voucher->partner_country_id = $form_data['partner_country'];
			
			if (!empty($form_data['member_id']))
				$voucher->member_id = $form_data['member_id'];
			
			if (!empty($form_data['partner_name']))
				$voucher->partner_name = $form_data['partner_name'];
			
			if (!empty($form_data['partner_company']))
				$voucher->partner_company = $form_data['partner_company'];
			
			if (!empty($form_data['organization_identifier']))
				$voucher->partner_organization_identifier = $form_data['organization_identifier'];
			
			if (!empty($form_data['vat_organization_identifier']))
				$voucher->partner_vat_organization_identifier = $form_data['vat_organization_identifier'];
			
			//association info
			$voucher = self::add_association_info($voucher);
			
			if ($voucher->save())
				status::success('Voucher has been successfully added.');
			else
				status::error('Error - cannot add voucher.');
				
			url::redirect('vouchers/show_all');
		}

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('vouchers/show_all', 'Vouchers',
						$this->acl_check_view('Vouchers_Controller', 'vouchers'))
				->text('Add new voucher');

		$view = new View('main');
		$view->title = __('Add new voucher');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = __('Add new voucher');
		$view->content->form = $this->form->html();
		$view->render(TRUE);
	}

	/**
	 * Edits voucher
	 * 
	 * @param integer $voucher_id	id of voucher to edit
	 */
	public function edit($voucher_id = NULL)
	{
		// access rights
		if (!$this->acl_check_edit('Vouchers_Controller', 'vouchers'))
			Controller::Error(ACCESS);

		$voucher = new Voucher_Model($voucher_id);

		if (!$voucher_id || !$voucher->id)
			url::redirect('vouchers/show_all');
		
		//members
		$arr_members = array
		(
			0 => '--- ' . __('Non-member') . ' ---'
		) + ORM::factory('member')->select_list('id', 'name');

		// countries
		$arr_countries = ORM::factory('country')->where('enabled', 1)
												->select_list('id', 'country_name');
		
		//accounts
		$account_model = new Account_Model();
		
		if ($voucher->voucher_type == Voucher_Model::TYPE_ISSUING)
			$accounts = $account_model->get_accounts_for_expenses();
		else
			$accounts = $account_model->get_accounts_for_profits();
		
		$arr_accounts = array(
								0 => __('No accounting')
		);
		
		foreach ($accounts as $account)
		{
			$arr_accounts[$account->id] = $account->account_attribute_id . 
											' - ' . $account->name;
		}
		
		//cash
		$cash = $account_model->get_associations_cash_accounts();
		
		$arr_cash = array(
								0 => __('Noneii')
		);
		
		foreach ($cash as $c)
		{
			$arr_cash[$c->id] = $c->account_attribute_id . 
									' - ' . $c->name;
		}
		
		// creates form
		$this->form = new Forge('vouchers/edit/' . $voucher->id);

		$this->form->group('Basic information');
		
		$this->form->dropdown('account_assignment')
				->style('width:200px')
				->options($arr_accounts)
				->selected($voucher->account_id);
				
		$this->form->dropdown('cash')
				->label('cash')
				->style('width:200px')
				->options($arr_cash)
				->selected($voucher->cash_id)
				->callback(array($this, 'cash_info'));
		
		$this->form->date('date_issued')
				->label('Date of issue')
				->months(date('m') - 1, date('m') + 1)
				->rules('required')
				->value(strtotime($voucher->date_issued));
		
		$this->form->date('date_paid')
				->label('Date paid')
				->months(date('m') - 1, date('m') + 1)
				->rules('required')
				->value(strtotime($voucher->date_paid))
				->callback(array($this, 'valid_date_paid'));
		
		$this->form->input('currency')
				->rules('required|length[3,3]')
				->value($voucher->currency);
		
		$this->form->input('text')
				->rules('required|length[3,250]')
				->value($voucher->text);
		
		$this->form->input('note')
				->rules('length[3,250]')
				->value($voucher->note);

		$this->form->group('Contact information');
		
		$this->form->dropdown('member_id')
				->label(__('Member') . ':')
				->style('width:200px')
				->options($arr_members)
				->selected($voucher->member_id);
		
		$this->form->input('partner_company')
				->label('Company')
				->rules('length[3,100]')
				->value($voucher->partner_company)
				->callback(array($this, 'company_or_name_required'));
		
		$this->form->input('partner_name')
				->label('Name')
				->rules('length[3,100]')
				->value($voucher->partner_name)
				->callback(array($this, 'company_or_name_required'));
		
		$this->form->input('partner_street')
				->label('Street')
				->rules('length[3,30]|required')
				->value($voucher->partner_street);
		
		$this->form->input('partner_street_number')
				->label('Street number')
				->rules('length[1,50]|required')
				->value($voucher->partner_street_number);
		
		$this->form->input('partner_town')
				->label('Town')
				->rules('length[3,50]|required')
				->value($voucher->partner_town);
		
		$this->form->input('partner_zip_code')
				->label('Zip code')
				->rules('length[3,10]|required')
				->value($voucher->partner_zip_code);
		
		$this->form->dropdown('partner_country')
				->label('Country')
				->style('width:200px')
				->options($arr_countries)
				->rules('required')
				->selected($voucher->partner_country_id);
		
		$this->form->input('organization_identifier')
				->rules('length[3,20]')
				->value($voucher->partner_organization_identifier);
		
		$this->form->input('vat_organization_identifier')
				->rules('length[3,30]')
				->value($voucher->partner_vat_organization_identifier);
		
		$this->form->submit('Edit');

		// if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();
			
			$voucher->issuer_id = Session::instance()->get('user_id');
			$voucher->date_issued = date("Y-m-d", $form_data['date_issued']);
			$voucher->date_paid = date("Y-m-d", $form_data['date_paid']);
			$voucher->currency = $form_data['currency'];
			$voucher->text = $form_data['text'];
			$voucher->note = $form_data['note'];
			$voucher->automatically_generated = 0;
			
			$voucher->partner_street = $form_data['partner_street'];
			$voucher->partner_street_number = $form_data['partner_street_number'];
			$voucher->partner_town = $form_data['partner_town'];
			$voucher->partner_zip_code = $form_data['partner_zip_code'];
			$voucher->partner_country_id = $form_data['partner_country'];

			if (!empty($form_data['account_assignment']))
				$voucher->account_id = $form_data['account_assignment'];
			else
				$voucher->account_id = null;
			
			if (!empty($form_data['cash']))
				$voucher->cash_id = $form_data['cash'];
			else
				$voucher->cash_id = null;
			
			if (!empty($form_data['member_id']))
				$voucher->member_id = $form_data['member_id'];
			else
				$voucher->member_id = null;
			
			if (!empty($form_data['partner_name']))
				$voucher->partner_name = $form_data['partner_name'];
			else
				$voucher->partner_company = null;
			
			if (!empty($form_data['partner_company']))
				$voucher->partner_company = $form_data['partner_company'];
			else
				$voucher->partner_company = null;
			
			if (!empty($form_data['organization_identifier']))
				$voucher->partner_organization_identifier = $form_data['organization_identifier'];
			else
				$voucher->partner_organization_identifier = null;
			
			if (!empty($form_data['vat_organization_identifier']))
				$voucher->partner_vat_organization_identifier = $form_data['vat_organization_identifier'];
			else
				$voucher->partner_vat_organization_identifier = null;

			try 
			{
				$voucher->transaction_start();
				
				$voucher->save_throwable();
				
				Transfers_Controller::update_transfers_for_voucher_edit($voucher->id);
				Transfers_Controller::update_rounding_transfer_for_voucher($voucher->id);
				
				$voucher->transaction_commit();
			} 
			catch (Exception $e) 
			{
				$voucher->transaction_rollback();
				status::error('Error - cannot update voucher.');
				url::redirect('vouchers/show_all');	
			}

			status::success('Voucher has been successfully updated.');
			url::redirect('vouchers/show_all');
		}

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('vouchers/show_all', 'Vouchers',
						$this->acl_check_view('Vouchers_Controller', 'vouchers'))
				->link('vouchers/show/' . $voucher_id,
						__('Voucher') . ' (' . $voucher->id . ')',
						$this->acl_check_view('Vouchers_Controller', 'vouchers'))
				->text('Edit voucher');

		$view = new View('main');
		$view->title = __('Edit voucher');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = __('Edit voucher');
		$view->content->form = $this->form->html();
		$view->render(TRUE);
	}

	/**
	 * Deletes voucher
	 * 
	 * @param integer $voucher_id id of voucher to delete
	 */
	public function delete($voucher_id = NULL)
	{
		// access rights
		if (!$this->acl_check_delete('Vouchers_Controller', 'vouchers'))
			Controller::Error(ACCESS);
		
		$voucher = new Voucher_Model($voucher_id);

		if (!$voucher_id || !$voucher->id)
			url::redirect('vouchers');
			
		try 
		{
			$voucher->transaction_start();
			
			Transfers_Controller::delete_transfers_for_voucher($voucher->id);
			
			$voucher->delete_throwable();
			
			$voucher->transaction_commit();
		} 
		catch (Exception $e)
		{
			$voucher->transaction_rollback();
			status::error('Error - cannot delete voucher.');
			url::redirect('vouchers/show_all');
		}

		status::success('Voucher has been successfully deleted.');
		url::redirect('vouchers/show_all');
	}

	/**
	 * Static function for creating filter form
	 * due to this filter is used in multiple controllers
	 * 
	 * @return \Filter_form
	 */
	public static function create_filter_form()
	{	
		// filter form
		$filter_form = new Filter_form('vo');
		
		$filter_form->add('voucher_nr')
				->label('Voucher number')
				->callback('json/voucher_number');

		$filter_form->add('id')
				->type('number');

		$filter_form->add('voucher_type')
				->type('select')
				->values(Voucher_Model::types());
		
		$filter_form->add('automatically_generated')
				->type('select')
				->values(arr::bool());
		
		$filter_form->add('issuer')
				->callback('json/voucher_issuer');
		
		$filter_form->add('date_issued')
				->label('Date of issue')
				->type('date');
		
		$filter_form->add('date_paid')
				->label('Date paid')
				->type('date');
		
		$filter_form->add('currency');
		
		$filter_form->add('price')
				->type('number');
		
		$filter_form->add('price_vat')
				->type('number');
		
		$filter_form->add('text')
				->callback('json/voucher_text');
		
		$filter_form->add('partner_company')
				->label('Company')
				->callback('json/voucher_company');
		
		$filter_form->add('partner_name')
				->label('Name')
				->callback('json/voucher_name');
		
		$filter_form->add('partner_street')
				->label('Street')
				->callback('json/voucher_street');
		
		$filter_form->add('partner_street_number')
				->label('Street number')
				->callback('json/voucher_street_number');
		
		$filter_form->add('partner_town')
				->label('Town')
				->callback('json/voucher_town');
		
		$filter_form->add('partner_zip_code')
				->label('Zip code')
				->callback('json/voucher_zip_code');
		
		$filter_form->add('partner_country_name')
				->label('Country')
				->callback('json/voucher_country');
		
		$filter_form->add('organization_identifier')
				->callback('json/voucher_organization_id');
		
		$filter_form->add('vat_organization_identifier')
				->callback('json/voucher_vat_organization_id');
		
		return $filter_form;
	}
	
	/**
	 * Checks if company or name field is filled.
	 * 
	 * @param $input
	 */
	public function company_or_name_required ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		if (($this->input->post('partner_company') == '') && 
			($this->input->post('partner_name') == ''))
		{
			$input->add_error('required', __('This information is required.'));
		}
	}

	/**
	 * Returns array with voucher prices
	 * 
	 * @param double $voucher_id
	 * 
	 * @return array|false
	 */
	public static function get_prices($voucher_id)
	{
		$voucher = new Voucher_Model($voucher_id);
		
		if (!$voucher_id | !$voucher->id)
			return false;
		
		$vat_rate_model = new Vat_rate_Model();
		$vat_rates = $vat_rate_model->get_active_vat_rates($voucher->date_paid);
		
		$ra = array();
		
		$ra['vat_rates'] = array();
		$ra['total'] = array(
								'price' => 0,
								'vat' => 0,
								'price_vat' => 0,
		);
		
		foreach($vat_rates as $vat_rate)
		{
			$ra['vat_rates'][$vat_rate->type] = array(
														'vat_rate_perc' => $vat_rate->vat_rate_perc,
														'price' => 0,
														'vat' => 0,
														'price_vat' => 0,
			);
		}
		
		if (count($voucher->voucher_items) == 0)
			return $ra;
		
		foreach ($voucher->voucher_items as $item)
		{
			$price = money::get_price($item->price * $item->quantity,
										$item->vat_included,
										$item->vat_rate->vat_rate);
			
			$price_vat = money::get_price_with_vat($item->price * $item->quantity,
													$item->vat_included,
													$item->vat_rate->vat_rate);
			
			$ra['vat_rates'][$item->vat_rate->type]['price'] += $price;
			$ra['vat_rates'][$item->vat_rate->type]['price_vat'] += $price_vat;
			$ra['vat_rates'][$item->vat_rate->type]['vat'] += round($price_vat - $price, 2);
			
			$ra['total']['price'] += $price;
			$ra['total']['price_vat'] += $price_vat;
			$ra['total']['vat'] += round($price_vat - $price, 2);
		} 
		
		return $ra;
	}
	
	/**
	 * Returns rounded total price with vat for a voucher
	 * 
	 * @param integer $voucher_id
	 * 
	 * @return double
	 */
	public static function get_total($voucher_id)
	{
		$voucher = new Voucher_Model($voucher_id);
		
		if (!$voucher_id | !$voucher->id)
			return false;

		$total = 0;
		
		foreach ($voucher->voucher_items as $item)
		{
			$total += money::get_price_with_vat($item->price * $item->quantity,
													$item->vat_included,
													$item->vat_rate->vat_rate);
		} 
		
		return ceil($total);
	}
	
	/**
	 * Returns voucher's rounding amount.
	 * 
	 * @param integer $voucher_id
	 * 
	 * @return double
	 */
	public static function get_rounding_amount($voucher_id)
	{
		$voucher = new Voucher_Model($voucher_id);
		
		if (!$voucher_id | !$voucher->id)
			return false;

		$total = 0;
		
		foreach ($voucher->voucher_items as $item)
		{
			$total += money::get_price_with_vat($item->price * $item->quantity,
													$item->vat_included,
													$item->vat_rate->vat_rate);
		} 
		
		return round(ceil($total) - $total, 2);
	}
	
	/**
	 * Checks if there are three vat rate types for input date.
	 * 
	 * @param $input
	 * 
	 * @return boolean
	 */
	public function valid_date_paid ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		if (!Vat_rates_Controller::check_vat_rates(date('Y-m-d', $input->value))) 
			$input->add_error('required', __('Vat rates for this date do not exist.'));
	}
	
	/**
	 * Checks if cash and account assignments are filled in
	 * 
	 * @param $input
	 */
	public function cash_info ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		if (!$input->value && 
			$this->input->post('account_assignment'))
		{
			$input->add_error('required', __('This information is required for correct accounting.'));
		}
	}
	
	/**
	 * Adds association info to voucher model.
	 * 
	 * @param Voucher_Model $voucher
	 * 
	 * @return Voucher_Model
	 */
	public static function add_association_info($voucher)
	{
		$association = new Member_Model(Member_model::ASSOCIATION);
			
		$voucher->assoc_name = $association->name;
		$voucher->assoc_street = $association->address_point->street->street;
		$voucher->assoc_street_number = $association->address_point->street_number;
		$voucher->assoc_town = $association->address_point->town->town;
		$voucher->assoc_zip_code = $association->address_point->town->zip_code;
		$voucher->assoc_country_id = $association->address_point->country_id;
			
		if (!empty($association->organization_identifier))
			$voucher->assoc_organization_identifier = $association->organization_identifier;
		
		if (!empty($association->vat_organization_identifier))
			$voucher->assoc_vat_organization_identifier = $association->vat_organization_identifier;
			
		$assoc_user = ORM::factory('user')->where(array
		(
			'member_id' => Member_Model::ASSOCIATION,
			'type' => User_Model::MAIN_USER
		))->find();

		foreach ($assoc_user->contacts as $contact)
		{
			if (empty($voucher->assoc_phone_number) && 
					$contact->type == Contact_Model::TYPE_PHONE)
				$voucher->assoc_phone_number = $contact->value;

			if (empty($voucher->assoc_email) && 
					$contact->type == Contact_Model::TYPE_EMAIL)
				$voucher->assoc_email = $contact->value;
		}
		
		return $voucher;
	}
}
