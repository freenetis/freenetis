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
 * Global search of the new frontend.
 *
 * Asks every provider the reader may see, keeps the best hit of each
 * record, ranks the records by tier, by the importance of their kind and of
 * their state, and groups them by kind, the group with the best record
 * first. The rules are described in the frontend's docs/SEARCH.md.
 *
 * The legacy search (Search_Controller::search) is left as it is.
 *
 * @author Jakub Juračka
 */
class Search_Engine
{
	/** How many records a group answers with by default */
	const PER_GROUP = 5;

	/** How many records a group answers with at most */
	const MAX_PER_GROUP = 100;

	/** A former member or a closed ticket loses half a tier */
	const DEMOTION = 50;

	/**
	 * Providers in the order their groups go when their best records are
	 * equally good.
	 *
	 * @var array
	 */
	public static $providers = array
	(
		'Search_Provider_Member',
		'Search_Provider_Ticket',
		'Search_Provider_Address_point',
		'Search_Provider_Key',
		'Search_Provider_User',
		'Search_Provider_Device',
		'Search_Provider_Ip_address',
		'Search_Provider_Subnet',
		'Search_Provider_Link',
		'Search_Provider_Town',
	);

	/** @var Database */
	private $db;

	/** @var callable|NULL Decides whether the reader may see a provider's records */
	private $allowed;

	/**
	 * @param callable|NULL $allowed Takes the provider's access() array and
	 *        answers whether the reader may see its records; all when NULL
	 * @param Database $db
	 */
	public function __construct($allowed = NULL, $db = NULL)
	{
		$this->allowed = $allowed;
		$this->db = $db;
	}

	/**
	 * Score of a hit: its tier first, then the importance of its kind, a
	 * former member or a closed ticket lower.
	 *
	 * @param array $hit
	 * @param integer $weight Weight of the provider
	 * @return integer
	 */
	public static function score($hit, $weight)
	{
		return $hit['tier'] * 100 + $weight * 10 - ($hit['demoted'] ? self::DEMOTION : 0);
	}

	/**
	 * Words of the query left out, last first, because the search with all
	 * of them found nothing.
	 *
	 * @var array
	 */
	public $dropped = array();

	/**
	 * Searches. When all the words find nothing, the last word is left out
	 * and the search repeated, until one word is left (see $dropped); a
	 * filter with words is first tried as words only, and stays when its
	 * words are left out.
	 *
	 * @param Search_Query $query
	 * @param integer $per_group How many records each group answers with
	 * @return array Groups, each with its type, total, whether the total is
	 *         only a lower bound (more), and its records
	 */
	public function search(Search_Query $query, $per_group = self::PER_GROUP)
	{
		$this->dropped = array();
		$groups = $this->search_all($query, $per_group);

		// A filter with words finding nothing may be words after all
		if (!count($groups) && $query->mixed())
		{
			$groups = $this->search_all($query->as_words(), $per_group);
		}

		while (!count($groups) && ($relaxed = $query->without_last_word()))
		{
			array_unshift($this->dropped, $query->words[count($query->words) - 1]);
			$query = $relaxed;
			$groups = $this->search_all($query, $per_group);
		}

		if (!count($groups))
		{
			$this->dropped = array();
		}

		return $groups;
	}

	/**
	 * @param Search_Query $query
	 * @param integer $per_group
	 * @return array
	 */
	private function search_all(Search_Query $query, $per_group)
	{
		$per_group = max(1, min(self::MAX_PER_GROUP, (int) $per_group));

		if ($query->is_empty())
		{
			return array();
		}

		$groups = array();

		foreach (self::$providers as $class)
		{
			$provider = new $class($this->db);
			$provider->allow($this->allowed);
			$type = $provider->type();

			if (!$query->wants($type) || !$provider->enabled() || !$this->may_see($provider) ||
				($query->mixed() && !$provider->mixes()))
			{
				continue;
			}

			$records = array();

			foreach ($provider->search($query) as $hit)
			{
				$hit['score'] = self::score($hit, $provider->weight());
				$key = $hit['id'];

				if (!isset($records[$key]) || $records[$key]['score'] < $hit['score'])
				{
					$records[$key] = $hit;
				}
			}

			if (!count($records))
			{
				continue;
			}

			$records = array_values($records);
			usort($records, array('Search_Engine', 'compare_records'));

			$groups[] = array
			(
				'type' => $type,
				'total' => count($records),
				'more' => $provider->capped,
				'score' => $records[0]['score'],
				'order' => count($groups),
				'records' => array_slice($records, 0, $per_group),
			);
		}

		usort($groups, array('Search_Engine', 'compare_groups'));

		foreach ($groups as $i => $group)
		{
			unset($groups[$i]['order']);
		}

		return $groups;
	}

	/**
	 * @param Search_Provider $provider
	 * @return boolean
	 */
	private function may_see($provider)
	{
		$access = $provider->access();

		if ($access === NULL || $this->allowed === NULL)
		{
			return TRUE;
		}

		return (bool) call_user_func($this->allowed, $access);
	}

	/**
	 * Best record first; of equal ones the shorter title, then by title.
	 */
	public static function compare_records($a, $b)
	{
		if ($a['score'] != $b['score'])
		{
			return $b['score'] - $a['score'];
		}

		$length = mb_strlen($a['title'], 'UTF-8') - mb_strlen($b['title'], 'UTF-8');

		if ($length != 0)
		{
			return $length;
		}

		return strcmp(Search_Text::normalize($a['title']), Search_Text::normalize($b['title']));
	}

	/**
	 * The group with the best record first; of equal ones the more important
	 * kind (the order of $providers).
	 */
	public static function compare_groups($a, $b)
	{
		if ($a['score'] != $b['score'])
		{
			return $b['score'] - $a['score'];
		}

		return $a['order'] - $b['order'];
	}

}
