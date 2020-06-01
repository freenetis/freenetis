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
		$res = $this->db->query('
			SELECT comment 
			FROM address_points_contacts
			WHERE address_point_id = ? AND contact_id = ? 
			', $address_point_id, $contact_id)->current();

		if($res)
		{
			return $res->comment;
		}

		return null;
	}
	
	/**
	 * Sets comment to contact
	 * 
	 * @param int $address_point_id
	 * @param int $contact_id
	 * @param string $comment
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
}