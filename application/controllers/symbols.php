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
 * Controller performs symbols actions such as viewing, editing, etc
 * 
 * @package Controller
 */
class Symbols_Controller extends Controller
{
	/**
	 * Use for validation
	 * 
	 * @var integer 
	 */
	protected $_type = NULL;
	
	/**
	 * Use for validation
	 * 
	 * @var integer 
	 */
	protected $_symbol_id = NULL;
	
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
	 * Shows all symbols belong to member
	 * 
	 * @author Michal Kliment
	 * @param type $member_id
	 */
	public function show_by_member($member_id = NULL)
	{
		// bad parameter
		if (!$member_id)
			Controller::warning (PARAMETER);
		
		$member = new Member_Model($member_id);
		
		// member doesn't exist
		if (!$member->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_view('Symbols_Controller', 'symbol', $member->id))
			Controller::error (ACCESS);
		
		// symbols are not enabled
		if (!Settings::get('variable_symbols_enabled') &&
			!Settings::get('specific_symbols_enabled'))
		{
			Controller::error (RECORD);
		}
		
		$symbol_model = new Symbol_Model();
		
		if (Settings::get('variable_symbols_enabled'))
		{
			/*
			 * Variable symbols
			 */

			$variable_symbols = $symbol_model->get_symbols_by_member(
				$member->id,
				Symbol_Model::TYPE_VARIABLE
			);

			$variable_symbols_grid = new Grid('', '', array
			(
				'use_paginator' => FALSE,
				'use_selector' => FALSE,
				'total_items' => count($variable_symbols)
			));

			if ($this->acl_check_new('Symbols_Controller', 'symbol', $member->id))
			{
				$variable_symbols_grid->add_new_button(
					'symbols/add/'.$member_id.'/'.Symbol_Model::TYPE_VARIABLE,
					'Add variable symbol'
				);
			}

			$variable_symbols_grid->field('id')
				->label('ID');

			$variable_symbols_grid->field('symbol');

			$actions = $variable_symbols_grid->grouped_action_field();

			if ($this->acl_check_edit('Symbols_Controller', 'symbol', $member->id))
			{
				$actions->add_action()
					->icon_action('edit')
					->url('symbols/edit');
			}

			if ($this->acl_check_delete('Symbols_Controller', 'symbol', $member->id))
			{
				$actions->add_action()
					->icon_action('delete')
					->url('symbols/delete')
					->class('delete_link');
			}

			$variable_symbols_grid->datasource($variable_symbols);
		}
		
		if (Settings::get('specific_symbols_enabled'))
		{
			/*
			 * Specific symbols
			 */

			$specific_symbols = $symbol_model->get_symbols_by_member(
				$member->id,
				Symbol_Model::TYPE_SPECIFIC
			);

			$specific_symbols_grid = new Grid('', '', array
			(
				'use_paginator' => FALSE,
				'use_selector' => FALSE,
				'total_items' => count($specific_symbols)
			));

			if ($this->acl_check_new('Symbols_Controller', 'symbol', $member->id))
			{
				$specific_symbols_grid->add_new_button(
					'symbols/add/'.$member_id.'/'.Symbol_Model::TYPE_SPECIFIC,
					'Add specific symbol'
				);
			}

			$specific_symbols_grid->field('id')
				->label('ID');

			$specific_symbols_grid->field('symbol');

			$actions = $specific_symbols_grid->grouped_action_field();

			if ($this->acl_check_edit('Symbols_Controller', 'symbol', $member->id))
			{
				$actions->add_action()
					->icon_action('edit')
					->url('symbols/edit');
			}

			if ($this->acl_check_delete('Symbols_Controller', 'symbol', $member->id))
			{
				$actions->add_action()
					->icon_action('delete')
					->url('symbols/delete')
					->class('delete_link');
			}

			$specific_symbols_grid->datasource($specific_symbols);
		}
		
		$title = __('Administration of symbols');
		
		$breadcrumbs = breadcrumbs::add()
			->link(
				'members/show_all',
				'Members',
				$this->acl_check_view('Members_Controller', 'members')
			)
			->link(
				'members/show/'.$member->id,
				$member,
				$this->acl_check_view(
					'Members_Controller',
					'members',
					$member->id
				)
			)
			->text('Symbols');
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('symbols/show_by_member');
		$view->content->headline = $title;
		$view->content->variable_symbols_grid = isset($variable_symbols_grid) ? $variable_symbols_grid : NULL;
		$view->content->specific_symbols_grid = isset($specific_symbols_grid) ? $specific_symbols_grid : NULL;
		$view->render(TRUE);
	}
	
