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
 * Ticket changes model.
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $ticket_id
 * @property integer $user_id
 * @property string $create_date
 * @property Tickets_changes_detail_Model $tickets_changes_details
 * @property User_Model $user
 * @property Ticket_Model $ticket
 */

class Tickets_change_Model extends ORM
{       
	protected $belongs_to = array
	(
		'user', 
		'ticket'
	);
	
	protected $has_many = array('tickets_changes_details');

	/**
	 * Saves ticket change with application timezone instead of DB server timezone.
	 *
	 * @return ORM
	 */
	public function save()
	{
		if ($this->loaded === FALSE && empty($this->create_date))
		{
			$this->create_date = date('Y-m-d H:i:s');
		}

		return parent::save();
	}
	
	/**
	 * Returns all ticket changes
	 * 
	 * @param integer $ticket_id
	 * 
	 * @return array
	 */
	public function get_all_ticket_changes($ticket_id)
	{
		return $this->where('ticket_id', $ticket_id)->select_list('id', 'id');
	}


	/**
	 * Returns when the ticket's state was last changed
	 *
	 * @param integer $ticket_id
	 * @return string|NULL
	 */
	public function get_last_state_change_date($ticket_id)
	{
		$result = $this->db->query("
			SELECT MAX(tc.create_date) AS create_date
			FROM tickets_changes tc
			JOIN tickets_changes_details tcd ON tcd.tickets_change_id = tc.id
			WHERE tc.ticket_id = ? AND tcd.attribute = 'state'
		", array($ticket_id));

		return count($result) ? $result->current()->create_date : NULL;
	}


	/**
	 * Returns ticket changes as string for user-friendly displaying
	 * Summarize all change details to the one string
	 * 
	 * @param integer $change_id
	 * @return string
	 */
	public function get_ticket_changes_as_text($change_id = NULL)
	{
		// Validate
		$detail = new Tickets_change_Model($change_id);
		
		if($detail->id == NULL)
		{
			if($this)
			{
				$detail = $this;
			}
			else
			{
				return '';
			}
		}
		
		$ticket_model = new Ticket_Model();
		
		// Get translated attribute names
		$attribute_names = array_map('__', $ticket_model->get_enum_attributes());
		
		$result = '';
		
		// Iterate over details of change
		foreach($detail->tickets_changes_details as $detail)
		{
			$attr = $detail->attribute;
			$from = $detail->old_value != '' ? $ticket_model->call_attribute_callback($attr, $detail->old_value) : '[' . __('Empty') . ']';
			$to = $detail->new_value != '' ? $ticket_model->call_attribute_callback($attr, $detail->new_value) : '[' . __('Empty') . ']';

			if(array_key_exists($attr, $attribute_names))
			{
				$attr = $attribute_names[$attr];
			}

			$result .= "<p><b>" . $attr . 
					"</b>: $from => $to</p>";
		}
		
		return $result;
	}
}
