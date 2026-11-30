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
 * Controller performs actions with ARO groups of users
 * 
 * PHP8.1-tested
 */
class Aro_groups_Controller extends Controller
{
	
	/**
	 * Index function, only redirects to list of ARO groups
	 */
	public function index()
	{
		$this->redirect_plain_for_legacy('aro_groups/show_all');
	}
	
	/**
	 * Shows access groups
	 */
	public function show_all()
	{
		// check access
		if (!$this->acl_check_view('Aro_groups_Controller', 'aro_group'))
		{
			Controller::Error(ACCESS);
		}

		$rows = array();

		$aro_group_model = new Aro_group_Model();
		$groups = $aro_group_model->get_traverz_tree();

		$model_groups_aro_map = new Groups_Aro_Map_Model();

		// vykresleni skupin
		for ($i = 0; $i < $groups->count(); $i++)
		{
			$group = $groups->current();
			$ret = '';
			$rows[0] = '<tr><th colspan="5" style="width:300px">'
					 . __('Edit groups') . '</th></tr>';
			//vypocet posunuti podskupiny
			$parents_count = Aro_group_Model::count_parent($group->id);
			
			for ($j = 0; $j < $parents_count - 1; $j++)
			{
				$ret .= '&nbsp;&nbsp;&nbsp;&nbsp;';
			}

			$count = $model_groups_aro_map->count_rows_by_group_id($group->id);

			if ($group->id == Aro_group_Model::ALL)
			{
				$rows[$i + 1] = '<tr><td style="width:400px">'
					. $ret . __('' . $group->name)
					. '</td><td style="width:30px; text-align: center" >'
					. $count . '</td><td>'
					. __('Show')
					.'</td>';
				
				if ($this->acl_check_edit('Aro_groups_Controller', 'aro_group'))
				{
					$rows[$i + 1] .= '<td>' . __('Edit') . '</td>';
				}
				
				if ($this->acl_check_delete('Aro_groups_Controller', 'aro_group'))
				{
					$rows[$i + 1] .= '<td>' . __('Delete') . '</td>';
				}
				
				$rows[$i + 1] .= '</tr>';
			}
			else
			{
				$rows[$i + 1] = '<tr><td style="width:400px">'
					. $ret . $group->name
					. '</td><td style="width:30px; text-align: center" >'
					. $count . '</td><td>'
					. html::anchor_html('aro_groups/show/'.$group->id, __('Show'))
					.'</td>';
				
				if ($this->acl_check_edit('Aro_groups_Controller', 'aro_group'))
				{
					$rows[$i + 1] .= '<td>' . html::anchor_html(url_lang::base()
					. 'aro_groups/edit/' . $group->id, __('Edit'))
					. '</td>';
				}
				
				if ($this->acl_check_delete('Aro_groups_Controller', 'aro_group'))
				{
					$rows[$i + 1] .= '<td>';
					
					if (!$aro_group_model->count_childrens($group->id) &&
						$aro_group_model->is_deletable($group->id))
					{
						$rows[$i + 1] .= html::anchor_html(url_lang::base()
							. 'aro_groups/delete/' . $group->id, __('Delete'),
							array('class' => 'delete_link'));
					}
					else
						$rows[$i + 1] .= __('Delete');
					
					$rows[$i + 1] .= '</td>';
				}
				
				$rows[$i + 1] .= '</tr>';
			}
			
			$groups->next();
		}
		
		$headline = __('Access control groups of users');

		$links[] = html::anchor_html('aro_groups/show_all', __('Groups of users'));
		$links[] = html::anchor_html('access_rights/show_acl', __('Access control list items'));
		
		$breadcrumbs = breadcrumbs::add()
				->text('Access control groups of users');
		
		if ($this->acl_check_view('Acl_Controller', 'acl'))
		{
			$submenu = array();
			$submenu['acl/show_all'] = __('Access control rules');
			$submenu['aro_groups/show_all'] = __('Access control groups of users');
		}
		else
		{
			$submenu = NULL;
		}

		//vykresleni
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $headline;
		$view->content = new View('access_rights/aro_groups_show_all');
		$this->sections = $submenu;
		$view->content->current = 'aro_groups/show_all';
		$view->content->links = implode(' | ', $links);
		$view->content->rows = $rows;
		$view->content->headline = $headline;
		$view->render(TRUE);
	}
	
