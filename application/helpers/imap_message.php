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
 * Holds info about smtp message
 */
#[\AllowDynamicProperties]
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
			$this->body_parts_count = is_countable($this->body_parts_types) ? count($this->body_parts_types) : 0;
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

		$p .= '/' . strtolower(self::get_val($obj, 'subtype') ?? "");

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

		if(!$index)
		{
			return 0;
		}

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
		// test if part has encoding and parameters
		if (!test::object_has_attributes($part, array('encoding', 'parameters')))
			return FALSE;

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

			if(strtolower($param->attribute ?? "") == 'name' || 
				strtolower($param->attribute ?? "") == 'filename')
			{
				$filename = imap_utf8($param->value ?? "");
			}
		}

		if($part->ifdescription)
		{
			$part->description = imap_utf8($part->description);
		}

		$part->isAttachment = ($part->ifdisposition && strtolower($part->disposition ?? "") == 'attachment');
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
			return "";
		}

		return $object->$attr;
	}
}