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
 * @property string $from
 * @property string $to
 * @property string $subject
 * @property string $body
 * @property integer $state
 * @property timestamp $send_time
 * @property timestamp $read_time
 * @property string $hash
 * @property int $customer_id
 * @property ORM_Iterator $files
 * @property ORM_Iterator $invoices
 */
class Email_queue_Model	extends ORM
{
	protected $has_and_belongs_to_many = array
	(
		'email_queues_attachments' => 'files',
		'invoices',
	);
	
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
	 * Returns current email queue, by default 10 e-mails to send
	 * 
	 * @author Michal Kliment
	 * @param integer $count
	 * @return Mysql_Result
	 */
	public function get_current_queue($count = 10)
	{		
		return $this
			->where('state <> ',self::STATE_OK)
			->where('state <> ',self::STATE_READ)
			->orderby('send_time')
			->limit($count,0)
			->find_all();
	}

	/**
	 * Returns all customer emails
	 * 
	 * @param int $customer_id
	 * @param int $sql_offset
	 * @param int $limit_result
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $filter_sql
	 * 
	 */
	public function get_all_customer_emails($customer_id, $sql_offset = 0, $limit_result = 20, $order_by = 'create_date',
		$order_by_direction = 'DESC', $filter_sql = NULL)
	{
		$where = '';

		if($filter_sql)
		{
			$where = 'AND ' . $filter_sql;
		}

		if(strtoupper($order_by_direction) !== 'ASC')
		{
			$order_by_direction = 'DESC';
		}
		else
		{
			$order_by_direction = "ASC";
		}

		return $this->db->query("
			SELECT *
			FROM email_queues
			WHERE customer_id = ? $where
			ORDER BY $order_by $order_by_direction
			LIMIT $sql_offset, $limit_result
		", array($customer_id));
	}

	/**
	 * Returns all customer emails
	 * 
	 * @param string $filter_sql
	 * 
	 */
	public function count_all_customer_emails($customer_id, $filter_sql = NULL)
	{
		$where = '';

		if($filter_sql)
		{
			$where = 'AND ' . $filter_sql;
		}

		return $this->db->query("
			SELECT COUNT(*) as count
			FROM email_queues
			WHERE customer_id = ? $where
		", array($customer_id))->current()->count;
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
		$body = "SELECT eq.id, eq.from, eq.to, eq.subject, eq.state, eq.send_time,
					fuc.user_id AS from_user_id,
					CONCAT(fu.name,' ',fu.surname) AS from_user_name,
					tuc.user_id AS to_user_id,
					CONCAT(tu.name,' ',tu.surname) AS to_user_name,
					comments_count, comments
				FROM email_queues eq
				LEFT JOIN contacts fc ON eq.from = fc.value AND fc.type = ?
				LEFT JOIN users_contacts fuc ON fc.id = fuc.contact_id
				LEFT JOIN users fu ON fuc.user_id = fu.id
				LEFT JOIN contacts tc ON eq.to = tc.value AND tc.type = ?
				LEFT JOIN users_contacts tuc ON tc.id = tuc.contact_id
				LEFT JOIN users tu ON tuc.user_id = tu.id
				LEFT JOIN (
					SELECT email_queue_id, COUNT(f.id) AS comments_count, 
						GROUP_CONCAT(f.name ORDER BY f.name SEPARATOR '\n') AS comments
					FROM email_queues_attachments eqt
					LEFT JOIN (
						SELECT id, name
						FROM files
					) f ON f.id = eqt.file_id 
					GROUP BY email_queue_id
				) at ON at.email_queue_id = eq.id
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
		$having = "";
		if ($filter_sql != '')
			$having = "HAVING $filter_sql";
		
		return $this->db->query("
			SELECT eq.id, eq.from, eq.to, eq.subject, eq.state, eq.send_time,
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
			$having
		", array
		(
			Contact_Model::TYPE_EMAIL, Contact_Model::TYPE_EMAIL,
			self::STATE_OK, self::STATE_READ
		))->count();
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
				eq.send_time AS sended,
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
	
		$this->db->query("
			DELETE FROM email_queues WHERE id IN (" . implode(',', $pids) . ")
		");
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
			SELECT eq.id, eq.from, eq.to, eq.subject, eq.state, eq.send_time,
				fuc.user_id,
				CONCAT(fu.name,' ',fu.surname) AS from_user_name,
				tuc.user_id,
				CONCAT(tu.name,' ',tu.surname) AS to_user_name,
				comments_count, comments
			FROM email_queues eq
			LEFT JOIN contacts fc ON eq.from = fc.value AND fc.type = ?
			LEFT JOIN users_contacts fuc ON fc.id = fuc.contact_id
			LEFT JOIN users fu ON fuc.user_id = fu.id
			LEFT JOIN contacts tc ON eq.to = tc.value AND tc.type = ?
			LEFT JOIN users_contacts tuc ON tc.id = tuc.contact_id
			LEFT JOIN users tu ON tuc.user_id = tu.id
			LEFT JOIN (
				SELECT email_queue_id, COUNT(f.id) AS comments_count, 
					GROUP_CONCAT(f.name ORDER BY f.name SEPARATOR '\n') AS comments
				FROM email_queues_attachments eqt
				LEFT JOIN (
					SELECT id, name
					FROM files
				) f ON f.id = eqt.file_id 
				GROUP BY email_queue_id
			) at ON at.email_queue_id = eq.id
			WHERE eq.state <> ? AND eq.state <> ?
			GROUP BY eq.id
			$having
			ORDER BY ".$this->db->escape_column($order_by)." $order_by_direction
			LIMIT " . intval($limit_from) . "," . intval($limit_results) . "
		", Contact_Model::TYPE_EMAIL, Contact_Model::TYPE_EMAIL, self::STATE_OK, self::STATE_READ);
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
		$having = "";
		if ($filter_sql != '')
			$having = 'HAVING '.$filter_sql;
		
		return $this->db->query("
			SELECT  eq.id, eq.from, eq.to, eq.subject, eq.state, eq.send_time,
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
			WHERE eq.state <> ? AND eq.state <> ?
			$having
		", array
		(
			Contact_Model::TYPE_EMAIL, Contact_Model::TYPE_EMAIL,
			self::STATE_OK, self::STATE_READ
		))->count();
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
			INSERT INTO email_queues
			SELECT
				NULL, ?, ?, ?, ?, ?,
				FROM_UNIXTIME(UNIX_TIMESTAMP(MIN(send_time))-1),
				NULL, '', NULL
			FROM email_queues
		", array($from, $to, $subject, $body, self::STATE_NEW));
	}
}
