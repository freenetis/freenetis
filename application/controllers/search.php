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
 * Controller handles search throught whole system.
 * 
 * PHP8.1-tested
 *
 * @author	Michal Kliment
 */
class Search_Controller extends Controller
{
	/**
	 * Smart tags for results filtering
	 * 
	 * Can be combined in any order
	 * 
	 * Usage - start search query with symbol @ followed by particular tag(s)
	 * 		e.g.: @md - Find only members and devices
	*/
	private $tags = array
	(
		Search_Model::MODEL_MEMBER 	=> 'm',
		Search_Model::MODEL_DEVICE 	=> 'd',
		Search_Model::MODEL_USER	=> 'u',
		Search_Model::MODEL_TOWN	=> 't',
		Search_Model::MODEL_SUBNET	=> 's',
		Search_Model::MODEL_LINK	=> 'l',
	);

	/**
	 * Array with results of search
	 *
	 * @var array
	 */
	private $results = array();

	/**
	 * Only redirects to method simple
	 *
	 * @author Michal Kliment
	 */
	public function index()
	{
		url::redirect('search/simple/' . $this->input->get('keyword'));
	}

	/**
	 * Base method, makes search.
	 * Search result is placed to property $results
	 *
	 * @author Ondrej Fibich, Michal Kliment, Jakub Juračka
	 * @param string $keyword
	 * @param integer $limit Limit of results # Deprecated
	 */
	private function search($keyword = NULL, $limit = NULL)
	{
		// trim and remove unrequired cars from keyword
		$keyword = text::trim($keyword);

		// Find smart tags on the beggining	
		$allowed_tags = '[' . implode('', $this->tags) . ']';	
		$tags = [];	
		if(preg_match("/^@$allowed_tags+/", $keyword, $matches))	
		{	
			// Remove tags from string	
			$keyword = preg_replace("/^@$allowed_tags+/", "", $keyword);	
			$keyword = trim($keyword);	
			if(count($matches))	
			{	
				$t = ltrim($matches[0], '@');	
				$t = str_split($t);	
				foreach($t as $tag)	
				{	
					if(in_array($tag, $this->tags))	
					{	
						$tags[] = array_search($tag, $this->tags);	
					}	
				}	
			} 	
		}

		$mkeyword = preg_replace("/[\[\]!\"#$%&'()*+,\/:;<=>?@\^`{|}~-]/", ' ', $keyword);
		
		// separate keywords
		$keywords = explode(' ', preg_replace("/\s+/", ' ', $mkeyword));

		// variations - if keyword contains many words (> 3) then only create
		// variations that contains all words of keyword but only sorted in many
		// ways. If keyword do not contain many words then make all variations.
		// If keyword contains more then 5 words then disable variations at all.
		$variation_keys = array();

		if (count($keywords) <= 4) // all
		{
			for ($i = count($keywords); $i > 0; $i--)
			{
				$variation_keys = arr::merge($variation_keys, arr::variation($keywords, $i));
			}
		}
		else // only keyword
		{
			$variation_keys = array($mkeyword);
		}

		// search model
		$search_model = new Search_Model();

		// search variables
		$search_rules = Search_Model::get_rules_sorted_by_weight();
		$sums = array();
		$counts = array();
		$total_counts = array();
		$values = array();

		// no rules => empty result
		if (!count($search_rules) || !count($keywords))
		{
			$this->results = array();
			return;
		}

		if(count($tags))
		{
			foreach($search_rules as $k => $rule)
			{
				// Check, if rule model is required
				if(!in_array($rule['model'], $tags))
				{
					unset($search_rules[$k]);
					continue;
				}
			}
		}
		
		// each rule should get oportunity to be searched (reserved limits)
		//$result_limit = !empty($limit) ? ceil($limit / count($search_rules)) : NULL;
		$result_limit = NULL;

		// foreach all search rules
		foreach ($search_rules as $rule)
		{
			// networks is disabled
			if (!Settings::get('networks_enabled') && (
					$rule['model'] == 'device' ||
					$rule['model'] == 'subnet' ||
					$rule['model'] == 'link'
				))
			{
				continue;
			}

			// search only in keyword by default
			$searched_keys = array($keyword);
			
			// variation enabled?
			if (isset($rule['variation_enabled']) && $rule['variation_enabled'])
			{
				$searched_keys = $variation_keys;
			}

			// foreach variations
			foreach ($searched_keys as $key)
			{
				if (isset($total_counts[$rule['model']]))
				{
					$total_counts[$rule['model']]++;
				}
				else
				{
					$total_counts[$rule['model']] = 1;
				}

				$method_result_limit = ceil($result_limit * $rule['limit_weight']);
				$result = $search_model->{$rule['method']}($key, $method_result_limit);

				foreach ($result as $row)
				{
					$titled_value = url::title($row->value, ' ');
					$percent = self::text_similarity($titled_value, url::title($key, ' '));
					
					// rating and informations about this result was not registered yet
					if (!isset($sums[$rule['model']][$row->id]))
					{
						$sums[$rule['model']][$row->id] = 0;
						$counts[$rule['model']][$row->id] = 0;
						$values[$rule['model']][$row->id] = $row;
					}

					// weight to percentage
					$weight = $rule['weight'];
					
					// special treatment if value is same as keyword
					if (!isset($rule['ignore_special_threatment']) ||
						!$rule['ignore_special_threatment'])
					{
						// keyword match with special threatment for 
						// login (we do want to mess tha members)
						if (strtolower(text::trim($keyword)) == strtolower(text::trim($row->value)) &&
							$rule['method'] != 'user_login')
						{
							$weight = 3.5;
						}
						// modified keyword match
						if (strtolower(text::trim($mkeyword)) == strtolower(text::trim($row->value)))
						{
							$weight = 2.5;
						}
						// special treatment if titled value is same as titled modified keyword
						else if (url::title($mkeyword) == $titled_value)
						{
							$weight = 2;
						}
					}
					// special threatment for number results weight if they are equal
					if ($rule['method'] == 'member_id' &&
						intval($keyword) == intval($row->value))
					{
						// member ID is equal => increase weight of this result
						$weight = 6;
					}
					else if ($rule['method'] == 'member_variable_symbol' &&
							 intval($keyword) == intval($row->value))
					{
						// variable key equals to key?
						$weight = 6;
					}
					
					$sums[$rule['model']][$row->id] += $percent * $weight * count(explode(' ', $keyword));
					$counts[$rule['model']][$row->id]++;
				}
			}
		}

		$result_sums = array();
		$this->results = array();

		// transforms to 1-dimensional array
		foreach ($sums as $model => $model_sums)
		{
			foreach ($model_sums as $id => $sum)
			{
				$result_sums[] = $sum;
				$this->results[] = $values[$model][$id];
			}
		}
		
		// sorts results
		array_multisort($result_sums, SORT_DESC, $this->results, SORT_DESC);
	}

