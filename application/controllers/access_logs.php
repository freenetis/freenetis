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
 * Logs with accesses to network
 *
 * @author Jakub Juracka, Michal Kliment
 * @package	Controller
 */
Class Access_logs_Controller extends Controller
{
    /**
     * Index method, redirect to show_all
     *
     * @author Jakub Juracka
     * @return [type] [description]
     */
    public function index()
	{
		url::redirect('access_logs/show_all');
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
        if (!$this->acl_check_view(get_class($this), 'access_log'))
                Controller::error(ACCESS);


        $access_log_model = new Access_log_Model();

        $sql_offset = ($page-1)*$limit_results;

        // Filter
        $filter_form = new Filter_form();

        $filter_form->add('type')
            ->type('select')
            ->values(Access_log_Model::get_types());

		$filter_form->add('member_name')
            ->callback('json/member_name');

		$filter_form->add('username');

        $filter_form->add('realm')
            ->label('Realm');

        $filter_form->add('mac_address');

        $filter_form->add('ipv4_address');

        $filter_form->add('ipv6_address');

        $filter_form->add('start_datetime')
            ->type("datetime");

        $filter_form->add('end_datetime')
            ->type("datetime");

        $total_access_logs = $access_log_model
            ->count_all_access_logs($filter_form->as_sql());

        $access_logs = $access_log_model->get_all_access_logs(array
		(
			'offset'					=> $sql_offset,
			'limit'						=> (int) $limit_results,
			'order_by'					=> $order_by,
			'order_by_direction'                            => $order_by_direction,
			'filter_sql'                                    => $filter_form->as_sql()
		));

        //Grid of logs
        $grid = new Grid('access_logs', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 20,
			'base_url'					=> Config::get('lang'). '/access_logs/show_all/'
										. $limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=>  $total_access_logs,
			'items_per_page' 			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));

        $grid->order_field('id')
            ->label('ID');

        $grid->order_callback_field('type')
            ->callback('access_log_type');

        $grid->order_link_field('member_id')
			->link('members/show', 'member_name');

        $grid->order_field('username')
			->label('login_name');

        $grid->order_field('realm')
            ->label('Realm');

        $grid->order_field('mac_address')
            ->label('mac address');

        $grid->order_field('ipv4_address');

        $grid->order_field('ipv6_address');

        $grid->order_field('start_datetime');

        $grid->order_field('end_datetime');

        $grid->datasource($access_logs);

        // headline
        $headline = __('Access logs');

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
     * Shows all logs of access_logs to network by given member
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
        if (!$this->acl_check_view(get_class($this), 'access_log', $member->id))
                Controller::error(ACCESS);

        $access_log_model = new Access_log_Model();

        $sql_offset = ($page-1)*$limit_results;

                // Filter
        $filter_form = new Filter_form();

        $filter_form->add('type')
            ->type('select')
            ->values(Access_log_Model::get_types());

		$filter_form->add('username');

        $filter_form->add('realm')
            ->label('Realm');

        $filter_form->add('mac_address');

        $filter_form->add('ipv4_address');

        $filter_form->add('ipv6_address');

        $filter_form->add('start_datetime')
            ->type("datetime");

        $filter_form->add('end_datetime')
            ->type("datetime");

        $total_access_logs = $access_log_model
            ->count_all_access_logs_by_member($member->id, $filter_form->as_sql());

        $access_logs = $access_log_model->get_all_access_logs_by_member(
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
        $grid = new Grid('access_logs/show_by_member/', null, array
        (
            'current'					=> $limit_results,
            'selector_increace'			=> 50,
            'selector_min' 				=> 50,
            'selector_max_multiplier'   => 20,
            'base_url'					=> Config::get('lang'). '/access_logs/show_by_member/'
                                        . $member->id . '/'. $limit_results.'/'.$order_by.'/'.$order_by_direction,
            'uri_segment'				=> 'page',
            'total_items'				=>  $total_access_logs,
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

        $grid->order_callback_field('type')
            ->callback('access_log_type');

        $grid->order_field('username')
			->label('login_name');

        $grid->order_field('realm')
            ->label('Realm');

        $grid->order_field('mac_address')
            ->label('mac address');

        $grid->order_field('ipv4_address');

        $grid->order_field('ipv6_address');

        $grid->order_field('start_datetime');

        $grid->order_field('end_datetime');

        $grid->datasource($access_logs);

        // headline
        $headline = __('Access logs');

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
