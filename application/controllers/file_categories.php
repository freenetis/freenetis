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
 * Controller performs actions over file categories.
 *
 * @author Jan Dubina
 * @package Controller
 */
class File_categories_Controller extends Controller
{
	/*
	 * inner constants for file category permissions
	 */

	const
			PERMISSION_NONE = 1;
	const
			PERMISSION_VIEW = 2;
	const
			PERMISSION_EDIT = 3;

	// property used as second argument for validator
	private
			$file_category_id = false;

	/**
	 * Index redirects to files show all
	 */
	public function index()
	{
		$this->redirect('files/show_all');
	}

	/**
	 * Checks user's permissions for file category
	 *
	 * @param integer	$file_category_id
	 * @param bool		$edit			is requested operation edit? otherwise view
	 * 
	 * @return bool
	 */
	private static function file_cat_acl_check($file_category_id, $edit)
	{
		static $file_cat_model = null;

		if (empty($file_cat_model))
		{
			$file_cat_model = new File_category_Model();
		}

		return $file_cat_model->has_access($file_category_id, $_SESSION['user_id'], $edit);
	}

	/**
	 * Checks user's permissions for viewing a file category
	 *
	 * @param integer	$file_category_id
	 * 
	 * @return bool
	 */
	public static function file_cat_acl_check_view($file_category_id)
	{
		return self::file_cat_acl_check($file_category_id, false);
	}

	/**
	 * Checks user's permissions for editing a file category
	 *
	 * @param integer	$file_category_id
	 * 
	 * @return bool
	 */
	public static function file_cat_acl_check_edit($file_category_id)
	{
		return self::file_cat_acl_check($file_category_id, true);
	}

	/**
	 * Returns array structure describing the file category tree.
	 * 
	 * @return array
	 */
	public static function get_categories_tree()
	{
		// get all file categories
		$cat_parents = ORM::factory('file_category')
				->where('type', File_category_Model::FILE)
				->select_list('id', 'file_category_id');
		$cat_groups = array();

		// group them into arrays by parent id
		foreach ($cat_parents as $id => &$parent_id)
		{
			if (empty($parent_id))
			{
				$parent_id = 0;
			}

			if (isset($cat_groups[$parent_id]))
			{
				$cat_groups[$parent_id][] = $id;
			}
			else
			{
				$cat_groups[$parent_id] = array($id);
			}
		}

		// traverse the tree starting with root
		return self::get_categories_subtree(0, $cat_groups);
	}

	/**
	 * Recursive function that traverses the file category tree.
	 * Returns array structure describing the file category subtree.
	 * 
	 * @param integer $id file category id
	 * @param array $groups array($file_category_id => array(descendants ids))
	 * @return array
	 */
	private static function get_categories_subtree($id, $groups)
	{
		$return_arr = array();

		// if the category has no descendants
		if (empty($groups[$id]))
		{
			return $return_arr;
		}

		// else traverse descendats subtrees
		foreach ($groups[$id] as $cat_id)
		{
			$return_arr[$cat_id] = self::get_categories_subtree($cat_id, $groups);
		}

		return $return_arr;
	}

	/**
	 * Returns array with all categories as id => path.
	 * 
	 * @return array
	 */
	public static function get_categories_structure()
	{
		// get file category tree
		$tree = self::get_categories_tree();

		// get array for translation
		$cat_names = ORM::factory('file_category')
				->where('type', File_category_Model::FILE)
				->select_list('id', 'name');

		// get categories
		$categories = self::get_categories_substructure($tree, $cat_names);

		// sort
		natcasesort($categories);

		// check access rights
		if (Controller::instance()->acl_check_edit('File_categories_Controller', 'file_categories'))
		{
			return $categories;
		}

		foreach ($categories as $id => $path)
		{
			if (!self::file_cat_acl_check_edit($id))
			{
				unset($categories[$id]);
			}
		}

		return $categories;
	}

	/**
	 * Recursive function that transforms tree structure into array of paths.
	 * Returns array with file category id and its path.
	 * 
	 * @param array $branch
	 * @param array $names
	 * @param string $path
	 * @return array
	 */
	private static function get_categories_substructure($tree, $names, $path = '/')
	{
		$return_arr = array();

		// translates file category id to path
		foreach ($tree as $id => $branch)
		{
			$cat_path = $path . $names[$id] . '/';
			$return_arr[$id] = $cat_path;
			$return_arr = $return_arr +
					self::get_categories_substructure($branch, $names, $cat_path);
		}

		return $return_arr;
	}

