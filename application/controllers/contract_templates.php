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
 * Manages all contract templates in system
 * 
 * @author David Raška
 * @package	Controller
 */
class Contract_templates_Controller extends Controller
{
	/**
	 * Index method, only redirects to method show_all
	 * 
	 * @author David Raška
	 */
	public function index()
	{
		$this->redirect('show_all');
	}
	
	/**
	 * Displays list of all contracts
	 * 
	 * @author Michal Kliment
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $page_word
	 * @param integer $page
	 */
	public function show_all(
			$limit_results = 50, $order_by = 'id', $order_by_direction = 'ASC',
			$page_word = null, $page = 1)
	{
		// access control
		if (!$this->acl_check_view('Contract_templates_Controller', 'contract_template'))
			Controller::error(ACCESS);
		
		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');
		
		// parameters control
		$allowed_order_type = array
		(
			'id',
			'name',
		);

		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';
		
		if (strtolower($order_by_direction) != 'asc')
			$order_by_direction = 'desc';

		$ctm = new Contract_template_Model();
		
		$total_templates = $ctm->count_all();

		if (($sql_offset = ($page - 1) * $limit_results) > $total_templates)
			$sql_offset = 0;
		
		$contract_templates = $ctm->get_all_contract_templates(
			$sql_offset, $limit_results, $order_by, 
			$order_by_direction
		);

		// path to form
		$path = Config::get('lang') . '/contract_templates/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'
				. $page_word. '/' . $page;
		
		$grid = new Grid(NULL, '', array
		(
				'use_paginator'				=> true,
				'use_selector'				=> true,
				'current'					=> $limit_results,
				'selector_increace'			=> 50,
				'selector_min'				=> 50,
				'selector_max_multiplier'	=> 10,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> $total_templates,
				'items_per_page'			=> $limit_results,
				'style'						=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results
		));

		if ($this->acl_check_new('Contract_templates_Controller', 'contract_template'))
		{
			$grid->add_new_button(
				'contract_templates/add/',
				__('Add new contract template')
			);
		}
		
		$grid->order_field('id')
			->label('ID');

		$grid->order_field('name');

		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Contract_templates_Controller', 'contract_template'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('contract_templates/show');
		}
		
		// access control
		if ($this->acl_check_edit('Contract_templates_Controller', 'contract_template'))
		{
			$actions->add_conditional_action()
						->icon_action('edit')
						->url('contract_templates/edit');
		}

		// access control
		if ($this->acl_check_delete('Contract_templates_Controller', 'contract_template'))
		{
			$actions->add_conditional_action()
						->icon_action('delete')
						->url('contract_templates/delete')
						->class('delete_link');
		}
		
		$grid->datasource($contract_templates);

		$title = __('List of all contract templates');
		
		$view = new View('main');
		$view->breadcrumbs = __('Contract templates');
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Shows detail of contract template
	 * 
	 * @author David Raška
	 * @param integer $template_id
	 */
	public function show($template_id = NULL)
	{
		// bad parameter
		if (!$template_id)
			Controller::warning (PARAMETER);
		
		$template = new Contract_template_Model($template_id);
		
		// record doesn't exist
		if (!$template->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_view('Contract_templates_Controller', 'contract_template'))
			Controller::error(ACCESS);

		$title = __('Contract template');
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('contract_templates/show_all', 'Contract templates',
					$this->acl_check_view('Contract_templates_Controller', 'contract_template'))
			->disable_translation()
			->text($title . ' - ' .$template->name);
		
		$links = array();
		
		// access control
		if ($this->acl_check_edit('Contract_templates_Controller', 'contract_template'))
		{	
			$links[] = html::anchor(
				'contract_templates/edit/'. $template->id,
				__('Edit')
			);
		}

		// access control
		if ($this->acl_check_delete('Contract_templates_Controller', 'contract_template'))
		{
			$links[] = html::anchor(
				'contract_templates/delete/'.$template->id,
				__('Delete'),
				array
				(
					'class' => 'delete_link'
				)
			);
		}

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $title;
		$view->content = new View('contract_templates/show');
		$view->content->headline = $title;
		$view->content->links = $links;
		$view->content->template = $contr =
			text::str_replace('{logo}', url_lang::base()."export/logo",
				text::str_replace('{stamp}', url_lang::base()."export/stamp", $template->template));
		$view->render(TRUE);
	}
	
