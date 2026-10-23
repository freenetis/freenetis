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
 * Controller performs actions over speed groups.
 *
 * @author Ondřej Fibich
 * @package Controller
 */
class Speed_groups_Controller extends Controller
{
	protected $_speed_group_id = NULL;

	/**
	 * Redirect to list of all speed groups
	 */
	public function index()
	{
		$this->redirect_plain_for_legacy('speed_groups/show_all');
	}
	
	/**
	 * Show all speed groups
	 * 
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $page_word
	 * @param string $page 
	 */
	public function show_all(
			$limit_results = 50, $order_by = 'name',
			$order_by_direction = 'ASC', $page_word = null, $page = 1)
	{		
		// access
		if (!$this->acl_check_view('Speed_groups_Controller', 'speed_groups'))
			self::error(ACCESS);
		
		// get new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');
		
		$filter_form = new Filter_form('sg');
		
		$filter_form->add('id')
			->type('number');
		
		$filter_form->add('name');
		
		$filter_form->add('speed_group_name')
			->label('Parent');
		
		$filter_form->add('children_count')
			->label('Children speed groups count')
			->type('number');
		
		$filter_form->add('subnets_count')
			->label('Subnet count')
			->type('number');
		
		$speed_group_model = new Speed_group_Model();
		
		$total_speed_groups = $speed_group_model->count_all_speed_groups(
				$filter_form->as_sql()
		);
		
		if (($sql_offset = ($page - 1) * $limit_results) > $total_speed_groups)
			$sql_offset = 0;
		
		$speed_groups = $speed_group_model->get_all_speed_groups(
				NULL, $sql_offset, $limit_results, $order_by,
				$order_by_direction, $filter_form->as_sql()
		);
		
		$title = __('List of all speed groups');
		
		$grid = new Grid('speed_groups', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min'				=> 50,
			'selector_max_multiplier'	=> 20,
			'base_url'					=> Config::get('lang').'/speed_groups/show_all/'
										. $limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> $total_speed_groups,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));
		
		if ($this->acl_check_new('Speed_groups_Controller', 'speed_groups'))
		{
			$grid->add_new_button(
					'speed_groups/add', 'Add new speed group',
					array('class' => 'popup_link')
			);
		}
		
		$grid->order_field('id')
				->label('ID');
		
		$grid->order_field('name');

		$grid->order_link_field('speed_group_id')
			->link('speed_groups/show', 'speed_group_name')
			->label('Parent');
		
		$grid->order_callback_field('ceil')
				->label('QoS ceil')
				->help(help::hint('qos_ceil'))
				->callback('callback::speed_class_ceil_field');
		
		$grid->order_field('children_count')
				->label('Children speed groups count')
				->class('center');
		
		$grid->order_field('subnets_count')
				->label('Subnet count')
				->class('center');
		
		$actions = $grid->grouped_action_field();

