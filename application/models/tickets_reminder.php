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
 * Ticket reminder model. Saves info about planned ticket notifications on agreed date.
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $ticket_id
 * @property Ticket_Model $ticket
 * @property integer $user_id
 * @property User_Model $user
 * @property integer $minutes
 * @property integer $hours
 * @property integer $days
 * @property string $state
 * @property boolean $self_created
 * @property string $create_date
 * @property string $update_date
 */

class Tickets_reminder_Model extends ORM
{   
	/**
	 * DB links 
	 */    
	protected $belongs_to = array
	(
		'user', 
		'ticket'
	);

	/**
	 * Self-created state
	 */
	const NO = 0;
	const YES = 1;

	/**
	 * Reminder states
	 */
	const STATE_PENDING = 1;
	const STATE_DONE = 2;
	const STATE_ERROR = 3;

	/**
	 * The default ORM jsonSerialize() only exposes this model's own
	 * columns - the new frontend renders the technician's name itself
	 * (mirroring callback::user_field()'s User_Model lookup), so the
	 * relation needs to be attached explicitly here.
	 *
	 * @return array
	 */
	public function jsonSerialize() : mixed
	{
		return $this->as_array() + [
			'user' => $this->user,
		];
	}

	/**
	 * Removes all managable reminders for given ticket and user
	 * Model situation:
	 * - User 1 (with id 1) set reminder for all technicians, e.g. ids 1,2,3,4
	 * - User 2 changes reminder with different settings just for himself
	 * - Now, User 1 wants to disable all reminders for given ticket, but user 1 can now manage just 
	 *   reminders for himself and users 3 and 4. User 2 is self-created and thus protected.
	 */
	public function remove_managable_reminders($ticket_id, $user_id)
	{
		$this->db->query('
			DELETE
			FROM tickets_reminders
			WHERE ticket_id = ? AND (user_id = ? OR (
				self_created = ?
			))
		', array($ticket_id, $user_id, self::NO));
	}

	/**
	 * Returns all managable reminders grouped by minutes/hours/days
	 * 
	 * @param int $ticket_id
	 * @param int $user_id
	 */
	public function get_grouped_managable_reminders($ticket_id, $user_id)
	{
		$own = $this->db->query('
			SELECT *
			FROM tickets_reminders
			WHERE ticket_id = ? AND user_id = ? 
		', array($ticket_id, $user_id));

		$other = $this->db->query('
			SELECT *
			FROM tickets_reminders
			WHERE ticket_id = ? AND user_id != ? AND
				self_created = ? 
		', array($ticket_id, $user_id, self::NO));

		$result = array
		(
			'in_agreed_date' => null,
			'in_minutes' => null,
			'in_hours' => null,
			'in_days' => null
		);

		foreach($own as $el)
		{
			if($el->minutes == 0 && $el->hours == 0 && $el->days == 0)
			{
				$result['in_agreed_date'] = true;
			}
			else if($el->minutes)
			{
				$result['in_minutes'] = $el->minutes;
			}
			else if($el->hours)
			{
				$result['in_hours'] = $el->hours;
			}
			else if($el->days)
			{
				$result['in_days'] = $el->days;
			}
		}

		foreach($other as $el)
		{
			if($result['in_agreed_date'] == null && $el->minutes == 0 && $el->hours == 0 && $el->days == 0)
			{
				$result['in_agreed_date'] = true;
			}
			else if($result['in_minutes'] == null && $el->minutes)
			{
				$result['in_minutes'] = $el->minutes;
			}
			else if($result['in_hours'] == null && $el->hours)
			{
				$result['in_hours'] = $el->hours;
			}
			else if($result['in_days'] == null && $el->days)
			{
				$result['in_days'] = $el->days;
			}
		}

		return $result;
	}

	/**
	 * Removes all reminders for given ticket
	 * 
	 * @param integer $ticket_id
	 */
	public function remove_all_reminders($ticket_id)
	{
		$this->db->query('
			DELETE
			FROM tickets_reminders
			WHERE ticket_id = ?
		', array($ticket_id));
	}

	/**
	 * Get all users with self-created reminder for given ticket
	 * 
	 * @param int $ticket_id
	 */
	public function get_self_created_reminders($ticket_id)
	{
		return $this->db->query('
			SELECT *
			FROM tickets_reminders
			WHERE ticket_id = ? AND self_created = ?
		', array($ticket_id, self::YES));
	}

	/**
	 * Returns all ticket assigned reminders
	 * 
	 * @param int $ticket_id
	 */
	public function get_all_ticket_reminders($ticket_id)
	{
		return $this->where('ticket_id', $ticket_id)->find_all();
	}

	/**
	 * Returns all reminders, which should be fired now
	 * 
	 */
	public function get_tickets_to_remind($reference_timestamp, $max_delay_minutes = 5)
	{
		$reference_timestamp = (int) $reference_timestamp;
		$max_delay_minutes = (int) $max_delay_minutes;

		$from = date('Y-m-d H:i', $reference_timestamp - $max_delay_minutes*60);
		$to = date('Y-m-d H:i', $reference_timestamp+60);

		return $this->db->query('
			SELECT DISTINCT * 
			FROM (
				SELECT tr.* 
				FROM `tickets_reminders` tr
				JOIN tickets t ON t.id = tr.ticket_id AND tr.minutes IS NOT NULL AND tr.hours IS NULL
				WHERE DATE_ADD(t.agreed_date, INTERVAL -tr.minutes minute) BETWEEN ? AND ?

				UNION 

				SELECT tr.* 
				FROM `tickets_reminders` tr
				JOIN tickets t ON t.id = tr.ticket_id AND tr.hours IS NOT NULL AND tr.minutes IS NULL
				WHERE DATE_ADD(t.agreed_date, INTERVAL -tr.hours hour) BETWEEN ? AND ?

				UNION 

				SELECT tr.* 
				FROM `tickets_reminders` tr
				JOIN tickets t ON t.id = tr.ticket_id AND tr.days IS NOT NULL AND tr.minutes IS NULL
				WHERE DATE_ADD(t.agreed_date, INTERVAL -tr.days day) BETWEEN ? AND ?

				UNION 

				SELECT tr.* 
				FROM `tickets_reminders` tr
				JOIN tickets t ON t.id = tr.ticket_id AND tr.days = 0 AND tr.minutes = 0 AND tr.hours = 0
				WHERE t.agreed_date BETWEEN ? AND ?
			) as t
			 WHERE state = ?
		', array(
			$from, $to,
			$from, $to,
			$from, $to,
			$from, $to,
			self::STATE_PENDING));
	}
}   