	/**
	 * Shows access control group 
	 * 
	 * @author Michal Kliment
	 * @param integer $group_id 
	 */
	public function show ($group_id = NULL)
	{
		// access check
		if (!$this->acl_check_view('Aro_groups_Controller', 'aro_group'))
			Controller::Error(ACCESS);
		
		// bad parameter
		if (!$group_id || !is_numeric($group_id))
			Controller::warning(PARAMETER);
		
		$aro_group = new Aro_group_Model($group_id);
		
		// record doesn't exist
		if (!$aro_group->id)
			Controller::error(RECORD);
		
		/**			AROs			**/
		// Built only for the old interface, which prints this list in one
		// table and has nowhere else to get it. A group can hold a row per
		// user of the whole system, and serializing that into every response
		// is what made this page hang; the new interface asks show_aros()
		// for a page of it instead, and only when that tab is opened.
		$aro_grid = NULL;

		if (!Request::accepts_json())
		{
			$aros = $aro_group->get_aros();

			$aro_grid = new Grid(url_lang::base().'aro', null, array
			(
				'use_paginator'	   			=> false,
				'use_selector'	   			=> false,
				'total_items'				=> count($aros)
			));

			$aro_grid->field('id')
					->label(__('ID'));

			$aro_grid->link_field('user_id')
					->link('users/show', 'user_name')
					->label(__('User'));

			$aro_grid->datasource($aros);
		}
		
		/**			ACLs			**/
		$acls = $aro_group->get_acls();
		
		// grid
		$acl_grid = new Grid(url_lang::base().'acl', null, array
		(
			'use_paginator'	   			=> false,
			'use_selector'	   			=> false,
			'total_items'				=> count($acls)
		));
		
		$acl_grid->field('id')
				->label(__('ID'));
		
		$acl_grid->callback_field('note')
				->label(__('Description'))
				->callback('callback::limited_text');
		
		$actions = $acl_grid->grouped_action_field();
		
		if ($this->acl_check_view('Acl_Controller', 'acl'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('acl/show');
		}
		
		if ($this->acl_check_edit('Acl_Controller', 'acl'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('acl/edit');
		}
		
		if ($this->acl_check_delete('Acl_Controller', 'acl'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('acl/delete')
					->class('delete_link');
		}
		
		$acl_grid->datasource($acls);
		
		$headline = __('Show access control group of users');

		$links = array();

		if ($this->acl_check_edit('Aro_groups_Controller', 'aro_group'))
			$links[] = html::anchor('aro_groups/edit/'.$aro_group->id, __('Edit'));

		if ($this->acl_check_delete('Aro_groups_Controller', 'aro_group'))
			$links[] = html::anchor('aro_groups/delete/'.$aro_group->id, __('Delete'), array('class' => 'delete_link'));
		
		$breadcrumbs = breadcrumbs::add()
				->link('aro_groups/show_all', 'Access control groups of users',
						$this->acl_check_view('Aro_groups_Controller', 'aro_group'))
				->disable_translation()
				->text($aro_group->name.' ('.$aro_group->id.')');
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $headline;
		$view->content = new View('access_rights/aro_groups_show');
		$view->content->aro_group = $aro_group;
		$view->content->links = $links;
		$view->content->headline = __('Detail of access control group of users');
		$view->content->parent = $aro_group->get_parent();
		$view->content->aro_grid = $aro_grid;
		$view->content->acl_grid = $acl_grid;
		$view->render(TRUE);
	}
	
	/**
	 * One page of the users in an access control group.
	 *
	 * show() above builds the same list without a paginator, and keeps doing
	 * so - the old interface prints it in one table. A group can hold a row
	 * per user of the whole system, though, which is more than a page can
	 * carry; this answers with a page of it at a time, and the new interface
	 * asks for it only when that tab is opened.
	 *
	 * @param integer $group_id
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $page_word
	 * @param integer $page
	 */
	public function show_aros(
			$group_id = NULL, $limit_results = 50, $order_by = 'user_name',
			$order_by_direction = 'asc', $page_word = NULL, $page = 1)
	{
		// access check
		if (!$this->acl_check_view('Aro_groups_Controller', 'aro_group'))
			Controller::error(ACCESS);

		// bad parameter
		if (!$group_id || !is_numeric($group_id))
			Controller::warning(PARAMETER);

		$aro_group = new Aro_group_Model($group_id);

		// record doesn't exist
		if (!$aro_group->id)
			Controller::error(RECORD);

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		if (!in_array(strtolower($order_by), array('id', 'user_name', 'login')))
			$order_by = 'user_name';

		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';

		$total_aros = $aro_group->count_aros($group_id);

		if (($sql_offset = ($page - 1) * $limit_results) > $total_aros)
			$sql_offset = 0;

		$aros = $aro_group->get_aros_limited(
				$group_id, $sql_offset, (int) $limit_results,
				$order_by, $order_by_direction
		);

		$grid = new Grid('aro_groups', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min'				=> 50,
			'selector_max_multiplier'	=> 10,
			'base_url'					=> Config::get('lang') . '/aro_groups/show_aros/'
										. $group_id . '/' . $limit_results . '/'
										. $order_by . '/' . $order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> $total_aros,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
		));

		$grid->order_field('id')
				->label(__('ID'));

		$grid->order_link_field('user_id')
				->link('users/show', 'user_name')
				->label(__('User'));

		$grid->order_field('login')
				->label(__('Login'));

		$grid->datasource($aros);

		$view = new View('main');
		$view->title = __('Show access control group of users');
		$view->content = new View('show_all');
		$view->content->headline = $aro_group->name;
		$view->content->table = $grid;
		$view->render(TRUE);
	}

	/**
	 * Adds new access control group
	 * 
	 * @author Michal Kliment
	 */
	public function add()
	{
		// check access
		if (!$this->acl_check_new('Aro_groups_Controller', 'aro_group'))
			Controller::Error(ACCESS);
		
		$aro_group_model = new Aro_group_Model();
		$aro_groups = $aro_group_model->get_traverz_tree();
		
		$arr_aro_groups = array();

		foreach ($aro_groups as $aro_group)
		{
			$ret = '';
			$parents_count = Aro_group_Model::count_parent($aro_group->id);
			for($j = 0; $j < $parents_count - 1; $j++ )
				$ret .= '&nbsp;&nbsp;&nbsp;';

			$arr_aro_groups[$aro_group->id] = $ret.__(''.$aro_group->name);
		}
		
		// form
		$form = new Forge(url::base(TRUE) . url::current(TRUE));
		
		$form->input('name')
				->rules('required')
				->style('width:600px');
		
		$form->dropdown('parent_id')
				->label('Parent')
				->options($arr_aro_groups)
				->rules('required')
				->style('width:600px');
	
		$form->submit('Add');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$aro_group = new Aro_group_Model($form_data['parent_id']);
			
			if ($aro_group->id)
			{
				try
				{
					$aro_group->transaction_start();

					$rgt = $aro_group->rgt;

					$aro_group->increase($rgt);

					$aro_group->clear();
					$aro_group->parent_id = $form_data['parent_id'];
					$aro_group->lft = $rgt;
					$aro_group->rgt = $rgt+1;
					$aro_group->name = $form_data['name'];
					$aro_group->value = url::title($form_data['name'], '_');

					$aro_group->save_throwable();
					$aro_group->transaction_commit();
					
					status::success('Group has been successfully added.');
				}
				catch (Exception $e)
				{
					$aro_group->transaction_rollback();
					Log::add_exception($e);
					status::error('Error - cannot add new group.', $e);
				}
			}
			
			$this->redirect_plain_for_legacy('aro_groups/show_all');
		}
		
		$headline = __('Add new group');
		
		$breadcrumbs = breadcrumbs::add()
				->link('aro_groups/show_all', 'Access control groups of users',
						$this->acl_check_view('Aro_groups_Controller', 'aro_group'))
				->text($headline);
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $headline;
		$view->content = new View('form');
		$view->content->headline = $headline;
		$view->content->form = $form;
		$view->render(TRUE);
	}
	
	/**
	 * Edits ARO group
	 * 
	 * @author Michal Kliment
	 * @param integer $group_id 
	 */
	public function edit ($group_id = NULL)
	{
		// access check
		if (!$this->acl_check_edit('Aro_groups_Controller', 'aro_group'))
			Controller::Error(ACCESS);
		
		// bad parameter
		if (!$group_id || !is_numeric($group_id))
			Controller::warning(PARAMETER);
		
		$aro_group = new Aro_group_Model($group_id);
		
		// record doesn't exist
		if (!$aro_group->id)
			Controller::error(RECORD);
		
		$form = new Forge(url::base(TRUE).url::current(TRUE));
		
		$form->input('name')
				->rules('required')
				->value($aro_group->name)
				->style('width:600px');
		
		$user_model = new User_Model();
		$users = $user_model->select_list_grouped(FALSE);
                
		$sel_aros = array();
		foreach ($aro_group->get_aros() as $aro)
			$sel_aros[] = $aro->id;
		
		$form->dropdown('aro[]')
				->label('User')
				->options(whisper::from_list($users, $sel_aros))
				->selected($sel_aros)
				->multiple('multiple')
				->search_options(
						'json/aro_group_user_options', 2,
						__('Search user by name or login')
				)
				->size(20);
		
		$form->submit('submit')
				->value(__('Update'));
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$aro = (isset($_POST["aro"])) ? $_POST["aro"] : array();
			
			try
			{
				$aro_group->transaction_start();
				
				// update name of group
				$aro_group->name = $form_data['name'];	
				$aro_group->save_throwable();
				
				// cleans group - remove all old AROs
				$aro_group->clean_group();
				
				// inserts new AROs
				$aro_group->insert_aro($aro);
				
				$aro_group->transaction_commit();
				status::success('Access control group of users has been successfully updated.');
			}
			catch (Exception $e)
			{
				$aro_group->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cannot update access control group.', $e);
			}
			$this->redirect_json_aware(url_lang::base().'aro_groups/show/'.$aro_group->id);
		}
		
		$headline = __('Edit access control group of users');
		
		$breadcrumbs = breadcrumbs::add()
				->link('aro_groups/show_all', 'Access control groups of users',
						$this->acl_check_view('Aro_groups_Controller', 'aro_group'))
				->disable_translation()
				->link('aro_groups/show/'.$aro_group->id, $aro_group->name.' ('.$aro_group->id.')',
						$this->acl_check_view('Aro_groups_Controller', 'aro_group'))
				->enable_translation()
				->text('Edit');
		
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $headline;
		$view->content = new View('form');
		$view->content->headline = $headline;
		$view->content->form = $form;
		$view->render(TRUE);
	}