		if ($this->acl_check_view('Speed_groups_Controller', 'speed_groups'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('speed_groups/show');
		}
		
		if ($this->acl_check_edit('Speed_groups_Controller', 'speed_groups'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('speed_groups/edit')
					->label('Edit');
					// ->class('popup_link');
		}
		
		if ($this->acl_check_delete('Speed_groups_Controller', 'speed_groups'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('speed_groups/delete')
					->label('Delete')
					->class('delete_link');
		}
		
		$grid->datasource($speed_groups);
		
		$view = new View('main');
		$view->breadcrumbs = __('Speed groups');
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	/**
	 * Shows speed group with its children speed groups and subnets
	 * 
	 * @param integer $speed_group_id
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $page_word
	 * @param integer $page
	 */
	public function show(
			$speed_group_id = NULL, $limit_results = 50, $order_by = 'cidr',
			$order_by_direction = 'ASC', $page_word = null, $page = 1)
	{
		// access
		if (!$this->acl_check_view('Speed_groups_Controller', 'speed_groups'))
			self::error(ACCESS);

		// bad paremeter
		if (!$speed_group_id || !is_numeric($speed_group_id))
			Controller::warning (PARAMETER);
		
		$speed_group = new Speed_group_Model($speed_group_id);
		
		// record doesn't exis
		if (!$speed_group->id)
			Controller::error(RECORD);

		$speed_groups = $speed_group->get_all_speed_groups($speed_group_id);

		$grid = new Grid('speed_groups', null, array
		(
			'use_paginator'	   		=> false,
			'use_selector'	   		=> false,
		));
		
		if ($this->acl_check_new('Speed_groups_Controller', 'speed_groups'))
		{
			$grid->add_new_button(
					'speed_groups/add/' . $speed_group_id, 'Add new speed group',
					array('class' => 'popup_link')
			);
		}
		
		$grid->field('id')
				->label('ID');
		
		$grid->field('name');
		
		$grid->callback_field('ceil')
				->label('QoS ceil')
				->help(help::hint('qos_ceil'))
				->callback('callback::speed_class_ceil_field');
		
		$actions = $grid->grouped_action_field();

		if ($this->acl_check_view('Speed_groups_Controller', 'speed_groups'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('speed_groups/show');
		}
		
		if ($this->acl_check_edit('Speed_groups_Controller', 'speed_groups'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('speed_groups/edit')
					->label('Edit')
					->class('popup_link');
		}
		
		if ($this->acl_check_delete('Speed_groups_Controller', 'speed_groups'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('speed_groups/delete')
					->label('Delete')
					->class('delete_link');
		}
		
		$grid->datasource($speed_groups);

		// get new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');
		
		$filter_form = new Filter_form('s', url_lang::current(3));
		
		$filter_form->add('name')
			->callback('json/subnet_name');
		
		$filter_form->add('network_address')
			->type('network_address')
			->class(array
			(
				Filter_form::OPER_IS => 'ip_address',
				Filter_form::OPER_IS_NOT => 'ip_address',
				Filter_form::OPER_NETWORK_IS_IN => 'cidr',
				Filter_form::OPER_NETWORK_IS_NOT_IN => 'cidr',
			));
		
		$filter_form->add('netmask')
			->type('network_address');
		
		$total_subnets = $speed_group->count_all_subnets(
				$speed_group->id, $filter_form->as_sql()
		);
		
		if (($sql_offset = ($page - 1) * $limit_results) > $total_subnets)
			$sql_offset = 0;
		
		$subnets = $speed_group->get_all_subnets(
				$speed_group->id, $sql_offset, $limit_results, $order_by,
				$order_by_direction, $filter_form->as_sql()
		);

		$subnet_grid = new Grid('subnets', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min'				=> 50,
			'selector_max_multiplier'	=> 20,
			'base_url'					=> Config::get('lang').'/speed_groups/show/'
										. $speed_group->id.'/'.$limit_results.'/'
										. $order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> $total_subnets,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'variables'					=> $speed_group->id . '/',
			'url_array_ofset'			=> 1,
			'filter'					=> $filter_form
		));
		
		if ($this->acl_check_new('Subnets_Controller', 'subnet'))
		{
			$subnet_grid->add_new_button(
					'subnets/add/0/' . $speed_group_id, 'Add new subnet',
					array('class' => 'popup_link')
			);
		}
		
		$subnet_grid->order_field('id')
				->label('ID');
		
		$subnet_grid->order_field('name');
				
		$subnet_grid->order_callback_field('cidr')
				->label(__('Network address'))
				->callback('callback::cidr_field');
		
		$actions = $subnet_grid->grouped_action_field();

		if ($this->acl_check_view('Subnets_Controller', 'subnet'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('subnets/show');
		}
		
		if ($this->acl_check_edit('Subnets_Controller', 'subnet'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('subnets/edit')
					->label('Edit')
					->class('popup_link');
		}
		
		if ($this->acl_check_delete('Subnets_Controller', 'subnet'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('subnets/delete')
					->label('Delete')
					->class('delete_link');
		}
		
		$subnet_grid->datasource($subnets);

		$title = __('Detail of speed group') . ' ' . $speed_group->name;

		$links = array();

		// access
		if ($this->acl_check_view('Speed_groups_Controller', 'speed_groups'))
		{
			$links[] = html::anchor(
				'speed_groups/show_tree/' . $speed_group_id,
				__('Show tree of speed classes'),
				array('class' => 'popup_link')
			);
		}

		// access
		if ($this->acl_check_edit('Speed_groups_Controller', 'speed_groups'))
		{
			$links[] = html::anchor('speed_groups/edit/' . $speed_group_id, __('Edit'));
		}

		// access
		if ($this->acl_check_delete('Speed_groups_Controller', 'speed_groups'))
		{
			$links[] = html::anchor(
					'speed_groups/delete/' . $speed_group_id, __('Delete'),
					array('class' => 'delete_link')
			);
		}

		$breadcrumbs = breadcrumbs::add()
			->link('speed_groups/show_all', 'Speed groups');


		foreach ($speed_group->get_parents() as $parent_id => $parent)
		{
			$breadcrumbs->link('speed_groups/show/' . $parent_id, $parent,
				$this->acl_check_view('Speed_groups_Controller', 'speed_groups'));
		}

		$breadcrumbs->text($speed_group);

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $title;
		$view->content = new View('speed_groups/show');
		$view->content->headline = $title;
		$view->content->links = $links;
		$view->content->speed_group = $speed_group;
		$view->content->grid = $grid;
		$view->content->subnet_grid = $subnet_grid;
		$view->content->detail = array
		(
			'sections' => array
			(
				array
				(
					'rows' => array
					(
						array('label' => __('ID'), 'value' => $speed_group->id),
						array(
							'label' => __('Parent'),
							'value' => $speed_group->speed_group->name
						),
						array('label' => __('Name'), 'value' => $speed_group->name),
						array(
							'label'		=> __('QoS ceil'),
							'help'		=> help::hint('qos_ceil'),
							'callback'	=> 'speed_class_ceil_field',
							'key'		=> 'u_ceil',
							'object'	=> array(
								'u_ceil'	=> $speed_group->u_ceil,
								'd_ceil'	=> $speed_group->d_ceil
							)
						),
					)
				)
			)
		);
		$view->content->tables = array
		(
			'children'	=> $grid,
			'subnets'	=> $subnet_grid
		);
		$view->content->labels = array
		(
			'children'	=> __('Children speed groups'),
			'subnets'	=> __('Subnets')
		);
		$view->render(TRUE);
	}

	/**
	 * Describes the speed-class tree for the frontend: a node per class, its
	 * children nested under it, and its two cells named as the callbacks the
	 * grids use - so a ceiling reads the same here as in a listing.
	 *
	 * @param array $classes Output of Speed_group_Model::get_classes().
	 * @return array
	 */
	private function declare_class_tree($classes, $parent = NULL)
	{
		$nodes = array();

		foreach ($classes as $class_id => $class)
		{
			if ($class->parent !== $parent)
			{
				continue;
			}

			$object = array
			(
				'u_ceil' => $class->u_ceil,
				'd_ceil' => $class->d_ceil,
				'u_rate' => $class->u_rate,
				'd_rate' => $class->d_rate
			);

			$nodes[] = array
			(
				'label'  => $class->name,
				'values' => array
				(
					array(
						'callback' => 'speed_class_ceil_field',
						'key'      => 'u_ceil',
						'object'   => $object
					),
					array(
						'callback' => 'speed_class_rate_field',
						'key'      => 'u_rate',
						'object'   => $object
					)
				),
				'children' => $this->declare_class_tree($classes, $class_id)
			);
		}

		return $nodes;
	}

	/**
	 * Show tree of speed classes which belong to given speed group
	 * 
	 * @param integer $speed_group_id
	 */
	public function show_tree($speed_group_id = NULL)
	{
		// access
		if (!$this->acl_check_view('Speed_groups_Controller', 'speed_groups'))
			self::error(ACCESS);

		// bad paremeter
		if (!$speed_group_id || !is_numeric($speed_group_id))
			Controller::warning (PARAMETER);
		
		$speed_group = new Speed_group_Model($speed_group_id);
		
		// record doesn't exis
		if (!$speed_group->id)
			Controller::error(RECORD);

		$classes = $speed_group->get_classes();

		// breadcrumbs navigation			
		$breadcrumbs = breadcrumbs::add()
				->link('speed_groups/show_all', 'Speed groups',
						$this->acl_check_view('Speed_groups_Controller', 'speed_groups'))
				->disable_translation();

		foreach ($speed_group->get_parents() as $parent_id => $parent)
		{
			$breadcrumbs->link('speed_groups/show/' . $parent_id, $parent,
				$this->acl_check_view('Speed_groups_Controller', 'speed_groups'));
		}
		
		$title = __('Tree of speed classes');

		$breadcrumbs->link('speed_groups/show/' . $speed_group_id, $speed_group,
				$this->acl_check_view('Speed_groups_Controller', 'speed_groups'))
			->enable_translation()
			->text($title);


		$last = array();
		foreach ($classes as $class)
		{
			if (!count($class->children))
				continue;

			$last[] = $class->children[count($class->children)-1];
		}

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $title;
		$view->content = new View('speed_groups/show_classes');
		$view->content->headline = $title;
		$view->content->speed_group = $speed_group;
		$view->content->classes = $classes;
		$view->content->last = $last;
		$view->content->detail = array('sections' => array(array(
			'tree' => array
			(
				'columns' => array(__('Ceil'), __('Rate')),
				'nodes'   => $this->declare_class_tree($classes)
			)
		)));
		$view->render(TRUE);
	
	}
	
	/**
	 * Adds new speed group
	 */
	public function add($speed_group_id = NULL)
	{
		// access
		if (!$this->acl_check_new('Speed_groups_Controller', 'speed_groups'))
			self::error(ACCESS);

		// bad paremeter
		if ($speed_group_id)
		{
			// bad paremeter
			if (!is_numeric($speed_group_id))
				Controller::warning(PARAMETER);

			$speed_group = new Speed_group_Model($speed_group_id);
		
			// record doesn't exis
			if (!$speed_group->id)
				Controller::error(RECORD);
		}
		
		// form
		$form = new Forge();

		$group_basic = $form->group('Basic information');

		$group_basic->dropdown('speed_group_id')
				->options(array
				(
					NULL => '----- ' . __('Select speed group') . ' -----'
				) + ORM::factory('speed_group')->tree_select_list())
				->selected($speed_group_id)
				->label('Parent')
				->add_button('speed_groups');

		$group_basic->input('name')
				->rules('required');

		$group_basic->input('qos_ceil')
				->label('QoS ceil')
				->help(help::hint('qos_ceil'))
				->rules('required|valid_speed_size')
				// views/js/speed_groups.php fills this from whichever parent is
				// picked, and stops once the user types their own (JS-03).
				->derive_value(array
				(
					'from'			=> 'speed_group_id',
					'url'			=> 'json/speed_group_ceil',
					'param'			=> 'speed_group_id',
					'keep_edited'	=> TRUE,
					'on_arrival'	=> TRUE
				))
				->callback(array($this, 'valid_qos_ceil'))
				->value($speed_group_id ? Speed_group_Model::get_ceil($speed_group) : '');

		$subnets = array();
		if ($speed_group_id)
		{
			foreach ($speed_group->subnets as $subnet)
			{
				$subnets[] = $subnet->id;
			}
		}

		$group_basic->dropdown('subnets[]')
				->options(whisper::from_list(
						ORM::factory('subnet')->select_list_by_net(), $subnets
				))
				->selected($subnets)
				->label('Subnets')
				->multiple('multiple')
				->search_options(
						'json/speed_group_subnet_options', 2,
						__('Search subnet by name, address or id')
				)
				->size(50);
		
		$form->submit('Add');
		
		// posted
		if($form->validate())
		{
			$form_data = $form->as_array();
			$speed_group = new Speed_group_Model();
			
			// parse ceil
			$d_ceil = $u_ceil = $form_data['qos_ceil'];

			if (strpos($form_data['qos_ceil'], '/'))
			{
				$u_ceil = substr($u_ceil, 0, strpos($u_ceil, '/'));
				$d_ceil = substr($d_ceil, strpos($d_ceil, '/') + 1);
			}
			
			try
			{
				$speed_group->transaction_start();
				
				$speed_group->speed_group_id = $form_data['speed_group_id'];
				$speed_group->name = $form_data['name'];
				$speed_group->d_ceil = network::str2bytes($d_ceil);
				$speed_group->u_ceil = network::str2bytes($u_ceil);
				$speed_group->save_throwable();

				if ($form_data['subnets'])
				{
					foreach ($form_data['subnets'] as $subnet_id)
					{
						$subnet = new Subnet_Model($subnet_id);
						$subnet->speed_group_id = $speed_group->id;
						$subnet->save_throwable();
					}
				}
				
				$speed_group->transaction_commit();
				status::success('Speed group has been successfully added.');
				$this->redirect('speed_groups/show', $speed_group->id);
			}
			catch (Exception $e)
			{
				$speed_group->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - Cannot add speed group.', $e);
				$this->redirect('speed_groups/show_all');
			}
		}
		else
		{
			$headline = __('Add new speed group');

			// breadcrumbs navigation			
			$breadcrumbs = breadcrumbs::add()
					->link('speed_groups/show_all', 'Speed groups',
							$this->acl_check_view('Speed_groups_Controller', 'speed_groups'))
					->disable_translation();

			if ($speed_group_id)
			{
				foreach ($speed_group->get_parents() as $parent_id => $parent)
				{
					$breadcrumbs->link('speed_groups/show/' . $parent_id, $parent,
						$this->acl_check_view('Speed_groups_Controller', 'speed_groups'));
				}

				$breadcrumbs->link('speed_groups/show/' . $speed_group_id, $speed_group,
						$this->acl_check_view('Speed_groups_Controller', 'speed_groups'));
			}

			$breadcrumbs->enable_translation()
				->text('Add new');

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->title = $headline;
			$view->content = new View('form');
			$view->content->headline = $headline;
			$view->content->form = $form->html();
			$view->content->link_back = '';
			$view->render(TRUE);
		}
	}
	
	/**
	 * Edits new speed group
	 * 
	 * @param integer $speed_group_id
	 */
	public function edit($speed_group_id = NULL)
	{
		// access
		if (!$this->acl_check_edit('Speed_groups_Controller', 'speed_groups'))
			self::error(ACCESS);
		
		// bad paremeter
		if (!$speed_group_id || !is_numeric($speed_group_id))
			Controller::warning (PARAMETER);
		
		$speed_group = new Speed_group_Model($speed_group_id);
		
		// record doesn't exis
		if (!$speed_group->id)
			Controller::error(RECORD);

		$this->_speed_group_id = $speed_group_id;
		
		// form
		$form = new Forge();

		$group_basic = $form->group('Basic information');

		$group_basic->dropdown('speed_group_id')
				->options(array
				(
					NULL => '----- ' . __('Select speed group') . ' -----'
				) + ORM::factory('speed_group')
					->tree_select_list($speed_group->id))
				->selected($speed_group->speed_group_id)
				->label('Parent')
				->add_button('speed_groups');

		$group_basic->input('name')
				->rules('required')
				->value($speed_group->name);

		$group_basic->input('qos_ceil')
				->label('QoS ceil')
				->help(help::hint('qos_ceil'))
				->rules('required|valid_speed_size')
				// views/js/speed_groups.php fills this from whichever parent is
				// picked, and stops once the field holds anything (JS-03).
				->derive_value(array
				(
					'from'			=> 'speed_group_id',
					'url'			=> 'json/speed_group_ceil',
					'param'			=> 'speed_group_id',
					'keep_edited'	=> TRUE,
					'on_arrival'	=> TRUE
				))
				->callback(array($this, 'valid_qos_ceil'))
				->value(Speed_group_Model::get_ceil($speed_group));

		$subnets = array();
		foreach ($speed_group->subnets as $subnet)
		{
			$subnets[] = $subnet->id;
		}

		$group_basic->dropdown('subnets[]')
				->options(whisper::from_list(
						ORM::factory('subnet')->select_list_by_net(), $subnets
				))
				->selected($subnets)
				->label('Subnets')
				->multiple('multiple')
				->search_options(
						'json/speed_group_subnet_options', 2,
						__('Search subnet by name, address or id')
				)
				->size(50);
		
		$form->submit('Update');
		
		// posted
		if($form->validate())
		{
			$form_data = $form->as_array();
			
			// parse ceil
			$d_ceil = $u_ceil = $form_data['qos_ceil'];

			if (strpos($form_data['qos_ceil'], '/'))
			{
				$u_ceil = substr($u_ceil, 0, strpos($u_ceil, '/'));
				$d_ceil = substr($d_ceil, strpos($d_ceil, '/') + 1);
			}
			
			try
			{
				$speed_group->transaction_start();

				foreach ($speed_group->subnets as $subnet)
				{
					$subnet->speed_group_id = $speed_group->speed_group_id;
					$subnet->save_throwable();
				}

				$speed_group->speed_group_id = $form_data['speed_group_id'];
				$speed_group->name = $form_data['name'];
				$speed_group->d_ceil = network::str2bytes($d_ceil);
				$speed_group->u_ceil = network::str2bytes($u_ceil);
				$speed_group->save_throwable();

				if ($form_data['subnets'])
				{
					foreach ($form_data['subnets'] as $subnet_id)
					{
						$subnet = new Subnet_Model($subnet_id);
						$subnet->speed_group_id = $speed_group->id;
						$subnet->save_throwable();
					}
				}
				
				$speed_group->transaction_commit();
				status::success('Speed group has been successfully updated.');
				$this->redirect('speed_groups/show', $speed_group->id);
			}
			catch (Exception $e)
			{
				$speed_group->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - Cannot update speed group.', $e);
				$this->redirect('speed_groups/show_all');
			}
		}
		else
		{
			$headline = __('Edit speed group');

			// breadcrumbs navigation			
			$breadcrumbs = breadcrumbs::add()
					->link('speed_groups/show_all', 'Speed groups',
							$this->acl_check_view('Speed_groups_Controller', 'speed_groups'))
					->disable_translation();

			foreach ($speed_group->get_parents() as $parent_id => $parent)
			{
				$breadcrumbs->link('speed_groups/show/' . $parent_id, $parent,
					$this->acl_check_view('Speed_groups_Controller', 'speed_groups'));
			}
			
			$breadcrumbs->link('speed_groups/show/' . $speed_group->id, $speed_group,
							$this->acl_check_view('Speed_groups_Controller', 'speed_groups'))
					->enable_translation()
					->text('Edit');

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->title = $headline;
			$view->content = new View('form');
			$view->content->headline = $headline;
			$view->content->form = $form->html();
			$view->content->link_back = '';
			$view->render(TRUE);
		}
	}
	
	/**
	 * Delete speed group
	 * 
	 * @param integer $speed_group_id 
	 */
	public function delete($speed_group_id = NULL)
	{
		// access
		if (!$this->acl_check_delete('Speed_groups_Controller', 'speed_groups'))
			Controller::error(ACCESS);
		
		// bad paremeter
		if (!$speed_group_id || !is_numeric($speed_group_id))
			Controller::warning (PARAMETER);
		
		$speed_group = new Speed_group_Model($speed_group_id);
		
		// record doesn't exis
		if (!$speed_group->id)
			Controller::error(RECORD);
		
		// prevent database exception
		try
		{

			foreach ($speed_group->get_children() as $child)
			{
				$child->speed_group_id = $speed_group->speed_group_id;
				$child->save_throwable();
			}

			foreach ($speed_group->subnets as $subnet)
			{
				$subnet->speed_group_id = $speed_group->speed_group_id;
				$subnet->save_throwable();
			}

			$speed_group->delete_throwable();
			
			status::success('Speed group has been successfully deleted.');
		}
		catch (Exception $e)
		{
			Log::add_exception($e);
			status::error('Error - Cannot delete speed group.', $e);
		}
		
		$this->redirect_plain_for_legacy('speed_groups/show_all');
	}

	/**
	 * Callback function to validate ceil of speed group
	 * 
	 * @author Michal Kliment
	 */
	public function valid_qos_ceil($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		// parse ceil
		$d_ceil = $u_ceil = $input->value;

		if (strpos($input->value, '/'))
		{
			$u_ceil = substr($u_ceil, 0, strpos($u_ceil, '/'));
			$d_ceil = substr($d_ceil, strpos($d_ceil, '/') + 1);
		}

		$d_ceil = network::str2bytes($d_ceil);
		$u_ceil = network::str2bytes($u_ceil);

		$speed_group = new Speed_group_Model((int) $this->input->post('speed_group_id'));

		if ($speed_group->id)
		{
			if ($speed_group->d_ceil < $d_ceil || $speed_group->u_ceil < $u_ceil)
			{
				$input->add_error('required', __("Ceil of child group cannot be greater than ceil of its parent group."));
			}
		}

		if ($this->_speed_group_id)
		{
			$speed_group = new Speed_group_Model($this->_speed_group_id);

			foreach ($speed_group->get_tree() as $child)
			{
				if ($speed_group->id != $child->id && ($child->d_ceil > $d_ceil || $child->u_ceil > $u_ceil))
				{
					$input->add_error('required', __("Ceil of child group cannot be greater than ceil of its parent group."));
				}
			}
		}
	}
}