	/**
	 * Adds new symbol
	 * 
	 * @author Michal Kliment
	 * @param type $member_id
	 * @param type $type
	 */
	public function add ($member_id = NULL, $type = NULL)
	{
		// bad parameter
		if (!$member_id || !$type)
			Controller::warning (PARAMETER);
		
		$member = new Member_Model($member_id);
		
		// member doesn't exist
		if (!$member->id)
			Controller::error (RECORD);
		
		switch ($type)
		{
			case Symbol_Model::TYPE_VARIABLE:
				
				// variable symbols are not enabled
				if (!Settings::get('variable_symbols_enabled'))
					Controller::error (RECORD);
				
				$generator_id = Settings::get('variable_symbols_generator_id');
				
				break;
			
			case Symbol_Model::TYPE_SPECIFIC:
				
				// specific symbols are not enabled
				if (!Settings::get('specific_symbols_enabled'))
					Controller::error (RECORD);
				
				$generator_id = Settings::get('specific_symbols_generator_id');
				
				break;
			
			default:
				
				// unknown type of symbol
				Controller::error (RECORD);
				
				break;
		}
		
		// access control
		if (!$this->acl_check_new('Symbols_Controller', 'symbol', $member->id))
			Controller::error (ACCESS);
		
		// for validation
		$this->_type = $type;
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$form->input('symbol')
			->rules('valid_numeric|length[1,10]')
			->class('join1')
			->callback(array($this, 'valid_symbol'));
		
		if ($generator_id)
		{
			$form->checkbox('symbol_generate')
					->label('Generate automatically')
					->checked(TRUE)
					->class('join2')
					->style('width:auto;margin-left:5px');
		}
		else
		{
			$form->symbol->rules('required|length[1,10]');
		}
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$symbol_model = new Symbol_Model();
			
			try
			{
				$symbol_model->transaction_start();
				
				if ($generator_id && $form_data['symbol_generate'])
				{
					$symbol = Variable_Key_Generator::factory($generator_id)
						->generate($member->id);
				}
				else
				{
					$symbol = $form_data['symbol'];
				}

				if (empty($symbol))
				{
					throw new Exception(__('Empty symbol.'));
				}

				$symbol_model->type = $type;
				$symbol_model->member_id = $member->id;
				$symbol_model->symbol = $symbol;
				$symbol_model->save_throwable();
				
				$symbol_model->transaction_commit();
				status::success('Symbol has been successfully added.');
				
				$this->redirect('symbols/show_by_member/'.$member_id, $symbol_model->id);
			}
			catch (Exception $e)
			{
				$symbol_model->transaction_rollback();
				status::error('Error - Cannot add symbol.');
				
				$this->redirect('symbols/show_by_member/'.$member_id);
			}
		}
		else
		{
			switch ($type)
			{
				case Symbol_Model::TYPE_VARIABLE:
					$title = __('Add variable symbol');
					break;

				case Symbol_Model::TYPE_SPECIFIC:
					$title = __('Add specific symbol');
					break;
			}

			$breadcrumbs = breadcrumbs::add()
				->link(
					'members/show_all',
					'Members',
					$this->acl_check_view('Members_Controller', 'members')
				)
				->link(
					'members/show/'.$member->id,
					$member,
					$this->acl_check_view(
						'Members_Controller',
						'members',
						$member->id
					)
				)
				->link(
					'symbols/show_by_member/'.$member_id,
					'Symbols',
					$this->acl_check_view(
						'Symbols_Controller',
						'symbol',
						$member->id
					)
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
	 * Edits given symbol
	 * 
	 * @author Michal Kliment
	 * @param integer $symbol_id
	 */
	public function edit ($symbol_id = NULL)
	{
		// bad parameter
		if (!$symbol_id)
			Controller::warning (PARAMETER);
		
		$symbol = new Symbol_Model($symbol_id);
		
		// symbol doesn't exist
		if (!$symbol->id)
			Controller::error (RECORD);
		
		switch ($symbol->type)
		{
			case Symbol_Model::TYPE_VARIABLE:
				
				// variable symbols are not enabled
				if (!Settings::get('variable_symbols_enabled'))
					Controller::error (RECORD);
				
				break;
			
			case Symbol_Model::TYPE_SPECIFIC:
				
				// specific symbols are not enabled
				if (!Settings::get('specific_symbols_enabled'))
					Controller::error (RECORD);
				
				break;
		}
		
		// access control
		if (!$this->acl_check_new('Symbols_Controller', 'symbol', $symbol->member_id))
			Controller::error (ACCESS);
		
		// used symbol cannot be updated
		if ($symbol->is_used())
			Controller::error (RECORD);
		
		// for validation
		$this->_type = $symbol->type;
		
		// for validation
		$this->_symbol_id = $symbol->id;
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$form->input('symbol')
			->value($symbol->symbol)
			->rules('required|valid_numeric|length[1,10]')
			->callback(array($this, 'valid_symbol'));
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$symbol->transaction_start();
				
				$symbol->symbol = $form_data['symbol'];
				
				$symbol->save_throwable();
				
				$symbol->transaction_commit();
				status::success('Symbol has been successfully updated.');
			}
			catch (Exception $e)
			{
				$symbol->transaction_rollback();
				status::error('Error - Cannot update symbol.');
			}
			
			$this->redirect('symbols/show_by_member/'.$symbol->member_id, $symbol->id);
		}
		else
		{
			switch ($symbol->type)
			{
				case Symbol_Model::TYPE_VARIABLE:
					$title = __('Edit variable symbol');
					break;

				case Symbol_Model::TYPE_SPECIFIC:
					$title = __('Edit specific symbol');
					break;
			}

			$breadcrumbs = breadcrumbs::add()
				->link(
					'members/show_all',
					'Members',
					$this->acl_check_view('Members_Controller', 'members')
				)
				->link(
					'members/show/'.$symbol->member->id,
					$symbol->member,
					$this->acl_check_view(
						'Members_Controller',
						'members',
						$symbol->member->id
					)
				)
				->link(
					'symbols/show_by_member/'.$symbol->member_id,
					'Symbols',
					$this->acl_check_view(
						'Symbols_Controller',
						'symbol',
						$symbol->member_id
					)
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
	 * Deletes given symbol
	 * 
	 * @author Michal Kliment
	 * @param integer $symbol_id
	 */
	public function delete($symbol_id = NULL)
	{
		// bad parameter
		if (!$symbol_id)
			Controller::warning (PARAMETER);
		
		$symbol = new Symbol_Model($symbol_id);
		
		// symbol doesn't exist
		if (!$symbol->id)
			Controller::error (RECORD);
		
		switch ($symbol->type)
		{
			case Symbol_Model::TYPE_VARIABLE:
				
				// variable symbols are not enabled
				if (!Settings::get('variable_symbols_enabled'))
					Controller::error (RECORD);
				
				break;
			
			case Symbol_Model::TYPE_SPECIFIC:
				
				// specific symbols are not enabled
				if (!Settings::get('specific_symbols_enabled'))
					Controller::error (RECORD);
				
				break;
		}
		
		// access control
		if (!$this->acl_check_delete('Symbols_Controller', 'symbol', $symbol->member_id))
			Controller::error (ACCESS);
		
		// used symbol canno be deleted
		if ($symbol->is_used())
			Controller::error (RECORD);
		
		$member_id = $symbol->member_id;
		
		try
		{
			$symbol->transaction_start();
			
			$symbol->delete_throwable();
			
			$symbol->transaction_commit();
			status::success('Symbol has been successfully deleted.');
		}
		catch (Exception $e)
		{
			$symbol->transaction_rollback();
			status::error('Error - Cannot delete symbol.');
		}
		
		$this->redirect('symbols/show_by_member/'.$member_id);
	}
	
	/**
	 * Check validity of symbol
	 *
	 * @param object $input 
	 */
	public function valid_symbol($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$symbol_id = ORM::factory('symbol')
			->get_symbol_id(trim($input->value), $this->_type);
		
		if ($symbol_id && $symbol_id != $this->_symbol_id)
		{
			$input->add_error('required', __(
				'Symbol already exists in database.'
			));
		}
	}
}