	/**
	 * Adds new contract templates
	 * 
	 * @author David Raška
	 */
	public function add()
	{
		// access control
		if (!$this->acl_check_new('Contract_templates_Controller', 'contract_template'))
			Controller::error(ACCESS);

		TextEditor::$instance_counter++;

		$form = new Forge();

		$form->input('name')
			->rules('required');

		$form->html_textarea('contract_template')
			->help('contract_template')
			->rules('required');

		$form->submit('Submit');

		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array(FALSE);
			
			$template = new Contract_template_Model();

			try
			{
				$template->transaction_start();

				$template->name = $form_data['name'];
				$template->template = $form_data['contract_template'];

				$template->save_throwable();

				$template->transaction_commit();

				status::success('Contract template has been successfully added.');
				$this->redirect('show', $template->id);
			}
			catch (Exception $e)
			{
				$template->transaction_rollback();
				status::error('Error - cannot add contract template.');
				$this->redirect('show_all');
			}
		}

		$title = __('Add new contract template');

		$breadcrumbs = breadcrumbs::add()
			->link('contract_templates/show_all', 'Contract templates',
				$this->acl_check_view('Contract_templates_Controller', 'contract_template'))
			->disable_translation()
			->text($title);

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('form');
		$view->content->headline = $title;
		$view->content->form = $form;
		$view->render(TRUE);
	}
	
	/**
	 * Edits given contract template
	 * 
	 * @author David Raška
	 * @param type $contract_template_id
	 */
	public function edit($contract_template_id = NULL)
	{
		// bad parameter
		if (!$contract_template_id)
			Controller::warning (PARAMETER);

		$template = new Contract_template_Model($contract_template_id);

		// record doesn't exist
		if (!$template->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_edit('Contract_templates_Controller', 'contract_template'))
			Controller::error(ACCESS);

		TextEditor::$instance_counter++;

		$form = new Forge();

		$form->input('name')
			->rules('required')
			->value($template->name);

		$form->html_textarea('contract_template')
			->help('contract_template')
			->rules('required')
			->value($template->template);

		$form->submit('Submit');

		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array(FALSE);

			try
			{
				$template->transaction_start();

				$template->name = $form_data['name'];
				$template->template = $form_data['contract_template'];

				$template->save_throwable();

				$template->transaction_commit();

				status::success('Contract template has been successfully updated.');
				$this->redirect('show', $template->id);
			}
			catch (Exception $e)
			{
				$template->transaction_rollback();
				status::error('Error - cannot update contract template.');
				$this->redirect('show_all');
			}
		}

		$title = __('Edit contract template');

		$breadcrumbs = breadcrumbs::add()
			->link('contract_templates/show_all', 'Contract templates',
				$this->acl_check_view('Contract_templates_Controller', 'contract_template'))
			->disable_translation()
			->link('contract_templates/show/'.$template->id, __('Contract template').' - '.$template->name)
			->text($title);

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('form');
		$view->content->headline = $title;
		$view->content->form = $form;
		$view->render(TRUE);
	}
	
	/**
	 * Deletes given contract template
	 * 
	 * @author David Raška
	 * @param integer $contract_template_id
	 */
	public function delete($contract_template_id = NULL)
	{
		// bad parameter
		if (!$contract_template_id)
			Controller::warning (PARAMETER);
		
		$template = new Contract_template_Model($contract_template_id);
		
		// record doesn't exist
		if (!$template->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_delete('Contract_templates_Controller', 'contract_template'))
			Controller::error(ACCESS);
		
		try
		{
			$template->transaction_start();
			
			$template->delete_throwable();
			
			$template->transaction_commit();
			status::success('Contract template has been successfully deleted.');
		}
		catch (Exception $e)
		{
			$template->transaction_rollback();
			status::error('Error - Cannot delete contract template.');
		}

		$this->redirect('contract_templates/show_all');
	}
}

