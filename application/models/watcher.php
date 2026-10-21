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
 * Watchers
 * 
 * @author Michal Kliment
 * @package Model
 * 
 * @property integer $aro_id
 * @property integer $aro_type
 * @property integer $type
 * @property integer $fk_id
 */
class Watcher_Model extends ORM
{
	/** ARO TYPES */
	const ARO_USER = 1;
	const ARO_GROUP = 2;

	/**
	 * Item's type to watch
	 */
	const WORK			= 1;
	const WORK_REPORT	= 2;
	const REQUEST		= 3;
	const TICKET 		= 4;
	
	// types
	private static $types = array
	(
		self::WORK			=> 'Work',
		self::WORK_REPORT	=> 'Work report',
		self::REQUEST		=> 'Request',
		self::TICKET		=> 'Ticket'
	);

	/** TICKET WATCHING TYPES */
	const TICKET_NEW 			= 1;
	const TICKET_EDIT 			= 2;
	const TICKET_ADD_COMMENT 	= 3;

	private $ticket_types_enum = array
	(
		self::TICKET_NEW => 'Adding new ticket',
		self::TICKET_EDIT => 'Ticket editation',
		self::TICKET_ADD_COMMENT => 'Adding comment to the ticket'
	);

	/**
	 * Returns all ticket watching types
	 */
	public function get_all_ticket_watching_types()
	{
		return array_map('__', $this->ticket_types_enum);
	}
	
	/**
	 * Returns all watchers of object
	 * 
	 * @author Michal Kliment
	 * @param integer $type
	 * @param integer $fk_id
	 * @param boolean $include_groups
	 * 
	 * @return array
	 */
	public function get_watchers_by_object($type, $fk_id, $include_groups = True)
	{
		if($include_groups)
		{
			$result = $this->db->query("
				SELECT DISTINCT *
				FROM
					(
					SELECT w.aro_id as user_id
					FROM watchers w
					WHERE w.type = ? AND w.fk_id = ? AND w.aro_type = ?

					UNION

					SELECT u.id as user_id
					FROM watchers w
					JOIN groups_aro_map gam ON gam.group_id = w.aro_id
					JOIN users u ON u.id = gam.aro_id
					WHERE w.type = ? AND w.fk_id = ? AND w.aro_type = ?
					) as tab

				", array
				(
					$type, 
					$fk_id, 
					self::ARO_USER,
					$type,
					$fk_id,
					self::ARO_GROUP
				));
		}
		else
		{
			$result = $this->db->query("
				SELECT w.id, u.id as user_id
				FROM watchers w
				JOIN users u ON u.id = w.aro_id
				WHERE w.type = ? AND w.fk_id = ? AND w.aro_type = ?
				", array
				(
					$type, 
					$fk_id, 
					self::ARO_USER
				));
		}
		
		if ($result)
		{
			return arr::from_objects($result, 'user_id');
		}
		else
		{
			return array();
		}
	}
	
	/**
	 * Add watchers to object
	 * 
	 * @param array $watchers
	 * @param integer $type
	 * @param integer $fk_id
	 * @throws Exception
	 */
	public function add_watchers_to_object($watchers, $type, $fk_id)
	{
		if (!array_key_exists($type, self::$types))
		{
			throw new Exception('Unknown object type to watch');
		}
		
		$values = array();
		
		foreach ($watchers as $watcher)
		{
			$values[] = '('.intval($watcher).', '. self::ARO_USER .', '.$type.', '.$fk_id.')';
		}
		
		if (count($values))
		{
			$this->db->query("
				INSERT INTO watchers (aro_id, aro_type, type, fk_id)
				VALUES
				".implode(", ", $values)."
			");
		}
	}

	/**
	 * Adds group of watcher to object
	 * 
	 * @param integer $aro_group_id
	 * @param integer $type
	 * @param integer $fk_id
	 * 
	 */
	public function add_group_to_object($aro_group_id, $type, $fk_id)
	{
		if (!$aro_group_id)
			return;

		$this->db->query("
			INSERT INTO watchers (aro_id, aro_type, type, fk_id)
			VALUES (?, ?, ?, ?)
		", array
		(
			intval($aro_group_id),
			self::ARO_GROUP,
			intval($type),
			intval($fk_id)
		));
	}

	
	/**
	 * Delete watchers from object
	 * 
	 * @author Michal Kliment
	 * @param integer $type
	 * @param integer $fk_id
	 * @return type
	 */
	public function delete_watchers_by_object($type, $fk_id)
	{
		return $this->db->query("
			DELETE FROM watchers
			WHERE type = ? AND fk_id = ?
		", array($type, $fk_id));
	}

	/**
	 * Delets watchere for given object
	 * 
	 * @param integer $aro_id
	 * @param integer $aro_type
	 * @param integer $type
	 * @param integer $fk_id
	 * 
	 */
	public function delete_watcher_by_object($aro_id, $aro_type, $type, $fk_id)
	{
		return $this->db->query("
			DELETE FROM watchers
			WHERE aro_id = ? AND aro_type = ? AND type = ? AND fk_id = ?
		", array($aro_id, $aro_type, $type, $fk_id));
	}

	/**
	 * Delets all watchers for given aro user/group
	 * 
	 * @param integer $aro_id
	 * @param integer $aro_type
	 * 
	 */
	public function delete_watchers_by_aro($aro_id, $aro_type, $type)
	{
		return $this->db->query("
			DELETE FROM watchers
			WHERE aro_id = ? AND aro_type = ? AND type = ?
		", array($aro_id, $aro_type, $type));
	}


	/**
	 * Checks if watcher is already set
	 * 
	 * @param integer $aro_id
	 * @param integer $aro_group_id
	 * @param integer $type
	 * @param integer $fk_id
	 * 
	 * @return boolean
	 */
	public function is_set_watcher($aro_id, $aro_type, $type, $fk_id)
	{
		$w = $this->where(array
		(
			'aro_id'	=> $aro_id,
			'aro_type'	=> $aro_type,
			'type'		=> $type,
			'fk_id'		=> $fk_id
		))
		->find();

		if(!$w->id)
		{
			return False;
		}

		return True;
	}

	/**
	 * Sends messages to users, who has set watcher to given object
	 * 
	 * @param integer $type
	 * @param integer $fk_id
	 * @param string $subject
	 * @param Message_model $message
	 * @param array $data
	 * @param boolean $include_groups - Flag that indicates, if message should be send to users, who have set watcher by aro_group
	*/
	public function send_messages_by_object($type, $fk_id, $subject, $message, $data = array(), $include_groups = False)
	{
		// Get users
		$watchers = $this->get_watchers_by_object($type, $fk_id, $include_groups);
		
		// Check message is valid
		if (!isset($message) || !is_object($message) || !test::object_has_attribute($message, 'email_text'))
		{
			return false;
		}

		$array_loader = new Twig\Loader\ArrayLoader(['index' => $message->email_text]);
		$loader = new Twig\Loader\ChainLoader([$array_loader]);
		$twig = new Twig\Environment($loader);

		$text = htmlspecialchars_decode($twig->render('index', $data));

		// Send internal messages
		foreach($watchers as $user_id)
		{
			Mail_message_Model::create(
				User_Model::ASSOCIATION, $user_id,
				htmlspecialchars($subject),
				$text
			);
		}
	}
}