	/**
	 * Simple searching, uses method search
	 *
	 * @author Michal Kliment
	 * @param string $keyword
	 * @param integer $limit_results
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function simple($keyword = NULL, $limit_results = 20,
			$page_word = 'page', $page = 1)
	{
		// bad parameter
		if (!$keyword)
		{
			Controller::warning(PARAMETER);
		}

		// searching
		$this->search($keyword);

		$pagination = new Pagination(array
		(
			'base_url'			=> Config::get('lang') . '/search/simple/'
								. $keyword . '/' . $limit_results,
			'uri_segment'		=> 'page',
			'total_items'		=> count($this->results),
			'items_per_page'	=> $limit_results
		));

		// transform variables to integer
		$page = (int) $page;
		$limit_results = (int) $limit_results;

		$from = ($page - 1) * $limit_results;
		$to = $page * $limit_results;

		if ($to >= count($this->results))
		{
			$to = count($this->results) - 1;
		}

		$view = new View('main');
		$view->keyword = $keyword;
		$view->title = $keyword . ' - ' . __('Searching');
		$view->content = new View('search/simple');
		$view->content->keyword = $keyword;
		$view->content->total_items = count($this->results);
		$view->content->pagination = $pagination;
		$view->content->results = $this->results;
		$view->content->from = $from;
		$view->content->to = $to;
		$view->render(TRUE);
	}

	/**
	 * Ajax searching (for whisper)
	 *
	 * @author Michal Kliment
	 * @param integer $count do not change contans unless you know what it will cause!! # Deprecated
	 */
	public function ajax($count = 150)
	{
		$keyword = $this->input->get('q');
		$this->search($keyword, $count);

		// Return just the most relevant results
		$this->results = array_slice($this->results, 0, 50);

		$view = new View('search/ajax');
		$view->total_items = count($this->results);
		$view->results = $this->results;
		$view->keyword = $keyword;
		$view->render(TRUE);
	}

	/**
	 * Global search of the new frontend (q, limit records per group, 5 by
	 * default, at most 100). Reads what the query looks like and ranks what
	 * it finds by tiers, see Search_Engine; the legacy search above is left
	 * as it is.
	 *
	 * @author Jakub Juračka
	 */
	public function frontend()
	{
		$query = new Search_Query($this->input->get('q'));
		$limit = $this->input->get('limit');

		$controller = $this;
		$engine = new Search_Engine(function ($access) use ($controller)
		{
			return $controller->acl_check_view($access[0], $access[1]);
		});

		$groups = $engine->search($query, $limit ? (int) $limit : Search_Engine::PER_GROUP);

		header('Content-type: application/json');

		die(json_encode(array
		(
			'_global' => array
			(
				'uri' => url_lang::base() . 'search/frontend',
				'status_messages' => array()
			),
			'data' => array
			(
				'query' => array
				(
					'text' => $query->text,
					'types' => $query->types,
					'shapes' => self::shapes($query),
					'filter' => $query->filter,
					'words' => $query->words,
					'dropped' => $engine->dropped,
				),
				'groups' => $groups,
			)
		), JSON_INVALID_UTF8_SUBSTITUTE));
	}

	/**
	 * What the query was read as, for the reader to see.
	 *
	 * @param Search_Query $query
	 * @return array
	 */
	private static function shapes(Search_Query $query)
	{
		$shapes = array();

		foreach (array
		(
			'ticket' => $query->ticket, 'cidr' => $query->cidr, 'ip' => $query->ip,
			'email' => $query->email, 'number' => $query->number,
			'phone' => $query->phone, 'phone_end' => $query->phone_end,
			'mac' => $query->mac, 'vat' => $query->vat, 'zip' => $query->zip,
		) as $shape => $value)
		{
			if ($value !== NULL)
			{
				$shapes[] = $shape;
			}
		}

		if ($query->text_search && count($query->words))
		{
			$shapes[] = 'words';
		}

		return $shapes;
	}

	/**
	 * Computes similarity between two strings based on exact match of words
	 * 
	 * 
	 * @param string $text1
	 * @param string $text2
	 * 
	 * @return double
	 */
	private static function text_similarity($text, $key)
	{
		// Compute match by words
		$total = 0;
		$e_key = explode(' ', $key);
		$e_text = explode(' ', $text);

		if(!count($e_text))
		{
			return 0;
		}

		foreach($e_key as $pattern)
		{
			if(preg_match("/$pattern/", $text))
			{
				$total++;
			}
		}

		return $total / count($e_text);
	}
}
