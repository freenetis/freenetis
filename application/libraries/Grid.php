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

require_once dirname(__FILE__) . '/grid/Field.php';
require_once dirname(__FILE__) . '/grid/Action_field.php';
require_once dirname(__FILE__) . '/grid/Action_conditional_field.php';
require_once dirname(__FILE__) . '/grid/Callback_field.php';
require_once dirname(__FILE__) . '/grid/Grouped_action_field.php';
require_once dirname(__FILE__) . '/grid/Order_field.php';
require_once dirname(__FILE__) . '/grid/Order_callback_field.php';
require_once dirname(__FILE__) . '/grid/Link_field.php';
require_once dirname(__FILE__) . '/grid/Order_link_field.php';
require_once dirname(__FILE__) . '/grid/Form_field.php';
require_once dirname(__FILE__) . '/grid/Order_form_field.php';
require_once dirname(__FILE__) . '/grid/Form_Field_Value.php';

/**
 * Grid for display data
 * 
 * @method Field Field(string $column)
 * @method Action_Field action_field(string $column)
 * @method Link_Field link_field(string $column, string $column2)
 * @method Order_Link_Field order_link_field(string $column, string $column2)
 * @method Order_Field order_field(string $column)
 * @method Order_callback_Field order_callback_field(string $column)
 * @method Callback_Field callback_field(string $column)
 * @method Grouped_Action_Field grouped_action_field(string $column)
 * @method Order_Form_Field order_form_field(string $column)
 */
#[\AllowDynamicProperties]
class Grid extends KO7_ArrConverter implements JsonSerializable
{
	protected $fields = [];
	protected $action_fields;
	protected $add_button = FALSE;
	protected $back_button = FALSE;
	protected $base_uri;
	protected $template = 'grid_template';
	protected $title;
	protected $label = NULL;
	protected $use_paginator = true;
	protected $use_selector = true;
	protected $separator = '<br /><br />';
	protected $show_labels = true;
	protected $selector_increace = 30;
	protected $selector_min = 10;
	protected $selector_max_multiplier = 5;
	protected $current = 10;
	protected $style = 'classic';
	protected $uri_segment = 3;
	protected $items_per_page = 10;
	protected $total_items = 0;
	protected $base_url = '';
	protected $order_by;
	protected $a_rec_per_page;
	protected $variables;
	protected $order_by_direction;
	protected $limit_results;
	protected $record_per_page = NULL;
	protected $url_array_ofset = 0;
	protected $query_string;
	protected $filter = '';
	protected $form = FALSE;
	protected $form_submit_value = '';
	protected $form_extra_buttons = array();

	/**
	 * What the new frontend asks before it submits the grid's form.
	 *
	 * @var string|NULL
	 */
	protected $form_confirm = NULL;

	/**
	 * How the new frontend lays this grid out on a phone.
	 *
	 * @var array|NULL
	 */
	protected $mobile_layout = NULL;
	protected $buttons = array();
	protected $selectable = FALSE;
	protected $bulk_actions = array();
	protected $leave_confirm = NULL;
	protected $id = NULL;
	protected $method = 'post';
	protected $pagination;
	protected $selector;
	protected $datasource;
	private $first_add_button;

	/**
	 * Grid construct
	 *
	 * @param string|null $base_uri
	 * @param string $title
	 * @param array|null $config
	 * @param bool $template 
	 */
	public function __construct($base_uri, $title, $config = NULL, $template = FALSE)
	{
		if ($template)
		{
			$this->template = $template;
		}
		
		if (!text::starts_with($base_uri, url::base()))
		{
			$base_uri = url_lang::base() . $base_uri;
		}
		
		$this->template = new View($this->template);
		$this->template->base_uri = $this->base_uri = $base_uri;
		$this->template->title = $title;
		$this->template->label = (isset($config['total_items'])) ? __('Total items') . ': ' . $config['total_items'] : '';
		
		if (is_array($config))
		{
			$this->initialize($config);
		}
		
		// autoset id from url if empty
		if (!$this->id)		
			$this->id = text::str_replace(array('/','_'), '-', url_lang::current(2)).'-grid';

		$this->first_add_button = true;
	}

