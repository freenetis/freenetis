<?php

Class Web_filters_Controller extends Controller {
    public function index()
	{
		url::redirect('web_filters/show_all');
	}
    
    public function show_all(
            $limit_results = 50, $order_by = 'id',
            $order_by_direction = 'ASC', $page_word = 'page', $page = 1, $sql_offset = 0){
        
        // access rights
        if (!$this->acl_check_view(get_class($this), 'web_filter'))
                Controller::error(ACCESS);
        
        
        $web_filter_model = new Web_filter_Model();
        
        $sql_offset = ($page-1)*$limit_results;
        
        // headline
        $headline = __('Web filter');
        
        // Filter
        $filter_form = new Filter_form();
		$filter_form->add('id')   
                        ->label("id");
                
                $filter_form->add('site')
                        ->label("website");
                
                $filter_form->add('priority')
                        ->type('select')
                        ->values(array('100' => 'Studenti i učitelé', '50' => 'Studenti', '10' => 'Učitelé'))
                        ->label("priority");
		
                $filter_form->add('status')
                        ->type('select')
                        ->values(array('0' => 'Zakázáno', '1' => 'Povoleno'))
                        ->label("status");
	
        $total_sites = $web_filter_model->count_all_sites($filter_form->as_sql());
                
        $sites = $web_filter_model->get_all_sites(array
		(
			'offset'					=> $sql_offset,
			'limit'						=> (int) $limit_results,
			'order_by'					=> $order_by,
			'order_by_direction'                            => $order_by_direction,
			'filter_sql'                                    => $filter_form->as_sql()
		));
        
        //Grid of logs
        $grid = new Grid('web_filters', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 20,
			'base_url'					=> Config::get('lang'). '/web_filters/show_all/'
										. $limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=>  $total_sites,
			'items_per_page' 			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));
			
        $grid->add_new_button('web_filters/add/', __('add new website'));
        
        $grid->order_field('id')
				->label('id')
                                ->class('center');
        
        $grid->order_field('site')
				->label('website');
        
        $grid->order_field('priority')
                                ->label('priority');
        
       $grid->order_field('status')
                                ->label('status');
       
       $actions = $grid->grouped_action_field();
       
       $actions->add_action('id')
                            ->icon_action('edit')
                            ->url('web_filters/edit')
                            ->label('Edit record');
       $actions->add_action('id')
                            ->icon_action('delete')
                            ->url('web_filters/delete')
                            ->label('Delete record');
        
        
        $grid->datasource($sites);
        
        //View
        $view = new View("main");
        $view->title = $headline;
        $view->breadcrumbs = __('Webový filter');
        $view->content = new View('show_all');
        $view->content->headline = $headline;
        $view->content->table = $grid;
        $view->render(TRUE);
    }
    
    public function add()
	{
		
		if (!$this->acl_check_view(get_class($this), 'web_filter'))
                    Controller::error(ACCESS);

                $form = new Forge('web_filters/add/');
                
		$form->group('Basic information');

		$form->input('site')
                                ->label('Website')
				->rules('required');

		$form->dropdown('priority')
				->rules('required')
                                ->options(array('100' => 'Studenti i učitelé', '50' => 'Studenti', '10' => 'Učitelé'));

		$form->dropdown('status')
				->rules('required')
                                ->options(array('1' => 'Zakázáno', '2' => 'Povoleno'));
		
       
                $form->submit('Add');
                
                if ($form->validate())
		{
                    $form_data = $form->as_array();
                    $webfilter_model = new Web_filter_Model();
                    $status; $site;
                    
                    $site = str_replace('http://', '', $form_data['site']);
                    $site = str_replace('https://', '', $site);
                    $site = str_replace('www.', '', $site);
                    $site = rtrim($site, '/');
                    
                    try{
                            $webfilter_model->webfilter_save($site, $form_data['priority'], $form_data['status']-1);
                    }
                    catch(Exception $ex){
                        status::error("Error - can't add new website. Probably, website is already in filter.");
                    }
                    
                    status::success("Website successfully added to the filter.");
                    
                    url::redirect('web_filters/show_all');
                }
                

                $view = new View('main');
                $view->title = __('Add new website');
                $view->content = new View('form');
                $view->content->headline = __('Add new website');
                $view->content->link_back = '';
                $view->content->form = $form->html();
                $view->render(TRUE);		
	}
        
        
        
        public function edit($id){  
            $webfilter_model = new Web_filter_Model();
            $data = $webfilter_model->get_detail($id);
            
            if (!$this->acl_check_view(get_class($this), 'web_filter'))
                        Controller::error(ACCESS);

                    $form = new Forge();

                    $form->group('Basic information');

                    $form->input('site')
                                    ->label('Website')
                                    ->rules('required')
                                    ->value($data[0]->site);

                    $form->dropdown('priority')
                                    ->rules('required')
                                    ->options(array('100' => 'Studenti i učitelé', '50' => 'Studenti', '10' => 'Učitelé'))
                                    ->selected($data[0]->priority);

                    $form->dropdown('status')
                                    ->rules('required')
                                    ->options(array('1' => 'Zakázáno', '2' => 'Povoleno'))
                                    ->selected($data[0]->status+1);


                    $form->submit('Save');

                    if ($form->validate())
                    {
                        $form_data = $form->as_array();
                        
                        $status; $site;

                        $site = str_replace('http://', '', $form_data['site']);
                        $site = str_replace('https://', '', $site);
                        $site = str_replace('www.', '', $site);
                        $site = rtrim($site, '/');

                        try{
                                $webfilter_model->webfilter_update($id, $site, $form_data['priority'], $form_data['status']-1);
                        }
                        catch(Exception $ex){
                            status::error("Error - can't edit webfilter record.");
                        }

                        status::success("Webfilter record was successfully edited.");

                        url::redirect('web_filters');
                    }


                    $view = new View('main');
                    $view->title = __('Edit webfilter record');
                    $view->content = new View('form');
                    $view->content->headline = __('Edit webfilter record');
                    $view->content->link_back = '';
                    $view->content->form = $form->html();
                    $view->render(TRUE);		
	}
        
        
        
    public function delete($id){
        
        $webfilter_model = new Web_filter_Model();
        
        try{
            $webfilter_model->webfilter_delete($id);
        
            
        } catch (Exception $ex) {
            status:error("Error - can't delete webfilter record.");
        }
        
        status::success("Webfilter record was successfully deleted.");

        url::redirect('web_filters/show_all');
    }
}