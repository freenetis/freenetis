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
 * Controller for keys section.
 * 
 * @package Controller
 * @author Jakub Juračka, Michal Kliment
 */
class Keys_Controller extends Controller
{

    /** @var integer $_key_id	Key ID for callbacks */
	protected $_key_id = false;

    /**
	 * Constructor, only test if keys are enabled
	 */
	public function __construct()
	{
		parent::__construct();
		
		// access control
		if (!Settings::get('keys_enabled'))
			Controller::error (ACCESS);
	}

    /**
	 * Redirects to list of all keys
	 */
	public function index()
	{
		$this->redirect('show_all');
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
	 * @author Jakub Juračka, Michal Kliment
	 */
	public function show_all(
        $limit_results = 25, $order_by = 'sequence_number',
        $order_by_direction = 'ASC', $page_word = 'page', $page = 1)
    {
        // access rights
        if (!$this->acl_check_view(get_class($this), 'keys'))
        {
            Controller::Error(ACCESS);
        }

        $key_model = new Key_Model();

        // Filter form
        $filter_form = self::create_filter_form();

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
        $path = Config::get('lang') . '/keys/show_all/' . $limit_results . '/'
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
            'total_items'				=> $total_keys,
            'items_per_page'			=> $limit_results,
            'style'						=> 'classic',
            'order_by'					=> $order_by,
            'order_by_direction'		=> $order_by_direction,
            'limit_results'				=> $limit_results,
            'filter'					=> $filter_form
        ));

        $grid->add_new_button('keys/add', 'Add new key', array
        (
            'title' => __('Add new key'),
        ));

        $grid->add_new_button('keys/show_keybox', 'Show keybox', array
        (
            'title' => __('Show keybox'),
        ));

        $grid->order_field('id')
                ->class("center")
                ->label('ID');

        $grid->order_link_field('sequence_id')
                ->link('sequences/show', 'sequence_name')
                ->label('Sequence');

        $grid->order_field('sequence_number')
                ->class("center");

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
        $actions = $grid->grouped_action_field()->inline_actions();

        $actions->add_action('id')
                ->icon_action('show')
                ->url('keys/show')
                ->label(__('Show'));

        if ($this->acl_check_edit(get_class($this), 'keys'))
        {
            $actions->add_action('id')
                ->icon_action('edit')
                ->url('keys/edit')
                ->label('Edit');

            $actions->add_conditional_action('id')
                ->label('Borrow key')
				->icon_action('transfer')
				->url('keys/borrow')
                ->condition('is_available_key')
                ->class("popup_link");

            $actions->add_conditional_action('id')
                ->label('Return key')
				->icon_action('activate')
				->url('keys/return')
                ->condition('is_borrowed_key')
                ->class(html::frontend_class('async_link'))
                ->confirm(__('Do you really want to return this key') . '?');
        }

        if ($this->acl_check_delete(get_class($this), 'keys'))
		{
			$actions->add_action('id')
                ->icon_action('delete')
                ->url('keys/delete')
                ->class('delete_link');
		}

        $grid->datasource($data);

        $headline = __('List of all keys');
        
