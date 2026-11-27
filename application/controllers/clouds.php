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
 * Controller performs clouds actions.
 * Cloud is large district which contains subnets.
 * Clouds are mostly towns or town quarters.
 * 
 * PHP8.1-tested
 * 
 * @package Controller
 * @author Ondřej Fibich
 */
class Clouds_Controller extends Controller
{
	/**
	 * Constructor, only test if networks is enabled
	 */
	public function __construct()
	{
		parent::__construct();
		
		// access control
		if (!Settings::get('networks_enabled'))
			Controller::error (ACCESS);
	}
	
	/**
	 * Index redirects to show all
	 */
	public function index()
	{
		url::redirect('clouds/show_all');
	}

	/**
	 * Shows all clouds
	 */
	public function show_all()
	{
		// access check
		if (!$this->acl_check_view('Clouds_Controller', 'clouds'))
		{
			Controller::error(ACCESS);
		}

		// model
		$cloud_model = new Cloud_Model();

		// gets data
		$query = $cloud_model->get_all_clouds();

		// grid
		$grid = new Grid('clouds', null, array
		(
				'use_paginator'	=> false,
				'use_selector'	=> false
		));

		if ($this->acl_check_new('Clouds_Controller', 'clouds'))
		{
			$grid->add_new_button('clouds/add', __('Add new cloud'));
		}

		$grid->field('id');
		
		$grid->field('name');
		
		$grid->field('subnet_count');
		
		$grid->field('admin_count');
		
		$actions = $grid->grouped_action_field();
		
		$actions->add_action()
				->icon_action('show')
				->url('clouds/show');
		
		if ($this->acl_check_edit('Clouds_Controller', 'clouds'))
		{
			$actions->add_action()
					->icon_action('edit')
					->url('clouds/edit');
		}
		
		if ($this->acl_check_delete('Clouds_Controller', 'clouds'))
		{			
			$actions->add_action()
					->icon_action('delete')
					->url('clouds/delete')
					->class('delete_link');
		}
		
		// load datasource
		$grid->datasource($query);
		
		// bread crumbs
		$breadcrumbs = breadcrumbs::add()
				->text('Clouds');

		// main view
		$view = new View('main');
		$view->title = __('List of all clouds');
		$view->content = new View('show_all');
		$view->breadcrumbs = $breadcrumbs;
		$view->content->headline = __('List of all clouds');
		$view->content->table = $grid;
		$view->render(TRUE);
	}

