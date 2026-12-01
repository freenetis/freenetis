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
 * Members: by ID, order number, variable symbol, house number, company
 * identifiers, phone and e-mail of their users, and by the words of their
 * name, address and comment.
 *
 * @author Jakub Juračka
 */
class Search_Provider_Member extends Search_Provider
{
	public function type()
	{
		return 'member';
	}

	public function weight()
	{
		return 9;
	}

	public function access()
	{
		return array('Members_Controller', 'members');
	}

	public function mixes()
	{
		return TRUE;
	}

	public function search(Search_Query $query)
	{
		if ($query->mixed())
		{
			return $this->may_contacts() ? $this->mixed($query) : array();
		}

		$hits = array();

		if ($query->number !== NULL)
		{
			$hits = array_merge($hits, $this->by_number($query->number));
		}

		if ($query->vat !== NULL && $this->may('Members_Controller', 'vat_organization_identifier'))
		{
			foreach ($this->members('REPLACE(UPPER(m.vat_organization_identifier), \' \', \'\') = ?', array($query->vat)) as $row)
			{
				$hits[] = $this->member_hit($row, Search_Text::TIER_IDENTIFIER,
						'vat_organization_identifier', $row['vat_organization_identifier']);
			}
		}

		if ($query->phone !== NULL)
		{
			if ($this->may_contacts())
			{
				$hits = array_merge($hits, $this->by_contact(Contact_Model::TYPE_PHONE, $query->phone, $query->codes()));
			}

			// A variable symbol is often the member's phone number
			if ($query->number === NULL &&
				strlen($query->phone) >= Search_Query::MIN_PHONE_DIGITS)
			{
				$hits = array_merge($hits, $this->by_variable_symbol($query->phone));
			}
		}

		if ($query->phone_end !== NULL && $this->may_contacts())
		{
			$hits = array_merge($hits, $this->by_contact(Contact_Model::TYPE_PHONE, $query->phone_end, array(), TRUE));
		}

		if ($query->email !== NULL && $this->may_contacts())
		{
			$hits = array_merge($hits, $this->by_contact(Contact_Model::TYPE_EMAIL, $query->email));
		}

		if ($query->text_search && count($query->words))
		{
			$hits = array_merge($hits, $this->by_words($query));
		}
		else if (self::searches_comments($query) && $this->may('Members_Controller', 'comment'))
		{
			$params = array();
			$where = self::comment_condition('m.comment', $query, $params);

			foreach ($this->members($where, $params) as $row)
			{
				$hits[] = $this->member_hit($row, Search_Text::TIER_COMMENT, 'comment',
						self::excerpt($row['comment'], self::comment_words($query)));
			}
		}

		return $hits;
	}

	/**
	 * Whether the reader may see the phones and e-mails of the users of
	 * members, which the user's detail shows.
	 *
	 * @return boolean
	 */
	private function may_contacts()
	{
		return $this->may('Users_Controller', 'users');
	}

	/**
	 * @param string $symbol
	 * @return array
	 */
	private function by_variable_symbol($symbol)
	{
		$hits = array();

		// The member's detail lists them only with the finances
		if (!Settings::get('finance_enabled'))
		{
			return $hits;
		}

		$rows = $this->members('m.id IN (
				SELECT a.member_id FROM accounts a
				JOIN variable_symbols vs ON vs.account_id = a.id
				WHERE vs.variable_symbol = ?
			)', array($symbol));

		foreach ($rows as $row)
		{
			$hits[] = $this->member_hit($row, Search_Text::TIER_IDENTIFIER, 'variable_symbol', $symbol);
		}

		return $hits;
	}

