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
 * Controller performs actions over files.
 *
 * @author Jan Dubina
 * @package Controller
 */
class Files_Controller extends Controller
{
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
			$file_model = new File_Model();
		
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
	 * Exports empty contracts/amendments
	 * 
	 * @param int $contract_type_id
	 * 
	 * @author Jakub Juracka
	 */
	public function export_contract($template_type_id)
	{
		// access rights
		if (!$this->acl_check_view('Files_Controller', 'files'))
			Controller::Error(ACCESS);

		if(!array_key_exists($template_type_id, Contract_Model::$templates) && 
			!array_key_exists($template_type_id, Contract_Model::$contract_shard_export))
		{
			Controller::error(RECORD);
		}

		if(array_key_exists($template_type_id, Contract_Model::$templates))
			$template = Contract_Model::$templates[$template_type_id];
		else
			$template = $template_type_id;

		$this->redirect("export/contract_html/$template/0/0");
	}

	/**
	 * Shows all contracts/amendments files and should allow their export (without data)
	 * 
	 * @author Jakub Juracka
	 */
	public function contracts()
	{
			// access rights
		if (!$this->acl_check_view('Files_Controller', 'files'))
			Controller::Error(ACCESS);

		$templates = Contract_Model::$enum_template_types;

		// Add shards, which can be exported independently
		$templates += Contract_Model::$contract_shard_export;

		$files = [];

		foreach($templates as $id => $t)
		{
			if(!array_key_exists($id, Contract_Model::$templates) && 
				!array_key_exists($id, Contract_Model::$contract_shard_export))
			{
				continue;
			}

			$files[] = (object)array
			(
				'type' => $id,
				'name' => __($t)
			);
		}

		// get count
		$total_files = count($templates);

		// create grid
		$grid = new Grid('files', '', array
		(
				'use_paginator'				=> false,
				'use_selector'				=> false,
				'total_items'				=> $total_files
		));
		
		$grid->field('type');
		
		$grid->field('name');
		
		// actions
		$actions = $grid->grouped_action_field();
		
		// show
		$actions->add_action('type')
			->icon_action('import')
			->label('Export empty template')
			->url('files/export_contract');
		
		$grid->datasource($files);
		
		//view
		$view = new View('main');
		$view->title = __('Files');
		$view->breadcrumbs = breadcrumbs::add()->text('Files')->text('Contracts and amendments'); 
		$view->content = new View('files/contracts');
		$view->content->headline = __('Contracts adn amendments');
		$view->content->links = '';
		$view->content->files_grid = $grid;
		$view->render(TRUE);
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
			Controller::error (PARAMETER);
		
		$file = new File_Model($file_id);
		
		if (!$file || !$file->id)
			Controller::error (RECORD);
		
		// access rights
		if (!$this->acl_check_view('Files_Controller', 'files') &&
				!self::file_acl_check_view($file->id))
			Controller::Error(ACCESS);
		
		// links
		$links = array();
		
		// download link
		$links[] = html::anchor('files/download/' . $file->id, __('Download'));
		
		// links for files in file categories
		if ($file->file_category->type == File_category_Model::FILE)
		{
			// edit link
			if ($this->acl_check_edit('Files_Controller', 'files') ||
					self::file_acl_check_edit($file->id))
			{
				$links[] = html::anchor('files/edit/' . $file->id, __('Edit'),
											array(
												'title' => __('Edit'),
												'class' => 'popup_link'
											)
						);
			}

			// edit permissions link
			if ($this->acl_check_edit('Files_Controller', 'files'))
			{
				$links[] = html::anchor('files/edit_permissions/' . $file->id,
											__('Edit permissions'));
			}

			// delete link
			if ($this->acl_check_delete('Files_Controller', 'files'))
			{
				$links[] = html::anchor('files/delete/' . $file->id, __('Delete'), 
										array('class' => 'delete_link'));
			}
		}
		
		$links = implode(' | ', $links);
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('files/show_all', 'Files')
				->text($file->name);

		$view = new View('main');
		$view->title = __('Show file details');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('files/show');
		$view->content->headline = __('Show file details for') . ' ' . 
									$file->name;
		$view->content->file = $file;
		$view->content->links = $links;
		$view->render(TRUE);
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
			Controller::error (PARAMETER);
		
		$file = new File_Model($file_id);
		
		if (!$file || !$file->id)
			Controller::error (RECORD);
		
		// access rights
		if (!$this->acl_check_view('Files_Controller', 'files') &&
				!self::file_acl_check_view($file->id))
			Controller::Error(ACCESS);
		
		//get file data
                if(file_exists($file->path))
                {
                        $data = file_get_contents($file->path);
                }
                else{
                    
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
			Controller::Error(ACCESS);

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

		$this->form->group('Basic information');
		
		$this->form->dropdown('file_category_id')
				->label('Parent file category')
				->options($file_categories)
				->style('width: 200px')
				->callback(array($this, 'valid_file_category'));
		
		$this->form->input('name')
				->label('name')
				->rules('length[3,255]')
				->callback(array($this, 'valid_filename'));
		
		$this->form->upload('file')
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
					$file->name = $_FILES['file']['name'];
				else 				
					$file->name = $form_data['name'];
				
				$file->mime = $_FILES['file']['type'];
				$file->size = $_FILES['file']['size'];
				$file->hash = sha1_file($form_data['file'], true);
				$file->data = file_get_contents($form_data['file']);
				$file->created = date("Y-m-d H:i:s");
				$file->creator_id = $_SESSION['user_id'];
				$file->file_category_id = $form_data['file_category_id'];
				$file->save_throwable();
				
				// delete temporary file
				unlink($this->form->file->value);
				
				// inherit permissions of parent category or 
				// create permissions for admin group + the groups user is in
				if (!empty($file->file_category_id))
				{
					// get parent file category and its permissions
					if (empty($parent_file_cat))
						$parent_file_cat = new File_category_Model($file->file_category_id);
					
					$permissions = $parent_file_cat->get_permissions();
					
					// add permissions to the file
					foreach ($permissions as $permission)
					{
						$aro_group = new Aro_group_Model($permission->aro_group_id);
						$file->add($aro_group);
						$file->save_throwable();
						
						if ($permission->edit)
							$file->edit_group_permissions ($aro_group->id, true);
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
			Controller::error(PARAMETER);
		
		$file = new File_Model($file_id);
		
		if (!$file || !$file->id)
			Controller::error (RECORD);
		
		// only files in file categories can be edited
		if (!empty($file->file_category_id) && 
				$file->file_category->type != File_category_Model::FILE)
			Controller::error (RECORD);
		
		// access rights
		if (!$this->acl_check_edit('Files_Controller', 'files') &&
				!self::file_acl_check_edit($file->id))
			Controller::Error(ACCESS);
		
		// set class property
		$this->file_id = $file->id;
		
		// get options for file category dropdown
		$file_categories = array(null => '/') + 
							File_categories_Controller::get_categories_structure();
		
		// create form
		$form = new Forge('files/edit/' . $file->id . '?noredirect=0');
		
		$form->set_attr('class', 'form nopopup');

		$form->group('Basic information');
		
		$form->dropdown('file_category_id')
				->label('Parent file category')
				->options($file_categories)
				->style('width: 200px')
				->selected($file->file_category_id)
				->callback(array($this, 'valid_file_category'));
		
		$form->input('name')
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
	 * Shows all files and file categories
	 * 
	 * @author Jan Dubina
	 */
	public function show_all()
	{
		// get all files
		$file_model = new File_Model();
		$files = $file_model->get_all_files()->as_array();
		
		// check access rights
		if (!$this->acl_check_view('Files_Controller', 'files'))
		{
			foreach ($files as $index => $file)
			{
				if (!self::file_acl_check_view($file->id))
					unset($files[$index]);
			}
		}
		
		if (!$this->acl_check_edit('Files_Controller', 'files'))
		{
			foreach ($files as $index => $file)
			{
				if (!self::file_acl_check_edit($file->id))
					$file->edit = 0;
			}
		}

		// get count
		$total_files = count($files);
		
		// create grid
		$grid = new Grid('files', '', array
		(
				'use_paginator'				=> false,
				'use_selector'				=> false,
				'total_items'				=> $total_files
		));
		
		$grid->order_field('id');
		
		$grid->order_field('name');
		
		$grid->order_field('mime');
		
		$grid->order_callback_field('size')
				->callback('callback::filesize_field');
		
		$grid->order_callback_field('hash')
				->label('sha-1 hash')
				->callback('callback::hash_field');
		
		$grid->order_field('category_name')
				->label('File category');
		
		// actions
		$actions = $grid->grouped_action_field();
		
		// show
		$actions->add_action('id')
					->icon_action('show')
					->url('files/show');
		
		// download
		$actions->add_action('id')
					->icon_action('import')
					->url('files/download');

		// edit
		$actions->add_conditional_action()
					->icon_action('edit')
					->condition('is_editable')
					->url('files/edit');

		// edit permissions
		if ($this->acl_check_edit('Files_Controller', 'files'))
		{
			$actions->add_action('id')
					->icon_action('axodoc')
					->url('files/edit_permissions');
		}

		// delete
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
			$links[] = html::anchor ('file_categories/add', 
										__('Add new file category'), 
										array(
											'title' => __('Add new file category'), 
											'class' => 'popup_link')
					);
		}
		
		// add new file link
		if ($this->acl_check_new('Files_Controller', 'files'))
			$links[] = html::anchor ('files/add', __('Add new file'));
		
		// show details link
		if ($this->acl_check_view('File_categories_Controller', 'details'))
		{
			$links[] = html::anchor ('file_categories/show_details', 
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
		$view->content->headline2 = __('All files');
		$view->content->links = $links;
		$view->content->files_grid = $grid;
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
			Controller::Error(ACCESS);
		
		if (!$file_id || !is_numeric($file_id))
			Controller::error (PARAMETER);
		
		$file = new File_Model($file_id);

		if (!$file || !$file->id)
			Controller::error (RECORD);
		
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
	 * Edits permissions for file
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $file_id
	 */
	public function edit_permissions($file_id = NULL)
	{
		// access rights
		if (!$this->acl_check_edit('Files_Controller', 'files'))
			Controller::Error(ACCESS);
		
		// check parameter
		if (!$file_id || !is_numeric($file_id))
			Controller::error (PARAMETER);
		
		$file = new File_Model($file_id);
		
		if (!$file || !$file->id)
			Controller::error (RECORD);

		// only files in file categories or root can have its permissions edited
		if (!empty($file->file_category_id) && 
				$file->file_category->type != File_category_Model::FILE)
			Controller::error (RECORD);
		
		// form submited
		if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_button']))
		{
			// process inputs into array
			unset($_POST['submit_button']);
			
			$permissions = array();
			
			foreach ($_POST as $key => $value)
			{
				// strlen('file_access_radio') = 17
				$aro_group_id = intval(substr($key, 17));
				$permissions[$aro_group_id] = $value;
			}

			// match inputs with aro groups
			$aro_group_model = new Aro_group_Model();
			
			$aro_groups = array();
			
			// create array parent_id => array(child_id => permission)
			foreach ($aro_group_model->get_traverz_tree() as $aro_group)
			{
				$permission = isset($permissions[$aro_group->id]) ? 
								$permissions[$aro_group->id] : self::PERMISSION_NONE;
				
				if (!isset($aro_groups[$aro_group->parent_id]))
					$aro_groups[$aro_group->parent_id] = array($aro_group->id => $permission);
				else
					$aro_groups[$aro_group->parent_id][$aro_group->id] = $permission;
			}
			
			// get new permissions to save
			$new_permissions = $this->get_permissions_to_save(0, $aro_groups);
			
			// get current file permissions
			$old_permissions = array();
			
			foreach ($file->get_permissions() as $p)
			{
				$old_permissions[$p->aro_group_id] = ($p->edit) ? self::PERMISSION_EDIT : 
																	self::PERMISSION_VIEW;
			}
			
			// saving
			try 
			{
				$file->transaction_start();
				
				// create new permissions
				$perm_create = array_diff_key($new_permissions, $old_permissions);
				
				foreach ($perm_create as $aro_group_id => $permission)
				{
					 $aro_group = new Aro_group_Model($aro_group_id);
					 $file->add($aro_group);
				}
				
				$file->save_throwable();
				
				foreach ($perm_create as $aro_group_id => $permission)
				{
					if ($permission == self::PERMISSION_EDIT)
						$file->edit_group_permissions ($aro_group_id, TRUE);
				}
				
				// delete old permissions
				foreach (array_diff_key($old_permissions, $new_permissions) as $aro_group_id => $permission)
				{
					 $aro_group = new Aro_group_Model($aro_group_id);
					 $file->remove($aro_group);
				}
				
				$file->save_throwable();

				// edit modified permissions
				foreach (array_intersect_key($new_permissions, $old_permissions) as $aro_group_id => $permission)
				{
					 if ($old_permissions[$aro_group_id] != $permission)
					 {
						 $file->edit_group_permissions ($aro_group_id, 
														($permission == self::PERMISSION_EDIT) ?
															true : false
							 );
					 }
				}

				$file->transaction_commit();
				status::success('File permissions have been successfully updated.');
			}
			catch (Exception $e) 
			{
				$file->transaction_rollback();
				status::error('Error - cannot update file permissions.');
			}
			
			$this->redirect('show_all');
		}
		else
		{
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('files/show_all', 'Files')
					->link('files/show/' . $file->id, $file->name,
							$this->acl_check_view('Files_Controller', 'files'))
					->text('Edit permissions');

			// render view
			$view = new View('main');
			$view->title = __('Edit file permissions');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('files/edit_permissions');
			$view->content->headline = __('Edit file permissions') . 
										' ' . $file->name;
			$view->content->file = $file;
			$view->content->link_back = '';
			$view->render(TRUE);
		}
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
					$return_arr[$id] = $value;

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
			return;
		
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
			if ($file->name === $filename && (!$this->file_id || 
					($this->file_id && $this->file_id != $file->id)))
				$input->add_error('required', __('File with same name already exists in this category.'));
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
	public function get_file_permissions_json($file_id)
	{
		// access rights
		if (!$this->acl_check_edit('Files_Controller', 'files'))
			Controller::Error(ACCESS);
		
		if (!$file_id || !is_numeric($file_id))
			Controller::error (PARAMETER);
		
		$file = new File_Model($file_id);
		
		if (!$file || !$file->id)
			Controller::error (RECORD);
		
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
