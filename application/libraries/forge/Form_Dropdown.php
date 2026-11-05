<?php defined('SYSPATH') or die('No direct script access.');
/**
 * FORGE dropdown input library.
 *
 * $Id: Form_Dropdown.php 1923 2008-02-05 14:49:08Z Shadowhand $
 *
 * @package    Forge
 * @author     Kohana Team
 * @copyright  (c) 2007-2008 Kohana Team
 * @license    http://kohanaphp.com/license.html
 * 
 * @method Form_Dropdown label(string $label)
 * @method Form_Dropdown rules(string $rules)
 * @method Form_Dropdown class(string $class)
 * @method Form_Dropdown options(array $options)
 * @method Form_Dropdown selected(int $selected_index)
 */
class Form_Dropdown extends Form_Input {

	public $data = array
	(
		'type' => 'dropdown',
		'class' => 'dropdown',
		'name'  => '',
	);

	protected $protec = array('type');

	public function __get($key)
	{
		if ($key == 'value')
		{
			return $this->selected;
		}

		return parent::__get($key);
	}

	public function html_element()
	{
		// Import base data
		$base_data = $this->data;
		if (in_array ("required", $this->rules))
			$base_data['class'] .= " required";

		// Get the options and default selection
		$options = arr::remove('options', $base_data);
		$selected = arr::remove('selected', $base_data);
		arr::remove('label', $base_data);
		$add_button = arr::remove('add_button', $base_data);
		$add_button_title = arr::remove('add_button_title', $base_data);
		$filter_button = arr::remove('filter_button', $base_data);
		$filter_button_title = arr::remove('filter_button_title', $base_data);
		// only meaningful to the new frontend's async search dropdowns - the
		// old HTML rendering has no use for it and, left in, its array value
		// crashes form::attributes()/html::attributes() below.
		arr::remove('search_options', $base_data);

		$html = form::dropdown($base_data, $options, $selected);
		
		if ($add_button)
		{
			$html .= '&nbsp;' . html::anchor(
				$this->data['add_button'], html::image(array
				(
					'src'	=> 'media/images/icons/ico_add.gif',
					'id'	=> $this->data['name'] . '_add_button'
				)), array
				(
					'class'	=> 'popup-add popup_link',
					'title' => $add_button_title
				)
			);
		}
		
		if ($filter_button)
		{
			$html .= '&nbsp;' . html::anchor(
				$this->data['filter_button'], html::image(array
				(
					'src'	=> 'media/images/icons/filter.png',
					'id'	=> $this->data['name'] . '_filter_button'
				)), array
				(
					'class'	=> 'popup-filter popup_link isReloadOff loadOnlyOnFirst',
					'title' => $filter_button_title
				)
			);
		}
		
		return $html;
	}

	/**
	 * Add button for adding object to drobdown.
	 * Content of dropdown is automatically update after adding by AJAX.
	 * 
	 * @author Ondřej Fibich, Michal Kliment
	 * @param string $controller	Controller to add
	 * @param string $method		Method of controller [optional]
	 * @param string $args			Other arguments of controller [optional]
	 * @return						Form_Dropdown
	 */
	/**
	 * Add button for filtering objects to drobdown.
	 * Content of dropdown is automatically update after submit by AJAX.
	 * 
	 * @author Michal Kliment
	 * @param string $controller
	 * @param string $method
	 * @param string $args
	 * @return \Form_Dropdown
	 */
	public function filter_button($controller = NULL, $method = 'filter', $args = '')
	{
		if (empty($controller))
		{
			return;
		}
		
		$url = $controller.'/'.$method;
		
		if (!empty($args))
		{
			$url .= '/'.$args;
		}
		
		$this->data['filter_button'] = $url;
		$this->data['filter_button_title'] = __('Filter '.$controller);
		
		return $this;
	}

	/**
	 * Marks this dropdown as loaded by server-side search on the frontend.
	 *
	 * @param string $url JSON endpoint returning grouped option data
	 * @param integer $minimum_input_length
	 * @param string $placeholder
	 * @return Form_Dropdown
	 */
	public function search_options($url, $minimum_input_length = 2, $placeholder = NULL, $params = array())
	{
		$this->data['search_options'] = array
		(
			'url' => $url,
			'minimum_input_length' => intval($minimum_input_length)
		);

		if ($placeholder !== NULL)
		{
			$this->data['search_options']['placeholder'] = __($placeholder);
		}

		if (!empty($params))
		{
			$this->data['search_options']['params'] = $params;
		}

		return $this;
	}

	/**
	 * Marks this dropdown as asynchronously loaded by the frontend.
	 *
	 * @deprecated Use search_options() for searchable remote dropdowns.
	 * @param string $url JSON endpoint returning grouped option data
	 * @param integer $minimum_input_length
	 * @return Form_Dropdown
	 */
	public function async_options($url, $minimum_input_length = 2)
	{
		$this->search_options($url, $minimum_input_length);

		return $this;
	}

	protected function load_value()
	{
		if (is_bool($this->valid))
			return;
		
		$this->data['selected'] = $this->input_value($this->name);
	}

	/**
	 * Runs validation and returns the element HTML.
	 *
	 * @return  string
	 */
	public function html()
	{
		// sets selected value to a value of GET parameter with same name (request #614)
		$value = Input::instance()->get($this->name());
		
		if(!empty($value))
		{
			$key = array_search(urldecode($value), $this->data['options']);
			
			if ($key !== false)
				$this->selected ($key);
		}
		
		// Make sure validation runs
		$this->validate();

		return $this->html_element();
	}

	public function jsonSerialize(): mixed
	{
		$json = parent::jsonSerialize();

		if (isset($json['data']['options']) && is_array($json['data']['options']))
		{
			$json['data']['options'] = self::listed_options($json['data']['options']);
		}

		return $json;
	}

	/**
	 * The options as a list, so the order they were built in survives.
	 *
	 * Keyed by the option's own value, they reach the new frontend as a JSON
	 * object, and a JavaScript object puts whole-number keys in ascending
	 * order - the order a list of users sorted by anything but their id is
	 * lost before it is ever read. A group keeps its name as the key; group
	 * names are words, which an object leaves alone.
	 *
	 * @param array $options
	 * @return array
	 */
	private static function listed_options($options)
	{
		$listed = array();

		foreach ($options as $value => $label)
		{
			if (is_array($label))
			{
				$listed[$value] = self::listed_options($label);
				continue;
			}

			$listed[] = array
			(
				'id' => (string) $value,
				'name' => $label
			);
		}

		return $listed;
	}

} // End Form Dropdown
