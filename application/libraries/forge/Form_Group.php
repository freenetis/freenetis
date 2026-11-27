<?php defined('SYSPATH') or die('No direct script access.');
/**
 * FORGE group library.
 *
 * $Id: Form_Group.php 1923 2008-02-05 14:49:08Z Shadowhand $
 *
 * @package    Forge
 * @author     Kohana Team
 * @copyright  (c) 2007-2008 Kohana Team
 * @license    http://kohanaphp.com/license.html
 * 
 * @method Form_Group rules(string $rules)
 * @method Form_Group class(string $class)
 * @method Form_Group value(string $value)
 * @method Form_Group message(string $message)
 */
#[\AllowDynamicProperties]
class Form_Group extends Forge {

	public $data = array
	(
		'type'  => 'group',
		'class' => 'group',
		'label' => '',
		'message' => ''
	);

	// Input method
	public $method;

	public $current_row = NULL;

	public $row_titles = array();

	public function __construct($label = '', $class = 'group')
	{
		$this->data['class'] = $class;

		// Set dummy data so we don't get errors
		$this->attr['action'] = '';
		$this->attr['method'] = 'post';
		$this->data['label'] = __(ucfirst($label));
	}

	public function __get($key)
	{
		if ($key == 'type')
		{
			return $this->data['type'];
		}
		return parent::__get($key);
	}

	public function __set($key, $val)
	{
		if ($key == 'method')
		{
			$this->attr['method'] = $val;
		}
		$this->$key = $val;
	}

	/**
	 *
	 * @param string $val
	 * @return Form_Group 
	 */
	public function label($val = NULL)
	{
		if ($val === NULL)
		{
			if ($label = $this->data['label'])
			{
				return $this->data['label'];
			}
		}
		else
		{
			$this->data['label'] = ($val === TRUE) ? ucwords(inflector::humanize($this->data['label'])) : $val;
			return $this;
		}
	}

	public function message($val = NULL)
	{
		if ($val === NULL)
		{
			return $this->data['message'];
		}
		else
		{
			$this->data['message'] = $val;
			return $this;
		}
	}
	
	/**
	 * Opens a row of the group: every input added from here on belongs to it.
	 *
	 * A set of rows - a device's interfaces, a template's ports - is one flat
	 * group of inputs named foo[0], foo[1] and so on, which reads as a wall of
	 * fields with nothing saying where one row ends. The rows are declared
	 * here instead, and the new frontend draws each one under its own heading.
	 *
	 * @param mixed $key    what the row is called in the field names
	 * @param string $title what it is called on screen
	 * @return Form_Group
	 */
	public function row($key, $title = NULL)
	{
		$this->current_row = ($key === NULL) ? NULL : (string) $key;

		if ($this->current_row !== NULL)
		{
			$this->row_titles[$this->current_row] = $title;
		}

		return $this;
	}

	public function __call($method, $args)
	{
		$input = parent::__call($method, $args);

		if ($this->current_row !== NULL && $input instanceof Form_Input)
		{
			$input->data['row'] = $this->current_row;
		}

		return $input;
	}

	/**
	 * Sets visibility of group
	 * 
	 * @author Michal Kliment
	 * @param type $val
	 * @return Form_Group 
	 */
	public function visible($val = FALSE)
	{
		if ($this->visible === NULL)
		{
			$this->visible = (bool) $val;
		}
		return $this;
	}

	public function html($template = 'forge_template', $custom = false)
	{
		// No Sir, we don't want any html today thank you
		return;
	}

	/**
	 *
	 * @return array
	 */
	public function jsonSerialize(): mixed
	{
		$data = self::extract_help_from_label($this->data);

		if ($this->visible !== NULL)
		{
			$data['collapsed'] = !$this->visible;
		}

		if (count($this->row_titles))
		{
			$data['rows'] = array();

			foreach ($this->row_titles as $key => $title)
			{
				$data['rows'][] = array('key' => $key, 'title' => $title);
			}
		}

		// A group's hidden inputs are part of the form as much as its visible
		// ones - the legacy view renders them inside the group and the
		// browser posts them - so leaving them out of the JSON meant the new
		// frontend never sent them (JS-05: devices/add carries every
		// interface's name, type and link defaults in hidden fields). They go
		// in a key of their own rather than among the children so nothing
		// tries to draw them.
		return array
		(
			'data' => $data,
			'children' => array_values($this->inputs),
			'hidden' => array_values($this->hidden),
			'rules' => array(),
			'matches' => array(),
			'callbacks' => array(),
			'is_valid' => TRUE,
			'errors' => array(),
			'error_messages' => array()
		);
	}

} // End Form Group
