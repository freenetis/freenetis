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
 * Helper for realizing IMAP connection and email downloading
 *
 * @author Jakub Juračka
 * 
 * @package Helper
 */
class imap 
{
	/** Holds info about connection status */
	private $is_connected = false;

	/** Mail box connection handler */
	private $mail_box;

	/** Holds info about mailbox  */
	private $mb_info_driver;
	private $mb_info_date;
	private $mb_info_num_msgs;
	private $mb_info_num_recent_msgs;

	/** Target info */
	private $target_url;
	private $login;
	private $password;

	/** @var imap_message[] */
	private $emails;

	public $total_emails;

	/**
	 * Constructor
	 * 
	 * @param string $target_url
	 * @param string $login - email_account
	 * @param string $password
	 * 
	 */
	function __construct($target_url = NULL, $login = NULL, $password = NULL)
	{
		$this->target_url = $target_url ? $target_url : Settings::get('imap_server');
		$this->login = $login ? $login : Settings::get('imap_email');
		$this->password = $password ? $password : Settings::get('imap_password');
	}

	/**
	 * Get overloading
	 */
	public function __get($name)
	{
		return $this->$name;
	}

	/**
	 * Opens connection to inbox
	 * 
	 * @param bool $throwable - Throws exception, if connection is unsuccessfull
	 * 
	 * @throws Exception
	 */
	public function open($throwable = TRUE)
	{
		$this->mail_box = imap_open($this->target_url, $this->login, $this->password);
		$this->is_connected = $this->mail_box ? TRUE : FALSE;

		if($throwable && !$this->is_connected)
		{
			throw new Exception('Cannot connect to target email server.');
		}

		$d = imap_check($this->mail_box);

		if($d)
		{
			$this->mb_info_date = $d->Date;
			$this->mb_info_driver = $d->Driver;
			$this->mb_info_num_msgs = $this->total_emails = $d->Nmsgs;
			$this->mb_info_num_recent_msgs = $d->Recent;
		}
	}

	/**
	 * Loads messages from mailbox
	 * 
	 * @author Jakub Juracka
	 */
	public function load_all_messages()
	{
		$this->emails = [];

		for($i = 0; $i < $this->mb_info_num_msgs; $i++)
		{
			$this->emails[] = $this->get_message($i+1);
		}

		$this->total_emails = count($this->emails);
	}

	/**
	 * Loads just overview of mailbox messages
	 * 
	 * @author Jakub Juracka
	 */
	public function fetch_overview()
	{
		$seq = '1';

		if(!$this->mb_info_num_msgs)
		{
			return [];
		}
		else if($this->mb_info_num_msgs > 1)
		{
			$seq = "1:" . $this->mb_info_num_msgs;
		}

		return imap_fetch_overview($this->mail_box, $seq);
	}

	/**
	 * Returns message index by UID
	 */
	public function get_msg_index_by_uid($uid)
	{
		return imap_msgno($this->mail_box, $uid);
	}
	
	/**
	 * Closes active connection
	 */
	public function close($throwable = TRUE)
	{
		if($this->mail_box)
		{
			imap_close($this->mail_box);
			$this->clean();
		}
		else if($throwable)
		{
			throw new Exception('Connection is not active.');
		}
	}

	/**
	 * Cleans variables
	 */
	private function clean()
	{
		$this->mail_box = null;
		$this->is_connected = false;
	}

	/**
	 * Checks, if driver is connected
	 * 
	 * @return bool
	 */
	public function is_connected()
	{
		return $this->is_connected;
	}

	/**
	 * Returns message from mailbox
	 * 
	 * @param int $msg_index
	 * 
	 * @return null|imap_message
	 */
	public function get_message($msg_index)
	{
		$msg = new imap_message();

		$msg->header = imap_headerinfo($this->mail_box, $msg_index);

		$msg->body_structure = imap_fetchstructure($this->mail_box, $msg_index);

		$msg->body = imap_body($this->mail_box, $msg_index);

		for($i = 0; $i < $msg->body_parts_count; $i++)
		{
			$part_index = $msg->add_part(imap_fetchbody($this->mail_box, $msg_index, $i+1));
			$this->add_contents($msg, $msg_index, $part_index+1);
		}

		return $msg;
	}

	/**
	 * Adds contents to parts
	 * 
	 * @param imap_message $msg
	 * @param int $msg_index
	 * @param string $part_index
	 * 
	 */
	private function add_contents($msg, $msg_index, $part_index)
	{
		$indices = explode('.', $part_index);
		$main_parts = $msg->body_parts;

		if(!count($indices))
		{
			return;
		}

		$ps = &$main_parts;

		foreach($indices as $i)
		{
			if(!$ps) return;

			$k = intval($i) - 1;
			$part = &$ps[$k];
			$ps = property_exists($part, 'parts') ? $part->parts : null;
		}

		$part->content = imap_message::decode_content(imap_fetchbody($this->mail_box, $msg_index, $part_index), $part);

		if(!is_countable($ps))
		{
			return;
		}

		for($i = 0; $i < count($ps); $i++)
		{
			$t = $indices;
			$t[] = $i+1;
			$this->add_contents($msg, $msg_index, implode('.', $t));
		}
	}
}
