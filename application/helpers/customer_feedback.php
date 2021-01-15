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
 * Helper for creating feedback
 *
 * Form for fast adding new request
 * 
 * @author Jakub Juracka
 * @package Helper
 */
class customer_feedback
{	
	/**
	 * Target of request
	 */
	private $action;

	/**
	 * Form method
	 */
	private $method = 'POST';

	/**
	 * Specifies small input form name and label
	 */
	private $dropdown_name;
	private $dropdown_label;
	private $dropdown_options;
	private $dropdown_selected;

	/**
	 * Specifies textarea form name and label
	 */
	private $textarea_name;
	private $textarea_label;
	private $textarea_placeholder;

	/**
	 * Submit label
	 */
	private $submit_label;

	/**
	 * Title
	 */
	private $title;


	/**
	 * Contruct of feedback
	 * 
	 * @param bool $use_translation	Use traslations for texts?
	 */
	public function __construct()
	{

	}

	/**
	 * Adds feedback object
	 */
	public static function add()
	{
		return new customer_feedback();
	}

	/**
	 * Adds title
	 * 
	 * @param string $title
	 * 
	 * @return customer_feedback
	 */
	public function title($title)
	{
		$this->title = __($title);
		return $this;
	}

	
	/**
	 * Return text reprezentation of breadcrumbs menu
	 *
	 * @return string
	 */
	public function html()
	{
		$res = '<feedback id="feedback">
			<div class="feedback-title" id="feedback-title">
			<div>' . $this->title . '</div>'
			. html::image(['src' => url::base() . 'media/images/icons/speech.png', 'class' => "feedback-pic"])
			. '</div>
			<div class="feedback-form">
			<form action="' . $this->action . '" method="' . $this->method . '">
			<label>' . $this->dropdown_label . '</label>
			<select type="dropdown" id="type" name="' . $this->dropdown_name . '" class="form-control">';

		foreach($this->dropdown_options as $key => $value)
		{
			$res .= '<option value="' . $key . '"' . ($key == $this->dropdown_selected ? 'selected' : '') . '>' . $value . "</option>";
		}

		$res .= '</select><label>' . $this->textarea_label . '</label>
			<textarea rows="5" class="form-control" placeholder="' . $this->textarea_placeholder . '" name="' . $this->textarea_name . '" required></textarea>
			<button type="submit" class="submit">' . $this->submit_label . '</button>
			</form></div></feedback>';
			
		return $res;
	}
	
	/**
	 * Auto-render on echo
	 */
	public function __toString()
	{
		return $this->html();
	}
	
	/**
	 * Specifies endpoint for request
	 * 
	 * @param string $action - endpoint 
	 * 
	 * @return customer_feedback
	 */
	public function action($action)
	{
		$this->action = url::base() . 'cs/' . $action;
		return $this;
	}
	
	/**
	 * Specifies method for form 
	 * 
	 * @param string $method - POST/GET 
	 * 
	 * @return customer_feedback
	 */
	public function method($method)
	{
		$this->method = $method;
		return $this;
	}

	/**
	 * Specifies small dropdown form name
	 * 
	 * @param string $label
	 * @param string $name
	 * 
	 * @return customer_feedback
	 */
	public function dropdown($label, $name, $options = [], $selected = null)
	{
		$this->dropdown_label = __($label);
		$this->dropdown_name = $name;
		$this->dropdown_options = $options;
		$this->dropdown_selected = $selected;

		return $this;
	}

	/**
	 * Specifies textarea form name
	 * 
	 * @param string $label
	 * @param string $name
	 * 
	 * @return customer_feedback
	 */
	public function textarea($label, $name, $placeholder = "")
	{
		$this->textarea_label = __($label);
		$this->textarea_name = $name;
		$this->textarea_placeholder = __($placeholder);

		return $this;
	}

	/**
	 * Submit button
	 */
	public function submit($label)
	{
		$this->submit_label = __($label);

		return $this;
	}
}
