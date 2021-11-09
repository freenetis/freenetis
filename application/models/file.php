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
 * @property integer $file_id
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
 * @property integer $email_queue_id
 * @property File_category_Model $file_category
 * @property ORM_Iterator $aro_groups
 * @property Email_queue_Model $email_queue
 * @property ORM_Iterator $contracts
 * @property ORM_Iterator $address_points
 */
class File_Model extends ORM
{
	protected $belongs_to = array
	(
		'creator' => 'user',
		'file_category' => 'file_category',
		'email_queue'
	);

	protected $has_and_belongs_to_many = array
	(
		'files_permissions' => 'aro_groups',
		'address_points_files' => 'address_points'
	);
	
	// @todo check the name of this variable when ORM modification is finished
	protected $omitted_columns = array('data');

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

		if ($file_ids > 0)
		{
			return TRUE;
		}
		
		return False;
	}
	
	/**
	 * Function counting files to display
	 * Hides thumbnails!
	 * 
	 * @param integer $user_id
	 * @param string $filter
	 * 
	 * @return integer
	 * 
	 * @author Filip Miskarik
	 */

	public function count_all_files($user_id, $filter)
	{
		// filter
		$where = '';
		if ($filter != '' && is_numeric($user_id))
		{
			$where = "WHERE $filter";
		}

		$file_cat = new File_category_Model();

		$thumbnail_category = $file_cat->get_category_id($file_cat::T_IMAGE_THUMBNAILS);

		return $this->db->query("
			SELECT *
			FROM
				(
				SELECT f.id, f.name, f.size, f.mime, f.hash, f.file_category_id, fc.name AS category_name
				FROM file_categories_permissions fcp
				JOIN files f ON f.file_category_id = fcp.file_category_id
				JOIN aro_groups ag ON ag.id = fcp.aro_group_id
				JOIN aro_groups ag2 ON ag.lft <= ag2.lft AND ag.rgt >= ag2.rgt
				JOIN groups_aro_map gam ON gam.group_id = ag2.id
				JOIN file_categories fc ON fc.id = f.file_category_id
				WHERE gam.aro_id = ? AND f.file_category_id != ?

				UNION

				SELECT f.id, f.name, f.size, f.mime, f.hash, f.file_category_id, '' AS category_name
				FROM files f
				JOIN files_permissions fp ON fp.file_id = f.id
				JOIN aro_groups ag ON ag.id = fp.aro_group_id
				JOIN aro_groups ag2 ON ag.lft <= ag2.lft AND ag.rgt >= ag2.rgt
				JOIN groups_aro_map gam ON gam.group_id = ag2.id
				WHERE gam.aro_id = ? AND f.file_category_id != ?
				) as f
			$where
			GROUP BY id", array($user_id, $thumbnail_category, $user_id, $thumbnail_category))->count();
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
	public function get_permissions($file_id = NULL, $order_by = 'id', $order_by_direction = 'asc')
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
		if (empty($file_id) && !empty($this->id))
		{
			return file_get_contents($this->path);
		}

		if (!empty($file_id))
		{
			$file = new File_Model($file_id);
			
			return $file->path;
		}

		return false;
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
	// public function delete_unused_attachments()
	// {
	// 	$this->db->query("
	// 					DELETE files
	// 					FROM files
	// 					LEFT JOIN file_categories fc
	// 					ON fc.id = files.file_category_id
	// 					LEFT JOIN (
	// 						SELECT file_id, COUNT(email_queue_id) as emails_count
	// 						FROM email_queues_attachments
	// 						GROUP BY file_id
	// 					) eqa
	// 					ON eqa.file_id = files.id
	// 					WHERE fc.type = ? AND emails_count IS NULL
	// 			", File_category_Model::T_EMAIL_ATTACHMENT);
	// }

	/**
	 * Returns ORM_Iterator of all files
	 * Thumbnails are hidden
	 * 
	 * @author Jan Dubina
	 *
	 * @return Mysql_Result
	 */
	public function get_all_files($limit_from = 0, $limit_results = 50, $order_by = 'id', $order_by_direction = 'asc', $user_id, $filter)
	{
		// filter
		$where = '';

		if($filter != '')
		{
			$where = "WHERE $filter";
		}

		$file_cat = new File_category_Model();

		$thumbnail_category = $file_cat->get_category_id($file_cat::T_IMAGE_THUMBNAILS);

		return $this->db->query("
			SELECT f.*, apf.address as file_target
			FROM
			(
				(
					SELECT 	f.id, f.name, f.size, f.mime, f.hash, f.file_category_id
					FROM 	files f
					JOIN 	file_categories_permissions fcp ON f.file_category_id = fcp.file_category_id
					JOIN 	aro_groups ag ON ag.id = fcp.aro_group_id
					JOIN 	aro_groups ag2 ON ag.lft <= ag2.lft AND ag.rgt >= ag2.rgt
					JOIN 	groups_aro_map gam ON gam.group_id = ag2.id
					JOIN	file_categories fc ON f.file_category_id = fc.id
					WHERE gam.aro_id = ? AND f.file_category_id != ?
				)
				UNION
				(
					SELECT  f.id, f.name, f.size, f.mime, f.hash, f.file_category_id
					FROM 	files f
					JOIN 	files_permissions fp ON f.id = fp.file_id	
					JOIN 	aro_groups ag ON ag.id = fp.aro_group_id
					JOIN 	aro_groups ag2 ON ag.lft <= ag2.lft AND ag.rgt >= ag2.rgt
					JOIN 	groups_aro_map gam ON gam.group_id = ag2.id
					JOIN	file_categories fc ON f.file_category_id = fc.id
					WHERE gam.aro_id = ? AND f.file_category_id != ?
				)
			) as f
			NATURAL JOIN 
				(
					SELECT f.id, CONCAT(IF(s.street != '' AND s.street IS NOT NULL, s.street, t.quarter), ' ', ap.street_number, ', ', t.town) as address
					FROM files f
					JOIN address_points_files apf ON apf.file_id = f.id
					JOIN address_points ap ON ap.id = apf.address_point_id
					LEFT JOIN streets s ON s.id = ap.street_id
					LEFT JOIN towns t ON t.id = ap.town_id
				) apf 

			$where
			ORDER BY f.$order_by $order_by_direction LIMIT " . intval($limit_from) . ", " . intval($limit_results)
			, array($user_id, $thumbnail_category, $user_id, $thumbnail_category));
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
		if(!is_dir(Config::get('files_basepath')))
		{
			$folders = array_filter(explode('/', Config::get('files_basepath')));
			
			$actual = substr(Config::get('files_basepath'), 0,1) === '/' ? '/' : '';

			foreach($folders as $f)
			{
				$actual .= $f . '/';

				if(!is_dir($actual))
				{
					mkdir($actual, 0777);
				}
			}
		}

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

	// /**
	//  * Function deleting record about files permission in database
	//  * 
	//  * @param integer $permission_id
	//  * 
	//  * @author Filip Miskarik
	//  * 
	//  */
	// public function delete_permission($permission_id)
	// {
	// 	return $this->db->query("
	// 					SELECT fp.file_id
	// 					FROM files_permissions fp
	// 					WHERE fp.id = ?
	// 					UNION
	// 					DELETE FROM files_permissions
	// 					WHERE id = ?
	// 					", $permission_id, $permission_id);
	// }

	/**
	 * Function returns true if file path exists in database
	 * 
	 * @param string $file_path
	 * @return bool file exists
	 * @author Filip Miskarik
	 */
	public function file_path_exists($file_path)
	{
		$result = $this->db->query("
			SELECT path 
			FROM files
			WHERE path = ?
		", $file_path)->count();
		if($result)
		{
			return 1;
		}
		else 
		{
			return 0;
		}
	}
}

?>