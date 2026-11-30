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
 * What a grid's form field would have rendered, as the values behind it.
 *
 * A form field's cell is drawn by a callback that is handed the input object
 * and configures it - notification_form_field() works out which of activate /
 * keep / deactivate a member should get, vote_form_field() adds the vote
 * options this particular work allows - and then renders it. The new frontend
 * draws the control itself and needs those decisions, not the HTML.
 *
 * So the callbacks are given this instead of a Form_Input. It answers to what
 * they do to an input and writes it down; render() is what says the cell got
 * a control at all, since a callback that decides this row has none simply
 * never renders (Votes_Controller::vote_form_field on a work already voted).
 *
 * @author Jakub Juracka
 */
class Form_Field_Value
{
	/** @var array */
	public $options = array();

	/** @var mixed */
	public $value = NULL;

	/** @var string|NULL */
	public $title = NULL;

	/** @var bool  whether the callback rendered anything */
	public $rendered = FALSE;

	public function __construct($value = NULL, $options = array())
	{
		$this->value = $value;
		$this->options = is_array($options) ? $options : array();
	}

	public function options($options = NULL)
	{
		if ($options === NULL)
		{
			return $this->options;
		}

		$this->options = (array) $options;

		return $this;
	}

	public function selected($value)
	{
		$this->value = $value;

		return $this;
	}

	public function value($value)
	{
		$this->value = $value;

		return $this;
	}

	public function checked($checked)
	{
		$this->value = $checked ? 1 : 0;

		return $this;
	}

	public function title($title)
	{
		$this->title = $title;

		return $this;
	}

	public function html()
	{
		$this->rendered = TRUE;

		return '';
	}

	/**
	 * Everything else a callback might set on an input - rules, classes,
	 * styles - says nothing about what the cell holds.
	 */
	public function __call($method, $arguments)
	{
		return $this;
	}

	public function as_array()
	{
		return array
		(
			'value' => $this->value,
			'options' => $this->options,
			'title' => $this->title,
			'editable' => $this->rendered,
		);
	}
}
