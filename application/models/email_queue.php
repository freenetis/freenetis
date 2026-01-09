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
 * Email que represents que of unsended emails and list of sended emails.
 * 
 * @author Michal Kliment
 * @package Model
 * 
 * @property integer $id
 * @property string $message_id
 * @property string $prev_email_queue_id
 * @property Email_queue_Model $prev_email_queue
 * @property string $from
 * @property string $from_name
 * @property string $to
 * @property string $to_name
 * @property string $subject
 * @property string $body
 * @property string $body_plain_text
 * @property integer $state
 * @property timestamp $access_time
 * @property string $create_date
 * @property string $hash
 * @property File_Model[] $files
 * @property Ticket_Model[] $tickets
 */
class Email_queue_Model	extends ORM
{
	/**
	 * New e-mail in queue
	 */
	const STATE_NEW		= 0;
	
	/**
	 * Successfully sent e-mail
	 */
	const STATE_OK		= 1;
	
	/**
	 * Unsuccessfully sent e-mail, almost same as new
	 */
	const STATE_FAIL	= 2;
	
	/**
	 * E-mail has been read by recipient
	 */
	const STATE_READ	= 3;
	
	/**
	 * Received e-mail 
	 */
	const STATE_RECEIVED	= 4;
	
	protected $belongs_to = array
	(
		'prev_email_queue' => 'email_queue',
	);

	protected $has_many = array
	(
		'files',
		'tickets'
	);

	/**
	 * Returns current email queue, by default 10 e-mails to send
	 * 
	 * @author Michal Kliment
	 * @param integer $count
	 * @return Mysql_Result
	 */
	public function get_current_queue($count = 10)
	{		
		return $this
			->in('state',
				array(
					self::STATE_NEW,
					self::STATE_FAIL
				)
			)
			->orderby('access_time')
			->limit($count,0)
			->find_all();
	}
	
