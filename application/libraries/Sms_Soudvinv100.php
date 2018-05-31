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
	 * Recieved messages
	 *
	 * @var array
	 */
    private $messages = array();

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
			throw new Exception('Wrong gateway connection informations');
		}
	}

	/**
	 * Try to send SMS messages
	 *
	 * @param string $recipient	Recipier of message
	 * @param string $message	Text of message
	 * @return boolean			FALSE on error TRUE on success
	 */
	public function send($recipient, $message)
	{
		$this->test_conn();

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

		$curl = curl_init();

		curl_setopt($curl, CURLOPT_URL, 'http://' . $this->hostname . '/do_gsm_sms.cgi');
		curl_setopt($curl, CURLOPT_USERPWD, $this->user . ':' . $this->password);
		curl_setopt($curl, CURLOPT_POST, 1);
		curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($curl, CURLOPT_TIMEOUT, 30);

		foreach ($messages as $message)
		{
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
                throw new Exception('Cannot send SMS message.');
			}

			sleep (5);
		}

		curl_close($curl);

        return (object) array
        (
            'id' => NULL,
            'sender' => $this->phone_number,
            'recipient' => $recipient,
            'parts' => count($messages),
            'billed' => NULL,
            'sent' => TRUE,
        );
	}

    public final function get_sent($id)
    {
        throw new Exception ('Cannot get info about sent SMS message.');
    }

	/**
	 * Try to receive SMS messages
	 *
	 * @return boolean		FALSE on error TRUE on success
	 */
    public final function receive()
    {
		$this->test_conn();

		$curl = curl_init();
		curl_setopt($curl, CURLOPT_URL, 'http://' . $this->hostname . '/sms.message');
		curl_setopt($curl, CURLOPT_USERPWD, $this->user . ':' . $this->password);
		curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($curl, CURLOPT_TIMEOUT, 30);

		$result = curl_exec($curl);
		curl_close($curl);

		if ($result == '' || $result === null)
		{
			throw new Exception ('Cannot receive SMS messages.');
		}

		$lines = explode("\n", $result);

		$messages = array();

		foreach ($lines as $line)
		{
			$message = substr($line, strpos($line, 'From:'));

			if (stristr($message, 'From:') != FALSE &&
				stristr($message, 'Date:') != FALSE &&
				stristr($message, 'Message:') != FALSE)
			{
				$sub_message = explode('Date:', $message);

				$sender = substr(
                    trim(str_replace('+', '', $sub_message[0])), 5
                );

				$date = substr($sub_message[1], 0, 17);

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

				$messages[] = (object) array
                (
                    'sender' => $sender,
                    'date' => $date,
                    'text' => $text,
                );
			}
		}

        return $messages;
	}

}
