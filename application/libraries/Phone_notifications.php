<?php

class Phone_notifications
{
    /*
     * Types of actions after opening notification
     */
    const T_MONITORING = 'MONITORING';
    const T_DEVICE = 'DEVICE';
    const T_MEMBER = 'MEMBER';
    const T_TICKET = "TICKET";
    const T_MESSAGE = "MESSAGE";
    
    /*
     * Methods of notifications
     * ONSCREEN: without data for app notification handler = thrown to device tray
     * DATA: only data for app notification handler (without auto notification)
     * COMBINED: shown notification + sent data for notification handler
     */
    const METHOD_ONSCREEN = 'ONSCREEN';
    const METHOD_DATA = 'DATA';
    const METHOD_COMBINED = 'COMBINED';
    
    /*
     * URL for sending notifications
     */
    private $URL;
    
    /*
     * Instance of curl 
     */
    protected $curl;
            
    
    /*
     * Phone notifications constructor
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
        $token = Settings::get("notification_server_token");
        $this->URL = Settings::get("notification_server_url");
        
        $header = array
        (
            'Content-Type: application/json',
            'Authorization: key=' . $token
        );
        
        $this->curl = new Curl_HTTP_Client();
        
        $this->curl->set_header_params($header);
    }
    
    
    /**
     * Function for sending notifications
     * 
     * @param string $title
     * @param string $body
     * @param const $type
     * @param array $tokens
     */
    
    public function send_notifications($title, $body, $type = self::T_MONITORING, $data = array(), $tokens = array())
    {
        $title = text::trim($title);
        $body = text::trim($body);

        $temp = [];
        // Remove keys from array
        foreach($tokens as $t)
        {
            $temp[] = $t;
        }

        $tokens = $temp;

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
            return;
        }
        
        $notif_data = array //Saved in APP
        (
            'data'  => $data,
            'type'  => $type,
            'title' => $title,
            'body'  => $body,
            'datetime'  => date('Y-m-d H:i'),
            "click_action" => "FLUTTER_NOTIFICATION_CLICK" // Must be included for proper working!
        );
        
        $post_data = json_encode(array
        (
            'registration_ids'  => $tokens,
            'notification'      => array
            (
                "click_action" => "FLUTTER_NOTIFICATION_CLICK",
                'title' => $title,
                'body'  => $body,
                "content_available" => true
            ),
            "data"    => $notif_data,
            "android" => array
            (
                "ttl" => "3600s",
                "sound" => true,
                "priority" => "high"
            ),
        ));

        $res = $this->curl->send_post_data($this->URL, $post_data);

        if($res === false)
        {
            throw new Exception('Error occured during sending notification request. Please, check your server settings.');
        }
        
        return json_decode($res);
    }
}
