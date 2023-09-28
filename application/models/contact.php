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
 * Contact are user for user contacts, private contacts.
 * Each contact has it's type and value.
 * Phone contacts are connected to countries by pivo table.
 *
 * @author Ondrej Fibich
 * @package Model
 *
 * @property int $id
 * @property int $type
 * @property string $value
 * @property ORM_Iterator $countries
 * @property ORM_Iterator $users
 * @property ORM_Iterator $private_users_contacts
 * @property ORM_Iterator $phone_groups
 */
class Contact_Model extends ORM
{
	// type column constants from enum_types id
	const TYPE_ICQ = 18;
	const TYPE_JABBER = 19;
	const TYPE_EMAIL = 20;
	const TYPE_PHONE = 21;
	const TYPE_SKYPE = 22;
	const TYPE_MSN = 23;
	const TYPE_WEB = 25;

	protected $has_many = array
	(
		'phone_invoice_users',
		'private_users_contacts',
	);

	protected $has_and_belongs_to_many = array
	(
		'users_contacts' => 'users', 'countries',
		'phone_groups_contacts' => 'phone_groups'
	);

	/**
	 * Checks, if contact_type is valid
	 * 
	 * @param int $type
	 * 
	 * @return boolean
	 */
	public static function is_valid_type($type)
	{
		return $type === self::TYPE_EMAIL ||
			$type === self::TYPE_ICQ ||
			$type === self::TYPE_JABBER ||
			$type === self::TYPE_MSN ||
			$type === self::TYPE_PHONE ||
			$type === self::TYPE_SKYPE ||
			$type === self::TYPE_WEB;
	}

