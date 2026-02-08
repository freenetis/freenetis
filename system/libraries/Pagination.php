<?php defined('SYSPATH') or die('No direct script access.');
/**
 * Pagination library.
 *
 * $Id: Pagination.php 1911 2008-02-04 16:13:16Z PugFish $
 *
 * @package    Core
 * @author     Kohana Team
 * @copyright  (c) 2007-2008 Kohana Team
 * @license    http://kohanaphp.com/license.html
 */
class Pagination extends KO7_ArrConverter implements JsonSerializable
{

	// Config values
	protected $base_url       = '';
	protected $directory      = 'pagination';
	protected $style          = 'classic';
	protected $uri_segment    = 3;
	protected $items_per_page = 10;
	protected $total_items    = 0;

	// Automatically generated values
	protected $url;
	protected $current_page;
	protected $total_pages;
	protected $current_first_item;
	protected $current_last_item;
	protected $first_page;
	protected $last_page;
	protected $previous_page;
	protected $next_page;
	protected $sql_offset;
	protected $sql_limit;

	/**
	 * Constructs the Pagination object.
	 *
	 * @param   array  configuration
	 * @return  void
	 */
	public function __construct($config = array())
	{
		// Load configuration
		$config += (array) Config::get('pagination', FALSE, FALSE);

		$this->initialize($config);

		Log::add('debug', 'Pagination Library initialized');
	}

	/**
	 * Sets or overwrites (some) config values.
	 *
	 * @param   array  configuration
	 * @return  void
	 */
	public function initialize($config = array())
	{
		// Assign config values to the object
		foreach ($config as $key => $value)
		{
			if (property_exists($this, $key))
			{
				$this->$key = $value;
			}
		}

		// Clean view directory
		$this->directory = trim($this->directory, '/').'/';
		
		/**
		 * Hack to work with anchor's segment of URL
		 * 
		 * @author Michal Kliment
		 */
		if (strpos($this->base_url, '#') !== FALSE)
		{
			list($this->base_url, $anchor) = explode('#',$this->base_url);
		
			if ($anchor != '')
				$anchor = '#'.$anchor;
		}
		else
			$anchor = '';

		// Start building a generic URL
		$this->url = ($this->base_url == '') ? Router::$segments : explode('/', trim($this->base_url, '/'));

		// Convert uri 'label' to corresponding integer if needed
		if (is_string($this->uri_segment))
		{
			if (($key = array_search($this->uri_segment, $this->url)) === FALSE)
			{
				// If uri 'label' is not found, auto add it to base_url
				$this->url[] = $this->uri_segment;
				$this->uri_segment = count($this->url) + 1;
			}
			else
			{
				$this->uri_segment = $key + 2;
			}
		}

		// Create a generic URL with query string and {page} number placeholder
		$this->url[$this->uri_segment - 1] = '{page}';
		$this->url = url::site(implode('/', $this->url)).Router::$query_string.$anchor;

		$segments = explode("/", KO7::instance()->uri);
		$segment = (isset($segments[$this->uri_segment-1])) ? $segments[$this->uri_segment-1] : 1;

		// Core pagination values
		$this->total_items        = (int) max(0, $this->total_items);
		$this->items_per_page     = (int) max(1, $this->items_per_page);
		$this->total_pages        = (int) $this->items_per_page ? ceil($this->total_items / $this->items_per_page) : 0;
		$this->current_page       = (int) min($segment, max(1, $this->total_pages));
		$this->current_first_item = (int) min((($this->current_page - 1) * $this->items_per_page) + 1, $this->total_items);
		$this->current_last_item  = (int) min($this->current_first_item + $this->items_per_page - 1, $this->total_items);

		// If there is no first/last/previous/next page, relative to the
		// current page, value is set to FALSE. Valid page number otherwise.
		$this->first_page         = ($this->current_page == 1) ? FALSE : 1;
		$this->last_page          = ($this->current_page >= $this->total_pages) ? FALSE : $this->total_pages;
		$this->previous_page      = ($this->current_page > 1) ? $this->current_page - 1 : FALSE;
		$this->next_page          = ($this->current_page < $this->total_pages) ? $this->current_page + 1 : FALSE;

		// SQL values
		$this->sql_offset         = (int) ($this->current_page - 1) * $this->items_per_page;
		$this->sql_limit          = sprintf(' LIMIT %d OFFSET %d ', $this->items_per_page, $this->sql_offset);
	}

	/**
	 * Generates the HTML for the chosen pagination style.
	 *
	 * @param   string  pagination style
	 * @return  string  pagination html
	 */
	public function create_links($style = NULL)
	{
		$style = (isset($style)) ? $style : $this->style;
		$view = new View($this->directory.$style, get_object_vars($this));
		return $view->render();
	}

	/**
	 * Magically converts pagination object to string.
	 *
	 * @return  string  pagination html
	 */
	public function __toString()
	{
		return $this->create_links();
	}

	/**
	 * Magically gets a pagination variable.
	 *
	 * @param   string  variable key
	 * @return  mixed   variable value if the key is found
	 * @return  void    if the key is not found
	 */
	public function __get($key)
	{
		if (isset($this->$key))
			return $this->$key;
	}

	/**
	 * Gets the SQL offset of the first row to return. Deprecated.
	 *
	 * @return  integer  sql offset
	 */
	public function sql_offset()
	{
		return $this->sql_offset;
	}

	/**
	 * Generates the complete SQL LIMIT clause. Deprecated.
	 *
	 * @return  string  sql limit clause
	 */
	public function sql_limit()
	{
		return $this->sql_limit;
	}

	
	/**
	 * Prepare data for JSON parser
	 * 
	 * @return array
	 */
	public function jsonSerialize() : mixed
	{
		return array
		(
			'base_url' => $this->base_url,
			'directory' => $this->directory,
			'style' => $this->style,
			'uri_segment' => $this->uri_segment,
			'items_per_page' => $this->items_per_page,
			'total_items' => $this->total_items,
			'url' => $this->url,
			'current_page' => $this->current_page,
			'total_pages' => $this->total_pages,
			'current_first_item' => $this->current_first_item,
			'current_last_item' => $this->current_last_item,
			'first_page' => $this->first_page,
			'last_page' => $this->last_page,
			'previous_page' => $this->previous_page,
			'next_page' => $this->next_page,
			'sql_offset' => $this->sql_offset,
			'sql_limit' => $this->sql_limit,
		);
	}

} // End Pagination Class