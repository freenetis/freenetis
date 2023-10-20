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
 * Manages all account assignments in system
 * 
 * PHP8.1-tested
 * 
 * @author Michal Kliment
 * @package	Controller
 */
class Account_assignments_Controller extends Controller
{
	/**
	 * Constructor, only test if finance is enabled
	 * 
	 * @author Michal Kliment
	 */
	public function __construct()
	{		
		parent::__construct();
		
		if (!Settings::get('finance_enabled'))
			Controller::error (ACCESS);
	}
	
	/**
	 * Index method, only redirects to method show_all
	 * 
	 * @author Michal Kliment
	 */
	public function index()
	{
		$this->redirect('show_all');
	}
	
	/**
	 * Shows list of all account assignments
	 * 
	 * @author Michal Kliment
	 */
	public function show_all()
	{
		// access control
		if (!$this->acl_check_view('Account_assignments_Controller', 'account_assignment'))
			Controller::error (ACCESS);
		
		$account_assignment_model = new Account_assignment_Model();
		
		$account_assignments = $account_assignment_model->get_all_account_assignments();
		
		$grid = new Grid(NULL, '', array
		(
			'use_pagination'	=> FALSE,
			'use_selector'		=> FALSE,
		));
		
		// access control
		if ($this->acl_check_new('Account_assignments_Controller', 'account_assignment'))
		{
			$grid->add_new_button(
				'account_assignments/add', 'Add new account assignment'
			);
		}
		
		$grid->field('id')
			->label('ID');
		
		$grid->field('name');
		
		$grid->link_field('base_origin_id')
			->link('accounts/show', 'base_origin_name')
			->label('Origin account');
		
		$grid->link_field('base_destination_id')
			->link('accounts/show', 'base_destination_name')
			->label('Destination account');
		
		$actions = $grid->grouped_action_field();
		
		$actions->add_action()
			->icon_action('show')
			->url('account_assignments/show');
		
		// access control
		if ($this->acl_check_edit('Account_assignments_Controller', 'account_assignment'))
		{
			$actions->add_action()
				->icon_action('edit')
				->url('account_assignments/edit');
		}
		
		// access control
		if ($this->acl_check_delete('Account_assignments_Controller', 'account_assignment'))
		{
			$actions->add_action()
				->icon_action('delete')
				->url('account_assignments/delete')
				->class('delete_link');
		}
		
		$grid->datasource($account_assignments);
		
		$title = __('List of all account assignments');
		
		$view = new View('main');
		$view->breadcrumbs = __('Account assignments');
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Shows detail of account assignment
	 * 
	 * @author Michal Kliment
	 * @param type $account_assignment_id
	 */
	public function show($account_assignment_id = NULL)
	{
		// bad parameter
		if (!$account_assignment_id)
			Controller::warning (PARAMETER);
		
		$account_assignment = new Account_assignment_Model($account_assignment_id);
		
		// record doesn't exist
		if (!$account_assignment->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_view('Account_assignments_Controller', 'account_assignment'))		
			Controller::error (ACCESS);
		
		$title = __('Detail of account assignment');
		
		$breadcrumbs = breadcrumbs::add()
				->link('account_assignments/show_all', 'Account assignments',
					$this->acl_check_view('Account_assignments_Controller', 'account_assignment')
				)
				->disable_translation()
				->text('ID '.$account_assignment->id.' - '.$account_assignment->name);
	
		$data = array
		(
			arr::to_object(array
			(
				'type' => __('Base'),
				'origin_id' => $account_assignment->base_origin_id,
				'origin_name' => $account_assignment->get_base_origin_name(),
				'destination_id' => $account_assignment->base_destination_id,
				'destination_name' => $account_assignment->get_base_destination_name(),
			)),
			arr::to_object(array
			(
				'type' => __('Standard vat rate'),
				'origin_id' => $account_assignment->standard_vat_rate_origin_id,
				'origin_name' => $account_assignment->get_standard_vat_rate_origin_name(),
				'destination_id' => $account_assignment->standard_vat_rate_destination_id,
				'destination_name' => $account_assignment->get_standard_vat_rate_destination_name(),
			)),
			arr::to_object(array
			(
				'type' => __('First reduced vat rate'),
				'origin_id' => $account_assignment->first_reduced_vat_rate_origin_id,
				'origin_name' => $account_assignment->get_first_reduced_vat_rate_origin_name(),
				'destination_id' => $account_assignment->first_reduced_vat_rate_destination_id,
				'destination_name' => $account_assignment->get_first_reduced_vat_rate_destination_name(),
			)),
			arr::to_object(array
			(
				'type' => __('Second reduced vat rate'),
				'origin_id' => $account_assignment->second_reduced_vat_rate_origin_id,
				'origin_name' => $account_assignment->get_second_reduced_vat_rate_origin_name(),
				'destination_id' => $account_assignment->second_reduced_vat_rate_destination_id,
				'destination_name' => $account_assignment->get_second_reduced_vat_rate_destination_name(),
			)),
		);
		
		$grid = new Grid(NULL, '', array
		(
			'use_pagination' => FALSE
		));
		
		$grid->field('type');
		
		$grid->link_field('origin_id')
			->link('accounts/show', 'origin_name')
			->label('Origin account');
		
		$grid->link_field('destination_id')
			->link('accounts/show', 'destination_name')
			->label('Destination account');
		
		$grid->datasource($data);
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $title;
		$view->content = new View('account_assignments/show');
		$view->content->headline = $title;
		$view->content->account_assignment = $account_assignment;
		$view->content->grid = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Adds new account assignment
	 * 
	 * @author Michal Kliment
	 */
	public function add()
	{
		// access control
		if (!$this->acl_check_new('Account_assignments_Controller', 'account_assignment'))		
			Controller::error (ACCESS);
		
		$account_model = new Account_Model();
		
		$accounts = array
		(
			NULL => '----- '.__('Select account').' -----'
		) + $account_model->select_list_association_accounts();
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$form->input('name')
			->rules('required');
		
		$form->group('Base');
		
		$form->dropdown('base_origin_id')
			->options($accounts)
			->rules('required')
			->label('Origin account')
			->add_button('accounts');
		
		$form->dropdown('base_destination_id')
			->options($accounts)
			->rules('required')
			->label('Destination account')
			->add_button('accounts');
		
		$form->group(
			Vat_rate_Model::get_vat_rate_type(Vat_rate_Model::STANDARD_RATE)
		);
		
		$form->dropdown('standard_vat_rate_origin_id')
			->options($accounts)
			->label('Origin account')
			->callback(array($this, 'valid_vat_rate'))
			->add_button('accounts');
		
		$form->dropdown('standard_vat_rate_destination_id')
			->options($accounts)
			->label('Destination account')
			->callback(array($this, 'valid_vat_rate'))
			->add_button('accounts');
		
		$form->group(
			Vat_rate_Model::get_vat_rate_type(Vat_rate_Model::FIRST_REDUCED_RATE)
		);
		
		$form->dropdown('first_reduced_vat_rate_origin_id')
			->options($accounts)
			->label('Origin account')
			->callback(array($this, 'valid_vat_rate'))
			->add_button('accounts');
		
		$form->dropdown('first_reduced_vat_rate_destination_id')
			->options($accounts)
			->label('Destination account')
			->callback(array($this, 'valid_vat_rate'))
			->add_button('accounts');
		
		$form->group(
			Vat_rate_Model::get_vat_rate_type(Vat_rate_Model::SECOND_REDUCED_RATE)
		);
		
		$form->dropdown('second_reduced_vat_rate_origin_id')
			->options($accounts)
			->label('Origin account')
			->callback(array($this, 'valid_vat_rate'))
			->add_button('accounts');
		
		$form->dropdown('second_reduced_vat_rate_destination_id')
			->options($accounts)
			->label('Destination account')
			->callback(array($this, 'valid_vat_rate'))
			->add_button('accounts');
		
		$form->group('External IDs');
		
		foreach (External_id_Model::get_types(External_id_Model::GROUP_FINANCE) as $external_id_type => $external_id_type_label)
		{
			$form->input('external_ids['.$external_id_type.']')
				->label($external_id_type_label);
		}
		
		$form->submit('Add');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
				
			$account_assignment = new Account_assignment_Model();
			
			try
			{
				$account_assignment->transaction_start();
				
				$account_assignment->name = $form_data['name'];
				$account_assignment->base_origin_id = $form_data['base_origin_id'];
				$account_assignment->base_destination_id = $form_data['base_destination_id'];
				$account_assignment->standard_vat_rate_origin_id = $form_data['standard_vat_rate_origin_id'];
				$account_assignment->standard_vat_rate_destination_id = $form_data['standard_vat_rate_destination_id'];
				$account_assignment->first_reduced_vat_rate_origin_id = $form_data['first_reduced_vat_rate_origin_id'];
				$account_assignment->first_reduced_vat_rate_destination_id = $form_data['first_reduced_vat_rate_destination_id'];
				$account_assignment->second_reduced_vat_rate_origin_id = $form_data['second_reduced_vat_rate_origin_id'];
				$account_assignment->second_reduced_vat_rate_destination_id = $form_data['second_reduced_vat_rate_destination_id'];
				
				$account_assignment->save_throwable();
				
				foreach ((array) $_POST['external_ids'] as $external_id_type => $external_id_value)
				{
					$external_id_value = text::trim($external_id_value);

					if ($external_id_value == "")
						continue;

					$external_id = External_id_Model::insert(
						$external_id_type,
						$external_id_value
					);

					$account_assignment->add($external_id);

					$account_assignment->save_throwable();
				}
				
				$account_assignment->transaction_commit();
				status::success('Account assignment has been successfully added');
				
				$this->redirect('show', $account_assignment->id);
			}
			catch (Exception $e)
			{
				$account_assignment->transaction_rollback();
				status::error('Error - Cannot add account assignment');
				
				$this->redirect('show_all');
			}
		}
		else
		{
			$title = __('Add new account assignment');

			$breadcrumbs = breadcrumbs::add()
				->link('account_assignments/show_all', 'Account assignments',
					$this->acl_check_view('Account_assignments_Controller', 'account_assignment')
				)
				->text($title);

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}
	
	/**
	 * Edits given account assignment
	 * 
	 * @author Michal Kliment
	 * @param type $account_assignment_id
	 */
	public function edit($account_assignment_id = NULL)
	{
		// bad parameter
		if (!$account_assignment_id)
			Controller::warning (PARAMETER);
		
		$account_assignment = new Account_assignment_Model($account_assignment_id);
		
		// record doesn't exist
		if (!$account_assignment->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_new('Account_assignments_Controller', 'account_assignment'))		
			Controller::error (ACCESS);
		
		$account_model = new Account_Model();
		
		$accounts = array
		(
			NULL => '----- '.__('Select account').' -----'
		) + $account_model->select_list_association_accounts();
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$form->input('name')
			->rules('required')
			->value($account_assignment->name);
		
		$form->group('Base');
		
		$form->dropdown('base_origin_id')
			->options($accounts)
			->selected($account_assignment->base_origin_id)
			->rules('required')
			->label('Origin account')
			->add_button('accounts');
		
		$form->dropdown('base_destination_id')
			->options($accounts)
			->selected($account_assignment->base_destination_id)
			->rules('required')
			->label('Destination account')
			->add_button('accounts');
		
		$form->group(
			Vat_rate_Model::get_vat_rate_type(Vat_rate_Model::STANDARD_RATE)
		);
		
		$form->dropdown('standard_vat_rate_origin_id')
			->options($accounts)
			->selected($account_assignment->standard_vat_rate_origin_id)
			->label('Origin account')
			->callback(array($this, 'valid_vat_rate'))
			->add_button('accounts');
		
		$form->dropdown('standard_vat_rate_destination_id')
			->options($accounts)
			->selected($account_assignment->standard_vat_rate_destination_id)
			->label('Destination account')
			->callback(array($this, 'valid_vat_rate'))
			->add_button('accounts');
		
		$form->group(
			Vat_rate_Model::get_vat_rate_type(Vat_rate_Model::FIRST_REDUCED_RATE)
		);
		
		$form->dropdown('first_reduced_vat_rate_origin_id')
			->options($accounts)
			->selected($account_assignment->first_reduced_vat_rate_origin_id)
			->label('Origin account')
			->callback(array($this, 'valid_vat_rate'))
			->add_button('accounts');
		
		$form->dropdown('first_reduced_vat_rate_destination_id')
			->options($accounts)
			->selected($account_assignment->first_reduced_vat_rate_destination_id)
			->label('Destination account')
			->callback(array($this, 'valid_vat_rate'))
			->add_button('accounts');
		
		$form->group(
			Vat_rate_Model::get_vat_rate_type(Vat_rate_Model::SECOND_REDUCED_RATE)
		);
		
		$form->dropdown('second_reduced_vat_rate_origin_id')
			->options($accounts)
			->selected($account_assignment->second_reduced_vat_rate_origin_id)
			->label('Origin account')
			->callback(array($this, 'valid_vat_rate'))
			->add_button('accounts');
		
		$form->dropdown('second_reduced_vat_rate_destination_id')
			->options($accounts)
			->selected($account_assignment->second_reduced_vat_rate_destination_id)
			->label('Destination account')
			->callback(array($this, 'valid_vat_rate'))
			->add_button('accounts');
		
		$form->group('External IDs');
		
		$external_ids = array();
		foreach ($account_assignment->external_ids as $external_id)
		{
			$external_ids[$external_id->type] = $external_id->value;
		}
		
		foreach (External_id_Model::get_types(External_id_Model::GROUP_FINANCE) as $external_id_type => $external_id_type_label)
		{
			$value = (array_key_exists($external_id_type, $external_ids)) ? $external_ids[$external_id_type] : '';
			
			$form->input('external_ids['.$external_id_type.']')
				->label($external_id_type_label)
				->value($value);
		}
		
		$form->submit('Update');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$account_assignment->transaction_start();
				
				$account_assignment->name = $form_data['name'];
				$account_assignment->base_origin_id = $form_data['base_origin_id'];
				$account_assignment->base_destination_id = $form_data['base_destination_id'];
				$account_assignment->standard_vat_rate_origin_id = $form_data['standard_vat_rate_origin_id'];
				$account_assignment->standard_vat_rate_destination_id = $form_data['standard_vat_rate_destination_id'];
				$account_assignment->first_reduced_vat_rate_origin_id = $form_data['first_reduced_vat_rate_origin_id'];
				$account_assignment->first_reduced_vat_rate_destination_id = $form_data['first_reduced_vat_rate_destination_id'];
				$account_assignment->second_reduced_vat_rate_origin_id = $form_data['second_reduced_vat_rate_origin_id'];
				$account_assignment->second_reduced_vat_rate_destination_id = $form_data['second_reduced_vat_rate_destination_id'];
				
				$account_assignment->save_throwable();
				
				// first delete old external IDs
				foreach ($account_assignment->external_ids as $external_id)
				{
					$account_assignment->remove($external_id);
					
					$external_id->delete_throwable();
				}
				
				$account_assignment->save_throwable();
				
				foreach ((array) $_POST['external_ids'] as $external_id_type => $external_id_value)
				{
					$external_id_value = text::trim($external_id_value);

					if ($external_id_value == "")
						continue;

					$external_id = External_id_Model::insert(
						$external_id_type,
						$external_id_value
					);

					$account_assignment->add($external_id);

					$account_assignment->save_throwable();
				}
				
				$account_assignment->transaction_commit();
				status::success('Account assignment has been successfully updated');
			}
			catch (Exception $e)
			{
				$account_assignment->transaction_rollback();
				status::error('Error - Cannot update account assignment');
			}
			
			$this->redirect('show', $account_assignment->id);
		}
		else
		{
			$title = __('Edit account assignment');

			$breadcrumbs = breadcrumbs::add()
				->link('account_assignments/show_all', 'Account assignments',
					$this->acl_check_view('Account_assignments_Controller', 'account_assignment')
				)
				->disable_translation()
				->link('account_assignments/show/'.$account_assignment->id,
					'ID '.$account_assignment->id.' - '.$account_assignment->name,
					$this->acl_check_view('Account_assignments_Controller', 'account_assignment')
				)
				->enable_translation()
				->text($title);

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}
	
	/**
	 * Delete given account assignment
	 * 
	 * @author Michal Kliment
	 * @param type $account_assignment_id
	 */
	public function delete($account_assignment_id = NULL)
	{
		// bad parameter
		if (!$account_assignment_id)
			Controller::warning (PARAMETER);
		
		$account_assignment = new Account_assignment_Model($account_assignment_id);
		
		// record doesn't exist
		if (!$account_assignment->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_delete('Account_assignments_Controller', 'account_assignment'))		
			Controller::error (ACCESS);
		
		try
		{
			$account_assignment->transaction_start();
			
			foreach ($account_assignment->external_ids as $external_id)
			{
				$account_assignment->remove($external_id);
				
				$external_id->delete_throwable();
			}
			
			$account_assignment->save_throwable();
			
			$account_assignment->delete_throwable();
			
			$account_assignment->transaction_commit();
			status::success('Account assignment has been successfully deleted');
		}
		catch (Exception $e)
		{
			$account_assignment->transaction_rollback();
			status::error('Error - Cannot delete account assignment');
		}
		
		$this->redirect('show_all');
	}
	
	/**
	 * Callback function to validate VAT rate for account assignment
	 * 
	 * @author Michal Kliment
	 * @param type $input
	 */
	public function valid_vat_rate ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$value = (int) $input->value;
		
		if (!$value)
		{
			$other_inputs = array
			(
				'standard_vat_rate_origin_id',
				'standard_vat_rate_destination_id',
				'first_reduced_vat_rate_origin_id',
				'first_reduced_vat_rate_destination_id',
				'second_reduced_vat_rate_origin_id',
				'second_reduced_vat_rate_destination_id'
			);
			
			foreach ($other_inputs as $other_input)
			{
				if ((int) $this->input->post($other_input))
				{	
					$input->add_error('required', __('This field is required.'));
				}
			}
		}
	}
}