	/**
	 * ID first, then the identifiers a member is told by, then the house
	 * number of the member's address.
	 *
	 * @param string $number
	 * @return array
	 */
	private function by_number($number)
	{
		$hits = array();

		foreach ($this->members('m.id = ?', array($number)) as $row)
		{
			$hits[] = $this->member_hit($row, Search_Text::TIER_IDENTIFIER, 'id', $row['id']);
		}

		if (Settings::get('member_sequence_numbers_enabled'))
		{
			foreach ($this->members('m.sequence_number = ?', array($number)) as $row)
			{
				$hits[] = $this->member_hit($row, Search_Text::TIER_IDENTIFIER,
						'sequence_number', $row['sequence_number']);
			}
		}

		if ($this->may('Members_Controller', 'organization_id'))
		{
			foreach ($this->members('m.organization_identifier = ?', array($number)) as $row)
			{
				$hits[] = $this->member_hit($row, Search_Text::TIER_IDENTIFIER,
						'organization_identifier', $row['organization_identifier']);
			}
		}

		$hits = array_merge($hits, $this->by_variable_symbol($number));

		foreach ($this->members('ap.street_number = ?', array($number)) as $row)
		{
			$hits[] = $this->member_hit($row, Search_Text::TIER_EXACT, 'street_number', self::address($row));
		}

		return $hits;
	}

