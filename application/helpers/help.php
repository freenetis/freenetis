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
 * Helper used for user help hint, which are displayed in system.
 *
 * @package    Helper
 * @author     Jiri Svitak
 */
class help
{
	/**
	 * Shows help circle with hint message. Useful for fields in forms and tables.
	 * 
	 * @author Jiri Svitak
	 * @param string	$message	message key, used in translation array in i18n file help.php
	 * @param array		$args		arguments to translation
	 * @return string				HTML
	 */
	public static function hint($message, $args = array())
	{
		return new help_hinter($message, $args);
	}
}

/**
 * Help hinter which can be serialized to JSON.
 */
class help_hinter implements JsonSerializable
{
	/** @var string */
	private $message;

	/**
	 * Constuctor
	 */
	public function __construct($message_key, $args = array())
	{
		$this->message = url_lang::lang('help.'.$message_key, $args);
	}

	/**
	 * Returns HTML
	 * 
	 * @return string
	 */
	public function __toString()
	{
		return html::image(array
		(
			'src'	=> 'media/images/icons/help_small.png',
			'alt'	=> $this->message,
			'title'	=> $this->message,
			'class'	=> 'help_hint'
		));
	}

	/**
	 * Prepare data for JSON parser
	 * 
	 * @return array
	 */
	public function jsonSerialize() : mixed
	{
		return $this->message;
	}
}

