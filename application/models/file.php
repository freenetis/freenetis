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
 * File model
 * 
 * @package Model
 * 
 * @author Jan Dubina
 * 
 * @property integer $id
 * @property string $name
 * @property string $comment
 * @property string $mime
 * @property integer $size
 * @property string $hash
 * @property string $data
 * @property string $path 
 * @property datetime $created
 * @property integer $creator_id
 * @property User_Model $creator
 * @property datetime $edited
 * @property integer $file_category_id
 * @property File_category_Model $file_category
 * @property ORM_Iterator $aro_groups
 * @property ORM_Iterator $email_queues
 * @property ORM_Iterator $contracts
 */
class File_Model extends ORM
{

	protected
			$belongs_to = array(
		'creator' => 'user',
		'$file_category' => 'file_category'
	);
	protected
			$has_and_belongs_to_many = array
		(
		'files_permissions' => 'aro_groups',
		'address_points_files' => 'address_points'
	);
	// @todo check the name of this variable when ORM modification is finished
	protected
			$omitted_columns = array('data');

	/**
	 * Checks if member has permissions for viewing/editing file
	 * 
	 * @param integer $file_id
	 * @param integer $user_id
	 * @param boolean $edit
	 * 
	 * @return bool
	 */
	public function has_access($file_id, $user_id, $edit)
	{
		$where_edit = '';

		if ($edit)
		{
			$where_edit = ' AND edit = 1';
		}


		$file_ids = $this->db->query('
						SELECT f.id
						FROM file_categories_permissions fcp
						JOIN files f ON f.file_category_id = fcp.file_category_id
						JOIN aro_groups ag ON ag.id = fcp.aro_group_id
						JOIN aro_groups ag2 ON ag.lft <= ag2.lft AND ag.rgt >= ag2.rgt
						JOIN groups_aro_map gam ON gam.group_id = ag2.id
						WHERE gam.aro_id = ? AND f.id = ? ' . $where_edit . '
						UNION
						SELECT fp.file_id
						FROM files_permissions fp
						JOIN aro_groups ag ON ag.id = fp.aro_group_id
						JOIN aro_groups ag2 ON ag.lft <= ag2.lft AND ag.rgt >= ag2.rgt
						JOIN groups_aro_map gam ON gam.group_id = ag2.id
						WHERE gam.aro_id = ? AND fp.file_id = ? ' . $where_edit . '
						', $user_id, $file_id, $user_id, $file_id)->count();

		// get aro groups with permissions for given file
		$access = false;

		if ($file_ids > 0)
		{
			$access = TRUE;
		}
		else
		{
			$access = false;
		}

		return $access;
	}
	
	/**
	 * Function counting files to display
	 * 
	 * @param type $user_id
	 * @param type $filter
	 * @return type
	 * 
	 * @author Filip Miskarik
	 */

	public function count_all_files($user_id, $filter)
	{
		// filter
		$where = '';
		if ($filter != '' && is_numeric($user_id))
		{
			$where = "WHERE gam.aro_id = " . intval($user_id) . " AND  $filter";
		}

		return $this->db->query("
					   SELECT f.id, f.mime, fc.name AS category_name
					   FROM file_categories_permissions fcp
					   JOIN files f ON f.file_category_id = fcp.file_category_id
					   JOIN aro_groups ag ON ag.id = fcp.aro_group_id
					   JOIN aro_groups ag2 ON ag.lft <= ag2.lft AND ag.rgt >= ag2.rgt
					   JOIN groups_aro_map gam ON gam.group_id = ag2.id
					   JOIN file_categories fc ON fc.id = f.file_category_id
					   $where
					   UNION
					   SELECT fp.file_id, '' AS name, '' AS mime
					   FROM files_permissions fp
					   JOIN aro_groups ag ON ag.id = fp.aro_group_id
					   JOIN aro_groups ag2 ON ag.lft <= ag2.lft AND ag.rgt >= ag2.rgt
					   JOIN groups_aro_map gam ON gam.group_id = ag2.id
					   WHERE gam.aro_id = $user_id
					   ")->count();
	}

	/**
	 * Edit file permissions for aro_group.
	 * 
	 * @param integer $aro_group_id
	 * @param boolean $edit
	 * @author Filip Miskarik
	 */
	public function edit_group_permissions($aro_group_id, $edit)
	{
		if (!empty($this->id))
		{
			$this->db->query("
								UPDATE files_permissions
								SET edit = ?
								WHERE file_id = ? AND aro_group_id = ?
							", $edit ? 1 : 0, $this->id, $aro_group_id);
		}
	}

	/**
	 * Returns file permissions
	 * 
	 * @param integer $file_id
	 * @return Mysql_Result|boolean
	 */
	public function get_permissions($file_id, $order_by = 'id', $order_by_direction = 'asc')
	{
		if (empty($file_id) && empty($this->id))
		{
			return false;
		}

		if (empty($file_id))
		{
			$file_id = $this->id;
		}

		return $this->db->query("
						SELECT ag.name, fp.aro_group_id, fp.edit, fp.id
						FROM files_permissions fp
						JOIN aro_groups ag ON ag.id = fp.aro_group_id
						WHERE file_id =  ?
						ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
					", $file_id);
	}

	/**
	 * Returns file data
	 * 
	 * @param integer $file_id
	 * @return string
	 */
	public function get_data($file_id = null)
	{
		if (empty($file_id) && empty($this->id))
		{
			return false;
		}

		if (empty($file_id))
		{
			$file_id = $this->id;
		}

		return file_get_contents($this->path);
	}

	/**
	 * Returns array with file ids that user has edit permission to
	 * 
	 * @param integer $user_id
	 * @return array
	 */
	public function get_file_ids_with_edit_permissions($user_id = null)
	{
		$return_arr = array();

		if (empty($user_id))
		{
			return $return_arr;
		}

		// get aro groups with edit permissions for all files
		$file_groups = $this->db->query("
								SELECT file_id, aro_group_id, lft, rgt 
								FROM files_permissions fp
								LEFT JOIN aro_groups ag 
								ON ag.id = fp.aro_group_id
								WHERE edit = 1
						");

		// get users aro groups
		$user_groups = $this->db->query("
							SELECT lft 
							FROM 
							(
								SELECT * 
								FROM groups_aro_map
								WHERE aro_id = ?
							) gam
							LEFT JOIN aro_groups ag
							ON ag.id = gam.group_id
						", $user_id);

		// find all files that user has edit permissions to
		foreach ($user_groups as $ug)
		{
			foreach ($file_groups as $fg)
			{
				if (!in_array($fg->file_id, $return_arr) &&
						$ug->lft >= $fg->lft && $ug->lft < $fg->rgt)
				{
					$return_arr[$fg->file_id] = $fg->file_id;
				}
			}
		}

		return $return_arr;
	}

	/**
	 * Deletes all email attachments that are not linked to an email
	 */
	public function delete_unused_attachments()
	{
		$this->db->query("
						DELETE files
						FROM files
						LEFT JOIN file_categories fc
						ON fc.id = files.file_category_id
						LEFT JOIN (
							SELECT file_id, COUNT(email_queue_id) as emails_count
							FROM email_queues_attachments
							GROUP BY file_id
						) eqa
						ON eqa.file_id = files.id
						WHERE fc.type = ? AND emails_count IS NULL
				", File_category_Model::EMAIL_ATTACHMENT);
	}

	/**
	 * Returns ORM_Iterator of all files
	 * 
	 * @author Jan Dubina
	 *
	 * @return Mysql_Result
	 */
	public function get_all_files($limit_from = 0, $limit_results = 50, $order_by = 'id', $order_by_direction = 'asc', $user_id, $filter)
	{
		// filter

		$where = "WHERE gam.aro_id = " . intval($user_id);
		
		if ($filter != '')
		{
			$where = "WHERE gam.aro_id = " . intval($user_id) . " AND  $filter";
		}

		return $this->db->query("
						SELECT * from
						(
							(
								SELECT 	f.id, f.name, f.size, f.mime, f.hash, f.file_category_id, fc.name AS category_name
								FROM 	file_categories_permissions fcp
								JOIN 	files f ON f.file_category_id = fcp.file_category_id
								JOIN 	aro_groups ag ON ag.id = fcp.aro_group_id
								JOIN 	aro_groups ag2 ON ag.lft <= ag2.lft AND ag.rgt >= ag2.rgt
								JOIN 	groups_aro_map gam ON gam.group_id = ag2.id
								JOIN	file_categories fc ON f.file_category_id = fc.id
								$where
							)
							UNION
							(
								SELECT  f.id, f.name, f.size, f.mime, f.hash, f.file_category_id, '' AS name
								FROM 	files_permissions fp
								JOIN 	aro_groups ag ON ag.id = fp.aro_group_id
								JOIN 	aro_groups ag2 ON ag.lft <= ag2.lft AND ag.rgt >= ag2.rgt
								JOIN 	groups_aro_map gam ON gam.group_id = ag2.id
								JOIN 	files f ON f.id = fp.file_id
								JOIN	file_categories fc ON f.file_category_id = fc.id
								$where
							)
						)
						f
						GROUP BY f.id
						ORDER BY f.$order_by $order_by_direction LIMIT " . intval($limit_from) . ", " . intval($limit_results) . "
						", $user_id, $user_id);
	}

	/**
	 * Returns True if path is created or false if there is a problem
	 * 
	 * @author Filip Miskarik
	 *
	 * @return bool
	 */
	public static function check_path($id, $file_category, $file_type = NULL)
	{
		if ($file_type != NULL)
		{
			if (is_dir(Config::get('files_basepath') . $file_category . '/' . $id . '/' . $file_type))
			{
				return true;
			}
			else if (!is_dir(Config::get('files_basepath') . $file_category . '/'))
			{
				mkdir(Config::get('files_basepath') . $file_category . '/', 0777);
				mkdir(Config::get('files_basepath') . $file_category . '/' . $id . '/', 0777);
				mkdir(Config::get('files_basepath') . $file_category . '/' . $id . '/' . $file_type, 0777);
				return true;
			}
			else if (!is_dir(Config::get('files_basepath') . $file_category . '/' . $id . '/'))
			{
				mkdir(Config::get('files_basepath') . $file_category . '/' . $id . '/', 0777);
				mkdir(Config::get('files_basepath') . $file_category . '/' . $id . '/' . $file_type, 0777);
				return true;
			}
			else if (!is_dir(Config::get('files_basepath') . $file_category . '/' . $id . '/' . $file_type))
			{
				mkdir(Config::get('files_basepath') . $file_category . '/' . $id . '/' . $file_type, 0777);
				return true;
			}
			else
			{
				return false;
			}
		}
		else
		{
			if (is_dir(Config::get('files_basepath') . $file_category . '/' . $id))
			{
				return true;
			}
			else if (!is_dir(Config::get('files_basepath') . $file_category . '/'))
			{
				mkdir(Config::get('files_basepath') . $file_category . '/', 0777);
				mkdir(Config::get('files_basepath') . $file_category . '/' . $id . '/', 0777);
				return true;
			}
			else if (!is_dir(Config::get('files_basepath') . $file_category . '/' . $id . '/'))
			{
				mkdir(Config::get('files_basepath') . $file_category . '/' . $id . '/', 0777);
				return true;
			}
			else
			{
				return false;
			}
		}
	}

	/**
	 * Function deleting record about files permission in database
	 * 
	 * @param integer $permission_id
	 * 
	 * @author Filip Miskarik
	 * 
	 */
	public function delete_permission($permission_id)
	{
		return $this->db->query("
						SELECT fp.file_id
						FROM files_permissions fp
						WHERE fp.id = ?
						UNION
						DELETE FROM files_permissions
						WHERE id = ?
						", $permission_id, $permission_id);
	}

}

?>