	/**
	 * Shows file category details
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $file_category_id
	 */
	public function show($file_category_id = NULL)
	{
		if (!$file_category_id || !is_numeric($file_category_id))
		{
			Controller::warning(PARAMETER);
		}

		$file_category = new File_category_Model($file_category_id);

		if (!$file_category || !$file_category->id)
		{
			Controller::error(RECORD);
		}

		if (!$this->acl_check_view('File_categories_Controller', 'details') &&
				!self::file_cat_acl_check_view($file_category->id))
		{
			Controller::Error(ACCESS);
		}

		$file_count = $file_category->count_all_files();

		// links
		$links = array();

		if ($this->acl_check_new('Files_Controller', 'files'))
		{
			// add new file link
			$links[] = html::anchor_html('files/add/' . $file_category->id,
							__('Add new file'));
		}

		if ($this->acl_check_new('File_categories_Controller', 'file_categories'))
		{
			// add new subcategory
			$links[] = html::anchor_html('file_categories/add/' . $file_category->id,
							__('Add new subcategory'),
							array(
								'title' => __('Add new subcategory'),
								'class' => 'popup_link'
							)
			);
		}

		if ($this->acl_check_edit('File_categories_Controller', 'file_categories') ||
				self::file_cat_acl_check_edit($file_category->id))
		{
			// edit link
			$links[] = html::anchor_html('file_categories/edit/' . $file_category->id,
							__('Edit'),
							array(
								'title' => __('Edit'),
								'class' => 'popup_link'
			));
		}

		if ($this->acl_check_edit('File_categories_Controller', 'file_categories'))
		{
			// edit permissions link - show_permissions is the page that does
			// this; edit_permissions names a view that does not exist, so this
			// link has been throwing rather than opening anything
			$links[] = html::anchor_html('file_categories/show_permissions/' . $file_category->id,
							__('Edit permissions'));
		}

		if ($this->acl_check_delete('File_categories_Controller', 'file_categories'))
		{
			// delete link
			$links[] = html::anchor_html('file_categories/delete/' . $file_category->id,
							__('Delete'), array('class' => 'delete_link'));
		}

		$links = implode(' | ', $links);

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('files/show_all', 'File categories')
				->text($file_category->get_enum_type());

		$view = new View('main');
		$view->title = __('Show file category');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('file_categories/show');
		$view->content->headline = __('Show file category') . ' ' .
				strtolower($file_category->get_enum_type());
		$view->content->file_category = $file_category;
		$view->content->file_count = $file_count;
		$view->content->links = $links;
		$view->content->detail = array
		(
			'sections' => array
			(
				array
				(
					'title' => __('Basic information'),
					'rows' => array
					(
						array('label' => __('ID'), 'value' => $file_category->id),
						array('label' => __('Name'), 'value' => $file_category->name),
						array(
							'label' => __('Type'),
							'value' => $file_category->get_enum_type()
						),
						array(
							'label' => __('Create date'),
							'value' => $file_category->created
						)
					)
				)
			)
		);
		$view->render(TRUE);
	}