	/**
	 * Returns all sent e-mails
	 * 
	 * @author Michal Kliment
	 * @param integer $limit_from
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $filter_sql
	 * @return Mysql_Result 
	 */
	public function get_all_sent_emails(
			$limit_from = 0, $limit_results = 50,
			$order_by = 'id', $order_by_direction = 'ASC', $filter_sql='')
	{
		// args
		$args = array(Contact_Model::TYPE_EMAIL, Contact_Model::TYPE_EMAIL, self::STATE_OK, self::STATE_READ);
		
		// sql body
		$body = "SELECT eq.id, eq.from, eq.to, eq.subject, eq.state, eq.access_time,
					fuc.user_id AS from_user_id,
					CONCAT(fu.name,' ',fu.surname) AS from_user_name,
					tuc.user_id AS to_user_id,
					CONCAT(tu.name,' ',tu.surname) AS to_user_name
				FROM email_queues eq
				LEFT JOIN contacts fc ON eq.from = fc.value AND fc.type = ?
				LEFT JOIN users_contacts fuc ON fc.id = fuc.contact_id
				LEFT JOIN users fu ON fuc.user_id = fu.id
				LEFT JOIN contacts tc ON eq.to = tc.value AND tc.type = ?
				LEFT JOIN users_contacts tuc ON tc.id = tuc.contact_id
				LEFT JOIN users tu ON tuc.user_id = tu.id
				WHERE eq.state = ? OR eq.state = ? ";
		
		// filter
		if (empty($filter_sql))
		{
			return $this->db->query("
				$body
				GROUP BY eq.id
				ORDER BY ".$this->db->escape_column($order_by)." $order_by_direction
				LIMIT " . intval($limit_from) . "," . intval($limit_results) . "
			", $args);
		}
		else
		{
			return $this->db->query("
				$body
				HAVING $filter_sql
				ORDER BY ".$this->db->escape_column($order_by)." $order_by_direction
				LIMIT " . intval($limit_from) . "," . intval($limit_results) . "
			", $args);
		}
	}
	
	/**
	 * Counts all sent e-mails
	 * 
	 * @author Michal Kliment
	 * @param string $filter_sql
	 * @return integer 
	 */
	public function count_all_sent_emails($filter_sql='')
	{
		if (empty($filter_sql))
		{
			return  $this->db->query("
				SELECT COUNT(*) AS total
				FROM email_queues eq
				WHERE eq.state = ? OR eq.state = ? 
			", self::STATE_OK, self::STATE_READ)->current()->total;
		}
		
		// filter
		$where = "";
		if ($filter_sql != '')
			$where = "WHERE $filter_sql";

		return $this->db->query("
			SELECT COUNT(eq.id) as count
			FROM
			(
				SELECT eq.id, eq.from, eq.to, eq.subject, eq.state, eq.access_time,
					fuc.user_id AS from_user_id,
					CONCAT(fu.name,' ',fu.surname) AS from_user_name,
					tuc.user_id AS to_user_id,
					CONCAT(tu.name,' ',tu.surname) AS to_user_name
				FROM email_queues eq
				LEFT JOIN contacts fc ON eq.from = fc.value AND fc.type = ?
				LEFT JOIN users_contacts fuc ON fc.id = fuc.contact_id
				LEFT JOIN users fu ON fuc.user_id = fu.id
				LEFT JOIN contacts tc ON eq.to = tc.value AND tc.type = ?
				LEFT JOIN users_contacts tuc ON tc.id = tuc.contact_id
				LEFT JOIN users tu ON tuc.user_id = tu.id
				WHERE eq.state = ? OR eq.state = ?
			) eq
			$where
		", array
		(
			Contact_Model::TYPE_EMAIL, Contact_Model::TYPE_EMAIL,
			self::STATE_OK, self::STATE_READ
		))->current()->count;
	}
	
	/**
	 * Returns all sent e-mails for export
	 * 
	 * @param string $filter_sql
	 * @return Mysql_Result
	 */
	public function get_all_sent_emails_for_export($filter_sql = '')
	{
		// filter
		$having = '';
		if (!empty($filter_sql))
			$having = "HAVING $filter_sql";
		
		return $this->db->query("
			SELECT eq.id,
				CONCAT(eq.from, ' (', IFNULL(CONCAT(from_user_id, ' - ', from_user_name),'-'), ')') AS sender,
				CONCAT(eq.to, ' (', IFNULL(CONCAT(to_user_id, ' - ', to_user_name),'-'), ')') AS receiver,
				eq.access_time AS sended,
				eq.subject,
				eq.body AS message
			FROM
			(
				SELECT eq.*, fuc.user_id AS from_user_id,
					CONCAT(fu.name,' ',fu.surname) AS from_user_name,
					tuc.user_id AS to_user_id,
					CONCAT(tu.name,' ',tu.surname) AS to_user_name
				FROM email_queues eq
				LEFT JOIN contacts fc ON eq.from = fc.value AND fc.type = ?
				LEFT JOIN users_contacts fuc ON fc.id = fuc.contact_id
				LEFT JOIN users fu ON fuc.user_id = fu.id
				LEFT JOIN contacts tc ON eq.to = tc.value AND tc.type = ?
				LEFT JOIN users_contacts tuc ON tc.id = tuc.contact_id
				LEFT JOIN users tu ON tuc.user_id = tu.id
				WHERE eq.state = ? OR eq.state = ?
				$having
			) eq
		", Contact_Model::TYPE_EMAIL, Contact_Model::TYPE_EMAIL, self::STATE_OK, self::STATE_READ);
	}
	
	/**
	 * Returns all sent e-mails for export
	 * 
	 * @param string $filter_sql
	 * @return Mysql_Result
	 */
	public function delete_sent_emails($filter_sql = '')
	{
		// filter
		$having = '';
		if (!empty($filter_sql))
			$having = "HAVING $filter_sql";
		
		// cannot select from deleted table, so.. two step function
		$ids = $this->db->query("
			SELECT eq.*, fuc.user_id AS from_user_id,
				CONCAT(fu.name,' ',fu.surname) AS from_user_name,
				tuc.user_id AS to_user_id,
				CONCAT(tu.name,' ',tu.surname) AS to_user_name
			FROM email_queues eq
			LEFT JOIN contacts fc ON eq.from = fc.value AND fc.type = ?
			LEFT JOIN users_contacts fuc ON fc.id = fuc.contact_id
			LEFT JOIN users fu ON fuc.user_id = fu.id
			LEFT JOIN contacts tc ON eq.to = tc.value AND tc.type = ?
			LEFT JOIN users_contacts tuc ON tc.id = tuc.contact_id
			LEFT JOIN users tu ON tuc.user_id = tu.id
			WHERE eq.state = ? OR eq.state = ?
			$having
		", array
		(
			Contact_Model::TYPE_EMAIL, Contact_Model::TYPE_EMAIL,
			self::STATE_OK, self::STATE_READ
		))->as_array();
		
		$pids = array();
		
		foreach ($ids as $id)
		{
			$pids[] = $id->id;
		}

		if (count($pids))
		{
			$this->db->query("
				DELETE FROM email_queues WHERE id IN (" . implode(',', $pids) . ")
			");
		}
	}

	/**
	 * Returns TOP parent message
	 * 
	 * @param int $email_queue_id
	 */
	public function get_top_parent($email_queue_id)
	{
		$t = $this->db->query("
			select  MIN(e_sorted.prev_email_queue_id) as id
			from    (select id, prev_email_queue_id from email_queues
					order by `id` DESC, prev_email_queue_id DESC LIMIT 999999999) e_sorted,
					(select @pv := ?) initialisation
			where   find_in_set(`id`, @pv)
			and     length(@pv := concat(@pv, ',', prev_email_queue_id))
		", array($email_queue_id))->current();

		return new Email_queue_Model($t && $t->id ? $t->id : $email_queue_id);
	}


	/**
	 * Returns whole thread for given message
	 * 
	 * @param int $email_queue_id
	 * 
	 * @return Mysql_Result
	 */
	public function get_message_thread($email_queue_id)
	{
		$first = $this->get_top_parent($email_queue_id);

		$first = $first->id ? $first->id : $email_queue_id;

		return $this->db->query("
		SELECT eq.*, IF(eq.from = ?, '@INTERNAL', m.name) as from_name, IF(eq.to = ?, '@INTERNAL', m.name) as to_name,
			IF(eq.from = ?, 1, 0) as sent
		FROM 
			(SELECT * 
			FROM email_queues
			WHERE id = ?

			UNION
		
			(SELECT * FROM 
			email_queues
			WHERE id IN (select DISTINCT e_sorted.id
			from    (select id,prev_email_queue_id from email_queues
					order by `prev_email_queue_id`, id LIMIT 999999999) e_sorted,
					(select @pv := ?) initialisation
			where   find_in_set(`prev_email_queue_id`, @pv)
			and     length(@pv := concat(@pv, ',', id))))
			) as eq
		LEFT JOIN contacts c ON (c.value = eq.from OR c.value = eq.to)
		LEFT JOIN users_contacts uc ON uc.contact_id = c.id
		LEFT JOIN users u ON u.id = uc.user_id
		LEFT JOIN members m ON m.id = member_id
		WHERE eq.from = ? OR eq.to = ?
		GROUP BY id
		ORDER BY create_date DESC
		", array
		(
			Settings::get('imap_email'),
			Settings::get('imap_email'),
			Settings::get('imap_email'),
			$first, 
			$first, 
			Settings::get('imap_email'),
			Settings::get('imap_email'),
		));
	}
	
	/**
	 * Returns all unsent e-mails
	 * 
	 * @author Michal Kliment
	 * @param integer $limit_from
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $filter_sql
	 * @return Mysql_Result 
	 */
	public function get_all_unsent_emails(
			$limit_from = 0, $limit_results = 50,
			$order_by = 'id', $order_by_direction = 'ASC', $filter_sql='')
	{
		// filter
		$having = "";
		if ($filter_sql != '')
			$having = 'HAVING '.$filter_sql;
		
		return $this->db->query("
			SELECT eq.id, eq.from, eq.to, eq.subject, eq.state, eq.access_time,
				fuc.user_id,
				CONCAT(fu.name,' ',fu.surname) AS from_user_name,
				tuc.user_id,
				CONCAT(tu.name,' ',tu.surname) AS to_user_name
			FROM email_queues eq
			LEFT JOIN contacts fc ON eq.from = fc.value AND fc.type = ?
			LEFT JOIN users_contacts fuc ON fc.id = fuc.contact_id
			LEFT JOIN users fu ON fuc.user_id = fu.id
			LEFT JOIN contacts tc ON eq.to = tc.value AND tc.type = ?
			LEFT JOIN users_contacts tuc ON tc.id = tuc.contact_id
			LEFT JOIN users tu ON tuc.user_id = tu.id
			WHERE eq.state <> ? AND eq.state <> ? AND eq.state <> ?
			$having
			ORDER BY ".$this->db->escape_column($order_by)." $order_by_direction
			LIMIT " . intval($limit_from) . "," . intval($limit_results) . "
		", Contact_Model::TYPE_EMAIL, Contact_Model::TYPE_EMAIL, self::STATE_OK, self::STATE_READ, self::STATE_RECEIVED);
	}

	/**
	 * Finds parent email for given detail
	 * 
	 * @param string $form
	 * @param string $subject
	 * @param string $datetime
	 * 
	 */
	public function find_parent_email($from, $subject, $datetime)
	{
		return $this->db->query('
		    SELECT *
			FROM email_queues
			WHERE `create_date` < ? AND `subject` LIKE ? AND `to` LIKE ?
			ORDER BY create_date DESC
		', array(date('Y-m-d H:i:s', strtotime($datetime)), '%' . $subject, $from))->current();
	}
	
	/**
	 * Counts all unsent e-mails
	 * 
	 * @author Michal Kliment
	 * @param string $filter_sql
	 * @return integer 
	 */
	public function count_all_unsent_emails($filter_sql='')
	{
		if (empty($filter_sql))
		{
			return  $this->db->query("
				SELECT COUNT(*) AS total
				FROM email_queues eq
				WHERE eq.state <> ? AND eq.state <> ?
			", self::STATE_OK, self::STATE_READ)->current()->total;
		}
		
		// filter
		$where = "";
		if ($filter_sql != '')
			$where = 'WHERE '.$filter_sql;

		return $this->db->query("
			SELECT COUNT(eq.id) as count
			FROM
			(
				SELECT eq.id, eq.from, eq.to, eq.subject, eq.state, eq.access_time,
					fuc.user_id AS from_user_id,
					CONCAT(fu.name,' ',fu.surname) AS from_user_name,
					tuc.user_id AS to_user_id,
					CONCAT(tu.name,' ',tu.surname) AS to_user_name
				FROM email_queues eq
				LEFT JOIN contacts fc ON eq.from = fc.value AND fc.type = ?
				LEFT JOIN users_contacts fuc ON fc.id = fuc.contact_id
				LEFT JOIN users fu ON fuc.user_id = fu.id
				LEFT JOIN contacts tc ON eq.to = tc.value AND tc.type = ?
				LEFT JOIN users_contacts tuc ON tc.id = tuc.contact_id
				LEFT JOIN users tu ON tuc.user_id = tu.id
				WHERE eq.state <> ? AND eq.state <> ? AND eq.state <> ?
			) eq
			$where
		", array
		(
			Contact_Model::TYPE_EMAIL, Contact_Model::TYPE_EMAIL,
			self::STATE_OK, self::STATE_READ, self::STATE_RECEIVED
		))->current()->count;
	}
	
	/**
	 * Adds message to the beginning of queue (will be send first)
	 * 
	 * @author Michal Kliment
	 * @param type $from
	 * @param type $to
	 * @param type $subject
	 * @param type $body
	 * @return type 
	 */
	public function push($from, $to, $subject, $body)
	{
		return $this->db->query("
			INSERT INTO email_queues (`id`, `from`, `to`, `subject`, `body`, `state`, `access_time`, `hash`)
			SELECT
				NULL, ?, ?, ?, ?, ?,
				FROM_UNIXTIME(UNIX_TIMESTAMP(MIN(access_time))-1),
				''
			FROM email_queues
		", array($from, $to, $subject, $body, self::STATE_NEW));
	}
}
