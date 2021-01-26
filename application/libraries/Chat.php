<?php defined('SYSPATH') or die('No direct script access.');

include_once("application/helpers/callback.php");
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
 * Chat library
 * 
 * @author Jakub Juracka
 */
class Chat {

	/** Data holder */
	private $data;

	/** JSON target function */
	private $json_target;

	/** Title */
	private $title;

	/** Message inputs */
	private $msg_keys = array
	(
		'title' => NULL,
		'text' => NULL,
		'bottom' => NULL,
	);

	private $callbacks = array
	(
		'title' => NULL,
		'text' => NULL,
		'bottom' => NULL
	);

	/** Distingish which msgs should be on the left/right */
	private $right;

	/** Indicates, if message on the left and right should be flipped */
	private $flip = false;

	/** Indicates, if textarea for answers should be active */
	private $active = TRUE;


	/**
	 * Chat constructor
	 *
	 * @return  void
	 */
	public function __construct($title = NULL, $data = array(), $params = array())
	{
		// json target for saving new chet inputs
		if(isset($params['json_target']))
		{
			$this->json_target = $params['json_target'];
		}

		$this->title = $title;
		$this->data = $data;

		if(isset($params['right']))
		{
			$this->right = $params['right'];
		}

		if(isset($params['flip']))
		{
			$this->flip = $params['flip'];
		}

		if(isset($params['active']))
		{
			$this->active = $params['active'];
		}
	}

	/**
	 * Specifies, which data key should be assigned to the message title
	 * 
	 * @param string $key
	 * 
	 * @author Jakub Juracka
	 */
	public function title($key, $callback = NULL)
	{
		$this->msg_keys['title'] = $key;
		$this->callbacks['title'] = $callback;
	}

	/**
	 * Specifies, which data key should be assigned to the message text
	 * 
	 * @param string $key
	 * 
	 * @author Jakub Juracka
	 */
	public function text($key, $callback = NULL)
	{
		$this->msg_keys['text'] = $key;
		$this->callbacks['text'] = $callback;
	}

	/**
	 * Specifies, which data key should be assigned to the message additional info
	 * 
	 * @param string $key
	 * 
	 * @author Jakub Juracka
	 */
	public function additional($key, $callback = NULL)
	{
		$this->msg_keys['bottom'] = $key;
		$this->callbacks['bottom'] = $callback;
	}

	
	/**
	 * Creates the final HTML
	 *
	 * @return  string
	 */
	public function html()
	{
		// Check data
		foreach($this->msg_keys as $key)
		{
			if(!$key)
			{
				return;
			}
		}

		$data = array();

		foreach($this->data as $row)
		{
			$r = [];
			foreach($this->msg_keys as $key)
			{
				if(is_array($row))
				{
					$r[$key] = $row[$key];
				}
				else if (is_object($row))
				{
					$r[$key] = $row->$key;
				}
			}

			if($this->right)
			{
				$key = $this->right;

				if(is_array($row))
				{
					$r[$this->right] = $row[$this->right] ? True : False;
				}
				else if (is_object($row))
				{
					$r[$this->right] = $row->$key ? True : False;
				}
			}

			$data[] = (object)$r;
		}

		$data = (object)$data;

		// Load template
		$view = new View('chat');

		$view->key_title = $this->msg_keys['title'];
		$view->key_text = $this->msg_keys['text'];
		$view->key_bottom = $this->msg_keys['bottom'];
		$view->callbacks = $this->callbacks;
		$view->title = $this->title;
		$view->items = $data;
		$view->json_target = $this->json_target;
		$view->right = $this->right;
		$view->flip = $this->flip;
		$view->active = $this->active;
		return $view->render();
	}

	/**
	 * Returns the form HTML
	 */
	public function __toString()
	{
		return $this->html();
	}

} 
