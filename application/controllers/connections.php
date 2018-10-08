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
 * Network connections
 *
 * @author Michal Kliment
 * @package	Controller
 */
Class Connections_Controller extends Controller
{
    /**
     * Index method, redirect to show_all
     *
     * @author Jakub Juracka
     * @return [type] [description]
     */
    public function index()
	{
		url::redirect('connections/show_all');
	}

    /**
     * Shows all logs of access to network
     *
     * @author Jakub Juracka, Michal Kliment
     * @param  integer $limit_results
     * @param  string  $order_by
     * @param  string  $order_by_direction
     * @param  string  $page_word
     * @param  integer $page
     * @param  integer $sql_offset
     */
    public function show_all(
            $limit_results = 50, $order_by = 'start_datetime',
            $order_by_direction = 'DESC', $page_word = 'page', $page = 1,
            $sql_offset = 0)
    {

        // access rights
        if (!$this->acl_check_view(get_class($this), 'connection'))
                Controller::error(ACCESS);


        $connection_model = new Connection_Model();

        $sql_offset = ($page-1)*$limit_results;

                // Filter
        $filter_form = new Filter_form();

		$filter_form->add('member_name')
            ->callback('json/member_name');

        $filter_form->add('source_ip_address');

        $filter_form->add('destination_ip_address');

        $filter_form->add('transmitted')
            ->type('number')
            ->label('Transmitted data');

        $filter_form->add('received')
            ->type('number')
            ->label('Received data');

        $filter_form->add('protocol')
            ->type('select')
            ->values(network::protocols());

        $filter_form->add('source_port')
            ->type('number');

        $filter_form->add('destination_port')
            ->type('number');

        $filter_form->add('start_datetime')
            ->type("date");

        $filter_form->add('end_datetime')
            ->type("datetime")
            ->default(Filter_form::OPER_GREATER_OR_EQUAL, date('Y-m-d 00:00:00'));

        $total_connections = $connection_model
            ->count_all_connections($filter_form->as_sql());

        $connections = $connection_model->get_all_connections(array
		(
			'offset'					=> $sql_offset,
			'limit'						=> (int) $limit_results,
			'order_by'					=> $order_by,
			'order_by_direction'                            => $order_by_direction,
			'filter_sql'                                    => $filter_form->as_sql()
		));

        //Grid of logs
        $grid = new Grid('connections', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 20,
			'base_url'					=> Config::get('lang'). '/connections/show_all/'
										. $limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=>  $total_connections,
			'items_per_page' 			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));

        $grid->order_field('id')
            ->label('ID');

        $grid->order_link_field('member_id')
			->link('members/show', 'member_name')
            ->label('Member');

        $grid->order_field('source_ip_address')
            ->label('Source IP address');

        $grid->order_field('destination_ip_address')
            ->label('Destination IP address');

        $grid->order_callback_field('transmitted')
            ->callback('traffic_field')
            ->label('Transmitted data')
            ->class('center');

        $grid->order_callback_field('received')
            ->callback('traffic_field')
            ->label('Received data')
            ->class('center');

        $grid->order_callback_field('protocol')
            ->callback('protocol_field')
            ->class('center');

        $grid->order_field('source_port')
        ->class('center');

        $grid->order_field('destination_port')
        ->class('center');

        $grid->order_field('start_datetime');

        $grid->order_field('end_datetime');

        $grid->datasource($connections);

        // headline
        $headline = __('Logging of connections');

        //View
        $view = new View("main");
        $view->title = $headline;
        $view->breadcrumbs = $headline;
        $view->content = new View('show_all');
        $view->content->headline = $headline;
        $view->content->table = $grid;
        $view->render(TRUE);
    }

    /**
     * Shows all logs of connections to network by given member
     *
     * @author Michal Kliment
     * @param integer $member_id
     * @param  integer $limit_results
     * @param  string  $order_by
     * @param  string  $order_by_direction
     * @param  string  $page_word
     * @param  integer $page
     * @param  integer $sql_offset
     */
    public function show_by_member(
        $member_id = NULL, $limit_results = 50, $order_by = 'start_datetime',
        $order_by_direction = 'DESC', $page_word = 'page', $page = 1,
        $sql_offset = 0)
    {
        // bad parameter
        if (!$member_id)
            Controller::warning(PARAMETER);

        $member = new Member_Model($member_id);

        // record doesn't exist
        if (!$member->id)
            Controller::error(RECORD);

        // access rights
        if (!$this->acl_check_view(get_class($this), 'connection', $member->id))
                Controller::error(ACCESS);

        $connection_model = new Connection_Model();

        $sql_offset = ($page-1)*$limit_results;

                // Filter
        $filter_form = new Filter_form();

        $filter_form->add('source_ip_address');

        $filter_form->add('destination_ip_address');

        $filter_form->add('transmitted')
            ->type('number')
            ->label('Transmitted data');

        $filter_form->add('received')
            ->type('number')
            ->label('Received data');

        $filter_form->add('protocol')
            ->type('select')
            ->values(network::protocols());

        $filter_form->add('source_port')
            ->type('number');

        $filter_form->add('destination_port')
            ->type('number');

        $filter_form->add('start_datetime')
            ->type("date");

        $filter_form->add('end_datetime')
            ->type("datetime")
            ->default(Filter_form::OPER_GREATER_OR_EQUAL, date('Y-m-d 00:00:00'));

        $total_connections = $connection_model
            ->count_all_connections_by_member($member->id, $filter_form->as_sql());

        $connections = $connection_model->get_all_connections_by_member(
            $member->id,
            array
    		(
    			'offset'					=> $sql_offset,
    			'limit'						=> (int) $limit_results,
    			'order_by'					=> $order_by,
    			'order_by_direction'                            => $order_by_direction,
    			'filter_sql'                                    => $filter_form->as_sql()
    		));

        //Grid of logs
        $grid = new Grid('connections/show_by_member/', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 20,
			'base_url'					=> Config::get('lang'). '/connections/show_by_member/'
										. $member->id . '/'. $limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=>  $total_connections,
			'items_per_page' 			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form,
            'variables'					=> $member->id . '/',
            'url_array_ofset'			=> 1,
		));

        $grid->order_field('id')
            ->label('ID');

        $grid->order_field('source_ip_address')
            ->label('Source IP address');

        $grid->order_field('destination_ip_address')
            ->label('Destination IP address');

        $grid->order_callback_field('transmitted')
            ->callback('traffic_field')
            ->label('Transmitted data')
            ->class('center');

        $grid->order_callback_field('received')
            ->callback('traffic_field')
            ->label('Received data')
            ->class('center');

        $grid->order_callback_field('protocol')
            ->callback('protocol_field')
            ->class('center');

        $grid->order_field('source_port')
        ->class('center');

        $grid->order_field('destination_port')
        ->class('center');

        $grid->order_field('start_datetime');

        $grid->order_field('end_datetime');

        $grid->datasource($connections);

        // headline
        $headline = __('Logging of connections');

        // breadcrumbs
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
				->text($headline);

        //View
        $view = new View("main");
        $view->title = $headline;
        $view->breadcrumbs = $breadcrumbs;
        $view->content = new View('show_all');
        $view->content->headline = $headline;
        $view->content->table = $grid;
        $view->render(TRUE);
    }
}
