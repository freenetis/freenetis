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
 * Ticket comment model.
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $ticket_id
 * @property integer $user_id
 * @property string $comment
 * @property datetime $create_date
 * @property Ticket_Model $ticket
 * @property User_Model $user
 */

class Tickets_comment_Model extends ORM
{       
	protected $belongs_to = array
	(
			'user', 
			'ticket'
	);


	/**
	 * Returns comments and ticket changes
	 * 
	 * @param integer $ticket_id
	 * @param integer $sql_offset
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @return Mysql_Result
	 */
	public function get_comments_changes_by_ticket(
					$ticket_id, $sql_offset, $limit_results,
					$order_by, $order_by_direction)
	{
		if ($ticket_id === NULL && $this)
		{
			$ticket_id = $this->ticket_id;
		}

		// order by direction
		if (strtolower($order_by_direction) != 'asc')
		{
			$order_by_direction = 'desc';
		}
		
		$TICKET_CHANGE = 'ticket_change';

		$data = $this->db->query("
			SELECT tab.* FROM
			(
				SELECT tc.id, tc.ticket_id, IF(tc.user_id, tc.user_id, '-1') as user_id, tc.comment as comment, tc.create_date,
					IF(u.id, CONCAT(u.name, ' ', u.surname), 'wdw') as user_name, '" . __('comment') ."' as type
				FROM tickets_comments tc
				LEFT JOIN users u ON tc.user_id = u.id
				WHERE ticket_id = ?
				
				UNION
				
				SELECT tc.id, tc.ticket_id, IF(tc.user_id, tc.user_id, '-1') as user_id, '' as comment, tc.create_date,
					IF(u.id, CONCAT(u.name, ' ', u.surname), 'wdw') as user_name, '" . $TICKET_CHANGE . "' as type
				FROM tickets_changes tc
				LEFT JOIN users u ON tc.user_id = u.id
				WHERE ticket_id = ?
			) as tab
				ORDER BY $order_by $order_by_direction
				LIMIT " . intval($sql_offset) . ", " . intval($limit_results) . "
			", array
			   (
					$ticket_id,
					$ticket_id
			   ));
		
		if(!$data)
		{
			return array();
		}
		
		$result = array();
		
		for($i = 0; $i < count($data); $i++)
		{
			$result[$i] = $data[$i];

			// stable, non-localized discriminator - the "type" field below
			// gets overwritten with a translated label, so it can't be used
			// by the new frontend to tell comments and changes apart.
			$result[$i]->is_change = ($result[$i]->type == $TICKET_CHANGE);

			if($result[$i]->type != $TICKET_CHANGE)
			{
				continue;
			}

			$ticket_change = new Tickets_change_Model($result[$i]->id);
			
			$result[$i]->type = __('Ticket change');
			$result[$i]->comment = $ticket_change->get_ticket_changes_as_text();
		}

		return $result;
	}

	/**
	 * Get total number of comments and ticket changes
	 * assigned to the ticket
	 * 
	 * @param integer $ticket_id
	 * @return Mysql_Result
	 */
	public function count_comments_changes_by_ticket($ticket_id = NULL)
	{
		if ($ticket_id === NULL && $this)
		{
			$ticket_id = $this->ticket_id;
		}
		
		$ch_model = new Tickets_change_Model();
		
		$changes_count = $ch_model->where('ticket_id', $ticket_id)->count_all();
		
		return $this->where('ticket_id', $ticket_id)->count_all() + $changes_count;
	}
}
