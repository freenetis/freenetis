<?php

Class Dhcp_leases_Controller extends Controller {
    public function index()
	{
		url::redirect('dhcp_leases/show_all');
	}
    
    public function show_all(
            $limit_results = 50, $order_by = 'expire_time_ipv4',
            $order_by_direction = 'DESC', $page_word = 'page', $page = 1, $sql_offset = 0){
        
        // access rights
        if (!$this->acl_check_view(get_class($this), 'dhcp_lease'))
                Controller::error(ACCESS);
        
        $sql_offset = ($page-1)*$limit_results;
        
        $dhcp_leases_model = new dhcp_lease_Model;

        // headline
        $headline = __('dhcp leases');
        
        // Filter
        $filter_form = new Filter_form();
                $filter_form->add('subnet')
                        ->label("subnet");
            
		$filter_form->add('hostname')
                        ->label("device");
                
		$filter_form->add('mac');
		
                $filter_form->add('ipv4')
                        ->label('ipv4_address');
                                
                $filter_form->add('ipv6')
                        ->label('ipv6_address');
		
                $filter_form->add('expire_time_ipv4')
                        ->label('expire time ipv4')
                        ->type('date');
                
                $filter_form->add('expire_time_ipv6')
                        ->label('expire time ipv6')
                        ->type('date');

                $filter_form->add('prefix_len')
                        ->label('prefix length');
	
        $total_dhcp_leases = $dhcp_leases_model->count_all_dhcp_leases($filter_form->as_sql());
        
        $dhcp_leases = $dhcp_leases_model->get_all_dhcp_leases(array
		(
			'offset'					=> $sql_offset,
			'limit'						=> (int) $limit_results,
			'order_by'					=> $order_by,
			'order_by_direction'                            => $order_by_direction,
			'filter_sql'                                    => $filter_form->as_sql()
		));
        
        //Grid of logs
        $grid = new Grid('dhcp_leases', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 20,
			'base_url'					=> Config::get('lang'). '/dhco_leases/show_all/'
										. $limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=>  $total_dhcp_leases,
			'items_per_page' 			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));
        
        $grid->order_field('subnet')
				->label('subnet');
        
        $grid->order_field('hostname')
				->label('device');
		
        $grid->order_field('mac')
                        ->label('mac address');
    
        $grid->order_field('ipv4')
				->label('ipv4_address');
        
        $grid->order_field('ipv6')
                        ->label('ipv6_address');
        
        $grid->order_field('expire_time_ipv4')
                        ->label('expire time ipv4');
        
        $grid->order_field('expire_time_ipv6')
				->label('expire time ipv6');
        
        $grid->order_field('prefix_len')
				->label('prefix length');
        
        $grid->datasource($dhcp_leases);
        
        //View
        $view = new View("main");
        $view->title = $headline;
        $view->breadcrumbs = __('DHCP leases');
        $view->content = new View('show_all');
        $view->content->headline = $headline;
        $view->content->table = $grid;
        $view->render(TRUE);
    }
}