	/**
	 * Initialize grid with given config
	 *
	 * @param array $config 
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

		if ($this->use_paginator)
		{
			$this->pagination = new Pagination(array
			(
				'base_url'					=> $this->base_url,
				'uri_segment'				=> $this->uri_segment,
				'total_items'				=> $this->total_items,
				'items_per_page'			=> $this->items_per_page,
				'style'						=> $this->style
			));
		}

		if ($this->use_selector)
		{
			$this->selector = new Selector(array
			(
				'current'					=> $this->current,
				'selector_increace'			=> $this->selector_increace,
				'selector_min'				=> $this->selector_min,
				'selector_max_multiplier'	=> $this->selector_max_multiplier
			));
		}

		$this->template->show_labels = $this->show_labels;
	}

	/**
	 * Sets values
	 *
	 * @param string $key
	 * @param mixed $value 
	 */
	public function __set($key, $value)
	{
		$this->$key = $value;
	}

	/**
	 * Adds new button to the top of grid
	 *
	 * @param type $uri			URI of button
	 * @param type $label		Label of button
	 * @param type $options		Options
	 * @param type $help		Help hint
	 */
	public function add_new_button($uri, $label, $options = array(), $help = '')
	{
		$this->buttons[] = (object) array
		(
			"uri" => $uri,
			'label' => __($label),
			'options' => $options,
			'help' => $help
		);
		// $this->buttons[] = html::anchor(
		// 		$uri, __($label), $options
		// ) . (($help == '') ? '' : '&nbsp;' . $help);
	}

	/**
	 * Asks the new frontend to confirm every link followed from the page, as
	 * views/js/members_show_all.php does while registrations are edited.
	 * The legacy HTML render is unaffected.
	 *
	 * @param string $message
	 * @return Grid
	 */
	public function leave_confirm($message)
	{
		$this->leave_confirm = $message;
		return $this;
	}

	/**
	 * Marks the grid's rows as selectable via checkboxes on the new frontend.
	 * Purely additive - the legacy HTML render is unaffected.
	 *
	 * @param bool $enabled
	 * @return Grid
	 */
	public function selectable($enabled = TRUE)
	{
		$this->selectable = $enabled;
		return $this;
	}

	/**
	 * Registers a bulk action, applied by the new frontend to the currently
	 * selected row IDs (sent as ids[] query params to $uri).
	 *
	 * @param string $uri
	 * @param string $label
	 * @param array $options
	 */
	public function add_bulk_action($uri, $label, $options = array())
	{
		$this->bulk_actions[] = (object) array
		(
			"uri" => $uri,
			'label' => __($label),
			'options' => $options
		);
	}

	/**
	 * Adds back button to the top of grid
	 *
	 * @param string $label		Label of button
	 */
	public function add_back_button($label)
	{
		$this->template->back_button = "<a href=\"javascript:history.go(-1)\">" . $label . "</a>";
	}

	/**
	 * Magic __call method. Creates a new form element object.
	 *
	 * @throws  KO7_Exception
	 * @param   string   input type
	 * @param   string   input name
	 * @return  object
	 */
	public function __call($method, $args)
	{
		// Class name
		$field = ucfirst($method);
		// Create the input
		if ($field == 'Order_field' || $field == 'Order_callback_field' ||
			$field == 'Order_form_field' || $field == 'Order_link_field')
		{
			$arguments = array
			(
				'order_by'				=> $this->order_by,
				'order_by_direction'	=> $this->order_by_direction,
				'limit_results'			=> $this->limit_results,
				'record_per_page'		=> $this->record_per_page,
				'url_array_ofset'		=> $this->url_array_ofset,
				'variables'				=> $this->variables,
				'query_string'			=> $this->query_string,
				'use_selector'			=> $this->use_selector,
				'use_paginator'			=> $this->use_paginator
			);
			
			if (!isset($args[1]))
			{
				$args[1] = NULL;
			}
			
			$field = new $field($args[0], $args[1], $arguments);
		}
		else if ($field == 'Grouped_action_field')
		{
			$field = new Grouped_action_field(isset($args[0]) ? $args[0] : NULL);
		}
		else if ($field == 'Link_field')
		{
			$field = new $field($args[0], @$args[1]);
		}
		else
		{
			$field = new $field($args[0]);
		}

		if (!($field instanceof Field))
		{
			throw new KO7_Exception('grige.unknown_field', get_class($field));
		}

		if ($field instanceof Grid_Actionfield)
		{
			$this->action_fields[] = $field;
		}
		else
		{
			$this->fields[] = $field;
		}

		if ($field instanceof Form_Field || $field instanceof Order_Form_Field)
		{
			$this->form = TRUE;
		}

		return $field;
	}

	/**
	 * Load satasource
	 *
	 * @param object $items 
	 */
	public function datasource($items)
	{
		$this->datasource = $items;
		$this->template->items = $items;
	}

