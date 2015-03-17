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
 * VoIP controller.
 * Accounts and calls are managed by Voip_factory from remote server.
 *
 * @author  Sevcik Roman, Jan Dubina
 * @package Controller
 */
class VoIP_Controller extends Controller
{
	/**
	 * Only check whether is VoIP enabled
	 * 
	 * @author Michal Kliment
	 */
	public function __construct()
	{
	    parent::__construct();
	    
	    // voip is not enabled, quit
	    if (!Settings::get('voip_enabled'))
			Controller::error(ACCESS);
	}
    
	/**
	 * Redirects to show all
	 */
	public function index()
	{
		url::redirect('voip/show_all');
	}

	/**
	 * Shows all VOIP
	 *
	 * @param type $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param type $page_word
	 * @param type $page 
	 */
	public function show_all(
			$limit_results = 100, $order_by = 'member_id', $order_by_direction = 'asc',
			$page_word = null, $page = 1)
	{
		if (!$this->acl_check_view('VoIP_Controller', 'voip'))
			Controller::error(ACCESS);
		
		// get new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');
		
		// parameters control
		$allowed_order_type = array('member_id', 'provider', 'comments_count');
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'member_id';
		
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';

		$filter_form = self::create_filter_form();
		
		$model_voip_sip = new Voip_sip_Model();
		$total_voip_sip = $model_voip_sip->count_all_records_grouped_by_member($filter_form->as_sql());
		
		if (($sql_offset = ($page - 1) * $limit_results) > $total_voip_sip)
			$sql_offset = 0;

		$all_voip_sip = $model_voip_sip->get_all_records_grouped_by_member(
											$sql_offset, (int) $limit_results, 
											$order_by, $order_by_direction, 
											$filter_form->as_sql()
		);

		$headline = __('VoIP');
		
		$grid = new Grid('voip', $headline, array
		(
			'use_paginator'				=> true,
			'use_selector'				=> true,
			'current'					=> $limit_results,
			'selector_increace'			=> 100,
			'selector_min'				=> 100,
			'selector_max_multiplier'	=> 10,
			'base_url'					=> Config::get('lang') . '/voip/show_all/'
										. $limit_results . '/' . $order_by . '/'
										. $order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> $total_voip_sip,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));
		
		$grid->callback_field('locked')
				->label('State')
				->order(false)
				->callback(array($this, 'locked'))
				->class('center');
		
		$grid->order_link_field('member_id')
				->link('members/show', 'mname')
				->label('Member');
		
		$grid->order_callback_field('provider')
				->callback('callback::voip_provider_field');
		
		$grid->order_callback_field('comments')
				->label('Phone numbers count')
				->callback('callback::comments_field');
		
		$actions = $grid->grouped_action_field();
		
		$actions->add_action()
					->icon_action('show')
					->url('voip/show');
		
		$grid->datasource($all_voip_sip);
		
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $headline;
		$view->content = $grid;
		$view->render(TRUE);
	}