	/**
	 * Show subnet with given ID
	 *
	 * @param integer $cloud_id 
	 */
	public function show($cloud_id = NULL)
	{
		// param check
		if (!$cloud_id || !is_numeric($cloud_id))
		{
			Controller::warning(PARAMETER);
		}
		
		// check acess
		if (!$this->acl_check_view('Clouds_Controller', 'clouds'))
		{
			Controller::error(ACCESS);
		}

		$cloud_model = new Cloud_Model($cloud_id);
		
		// exist record
		if (!$cloud_model->id)
		{
			Controller::error(RECORD);
		}
		
		/* ADMINS */
		
		// post delete
		if ($_POST && isset($_POST['uid']) &&
			$this->acl_check_delete('Clouds_Controller', 'clouds'))
		{
			$ids = array_keys($_POST['uid']);
			
			if (count($ids) > 0)
			{
				$cloud_model->remove_admins($cloud_id, $ids);
				
				status::success('Admins of cloud have been successfully removed');
			}
		}

		// gets admins of cloud
		$admins = $cloud_model->get_cloud_admins();

		// grid
		$grid_admins = new Grid('clouds', null, array
		(
				'use_paginator'	=> false,
				'use_selector'	=> false
		));
		
		if ($this->acl_check_new('Clouds_Controller', 'clouds'))
		{
			$grid_admins->add_new_button(
					'clouds/add_admin/' . $cloud_id,
					__('Add admin of cloud')
			);
		}

		if ($this->acl_check_delete('Clouds_Controller', 'clouds'))
		{
			$grid_admins->form_field('uid')
					->label('')
					->order(false)
					->type('checkbox');
		}
		
		$grid_admins->field('id');
		
		$grid_admins->field('user');
		
		$actions = $grid_admins->grouped_action_field();
		
		if ($this->acl_check_view('Users_Controller', 'users'))
		{
			$actions->add_action()
					->icon_action('show')
					->url('users/show');
		}
		
		if ($this->acl_check_delete('Clouds_Controller', 'clouds'))
		{
			$actions->add_action()
					->icon_action('delete')
					->url('clouds/remove_admin/' . $cloud_id)
					->label('Remove')
					->class('delete_link');
		}
		
		if ($this->acl_check_delete('Clouds_Controller', 'clouds'))
		{
			// adds extra buttons
			$grid_admins->form_extra_buttons = array
			(
				form::checkbox('admins_mark_all', 'on', FALSE, 'class="checkbox"') .
				form::label('mark_all', __('Mark all'), 'class="mark_all_label"')
			);
			$grid_admins->form_submit_value = __('Delete');

			// The new frontend ticks rows in the grid itself and its selection
			// column carries the "mark all" the line above draws (JS-16); the
			// checkbox column and the submit button stay for the old view.
			$grid_admins->selectable();
			$grid_admins->add_bulk_action(
					'clouds/bulk_remove_admins/' . $cloud_id,
					'Remove selected admins',
					array('class' => 'delete_link')
			);
		}
		
		// load data
		$grid_admins->datasource($admins);
		
		/* SUBNETS */
		
		// post delete
		if ($_POST && isset($_POST['sid']) &&
			$this->acl_check_delete('Clouds_Controller', 'clouds'))
		{
			$ids = array_keys($_POST['sid']);
			
			if (count($ids) > 0)
			{
				$cloud_model->remove_subnets($cloud_id, $ids);
				
				status::success('Subnets have been successfully removed from cloud');
			}
		}

		// get cloud subnets
		$subnets = $cloud_model->get_cloud_subnets();

		// grid
		$grid_subnets = new Grid('clouds', null, array
		(
				'use_paginator'	=> false,
				'use_selector'	=> false
		));

		if ($this->acl_check_new('Subnets_Controller', 'subnet'))
		{
			$grid_subnets->add_new_button(
					'subnets/add/' . $cloud_id, __('Add new subnet')
			);
		}
		
		if ($this->acl_check_new('Clouds_Controller', 'clouds'))
		{
			$grid_subnets->add_new_button(
					'clouds/add_subnet/' . $cloud_id, __('Add subnet to cloud')
			);
		}
		
		if ($this->acl_check_delete('Clouds_Controller', 'clouds'))
		{
			$grid_subnets->form_field('sid')
					->label('')
					->order(false)
					->type('checkbox');
		}
		
		$grid_subnets->field('id');
		
		$grid_subnets->field('name');
		
		$grid_subnets->field('network_address')
				->label(__('Address network'));
		
		$grid_subnets->field('netmask');
		
		$actions = $grid_subnets->grouped_action_field();
		
		if ($this->acl_check_view('Subnets_Controller', 'subnet'))
		{
			$actions->add_action()
					->icon_action('show')
					->url('subnets/show');
		}
		
		if ($this->acl_check_delete('Clouds_Controller', 'clouds'))
		{
			$actions->add_action()
					->icon_action('delete')
					->url('clouds/remove_subnet/' . $cloud_id)
					->label('Remove')
					->class('delete_link');
		}
		
		if ($this->acl_check_delete('Clouds_Controller', 'clouds'))
		{
			// adds extra buttons
			$grid_subnets->form_extra_buttons = array
			(
				form::checkbox('subnets_mark_all', 'on', FALSE, 'class="checkbox"') .
				form::label('mark_all', __('Mark all'), 'class="mark_all_label"')
			);
			$grid_subnets->form_submit_value = __('Delete');

			// see the admins grid above (JS-16).
			$grid_subnets->selectable();
			$grid_subnets->add_bulk_action(
					'clouds/bulk_remove_subnets/' . $cloud_id,
					'Remove selected subnets',
					array('class' => 'delete_link')
			);
		}

		// load data
		$grid_subnets->datasource($subnets);		
		
		$headline = $cloud_model->name . ' (' . $cloud_id . ')';
		
		// bread crumbs
		$breadcrumbs = breadcrumbs::add()
				->link('clouds/show_all', 'Clouds',
						$this->acl_check_view('Clouds_Controller', 'clouds'))
				->disable_translation()
				->text($headline);

		$links = [];

		if ($this->acl_check_edit('Clouds_Controller', 'clouds'))
		{
			$links[] = html::anchor('clouds/edit/' . $cloud_model->id, __('Edit cloud'));
			
			if (module::e('notification') &&
				$this->acl_check_new('Notifications_Controller', 'cloud'))
				$links[] = html::anchor('notifications/cloud/' . $cloud_model->id, __('Notifications'));
		}

		// view
		$view = new View('main');
		$view->title = $headline;
		$view->content = new View('clouds/show');
		$view->breadcrumbs = $breadcrumbs;
		$view->content->cloud = $cloud_model;
		$view->content->links = $links;
		$view->content->admins = $grid_admins;
		$view->content->subnets = $grid_subnets;
		$view->render(TRUE);
	}