	/**
	 * Renders grid
	 *
	 * @return string
	 */
	public function render()
	{
		$btns = [];

		foreach($this->buttons as $btn_option)
		{
			$btns[] = html::anchor(
						$btn_option->uri, __($btn_option->label), $btn_option->options
				) . (($btn_option->help == '') ? '' : '&nbsp;' . $btn_option->help);
		}

		$this->template->buttons = $btns;
		$this->template->filter = $this->filter;
		$this->template->fields = $this->fields;
		$this->template->action_fields = $this->action_fields;
		$this->template->paginator = ($this->use_paginator) ? $this->pagination->create_links('digg') : '';
		$this->template->selector = ($this->use_selector) ? $this->selector->create() : '';
		$this->template->separator = $this->separator;
		$this->template->method = $this->method;
		$this->template->form = $this->form;
		$this->template->form_extra_buttons = $this->form_extra_buttons;
		$this->template->form_submit_value = ($this->form_submit_value != '') ? $this->form_submit_value : __('Update');
		$this->template->id = $this->id;
		return $this->template->render();
	}

	/**
	 * Prepare data for JSON parser
	 * 
	 * @return array
	 */
	/**
	 * json_encode() returns FALSE rather than throwing when it meets something
	 * it cannot represent - a binary column selected into the grid is the usual
	 * cause - and json_decode(FALSE) is NULL, which used to travel on to a
	 * foreach() below and end the request in a fatal error rendered as HTTP 200.
	 * A grid that cannot be serialized has to say so.
	 */
	private static function _reencode($value, $assoc = NULL)
	{
		$encoded = json_encode($value);

		if ($encoded === FALSE)
		{
			throw new Exception(
					'Grid datasource cannot be serialized to JSON: ' .
					json_last_error_msg() .
					'. A binary or non-UTF-8 column is usually the cause; ' .
					'convert it in the query (e.g. HEX()) before it reaches the grid.'
			);
		}

		return ($assoc === NULL)
				? json_decode($encoded)
				: json_decode($encoded, $assoc);
	}

	/**
	 * Columns a row of the datasource never carries to the new frontend,
	 * unless a field of the grid uses them. The queries behind the grids
	 * select more than the grids show (often `d.*` or `u.*`), and the JSON
	 * sends the rows whole: these columns would give the login and the
	 * password of a device, or the password hash of a user, to anyone who
	 * may see the list. The legacy page prints only the fields, so it
	 * shows none of them.
	 *
	 * @var array
	 */
	private static $hidden_columns = array
	(
		'login', 'password', 'application_password', 'password_request'
	);

	/**
	 * Whether a field definition uses the given column: as its name, or as
	 * any value of its settings (the label column of a link, an action's
	 * column, a callback argument ...).
	 *
	 * @param mixed $value  field definitions (arrays and objects)
	 * @param string $column
	 * @return bool
	 */
	private static function _uses_column($value, $column)
	{
		if (is_string($value))
		{
			return $value === $column;
		}

		if (is_array($value) || is_object($value))
		{
			foreach ((array) $value as $item)
			{
				if (self::_uses_column($item, $column))
				{
					return TRUE;
				}
			}
		}

		return FALSE;
	}

	/**
	 * Removes the hidden columns no field uses from the rows of the
	 * datasource (see $hidden_columns).
	 *
	 * @param array $rows  rows as arrays or objects
	 * @param array $fields  field definitions
	 * @return array
	 */
	private static function _strip_hidden_columns($rows, $fields)
	{
		if (!is_array($rows))
		{
			return $rows;
		}

		$columns = array();

		foreach (self::$hidden_columns as $column)
		{
			if (!self::_uses_column($fields, $column))
			{
				$columns[] = $column;
			}
		}

		foreach ($rows as $key => $row)
		{
			foreach ($columns as $column)
			{
				if (is_array($row))
				{
					unset($rows[$key][$column]);
				}
				else if (is_object($row))
				{
					unset($rows[$key]->$column);
				}
			}
		}

		return $rows;
	}

	public function jsonSerialize() : mixed
	{
		return $this->_toArray();
	}

