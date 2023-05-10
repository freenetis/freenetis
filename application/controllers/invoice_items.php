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
 * Controller performs actions over invoice items which belongs to invoice.
 *
 * PHP8.1-tested
 * 
 * @author Michal Kliment
 * @package Controller
 * 
 */
class Invoice_items_Controller extends Controller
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
	 * Index redirects to invoices show all
	 */
	public function index()
	{
		url::redirect('invoices/show_all');
	}

	/**
	 * Shows invoice item
	 * 
	 * @author Michal Kliment
	 * @param integer $invoice_item_id	id of invoice item do show
	 */
	public function show($invoice_item_id = NULL)
	{		
		// bad parameter
		if (!$invoice_item_id)
			Controller::warning (PARAMETER);
		
		$invoice_item = new Invoice_item_Model($invoice_item_id);

		// record doesn't exist
		if (!$invoice_item->id)
			Controller::error (RECORD);
		
		// access rights
		if (!$this->acl_check_view('Invoices_Controller', 'invoices', $invoice_item->invoice->member_id))
			Controller::error(ACCESS);

		$this->session->set('ssInvoice_item_id', $invoice_item_id);
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('invoices/show_all', 'Invoices',
						$this->acl_check_view('Invoices_Controller', 'invoices'))
				->link('invoices/show/' . $invoice_item->invoice->id,
						__('Invoice') . ' (' . $invoice_item->invoice->id . ')',
						$this->acl_check_view('Invoices_Controller', 'invoices', 
												$invoice_item->invoice->member_id))
				->text('Show invoice item');

		$view = new View('main');
		$view->title = __('Show invoice item');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->action_logs = action_logs::object_last_modif($invoice_item, $invoice_item_id);
		$view->content = new View('invoices/items_show');
		$view->content->headline = __('Show invoice item');
		$view->content->invoice_item = $invoice_item;
		$view->render(TRUE);
	}

	/**
	 * Adds new invoice items (more than one)
	 * 
	 * @author Michal Kliment
	 * @param integer $invoice_id id of invoice which belongs to added items
	 */
	public function add($invoice_id = NULL)
	{
		// access rights
		if (!$this->acl_check_new('Invoices_Controller', 'invoices'))
			Controller::Error(ACCESS);

		if (!$invoice_id)
		{
			$invoice_model = new Invoice_Model();
			$arr_invoices = $invoice_model->select_list('id', 'invoice_nr');
		} 
		else 
		{
			if (!is_numeric($invoice_id))
				Controller::warning (PARAMETER);
			
			$invoice = new Invoice_Model($invoice_id);
			
			if (!$invoice->id)
				Controller::error (RECORD);
			
			$arr_invoices = array($invoice->id => $invoice->invoice_nr);
		}
		
		$vat_rates = ORM::factory('vat_rate')->get_active_vat_rates();
		
		$arr_vat_rates = array
		(
			NULL => '----- ' . __('Select VAT rate') . ' -----'
		);
		
		foreach ($vat_rates	as $vat_rate)
		{
			$arr_vat_rates[$vat_rate->id] = $vat_rate->name . ' - ' . 
											$vat_rate->vat_rate_perc . '%';
		}
		
		$account_assignments = array
		(
			NULL => __('Default')
		) + ORM::factory('account_assignment')->select_list();
		
		$orders = array
		(
			NULL => __('Default')
		) + ORM::factory('order')->select_list();
		
		// creates form
		$this->form = new Forge();

		$this->form->group('Basic information');
		
		$this->form->dropdown('invoice_id')
				->label(__('Invoice number') . ':')
				->options($arr_invoices)
				->style('width:200px')
				->rules('required')
				->selected($invoice_id);
		
		$this->form->dropdown('account_assignment_id')
				->label('Account assignment')
				->style('width:200px')
				->options($account_assignments)
				->add_button('account_assignments');
		
		$this->form->dropdown('order_id')
				->label('Order2')
				->style('width:200px')
				->options($orders)
				->add_button('orders');
		
		$this->form->input('name')
				->rules('required|length[3,255]');
		
		$this->form->input('code')
				->rules('length[3,40]');
		
		$this->form->input('quantity')
				->rules('required|length[1,40]|valid_numeric');
		
		$this->form->input('author_fee')
				->rules('length[1,40]|valid_numeric');
		
		$this->form->input('contractual_increase')
				->rules('length[1,40]|valid_numeric');
		
		$this->form->radio('service')
				->options(arr::bool())
				->default(0);
		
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

			// creates new invoice item
			$invoice_item = new Invoice_item_Model();
			
			try
			{
				$invoice_item->transaction_start();
			
				$invoice_item->invoice_id = $form_data['invoice_id'];
				$invoice_item->name = $form_data['name'];
				$invoice_item->code = $form_data['code'];
				$invoice_item->quantity = (double) $form_data['quantity'];
				$invoice_item->author_fee = (double) $form_data['author_fee'];
				$invoice_item->contractual_increase = (double) $form_data['contractual_increase'];
				$invoice_item->service = $form_data['service'];
				$invoice_item->vat_included = $form_data['vat_included'];
				$invoice_item->price = (double) $form_data['price'];
				$invoice_item->vat_rate_id = $form_data['vat_rate'];

				$invoice_item->account_assignment_id = $form_data['account_assignment_id'];
				$invoice_item->order_id = $form_data['order_id'];
				
				$invoice_item->save_throwable();

				Transfer_Model::update_transfers_for_invoice_item($invoice_item);
				
				Transfer_Model::update_rounding_transfer_for_invoice($invoice);
				
				$invoice_item->transaction_commit();
				
				// success
				status::success('Invoice item has been successfully added');
				
				$this->redirect('invoices/show/' . $invoice_id);
			} 
			catch (Exception $e) 
			{
				$invoice_item->transaction_rollback();
				status::error('Failed to save invoice item.', $e);
				$this->redirect('invoices/show/' . $invoice_id);
			}
		}
		else
		{
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('invoices/show_all', 'Invoices',
							$this->acl_check_view('Invoices_Controller', 'invoices'))
					->link('invoices/show/' . $invoice_id,
							__('Invoice') . ' (' . $invoice_id . ')',
							$this->acl_check_view('Invoices_Controller', 'invoices'))
					->text('Add new invoice item');

			$view = new View('main');
			$view->title = __('Add new invoice item');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Add new invoice item');
			$view->content->link_back = '';
			$view->content->form = $this->form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Edits invoice item
	 * 
	 * @author Michal Kliment
	 * @param integer $invoice_item_id	id of invoice item to edit
	 */
	public function edit($invoice_item_id = NULL)
	{
		// access rights
		if (!$this->acl_check_edit('Invoices_Controller', 'invoices'))
			Controller::Error(ACCESS);

		$invoice_item = new Invoice_item_Model($invoice_item_id);

		if (!$invoice_item_id || !$invoice_item->id)
			url::redirect('invoices');
		
		//get options for account assignment dropdown		
		$account_assignments = array
		(
			NULL => __('Default')
		) + ORM::factory('account_assignment')->select_list();
		
		$orders = array
		(
			NULL => __('Default')
		) + ORM::factory('order')->select_list();
		
		//get options for vat rates dropdown
		$vat_rates_model = new Vat_rate_Model();
		$vat_rates = $vat_rates_model->get_active_vat_rates($invoice_item->invoice->date_inv);
		$arr_vat_rates = array();
		
		foreach ($vat_rates	as $vat_rate)
		{
			$arr_vat_rates[$vat_rate->id] = $vat_rate->name . ' - ' . 
											$vat_rate->vat_rate_perc . '%';
		}
		
		// creates form
		$this->form = new Forge();

		$this->form->group('Basic information');
		
		$this->form->dropdown('account_assignment_id')
				->label('Account assignment')
				->options($account_assignments)
				->style('width:200px')
				->selected($invoice_item->account_assignment_id)
				->add_button('account_assignments');
		
		$this->form->dropdown('order_id')
				->label('Order2')
				->style('width:200px')
				->options($orders)
				->selected($invoice_item->order_id)
				->add_button('orders');
		
		$this->form->input('name')
				->rules('required|length[3,255]')
				->value($invoice_item->name);
		
		$this->form->input('code')
				->rules('length[3,40]')
				->value($invoice_item->code);
		
		$this->form->input('quantity')
				->label(__('Quantity') . ':')
				->rules('required|length[1,40]|valid_numeric')
				->value($invoice_item->quantity);
		
		$this->form->input('author_fee')
				->rules('length[1,40]|valid_numeric')
				->value($invoice_item->author_fee);
		
		$this->form->input('contractual_increase')
				->rules('length[1,40]|valid_numeric')
				->value($invoice_item->contractual_increase);
		
		$this->form->radio('service')
				->options(arr::bool())
				->default($invoice_item->service);
		
		$this->form->radio('vat_included')
				->options(arr::bool())
				->default($invoice_item->vat_included);
		
		$this->form->input('price')
				->rules('required|length[1,40]|valid_numeric')
				->value($invoice_item->price);
		
		$this->form->dropdown('vat_rate')
				->label('VAT rate')
				->options($arr_vat_rates)
				->rules('required')
				->style('width:200px')
				->selected($invoice_item->vat_rate_id);

		$this->form->submit('Edit');

		//if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();

			// creates new invoice item
			$invoice_item = new Invoice_item_Model($invoice_item_id);
			
			try
			{
				$invoice_item->transaction_start();
			
				$invoice_item->name = $form_data['name'];
				$invoice_item->code = $form_data['code'];
				$invoice_item->quantity = (double) $form_data['quantity'];
				$invoice_item->author_fee = (double) $form_data['author_fee'];
				$invoice_item->contractual_increase = (double) $form_data['contractual_increase'];
				$invoice_item->service = $form_data['service'];
				$invoice_item->vat_included = $form_data['vat_included'];
				$invoice_item->price = (double) $form_data['price'];
				$invoice_item->vat_rate_id = $form_data['vat_rate'];
				$invoice_item->account_assignment_id = $form_data['account_assignment_id'];
				$invoice_item->order_id = $form_data['order_id'];
				
				$invoice_item->save_throwable();
				
				Transfer_Model::update_transfers_for_invoice_item($invoice_item);
				
				Transfer_Model::update_rounding_transfer_for_invoice($invoice_item->invoice);

				$invoice_item->transaction_commit();
				
				// succes
				status::success('Invoice item has been successfully updated.');
				
				url::redirect('invoices/show/' . $invoice_item->invoice_id);
			} 
			catch (Exception $e) 
			{
				$invoice_item->transaction_rollback();
				status::error('Error - cant update invoice item.', $e);
				url::redirect('invoices/show/' . $invoice_item->invoice_id);
			}
		}		
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('invoices/show_all', 'Invoices',
						$this->acl_check_view('Invoices_Controller', 'invoices'))
				->link('invoices/show/' . $invoice_item->invoice->id,
						__('Invoice') . ' (' . $invoice_item->invoice->id . ')',
						$this->acl_check_view('Invoices_Controller', 'invoices', 
												$invoice_item->invoice->member_id))
				->link('invoice_items/show/' . $invoice_item_id, 'Show invoice item',
						$this->acl_check_view('Invoices_Controller', 'invoices'))
				->text('Edit');

		$view = new View('main');
		$view->title = __('Edit invoice item');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = __('Edit invoice item');
		$view->content->form = $this->form->html();
		$view->render(TRUE);
	}

	/**
	 * Deletes invoice item
	 * 
	 * @author Michal Kliment
	 * @param integer $invoice_item_id	id off invoice item to delete
	 */
	public function delete($invoice_item_id = NULL)
	{
		// bad parameter
		if (!$invoice_item_id)
			Controller::warning (PARAMETER);
		
		$invoice_item = new Invoice_item_Model($invoice_item_id);
		
		// record doesn't exist
		if (!$invoice_item->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_delete('Invoices_Controller', 'invoices', $invoice_item->invoice->member_id))
			Controller::error (ACCESS);

		$invoice = $invoice_item->invoice;

		try
		{
			$invoice_item->transaction_start();
			
			Transfer_Model::delete_transfers_for_invoice_item($invoice_item);
			
			$invoice_item->delete_throwable();
			
			Transfer_Model::update_rounding_transfer_for_invoice($invoice);
			
			$invoice_item->transaction_commit();
			
			status::success('Invoice item has been successfully deleted.');
		} 
		catch (Exception $e)
		{
			$invoice_item->transaction_rollback();
			status::error('Error - cannot delete invoice item.', $e);
		}
			
		url::redirect('invoices/show/' . $invoice->id);
	}
}