	/**
	 * Shows members VOIP accounts
	 *
	 * @param integer $member_id
	 */
	public function show_by_member($member_id = null)
	{
		if (!$member_id || !is_numeric($member_id))
			Controller::error (PARAMETER);
		
		$member = new Member_Model($member_id);
		
		if (!$member || !$member->id)
			Controller::error (RECORD);
		
		if (!$this->acl_check_view('VoIP_Controller', 'voip', $member->id))
			Controller::error(ACCESS);
		
		$voip_sip_model = new Voip_sip_Model();
		$voip_accounts = $voip_sip_model->get_members_records_grouped_by_provider($member->id);
		
		$headline =__('VoIP accounts of member') . ' ' . $member->name;
		
		$grid = new Grid('voip', $headline, array
		(
			'use_paginator'				=> true,
			'use_selector'				=> true,
		));
		
		$grid->order_callback_field('provider')
				->callback('callback::voip_provider_field');
		
		$grid->order_callback_field('comments')
				->label('Phone numbers count')
				->callback('callback::comments_field');
		
		$actions = $grid->grouped_action_field();
		
		$actions->add_action()
					->icon_action('show')
					->url('voip/show');
		
		$grid->datasource($voip_accounts);
		
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller','members'))
				->link('members/show/' . $member->id,
						'ID ' . $member->id . ' - ' . $member->name,
						$this->acl_check_view('Members_Controller','members', $member->id))
				->text('VoIP accounts');
		
		$view = new View('main');
		$view->title = __('VoIP accounts of member');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Show VOIP account
	 *
	 * @param integer $voip_sip_id
	 */
	public function show($voip_sip_id = NULL)
	{
		if (!$voip_sip_id)
			Controller::warning(PARAMETER);
		
		$voip = new Voip_sip_Model($voip_sip_id);
		
		if (!$voip->id)
			Controller::error(RECORD);
		
		$member = $voip->user->member;
		$provider = Voip_sip_Model::get_providers_name($voip->provider);
		
		//access rights
		if (!$this->acl_check_view('VoIP_Controller', 'voip', $member->id))
			Controller::error(ACCESS);

		//get voip driver
		try
		{
			$factory = Voip_Factory::factory($provider);
		}
		catch (InvalidArgumentException $e)
		{
			status::error(__('Error - VoIP not enabled'));
			url::redirect('members/show/' . $member->id);
		}

		//test connection
		if (!$factory->test_conn())
		{
			status::error('Connection to voip exchange has failed.');
			url::redirect('members/show/' . $member->id);
		}
		
		//get voip account
		$voip_account = $factory->get_account($member->id);
		
		if ($voip_account === false)
		{
			status::error(__('Failed to retrieve data from web service.') . ' ' . 
							__('Error') . ' - ' . $factory->get_error() );
			url::redirect('members/show/' . $member->id);
		}
		
		//get all phone numbers for account
		$voip_sip_model = new Voip_sip_Model();
		$voip_numbers = $voip_sip_model->get_all_record_by_member_limited($member->id, 
																			$voip->provider);
		
		$grid = new Grid('voip', null, array
		(
			'use_paginator'				=> false,
			'use_selector'				=> false
		));
		
		$grid->field('phone_number');
		
		$grid->link_field('user_id')
				->link('users/show', 'user_name')
				->label('User');
		
		$actions = $grid->grouped_action_field();
		
		$actions->add_action()
				->icon_action('show')
				->url('voip/show_number_details');
		
		$grid->datasource($voip_numbers);

		//links
		$links = array(
						html::anchor(
							'voip_calls/show_by_member/' . $member->id . '/' . 
							$voip->provider, 
							__('Show list of calls')
						)
		);
		
		//if member has any prepaid voip numbers add "recharge credit" link 
		if (Voip_Factory::has_prepaid_member($member->id))
		{
			$account = ORM::factory('account')
							->where('member_id', $member->id)
							->where('account_attribute_id', Account_attribute_Model::CREDIT)
							->find();

			$links[] = html::anchor(
						'transfers/add_voip/' . $account->id, 
						__('Recharge VoIP credit')
					);
		}
		
		$links = implode('&nbsp;|&nbsp;', $links);
		
		//breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('voip/show_all', 'VoIP',
						$this->acl_check_view('VoIP_Controller', 'voip'))
				->text(__('VoIP account') . ' - ' . $member->name);
		
		$view = new View('main');
		$view->title = __('Show VoIP account');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('voip/show');
		$view->content->headline = $provider . ' ' . __('VoIP account') . ' - ' . 
									$member->name;
		$view->content->member = $member;
		$view->content->provider = $voip->provider;
		$view->content->account = $voip_account;
		$view->content->grid = $grid;
		$view->content->links = $links;
		$view->render(true);
	}

