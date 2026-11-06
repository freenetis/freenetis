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
 * SMS driver for gate SMS Operator (XML API over HTTP POST).
 *
 * Backported from enterprise branch.
 *
 * @author Jakub Juračka
 */
class Sms_Operator extends Sms
{
	/**
	 * Root element of each request
	 */
	const XML_HEADER = '<?xml version="1.0" encoding="UTF-8"?><SmsServices></SmsServices>';

	/**
	 * Timeout of request in seconds
	 */
	const TIMEOUT = 60;

	/** Request types */
	const T_SEND = 1;
	const T_RECEIVE = 2;
	const T_DELIVERY_STATUS = 3;
	const T_DELIVERY_STATUS_NEW = 4;
	const T_RECEIVE_STATUS = 5;

	/**
	 * Data types of requests sent to gate
	 *
	 * @var array
	 */
	private static $DATA_TYPES = array
	(
		self::T_SEND				=> 'SMS',
		self::T_RECEIVE				=> 'UserReceiveSMS',
		self::T_RECEIVE_STATUS		=> 'StatusReceiveSMS',
		self::T_DELIVERY_STATUS		=> 'SMS-Status',
		self::T_DELIVERY_STATUS_NEW	=> 'SMS-NewStatus',
	);

	/**
	 * Send states returned by gate
	 *
	 * @var array
	 */
	private static $SEND_STATES = array
	(
		0	=> 'SMS message was accepted by gate',
		1	=> 'SMS message was rejected by gate',
	);

	/**
	 * Error report or FALSE if there is no error.
	 *
	 * @var mixed
	 */
	private $error = FALSE;

	/**
	 * Status of message or FALSE if there is no sent message.
	 *
	 * @var mixed
	 */
	private $status = FALSE;

	/**
	 * Messages obtained by last receive
	 *
	 * @var array
	 */
	private $received_messages = array();

	/**
	 * Construct cannot be called from outside
	 */
	protected function __construct()
	{
	}

	/**
	 * Test if connection to server is OK.
	 * Sends request for delivery status of non-existing message with ID 0.
	 *
	 * @return bool
	 */
	public function test_conn()
	{
		$xml = $this->create_request(self::T_DELIVERY_STATUS);
		$xml->addChild('DataArray')->addChild('SmsId', 0);

		$response = $this->request($xml);

		return ($response !== FALSE && isset($response->DataArray));
	}

	/**
	 * Try to send SMS messages
	 *
	 * @param string $sender	Sender of message (not supported by gate)
	 * @param string $recipient	Recipier of message
	 * @param string $message	Text of message
	 * @param integer $message_id	ID of message in database [optional]
	 * @return boolean			FALSE on error TRUE on success
	 */
	public function send($sender, $recipient, $message, $message_id = NULL)
	{
		$this->status = FALSE;
		$this->error = FALSE;

		$xml = $this->create_request(self::T_SEND);

		$item = $xml->addChild('DataArray')
				->addChild('DataTemplate')
				->addChild('DataItem');

		$item->addChild('MobileTerminate', $recipient);
		// addChild does not escape ampersands, set value by property
		$item->Text = text::cs_utf2ascii($message);

		if ($message_id !== NULL)
		{
			$item->addChild('SmsId', $message_id);
		}

		// send as one (long) SMS
		$item->addChild('LongSms', 1);

		$response = $this->request($xml);

		if ($response === FALSE)
		{
			return FALSE;
		}

		if (!isset($response->DataArray->DataItem->Status))
		{
			$this->error = 'Wrong response from the remote server';
			return FALSE;
		}

		$state = (int) $response->DataArray->DataItem->Status;

		if ($state !== 0)
		{
			$this->error = array_key_exists($state, self::$SEND_STATES) ?
					self::$SEND_STATES[$state] : 'Unknown error';
			return FALSE;
		}

		$this->status = self::$SEND_STATES[$state];
		return TRUE;
	}

	/**
	 * Try to receive SMS messages
	 *
	 * @return boolean		FALSE on error TRUE on success
	 */
	public function receive()
	{
		$this->received_messages = array();

		$response = $this->request($this->create_request(self::T_RECEIVE));

		if ($response === FALSE || !isset($response->DataArray))
		{
			return FALSE;
		}

		foreach ($response->DataArray->children() as $item)
		{
			if (!isset($item->SmsId))
			{
				continue;
			}

			$timestamp = strtotime((string) $item->ReceiveTime);

			$this->received_messages[] = (object) array
			(
				'sender'	=> (string) $item->MobileOriginate,
				'recipient'	=> (string) $item->MobileTerminate,
				'date'		=> date('Y-m-d H:i:s', $timestamp ? $timestamp : time()),
				'text'		=> (string) $item->Text,
				'index'		=> (string) $item->SmsId,
			);
		}

		return TRUE;
	}

	/**
	 * Gets recieved messages after receive
	 *
	 * @return array
	 */
	public function get_received_messages()
	{
		return $this->received_messages;
	}

	/**
	 * Labels messages obtained by last receive as received on gate,
	 * so they will not be returned again.
	 *
	 * @return boolean		FALSE on error TRUE on success
	 */
	public function confirm_received_messages()
	{
		if (!count($this->received_messages))
		{
			return TRUE;
		}

		$xml = $this->create_request(self::T_RECEIVE_STATUS);
		$item = $xml->addChild('DataArray')->addChild('DataItem');

		foreach ($this->received_messages as $message)
		{
			$item->addChild('SmsId', $message->index);
		}

		return ($this->request($xml) !== FALSE);
	}

	/**
	 * Gets error report
	 *
	 * @return mixed	Error report or FALSE on no error
	 */
	public function get_error()
	{
		return $this->error;
	}

	/**
	 * Gets state of message
	 *
	 * @return mixed	State or FALSE on no error
	 */
	public function get_status()
	{
		return $this->status;
	}

	/**
	 * Creates XML request of given type with authentication header
	 *
	 * @param integer $type	Type of request
	 * @return SimpleXMLElement
	 */
	private function create_request($type)
	{
		$xml = new SimpleXMLElement(self::XML_HEADER);

		$header = $xml->addChild('DataHeader');
		$header->addChild('DataType', self::$DATA_TYPES[$type]);
		// set values by property in order to escape special chars
		$header->UserName = (string) $this->user;
		$header->Password = (string) $this->password;

		return $xml;
	}

	/**
	 * Sends request to gate using HTTP POST
	 *
	 * @param SimpleXMLElement $xml	Request
	 * @return mixed				Response or FALSE on error
	 */
	private function request(SimpleXMLElement $xml)
	{
		if (empty($this->hostname))
		{
			$this->error = 'Hostname of gate is not set';
			return FALSE;
		}

		$curl = new Curl_HTTP_Client();
		$curl->set_headers(array('Content-Type: application/xml'));

		$result = $curl->send_post_data(
				$this->hostname, $xml->asXML(), NULL, self::TIMEOUT
		);

		if ($result === FALSE)
		{
			$this->error = $curl->get_error_msg();
			return FALSE;
		}

		$response = @simplexml_load_string($result);

		if ($response === FALSE)
		{
			$this->error = 'Wrong response from the remote server';
			return FALSE;
		}

		return $response;
	}
}