	/**
	 * Adds new file category
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $file_category_id parent file category
	 */
	public function add($file_category_id = null)
	{
		// access rights
		if (!$this->acl_check_new('File_categories_Controller', 'file_categories'))
		{
			Controller::Error(ACCESS);
		}

		//get options for parent category dropdown
		if ($file_category_id && is_numeric($file_category_id))
		{
			$parent_file_cat = new File_category_Model($file_category_id);

			if ($parent_file_cat && $parent_file_cat->id)
			{
				$file_categories[$parent_file_cat->id] = $parent_file_cat->name;
			}
		}

		if (empty($file_categories))
		{
			$file_categories = array(null => '/') +
					self::get_categories_structure();
		}

		// create form
		$form = new Forge('file_categories/add/' . $file_category_id . '?noredirect=0');

		$form->set_attr('class', 'form nopopup');

		$group_basic = $form->group('Basic information');

		$group_basic->dropdown('file_category_id')
				->label('Parent file category')
				->options($file_categories)
				->style('width: 200px');

		$group_basic->input('name')
				->rules('required|length[3,255]')
				->callback(array($this, 'valid_category_name'));

		$form->submit('Add');

		//if form is validated
		if ($form->validate())
		{
			$form_data = $form->as_array();

			try
			{
				// create new file category
				$file_category = new File_category_Model();
				$file_category->transaction_start();

				$file_category->name = $form_data['name'];
				$file_category->type = File_category_Model::FILE;
				$file_category->file_category_id = $form_data['file_category_id'];
				$file_category->created = date("Y-m-d H:i:s");
				$file_category->creator_id = $_SESSION['user_id'];

				$file_category->save_throwable();

				// inherit permissions of parent category or 
				// create permissions for admin group
				if (!empty($file_category->file_category_id))
				{
					// get parent category and its permissions
					if (empty($parent_file_cat))
					{
						$parent_file_cat = new File_category_Model($file_category->file_category_id);
					}

					$permissions = $parent_file_cat->get_permissions();

					// add the permissions to the file
					foreach ($permissions as $permission)
					{
						$aro_group = new Aro_group_Model($permission->aro_group_id);
						$file_category->add($aro_group);
						$file_category->save_throwable();

						if ($permission->edit)
						{
							$file_category->edit_group_permissions($aro_group->id, true);
						}
					}
				}
				else
				{
					// add permission for admin group
					$aro_group = new Aro_group_Model(Aro_group_Model::ADMINS);
					$file_category->add($aro_group);
					$file_category->save_throwable();

					// change the permission to edit
					$file_category->edit_group_permissions($aro_group->id, true);
				}

				$file_category->transaction_commit();

				status::success('File category has been successfully added.');
			}
			catch (Exception $e)
			{
				$file_category->transaction_rollback();
				status::error('Error - cannot add file category.');
			}

			$this->redirect('files/show_all');
		}
		else
		{
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('files/show_all', 'Files')
					->text('Add new file category');

			$view = new View('main');
			$view->title = __('Add new file category');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Add new file category');
			$view->content->link_back = '';
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Edits file category
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $file_category_id
	 */
	public function edit($file_category_id = null)
	{
		if (!$file_category_id || !is_numeric($file_category_id))
		{
			Controller::warning(PARAMETER);
		}

		$file_category = new File_category_Model($file_category_id);

		if (!$file_category || !$file_category->id)
		{
			Controller::error(RECORD);
		}

		// access rights
		if (!$this->acl_check_edit('File_categories_Controller', 'file_categories') &&
				!self::file_cat_acl_check_edit($file_category->id))
		{
			Controller::Error(ACCESS);
		}

		// set class property
		$this->file_category_id = $file_category->id;

		// get file categories for dropdown option
		$file_categories = array(null => '/') + self::get_categories_structure();

		// creates form
		$form = new Forge('file_categories/edit/' . $file_category->id . '?noredirect=0');

		$form->set_attr('class', 'form nopopup');

		$group_basic = $form->group('Basic information');

		// $form->dropdown('file_category_id')
		// 		->label('Parent file category')
		// 		->options($file_categories)
		// 		->selected($file_category->file_category_id);

		$group_basic->input('name')
				->rules('required|length[3,255]')
				->callback(array($this, 'valid_category_name'))
				->value($file_category->name);

		$form->submit('Edit');

		//if form is validated
		if ($form->validate())
		{
			$form_data = $form->as_array();

			// unset the property used for validation
			$this->file_category_id = false;

			try
			{
				// edit file category
				$file_category->transaction_start();

				$file_category->name = $form_data['name'];
				// $file_category->file_category_id = $form_data['file_category_id'];
				$file_category->edited = date("Y-m-d H:i:s");

				$file_category->save_throwable();
				$file_category->transaction_commit();

				status::success('File category has been successfully updated.');
			}
			catch (Exception $e)
			{
				$file_category->transaction_rollback();
				status::error('Error - cannot update file category.');
			}

			$this->redirect('file_categories/show_all');
		}
		else
		{
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('files/show_all', 'Files')
					->link('file_categories/show/' . $file_category_id,
							__('File category') . ' ' . $file_category->name,
							$this->acl_check_view('File_categories_Controller', 'file_categories'))
					->text('Edit file category');

			$view = new View('main');
			$view->title = __('Edit file category');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Edit file category') . ' ' .
					$file_category->name;
			$view->content->link_back = '';
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Deletes file category
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $file_category_id
	 */
	public function delete($file_category_id = NULL)
	{
		if (!$file_category_id || !is_numeric($file_category_id))
		{
			Controller::warning(PARAMETER);
		}

		$file_category = new File_category_Model($file_category_id);

		if (!$file_category || !$file_category->id)
		{
			Controller::error(RECORD);
		}

		// access rights
		if (!$this->acl_check_delete('File_categories_Controller', 'file_categories') &&
				!self::file_cat_acl_check_edit($file_category->id))
		{
			Controller::Error(ACCESS);
		}

		try
		{
			// delete file category
			$file_category->transaction_start();
			$file_category->delete_throwable();
			$file_category->transaction_commit();

			status::success('File category has been successfully deleted.');
			$this->redirect('files/show_all');
		}
		catch (Exception $e)
		{
			$file_category->transaction_rollback();
			status::error('Error - cannot delete file category.');
			$this->redirect('show', $file_category->id);
		}
	}

	/**
	 * Edits permissions for file category
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $file_category_id
	 */
	public function edit_permissions($file_category_id = NULL)
	{
		// access rights
		if (!$this->acl_check_edit('File_categories_Controller', 'file_categories'))
		{
			Controller::Error(ACCESS);
		}

		// check parameter
		if (!$file_category_id || !is_numeric($file_category_id))
		{
			Controller::warning(PARAMETER);
		}

		$file_category = new File_category_Model($file_category_id);

		if (!$file_category || !$file_category->id)
		{
			Controller::error(RECORD);
		}

		// only file categories with type file can have its permissions edited
		if ($file_category->type != File_category_Model::FILE)
		{
			Controller::error(RECORD);
		}

		// form submited
		if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_button']))
		{
			// process inputs into array
			unset($_POST['submit_button']);

			$permissions = array();

			foreach ($_POST as $key => $value)
			{
				// strlen('category_access_radio') = 21
				$aro_group_id = intval(substr($key, 21));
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
				{
					$aro_groups[$aro_group->parent_id] = array($aro_group->id => $permission);
				}
				else
				{
					$aro_groups[$aro_group->parent_id][$aro_group->id] = $permission;
				}
			}

			// get new permissions to save
			$new_permissions = Files_Controller::get_permissions_to_save(0, $aro_groups);

			// get current file permissions
			$old_permissions = array();

			foreach ($file_category->get_permissions() as $p)
			{
				$old_permissions[$p->aro_group_id] = ($p->edit) ? self::PERMISSION_EDIT :
						self::PERMISSION_VIEW;
			}

			// saving
			try
			{
				$file_category->transaction_start();

				// create new permissions
				$perm_create = array_diff_key($new_permissions, $old_permissions);

				foreach ($perm_create as $aro_group_id => $permission)
				{
					$aro_group = new Aro_group_Model($aro_group_id);
					$file_category->add($aro_group);
				}

				$file_category->save_throwable();

				foreach ($perm_create as $aro_group_id => $permission)
				{
					if ($permission == self::PERMISSION_EDIT)
					{
						$file_category->edit_group_permissions($aro_group_id, TRUE);
					}
				}

				// delete old permissions
				foreach (array_diff_key($old_permissions, $new_permissions) as $aro_group_id => $permission)
				{
					$aro_group = new Aro_group_Model($aro_group_id);
					$file_category->remove($aro_group);
				}

				$file_category->save_throwable();

				// edit modified permissions
				foreach (array_intersect_key($new_permissions, $old_permissions) as $aro_group_id => $permission)
				{
					if ($old_permissions[$aro_group_id] != $permission)
					{
						$file_category->edit_group_permissions($aro_group_id,
								($permission == self::PERMISSION_EDIT) ?
										true : false
						);
					}
				}

				$file_category->transaction_commit();
				status::success('File category permissions have been successfully updated.');
			}
			catch (Exception $e)
			{
				$file_category->transaction_rollback();
				status::error('Error - cannot update file category permissions.');
			}

			$this->redirect('files/show_all');
		}
		else
		{
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('files/show_all', 'Files')
					->link('file_categories/show/' . $file_category->id,
							$file_category->name,
							$this->acl_check_view('File_categories_Controller', 'file_categories'))
					->text('Edit permissions');

			// render view
			$view = new View('main');
			$view->title = __('Edit file category access rights');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('file_categories/edit_permissions');
			$view->content->headline = __('Edit file category access rights') .
					' ' . $file_category->name;
			$view->content->file_category = $file_category;
			$view->content->link_back = '';
			$view->render(TRUE);
		}
	}

	/**
	 * Prints file structure in json format for jstree lazy-loading
	 * 
	 * @author Jan Dubina
	 */
	public function get_file_structure_json()
	{
		$file_category_id = intval($this->input->get('id'));

		if (!$file_category_id)
		{
			$file_category_id = null;
		}

		echo json_encode($this->get_file_structure($file_category_id));
	}

	/**
	 * Returns array of files and file categories in given category formatted for jstree
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $file_category_id
	 * @return array
	 */
	private function get_file_structure($file_category_id = null)
	{
		// get file categories
		$file_categories_model = new File_category_Model();
		$file_categories = $file_categories_model->get_categories($file_category_id);

		$return_arr = array();

		foreach ($file_categories as $file_category)
		{
			if (Controller::instance()->acl_check_view('File_categories_Controller', 'file_categories') ||
					File_categories_Controller::file_cat_acl_check_view($file_category->id))
			{
				$return_arr[] = array(
					'data' => $file_category->name,
					'attr' => array
						(
						'id' => 'category-' . $file_category->id,
						'rel' => 'category',
						'data-index' => $file_category->id,
					),
					'children' => array(),
					'type' => 'category',
					'state' => 'closed'
				);
			}
		}

		// get files
		$files = $file_categories_model->get_files_in_category($file_category_id);

		foreach ($files as $file)
		{
			if (Controller::instance()->acl_check_view('Files_Controller', 'files') ||
					Files_Controller::file_acl_check_view($file->id))
			{
				$new_mime = str_replace('/', '-', $file->mime);

				$return_arr[] = array(
					'data' => $file->name,
					'attr' => array
						(
						'id' => 'file-' . $file->id,
						'rel' => $new_mime,
						'data-index' => $file->id,
					),
					'children' => array(),
					'type' => $new_mime
				);
			}
		}

		return $return_arr;
	}

	/**
	 * Show details for given file category
	 * 
	 * @author Jan Dubina
	 * @param input $file_category_id
	 */
	public function show_details($file_category_id = null)
	{
		// access rights
		if (!$this->acl_check_view('File_categories_Controller', 'details'))
		{
			Controller::Error(ACCESS);
		}

		if (!$file_category_id || !is_numeric($file_category_id))
		{
			$file_category_id = null;
			$file_category = new File_category_Model();
		}
		else
		{
			$file_category = new File_category_Model($file_category_id);

			if (!$file_category || !$file_category->id)
			{
				$file_category_id = null;
			}
		}

		//get number of subcategories and files
		$subcategories_count = $file_category->count_all_categories($file_category_id);
		$file_count = $file_category->count_all_files($file_category_id);
		$file_size = $file_category->get_category_size($file_category_id);

		//get number of subcategories and files that are hidden
		$hidden_subcategories_count = $file_category->count_all_categories($file_category_id, true);
		$hidden_file_count = $file_category->count_all_files($file_category_id, true);
		$hidden_file_size = $file_category->get_category_size($file_category_id, true);

		//breadcrumbs and headline string
		$details_string = __('Show file category details') . ' - ' .
				(empty($file_category_id) ?
				__('root category') : $file_category->name);

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('files/show_all', 'Files')
				->text($details_string);

		$view = new View('main');
		$view->title = __('Show file category details');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('file_categories/show_details');
		$view->content->headline = $details_string;
		$view->content->file_category = empty($file_category_id) ? null : $file_category;
		$view->content->subcategories_count = $subcategories_count;
		$view->content->file_count = $file_count;
		$view->content->file_size = $file_size;
		$view->content->hidden_subcategories_count = $hidden_subcategories_count;
		$view->content->hidden_file_count = $hidden_file_count;
		$view->content->hidden_file_size = $hidden_file_size;
		$view->content->detail = array
		(
			'sections' => array
			(
				array
				(
					'title' => __('Basic information'),
					'rows' => array
					(
						array(
							'label' => __('Number of subcategories'),
							'value' => $subcategories_count
						),
						array(
							'label' => __('Number of files'),
							'value' => $file_count
						),
						array(
							'label' => __('Size'),
							'value' => network::size2($file_size)
						)
					)
				),
				array
				(
					'title' => __('Hidden'),
					'rows' => array
					(
						array(
							'label' => __('Number of subcategories'),
							'value' => $hidden_subcategories_count
						),
						array(
							'label' => __('Number of files'),
							'value' => $hidden_file_count
						),
						array(
							'label' => __('Size'),
							'value' => network::size2($hidden_file_size)
						)
					)
				)
			)
		);
		$view->render(TRUE);
	}

	/**
	 * Returns access permissions for file category as JSON in format
	 * array(*aro_group_id* => *permission constant view|edit*)
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $file_category_id
	 * @return string
	 */
	public function get_file_category_permissions_json($file_category_id = NULL)
	{
		// access rights
		if (!$this->acl_check_edit('File_categories_Controller', 'file_categories'))
		{
			Controller::Error(ACCESS);
		}

		if (!$file_category_id || !is_numeric($file_category_id))
		{
			Controller::warning(PARAMETER);
		}

		$file_category = new File_category_Model($file_category_id);

		if (!$file_category || !$file_category->id)
		{
			Controller::error(RECORD);
		}

		$permissions = $file_category->get_permissions();
		$return_arr = array();

		foreach ($permissions as $permission)
		{
			$return_arr[$permission->aro_group_id] = ($permission->edit) ?
					self::PERMISSION_EDIT :
					self::PERMISSION_VIEW;
		}

		echo json_encode($return_arr);
	}

	/**
	 * Check if the file category name is valid
	 * 
	 * @author Jan Dubina
	 */
	public function valid_category_name($input)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		// check if the name does not contain forbidden symbols
		if (!preg_match("/^[^\\/?*:<>\"|\\\\]+$/", $input->value))
		{
			$input->add_error('required', __('File category name is not valid.'));
		}

		// check if the name is unique
		$file_category_model = new File_category_Model();
		$file_cats = $file_category_model->get_categories($this->input->post('file_category_id'));

		foreach ($file_cats as $category)
		{
			if ($category->name === $input->value && (!$this->file_category_id ||
					($this->file_category_id && $this->file_category_id != $category->id)))
			{
				$input->add_error('required', __('File category with this name already exists.'));
			}
		}
	}

	/**
	 * Function for show groups which have permissions for file category
	 * 
	 * @param integer $file_id
	 * 
	 * @author Filip Miskarik
	 */
	public function show_permissions($file_category_id = NULL, $order_by = 'id', $order_by_direction = 'asc')
	{
		// invalid parameter
		if (!$file_category_id)
			Controller::warning(PARAMETER);
		
		$file_category = new File_category_Model($file_category_id);

		//check rights
		if (!File_categories_Controller::file_cat_acl_check_edit($file_category_id))
		{
			Controller::error(ACCESS);
		}
		$permissions = $file_category->get_permissions($file_category_id, $order_by, $order_by_direction);

		$translated_permissions = array();

		foreach($permissions as $p)
		{
			$p->name = __($p->name);
			$translated_permission[] = $p;
		}

		$path = Config::get('lang') . '/files/show_permission/' . $file_category_id . '/' . $order_by . '/' . $order_by_direction . '/';

		$grid = new Grid('permissions', '', array
		(
			'base_url' => $path,
			'order_by' => $order_by,
			'order_by_direction' => $order_by_direction,
			'use_paginator' => false,
			'use_selector' => false,
			'url_array_ofset' => 1,
			'variables' => $file_category_id . '/',
		));

		$grid->order_field('aro_group_id');

		$grid->order_field('name');

		$grid->order_callback_field('edit')
				->callback('callback::permission_edit');

		$actions = $grid->grouped_action_field();

		//edit
		$actions->add_action('id')
				->icon_action('edit')
				->class('popup_link')
				->url('file_categories/edit_property_of_permission');

		// delete
		$actions->add_action('id')
				->icon_action('delete')
				->class('delete_link')
				->url('file_categories/delete_permission');

		$grid->datasource($translated_permission);

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('file_categories/show_all', 'File categories')
				->text($file_category->name);

		$breadcrumbs = breadcrumbs::add()
				->link('file_categories/show_all', 'File categories')
				->link('file_categories/show/' . $file_category->id, $file_category->get_enum_type())
				->text('Edit permissions');

		// render view
		$view = new View('main');
		$view->title = __('edit file category permissions');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('file_categories/show_permissions');
		$view->content->headline = __('Edit category permissions') . ' ' . strtolower($file_category->get_enum_type());
		$view->content->table = $grid;
		$view->content->permissions_grid = $grid;
		$view->content->links = array(html::anchor(
				'file_categories/add_permission/' . $file_category->id,
				__('Add new permission'),
				array('title' => __('Add new permission'), 'class' => 'popup_link')
		));
		$view->content->file_category = $file_category;
		$view->render(TRUE);
	}
	
	/**
	 * 
	 * @param type $permission_id
	 * @return type
	 * 
	 * @author Filip Miskarik
	 */

	public function edit_property_of_permission($permission_id = NULL)
	{
		// invalid parameter
		if (!$permission_id)
			Controller::warning(PARAMETER);
		
		$permission_model = new File_categories_permission_Model($permission_id);

		$file_category_id = $permission_model->file_category_id;

		if (!File_categories_Controller::file_cat_acl_check_edit($file_category_id))
		{
			Controller::error(ACCESS);
		}

		$form = new Forge('file_categories/edit_property_of_permission/' . $permission_id . 'noredirect=0');

		$form->set_attr('class', 'form nopopup');

		$group_access = $form->group('Access rights');

		$group_access->dropdown('edit')
				->label('Edit rights')
				->selected($permission_model->edit)
				->options(array(
					'0' => __('Deny'),
					'1' => __('Enable')
		));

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
				return;
			}

			$this->redirect_json_aware('file_categories/show_permissions/' . $permission_model->file_category_id);
		}

		$view = new View('main');
		$view->title = __('Edit access rights');
		$view->content = new View('form');
		$view->content->permission_id = $permission_id;
		$view->content->headline = __('Edit access rights');
		$view->content->form = $form->html();
		$view->render(TRUE);
	}

	/**
	 * Function deleteing permission of file
	 * @param type $permission_id Id of given permission
	 * ermission of file
	 * @param type $permiss
	 * @author Filip Miskarik
	 */
	public function delete_permission($permission_id = NULL)
	{
		// invalid parameter
		if (!$permission_id)
			Controller::warning(PARAMETER);
		
		$permission_model = new File_categories_permission_Model($permission_id);
		
		// permission not found
		if (!$permission_model->id)
			Controller::error(RECORD);
		
		$file_category_id = $permission_model->file_category_id;

		if (!File_categories_Controller::file_cat_acl_check_edit($file_category_id))
		{
			Controller::error(ACCESS);
		}
		try
		{
			$permission_model->transaction_start();

			$permission_model->delete_throwable();

			$permission_model->transaction_commit();
		}
		catch (Exception $ex)
		{
			$permission_model->transaction_rollback();
			return;
		}

		status::success('Permission has been successfully deleted');
		$this->redirect_plain_for_legacy('file_categories/show_permissions/' . $file_category_id);
	}

	/**
	 * Function for add new permission for file
	 * @param integer $file_category_id ID of file category to which will be permission added
	 * 
	 * @author Filip Miskarik
	 */
	public function add_permission($file_category_id = NULL)
	{
		// invalid parameter
		if (!$file_category_id)
			Controller::warning(PARAMETER);
		
		$file_categories_model = new File_category_Model($file_category_id);
		
		// file category not found
		if (!$file_categories_model->id)
			Controller::error(RECORD);

		$aro_groups = array_map("__", Aro_group_Model::get_groups());

		$permission_model = new File_categories_permission_Model();

		$form = new Forge('file_categories/add_permission/' . $file_categories_model->id . 'noredirect=0');

		$form->set_attr('class', 'form nopopup');

		$group_access = $form->group('Access rights');

		$group_access->dropdown('name')
				->label("Group")
				->options($aro_groups);

		$group_access->dropdown('edit_property')
				->label('Edit rights')
				->selected($permission_model->edit)
				->options(array(
					'0' => __('deny'),
					'1' => __('Enable')
		));

		$form->submit('Insert');

		if ($form->validate())
		{
			$form_data = $form->as_array();

			try
			{
				$file_categories_model->transaction_start();

				$permission_model = new File_categories_permission_Model();

				if ($permission_model->is_permission_given($form_data['name']))
				{
					status::error('Permission for this group is already given');
					$this->redirect_json_aware('file_categories/show_permissions/' . $file_category_id);
				}

				$permission_model->aro_group_id = $form_data['name'];
				$permission_model->file_category_id = $file_categories_model->id;
				$permission_model->edit = $form_data['edit_property'];

				$permission_model->save_throwable();

				$file_categories_model->transaction_commit();

				status::success('Permission has been successfully added');
			}
			catch (Exception $ex)
			{
				$file_categories_model->transaction_rollback();
				echo $ex;
				return;
			}
			$this->redirect_json_aware('file_categories/show_permissions/' . $file_category_id);
		}

		$breadcrumbs = breadcrumbs::add()
				->link('file_categories/show_all', 'File categories')
				->link('file_categories/show/' . $file_categories_model->id, $file_categories_model->name)
				->link('file_categories/show_permissions/' . $file_categories_model->id, 'Show permissions')
				->text('Add permission');

		$view = new View('main');
		$view->title = __('Add new access rights');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->headline = __('Add new access rights');
		$view->content->form = $form->html();
		$view->render(TRUE);
	}
	
	/**
	 * 
	 * @param type $order_by
	 * @param type $order_by_direction
	 * 
	 */

	public function show_all($order_by = 'id', $order_by_direction = 'ASC')
	{
		$file_categories_model = new File_category_Model();

		$file_categories = $file_categories_model->get_all_categories($order_by, $order_by_direction);

		$file_categories_array = array();


		if (!$this->acl_check_view('File_categories_Controller', 'file_categories'))
		{
			foreach ($file_categories as $file_category)
			{
				if (File_categories_Controller::file_cat_acl_check_view($file_category->id))
				{
					$file_categories_array[] = $file_category;
				}
			}
		}
		$total_file_categories = count($file_categories_array);

		$path = Config::get('lang') . '/file_categories/show_all/'
				. $order_by . '/' . $order_by_direction . '/';

		$file_categories_grid = new Grid('file_catetgories', '', array
			(
			'base_url' => $path,
			'order_by' => $order_by,
			'order_by_direction' => $order_by_direction,
			'use_paginator' => false,
			'use_selector' => false,
			'total_items' => $total_file_categories
		));

		$file_categories_grid->order_field('id');

		$file_categories_grid->order_callback_field('id')
				->label('Name')
				->callback('callback::file_category');

		$actions = $file_categories_grid->grouped_action_field();

		$actions->add_action('id')
				->icon_action('show')
				->class('popup_link')
				->url('file_categories/show');

		$file_categories_grid->datasource($file_categories_array);


		// links
		$links = array();

		// show details link

		$links = implode(' | ', $links);

		// add new file category link
		if ($this->acl_check_new('File_categories_Controller', 'file_categories'))
		{
			$links[] = html::anchor('file_categories/add',
							__('Add new file category'),
							array(
								'title' => __('Add new file category'),
								'class' => 'popup_link')
			);
		}

		if ($this->acl_check_view('File_categories_Controller', 'details'))
		{
			$links[] = html::anchor('file_categories/show_details',
							__('Details'),
							array(
								'title' => __('Details'),
								'class' => 'popup_link')
			);
		}

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->text('File categories');

		//view
		$view = new View('main');
		$view->title = __('File categories');
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('file_categories/show_all');
		$view->content->links = $links;
		$view->content->headline = __('File categories');
		$view->content->headline2 = __('File categories');
		$view->content->table = $file_categories_grid;
		$view->render(TRUE);
	}
}

?>