	/**
	 * By a phone or an e-mail of any user of the member: the whole contact
	 * is its identifier, a part of it only a partial match.
	 *
	 * @param integer $type Contact_Model::TYPE_*
	 * @param string $value National digits of a phone, or an e-mail
	 * @param array $codes Calling codes to leave out of a stored phone
	 * @param boolean $end Only at the end of the contact (last digits)
	 * @return array
	 */
	private function by_contact($type, $value, $codes = array(), $end = FALSE)
	{
		$phone = $type == Contact_Model::TYPE_PHONE;
		$column = $phone ? "REPLACE(c.value, ' ', '')" : 'c.value';
		$hits = array();

		$rows = $this->rows("
				SELECT DISTINCT u.member_id, c.value
				FROM contacts c
				JOIN users_contacts uc ON uc.contact_id = c.id
				JOIN users u ON u.id = uc.user_id
				WHERE c.type = ? AND $column LIKE ?
				ORDER BY u.member_id", array($type, $end ? self::like_end($value) : self::like($value)));

		$found = array();

		foreach ($rows as $row)
		{
			$whole = $phone
					? Search_Text::national_phone($row['value'], $codes) === $value
					: mb_strtolower($row['value'], 'UTF-8') === $value;

			$found[$row['member_id']][] = array($row['value'], $whole);
		}

		if (!count($found))
		{
			return array();
		}

		$members = $this->members('m.id IN (' . implode(',', array_map('intval', array_keys($found))) . ')', array());

		foreach ($members as $row)
		{
			foreach ($found[$row['id']] as $contact)
			{
				$hits[] = $this->member_hit($row,
						$contact[1] ? Search_Text::TIER_IDENTIFIER : Search_Text::TIER_PARTIAL,
						$phone ? 'phone' : 'email', $contact[0]);
			}
		}

		return $hits;
	}

	/**
	 * Of a mixed query: the members its phone or e-mail finds in a contact
	 * of their users that have every word; the hit shows the contact.
	 *
	 * @param Search_Query $query
	 * @return array
	 */
	private function mixed(Search_Query $query)
	{
		if ($query->phone !== NULL)
		{
			$filter = array(Contact_Model::TYPE_PHONE, "REPLACE(c.value, ' ', '')", self::like($query->phone), 'phone');
		}
		else if ($query->email !== NULL)
		{
			$filter = array(Contact_Model::TYPE_EMAIL, 'c.value', self::like($query->email), 'email');
		}
		else
		{
			return array();
		}

		list($type, $column, $pattern, $field) = $filter;
		$contacts = "
				SELECT u.member_id, c.value
				FROM contacts c
				JOIN users_contacts uc ON uc.contact_id = c.id
				JOIN users u ON u.id = uc.user_id
				WHERE c.type = ? AND $column LIKE ?";

		$hits = $this->by_words($query,
				"m.id IN (SELECT member_id FROM ($contacts) found)", array($type, $pattern));

		if (!count($hits))
		{
			return array();
		}

		$ids = implode(',', array_map('intval', array_map(function ($hit)
		{
			return $hit['id'];
		}, $hits)));

		$values = array();

		foreach ($this->rows("$contacts AND u.member_id IN ($ids)", array($type, $pattern)) as $row)
		{
			if (!isset($values[$row['member_id']]))
			{
				$values[$row['member_id']] = $row['value'];
			}
		}

		foreach ($hits as $i => $hit)
		{
			$hits[$i]['field'] = $field;
			$hits[$i]['value'] = isset($values[$hit['id']])
					? html_entity_decode($values[$hit['id']], ENT_QUOTES, 'UTF-8') : NULL;
		}

		return $hits;
	}

	/**
	 * By every word of the query in the member's name, address or comment.
	 *
	 * @param Search_Query $query
	 * @param string $only A condition the members have to meet too
	 * @param array $only_params Its parameters
	 * @return array
	 */
	private function by_words(Search_Query $query, $only = NULL, $only_params = array())
	{
		$comment = $this->may('Members_Controller', 'comment');
		$organization_id = $this->may('Members_Controller', 'organization_id');

		$expressions = array('m.name', 's.street', 'ap.street_number', 'tw.town', 'tw.quarter');

		if ($comment)
		{
			$expressions[] = 'm.comment';
		}

		if ($organization_id)
		{
			$expressions[] = 'm.organization_identifier';
		}

		$params = array();
		$where = self::words_condition($query->words, $expressions, $params);

		if ($only !== NULL)
		{
			$where .= " AND $only";
			$params = array_merge($params, $only_params);
		}

		$order = self::likely_first('m.name', $query, $params);

		$hits = array();

		foreach ($this->members($where, $params, $order) as $row)
		{
			$others = array
			(
				'address' => trim($row['street'] . ' ' . $row['street_number'] . ' ' .
						$row['town'] . ' ' . $row['quarter']),
			);

			if ($organization_id)
			{
				$others['organization_identifier'] = $row['organization_identifier'];
			}

			list($tier, $field) = Search_Text::tier(
					$query->words,
					array('name' => $row['name']),
					$others,
					$comment ? array('comment' => $row['comment']) : array()
			);

			if (!$tier)
			{
				continue;
			}

			$values = array
			(
				'name' => $row['name'],
				'address' => self::address($row),
				'organization_identifier' => $row['organization_identifier'],
				'comment' => $comment ? self::excerpt($row['comment'], $query->words) : NULL,
			);

			$hits[] = $this->member_hit($row, $tier, $field, $values[$field]);
		}

		return $hits;
	}

	/**
	 * Members with what their hits show.
	 *
	 * @param string $where
	 * @param array $params
	 * @param string $order
	 * @return array
	 */
	private function members($where, $params, $order = 'm.id')
	{
		$sql = "
				SELECT m.id, m.name, m.type, m.comment, m.sequence_number,
					m.organization_identifier, m.vat_organization_identifier,
					IFNULL(t.translated_term, e.value) AS type_name,
					s.street, ap.street_number, tw.town, tw.quarter
				FROM members m
				LEFT JOIN enum_types e ON e.id = m.type
				LEFT JOIN translations t ON t.original_term = e.value AND t.lang = ?
				LEFT JOIN address_points ap ON ap.id = m.address_point_id
				LEFT JOIN streets s ON s.id = ap.street_id
				LEFT JOIN towns tw ON tw.id = ap.town_id
				WHERE $where
				ORDER BY $order";

		$params = array_merge(array(Config::get('lang')), $params);

		return $this->rows($sql, $params);
	}

	/**
	 * @param array $row
	 * @param integer $tier
	 * @param string $field
	 * @param string $value
	 * @return array
	 */
	private function member_hit($row, $tier, $field, $value)
	{
		$number = (Settings::get('member_sequence_numbers_enabled') && $row['sequence_number'])
				? $row['sequence_number'] . ', ID ' . $row['id']
				: 'ID ' . $row['id'];

		return $this->hit($row['id'], $tier, $field, $value, array
		(
			'title' => $row['name'],
			'subtitle' => implode(' · ', array_filter(array($number, self::address($row)), 'strlen')),
			'badge' => $row['type_name'],
			'url' => 'members/show/' . $row['id'],
		), $row['type'] == Member_Model::TYPE_FORMER);
	}

}
