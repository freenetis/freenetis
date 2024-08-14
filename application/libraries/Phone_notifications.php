<?php

class Phone_notifications
{
    /*
     * Types of actions after opening notification
     */
    const ACTION_MONITORING = 'MONITORING';
    const ACTION_DEVICE = 'DEVICE';
    const ACTION_MEMBER = 'MEMBER';
    
    /*
     * Types of notifications
     * ONSCREEN: without data for app notification handler = thrown to device tray
     * DATA: only data for app notification handler (without auto notification)
     * COMBINED: shown notification + sent data for notification handler
     */
    const TYPE_ONSCREEN = 'ONSCREEN';
    const TYPE_DATA = 'DATA';
    const TYPE_COMBINED = 'COMBINED';
    
    /*
     * URL for sending notifications
     */
    const URL = 'https://fcm.googleapis.com/fcm/send';
    
    /*
     * Instance of curl 
     */
    protected $curl;
            
    
    /*
     * Phone_notifications constructor
     */
    function __construct()
    {
        $this->init();
    }
    
    
    /*
     * Initialization
     */
    private function init()
    {
        // Get authorization token
        $token = "AAAAnyIY3yc:APA91bHci7o-XUj53IbjxgU8HZPV5nS2A7zZOs3nKjKAtFBmXk6fkqnSjGiaA920tNcBlpSkpkolAEhvC_OkqVqYvwq_XWBR8LbSynX3nHi_iP8ho6qKHZKfHvP50Lm5drQmS9DiJ0MC";
        
        $header = array
        (
                'Content-Type: application/json',
                'Authorization: key=' . $token
        );
        
        $this->curl = new Curl_HTTP_Client();
        
        $this->curl->set_header_params($header);
        
        //$this->curl->include_response_headers(true);
    }
    
    
    /**
     * Function for sending notifications
     * 
     * @param string $title
     * @param string $body
     * @param const $type
     * @param array $tokens
     */
    
    public function send_notifications($title, $body, $type = self::ACTION_MONITORING, $data = array(), $tokens = array())
    {
            $title = trim($title);
            $body = trim($body);
        
            if($title == '')
            {
                    throw new Exception('Wrong notification format. Title must not be empty.');
            }
        
            if(!is_array($tokens))
            {
                    throw new Exception('Tokens must have an array format.');
            }

            if(!count($tokens))
            {
                    $tokens = ORM::factory('api_notification_token')->get_all_tokens();

                    if(empty($tokens))
                    {
                            throw new Exception('No device tokens were found.');
                    }
            }
            
            $notif_data = array //Saved in APP
            (
                    'data'  => $data,
                    'type'  => $type,
                    'title' => $title,
                    'body'  => $body,
                    'datetime'  => date('H:i:s d.m.Y')
            );
            
            $post_data = json_encode(array
            (
                    'registration_ids'  => $tokens,
                    'notification'      => array
                    (
                            'title' => $title,
                            'body'  => $body
                    ),
                    "data"    => $notif_data,
                    "android" => array
                    (
                            "ttl" => "3600s",
                            "sound" => true,
                            "priority" => "high"
                    ),
            ));

            $res = $this->curl->send_post_data('https://fcm.googleapis.com/fcm/send', $post_data);

            if($res === false)
            {
                    throw new Exception('Error occured during sending notification request. Please, check your server settings.');
            }
            
            return json_decode($res);
    }
}
