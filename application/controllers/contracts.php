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
				'contracts/add/0',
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
				'contracts/add/0/' . $member->id,
				__('Add new contract/amendment'),
				array
				(
					'class' => 'popup_link'
				)
			);
		}

		if(!count($contracts))
		{
			$grid->add_new_button(
				'export/contract_html/contract_html_internet/0/' . oku::generate($member->id, Settings::get('default_fee_type_oku_generate')),
				__('Generate empty contract')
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
			$title = "Detail: " . __($contract->get_contract_type($contract->type));
		}

		// Fill missing OKU codes if any
		ORM::factory('members_fee')->fill_missing_oku_codes($contract->member_id);
		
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

			if(!$contract->signed)
			{
				$links[] = html::anchor(
					'contracts/sign/'. $contract->id,
					__('Undersign'),
					array
					(
						'class' => 'alert_link'
					)
				);
			}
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

		// access control
		if ($contract->type == Contract_Model::TYPE_CONTRACT && $this->acl_check_edit('Contracts_Controller', 'contract'))
		{
			$links[] = html::anchor(
				'contracts/terminate/'.$contract->id,
				__('Plan a contract termination'),
				array
				(
					'class' => 'popup_link'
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
				'contracts/add/0/' . $contract->member_id . '/' . $contract->id,
				'Add amendment',
				array
				(
					'class' => 'popup_link'
				)
			);

			$amendments_grid->add_new_button(
				'contracts/add/' . Contract_Model::TYPE_AMENDMENT_MEMBER_EDIT . '/' . $contract->member_id . '/' . $contract->id,
				'Add personal data edit amendment',
				array
				(
					'class' => 'popup_link'
				)
			);

			$amendments_grid->field('id');

			$amendments_grid->callback_field('type')
				->callback('callback::amendment_type_field');

			$amendments_grid->callback_field('signed')
				->label("Sign")
				->callback('callback::contract_sign_field');
			
			$amendments_grid->field('start_date');
			
			$amendments_grid->field('end_date');

			$amendments_grid->callback_field('address_point_id')
				->label('Address point')
				->callback('callback::address_point_field');
			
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

		$changes_grid = NULL;

		// Print changes
		if($contract->type === Contract_Model::TYPE_AMENDMENT_MEMBER_EDIT)
		{
			$changes_grid = new Grid(NULL, '', array
			(
				'use_paginator' => FALSE,
				'use_selector' => FALSE
			));

			$data = Contract_Model::get_all_amendment_member_data($contract);

			$changes_grid->callback_field('type')
				->callback("callback::amendment_change_type_field");
			$changes_grid->callback_field('previous_state')
				->callback("callback::amendment_change_value_field");
			$changes_grid->callback_field('current_state')
				->callback("callback::amendment_change_value_field");

			$changes_grid->datasource($data);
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

		// Address
		// finds address of member
		$address_point = $contract->get_assigned_address_point();
		if ($address_point->id)
		{
			$address = '';

			if ($address_point->street_id &&
				$address_point->street->id)
			{
				$address = $address_point->street->street;
			}

			if ($address_point->street_number)
			{
				$address .= ' '.$address_point->street_number;
			}

			if ($address_point->town_id &&
				$address_point->town->id)
			{
				$town = $address_point->town->town;

				if ($address_point->town->quarter)
				{
					$town .= '-'.$address_point->town->quarter;
				}

				$town .= ', '.$address_point->town->zip_code;
			}

			if ($address_point->country_id &&
				$address_point->country->id)
			{
				$country = $address_point->country->country_name;
			}

			// gps coordinates
			if (!empty($address_point->gps))
			{
				$gps_result = ORM::factory('address_point')->get_gps_coordinates(
						$address_point->id
				);

				if (! empty($gps_result))
				{
					$gps = gps::degrees($gps_result->gpsx, $gps_result->gpsy, true);
				}
			}

			// query for GMaps
			if (empty($gps))
			{
				$map_query = $address . ', ' .$town;
			}
			else
			{
				$map_query = $gps_result->gpsx . ', ' . $gps_result->gpsy;
			}
		}
		else
		{
			$map_query = $address = '';
		}

		// Get all assigned OKU codes
		$oku_codes = $contract->get_assigned_oku_codes();
		
		$scans_grid->datasource($contract->files);
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->action_logs = action_logs::object_last_modif($contract, $contract_id);
		$view->title = $title;
		$view->content = new View('contracts/show');
		$view->content->headline = $title;
		$view->content->links = $links;
		$view->content->contract = $contract;
		$view->content->oku_codes = $oku_codes;
		$view->content->amendments_grid = isset($amendments_grid) ? $amendments_grid : '';
		$view->content->scans_grid = $scans_grid;
		$view->content->changes_grid = $changes_grid;
		$view->content->address = (isset($address)) ? $address : '';
		$view->content->map_query = $map_query;
		$view->content->lang = Config::get('lang');
		$view->content->gps = isset($gps) ? $gps : '';
		$view->content->town = (isset($town)) ? $town : '';
		$view->content->country = (isset($country)) ? $country : '';

		$view->render(TRUE);
	}
	
	/**
	 * Sign contract
	 * 
	 * @param int $contract_id
	 * 
	 */
	public function sign($contract_id)
	{
		$contract = new Contract_Model($contract_id);

		if(!$contract->id)
		{
			Controller::warning(PARAMETER);
		}

		if(!$this->acl_check_edit('Contracts_Controller', 'contract'))
		{
			Controller::error(ACCESS);
		}

		$text = $contract->type == Contract_Model::TYPE_CONTRACT ? 'Contract' : 'Amendment';

		try
		{
			$contract->signed = 1;
			$contract->save_throwable();

			$text .= ' was signed.';
			status::success($text);
		}
		catch(Exception $e)
		{
			status::error($text . " was not signed.", $e);
		}

		$this->redirect(Path::instance()->previous());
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
				if ($type != Contract_Model::TYPE_AMENDMENT && 
					$type != Contract_Model::TYPE_AMENDMENT_MEMBER_EDIT &&
					$type != Contract_Model::TYPE_AMENDMENT_DEVICE_REPLACEMENT &&
					$type != Contract_Model::TYPE_AMENDMENT_TARIFF_CHANGE &&
					$type != Contract_Model::TYPE_AMENDMENT_PUBLIC_IP)
					Controller::error (RECORD);

				$original_contract = new Contract_Model($original_contract_id);

				// contract doesn't exist
				if (!$original_contract->id)
					Controller::error(RECORD);

				// contract doesn't belong to given member
				if ($original_contract->member_id != $member_id)
					Controller::error (RECORD);
			}

			$address_point_server_active = Address_points_Controller::is_address_point_server_active();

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

			if ($type != Contract_Model::TYPE_CONTRACT && !$original_contract_id)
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
				->callback(array($this, 'valid_start_date'));

			$form->date('end_date')
				->label('End date')
				->value($type == Contract_Model::TYPE_AMENDMENT_MEMBER_EDIT ? strtotime($original_contract->end_date) : NULL)
				->rules('required')
				->callback(array($this, 'valid_end_date'));

			$form->input('duration')
				->value($type == Contract_Model::TYPE_AMENDMENT_MEMBER_EDIT ? $original_contract->duration : 0)
				->rules('valid_numeric')
				->class('increase_decrease_buttons');

			// if ($type == Contract_Model::TYPE_CONTRACT)
			// {
				$form->checkbox('auto_switch_to_indefinite')
					->label('Automatically switch to indefinite period')
					->help(help::hint('auto_switch_to_indefinite'))
					->value($type == Contract_Model::TYPE_AMENDMENT_MEMBER_EDIT ? $original_contract->auto_switch_to_indefinite : 1);
			// }

			$form->checkbox('signature')
				->label('Label amendment as signed')
				->value(1);

			if($type == Contract_Model::TYPE_AMENDMENT_MEMBER_EDIT)
			{
				$arr_countries = ORM::factory('country')->where('enabled', 1)->select_list('id', 'country_name');
				$arr_countries = $arr_countries + ORM::factory('country')->where('id', $member->address_point->country_id)->select_list('id', 'country_name');

				$uc_model = new Users_contacts_Model();

				// towns with zip code and quarter
				$arr_towns = array
				(
					NULL => '--- ' . __('Select town') . ' ---'
				) + ORM::factory('town')->select_list_with_quater();

				$arr_streets = array
				(
					NULL => '--- ' . __('Without street') . ' ---'
				) + ORM::factory('street')->select_list('id', 'street');

				$arr_domicile_streets = array
				(
					NULL => '--- ' . __('Without street') . ' ---'
				) + $member->members_domicile->address_point->town->streets->select_list('id', 'street');

				$form->group('Original basic info');

				$form->input('prev_name')
					->label('Name')
					->value($member->name);

				$form->input('prev_organization_identifier')
					->label('organization_identifier')
					->value($member->organization_identifier);

				$form->input('prev_vat_organization_identifier')
					->label('Vat organization identifier')
					->value($member->vat_organization_identifier);

				$form->input('prev_identity_card_number')
					->label('Identity card number')
					->value($member->identity_card_number);

				$form->input('prev_birth_certificate_number')
					->label('Birth certificate number')
					->value($member->birth_certificate_number);

				$form->input('prev_email')
					->label('Email')
					->value($uc_model->get_verified_contact($member->get_main_user(), Contact_Model::TYPE_EMAIL));

				$form->input('prev_phone')
					->label('Phone')
					->value($uc_model->get_verified_contact($member->get_main_user(), Contact_Model::TYPE_PHONE));

				$form->group('Current basic info');

				$form->input('curr_name')
					->label('Name')
					->value($member->name);

				$form->input('curr_organization_identifier')
					->label('organization_identifier')
					->value($member->organization_identifier);

				$form->input('curr_vat_organization_identifier')
					->label('Vat organization identifier')
					->value($member->vat_organization_identifier);

				$form->input('curr_identity_card_number')
					->label('Identity card number')
					->value($member->identity_card_number);

				$form->input('curr_birth_certificate_number')
					->label('Birth certificate number')
					->value($member->birth_certificate_number);

				$form->input('curr_email')
					->label('Email')
					->value($uc_model->get_verified_contact($member->get_main_user(), Contact_Model::TYPE_EMAIL));

				$form->input('curr_phone')
					->label('Phone')
					->value($uc_model->get_verified_contact($member->get_main_user(), Contact_Model::TYPE_PHONE));

				$form->group('Original connection address');

				// If address database application is set show new form
				if ($address_point_server_active)
				{
					$form->dropdown('prev_country_id')
							->label('Country')
							->rules('required')
							->options($arr_countries)
							->style('width:200px')
							->selected($member->address_point->country_id);

					$form->input('prev_town')
						->label(__('Town').' - '.__('District'))
						->rules('required')
						->class('join1')
						->value($member->address_point->town->town);
									
					$form->input('prev_district')
						->class('join2')
						->value(($member->address_point->town->quarter !== NULL ? $member->address_point->town->quarter : $member->address_point->town->town));

					$form->input('prev_street')
						->label('Street')
						->rules('required')
						->value(($member->address_point->street != NULL ?
							$member->address_point->street->street." ".$member->address_point->street_number :
							$member->address_point->street_number)
						);

					$form->input('prev_zip')
						->label('Zip code')
						->rules('required')
						->value($member->address_point->town->zip_code);
				}
				else
				{
					$form->dropdown('prev_town_id')
							->label('Town')
							->rules('required')
							->options($arr_towns)
							->selected($member->address_point->town_id)
							->style('width:200px')
							->add_button('towns');

					$form->dropdown('prev_street_id')
							->label('Street')
							->options($arr_streets)
							->selected($member->address_point->street_id)
							->style('width:200px')
							->add_button('streets');
									
					$form->input('prev_street_number')
							->rules('length[1,50]')
							->value($member->address_point->street_number);

					$form->dropdown('prev_country_id')
							->label('Country')
							->rules('required')
							->options($arr_countries)
							->selected($member->address_point->country_id)
							->style('width:200px');
				}

				$form->group('Original domicile address');

				$form->checkbox('prev_use_domicile')
						->label('Address of connecting place is different than address of domicile')
						->checked((bool) $member->members_domicile->id);

				// If address database application is set show new form
				if ($address_point_server_active)
				{
					$form->dropdown('prev_domicile_country_id')
							->label('Country')
							->options($arr_countries)
							->style('width:200px')
							->selected(($member->members_domicile->id != 0 ? $member->members_domicile->address_point->country_id : Settings::get('default_country')));

					$form->input('prev_domicile_town')
						->label(__('Town').' - '.__('District'))
						->class('join1')
						->value($member->members_domicile->address_point->town->town);

					$form->input('prev_domicile_district')
						->class('join2')
						->value(($member->members_domicile->address_point->town->quarter !== NULL ?
							$member->members_domicile->address_point->town->quarter :
							$member->members_domicile->address_point->town->town)
						);

					$form->input('prev_domicile_street')
						->label('Street')
						->value(($member->members_domicile->address_point->street != NULL ?
								$member->members_domicile->address_point->street->street .
									($member->members_domicile->address_point->street_number != NULL ?
									" ".$member->members_domicile->address_point->street_number :
									""
									) :
								$member->members_domicile->address_point->street_number)
						);

					$form->input('prev_domicile_zip')
						->label('Zip code')
						->value($member->members_domicile->address_point->town->zip_code);
				}
				else
				{
					$form->dropdown('prev_domicile_town_id')
							->label('Town')
							->options($arr_towns)
							->selected($member->members_domicile->address_point->town_id)
							->style('width:200px')
							->add_button('towns');

					$form->dropdown('prev_domicile_street_id')
							->label('Street')
							->options($arr_domicile_streets)
							->selected($member->members_domicile->address_point->street_id)
							->style('width:200px')
							->add_button('streets');

					$form->input('prev_domicile_street_number')
							->label('Street number')
							->rules('length[1,50]')
							->value($member->members_domicile->address_point->street_number);
							// ->callback(array($member, 'valid_docimile_street_number'));

					$form->dropdown('prev_domicile_country_id')
							->label('Country')
							->options($arr_countries)
							->selected(($member->members_domicile->id != 0 ? $member->members_domicile->address_point->country_id : Settings::get('default_country')))
							->style('width:200px');
				}

				$form->group('Current connection address');

				// If address database application is set show new form
				if ($address_point_server_active)
				{
					$form->dropdown('curr_country_id')
							->label('Country')
							->rules('required')
							->options($arr_countries)
							->style('width:200px')
							->selected($member->address_point->country_id);

					$form->input('curr_town')
						->label(__('Town').' - '.__('District'))
						->rules('required')
						->class('join1')
						->value($member->address_point->town->town);
									
					$form->input('curr_district')
						->class('join2')
						->value(($member->address_point->town->quarter !== NULL ? $member->address_point->town->quarter : $member->address_point->town->town));

					$form->input('curr_street')
						->label('Street')
						->rules('required')
						->value(($member->address_point->street != NULL ?
							$member->address_point->street->street." ".$member->address_point->street_number :
							$member->address_point->street_number)
						);

					$form->input('curr_zip')
						->label('Zip code')
						->rules('required')
						->value($member->address_point->town->zip_code);
				}
				else
				{
					$form->dropdown('curr_town_id')
							->label('Town')
							->rules('required')
							->options($arr_towns)
							->selected($member->address_point->town_id)
							->style('width:200px')
							->add_button('towns');

					$form->dropdown('curr_street_id')
							->label('Street')
							->options($arr_streets)
							->selected($member->address_point->street_id)
							->style('width:200px')
							->add_button('streets');
									
					$form->input('curr_street_number')
							->rules('length[1,50]')
							->value($member->address_point->street_number);

					$form->dropdown('curr_country_id')
							->label('Country')
							->rules('required')
							->options($arr_countries)
							->selected($member->address_point->country_id)
							->style('width:200px');
				}

				$form->group('Current domicile address');

				$form->checkbox('curr_use_domicile')
						->label('Address of connecting place is different than address of domicile')
						->checked((bool) $member->members_domicile->id);

				// If address database application is set show new form
				if ($address_point_server_active)
				{
					$form->dropdown('curr_domicile_country_id')
							->label('Country')
							->options($arr_countries)
							->style('width:200px')
							->selected(($member->members_domicile->id != 0 ? $member->members_domicile->address_point->country_id : Settings::get('default_country')));

					$form->input('curr_domicile_town')
						->label(__('Town').' - '.__('District'))
						->class('join1')
						->value($member->members_domicile->address_point->town->town);

					$form->input('curr_domicile_district')
						->class('join2')
						->value(($member->members_domicile->address_point->town->quarter !== NULL ?
							$member->members_domicile->address_point->town->quarter :
							$member->members_domicile->address_point->town->town)
						);

					$form->input('curr_domicile_street')
						->label('Street')
						->value(($member->members_domicile->address_point->street != NULL ?
								$member->members_domicile->address_point->street->street .
									($member->members_domicile->address_point->street_number != NULL ?
									" ".$member->members_domicile->address_point->street_number :
									""
									) :
								$member->members_domicile->address_point->street_number)
						);

					$form->input('curr_domicile_zip')
						->label('Zip code')
						->value($member->members_domicile->address_point->town->zip_code);
				}
				else
				{
					$form->dropdown('curr_domicile_town_id')
							->label('Town')
							->options($arr_towns)
							->selected($member->members_domicile->address_point->town_id)
							->style('width:200px')
							->add_button('towns');

					$form->dropdown('curr_domicile_street_id')
							->label('Street')
							->options($arr_domicile_streets)
							->selected($member->members_domicile->address_point->street_id)
							->style('width:200px')
							->add_button('streets');

					$form->input('curr_domicile_street_number')
							->label('Street number')
							->rules('length[1,50]')
							->value($member->members_domicile->address_point->street_number);
							// ->callback(array($member, 'valid_docimile_street_number'));

					$form->dropdown('curr_domicile_country_id')
							->label('Country')
							->options($arr_countries)
							->selected(($member->members_domicile->id != 0 ? $member->members_domicile->address_point->country_id : Settings::get('default_country')))
							->style('width:200px');
				}
			}
			else
			{
				$form->group(__('Address point') . ' ' . help::hint('contract_address_point'));

				$form->checkbox('set_address_point')
				->label(__(
					'Assign address point'
				))
				->value('1')
				->checked(false);
			
				// towns with zip code and quarter
				$arr_towns = array
				(
					NULL => '--- ' . __('Select town') . ' ---'
				) + ORM::factory('town')->select_list_with_quater();

				$arr_streets = array
				(
					NULL => '--- ' . __('Without street') . ' ---'
				) + ORM::factory('street')->select_list('id', 'street');

				if (array_key_exists('street_id', $_GET))
					$arr_streets += ORM::factory('street')->select_list('id', 'street');

				$arr_countries = ORM::factory('country')->where('enabled', 1)->select_list('id', 'country_name');

				$ruian = new Ruian();
			
				// If address database application is set show new form
				if($ruian->is_connected())
				{
					$form->checkbox('simple_adress_format')
						->label(__(
							'Use simple address format'
						))
						->value('1')
						->checked(true);

					$form->input('simple_address')
						->label('Address point')
						->style('width: 400px;');

					$form->dropdown('town_id')
						->label('Town')
						->options($arr_towns)
						->style('width:200px')
						->add_button('towns');

					$form->dropdown('street_id')
						->label('Street')
						->options($arr_streets)
						->style('width:200px')
						->add_button('streets');

					$form->input('street_number')
						->rules('length[1,50]');

					$form->dropdown('country_id')
						->label('Country')
						->options($arr_countries)
						->style('width:200px');
				}
				else
				{
					if(!empty(Settings::get('ruian_url')))
					{
						status::warning('Cannot connect to RUIAN server.');
					}

					$form->dropdown('town_id')
							->label('Town')
							->options($arr_towns)
							->class('combobox')
							->add_button('towns');

					$form->dropdown('street_id')
							->label('Street')
							->options($arr_streets)
							->class('combobox')
							->add_button('streets');
									
					$form->input('street_number')
							->rules('length[1,50]');

					$form->dropdown('country_id')
							->label('Country')
							->options($arr_countries)
							->class('combobox');
				}

				
				$gpsx = '';
				$gpsy = '';

				$form->input('gpsx')
						->label(__('GPS').'&nbsp;X:&nbsp;'.help::hint('gps_coordinates'))
						->rules('gps')
						->value($gpsx);

				$form->input('gpsy')
						->label(__('GPS').'&nbsp;Y:&nbsp;'.help::hint('gps_coordinates'))
						->rules('gps')
						->value($gpsy);
			}

			$form->submit('Add');

			// form is validate
			if ($form->validate())
			{
				$form_data = $form->as_array();

				$contract = new Contract_Model();

				// RUAIN ADDRESS INPUTS
				$simple_address = isset($form_data['simple_address']) ? $form_data['simple_address'] : null;
				$use_simple_address = isset($form_data['simple_adress_format']) ? $form_data['simple_adress_format'] : false;

				// validate address
				$ruian_error = null;
				$ruian_dom_error = null;

				if($form_data['set_address_point'] && $use_simple_address)
				{
					$parsed_addr = $ruian->parse_address($simple_address, false, true);

					// If not found, try to check on ruian server and parse manually
					if(!$parsed_addr || (isset($parsed_addr['town']) && empty($parsed_addr['town'])))
					{
						$candidates = $ruian->find_candidates($simple_address, [], true);

						// is unique?
						if(count($candidates) == 1 && $candidates[0]['address_point']['street_number'])
						{
							$parsed_addr = $candidates[0]['address_point'];
						}
						else if(count($candidates) > 1)
						{
							$ruian_error = 'Specify address from the list.';
						}
						else
						{
							$ruian_error = 'Address point not found on remote server.';
						}
					}
				}

				// validate address
				if ($type == Contract_Model::TYPE_AMENDMENT_MEMBER_EDIT &&
				    $address_point_server_active &&
				(
					!Address_points_Controller::is_address_point_valid(
						$form_data['prev_country_id'],
						$form_data['prev_town'],
						$form_data['prev_district'],
						$form_data['prev_street'],
						$form_data['prev_zip']
					) ||
					!preg_match('((ev\.č\.)?[0-9][0-9]*(/[0-9][0-9]*[a-zA-Z]*)*)', $form_data['prev_street'], $match)
				))
				{
					$form->prev_street->add_error('required', __('Invalid address point.'));
				}
				else if ($type == Contract_Model::TYPE_AMENDMENT_MEMBER_EDIT
					 && $form_data['prev_use_domicile'] &&
						$address_point_server_active &&
						(
						!Address_points_Controller::is_address_point_valid(
							$form_data['prev_domicile_country_id'],
							$form_data['prev_domicile_town'],
							$form_data['prev_domicile_district'],
							$form_data['prev_domicile_street'],
							$form_data['prev_domicile_zip']
						) ||
						!preg_match('((ev\.č\.)?[0-9][0-9]*(/[0-9][0-9]*[a-zA-Z]*)*)', $form_data['prev_domicile_street'], $match2)
						))
				{
					$form->prev_domicile_street->add_error('required', __('Invalid address point.'));
				}
				else if ($type == Contract_Model::TYPE_AMENDMENT_MEMBER_EDIT &&
				    	$address_point_server_active &&
				(
					!Address_points_Controller::is_address_point_valid(
						$form_data['curr_country_id'],
						$form_data['curr_town'],
						$form_data['curr_district'],
						$form_data['curr_street'],
						$form_data['curr_zip']
					) ||
					!preg_match('((ev\.č\.)?[0-9][0-9]*(/[0-9][0-9]*[a-zA-Z]*)*)', $form_data['curr_street'], $match)
				))
				{
					$form->curr_street->add_error('required', __('Invalid address point.'));
				}
				else if ($type == Contract_Model::TYPE_AMENDMENT_MEMBER_EDIT && 
						$form_data['curr_use_domicile'] &&
						$address_point_server_active &&
						(
						!Address_points_Controller::is_address_point_valid(
							$form_data['curr_domicile_country_id'],
							$form_data['curr_domicile_town'],
							$form_data['curr_domicile_district'],
							$form_data['curr_domicile_street'],
							$form_data['curr_domicile_zip']
						) ||
						!preg_match('((ev\.č\.)?[0-9][0-9]*(/[0-9][0-9]*[a-zA-Z]*)*)', $form_data['curr_domicile_street'], $match2)
						))
				{
					$form->curr_domicile_street->add_error('required', __('Invalid address point.'));
				}
				else if($ruian_error)
				{
					$form->simple_address->add_error('required', __($ruian_error));
				}
				else
				{
					try
					{
						$contract->transaction_start();

						$contract->member_id = $member_id ? $member_id : $form_data['member_id'];
						$contract->type = $type;
						$contract->comment = $form_data['comment'];

						$contract->start_date = date('Y-m-d', $form_data['start_date']);
						$contract->end_date = date('Y-m-d', $form_data['end_date']);
						$contract->duration = $form_data['duration'];

						$contract->number = $form_data['number'];
						$contract->auto_switch_to_indefinite = $form_data['auto_switch_to_indefinite'];

						$contract->signed = $form_data['signature'];

						// gps
						$gpsx = NULL;
						$gpsy = NULL;

						if ($form_data['set_address_point'] && !empty($form_data['gpsx']) && !empty($form_data['gpsy']))
						{
							$gpsx = doubleval($form_data['gpsx']);
							$gpsy = doubleval($form_data['gpsy']);

							if (gps::is_valid_degrees_coordinate($form_data['gpsx']))
							{
								$gpsx = gps::degrees2real($form_data['gpsx']);
							}

							if (gps::is_valid_degrees_coordinate($form_data['gpsy']))
							{
								$gpsy = gps::degrees2real($form_data['gpsy']);
							}
						}

						// find his address point
						$address_point_model = new Address_point_Model();

						if($form_data['set_address_point'])
						{
						
							if($use_simple_address && $parsed_addr['town'])
							{
								$address_point = $address_point_model->get_by_string(
									$parsed_addr['town'], 
									$parsed_addr['district'], 
									$parsed_addr['street'], 
									$parsed_addr['street_number'], 
									$parsed_addr['zip_code'],
									Settings::get('default_country')); // Only for czech republic
							}
							else if($form_data['town_id'])
								$address_point = $address_point_model->get_address_point(
										$form_data['country_id'], $form_data['town_id'],
										$form_data['street_id'], $form_data['street_number'],
										$gpsx, $gpsy
								);
							else
								$address_point = new Address_point_Model();

							// add address point if there is no such
							if (!$address_point->id && $address_point->town_id)
							{
								// save
								$address_point->save_throwable();
							}
						}

						$contract->address_point_id = isset($address_point) ? $address_point->id : null;

						if($type !== Contract_Model::TYPE_CONTRACT)
						{
							$contract->contract_id = $original_contract_id ? $original_contract_id : $form_data['contract_id'];
						}

						if($contract->contract_id)
						{
							// Check start and end date validity
							$parent_contract = new Contract_Model($contract->contract_id);
							if(!$parent_contract->auto_switch_to_indefinite && $parent_contract->end_date && 
								strtotime($parent_contract->end_date) < $form_data['end_date'])
							{
								throw new Exception(__("Cannot set end date to %s - parent contract ends in %s.", array(date('Y-m-d', $form_data['end_date']), $parent_contract->end_date)));
							}
							if($parent_contract->start_date &&
								strtotime($parent_contract->start_date) > $form_data['start_date'])
							{
								throw new Exception(__("Cannot set start date to %s - parent contract starts in %s.", array(date('Y-m-d', $form_data['start_date']), $parent_contract->start_date)));
							}
						}

						// if ($type == Contract_Model::TYPE_CONTRACT)
						// {
						// 	$contract->auto_switch_to_indefinite = $form_data['auto_switch_to_indefinite'];
						// }
						// else
						// {	
						// 	$contract->contract_id = $original_contract_id ? $original_contract_id : $form_data['contract_id'];
						// }

						// Load diffs
						if($type == Contract_Model::TYPE_AMENDMENT_MEMBER_EDIT)
						{
							// Get address_points_ids
							// street
							if ($address_point_server_active)
							{
								$prev_street = trim(preg_replace(' ((ev\.č\.)?[0-9][0-9]*(/[0-9][0-9]*[a-zA-Z]*)*)', '', $form_data['prev_street']));

								$prev_number = $match[0];
							}
							if ($address_point_server_active)
							{
								$curr_street = trim(preg_replace(' ((ev\.č\.)?[0-9][0-9]*(/[0-9][0-9]*[a-zA-Z]*)*)', '', $form_data['curr_street']));

								$curr_number = $match[0];
							}
							if ($form_data['prev_use_domicile'] &&
								$address_point_server_active)
							{
								$prev_domicile_street = trim(preg_replace(' ((ev\.č\.)?[0-9][0-9]*(/[0-9][0-9]*[a-zA-Z]*)*)', '', $form_data['prev_domicile_street']));

								$prev_domicile_number = $match2[0];
							}
							if ($form_data['curr_use_domicile'] &&
								$address_point_server_active)
							{
								$curr_domicile_street = trim(preg_replace(' ((ev\.č\.)?[0-9][0-9]*(/[0-9][0-9]*[a-zA-Z]*)*)', '', $form_data['curr_domicile_street']));

								$curr_domicile_number = $match2[0];
							}

							// find address points
							$address_point_model = new Address_point_Model();

							if ($address_point_server_active)
							{
								$t = new Town_Model();
								$s = new Street_Model();
								$t_id = $t->get_town($form_data['prev_zip'], $form_data['prev_town'], $form_data['prev_district'])->id;
								$s_id = $s->get_street($prev_street, $t_id)->id;
								$t_curr_id = $t->get_town($form_data['curr_zip'], $form_data['curr_town'], $form_data['curr_district'])->id;
								$s_curr_id = $s->get_street($curr_street, $t_id)->id;

								if($form_data['prev_use_domicile'])
								{
									$t_dom_id = $t->get_town($form_data['prev_domicile_zip'], $form_data['prev_domicile_town'], $form_data['prev_domicile_district'])->id;
									$s_dom_id = $s->get_street($prev_domicile_street, $t_dom_id)->id;

									$address_point_dom_prev = $address_point_model->get_address_point($form_data['prev_domicile_country_id'], $t_dom_id, $s_dom_id, $prev_domicile_number);
								}
								if($form_data['curr_use_domicile'])
								{
									$t_dom_id = $t->get_town($form_data['curr_domicile_zip'], $form_data['curr_domicile_town'], $form_data['curr_domicile_district'])->id;
									$s_dom_id = $s->get_street($curr_domicile_street, $t_dom_id)->id;

									$address_point_dom_curr = $address_point_model->get_address_point($form_data['curr_domicile_country_id'], $t_dom_id, $s_dom_id, $curr_domicile_number);
								}

								$address_point_prev = $address_point_model->get_address_point($form_data['prev_country_id'], $t_id, $s_id, $prev_number);
								$address_point_curr = $address_point_model->get_address_point($form_data['curr_country_id'], $t_curr_id, $s_curr_id, $curr_number);
							}
							else
							{
								$address_point_prev = $address_point_model->get_address_point(
										$form_data['prev_country_id'], $form_data['prev_town_id'],
										$form_data['prev_street_id'], $form_data['prev_street_number']
								);
								$address_point_curr = $address_point_model->get_address_point(
										$form_data['curr_country_id'], $form_data['curr_town_id'],
										$form_data['curr_street_id'], $form_data['curr_street_number']
								);
								if($form_data['prev_use_domicile'])
								{
									$address_point_dom_prev = $address_point_model->get_address_point(
										$form_data['prev_domicile_country_id'], $form_data['prev_domicile_town_id'],
										$form_data['prev_domicile_street_id'], $form_data['prev_domicile_street_number']
									);
								}
								if($form_data['curr_use_domicile'])
								{
									$address_point_dom_curr = $address_point_model->get_address_point(
										$form_data['curr_domicile_country_id'], $form_data['curr_domicile_town_id'],
										$form_data['curr_domicile_street_id'], $form_data['curr_domicile_street_number']
									);
								}
							}

							// add address points if there is no such
							if (!$address_point_prev->id)
							{
								$address_point_prev->save();
							}
							if (!$address_point_curr->id)
							{
								$address_point_curr->save();
							}
							if ($form_data['prev_use_domicile'] && !$address_point_dom_prev->id)
							{
								$address_point_dom_prev->save();
							}
							if ($form_data['curr_use_domicile'] && !$address_point_dom_curr->id)
							{
								$address_point_dom_curr->save();
							}
							
							// Fill form_data
							$form_data['prev_address_point_id'] = $address_point_prev->id;
							$form_data['curr_address_point_id'] = $address_point_curr->id;
							$form_data['prev_address_point_domicile_id'] = $form_data['prev_use_domicile'] ? $address_point_dom_prev->id : NULL;
							$form_data['curr_address_point_domicile_id'] = $form_data['curr_use_domicile'] ? $address_point_dom_curr->id : NULL;

							$diff = self::get_diff($form_data);

							if(empty($diff))
							{
								throw new Exception('No changes found.');
							}

							$contract->data = json_encode($diff);
						}

						$contract->save_throwable();

						$contract->transaction_commit();

						if ($contract->contract_id) 
						{
							status::success('Amendment has been successfully added.');
							$this->redirect('show', $contract->contract_id);
						}
						else
						{
							status::success('Contract has been successfully added.');
							$this->redirect('show', $contract->id);
						}
					}
					catch (Exception $e)
					{
						$contract->transaction_rollback();
						status::error('Error - cannot add contract.', $e);
						$this->redirect(Path::instance()->previous());
					}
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
				// type is amendment_personal_info_edit
				elseif ($type == Contract_Model::TYPE_AMENDMENT_MEMBER_EDIT)
				{
					if ($original_contract_id)
					{
						$breadcrumbs->link('contracts/show/'.$original_contract->id, $original_contract,
										$this->acl_check_view('Contracts_Controller', 'contract', $member->id));
					}

					$title = $member_id ? __('Add new personal info change amendment to member') . ' ' . $member->name : __('Add new amendment');

					$breadcrumbs_add_text = 'Add personal data edit amendment';
				}
				// type is amendment - public IP address
				elseif ($type == Contract_Model::TYPE_AMENDMENT_PUBLIC_IP)
				{
					if ($original_contract_id)
					{
						$breadcrumbs->link('contracts/show/'.$original_contract->id, $original_contract,
										$this->acl_check_view('Contracts_Controller', 'contract', $member->id));
					}

					$title = __('Add new amendment - add/edit public IP address');

					$breadcrumbs_add_text = 'Add personal data edit amendment';
				}
				else // Default
				{
					$breadcrumbs_add_text = 'Add new contract/amendment';
					$title = __('Add new contract/amendment');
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
			) + Contract_Model::get_types(false);
			
			if($original_contract_id && isset($types[Contract_Model::TYPE_CONTRACT]))
			{
				// Adding amendment? Cannot add new contract
				unset($types[Contract_Model::TYPE_CONTRACT]);
			}

			$form = new Forge();
			
			$form->group('Basic data');
			
			$form->dropdown('type')
				->options($types)
				->rules('required');
			
			$form->submit('Submit');
			
			if ($form->validate())
			{
				$form_data = $form->as_array();
				
				url::redirect("contracts/add/" . $form_data["type"] . "/" . $member_id . "/" . $original_contract_id);
			}
			else
			{
				$title = __('Add new contract/amendment');
			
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
	 * Finds diff from form
	 * 
	 * @param array $data
	 * 
	 * @return array
	 */
	public static function get_diff($data)
	{
		$diffs = array();

		// Trim all data
		foreach($data as $key => $val)
		{
			$data[$key] = trim($val);
		}

		$keys = array
		(
			'email', 'phone', 'name', 'organization_identifier', 'vat_organization_identifier', 'identity_card_number', 'birth_certificate_number',
			'address_point_id', 'address_point_domicile_id'
		);

		// Check keys
		foreach($keys as $k)
		{
			$curr = $data['curr_' . $k];
			$prev = $data['prev_' . $k];

			if($curr !== $prev)
			{
				$diffs[$k] = array
				(
					'prev' => $prev,
					'curr' => $curr
				);
			}
		}

		return $diffs;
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

		$form->group(__('Address point') . ' ' . help::hint('contract_address_point'));
			
		// towns with zip code and quarter
		$arr_towns = array
		(
			NULL => '--- ' . __('Select town') . ' ---'
		) + ORM::factory('town')->select_list_with_quater();

		$arr_streets = array
		(
			NULL => '--- ' . __('Without street') . ' ---'
		) + ORM::factory('street')->select_list('id', 'street');

		if (array_key_exists('street_id', $_GET))
			$arr_streets += ORM::factory('street')->select_list('id', 'street');
		else if($contract->address_point_id)
			$arr_streets += $contract->address_point->town->streets->select_list('id', 'street');

		$arr_countries = ORM::factory('country')->where('enabled', 1)->select_list('id', 'country_name');
		if ($contract->address_point_id)
			$arr_countries = $arr_countries + ORM::factory('country')->where('id', $contract->address_point->country_id)->select_list('id', 'country_name');

		$ruian = new Ruian();

		$form->checkbox('set_address_point')
				->label(__(
					'Assign address point'
				))
				->value('1')
				->checked($contract->address_point_id ? true : false);
	
		// If address database application is set show new form
		if($ruian->is_connected())
		{
			$form->checkbox('simple_adress_format')
				->label(__(
					'Use simple address format'
				))
				->value('1')
				->checked(true);

			$form->input('simple_address')
				->label('Address point')
				->value($contract->address_point->to_str())
				->style('width: 400px;');

			$form->dropdown('town_id')
				->label('Town')
				->options($arr_towns)
				->selected($contract->address_point->town_id)
				->style('width:200px')
				->add_button('towns');

			$form->dropdown('street_id')
				->label('Street')
				->options($arr_streets)
				->selected($contract->address_point->street_id)
				->style('width:200px')
				->add_button('streets');

			$form->input('street_number')
				->rules('length[1,50]')
				->value($contract->address_point->street_number);

			$form->dropdown('country_id')
				->label('Country')
				->options($arr_countries)
				->selected($contract->address_point->country_id)
				->style('width:200px');
		}
		else
		{
			if(!empty(Settings::get('ruian_url')))
			{
				status::warning('Cannot connect to RUIAN server.');
			}

			$form->dropdown('town_id')
					->label('Town')
					->options($arr_towns)
					->selected($contract->address_point->town_id)
					->class('combobox')
					->add_button('towns');

			$form->dropdown('street_id')
					->label('Street')
					->options($arr_streets)
					->selected($contract->address_point->street_id)
					->class('combobox')
					->add_button('streets');
							
			$form->input('street_number')
					->rules('length[1,50]')
					->value($contract->address_point->street_number);

			$form->dropdown('country_id')
					->label('Country')
					->options($arr_countries)
					->selected($contract->address_point->country_id)
					->class('combobox');
		}

		$gps_result = $contract->address_point->get_gps_coordinates(
				$contract->address_point->id
		);

		if (!empty($gps_result))
		{
			$gpsx = gps::real2degrees($gps_result->gpsx, false);
			$gpsy = gps::real2degrees($gps_result->gpsy, false);
		}
		else
		{
			$gpsx = '';
			$gpsy = '';
		}

		$form->input('gpsx')
				->label(__('GPS').'&nbsp;X:&nbsp;'.help::hint('gps_coordinates'))
				->rules('gps')
				->value($gpsx);

		$form->input('gpsy')
				->label(__('GPS').'&nbsp;Y:&nbsp;'.help::hint('gps_coordinates'))
				->rules('gps')
				->value($gpsy);
		
		$form->submit('Submit');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$contract->transaction_start();

				// RUAIN ADDRESS INPUTS
				$simple_address = isset($form_data['simple_address']) ? $form_data['simple_address'] : null;
				$use_simple_address = isset($form_data['simple_adress_format']) ? $form_data['simple_adress_format'] : false;

				$parent_contract = $contract->contract;

				// validate address
				$ruian_error = null;
				$ruian_dom_error = null;

				if($form_data['set_address_point'] && $use_simple_address)
				{
					$parsed_addr = $ruian->parse_address($simple_address, false, true);

					// If not found, try to check on ruian server and parse manually
					if(!$parsed_addr || (isset($parsed_addr['town']) && empty($parsed_addr['town'])))
					{
						$candidates = $ruian->find_candidates($simple_address, [], true);

						// is unique?
						if(count($candidates) == 1 && $candidates[0]['address_point']['street_number'])
						{
							$parsed_addr = $candidates[0]['address_point'];
						}
						else if(count($candidates) > 1)
						{
							$ruian_error = 'Specify address from the list.';
						}
						else
						{
							$ruian_error = 'Address point not found on remote server.';
						}
					}
				}

				if($ruian_error)
				{
					$form->simple_address->add_error('required', __($ruian_error));
				}
				else if($parent_contract && $parent_contract->end_date && !$parent_contract->auto_switch_to_indefinite &&
					strtotime($parent_contract->end_date) < $form_data['end_date'])
				{
					status::error("Cannot set end date to %s - parent contract ends in %s.", NULL, true, array(date('Y-m-d', $form_data['end_date']), $parent_contract->end_date));
					$contract->transaction_rollback();
				}
				else
				{
					// gps
					$gpsx = NULL;
					$gpsy = NULL;

					if ($form_data['set_address_point'] && !empty($form_data['gpsx']) && !empty($form_data['gpsy']))
					{
						$gpsx = doubleval($form_data['gpsx']);
						$gpsy = doubleval($form_data['gpsy']);

						if (gps::is_valid_degrees_coordinate($form_data['gpsx']))
						{
							$gpsx = gps::degrees2real($form_data['gpsx']);
						}

						if (gps::is_valid_degrees_coordinate($form_data['gpsy']))
						{
							$gpsy = gps::degrees2real($form_data['gpsy']);
						}
					}

					// find his address point
					$address_point_model = new Address_point_Model();

					if($form_data['set_address_point'])
					{
					
						if($use_simple_address && $parsed_addr['town'])
						{
							$address_point = $address_point_model->get_by_string(
								$parsed_addr['town'], 
								$parsed_addr['district'], 
								$parsed_addr['street'], 
								$parsed_addr['street_number'], 
								$parsed_addr['zip_code'],
								Settings::get('default_country')); // Only for czech republic
						}
						else if($form_data['town_id'])
							$address_point = $address_point_model->get_address_point(
									$form_data['country_id'], $form_data['town_id'],
									$form_data['street_id'], $form_data['street_number'],
									$gpsx, $gpsy
							);
						else
							$address_point = new Address_point_Model();

						// add address point if there is no such
						if (!$address_point->id && $address_point->town_id)
						{
							// save
							$address_point->save_throwable();
						}
					}

					$contract->address_point_id = isset($address_point) ? $address_point->id : null;

					$contract->number = $form_data['number'];
					$contract->comment = $form_data['comment'];

					if (!$contract->has_any_amendments())
					{
						$contract->start_date = date('Y-m-d', $form_data['start_date']);
						$contract->end_date = date('Y-m-d', $form_data['end_date']);
						$contract->duration = $form_data['duration'];
					}
					$contract->auto_switch_to_indefinite = $form_data['auto_switch_to_indefinite'];

					if($contract->auto_switch_to_indefinite && $parent_contract && $parent_contract->id)
					{
						status::warning(__('The validity of amendment is limited by the validity of the contract.') . " " . 
							__('After the expiration of the commitment, the end date of the amendment will be set according to the date of termination of the contract.'));
					}

					if(!$parent_contract->id && !$form_data['auto_switch_to_indefinite'] && $contract->has_any_amendments())
					{
						$amendments = $contract->get_all_assigned_amendments();

						foreach($amendments as $amendment)
						{
							if($amendment->end_date && $contract->end_date && 
								strtotime($amendment->end_date) > strtotime($contract->end_date))
							{
								status::error('Cannot disable auto-switching to indefinite period - the end date of the amendment (id: %s) is later than the end date of the contract.', null, true, array($amendment->id));
								throw new Exception();
							}
						}
					}

					$mf_model = new Members_fee_Model();

					if(!$contract->auto_switch_to_indefinite)
					{
						// Find all active assigned tarifs and check their end dates
						$members_fees = $mf_model->get_all_fees_by_contract($contract->id, [$mf_model::ACTIVATION_STATE_PRESENT, $mf_model::ACTIVATION_STATE_FUTURE, $mf_model::ACTIVATION_STATE_PAST]);

						foreach($members_fees as $_mf)
						{
							$mf = new Members_fee_Model($_mf->id);

							if(!$mf->deactivation_date || strtotime($mf->deactivation_date) > strtotime($contract->end_date))
							{
								status::error('End date of the %s is later than the end date of the amendment.', null, true, 
									array(html::anchor('members_fees/show/'.$mf->id, __('assigned tarif'))));
								throw new Exception();
							}
						}
					}

					$contract->save_throwable();
					$contract->transaction_commit();

					if($contract->contract_id)
						status::success('Amendment has been successfully updated.');
					else
						status::success('Contract has been successfully updated.');
					$this->redirect(Path::instance()->previous());
				}
			}
			catch (Exception $e)
			{
				$contract->transaction_rollback();
				status::error('Error - cannot update contract.');
			}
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
	 * Deletes given contract
	 * 
	 * @author Michal Kliment
	 * @param integer $contract_id
	 */
	public function terminate($contract_id = NULL)
	{
		// bad parameter
		if (!$contract_id)
			Controller::warning (PARAMETER);
		
		$contract = new Contract_Model($contract_id);
		
		// record doesn't exist
		if (!$contract->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_edit('Contracts_Controller', 'contract'))
			Controller::error(ACCESS);

		$form = new Forge();
	
		$form->date('end_date')
			->value(strtotime($contract->end_date))
			->label(__('Future contract end date'))
			->rules('required');

		$form->checkbox('auto_update_amendments')
			->checked(true)
			->label('Automatically update assigned amendments and tarifs')
			->disabled('disabled')
			->help(help::hint('auto_update_amendments_end_date'));
		
		$form->submit('Submit');
		
		try
		{
			if ($form->validate())
			{
				$form_data = $form->as_array();

				$contract->transaction_start();

				$mf_model = new Members_fee_Model();

				$end_date = $form_data['end_date'];

				if(!$end_date || $end_date < strtotime($contract->start_date))
				{
					$form->end_date->add_error('required', __('End date cannot be lower than start date %s.', [$contract->start_date]));
				}
				else
				{
					$end_date = date('Y-m-d', $end_date);

					$total_amendments = $total_fees = 0;

					// Find all assigned ammendments and check their end date
					$amendments = $contract->get_all_assigned_amendments();

					foreach($amendments as $amendment)
					{
						$t = $amendment->end_date;
						$original_end_date = $amendment->duration > 0 ? date("Y-m-d", strtotime('+'.$amendment->duration.'months', strtotime('-1 day', strtotime($amendment->start_date)))) : $amendment->end_date;

						if(!$original_end_date || strtotime($original_end_date) > strtotime($end_date) || 
							!$amendment->duration)
						{
							$amendment->end_date = $end_date;
						}
						else 
						{
							$amendment->end_date = $original_end_date;
						}

						$total_amendments += $amendment->end_date !== $t ? 1 : 0;

						$amendment->auto_switch_to_indefinite = 0;
						$amendment->save_throwable();
					}

					// Find all active assigned tarifs and update their end dates
					$members_fees = $mf_model->get_all_fees_by_contract($contract->id, [$mf_model::ACTIVATION_STATE_PRESENT, $mf_model::ACTIVATION_STATE_FUTURE, $mf_model::ACTIVATION_STATE_PAST]);

					foreach($members_fees as $_mf)
					{
						$mf = new Members_fee_Model($_mf->id);
						$t = $mf->deactivation_date;

						if(!$mf->deactivation_date || strtotime($mf->deactivation_date) > strtotime($end_date))
						{
							$mf->deactivation_date = $end_date;
						}
						
						$total_fees += $mf->deactivation_date !== $t ? 1 : 0;

						$mf->save_throwable();
					}

					// Change end date for contract
					$contract->end_date = $end_date;
					$contract->duration = $contract->duration ? $contract->duration : date::diff_month($end_date, $contract->start_date);
					$contract->auto_switch_to_indefinite = 0;
					$contract->save_throwable();
				}

				$contract->transaction_commit();
				status::success(__('Contract has been successfully terminated.') . " " . 
					__("In total %s amendment(s) and %s fee(s) were updated.", [$total_amendments, $total_fees]));
				status::warning(__('Auto-switch to indefinite period was automatically disabled.'));
				$this->redirect('contracts/show/'.$contract->id);
			}
		}
		catch (Exception $e)
		{
			$contract->transaction_rollback();
			status::error('Error - Cannot terminate contract.');
		}

		$title = __('Terminate contract');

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
				->disable_translation()
				->link('contracts/show/'.$contract->id, $contract,
						$this->acl_check_view('Contracts_Controller', 'contract', $contract->member_id))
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
	 * Callback function to validate start date of amendment
	 *
	 * @author David Raška
	 * @param type $input
	 */
	public function valid_end_date ($input = NULL)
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

		if (!$contract->auto_switch_to_indefinite && strtotime($_POST['end_date']) > strtotime($contract->end_date))
		{
			$input->add_error('required', __('Amendment end date cannot be after contract end date.'));
		}
	}

	const AMENDMENT_IP_ESTABLISH = 1;
	const AMENDMENT_IP_CANCEL = 2;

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
                
		$template_types = $contract->get_valid_templates();
		$form_contracts = [];
		
		foreach($template_types as $tt)
		{
			$form_contracts[$tt] = __(Contract_Model::$enum_template_types[$tt]);
		}
		
		if(empty($form_contracts))
		{
			status::error(__('Cannot export contract/amendment.') . " " . __("No applicable contract template found based on contract assigned tariffs."));
			$this->redirect(Path::instance()->previous());
		}

		$form_contracts = [
			null => '--- ' . __('Select template') .' ---'
		] + $form_contracts;

		// Fill missing OKU codes if any
		ORM::factory('members_fee')->fill_missing_oku_codes($contract->member_id);
		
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

		$oku_codes = $contract->get_assigned_oku_codes();

		if(!count($oku_codes) && $contract->contract_id) // Get parent contract OKU codes if no exists
		{
			$oku_codes = $contract->contract->get_assigned_oku_codes();
		}
		
		$form_oku = [];

		foreach($oku_codes as $oku)
		{
			$form_oku[$oku->oku_code] = $oku->description; 
		}

		$form_oku = [
			null => '--- ' . __('Select tariff') .' ---'
		] + $form_oku;

		if(count($form_oku) > 1)
			$form->dropdown('oku')
				->label('Tariff')
				->options($form_oku)
				->rules('required');

		if($contract->type == Contract_Model::TYPE_AMENDMENT_PUBLIC_IP)
		{
			$form->dropdown('amendment_type')
				->label('Amendment type')
				->options(array
				(
					self::AMENDMENT_IP_ESTABLISH => __('Establishing a public address'),
					self::AMENDMENT_IP_CANCEL => __('Cancellation of a public address')
				))
				->rules('required');
		}

		$form->submit('Do export');

		if ($form->validate())
		{
			$form_data = $form->as_array();

			$is_ok = True;

			if(isset($form_data['oku']))
				$suffix = '/' . $form_data['oku'];
			else
				$suffix = '/0';

			if($contract->type == Contract_Model::TYPE_AMENDMENT_PUBLIC_IP && $form_data['amendment_type'] == self::AMENDMENT_IP_CANCEL)
			{
				if(strtotime($contract->end_date) > strtotime('+2 years'))
				{
					status::error('First, set a valid amendment end date.');
					$is_ok = False;
				}

				$suffix .= '/' . self::AMENDMENT_IP_CANCEL;
			}

			if($contract->type != Contract_Model::TYPE_CONTRACT && $form_data['template'] == Contract_Model::TEMPLATE_TYPE_CONTRACT_TERMINATION)
			{
				status::error('Contract termination template cannot be applied to amendments.');
				$is_ok = False;
			}

			if($contract->type == Contract_Model::TYPE_CONTRACT && $form_data['template'] == Contract_Model::TEMPLATE_TYPE_CONTRACT_TERMINATION && 
				(!$contract->end_date || $contract->end_date > date('Y-m-d', strtotime('+1 year')) || $contract->auto_switch_to_indefinite))
			{
				status::error('First, plan a contract end date.');
				$is_ok = False;
			}
		
			if($is_ok)
				$this->redirect('export/contract_' . $form_data['type'] . '/' . Contract_Model::$templates[$form_data['template']] . '/' . $contract_id . $suffix);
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

