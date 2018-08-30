<?php

Class Access_logs_Controller extends Controller {
    public function index()
	{
		url::redirect('access_logs/show_all');
	}
    
    public function show_all(
            $limit_results = 50, $order_by = 'log_in',
            $order_by_direction = 'DESC', $page_word = 'page', $page = 1, $sql_offset = 0){
        
        // access rights
        if (!$this->acl_check_view(get_class($this), 'access_log'))
                Controller::error(ACCESS);
        
        
        $access_log_model = new Access_log_Model();
        
        $sql_offset = ($page-1)*$limit_results;
        
        // headline
        $headline = __('access logs');
        
        // Filter
        $filter_form = new Filter_form();
		$filter_form->add('member_id')
                        ->label("id");
                
		$filter_form->add('user_name');
                
                $filter_form->add('realm');
                
                $filter_form->add('realm')
                        ->label('Realm');
		
                $filter_form->add('device_name')
                        ->label('device_name');
		
                $filter_form->add('mac')
                        ->label('mac address');
                
                $filter_form->add('type')
                        ->label('connection type');
                
                $filter_form->add('ipv4')
                        ->label('ipv4_address');
		
                $filter_form->add('ipv6')
                        ->label('ipv6_address');
				
                $filter_form->add('log_in')
                        ->label('login_time')
                        ->type("date");
                
                $filter_form->add('log_out')
                        ->label('logout_time')
                        ->type("date");
	
        $total_access_logs = $access_log_model->count_all_access_logs($filter_form->as_sql());
        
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
        $grid->link_field('member_id')
				->label('id')
                                ->class('center')
                                ->link('members/show', 'member_id');
        
        $grid->order_field('user_name')
				->label('login_name');
        
        $grid->order_field('realm')
                        ->label('Realm');
		
        $grid->order_field('device_name')
                        ->label('device_name');
        
        $grid->order_field('mac')
                        ->label('mac address');
        
        $grid->order_field('type')
                        ->label('connection type');
        
        $grid->order_field('ipv4')
				->label('ipv4_address');
        
        $grid->order_field('ipv6')
				->label('ipv6_address');
          
        $grid->order_field('log_in')
				->label('login_time');
        
        $grid->order_field('log_out')
				->label('logout_time');
        
        
        
        $grid->datasource($access_logs);
        
        //View
        $view = new View("main");
        $view->title = $headline;
        $view->breadcrumbs = __('Logování pístupu k síti');
        $view->content = new View('show_all');
        $view->content->headline = $headline;
        $view->content->table = $grid;
        $view->render(TRUE);
    }
}