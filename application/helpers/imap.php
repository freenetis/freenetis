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

		$msg->header = imap_header($this->mail_box, $msg_index);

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

		for($i = 0; $i < count($ps); $i++)
		{
			$t = $indices;
			$t[] = $i+1;
			$this->add_contents($msg, $msg_index, implode('.', $t));
		}
	}
} 


/**
 * Holds info about smtp message
 */
class imap_message
{
	// #### HEADER #####
	/** Header info holder */
	private $header;

	/** Header receive info */
	private $date;
	private $receiver_name;
	private $receiver_email;
	private $all_receivers = [];

	/** Email subject */
	private $subject;

	/** Message uniquie ID */
	private $message_id;

	/** Message in_reply_to */
	private $in_reply_to;

	/** Message references */
	private $references = [];

	/** Message index */
	private $message_index;

	/** Sender info */
	private $sender_name;
	private $sender_email;

	/** Reply info */
	private $reply_data = [];

	/** Message status info */
	private $is_recent;
	private $is_unseen;
	private $is_flagged;
	private $is_answered;
	private $is_deleted;
	private $is_draft;
	private $size;

	// #### BODY #####
	private $body;
	private $body_structure;
	private $body_params = [];

	private $body_type;
	private $body_encoding;
	private $body_subtype;

	/** Body parts */
	private $body_parts_count = 0;
	private $body_parts_types = [];
	private $body_parts = [];


	public function __set($name, $value)
	{
		// Parsing header ingo
		if($name == 'header')
		{
			if(!is_object($value))
			{
				throw new Exception('Value must be an object.');
			}

			$this->$name = $d = $value;

			$subject = self::get_val($d, 'subject');

			// Parse header info
			$this->date = date("Y-m-d H:i:s", $d->udate);
			$this->subject = $subject !== null ? iconv_mime_decode($subject) : "";
			$this->in_reply_to = self::get_val($d, 'in_reply_to');
			$this->message_id = $d->message_id;
			$this->references = self::get_val($d, 'references');
			$this->size = $d->Size;
			$this->message_index = $d->Msgno;
			$this->is_recent = $d->Recent;
			$this->is_unseen = $d->Unseen;
			$this->is_flagged = $d->Flagged;
			$this->is_answered = $d->Answered;
			$this->is_deleted = $d->Deleted;
			$this->is_draft = $d->Draft;

			$value->mime = self::get_mime($value);

			// Parse receivers
			$rec_par = property_exists($value, 'to') ? "to" : "bcc";

			if(property_exists($value, $rec_par))
			{
				foreach($value->$rec_par as $index => $r)
				{
					if($index == 0)
					{
						$this->receiver_email = self::get_val($r, 'mailbox') . '@' . self::get_val($r, "host");
						$this->receiver_name = imap_utf8(self::get_val($r, 'personal'));
					}

					$this->all_receivers[] = array
					(
						'name' =>  imap_utf8(self::get_val($r, 'personal')),
						'email' => self::get_val($r, 'mailbox') . '@' . self::get_val($r, "host")
					);
				}
			}

			// Parse sender
			if(count($value->from))
			{
				$t = $value->from[0];
				$this->sender_email = self::get_val($t, 'mailbox') . '@' . self::get_val($t, "host");
				$this->sender_name = imap_utf8(self::get_val($t, 'personal'));;
			}
			else if(count($value->sender))
			{
				$t = $value->sender[0];
				$this->sender_email = self::get_val($t, 'mailbox') . '@' . self::get_val($t, "host");
				$this->sender_name = imap_utf8(self::get_val($t, 'personal'));;
			}

			// Parse reply
			foreach($value->reply_to as $r)
			{
				$this->reply_data[] = array
				(
					'name' => imap_utf8(self::get_val($r, 'personal')),
					'email' => self::get_val($r, 'mailbox') . '@' . self::get_val($r, "host")
				);
			}
		}
		else if($name == 'body_structure')
		{
			if(!is_object($value))
			{
				throw new Exception('Value must be an object.');
			}

			$this->body_structure = $value;
			$this->body_type = $value->type;
			$this->body_encoding = $value->encoding;
			$this->body_subtype = self::get_val($value, 'subtype');
			$this->body_mime = $value;
			$this->body_params = self::get_val($value, 'parameters');

			$this->body_parts_types = self::get_val($value, 'parts');
			$this->body_parts_count = count($this->body_parts_types);
		}
		else
		{
			$this->$name = $value;
		}
	}

	public function __get($name)
	{
		return $this->$name;
	}

	/**
	 * Returns MIME
	 * 
	 */
	private static function get_mime($obj)
	{
		$p = "";

		switch(self::get_val($obj, 'type'))
		{
			case TYPEMULTIPART:
				$p = 'multipart';
				break;
			case TYPEAPPLICATION:
				$p = 'application';
				break;
			case TYPEIMAGE:
				$p = 'image';
				break;
			case TYPEMESSAGE:
				$p = 'message';
				break;
			case TYPEAUDIO:
				$p = 'audio';
				break;
			case TYPEMESSAGE:
				$p = 'message';
				break;
			case TYPETEXT:
				$p = 'text';
				break;
			case TYPEVIDEO:
				$p = 'video';
				break;
		}

		if(!$p)
		{
			return null;
		}

		$p .= '/' . strtolower(self::get_val($obj, 'subtype'));

		return $p;
	}