	/**
	 * Adds cloud
	 */
	public function add()
	{
		// check access
		if (!$this->acl_check_new('Clouds_Controller', 'clouds'))
		{
			Controller::error(ACCESS);
		}
		
		// gets all subnets
		$subnet_model = new Subnet_Model();
		$subnets = $subnet_model->select_list('id', 'name');
		
		// gets all users
		$user_model = new User_Model();
		$users = $user_model->select_list_grouped();

		// form
		$form = new Forge('clouds/add');

		$group_basic = $form->group('Basic information');

		$group_basic->input('name')
				->rules('required')
				->style('width:600px');

		$group_basic->dropdown('subnets[]')
				->label(__('Subnets') . ': ' . help::hint('multiple_dropdown'))
				->size(20)
				->multiple('multiple')
				->options(whisper::from_list($subnets))
				->search_options(
						'json/cloud_subnet_options', 2,
						__('Search subnet by name, address or id')
				)
				->class('max');

		$group_basic->dropdown('admins[]')
				->label(__('Admins') . ': ' . help::hint('multiple_dropdown'))
				->size(20)
				->multiple('multiple')
				->options(whisper::from_list($users))
				->search_options(
						'json/cloud_admin_options', 2,
						__('Search user by name or login')
				)
				->class('max');
		
		$form->submit('Add');

		// validate form and save data
		if ($form->validate())
		{			
			try
			{
				// cloud model
				$cloud_model = new Cloud_Model();
				// start transaction
				$cloud_model->transaction_start();
				
				// save cloud
				$cloud_model->name = htmlspecialchars($form->name->value);
				$issave = $cloud_model->save_throwable();
				
				// add admins
				if (isset($_POST['admins']) && is_array($_POST['admins']))
				{
					foreach ($_POST['admins'] as $user_id)
					{
						$user_model->find($user_id);
						
						if ($user_model->id)
						{
							$cloud_model->add($user_model);
							$cloud_model->save_throwable();
						}
					}
				}
				
				// add subnets
				if (isset($_POST['subnets']) && is_array($_POST['subnets']))
				{
					foreach ($_POST['subnets'] as $subnet_id)
					{						
						$subnet_model->find($subnet_id);
						
						if ($subnet_model->id)
						{
							$cloud_model->add($subnet_model);
							$cloud_model->save_throwable();
						}
					}
				}
				
				// commit transaction
				$cloud_model->transaction_commit();

				// message
				status::success('Cloud has been successfully added.');
				
				// redirection
				$this->redirect_json_aware('clouds/show_all');	
			}
			catch (Exception $e)
			{
				// roolback transaction
				$cloud_model->transaction_rollback();
				Log::add_exception($e);
				// message
				status::error('Error - cannot add cloud', $e);
			}
		}
		
		$headline = __('Add new cloud');
		
		// bread crumbs
		$breadcrumbs = breadcrumbs::add()
				->link('clouds/show_all', 'Clouds',
						$this->acl_check_view('Clouds_Controller', 'clouds'))
				->disable_translation()
				->text($headline)
				->html();								

		// view
		$view = new View('main');
		$view->title = __('Add new cloud');
		$view->content = new View('form');
		$view->breadcrumbs = $breadcrumbs;
		$view->content->headline = $headline;
		$view->content->form = $form->html();
		$view->render(TRUE);
	}