	/**
	 * Show details for phone number
	 *
	 * @param integer $voip_sip_id 
	 */
	public function show_number_details($voip_sip_id = NULL)
	{
		if (!$voip_sip_id)
			Controller::warning(PARAMETER);
		
		$voip = new Voip_sip_Model($voip_sip_id);
		
		if (!$voip->id)
			Controller::error(RECORD);
		
		$user = $voip->user;
		
		//access rights
		if (!$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
			Controller::error(ACCESS);
		
		//links for list of calls and price list
		$links = array(
						html::anchor('voip_calls/show_by_user/' . $user->id, 
										__('Show list of calls')
						),
						html::anchor('voip/show_price_list/' . $voip->id, 
										__('Show price list'),
										array(
												'title' => __('Show price list'), 
												'class' => 'popup_link'
										)
						)
		);
		
		$links = implode(' | ', $links);

		//get voip driver
		try 
		{
			$factory = Voip_Factory::factory(Voip_sip_Model::get_providers_name($voip->provider));
		}
		catch (InvalidArgumentException $e)
		{
			status::error(__('Error - VoIP not enabled'));
			url::redirect('users/show/' . $user->id);
		}
		
		//test connection
		if (!$factory->test_conn())
		{
			status::error('Connection to voip exchange has failed.');
			url::redirect('users/show/' . $user->id);
		}
		
		//get details for phone number
		$ndetails = $factory->get_number_detail($voip->name);

		if ($ndetails === false)
		{
			status::error(__('Failed to retrieve data from web service.') . ' ' . 
							__('Error') . ' - ' . $factory->get_error() );
			url::redirect('users/show/' . $user->id);
		}

		//breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('voip/show_all', 'VoIP',
						$this->acl_check_view('VoIP_Controller', 'voip'))
				->link('voip/show/' . $voip_sip_id, 
						__('VoIP account') . ' - ' . $user->member->name,
						$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
				->text(__('Details of number') . ' ' . $voip->name);
		
		$view = new View('main');
		$view->title = __('Show details of VoIP number');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('voip/show_number_details');
		$view->content->headline = __('Details of number') . ' ' . $voip->name . 
									' (' . $user->name . ' ' . $user->surname . ')';
		$view->content->links = $links;
		$view->content->voip = $voip;
		$view->content->ndetails = $ndetails;
		$view->render(true);
	}
	
	/**
	 * Show price list
	 *
	 * @param integer $voip_sip_id 
	 */
	public function show_price_list($voip_sip_id = NULL)
	{
		if (!$voip_sip_id)
			Controller::warning(PARAMETER);
		
		$voip = new Voip_sip_Model($voip_sip_id);
		
		if (!$voip->id)
			Controller::error(RECORD);
		
		$user = $voip->user;
		
		//access rights
		if (!$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
			Controller::error(ACCESS);
		
		//get voip driver
		try 
		{
			$factory = Voip_Factory::factory(Voip_sip_Model::get_providers_name($voip->provider));
		}
		catch (InvalidArgumentException $e)
		{
			status::error(__('Error - VoIP not enabled'));
			url::redirect('users/show/' . $user->id);
		}
			
		//test connection
		if (!$factory->test_conn())
		{
			status::error('Connection to voip exchange has failed.');
			url::redirect('users/show/' . $user->id);
		}
		
		// prices of calls
		$fixed_price = null;
		$cellphone_price = null;
		$voip_prices = array();

		if (Settings::get('voip_tariff_fixed'))
		{
			$fixed_price = $factory->get_price_of_minute_call(
					$voip->name, Settings::get('voip_tariff_fixed')
			);
		}

		if (Settings::get('voip_tariff_cellphone'))
		{
			$cellphone_price = $factory->get_price_of_minute_call(
					$voip->name, Settings::get('voip_tariff_cellphone')
			);
		}
		
		//check price for voip providers
		foreach (Voip_sip_Model::get_providers() as $provider)
		{
			$number = Settings::get('voip_tariff_' . strtolower($provider));
			
			if (!empty($number))
				$voip_prices[$provider] = $factory->get_price_of_minute_call($voip->name, $number);
		}

		//breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('voip/show_all', 'VoIP',
						$this->acl_check_view('VoIP_Controller', 'voip'))
				->link('voip/show/' . $voip->id, 
						__('VoIP account') . ' - ' . $user->member->name,
						$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
				->link('voip/show_number_details/' . $voip->id,
						__('Details of number') . ' ' . $voip->name,
						$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
				->text('Price list');
		
		$view = new View('main');
		$view->title = __('Show price list');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('voip/show_price_list');
		$view->content->headline = __('Price list') . ' - ' . $voip->name . ' (' . 
									$user->name . ' ' . $user->surname . ')';
		$view->content->voip = $voip;
		$view->content->fixed_price = $fixed_price;
		$view->content->cellphone_price = $cellphone_price;
		$view->content->voip_prices = $voip_prices;
		$view->render(true);
	}
	
	/**
	 * Show connection test result for all providers
	 */
	public function show_connection_test()
	{
		//access rights
		if (!$this->acl_check_view('VoIP_Controller', 'voip'))
			Controller::error(ACCESS);
		
		//get providers array
		$providers = Voip_sip_Model::get_providers();
		
		//breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('settings/voip', 'VoIP settings',
						$this->acl_check_edit('Settings_Controller', 'voip_settings'))
				->text('Test connection');
		
		$view = new View('main');
		$view->title = __('Test connection');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('voip/show_connection_test');
		$view->content->headline = __('Test connection');
		$view->content->providers = $providers;
		$view->render(true);
	}
	
	/**
	 * Changes password
	 *
	 * @param integer $voip_sip_id 
	 */
	public function change_password($voip_sip_id = NULL)
	{
		if (!$voip_sip_id)
			Controller::warning(PARAMETER);
		
		$voip = new Voip_sip_Model($voip_sip_id);
		
		if (!$voip->id)
			Controller::error(RECORD);
		
		$user = $voip->user;
		
		//access rights
		if (!$this->acl_check_edit('VoIP_Controller', 'voip_password', $user->member_id))
			Controller::error(ACCESS);
		
		$form = new Forge('voip/change_password/' . $voip->id);
		
		$form->password('password')
				->label(__('New password') . ':')
				->rules('required|length[6,20]');
		
		$form->password('confirm_password')
				->label(__('Confirm new password') . ':')
				->rules('required|length[6,20]')
				->matches($form->password);
		
		$form->submit('Change');

		if ($form->validate())
		{
			$form_data = $form->as_array(FALSE);
			
			//get voip factory
			try
			{
				$factory = Voip_Factory::factory(Voip_sip_Model::get_providers_name($voip->provider));
			}
			catch (InvalidArgumentException $e)
			{
				status::error(__('Error - VoIP not enabled'));
				url::redirect('voip/show_number_details/' . $voip->id);
			}

			//test connection to voip exchange
			if (!$factory->test_conn())
			{
				status::error('Connection to voip exchange has failed.');
				url::redirect('voip/show_number_details/' . $voip->id);
			}
			
			//change password
			if ($factory->change_password($voip->name, $form_data['password']))
			{
				status::success('Password has been successfully changed.');
			}
			else
			{
				status::error('Error - cant change password.');
			}

			url::redirect('voip/show_number_details/' . $voip->id);
		}
		else
		{
			//breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
				->link('voip/show_all', 'VoIP',
						$this->acl_check_view('VoIP_Controller', 'voip'))
				->link('voip/show/' . $voip->id, 
						__('VoIP account') . ' - ' . $user->member->name,
						$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
				->link('voip/show_number_details/' . $voip->id,
						__('Details of number') . ' ' . $voip->name,
						$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
				->text('Change password');
			
			$view = new View('main');
			$view->title = __('Change password');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Password for VoIP account');
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Changes voice forwarding
	 *
	 * @param integer $voip_sip_id 
	 */
	public function change_voice_forwarding($voip_sip_id = NULL)
	{
		if (!$voip_sip_id)
			Controller::warning(PARAMETER);
		
		$voip = new Voip_sip_Model($voip_sip_id);
		
		if (!$voip->id || 
				!Voip_Factory::has_voice_forwarding(Voip_sip_Model::get_providers_name($voip->provider)))
			Controller::error(RECORD);
		
		$user = $voip->user;
		
		//access rights
		if (!$this->acl_check_edit('VoIP_Controller', 'voip_forwarding', $user->member_id))
			Controller::error(ACCESS);
		
		//get voip factory
		try
		{
			$factory = Voip_Factory::factory(Voip_sip_Model::get_providers_name($voip->provider));
		}
		catch (InvalidArgumentException $e)
		{
			status::error(__('Error - VoIP not enabled'));
			url::redirect('voip/show_number_details/' . $voip->id);
		}
		
		//test connection to voip exchange
		if (!$factory->test_conn())
		{
			status::error('Connection to voip exchange has failed.');
			url::redirect('voip/show_number_details/' . $voip->id);
		}
		
		//get details for number to fill form with default values
		$ndetails = $factory->get_number_detail($voip->name);
		
		if (!$ndetails || !isset($ndetails['voice_fwd_ext']))
		{
			status::error('Connection to voip exchange has failed.');
			url::redirect('voip/show_number_details/' . $voip->id);
		}
		
		//form
		$form = new Forge('voip/change_voice_forwarding/' . $voip->id);
		
		$form->dropdown('type_permanent')
				->label('Permanent forwarding')
				->options(Voip_sip_Model::get_fwd_types())
				->selected($ndetails['voice_fwd_ext']['type_permanent'])
				->style('width:200px');
		
		$form->input('num_permanent')
				->label('Phone number for forwarding')
				->value(phone::get_phone_number($ndetails['voice_fwd_ext']['num_permanent']))
				->rules('valid_phone');
		
		$form->dropdown('type_unreachable')
				->label('Forwarding when unreachable')
				->options(Voip_sip_Model::get_fwd_types())
				->selected($ndetails['voice_fwd_ext']['type_unreachable'])
				->style('width:200px');
		
		$form->input('num_unreachable')
				->label('Phone number for forwarding')
				->value(phone::get_phone_number($ndetails['voice_fwd_ext']['num_unreachable']))
				->rules('valid_phone');
		
		$form->input('delay')
				->label('Delay')
				->value($ndetails['voice_fwd_ext']['delay'])
				->rules('valid_numeric');
		
		$form->dropdown('type_busy')
				->label('Forwarding when busy')
				->options(Voip_sip_Model::get_fwd_types())
				->selected($ndetails['voice_fwd_ext']['type_busy'])
				->style('width:200px');
		
		$form->input('num_busy')
				->label('Phone number for forwarding')
				->value(phone::get_phone_number($ndetails['voice_fwd_ext']['num_busy']))
				->rules('valid_phone');
		
		$form->submit('Change');

		if ($form->validate())
		{
			$form_data = $form->as_array(FALSE);

			if ($factory->change_voice_forwarding(
							$voip->name, $form_data['type_permanent'], 
							$form_data['type_unreachable'], $form_data['type_busy'], 
							$form_data['num_permanent'], $form_data['num_unreachable'], 
							$form_data['num_busy'], $form_data['delay']))
			{
				status::success('Voice forwarding has been successfully changed.');
			}
			else
			{
				status::error('Error - cannot change voice forwarding.');
			}

			url::redirect('voip/show_number_details/' . $voip->id);
		}
		else
		{
			//breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
				->link('voip/show_all', 'VoIP',
						$this->acl_check_view('VoIP_Controller', 'voip'))
				->link('voip/show/' . $voip->id, 
						__('VoIP account') . ' - ' . $user->member->name,
						$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
				->link('voip/show_number_details/' . $voip->id,
						__('Details of number') . ' ' . $voip->name,
						$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
				->text('Change voice forwarding');
			
			$view = new View('main');
			$view->title = __('Change voice forwarding');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Voice forwarding');
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}
	
	/**
	 * Edits voicemail
	 *
	 * @param integer $voip_sip_id 
	 */
	public function edit_voicemail($voip_sip_id = NULL)
	{
		if (!$voip_sip_id)
			Controller::warning(PARAMETER);
		
		$voip = new Voip_sip_Model($voip_sip_id);
		
		if (!$voip->id)
			Controller::error(RECORD);
		
		$user = $voip->user;
		
		//access rights
		if (!$this->acl_check_edit('VoIP_Controller', 'voip_voicemail', $user->member_id))
			Controller::error(ACCESS);

		$provider = Voip_sip_Model::get_providers_name($voip->provider);
		
		//is voicemail password protected?
		$has_pwd = Voip_Factory::has_voicemail_password($provider);
		
		//is it possible to deactivate voicemail?
		$deactivation = Voip_Factory::has_voicemail_deactivation($provider);
		
		//get voip factory
		try
		{
			$factory = Voip_Factory::factory($provider);
		}
		catch (InvalidArgumentException $e)
		{
			status::error(__('Error - VoIP not enabled'));
			url::redirect('voip/show_number_details/' . $voip->id);
		}
		
		//test connection to voip exchange
		if (!$factory->test_conn())
		{
			status::error('Connection to voip exchange has failed.');
			url::redirect('voip/show_number_details/' . $voip->id);
		}
		
		//get details for number to fill form with default values
		$ndetails = $factory->get_number_detail($voip->name);
		
		if (!$ndetails)
		{
			status::error('Connection to voip exchange has failed.');
			url::redirect('voip/show_number_details/' . $voip->id);
		}
		
		//form
		$form = new Forge('voip/edit_voicemail/' . $voip->id);
		
		if ($deactivation)
		{
			$form->dropdown('active')
				->label('Active')
				->rules('required')
				->options(arr::bool())
				->selected($ndetails['voicemail_status']);
		}
		
		$rules_email = $deactivation ? 'valid_email' : 'required|valid_email';
		
		$form->input('email')
				->label('Email')
				->rules($rules_email)
				->value($ndetails['voicemail_email']);
		
		if ($has_pwd)
		{
			$form->password('password')
					->label(__('New password') . ':')
					->rules('length[4,4]|valid_digit');

			$form->password('confirm_password')
					->label(__('Confirm new password') . ':')
					->rules('length[4,4]|valid_digit')
					->matches($form->password);
		}
		
		$form->submit('Change');

		if ($form->validate())
		{
			$form_data = $form->as_array(FALSE);

			$password = $has_pwd ? $form_data['password'] : null;
			$active = $deactivation ? $form_data['active'] : null;
			
			if ($factory->edit_voicemail($voip->name, $active, $form_data['email'], $password))
			{
				status::success('Voicemail has been successfully updated.');
			}
			else
			{
				status::error('Error - cannot change voicemail.');
			}

			url::redirect('voip/show_number_details/' . $voip->id);
		}
		else
		{
			//breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
				->link('voip/show_all', 'VoIP',
						$this->acl_check_view('VoIP_Controller', 'voip'))
				->link('voip/show/' . $voip->id, 
						__('VoIP account') . ' - ' . $user->member->name,
						$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
				->link('voip/show_number_details/' . $voip->id,
						__('Details of number') . ' ' . $voip->name,
						$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
				->text('Update voicemail');
			
			$view = new View('main');
			$view->title = __('Update voicemail');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Update voicemail');
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Changes member limit
	 *
	 * @param integer $member_id 
	 */
	public function change_member_limit($member_id = NULL, $provider = null)
	{
		if (!$member_id || !is_numeric($member_id))
			Controller::warning(PARAMETER);

		//access rights
		if (!$this->acl_check_edit('VoIP_Controller', 'voip_password', $member_id))
			Controller::error(ACCESS);

		$member = new Member_Model($member_id);

		if (!$member->id)
			Controller::error(RECORD);

		//get all members providers
		$voip_model = new Voip_sip_Model();
		$providers = $voip_model->get_members_providers($member->id);
		
		//check if one of them supports account limits
		if (!array_key_exists($provider, $providers))
		{
			$provider = null;
			$arr_providers = array();

			foreach ($providers as $p)
				if (Voip_Factory::has_account_limit(Voip_sip_Model::get_providers_name ($p)))
					$arr_providers[$p] = Voip_sip_Model::get_providers_name ($p);

			if (count($arr_providers) == 0)
				Controller::error (PARAMETER);
		}

		//form
		$form = new Forge('voip/change_member_limit/' . $member_id);
		
		//if member has more providers supporting account limits
		if (empty($provider))
		{
			$form->dropdown('provider')
					->rules('required')
					->options($arr_providers);
		}
		
		$form->input('limit')
				->rules('length[1,6]|valid_digit')
				->callback(array($this, 'valid_limit'));

		$form->submit('Change');

		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			if (empty($provider))
				$provider = $form_data['provider'];
			
			//get voip factory
			try
			{
				$factory = Voip_Factory::factory(Voip_sip_Model::get_provider($provider));
			}
			catch (InvalidArgumentException $e)
			{
				status::error(__('Error - VoIP not enabled'));
				url::redirect('members/show/' . $member->id);
			}
			
			//test connection to voip exchange
			if (!$factory->test_conn())
			{
				status::error('Connection to voip exchange has failed.');
				url::redirect('members/show/' . $member->id);
			}
			
			//change limit
			if ($factory->change_account_limit($member->id, $form_data['limit']))
			{
				status::success('Limit has been successfully changed.');
			}
			else
			{
				status::error('Error - cant change limit.');
			}

			url::redirect('members/show/' . $member->id);
		}
		else
		{
			// breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members'))
					->disable_translation()
					->link('members/show/'.$member->id,
							"ID $member->id - $member->name",
							$this->acl_check_view(
									'Members_Controller', 'members', $member->id
							)
					)
					->enable_translation()
					->text('Change member limit');

			$view = new View('main');
			$view->title = __('Change member limit');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = 'VoIP' . __('Limit of member');
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}
	
	/**
	 * Adds VoIP for user
	 *
	 * @param integer $user_id 
	 */
	public function add($user_id = NULL)
	{
		if (!$user_id || !is_numeric($user_id))
			Controller::warning(PARAMETER);

		$user = new User_Model($user_id);
		
		if (!$user->id)
			Controller::error(RECORD);
		
		//access rights
		if (!$this->acl_check_new('VoIP_Controller', 'voip'))
			Controller::error(ACCESS);

		if (count($user->voip_sips) != 0)
		{
			status::error('This user has already assigned VoIP number.');
			url::redirect('users/show/' . $user->id);
		}
		
		//get member
		$member = $user->member;
		
		//form
		$form = new Forge();
		
		$form->dropdown('provider')
				->options(Voip_sip_Model::get_providers())
				->rules('required')
				->style('width: 200px');
		
		$form->dropdown('number')
				->options(array())
				->rules('required')
				->style('width: 200px');
		
		$form->dropdown('type')
				->options(array())
				->rules('required')
				->style('width: 200px');
		
		$form->dropdown('fee_id')
				->label('Fee')
				->options(array())
				->style('width: 200px')
				->callback(array($this, 'valid_fee'));
		
		$form->date('from')
				->label('Date from')
				->callback(array($this, 'valid_date_from'));
		
		$form->date('to')
				->label('Date to')
				->callback(array($this, 'valid_date_to'));
		
		$form->dropdown('period')
				->label('Invoicing period')
				->options(Members_fee_Model::get_invoicing_periods())
				->style('width: 200px');

		$form->submit('Save');

		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			//get voip factory
			try
			{
				$factory = Voip_Factory::factory(
							Voip_sip_Model::get_providers_name($form_data['provider'])
				);
			}
			catch (InvalidArgumentException $e)
			{
				status::error(__('Error - VoIP not enabled'));
				url::redirect('members/show/' . $member->id);
			}
			
			//test connection to voip exchange
			if (!$factory->test_conn())
			{
				status::error('Connection to voip exchange has failed.');
				url::redirect('members/show/' . $member->id);
			}
			
			//create voip
			$result = $factory->create_voip(
									$user->id, $form_data['number'], 
									$form_data['type'], $form_data['fee_id'], 
									$form_data['from'], $form_data['to'], 
									$form_data['period']
					);
			
			if (!$result)
			{
				status::error('Error - cannot add VoIP account.');
				url::redirect('users/show/' . $user->id);
			}

			status::success('VoIP account has been successfully added.');
			url::redirect('users/show/' . $user->id);
		}
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->link('members/show/'.$user->member->id,
						'ID ' . $user->member->id . ' - ' . $user->member->name,
						$this->acl_check_view(
								'Members_Controller', 'members', $user->member->id
						)
				)
				->text('Add VoIP account');


		$view = new View('main');
		$view->title = __('Add VoIP account');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = __('Add VoIP account');
		$view->content->form = $form->html();
		$view->render(TRUE);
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
		$filter_form = new Filter_form('vs');
		
		$filter_form->add('member_id')
				->type('number');
		
		$filter_form->add('mname')
				->label('Member')
				->callback('json/voip_member_names');
		
		$filter_form->add('provider')
					->type('select')
					->values(Voip_sip_Model::get_providers());
		
		return $filter_form;
	}
	
	///////////////////////////////////////////////////////////////////////////
	/// Callbacks /////////////////////////////////////////////////////////////
	///////////////////////////////////////////////////////////////////////////

	/**
	 * Function validates amount of limit.
	 * 
	 * @param object $input
	 */
	public function valid_limit($input = NULL)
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
	 * Function validates fee field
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
			
		if ($this->input->post('type') == Voip_Factory::POSTPAID && $input->value == '')
		{
			$input->add_error('required', __('This information is required.'));
		}
	}

	/**
	 * Function validates date from field.
	 * 
	 * @param object $input
	 */
	public function valid_date_from($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		if ($this->input->post('type') == Voip_Factory::PREPAID)
			return;
		
		$date_format = date('Y-m-d',$input->value);
		
		if (!valid::date_string($date_format))
		{
			$input->add_error('required', __('Wrong date format'));
		}
		
		$fee = new Fee_Model($this->input->post('fee_id'));
		
		if ($fee->id && $fee->from >= $date_format)
			$input->add_error('required', __('Date must be in interval of fee.'));
	}
	
	/**
	 * Function validates date to field.
	 * 
	 * @param object $input
	 */
	public function valid_date_to($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		if ($this->input->post('type') == Voip_Factory::PREPAID)
			return;
		
		$date_format = date('Y-m-d',$input->value);
		
		if (!valid::date_string($date_format))
		{
			$input->add_error('required', __('Wrong date format'));
		}
		
		$fee = new Fee_Model($this->input->post('fee_id'));
		
		if ($fee->id && $fee->to <= $date_format)
			$input->add_error('required', __('Date must be in interval of fee.'));
	}
	
	/**
	 * Locked state
	 *
	 * @param object $item
	 * @param string $name 
	 */
	protected static function locked($item, $name)
	{
		if ($item->locked == 1)
		{
			echo html::image(array
			(
				'src'	=> resource::state('locked'),
				'alt'	=> __('Account locked'),
				'title'	=> __('Account locked')
			));
		}
	}

	/**
	 * Phone registration status
	 *
	 * @param object $item
	 * @param string $name 
	 */
	protected static function regseconds($item, $name)
	{
		if (isset($item->provider) && 
				Voip_Factory::has_db_sync(Voip_sip_Model::get_providers_name($item->provider)))
		{
			if (( $item->regseconds - time()) > 1)
			{
				echo html::image(array
				(
					'src'	=> resource::state('active'),
					'alt'	=> __('Phone registration status') . ' - ' . __('Registered'),
					'title'	=> __('Phone registration status') . ' - ' . __('Registered')
				));
			}
			else
			{
				echo html::image(array
				(
					'src'	=> resource::state('inactive'),
					'alt'	=> __('Phone registration status') . ' - ' . __('Not registered'),
					'title'	=> __('Phone registration status') . ' - ' . __('Not registered')
				));
			}
		}
		else
			echo '';
	}
	
	/**
	 * Invoices VoIP services.
	 * 
	 * @author Jan Dubina
	 */
	public static function invoice_voip()
	{
		//get fees to invoice
		$members_fee_model = new Members_fee_Model();
		$members_fees = $members_fee_model->get_voip_fees_to_invoice();

		if ($members_fees->count() == 0)
			return;

		//get vat rate id
		$vat_rate_model = new Vat_rate_Model();
		$vat_rate_id = $vat_rate_model->get_active_vat_rate_id(
								date('Y-m-t', strtotime(date('Y-m-01') . '-1 months')),
								Vat_rate_Model::STANDARD_RATE
				);
		
		if (!$vat_rate_id)
			throw new Exception('VAT rates for this date do not exist');
		
		//get account assignment for fees
		$account_id = Settings::get('bookkeeping_account_voip');
		
		//get voip data for members
		$voip_data = array();
		$factories = array();
		$provider_fees = array();
		
		//get fee types for providers
		foreach (Voip_sip_Model::get_providers() as $id => $name)
		{
			$settings = Voip_Settings::factory($name);
			$settings->load_data(Settings::get('voip_settings_' . strtolower($name)));
			
			if (!empty($settings->fee))
				$provider_fees[$settings->fee] = $name;
		}
		
		foreach ($members_fees as $fee)
		{
			$data = new stdClass();
			
			//get dates for invoicing period
			$inv_dates = date::invoicing_interval_dates($fee->invoicing_type, $fee->invoicing_period);

			//get amount to invoice and string for invoicing period
			$data->fee_price = Members_fees_Controller::get_amount_to_invoice_todo($fee->id);
			$data->interval_string = date::invoicing_interval_string(
															$fee->invoicing_type, 
															$fee->invoicing_period
					);
			
			$provider = $provider_fees[$fee->type_id];
			
			if (!array_key_exists($provider, $factories))
			{
				//get voip factory
				try
				{
					$factories[$provider] = Voip_Factory::factory ($provider);
				}
				catch (InvalidArgumentException $e)
				{
					throw new Exception('Error - VoIP not enabled');
				}
				
				$factory = $factories[$provider];
				
				//test connection to voip exchange
				if (!$factory->test_conn())
					throw new Exception('Connection to voip exchange has failed.');

			}
			else
				$factory = $factories[$provider];
			
			$cost = $factory->get_account_cost($fee->member_id, $inv_dates['from'], $inv_dates['to']);
				
			if ($cost === false)
				throw new Exception('Connection to voip exchange has failed.');
			
			$data->price = $cost;
			$voip_data[$fee->id] = $data;
		}
			
		//prepare data for notifications
		if (Settings::get('notification_invoicing'))
		{
			$aro_group = new Aro_group_Model(Settings::get('notification_invoicing_group'));
			$users = $aro_group->get_aros();
			$auto_user_id = Settings::get('automatical_issuer');
			$month_year_string = __(date('F')) . ' ' . date('Y');
		}
		
		$invoice_model = new Invoice_Model();
		
		//create invoice for member fee
		try 
		{
			$invoice_model->transaction_start();
			
			foreach ($members_fees as $fee)
			{
				if (empty($voip_data[$fee->id]->fee_price) &&
						empty($voip_data[$fee->id]->price))
					continue;
				
				$invoice = Invoices_Controller::get_autogen_invoice_for_member_todo($fee->member_id);
				
				if (empty($invoice->account_id) && !empty($account_id))
					$invoice->account_id = $account_id;
				
				$invoice->save_throwable();
				
				if (!empty($voip_data[$fee->id]->fee_price))
				{
					//create an invoice item for the fee 
					$fee_item = new Invoice_item_Model();
					$fee_item->fee_id = $fee->fee_id;
					$fee_item->account_id = $account_id;
					$fee_item->name = $fee->name . 
											' (' . $voip_data[$fee->id]->interval_string . ')';
					$fee_item->quantity = 1;
					$fee_item->service = 1;
					$fee_item->price = $voip_data[$fee->id]->fee_price;
					$fee_item->vat_included = 0;
					$fee_item->vat_rate_id = $vat_rate_id;
					
					$fee_item->invoice_id = $invoice->id;
					$fee_item->save_throwable();
					
					Transfers_Controller::create_transfers_for_invoice_item($fee_item->id);
				}

				if (!empty($voip_data[$fee->id]->price))
				{
					//create an invoice item for the voip charge
					$charge_item = new Invoice_item_Model();
					$charge_item->account_id = $account_id;
					$charge_item->name = __('voip services charge') . 
											' (' . $voip_data[$fee->id]->interval_string . ')';
					$charge_item->quantity = 1;
					$charge_item->service = 1;
					$charge_item->price = $voip_data[$fee->id]->price;
					$charge_item->vat_included = 0;
					$charge_item->vat_rate_id = $vat_rate_id;
					
					$charge_item->invoice_id = $invoice->id;
					$charge_item->save_throwable();
					
					Transfers_Controller::create_transfers_for_invoice_item($charge_item->id);
				}

				Transfers_Controller::update_rounding_transfer_for_invoice($invoice->id);
			}


			//send notifications
			if (Settings::get('notification_invoicing'))
			{
				foreach ($users as $user)
				{
					Mail_message_Model::create(
							$auto_user_id, $user->id, 
							mail_message::format(
								'automatic_invoicing_subject', 
								array(__('VoIP'), $month_year_string)), 
							mail_message::format(
								'automatic_invoicing', 
								array(__('VoIP'), $month_year_string)), 
							1
					);
				}
			}
			
			$invoice_model->transaction_commit();
		} 
		catch (Exception $e) 
		{
			$invoice_model->transaction_rollback();
			throw new Exception('Error - cannot save data.');
		}
	}
	
	/**
	 * Prints provider's driver status
	 * 
	 * @author Jan Dubina
	 * @param integer $provider
	 */
	public function print_providers_status($provider)
	{
		// access control
		if (!$this->acl_check_view('VoIP_Controller', 'voip'))
			Controller::error(ACCESS);

		//is defined?
		try
		{
			$factory = Voip_Factory::factory(Voip_sip_Model::get_providers_name($provider));
		}
		catch (InvalidArgumentException $e)
		{
			echo '<span style="color:gray">' . __('Not found') . '</span>';
			return;
		}
		
		//successful
		if ($factory->test_conn())
			echo '<span style="color:green">' . __('OK') . '</span>';
		else
			echo '<span style="color:red">' . __('Failed') . '</span>';
	}
	
	/**
	 * Prints status for phone number
	 * 
	 * @author Jan Dubina
	 * @param integer $number
	 */
	public function print_status_for_number($number)
	{
		$voip = ORM::factory('voip_sip')->where('name', $number)->find();
		
		$user = new User_Model($voip->user_id);
		
		// access control
		if (!$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
			Controller::error(ACCESS);
		
		try
		{
			$factory = Voip_Factory::factory(Voip_sip_Model::get_providers_name($voip->provider));
		}
		catch (InvalidArgumentException $e)
		{
			echo '<span style="color:gray">' . __('Not found') . '</span>';
			return;
		}
		
		//successful
		if (!$factory->test_conn())
			echo '<span style="color:red">' . __('Connection failed') . '</span>';
		
		if ($factory->is_number_active($number))
			echo '<span style="color:green">' . __('OK') . '</span>';
		else
			echo '<span style="color:red">' . __('Not connected') . '</span>';
	}
}

