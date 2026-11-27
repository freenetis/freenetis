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
 * Controller performs actions over files.
 *
 * @author Jan Dubina
 * @package Controller
 */
class Files_Controller extends Controller
{
	/** @var Forge */
	private $form;

	/*
	 * inner constants for file permissions
	 */

	const PERMISSION_NONE = 1;
	const PERMISSION_VIEW = 2;
	const PERMISSION_EDIT = 3;

	// property used as second argument for validator
	private $file_id = false;

	/**
	 * Index redirects to files show all
	 */
	public function index()
	{
		$this->redirect('show_all');
	}

	/**
	 * Checks user's permissions for file
	 *
	 * @param integer	$file_id
	 * @param bool		$edit			is requested operation edit? otherwise view
	 * 
	 * @return bool
	 */
	private static function file_acl_check($file_id, $edit)
	{
		static $file_model = null;

		if (empty($file_model))
		{
			$file_model = new File_Model();
		}

		return $file_model->has_access($file_id, $_SESSION['user_id'], $edit);
	}

	/**
	 * Checks user's permissions for viewing a file
	 *
	 * @param integer	$file_id
	 * 
	 * @return bool
	 */
	public static function file_acl_check_view($file_id)
	{
		return self::file_acl_check($file_id, false);
	}

	/**
	 * Checks user's permissions for editing a file
	 *
	 * @param integer	$file_id
	 * 
	 * @return bool
	 */
	public static function file_acl_check_edit($file_id)
	{
		return self::file_acl_check($file_id, true);
	}

	/**
	 * Shows file details
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $file_id
	 */
	public function show($file_id = NULL)
	{
		if (!$file_id || !is_numeric($file_id))
		{
			Controller::warning(PARAMETER);
		}

		$file = new File_Model($file_id);

		if (!$file || !$file->id)
		{
			Controller::error(RECORD);
		}

		// access rights
		if (!$this->acl_check_view('Files_Controller', 'files') &&
				!self::file_acl_check_view($file->id))
		{
			Controller::Error(ACCESS);
		}

		// links
		$links = array();

		// download link
		$links[] = html::anchor_html('files/download/' . $file->id, __('Download'));

		// links for files in file categories
		if ($file->file_category->type == File_category_Model::FILE)
		{
			// edit link
			if ($this->acl_check_edit('Files_Controller', 'files') ||
					self::file_acl_check_edit($file->id))
			{
				$links[] = html::anchor_html('files/edit/' . $file->id, __('Edit'),
								array(
									'title' => __('Edit'),
									'class' => 'popup_link'
								)
				);
			}

			// edit permissions link
			if ($this->acl_check_edit('Files_Controller', 'files'))
			{
				$links[] = html::anchor_html('files/Show_permissions/' . $file->id,
								__('Show permissions'));
			}

			// delete link
			if ($this->acl_check_delete('Files_Controller', 'files'))
			{
				$links[] = html::anchor_html('files/delete/' . $file->id, __('Delete'),
								array('class' => 'delete_link'));
			}
		}

		$links = implode(' | ', $links);

		// The category and the author are links when the reader may follow them
		// and plain names when not - the view decides the same way.
		if (empty($file->file_category_id))
		{
			$category_value = __('Root category');
		}
		else if ($this->acl_check_view('File_category_Controller', 'file_category'))
		{
			$category_value = html::anchor(
					'file_categories/show/' . $file->file_category_id,
					$file->file_category->get_enum_type()
			);
		}
		else
		{
			$category_value = $file->file_category->get_enum_type();
		}

		$creator_name = $file->creator->name . ' ' . $file->creator->surname;
		$creator_value = $this->acl_check_view(
						'Users_Controller', 'users', $file->creator->member_id
				)
				? html::anchor('users/show/' . $file->creator->id, $creator_name)
				: $creator_name;

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('files/show_all', 'Files')
				->text($file->name);

		$view = new View('main');
		$view->title = __('Show file details');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('files/show');
		$view->content->headline = __('Show file details') . ' ' .
				$file->name;
		$view->content->file = $file;
		$view->content->links = $links;
		$view->content->detail = array
		(
			'sections' => array
			(
				array
				(
					'title' => __('Details'),
					'rows' => array
					(
						array('label' => __('ID'), 'value' => $file->id),
						array('label' => __('Name'), 'value' => $file->name),
						array('label' => __('Comment'), 'value' => $file->comment),
						array(
							'label' => __('File category'),
							'value' => $category_value
						),
						array('label' => __('Mime'), 'value' => $file->mime),
						array(
							'label' => __('Size'),
							'value' => network::size2($file->size)
						),
						// A binary column: hex is what the view prints, and what
						// can travel in JSON at all (BE-FILES-01).
						array(
							'label' => __('SHA-1 Hash'),
							'value' => bin2hex($file->hash)
						),
						array('label' => __('Added'), 'value' => $file->created),
						array('label' => __('Added by'), 'value' => $creator_value),
						array(
							'label'		=> __('Edited'),
							'value'		=> $file->edited,
							'condition'	=> !empty($file->edited)
						)
					)
				)
			)
		);
		$view->render(TRUE);
	}
	
