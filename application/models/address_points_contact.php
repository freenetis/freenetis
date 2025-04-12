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
 * Pivot table for connecting users and theirs contacts, also containts
 * whitelisted column for defining whitelist of contact in notification.
 * 
 * @package Model
 * 
 */

class Address_points_contact_Model extends Model{
	/**
	 * Funtion getting comment by id of contact
	 * 
	 * @param integer $contact_id
	 * @return Mysql_Result comment
	 * 
	 * @author Filip Miskarik
	 */
	public function get_comment($address_point_id, $contact_id) {
		$result = $this->db->query('
			SELECT comment 
			FROM address_points_contacts
			WHERE address_point_id = ? AND contact_id = ? 
			', $address_point_id, $contact_id)->current();
		
		return $result ? $result->comment : null;
	}
	
	/**
	 * Sets comment to contact
	 * 
	 * @param type $address_point_id
	 * @param type $contact_id
	 * @param type $comment
	 * @return type
	 * 
	 * @author Filip Miskarik
	 */
	public function set_comment_for_contact($address_point_id, $contact_id, $comment)
	{
		return $this->db->query("
			UPDATE address_points_contacts 
			SET comment = ? 
			WHERE contact_id = ? AND address_point_id = ?
			",$comment, $contact_id, $address_point_id);
	}

	/**
	 * Getting existing comment for contact on ap 
	 * 
	 * @param type address_point_id
	 * @param type $cnotact_id
	 * 
	 * @author Filip Miskarik
	 */
	public static function get_comment_ap($address_point_id, $contact_id)
	{
		$address_points_contact_model = new Address_points_contact_Model();
		return $comment = $address_points_contact_model->get_comment($address_point_id, $contact_id);
	}
}