	/**
	 * Edits ARO groups of user
	 *
	 * @author David Raska
	 * @param integer $user_id
	 */
	public function edit_user ($user_id = NULL)
	{
		// bad parameter
		if (!$user_id || !is_numeric($user_id))
			Controller::warning(PARAMETER);

		// record doesn't exist
		if (!$user_id)
			Controller::error(RECORD);

		$user = new User_Model($user_id);
		// access check
		if (!$this->acl_check_edit('Aro_groups_Controller', 'aro_group'))
			Controller::Error(ACCESS);

		$form = new Forge(url::base(TRUE).url::current(TRUE));

		$aro_groups_model = new Aro_group_Model();
		$aro_groups = $aro_groups_model->select_list();

		$users_aro_groups = $user->get_aro_groups_of_user($user_id);

		$sel_groups = array();
		foreach ($users_aro_groups as $aro)
			$sel_groups[] = $aro->id;

		$form->dropdown('groups[]')
			->label('Aro groups')
			->options($aro_groups)
			->selected($sel_groups)
			->multiple('multiple')
			->size(20);

		$form->submit('submit')
			->value(__('Update'));

		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();

			$groups = (isset($_POST["groups"])) ? $_POST["groups"] : array();

			try
			{
				$aro_groups_model->transaction_start();

				// cleans group - remove all old AROs
				$aro_groups_model->clean_aro($user_id);

				// inserts new AROs
				$aro_groups_model->insert_groups($groups, $user_id);

				$aro_groups_model->transaction_commit();
				status::success('Access control groups of user has been successfully updated.');
			}
			catch (Exception $e)
			{
				$aro_groups_model->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cannot update access control groups.', $e);
			}
			$this->redirect_json_aware(url_lang::base().'users/show/'.$user_id);
		}