	/**
	 * Assign admin as admin of cloud
	 *
	 * @param integer $cloud_id 
	 */
	public function add_admin($cloud_id = null)
	{
		// check param
		if (!$cloud_id || !is_numeric($cloud_id))
		{
			Controller::warning(PARAMETER);
		}
		
		// check access
		if (!$this->acl_check_new('Clouds_Controller', 'clouds'))
		{
			Controller::error(ACCESS);
		}

		// load model
		$cloud_model = new Cloud_Model($cloud_id);
		
		// check exists
		if (!$cloud_model->id)
		{
			Controller::error(RECORD);
		}

		// list of free
		$arr_admin = $cloud_model->select_list_of_admins_not_in($cloud_id);

		//are there any unassigned amins?
		if (count($arr_admin) == 1)
		{
			status::warning('There are not any unassigned admins.');
			url::redirect('clouds/show/' . $cloud_id);
		}

		// form
		$form = new Forge('clouds/add_admin/' . $cloud_id);
		
		$form->dropdown('admins[]')
				->label(__('Admins') . ': ' . help::hint('multiple_dropdown'))
				->size(20)
				->multiple('multiple')
				// As with the subnets above: the guard needs the whole list,
				// the new frontend needs none of it.
				->options(whisper::from_list($arr_admin))
				->search_options(
						'json/cloud_admin_options/' . $cloud_id, 2,
						__('Search user by name or login')
				)
				->class('max');
		
		$form->submit('Assign');

		// validate form and save data
		if ($form->validate())
		{
			try
			{
				// start transaction
				$cloud_model->transaction_start();
				
				$user_model = new User_Model();
				
				// add admins
				if (isset($_POST['admins']) && is_array($_POST['admins']))
				{
					foreach ($_POST['admins'] as $user_id)
					{
						$user_model->find($user_id);
						
						if ($user_model->id)
						{
							$cloud_model->add($user_model);
							$cloud_model->save_throwable();
						}
					}
				}
				
				// commit transaction
				$cloud_model->transaction_commit();

				// message
				status::success('Admins have been successfully assigned to cloud');
				
				// redirection
				$this->redirect_json_aware('clouds/show/' . $cloud_id);	
			}
			catch (Exception $e)
			{
				// roolback transaction
				$cloud_model->transaction_rollback();
				Log::add_exception($e);
				// message
				status::error('Error - cannot add admin to cloud', $e);
			}
		}
		
		$headline = __('Assign admin to cloud');
		
		// bread crumbs
		$breadcrumbs = breadcrumbs::add()
				->link('clouds/show_all', 'Clouds',
						$this->acl_check_view('Clouds_Controller', 'clouds'))
				->disable_translation()
				->link('clouds/show/' . $cloud_id,
						$cloud_model->name . ' (' . $cloud_id . ')',
						$this->acl_check_view('Clouds_Controller', 'clouds'))
				->text($headline)
				->html();

		// view
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->headline = $headline;
		$view->content->form = $form->html();
		$view->render(TRUE);
	}

	/**
	 * Adds subnet to cloud
	 *
	 * @param integer $cloud_id 
	 */
	public function add_subnet($cloud_id = null)
	{
		// check param
		if (!$cloud_id || !is_numeric($cloud_id))
		{
			Controller::warning(PARAMETER);
		}
		
		// check access
		if (!$this->acl_check_new('Clouds_Controller', 'clouds'))
		{
			Controller::error(ACCESS);
		}

		// load model
		$cloud_model = new Cloud_Model($cloud_id);
		
		// check exists
		if (!$cloud_model->id)
		{
			Controller::error(RECORD);
		}

		// list of free
		$arr_subnet = $cloud_model->select_list_of_subnets_not_in($cloud_id);

		//are there any unassigned subnets?
		if (count($arr_subnet) == 1)
		{
			status::warning('There are not any unassigned subnets.');
			url::redirect('clouds/show/' . $cloud_id);
		}

		// form
		$form = new Forge('clouds/add_subnet/' . $cloud_id);
		
		$form->dropdown('subnets[]')
				->label(__('Subnets') . ': ' . help::hint('multiple_dropdown'))
				->size(20)
				->multiple('multiple')
				// Nothing is preselected on an add form, so the new frontend
				// starts with no options at all and searches (WHISPER-01).
				// The guard above still needs the whole list to know whether
				// there is anything left to assign.
				->options(whisper::from_list($arr_subnet))
				->search_options(
						'json/cloud_subnet_options/' . $cloud_id, 2,
						__('Search subnet by name, address or id')
				)
				->class('max');
		
		$form->submit('Insert');

		// validate form and save data
		if ($form->validate())
		{
			try
			{
				// start transaction
				$cloud_model->transaction_start();
				$subnet_model = new Subnet_Model();
				
				// add subnets
				if (isset($_POST['subnets']) && is_array($_POST['subnets']))
				{
					foreach ($_POST['subnets'] as $subnet_id)
					{						
						$subnet_model->find($subnet_id);
						
						if ($subnet_model->id)
						{
							$cloud_model->add($subnet_model);
							$cloud_model->save_throwable();
						}
					}
				}
				
				// commit transaction
				$cloud_model->transaction_commit();

				// message
				status::success('Subnets have been successfully assigned to cloud.');
				
				// redirection
				$this->redirect_json_aware('clouds/show/' . $cloud_id);
			}
			catch (Exception $e)
			{
				// roolback transaction
				$cloud_model->transaction_rollback();
				Log::add_exception($e);
				// message
				status::error('Error - cannot add subnet to cloud', $e);
			}
		}
		
		// bread crumbs
		$headline = __('Assign subnet to cloud');
		
		// bread crumbs
		$breadcrumbs = breadcrumbs::add()
				->link('clouds/show_all', 'Clouds',
						$this->acl_check_view('Clouds_Controller', 'clouds'))
				->disable_translation()
				->link('clouds/show/' . $cloud_id,
						$cloud_model->name . ' (' . $cloud_id . ')',
						$this->acl_check_view('Clouds_Controller', 'clouds'))
				->text($headline)
				->html();

		// view
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->headline = $headline . ' - ' . $cloud_model->name;
		$view->content->form = $form->html();
		$view->render(TRUE);
	}

