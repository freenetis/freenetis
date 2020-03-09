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
 * SMS driver for SMS GW
 *
 * @see https://gitlab.slavicin.unart.cz/unart/smsgw
 * @author Jakub Juračka
 */
class Sms_operator extends Sms
{
    const METHOD_POST = 1;    
    
    private $curl;

    private $xml_content;

    private $uri;

    private $actual_type;

    const XML_HEADER = '<?xml version="1.0" encoding="UTF-8"?><SmsServices></SmsServices>';

    /** REQUEST TYPES */
    const T_SEND = 1;
    const T_RECEIVE = 2;
    const T_DELIVERY_STATUS = 3;
    const T_DELIVERY_STATUS_NEW = 4; // For getting only new delivery information
    const T_RECEIVE_STATUS = 5; 

    private $REQUEST_TYPES = array
    (
        self::T_SEND,
        self::T_RECEIVE,
        self::T_DELIVERY_STATUS,
        self::T_DELIVERY_STATUS_NEW
    );

    private $DELIVERY_STATES = array
    (
        0   => 'Delivered',
        1   => 'Not delivered', // And won't be delivered in future
        2   => 'Recipient number doesn\'t exists',
        3   => 'Expired',
        4   => 'Wrong format of recipient number',
        5   => 'Not sent',
        6   => 'Too long SMS text',
        7   => 'Too long SMS text',
        10  => 'Some parts of SMS message was not delivered',
        11  => 'Waiting for delivery',
        12  => 'Part of SMS was delivered and other part is waiting for delivery',
        13  => 'Part of SMS was not delivered and other part is waiting for delivery',
        14  => 'Not delivered properly',
        15  => 'SMS with given ID was not found',
    );

    private $SMS_STATE_GROUPS = array
    (
        Sms_message_Model::SENT_DELIVERED => array
        (
            0
        ),
        Sms_message_Model::SENT_FAILED => array
        (
            1, 2, 3, 4, 5, 6, 7, 10, 15
        ),
        Sms_message_Model::SENT_OK => array
        (
            11, 12, 13, 14
        )
    );

    private $SEND_STATES = array
    (
        0   => Sms_message_Model::SENT_OK,
        1   => Sms_message_Model::SENT_FAILED
    );

    
    /**
     * Initializes CURL and XML 
     *
     * @author Jakub Juračka
     */
    public function __construct()
    {
        // Initialize curl
        $this->curl = new Curl_HTTP_Client(True);
        $this->curl->set_headers(array('Content-Type: application/xml'));
    }

    /**
     * Return delivery state in text form (translated)
     * 
     * @param integer $delivery_state
     */
    public function get_delivery_state($delivery_state)
    {
        if(!array_key_exists($delivery_state, $this->DELIVERY_STATES))
        {
            return NULL;
        }

        return __($this->DELIVERY_STATES[$delivery_state]);
    }

    /**
     * Return SMS STATE for sending message
     * 
     * @param integer $sent_state
     */
    public function get_sms_sent_state($sent_state)
    {
        if(!array_key_exists($sent_state, $this->SEND_STATES))
        {
            return NULL;
        }

        return $this->SEND_STATES[$sent_state];
    }

    /**
     * Return SMS STATE
     * 
     * @param integer $delivery_state
     */
    public function get_sms_state($message_state)
    {
        if(!array_key_exists($message_state, $this->DELIVERY_STATES))
        {
            return NULL;
        }

        foreach($this->SMS_STATE_GROUPS as $sms_state => $group)
        {
            if(in_array($message_state, $group))
            {
                return $sms_state;
            }
        }
    }

    /**
     * Initialize XML for request
     * USE ONLY FOR IN-CLASS REDEFINITION
     * 
     * @param integer $type 
     * 
     * @author Jakub Juračka
     */
    private function init_xml($type = NULL)
    {
        $this->xml_content = new SimpleXMLElement(self::XML_HEADER);

        $header = $this->xml_content->addChild('DataHeader');

        $type = $type != NULL ? $type : $this->actual_type;

        switch ($type) 
        {
            case self::T_SEND:
                $header->addChild('DataType', "SMS");
                break;

            case self::T_RECEIVE:
                $header->addChild('DataType', "UserReceiveSMS");
                break;

            case self::T_RECEIVE_STATUS:
                $header->addChild('DataType', "StatusReceiveSMS");
                break;

            case self::T_DELIVERY_STATUS:
                $header->addChild('DataType', "SMS-Status");
                break;

            case self::T_DELIVERY_STATUS_NEW:
                $header->addChild('DataType', "SMS-NewStatus");
                break;
        }

        // Add authentication detail
        $header->addChild('UserName', $this->user);
        $header->addChild('Password', $this->password);

    }


    /**
     * Test if connection to server is OK
     * Sending request for delivery status for non-sense id = 0
     *
     * @author Jakub Juračka
     * @return bool
     */
    public function test_conn()
    {
        $id = array(0);

        $result = $this->check_delivery($id);

        if($result === False)
        {
            throw new Exception('Can\'t connect to remote server.');
        }

        return $result;
    }

