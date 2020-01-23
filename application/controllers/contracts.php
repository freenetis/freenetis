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
 * Manages all contracts in system
 * 
 * @author Michal Kliment
 * @package	Controller
 */
class Contracts_Controller extends Controller
{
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
			$limit_results = 200, $order_by = 'id', $order_by_direction = 'DESC',
			$page_word = null, $page = 1)
	{
		// access control
		if (!$this->acl_check_view('Contracts_Controller', 'contract'))
			Controller::error(ACCESS);
		
		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');
		
		// parameters control
		$allowed_order_type = array
		(
			'id',
			'member_id',
			'number',
			'start_date',
			'end_date',
			'duration'
		);
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';
		
		if (strtolower($order_by_direction) != 'asc')
			$order_by_direction = 'desc';
		
		$contract_model = new Contract_Model();
		
		$filter_form = self::create_filter_form();
		
		$total_contracts = $contract_model->count_all_contracts(
			$filter_form->as_sql()
		);
		
		if (($sql_offset = ($page - 1) * $limit_results) > $total_contracts)
			$sql_offset = 0;
		
		$contracts = $contract_model->get_all_contracts(
			$sql_offset, $limit_results, $order_by, 
			$order_by_direction, $filter_form->as_sql()
		);
		
		// path to form
		$path = Config::get('lang') . '/contracts/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'
				. $page_word. '/' . $page;
		
		$grid = new Grid(NULL, '', array
		(
				'use_paginator'				=> true,
				'use_selector'				=> true,
				'current'					=> $limit_results,
				'selector_increace'			=> 200,
				'selector_min'				=> 200,
				'selector_max_multiplier'	=> 10,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> $total_contracts,
				'items_per_page'			=> $limit_results,
				'style'						=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
				'filter'					=> $filter_form
		));
		
		// access control
		if ($this->acl_check_new('Contracts_Controller', 'contract'))
		{	
			$grid->add_new_button(
				'contracts/add/' . Contract_Model::TYPE_CONTRACT,
				__('Add new contract')
			);
			
			$grid->add_new_button(
				'contracts/add/' . Contract_Model::TYPE_AMENDMENT,
				__('Add new amendment')
			);
		}
		
		$grid->order_field('id')
			->label('ID');
		
		$grid->order_callback_field('member_id')
			->label('Member')
			->callback('member_field');
		
		$grid->order_field('number');
		
		$grid->order_field('start_date');
		
		$grid->order_field('end_date');
		
		$grid->order_field('duration');
		
		$grid->order_callback_field('auto_switch_to_indefinite')
			->label('Automatically switch to indefinite period')
			->help(help::hint('auto_switch_to_indefinite'))
			->callback('boolean')
			->class('center');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Contracts_Controller', 'contract'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('contracts/show');

			$actions->add_action('id')
				->icon_action('import')
				->label('export')
				->url('contracts/export');
		}
		
		// access control
		if ($this->acl_check_edit('Contracts_Controller', 'contract'))
		{
			$actions->add_conditional_action()
						->icon_action('edit')
						->url('contracts/edit');
		}

		// access control
		if ($this->acl_check_delete('Contracts_Controller', 'contract'))
		{
			$actions->add_conditional_action()
						->icon_action('delete')
						->url('contracts/delete')
						->class('delete_link');
		}
		
		$grid->datasource($contracts);
		
		$title = __('List of all contracts');
		
		$view = new View('main');
		$view->breadcrumbs = __('Contracts');
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Shows all contracts of given member
	 * 
	 * @author Michal Kliment
	 * @param integer $member_id
	 */
	public function show_by_member($member_id = NULL)
	{
		// bad parameter
		if (!$member_id)
			Controller::warning(PARAMETER);
		
		$member = new Member_Model($member_id);
		
		// record doesn't exist
		if (!$member->id || $member->id == Member_Model::ASSOCIATION)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_view('Contracts_Controller', 'contract', $member->id))
			Controller::error(ACCESS);
		
		$contract_model = new Contract_Model();
		
		$contracts = $contract_model->get_all_contracts_by_member(
			$member->id,
			Contract_Model::TYPE_CONTRACT
		);
		
		$grid = new Grid(NULL, '', array
		(
				'use_paginator'				=> false,
				'use_selector'				=> false
		));
		
		// access control
		if ($this->acl_check_new('Contracts_Controller', 'contract', $member->id))
		{	
			$grid->add_new_button(
				'contracts/add/' . Contract_Model::TYPE_CONTRACT . '/' . $member->id,
				__('Add new contract'),
				array
				(
					'class' => 'popup_link'
				)
			);
			
			$grid->add_new_button(
				'contracts/add/' . Contract_Model::TYPE_AMENDMENT . '/' . $member->id,
				__('Add new amendment'),
				array
				(
					'class' => 'popup_link'
				)
			);
		}
		
		$grid->field('id')
			->label('ID');
		
		$grid->field('number');
		
		$grid->field('start_date');
		
		$grid->field('end_date');
		
		$grid->field('duration')
			->class('center');
		
		$grid->callback_field('auto_switch_to_indefinite')
			->label('Automatically switch to indefinite period')
			->help(help::hint('auto_switch_to_indefinite'))
			->callback('boolean')
			->class('center');
		
		$grid->callback_field('amendments')
			->callback('amendments_field')
			->class('center');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Contracts_Controller', 'contract', $member->id))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('contracts/show');

			$actions->add_conditional_action()
				->icon_action('import')
				->label('Export')
				->url('contracts/export');
		}
		
		// access control
		if ($this->acl_check_edit('Contracts_Controller', 'contract', $member->id))
		{
			$actions->add_conditional_action()
						->icon_action('edit')
						->url('contracts/edit');
		}

		// access control
		if ($this->acl_check_delete('Contracts_Controller', 'contract', $member->id))
		{
			$actions->add_conditional_action()
						->icon_action('delete')
						->url('contracts/delete')
						->class('delete_link');
		}
		
		$grid->datasource($contracts);
		
		$title = __('List of all contracts of member'). ' ' .$member->name;
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->disable_translation()
				->link('members/show/'.$member->id,
						$member,
						$this->acl_check_view(
								'Members_Controller', 'members', $member->id
						)
				)
				->enable_translation()
				->text('Contracts');
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Shows detail of contract
	 * 
	 * @author Michal Kliment
	 * @param integer $contract_id
	 */
	public function show($contract_id = NULL)
	{
		// bad parameter
		if (!$contract_id)
			Controller::warning (PARAMETER);
		
		$contract = new Contract_Model($contract_id);
		
		// record doesn't exist
		if (!$contract->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_view('Contracts_Controller', 'contract'))
			Controller::error(ACCESS);

		if ($contract->type == Contract_Model::TYPE_CONTRACT)
		{
			$title = __('Detail of contract');
		}
		else
		{
			$title = __('Detail of amendment');
		}
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('members/show_all', 'Members',
					$this->acl_check_view('Members_Controller', 'members'))
			->disable_translation()
			->link('members/show/'.$contract->member->id,
					$contract->member,
					$this->acl_check_view(
							'Members_Controller', 'members', $contract->member->id
					)
			)
			->enable_translation()
			->link('contracts/show_by_member/'.$contract->member_id, 'Contracts',
				$this->acl_check_view('Contracts_Controller', 'contract', $contract->member->id))
			->disable_translation();

		if ($contract->type == Contract_Model::TYPE_CONTRACT)
		{
			$breadcrumbs->text($contract);
		}
		else
		{
			$parent_contract = new Contract_Model($contract->contract_id);
			$breadcrumbs->enable_translation()
				->link('contracts/show/'.$contract->contract_id, $parent_contract,
					$this->acl_check_view('Contracts_Controller', 'contract', $contract->member->id))
				->enable_translation()
				->text('Amendments')
				->disable_translation()
				->text($contract);
		}
		
		$links = array();
		
		// access control
		if ($this->acl_check_edit('Contracts_Controller', 'contract'))
		{	
			$links[] = html::anchor(
				'contracts/edit/'. $contract->id,
				__('Edit'),
				array
				(
					'class' => 'popup_link'
				)
			);
		}

		// access control
		if ($this->acl_check_delete('Contracts_Controller', 'contract'))
		{
			$links[] = html::anchor(
				'contracts/delete/'.$contract->id,
				__('Delete'),
				array
				(
					'class' => 'delete_link'
				)
			);
		}

		$links[] = html::anchor(
			'contracts/export/'.$contract->id,
			__('Export')
		);
		
		if ($contract->type == Contract_Model::TYPE_CONTRACT)
		{
			$amendments = $contract->contracts;

			$amendments_grid = new Grid(NULL, '', array
			(
				'use_paginator' => FALSE,
				'use_selector' => FALSE
			));

			$amendments_grid->add_new_button(
				'contracts/add/' . Contract_Model::TYPE_AMENDMENT . '/' . $contract->member_id . '/' . $contract->id,
				'Add new amendment',
				array
				(
					'class' => 'popup_link'
				)
			);

			$amendments_grid->field('id');
			
			$amendments_grid->field('start_date');
			
			$amendments_grid->field('end_date');
			
			// actions
			$actions = $amendments_grid->grouped_action_field();

			// show
			$actions->add_action('id')
				->icon_action('show')
				->url('contracts/show')
				->class('popup_link');
			
			$actions->add_action('id')
				->icon_action('edit')
				->url('contracts/edit')
				->class('popup_link');
			
			$actions->add_action('id')
				->icon_action('delete')
				->url('contracts/delete')
				->class('delete_link');

			$amendments_grid->datasource($amendments);
		}
		
		$scans_grid = new Grid(NULL, '', array
		(
			'use_paginator' => FALSE,
			'use_selector' => FALSE
		));
		
		$scans_grid->add_new_button(
			'contracts_scans/add/' . $contract->id,
			'Add new scan',
			array
			(
				'class' => 'popup_link'
			)
		);
		
		$scans_grid->field('id')
			->label('ID');
		
		$scans_grid->field('name');
		
		$scans_grid->field('mime');
		
		$scans_grid->callback_field('size')
				->callback('callback::filesize_field');
		
		$scans_grid->callback_field('hash')
				->label('sha-1 hash')
				->callback('callback::hash_field');
		
		// actions
		$actions = $scans_grid->grouped_action_field();
		
		// show
		$actions->add_action('id')
					->icon_action('show')
					->url('files/show')
					->class('popup_link');
		
		// download
		$actions->add_action('id')
					->icon_action('import')
					->label('Download')
					->url('files/download');

		// delete
		if ($this->acl_check_delete('Files_Controller', 'files'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('contracts_scans/delete')
					->class('delete_link');
		}
		
		$scans_grid->datasource($contract->files);
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $title;
		$view->content = new View('contracts/show');
		$view->content->headline = $title;
		$view->content->links = $links;
		$view->content->contract = $contract;
		$view->content->amendments_grid = isset($amendments_grid) ? $amendments_grid : '';
		$view->content->scans_grid = $scans_grid;
		$view->render(TRUE);
	}
	
	/**
	 * Adds new contract
	 * 
	 * @author Michal Kliment
	 */
	public function add($type = NULL, $member_id = NULL, $original_contract_id = NULL)
	{
		$types = Contract_Model::get_types();
		
		if ($type)
		{
			// type doesn't exist
			if (!array_key_exists($type, $types))
				Controller::error (RECORD);

			$start_date = time();

			// member_id is set
			if ($member_id)
			{
				$member = new Member_Model($member_id);

				// record doesn't exist
				if (!$member->id || $member->id == Member_Model::ASSOCIATION)
					Controller::error(RECORD);

				if ($type == Contract_Model::TYPE_CONTRACT)
				{
					$start_date = strtotime($member->entrance_date);

					$contract_model = new Contract_Model();

					$contracts = $contract_model
						->where('member_id', $member->id)
						->where('type', Contract_Model::TYPE_CONTRACT)
						->orderby('start_date')
						->find_all();

					foreach ($contracts as $contract)
					{
						$start_date = strtotime(
							date::append_days($contract->end_date, 1)
						);
					}
				}
			}
			else
			{
				// access control
				if (!$this->acl_check_new('Contracts_Controller', 'contract'))
					Controller::error(ACCESS);

				$start_date = time();
			}

			if ($original_contract_id)
			{
				// type must be amendment
				if ($type != Contract_Model::TYPE_AMENDMENT)
					Controller::error (RECORD);

				$original_contract = new Contract_Model($original_contract_id);

				// contract doesn't exist
				if (!$original_contract->id)
					Controller::error(RECORD);

				// contract doesn't belong to given member
				if ($original_contract->member_id != $member_id)
					Controller::error (RECORD);
			}

			$form = new Forge();

			$form->group('Basic data');

			if (!$member_id)
			{
				$members = array
				(
					NULL => '----- ' . __('Select member') . ' -----'
				) + ORM::factory('member')
					->select_list_grouped();

				$form->dropdown('member_id')
					->options($members)
					->label('Member')
					->rules('required');
			}

			if ($type == Contract_Model::TYPE_AMENDMENT && !$original_contract_id)
			{
				$contracts = array
				(
					NULL => '----- ' . __('Select contract') . ' -----'
				) + ORM::factory('contract')->select_type_member_list(
					Contract_Model::TYPE_CONTRACT,
					$member_id
				);

				$form->dropdown('contract_id')
					->options($contracts)
					->rules('required')
					->label('Contract')
					->add_button(
						'contracts',
						'add',
						Contract_Model::TYPE_CONTRACT . '/' . $member_id
					);
			}

			$form->input('number');

			$form->hidden('contract_id')
				->value($original_contract_id);
			
			$form->textarea('comment')
				->rules('length[0,140]');

			$form->date('start_date')
				->label('Start date')
				->rules('required')
				->value($start_date)
				->callback(array($this, 'valid_start_date'));;

			$form->date('end_date')
				->label('End date')
				->rules('required');

			$form->input('duration')
				->value(0)
				->rules('valid_numeric')
				->class('increase_decrease_buttons');

			if ($type == Contract_Model::TYPE_CONTRACT)
			{
				$form->checkbox('auto_switch_to_indefinite')
					->label('Automatically switch to indefinite period')
					->help(help::hint('auto_switch_to_indefinite'));
			}

			$form->submit('Submit');

			// form is validate
			if ($form->validate())
			{
				$form_data = $form->as_array();

				$contract = new Contract_Model();

				try
				{
					$contract->transaction_start();

					$contract->member_id = $member_id ? $member_id : $form_data['member_id'];
					$contract->type = $type;
					$contract->comment = $form_data['comment'];

					$contract->start_date = date('Y-m-d', $form_data['start_date']);
					$contract->end_date = date('Y-m-d', $form_data['end_date']);
					$contract->duration = $form_data['duration'];

					if ($type == Contract_Model::TYPE_CONTRACT)
					{
						$contract->number = $form_data['number'];
						$contract->auto_switch_to_indefinite = $form_data['auto_switch_to_indefinite'];
					}
					else
					{	
						$contract->contract_id = $original_contract_id ? $original_contract_id : $form_data['contract_id'];
					}

					$contract->save_throwable();

					$contract->transaction_commit();

					if ($type == Contract_Model::TYPE_CONTRACT)
					{
						status::success('Contract has been successfully added.');
						$this->redirect('show', $contract->id);
					}
					else
					{
						status::success('Amendment has been successfully added.');
						$this->redirect('show', $contract->contract_id);
					}
				}
				catch (Exception $e)
				{
					$contract->transaction_rollback();
					status::error('Error - cannot add contract.');
					$this->redirect('show_all');
				}
			}
			else
			{
				if ($member_id)
				{
					// breadcrumbs
					$breadcrumbs = breadcrumbs::add()
							->link('members/show_all', 'Members',
									$this->acl_check_view('Members_Controller', 'members'))
							->disable_translation()
							->link('members/show/'.$member->id,
									$member,
									$this->acl_check_view(
											'Members_Controller', 'members', $member->id
									)
							)
							->enable_translation()
							->link('contracts/show_by_member/'.$member->id, 'Contracts',
									$this->acl_check_view('Contracts_Controller', 'contract', $member->id));
				}
				else
				{
					$breadcrumbs = breadcrumbs::add()
						->link('contracts/show_all', 'Contracts',
							$this->acl_check_view('Contracts_Controller', 'contract'));
				}

				// type is contract
				if ($type == Contract_Model::TYPE_CONTRACT)
				{
					$title = $member_id ? __('Add new contract to member') . ' ' . $member->name : __('Add new contract');

					$breadcrumbs_add_text = 'Add new contract';
				}
				// type is amendment
				elseif ($type == Contract_Model::TYPE_AMENDMENT)
				{
					if ($original_contract_id)
					{
						$breadcrumbs->link('contracts/show/'.$original_contract->id, $original_contract,
										$this->acl_check_view('Contracts_Controller', 'contract', $member->id));
					}

					$title = $member_id ? __('Add new amendment to member') . ' ' . $member->name : __('Add new amendment');

					$breadcrumbs_add_text = 'Add new amendment';
				}

				$breadcrumbs->text($breadcrumbs_add_text);

				$view = new View('main');
				$view->breadcrumbs = $breadcrumbs->html();
				$view->title = $title;
				$view->content = new View('form');
				$view->content->headline = $title;
				$view->content->form = $form;
				$view->render(TRUE);
			}
		}
		else
		{
			$types = array
			(
				NULL => '----- ' . __('Select type') . ' -----'
			) + $types;
			
			$form = new Forge();
			
			$form->group('Basic data');
			
			$form->dropdown('type')
				->options($types)
				->rules('required');
			
			$form->submit('Submit');
			
			if ($form->validate())
			{
				$form_data = $form->as_array();
				
				url::redirect("contracts/add/" . $form_data["type"] . "/" . $member_id);
			}
			else
			{
				$title = __('Add new contract');
			
				$view = new View('main');
				$view->title = $title;
				$view->content = new View('form');
				$view->content->headline = $title;
				$view->content->form = $form;
				$view->render(TRUE);
			}
		}
	}
	
	/**
	 * Edits given contract
	 * 
	 * @author Michal Kliment
	 * @param type $contract_id
	 */
	public function edit($contract_id = NULL)
	{
		// bad parameter
		if (!$contract_id)
			Controller::warning (PARAMETER);
		
		$contract = new Contract_Model($contract_id);
		
		// record doesn't exist
		if (!$contract->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_edit('Contracts_Controller', 'contract', $contract->member_id))
			Controller::error(ACCESS);
		
		$form = new Forge();
		
		$form->group('Basic data');
		
		$form->input('number')
			->value($contract->number);
		
		$form->textarea('comment')
			->value($contract->comment)
			->rules('length[0,140]');

		$form->hidden('contract_id')
			->value($contract->contract_id);

		if (!$contract->has_any_amendments())
		{
			$form->date('start_date')
				->value(strtotime($contract->start_date))
				->label('Start date')
				->rules('required')
				->callback(array($this, 'valid_start_date'));

			$form->date('end_date')
				->value(strtotime($contract->end_date))
				->label('End date')
				->rules('required');

			$form->input('duration')
				->value($contract->duration)
				->rules('valid_numeric')
				->class('increase_decrease_buttons');
		}

		$form->checkbox('auto_switch_to_indefinite')
			->checked($contract->auto_switch_to_indefinite)
			->label('Automatically switch to indefinite period')
			->help(help::hint('auto_switch_to_indefinite'));
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$contract->transaction_start();
				
				$contract->number = $form_data['number'];
				$contract->comment = $form_data['comment'];

				if (!$contract->has_any_amendments())
				{
					$contract->start_date = date('Y-m-d', $form_data['start_date']);
					$contract->end_date = date('Y-m-d', $form_data['end_date']);
					$contract->duration = $form_data['duration'];
				}
				$contract->auto_switch_to_indefinite = $form_data['auto_switch_to_indefinite'];
				
				$contract->save_throwable();
				
				$contract->transaction_commit();
				status::success('Contract has been successfully updated.');
			}
			catch (Exception $e)
			{
				$contract->transaction_rollback();
				status::error('Error - cannot update contract.');
			}
			
			$this->redirect(Path::instance()->previous());
		}
		else
		{
			if ($contract->type == Contract_Model::TYPE_CONTRACT)
			{
				$title = __('Edit contract');
			}
			else
			{
				$title = __('Edit amendment');
			}

			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
					$this->acl_check_view('Members_Controller', 'members'))
				->disable_translation()
				->link('members/show/'.$contract->member->id,
					$contract->member,
					$this->acl_check_view(
						'Members_Controller', 'members', $contract->member->id
					)
				)
				->enable_translation()
				->link('contracts/show_by_member/'.$contract->member_id, 'Contracts',
					$this->acl_check_view('Contracts_Controller', 'contract', $contract->member->id))
				->disable_translation();

			if ($contract->type == Contract_Model::TYPE_CONTRACT)
			{
				$breadcrumbs
					->link('contracts/show/'.$contract->id, $contract,
						$this->acl_check_view('Contracts_Controller', 'contract', $contract->member_id))
					->text($title);
			}
			else
			{
				$parent_contract = new Contract_Model($contract->contract_id);

				$breadcrumbs->enable_translation()
					->link('contracts/show/'.$parent_contract->id, $parent_contract,
						$this->acl_check_view('Contracts_Controller', 'contract', $parent_contract->member->id))
					->enable_translation()
					->text('Amendments')
					->disable_translation()
					->link('contracts/show/'.$contract->id, $parent_contract,
						$this->acl_check_view('Contracts_Controller', 'contract', $contract->member->id))
					->text($title);
			}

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
	 * Deletes given contract
	 * 
	 * @author Michal Kliment
	 * @param integer $contract_id
	 */
	public function delete($contract_id = NULL)
	{
		// bad parameter
		if (!$contract_id)
			Controller::warning (PARAMETER);
		
		$contract = new Contract_Model($contract_id);
		$parent_id = $contract->contract_id;
		$type = $contract->type;
		
		// record doesn't exist
		if (!$contract->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_delete('Contracts_Controller', 'contract'))
			Controller::error(ACCESS);
		
		$member_id = $contract->member_id;
		
		try
		{
			$contract->transaction_start();
			
			$contract->delete_throwable();
			
			$contract->transaction_commit();
			status::success('Contract has been successfully deleted.');
		}
		catch (Exception $e)
		{
			$contract->transaction_rollback();
			status::error('Error - Cannot delete contract.');
		}

		if ($type == Contract_Model::TYPE_CONTRACT)
		{
			$this->redirect('contracts/show_by_member/'.$member_id);
		}
		else
		{
			$this->redirect('contracts/show/'.$parent_id);
		}
	}
	
	/**
	 * Creates filter form for contracts
	 * 
	 * @author Michal Kliment
	 * @return \Filter_form
	 */
	public static function create_filter_form()
	{
		$filter_form = new Filter_form();
		
		$filter_form->add('member_name')
			->callback('json/member_name');
		
		$filter_form->add('number')
			->callback('json/contract_number');
		
		$filter_form->add('start_date')
			->type('date');
		
		$filter_form->add('end_date')
			->type('date');
		
		$filter_form->add('duration')
			->type('number');
		
		$filter_form->add('auto_switch_to_indefinite')
			->type('select')
			->values(arr::bool())
			->label('Automatically switch to indefinite period');
		
		return $filter_form;
	}

	/**
	 * Callback function to validate start date of amendment
	 *
	 * @author David Raška
	 * @param type $input
	 */
	public function valid_start_date ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		if (!isset($_POST['contract_id']) || empty($_POST['contract_id']))
		{
			return;
		}

		$contract_id = intval($_POST['contract_id']);

		$contract = new Contract_Model($contract_id);

		if (strtotime($_POST['start_date']) < strtotime($contract->start_date))
		{
			$input->add_error('required', __('Amendment start date cannot be before contract start date.'));
		}
	}

	/**
	 * Exports contract to PDF and HTML
	 *
	 * @param integer $contract_id
	 */
	public function export($contract_id = NULL)
	{
		// bad parameter
		if (!$contract_id)
			Controller::warning (PARAMETER);

		$contract = new Contract_Model($contract_id);

		// record doesn't exist
		if (!$contract->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_view('Contracts_Controller', 'contract'))
			Controller::error(ACCESS);
                
                
		$form_contracts = array
		(
				Contract_Model::TYPE_MINIWIFI   => 'MINIWIFI',
				Contract_Model::TYPE_MINIOPT    => 'MINIOPT',
				Contract_Model::TYPE_WIFI       => 'WIFI',
				Contract_Model::TYPE_OPT        => 'OPT',
		);
                
                
                
		$form = new Forge();

		$form->dropdown('type')
			->options(array
			(
				'html' => __("HTML/PDF contract"),
			))
                        ->rules('required');

		$form->dropdown('template')
			->label('Contract template')
			->options($form_contracts)
                        ->rules('required');
                
                $form->submit('Do export');

                
                
		if ($form->validate())
		{
			$form_data = $form->as_array();

			$this->redirect('export/contract_' . $form_data['type'] . '/' . Contract_Model::$templates[$form_data['template']] . '/' . $contract_id);
		}

		$title = __("Export");

		$breadcrumbs = breadcrumbs::add()
			->link('members/show_all', 'Members',
				$this->acl_check_view('Members_Controller', 'members'))
			->disable_translation()
			->link('members/show/'.$contract->member->id,
				$contract->member,
				$this->acl_check_view(
					'Members_Controller', 'members', $contract->member->id
				)
			)
			->enable_translation()
			->link('contracts/show_by_member/'.$contract->member_id, 'Contracts',
				$this->acl_check_view('Contracts_Controller', 'contract', $contract->member->id))
			->disable_translation();

		if ($contract->type == Contract_Model::TYPE_CONTRACT)
		{
			$breadcrumbs->text($contract);
		}
		else
		{
			$parent_contract = new Contract_Model($contract->contract_id);
			$breadcrumbs->enable_translation()
				->link('contracts/show/'.$contract->contract_id, $parent_contract,
					$this->acl_check_view('Contracts_Controller', 'contract', $contract->member->id))
				->enable_translation()
				->text('Amendments')
				->disable_translation()
				->text($contract);
		}

		$breadcrumbs->text($title);

		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = $title;
		$view->content->form = $form->html();
		$view->render(TRUE);
	}
}

