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
 * SMS driver for Soundwin V100
 * 
 * @author Roman Sevcik, Ondrej Fibich
 */
class Sms_Soudvinv100 extends Sms
{
	/**
	 * Count of parts of sended SMS
	 *
	 * @var integer
	 */
    private $parts;
	
	/**
	 * Recieved messages
	 *
	 * @var array
	 */
    private $messages = array();
	
	/**
	 * Status of message or FALSE if there is no sended message.
	 *
	 * @var mixed
	 */
	private $status = FALSE;
	
	/**
	 * Error report or FALSE if there is no error.
	 *
	 * @var mixed
	 */
	private $error = FALSE;

	/**
	 * Construct cannot be called from outside
	 */
    protected function __construct()
    {
    }

	/**
	 * Test if connection to server is OK
	 *
	 * @return bool
	 */
    public function test_conn()
	{
		$curl = curl_init();
		curl_setopt($curl, CURLOPT_URL, 'http://' . $this->hostname);
		curl_setopt($curl, CURLOPT_USERPWD, $this->user . ':' . $this->password);
		curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($curl, CURLOPT_TIMEOUT, 30);

		$result = curl_exec($curl);
		curl_close($curl);

		if ($result == '' || $result === null)
		{
			$this->status = FALSE;
			$this->error = 0;
			return false;
		}
		else
		{
			$this->status = 0;
			$this->error = FALSE;
			return true;
		}
	}

	/**
	 * Gets recieved messages after receive
	 * 
	 * @return array
	 */
	public function get_received_messages()
    {
        return $this->messages;
    }

	/**
	 * Try to send SMS messages
	 *
	 * @param string $sender	Sender of message (not used)
	 * @param string $recipient	Recipier of message
	 * @param string $message	Text of message
	 * @return boolean			FALSE on error TRUE on success 
	 */
	public function send($sender, $recipient, $message)
	{
		if (!$this->test_conn())
		{
			return false;
		}
		
		$this->parts = 0;
		
		if (!text::starts_with($recipient, '+'))
		{
			$recipient = '+' . $recipient;
		}
		
		$messages = array();
		
		if (strlen($message) > 160)
		{
			$parts = text::split($message, 150);
			
			foreach ($parts as $i => $part)
			{
				$messages[] = ($i+1) . "/" . count($parts) . " " .$part;
			}
		}
		else
		{
			$messages[] = $message;
		}
		
		$this->status = 0;
		$this->error = FALSE;
		
		$curl = curl_init();
		
		curl_setopt($curl, CURLOPT_URL, 'http://' . $this->hostname . '/do_gsm_sms.cgi');
		curl_setopt($curl, CURLOPT_USERPWD, $this->user . ':' . $this->password);
		curl_setopt($curl, CURLOPT_POST, 1);
		curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($curl, CURLOPT_TIMEOUT, 30);
		
		foreach ($messages as $message)
		{
			$this->parts++;
			
			$vars = array
			(
				'sms_number'	=> $recipient,
				'max_digit'		=> $message
			);

			$data = http_build_query($vars);
			
			curl_setopt($curl, CURLOPT_POSTFIELDS, $data);

			$result = curl_exec($curl);

			if ($result == '' || $result === null)
			{
				$this->status = FALSE;
				$this->error = 1;
			}
			
			sleep (5);
		}
		
		curl_close($curl);
		
		if ($this->status !== FALSE)
		{
			return TRUE;
		}
		else
		{
			return FALSE;
		}
	}

	/**
	 * Try to receive SMS messages
	 *
	 * @return boolean		FALSE on error TRUE on success 
	 */
    public final function receive()
    {
		if (!$this->test_conn())
		{
			return false;
		}

		$curl = curl_init();
		curl_setopt($curl, CURLOPT_URL, 'http://' . $this->hostname . '/sms.message');
		curl_setopt($curl, CURLOPT_USERPWD, $this->user . ':' . $this->password);
		curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($curl, CURLOPT_TIMEOUT, 30);

		$result = curl_exec($curl);
		curl_close($curl);

		if ($result == '' || $result === null)
		{
			$this->error = 1;
			$this->status = FALSE;
			return false;
		}
		else
		{			
			$lines = explode("\n", $result);

			$sms = array();

			foreach ($lines as $line)
			{
				
				$message = substr($line, strpos($line, 'From:'));

				if (stristr($message, 'From:') != FALSE &&
					stristr($message, 'Date:') != FALSE &&
					stristr($message, 'Message:') != FALSE)
				{
					$item = new stdClass();
					
					$sub_message = explode('Date:', $message);

					$from = str_replace('+', '', $sub_message[0]);

					$from = trim($from);
					$item->sender = substr($from, 5);
					$item->date = substr($sub_message[1], 0, 17);
		
					$text = substr(
							substr($sub_message[1], 26), 0,
							strlen(substr($sub_message[1], 26)) - 2
					);
					
					// string contains diacritics, is encoded in UTF-16
					if (substr($text, 0, 2) == '00')
					{
						// encode it to UTF-8
						$chars = str_split($text, 4);
						
						$text = '';
						foreach ($chars as $char)
						{
							$text .= mb_convert_encoding(
								'&#' . intval(hexdec($char)) . ';',
								'UTF-8',
								'HTML-ENTITIES'
							);
						}
					}

					$item->text = $text;

					$sms[] = $item;
				}
			}

			$this->messages = $sms;

			$this->status = 1;
			$this->error = FALSE;
			return true;
		}
	}

	/**
	 * Gets error report
	 *
	 * @return mixed	Error report or FALSE on no error
	 */
    public function get_error()
	{
		if ($this->error === FALSE)
		{
			return FALSE;
		}
		
		switch ($this->error)
		{
			case '0':
				return 'Wrong gateway connection informations';
			default:
				return 'Unknown error';
		}
	}

	/**
	 * Gets state of message
	 *
	 * @return mixed	State or FALSE on no error
	 */
    public function get_status()
	{
		if ($this->status === FALSE)
		{
			return FALSE;
		}
		
		switch ($this->status)
		{
			case '0':
				return 'SMS message send, parts count: ' . $this->parts;
			case '1':
				return 'SMS message recieved';
			default:
				return 'Unknown error';
		}
	}
	
}