    /**
     * Creates HTTP POST request over CURL
     *
     * @author Jakub Juračka
     * @param  string  $data Data to send to API in XML format
     * @return mixed         Response data from API
     */
    protected function request()
    {
        $result = $this->curl->send_post_data(
            $this->hostname, 
            $this->xml_content->asXML());

        // Return XML as array
        $xml = simplexml_load_string($result);
        $json = json_encode($xml);
        $res = json_decode($json, TRUE);

        if ($result === FALSE) 
        {
            throw new Exception($this->curl->get_error_msg());
        }

        return $res;
    }

    /**
     * Checking delivery status
     *
     * @param int $message_ids
     *           
     * @author Jakub Juračka
     */
    public function check_delivery($message_ids = array())
    {
        // Get all new SMS states
        if(!empty($message_ids))
        {
            $this->init_xml(self::T_DELIVERY_STATUS);

            $body = $this->xml_content->addChild('DataArray');  

            // Make XML body
            foreach($message_ids as $val)
            {
                if(is_object($val))
                {
                    $id = $val->id;
                }
                else
                {
                    $id = $val;
                }

                $body->addChild('SmsId', $id);
            }
        }
        else
        {
            $this->init_xml(self::T_DELIVERY_STATUS_NEW);
        }

        $data = $this->request();

        if(!isset($data['DataArray']))
        {
            return False;
        }

        $result = array();

        foreach($data['DataArray'] as $record)
        {
            $result[] = (object) array
            (
                'id'        => $record['SmsId'],
                'status'    => $this->get_sms_state($record['Status']),
                'status_text' => $this->get_delivery_state($record['Status']),
                'delivery_date' => $record['Delivered'] 
            );
        }

        return $result;
    }

    /**
     * Not used in this class
     */
    public function delete_messages($indexes, $type = 'inbox')
    {
        return True;
    }


    /**
     * Try to send SMS messages
     *
     * @author Jakub Juračka
     * @param 
     * @param string $recipient	Recipient of message
     * @param string $message	Text of message
     * @return boolean		FALSE on error / TRUE on success
     */
    public function send($sms_id, $recipient, $message, $recipient_name = NULL)
    {
        // Check valid class instance
        $this->init_xml(self::T_SEND);

        // Remove special chars if required
        if(!$this->unicode)
        {
            $message = $this->remove_special_chars($message);
        }

        $body = $this->xml_content->addChild('DataArray');
        $template = $body->addChild('DataTemplate');

        // SMS detail
        $sms = $template->addChild('DataItem');
        $sms->addChild('MobileTerminate', $recipient);

        if($recipient_name)
        {
            $sms->addChild('NameTerminate', $recipient_name);
        }

        $sms->addChild('Text', $message);
        $sms->addChild('SmsId', $sms_id);
        // Send as ONE SMS
        $sms->addChild('LongSms' , 1);

        // Set application name
        // $sms->addChild('ApplicationName', $this->application_name);

        $result = $this->request();

        if(!isset($result['DataArray']['DataItem']['Status']))
        {
            throw new Exception('Wrong respond from the remote server.');
        }

        if($this->get_sms_sent_state($result['DataArray']['DataItem']['Status']) == Sms_message_Model::SENT_FAILED)
        {
            throw new Exception('SMS was not sent. Server rejected the request.');
        }

        return (object) array
        (
            'sender' => $this->phone_number,
            'sent' =>  True,
            'recipient' => str_replace('+', '', $recipient),
            'parts' => 1,
            'billed' => NULL,
        );
    }


    /**
     * Not used...
     *
     * @author Jakub Juračka
     * @var integer Driver ID of message
     * @return object Info about message
     */
    public function get_sent($id)
    {
        return True;
    }

    
    /**
     * Try to receive SMS messages
     *
     * @author Jakub Juračka    
     * @return array
     */
    public function receive()
    {
        $this->init_xml(self::T_RECEIVE);

        $result = $this->request();

        if (!isset($result['DataArray'])) {
            throw new Exception("Error during getting new received sms messages. Bad server response.");
        }

        $data = $result['DataArray'];

        $messages = array();

        foreach ($data as $message)
        {
            $messages[] = (object) array
            (
                'sender'    => $message['MobileOriginate'],
                'recipient' => $message['MobileTerminate'],
                'date'      => $message['ReceiveTime'],
                'text'      => $message['Text'],
                'parts'     => 1,
                'index'     => $message['SmsId']
            );
        }

        return $messages;
    }

    /**
     * Label received sms as saved
     * 
     * @param array $indexes Messages indexes
     */
    public function label_as_received($indexes)
    {
        $this->init_xml(self::T_RECEIVE_STATUS);

        $body = $this->xml_content->addChild('DataArray');
        $items = $body->addChild('DataItem');

        foreach($indexes as $i)
        {
            $items->addChild('SmsId', $i);
        }

        $res = $this->request();

        if($res === FALSE)
        {
            throw new Exception('Error during contacting remote server.');
        }
    }
}

?>
