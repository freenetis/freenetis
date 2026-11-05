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
 * Controller for office section.
 * 
 * @package Controller
 * @author Jakub Juračka
 */
class Office_Controller extends Controller
{
    /**
     * Constructor
     */
    function __construct()
    {
        parent::__construct();

        if(!Settings::get("office_enabled") &&
            !(Router::$method == 'show_all_keys' && Settings::get('keys_enabled')))
        {
            Controller::error(ACCESS);
        }        
    }

    /**
	 * Displays all physical keys stored in DB
	 * 
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 * 
	 * @author Jakub Juračka
	 */
	public function show_all_keys(
		$limit_results = 25, $order_by = 'sequence_number',
		$order_by_direction = 'ASC', $page_word = 'page', $page = 1)
	{
		// access rights
		if (!$this->acl_check_view('Keys_Controller', 'keys'))
		{
			Controller::Error(ACCESS);
		}

		$key_model = new Key_Model();

		// Filter form
		$filter_form = self::create_keys_filter_form();

        // gets new selector
        if (is_numeric($this->input->post('record_per_page')))
        {
            $limit_results = (int) $this->input->post('record_per_page');
        }
        
        $total_keys = $key_model->count_all_keys($filter_form->as_sql());

        // limit check
        if (($sql_offset = ($page - 1) * $limit_results) > $total_keys)
        {
            $sql_offset = 0;
        }
        
        // Get data
        $data = $key_model->get_all_keys($sql_offset, $limit_results, $order_by,
                $order_by_direction, $filter_form->as_sql());

        // path to form
        $path = Config::get('lang') . '/office/show_all_keys/' . $limit_results . '/'
                . $order_by . '/' . $order_by_direction . '/' . $page_word . '/'
                . $page;
        
        // create grid to view all keys
        $grid = new Grid('office', null, array
        (
            'current'					=> $limit_results,
            'selector_increace'			=> 25,
            'selector_min'				=> 25,
            'selector_max_multiplier'	=> 20,
            'base_url'					=> $path,
            'uri_segment'				=> 'page',
            'total_items'				=> isset($total_keys) ? $total_keys : 0,
            'items_per_page'			=> $limit_results,
            'style'						=> 'classic',
            'order_by'					=> $order_by,
            'order_by_direction'		=> $order_by_direction,
            'limit_results'				=> $limit_results,
            'filter'					=> $filter_form
        ));

        $grid->add_new_button('office/add_key', 'Add new key', array
        (
            'title' => __('Add new key'),
        ));

        // $grid->add_new_button('office/show_keybox', 'Show graphically', array
        // (
        //     'title' => __('Show graphically'),
        // ));

	        $grid->order_field('id')
	                ->class("center")
	                ->label('ID');

	        $grid->order_link_field('sequence_id')
	                ->link('sequences/show', 'sequence_name')
	                ->label('Sequence');

	        $grid->order_field('sequence_number')
	                ->class("center")
	                ->label('Key number');

        $grid->order_callback_field('name')
                ->label('Key name');

        $grid->order_callback_field('borrowed')
                ->label('availability')
                ->callback('callback::key_availability');

	        $grid->order_callback_field('address_point')
	                ->label('address point')
	                ->callback('callback::address_point');

        $grid->order_callback_field('note')
                ->label('Comment')
                ->callback('callback::limited_text');

        $grid->order_callback_field('borrow_datetime')
                ->label('Last borrow')
                ->callback('callback::datetime');

        $grid->order_callback_field('return_datetime')
                ->label('Returned')
                ->callback('callback::datetime');

	        $grid->order_callback_field('borrow_note')
	                ->label('Note');

	        $grid->order_link_field('user_id')
	                ->link('users/show', 'user_name')
	                ->label('Author');

        // action fields
        $actions = $grid->grouped_action_field();

        $actions->add_action('id')
                ->icon_action('show')
                ->url('office/show_key')
                ->label(__('Show'));

	        if ($this->acl_check_edit('Keys_Controller', 'keys'))
        {
            $actions->add_action('id')
                ->icon_action('edit')
                ->url('office/edit_key')
                ->label('Edit');

            $actions->add_conditional_action('id')
                ->label('Borrow key')
				->icon_action('transfer')
				->url('office/borrow_key')
                ->condition('is_available_key')
                ->class("popup_link");

            $actions->add_conditional_action('id')
                ->label('Return key')
				->icon_action('activate')
				->url('office/return_key')
                ->condition('is_borrowed_key');
        }

	        if ($this->acl_check_delete('Keys_Controller', 'keys'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('office/delete_key')
					->class('delete_link');
		}

        $grid->datasource($data);

        $headline = __('List of all keys');
        
	        $view = new View('main');
	        $view->title = $headline;
	        $view->breadcrumbs = breadcrumbs::add()->text(__('Keys'));
	        $view->content = new View('show_all');
	        $view->content->table = $grid;
	        $view->content->headline = $headline;
	        $view->render(TRUE);
	    }

	    /**
	     * Creates filter form for legacy office keys list.
	     *
	     * The list uses current keys tables and models; only the office URL is kept
	     * for backward compatibility with the existing menu entry.
	     *
	     * @return Filter_form
	     */
	    private static function create_keys_filter_form()
	    {
	        $authors = ORM::factory('key_borrowing')
	            ->get_all_authors();

	        $filter_form = new Filter_form('k');

	        $filter_form->add('sequence_number')
	                ->label('Key number')
	                ->type('text');

	        $filter_form->add('sequence_id')
	                ->label('Sequence')
	                ->type('select')
	                ->values(ORM::factory('sequence')->select_list('id', 'name'));

	        $filter_form->add('note')
	                ->label('comment')
	                ->type('text');

	        $filter_form->add('name')
	                ->label('Key name');

	        $filter_form->add('address_point')
	                ->label('Address point');

	        $filter_form->add('borrowed')
	                ->label('Availability')
	                ->type('select')
	                ->values([__('Available'), __('Borrowed')]);

	        $filter_form->add('user_id')
	                ->label('Author of borrowing')
	                ->type('select')
	                ->values($authors);

	        $filter_form->add('borrow_note')
	                ->label('Note')
	                ->type('text');

	        return $filter_form;
	    }

    /**
     * Makes new key order
     * 
     * @author Jakub Juracka
     */
    public function add_key_order()
    {
        // access rights
        if (!$this->acl_check_new(get_class($this), 'keys'))
        {
            Controller::Error(ACCESS);
        }

        $form = new Forge();

        $group_basic = $form->group('')
            ->label(__('Basic'));

        $group_basic->input('name')
            ->label('Order name')
            ->rules('required');

        $group_basic->input('prefix')
            ->rules('required|length[1,3]');

        $form->submit('Add');

        $key_order = new Office_key_order_Model();

        if($form->validate())
        {
            $form_data = $form->as_array();

            $exists_prefix = ORM::factory('office_key_order')->where('prefix', $form_data['prefix'])->find();
            $exists_name = ORM::factory('office_key_order')->where('name', $form_data['name'])->find();

            // validate address
            if($exists_name->id)
            {
                $group_basic->name->add_error('required', __('Value already exists [ID: %s].', [$exists_name->id]));
            }
            // Check name validity
            else if($exists_prefix->id)
            {
                $group_basic->prefix->add_error('required', __('Value already exists [%s].', [$exists_prefix->name]));
            }
            else
            {
                try
                {
                    $key_order->transaction_start();

                    $key_order->name = $form_data['name'];
                    $key_order->prefix = $form_data['prefix'];

                    $key_order->save_throwable();
                    
                    $key_order->transaction_commit();

                    status::success('New key was successfully added.');
                }
                catch (Exception $ex)
                {
                    $key_order->transaction_rollback();
                    status::error('Error during adding new key.', $ex);
                }

                $this->redirect('office/show_all_keys');
            }
        }


        $view = new View('main');
        $view->title = __('Add new key order');
        $view->content = new View('form');
        $view->content->headline = __('Add new key order');
        $view->content->form = $form->html();
        $view->render(TRUE);
    }

    /**
     * Adds new key to DB
     * 
     * @author Jakub Juračka
     */
    public function add_key()
    {
        // access rights
        if (!$this->acl_check_new(get_class($this), 'keys'))
        {
            Controller::Error(ACCESS);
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

        $arr_orders = ORM::factory('office_key_order')->orderby('id')->select_list('id', 'name');

        // address point server was removed (refs #1239)
        $address_point_server_active = FALSE;

        $form = new Forge('office/add_key');

        $group_basic = $form->group('')
            ->label(__('Basic'));

        $group_basic->dropdown('order_id')
            ->label('Series')
            ->options($arr_orders)
            ->rules('required')
            ->add_button('office', 'add_key_order');

        $group_basic->input('name')
            ->rules('required');

        $group_basic->input('key_number')
            ->label("Key number")
            ->rules('required');

        $group_basic->textarea('comment')
            ->label('Comment');

        $group_address = $form->group('')
            ->label(__('Address'));


        $ruian = new Ruian();

        // If address database application is set show new form
        if($ruian->is_connected())
        {
            $group_address->checkbox('simple_adress_format')
                ->label(__(
                    'Use simple format'
                ))
                ->value('1')
                ->checked(false);

            $group_address->input('simple_address')
                ->label('Address point')
                ->style('width: 400px;');

            $group_address->dropdown('town_id')
                ->label('Town')
                ->options($arr_towns)
                ->style('width:200px')
                ->add_button('towns');

            $group_address->dropdown('street_id')
                ->label('Street')
                ->options($arr_streets)
                ->style('width:200px')
                ->add_button('streets');

            $group_address->input('street_number')
                ->rules('length[1,50]');

            $group_address->dropdown('country_id')
                ->label('Country')
                ->options($arr_countries)
                ->style('width:200px');
        }
        else if (!$address_point_server_active)
        {
            $ap = new Address_point_Model();

            $group_address->dropdown('town_id')
                ->label('Town')
                ->rules('required')
                ->options($arr_towns)
                ->selected($ap->town_id)
                ->style('width:200px')
                ->add_button('towns');

            $group_address->dropdown('street_id')
                ->label('Street')
                ->options($arr_streets)
                ->selected($ap->street_id)
                ->style('width:200px')
                ->add_button('streets');

            $group_address->input('street_number')
                ->value($ap->street_number)
                ->rules('length[1,50]');

            $group_address->dropdown('country_id')
                ->label('Country')
                ->rules('required')
                ->selected($ap->country_id)
                ->options($arr_countries)
                ->style('width:200px')
                ->selected(Settings::get('default_country'));
        }
        else
        {
            $group_address->dropdown('country_id')
                ->label('Country')
                ->rules('required')
                ->options($arr_countries)
                ->style('width:200px')
                ->selected(Settings::get('default_country'));

            $group_address->input('town')
                ->label('Town')
                ->rules('required')
                ->style('width:200px');

            $group_address->input('district')
                ->label('District')
                ->rules('required')
                ->style('width:200px');

            $group_address->input('street')
                ->label('Street');

            $group_address->input('zip_code')
                ->label('Zip code')
                ->rules('required');
        }

        $group_address->input('gpsx')
            ->label(__('GPS').'&nbsp;X:&nbsp;'.help::hint('gps_coordinates'))
            ->rules('gps');

        $group_address->input('gpsy')
            ->label(__('GPS').'&nbsp;Y:&nbsp;'.help::hint('gps_coordinates'))
            ->rules('gps');

        $form->submit('Add');

        //if form is validated
        if ($form->validate())
        {
            $key = new Office_key_Model();

            $form_data = $form->as_array();

            $exists_key = ORM::factory('office_key')->where(array
                (
                    'key_number' => $form_data['key_number'],
                    'office_key_order_id'   => $form_data['order_id'],
                ))->find();
            $exists_name = ORM::factory('office_key')->where('name', $form_data['name'])->find();

            $street = $number = NULL;

            // RUAIN ADDRESS INPUTS
			$simple_address = isset($form_data['simple_address']) ? $form_data['simple_address'] : null;
			$use_simple_address = isset($form_data['simple_adress_format']) ? $form_data['simple_adress_format'] : false;
			
			// validate address
			$ruian_error = null;
			if($use_simple_address)
			{
				$parsed_addr = $ruian->parse_address($simple_address);

				// If not found, try to check on ruian server and parse manually
				if(!$parsed_addr)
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
				}

				$ruian_error = !$parsed_addr && !$ruian_error ? 'Address point not found on remote server.' : $ruian_error;
			}

			if($ruian_error)
			{
				$group_address->simple_address->add_error('required', __($ruian_error));
			}
			else if ($address_point_server_active &&
                (
                    !Address_points_Controller::is_address_point_valid(
                        $form_data['country_id'],
                        $form_data['town'],
                        $form_data['district'],
                        $form_data['street'],
                        $form_data['zip_code']
                    ) ||
                    !preg_match('((ev\.č\.)?[0-9][0-9]*(/[0-9][0-9]*[a-zA-Z]*)*)', $form_data['street'], $match)
                ))
            {
                $group_address->street->add_error('required', __('Invalid address point.'));
            }
            // Check key validity
            else if($exists_key->id)
            {
                $group_basic->key_number->add_error('required', __('Key number already exists [%s].', [$exists_key->name]));
            }
            // Check name validity
            else if($exists_name->id)
            {
                $group_basic->name->add_error('required', __('Key with given name already exists [ID: %s].', [$exists_name->id]));
            }
            else
            {
                try
                {
                    $key->transaction_start();

                    $address_point_model = new Address_point_Model();

                    if($use_simple_address)
                    {
                        $address_point = $address_point_model->get_by_string(
                            $parsed_addr['town'], 
                            $parsed_addr['district'], 
                            $parsed_addr['street'], 
                            $parsed_addr['street_number'], 
                            $parsed_addr['zip_code'],
                            Settings::get('default_country')); 
                    }
                    else if ($address_point_server_active)
                    {
                        $street = text::trim(preg_replace(' ((ev\.č\.)?[0-9][0-9]*(/[0-9][0-9]*[a-zA-Z]*)*)', '', $form_data['street']));
                        $number = $match[0];

                        $t = new Town_Model();
                        $s = new Street_Model();
                        $t_id = $t->get_town($form_data['zip_code'], $form_data['town'], $form_data['district'])->id;
                        $s_id = $s->get_street($street, $t_id)->id;

                        $address_point = $address_point_model->get_address_point($form_data['country_id'], $t_id, $s_id, $number);
                    }
                    else
                    {
                        $address_point = $address_point_model->get_address_point(
                            $form_data['country_id'], $form_data['town_id'],
                            $form_data['street_id'], $form_data['street_number']
                        );
                    }

                    $key->user_id = $this->session->get('user_id');
                    $key->office_key_order_id = $form_data['order_id'];
                    $key->address_point_id = $address_point->id;
                    $key->note = $form_data['comment'];
                    $key->name = $form_data['name'];
                    $key->key_number = $form_data['key_number'];

                    $key->save_throwable();
                    
                    $key->transaction_commit();

                    status::success('New key was successfully added.');
                    $this->redirect('show_key', $key->id);
                }
                catch (Exception $ex)
                {
                    $key->transaction_rollback();
                    status::error('Error during adding new key.', $ex);
                }
            }
        }

        // breadcrumbs
        $breadcrumbs = breadcrumbs::add()
            ->link('office/show_all_keys', 'Keys',
                $this->acl_check_view('Office_Controller', 'keys')) 
            ->text('Add new key');

        $view = new View('main');
        $view->title = __('Add new key');
        $view->breadcrumbs = $breadcrumbs->html();
        $view->content = new View('form');
        $view->content->headline = __('Add new key');
        $view->content->form = $form->html();
        $view->render(TRUE);
    }

    /**
     * Shows graphical key box
     * 
     * @author Jakub Juračka
     */
    public function show_keybox()
    {
        // access rights
        if (!$this->acl_check_view(get_class($this), 'keys'))
        {
            Controller::Error(ACCESS);
        }
        
        $key_model = new Office_key_Model();

        // Filter form
        $filter_form = new Filter_form('t');

        $filter_form->add('id')
                ->type('number');

        $filter_form->add('note')
                ->label('comment')
                ->type('text');

        $filter_form->add('name')
                ->label('Name');
        
        $filter_form->add('address_point_id')
                ->label('Address point'); // Přidat callback

        $filter_form->add('borrowed')
                ->label('Borrowed')
                ->type('select')
                ->values(arr::bool());

        $filter_form->add('user_id')
                ->label('Borrowed by')
                ->type('text');

        $all_keys = $key_model->get_all_keys(NULL, NULL, 'key_number', 'asc', $filter_form->as_sql());

        $grid_size = Settings::get('office_key_grid_size');
        $grid_size = explode('x', $grid_size);
        $grid_width = $grid_height = 0;

        if(count($grid_size) === 2)
        {
            $grid_width = $grid_size[0];
            $grid_height = $grid_size[1];
        }

		$view = new View('main');
		$view->calendar_enabled = TRUE;
		$view->title = __('Keybox');
        $view->breadcrumbs = __('Keybox');
		$view->content = new View('office/show_keybox');
        $view->content->keybox_col_count = $grid_width;
        $key_grid = $this->prepare_key_grid($grid_height * $grid_width, $all_keys);
        $view->content->keys = $key_grid;
        $view->content->detail = array('sections' => array(array(
            'keybox' => array
            (
                'columns' => $grid_width,
                'groups'  => array(array(
                    'slots' => $this->declare_keybox_slots($key_grid)
                ))
            )
        )));
		$view->content->table = NULL;
		$view->content->headline = __('Keybox');
		$view->content->filter_form = $filter_form;
		$view->render(TRUE);
    }

    /**
     * Describes the office key cabinet for the frontend. It has no sequences,
     * and its slots carry no action - the legacy view draws them as plain
     * squares.
     *
     * @param array $keys Output of prepare_key_grid().
     * @return array
     */
    private function declare_keybox_slots($keys)
    {
        $slots = array();

        foreach ($keys as $key_number => $key)
        {
            if (!$key->id)
            {
                $state = 'disabled';
            }
            else
            {
                $state = $key->borrowed ? 'inactive' : 'active';
            }

            $slots[] = array('number' => $key_number, 'state' => $state);
        }

        return $slots;
    }

    /**
     * 
     */
    private function prepare_key_grid($total_keys, $keys)
    {
        $result = [];

        foreach($keys as $k)
        {
            $result[$k->key_number] = $k;
        }

        $i = 1;

        while($i <= $total_keys)
        {
            if(isset($result[$i]))
            {
                $i++;
                continue;
            }

            $result[$i] = (object) array
            (
                'id' => NULL,
            );

            $i++;
        }

        ksort($result);

        return $result;
    }

    /**
     * Shows key detail
     * 
     * @param int $id - Key ID
     * 
     * @author Jakub Juračka
     */
    public function show_key($id = NULL, $limit_results = 10, $order_by = 'borrow_datetime',
        $order_by_direction = 'DESC', $page_word = 'page', $page = 1)
    {
        // access rights
        if (!$this->acl_check_view(get_class($this), 'keys'))
        {
            Controller::Error(ACCESS);
        }

        $key = new Office_key_Model($id);

        if(!$key->id)
        {
            status::error(RECORD);
            $this->redirect('office/show_all_keys');
        }

        $borrow_model = new Office_key_borrowing_Model();
		
		$total = $borrow_model->count_borrowings($key->id);
		
		if (($sql_offset = ($page - 1) * $limit_results) > $total)
		{
			$sql_offset = 0;
		}
		
		// Get borrowings
		$borrowings = $borrow_model->get_all(
				$key->id, $sql_offset, $limit_results,
				$order_by, $order_by_direction);

		// Address point to string
		$ap = $key->address_point;
		$address = $ap->street->street ? $ap->street->street : $ap->town->quarter;
		$address .= ' ' . $ap->street_number . ', ';
		$address .= $ap->town->town . ', ' . $ap->town->zip_code;

		// Check gps
		if ($key->address_point->gps != NULL)
		{
			$gps_result = ORM::factory('address_point')->get_gps_coordinates(
					$key->address_point->id
			);

			if (!empty($gps_result))
			{
				$gps = gps::degrees($gps_result->gpsx, $gps_result->gpsy, true);
			}
		}
		
		// Borrowings grid
		$borrowings_grid = new Grid('office/show_key', null, array
		(
			'use_paginator' => true,
			'use_selector' => false,
			'current' => $limit_results,
			'base_url' => Config::get('lang') . '/office/show_key/' . $key->id . '/'
						. $limit_results . '/' . $order_by . '/' . $order_by_direction,
			'uri_segment' => 'page',
			'total_items' => $total,
			'items_per_page' => $limit_results,
			'style' => 'classic',
			'order_by' => $order_by,
			'order_by_direction' => $order_by_direction,
			'limit_results' => $limit_results,
			'variables' => $key->id . '/',
			'url_array_ofset' => 1
		));

		$borrowings_grid->field('id')
				->label('ID');
		
		$borrowings_grid->callback_field('user_id')
				->label('Author')
				->callback('callback::user_field');

        $borrowings_grid->field('note')
				->label('Comment');

		$borrowings_grid->callback_field('borrow_datetime')
				->label('Borrow date')
				->callback('callback::datetime');

		$borrowings_grid->callback_field('return_datetime')
				->label('Return date')
				->callback('callback::datetime');

        $borrowings_grid->datasource($borrowings);
        
        // query for GMaps
		if (empty($gps))
		{
			$map_query = $address;
		}
		else
		{
			$map_query = $gps_result->gpsx . ', ' . $gps_result->gpsy;
        }

        $links = array 
        (
            html::anchor('office/edit_key/' . $key->id, __('Edit key')),
            html::anchor('office/delete_key/' . $key->id, __('Delete key'), array('class' => 'delete_link')) 
        );
        
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
            ->link('office/show_all_keys', 'Keys',
            $this->acl_check_view('Office_Controller', 'keys')) 
            ->text(__('Key') . " $key->key_number");
		
		$view = new View('main');
		$view->title = __('Show key detail');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('office/show_key');
		$view->content->headline = __('Show key detail');
		$view->content->key = $key;
        $view->content->links = $links;
		$view->content->borrowings = $borrowings_grid;
        $view->content->is_borrowed = $key->is_borrowed();
        $view->content->map_query = $map_query;
		$view->render(TRUE);
    }


    /**
     * Adds new key to DB
     * 
     * @param integer $id - Key ID
     *  
     * @author Jakub Juračka
     */
    public function edit_key($id = NULL)
    {
        // access rights
        if (!$this->acl_check_edit(get_class($this), 'keys'))
        {
            Controller::Error(ACCESS);
        }

        $key = new Office_key_Model($id);

        if(!$key->id)
        {
            status::error(RECORD);
            $this->redirect('office/show_all_keys');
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

        // address point server was removed (refs #1239)
        $address_point_server_active = FALSE;

        $arr_orders = ORM::factory('office_key_order')->orderby('id')->select_list('id', 'name');

        $form = new Forge('office/edit_key/' . $key->id);

        $group_basic = $form->group('')
            ->label(__('Basic'));

        $group_basic->dropdown('order_id')
            ->label('Series')
            ->options($arr_orders)
            ->selected($key->office_key_order_id)
            ->rules('required')
            ->add_button('office', 'add_key_order');

        $group_basic->input('name')
            ->rules('required')
            ->value($key->name);

        $group_basic->input('key_number')
            ->label("Key number")
            ->rules('required')
            ->value($key->key_number);

        $group_basic->textarea('comment')
            ->label('Comment')
            ->value($key->note);

        $group_address = $form->group('')
            ->label(__('Address'));

        $ap = new Address_point_Model($key->address_point_id);

        $ruian = new Ruian();

		// If address database application is set show new form
		if($ruian->is_connected())
		{
			$group_address->checkbox('simple_adress_format')
				->label(__(
					'Use simple format'
				))
				->value('1')
				->checked(false);

			$group_address->input('simple_address')
				->label('Address point')
				->style('width: 400px;')
				->value($ap->to_str());

			$group_address->dropdown('town_id')
				->label('Town')
				->options($arr_towns)
				->selected($ap->town_id)
				->add_button('towns')
				->style('width: 200px');

			$group_address->dropdown('street_id')
				->label('Street')
				->options($arr_streets)
				->selected($ap->street_id)
				->add_button('streets')
				->style('width: 200px');

			$group_address->input('street_number')
				->rules('length[1,50]')
				->value($ap->street_number);

			$group_address->dropdown('country_id')
				->label('country')
				->options($arr_countries)
				->selected($ap->country_id);
		}
		else if (!$address_point_server_active)
        {
            $group_address->dropdown('town_id')
                ->label('Town')
                ->rules('required')
                ->options($arr_towns)
                ->selected($ap->town_id)
                ->style('width:200px')
                ->add_button('towns');

            $group_address->dropdown('street_id')
                ->label('Street')
                ->options($arr_streets)
                ->selected($ap->street_id)
                ->style('width:200px')
                ->add_button('streets');

            $group_address->input('street_number')
                ->value($ap->street_number)
                ->rules('length[1,50]');

            $group_address->dropdown('country_id')
                ->label('Country')
                ->rules('required')
                ->selected($ap->country_id)
                ->options($arr_countries)
                ->style('width:200px')
                ->selected(Settings::get('default_country'));
        }
        else
        {
            $group_address->dropdown('country_id')
                ->label('Country')
                ->rules('required')
                ->options($arr_countries)
                ->selected($ap->country_id)
                ->style('width:200px')
                ->selected(Settings::get('default_country'));

            $group_address->input('town')
                ->label('Town')
                ->rules('required')
                ->value($ap->town->town)
                ->style('width:200px');

            $group_address->input('district')
                ->label('District')
                ->rules('required')
                ->value($ap->town->quarter)
                ->style('width:200px');

            $group_address->input('street')
                ->value($ap->street->street)
                ->label('Street');

            $group_address->input('zip_code')
                ->value($ap->town->zip_code)
                ->label('Zip code')
                ->rules('required');
        }

        $gps = $ap->get_gps_coordinates();

        $group_address->input('gpsx')
            ->label(__('GPS').'&nbsp;X:&nbsp;'.help::hint('gps_coordinates'))
            ->rules('gps')
            ->value($gps ? $gps->gpsx : '');

        $group_address->input('gpsy')
            ->label(__('GPS').'&nbsp;Y:&nbsp;'.help::hint('gps_coordinates'))
            ->rules('gps')
            ->value($gps ? $gps->gpsy : '');

        $form->submit('Edit');

        //if form is validated
        if ($form->validate())
        {
            $form_data = $form->as_array();

            $exists_key = ORM::factory('office_key')->where(array
                (
                    'key_number' => $form_data['key_number'],
                    'id !=' => $key->id,
                    'office_key_order_id' => $form_data['order_id'] 
                ))->find();

            $exists_name = ORM::factory('office_key')->where(array
                (
                    'name' => $form_data['name'],
                    'id !=' => $key->id,
                ))->find();

            $street = $number = NULL;

            // RUAIN ADDRESS INPUTS
			$simple_address = isset($form_data['simple_address']) ? $form_data['simple_address'] : null;
			$use_simple_address = isset($form_data['simple_adress_format']) ? $form_data['simple_adress_format'] : false;

			// validate address
			$ruian_error = null;
			if($use_simple_address)
			{
				$parsed_addr = $ruian->parse_address($simple_address);

				// If not found, try to check on ruian server and parse manually
				if(!$parsed_addr || !$parsed_addr['street_number'])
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
				}

				$ruian_error = !$parsed_addr && !$ruian_error ? 'Address point not found on remote server.' : $ruian_error;
			}

			// validate address
			if($ruian_error)
			{
				$group_address->simple_address->add_error('required', __($ruian_error));
			}
			else if ($address_point_server_active &&
                (
                    !Address_points_Controller::is_address_point_valid(
                        $form_data['country_id'],
                        $form_data['town'],
                        $form_data['district'],
                        $form_data['street'],
                        $form_data['zip_code']
                    ) ||
                    !preg_match('((ev\.č\.)?[0-9][0-9]*(/[0-9][0-9]*[a-zA-Z]*)*)', $form_data['street'], $match)
                ))
            {
                $group_address->street->add_error('required', __('Invalid address point.'));
            }
            // Check key validity
            else if($exists_key->id)
            {
                $group_basic->key_number->add_error('required', __('Key number already exists [%s].', [$exists_key->name]));
            }
            // Check name validity
            else if($exists_name->id)
            {
                $group_basic->name->add_error('required', __('Key with given name already exists [ID: %s].', [$exists_name->id]));
            }
            else
            {
                try
                {
                    $key->transaction_start();

                    $address_point_model = new Address_point_Model();

                    if($use_simple_address)
					{
						$address_point = $address_point_model->get_by_string(
							$parsed_addr['town'], 
							$parsed_addr['district'], 
							$parsed_addr['street'], 
							$parsed_addr['street_number'], 
							$parsed_addr['zip_code'],
							Settings::get('default_country')); 
					}
					else if ($address_point_server_active)
                    {
                        $street = text::trim(preg_replace(' ((ev\.č\.)?[0-9][0-9]*(/[0-9][0-9]*[a-zA-Z]*)*)', '', $form_data['street']));
                        $number = $match[0];

                        $t = new Town_Model();
                        $s = new Street_Model();
                        $t_id = $t->get_town($form_data['zip_code'], $form_data['town'], $form_data['district'])->id;
                        $s_id = $s->get_street($street, $t_id)->id;

                        $address_point = $address_point_model->get_address_point($form_data['country_id'], $t_id, $s_id, $number);
                    }
                    else
                    {
                        $address_point = $address_point_model->get_address_point(
                            $form_data['country_id'], $form_data['town_id'],
                            $form_data['street_id'], $form_data['street_number']
                        );
                    }

                    $key->office_key_order_id = $form_data['order_id'];
                    $key->address_point_id = $address_point->id;
                    $key->note = $form_data['comment'];
                    $key->name = $form_data['name'];
                    $key->key_number = $form_data['key_number'];

                    $key->save_throwable();
                    
                    $key->transaction_commit();

                    status::success('Record was successfully edited.');
                    $this->redirect('show_key', $key->id);
                }
                catch (Exception $ex)
                {
                    $key->transaction_rollback();
                    status::error('Error during editing record.', $ex);
                }
            }
        }

        // breadcrumbs
        $breadcrumbs = breadcrumbs::add()
            ->link('office/show_all_keys', 'Keys',
                $this->acl_check_view('Office_Controller', 'keys')) 
            ->text('Edit key record');

        $view = new View('main');
        $view->title = __('Edit key record');
        $view->breadcrumbs = $breadcrumbs->html();
        $view->content = new View('form');
        $view->content->headline = __('Edit key record');
        $view->content->form = $form->html();
        $view->render(TRUE);
    }

    /**
     * Function for borrowing key
     * 
     * @param integer $id - Key id
     * 
     * @author Jakub Juračka
     */
    public function borrow_key($id = NULL)
    {
        // access rights
        if (!$this->acl_check_edit(get_class($this), 'keys'))
        {
            Controller::Error(ACCESS);
        }

        $key = new Office_key_Model($id);

        if(!$key->id)
        {
            status::error(RECORD);
            $this->redirect('office/show_all_keys');
        }

        $curr_user = new User_Model($this->session->get('user_id'));

        $form = new Forge('office/borrow_key/' . $key->id);

        // Check, if key is available
        if($key->is_borrowed())
        {
            status::warning('Key was not still returned.');
            $this->redirect('office/show_all_keys');
        }
        $group_borrowing = $form->group('')
            ->label(__('Borrowing detail'));

        $group_borrowing->input('key_name')
            ->disabled('disabled')
            ->value($key->name);

        $group_borrowing->input('key_number')
            ->disabled('disabled')
            ->value($key->key_number);

        $group_borrowing->textarea('comment')
            ->label('Comment');

        $form->submit('Borrow');

        //if form is validated
        if ($form->validate())
        {
            $form_data = $form->as_array();

            try
            {
                $key->transaction_start();

                // Save new record about borrowing
                $key_borrow = new Office_key_borrowing_Model();

                $key_borrow->key_id = $key->id;
                $key_borrow->user_id = $curr_user->id;
                $key_borrow->note = $form_data['comment'];
                $key_borrow->borrow_datetime = date('Y-m-d H:i:s');

                $key_borrow->save_throwable();

                // Update key detail
                $key->office_key_borrowing_id = $key_borrow->id;
                $key->save_throwable();
                
                $key->transaction_commit();

                status::success('Record was added.');
                $this->redirect('show_all_keys');
            }
            catch (Exception $ex)
            {
                $key->transaction_rollback();
                status::error('Error during saving record.', $ex);
            }
        }

        // breadcrumbs
        $breadcrumbs = breadcrumbs::add()
            ->link('office/show_all_keys', 'Keys',
                $this->acl_check_view('Office_Controller', 'keys')) 
            ->text('Borrow key');

        $view = new View('main');
        $view->title = __('Borrow key');
        $view->breadcrumbs = $breadcrumbs->html();
        $view->content = new View('form');
        $view->content->headline = __('Borrow key');
        $view->content->form = $form->html();
        $view->render(TRUE);
    }

    /**
     * Function for returning key
     * 
     * @param integer $id - Key id
     * 
     * @author Jakub Juračka
     */
    public function return_key($id = NULL)
    {
        // access rights
        if (!$this->acl_check_edit(get_class($this), 'keys'))
        {
            Controller::Error(ACCESS);
        }

        $key = new Office_key_Model($id);

        if(!$key->id)
        {
            status::error(RECORD);
            $this->redirect('office/show_all_keys');
        }

        if(!$key->is_borrowed())
        {
            status::warning('Key is not borrowed.');
            $this->redirect('office/show_all_keys');
        }

        try
        {
            $key->transaction_start();

            $borrow = new Office_key_borrowing_Model($key->office_key_borrowing_id);
            $borrow->return_datetime = date('Y-m-d H:i:s');
            $borrow->save_throwable();

            $key->transaction_commit();

            status::success('Key was labeled as returned.');
        }
        catch(Exception $ex)
        {
            $key->transaction_rollback();
            status::error('Error during saving record.', $ex);  
        }

        $this->redirect('office/show_all_keys');
    }

    /**
     * Function for deleting key
     * 
     * @param integer $id - Key id
     * 
     * @author Jakub Juračka
     */
    public function delete_key($id = NULL)
    {
        // access rights
        if (!$this->acl_check_delete(get_class($this), 'keys'))
        {
            Controller::Error(ACCESS);
        }

        $key = new Office_key_Model($id);

        if(!$key->id)
        {
            status::error(RECORD);
            $this->redirect('office/show_all_keys');
        }

        try
        {
            $key->transaction_start();
            $key->delete_throwable();
            $key->transaction_commit();
        }
        catch(Exception $ex)
        {
            $key->transaction_rollback();
            status::error('Error during deleting record.', $ex);  
        }

        $this->redirect('office/show_all_keys');
    }
}
