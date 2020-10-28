<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is release under GPLv3 licence.
 * 
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 * 
 * More info about project can be found:
 * http://www.freenetis.org/
 * 
 */

/**
 * Teplates for creating of devices.
 * 
 * @author Ondrej Fibich
 * @package Model
 * 
 * @property int $id
 * @property int $enum_type_id
 * @property Enum_type_Model $enum_type
 * @property string $name
 * @property string $values
 * @property boolean $default
 * @property int $autobackup_type
 * @property ORM_Iterator $connection_requests
 */
class Device_template_Model extends ORM
{
	protected $belongs_to = array('enum_type');
	protected $has_many = array('connection_requests');
	
	/**
	 * Gets parsed value of current object
	 * 
	 * @return array|null 
	 */
	public function get_value()
	{
		if ($this->id)
		{
			return json_decode($this->values, TRUE);
		}
		return NULL;
	}

	/**
	 * Clears all autobackup_types
	 * 
	 */
	public function clear_all_backup_types()
	{
		return $this->db->query("
			UPDATE `device_templates`
			SET `autobackup_type` = NULL
		");
	}
	
	/**
	 * Gets all template
	 * 
	 * @return Mysql_Result
	 */
	public function get_all_templates()
	{
		return $this->db->query("
			SELECT dt.*, IFNULL(f.translated_term, e.value) AS enum_type_translated
			FROM device_templates dt
			LEFT JOIN enum_types e ON dt.enum_type_id = e.id
			LEFT JOIN translations f ON lang = ? AND e.value = f.original_term
			ORDER BY IFNULL(f.translated_term, e.value)
		", Config::get('lang'));
	}

	/**
	 * Set all template autobackup_type to NULL
	 * 
	 * @author Jakub Juracka
	 */
	public function delete_autobackup_setting()
	{
		return $this->db->query("
			UPDATE device_templates
			SET autobackup_type = NULL
			WHERE 1
		");
	}
	
}
