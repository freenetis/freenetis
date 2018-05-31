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
 * VoIP controller for calls.
 * Calls are managed by lbilling from remote server.
 *
 * @see Billing
 * @author  Sevcik Roman, Jan Dubina
 * @package Controller
 */
class VoIP_calls_Controller extends Controller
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
		Controller::error (ACCESS);
	}
    
	/**
	 * Redirects to show all
	 */	
	public function index()
	{
		url::redirect('voip_calls/show_all');
	}

	/**
	 * Shows VoIP calls by member
	 *
	 * @param integer $member_id
	 * @param integer $provider
	 * @param integer $from
	 * @param integer $to
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page 
	 */
	public function show_by_member(
			$member_id = null, $provider = null, $from = null, $to = null, 
			$limit_results = 100, $order_by = 'type', $order_by_direction = 'asc', 
			$page_word = null, $page = 1)
	{
		// parameter is wrong
		if (!$member_id || !is_numeric($member_id))
			Controller::warning(PARAMETER);

		$member = new Member_Model($member_id);

		// member doesn't exist
		if (!$member->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_view('VoIP_Controller', 'voip', $member->id))
			Controller::error(ACCESS);

		//provider must be set if member has voip numbers from different providers
		$voip_model = new Voip_sip_Model();
		$providers = $voip_model->get_members_providers($member->id);
		
		if (empty($providers))
			Controller::error(PARAMETER);
		else 
		{
			if (!in_array($provider, $providers))
				if (count($providers) == 1)
					$provider = $providers[0];
				else
					Controller::error (PARAMETER);	
		}
			
		// for searching in private contacts
		$arr_users = array();
		$user_id = NULL;
		if ($this->session->get('member_id') == $member->id)
		{
			// always searchs in logged user's private contacts
			$arr_users[] = $user_id = $this->session->get('user_id');

			// main user of member also see private contacts of other users of member
			if ($this->session->get('user_type') == User_Model::MAIN_USER)
			{
				$users = ORM::factory('user')->select('id')->where(array
						(
							'id !='		=> $this->session->get('user_id'),
							'member_id'	=> $this->session->get('member_id')
						))->find_all();
				
				foreach ($users as $user)
					$arr_users[] = $user->id;
			}
		}
		
		//get voip factory and test connection to web service
		try 
		{
			$factory = Voip_Factory::factory(Voip_sip_Model::get_providers_name($provider));
		}
		catch (InvalidArgumentException $e)
		{
			status::error(__('Error - VoIP not enabled'));
			url::redirect('voip/show_all');
		}

		if (!$factory->test_conn())
		{
			status::error(__('Connection to voip exchange has failed.'));
			url::redirect('voip/show_all');
		}

		//get options for dropdown menus
		$arr_interval = array(__('day'), __('week'), __('month'), __('custom'));
		
		$weeks = date::weeks();
		$arr_weeks = array();
		
		foreach ($weeks as $week)
		{
			$arr_weeks[] = $week->date_start . ' - ' . $week->date_end . ' (' . 
							$week->number . ')';
		}
		
		$months = date::months2();
		$arr_months = array();
		
		foreach ($months as $month)
		{
			$arr_months[] = __($month->month) . ' ' . $month->year;
		}
		
		//set default values
		$interval = 2;
		$date_day = time();
		$week = 0;
		$month = 1;
		$date_from = time();
		$date_to = time();
		
		//if from and to dates are set
		if (!empty($from) && !empty($to))
		{
			//get previous options selected in form
			//if dates are equal = day
			if ($from === $to)
			{
				//day
				$interval = 0;
				$date_day = strtotime($from);
			}
			else
			{
				$diff = (strtotime($to) - strtotime($from)) / 86400; //24*60*60

				if ($diff == 6)
				{
					//week?
					foreach ($weeks as $key => $w)
					{
						if ($w->date_start === $from && 
								$w->date_end === $to)
						{
							$interval = 1;
							$week = $key;
							break;
						}
					}
					
					//if week not found
					if ($interval != 1)
					{
						//custom
						$interval = 3;
						$date_from = strtotime($from);
						$date_to = strtotime($to);
					}
				}
				elseif ($from === date('Y-m-01', strtotime($from)) &&
						$to === date('Y-m-t', strtotime($from))) 
				{
					//month
					foreach ($months as $key => $m)
					{
						if ($m->date_start === $from &&
								$m->date_end === $to)
						{
							$month = $key;
							$interval = 2;
							break;
						}
					}
				}
				else
				{
					//custom
					$interval = 3;
					$date_from = strtotime($from);
					$date_to = strtotime($to);
				}
			}
		}
		
		//check dates from and to
		if (!valid::date_string($from))
			$from = date('Y-m-d', strtotime(date('Y-m-01'). ' - 1 months'));

		if (!valid::date_string($to))
			$to = date('Y-m-t',  strtotime(date('Y-m-01'). ' - 1 months'));

		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');
		
		//form
		$form = new Forge();

		$form->group('Select interval');

		$form->radio('interval')
				->options($arr_interval)
				->default($interval);
		
		$form->date('date_day')
				->label('Date')
				->years(date('Y') - 1, date('Y'))
				->value($date_day);
		
		$form->dropdown('week')
				->options($arr_weeks)
				->selected($week);
		
		$form->dropdown('month')
				->options($arr_months)
				->selected($month);
		
		$form->date('date_from')
				->label('Date from')
				->years(date('Y') - 1, date('Y'))
				->value($date_from);
		
		$form->date('date_to')
				->label('Date to')
				->years(date('Y') - 1, date('Y'))
				->value($date_to);
		
		$form->submit('Show');

		if ($form->validate())
		{
			$form_data = $form->as_array();

			switch ($form_data['interval']) {
				case 0:
					//day
					$from = date('Y-m-d', $form_data['date_day']);
					$to = date('Y-m-d', $form_data['date_day']);
					break;
				case 1:
					//week
					$from = $weeks[$form_data['week']]->date_start;
					$to = $weeks[$form_data['week']]->date_end;
					break;
				case 2:
					//month
					$from = $months[$form_data['month']]->date_start;
					$to = $months[$form_data['month']]->date_end;
					break;
				case 3:
					//custom
					$from = date('Y-m-d', $form_data['date_from']);
					$to = date('Y-m-d', $form_data['date_to']);
					break;
			}
			
			url::redirect('voip_calls/show_by_member/' . $member->id . 
									'/' . $provider . '/' . $from . '/' . $to . 
									'/' . $limit_results);
		}
		
		// parameters control
		$allowed_order_type = array('number', 'outgoing', 'partner_number', 'desc', 
									'datetime', 'status', 'duration', 'price');
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'datetime';
		
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';
		
		$to = date('Y-m-d', strtotime($to . ' +1 days'));
		$calls = $factory->get_account_calls($member->id, $from, $to);
		
		if ($calls === false)
		{
			status::error(__('Failed to retrieve data from web service.') . ' ' . 
							__('Error') . ' - ' . $factory->get_error() );
			url::redirect('voip/show_all');
		}
		
		$count = count($calls);

		if ($limit_results < $count)
		{
			$new = 0;
			$out = array();

			$i = (($page - 1) * $limit_results);

			if (($i + $limit_results) > $count)
				$max = $count;
			else
				$max = $i + $limit_results;

			for ($i; $i < $max; $i++)
			{
				$out[$new] = $calls[$i];


				$new++;
			}
			unset($calls);
			$calls = $out;
			unset($out);
		}

		$grid = new Grid('voip_calls', __('List of all member calls'), array
		(
			'use_paginator'				=> true,
			'use_selector'				=> true,
			'current'					=> $limit_results,
			'selector_increace'			=> 100,
			'selector_min'				=> 100,
			'selector_max_multiplier'	=> 10,
			'base_url'					=> Config::get('lang').'/voip_calls/show_by_member/'
										. $member->id.'/'.$from.'/'.$to.'/'.$limit_results
										. '/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> $count,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results
		));
		
		$grid->callback_field('number')
				->label('User')
				->callback('VoIP_calls_Controller::voip_user');
		
		$grid->callback_field('outgoing')
				->callback('VoIP_calls_Controller::outgoing')
				->label('Type')
				->class('center');
		
		$grid->callback_field('partner_number')
				->label('Phone number')
				->callback('VoIP_calls_Controller::voip_number', $user_id, $arr_users);
		
		$grid->field('desc')
				->label('Description');
		
		$grid->field('datetime')
				->label(__('Date'));
	
		$grid->callback_field('duration')
				->label(__('Duration'))
				->callback('VoIP_calls_Controller::duration');
		
		$grid->callback_field('status')
				->callback('VoIP_calls_Controller::status');
		
		$grid->callback_field('price')
				->label(__('Price'))
				->callback('callback::money', 'print_zero');
		
		$grid->datasource($calls);
		
		//get part of the headline with date interval
		$str_date = date::interval_string($from, $to);
		
		//links
		$links = array(
							html::anchor(
								'voip_calls/export/' . $member->id . '/0/' . 
								$from . '/' . $to . '/' . $provider, 
								__('Export'))
				);
		
		$links = implode(' | ', $links);
		
		//get some voip_sip id for links in breadcrumbs
		foreach ($member->users as $user)
			if (count($user->voip_sips) != 0)
			{
				$voip_sip_id = $user->voip_sips->current()->id;
				break;
			}
		
		//breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('voip/show_all', 'VoIP',
						$this->acl_check_view('VoIP_Controller', 'voip'))
				->link('voip/show/' . $voip_sip_id, 
						__('VoIP account') . ' - ' . $member->name,
						$this->acl_check_view('VoIP_Controller', 'voip', $member->id))
				->text(__('List of calls'));
					
		// view
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = __('List of calls');
		$view->content = new View('voip/calls');;
		$view->content->headline = __('List of calls for member') . ' ' . 
									$member->name . ' - ' . $str_date;
		$view->content->links = $links;
		$view->content->form = $form;
		$view->content->grid = $grid;
		$view->render(TRUE);
	}

	/**
	 * Shows VoIP calls by user
	 *
	 * @param integer $user_id
	 * @param string $from
	 * @param string $to
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page 
	 */
	public function show_by_user(
			$user_id = null, $from = null, $to = null,
			$limit_results = 100, $order_by = 'type', $order_by_direction = 'asc', 
			$page_word = null, $page = 1)
	{
		if (!$user_id || !is_numeric($user_id))
			Controller::error(PARAMETER);
		
		$user = new User_Model($user_id);
		
		if (!$user->id)
		    Controller::error(RECORD);
		
		if (!$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
			Controller::error(ACCESS);

		$voip = $user->voip_sips->current();
		
		if (!$voip || !$voip->id)
		    Controller::error(RECORD);
		
		$arr_users = array();
		
		if ($this->session->get('user_id') == $user->id) 
			$arr_users = array($user->id);

		try 
		{
			$factory = Voip_Factory::factory(Voip_sip_Model::get_providers_name($voip->provider));
		}
		catch (InvalidArgumentException $e)
		{
			status::error(__('Error - VoIP not enabled'));
			url::redirect('voip/show_all');
		}
		
		if (!$factory->test_conn())
		{
			status::error(__('Connection to voip exchange has failed.'));
			url::redirect('voip/show_all');
		}
		
		//get options for dropdown menus
		$arr_interval = array(__('day'), __('week'), __('month'), __('custom'));
		
		$weeks = date::weeks();
		$arr_weeks = array();
		
		foreach ($weeks as $week)
		{
			$arr_weeks[] = $week->date_start . ' - ' . $week->date_end . ' (' . 
							$week->number . ')';
		}
		
		$months = date::months2();
		$arr_months = array();
		
		foreach ($months as $month)
		{
			$arr_months[] = __($month->month) . ' ' . $month->year;
		}
		
		//set default values
		$interval = 2;
		$date_day = time();
		$week = 0;
		$month = 1;
		$date_from = time();
		$date_to = time();
		
		//if from and to dates are set
		if (!empty($from) && !empty($to))
		{
			//get previous options selected in form
			//if dates are equal = day
			if ($from === $to)
			{
				//day
				$interval = 0;
				$date_day = strtotime($from);
			}
			else
			{
				$diff = (strtotime($to) - strtotime($from)) / 86400; //24*60*60

				if ($diff == 6)
				{
					//week?
					foreach ($weeks as $key => $w)
					{
						if ($w->date_start === $from && 
								$w->date_end === $to)
						{
							$interval = 1;
							$week = $key;
							break;
						}
					}
					
					//if week not found
					if ($interval != 1)
					{
						//custom
						$interval = 3;
						$date_from = strtotime($from);
						$date_to = strtotime($to);
					}
				}
				elseif ($from === date('Y-m-01', strtotime($from)) &&
						$to === date('Y-m-t', strtotime($from))) 
				{
					//month
					foreach ($months as $key => $m)
					{
						if ($m->date_start === $from &&
								$m->date_end === $to)
						{
							$month = $key;
							$interval = 2;
							break;
						}
					}
				}
				else
				{
					//custom
					$interval = 3;
					$date_from = strtotime($from);
					$date_to = strtotime($to);
				}
			}
		}
		
		//check dates from and to
		if (!valid::date_string($from))
			$from = date('Y-m-d', strtotime(date('Y-m-01'). ' - 1 months'));

		if (!valid::date_string($to))
			$to = date('Y-m-t',  strtotime(date('Y-m-01'). ' - 1 months'));
			
		//form
		$form = new Forge();

		$form->group('Select interval');

		$form->radio('interval')
				->options($arr_interval)
				->default($interval);
		
		$form->date('date_day')
				->label('Date')
				->years(date('Y') - 1, date('Y'))
				->value($date_day);
		
		$form->dropdown('week')
				->options($arr_weeks)
				->selected($week);
		
		$form->dropdown('month')
				->options($arr_months)
				->selected($month);
		
		$form->date('date_from')
				->label('Date from')
				->years(date('Y') - 1, date('Y'))
				->value($date_from);
		
		$form->date('date_to')
				->label('Date to')
				->years(date('Y') - 1, date('Y'))
				->value($date_to);
		
		$form->submit('Show');

		if ($form->validate())
		{
			$form_data = $form->as_array();

			switch ($form_data['interval']) {
				case 0:
					//day
					$from = date('Y-m-d', $form_data['date_day']);
					$to = date('Y-m-d', $form_data['date_day']);
					break;
				case 1:
					//week
					$from = $weeks[$form_data['week']]->date_start;
					$to = $weeks[$form_data['week']]->date_end;
					break;
				case 2:
					//month
					$from = $months[$form_data['month']]->date_start;
					$to = $months[$form_data['month']]->date_end;
					break;
				case 3:
					//custom
					$from = date('Y-m-d', $form_data['date_from']);
					$to = date('Y-m-d', $form_data['date_to']);
					break;
			}
			
			url::redirect('voip_calls/show_by_user/' . $user->id . '/' . 
									$from . '/' . $to . '/' . $limit_results);
		}

		//records per page
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');
		
		// parameters control
		$allowed_order_type = array('outgoing', 'partner_number', 'desc', 
									'datetime', 'status', 'duration', 'price');
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'datetime';
		
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';
		
		$calls = $factory->get_subscriber_calls($voip->name, $from, 
												date('Y-m-d', strtotime($to . '+ 1 days')));
		
		if ($calls === false)
		{
			status::error(__('Failed to retrieve data from web service.') . ' ' . 
							__('Error') . ' - ' . $factory->get_error() );
			url::redirect('users/show/' . $user->id);
		}

		$count = count($calls);

		if ($limit_results < $count)
		{
			$new = 0;
			$out = array();

			$i = (($page - 1) * $limit_results);

			if (($i + $limit_results) > $count)
				$max = $count;
			else
				$max = $i + $limit_results;

			for ($i; $i < $max; $i++)
			{
				$out[$new] = $calls[$i];


				$new++;
			}
			unset($calls);
			$calls = $out;
			unset($out);
		}
		
		$grid = new Grid('voip_calls', null, array
		(
			'use_paginator'				=> true,
			'use_selector'				=> true,
			'current'					=> $limit_results,
			'selector_increace'			=> 100,
			'selector_min'				=> 100,
			'selector_max_multiplier'	=> 10,
			'base_url'					=> Config::get('lang') . '/voip_calls/show_by_user/'
										. $user_id . '/' . $from . '/' . $to . '/'
										. $limit_results . '/' . $order_by . '/'
										. $order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> $count,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results
		));
		
		$grid->callback_field('outgoing')
				->callback('VoIP_calls_Controller::outgoing')
				->label('Type')
				->class('center');
		
		$grid->callback_field('partner_number')
				->label('Phone number')
				->callback('VoIP_calls_Controller::voip_number', $user->id, $arr_users);
		
		$grid->field('desc')
				->label('Description');
		
		$grid->field('datetime')
				->label(__('Date'));
	
		$grid->callback_field('duration')
				->label(__('Duration'))
				->callback('VoIP_calls_Controller::duration');
		
		$grid->callback_field('status')
				->callback('VoIP_calls_Controller::status');
		
		$grid->callback_field('price')
				->label(__('Price'))
				->callback('callback::money', 'print_zero');
		
		$grid->datasource($calls);
		
		//get part of the headline with date interval
		$str_date = date::interval_string($from, $to);
		
		//links
		$links = array(
						html::anchor(
										'voip_calls/export/0/' . $user_id . '/' . 
										$from . '/' . $to, 
										__('Export'))
			);
		
		$links = implode(' | ', $links);
		
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('voip/show_all', 'VoIP',
						$this->acl_check_view('VoIP_Controller', 'voip'))
				->link('voip/show/' . $voip->id, 
						__('VoIP account') . ' - ' . $user->member->name,
						$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
				->link('voip/show_number_details/' . $voip->id,
						__('Details of number') . ' ' . $voip->name,
						$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
				->text(__('List of calls'));
					
		// view
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = __('List of calls');
		$view->content = new View('voip/calls');;
		$view->content->headline = __('List of calls for account') . ' ' . 
									$voip->name . ' - ' . $str_date;
		$view->content->links = $links;
		$view->content->form = $form;
		$view->content->grid = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Shows form for exporting list of calls.
	 *
	 * @param integer $member_id
	 * @param integer $user_id
	 * @param string $from
	 * @param string $to
	 * @param integer $provider
	 */
	public function export($member_id, $user_id, $from, $to, $provider = null)
	{
		if ($member_id && is_numeric($member_id))
		{
			$member = new Member_Model($member_id);
			
			if (!$member || !$member->id)
				Controller::error(RECORD);
		}
		else
		{
			if (!$user_id || !is_numeric($user_id))
				Controller::error (PARAMETER);
			
			$user = new User_Model($user_id);
			
			if (!$user || !$user->id)
				Controller::error (RECORD);
		}

		$ar_member_id = empty($member) ? $user->member_id : $member->id;
		
		if (!$this->acl_check_view('VoIP_Controller', 'voip', $ar_member_id))
			Controller::error(ACCESS);
		
		//if exporting a members list of calls, get all users voip providers
		if (!empty($member))
		{
			$voip_model = new Voip_sip_Model();
			$providers = $voip_model->get_members_providers($member->id);
			
			if (count($providers) == 0)
				Controller::error (RECORD);
			
			if (!in_array($provider, $providers))
				Controller::error (PARAMETER);
		}
		else
		{
			if (count($user->voip_sips) == 0)
				Controller::error (RECORD);
		}
		
		
		$arr_formats = array(1 => 'HTML', 2 => 'PDF');
		
		//form
		$form = new Forge();

		$form->group('Export details');
		
		$form->dropdown('format')
				->options($arr_formats);
		
		$form->radio('detail')
				->label('Detail list')
				->options(arr::bool())
				->default(1);
		
		$form->submit('Export');

		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			if ($form_data['format'] == 1)
			{
				url::redirect('export/list_of_calls_html/' . $member_id . '/' . 
								$user_id . '/' . $from . '/' . $to . '/' . 
								$provider . '/' . $form_data['detail']);
			}
			else
			{
				url::redirect('export/list_of_calls_pdf/' . $member_id . '/' . 
								$user_id . '/' . $from . '/' . $to . '/' . 
								$provider . '/' . $form_data['detail']);
			}
		}
		
		// breadcrumbs navigation
		if (empty($member))
		{
			$voip = $user->voip_sips->current();
			
			// breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
				->link('voip/show_all', 'VoIP',
						$this->acl_check_view('VoIP_Controller', 'voip'))
				->link('voip/show/' . $voip->id, 
						__('VoIP account') . ' - ' . $user->member->name,
						$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
				->link('voip/show_number_details/' . $voip->id,
						__('Details of number') . ' ' . $voip->name,
						$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
				->link('voip_calls/show_by_user/' . $user->id . '/' . $from . 
						'/' . $to,
						__('List of calls'),
						$this->acl_check_view('VoIP_Controller', 'voip', $user->member_id))
				->text(__('Export'));
		}
		else
		{
			//find some voip_sip belonging to member for breadcrumbs links 
			foreach ($member->users as $u)
				if (count($u->voip_sips) != 0)
				{
					$voip = $u->voip_sips->current();
					break;
				}
			
			// breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
				->link('voip/show_all', 'VoIP',
						$this->acl_check_view('VoIP_Controller', 'voip'))
				->link('voip/show/' . $voip->id, 
						__('VoIP account') . ' - ' . $member->name,
						$this->acl_check_view('VoIP_Controller', 'voip', $member->id))
				->link('voip_calls/show_by_member/' . $member->id . '/' . 
						$provider . '/ ' . $from .	'/' . $to,
						__('List of calls'),
						$this->acl_check_view('VoIP_Controller', 'voip', $member->id))
				->text(__('Export'));
		}
		
		//get string description of date interval
		$date_str = date::interval_string($from, $to);
		
		$view = new View('main');
		$view->title = __('Export list of calls'). ' - ' . $date_str;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = __('Export list of calls'). ' - ' . $date_str;
		$view->content->form = $form->html();
		$view->render(TRUE);
	}
	
	/**
	 * AJAX function for getting price of call
	 *
	 * @author Ondrej Fibich
	 */
	public function voip_call_price()
	{
		$provider = $this->input->get('provider');
		$from = $this->input->get('from');
		$to = $this->input->get('to');
		
		$result = array();
		
		if (is_numeric($from) && is_numeric($to))
		{
			try 
			{
				$factory = Voip_Factory::factory(Voip_sip_Model::get_providers_name($provider));
			}
			catch (InvalidArgumentException $e)
			{
				echo __('VoIP not enabled');
				exit;
			}
			
			if (!$factory->test_conn())
			{
				echo __('Cannot connect to VoIP server');
				exit;
			}
		
			$result = $factory->get_price_of_minute_call($from, $to);
			
			if ($result)
			{
				echo json_encode($result);
			}
			else
			{
				echo __('Cannot get info about call from VoIP server');
			}
		}
		else
		{
			echo __('Wrong input');
		}
	}
	
	///////////////////////////////////////////////////////////////////////////
	/// Callbacks /////////////////////////////////////////////////////////////
	///////////////////////////////////////////////////////////////////////////

	/**
	 * Parses number, returns number with country code, eg. 420XXXXXXXXX
	 *
	 * @author Roman Sevcik, Michal Kliment
	 * @staticvar Contact_Model $contact_model
	 * @staticvar Country_Model $country_model
	 * @param string $number
	 * @param string $area
	 * @return string
	 */
	public static function parse_number($number, $area = '')
	{
		// uses static variables to save memory
		static $country_model;

		if (!$country_model)
			$country_model = new Country_Model();

		$sip_uri = explode('@', $number);

		// uses only first part (before character @)
		if (valid::digit($sip_uri[0]))
			$number = $sip_uri[0];

		// if there are leading double zeroes, it removes it
		$number = (substr($number, 0, 2) == '00') ? substr($number, 2, strlen($number) - 2) : $number;

		// tries to find country code by area
		$country = $country_model->find_country_by_area($area);

		// success
		if ($country && $country->id)
		{
			// number doesn't start with its country code - it adds it to at begin of string
			if (substr($number, 0, strlen($country->country_code)) != $country->country_code)
				$number = $country->country_code . $number;
		}
		else
		{
			// try to find country by number
			$country_id = $country_model->find_phone_country_id($number);

			// number is without country code, add default
			if ($country_id == '')
				$number = Settings::get('default_country') . $number;
		}

		return $number;
	}

	/**
	 * Tries to find number in IS and prints it
	 *
	 * @author Michal Kliment
	 * @staticvar User_Model $user_model
	 * @staticvar Contact_Model $contact_model
	 * @staticvar Voip_sip_Model $voip_sip_model
	 * @staticvar Private_users_contact_Model $private_users_contact_model
	 * @param string $number
	 * @param integer $user_id
	 * @return string
	 */
	public static function number($number, $user_id, $private_users = array())
	{
		// uses static variables to save memory
		static $user_model, $country_model, $voip_sip_model, $private_users_contact_model;

		if (!$user_model)
			$user_model = new User_Model();

		if (!$country_model)
			$country_model = new Country_Model();

		if (!$voip_sip_model)
			$voip_sip_model = new Voip_sip_Model();

		if (!$private_users_contact_model)
			$private_users_contact_model = new Private_users_contact_Model();

		// finds country code
		$country_code = $country_model->find_phone_country_code($number);

		// and removes it from number
		$number = substr(
				$number, strlen($country_code),
				strlen($number) - strlen($country_code)
		);

		// pretty format of number - for later use
		$pretty_number = text::phone_number($number, $country_code);

		// tries to find user to who belongs number
		$user = $user_model->get_user_by_phone_number_country_code(
				$number, $country_code
		);

		// success
		if ($user && $user->id)
		{
			if (Controller::instance()->acl_check_view(
					'Users_Controller', 'users', $user->member_id
				))
			{
				return html::anchor(
						'users/show/' . $user->id,
						$user->surname . ' ' . $user->name,
						array('title' => $pretty_number)
				);
			}
			else
			{
				return $user->surname . ' ' . $user->name;
			}
		}
		else
		{
			// tries to find number in VoIP's numbers
			$voip_sip = $voip_sip_model->where('name', $number)->find();

			// success
			if ($voip_sip && $voip_sip->id)
			{
				if (Controller::instance()->acl_check_view(
						'Users_Controller', 'users', $voip_sip->user->member_id
					))
				{
					return html::anchor(
							'users/show/' . $voip_sip->user->id,
							$voip_sip->user->surname . ' ' . $voip_sip->user->name,
							array('title' => $pretty_number)
					);
				}
				else
				{
					return $voip_sip->user->surname . ' ' . $voip_sip->user->name;
				}
			}
			else
			{
				$puc_id = NULL;

				foreach ($private_users as $private_user_id)
				{
					// tries to find number in user's private phone numbers
					$puc_id = $private_users_contact_model->get_contact_id(
							$private_user_id, $country_code . $number
					);

					// success
					if ($puc_id)
						break;
				}

				// success
				if ($puc_id)
				{
					$private_users_contact = $private_users_contact_model->where(
							'id', $puc_id
					)->find();

					$out = '<span style="color: green;" title="' . $pretty_number . '">' .
							$private_users_contact->description . '</span> ';
					
					$out .= html::anchor(
							'private_phone_contacts/edit/' . $puc_id,
							html::image('media/images/icons/gtk_edit.png'), array
							(
								'rel' => 'dialog',
								'class' => 'link_private_contact_edit',
								'title' => __('Edit')
							)
					) . ' ';
					
					$out .= html::anchor(
							'private_phone_contacts/delete/' .
							$puc_id, html::image('media/images/icons/delete.png'), array
							(
								'rel' => 'dialog',
								'class' => 'delete_link link_private_contact_delete',
								'title' => __('Delete')
							)
					);
					
					return $out;
				}
				else
				{ // it couldn't find number in anywhere, prints it in pretty format
					if ($user_id == Session::get('user_id'))
					{
						return $pretty_number . ' ' . html::anchor(
								'private_phone_contacts/add/' .
								$user_id . '/' . $country_code . $number,
								html::image('media/images/icons/ico_add.gif')
						);
					}
					
					return $pretty_number;
				}
			}
		}
	}
	
	/**
	 * Duration field
	 *
	 * @param object $item
	 * @param string $name 
	 */
	protected static function duration($item, $name)
	{
	    $sek = $item->$name;
	    
	    if ($sek == 0)
		{
			echo '00:00:00';
		}
		else
		{
			$min = floor($sek / 60);
			$sek = $sek % 60;
			$hod = floor($min / 60);
			$min = $min % 60;

			if (strlen($sek) == 1)
			{
				$sek = '0'.$sek;
			}
			
			if (strlen($min) == 1)
			{
				$min = '0'.$min;
			}
			
			if (strlen($hod) == 1)
			{
				$hod = '0'.$hod;
			}

			echo $hod.':'.$min.':'.$sek;
	    }
	}

	/**
	 * Outgoing field
	 *
	 * @param object $item
	 * @param string $name 
	 */
	protected static function outgoing($item, $name)
	{
	    if ($item->$name == 1)
		{
			echo html::image(array
			(
				'src'	=> resource::voip('originating'),
				'alt'	=> __('Originating call'),
				'title'	=> __('Originating call')
			));
		}
	    else if ($item->$name == 0)
		{
			echo html::image(array
			(
				'src'	=> resource::voip('terminating'),
				'alt'	=> __('Terminating call'),
				'title'	=> __('Terminating call')
			));
		}
		else
		{
			echo '?';
		}
	}
	
	/**
	 * Status field
	 *
	 * @param object $item
	 * @param string $name 
	 */
	protected static function status($item, $name)
	{
		if ($item->$name == Abstract_Voip::STATUS_ACCEPTED ||
				$item->$name == Abstract_Voip::STATUS_ANSWERED)
		{
			echo '<span style="color:green">' . __($item->$name) . '</span>';
		}
		else
		{
			echo '<span style="color:red">' . __($item->$name) . '</span>';
		}
		
	}
	
	/**
	 * Phone number field
	 *
	 * @param object $item
	 * @param string $name
	 * @param array	$args 
	 */
	protected static function voip_number($item, $name, $args = array())
	{
		if ($item->$name == 'Anonymní')
		{
			echo $item->$name;
			return;
		}
		
		$number = phone::get_phone_number($item->$name, false);
		
		echo self::number($number, $args[0], $args[1]);
	}
	
	/**
	 * Voip user field
	 *
	 * @param object $item
	 * @param string $name
	 */
	protected static function voip_user($item, $name)
	{
		static $voip_user_cache = array();
		$number = phone::get_phone_number($item->$name, false);

		if (!array_key_exists($number, $voip_user_cache))
		{
			// finds country code
			$country_model = new Country_Model();
			$country_code = $country_model->find_phone_country_code($number);

			// and removes it from number
			$number = substr(
					$number, strlen($country_code),
					strlen($number) - strlen($country_code)
			);

			// pretty format of number - for later use
			$pretty_number = text::phone_number($number, $country_code);

			$voip = ORM::factory('voip_sip')->where('name', $number)->find();

			if ($voip && $voip->id)
			{
				$obj = new stdClass();
				$obj->user_id = $voip->user->id;
				$obj->user_name = $voip->user->name . ' ' . $voip->user->surname;
				$obj->pretty_number = $pretty_number;
			}
			else
			{
				$obj = new stdClass();
				$obj->user_id = null;
				$obj->user_name = '';
				$obj->pretty_number = $pretty_number;
			}
			
			$voip_user_cache[$number] = $obj;
		}
		
		$r = $voip_user_cache[$number];
		
		if (!empty($r->user_id))
			echo html::anchor('voip/show/' . $r->user_id, $r->user_name,
								array('title' => $r->pretty_number));
		else
			echo $r->pretty_number;
	}
}