	/**
	 * Returns data as array
	 * 
	 * @return array
	 */
	public function _toArray()
	{
		$data = [];
		$data['fields'] = [];

		foreach($this->fields as $field)
		{
			$f = (array) $field;
			// What kind of column this is. Casting a field to an array loses
			// that, and "has a `type`" does not answer it - only a form field
			// is drawn as a control.
			$f['field_class'] = get_class($field);
			$data['fields'][] = $f;
		}

		$json_format = Request::$accept_type == 'application/json';

		$data['items_per_page'] = $this->record_per_page;
		$data['buttons'] = $this->buttons;
		$data['selectable'] = $this->selectable;
		$data['bulk_actions'] = $this->bulk_actions;
		$data['leave_confirm'] = $this->leave_confirm;
		$data['filter'] = $this->filter;
		$data['action_fields'] = $this->action_fields;
		$data['paginator'] = ($this->use_paginator) ? ($json_format ? $this->pagination : $this->pagination->create_links('digg')) : '';
		$data['selector'] = ($this->use_selector) ? ($json_format ? $this->selector : $this->selector->create()) : '';

		if($this->datasource instanceof ORM_Iterator || $this->datasource instanceof Kohana_Mysqli_Result)
			$data['datasource'] = self::_reencode($this->datasource->as_array());
		else if(is_array($this->datasource))
			$data['datasource'] = self::_reencode(array_values($this->datasource), false);
		else
			$data['datasource'] = self::_reencode($this->datasource, true);
		
		// Preprocess data
		$t = $data['datasource'];
		$t_fields = $data['fields'];
		foreach($t_fields as $f_k => $f)
		{
			if(isset($f['actions_fields']) && is_array($f['actions_fields']))
			{
				$f_name = $f['name'];
				
				foreach($data['datasource'] as $d_k => $d)
				{
					$data['datasource'][$d_k] = (array)$data['datasource'][$d_k];
					$data['datasource'][$d_k][$f_name] = array();
					$da = (array)$d;

					foreach($f['actions_fields'] as $af)
					{
						if(property_exists($af, 'condition') && $af->condition && method_exists('condition', $af->condition) && 
							!call_user_func(array('condition', $af->condition), $d))
						{
							continue;
						}

						if(empty($da[$af->name]))
						{
							continue;
						}

						$url = rtrim($af->url) . '/';
						if(is_array($da))
							$url .= $da[$af->name];
						else if(is_object($da))
						{
							$_k = $da[$af->name];
							$url .= $da->$_k;
						}
						$t = clone $af;
						$t->url = $url;
						$data['datasource'][$d_k][$f_name][] = $t;
					}
				}
			}

			// Apply backend callbacks
			$is_form_field = in_array(@$f['field_class'], array('Form_Field', 'Order_Form_Field'));

			if(!$is_form_field && isset($f['callback']) && isset($f['name']) && callback::is_backend_callback($f['callback']))
			{
				foreach($t as $key => $row)
				{
					$row = (array) $row;
					if(isset($row[$f['name']]))
					{	
						$attr = $f['name'];
						$callback = $f['callback'];

						if(!is_array($callback) && strpos($callback, '::') === false)
						{
							$callback = 'callbacks::' . $callback;
						}

						if(is_callable($callback))
							$data['datasource'][$key]->$attr = $callback((object)$row, $f['name'], $f['args']['callback']);
					}
				}

				// Inform about applied callback
				$data['fields'][$f_k]['applied_callback'] = true;
			}
			else if(isset($f['callback']))
			{
				$data['fields'][$f_k]['applied_callback'] = false;
			}
		}

		$this->add_form_field_values($data);
		$data['datasource'] = self::_strip_hidden_columns(
				$data['datasource'], $data['fields']
		);

		$data['separator'] = $this->separator;
		$data['method'] = $this->method;
		$data['form'] = $this->form;
		$data['form_confirm'] = $this->form_confirm;
		$data['mobile_layout'] = $this->mobile_layout;
		$data['form_extra_buttons'] = $this->form_extra_buttons;
		$data['form_submit_value'] = ($this->form_submit_value != '') ? $this->form_submit_value : __('Update');
		$data['id'] = $this->id;
		return $data;
	}

	/**
	 * Asks before submitting the grid's form.
	 *
	 * views/js/__pieces/notification_activate.php puts a confirm() on the
	 * submit - activating a notification writes to every listed member, and
	 * there is no undo. Purely additive: the old view keeps asking through
	 * that script.
	 *
	 * @param string $message
	 * @return Grid
	 */
	public function form_confirm($message)
	{
		$this->form_confirm = $message;

		return $this;
	}

