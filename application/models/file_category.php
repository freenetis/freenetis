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
 * File category model
 * 
 * @package Model
 * 
 * @author Jan Dubina
 * 
 * @property integer $id
 * @property string $name
 * @property integer $type
 * @property integer $file_category_id parent file category
 * @property File_category_Model $file_category
 * @property datetime $created
 * @property integer $creator_id
 * @property User_Model $creator
 * @property datetime $edited
 * @property ORM_Iterator $aro_groups
 */
class File_category_Model extends ORM
{
	protected $belongs_to = array
	(
		'creator' => 'user',
		'file_category' => 'file_category'
	);

	protected $has_and_belongs_to_many = array
	(
		'file_categories_permissions' => 'aro_groups'
	);

	
	
	const FILE = 1;

	/** ---- FILE CATEGORIES TYPES ---- */

	// Email attachment category
	const T_EMAIL_ATTACHMENT = 1;
	// Device photos category
	const T_DEVICE_PHOTOS = 2;
	// Email attachments constant
	const T_CONTRACT_SCANS = 3;
	// Contract scans
	const T_CONTRACT = 4;
	// Thumbnail category
	const T_IMAGE_THUMBNAILS = 5;
	// Tickets attachments
	const T_TICKET_ATTACHMENTS = 6;

	private $valid_types = array
	(
		self::T_EMAIL_ATTACHMENT,
		self::T_DEVICE_PHOTOS,
		self::T_CONTRACT_SCANS, 
		self::T_CONTRACT,
		self::T_IMAGE_THUMBNAILS,
		self::T_TICKET_ATTACHMENTS
	);

	private $enum_types = array
	(
		self::T_EMAIL_ATTACHMENT 	=> 'Email attachments',
		self::T_DEVICE_PHOTOS		=> 'Device photos',
		self::T_CONTRACT_SCANS		=> 'Contract scans',
		self::T_CONTRACT			=> 'Contracts',
		self::T_IMAGE_THUMBNAILS	=> 'Thumbnails',
		self::T_TICKET_ATTACHMENTS	=> 'Ticket attachments'
	);


	/**
	 * Returns enum type of file category
	 * 
	 * @param integer $type_id
	 * 
	 * @return string
	 * 
	 * @author Jakub Juračka
	 */
	public function get_enum_type($type_id = NULL)
	{
		if(!$type_id && $this)
		{
			$type_id = $this->type;
		}

		if(array_search($type_id, $this->valid_types) === False)
		{
			return '';
		}

		return __($this->enum_types[$type_id]);
	}

	/**
	 * Gets all enum types
	 */
	public function get_all_enum_types()
	{
		return $this->enum_types;
	}


	/**
	 * Gets file category id for given type
	 * 
	 * @param integer $type
	 * 
	 * @return null|integer
	 */
	public function get_category_id($type)
	{
		if(!in_array($type, $this->valid_types))
		{
			return NULL;
		}

		return $this->db->query(
			'SELECT id 
			FROM file_categories
			WHERE type = ?',
			array($type)
		)->current()->id;
	}