	/**
	 * Edits cloud
	 *
	 * @param integer $cloud_id 
	 */
	public function edit($cloud_id = NULL)
	{
		// check param
		if (!$cloud_id || !is_numeric($cloud_id))
		{
			Controller::warning(PARAMETER);
		}
		
		// check access
		if (!$this->acl_check_edit('Clouds_Controller', 'clouds'))
		{
			Controller::error(ACCESS);
		}

		// load model
		$cloud_model = new Cloud_Model($cloud_id);
		
		// check exists
		if (!$cloud_model->id)
		{
			Controller::error(RECORD);
		}
		
		// form
		$form = new Forge('clouds/edit/' . $cloud_id);
		
		$form->input('name')
				->rules('required')
				->value($cloud_model->name)
				->style('width:600px');
		
		$form->submit('Edit');

		//validate form and save data
		if ($form->validate())
		{
			$cloud_model->name = $form->name->value;
			
			if ($cloud_model->save())
			{
				// message
				status::success('Cloud has been successfully updated.');
			}
			else
			{
				status::error('Error - cloud cannot be updated.');
			}
			// redirect
			$this->redirect_json_aware('clouds/show_all');
		}
		
		$headline = __('Edit cloud');
		
		// bread crumbs
		$breadcrumbs = breadcrumbs::add()
				->link('clouds/show_all', 'Clouds',
						$this->acl_check_view('Clouds_Controller', 'clouds'))
				->disable_translation()
				->link('clouds/show/' . $cloud_id,
						$cloud_model->name . ' (' . $cloud_id . ')',
						$this->acl_check_view('Clouds_Controller', 'clouds'))
				->text($headline)
				->html();

		// view
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->form = $form->html();
		$view->content->headline = $headline;
		$view->render(TRUE);
	}

	/**
	 * Deletes cloud and its records in pivot tables 
	 *
	 * @param integer $cloud_id 
	 */
	public function delete($cloud_id = NULL)
	{
		// check param
		if (!$cloud_id || !is_numeric($cloud_id))
		{
			Controller::warning(PARAMETER);
		}
		
		// check access
		if (!$this->acl_check_delete('Clouds_Controller', 'clouds'))
		{
			Controller::error(ACCESS);
		}

		// load model
		$cloud_model = new Cloud_Model($cloud_id);
		
		// check exists
		if (!$cloud_model->id)
		{
			Controller::error(RECORD);
		}
		
		// delete (pivot tables are deleted by forein keys)
		if ($cloud_model->delete())
		{
			status::success('Cloud has been successfully deleted.');
		}
		else
		{
			status::error('Error - cant delete this cloud.');
		}

		// redirect to show all
		$this->redirect_plain_for_legacy('clouds/show_all/');
	}
	