	/**
	 * Says which columns carry the grid on a phone, where a row of ten does
	 * not fit and the new frontend draws a card instead of a table row.
	 *
	 * Four slots, all optional: `title` is the one column a record is
	 * recognised by, `identifier` the number shown beside it, `badges` the
	 * columns that read as a state or a type, and `meta` the two or three
	 * label/value lines worth seeing without opening the record. Everything
	 * else stays on the card behind a tap.
	 *
	 * Each entry is a column name, or an array with that name under `column`
	 * plus what should differ on a phone - a shorter `label`, or a `callback`
	 * in place of the column's own.
	 *
	 *     $grid->mobile_layout(array
	 *     (
	 *         'title'  => 'name',
	 *         'badges' => array('state', 'type'),
	 *         'meta'   => array('address_point', 'agreed_date'),
	 *     ));
	 *
	 * Purely additive. Without it the frontend works the slots out from the
	 * field metadata it already has, and the old HTML view never reads the
	 * key at all. Columns a grid adds only for some permissions may be named
	 * here freely - the frontend drops what the response did not bring.
	 *
	 * @param array $layout
	 * @return Grid
	 */
	public function mobile_layout($layout)
	{
		$slots = array();

		foreach (array('title', 'identifier') as $slot)
		{
			if (isset($layout[$slot]))
			{
				$slots[$slot] = self::mobile_layout_entry($layout[$slot]);
			}
		}

		foreach (array('badges', 'meta') as $slot)
		{
			if (!isset($layout[$slot]))
			{
				continue;
			}

			$entries = array();

			foreach ((array) $layout[$slot] as $entry)
			{
				$entries[] = self::mobile_layout_entry($entry);
			}

			$slots[$slot] = $entries;
		}

		$this->mobile_layout = count($slots) ? $slots : NULL;

		return $this;
	}

	/**
	 * One slot of a mobile layout, as the frontend reads it.
	 *
	 * @param string|array $entry
	 * @return array
	 */
	private static function mobile_layout_entry($entry)
	{
		if (!is_array($entry))
		{
			return array('column' => (string) $entry);
		}

		$normalized = array('column' => (string) @$entry['column']);

		foreach (array('label', 'callback') as $key)
		{
			if (isset($entry[$key]))
			{
				$normalized[$key] = $entry[$key];
			}
		}

		return $normalized;
	}

	/**
	 * Fills in what each editable cell of the grid holds.
	 *
	 * The old view builds a Form_Input per cell and lets the field's callback
	 * configure and render it (see views/grid_template.php). The new frontend
	 * draws the control itself, so the same callback is handed a
	 * Form_Field_Value instead and what it decided is written into the
	 * datasource - the value, the options where they are per row, the title,
	 * and whether the cell has a control at all.
	 *
	 * A checkbox column is skipped only where the grid is selectable: the
	 * selection column supersedes the old bulk-delete checkbox there. On a
	 * grid without one, that column is a value per row and is filled in like
	 * any other.
	 *
	 * @param array $data  the array being serialized, by reference
	 */
	private function add_form_field_values(&$data)
	{
		foreach ($data['fields'] as $f_k => $f)
		{
			// A checkbox column is left out only where this grid offers a
			// selection of its own, which supersedes the old bulk-delete
			// checkbox. Where it does not, that column is a value per row -
			// whether a member is registered, whether a call was private -
			// and there is nothing else to set it with (JS-17).
			if (!in_array(@$f['field_class'], array('Form_Field', 'Order_Form_Field')) ||
				empty($f['name']) ||
				(@$f['type'] == 'checkbox' && $this->selectable))
			{
				continue;
			}

			$name = $f['name'];
			$callback = @$f['callback'];
			$args = isset($f['args']['callback']) ? $f['args']['callback'] : array();

			foreach ($data['datasource'] as $d_k => $row)
			{
				$row_array = (array) $row;
				$cell = new Form_Field_Value(
						isset($row_array[$name]) ? $row_array[$name] : NULL,
						isset($f['options']) ? $f['options'] : array()
				);

				if ($callback)
				{
					// Some of these callbacks return the HTML and some echo
					// it; neither is wanted here, and an echo in the middle
					// of serializing would land in the response.
					ob_start();
					call_user_func(
							$callback, (object) $row_array, $name, $cell, $args
					);
					ob_end_clean();
				}
				else
				{
					$cell->html();
				}

				if (is_object($data['datasource'][$d_k]))
				{
					$data['datasource'][$d_k]->$name = $cell->as_array();
				}
				else
				{
					$data['datasource'][$d_k][$name] = $cell->as_array();
				}
			}
		}
	}

	/**
	 * Renders grid
	 *
	 * @return string
	 */
	public function __toString()
	{
		return $this->render() ?? '';
	}

}
