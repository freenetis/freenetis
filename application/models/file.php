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
 * File model
 * 
 * @package Model
 * 
 * @author Jan Dubina
 * 
 * @property integer $id
 * @property string $name
 * @property string $description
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
	protected $belongs_to = array(
									'creator' => 'user', 
									'$file_category' => 'file_category'
	);
	
	protected $has_and_belongs_to_many = array
	(
		'files_permissions' => 'aro_groups',
		'email_queues_attachments' => 'email_queues',
		'contracts_scans' => 'contracts'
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
			$where_edit = ' AND edit = 1';
		
		// get aro groups with permissions for given file
		$file_groups = $this->db->query("
						SELECT id, lft, rgt 
						FROM 
						(
							SELECT aro_group_id, edit
							FROM files_permissions
							WHERE file_id = ?$where_edit
						) fp
						LEFT JOIN aro_groups ag 
						ON ag.id = fp.aro_group_id
				", $file_id);
				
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
			foreach ($file_groups as $fg)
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
	 * Edit file permissions for aro_group.
	 * 
	 * @param integer $aro_group_id
	 * @param boolean $edit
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
	public function get_permissions($file_id = null)
	{
		if (empty($file_id) && empty($this->id))
			return false;
		
		if (empty($file_id))
			$file_id = $this->id;
		
		return $this->db->query("
							SELECT *
							FROM files_permissions
							WHERE file_id = ?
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
			return false;
		
		if (empty($file_id))
			$file_id = $this->id;
		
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
			return $return_arr;
		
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
	 * 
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
	public function get_all_files($category_type = File_category_Model::FILE)
	{
		// query
		return $this->db->query("
				SELECT f.id, f.name, f.description, mime, size, hash, 
					fc.name AS category_name, 1 AS edit
				FROM files f
				LEFT JOIN file_categories fc
				ON f.file_category_id = fc.id
				WHERE fc.type = ?
			", $category_type);
	}

        
    public function get_all_files_for_export()
	{
		return $this->db->query("
			SELECT
				f.id,
				CONCAT(
					i.invoice_nr,
					'_',
					REPLACE(REPLACE(f.created, ' ', '_'), ':', '-'),
					'.pdf'
				) AS file_name,
				i.member_id
			FROM invoices i
			JOIN email_queues_invoices ei ON ei.invoice_id = i.id
			JOIN email_queues_attachments ea ON ea.email_queue_id = ei.email_queue_id
			JOIN files f ON ea.file_id = f.id AND f.data IS NOT NULL
		");
	}
        
        /**
	 * Returns True if path is created or false if there is a problem
	 * 
	 * @author Filip Miskarik
         * 
         * @param int $member_id
         * @param string $file_type
	 *
	 * @return bool
	 */

        public static function check_path($member_id, $file_type)
        {
                if(is_dir('media/upload/members/'.$member_id.'/'.$file_type))
                {
                        return true;
                }
                else if( ! is_dir('media/upload/members/'))
                {
                         mkdir('media/upload/members/', 0777);
                         mkdir('media/upload/members/'.$member_id.'/', 0777);
                         mkdir('media/upload/members/'.$member_id.'/'.$file_type, 0777);
                         return true;
                }
                
                else if( ! is_dir('media/upload/members/'.$member_id.'/'))
                {
                        mkdir('media/upload/members/'.$member_id.'/', 0777);
                        mkdir('media/upload/members/'.$member_id.'/'.$file_type, 0777);
                        return true;
                }
                
                else if( ! is_dir('media/upload/members/'.$member_id.'/'.$file_type))
                {
                        mkdir('media/upload/members/'.$member_id.'/'.$file_type, 0777);
                        return true;
                }
                else
                {
                    return false;
                }
        }
}    
?>
