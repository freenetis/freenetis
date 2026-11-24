<?php

defined('SYSPATH') or die('No direct script access.');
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
 * 
 * 
 * @package Controller
 */
class Ticket_system_Controller extends Controller
{
	/** @var Forge */
	private $form;

	/** Types of new tickets used for autofilling form during adding new ticket */
	const T_MEMBER = 1;
	const T_DEVICE = 2;
	const T_ADDRESS_POINT = 3;
	const T_FAST_TICKET = 4;

	/**
	 * Constructor
	 */
	public function __construct()
	{
		parent::__construct();
		
		//Check access
		if(!Settings::get('ticket_system_enabled'))
		{
			status::error(ACCESS);
		}
	}
	
	
	/**
	 * Function shows list of all tickets.
	 * 
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 * 
	 * @author Jakub Juračka
	 */
	public function show_all(
			$limit_results = 25, $order_by = 'id',
			$order_by_direction = 'DESC', $page_word = 'page', $page = 1)
	{
		// access rights check
		if (!$this->acl_check_view('Ticket_system_Controller', 'ticket'))
		{
			Controller::error(ACCESS);
		}
		$ticket_model = new Ticket_Model();

		$all_states = array_map('__', Ticket_Model::get_all_ticket_states());

		$all_priorities = array_map('__', Ticket_Model::get_all_ticket_priorities());
		
		$user_model = new User_Model();
		$technicians = $user_model->select_list_to_ticket();

		$authors = $ticket_model->get_all_authors();

		// Filter form
		$filter_form = new Filter_form('t');

		$filter_form->add('type')
				->label('Type')
				->type('select')
				->values(ORM::factory('Enum_type')
						->get_values(Enum_type_model::TICKET_TYPE_ID));

		$filter_form->add('title')
				->label('Ticket subject')
				->type('text');

		$filter_form->add('state')
				->type('select')
				->values($all_states);

		$filter_form->add('priority')
				->type('select')
				->values($all_priorities);

		$filter_form->add('id')
				->type('number');

		$filter_form->add('comment')
				->type('text');

		$filter_form->add('member_name')
				->label('Member')
				->callback('json/member_name');
		
		$filter_form->add('technician_id')
				->label('Technician')
				->type('select')
				->values($technicians);

		$filter_form->add('address_point')
				->label('Address point');

		$filter_form->add('author')
				->type('select')
				->label('Author')
				->values($authors);

		$filter_form->add('filter_create_date')
				->type('date')
				->label('Created');

		$filter_form->add('filter_planned_date_start')
				->type('date')
				->label('Planned from');

		$filter_form->add('filter_planned_date_end')
				->type('date')
				->label('Planned to');

		$filter_form->add('filter_agreed_date')
				->type('date')
				->label('Agreed on');

		$filter_form->add('filter_last_change')
				->type('date')
				->label('Last changed date');
		
		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
		{
			$limit_results = (int) $this->input->post('record_per_page');
		}
		
		$total_tickets = $ticket_model->count_all_tickets($filter_form->as_sql());
		
		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_tickets)
		{
			$sql_offset = 0;
		}
		
		// Get data
		$data = $ticket_model->get_all_tickets($sql_offset, $limit_results, $order_by,
				$order_by_direction, $filter_form->as_sql());

		// path to form
		$path = Config::get('lang') . '/ticket_system/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction . '/' . $page_word . '/'
				. $page;
		
