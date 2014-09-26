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
 * Controller performs actions over voucher items which belongs to voucher.
 *
 * @author Jan Dubina
 * @package Controller
 */
class Voucher_items_Controller extends Controller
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
	 * Shows voucher item
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_item_id	id of voucher item do show
	 */
	public function show($voucher_item_id = NULL)
	{
		$voucher_item = new Voucher_item_Model($voucher_item_id);

		if (!$voucher_item_id || !$voucher_item->id)
			url::redirect('vouchers');
		
		// access rights
		if (!$this->acl_check_view('Vouchers_Controller', 'vouchers', 
									$voucher_item->voucher->member_id))
			Controller::Error(ACCESS);
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('vouchers/show_all', 'Vouchers',
						$this->acl_check_view('Vouchers_Controller', 'vouchers'))
				->link('vouchers/show/' . $voucher_item->voucher->id,
						__('Voucher') . ' (' . $voucher_item->voucher->id . ')',
						$this->acl_check_view('Vouchers_Controller', 'vouchers',
												$voucher_item->voucher->member_id))
				->text($voucher_item->name . ' (' . $voucher_item->id . ')')
				->text('Show voucher item');

		$view = new View('main');
		$view->title = __('Show voucher item');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('vouchers/items_show');
		$view->content->headline = __('Show voucher item');
		$view->content->voucher_item = $voucher_item;
		$view->render(TRUE);
	}

	/**
	 * Adds new voucher items
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_id id of voucher which belongs to added items
	 */
	public function add($voucher_id = NULL)
	{
		// access rights
		if (!$this->acl_check_new('Vouchers_Controller', 'vouchers'))
			Controller::Error(ACCESS);

		if (!$voucher_id)
		{
			$voucher_model = new Voucher_Model();
			$arr_vouchers = $voucher_model->select_list('id', 'voucher_nr');
		} 
		else 
		{
			if (!is_numeric($voucher_id))
				Controller::warning (PARAMETER);
			
			$voucher = new Voucher_Model($voucher_id);
			
			if (!$voucher->id)
				Controller::error (RECORD);
			
			$arr_vouchers = array($voucher->id => $voucher->voucher_nr);
		}

		//get options for account assignment dropdown
		$account_model = new Account_Model();
		
		$arr_accounts = array(
								0 => __('Default'),
		);
		
		//get options for vat rates dropdown
		$vat_rates_model = new Vat_rate_Model();
		$vat_rates = $vat_rates_model->get_active_vat_rates();
		$arr_vat_rates = array();
		
		foreach ($vat_rates	as $vat_rate)
		{
			$arr_vat_rates[$vat_rate->id] = $vat_rate->name . ' - ' . 
											$vat_rate->vat_rate_perc . '%';
		}
		
		if (!empty($voucher))
		{
			if ($voucher->voucher_type == Voucher_Model::TYPE_ISSUING)
				$accounts = $account_model->get_accounts_for_expenses();
			else
				$accounts = $account_model->get_accounts_for_profits();
		
			foreach ($accounts as $account)
			{
				$arr_accounts[$account->id] = $account->account_attribute_id .
												' - ' . $account->name;
			}
		}
		
		// creates form
		$this->form = new Forge();

		$this->form->group('Basic information');
		
		$this->form->dropdown('voucher_id')
				->label(__('Voucher number') . ':')
				->options($arr_vouchers)
				->style('width:200px')
				->rules('required')
				->selected($voucher_id);
		
		$this->form->dropdown('account_assignment')
				->style('width:200px')
				->options($arr_accounts);
		
		$this->form->input('name')
				->rules('length[3,40]');
		
		$this->form->input('code')
				->rules('length[3,40]');
		
		$this->form->input('quantity')
				->rules('required|length[1,40]|valid_numeric');
		
		$this->form->radio('vat_included')
				->options(arr::bool())
				->default(0);
		
		$this->form->input('price')
				->rules('required|length[1,40]|valid_numeric');
		
		$this->form->dropdown('vat_rate')
				->label('VAT rate')
				->style('width:200px')
				->rules('required')
				->options($arr_vat_rates);

		$this->form->submit('Add');
		

		//if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();

			// creates new voucher item
			$voucher_item = new Voucher_item_Model();
			$voucher_item->voucher_id = $form_data['voucher_id'];
			$voucher_item->name = $form_data['name'];
			$voucher_item->code = $form_data['code'];
			$voucher_item->quantity = (double) $form_data['quantity'];
			$voucher_item->vat_included = $form_data['vat_included'];
			$voucher_item->price = (double) $form_data['price'];
			$voucher_item->vat_rate_id = $form_data['vat_rate'];
			
			if (!empty($form_data['account_assignment']))
				$voucher_item->account_id = $form_data['account_assignment'];

			try 
			{
				$voucher_item->transaction_start();
				
				$voucher_item->save_throwable();
				
				Transfers_Controller::create_transfers_for_voucher_item($voucher_item->id);
				Transfers_Controller::update_rounding_transfer_for_voucher($voucher->id);
				
			$voucher_item->transaction_commit();
			} 
			catch (Exception $e)
			{
				$voucher_item->transaction_rollback();
				status::error('Failed to save voucher item.');
				$this->redirect('vouchers/show/' . $voucher_id);
			}

			status::success('Voucher item has been successfully added');
			$this->redirect('vouchers/show/' . $voucher_id);
		} else {
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('vouchers/show_all', 'Vouchers',
							$this->acl_check_view('Vouchers_Controller', 'vouchers'))
					->link('vouchers/show/' . $voucher_id,
							__('Voucher') . ' (' . $voucher_id . ')',
							$this->acl_check_view('Vouchers_Controller', 'vouchers'))
					->text('Add new voucher item');

			$view = new View('main');
			$view->title = __('Add new voucher item');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Add new voucher item');
			$view->content->link_back = '';
			$view->content->form = $this->form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Edits voucher item
	 * 
	 * @author Michal Kliment
	 * @param integer $voucher_item_id	id of voucher item to edit
	 */
	public function edit($voucher_item_id = NULL)
	{
		// access rights
		if (!$this->acl_check_edit('Vouchers_Controller', 'vouchers'))
			Controller::Error(ACCESS);

		$voucher_item = new Voucher_item_Model($voucher_item_id);

		if (!$voucher_item_id || !$voucher_item->id)
			url::redirect('vouchers');

		$voucher_model = new Voucher_Model();

		$arr_vouchers = $voucher_model->select_list('id', 'voucher_nr');
		
		//get options for account assignment dropdown
		$account_model = new Account_Model();
		
		if ($voucher_item->voucher->voucher_type == Voucher_Model::TYPE_ISSUING)
			$accounts = $account_model->get_accounts_for_expenses();
		else
			$accounts = $account_model->get_accounts_for_profits();
		
		$arr_accounts = array(
								0 => __('Default'),
		);
		
		foreach ($accounts as $account)
		{
			$arr_accounts[$account->id] = $account->account_attribute_id .
											' - ' . $account->name;
		}
		
		//get options for vat rates dropdown
		$vat_rates_model = new Vat_rate_Model();
		$vat_rates = $vat_rates_model->get_active_vat_rates($voucher_item->voucher->date_issued);
		$arr_vat_rates = array();
		
		foreach ($vat_rates	as $vat_rate)
		{
			$arr_vat_rates[$vat_rate->id] = $vat_rate->name . ' - ' . 
											$vat_rate->vat_rate_perc . '%';
		}
		
		// creates form
		$this->form = new Forge();

		$this->form->group('Basic information');
		
		$this->form->dropdown('voucher_id')
				->label(__('Voucher number') . ':')
				->rules('required')
				->style('width:200px')
				->options($arr_vouchers)
				->selected($voucher_item->voucher_id);
		
		$this->form->dropdown('account_assignment')
				->options($arr_accounts)
				->style('width:200px')
				->selected($voucher_item->account_id);
		
		$this->form->input('name')
				->rules('length[3,40]')
				->value($voucher_item->name);
		
		$this->form->input('code')
				->rules('length[3,40]')
				->value($voucher_item->code);
		
		$this->form->input('quantity')
				->label(__('Quantity') . ':')
				->rules('required|length[1,40]|valid_numeric')
				->value($voucher_item->quantity);
		
		$this->form->radio('vat_included')
				->options(arr::bool())
				->default($voucher_item->vat_included);
		
		$this->form->input('price')
				->rules('required|length[1,40]|valid_numeric')
				->value($voucher_item->price);
		
		$this->form->dropdown('vat_rate')
				->label('VAT rate')
				->rules('required')
				->style('width:200px')
				->options($arr_vat_rates)
				->selected($voucher_item->vat_rate_id);

		$this->form->submit('Edit');

		//if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();

			// creates new Invoice
			$voucher_item->name = $form_data['name'];
			$voucher_item->code = $form_data['code'];
			$voucher_item->quantity = (double) $form_data['quantity'];
			$voucher_item->vat_included = $form_data['vat_included'];
			$voucher_item->price = (double) $form_data['price'];
			$voucher_item->vat_rate_id = $form_data['vat_rate'];
			$voucher_item->voucher_id = $form_data['voucher_id'];
			$voucher_item->account_id = empty($form_data['account_assignment']) ?
											null : $form_data['account_assignment'];

			try 
			{
				$voucher_item->transaction_start();
				
				$voucher_item->save_throwable();
				
				Transfers_Controller::update_transfers_for_voucher_item($voucher_item->id);
				Transfers_Controller::update_rounding_transfer_for_voucher($voucher_item->voucher_id);
				
				$voucher_item->transaction_commit();
			} 
			catch (Exception $e)
			{
				$voucher_item->transaction_rollback();
				status::error('Error - cannot update voucher item.');
				url::redirect('vouchers/show/' . $voucher_item->voucher_id);
			}

			status::success('Voucher item has been successfully updated.');
			url::redirect('vouchers/show/' . $voucher_item->voucher_id);
		}

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('vouchers/show_all', 'Vouchers',
						$this->acl_check_view('Vouchers_Controller', 'vouchers'))
				->link('vouchers/show/' . $voucher_item->voucher->id,
						__('Voucher') . ' (' . $voucher_item->voucher->id . ')',
						$this->acl_check_view('Vouchers_Controller', 'vouchers'))
				->link('voucher_items/show/' . $voucher_item->id,
						$voucher_item->name . ' (' . $voucher_item->id . ')',
						$this->acl_check_view('Vouchers_Controller', 'vouchers'))
				->text('Edit voucher item');

		$view = new View('main');
		$view->title = __('Edit voucher item');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = __('Edit voucher item');
		$view->content->form = $this->form->html();
		$view->render(TRUE);
	}

	/**
	 * Deletes voucher item
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_item_id	id of voucher item to delete
	 */
	public function delete($voucher_item_id = NULL)
	{
		// access rights
		if (!$this->acl_check_delete('Vouchers_Controller', 'vouchers'))
			Controller::Error(ACCESS);
		
		$voucher_item = new Voucher_item_Model($voucher_item_id);

		if (!$voucher_item_id || !$voucher_item->id)
			url::redirect('vouchers');

		$voucher_id = $voucher_item->voucher_id;

		try 
		{
			$voucher_item->transaction_start();
			
			Transfers_Controller::delete_transfers_for_voucher_item($voucher_item->id);
			
			$voucher_item->delete_throwable();
			
			Transfers_Controller::update_rounding_transfer_for_voucher($voucher_item->voucher_id);
			
			$voucher_item->transaction_commit();
		} 
		catch (Exception $e) 
		{
			$voucher_item->transaction_rollback();
			status::error('Error - cannot delete voucher item.');
			url::redirect('vouchers/show/' . $voucher_id);
		}

		status::success('Voucher item has been successfully deleted.');
		url::redirect('vouchers/show/' . $voucher_id);
	}
}