	/**
	 * Gets file to view list
	 * 
	 * @param type $file_id
	 * 
	 */
	public function get($thumbnail_id = NULL)
	{
		if (!$thumbnail_id)
			Controller::warning(PARAMETER);

		$thumbnail = new File_Model($thumbnail_id);

		$file = ORM::factory('file')
			->where('file_id', $thumbnail_id)
			->find(); 

		if (!$file->id && !$thumbnail->id)
		{
			Controller::error(RECORD);
		}

		if(!$file->id)
		{
			$file = $thumbnail;
		}

		// If not exists thumbnail, use original picture
		if(!$thumbnail->id)
		{
			$thumbnail = $file;
		}

		// access rights
		if (!$this->acl_check_view('Files_Controller', 'files') &&
				!self::file_acl_check_view($file->id))
		{
			Controller::Error(ACCESS);
		}

		// get file data
		if(strpos($thumbnail->path, 'media/') !== FALSE && file_exists($thumbnail->path))
		{
			$data = file_get_contents($thumbnail->path);
			$size = filesize($thumbnail->path);
		}
		else if (file_exists(Config::get('files_basepath') . $thumbnail->path))
		{
			$data = file_get_contents(Config::get('files_basepath') . $thumbnail->path);
			$size = filesize(Config::get('files_basepath') . $thumbnail->path);
		}
		else
		{
			status::error('file not exists.');
			url::redirect('files/show_all');
		}

		// set headers
		header('Content-Type: ' . $thumbnail->mime);
		header('Content-Length: ' . $size);
		header('Expires: 0');
		header("Content-Disposition: inline; filename=" . urlencode($thumbnail->name));
		header('Connection: close');
		ob_clean();
		flush();

		// send file data
		echo $data;
	}

	/**
	 * Download a file
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $file_id
	 */
	public function download($file_id = NULL)
	{
		if (!$file_id || !is_numeric($file_id))
		{
			Controller::warning(PARAMETER);
		}

		$file = new File_Model($file_id);


		if (!$file->id)
		{
			Controller::error(RECORD);
		}

		// access rights
		if (!$this->acl_check_view('Files_Controller', 'files') &&
				!self::file_acl_check_view($file->id))
		{
			Controller::Error(ACCESS);
		}

		//get file data
		if (file_exists(Config::get('files_basepath') . $file->path))
		{
			$data = file_get_contents(Config::get('files_basepath') . $file->path);
		}
		else
		{
			status::error('file not exists.');
			url::redirect('files/show_all');
		}

		//set headers
		header('Content-Disposition: attachment; filename="' . $file->name . '"');
		header('Content-Type: ' . $file->mime);
		header('Content-Length: ' . $file->size);
		header('Connection: close');

		//send file data
		echo $data;
	}

