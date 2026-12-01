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
 * Users: by login and by the words of their name. By ID only when the
 * search is limited to users (@u 12), a bare number being a member's ID.
 *
 * Their phones and e-mails are found through their member
 * (Search_Provider_Member).
 *
 * @author Jakub Juračka
 */
class Search_Provider_User extends Search_Provider
{
	public function type()
	{
		return 'user';
	}

	public function weight()
	{
		return 7;
	}

	public function access()
	{
		return array('Users_Controller', 'users');
	}

	public function search(Search_Query $query)
	{
		$hits = array();

		if ($query->number !== NULL && $query->only('user'))
		{
			foreach ($this->users('u.id = ?', array($query->number)) as $row)
			{
				$hits[] = $this->user_hit($row, Search_Text::TIER_IDENTIFIER, 'id', $row['id']);
			}
		}

		// A login is mostly a name ("novak"), so it ranks as one: a user
		// whose login is the query does not go before members of that name
		if ($query->text !== '' && strpos($query->text, ' ') === FALSE)
		{
			foreach ($this->users('u.login = ?', array($query->text)) as $row)
			{
				if (mb_strtolower($row['login'], 'UTF-8') === mb_strtolower($query->text, 'UTF-8'))
				{
					$hits[] = $this->user_hit($row, Search_Text::TIER_PRIMARY, 'login', $row['login']);
				}
			}
		}

		if ($query->text_search && count($query->words))
		{
			$comment = $this->may('Users_Controller', 'comment');
			$expressions = array('u.name', 'u.middle_name', 'u.surname', 'u.login');

			if ($comment)
			{
				$expressions[] = 'u.comment';
			}

			$params = array();
			$where = self::words_condition($query->words, $expressions, $params);
			$order = self::likely_first("CONCAT(u.name, ' ', u.surname)", $query, $params);

			foreach ($this->users($where, $params, $order) as $row)
			{
				list($tier, $field) = Search_Text::tier(
						$query->words,
						array('name' => self::name($row)),
						array('login' => $row['login']),
						$comment ? array('comment' => $row['comment']) : array()
				);

				if (!$tier)
				{
					continue;
				}

				$values = array
				(
					'name' => self::name($row),
					'login' => $row['login'],
					'comment' => $comment ? self::excerpt($row['comment'], $query->words) : NULL,
				);

				$hits[] = $this->user_hit($row, $tier, $field, $values[$field]);
			}
		}

		return $hits;
	}

	/**
	 * @param array $row
	 * @return string
	 */
	private static function name($row)
	{
		return trim(preg_replace('/\s+/', ' ',
				$row['name'] . ' ' . $row['middle_name'] . ' ' . $row['surname']));
	}

	/**
	 * @param string $where
	 * @param array $params
	 * @param string $order
	 * @return array
	 */
	private function users($where, $params, $order = 'u.id')
	{
		$sql = "
				SELECT u.id, u.name, u.middle_name, u.surname, u.login, u.comment,
					m.id AS member_id, m.name AS member_name, m.type AS member_type
				FROM users u
				LEFT JOIN members m ON m.id = u.member_id
				WHERE $where
				ORDER BY $order";

		return $this->rows($sql, $params);
	}

	/**
	 * @param array $row
	 * @param integer $tier
	 * @param string $field
	 * @param string $value
	 * @return array
	 */
	private function user_hit($row, $tier, $field, $value)
	{
		return $this->hit($row['id'], $tier, $field, $value, array
		(
			'title' => self::name($row),
			'subtitle' => implode(' · ', array_filter(array
			(
				$row['login'],
				(string) $row['member_name'],
			), 'strlen')),
			'url' => 'users/show/' . $row['id'],
		), $row['member_type'] == Member_Model::TYPE_FORMER);
	}

}