		$headline = __('Edit access control groups of user');

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
			->link('members/show_all', 'Members',
				$this->acl_check_view('Members_Controller','members'))
			->disable_translation()
			->link('members/show/' . $user->member->id,
				$user->member,
				$this->acl_check_view(
					'Members_Controller','members', $user->member->id
				)
			)->enable_translation()
			->link('users/show_by_member/' . $user->member_id, 'Users',
				$this->acl_check_view(
					'Users_Controller', 'users', $user->member_id
				)
			)
			->link('users/show/' . $user_id, "$user->name $user->surname ($user->login)",
				$this->acl_check_view(
					'Users_Controller', 'users', $user->member_id
				)
			)
			->text($headline);

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $headline;
		$view->content = new View('form');
		$view->content->headline = $headline;
		$view->content->form = $form;
		$view->render(TRUE);
	}
	
	/**
	 * Deletes group
	 * 
	 * @author Michal Kliment
	 * @param integer $group_id 
	 */
	public function delete ($group_id = NULL)
	{
		// access check
		if (!$this->acl_check_delete('Aro_groups_Controller', 'aro_group'))
			Controller::Error(ACCESS);
		
		// bad parameter
		if (!$group_id || !is_numeric($group_id))
			Controller::warning (PARAMETER);
		
		$group = new Aro_group_Model($group_id);
		
		// record doesn't exist
		if (!$group->id)
			Controller::error(RECORD);
		
		// cannot delete group with some childrens
		if (!$group->is_deletable())
		{
			status::warning('Cannot delete group - this group is protected against deletion');
			$this->redirect_plain_for_legacy('aro_groups/show_all');
		}
		
		// cannot delete group with some childrens
		if ($group->count_childrens())
		{
			status::warning('Cannot delete group - it has at least one children group');
			$this->redirect_plain_for_legacy('aro_groups/show_all');
		}
		
		$group->transaction_start();
		
		try
		{
			$lft = $group->lft;
			$group->delete_throwable();
		
			$group->decrease($lft);
			
			$group->transaction_commit();
			status::success('Group has been successfully deleted.');
		}
		catch (Exception $e)
		{
			$group->transaction_rollback();
			Log::add_exception($e);
			status::error('Error - cannot delete group.', $e);
		}
		$this->redirect_plain_for_legacy('aro_groups/show_all');
	}
}