	/**
	 * Adds new file
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $file_category_id
	 */
	public function add($file_category_id = null)
	{
		// access rights
		if (!$this->acl_check_new('Files_Controller', 'files'))
		{
			Controller::Error(ACCESS);
		}

		// get options for parent category dropdown
		if ($file_category_id && is_numeric($file_category_id))
		{
			$parent_file_cat = new File_category_Model($file_category_id);

			if ($parent_file_cat && $parent_file_cat->id)
			{
				$file_categories = array($parent_file_cat->id => $parent_file_cat->name);
			}
		}

		if (empty($file_categories))
		{
			$file_categories = array(null => '/') +
					File_categories_Controller::get_categories_structure();
		}

		// create form
		$this->form = new Forge();

		$group_basic = $this->form->group('Basic information');

		$group_basic->dropdown('file_category_id')
				->label('Parent file category')
				->options($file_categories)
				->style('width: 200px')
				->callback(array($this, 'valid_file_category'));

		$group_basic->input('name')
				->label('name')
				->rules('length[3,255]')
				->callback(array($this, 'valid_filename'));

		$group_basic->upload('file')
				->rules('required');

		$this->form->submit('Add');

		// if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();

			try
			{
				// create new file
				$file = new File_Model();
				$file->transaction_start();

				if (empty($form_data['name']))
				{
					$file->name = $_FILES['file']['name'];
				}
				else
				{
					$file->name = $form_data['name'];
				}

				$file->mime = $_FILES['file']['type'];
				$file->size = $_FILES['file']['size'];
				$file->hash = sha1_file($form_data['file'], true);
				$file->data = file_get_contents($form_data['file']);
				$file->created = date("Y-m-d H:i:s");
				$file->creator_id = $_SESSION['user_id'];
				$file->file_category_id = $form_data['file_category_id'];
				$file->save_throwable();

				// delete temporary file
				unlink($group_basic->file->value);

				// inherit permissions of parent category or 
				// create permissions for admin group + the groups user is in
				if (!empty($file->file_category_id))
				{
					// get parent file category and its permissions
					if (empty($parent_file_cat))
					{
						$parent_file_cat = new File_category_Model($file->file_category_id);
					}

					$permissions = $parent_file_cat->get_permissions();

					// add permissions to the file
					foreach ($permissions as $permission)
					{
						$aro_group = new Aro_group_Model($permission->aro_group_id);
						$file->add($aro_group);
						$file->save_throwable();

						if ($permission->edit)
						{
							$file->edit_group_permissions($aro_group->id, true);
						}
					}
				}
				else
				{
					// add permission for admin group
					$aro_group_admin = new Aro_group_Model(Aro_group_Model::ADMINS);
					$file->add($aro_group_admin);

					// add permissions for user's groups only for viewing
					$user_model = new User_Model();
					$users_aro_groups = $user_model->get_aro_groups_of_user($file->creator_id);

					foreach ($users_aro_groups as $aro_group)
					{
						$aro_group_model = new Aro_group_Model($aro_group->id);
						$file->add($aro_group_model);
					}

					// save
					$file->save_throwable();

					// change permissions for admin group to edit
					$file->edit_group_permissions($aro_group_admin->id, true);
				}

				$file->transaction_commit();

				status::success('File has been successfully added.');
				$this->redirect('show', $file->id);
			}
			catch (Exception $e)
			{
				$file->transaction_rollback();
				status::error('Error - cannot add file.');
				$this->redirect('show_all');
			}
		}
		else
		{
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('files/show_all', 'Files')
					->text('Add new file');

			$view = new View('main');
			$view->title = __('Add new file');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Add new file');
			$view->content->link_back = '';
			$view->content->form = $this->form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Edits a file
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $file_id
	 */
	public function edit($file_id = null)
	{
		if (!$file_id || !is_numeric($file_id))
		{
			Controller::warning(PARAMETER);
		}

		$file = new File_Model($file_id);

		if (!$file || !$file->id)
		{
			Controller::error(RECORD);
		}

		// only files in file categories can be edited
		if (!empty($file->file_category_id) &&
				$file->file_category->type != File_category_Model::FILE)
		{
			Controller::error(RECORD);
		}

		// access rights
		if (!$this->acl_check_edit('Files_Controller', 'files') &&
				!self::file_acl_check_edit($file->id))
		{
			Controller::Error(ACCESS);
		}

		// set class property
		$this->file_id = $file->id;

		// get options for file category dropdown
		$file_categories = array(null => '/') +
				File_categories_Controller::get_categories_structure();

		// create form
		$form = new Forge('files/edit/' . $file->id . '?noredirect=0');

		$form->set_attr('class', 'form nopopup');

		$group_basic = $form->group('Basic information');

		$group_basic->dropdown('file_category_id')
				->label('Parent file category')
				->options($file_categories)
				->style('width: 200px')
				->selected($file->file_category_id)
				->callback(array($this, 'valid_file_category'));

		$group_basic->input('name')
				->label('name')
				->rules('required|length[3,255]')
				->value($file->name);

		$form->submit('Edit');

		//if form is validated
		if ($form->validate())
		{
			$form_data = $form->as_array();

			// unset the property used for validation
			$this->file_id = false;

			try
			{
				// edit file
				$file->transaction_start();

				$file->name = $form_data['name'];
				$file->file_category_id = $form_data['file_category_id'];
				$file->save_throwable();

				$file->transaction_commit();

				status::success('File has been successfully updated.');
			}
			catch (Exception $e)
			{
				$file->transaction_rollback();
				status::error('Error - cannot update file.');
			}

			$this->redirect('show_all');
		}
		else
		{
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('files/show_all', 'Files')
					->link('files/show/' . $file->id, $file->name,
							$this->acl_check_view('Files_Controller', 'files') ||
							self::file_acl_check_view($file->id))
					->text('Edit file');

			$view = new View('main');
			$view->title = __('Edit file');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Edit file') . ' ' . $file->name;
			$view->content->link_back = '';
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Shows all files
	 * 
	 * @author Filip Miskarik, Jan Dubina
	 */
	public function show_all($limit_results = 40, $order_by = 'id', $order_by_direction = 'ASC', $page_word = 'page', $page = 1,
			$regs = 0)
	{
		$file_model = new File_Model();
		$file_category_model = new File_category_Model();

		$user_id = $this->session->get('user_id');

		// File categories
		$file_categories = array_map('__', $file_category_model->get_all_enum_types());
		$filter_form = new Filter_form('f');

		$filter_form->add('name')
				->callback('json/files_name');

		$filter_form->add('file_category_id')
				->type('select')
				->values($file_categories)
				->label('Category name');

		$filter_form->add('mime')
				->type('select')
				->values(array_unique($file_model->select_list('id', 'mime'))
		);

		// Get files count
		$total_files = $file_model->count_all_files($user_id, $filter_form->as_sql());

		if (is_numeric($this->input->post('record_per_page')))
		{
			$limit_results = (int) $this->input->post('record_per_page');
		}

		if (($sql_offset = ($page - 1) * $limit_results) > $total_files)
		{
			$sql_offset = 0;
		}

		$allowed_order_type = array
		(
			'id', 'size', 'name', 'mime', 'type', 'file_target'
		);

		// order by check
		if (!in_array(strtolower($order_by), $allowed_order_type))
		{
			$order_by = 'id';
		}

		// Get all files, but hide thumbnails
		$files = $file_model->get_all_files($sql_offset, $limit_results, $order_by, $order_by_direction, $user_id, $filter_form->as_sql());

		$path = Config::get('lang') . '/files/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction . '/' . $page_word . '/'
				. $page . '/' . $regs;

		// create files grid
		$grid = new Grid('files', '', array
		(
			'current' => $limit_results,
			'selector_increace' => 40,
			'selector_min' => 40,
			'selector_max_multiplier' => 25,
			'base_url' => $path,
			'uri_segment' => 'page',
			'total_items' => isset($total_files) ? $total_files : 0,
			'items_per_page' => $limit_results,
			'style' => 'classic',
			'order_by' => $order_by,
			'order_by_direction' => $order_by_direction,
			'limit_results' => $limit_results,
			'filter' => $filter_form
		));

		$grid->order_field('id');

		$grid->order_field('name');

		$grid->order_field('mime');

		$grid->order_callback_field('file_category_id')
				->label('File category')
				->callback('callback::file_category');

		$grid->order_field('file_target')
				->label('Assignment');

		$grid->order_callback_field('size')
				->callback('callback::filesize_field');

		$grid->order_field('hash')
				->label('Hash');

		// actions
		$actions = $grid->grouped_action_field();

		// show
		$actions->add_action('id')
				->icon_action('show')
				->class('popup_link')
				->url('files/show');

		// download
		$actions->add_action('id')
				->icon_action('download')
				->url('files/download');

		if ($this->acl_check_delete('Files_Controller', 'files'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('files/delete')
					->class('delete_link');
		}

		$grid->datasource($files);

		// links
		$links = array();

		// add new file category link
		if ($this->acl_check_new('File_categories_Controller', 'file_categories'))
		{
			$links[] = html::anchor_html('file_categories/add',
							__('Add new file category'),
							array(
								'title' => __('Add new file category'),
								'class' => 'popup_link')
			);
		}

		// add new file link
		if ($this->acl_check_new('Files_Controller', 'files'))
		{
			$links[] = html::anchor_html('files/add', __('Add new file'));
		}

		// show details link
		if ($this->acl_check_view('File_categories_Controller', 'details'))
		{
			$links[] = html::anchor_html('file_categories/show_details',
							__('Details'),
							array(
								'title' => __('Details'),
								'class' => 'popup_link')
			);
		}

		$links = implode(' | ', $links);

		//view
		$view = new View('main');
		$view->title = __('Files');
		$view->breadcrumbs = __('Files');
		$view->content = new View('files/show_all');
		$view->content->headline = __('Files');
		$view->content->links = $links;
		$view->content->table = $grid;
		$view->content->headline2 = __('File categories');
		$view->render(TRUE);
	}

	/**
	 * Deletes file
	 * 
	 * @author Jan Dubina
	 * @param integer $file_id
	 */
	public function delete($file_id = NULL)
	{
		// access rights
		if (!$this->acl_check_delete('Files_Controller', 'files'))
		{
			Controller::Error(ACCESS);
		}

		if (!$file_id || !is_numeric($file_id))
		{
			Controller::warning(PARAMETER);
		}

		$file = new File_Model($file_id);

		if (!$file || !$file->id)
		{
			Controller::error(RECORD);
		}

		if (count($file->email_queues))
		{
			status::error('Error - cannot delete file - file is used as e-mail attachment.');
			$this->redirect('show', $file->id);
		}

		try
		{
			// delete file category
			$file->transaction_start();
			$file->delete_throwable();
			@unlink($file->path);
			$file->transaction_commit();

			status::success('File has been successfully deleted.');
			$this->redirect('show_all');
		}
		catch (Exception $e)
		{
			$file->transaction_rollback();
			status::error('Error - cannot delete file.');
			$this->redirect('show', $file->id);
		}
	}

	/**
	 * Function for show groups which have permissions for file
	 * 
	 * @param integer $file_id
	 * 
	 * @author Filip Miskarik
	 */
	public function show_permissions($file_id = NULL, $order_by = 'id', $order_by_direction = 'asc')
	{
		// invalid parameter
		if (!$file_id)
			Controller::warning(PARAMETER);

		$file = new File_Model($file_id);
		
		// record doesn't exist
		if (!$file->id)
			Controller::error(RECORD);

		$path = Config::get('lang') . '/files/show_permission/' . $file_id . '/' . $order_by . '/' . $order_by_direction . '/';

		$permissions = $file->get_permissions($file_id, $order_by, $order_by_direction);

		$translated_permissions = array();

		foreach($permissions as $p)
		{
			$p->name = __($p->name);
			$translated_permissions[] = $p;
		}

		if (!Files_Controller::file_acl_check_edit($file_id))
		{
			Controller::error(ACCESS);
		}

		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}


		$grid = new Grid('permissions', '', array
			(
			'base_url' => $path,
			'order_by' => $order_by,
			'order_by_direction' => $order_by_direction,
			'use_paginator' => false,
			'use_selector' => false,
			'url_array_ofset' => 1,
			'variables' => $file_id . '/',
		));

		$grid->order_field('aro_group_id');

		$grid->order_field('name');

		$grid->order_callback_field('edit')
				->label('Edit rights')
				->callback('callback::permission_edit');

		$actions = $grid->grouped_action_field();

		//edit
		$actions->add_action('id')
				->icon_action('edit')
				->class('popup_link')
				->url('files/edit_property_of_permission');

		// delete
		$actions->add_action('id')
				->icon_action('delete')
				->class('delete_link')
				->url('files/delete_permission');

		$grid->datasource($translated_permissions);

		$breadcrumbs = breadcrumbs::add()
				->link('files/show_all', 'Files')
				->link('files/show/' . $file->id, $file->name)
				->text('Show permissions');

		// render view
		$view = new View('main');
		$view->title = __('Edit file permissions');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('files/show_permissions');
		$view->content->headline = __('Edit file permissions') . ' ' . $file->name;
		$view->content->table = $grid;
		$view->content->permissions_grid = $grid;
		$view->content->file = $file;
		$view->content->links = array(html::anchor(
				'files/add_permission/' . $file->id, __('Add new permission'),
				array('title' => __('Add new permission'), 'class' => 'popup_link')
		));
		$view->render(TRUE);
	}

	/**
	 * Function editing edit property of permission
	 * @param integer $permission_id
	 * 
	 * @author Filip Miskarik
	 */
	public function edit_property_of_permission($permission_id = NULL)
	{
		// invalid parameter
		if (!$permission_id)
			Controller::warning(PARAMETER);
		
		$permission_model = new Files_Permission_Model($permission_id);

		// permission not found
		if(!$permission_model->id)
			Controller::error(RECORD);

		$form = new Forge('files/edit_property_of_permission/' . $permission_id . 'noredirect=0');

		$form->set_attr('class', 'form nopopup');

		$group_access = $form->group('Access rights');

		$group_access->dropdown('edit')
				->selected($permission_model->edit)
				->options(array
				(
					'0' => __('deny'),
					'1' => __('enable')
				))
				->label('Edit rights');

		$form->submit('save');

		if ($form->validate())
		{
			$form_data = $form->as_array();
			try
			{
				$permission_model->transaction_start();

				$permission_model->edit = $form_data['edit'];

				$permission_model->save_throwable();

				$permission_model->transaction_commit();

				status::success('Permission has been successfully edited');
			}
			catch (Exception $ex)
			{
				status::error('Error occured during editing permission.');
			}

			$this->redirect_json_aware('files/show_permissions/' . $permission_model->file_id);
		}

		$view = new View('main');
		$view->title = __('Edit file access rights');
		$view->content = new View('form');
		$view->content->permission_id = $permission_id;
		$view->content->headline = __('Edit file access rights');
		$view->content->form = $form->html();
		$view->render(TRUE);
	}

	/**
	 * Function deleting permission
	 * 
	 * @param integer $permission_id
	 * 
	 * @author Filip Miskarik
	 */
	public function delete_permission($permission_id = NULL)
	{
		// invalid parameter
		if(!$permission_id)
			Controller::warning(PARAMETER);
		
		$permission_model = new Files_Permission_Model($permission_id);
		
		// permission doesn't exist
		if (!$permission_model->id)
			Controller::error(RECORD);

		$file_id = $permission_model->file_id;
		try
		{
			$permission_model->delete_throwable();

			status::success('Permission has been successfully deleted');
		}
		catch (Exception $ex)
		{
			status::error('Cannot delete permission.');
		}

		$this->redirect_plain_for_legacy('files/show_permissions/' . $file_id);
	}

	/**
	 * Function for add new permission for file
	 * @param integer $file_id
	 * 
	 * @author Filip Miskarik
	 */
	public function add_permission($file_id = NULL)
	{
		// invalid parameter
		if(!$file_id)
			Controller::warning(PARAMETER);
		
		$file_model = new File_Model($file_id);

		if(!$file_model->id)
			Controller::error(RECORD);

		$aro_groups = array_map("__", Aro_group_Model::get_groups());
		$permission_model = new Files_Permission_Model();

		// Form
		$form = new Forge('files/add_permission/' . $file_model->id . 'noredirect=0');

		$form->set_attr('class', 'form nopopup');

		$group_access = $form->group('Access rights');

		$group_access->dropdown('name')
				->label("Group")
				->options($aro_groups);

		$group_access->dropdown('edit-property')
				->selected($permission_model->edit)
				->options(array
				(
					'0' => __('deny'),
					'1' => __('Enable')
				))
				->label('Edit rights');

		$form->submit('Insert');

		if ($form->validate())
		{
			$form_data = $form->as_array();

			try
			{
				$file_model->transaction_start();

				$permission_model = new Files_Permission_Model();

				if ($permission_model->is_permission_given($form_data['name'], $file_model->id))
				{
					status::error('Permission for this group is already given.');
					$this->redirect_json_aware('files/show_permissions/' . $file_id);
				}

				$permission_model->aro_group_id = $form_data['name'];

				$permission_model->file_id = $file_model->id;

				$permission_model->edit = $form_data['edit-property'];

				$permission_model->save_throwable();

				$file_model->transaction_commit();

				status::success('Permission has been successfully added');
			}
			catch (Exception $ex)
			{
				$file_model->transaction_rollback();
				status::error('Error occured during adding file permission.');
			}

			$this->redirect_json_aware('files/show_permissions/' . $file_id);
		}

		$breadcrumbs = breadcrumbs::add()
				->link('files/show_all', 'Files')
				->link('files/show/' . $file_model->id, $file_model->name)
				->link('files/show_permissions/' . $file_model->id, 'Show permissions')
				->text('Add');

		$view = new View('main');
		$view->title = __('Add access rights');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->headline = __('Add access rights');
		$view->content->form = $form->html();
		$view->render(TRUE);
	}

	/**
	 * Returns array of file permissions to save in format
	 * array(*aro_group_id* => *permission const*)
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $aro_group_id
	 * @param array $aro_groups format - array(*parent_id* => array(*child_id* => *permission*))
	 * @param integer $highest_permission - the highest permission found on current branch so far 
	 * @return array
	 */
	public static function get_permissions_to_save($aro_group_id, $aro_groups, $highest_permission = 1)
	{
		$return_arr = array();

		// if aro group has any children
		if (isset($aro_groups[$aro_group_id]))
		{
			foreach ($aro_groups[$aro_group_id] as $id => $value)
			{
				// check if the permission is higher then the rest of this branch
				if ($highest_permission < $value)
				{
					$return_arr[$id] = $value;
				}

				$return_arr = $return_arr + self::get_permissions_to_save($id, $aro_groups, $value);
			}
		}

		return $return_arr;
	}

	/**
	 * Check if the filename is valid
	 * 
	 * @author Jan Dubina
	 */
	public function valid_filename($input)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		if ($input->value === '')
		{
			return;
		}

		// check if the name does not contain forbidden symbols
		if (!preg_match("/^[^\\/?*:<>\"|\\\\]+$/", $input->value))
		{
			$input->add_error('required', __('Filename contains forbidden characters.'));
		}
	}

	/**
	 * Check if the file category is valid - filename is unique for this category
	 * 
	 * @author Jan Dubina
	 */
	public function valid_file_category($input)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		// check if the name is unique
		$file_category_model = new File_category_Model();
		$files = $file_category_model->get_files_in_category($input->value);

		$filename = $this->input->post('name') === '' ?
				$this->input->post('file') : $this->input->post('name');

		foreach ($files as $file)
		{
			if ($file->name === $filename && (!$this->file_id ||
					($this->file_id && $this->file_id != $file->id)))
			{
				$input->add_error('required', __('File with same name already exists in this category.'));
			}
		}
	}

	/**
	 * Returns access permissions for file as JSON in format
	 * array(*aro_group_id* => *permission constant view|edit*)
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $file_id
	 * @return string
	 */
	public function get_file_permissions_json($file_id = NULL)
	{
		// access rights
		if (!$this->acl_check_edit('Files_Controller', 'files'))
		{
			Controller::Error(ACCESS);
		}

		if (!$file_id || !is_numeric($file_id))
		{
			Controller::warning(PARAMETER);
		}

		$file = new File_Model($file_id);

		if (!$file || !$file->id)
		{
			Controller::error(RECORD);
		}

		$permissions = $file->get_permissions();
		$return_arr = array();

		foreach ($permissions as $permission)
		{
			$return_arr[$permission->aro_group_id] = ($permission->edit) ?
					self::PERMISSION_EDIT :
					self::PERMISSION_VIEW;
		}

		echo json_encode($return_arr);
	}

}

?>