	/**
	 * Check if user own this contact
	 *
	 * @param integer $user_id
	 * @return boolean
	 */
	public function is_users_contact($user_id)
	{
		if (!$this->id)
		{
			return false;
		}

		return $this->db->query("
				SELECT COUNT(contact_id) AS count
				FROM users_contacts
				WHERE contact_id = ? AND user_id = ?
		", $this->id, $user_id)->current()->count;
	}

        
        /**
	 * Adding country <-> contact relation
	 *
	 * @param integer $country_id
	 * @param integer $contact_id
         * 
	 * @return boolean
	 */
        public function add_country($country_id, $contact_id)
        {
                return $this->db->insert('contacts_countries', array
                        (
                            'contact_id'    => $contact_id,
                            'country_id'    => $country_id
                        ));
        }
        
        
        
	/**
	 * Check if the given user own this contact and also whether the contact
	 * is an e-mail address with set up redirection from the inner mail.
	 *
	 * @param integer $user_id
	 * @return boolean
	 */
	public function is_user_redirected_email($user_id)
	{
		if (!$this->id || $this->type != self::TYPE_EMAIL)
		{
			return false;
		}

		return $this->db->query("
				SELECT COUNT(contact_id) AS count
				FROM users_contacts
				WHERE contact_id = ? AND user_id = ? AND mail_redirection = 1
		", $this->id, $user_id)->current()->count;
	}

	/**
	 * Set state of e-mail inner mail redirection.
	 *
	 * @param integer $user_id
	 * @param boolean $redirect IS redirection enabled?
	 */
	public function set_user_redirected_email($user_id, $redirect)
	{
		if ($this->id && $this->type == self::TYPE_EMAIL)
		{
			$this->db->query("
					UPDATE users_contacts
					SET mail_redirection = ?
					WHERE contact_id = ? AND user_id = ?
			", $redirect ? 1 : 0, $this->id, $user_id);
		}
	}

        /**
	 * Delete old emails and phones and add new
	 *
	 * @param integer $user_id
	 * @param array $emails
	 */
        public function update_contacts($user_id, $emails, $phones)
        {
                //Delete old emails and phones
                $this->db->query('DELETE FROM users_contacts WHERE user_id = ?', 
                        array($user_id));
                
                $user = new User_Model($user_id);
                
                $contact_model = new Contact_Model();
                
                //Add new
                foreach($emails as $email)
                {
                        if(trim($email) == '')
                                continue;
                    
                        $contact_model->clear();
                        
                        // search for contacts
			$contact_id = $contact_model->find_contact_id(
                                    Contact_Model::TYPE_EMAIL, $email
                                );
                        
                        if ($contact_id)
                        {
                                $contact_model = new Contact_Model($contact_id);
                                $contact_model->add($user);
                                $contact_model->save_throwable();
                        }
                        else
                        { // add whole contact
                                $contact_model->type = Contact_Model::TYPE_EMAIL;
                                $contact_model->value = $email;
                                $contact_model->save_throwable();

                                $contact_model->add($user);

                                $contact_model->save_throwable();
                        }
                }
                
                foreach($phones as $phone)
                {
                        $phone = trim($phone);
                    
                        if($phone == '')
                                continue;
                        
                        $countries = ORM::factory('country')->where('enabled', 1)->find_all();
                        $active_country = NULL;
                        
                        
                        //Set country id
                        foreach($countries as $c)
                        {
                                $len = strlen($c->country_code);
                                if(substr($phone, 0, $len) == $c->country_code || 
                                        substr($phone, 0, $len+1) == '+' . $c->country_code)
                                {
                                        $active_country = $c;
                                        $phone = ltrim(ltrim($phone, '+'), $c->country_code);
                                        break;
                                }
                        }
                        
                        if(!$active_country)
                        {
                                $active_country = new Country_Model(Settings::get('default_country'));
                        }
                    
                        $contact_model->clear();
                        
                        // search for contacts
			$contact_id = $contact_model->find_contact_id(
                                    Contact_Model::TYPE_PHONE, $phone
                                );
                        
                        if ($contact_id)
                        {
                                $contact_model = new Contact_Model($contact_id);
                                $contact_model->add($user);
                                $contact_model->save_throwable();
                        }
                        else
                        { // add whole contact
                                $contact_model->type = Contact_Model::TYPE_PHONE;
                                $contact_model->value = $phone;
                                $contact_model->save_throwable();

                                $contact_model->add($user);
                                $contact_model->add($active_country);

                                $contact_model->save_throwable();
                        }
                }
                
                return;
        }     
        
	/**
	 * Search for relation between users and countacts (users_contacts)
	 *
	 * @param integer $contact_id
	 * @return integer  Number of relation
	 */
	public function count_all_users_contacts_relation($contact_id = NULL)
	{
		if ($contact_id == NULL && $this)
		{
			$contact_id = $this->id;
		}

		return $this->db->query("
				SELECT COUNT(contact_id) AS count
				FROM users_contacts
				WHERE contact_id = ?
		", $contact_id)->current()->count;
	}

	/**
	 * Search for all relation between users and countacts (users_contacts, private_users_contacts)
	 *
	 * @return integer  Number of relation
	 */
	public function count_all_relation()
	{
		if (!$this->id)
		{
			return 0;
		}

		return $this->db->query("
				SELECT (
					(
						SELECT COUNT(contact_id)
						FROM users_contacts
						WHERE contact_id = ?
					) +
					(
						SELECT COUNT(contact_id)
						FROM private_users_contacts
						WHERE contact_id = ?
					) +
					(
						SELECT COUNT(contact_id)
						FROM phone_groups_contacts
						WHERE contact_id = ?
					)
				) AS count
		", $this->id, $this->id, $this->id)->current()->count;
	}

	/**
	 * Returns count of users contacts
	 *
	 * @param int $user_id
	 * @param int $type     Contacts type
	 * @return int
	 */
	public function count_all_users_contacts($user_id, $type = NULL)
	{
		return $this->db->query("
				SELECT COUNT(c.id) AS count
				FROM contacts c
				LEFT JOIN users_contacts u ON u.contact_id = c.id
				WHERE u.user_id = ?" . ($type ? " AND c.type = ?" : "") . "
				ORDER BY c.type
		", $user_id, $type)->current()->count;
	}

	/**
	 * Returns all user's contacts
         * 
	 *
	 * @param int $user_id
	 * @param int $type     Contacts type
	 * @return Mysql_Result
	 */
	public function find_all_users_contacts($user_id, $type = NULL)
	{
		$def_country_id = Settings::get('default_country');

		return $this->db->query("
				SELECT c.id, c.type, IF(n.country_code IS NULL OR n.id = $def_country_id, c.value,
					CONCAT(n.country_code, c.value)) AS value, u.user_id, u.verified
				FROM contacts c 
				LEFT JOIN users_contacts u ON u.contact_id = c.id 
				LEFT JOIN contacts_countries o ON o.contact_id = c.id 
				LEFT JOIN countries n ON n.id = o.country_id 
				WHERE u.user_id = ?" . ($type ? " AND c.type = ?" : "") . " 
				ORDER BY c.type, c.value
		", $user_id, $type);
	}

	/**
	 * Returns all private users contacts (id is from table private_users_contacts)
	 *
	 * @param int $user_id
	 * @return Mysql_Result
	 */
	public function find_all_private_users_contacts($user_id)
	{
		$def_country_id = Settings::get('default_country');

		return $this->db->query("
				SELECT IF(n.country_code IS NULL OR n.id = $def_country_id, c.value,
					CONCAT(n.country_code, c.value)) AS value,
					c.type, p.description, p.contact_id, p.id, p.user_id
				FROM contacts c
				LEFT JOIN private_users_contacts p ON p.contact_id = c.id
				LEFT JOIN contacts_countries o ON o.contact_id = c.id
				LEFT JOIN countries n ON n.id = o.country_id
				WHERE p.user_id = ? ORDER BY p.description
		", $user_id);
	}

	/**
	 * Find for contact id
	 *
	 * @param string $type   Type of contact
	 * @param string $value  Value of contact
	 * @param integer $country_id Country (optional)
	 * @return id or false if does't exists
	 */
	public function find_contact_id($type, $value, $country_id = NULL)
	{
		if ($country_id)
		{
			$query = $this->db->query("
					SELECT c.id
					FROM contacts c
					JOIN contacts_countries cc ON cc.contact_id = c.id
					WHERE c.type = ? AND c.value = ? AND cc.country_id = ?
			", $type, $value, $country_id);
		}
		else
		{
			$query = $this->db->query("
					SELECT c.id
					FROM contacts c
					WHERE c.type = ? AND c.value = ?
			", $type, $value);
		}

		return ($query->count() > 0) ? $query->current()->id : FALSE;
	}

	/**
	 * Find for contacts
	 *
	 * @param string $type   Type of contact
	 * @param string $value  Value of contact
	 * @return Mysql_Result
	 */
	public function find_contacts($type, $value)
	{
		return $this->db->query("
				SELECT c.*
				FROM contacts c
				WHERE c.type = ? AND c.value = ?
		", $type, $value);
	}

	/**
	 * Gets prefix of phone country code
	 *
	 * @author Ondřej Fibich
	 * @return string	Prefix or empty string
	 */
	public function get_phone_prefix()
	{
		if (!$this->id || $this->type != self::TYPE_PHONE)
		{
			return '';
		}

		foreach ($this->countries as $country)
		{
			return $country->country_code;
		}

		return '';
	}

}
