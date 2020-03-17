<?php

// defined('SYSPATH') or die('No direct script access.');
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
 * Permission model
 * 
 * @package Model
 * 
 * @author Filip Miskarik
 * 
 * @property integer $id
 * @property integer $file_category_id
 * @property integer $aro_group_id
 * $property integer $edit
 */
class File_categories_permission_Model extends ORM
{

		protected $belongs_to = array(
			'creator' => 'user',
			'$file_category' => 'file_category'
		);

		/**
		 * Returns file permissions
		 * 
		 * @param integer $file_id
		 * 
		 * @author Filip Miskarik
		 * 
		 * @return Mysql_Result|boolean
		 */
		public function get_permissions($file_id = null) {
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
						FROM files_categories_permissions fp
						JOIN aro_groups ag ON ag.id = fp.aro_group_id
						WHERE file_id =  ?
					", $file_id);
		}

		/**
		 * Returns file permissions
		 * 
		 * @param integer $file_id
		 * 
		 * @author Filip Miskarik
		 * 
		 * @return Mysql_Result|boolean
		 */
		public function is_permission_given($aro_group_id, $file_category_id) {
				$perm_count = $this->db->query("
						SELECT fcp.id 
						FROM file_categories_permissions fcp
						WHERE fcp.aro_group_id = ? AND fcp.file_category_id = ?
				",$aro_group_id, $file_category_id)->count();
				
				if($perm_count == 0)
				{
						return false;
				}
				else
				{
						return true;
				}
		}

}