		// create grid to view all tickets
		$grid = new Grid('ticket_system', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 25,
			'selector_min'				=> 25,
			'selector_max_multiplier'	=> 20,
			'base_url'					=> $path,
			'uri_segment'				=> 'page',
			'total_items'				=> isset($total_tickets) ? $total_tickets : 0,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));

		if ($this->acl_check_new(get_class($this), 'ticket'))
		{
			$grid->add_new_button('ticket_system/add', 'Add new ticket', array
			(
				'title' => __('Add new ticket'),
			));

			$grid->add_new_button('ticket_system/add/0/' . self::T_FAST_TICKET, 'Fast ticket add', array
			(
				'title' => __('Fast ticket add'),
			));
		}

		$grid->add_new_button('ticket_system/show_calendar', 'Show calendar', array
		(
			'title' => __('Add new ticket'),
		));

		$grid->order_field('id')
				->label('ID');

		$grid->order_callback_field('state')
				->label('Status')
				->callback('callback::ticket_state_field')
				->modal('ticket_system/change_ticket_state', 'id', __('Change ticket state'));

		$grid->order_callback_field('type')
				->label('Type')
				->callback('callback::ticket_type_field');

		$grid->order_callback_field('comment')
				->label('Subject/comment')
				->callback('callback::ticket_comment_title');

		$grid->order_callback_field('name')
				->label('Member')
				->callback('callback::ticket_member_field');

		$grid->order_field('address_point')
				->label('Address point');

		// $grid->order_callback_field('create_date')
		// 		->label('Created')
		// 		->callback('callback::datetime', 'user_friendly');

		// $grid->order_callback_field('last_change')
		// 		->label('Last change')
		// 		->callback('callback::datetime', 'user_friendly');

		$grid->order_callback_field('planned_date_start')
				->label('Planned')
				->callback('callback::date_range', 'planned_date_end');

		$grid->order_callback_field('agreed_date')
			->label('Agreed')
			->callback("callback::ticket_agreed_date_field");

		$grid->order_callback_field('priority')
			->label('Priority')
			->callback('callback::ticket_priority_field');

		// action fields
		$actions = $grid->grouped_action_field();

		$actions->add_action('id')
				->icon_action('show')
				->url('ticket_system/show')
				->label(__('Show ticket'));

		if ($this->acl_check_edit('Ticket_system_Controller', 'ticket'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('ticket_system/edit')
					->label('Edit ticket')
					->class(html::frontend_class('popup_link'));

			$actions->add_action('id')
					->icon_action('new')
					->url('ticket_system/add_comment')
					->label('Add comment')
					->class("popup_link");

			$actions->add_action('id')
					->icon_action('transfer')
					->url('ticket_system/change_ticket_state')
					->label('Change state')
					->class("popup_link");
		}


		$grid->mobile_layout(array
		(
			'title'  => 'comment',
			'badges' => array('state', 'priority'),
			'meta'   => array('name', 'address_point', 'agreed_date'),
		));
		$grid->datasource($data);

		$headline = __('List of all tickets');
		
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = __('Tickets');
		$view->content = new View('show_all');
		$view->content->table = $grid;
		$view->content->headline = $headline;
		$view->render(TRUE);
	}

	/**
	 * Function shows list of own tickets.
	 * 
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 * 
	 * @author Jakub Juračka, Filip Miskarik
	 */
	public function show_by_user($user_id = NULL, 
		$limit_results = 25, 
		$order_by = 'create_date',
		$order_by_direction = 'DESC', 
		$page_word = 'page', 
		$page = 1)
	{
		// access rights check
		if (!$this->acl_check_view('Ticket_system_Controller', 'ticket'))
		{
			Controller::error(ACCESS);
		}
		
		$ticket_model = new Ticket_Model();

		$all_states = array_map('__', Ticket_Model::get_all_ticket_states());

		$all_priorities = array_map('__', Ticket_Model::get_all_ticket_priorities());
		
		$user_model = new User_Model($user_id);

		if(!$user_model->id)
		{
			Controller::error(RECORD);
		}

		$authors = $ticket_model->get_all_authors();

		// Filter form
		$filter_form = new Filter_form('t');

		$filter_form->add('type')
				->label('Type')
				->type('select')
				->values(ORM::factory('Enum_type')
				->get_values(Enum_type_model::TICKET_TYPE_ID));

		$filter_form->add('title')
				->label('Ticket subject')
				->type('text');

		$filter_form->add('state')
				->type('select')
				->values($all_states);

		$filter_form->add('priority')
				->type('select')
				->values($all_priorities);

		$filter_form->add('id')
				->type('number');

		$filter_form->add('comment')
				->type('text');

		$filter_form->add('member_name')
				->label('Member')
				->callback('json/member_name');
		
		$filter_form->add('address_point')
				->label('Address point');

		$filter_form->add('filter_create_date')
				->type('date')
				->label('Created');

		$filter_form->add('author')
				->type('select')
				->label('Author')
				->values($authors);

		$filter_form->add('filter_planned_date_start')
				->type('date')
				->label('Planned from');

		$filter_form->add('filter_planned_date_end')
				->type('date')
				->label('Planned to');

		$filter_form->add('filter_agreed_date')
				->type('date')
				->label('Agreed on');

		$filter_form->add('filter_done_date')
				->type('date')
				->label('Done');

		$filter_form->add('filter_last_change')
				->type('date')
				->label('Last changed date');
		
		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
		{
			$limit_results = (int) $this->input->post('record_per_page');
		}

		$total_tickets = $ticket_model->count_all_tickets($filter_form->as_sql(), $user_id);
		
		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_tickets)
		{
			$sql_offset = 0;
		}
		// Get data
		$data = $ticket_model->get_all_tickets($sql_offset, $limit_results, $order_by,
				$order_by_direction, $filter_form->as_sql(), $user_id);

		// path to form
		$path = Config::get('lang') . '/ticket_system/show_by_user/' . $user_id . '/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction . '/';
		
		// create grid to view all tickets
		$grid = new Grid('ticket_system', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 25,
			'selector_min'				=> 25,
			'selector_max_multiplier'	=> 20,
			'base_url'					=> $path,
			'uri_segment'				=> 'page',
			'total_items'				=> isset($total_tickets) ? $total_tickets : 0,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'variables'					=> $user_id . '/',
			'url_array_ofset'			=> 1,
			'query_string'				=> $this->input->get(),
			'filter'					=> $filter_form
		));

		if ($this->acl_check_new(get_class($this), 'ticket'))
		{
			$grid->add_new_button('ticket_system/add', 'Add new ticket', array
			(
				'title' => __('Add new ticket'),
			));
		}

		$grid->add_new_button('ticket_system/show_calendar', 'Show calendar', array
		(
			'title' => __('Add new ticket'),
		));

		$grid->order_field('id')
				->label('ID');

		$grid->order_callback_field('state')
				->label('Status')
				->callback('callback::ticket_state_field')
				->modal('ticket_system/change_ticket_state', 'id', __('Change ticket state'));

		$grid->order_callback_field('type')
				->label('Type')
				->callback('callback::ticket_type_field');

		$grid->order_callback_field('comment')
				->label('Subject/comment')
				->callback('callback::ticket_comment_title');

		$grid->order_callback_field('name')
				->label('Member')
				->callback('callback::ticket_member_field');

		$grid->order_field('address_point')
				->label('Address point');

		$grid->order_callback_field('create_date')
				->label('Created')
				->callback('callback::datetime', 'user_friendly');

		$grid->order_callback_field('last_change')
				->label('Last change')
				->callback('callback::datetime', 'user_friendly');

		$grid->order_callback_field('planned_date_start')
				->label('Planned')
				->callback('callback::date_range', 'planned_date_end');

		$grid->order_callback_field('agreed_date')
			->label('Agreed')
			->callback("callback::ticket_agreed_date_field");

		$grid->order_callback_field('priority')
			->label('Priority')
			->callback('callback::ticket_priority_field');


		// action fields
		$actions = $grid->grouped_action_field();

		$actions->add_action('id')
				->icon_action('show')
				->url('ticket_system/show')
				->label(__('Show ticket'));

		if ($this->acl_check_edit('Ticket_system_Controller', 'ticket'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('ticket_system/edit')
					->label('Edit ticket')
					->class(html::frontend_class('popup_link'));

			$actions->add_action('id')
					->icon_action('new')
					->url('ticket_system/add_comment')
					->label('Add comment')
					->class("popup_link");

			$actions->add_action('id')
					->icon_action('transfer')
					->url('ticket_system/change_ticket_state')
					->label('Change state')
					->class("popup_link");
		}


		$grid->mobile_layout(array
		(
			'title'  => 'comment',
			'badges' => array('state', 'priority'),
			'meta'   => array('name', 'address_point', 'agreed_date'),
		));
		$grid->datasource($data);

		$headline = __('List of tickets of user') . ' ' . $user_model->name . ' ' . $user_model->surname;

		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller', 'members'))
				->disable_translation()
				->link('members/show/' . $user_model->member->id,
						$user_model->member,
						$this->acl_check_view(
								'Members_Controller', 'members',
								$user_model->member->id
						)
				)->enable_translation()
				->link('users/show_by_member/' . $user_model->member_id,
						'Users',
						$this->acl_check_view(
								'Users_Controller', 'users',
								$user_model->member_id
						)
				)->disable_translation()
				->link('users/show/' . $user_model->id,
						$user_model->get_full_name_with_login(),
						$this->acl_check_view(
								'Users_Controller', 'users',
								$user_model->member_id
						)
				)->enable_translation()
				->text('Tickets');
			
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('show_all');
		$view->content->table = $grid;
		$view->content->headline = $headline;
		$view->render(TRUE);
	}
	
	/**
	 * Function shows list of all tickets by member_id.
	 * 
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 * 
	 * @author Jakub Juračka
	 */
	public function show_by_member($member_id,
			$limit_results = 25, $order_by = 'create_date',
			$order_by_direction = 'DESC', $page_word = 'page', $page = 1)
	{
		// access rights check
		if (!$this->acl_check_view('Ticket_system_Controller', 'ticket'))
		{
			Controller::error(ACCESS);
		}
		
		$member = new Member_Model($member_id);
		
		if(!$member->id)
		{
			Controller::error(RECORD);
		}
		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
		{
			$limit_results = (int) $this->input->post('record_per_page');
		}
		
		$all_states = array_map('__', Ticket_Model::get_all_ticket_states());

		$all_priorities = array_map('__', Ticket_Model::get_all_ticket_priorities());
		
		// Filter form
		$filter_form = new Filter_form('t');

		$filter_form->add('type')
				->label('Type')
				->type('select')
				->values(ORM::factory('Enum_type')
						->get_values(Enum_type_model::TICKET_TYPE_ID));

		$filter_form->add('title')
				->label('Ticket subject')
				->type('text');

		$filter_form->add('state')
				->label("Status")
				->type('select')
				->values($all_states);

		$filter_form->add('priority')
				->type('select')
				->values($all_priorities);

		$filter_form->add('id')
				->type('number');

		$filter_form->add('comment')
				->type('text');

		$filter_form->add('address_point')
				->label('Address point');

		$filter_form->add('filter_create_date')
				->type('date')
				->label('Created');

		$filter_form->add('filter_planned_date_start')
				->type('date')
				->label('Planned from');

		$filter_form->add('filter_planned_date_end')
				->type('date')
				->label('Planned to');

		$filter_form->add('filter_agreed_date')
				->type('date')
				->label('Agreed on');
		
		$ticket_model = new Ticket_Model();
		
		$total_tickets = $ticket_model->count_all_member_tickets($member->id, $filter_form->as_sql());
		
		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_tickets)
		{
			$sql_offset = 0;
		}
		
		// Get data
		$data = $ticket_model->get_all_member_tickets($member->id, $sql_offset, $limit_results, $order_by,
				$order_by_direction, $filter_form->as_sql());
				
		$grid = new Grid('ticket', NULL, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 25,
			'selector_min'				=> 25,
			'selector_max_multiplier'	=> 20,
			'base_url'					=> Config::get('lang') . '/ticket_system/show_by_member/'
										. $member_id . '/' . $limit_results . '/'
										. $order_by . '/' . $order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> isset($total_tickets) ? $total_tickets : 0,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'variables'					=> $member_id . '/',
			'url_array_ofset'			=> 1,
			'query_string'				=> $this->input->get(),
			'filter'					=> $filter_form
		));
		
		if ($this->acl_check_new(get_class($this), 'ticket'))
		{
			$grid->add_new_button('ticket_system/add/' . $member_id . '/' . self::T_MEMBER, 'Add new ticket', array
			(
				'title' => __('Add new ticket'),
				'class'	=> 'popup_link'
			));
		}

		$grid->order_field('id')
				->label('ID');

		$grid->order_callback_field('state')
				->label('Status')
				->callback('callback::ticket_state_field')
				->modal('ticket_system/change_ticket_state', 'id', __('Change ticket state'));

		$grid->order_callback_field('type')
				->label('Type')
				->callback('callback::ticket_type_field');

		$grid->order_callback_field('comment')
				->label('Subject/comment')
				->callback('callback::ticket_comment_title');

		$grid->order_callback_field('member_name')
				->label('Member')
				->callback('callback::ticket_member_field');

		$grid->order_field('address_point')
				->label('Address point');

		$grid->order_callback_field('create_date')
				->label('Created')
				->callback('callback::datetime', 'user_friendly');

		$grid->order_callback_field('planned_date_start')
				->label('Planned')
				->callback('callback::date_range', 'planned_date_end');

		$grid->order_callback_field('agreed_date')
			->label('Agreed')
			->callback("callback::ticket_agreed_date_field");

		$grid->order_callback_field('priority')
			->label('Priority')
			->callback('callback::ticket_priority_field');


		// action fields
		$actions = $grid->grouped_action_field();

		$actions->add_action('id')
				->icon_action('show')
				->url('ticket_system/show')
				->label(__('Show ticket'));

		if ($this->acl_check_edit('Ticket_system_Controller', 'ticket'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('ticket_system/edit')
					->label('Edit ticket')
					->class(html::frontend_class('popup_link'));

			$actions->add_action('id')
					->icon_action('new')
					->url('ticket_system/add_comment')
					->label('Add comment')
					->class("popup_link");

			$actions->add_action('id')
					->icon_action('transfer')
					->url('ticket_system/change_ticket_state')
					->label('Change state')
					->class("popup_link");
		}


		$grid->mobile_layout(array
		(
			'title'  => 'comment',
			'badges' => array('state', 'priority'),
			'meta'   => array('member_name', 'address_point', 'agreed_date'),
		));
		$grid->datasource($data);

		$headline = __('List of all tickets of member %s', array($member->name));
		
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = __('Tickets');
		$view->content = new View('show_all');
		$view->content->table = $grid;
		$view->content->headline = $headline;
		$view->render(TRUE);
	}

	/**
	 * Function shows list of all tickets by address_point_id.
	 * 
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 * 
	 * @author Jakub Juračka
	 */
	public function show_by_address_point($address_point_id,
			$limit_results = 25, $order_by = 'create_date',
			$order_by_direction = 'DESC', $page_word = 'page', $page = 1)
	{
		// access rights check
		if (!$this->acl_check_view('Ticket_system_Controller', 'ticket'))
		{
			Controller::error(ACCESS);
		}
		
		$ap = new Address_point_Model($address_point_id);
		
		if(!$ap->id)
		{
			Controller::error(RECORD);
		}
		
		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
		{
			$limit_results = (int) $this->input->post('record_per_page');
		}
		
		$all_states = array_map('__', Ticket_Model::get_all_ticket_states());

		$all_priorities = array_map('__', Ticket_Model::get_all_ticket_priorities());
		
		// Filter form
		$filter_form = new Filter_form('t');

		$filter_form->add('type')
				->label('Type')
				->type('select')
				->values(ORM::factory('Enum_type')
						->get_values(Enum_type_model::TICKET_TYPE_ID));

		$filter_form->add('title')
				->label('Ticket subject')
				->type('text');

		$filter_form->add('state')
				->label("Status")
				->type('select')
				->values($all_states);

		$filter_form->add('id')
				->type('number');

		$filter_form->add('comment')
				->type('text');

		$filter_form->add('filter_create_date')
				->type('date')
				->label('Created');

		$filter_form->add('filter_planned_date_start')
				->type('date')
				->label('Planned from');

		$filter_form->add('filter_planned_date_end')
				->type('date')
				->label('Planned to');

		$filter_form->add('filter_agreed_date')
				->type('date')
				->label('Agreed on');

		$filter_form->add('priority')
				->type('select')
				->values($all_priorities);

		$ticket_model = new Ticket_Model();
		
		$total_tickets = $ticket_model->count_all_address_point_tickets($ap->id, $filter_form->as_sql());
		
		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_tickets)
		{
			$sql_offset = 0;
		}
		
		// Get data
		$data = $ticket_model->get_all_address_point_tickets($ap->id, $sql_offset, $limit_results, $order_by,
				$order_by_direction, $filter_form->as_sql());

		$grid = new Grid('ticket', NULL, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 25,
			'selector_min'				=> 25,
			'selector_max_multiplier'	=> 20,
			'base_url'					=> Config::get('lang') . '/ticket_system/show_by_address_point/'
										. $ap->id . '/' . $limit_results . '/'
										. $order_by . '/' . $order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> isset($total_tickets) ? $total_tickets : 0,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'variables'					=> $ap->id . '/',
			'url_array_ofset'			=> 1,
			'query_string'				=> $this->input->get(),
			'filter'					=> $filter_form
		));
		
		if ($this->acl_check_new(get_class($this), 'ticket'))
		{
			$grid->add_new_button('ticket_system/add/' . $ap->id . '/' . self::T_ADDRESS_POINT, 'Add new ticket', array
			(
				'title' => __('Add new ticket'),
				'class'	=> 'popup_link'
			));
		}

		$grid->order_field('id')
				->label('ID');

		$grid->order_callback_field('state')
				->label('Status')
				->callback('callback::ticket_state_field')
				->modal('ticket_system/change_ticket_state', 'id', __('Change ticket state'));

		$grid->order_callback_field('type')
				->label('Type')
				->callback('callback::ticket_type_field');

		$grid->order_callback_field('comment')
				->label('Subject/comment')
				->callback('callback::ticket_comment_title');

		$grid->order_callback_field('member_name')
				->label('Member')
				->callback('callback::ticket_member_field');

		$grid->order_callback_field('create_date')
				->label('Created')
				->callback('callback::datetime', 'user_friendly');

		$grid->order_callback_field('planned_date_start')
				->label('Planned')
				->callback('callback::date_range', 'planned_date_end');

		$grid->order_callback_field('agreed_date')
			->label('Agreed')
			->callback("callback::ticket_agreed_date_field");

		$grid->order_callback_field('priority')
			->label('Priority')
			->callback('callback::ticket_priority_field');

		// action fields
		$actions = $grid->grouped_action_field();

		$actions->add_action('id')
				->icon_action('show')
				->url('ticket_system/show')
				->label(__('Show ticket'));

		if ($this->acl_check_edit('Ticket_system_Controller', 'ticket'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('ticket_system/edit')
					->label('Edit ticket')
					->class(html::frontend_class('popup_link'));

			$actions->add_action('id')
					->icon_action('new')
					->url('ticket_system/add_comment')
					->label('Add comment')
					->class("popup_link");

			$actions->add_action('id')
					->icon_action('transfer')
					->url('ticket_system/change_ticket_state')
					->label('Change state')
					->class("popup_link");
		}

		$grid->mobile_layout(array
		(
			'title'  => 'comment',
			'badges' => array('state', 'priority'),
			'meta'   => array('member_name', 'address_point', 'agreed_date'),
		));
		$grid->datasource($data);

		$address = $ap->street_id ? $ap->street->street . ' ' : ($ap->town->quarter ? $ap->town->quarter . ' ' : '');
		$address .= $ap->street_number . ', ' . $ap->town;

		$headline = __('List of all tickets') . " - $address";
		
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = __('Tickets');
		$view->content = new View('show_all');
		$view->content->table = $grid;
		$view->content->headline = $headline;
		$view->render(TRUE);
	}

	/**
	 * Shows planned tickets in calendar form
	 *
	 */
	public function show_calendar()
	{
		// access rights check
		if (!$this->acl_check_view('Ticket_system_Controller', 'ticket'))
		{
			Controller::error(ACCESS);
		}

		$can_edit = $this->acl_check_edit('Ticket_system_Controller', 'ticket');
		
		$ticket_model = new Ticket_Model();

		$all_states = array_map('__', Ticket_Model::get_all_ticket_states());

		$all_priorities = array_map('__', Ticket_Model::get_all_ticket_priorities());
		
		/* Get users
		 * (not only) For speed improvement are loaded only users
		 * with access rights
		 */
		$user_model = new User_Model();
		$technicians = $user_model->select_list_to_ticket();

		// Filter form
		$filter_form = new Filter_form('t');

		$filter_form->add('type')
				->label('Type')
				->type('select')
				->values(ORM::factory('Enum_type')
				->get_values(Enum_type_model::TICKET_TYPE_ID));

		$filter_form->add('state')
				->type('select')
				->values($all_states);

		$filter_form->add('priority')
				->type('select')
				->values($all_priorities);

		$filter_form->add('id')
				->type('number');

		$filter_form->add('comment')
				->type('text');

		$filter_form->add('member_name')
				->label('Member')
				->callback('json/member_name');
		
		$filter_form->add('technician_id')
				->label('Technician')
				->type('select')
				->values($technicians);

		$filter_form->add('address_point')
				->label('Address point');

		$filter_form->add('filter_create_date')
				->type('date')
				->label('Created');

		$filter_form->add('filter_planned_date_start')
				->type('date')
				->label('Planned from');

		$filter_form->add('filter_planned_date_end')
				->type('date')
				->label('Planned to');

		$filter_form->add('filter_agreed_date')
				->type('date')
				->label('Agreed on');

		$filter_form->add('filter_done_date')
				->type('date')
				->label('Done');
		
		// Get data
		// $data = $ticket_model->get_all_tickets(NULL, 0, 'id', 'asc', $filter_form->as_sql())->as_array();
		$data = array();
		// ALL new events
		$data_new = $ticket_model->get_new_tickets($filter_form->as_sql());

		$enum_type_model = new Enum_type_Model();
		
		// Get default events colors 
		$events_colors = Ticket_Model::$ticket_colors;
		
		$events = array();
		$new_events = array();
		$enum_events = array_keys($enum_type_model->get_values(Enum_type_Model::TICKET_TYPE_ID));

		foreach($data as $row)
		{	
			$key = array_keys($enum_events, $row->type);

			if(!isset($key[0]))
			{
				continue;
			}

			// Distinguish event by colors	
			$color_index = $row->state;
			
			$start = $end = '';
			$duration = !empty($row->duration) && $row->duration != 0 ?
					intval($row->duration) : 2;

			
			if(!empty($row->done_date))
			{
				$start = strtotime($row->done_date);
				$end = strtotime("+$duration hour", $start);
			}
			else if($row->agreed_date)
			{
				$start = strtotime($row->agreed_date);
				$start = $start - ($start % 900); // Rounding to quarter hours
				$end = strtotime("+$duration hour", $start);
			}
			else if(!empty($row->planned_date_start) && !empty($row->planned_date_end))
			{
				$start = strtotime($row->planned_date_start);
				$end = strtotime($row->planned_date_end);
			}
			else
			{
				continue;
			}

			$comment = htmlspecialchars(json_encode($row->comment));

			if(trim($row->name) != '')
			{
				$title = $row->name;
			}
			else
			{
				$title = $ticket_model->get_ticket_type($row->type);
			}

			// Prepare address
			$ap = new Address_point_Model($row->address_point_id);

			$address = $ap->street ? $ap->street->street : $ap->town->quarter;
			$address .= ' ' . $ap->street_number . ', ' . $ap->town->town;

			$events[] = array
			(
				'id' => $row->id,
				'type'	=> $ticket_model->get_ticket_type($row->type),
				'state'	=> '<b>' . __('State') . "</b>: " . __($ticket_model->get_ticket_state($row->state)),
				'priority' => '<b>' . __('Priority') . "</b>: " . __($ticket_model->get_ticket_priority($row->priority)),
				'title'	=> $title,
				'start'	=> $row->state == Ticket_Model::STATE_PLANNED ? date('Y-m-d', $start) : date('Y-m-d\TH:i:s', $start),
				'end'	=> $row->state == Ticket_Model::STATE_PLANNED ? date('Y-m-d', $end) : date('Y-m-d\TH:i:s', $end),
				'editable' => !($row->state == Ticket_Model::STATE_DONE || $row->state == Ticket_Model::STATE_FOR_INVOICING || $row->state == Ticket_Model::STATE_MAKE_CONTRACT) && $can_edit,
				'address' => $address,
				'startEditable ' => True,
				'resizableFromStart' => True,
				'durationEditable'	=> true,
				'droppable' => true,
				'backgroundColor'	=>$events_colors[$color_index], // Green if DONE
				'textColor'	=> '#fff',
				'description'	=> $row->comment != '' ? $comment : __('No comment') . '...',
				'phone'	=> $row->phone,
				'extendedProps' => array
				(
					'url'	=> url_lang::base() . 'ticket_system/show/' . $row->id,
				)
			);
		}

		// Prepare new events list
		foreach($data_new as $new_ticket)
		{
			$comment = htmlspecialchars($new_ticket->comment);

			if(trim($new_ticket->name) != '')
			{
				$title = $new_ticket->name;
			}
			else
			{
				$title = $ticket_model->get_ticket_type($new_ticket->type);
			}

			// Prepare address
			$ap = new Address_point_Model($new_ticket->address_point_id);

			$address = $ap->street ? $ap->street->street : $ap->town->quarter;
			$address .= ' ' . $ap->street_number . ', ' . $ap->town->town;

			$new_events[] = array
			(
				'id' => $new_ticket->id,
				'title' => $title,
				'type' => $ticket_model->get_ticket_type($new_ticket->type),
				'address' => $address,
				'description' => "<i>" . ($new_ticket->comment != '' ? $comment : __('No comment') . '...') . "</i>", 
				'state' => '<b>' . __('State') . "</b>: " . __($ticket_model->get_ticket_state($new_ticket->state)),
				'priority' => '<b>' . __('Priority') . "</b>: " . __($ticket_model->get_ticket_priority($new_ticket->priority)),
				'url'	=> url_lang::base() . 'ticket_system/show/' . $new_ticket->id,
			);
		}

		$view = new View('main');
		$view->calendar_enabled = TRUE;
		$view->title = __('Ticket system') . ": " . __('calendar');
		$view->breadcrumbs = __('Calendar');
		$view->content = new View('ticket_system/show_calendar');
		$view->content->table = NULL;
		$view->content->headline = __('calendar');
		$view->content->filter_form = $filter_form;
		$view->content->events = json_encode($events);
		$view->content->new_events = $new_events;

		// The new frontend draws the calendar itself, so it needs the events with
		// the page. The legacy view reads none of this - it loads
		// json/calendar_tickets over AJAX - and behind the accept check its
		// answer costs exactly what it cost before.
		if (Request::accepts_json())
		{
			$view->content->calendar_events = $this->calendar_events($ticket_model, $can_edit);
			$view->content->calendar_unplanned = $this->calendar_unplanned($ticket_model, $can_edit);
			$view->content->calendar_unplanned_total = $ticket_model->count_unplanned_tickets(
					self::calendar_id_list($this->input->get('plan_states')),
					$this->calendar_unplanned_user()
			);
			$view->content->calendar_technicians = $technicians;
			$view->content->calendar_user_id = $this->user_id ? (int) $this->user_id : NULL;
			$view->content->calendar_can_edit = $can_edit;
		}

		$view->render(TRUE);
	}

	/**
	 * How many tickets waiting for a time the calendar is handed. A list to
	 * pick from, not the whole backlog - the grids are where that is read.
	 */
	const CALENDAR_UNPLANNED_LIMIT = 100;

	/**
	 * The window the calendar is asking about, as timestamps.
	 *
	 * The frontend sends the bounds of the grid it draws, which for a month
	 * reaches into the neighbouring months; without them this answers for the
	 * current month rather than for the whole table.
	 *
	 * @return array
	 */
	private function calendar_window()
	{
		$from = strtotime(self::calendar_text($this->input->get('from')));
		$to = strtotime(self::calendar_text($this->input->get('to')));

		if (!$from)
		{
			$from = strtotime('first day of this month 00:00:00');
		}

		if (!$to || $to < $from)
		{
			$to = strtotime('last day of ' . date('Y-m', $from) . ' 23:59:59');
		}

		return array($from, $to);
	}

	/**
	 * One parameter of the query string as a string.
	 *
	 * Anything can be asked for as an array - `from[]=` arrives as one - and a
	 * cast of that is a warning and a 500 rather than an answer.
	 *
	 * @param mixed $value
	 * @return string
	 */
	private static function calendar_text($value)
	{
		return is_scalar($value) ? (string) $value : '';
	}

	/**
	 * A comma separated list of ids, as numbers and nothing else.
	 *
	 * get_tickets_in_interval() puts these straight into an IN (...) instead of
	 * binding them, so what reaches it must already be integers.
	 *
	 * @param string $value
	 * @return string|null
	 */
	private static function calendar_id_list($value)
	{
		$ids = array();

		foreach (explode(',', self::calendar_text($value)) as $id)
		{
			$id = trim($id);

			if ($id !== '' && ctype_digit($id))
			{
				$ids[] = (int) $id;
			}
		}

		return count($ids) ? implode(',', $ids) : NULL;
	}

	/**
	 * The calendar's events in the window asked about, for the new frontend.
	 *
	 * An appointment is the only thing with a place in the calendar for now: a
	 * ticket carries four different dates and no single deadline, and the
	 * planned window is a span of whole days rather than a meeting. A ticket
	 * with neither an agreed nor a done date has no hour to be drawn at.
	 *
	 * @param Ticket_Model $ticket_model
	 * @param boolean $can_edit
	 * @return array
	 */
	private function calendar_events($ticket_model, $can_edit)
	{
		list($from, $to) = $this->calendar_window();

		// Which states are worth a place in the calendar is the reader's own
		// question - most of the time an arrangement and a plan, but a month
		// read to see what was done wants the done ones too.
		$wanted = self::calendar_id_list($this->input->get('states'));
		$wanted = $wanted ? array_map('intval', explode(',', $wanted)) : NULL;

		$tickets = $ticket_model->get_tickets_in_interval(
				$from, $to, NULL,
				self::calendar_id_list($this->input->get('technicians')),
				self::calendar_id_list($this->input->get('types'))
		)->as_array();

		$ticket_ids = array();

		foreach ($tickets as $ticket)
		{
			$ticket_ids[] = $ticket->id;
		}

		$assigned = $ticket_model->get_assigned_users_of($ticket_ids);

		$events = array();

		foreach ($tickets as $ticket)
		{
			if ($wanted !== NULL AND !in_array((int) $ticket->state, $wanted))
			{
				continue;
			}

			$starts_at = $ticket->agreed_date ? $ticket->agreed_date : $ticket->done_date;
			$at = $starts_at ? strtotime($starts_at) : FALSE;

			// get_tickets_in_interval() also matches a ticket whose planned
			// span merely covers the window, which says nothing about where the
			// appointment itself falls - so the query is a coarse prefilter and
			// the hour actually drawn has to be inside the window asked about.
			if (!$at || $at < $from || $at > $to)
			{
				continue;
			}

			$events[] = array
			(
				'kind' => 'agreed',
				'starts_at' => $starts_at,
				'ends_at' => NULL
			) + self::calendar_ticket(
					$ticket,
					isset($assigned[$ticket->id]) ? $assigned[$ticket->id] : array(),
					$can_edit
			);
		}

		if ($wanted !== NULL AND !in_array(Ticket_Model::STATE_PLANNED, $wanted))
		{
			return $events;
		}

		$drawn = array();

		foreach ($events as $event)
		{
			$drawn[] = (int) $event['id'];
		}

		return array_merge($events, $this->calendar_planned($ticket_model, $can_edit, $from, $to, $drawn));
	}

	/**
	 * The planned windows the period touches, as events of their own.
	 *
	 * A plan is a span of whole days rather than a meeting, so it carries the
	 * day it ends on beside the one it starts on and the calendar draws it as a
	 * band across them. Only a ticket that is actually planned is drawn this
	 * way: a ticket keeps the window it once had after it has been agreed or
	 * done, and drawing that as well would put the same work in the calendar
	 * twice. A ticket already drawn as an appointment is left out here for the
	 * same reason.
	 *
	 * @param Ticket_Model $ticket_model
	 * @param boolean $can_edit
	 * @param integer $from
	 * @param integer $to
	 * @param array $drawn ids already answered with as appointments
	 * @return array
	 */
	private function calendar_planned($ticket_model, $can_edit, $from, $to, $drawn = array())
	{
		$tickets = $ticket_model->get_planned_tickets_in_interval(
				$from, $to,
				self::calendar_id_list($this->input->get('technicians')),
				self::calendar_id_list($this->input->get('types'))
		)->as_array();

		$ticket_ids = array();

		foreach ($tickets as $ticket)
		{
			$ticket_ids[] = $ticket->id;
		}

		$assigned = $ticket_model->get_assigned_users_of($ticket_ids);

		$events = array();

		foreach ($tickets as $ticket)
		{
			if (in_array((int) $ticket->id, $drawn))
			{
				continue;
			}

			$starts = strtotime($ticket->planned_date_start);
			$ends = strtotime($ticket->planned_date_end);

			if (!$starts || !$ends || $ends < $starts)
			{
				continue;
			}

			$events[] = array
			(
				'kind' => 'planned',
				'starts_at' => date('Y-m-d 00:00:00', $starts),
				'ends_at' => date('Y-m-d 23:59:59', $ends)
			) + self::calendar_ticket(
					$ticket,
					isset($assigned[$ticket->id]) ? $assigned[$ticket->id] : array(),
					$can_edit
			);
		}

		return $events;
	}

	/**
	 * One ticket as the calendar reads it, with the enumerations already
	 * resolved into words - the calendar draws a state without knowing the
	 * state table, and keeps the ids beside them because a colour and a filter
	 * are numbers.
	 *
	 * @param object $ticket
	 * @param array $assigned
	 * @param boolean $can_edit
	 * @return array
	 */
	private static function calendar_ticket($ticket, $assigned, $can_edit)
	{
		return array
		(
			'id' => (int) $ticket->id,
			'title' => $ticket->title,
			'contact_name' => $ticket->name,
			'phone' => $ticket->phone,
			'duration' => $ticket->duration,
			'agreed_date' => $ticket->agreed_date,
			'done_date' => $ticket->done_date,
			'planned_date_start' => $ticket->planned_date_start,
			'planned_date_end' => $ticket->planned_date_end,
			'state_id' => (int) $ticket->state,
			'state' => Ticket_Model::get_ticket_state($ticket->state),
			'priority_id' => (int) $ticket->priority,
			'priority' => Ticket_Model::get_ticket_priority($ticket->priority),
			'type_id' => (int) $ticket->type,
			'type' => Ticket_Model::get_ticket_type($ticket->type),
			'member_id' => $ticket->member_id ? (int) $ticket->member_id : NULL,
			'comment' => self::calendar_comment($ticket->comment),
			'assigned_users' => $assigned,
			'can_edit' => (bool) $can_edit
		);
	}

	/**
	 * How much of a comment the calendar's card shows.
	 */
	const CALENDAR_COMMENT_LENGTH = 200;

	/**
	 * The beginning of a ticket's comment as plain text, for the card the
	 * calendar shows over a ticket: its tags and the entities the forms store
	 * it with taken out - a "<" that starts no tag, as in "<5 C", is text -
	 * and what is past the length cut off with an ellipsis.
	 *
	 * @param string $comment
	 * @return string
	 */
	private static function calendar_comment($comment)
	{
		$text = mb_scrub((string) $comment, 'UTF-8');
		$text = preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>|<!--.*?-->/is', ' ', $text);
		$text = preg_replace(
				'/<[!?][^>]*>|<\/?[a-z](?:[^>"\']|"[^"]*"|\'[^\']*\')*>/i', ' ', (string) $text
		);
		$text = html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$text = trim((string) preg_replace('/\s+/u', ' ', $text));

		return mb_strlen($text) > self::CALENDAR_COMMENT_LENGTH
				? rtrim(mb_substr($text, 0, self::CALENDAR_COMMENT_LENGTH)) . '…'
				: $text;
	}

	/**
	 * The tickets waiting to be given a time, for the reader to put into the
	 * calendar.
	 *
	 * Not bounded by the window: a ticket with no appointment is not anywhere
	 * in the calendar yet, so there is no period it would fall inside.
	 *
	 * @param Ticket_Model $ticket_model
	 * @param boolean $can_edit
	 * @return array
	 */
	private function calendar_unplanned($ticket_model, $can_edit)
	{
		$tickets = $ticket_model->get_unplanned_tickets(
				self::CALENDAR_UNPLANNED_LIMIT,
				self::calendar_id_list($this->input->get('plan_states')),
				$this->calendar_unplanned_user()
		)->as_array();

		return self::calendar_tickets($ticket_model, $tickets, $can_edit);
	}

	/**
	 * Whose tickets the panel lists: the reader's own and the unassigned ones
	 * when the calendar is narrowed to them (plan_mine=1), everybody's
	 * otherwise.
	 *
	 * @return integer|NULL
	 */
	private function calendar_unplanned_user()
	{
		return self::calendar_text($this->input->get('plan_mine')) === '1' && $this->user_id
				? (int) $this->user_id
				: NULL;
	}

	/**
	 * Tickets as the calendar reads them, with who is assigned to each.
	 *
	 * @param Ticket_Model $ticket_model
	 * @param array $tickets
	 * @param boolean $can_edit
	 * @return array
	 */
	private static function calendar_tickets($ticket_model, $tickets, $can_edit)
	{
		$ticket_ids = array();

		foreach ($tickets as $ticket)
		{
			$ticket_ids[] = $ticket->id;
		}

		$assigned = $ticket_model->get_assigned_users_of($ticket_ids);
		$answer = array();

		foreach ($tickets as $ticket)
		{
			$answer[] = self::calendar_ticket(
					$ticket,
					isset($assigned[$ticket->id]) ? $assigned[$ticket->id] : array(),
					$can_edit
			);
		}

		return $answer;
	}

	/**
	 * How many tickets a search from the calendar answers with.
	 */
	const CALENDAR_SEARCH_LIMIT = 20;

	/**
	 * Finds tickets of any state for the new frontend's calendar, by id or by
	 * the words of their title, contact, comment or member (q). The calendar
	 * offers what it finds to be opened or given a time.
	 */
	public function calendar_search()
	{
		if (!$this->acl_check_view('Ticket_system_Controller', 'ticket'))
		{
			Controller::error(ACCESS);
		}

		$can_edit = $this->acl_check_edit('Ticket_system_Controller', 'ticket');
		$term = mb_substr(self::calendar_text($this->input->get('q')), 0, 100);

		$ticket_model = new Ticket_Model();
		$found = $ticket_model->search_tickets($term, self::CALENDAR_SEARCH_LIMIT);

		self::calendar_answer(array
		(
			'tickets' => self::calendar_tickets(
					$ticket_model,
					is_array($found) ? $found : $found->as_array(),
					$can_edit
			)
		));
	}

	/**
	 * Answers the new frontend's calendar and stops.
	 *
	 * @param array $data
	 * @param integer $status
	 */
	private static function calendar_answer($data, $status = 200)
	{
		if ($status != 200)
		{
			header('HTTP/1.1 ' . $status);
		}

		header('Content-type: application/json');

		die(json_encode(array
		(
			// The new frontend's POST path reads a refusal's reason from here;
			// left only in the envelope, it would show its own English sentence.
			'message' => isset($data['error']) ? $data['error'] : NULL,
			'_global' => array
			(
				'uri' => url_lang::base() . 'ticket_system/show_calendar',
				'status_messages' => class_exists('status') ? status::consume_memory() : array()
			),
			'data' => $data
		)));
	}

	/**
	 * Moves a ticket to another time, for the new frontend's calendar.
	 *
	 * The legacy calendar posts json/change_ticket_state, which writes back every
	 * field of the event it was handed and checks no right at all. This changes
	 * the dates and nothing else, behind the same right as any other edit of a
	 * ticket, and leaves that endpoint untouched for the legacy page.
	 *
	 * Which dates may move is the caller's business: an appointment moves
	 * agreed_date, a planned span moves both of its days, and the state told
	 * along with them decides which of the two the ticket is now in - only
	 * those two, because they are the states a calendar can say anything about.
	 * How long the work takes is not something a calendar knows. The
	 * change is recorded the way every other edit of a ticket is, or it would be
	 * the one change to a ticket that its history does not remember.
	 *
	 * @param integer $ticket_id
	 */
	public function calendar_move($ticket_id = NULL)
	{
		if (!$this->acl_check_edit('Ticket_system_Controller', 'ticket'))
		{
			Controller::error(ACCESS);
		}

		if (!isset($_SERVER['REQUEST_METHOD']) || strtoupper($_SERVER['REQUEST_METHOD']) != 'POST')
		{
			Controller::error(PAGE);
		}

		$ticket = new Ticket_Model($ticket_id);

		if (!$ticket->id)
		{
			Controller::error(RECORD);
		}

		// An appointment that has been kept is no longer anybody's to move, and
		// the original interface refuses the same three states. Giving a time to
		// a ticket that has none is another thing, and stays allowed.
		$settled = array
		(
			Ticket_Model::STATE_DONE,
			Ticket_Model::STATE_FOR_INVOICING,
			Ticket_Model::STATE_MAKE_CONTRACT
		);

		if (in_array((int) $ticket->state, array(Ticket_Model::STATE_DONE, Ticket_Model::STATE_FOR_INVOICING))
				OR ($ticket->agreed_date AND in_array((int) $ticket->state, $settled)))
		{
			self::calendar_answer(array
			(
				'success' => FALSE,
				'error' => __('Error - cannot update ticket time')
			), 422);
		}

		$agreed = self::calendar_text($this->input->post('agreed_date'));
		$planned_from = self::calendar_text($this->input->post('planned_date_start'));
		$planned_to = self::calendar_text($this->input->post('planned_date_end'));
		$wanted_state = self::calendar_text($this->input->post('state'));
		$moved = FALSE;
		$drop_reminders = FALSE;

		// Only the two states that carry a date of their own may be asked for
		// here. The rest are reached by saying what happened to the work, which
		// is the ticket's own form and not a calendar's business: a done ticket
		// needs the day it was done on, a waiting one the day it closes itself.
		if ($wanted_state !== '')
		{
			$allowed = array(Ticket_Model::STATE_PLANNED, Ticket_Model::STATE_AGREED);

			if (!ctype_digit($wanted_state) OR !in_array((int) $wanted_state, $allowed))
			{
				self::calendar_answer(array
				(
					'success' => FALSE,
					'error' => __('Error - invalid ticket state')
				), 422);
			}

			$wanted_state = (int) $wanted_state;

			// Each state is told by its own date, the way the original interface
			// tells them apart, so one without the other would leave a ticket
			// saying it is arranged with nothing saying when.
			if (($wanted_state == Ticket_Model::STATE_AGREED AND trim($agreed) === '')
					OR ($wanted_state == Ticket_Model::STATE_PLANNED
						AND (trim($planned_from) === '' OR trim($planned_to) === '')))
			{
				self::calendar_answer(array
				(
					'success' => FALSE,
					'error' => __('Error - invalid ticket date')
				), 422);
			}
		}

		if (trim($agreed) !== '')
		{
			$at = strtotime($agreed);

			if (!$at)
			{
				self::calendar_answer(array('success' => FALSE, 'error' => __('Error - invalid ticket date')), 422);
			}

			$ticket->agreed_date = date('Y-m-d H:i:s', $at);
			$moved = TRUE;
		}

		if (trim($planned_from) !== '' || trim($planned_to) !== '')
		{
			$start = strtotime($planned_from);
			$end = strtotime($planned_to);

			if (!$start || !$end || $end < $start)
			{
				self::calendar_answer(array('success' => FALSE, 'error' => __('Error - invalid ticket date')), 422);
			}

			$ticket->planned_date_start = date('Y-m-d', $start);
			$ticket->planned_date_end = date('Y-m-d', $end);
			$moved = TRUE;
		}

		if (!$moved)
		{
			self::calendar_answer(array('success' => FALSE, 'error' => __('Error - invalid ticket date')), 422);
		}

		// Which dates a ticket carries is decided by its state, and json/change_ticket_state
		// decides it the same way: an arranged ticket has an appointment and no
		// done date, a planned one has a window and no appointment. Left as they
		// were, the two would disagree - a ticket planned for next week while
		// still saying it is arranged for yesterday.
		if ($wanted_state === Ticket_Model::STATE_AGREED)
		{
			$ticket->done_date = NULL;
			$ticket->state = Ticket_Model::STATE_AGREED;
		}
		else if ($wanted_state === Ticket_Model::STATE_PLANNED)
		{
			$ticket->agreed_date = NULL;
			$ticket->done_date = NULL;
			$ticket->state = Ticket_Model::STATE_PLANNED;

			// A reminder is set against an appointment, and this has just taken
			// the appointment away. Left standing it would wake up against
			// whatever date the ticket is given next, which is every other
			// path's reason for clearing them here too.
			$drop_reminders = TRUE;
		}

		// Collected before the save, which is the only moment the old values are
		// still there to be collected.
		$changes = $ticket->get_ticket_changes();

		// The reminders, the ticket and the line in its history are one change,
		// as they are on every legacy path that makes it. Taken apart, a save
		// that fails answers that nothing happened while the reminders are
		// already gone.
		try
		{
			$ticket->transaction_start();

			if ($drop_reminders)
			{
				$reminders = new Tickets_reminder_Model();
				$reminders->remove_all_reminders($ticket->id);
			}

			$ticket->save_throwable();

			if (count($changes))
			{
				$change = new Tickets_change_Model();
				$change->ticket_id = $ticket->id;
				$change->user_id = $this->session->get('user_id');
				$change->save_throwable();

				foreach ($changes as $attribute => $values)
				{
					$detail = new Tickets_changes_detail_Model();
					$detail->tickets_change_id = $change->id;
					$detail->attribute = $attribute;
					$detail->old_value = $values['old'];
					$detail->new_value = $values['new'];
					$detail->save_throwable();
				}
			}

			$ticket->transaction_commit();
		}
		catch (Exception $e)
		{
			$ticket->transaction_rollback();

			Log::add_exception($e);

			self::calendar_answer(array
			(
				'success' => FALSE,
				'error' => __('Error - cannot update ticket time')
			), 500);
		}

		self::calendar_answer(array
		(
			'success' => TRUE,
			'id' => (int) $ticket->id,
			'agreed_date' => $ticket->agreed_date,
			'planned_date_start' => $ticket->planned_date_start,
			'planned_date_end' => $ticket->planned_date_end,
			'state_id' => (int) $ticket->state,
			'state' => Ticket_Model::get_ticket_state($ticket->state)
		));
	}
	
	
	/**
	 * Function for adding comment to the ticket
	 * 
	 * @param integer $ticket_id
	 * 
	 * @author Jakub Juračka
	 */
	public function add_comment($ticket_id = NULL)
	{
		// invalid parameter
		if (!$ticket_id)
			Controller::warning(PARAMETER);
		
		// access rights
		if (!$this->acl_check_edit(get_class($this), 'ticket'))
		{
			Controller::Error(ACCESS);
		}

		$ticket = new Ticket_Model($ticket_id);

		if (!$ticket->id)
		{
			Controller::error(RECORD);
		}

		//Get assigned users
		$assigned_users = array();
		$temp_au = $ticket->get_assigned_users();

		foreach ($temp_au as $record)
		{
			$assigned_users[] = $record->user_id;
		}

		/* Get users with access
		 */
		$user_model = new User_Model();
		$all_users = $user_model->select_list_to_ticket();

		// get previous page for redirection
		$prev = Path::instance()->uri(TRUE)->previous(0, 2);
		$redirect_to = NULL;

		if ($prev == 'ticket_system/show')
		{
			$redirect_to = 'ticket_system/show/' . $ticket_id;
		}
		else if ($prev == 'ticket_system/show_all')
		{
			$redirect_to = 'show_all';
		}
		else if($prev == 'ticket_system/map')
		{
			$redirect_to = 'ticket_system/map';
		}

		// Get last 3 comments
		$comments = $ticket->get_comments(NULL, 3);

		// Make grid for comments
		$grid = new Grid('ticket_system', null, array
		(
			'separator' => '<br /><br />',
			'use_paginator' => false,
			'use_selector' => false
		));

		$grid->field('id')
				->label('ID');

		$grid->field('comment')
				->label('comment');

		$grid->field('user_name')
				->label('Added by');

		$grid->field('create_date')
				->label('Created');

		$grid->datasource($comments);

		// Form for adding new comment
		$this->form = new Forge('ticket_system/add_comment/' . $ticket_id);

		$this->form->textarea('comment')
				->label('Comment')
				->rules('required');

		$this->form->submit('Add');


		//Save comment
		if ($this->form->validate())
		{
			$data = $this->form->as_array();
			$comment = $data['comment'];
			$user_id = $this->session->get('user_id');

			$ticket_comment = new Tickets_comment_Model();

			try
			{
				$ticket_comment->transaction_start();

				//save data
				$ticket_comment->ticket_id = $ticket->id;
				$ticket_comment->user_id = $user_id;
				$ticket_comment->comment = $comment;

				$ticket_comment->save_throwable();

				// Send notification users watching current ticket
				if(Settings::get('ticket_watching_enabled') || Settings::get('ticket_notification_technicians'))
				{
					$watcher = new Watcher_Model();

					// Send info about ticket editing
					$message_model = new Message_Model();
					$message = $message_model->get_message_by_type(Message_Model::TICKET_ADD_COMMENT);

					$ap = ($ticket->address_point->street ? $ticket->address_point->street->street : $ticket->address_point->town->quarter)
							. ' ' . $ticket->address_point->street_number . ', ' . $ticket->address_point->town->town;

					$message_data = $this->get_ticket_changes_to_message($ticket, $ticket, $assigned_users, $assigned_users);
					$message_data['address'] = $ap;
					$message_data['new_comment'] = $ticket_comment->comment;

					$ticket_title = !$ticket->title ? ($ticket->name ? $ticket->name : $ticket->member->name) : htmlspecialchars_decode($ticket->title);
					$email_subject = "#$ticket->id - $ticket_title";

					$watcher->send_messages_by_object(
						Watcher_Model::TICKET, 
						$ticket->id, 
						$email_subject,
						$message, 
						$message_data, 
						Settings::get('ticket_watching_enabled') && Settings::get("ticket_watching_comments"));
				}

				// Send phone notifications
				if(module::e('mobile_app') && Settings::get('notification_phone_enabled'))
				{
					$curr_user = new User_Model($this->session->get('user_id'));
					$api_account_token_model = new Api_account_device_Model();
					$notification_model = new Phone_notifications();

					// Get tokens
					$tokens = $api_account_token_model->get_users_tokens($all_users, [$api_account_token_model::T_TICKET_COMMENT]);
					$tokens += $api_account_token_model->get_users_tokens($assigned_users, [$api_account_token_model::T_TICKET_OWN]);
					
					$tokens = array_unique($tokens);

					// Define notification body data
					$data = array
					(
						'id' => $ticket->id,
						'author' => $curr_user->name . ' ' . $curr_user->surname 
					);

					$body =  $comment;
					$notification_model->send_notifications( __('New ticket comment') . ' [' . $ticket->id . '] - ' . $ticket->name . ' - ' . $ticket->get_ticket_type($ticket->type), $body, Phone_notifications::T_TICKET, $data, $tokens);
				}

				$ticket_comment->transaction_commit();

				status::success('New comment was successfully added.');

				if ($redirect_to)
				{
					$this->redirect($redirect_to);
				}
			}
			catch (Exception $ex)
			{
				$ticket_comment->transaction_rollback();
				status::error('Error during saving comment.', $ex, TRUE);
			}
		}

		$view = new View('main');
		$view->title = __('Add comment');
		$view->content = new View('ticket_system/comments');
		$view->content->headline = __('Add comment');
		$view->content->table = $grid;
		$view->content->form = $this->form;
		$view->content->ticket = $ticket;
		$view->render(TRUE);
	}

	/**
	 * Function for changing ticket state.
	 * 
	 * @param integer $ticket_id
	 * 
	 * @author Jakub Juračka
	 */
	public function send_to_device($ticket_id = NULL)
	{
		// access rights
		if (!$this->acl_check_edit(get_class($this), 'ticket') || !(module::e('mobile_app') && Settings::get('notification_phone_enabled')))
		{
			Controller::Error(ACCESS);
		}

		$ticket = new Ticket_Model($ticket_id);

		if (!$ticket->id)
		{
			Controller::error(RECORD);
		}

		$api_account_token_model = new Api_account_device_Model();
		$notification_model = new Phone_notifications();

		//Get users with api accounts and valid tokens
		$user_model = new User_Model();
		$valid_users = $user_model->select_list_to_ticket();

		$enabled_users = $api_account_token_model->filter_users(array_flip($valid_users));

		// Make form
		$form = new Forge('ticket_system/send_to_device/' . $ticket_id);

		$form->set_attr('class', 'form');

		$group_choose = $form->group('')
			->label(__('Choose'));

		$group_choose->dropdown('users[]')
			->label('Users')
			->options($enabled_users)
			->multiple('multiple')
			->size(12);

		$form->submit('Send');

		if ($form->validate())
		{
			try
			{
				$curr_user = new User_Model($this->session->get('user_id'));

				$form_data = $form->as_array();
				$user_ids = $form_data['users'];

				// Get tokens
				$tokens = $api_account_token_model->get_users_tokens($user_ids, $api_account_token_model::T_INFORM);

				// Define notification body data
				$data = array
				(
					'id' => $ticket->id,
					'author' => $curr_user->name . ' ' . $curr_user->surname 
				);

				$body =  $ticket->name . ' - ' . $ticket->get_ticket_type($ticket->type);

				$notification_model->send_notifications(__('Ticket detail') . ' [' . $ticket->id . ']', $body, Phone_notifications::T_TICKET, $data, $tokens);

				status::success('Successfuly sent.');
				$this->redirect('ticket_system/show/' . $ticket->id);
			}
			catch(Exception $e)
			{
				status::error('Error', $e);
			}
		}

		$view = new View('main');
		$view->title = __('Send to the device');
		$view->content = new View('form');
		$view->content->headline = __('Send to the device');
		$view->content->form = $form->html();
		$view->render(TRUE);
	}


	/**
	 * Function for changing ticket state.
	 * 
	 * @param integer $ticket_id
	 * 
	 * @author Jakub Juračka
	 */
	public function change_ticket_state($ticket_id = NULL)
	{
		// access rights
		if (!$this->acl_check_edit(get_class($this), 'ticket'))
		{
			Controller::Error(ACCESS);
		}

		$ticket = new Ticket_Model($ticket_id);
		$notification_device_model = new Api_account_device_Model();
		
		if (!$ticket->id)
		{
			Controller::error(RECORD);
		}
		
		$user_model = new User_Model();
		$rem_model = new Tickets_reminder_Model();

		$all_users = $user_model->select_list_to_ticket();

		//Get assigned users
		$assigned_users = array();
		$temp_au = $ticket->get_assigned_users();

		foreach ($temp_au as $record)
		{
			$assigned_users[] = $record->user_id;
		}

		$technicians = $user_model->select_list_to_ticket();

		//Get ticket states
		$states = array
		(
			0 => '--- ' . __('Choose state') . ' ---'
		) + array_map('__', Ticket_Model::get_all_ticket_states());

		//Get ticket priorities
		$priorities = array_map('__', $ticket->get_all_ticket_priorities());

		// Make form
		$form = new Forge('ticket_system/change_ticket_state/' . $ticket_id);

		$form->set_attr('class', 'form nopopup');

		$group_state = $form->group('')
				->label(__('Set state'));

		$group_state->dropdown('state')
				->label('State')
				->options($states)
				->selected($ticket->state)
				->rules('required')
				->class('ticket_state_order');

		// // Load planned date
		$planned_date_start = date('Y-m-d', self::check_datetime($ticket->planned_date_start));
		$planned_date_end = date('Y-m-d', self::check_datetime($ticket->planned_date_end));

		// // Load done date
		$done_date = date('Y-m-d H:i', self::check_datetime($ticket->done_date));
		$agreed_date = date('Y-m-d H:i', self::check_datetime($ticket->agreed_date));

		$group_state->date('planned_date_start')
				->label('Planned from');			

		$group_state->date('planned_date_end')
				->label('Planned to');			

		$group_state->datetime('agreed_date')
				->label('Agreed on');

		$group_state->datetime('done_date')
				->label('Date of completion');

		$group_state->checkbox('notify_users_enabled');

		$group_state->checkbox('notify_agreed_date_enabled');

		$group_state->input('notify_users');

		$group_state->input('notify_minutes');
		$group_state->input('notify_minutes_enabled');

		$group_state->input('notify_hours');
		$group_state->input('notify_hours_enabled');

		$group_state->input('notify_days');
		$group_state->input('notify_days_enabled');

		$group_state->time('duration')
				->label(__('Duration of work') . ' [h]')
				->value(date('H:i', strtotime($ticket->duration ?? "")));

		$group_state->date('waiting_date_end')
				->label('Auto-close after');

		$group_state->dropdown('priority')
				->label('Priority')
				->options($priorities)
				->selected($ticket->priority);

		$group_state->checkbox('add_attachment')
				->label('Add attachment')
				->checked(FALSE);

		$group_state->input('attachment_name')
				->label('Attachment name')
				->rules('length[0,200]');

		$group_state->input('attachment_comment')
				->label('Attachment comment')
				->rules('length[0,200]');

		$group_state->upload('file')
				->directory(Config::get('files_basepath'));

		$group_state->textarea('comment')
			->label("Add comment");

		$group_state->input('workers[]');

		$group_state->input('worker_hours[]');

		$group_state->input('worker_kilometers[]');

		$group_state->input('worker_amount[]');

		$group_state->input('worker_comments[]');

		$group_state->input('worker_dates[]');

		//if form is validated
		if ($form->validate())
		{
			$form_data = $form->as_array();

			$form_data['notify_minutes'] = $form_data['notify_minutes'] ? abs(intval($form_data['notify_minutes'])) : $form_data['notify_minutes'];
			$form_data['notify_hours'] = $form_data['notify_hours'] ? abs(intval($form_data['notify_hours'])) : $form_data['notify_hours'];
			$form_data['notify_days'] = $form_data['notify_days'] ? abs(intval($form_data['notify_days'])) : $form_data['notify_days'];

			$state = $form_data['state'];
			$comment = $form_data['comment'];

			// Get planned datetime
			$planned_date_start = $form_data['planned_date_start'] ? date("Y-m-d", $form_data['planned_date_start']) : null;
			$planned_date_end = $form_data['planned_date_end'] ? date("Y-m-d", $form_data['planned_date_end']) : null;

			// Agreed date
			$agreed_date = $form_data['agreed_date'] ? date('Y-m-d H:i:s', $form_data['agreed_date']) : null;

			// Get datetime of done work
			$done_date = $form_data['done_date'] ? date('Y-m-d H:i:s', $form_data['done_date']) : null;

			// Get auto-close date
			$auto_close_date = $form_data['waiting_date_end'] ? date("Y-m-d", $form_data['waiting_date_end']) : null;

			// Check data validity
			$errors = [];
			// Save dates by state
			if ($state == Ticket_Model::STATE_PLANNED)
			{
				if(!$form_data['planned_date_start'])
				{
					$errors['planned_date_start'] = __('Invalid date');
				}
				if(!$form_data['planned_date_end'])
				{
					$errors['planned_date_end'] = __('Invalid date');
				}
				if($form_data['planned_date_start'] > $form_data['planned_date_end'])
				{
					$errors['planned_date_start'] = __('Planned from must be lower or equal to Planned to date');
				}
			}
			else if ($state == Ticket_Model::STATE_AGREED)
			{
				if(!$form_data['agreed_date'])
				{
					$errors['agreed_date'] = __('Invalid date');
				}
				else if($form_data['notify_users_enabled'])
				{
					if($form_data['notify_agreed_date_enabled'] && strtotime('now') - $form_data['agreed_date'] >= 0)
					{
						$errors['notify_agreed_date_enabled'] = __('Notify date must be in the future - check the "agreed date".');
					}

					if($form_data['notify_minutes_enabled'] && strtotime('now') - strtotime("-".$form_data['notify_minutes']." minutes", $form_data['agreed_date']) >= 0)
					{
						$errors['notify_minutes'] = __('Notify date must be in the future - check the "agreed date".');
					}

					if($form_data['notify_hours_enabled'] && strtotime('now') - strtotime("-".$form_data['notify_hours']." hours", $form_data['agreed_date']) >= 0)
					{
						$errors['notify_hours'] = __('Notify date must be in the future - check the "agreed date".');
					}

					if($form_data['notify_days_enabled'] && strtotime('now') - strtotime("-".$form_data['notify_days']." days", $form_data['agreed_date']) >= 0)
					{
						$errors['notify_days'] = __('Notify date must be in the future - check the "agreed date".');
					}
				}
			}
			else if ($state == Ticket_Model::STATE_DONE || 
					$state == Ticket_Model::STATE_FOR_INVOICING ||
					$state == Ticket_Model::STATE_MAKE_CONTRACT)
			{
				if(!$form_data['done_date'])
				{
					$errors['done_date'] = __('Invalid date');
				}
			}
			else if($state == Ticket_Model::STATE_WAITING)
			{
				if(!$form_data['waiting_date_end'])
				{
					$errors['waiting_date_end'] = __('Invalid date');
				}
			}

			if(!count($errors))
			{
				try
				{
					$old_ticket = clone $ticket;

					$ticket->transaction_start();

					if($state == Ticket_Model::STATE_AGREED)
					{
						$rem_model->remove_managable_reminders($ticket->id, $this->session->get('user_id'));
					}
					else if($state == Ticket_Model::STATE_NEW || $state == Ticket_Model::STATE_PLANNED)
					{
						// Remove reminders, if state is changed from "agreed"
						$rem_model->remove_all_reminders($ticket->id);
					}

					// Save dates by state
					if ($state == Ticket_Model::STATE_NEW)
					{
						$ticket->planned_date_start = NULL;
						$ticket->planned_date_end = NULL;
						$ticket->agreed_date = NULL;
						$ticket->done_date = NULL;
					}
					else if ($state == Ticket_Model::STATE_PLANNED)
					{
						$ticket->planned_date_start = $planned_date_start;
						$ticket->planned_date_end = $planned_date_end;
						$ticket->done_date = NULL;
						$ticket->agreed_date = NULL;
					}
					else if($state == Ticket_Model::STATE_IN_PROGRESS)
					{
						$ticket->done_date = NULL;
						$ticket->agreed_date = $ticket->state == Ticket_Model::STATE_AGREED ? $ticket->agreed_date : NULL;
					}
					else if ($state == Ticket_Model::STATE_AGREED)
					{
						$ticket->agreed_date = $agreed_date;
						$ticket->done_date = NULL;

						if($form_data['notify_users_enabled'])
						{
							$protected_reminders = arr::from_objects($rem_model->get_self_created_reminders($ticket->id), 'user_id');

							$user_id_list = [];
							// Get reminder user list
							if($form_data['notify_users'] == 'me')
							{
								$user_id_list = [$this->session->get('user_id')];
							}
							else if($form_data['notify_users'] == 'all')
							{
								$user_id_list = $assigned_users;
							}

							if($form_data['notify_agreed_date_enabled'])
							{
								foreach($user_id_list as $user_id)
								{
									if(in_array($user_id, $protected_reminders)) continue;

									// Save notification record
									$reminder = new Tickets_reminder_Model();
									$reminder->ticket_id = $ticket->id;
									$reminder->minutes = 0;
									$reminder->days = 0;
									$reminder->hours = 0;
									$reminder->state = Tickets_reminder_Model::STATE_PENDING;
									$reminder->self_created = $user_id == $this->session->get('user_id') ? Tickets_reminder_Model::YES : Tickets_reminder_Model::NO;
									$reminder->user_id = $user_id;
									$reminder->save();
								}
							}

							if($form_data['notify_minutes_enabled'] && $form_data['notify_minutes'] > 0)
							{
								foreach($user_id_list as $user_id)
								{
									if(in_array($user_id, $protected_reminders)) continue;

									// Save notification record
									$reminder = new Tickets_reminder_Model();
									$reminder->ticket_id = $ticket->id;
									$reminder->minutes = $form_data['notify_minutes'];
									$reminder->state = Tickets_reminder_Model::STATE_PENDING;
									$reminder->self_created = $user_id == $this->session->get('user_id') ? Tickets_reminder_Model::YES : Tickets_reminder_Model::NO;
									$reminder->user_id = $user_id;
									$reminder->save();
								}
							}

							if($form_data['notify_hours_enabled'] && $form_data['notify_hours'] > 0)
							{
								foreach($user_id_list as $user_id)
								{
									if(in_array($user_id, $protected_reminders)) continue;

									// Save notification record
									$reminder = new Tickets_reminder_Model();
									$reminder->ticket_id = $ticket->id;
									$reminder->hours = $form_data['notify_hours'];
									$reminder->state = Tickets_reminder_Model::STATE_PENDING;
									$reminder->self_created = $user_id == $this->session->get('user_id') ? Tickets_reminder_Model::YES : Tickets_reminder_Model::NO;
									$reminder->user_id = $user_id;
									$reminder->save();
								}
							}

							if($form_data['notify_days_enabled'] && $form_data['notify_days'] > 0)
							{
								foreach($user_id_list as $user_id)
								{
									if(in_array($user_id, $protected_reminders)) continue;

									// Save notification record
									$reminder = new Tickets_reminder_Model();
									$reminder->ticket_id = $ticket->id;
									$reminder->days = $form_data['notify_days'];
									$reminder->state = Tickets_reminder_Model::STATE_PENDING;
									$reminder->self_created = $user_id == $this->session->get('user_id') ? Tickets_reminder_Model::YES : Tickets_reminder_Model::NO;
									$reminder->user_id = $user_id;
									$reminder->save();
								}
							}
						}
					}
					else if ($state == Ticket_Model::STATE_DONE || 
							$state == Ticket_Model::STATE_FOR_INVOICING || 
							$state == Ticket_Model::STATE_MAKE_CONTRACT)
					{
						$ticket->done_date = $done_date;
					}
					else if ($state == Ticket_Model::STATE_WAITING)
					{
						$ticket->auto_close_date = $auto_close_date;
					}
					else
					{
						throw new Exception("Wrong ticket state.");
					}

					// Save another data
					$ticket->state = $form_data['state'];
					$ticket->priority = $form_data['priority'];
					$ticket->duration = $form_data['duration'];

					// Get changes and save them
					$ticket_changes = $ticket->get_ticket_changes();

					$ticket->save_throwable();

					// Add comment if set
					if($comment && trim(strval($comment)) !== '')
					{
						// Add ticket edit info to the comment
						$adj_comment = __('Ticket state change') . ': <b>' . $ticket->get_ticket_state($ticket->state) . "</b>\n\n<br/>" . __("Comment") . ': ' . $comment;

						$ticket_comment = new Tickets_comment_Model();

						$ticket_comment->ticket_id = $ticket->id;
						$ticket_comment->comment = $adj_comment;
						$ticket_comment->user_id = $this->session->get('user_id');

						$ticket_comment->save_throwable();

						// Add info to the changes
						if(count($ticket_changes))
						{
							$ticket_changes['added_comment'] = array
							(
								'old' => '',
								'new' => $comment
							);
						}
					}
					
					if(count($ticket_changes))
					{
						$ticket_changes_model = new Tickets_change_Model();
						$ticket_changes_model->ticket_id = $ticket->id;
						$ticket_changes_model->user_id = $this->session->get('user_id');

						$ticket_changes_model->save_throwable();

						// Save changes detail
						foreach($ticket_changes as $attr => $values)
						{
							$ticket_change_detail = new Tickets_changes_detail_Model();

							$ticket_change_detail->tickets_change_id = $ticket_changes_model->id;
							$ticket_change_detail->attribute = $attr;
							$ticket_change_detail->old_value = $values['old'];
							$ticket_change_detail->new_value = $values['new'];

							$ticket_change_detail->save_throwable();
						}
					}

					if($form_data['add_attachment'] && isset($_FILES['file']))
					{	
						$directory = '';
						if (File_Model::check_path($ticket->id, 'tickets_attachments'))
						{
							$directory = 'tickets_attachments/' . $ticket->id . '/';
						}
						else
						{
							status::error('Permission denied');
							$this->redirect('ticket_system/show/' . $ticket_id);
						}

						$file = new File_Model();
						$suffix = '.' . pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);

						$file_name = text::cs_utf2ascii($form_data['attachment_name']);
						
						$iterator = 1;
						$file_append = '';
						do
						{
							$exists = $file->file_path_exists($directory . $file_name . $file_append . $suffix);

							if($exists)
							{
								$file_append = '('. $iterator . ')';
							}

							$iterator++;
						}
						while ($exists);

						$file_name = $file_name . $file_append;

						$file_path = Config::get('files_basepath') . $_FILES['file']['name'];
						$new_file_path = Config::get('files_basepath') . $directory . $file_name . $suffix;

						if (!(file_exists($file_path) && rename($file_path, $new_file_path)))
						{
							throw new Exception('Error with saving file.');
						}

						$file->name = $file_name . $suffix;
						$file->comment = $form_data['attachment_comment'];
						$file->mime = $_FILES['file']['type'];
						$file->path = $directory . $file_name . $suffix;
						$file->size = $_FILES['file']['size'];
						$file->hash = sha1_file($new_file_path, true);
						$file->created = date("Y-m-d H:i:s");
						$file->creator_id = $this->session->get('user_id');
						$file->file_category_id = File_category_Model::T_TICKET_ATTACHMENTS;
						$file->save_throwable();

						$ticket->add($file);

						$ticket->save_throwable();

						$ticket->transaction_commit();
						status::success('Attachment successfully added to ticket');
					}

					if($form_data['add_attachment'] && !isset($_FILES['file']))
					{
						status::warning('Attachment was not added.');
					}

					// Add works
					if(!empty($form_data['workers']) && count($form_data['workers']))
					{
						// Check if report exists
						$report_id = ORM::factory('job_report')->where('ticket_id', $ticket->id)->find()->id;
						$report_id = $report_id ? $report_id : NULL;

						foreach($form_data['workers'] as $order => $user_id)
						{
							$user = new User_Model($user_id);
							$h = $form_data['worker_hours'][$order];

							if(!$user->id || !$h)
							{
								continue;
							}

							// Convert hours to float
							$h = explode(':', $h);

							$hours = floatval($h[0]) + floatval($h[1])/60;

							$job = new Job_Model();

							$job->ticket_id = $ticket->id;
							$job->job_report_id = $report_id;
							$job->user_id = $user->id;
							$job->hours = $hours;
							$job->date = $form_data['worker_dates'][$order];
							$job->create_date = date('Y-m-d H:i:s');
							$job->added_by_id = $this->session->get('user_id');
							$job->description = $form_data['worker_comments'][$order];
							$job->suggest_amount = $form_data['worker_amount'][$order];
							$job->km = $form_data['worker_kilometers'][$order];
							$job->state = Vote_Model::STATE_NEW;

							$job->save_throwable();
						}
					}

					// Send notification users watching current ticket
					if(count($ticket_changes))
					{
						// Send mobile notifications
						if(module::e('mobile_app') && Settings::get('notification_phone_enabled'))
						{
							$users = array_flip($all_users);

							$tokens = $notification_device_model->get_users_tokens($users, [$notification_device_model::T_TICKET_EDIT]);
							$tokens += $notification_device_model->get_users_tokens($assigned_users, [$notification_device_model::T_TICKET_OWN]);

							$tokens = array_unique($tokens);

							$curr_user = new User_Model($this->session->get('user_id'));
							$notification_model = new Phone_notifications();

							// Define notification body data
							$data = array
							(
								'id' => $ticket->id,
								'author' => $curr_user->name . ' ' . $curr_user->surname 
							);

							$notification_model->send_notifications(
								__('Ticket state changed') . ' [' . $ticket->id . ']', 
								$ticket->name . ' - ' . $ticket->get_ticket_type($ticket->type), 
								Phone_notifications::T_TICKET, 
								$data, 
								$tokens);
						}	

						$watcher = new Watcher_Model();

						// Send info about ticket editing
						$message_model = new Message_Model();
						$message = $message_model->get_message_by_type(Message_Model::TICKET_EDIT);

						$ap = ($ticket->address_point->street ? $ticket->address_point->street->street : $ticket->address_point->town->quarter)
								. ' ' . $ticket->address_point->street_number . ', ' . $ticket->address_point->town->town;

						$message_data = $this->get_ticket_changes_to_message($old_ticket, $ticket, $assigned_users, $assigned_users);
						$message_data['address'] = $ap;

						$ticket_title = !$ticket->title ? ($ticket->name ? $ticket->name : $ticket->member->name) : htmlspecialchars_decode($ticket->title);
						$email_subject = "#$ticket->id - $ticket_title";

						$watcher->send_messages_by_object(
							Watcher_Model::TICKET, 
							$ticket->id, 
							$email_subject,
							$message, 
							$message_data, 
							Settings::get('ticket_watching_enabled') && Settings::get("ticket_watching_edit"));
					}

					$ticket->transaction_commit();

					status::success('Ticket was successfully edited.');
					$this->noredirect = false;
					$this->dialog_redirect_json_aware(Request::accepts_json()
							? 'ticket_system/show/' . $ticket->id
							: Path::instance()->previous());
				}
				catch (Exception $ex)
				{
					$ticket->transaction_rollback();
					status::error('Error occured during editing the ticket.', $ex);
				}
			}
		}

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('ticket_system/show_all', 'Tickets',
						$this->acl_check_view('Ticket_system_Controller', 'ticket'))
				->link('members/show/' . $ticket->member_id, __("Member") . ": " . $ticket->member->name)
				->link('ticket_system/show/' . $ticket->id,
					__('Ticket') . " $ticket->id: " . ($ticket->title ? $ticket->title : $ticket->get_ticket_type($ticket->type)),
						$this->acl_check_view('Ticket_system_Controller', 'ticket'))
				->text(__('Change state'));
		
		$reminders = $rem_model->get_all_ticket_reminders($ticket->id)->as_array();
		$grouped_reminders = $rem_model->get_grouped_managable_reminders($ticket->id, $this->session->get('user_id'));

		$reminder_data = array
		(
			'notify_users_enabled' => count($reminders) ? 1 : 0,
			'notify_users' => count(array_filter($reminders, function($el) {return $el->self_created != Tickets_reminder_Model::YES;})) ? 'all' : 'me',
			'is_user_technician' => in_array($this->session->get('user_id'), $assigned_users),
			'notify_agreed_date_enabled' => $grouped_reminders['in_agreed_date'] || false,
			'notify_minutes' => $grouped_reminders['in_minutes'] ?? 10,
			'notify_minutes_enabled' => $grouped_reminders['in_minutes'] || false,
			'notify_hours' => $grouped_reminders['in_hours'] ?? 1,
			'notify_hours_enabled' => $grouped_reminders['in_hours'] || false,
			'notify_days' => $grouped_reminders['in_days'] ?? 1,
			'notify_days_enabled' => $grouped_reminders['in_days'] || false
		);

		// Same gate the legacy view uses to decide between the "log work"
		// table and the "cannot add work" message.
		$can_add_work = !count($ticket->job_reports) ||
				$ticket->job_reports[0]->state == Job_report_Model::STATE_NEW;

		$view = new View('main');
		$view->title = __('Change ticket state');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('ticket_system/change_ticket_state');
		$view->content->form_renderer = 'change_ticket_state';
		$view->content->headline = __('Change ticket state');
		$view->content->errors = isset($errors) ? $errors : array();
		$view->content->technicians = $technicians;
		$view->content->current_user = $this->session->get('user_id');
		$view->content->states = $states;
		$view->content->priorities = $priorities;
		$view->content->ticket = $ticket;
		$view->content->ticket_type = __($ticket->get_ticket_type($ticket->type));
		$view->content->planned_date_start = $planned_date_start;
		$view->content->planned_date_end = $planned_date_end;
		$view->content->done_date = $done_date;
		$view->content->agreed_date = $agreed_date;
		$view->content->reminder_data = $reminder_data;
		$view->content->can_add_work = $can_add_work;
		$view->content->default_waiting_date_end = Ticket_Model::get_default_waiting_end_date();
		$view->content->form_data = isset($form_data) ? $form_data : null;
		$view->render(TRUE);
	}

	/**
	 * Picking a member fills the ticket's contact details from the member's
	 * own, as views/js/__pieces/ticket.php does through
	 * json/get_member_detail on change (JS-07). The address is only offered:
	 * the member's connecting place or domicile, whichever differs from the
	 * ticket's, replaces the whole address point once picked (#9).
	 *
	 * @return array
	 */
	private static function member_effect()
	{
		return array
		(
			'type'		=> 'fill_fields',
			'url'		=> 'json/get_member_detail',
			'param'		=> 'id',
			'fields'	=> array
			(
				array('field' => 'name', 'value' => 'name'),
				array('field' => 'phone', 'value' => 'phones.0'),
				array('field' => 'email', 'value' => 'emails.0')
			),
			'offer'		=> array
			(
				'title'		=> __('Set the ticket address by the member') . '?',
				'options'	=> 'address_points',
				'compare'	=> array('town_id', 'street_id', 'street_number'),
				'selection_effect' => array
				(
					'type'		=> 'fill_fields',
					'url'		=> 'json/get_address_point',
					'param'		=> 'id',
					'clears'	=> array('named_address_point'),
					'fields'	=> array
					(
						array('field' => 'address_point_name', 'value' => 'name'),
						array('field' => 'town_id', 'value' => 'town_id', 'when' => 'id'),
						array('field' => 'street_id', 'value' => 'street_id', 'when' => 'id'),
						array('field' => 'street_number', 'value' => 'street_number', 'when' => 'id'),
						array('field' => 'country_id', 'value' => 'country_id', 'when' => 'id'),
						array('field' => 'gpsx', 'value' => 'gpsx', 'when' => 'id'),
						array('field' => 'gpsy', 'value' => 'gpsy', 'when' => 'id'),
						array('field' => 'allow_invalid', 'empty' => 'street_number', 'when' => 'id')
					)
				)
			)
		);
	}

	/**
	 * Adds new ticket
	 * 
	 * @param $spec_id Member_id/Address_point_id Not required, but can be used for autofill  
	 * @param $is_address_point - Flag that specify the type of spec_id
	 * 
	 * @author Jakub Juračka
	 */
	public function add($spec_id = NULL, $type = False)
	{	
		// access rights
		if (!$this->acl_check_new(get_class($this), 'ticket'))
		{
			Controller::Error(ACCESS);
		}

		$member_id = NULL;
		$address_point_id = NULL;
		$default_type = NULL;
		$default_techs = NULL;

		if($type == self::T_ADDRESS_POINT)
		{
			$address_point_id = $spec_id;
			$default_type = Settings::get('default_ticket_address_point');
		}
		else if($type == self::T_MEMBER)
		{
			$member_id = $spec_id;
			$default_type = Settings::get('default_ticket_member');
		}
		else if($type == self::T_DEVICE)
		{
			$device = new Device_Model($spec_id);
			$address_point_id = $device->address_point_id;
			$member_id = $device->user->member_id;
			
			$default_type = Settings::get('default_ticket_device');
		}
		else if($type == self::T_FAST_TICKET)
		{
			$member_id = Settings::get('default_member_fast_add');
			$member_model = new Member_Model($member_id);
			$address_point_id = $member_model->address_point->id;
			$default_type = Settings::get('default_ticket_fast_add');
			$default_techs = explode(',', Settings::get('default_techs_fast_add'));
		}

		// Get members to dropdown - only the pre-selected one (if any) is
		// included, the rest are found via search_options() below instead
		// of loading the entire members table.
		$arr_members = array
		(
			0 => '--- ' . __('Non-member') . ' ---'
		);

		// towns with zip code and quarter
		$arr_towns = array
		(
			NULL => '--- ' . __('Select town') . ' ---'
		) + ORM::factory('town')->select_list_with_quater();

		// countries
		$arr_countries = ORM::factory('country')->where('enabled', 1)->select_list('id', 'country_name');

		// streets
		$arr_streets = array
		(
			NULL => '--- ' . __('Without street') . ' ---'
		) + ORM::factory('street')->select_list('id', 'street');

		$states = array
		(
			0 => '--- ' . __('Choose state') . ' ---'
		) + array_map('__', Ticket_Model::get_all_ticket_states());

		// Get priorities
		$priorities = array_map('__', Ticket_Model::get_all_ticket_priorities());

		/* Get users */
		$user_model = new User_Model();
		$users = $user_model->select_list_to_ticket();

		$member = new Member_Model($member_id);
		if(!$address_point_id)
		{
			$address_point_id = $member->address_point_id;
		}

		if (!whisper::searches())
		{
			$arr_members += ORM::factory('member')->select_list('id', 'name');
		}
		else if ($member->id)
		{
			$arr_members[$member->id] = $member->name;
		}

		$address_point = new Address_point_Model($address_point_id);

		// Get enum types
		$enum_type_model = new Enum_type_Model();
		
		$types = $enum_type_model->get_values(Enum_type_Model::TICKET_TYPE_ID);
		asort($types);

		// Get phones/emails
		$us_cont_model = new Users_contacts_Model();

		$phones_db = $us_cont_model->get_contacts_by_member_and_type($member->id, Contact_Model::TYPE_PHONE, TRUE, TRUE, TRUE, TRUE);
		$emails_db = $us_cont_model->get_contacts_by_member_and_type($member->id, Contact_Model::TYPE_EMAIL, TRUE, TRUE, TRUE, TRUE);

		$phones = $emails = array();

		foreach($phones_db as $phone)
		{
			$phones[] = $phone->value;
		}
		
		foreach($emails_db as $email)
		{
			$emails[] = $email->value;
		}

		$phones = array_unique($phones);
		$emails = array_unique($emails);

		$this->form = new Forge('ticket_system/add');

		$group_basic = $this->form->group('')
				->label(__('Basic'));

		$group_basic->input('title')
			->label('Ticket subject')
			->rules('length[0,40]');

		$group_basic->dropdown('type')
				->label('Ticket type')
				->options($types)
				->selected($default_type);

		$group_basic->textarea('comment')
				->label('Comment');

		if (!Request::accepts_json())
		{
			$group_basic->checkbox('add_attachment')
					->label('Add attachment')
					->checked(FALSE);

			$group_basic->input('attachment_name')
					->rules('length[0,200]');

			$group_basic->input('attachment_comment')
					->rules('length[0,200]');

			$group_basic->upload('file')
				->directory(Config::get('files_basepath'));
		}

		$group_contact = $this->form->group('')
				->label(__('Contact info'));

		$group_contact->dropdown('member_id')
				->label('Member')
				->options($arr_members)
				->selected($member->id)
				->style('width:200px')
				->filter_button('members')
				->selection_effect(self::member_effect())
				->search_options('json/member_options', 2, __('Search member by name or ID'));

		$group_contact->input('name')
				->label('Name and surname')
				->value($member ? $member->name : '');

		$group_contact->input('phone')
				->label('phone')
				->value(isset($phones[0]) ? $phones[0] : '');

		$group_contact->input('email')
				->label('email')
				->value(isset($emails[0]) ? $emails[0] : '');

		$address_group = $this->form->group('Address');

		Address_points_Controller::create_address_point_form($address_group, $address_point);

		$group_state = $this->form->group('')
				->label(__('State info'));

		$group_state->dropdown('state')
				->label('State')
				->options($states)
				->selected(($type == self::T_FAST_TICKET) ? Ticket_Model::STATE_NEW : NULL)
				->rules('required')
				->class('ticket_state_order');

		//Rounding for default value of Planned date
		$minutes = intval(date('i')) < 30;

		$hours = $minutes ? date('H') : date('H', strtotime('+1 hour'));
		$minutes = $minutes ? '30' : '00';

		$group_state->date('planned_date_start')
				->label('Planned from')
				->years(date('Y'))
				->months(date('m'))
				->days(date('d'))
				->value(date('Y-m-d'))
				->visible_if(array('field' => 'state', 'in' => array(Ticket_Model::STATE_PLANNED)));

		$group_state->date('planned_date_end')
				->label('Planned to')
				->years(date('Y'))
				->months(date('m'))
				->days(date('d'))
				->value(date('Y-m-d', strtotime('+10 days')))
				->visible_if(array('field' => 'state', 'in' => array(Ticket_Model::STATE_PLANNED)));

		$group_state->datetime('agreed_date')
				->label('Agreed on')
				->years(date('Y'))
				->months(date('m'))
				->days(date('d'))
				->value(date('Y-m-d ' . $hours . ':' . $minutes, strtotime('+1 days')))
				->reveal_if(array('field' => 'state', 'in' => array(Ticket_Model::STATE_AGREED)));

		$group_state->datetime('done_date')
				->label('Date of completion')
				->years(date('Y'))
				->months(date('m'))
				->days(date('d'))
				->value(date('Y-m-d H:i'))
				->visible_if(array('field' => 'state', 'in' => array(
					Ticket_Model::STATE_DONE, Ticket_Model::STATE_FOR_INVOICING, Ticket_Model::STATE_MAKE_CONTRACT
				)));

		$group_state->time('duration')
				->value('02:00')
				->label(__('Duration of work') . ' [h]')
				->visible_if(array('field' => 'state', 'not_in' => array(Ticket_Model::STATE_WAITING)));

		$group_state->date('waiting_date_end')
				->label('Auto-close after')
				->value(Ticket_Model::get_default_waiting_end_date())
				->visible_if(array('field' => 'state', 'in' => array(Ticket_Model::STATE_WAITING)));

		$group_state->dropdown('priority')
				->label('Priority')
				->options($priorities)
				->visible_if(array('field' => 'state', 'in' => array(
					Ticket_Model::STATE_NEW, Ticket_Model::STATE_PLANNED,
					Ticket_Model::STATE_AGREED, Ticket_Model::STATE_IN_PROGRESS
				)));

		$group_technicians = $this->form->group('')
				->label(__('Assigned technicians'));

		$group_technicians->dropdown('assigned_users[]')
				->label('Users')
				->options($users)
				->selected($default_techs)
				->multiple('multiple')
				->size(12);

		$this->form->submit('Add');

		//if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();
			
			$match = array();

			$state = $form_data['state'];

			// Get planned datetime
			$planned_date_start = date("Y-m-d", $form_data['planned_date_start']);
			$planned_date_end = date("Y-m-d", $form_data['planned_date_end']);

			// Agreed date
			$agreed_date = date('Y-m-d H:i', $form_data['agreed_date']);
			$auto_close_date = date("Y-m-d", empty($form_data['waiting_date_end']) ? null : $form_data['waiting_date_end']);

			// Get datetime of done work
			$done_date = date('Y-m-d H:i', $form_data['done_date']);

			// Check data validity
			$errors = [];
			// Save dates by state
			if ($state == Ticket_Model::STATE_PLANNED)
			{
				if(!$form_data['planned_date_start'])
				{
					$errors['planned_date_start'] = 'Invalid date';
				}
				if(!$form_data['planned_date_end'])
				{
					$errors['planned_date_end'] = 'Invalid date';
				}
				if($form_data['planned_date_start'] > $form_data['planned_date_end'])
				{
					$errors['planned_date_start'] = 'Planned from must be lower or equal then Planned to date';
				}
			}
			else if ($state == Ticket_Model::STATE_AGREED || $state == Ticket_Model::STATE_IN_PROGRESS)
			{
				if(!$form_data['agreed_date'])
				{
					$errors['agreed_date'] = 'Invalid date';
				}
			}
			else if ($state == Ticket_Model::STATE_DONE || 
					$state == Ticket_Model::STATE_FOR_INVOICING ||
					$state == Ticket_Model::STATE_MAKE_CONTRACT)
			{
				if(!$form_data['done_date'])
				{
					$errors['done_date'] = 'Invalid date';
				}
			}			

			// Make new ticket
			$ticket = new Ticket_Model();

			try
			{
				$ticket->transaction_start();

				// Save dates by state
				if ($state == Ticket_Model::STATE_NEW)
				{
					$ticket->planned_date_start = NULL;
					$ticket->planned_date_end = NULL;
					$ticket->agreed_date = NULL;
					$ticket->done_date = NULL;
				}
				else if ($state == Ticket_Model::STATE_PLANNED)
				{
					$ticket->planned_date_start = $planned_date_start;
					$ticket->planned_date_end = $planned_date_end;
					$ticket->done_date = NULL;
				}
				else if ($state == Ticket_Model::STATE_AGREED || 
						$state == Ticket_Model::STATE_IN_PROGRESS)
				{
					$ticket->agreed_date = $agreed_date;
					$ticket->done_date = NULL;
				}
				else if ($state == Ticket_Model::STATE_DONE || 
						$state == Ticket_Model::STATE_FOR_INVOICING || 
						$state == Ticket_Model::STATE_MAKE_CONTRACT)
				{
					$ticket->done_date = $done_date;
				}
				else if ($state == Ticket_Model::STATE_WAITING)
				{
					$ticket->auto_close_date = $auto_close_date;
				}
				else
				{
					throw new Exception("Wrong ticket state.");
				}

				$ticket->user_id = $this->session->get('user_id');
				$ticket->address_point_id = Address_points_Controller::get_address_point_from_form($form_data);
				$ticket->comment = $form_data['comment'];
				$ticket->type = $form_data['type'];
				$ticket->title = $form_data['title'];
				$ticket->member_id = $form_data['member_id'] == 0 ? NULL : $form_data['member_id'];
				$ticket->state = $form_data['state'];

				// priority/duration are only shown (visible_if()) for a subset
				// of states - when hidden, the frontend omits them from the
				// POST and $form_data[...] arrives NULL, which would
				// otherwise store a bogus 0 instead of leaving them unset.
				if (!Request::accepts_json() || in_array($state, array(Ticket_Model::STATE_NEW, Ticket_Model::STATE_PLANNED,
						Ticket_Model::STATE_AGREED, Ticket_Model::STATE_IN_PROGRESS)))
				{
					$ticket->priority = $form_data['priority'];
				}

				if (!Request::accepts_json() || $state != Ticket_Model::STATE_WAITING)
				{
					$ticket->duration = $form_data['duration'];
				}

				$ticket->name = $form_data['name'];
				$ticket->phone = $form_data['phone'];
				$ticket->email = $form_data['email'];

				$ticket->save_throwable();

				if(!empty($form_data['add_attachment']))
				{
					$directory = '';
					if (File_Model::check_path($ticket->id, 'tickets_attachments'))
					{
						$directory = 'tickets_attachments/' . $ticket->id . '/';
					}
					else
					{
						status::error('Permission denied');
						$this->redirect('ticket_system/show/' . $ticket->id);
					}

					$file = new File_Model();
					$suffix = '.' . pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
					$file_name = text::cs_utf2ascii($form_data['attachment_name']);

					$file_path = Config::get('files_basepath') . $_FILES['file']['name'];
					$new_file_path = Config::get('files_basepath') . $directory . $file_name . $suffix;

					if (!(file_exists($file_path) && rename($file_path, $new_file_path)))
					{
						throw new Exception('Error with saving file.');
					}

					$file->name = $file_name . $suffix;
					$file->comment = $form_data['attachment_comment'];
					$file->mime = $_FILES['file']['type'];
					$file->path = $directory . $file_name . $suffix;
					$file->size = $_FILES['file']['size'];
					$file->hash = sha1_file($new_file_path, true);
					$file->created = date("Y-m-d H:i:s");
					$file->creator_id = $this->session->get('user_id');
					$file->file_category_id = File_category_Model::T_TICKET_ATTACHMENTS;
					$file->save_throwable();

					$ticket->add($file);

					$ticket->save_throwable();

					$ticket->transaction_commit();
					status::success('Attachment successfully added to ticket');
				}

				// Save assigned technicians
				$techs = empty($form_data['assigned_users']) ? array() : $form_data['assigned_users'];
				$techs_text = '';

				foreach ($techs as $user_id)
				{
					$user = new User_Model($user_id);
					$ticket->add($user);

					$techs_text .= $user->name . ' ' . $user->surname . ', ';
				}

				$techs_text = rtrim(trim($techs_text), ',');

				$ticket->save_throwable();

				// Send notif to watchers?
				if(Settings::get('ticket_watching_enabled') || Settings::get('ticket_notification_technicians'))
				{
					$aro_group_id = Settings::get('ticket_watching_aro_group_id');

					$watcher = new Watcher_Model();
					$message_model = new Message_Model();

					// Set new watching rule
					$watcher->add_group_to_object($aro_group_id, Watcher_Model::TICKET, $ticket->id);

					$message_data = array
					(
						'user'	=> $ticket->user->name . ' ' . $ticket->user->surname,
						'name'	=> $ticket->name,
						'address' => $ticket->address_point,
						'contact' => html::anchor_html("tel:$ticket->phone", $ticket->phone) . ' ; ' . html::anchor_html("mailto:$ticket->email", $ticket->email),
						'type'	=> $ticket->get_ticket_type($ticket->type),
						'comment'	=> $ticket->comment,
						'priority'	=> $ticket->get_ticket_priority($ticket->priority),
						'state'	=> $ticket->get_ticket_state($ticket->state),
						'planned_date_start' => $ticket->planned_date_start ? date('d.m.Y', strtotime($ticket->planned_date_start)) : __('Not set'),
						'planned_date_end' => $ticket->planned_date_end ? date('d.m.Y', strtotime($ticket->planned_date_end)) : __('Not set'),
						'agreed_date' => $ticket->agreed_date ? date('d.m.Y H:i', strtotime($ticket->agreed_date)) : __('Not set'),
						'done_date' => $ticket->done_date ? date('d.m.Y', strtotime($ticket->done_date)) : __('Not set'),
						'duration'	=> $ticket->duration ? $ticket->duration . 'h' : __('Not set'),
						'link'	=> html::anchor_html(url_lang::base() . 'ticket_system/show/' . $ticket->id, 'Link'),
						'techs'	=> $techs_text
					);

					// Send info about new ticket if required
					if(Settings::get('ticket_watching_enabled') && Settings::get("ticket_watching_add"))
					{
						$message_new = $message_model->get_message_by_type(Message_Model::TICKET_NEW);

						$ticket_title = !$ticket->title ? ($ticket->name ? $ticket->name : $ticket->member->name) : htmlspecialchars_decode($ticket->title);
						$email_subject = "#$ticket->id - $ticket_title";

						// Send notification about new ticket added
						$watcher->send_messages_by_object(
							Watcher_Model::TICKET, 
							$ticket->id, 
							$email_subject,
							$message_new, 
							$message_data, 
							True);
					}

					// Send email notification to technicians
					if(count($techs) && Settings::get('ticket_notification_technicians'))
					{
						$message_tech = $message_model->get_message_by_type(Message_Model::TICKET_NOTIF_TECHS);
						$email_tech_subject = __('Ticket') . " [ID:$ticket->id]";

						$message_text = htmlspecialchars_decode(
							Message_Model::render_template($message_tech->email_text, $message_data)
						);

						// Set watching to technicians?
						if(Settings::get('ticket_technicians_autowatch'))
						{
							$watcher->add_watchers_to_object($techs, Watcher_Model::TICKET, $ticket->id);

							$message_suffix = __('You will be automatically informed on future ticket changes.');
							$message_suffix .= ' ' .  __('Ticket watching can be turned off in %s.', html::anchor_html(url_lang::base() . 'ticket_system/show/' . $ticket->id, __('here')));

							$message_text .= '<br/><label style="color: red;">' . $message_suffix . '</label>';
						}
						
						foreach($techs as $user_id)
						{
							Mail_message_Model::create(
								User_Model::ASSOCIATION, $user_id,
								htmlspecialchars($email_tech_subject),
								$message_text
							);
						}

					}	
				}

				// Send phone notifications
				if(module::e('mobile_app') && Settings::get('notification_phone_enabled'))
				{
					$curr_user = new User_Model($this->session->get('user_id'));
					$api_account_token_model = new Api_account_device_Model();
					$notification_model = new Phone_notifications();

					// Get tokens
					$techs_tokens = $api_account_token_model->get_users_tokens(array_diff($techs, [$curr_user->id]), $api_account_token_model::T_TICKET_OWN);
					// Delete techs from user list
					$other_users = array_diff(array_flip($users), $techs, [$curr_user->id]);
					$all_tokens = $api_account_token_model->get_users_tokens($other_users, $api_account_token_model::T_TICKET_NEW);

					// Define notification body data
					$data = array
					(
						'id' => $ticket->id,
						'author' => $curr_user->name . ' ' . $curr_user->surname 
					);

					$body =  $ticket->name . ' - ' . $ticket->get_ticket_type($ticket->type);

					$notification_model->send_notifications(__('New ticket assigned') . ' [' . $ticket->id . ']', $body, Phone_notifications::T_TICKET, $data, $techs_tokens);
					$notification_model->send_notifications(__('New ticket added') . ' [' . $ticket->id . ']', $body, Phone_notifications::T_TICKET, $data, $all_tokens);
				}
				
				$ticket->transaction_commit();

				status::success('New ticket was successfully added.');
				$this->dialog_redirect_json_aware('ticket_system/show/', $ticket->id);
			}
			catch (Exception $ex)
			{
				$ticket->transaction_rollback();
				status::error('Error during adding new ticket.', $ex);
			}
		}

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('ticket_system/show_all', 'Tickets',
						$this->acl_check_view(get_class($this), 'ticket'))
				->text('Add new ticket');

		$view = new View('main');
		$view->title = __('Add new ticket');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->headline = __('Add new ticket');
		$view->content->form = $this->form;
		$view->render(TRUE);
	}

	/**
	 * Edit ticket
	 * 
	 * @param integet $ticket_id 
	 * @author Jakub Juračka
	 */
	public function edit($ticket_id = NULL)
	{
		// access rights
		if (!$this->acl_check_edit(get_class($this), 'ticket'))
		{
			Controller::Error(ACCESS);
		}

		$ticket = new Ticket_Model($ticket_id);

		if (!$ticket->id || !$ticket_id)
		{
			Controller::warning(PARAMETER);
		}

		// Member dropdown is searched asynchronously (see search_options()
		// below) instead of loading the whole members table - only the
		// currently selected member (if any) needs to be here, to supply its
		// label until the user searches for something else.
		$arr_members = array
		(
			0 => '--- ' . __('Non-member') . ' ---'
		);

		if (!whisper::searches())
		{
			$arr_members += ORM::factory('member')->select_list('id', 'name');
		}
		else if ($ticket->member_id && $ticket->member->id)
		{
			$arr_members[$ticket->member_id] = $ticket->member->name;
		}

		// towns with zip code and quarter
		$arr_towns = array
		(
			NULL => '--- ' . __('Select town') . ' ---'
		) + ORM::factory('town')->select_list_with_quater();

		// countries
		$arr_countries = ORM::factory('country')->where('enabled', 1)->select_list('id', 'country_name');

		// streets
		$arr_streets = array
		(
			NULL => '--- ' . __('Without street') . ' ---'
		) + ORM::factory('street')->select_list('id', 'street');

		$states = array
		(
			0 => '--- ' . __('Choose state') . ' ---'
		) + array_map('__', Ticket_Model::get_all_ticket_states());

		//Get assigned users
		$assigned_users = array();
		$temp_au = $ticket->get_assigned_users();

		foreach ($temp_au as $record)
		{
			$assigned_users[] = $record->user_id;
		}

		// Get priorities
		$priorities = array_map('__', Ticket_Model::get_all_ticket_priorities());

		// Get enum types
		$enum_type_model = new Enum_type_Model();

		/* Get users
		 * For speed improvment are loaded only ...
		 */
		$user_model = new User_Model();
		$users = $user_model->select_list_to_ticket();

		$types = $enum_type_model->get_values(Enum_type_Model::TICKET_TYPE_ID);
		asort($types);

		$form = new Forge('ticket_system/edit/' . $ticket_id);

		$group_basic = $form->group('')
				->label(__('Basic'));

		$group_basic->input('title')
				->label('Ticket subject')
				->value(htmlspecialchars_decode($ticket->title ?? ""))
				->rules('length[0,40]');

		$group_basic->dropdown('type')
				->label('Ticket type')
				->options($types)
				->selected($ticket->type);

		$group_basic->textarea('comment')
				->label('Comment')
				->value($ticket->comment);

		$attachments = $ticket->get_ticket_attachments($ticket->id);

		// The new frontend posts this form as application/x-www-form-urlencoded
		// (see postRequest's {contentType: "form"}), which can't carry a real
		// file upload - rather than show a file picker that silently can't
		// work, this whole cluster is left out of the JSON/API response
		// entirely. The legacy HTML view (a real multipart <form>) is
		// unaffected - it still gets these fields exactly as before.
		// Ticket attachments have their own working "Add attachment" action
		// elsewhere on the ticket page either way.
		if(count($attachments) < 10 && !Request::accepts_json())
		{
			$group_basic->checkbox('add_attachment')
							->label('Add attachment')
							->checked(FALSE);

			$group_basic->input('attachment_name')
					->rules('length[0,200]');

			$group_basic->input('attachment_comment')
					->rules('length[0,200]');

			$group_basic->upload('file')
				->directory(Config::get('files_basepath'));
		}


		$group_contact = $form->group('')
				->label(__('Contact info'));

		$group_contact->dropdown('member_id')
				->label('Member')
				->options($arr_members)
				->style('width:200px')
				->selected($ticket->member_id)
				->search_options('json/member_options', 2, __('Search member by name or ID'))
				->selection_effect(self::member_effect())
				->filter_button('members');

		$group_contact->input('name')
				->label('Name and surname')
				->value($ticket->name);

		$group_contact->input('phone')
				->label('phone')
				->value($ticket->phone);

		$group_contact->input('email')
				->label('email')
				->value($ticket->email);

		$address_group = $form->group('Address');

		Address_points_Controller::create_address_point_form($address_group, $ticket->address_point);

		$group_state = $form->group('')
				->label(__('State info'));

		$group_state->dropdown('state')
				->label('State')
				->options($states)
				->rules('required')
				->selected($ticket->state)
				->class('ticket_state_order');

		// Load planned date
		$planned_date_start = self::check_datetime($ticket->planned_date_start);
		$planned_date_end = self::check_datetime($ticket->planned_date_end, '+10 days');

		// Load done date
		$done_date = self::check_datetime($ticket->done_date);

		$group_state->date('planned_date_start')
				->label('Planned from')
				->value($planned_date_start)
				->visible_if(array('field' => 'state', 'in' => array(Ticket_Model::STATE_PLANNED)));

		$group_state->date('planned_date_end')
				->label('Planned to')
				->value($planned_date_end)
				->visible_if(array('field' => 'state', 'in' => array(Ticket_Model::STATE_PLANNED)));

		$group_state->datetime('agreed_date')
				->label('Agreed on')
				->value($ticket->agreed_date ? $ticket->agreed_date : strtotime('now'))
				->visible_if(array('field' => 'state', 'in' => array(Ticket_Model::STATE_AGREED)));

		$group_state->datetime('done_date')
				->label('Date of completion')
				->value($done_date)
				->visible_if(array('field' => 'state', 'in' => array(
					Ticket_Model::STATE_DONE, Ticket_Model::STATE_FOR_INVOICING, Ticket_Model::STATE_MAKE_CONTRACT
				)));

		$group_state->time('duration')
				->value($ticket->duration)
				->label(__('Duration of work') . ' [h]')
				->visible_if(array('field' => 'state', 'not_in' => array(Ticket_Model::STATE_WAITING)));

		// The legacy edit() form never seeded this from the ticket's own
		// stored auto_close_date (unlike add(), which explicitly sets it to
		// null) - re-opening edit on a WAITING ticket showed today's date
		// instead of the real value. Fixed here rather than left as-is.
		$group_state->date('waiting_date_end')
				->label('Auto-close after')
				->value($ticket->auto_close_date ? $ticket->auto_close_date : Ticket_Model::get_default_waiting_end_date())
				->visible_if(array('field' => 'state', 'in' => array(Ticket_Model::STATE_WAITING)));

		$group_state->dropdown('priority')
				->label('Priority')
				->options($priorities)
				->selected($ticket->priority)
				->visible_if(array('field' => 'state', 'in' => array(
					Ticket_Model::STATE_NEW, Ticket_Model::STATE_PLANNED,
					Ticket_Model::STATE_AGREED, Ticket_Model::STATE_IN_PROGRESS
				)));

		$group_technicians = $form->group('')
				->label(__('Assigned technicians'));

		$group_technicians->dropdown('assigned_users[]')
				->label('Users')
				->options($users)
				->selected($assigned_users)
				->multiple('multiple')
				->size(12);

		$form->submit('Edit');

		//if form is validated
		if ($form->validate())
		{
			$form_data = $form->as_array();

			$match = array();

			$state = $form_data['state'];
			
			// Get planned datetime
			$planned_date_start = @date("Y-m-d", $form_data['planned_date_start']);
			$planned_date_end = @date("Y-m-d", $form_data['planned_date_end']);

			// Agreed date
			$agreed_date = date('Y-m-d H:i:s', $form_data['agreed_date']);

			// Get datetime of done work
			$done_date = date('Y-m-d  H:i:s', $form_data['done_date']);

			// Get auto-close date
			$auto_close_date = date("Y-m-d", $form_data['waiting_date_end']);

			// Check data validity
			$errors = [];
			// Save dates by state
			if ($state == Ticket_Model::STATE_PLANNED)
			{
				if(!$form_data['planned_date_start'])
				{
					$errors['planned_date_start'] = 'Invalid date';
				}
				if(!$form_data['planned_date_end'])
				{
					$errors['planned_date_end'] = 'Invalid date';
				}
				if($form_data['planned_date_start'] > $form_data['planned_date_end'])
				{
					$errors['planned_date_start'] = 'Planned from must be lower or equal then Planned to date';
				}
			}
			else if ($state == Ticket_Model::STATE_AGREED || $state == Ticket_Model::STATE_IN_PROGRESS)
			{
				if(!$form_data['agreed_date'])
				{
					$errors['agreed_date'] = 'Invalid date';
				}
			}
			else if ($state == Ticket_Model::STATE_DONE || 
					$state == Ticket_Model::STATE_FOR_INVOICING ||
					$state == Ticket_Model::STATE_MAKE_CONTRACT)
			{
				if(!$form_data['done_date'])
				{
					$errors['done_date'] = 'Invalid date';
				}
			}
			else if($state == Ticket_Model::STATE_WAITING)
			{
				if(!$form_data['waiting_date_end'])
				{
					$errors['waiting_date_end'] = __('Invalid date');
				}
			}

			try
			{
				$user_model->transaction_start();

				$old_ticket = clone $ticket;

				$address_point_id = Address_points_Controller::get_address_point_from_form($form_data);

				Address_point_Model::update_address_point($ticket, $address_point_id);

				$rem_model = new Tickets_reminder_Model();
				
				// Save dates by state
				if ($state == Ticket_Model::STATE_NEW)
				{
					$ticket->planned_date_start = NULL;
					$ticket->planned_date_end = NULL;
					$ticket->agreed_date = NULL;
					$ticket->done_date = NULL;
					// Remove all reminders
					$rem_model->remove_all_reminders($ticket->id);
				}
				else if ($state == Ticket_Model::STATE_PLANNED)
				{
					$ticket->planned_date_start = $planned_date_start;
					$ticket->planned_date_end = $planned_date_end;
					$ticket->done_date = NULL;
					$ticket->agreed_date = NULL;
					// Remove all reminders
					$rem_model->remove_all_reminders($ticket->id);
				}
				else if($state == Ticket_Model::STATE_IN_PROGRESS)
				{
					$ticket->done_date = NULL;
					$ticket->agreed_date = $ticket->state == Ticket_Model::STATE_AGREED ? $ticket->agreed_date : NULL;
				}
				else if ($state == Ticket_Model::STATE_AGREED)
				{
					$ticket->agreed_date = $agreed_date;
					$ticket->done_date = NULL;
				}
				else if ($state == Ticket_Model::STATE_DONE || 
						$state == Ticket_Model::STATE_FOR_INVOICING || 
						$state == Ticket_Model::STATE_MAKE_CONTRACT)
				{
					$ticket->done_date = $done_date;
				}
				else if ($state == Ticket_Model::STATE_WAITING)
				{
					$ticket->auto_close_date = $auto_close_date;
				}
				else
				{
					throw new Exception("Wrong ticket state.");
				}

				$ticket->comment = html_entity_decode($form_data['comment']);
				$ticket->type = $form_data['type'];
				$ticket->title = $form_data['title'];
				$ticket->member_id = $form_data['member_id'] ? $form_data['member_id'] : NULL;
				$ticket->name = $form_data['name'];
				$ticket->state = $form_data['state'];

				// priority/duration are only shown (visible_if()) for a subset
				// of states - when hidden, the frontend omits them from the
				// POST and $form_data[...] arrives NULL/empty, which would
				// otherwise blow the ticket's real value away with a bogus 0.
				if (!Request::accepts_json() || in_array($state, array(Ticket_Model::STATE_NEW, Ticket_Model::STATE_PLANNED,
						Ticket_Model::STATE_AGREED, Ticket_Model::STATE_IN_PROGRESS)))
				{
					$ticket->priority = $form_data['priority'];
				}

				if (!Request::accepts_json() || $state != Ticket_Model::STATE_WAITING)
				{
					$ticket->duration = $form_data['duration'];
				}

				$ticket->phone = $form_data['phone'];
				$ticket->email = $form_data['email'];

				// Get changes and save
				$ticket_changes = $ticket->get_ticket_changes();
				
				if(count($ticket_changes))
				{
					$ticket_changes_model = new Tickets_change_Model();
					$ticket_changes_model->ticket_id = $ticket->id;
					$ticket_changes_model->user_id = $this->session->get('user_id');

					$ticket_changes_model->save_throwable();

					// Save changes detail
					foreach($ticket_changes as $attr => $values)
					{
						$ticket_change_detail = new Tickets_changes_detail_Model();

						$ticket_change_detail->tickets_change_id = $ticket_changes_model->id;
						$ticket_change_detail->attribute = $attr;
						$ticket_change_detail->old_value = $values['old'];
						$ticket_change_detail->new_value = $values['new'];

						$ticket_change_detail->save_throwable();
					}
				}

				$ticket->save_throwable();

				// Absent entirely (not just falsy) when this form was built
				// for the new frontend's JSON/API path, which never adds
				// these fields at all - see the group_basic block above.
				if(!empty($form_data['add_attachment']))
				{
					$directory = '';
					if (File_Model::check_path($ticket->id, 'tickets_attachments'))
					{
						$directory = 'tickets_attachments/' . $ticket->id . '/';
					}
					else
					{
						status::error('Permission denied');
						$this->redirect('ticket_system/show/' . $ticket_id);
					}

					$file = new File_Model();
					$suffix = '.' . pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
					$file_name = text::cs_utf2ascii($form_data['attachment_name']);
					
					$iterator = 1;
					$file_append = '';
					do
					{
						$exists = $file->file_path_exists($directory . $file_name . $file_append . $suffix);

						if($exists)
						{
							$file_append = '('. $iterator . ')';
						}

						$iterator++;
					}
					while ($exists);

					$file_name = $file_name . $file_append;

					$file_path = Config::get('files_basepath') . $_FILES['file']['name'];
					$new_file_path = Config::get('files_basepath') . $directory . $file_name . $suffix;

					if (!(file_exists($file_path) && rename($file_path, $new_file_path)))
					{
						throw new Exception('Error with saving file.');
					}

					$file->name = $file_name . $suffix;
					$file->comment = $form_data['attachment_comment'];
					$file->mime = $_FILES['file']['type'];
					$file->path = $directory . $file_name . $suffix;
					$file->size = $_FILES['file']['size'];
					$file->hash = sha1_file($new_file_path, true);
					$file->created = date("Y-m-d H:i:s");
					$file->creator_id = $_SESSION['user_id'];
					$file->file_category_id = File_category_Model::T_TICKET_ATTACHMENTS;
					$file->save_throwable();

					$ticket->add($file);

					$ticket->save_throwable();

					$ticket->transaction_commit();
					status::success('Attachment successfully added to ticket');
				}


				$old_techs = $assigned_users;
				// Delete old and save new assigned technicians
				$ticket->delete_assigned_technicians();

				$techs = empty($form_data['assigned_users']) ? array() : $form_data['assigned_users'];

				foreach ($techs as $user_id)
				{
					$user = new User_Model($user_id);
					$ticket->add($user);
				}

				$ticket->save_throwable();

				$watcher = new Watcher_Model();
				
				// Send phone notifications
				if(module::e('mobile_app') && Settings::get('notification_phone_enabled') && (count($ticket_changes) > 0 || count(array_diff($techs, $old_techs)) > 0))
				{
					$curr_user = new User_Model($this->session->get('user_id'));
					$api_account_token_model = new Api_account_device_Model();
					$notification_model = new Phone_notifications();

					// Define notification body data
					$data = array
					(
						'id' => $ticket->id,
						'author' => $curr_user->name . ' ' . $curr_user->surname 
					);

					$new_techs = array_diff($techs, $old_techs);

					// Info for new assigned users
					if(count($new_techs) > 0)
					{
						$tokens = $api_account_token_model->get_users_tokens($new_techs, $api_account_token_model::T_TICKET_OWN);

						$notification_model->send_notifications(
							__('Ticket assigned') . ' [' . $ticket->id . ']', 
							$ticket->name . ' - ' . $ticket->get_ticket_type($ticket->type), 
							Phone_notifications::T_TICKET, 
							$data, 
							$tokens);
					}
					// Info about changes
					else if(count($ticket_changes))
					{
						$notif_users = array_diff(array_flip($users) + $techs, $new_techs, [Session::instance()->get('user_id')]);

						// Get tokens
						$tokens = $api_account_token_model->get_users_tokens($notif_users, [$api_account_token_model::T_TICKET_EDIT, $api_account_token_model::T_TICKET_OWN]);

						$notification_model->send_notifications(
							__('Ticket edited') . ' [' . $ticket->id . ']', 
							$ticket->name . ' - ' . $ticket->get_ticket_type($ticket->type), 
							Phone_notifications::T_TICKET, 
							$data, 
							$tokens);
						}
				}

				// Send notification to the users watching current ticket
				if(count($ticket_changes) || count(array_diff($old_techs, $techs)) || count(array_diff($techs, $old_techs)))
				{
					// Send info about ticket editing
					$message_model = new Message_Model();
					$message = $message_model->get_message_by_type(Message_Model::TICKET_EDIT);

					// Get and compare address points
					$old_ap = ($old_ticket->address_point->street_id ? $old_ticket->address_point->street->street : $old_ticket->address_point->town->quarter)
							. ' ' . $old_ticket->address_point->street_number . ', ' . $old_ticket->address_point->town->town;
					$new_ap = ($ticket->address_point->street_id ? $ticket->address_point->street->street : $ticket->address_point->town->quarter)
							. ' ' . $ticket->address_point->street_number . ', ' . $ticket->address_point->town->town;

					$message_data = $this->get_ticket_changes_to_message($old_ticket, $ticket, $old_techs, $techs);
					$message_data['address'] = self::compare_changes($old_ap, $new_ap);

					$ticket_title = !$ticket->title ? ($ticket->name ? $ticket->name : $ticket->member->name) : htmlspecialchars_decode($ticket->title);
					$email_subject = "#$ticket->id - $ticket_title";
					
					$watcher->send_messages_by_object(
						Watcher_Model::TICKET, 
						$ticket->id, 
						$email_subject,
						$message, 
						$message_data, 
						Settings::get('ticket_watching_enabled') && Settings::get("ticket_watching_edit"));
				}

				$user_model->transaction_commit();

				status::success('Ticket was successfully edited.');

				$this->dialog_redirect_json_aware('ticket_system/show/', $ticket->id);
			}
			catch (Exception $ex)
			{
				$user_model->transaction_rollback();
				status::error('Error during editing the ticket.', $ex);
			}
		}

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('ticket_system/show_all', 'Tickets',
						$this->acl_check_view('Ticket_system_Controller', 'ticket'))
				->link('members/show/' . $ticket->member_id, __("Member") . ": " . $ticket->member->name)
				->link('ticket_system/show/' . $ticket->id,
					__('Ticket') . " $ticket->id: " . ($ticket->title ? $ticket->title : $ticket->get_ticket_type($ticket->type)),
						$this->acl_check_view('Ticket_system_Controller', 'ticket'))
				->text(__('Edit'));

		$view = new View('main');
		$view->title = __('Edit ticket');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->headline = __('Edit ticket');
		// The bare Forge object (not ->html()) so JSON/API responses can
		// carry its structured field data - the legacy HTML view still
		// renders it fine, since Forge::__toString() is invoked automatically
		// when the object is echoed by application/views/form.php.
		$view->content->form = $form;
		$view->render(TRUE);
	}

	/**
	 * Summarize ticket changes and returns array with values to the message
	 * 
	 * @param Ticket_Model $old_ticket
	 * @param Ticket_Model $new_ticket
	 * 
	 * @return array
	 */
	public function get_ticket_changes_to_message($old_ticket = NULL, $new_ticket = NULL, $old_techs = array(), $new_techs = array(), $current_user = NULL)
	{
	    // required attributes of ticket object
	    $required_attributes = array('id', 'phone', 'email', 'name', 'type', 'title', 'comment', 'priority', 'state', 'duration');
	
		// check if tickets are valid
		if(!is_object($old_ticket) ||
		    !is_object($new_ticket) ||
			!test::object_has_attributes((object) $old_ticket->as_array(), $required_attributes) ||
			!test::object_has_attributes((object) $new_ticket->as_array(), $required_attributes)
		)
			return array();

		$curr_user = $current_user ?  new User_Model($current_user) : new User_Model($this->session->get('user_id'));

		$old_contact = $old_ticket->phone . ', ' . $old_ticket->email;
		$new_contact = $new_ticket->phone . ', ' . $new_ticket->email;

		$changes = array
		(
			'ticket_id'	=> $new_ticket->id,
			'user'		=> $curr_user->name . ' ' . $curr_user->surname,
			'name'		=> self::compare_changes($old_ticket->name, $new_ticket->name),
			'contact'	=> self::compare_changes($old_contact, $new_contact),
			'type'		=> self::compare_changes($old_ticket->get_ticket_type($old_ticket->type), $new_ticket->get_ticket_type($new_ticket->type)),
			'title'		=> self::compare_changes($old_ticket->title, $new_ticket->title),
			'comment'	=> self::compare_changes($old_ticket->comment, $new_ticket->comment),
			'priority'	=> self::compare_changes($old_ticket->get_ticket_priority($old_ticket->priority), $new_ticket->get_ticket_priority($new_ticket->priority)),
			'state'		=> self::compare_changes($old_ticket->get_ticket_state($old_ticket->state), $new_ticket->get_ticket_state($new_ticket->state)),
			'planned_date_start'	=> self::compare_changes(strtotime($old_ticket->planned_date_start ?? ""), strtotime($new_ticket->planned_date_start ?? ""), True),
			'planned_date_end'	=> self::compare_changes(strtotime($old_ticket->planned_date_end ?? ""), strtotime($new_ticket->planned_date_end ?? ""), True),
			'agreed_date'	=> self::compare_changes(strtotime($old_ticket->agreed_date ?? ""), strtotime($new_ticket->agreed_date ?? ""), True),
			'auto_close_date'	=> self::compare_changes(strtotime($old_ticket->auto_close_date ?? ""), strtotime($new_ticket->auto_close_date ?? ""), True),
			'done_date'	=> self::compare_changes(strtotime($old_ticket->done_date ?? ""), strtotime($new_ticket->done_date ?? ""), True),
			'duration'	=> self::compare_changes($old_ticket->duration, $new_ticket->duration) . 'h',
			'techs'		=> self::compare_changes($old_techs, $new_techs),
			'ticket_anchor'	=> html::anchor_html(url_lang::base() . 'ticket_system/show/' . $new_ticket->id, 'Link')
		);

		return $changes;
	}

	/**
	 * Compares two values and return string result
	 * 
	 * @param string|array $old
	 * @param string|array $new
	 * @param boolean $time_values
	 * 
	 * @return string
	 */
	public static function compare_changes($old, $new, $time_values = False)
	{
		// Proccess techs
		if(is_array($old) && is_array($new))
		{
			$result = '';
			foreach($old as $t)
			{
				$user = new User_Model($t);

				if(in_array($t, $new))
				{
					$result .= $user->name . ' ' . $user->surname . ', ';
					unset($new[array_search($t, $new)]);
					continue;
				}

				$result .= "<span style='color: red;'>$user->name $user->surname</span>, ";
			}

			foreach($new as $t)
			{
				$user = new User_Model($t);

				$result .= "<span style='color: green;'>$user->name $user->surname</span>, ";
			}

			$result = rtrim(trim($result), ',');

			return $result;
		}

		if($old === $new || !strcmp($old ?? "", $new ?? ""))
		{
			if($time_values)
			{
				$f = date("H:i", $new ?? "") == '00:00' ? 'd.m.Y' : 'H:i d.m.Y';
				$new = $new ? date($f, $new) : __('Not set');
			}

			return $new;
		}

		if($time_values)
		{
			$f = date("H:i", $old ?? "") == '00:00' ? 'd.m.Y' : 'H:i d.m.Y';
			$old = $old ? date($f, $old) : __('Not set');
			$f = date("H:i", $new ?? "") == '00:00' ? 'd.m.Y' : 'H:i d.m.Y';
			$new = $new ? date($f, $new) : __('Not set');
		}

		return "<span style='color: red;'>$old</span> => <span style='color: green;'>$new</span>";
	}


	/**
	 * Helper for checking datetime validity
	 * 
	 * @param string $datetime
	 * @return int
	 */
	private static function check_datetime($datetime, $default_add = 'now')
	{
		if ($datetime == '' || $datetime == NULL)
		{
			return strtotime($default_add);
		}
		else
		{
			return strtotime($datetime);
		}
	}

	/** 
	 * Set/unset watching of ticket to current user
	 * 
	 * @param integer $ticket_id
	 */
	public function toggle_watcher($ticket_id = NULL)
	{
		// access rights
		if (!$this->acl_check_view(get_class($this), 'ticket'))
		{
			Controller::Error(ACCESS);
		}

		$ticket = new Ticket_Model($ticket_id);

		if (!$ticket_id || !$ticket->id)
		{
			Controller::Error(RECORD);
		}

		$watcher_model = new Watcher_Model();
		$user_id = $this->session->get('user_id');

		try
		{
			// Is set?
			$is_set = $watcher_model->is_set_watcher($user_id, Watcher_Model::ARO_USER, $watcher_model::TICKET, $ticket->id);

			if($is_set)
			{
				$watcher_model->delete_watcher_by_object($user_id, Watcher_Model::ARO_USER, $watcher_model::TICKET, $ticket->id);
			}
			else
			{
				$watcher_model->add_watchers_to_object(array($user_id), Watcher_Model::TICKET, $ticket->id);
			}
		}
		catch(Exception $e)
		{
			status::error('Watcher cannot be set.');
		}

		$this->dialog_redirect_json_aware('ticket_system/show/' . $ticket->id);
	}


	/**
	 * Shows ticket detail
	 * 
	 * @param integer $id
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $page_word
	 * @param integer $page
	 * 
	 * @author Jakub Juračka
	 */
	public function show($id, $limit_results = 10, $order_by = 'create_date',
			$order_by_direction = 'DESC', $page_word = 'page', $page = 1)
	{
		// access rights
		if (!$this->acl_check_view(get_class($this), 'ticket'))
		{
			Controller::Error(ACCESS);
		}
		
		$ticket = new Ticket_Model($id);

		if (!$id || !$ticket->id)
		{
			Controller::Error(RECORD);
		}

		// Check, if work reports can be managed
		$avail_work_reports = Settings::get('works_enabled');

		// Show notifiaction if missing report and ticket is DONE
		if($avail_work_reports &&
			($ticket->state == Ticket_Model::STATE_DONE || 
			$ticket->state == Ticket_Model::STATE_FOR_INVOICING ||
			$ticket->state == Ticket_Model::STATE_MAKE_CONTRACT
			) && !count($ticket->job_reports))
		{
			$add_work_report_link = '<a href="' . html::specialchars(
				url_lang::site('work_reports/add_ticket_work_report/' . $ticket->id),
				FALSE
			) . '">' . __('Here') . '</a>';
			status::warning(
				'Missing report - new report can be added %s.',
				TRUE,
				array($add_work_report_link)
			);
		}

		$comment_model = new Tickets_comment_Model();
		$job_model = new Job_Model();
		
		$total = $comment_model->count_comments_changes_by_ticket($ticket->id);
		
		if (($sql_offset = ($page - 1) * $limit_results) > $total)
		{
			$sql_offset = 0;
		}
		
		// Get comments and ticket changes
		$comments_changes = $comment_model->get_comments_changes_by_ticket(
				$ticket->id, $sql_offset, $limit_results,
				$order_by, $order_by_direction);

		// Is active watching?
		$watcher_model = new Watcher_Model();
		$is_active_watching = $watcher_model->is_set_watcher(
			$this->session->get('user_id'),
			Watcher_Model::ARO_USER,
			Watcher_Model::TICKET,
			$ticket->id);

		// Page-level actions for the new frontend (the legacy view
		// ticket_system/show.php builds these same anchors inline at the
		// top of the page) - structured objects, matching PageHeader's
		// links shape, not html::anchor() strings.
		$links = array();

		if ($this->acl_check_edit(get_class($this), 'ticket'))
		{
			$links[] = array(
				'title' => __('Edit'),
				'url' => 'ticket_system/edit/' . $ticket->id,
				'attributes' => array('class' => 'popup_link'),
			);

			$links[] = array(
				'title' => __('Change state'),
				'url' => 'ticket_system/change_ticket_state/' . $ticket->id,
				'attributes' => array('class' => 'popup_link'),
			);
		}

		$links[] = array(
			'title' => $is_active_watching
				? __('Turn off ticket watching')
				: __('Turn on ticket watching'),
			'url' => 'ticket_system/toggle_watcher/' . $ticket->id,
		);

		if (module::e('mobile_app') && Settings::get('notification_phone_enabled'))
		{
			$links[] = array(
				'title' => __('Send to the device'),
				'url' => 'ticket_system/send_to_device/' . $ticket->id,
				'attributes' => array('class' => 'popup_link'),
			);
		}

		// Address point to string
		$ap = $ticket->address_point;
		$address = $ap->street->street ? $ap->street->street : $ap->town->quarter;
		$address .= ' ' . $ap->street_number . ', ';
		$address .= $ap->town->town . ', ' . $ap->town->zip_code;

		// Get enum priority
		$priority = __($ticket->get_ticket_priority($ticket->priority));

		// Get assigned technicians
		$assigned_technicians = $ticket->get_assigned_users();
		
		$assigned_techs = new Grid('ticket_system/show', null, array
		(
			'use_paginator'	   			=> false,
			'use_selector'	   			=> false,
			'total_items'				=> count($assigned_technicians)
		));
		
		$assigned_techs->field('user_id')
				->label('ID');
		
		$assigned_techs->field('name');
		
		$assigned_techs->datasource($assigned_technicians);

		// Check gps
		if ($ticket->address_point->gps != NULL)
		{
			$gps_result = ORM::factory('address_point')->get_gps_coordinates(
					$ticket->address_point->id
			);

			if (!empty($gps_result))
			{
				$gps = gps::degrees($gps_result->gpsx, $gps_result->gpsy, true);
			}
		}

		$attachments = $ticket->get_ticket_attachments($ticket->id);

		$attachments_grid = new Grid('ticket_system/show', null, array
		(
			'use_paginator'	   			=> false,
			'use_selector'	   			=> false,
			'total_items'				=> count($attachments)
		));

		$count_attachments = count($attachments);

		$attachments_grid->field('name');
		$attachments_grid->field('mime');
		$attachments_grid->field('added_by');
		$attachments_grid->field('created');
		$attachments_grid->field('comment');

		$actions = $attachments_grid->grouped_action_field();
		
		$actions->add_action('id')
			->icon_action('download')
			->url('files/download');

		$actions->add_action('id')
			->icon_action('edit')
			->class('popup_link')
			->url('ticket_system/edit_attachment/' . $ticket->id);

		$actions->add_action('id')
			->icon_action('delete')
			->class('delete_link')
			->url('ticket_system/delete_attachment/' . $ticket->id);

		$attachments_grid->datasource($attachments);

		// Reminders
		$rem_model = new Tickets_reminder_Model();
		$reminders = $rem_model->get_all_ticket_reminders($ticket->id);

		$reminders_grid = new Grid('ticket_system/show', null, array
		(
			'use_paginator'	   			=> false,
			'use_selector'	   			=> false,
			'total_items'				=> count($reminders)
		));

		$reminders_grid->callback_field('user_id')
			->label('Technician')
			->callback('callback::user_field');

		$reminders_grid->callback_field('minutes')
			->label('Reminder time')
			->callback('callback::reminder_time_field', $ticket);

		$reminders_grid->callback_field('state')
			->label('State')
			->callback('callback::reminder_state_field');

		$reminders_grid->callback_field('self_created')
			->label('Protected')
			->help(help::hint("ticket_notify_protection"))
			->callback('callback::reminder_protected_field');

		$reminders_grid->datasource($reminders);
		
		// Jobs
		$ticket_jobs = $job_model->get_all_ticket_jobs($ticket->id);

		if($avail_work_reports && $this->acl_check_view('Works_Controller', 'work'))
		{
			$works_grid = new Grid('ticket_system/show', null, array
			(
				'use_paginator'	   			=> false,
				'use_selector'	   			=> false,
				'total_items'				=> count($ticket_jobs)
			));

			$works_grid->field('worker');

			$works_grid->callback_field('total_hours')
				->callback("callback::job_report_hours")
				->class("center");

			$works_grid->callback_field('total_km')
				->callback("callback::kilometer_field")
				->class("center");

			$works_grid->callback_field('total_amount')
				->label("Amount")
				->callback("callback::price_vat_field")
				->class("center");

			$works_grid->callback_field('comments')
				->label('Work comments')
				->callback("callback::list_field");

			$works_grid->datasource($ticket_jobs);

			$works_sums = array
			(
				'km' => 0,
				'h' => 0,
				'price' => 0
			);

			foreach($ticket_jobs as $job)
			{
				$works_sums["h"] += $job->total_hours;
				$works_sums["km"] += $job->total_km;
				$works_sums["price"] += $job->total_amount;
			}

		}

		// Material
		if($avail_work_reports && $this->acl_check_view('Work_reports_Controller', 'material'))	
		{
			$material_sum = ["price" => 0];
			$material_model = new Job_report_material_Model();
			$ticket_material = $material_model->get_by_ticket_id($ticket->id);

			foreach($ticket_material as $m)
			{
				$material_sum["price"] += $m->price * $m->quantity;
			}

			$material_grid = new Grid('ticket_system/show', null, array
			(
				'use_paginator'	   			=> false,
				'use_selector'	   			=> false,
				'total_items'				=> count($ticket_material)
			));

			$material_grid->field('material_name')
				->label('Item');

			$material_grid->callback_field('quantity')
				->callback("callback::material_quantity", 'units')
				->class("center");

			$material_grid->callback_field('price')
				->callback("callback::price_vat_field")
				->label("Unit price")
				->class("center");

			$material_grid->callback_field('total_price')
				->callback("callback::price_vat_field")

				->label("Total")
				->class("center");

			$material_grid->callback_field('ean')
				->callback('callback::barcode');

			$material_grid->callback_field('serial_number')
				->callback('callback::barcode');

			$material_grid->callback_field('part_number')
				->callback('callback::barcode');

			$material_grid->callback_field('comment')
				->label('Comment')
				->callback('callback::limited_text');

			$material_grid->datasource($ticket_material);
		}

		// Comments and changes grid
		$comments_grid = new Grid('ticket_system/show', null, array
		(
			'use_paginator' => true,
			'use_selector' => false,
			'current' => $limit_results,
			'base_url' => Config::get('lang') . '/ticket_system/show/' . $ticket->id . '/'
						. $limit_results . '/' . $order_by . '/' . $order_by_direction,
			'uri_segment' => 'page',
			'total_items' => $total,
			'items_per_page' => $limit_results,
			'style' => 'classic',
			'order_by' => $order_by,
			'order_by_direction' => $order_by_direction,
			'limit_results' => $limit_results,
			'variables' => $ticket->id . '/',
			'url_array_ofset' => 1
		));

		$comments_grid->field('id')
				->label('ID');
		
		$comments_grid->field('type')
				->label('Type');
		
		$comments_grid->callback_field('user_id')
				->label('Added by')
				->callback('callback::user_field');

		$comments_grid->field('comment')
				->label('Value');

		$comments_grid->callback_field('create_date')
				->label('Created')
				->callback('callback::datetime');

		$comments_grid->datasource($comments_changes);

		$ticket_actions = array
		(
			'comments' => array
			(
				array
				(
					'label' => __('Add comment'),
					'url' => 'ticket_system/add_comment/' . $ticket->id,
					'class' => 'popup_link'
				)
			),
			'attachments' => array(),
			'works' => array(),
			'material' => array()
		);

		if ($count_attachments < 10 && $this->acl_check_edit(get_class($this), 'ticket'))
		{
			$ticket_actions['attachments'][] = array
			(
				'label' => __('Add attachment'),
				'url' => 'ticket_system/add_attachment/' . $ticket->id,
				'class' => 'popup_link'
			);
		}

		if ($avail_work_reports && $this->acl_check_view('Works_Controller', 'work'))
		{
			if (!count($ticket->job_reports))
			{
				$ticket_actions['works'][] = array
				(
					'label' => __('Add work report'),
					'url' => 'work_reports/add_ticket_work_report/' . $ticket->id
				);
			}
			else
			{
				$ticket_actions['works'][] = array
				(
					'label' => __('Show work report'),
					'url' => 'work_reports/show/' . $ticket->job_reports[0]->id
				);

				if ($ticket->job_reports[0]->state == Job_report_Model::STATE_NEW)
				{
					$ticket_actions['works'][] = array
					(
						'label' => __('Add work'),
						'url' => 'ticket_system/change_ticket_state/' . $ticket->id,
						'class' => 'popup_link'
					);
				}
			}
		}

		if ($avail_work_reports && $this->acl_check_view('Work_reports_Controller', 'material'))
		{
			if (!count($ticket->job_reports))
			{
				$ticket_actions['material'][] = array
				(
					'label' => __('Add work report'),
					'url' => 'work_reports/add_ticket_work_report/' . $ticket->id
				);
			}
			else
			{
				$ticket_actions['material'][] = array
				(
					'label' => __('Show work report'),
					'url' => 'work_reports/show/' . $ticket->job_reports[0]->id
				);

				if ($ticket->job_reports[0]->state == Job_report_Model::STATE_NEW)
				{
					$ticket_actions['material'][] = array
					(
						'label' => __('Edit work report'),
						'url' => 'work_reports/edit_ticket_work_report/' . $ticket->job_reports[0]->id
					);
				}
			}

			$ticket_actions['material'][] = array
			(
				'label' => __('Manage all material'),
				'url' => 'work_reports/show_all_material'
			);
		}

		// query for GMaps
		if (empty($gps))
		{
			$map_query = $address;
		}
		else
		{
			$map_query = $gps_result->gpsx . ', ' . $gps_result->gpsy;
		}
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
			->link('members/show_all', 'Members',
			$this->acl_check_view('Members_Controller', 'member'))
			->link('members/show/' . $ticket->member_id, __("Member") . ": " . $ticket->member->name)
			->link('ticket_system/show_by_member/' . $ticket->member_id, 'Tickets',
			$this->acl_check_view('Ticket_system_Controller', 'ticket'))
			->text(__('Ticket') . " $ticket->id: " . ($ticket->title ? $ticket->title : $ticket->get_ticket_type($ticket->type)));
		
		// Member's own contacts (phone/email) aren't columns on the member
		// itself - resolve them the same way users_Controller::show() does.
		$us_cont_model = new Users_contacts_Model();
		$main_phone = $ticket->member->id
			? $us_cont_model->get_main_contact_of_member(
				$ticket->member->id, Contact_Model::TYPE_PHONE)
			: NULL;
		$main_email = $ticket->member->id
			? $us_cont_model->get_main_contact_of_member(
				$ticket->member->id, Contact_Model::TYPE_EMAIL)
			: NULL;

		$view = new View('main');
		$view->title = __('Show ticket');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('ticket_system/show');
		$view->content->headline = __('Show ticket');
		$view->content->links = $links;
		$view->content->ticket = $ticket;
		$view->content->author = $ticket->user;
		$view->content->member = $ticket->member;
		$view->content->type = $ticket->get_ticket_type($ticket->type);
		$view->content->main_phone = $main_phone;
		$view->content->main_email = $main_email;
		$view->content->is_active_watching = $is_active_watching;
		$view->content->priority = $priority;
		$view->content->comments = $comments_grid;
		$view->content->works = isset($works_grid) ? $works_grid : null;
		$view->content->material = isset($material_grid) ? $material_grid : NULL;
		$view->content->material_sum = isset($material_sum) ? $material_sum : NULL;
		$view->content->works_sums = isset($works_sums) ? $works_sums : NULL;
		$view->content->attachments = $attachments_grid;
		$view->content->reminders_grid = $reminders_grid;
		$view->content->count_attachments = $count_attachments;
		$view->content->assigned_technicians = $assigned_techs;
		$view->content->ticket_actions = $ticket_actions;
		$view->content->map_query = $map_query;
		$view->content->last_state_change = ORM::factory('tickets_change')
				->get_last_state_change_date($ticket->id);
		$view->render(TRUE);
	}

	/**
	 * Function for adding attachment to the ticket
	 * 
	 * @param integer $ticket_id 
	 * 
	 * @author Filip Miškařík
	 */
	public function add_attachment($ticket_id = NULL)
	{
		//access rights
		if(!$this->acl_check_edit(get_class($this), 'ticket'))
		{
			Controller::Error(ACCESS);
		}

		if($ticket_id == NULL)
		{
			Controller::warning(PARAMETER);
		}

		$ticket = new Ticket_Model($ticket_id);

		if(!$ticket->id)
		{
			Controller::error(RECORD);
		}

		//check if directory exists or create appropriate directory
		if (File_Model::check_path($ticket_id, 'tickets_attachments'))
		{
			$directory = 'tickets_attachments/' . $ticket_id . '/';
		}
		else
		{
			status::error('Permission denied');
			$this->dialog_redirect_json_aware('ticket_system/show/' . $ticket_id);
		}

		$form = new Forge();

		$form->set_attr('class', 'form nopopup');

		$group_attachment = $form->group('');

		$group_attachment->input('name')
			->rules('required|length[0,200]');

		$group_attachment->input('comment')
			->rules('length[0,200]');
		
		$group_attachment->upload('file')
			->rules('required')
			->directory(Config::get('files_basepath') . $directory);

		$form->submit('Add');

		if($form->validate())
		{
			$form_data = $form->as_array();
			try
			{
				$ticket->transaction_start();
				$file = new File_Model();

				$file_name = text::cs_utf2ascii($form_data['name']);

				$suffix = '.' . pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);

				$iterator = 1;
				$file_append = '';
				do
				{
					$exists = $file->file_path_exists($directory . $file_name . $file_append . $suffix);

					if($exists)
					{
						$file_append = '('. $iterator . ')';
					}

					$iterator++;
				}
				while ($exists);

				$file_name = $file_name . $file_append;

				$file_path = Config::get('files_basepath') . $directory . $_FILES['file']['name'];
				$new_file_path = Config::get('files_basepath') . $directory . $file_name . $suffix;

				if (!(file_exists($file_path) && rename($file_path, $new_file_path)))
				{
					throw new Exception('Error with saving file.');
				}

				$file->name = $file_name . $suffix;
				$file->comment = $form_data['comment'];
				$file->mime = $_FILES['file']['type'];
				$file->path = $directory . $file_name . $suffix;
				$file->size = $_FILES['file']['size'];
				$file->hash = sha1_file($new_file_path, true);
				$file->created = date("Y-m-d H:i:s");
				$file->creator_id = $_SESSION['user_id'];
				$file->file_category_id = File_category_Model::T_TICKET_ATTACHMENTS;
				$file->save_throwable();

				$ticket->add($file);

				$ticket->save_throwable();

				$ticket->transaction_commit();
				status::success('Attachment successfully added to ticket');
			}
			catch(Exception $e)
			{
				$ticket->transaction_rollback();
				status::error($e->getMessage());
			}
			$this->redirect_json_aware('ticket_system/show/' . $ticket->id);
		}
		
		//breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('ticket_system/show_all', 'Tickets',
						$this->acl_check_view('Ticket_system_Controller', 'ticket'))
				->text(__('Ticket') . " $ticket->id")
				->text(__('Add attachment'));

		$title = __('Add attachment to ticket');

		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->headline = $title;
		$view->content->form = $form;
		$view->render(TRUE);
	}

	/**
	 * Function for delete attachment from ticket
	 * 
	 * @author Filip Miskarik
	 */
	public function delete_attachment($ticket_id = NULL, $file_id = NULL)
	{
		if(!$file_id)
		{
			Controller::warning(PARAMETER);
		}

		if(!$ticket_id)
		{
			Controller::warning(PARAMETER);
		}

		$file = new File_Model($file_id);
		$ticket = new Ticket_Model($ticket_id);

		if(!$file->id)
		{
			Controller::error(RECORD);
		}

		if(!$ticket->id)
		{
			Controller::error(RECORD);
		}

		try
		{
			$file->transaction_start();

			$ticket->remove($file);

			$ticket->save_throwable();

			@unlink(Config::get('files_basepath') . $file->path);

			$file->delete_throwable();

			$file->transaction_commit();

			status::success('Attachment successfully deleted');
		}
		catch(Exception $e)
		{
			$file->transcation_rollback();
			status::error('Error - Cannot delete attachment');
		}

		$this->redirect('ticket_system/show/' . $ticket->id);
	}

	/**
	 * Function for editing name and comment assigned to ticket attachment
	 * 
	 * @param integer $file_id
	 * 
	 * @author Filip Miskarik
	 */
	public function edit_attachment($ticket_id = NULL, $file_id = NULL)
	{
		if(!$file_id)
		{
			Controller::warning(PARAMETER);
		}

		$file = new File_Model($file_id);

		if(!$file->id)
		{
			Controller::error(RECORD);
		}

		$file_name = pathinfo($file->name, PATHINFO_FILENAME);
		$suffix = pathinfo($file->name, PATHINFO_EXTENSION);
		
		$form = new Forge();

		$form->set_attr('class', 'form nopopup');

		$group_basic = $form->group('Basic data');

		$group_basic->input('name')
			->rules('required|length[0,200]')
			->value($file_name);

		$group_basic->input('comment')
			->value($file->comment);
		
		$form->submit('save');

		if($form->validate())
		{
			$form_data = $form->as_array();
			try
			{
				$file->transaction_start();

				$old_path = $file->path;

				$temp_path = substr($file->path, 0, strrpos($file->path, '/'));

				$iterator = 1;
				$file_append = '';
				do
				{
					$exists = $file->file_path_exists($temp_path . '/' . $form_data['name'] . $file_append . '.' . $suffix);
					if($exists)
					{
						$file_append = '('. $iterator . ')';
					}

					$iterator++;
				}
				while ($exists);
				
				$file_name = $form_data['name'] . $file_append;

				$file->name = $form_data['name'] . '.' . $suffix;
				$file->comment = $form_data['comment'];
				$file->path = $temp_path . '/' . $file_name . '.' . $suffix;

				if (!(file_exists(Config::get('files_basepath') . $old_path) && rename(Config::get('files_basepath') . $old_path, Config::get('files_basepath') . $file->path)))
				{
					throw new Exception('Error with saving file.');
				}

				$file->save_throwable();

				$file->transaction_commit();

				status::success('Attachment successfully edited');
			}
			catch(Exception $e)
			{
				$file->transaction_rollback();
				status::error('Error ocurred during editing attachment');
			}
			$this->redirect_json_aware('ticket_system/show/' . $ticket_id);
		}

		$breadcrumbs = breadcrumbs::add()
				->link('ticket_system/show_all', 'Tickets', $this->acl_check_view('Ticket_system_Controller', 'ticket'))
				->link('ticket_system/show/' . $ticket_id, __('Ticket') . ' ' . $ticket_id, $this->acl_check_view('Ticket_system_Controller', 'ticket'))
				->text(__('Edit attachment'));

		$title = __('Edit attachment') . " " . $file->name;
		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->headline = $title;
		$view->content->form = $form;
		$view->render(TRUE);
	}

	/**
	 * Function for display map of tickets
	 * 
	 * @author Filip Miskarik
	 */
	public function map()
	{
		// access rights check
		if (!$this->acl_check_view('Ticket_system_Controller', 'ticket'))
		{
			Controller::error(ACCESS);
		}

		$can_edit = $this->acl_check_edit('Ticket_system_Controller', 'ticket');
		
		$ticket_model = new Ticket_Model();

		$all_states = array_map('__', Ticket_Model::get_all_ticket_states());

		$all_priorities = array_map('__', Ticket_Model::get_all_ticket_priorities());

		/* Get users
		 * (not only) For speed improvement are loaded only users
		 * with access rights
		 */
		$user_model = new User_Model();
		$technicians = $user_model->select_list_to_ticket();

		// Filter form
		$filter_form = new Filter_form('t');

		$filter_form->add('type')
				->label('Type')
				->type('select')
				->values(ORM::factory('Enum_type')
				->get_values(Enum_type_model::TICKET_TYPE_ID));

		$filter_form->add('state')
				->type('select')
				->values($all_states);

		$filter_form->add('priority')
				->type('select')
				->values($all_priorities);

		$filter_form->add('id')
				->type('number');

		$filter_form->add('comment')
				->type('text');

		$filter_form->add('member_name')
				->label('Member')
				->callback('json/member_name');
		
		$filter_form->add('technician_id')
				->label('Technician')
				->type('select')
				->values($technicians);

		$filter_form->add('address_point')
				->label('Address point');

		$filter_form->add('filter_create_date')
				->type('date')
				->label('Created');

		$filter_form->add('filter_planned_date')
				->type('date')
				->label('Planned for');

		$filter_form->add('upper_limit_date')
				->type('date')
				->label('Finish by');

		$filter_form->add('filter_done_date')
				->type('date')
				->label('Done');

		$tickets = $ticket_model->get_all_tickets(NULL, 0, 'id', 'asc', $filter_form->as_sql())->as_array();
	
		$breadcrumbs = breadcrumbs::add()
				->link('ticket_system/show_all', 'Tickets', $this->acl_check_view('Ticket_system_Controller', 'ticket'))
				->text(__('Ticket map'));


		$title = __('Tickets map');
		$view = new View('main');
		$view->title = $title;
		$view->content = new View('ticket_system/map');
		$view->content->headline = $title;
		$view->content->filter_form = $filter_form;
		$view->content->tickets = json_encode($tickets);
		$view->content->ticket_states = json_encode($all_states);
		$view->content->ticket_priorities = json_encode($all_priorities);
		$view->render(TRUE);
	}
}
