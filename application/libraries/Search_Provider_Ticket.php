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
 * Tickets: by number (#120 or a bare number), by the phone and e-mail of
 * their contact and by the words of their subject, contact, member and
 * comment. A done ticket or one waiting for invoicing ranks lower.
 *
 * @author Jakub Juračka
 */
class Search_Provider_Ticket extends Search_Provider
{
	public function type()
	{
		return 'ticket';
	}

	public function weight()
	{
		return 8;
	}

	public function access()
	{
		return array('Ticket_system_Controller', 'ticket');
	}

	public function enabled()
	{
		return (bool) Settings::get('ticket_system_enabled');
	}

	public function search(Search_Query $query)
	{
		$hits = array();
		$id = $query->ticket !== NULL ? $query->ticket : $query->number;

		if ($id !== NULL)
		{
			foreach ($this->tickets('t.id = ?', array($id)) as $row)
			{
				$hits[] = $this->ticket_hit($row, Search_Text::TIER_IDENTIFIER, 'id', $row['id']);
			}
		}

		if ($query->phone !== NULL)
		{
			foreach ($this->tickets("REPLACE(t.phone, ' ', '') LIKE ?", array(self::like($query->phone))) as $row)
			{
				$hits[] = $this->ticket_hit($row,
						Search_Text::national_phone($row['phone']) === $query->phone
							? Search_Text::TIER_IDENTIFIER : Search_Text::TIER_PARTIAL,
						'phone', $row['phone']);
			}
		}

		if ($query->email !== NULL)
		{
			foreach ($this->tickets('t.email LIKE ?', array(self::like($query->email))) as $row)
			{
				$hits[] = $this->ticket_hit($row,
						mb_strtolower($row['email'], 'UTF-8') === $query->email
							? Search_Text::TIER_IDENTIFIER : Search_Text::TIER_PARTIAL,
						'email', $row['email']);
			}
		}

		if ($query->text_search && count($query->words))
		{
			$params = array();
			$where = self::words_condition($query->words, array
			(
				't.title', 't.name', 'm.name', 't.comment'
			), $params);
			$order = self::likely_first('t.title', $query, $params);

			foreach ($this->tickets($where, $params, $order, TRUE) as $row)
			{
				list($tier, $field) = Search_Text::tier(
						$query->words,
						array('title' => $row['title']),
						array('contact' => $row['name'], 'member' => $row['member_name']),
						array('comment' => $row['comment'])
				);

				if (!$tier)
				{
					continue;
				}

				$values = array
				(
					'title' => $row['title'],
					'contact' => $row['name'],
					'member' => $row['member_name'],
					'comment' => self::excerpt($row['comment'], $query->words),
				);

				$hits[] = $this->ticket_hit($row, $tier, $field, $values[$field]);
			}
		}
		else if ($query->ticket === NULL)
		{
			$params = array();
			$where = self::comment_condition('t.comment', $query, $params);

			foreach ($this->tickets($where, $params) as $row)
			{
				$hits[] = $this->ticket_hit($row, Search_Text::TIER_COMMENT, 'comment',
						self::excerpt($row['comment'], self::comment_words($query)));
			}
		}

		return $hits;
	}

	/**
	 * @param string $where
	 * @param array $params
	 * @param string $order
	 * @param boolean $limited
	 * @return array
	 */
	private function tickets($where, $params, $order = 't.id DESC', $limited = FALSE)
	{
		$sql = "
				SELECT t.id, t.title, t.name, t.phone, t.email, t.comment, t.state,
					m.name AS member_name
				FROM tickets t
				LEFT JOIN members m ON m.id = t.member_id
				WHERE $where
				ORDER BY $order";

		if ($limited)
		{
			return $this->rows($sql, $params);
		}

		return $this->db->query($sql . ' LIMIT ' . self::CANDIDATES, $params)->result_array(FALSE);
	}

	/**
	 * @param array $row
	 * @param integer $tier
	 * @param string $field
	 * @param string $value
	 * @return array
	 */
	private function ticket_hit($row, $tier, $field, $value)
	{
		$closed = in_array((int) $row['state'], array
		(
			Ticket_Model::STATE_DONE,
			Ticket_Model::STATE_FOR_INVOICING
		));

		$title = html_entity_decode((string) $row['title'], ENT_QUOTES, 'UTF-8');

		return $this->hit($row['id'], $tier, $field,
				$field == 'comment' ? $value : html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8'), array
		(
			'title' => $title !== '' ? $title : '#' . $row['id'],
			'subtitle' => implode(' · ', array_filter(array
			(
				$title !== '' ? '#' . $row['id'] : '',
				$row['member_name'] ? $row['member_name'] : (string) $row['name'],
			), 'strlen')),
			'badge' => Ticket_Model::get_ticket_state($row['state']),
			'url' => 'ticket_system/show/' . $row['id'],
		), $closed);
	}

}