	/**
	 * Checks if member has permissions for viewing/editing file category
	 * 
	 * @param integer $file_category_id
	 * @param integer $user_id
	 * @param boolean $edit
	 * 
	 * @return bool
	 */
	public function has_access($file_category_id, $user_id, $edit)
	{
		$where_edit = '';

		if ($edit)
		{
			$where_edit = ' AND edit = 1';
		}

		// get aro groups with permissions for given file category
		$file_cat_groups = $this->db->query("
						SELECT id, lft, rgt 
						FROM 
						(
							SELECT aro_group_id, edit
							FROM file_categories_permissions
							WHERE file_category_id = ?$where_edit
						) fcp
						LEFT JOIN aro_groups ag 
						ON ag.id = fcp.aro_group_id
				", $file_category_id);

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

		$access = false;

		// check if there is any group with correct permission
		foreach ($user_groups as $ug)
		{
			foreach ($file_cat_groups as $fg)
			{
				if ($ug->lft >= $fg->lft && $ug->lft < $fg->rgt)
				{
					$access = true;
					break 2;
				}
			}
		}

		return $access;
	}

	/**
	 * Creates functions needed to query hierarchical structure of categories
	  */
	// private function create_functions()
	// {
	// 	//get subcategories
	// 	$this->db->query("DROP FUNCTION IF EXISTS get_subcategories;");
	// 	$this->db->query("
	// 		CREATE FUNCTION get_subcategories (cat_id INT) RETURNS TEXT CHARSET utf8
	// 		DETERMINISTIC
	// 		BEGIN
	// 			DECLARE result,queue,queue_children TEXT;
	// 			DECLARE queue_length,first_id INT;

	// 			SET result = '';
	// 			SET queue = cat_id;
	// 			SET queue_length = 1;

	// 			WHILE queue_length > 0 DO
	// 				SET first_id = FORMAT(queue,0);
					
	// 				IF queue_length = 1 THEN
	// 					SET queue = '';
	// 				ELSE
	// 					SET queue = SUBSTR(queue, LOCATE(',',queue) + 1);
	// 				END IF;
					
	// 				SET queue_length = queue_length - 1;

	// 				SELECT IFNULL(fc_ids, '') INTO queue_children
	// 				FROM (
	// 						SELECT GROUP_CONCAT(id) AS fc_ids
	// 						FROM file_categories
	// 						WHERE file_category_id = first_id AND type = ?
	// 				) fc;

	// 				IF LENGTH(queue_children) <> 0 THEN
	// 					IF LENGTH(result) = 0 THEN
	// 						SET result = queue_children;
	// 					ELSE
	// 						SET result = CONCAT(result,',',queue_children);
	// 					END IF;
						
	// 					IF LENGTH(queue) = 0 THEN
	// 						SET queue = queue_children;
	// 					ELSE
	// 						SET queue = CONCAT(queue,',',queue_children);
	// 					END IF;
						
	// 					SET queue_length = queue_length + LENGTH(queue_children) - 
	// 										LENGTH(REPLACE(queue_children,',','')) + 1;
	// 				END IF;
	// 			END WHILE;

	// 			RETURN result;
	// 		END
	// 	", self::FILE);

	// 	//get files in category
	// 	$this->db->query("DROP FUNCTION IF EXISTS get_files_in_category;");
	// 	$this->db->query("
	// 		CREATE FUNCTION get_files_in_category (cat_id INT) RETURNS TEXT CHARSET utf8
	// 		DETERMINISTIC
	// 		BEGIN
	// 			DECLARE result,queue,queue_children,files TEXT;
	// 			DECLARE queue_length,first_id INT;

	// 			SET result = '';
	// 			SET queue = cat_id;
	// 			SET queue_length = 1;

	// 			WHILE queue_length > 0 DO
	// 				SET first_id = FORMAT(queue,0);
					
	// 				IF queue_length = 1 THEN
	// 					SET queue = '';
	// 				ELSE
	// 					SET queue = SUBSTR(queue, LOCATE(',',queue) + 1);
	// 				END IF;
					
	// 				SET queue_length = queue_length - 1;

	// 				SELECT IFNULL(fc_ids, '') INTO queue_children
	// 				FROM (
	// 						SELECT GROUP_CONCAT(id) AS fc_ids
	// 						FROM file_categories
	// 						WHERE file_category_id = first_id AND type = ?
	// 				) fc;

	// 				SELECT IFNULL(f_ids, '') INTO files
	// 				FROM (
	// 						SELECT GROUP_CONCAT(id) AS f_ids
	// 						FROM files
	// 						WHERE file_category_id = first_id
	// 				) f;

	// 				IF LENGTH(files) <> 0 THEN
	// 					IF LENGTH(result) = 0 THEN
	// 						SET result = files;
	// 					ELSE
	// 						SET result = CONCAT(result,',',files);
	// 					END IF;
	// 				END IF;

	// 				IF LENGTH(queue_children) <> 0 THEN
	// 					IF LENGTH(queue) = 0 THEN
	// 						SET queue = queue_children;
	// 					ELSE
	// 						SET queue = CONCAT(queue,',',queue_children);
	// 					END IF;
						
	// 					SET queue_length = queue_length + LENGTH(queue_children) - 
	// 										LENGTH(REPLACE(queue_children,',','')) + 1;
	// 				END IF;
	// 			END WHILE;

	// 			RETURN result;
	// 		END
	// 	", self::FILE);
	// }

	/**
	 * Checks requirements for files and file categories
	 */
	// private function check_requirements()
	// {
	// 	if (!$this->function_exists('get_subcategories') ||
	// 			!$this->function_exists('get_files_in_category'))
	// 	{
	// 		$this->create_functions();
	// 	}
	// }

	/**
	 * Returns IDs of all subcategories (recursively) of given file category
	 * (replaces former DB function get_subcategories)
	 *
	 * @param integer $file_category_id
	 * @return array
	 */
	private function get_subcategory_ids($file_category_id)
	{
		$result = array();
		$queue = array(intval($file_category_id));

		while (count($queue))
		{
			$children = $this->db->query("
					SELECT id
					FROM file_categories
					WHERE file_category_id = ? AND type = ?
				", array_shift($queue), self::FILE);

			foreach ($children as $child)
			{
				if (!in_array($child->id, $result))
				{
					$result[] = $child->id;
					$queue[] = $child->id;
				}
			}
		}

		return $result;
	}

	/**
	 * Returns IDs of all files in given file category and its subcategories
	 * (replaces former DB function get_files_in_category)
	 *
	 * @param integer $file_category_id
	 * @return array
	 */
	private function get_file_ids_in_category($file_category_id)
	{
		$category_ids = $this->get_subcategory_ids($file_category_id);
		$category_ids[] = intval($file_category_id);

		$files = $this->db->query("
				SELECT id
				FROM files
				WHERE file_category_id IN (" . implode(',', array_map('intval', $category_ids)) . ")
			");

		$result = array();

		foreach ($files as $file)
		{
			$result[] = $file->id;
		}

		return $result;
	}

	/**
	 * Returns all subcategories for given file category
	 * 
	 * @param integer $file_category_id
	 * @return array
	 */
	public function get_all_categories($order_by = 'id', $order_by_direction = 'asc')
	{
		// only known columns can be used for sorting
		if (!$this->has_column($order_by))
		{
			$order_by = 'id';
		}

		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}

		return $this->db->query("
				SELECT id
				FROM file_categories 
				ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
				");
	}

	/**
	 * Returns subcategories for given file category (just direct descendant)
	 * 
	 * @param integer $file_category_id
	 * @return Mysql_Result
	 */
	public function get_categories($file_category_id = NULL)
	{
		$where = ' AND file_category_id ';

		if (!empty($file_category_id))
		{
			$where .= ' = ' . $file_category_id;
		}
		elseif (!empty($this->id))
		{
			$where .= ' = ' . $this->id;
		}
		else
		{
			$where .= ' IS NULL';
		}

		return $this->db->query("
					SELECT *
					FROM file_categories
					WHERE type = ?$where
					ORDER BY name ASC
				", self::FILE);
	}

	/**
	 * Returns all files in given file category
	 * 
	 * @param integer $file_category_id
	 * @return array
	 */
	public function get_all_files_in_category($file_category_id = NULL)
	{
		if (empty($file_category_id) && empty($this->id))
		{
			return $this->db->query("
						SELECT f.id, f.name, f.mime, f.size
						FROM files f
						LEFT JOIN file_categories fc
						ON fc.id = f.file_category_id
						WHERE fc.type = ?
						ORDER BY f.name
					", self::FILE)->as_array();
		}
		else
		{
			if (empty($file_category_id))
			{
				$file_category_id = $this->id;
			}

			$file_ids = implode(',', $this->get_file_ids_in_category($file_category_id));

			if (!empty($file_ids))
			{
				return $this->db->query("
							SELECT f.id, f.name, f.mime, f.size
							FROM files f
							WHERE f.id IN ($file_ids)
							ORDER BY f.name
						")->as_array();
			}
			else
			{
				return array();
			}
		}
	}

	/**
	 * Returns files in given file category (just direct descendant)
	 * 
	 * @param integer $file_category_id
	 * @return Mysql_Result
	 */
	public function get_files_in_category($file_category_id = NULL)
	{
		$where = 'WHERE f.file_category_id ';

		if (!empty($file_category_id))
		{
			$where .= ' = ' . $file_category_id;
		}
		elseif (!empty($this->id))
		{
			$where .= ' = ' . $this->id;
		}
		else
		{
			$where .= ' IS NULL';
		}

		return $this->db->query("
						SELECT f.id, f.name, f.mime, f.size
						FROM files f
						$where
						ORDER BY name ASC
					");
	}

	/**
	 * Returns count of subcategories in given file category
	 * 
	 * @param integer $file_category_id
	 * @param bool $hidden	if set to true returns all categories 
	 * 						including email atachments etc.
	 * @return integer
	 */
	public function count_all_categories($file_category_id = NULL)
	{
		if (empty($file_category_id) && empty($this->id))
		{
			return $this->db->query("
					SELECT COUNT(*) AS total
					FROM file_categories
				")->current()->total;
		}
		else
		{
			if (empty($file_category_id))
			{
				$file_category_id = $this->id;
			}

			return count($this->get_subcategory_ids($file_category_id));
		}
	}

	/**
	 * Returns file count in given file category
	 * 
	 * @param integer $file_category_id
	 * @param bool $hidden	if set to true counts of all files 
	 * 						including email atachments etc.
	 * @return integer
	 */
	public function count_all_files($file_category_id = NULL)
	{
		if (empty($file_category_id) && empty($this->id))
		{
			return $this->db->query("
						SELECT COUNT(*) AS total
						FROM files
					")->current()->total;
		}
		else
		{
			if (empty($file_category_id))
			{
				$file_category_id = $this->id;
			}

			return $this->db->query("
				SELECT COUNT(*) as count
				FROM files f
				JOIN file_categories fc ON fc.id = f.file_category_id
				WHERE fc.id = ? 
						", $file_category_id)->current()->count;
		}
	}

	/**
	 * Returns file category size (size of all files in category)
	 * 
	 * @param integer $file_category_id
	 * @param bool $hidden	if set to true function returns size of all files 
	 * 						including email atachments etc.
	 * @return integer
	 */
	public function get_category_size($file_category_id = NULL, $hidden = false)
	{
		if (empty($file_category_id) && empty($this->id))
		{
			if (!$hidden)
			{
				return $this->db->query("
							SELECT SUM(size) AS total_size
							FROM files f
							LEFT JOIN file_categories fc
							ON fc.id = f.file_category_id
							WHERE fc.type = ? OR f.file_category_id IS NULL
						", self::FILE)->current()->total_size;
			}
			else
			{
				return $this->db->query("
							SELECT SUM(size) AS total_size
							FROM files
						")->current()->total_size;
			}
		}
		else
		{
			if (empty($file_category_id))
			{
				$file_category_id = $this->id;
			}

			$file_ids = implode(',', $this->get_file_ids_in_category($file_category_id));

			if (!empty($file_ids))
			{
				return $this->db->query("
						SELECT SUM(size) AS total_size
						FROM files
						WHERE id IN ($file_ids);
					")->current()->total_size;
			}
			else
			{
				return 0;
			}
		}
	}

	/**
	 * Returns file category permissions
	 * 
	 * @param integer $file_category_id
	 * @return Mysql_Result|false
	 */
	public function get_permissions($file_category_id = NULL, $order_by = 'id', $order_by_direction = 'asc')
	{
		if (empty($file_category_id) && empty($this->id))
		{
			return false;
		}

		if (empty($file_category_id))
		{
			$file_category_id = $this->id;
		}

		// only known columns can be used for sorting
		if (!in_array($order_by, array('id', 'name', 'aro_group_id', 'edit')))
		{
			$order_by = 'id';
		}

		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}

		return $this->db->query("
							SELECT ag.name, fcp.aro_group_id, fcp.edit, fcp.id
							FROM file_categories_permissions fcp
							JOIN aro_groups ag ON ag.id = fcp.aro_group_id
							WHERE file_category_id = ?
							ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
						", $file_category_id);
	}

	/**
	 * Edit file category permissions for aro_group
	 * 
	 * @param integer $aro_group_id
	 * @param boolean $edit
	 */
	public function edit_group_permissions($aro_group_id, $edit)
	{
		if (!empty($this->id))
		{
			$this->db->query("
					UPDATE file_categories_permissions
					SET edit = ?
					WHERE file_category_id = ? AND aro_group_id = ?
			", $edit ? 1 : 0, $this->id, $aro_group_id);
		}
	}

	/**
	 * Returns array with file category ids that user has edit permission to
	 * 
	 * @param integer $user_id
	 * @return array
	 */
	public function get_file_category_ids_with_edit_permissions($user_id = null)
	{
		$return_arr = array();

		if (empty($user_id))
		{
			return $return_arr;
		}

		// get aro groups with edit permissions for all file categories
		$file_cat_groups = $this->db->query("
						SELECT file_category_id, aro_group_id, lft, rgt 
						FROM file_categories_permissions fcp
						LEFT JOIN aro_groups ag 
						ON ag.id = fcp.aro_group_id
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

		// find all file categories that user has edit permissions to
		foreach ($user_groups as $ug)
		{
			foreach ($file_cat_groups as $fcg)
			{
				if (!in_array($fcg->file_category_id, $return_arr) &&
						$ug->lft >= $fcg->lft && $ug->lft < $fcg->rgt)
				{
					$return_arr[$fcg->file_category_id] = $fcg->file_category_id;
				}
			}
		}

		return $return_arr;
	}
}

?>