	/**
	 * Add part info
	 * 
	 * @param string $content
	 * 
	 * @return int
	 */
	public function add_part($content)
	{
		// Proccess data
		$index = count($this->body_parts);
		$p = $this->body_parts_types[$index];

		$p = self::parse_part($content, $p);

		$this->body_parts[] = $p;

		return count($this->body_parts) - 1;
	}

	/**
	 * Decodes content of part
	 * 
	 * @return string
	 */
	public static function decode_content($content, $part)
	{
		switch($part->encoding)
		{
			case ENCBASE64:
				$content = imap_base64($content);
				break;
			case ENCQUOTEDPRINTABLE:
				$content = imap_qprint($content);
				break;
			case ENC8BIT:
				$content = imap_utf8($content);
				break;
		}

		foreach($part->parameters as $param)
		{
			if(strtolower($param->attribute) == 'charset')
			{
				$content = iconv($param->value, 'UTF-8', $content);;
			}
		}

		return $content;
	}

	/**
	 * Parses part of message
	 * 
	 * @param string $content
	 * @param object $part
	 * 
	 * @return object
	 */
	private static function parse_part($content, $part)
	{
		// Proccess parts if exists
		if(self::get_val($part, 'parts'))
		{
			$ps = [];
			foreach($part->parts as $p)
			{
				$ps[] = self::parse_part('', $p);
			}

			$part->parts = $ps;
		}

		$filename = '';

		foreach($part->parameters as $param)
		{

			if(strtolower($param->attribute) == 'name' || 
				strtolower($param->attribute) == 'filename')
			{
				$filename = imap_utf8($param->value);
			}
		}

		if($part->ifdescription)
		{
			$part->description = imap_utf8($part->description);
		}

		$part->isAttachment = ($part->ifdisposition && strtolower($part->disposition) == 'attachment');
		$part->filename = $filename;
		$part->mime = self::get_mime($part);
	
		return $part;
	}

	/**
	 * Returns parts of message
	 * 
	 * @param int $type
	 * 
	 * @return array|null if not exists
	 */
	public function get_parts_by_type($type = TYPETEXT, $inline = false)
	{
		if(!count($this->body_parts))
		{
			return null;
		}

		if(!function_exists('rec_types'))
		{
			function rec_types($part, $type, $inline)
			{
				$res = [];

				if($part->type == $type)
				{
					if($inline && $part->ifdisposition && strtolower($part->disposition) == 'inline')
					{
						$res[] = $part;
					}
					else if(!$inline)
					{
						$res[] = $part;
					}
				}

				if(property_exists($part, 'parts'))
				{
					foreach($part->parts as $p)
					{
						$t = rec_types($p, $type, $inline);

						if(count($t))
						{
							$res = array_merge($res, $t);
						}
					}
				}

				return $res;
			}
		}

		$result = [];

		foreach($this->body_parts as $part)
		{
			// Reccursive
			$result = array_merge($result, rec_types($part, $type, $inline));
		}

		return $result;
	}

	

	/**
	 * Returns message attachments
	 * 
	 * @return array
	 */
	public function get_attachments()
	{
		if(!function_exists('rec_attachments'))
		{
			function rec_attachments($part)
			{
				$res = [];

				if($part->isAttachment)
				{
					$res[] = $part;
				}

				if(property_exists($part, 'parts'))
				{
					foreach($part->parts as $p)
					{
						$t = rec_attachments($p);

						if(count($t))
						{
							$res = array_merge($res, $t);
						}
					}
				}

				return $res;
			}
		}

		$res = [];

		foreach($this->body_parts as $part)
		{
			$res = array_merge($res, rec_attachments($part));
		}

		return $res;
	}

	/**
	 * Returns email content
	 * 
	 * @param bool $prefer_plain_text - Text without HTML tags
	 * @param bool $nested - Internal param controlling infinity loop
	 * 
	 * @return string
	 */
	public function get_email_content($prefer_plain_text = FALSE, $nested = FALSE)
	{
		// Target mime
		$mime = $prefer_plain_text ? 'text/plain' : 'text/html';

		if(!function_exists('rec'))
		{
			function rec($part, $target_mime)
			{
				if($part->mime == $target_mime)
				{
					return $part->content;
				}

				if(property_exists($part, 'parts'))
				{
					foreach($part->parts as $p)
					{
						$t = rec($p, $target_mime);

						if($t)
						{
							return $t;
						}
					}
				}

				return null;
			}
		}

		foreach($this->body_parts as $part)
		{
			$t = rec($part, $mime);

			if($t)
			{
				return $t;
			}
		}

		// If not found, try to different option
		if(!$nested)
		{
			return $this->get_email_content(!$prefer_plain_text, TRUE);
		}

		// If not found, return whole body
		return $this->body;
	}


	/**
	 * Returns attr value of object if exists
	 * 
	 * @param object $object
	 * @param string $attr
	 * 
	 * @return mixed
	 */
	private static function get_val($object, $attr)
	{
		if(!property_exists($object, $attr))
		{
			return null;
		}

		return $object->$attr;
	}
}