	/**
	 * Removes admin of cloud
	 *
	 * @param integer $cloud_id 
	 * @param integer $user_id 
	 */
	/**
	 * Removes every admin ticked in the new frontend's grid from the cloud.
	 *
	 * The same thing the checkbox column and the Delete button underneath do
	 * in the old view; those stay.
	 *
	 * @param integer $cloud_id
	 */
	public function bulk_remove_admins($cloud_id = NULL)
	{
		$this->bulk_remove($cloud_id, 'user');
	}

	/**
	 * Removes every subnet ticked in the new frontend's grid from the cloud.
	 *
	 * @param integer $cloud_id
	 */
	public function bulk_remove_subnets($cloud_id = NULL)
	{
		$this->bulk_remove($cloud_id, 'subnet');
	}

	/**
	 * What the two above have in common - the cloud is the same, only the
	 * kind of thing being taken out of it differs.
	 *
	 * @param integer $cloud_id
	 * @param string $type  'user' or 'subnet'
	 */
	private function bulk_remove($cloud_id, $type)
	{
		if (!$cloud_id || !is_numeric($cloud_id))
		{
			Controller::warning(PARAMETER);
		}

		if (!$this->acl_check_delete('Clouds_Controller', 'clouds'))
		{
			Controller::error(ACCESS);
		}

		$cloud_model = new Cloud_Model($cloud_id);

		if (!$cloud_model->id)
		{
			Controller::error(RECORD);
		}

		$ids = (isset($_GET['ids']) && is_array($_GET['ids']))
				? $_GET['ids'] : array();
		$removed = 0;

		foreach ($ids as $id)
		{
			$item = ORM::factory($type, (int) $id);

			if (!$item->id)
			{
				continue;
			}

			$cloud_model->remove($item);
			$removed++;
		}

		if ($removed && !$cloud_model->save())
		{
			status::error($type == 'user'
					? 'Error - cannot remove admin of cloud'
					: 'Error - cannot remove subnet of cloud');
		}
		else if ($removed)
		{
			status::success($type == 'user'
					? 'Admin of cloud has been successfully removed'
					: 'Subnet has been successfully removed from cloud');
		}

		$this->redirect_json_aware('clouds/show/' . $cloud_id);
	}

	public function remove_admin($cloud_id = NULL, $user_id = NULL)
	{
		// check param
		if (!$cloud_id || !is_numeric($cloud_id) ||
			!$user_id || !is_numeric($user_id))
		{
			Controller::warning(PARAMETER);
		}
		
		// check access
		if (!$this->acl_check_delete('Clouds_Controller', 'clouds'))
		{
			Controller::error(ACCESS);
		}

		// load models
		$cloud_model = new Cloud_Model($cloud_id);
		$user_model = new User_Model($user_id);
		
		// check exists
		if (!$cloud_model->id || !$user_model->id)
		{
			Controller::error(RECORD);
		}
		
		// remove record from pivot table
		$cloud_model->remove($user_model);
		
		// confirm removine
		if (!$cloud_model->save())
		{
			status::error('Error - cannot remove admin of cloud');
		}
		else
		{
			status::success('Admin of cloud has been successfully removed');
		}

		// redirect to show
		$this->redirect_plain_for_legacy('clouds/show/' . $cloud_id);
	}
	
	/**
	 * Removes subnet of cloud
	 *
	 * @param integer $cloud_id 
	 * @param integer $subnet_id 
	 */
	public function remove_subnet($cloud_id = NULL, $subnet_id = NULL)
	{
		// check param
		if (!$cloud_id || !is_numeric($cloud_id) ||
			!$subnet_id || !is_numeric($subnet_id))
		{
			Controller::warning(PARAMETER);
		}
		
		// check access
		if (!$this->acl_check_delete('Clouds_Controller', 'clouds'))
		{
			Controller::error(ACCESS);
		}

		// load models
		$cloud_model = new Cloud_Model($cloud_id);
		$subnet_model = new Subnet_Model($subnet_id);
		
		// check exists
		if (!$cloud_model->id || !$subnet_model->id)
		{
			Controller::error(RECORD);
		}
		
		// remove record from pivot table
		$cloud_model->remove($subnet_model);
		
		// confirm removine
		if (!$cloud_model->save())
		{
			status::error('Error - cannot remove subnet of cloud');
		}
		else
		{
			status::success('Subnet has been successfully removed from cloud');
		}

		// redirect to show
		$this->redirect_plain_for_legacy('clouds/show/' . $cloud_id);
	}

}
