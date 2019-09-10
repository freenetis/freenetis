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
 * @authors Michal Kliment, Jakub Juračka
 */
class Sms_Smsgw extends Sms
{
    const METHOD_GET = 1;
    const METHOD_POST = 2;    
    
    private $curl;

    
    
    /**
     * Initializes CURL
     *
     * @author Michal Kliment
     */
    public function __construct()
    {
        $this->curl = new Curl_HTTP_Client();
    }

    /**
     * Test if connection to server is OK
     *
     * @author Michal Kliment
     * @return bool
     */
    public function test_conn()
    {
        $this->curl->set_credentials($this->user, $this->password);

        $this->curl->set_headers(array('Content-Type: application/json'));

        if ($this->curl->fetch_url('http://'.$this->hostname.'test') === FALSE)
            throw new Exception ('Cannot connect to SMS GW');
    }

    /**
     * Try to send SMS messages
     *
     * @author Michal Kliment
     * @param string $recipient	Recipier of message
     * @param string $message	Text of message
     * @return boolean			FALSE on error TRUE on success
     */
    public function send($recipient, $message)
    {
            $data = array
            (
                'sender' => $this->phone_number,
                'number' => $recipient,
                'text' => $message,
                'coding' => $this->unicode ? 1 : 0
            );

            $result = $this->request(self::METHOD_POST, 'send', $data);


            $message = json_decode($result);


            return (object) array
            (
                'sender' => '770111465',
                'sent' => $message->sent,
                'recipient' => str_replace('+', '', $message->number),
                'parts' => 1,
                'billed' => NULL,
            );
    }

    /**
     * Checking delivery status
     *
     * 
     * @param int $message_id
     *           
     * @author Jakub Juračka
     */
    public function check_delivery($message_id)
    {
            $result = $this->request(self::METHOD_GET, 'outbox/' . $message_id);
            print($result);
            $message = json_decode($result);

            if($message === NULL)
            {
                return (object) array
                (
<<<<<<< HEAD
                    'id' => $message_id,
                    'status' => 0
                );
            }

            return (object) array
            (
                'id' => $message[0]->id,
                'status' => $message[0]->status
            );
    }
=======
                    'id' => $message->id,
                    'sender' => '770111465',
                    'status' => $message->status,
                    'recipient' => str_replace('+', '', $message->number),
                    'parts' => 1,
                    'billed' => NULL,
                    'sent' => $message->sent
                );
        }

        /**
	 * Checking delivery status
	 *
	 *
	 * @param int $message_id
         *
         * @author Jakub Juračka
	 */
        public function check_delivery($message_id)
        {
                $result = $this->request(self::METHOD_GET, 'outbox/' . $message_id);

                $message = json_decode($result);

                if($message === NULL || !count($message))
                {
                    return (object) array
                    (
                        'id' => $message_id,
                        'status' => 0
                    );
                }

                return (object) array
                (
                    'id' => $message[0]->id,
                    'status' => $message[0]->status
                );
        }
>>>>>>> 4f771d8efcf16cfb33d8bdaf492eb07844fc8d0d





    /**
     * Returns info about sent messages
     *
     * @author Michal Kliment
     * @var integer Driver ID of message
     * @return object Info about message
     */
    public function get_sent($id)
    {
        $result = $this->request(self::METHOD_GET, 'outbox/' . $id);

        $message = json_decode($result);

        if ($message === NULL)
        {
            throw new Exception ('Cannot find message.');
        }

        return (object) array
        (
            'id' => $message->id,
            'sender' => str_replace('+', '', $message->sender),
            'recipient' => str_replace('+', '', $message->recipient),
            'parts' => $message->parts,
            'billed' => NULL,
            'sent' => $message->state,
        );
    }

    
    
    /**
     * Try to receive SMS messages
     *
     * @author Michal Kliment
     * @return boolean		FALSE on error TRUE on success
     */
    public function receive()
    {

        $this->test_conn();

        $result = $this->request(self::METHOD_GET, 'inbox');

        $data = json_decode($result);

        $messages = array();

        if ($data && is_array($data))
        {
            foreach ($data as $message)
            {
                $messages[] = (object) array
                (
                    'sender'    => str_replace('+', '', $message->sender),
                    'recipient' => $this->phone_number,
                    'date'      => $message->datetime,
                    'text'      => $message->text,
                    'parts'     => 1,
                    'index'     => $message->index,
                    'type'      => $message->smstype
                );
            }
        }

        return $messages;
    }

    
    
    /**
     * Creates HTTP request over CURL
     *
     * @author Michal Kliment
     * @param  integer $method HTTP method (GET, POST, DELETE, PUT)
     * @param  string $uri    URI of API endpoint
     * @param  array  $data   Data to send to API
     * @return mixed         Response data from API
     */
    protected function request($method, $uri, $data = array(), $include_response_headers = FALSE)
    {
        $this->test_conn();

        $this->curl->include_response_headers($include_response_headers);

        switch ($method)
        {
            case self::METHOD_GET:
                $result = $this->curl->fetch_url(
                    'http://' . $this->hostname . $uri
                        . '?' . http_build_query($data)
                );
                break;

            case self::METHOD_POST:
                $result = $this->curl->send_post_data(
                    'http://' . $this->hostname . $uri,
                    json_encode($data)
                );
                break;

            default:
                throw new Exception('Invalid method');
                break;
        }

        if ($result === FALSE)
        {
            throw new Exception($this->curl->get_error_msg());
        }

        return $result;
    }
    
    /**
     * Delete messages from server by ids
     *
     * @author Jakub Juračka
     * @param  array $indexes 
     */
    public function delete_messages($indexes, $type = 'inbox') 
    {
        $data = array
        (
            'ids'   => implode(";", $indexes),
            'type'  => $type
        );
        
        $result = $this->request(self::METHOD_POST, 'delete', $data);
    }
}

?>