        $view = new View('main');
        $view->title = $headline;
        $view->breadcrumbs = __('Keys');
        $view->content = new View('show_all');
        $view->content->table = $grid;
        $view->content->headline = $headline;
        $view->render(TRUE);
    }

    /**
     * Shows key detail
     * 
     * @param int $id - Key ID
     * 
     * @author Jakub Juračka, Michal Kliment
     */
    public function show($id = NULL, $limit_results = 10, $order_by = 'borrow_datetime',
        $order_by_direction = 'DESC', $page_word = 'page', $page = 1)
    {
        // access rights
        if (!$this->acl_check_view(get_class($this), 'keys'))
        {
            Controller::Error(ACCESS);
        }

        $key = new Key_Model($id);

        // record doesn't exist
        if(!$key->id)
        {
            Controller::error(RECORD);
        }

        $borrowing = $key->get_borrowing();

        $borrow_model = new Key_borrowing_Model();
		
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
		$borrowings_grid = new Grid('keys/show', null, array
		(
			'use_paginator' => true,
			'use_selector' => false,
			'current' => $limit_results,
			'base_url' => Config::get('lang') . '/keys/show/' . $key->id . '/'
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

        if($borrowing->id)
        {
            $return_options = html::with_frontend_class(array
            (
                'title' => __('Return key')
            ), 'async_link', 'popup_link');

            if (Request::accepts_json())
            {
                $return_options['confirm'] = __('Do you really want to return this key') . '?';
            }

            $borrowings_grid->add_new_button('keys/return/' . $key->id, 'Return key', $return_options);
        }
        else
        {
            $borrowings_grid->add_new_button('keys/borrow/' . $key->id, 'Borrow key', array
            (
                'title' => __('Borrow key'),
                'class' => 'popup_link'
            ));
        }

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
        
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
		    ->link('keys/show_all', 'Keys', $this->acl_check_view(get_class($this), 'keys')) 
            ->text($key);
		
		$view = new View('main');
		$view->title = __('Show key detail');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('keys/show');
		$view->content->headline = __('Show key detail');
		$view->content->key = $key;
		$view->content->borrowings = $borrowings_grid;
        $view->content->borrowing = $borrowing;
        $view->content->map_query = $map_query;

		$links = array();
		$links[] = html::anchor('keys/edit/' . $key->id, __('Edit key'));
		$links[] = html::anchor(
				'keys/delete/' . $key->id, __('Delete key'),
				array('class' => 'delete_link')
		);
		$links[] = html::anchor(
				'http://mapy.cz?q=' . urlencode($map_query) . '&z=18', __('Map')
		);

		if ($this->acl_check_view('Address_points_Controller', 'address_point'))
		{
			$links[] = html::anchor(
					'address_points/show/' . $key->address_point->id,
					__('Address point'), array('class' => 'popup_link')
			);
		}

		$view->content->links = $links;
		$view->content->detail = array
		(
			'sections' => array
			(
				array
				(
					'title'	=> __('Basic information'),
					'rows'	=> array
					(
						array(
							'label'    => __('Availability'),
							'value'    => $borrowing->id ? __('Borrowed') : __('Available'),
							'callback' => 'key_availability',
							'key'      => 'borrowed',
							'object'   => array
							(
								'borrowed'        => $borrowing->id ? 1 : 0,
								'borrow_datetime' => $borrowing->borrow_datetime
							)
						),
						array('label' => __('ID'), 'value' => $key->id),
						array('label' => __('Name'), 'value' => $key->name),
						array(
							'label' => __('Sequence number'),
							'value' => $key->sequence_number
						),
						array('label' => __('Comment'), 'value' => $key->note),
						array(
							'label' => __('Date added'),
							'value' => date('H:i d.m.Y', strtotime($key->datetime))
						),
						array(
							'label' => __('Added by'),
							'value' => $key->user->name . ' ' . $key->user->surname
						),
					)
				),
				array
				(
					'title'	=> __('Address'),
					'rows'	=> array
					(
						array(
							'label' => __('Street'),
							'value' => $key->address_point->street->street
						),
						array(
							'label' => __('Street number'),
							'value' => $key->address_point->street_number
						),
						array(
							'label' => __('Quarter'),
							'value' => $key->address_point->town->quarter
						),
						array(
							'label' => __('Town'),
							'value' => $key->address_point->town->town
						),
						array(
							'label' => __('Zip code'),
							'value' => $key->address_point->town->zip_code
						),
						array(
							'label' => __('Country'),
							'value' => $key->address_point->country->country_name
						),
					)
				)
			)
		);
		$view->content->tables = array('borrowings' => $borrowings_grid);
		$view->content->labels = array('borrowings' => __('Borrowings'));
		$view->render(TRUE);
    }

    /**
     * Adds new key to DB
     * 
     * @author Jakub Juračka, Michal Kliment
     */
    public function add($address_point_id = NULL, $sequence_id = NULL, $sequence_number = NULL)
    {
        // access rights
        if (!$this->acl_check_new(get_class($this), 'keys'))
        {
            Controller::Error(ACCESS);
        }

        // address point is set
        if ($address_point_id)
        {
            $address_point = new Address_point_Model($address_point_id);

            // record doesn't exist
            if (!$address_point->id)
            {
                Controller::Error(RECORD);
            }
        }

        // sequence is set
        if ($sequence_id)
        {
            $sequence = ORM::factory('sequence', $sequence_id);
            if (!$sequence->id)
            {
                Controller::Error(RECORD);
            }
        }
        else
        {
            $sequences = array
            (
                NULL => '----- ' . __('Select sequence') . ' -----'
            ) + ORM::factory('sequence')
                ->where('type', Sequence_Model::TYPE_KEY)
                ->select_list();
        }

        $form = new Forge();

        $group_basic = $form->group('Basic');

        if (!$sequence_id)
        {
            $group_basic->dropdown('sequence_id')
                ->label('Sequence')
                ->options($sequences)
                ->rules('required')
                ->add_button('sequences', 'add', Sequence_Model::TYPE_KEY);
        }
        else
        {
            $group_basic->hidden('sequence_id')
                ->value($sequence_id);
        }

        // The declarative form of what views/js/__pieces/sequence_number.php
        // does by hand; the legacy view keeps its own script (BEHAV-05).
        $group_basic->input('sequence_number')
            ->rules('required')
            ->value($sequence_number)
            ->derive_value(array
            (
                'from'  => 'sequence_id',
                'url'   => 'json/get_sequence_number',
                'param' => 'sequence_id',
                // The number this record already has; the endpoint hands it
                // back rather than treating it as taken.
                'original_param' => 'sequence_number',
                // The legacy script asks again when the number is emptied.
                'refill_when_emptied' => TRUE
            ))
            ->callback(array($this, 'valid_sequence_number'));

        $name_input = $group_basic->input('name')
            ->rules('required')
            ->style('width: 90%');

        $group_basic->textarea('comment')
            ->label('Comment');

        if (!$address_point_id)
        {
            // views/js/keys_add.php names the key after the address point
            // whenever its town is filled in, until the name is the user's.
            $name_input->derive_value(array
            (
                'from'  => 'town_id',
                'copy'  => 'address_point_name',
                'keep_edited' => TRUE
            ));

            $group_address = $form->group('Address');

            Address_points_Controller::create_address_point_form($group_address);
        }

        $form->submit('Add');

        //if form is validated
        if ($form->validate())
        {
            $key = new Key_Model();

            $form_data = $form->as_array();
            
            try
            {
                $key->transaction_start();
                
                if (!$sequence_id)
                    $key->sequence_id = $form_data['sequence_id'];
                else
                    $key->sequence_id = $sequence_id;

                if (!$address_point_id)
                    $key->address_point_id = Address_points_Controller::get_address_point_from_form($form_data);
                else
                    $key->address_point_id = $address_point_id;

                $key->user_id = $this->session->get('user_id');
                $key->note = $form_data['comment'];
                $key->name = $form_data['name'];
                $key->sequence_number = $form_data['sequence_number'];

                $key->save_throwable();
                
                $key->transaction_commit();

                status::success('Key has been successfully added.');
                $this->redirect('show', $key->id);
            }
            catch (Exception $ex)
            {
                $key->transaction_rollback();
                status::error('Error - cannot add key.', $ex);
                $this->redirect('show_all');
            }
        }
        else
        {
            // breadcrumbs
            $breadcrumbs = breadcrumbs::add();

            if ($address_point_id)
            {
                $breadcrumbs
                    ->link(
                        'address_points/show_all',
                        'Address points',
                        $this->acl_check_view('Address_points_Controller', 'address_point')
                    )
                    ->link(
                        'address_points/show/' . $address_point_id,
                        $address_point,
                        $this->acl_check_view('Address_points_Controller', 'address_point')
                    );
                
                $title = __('Add new key to address point');
            }
            else
            {
                $breadcrumbs->link('keys/show_all', 'Keys',
                    $this->acl_check_view(get_class($this), 'keys'));

                $title = __('Add new key');
            }

            $breadcrumbs->text('Add new key');

            $view = new View('main');
            $view->title = $title;
            $view->breadcrumbs = $breadcrumbs->html();
            $view->content = new View('form');
            $view->content->headline = $title;
            $view->content->form = $form->html();
            $view->render(TRUE);
        }
    }

    /**
     * Adds new key to DB
     * 
     * @param integer $id - Key ID
     *  
     * @author Jakub Juračka
     */
    public function edit($id = NULL)
    {
        // access rights
        if (!$this->acl_check_edit(get_class($this), 'keys'))
        {
            Controller::Error(ACCESS);
        }

        $key = new Key_Model($id);

        // record doesn't exist
        if(!$key->id)
        {
            Controller::error(RECORD);
        }

        $sequences = array
        (
            NULL => '----- ' . __('Select sequence') . ' -----'
        ) + ORM::factory('sequence')
            ->where('type', Sequence_Model::TYPE_KEY)
            ->select_list();

        // save to callback
        $this->_key_id = $key->id;

        $form = new Forge();

        $group_basic = $form->group('Basic');

        $group_basic->dropdown('sequence_id')
            ->label('Sequence')
            ->options($sequences)
            ->rules('required')
            ->selected($key->sequence_id)
            ->add_button('sequences', 'add', Sequence_Model::TYPE_KEY);

        // views/js/__pieces/sequence_number.php runs on this form too.
        $group_basic->input('sequence_number')
            ->rules('required')
            ->value($key->sequence_number)
            ->derive_value(array
            (
                'from'  => 'sequence_id',
                'url'   => 'json/get_sequence_number',
                'param' => 'sequence_id',
                'original_param' => 'sequence_number',
                'refill_when_emptied' => TRUE
            ))
            ->callback(array($this, 'valid_sequence_number'));

        $group_basic->input('name')
            ->rules('required')
            ->value($key->name)
            ->style('width: 90%');

        $group_basic->textarea('comment')
            ->label('Comment')
            ->value($key->note);

        $group_address = $form->group('Address');
		
		Address_points_Controller::create_address_point_form($group_address, $key->address_point);

        $form->submit('Edit');

        //if form is validated
        if ($form->validate())
        {
            $form_data = $form->as_array();
            
            try
            {
                $key->transaction_start();

                $key->address_point_id = Address_points_Controller::get_address_point_from_form($form_data);
                $key->user_id = $this->session->get('user_id');
                $key->sequence_id = $form_data['sequence_id'];
                $key->note = $form_data['comment'];
                $key->name = $form_data['name'];
                $key->sequence_number = $form_data['sequence_number'];

                $key->save_throwable();
                
                $key->transaction_commit();

                status::success('Key has been successfully updated.');
            }
            catch (Exception $ex)
            {
                $key->transaction_rollback();
                status::error('Error - cannot update key.', $ex);
            }
            
            $this->redirect('show', $key->id);
        }
        else
        {
            // breadcrumbs
            $breadcrumbs = breadcrumbs::add()
                ->link('keys/show_all', 'Keys',
                    $this->acl_check_view(get_class($this), 'keys')) 
                ->link('keys/show/'.$key->id, $key,
                    $this->acl_check_view(get_class($this), 'keys')) 
                ->text('Edit');

            $view = new View('main');
            $view->title = __('Edit key record');
            $view->breadcrumbs = $breadcrumbs->html();
            $view->content = new View('form');
            $view->content->headline = __('Edit key record');
            $view->content->form = $form->html();
            $view->render(TRUE);
        }
    }

    /**
     * Function for deleting key
     * 
     * @param integer $id - Key id
     * 
     * @author Jakub Juračka
     */
    public function delete($id = NULL)
    {
        // access rights
        if (!$this->acl_check_delete(get_class($this), 'keys'))
        {
            Controller::Error(ACCESS);
        }

        $key = new Key_Model($id);

        // record doesn't exist
        if(!$key->id)
        {
            Controller::error(RECORD);
        }

        try
        {
            $key->transaction_start();
            $key->delete_throwable();
            $key->transaction_commit();
            status::success('Key has been successfully deleted.');

            if (Path::instance()->uri(TRUE)->previous(0, 2) != 'keys/show')
                $this->redirect(Path::instance()->previous());

            else
                $this->redirect('show_all');

        }
        catch(Exception $ex)
        {
            $key->transaction_rollback();
            status::error('Error - cannot delete key.', $ex);

            $this->redirect(Path::instance()->previous());
        }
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
        
        $key_model = new Key_Model();

        // Filter form
        $filter_form = self::create_filter_form();

        $all_keys = $key_model->get_all_keys(
            order_by: 'sequence_number',
            order_by_direction: 'asc',
            filter_sql: $filter_form->as_sql()
        );

        $grid_size = Settings::get('keys_grid_size');
        $grid_size = explode('x', $grid_size);
        $grid_width = $grid_height = 0;

        if(count($grid_size) === 2)
        {
            $grid_width = $grid_size[0];
            $grid_height = $grid_size[1];
        }

        // breadcrumbs
		$breadcrumbs = breadcrumbs::add()
		    ->link('keys/show_all', 'Keys', $this->acl_check_view(get_class($this), 'keys')) 
            ->text('Keybox');

		$view = new View('main');
		$view->calendar_enabled = TRUE;
		$view->title = __('Keybox');
        $view->breadcrumbs = $breadcrumbs;
		$view->content = new View('keys/show_keybox');
        $view->content->keybox_col_count = $grid_width;
        $key_grid = $this->prepare_key_grid($grid_height * $grid_width, $all_keys);
        $view->content->keys = $key_grid;
        $view->content->detail = array('sections' => array(array(
            'keybox' => $this->declare_keybox($grid_width, $key_grid)
        )));
		$view->content->table = NULL;
		$view->content->headline = __('Keybox');
		$view->content->filter_form = $filter_form;
		$view->render(TRUE);
    }

    /**
     * Describes the key cabinet for the frontend: one entry per hook, in the
     * order and the state the legacy view draws them - keys/show_keybox.php
     * derives the same three states from the same fields.
     *
     * @param int $columns How many hooks fit in a row.
     * @param array $sequences Output of prepare_key_grid().
     * @return array
     */
    private function declare_keybox($columns, $sequences)
    {
        $groups = array();

        foreach ($sequences as $sequence_id => $sequence)
        {
            $slots = array();

            foreach ($sequence->keys as $key)
            {
                if ($key->id && $key->borrowed)
                {
                    $slots[] = array
                    (
                        'number' => $key->sequence_number,
                        'state'  => 'inactive',
                        'title'  => __('Return key') . ' ' . $key->name,
                        'url'    => 'keys/return/' . $key->id,
                        'class'  => 'async_link',
                        'confirm' => __('Do you really want to return this key') . '?'
                    );
                }
                else if ($key->id)
                {
                    $slots[] = array
                    (
                        'number' => $key->sequence_number,
                        'state'  => 'active',
                        'title'  => __('Borrow key') . ' ' . $key->name,
                        'url'    => 'keys/borrow/' . $key->id,
                        'class'  => 'popup_link'
                    );
                }
                else
                {
                    $slots[] = array
                    (
                        'number' => $key->sequence_number,
                        'state'  => 'disabled',
                        'title'  => __('Add new key') . ' ' . $key->sequence_number,
                        'url'    => 'keys/add/0/' . $sequence_id . '/'
                                . $key->sequence_number,
                        'class'  => 'popup_link'
                    );
                }
            }

            $groups[] = array('title' => $sequence->name, 'slots' => $slots);
        }

        return array('columns' => $columns, 'groups' => $groups);
    }

    /**
     * Prepares a grid of keys for displaying in a keybox.
     * 
     * @author Jakub Juračka
     * @param int $total_keys How many keys should be in the grid.
     * @param array $keys An array of keys to put in the grid.
     * @return array A sorted array of keys. If there are not enough keys given, the rest of the array will be filled with empty keys.
     */
    private function prepare_key_grid($total_keys, $keys)
    {
        $result = [];

        foreach($keys as $k)
        {
            if (!array_key_exists($k->sequence_id, $result))
            {   
                $result[$k->sequence_id] = (object) [
                    'name' => $k->sequence_name,
                    'prefix' => $k->sequence_prefix,
                    'length' => $k->sequence_length,
                    'keys' => []
                ];
            }

            $number = (int) text::str_replace(
                $k->sequence_prefix,
                '',
                $k->sequence_number
            );
            
            $result[$k->sequence_id]->keys[$number] = $k;
        }

        foreach ($result as $sequence_id => $data)
        {
            $i = 1;

            while($i <= $total_keys && count($result[$sequence_id]->keys) < $total_keys)
            {
                if(isset($result[$sequence_id]->keys[$i]))
                {
                    $i++;
                    continue;
                }

                $result[$sequence_id]->keys[$i] = (object) array
                (
                    'id' => NULL,
                    'sequence_number' => $data->prefix . str_pad($i, $data->length, '0', STR_PAD_LEFT),
                );

                $i++;
            }

            ksort($result[$sequence_id]->keys);
        }

        return $result;
    }

    /**
     * Function for borrowing key
     * 
     * @param integer $id - Key id
     * 
     * @author Jakub Juračka, Michal Kliment
     */
    public function borrow($id = NULL)
    {
        // access rights
        if (!$this->acl_check_edit(get_class($this), 'keys'))
        {
            Controller::Error(ACCESS);
        }

        $key = new Key_Model($id);

        if(!$key->id)
        {
            status::error(RECORD);
        }

        $curr_user = new User_Model($this->session->get('user_id'));

        $form = new Forge();

        // Check, if key is available
        if($key->is_borrowed())
        {
            status::warning('Key was not still returned.');
            $this->redirect('show', $key->id);
        }
        
        $group_borrow = $form->group('Borrowing detail');

        $group_borrow->textarea('comment')
            ->label('Comment');

        $form->submit('Borrow');

        //if form is validated
        if ($form->validate())
        {
            $form_data = $form->as_array();

            try
            {
                $key->transaction_start();

                // save new record about borrowing
                $key->borrow($curr_user->id, $form_data['comment']);
                
                $key->transaction_commit();

                status::success('Key was labeled as borrowed.');
            }
            catch (Exception $ex)
            {
                $key->transaction_rollback();
                status::error('Error during saving record.', $ex);
            }

            $this->redirect(Path::instance()->previous());
        }
        else
        {
            // breadcrumbs
            $breadcrumbs = breadcrumbs::add()
                ->link('keys/show_all', 'Keys',
                    $this->acl_check_view(get_class($this), 'keys')) 
                ->link('keys/show/'.$key->id, $key,
                    $this->acl_check_view(get_class($this), 'keys')) 
                ->text('Borrow');

            $view = new View('main');
            $view->title = __('Borrow key');
            $view->breadcrumbs = $breadcrumbs->html();
            $view->content = new View('form');
            $view->content->headline = __('Borrow key');
            $view->content->form = $form->html();
            $view->render(TRUE);
        }
    }

    /**
     * Function for returning key
     * 
     * @param integer $id - Key id
     * 
     * @author Jakub Juračka, Michal Kliment
     */
    public function return($id = NULL)
    {
        // access rights
        if (!$this->acl_check_edit(get_class($this), 'keys'))
        {
            Controller::Error(ACCESS);
        }

        $key = new Key_Model($id);

        // record doesn't exist
        if(!$key->id)
        {
            Controller::error(RECORD);
        }

        // key is not borrowed
        if(!$key->is_borrowed())
        {
            status::warning('Key is not borrowed.');
            $this->redirect('show', $key->id);
        }

        try
        {
            $key->transaction_start();

            $key->return();

            $key->transaction_commit();

            status::success('Key was labeled as returned.');
        }
        catch(Exception $ex)
        {
            $key->transaction_rollback();
            status::error('Error during saving record.', $ex);
        }

        $this->redirect(Path::instance()->previous());
    }

    /**
     * Callback function to validate sequence number
     * 
     * @param object $input
     * 
     * @author Michal Kliment
     */
    public function valid_sequence_number($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

        $value = text::trim($input->value);
        $sequence_id = (int) $this->input->post('sequence_id');
        
        $key = ORM::factory('key')
            ->where('sequence_number', $value)
            ->find();

        if ($key->id && $this->_key_id != $key->id)
        {
            $input->add_error('required', __('Sequence number already exists.'));
        }

        $sequence = new Sequence_Model($sequence_id);

        if (!$sequence->id || !$sequence->test_sequence_number($value))
            $input->add_error('required', __('Invalid sequence number.'));
	}

    /**
     * Creates filter form
     * 
     * @author Michal Kliment
     * @return Filter_form
     */
    private static function create_filter_form()
    {
        // Get all possible borrowing authors
        $authors = ORM::factory('key_borrowing')
            ->get_all_authors();

        // Filter form
        $filter_form = new Filter_form('k');

        $filter_form->add('sequence_number')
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
}
