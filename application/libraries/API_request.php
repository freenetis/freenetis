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
 * Class api request for getting info from remote server
 *
 * @author Jakub Juračka
 */
class API_request
{       
        /* 
        * Curl
        */
        private $curl;
        
        /*
        * Main methods
        */
        const METHOD_POST = 1;
        const METHOD_GET = 2;
        
        /*
        * Variables for authorization 
        */
        private $user;
        private $token;
        
        /* 
        * Address of remote server
        */
        private $remote_address;
        
        
        
        
        /**
        * Initializes main variables
        *
        * @author Jakub Juračka
        */
        public function __construct(
                    $remote_address = NULL,
                    $user = NULL,
                    $token = NULL) 
        {
                $this->remote_address = $remote_address == NULL ? Settings::get('api_remote_server_address') : $remote_address;
                $this->user = $user == NULL ? Settings::get('api_remote_server_login') : $user;
                $this->token = $token == NULL ? Settings::get('api_remote_server_token') : $token;
                
                $this->curl = new Curl_HTTP_Client();
                
                $this->curl->set_credentials($this->user, $this->token);
                $this->curl->set_headers(array('Content-Type: application/json'));
        }
        
        
        /**
        * Test connection to remote server
        *
        * @author Jakub Juračka
        * @return bool
        */
        public function test_connection()
        {
                $timeout = 10;
                $ch = curl_init();
                
                curl_setopt ( $ch, CURLOPT_URL, $this->remote_address );
                curl_setopt ( $ch, CURLOPT_RETURNTRANSFER, 1 );
                curl_setopt ( $ch, CURLOPT_TIMEOUT, $timeout );
                
                $http_respond = curl_exec($ch);
                $http_respond = trim( strip_tags( $http_respond ) );
                $http_code = curl_getinfo( $ch, CURLINFO_HTTP_CODE );
                
                if ($http_code !== "403") 
                {
                        return true;
                } 
                else 
                {
                        throw new Exception('Cannot connect to remote server.');
                }
                
                curl_close( $ch );
        }
        
        
        /**
        * Send request
        *
        * @param $uri       URI of api endpoint
        * @param $method    HTTP method
        * 
        * return mixed      Response data from API
        *
        * @author Jakub Juračka  
        */
        public function send_request($uri = NULL, $method = self::METHOD_GET, $include_response_header = FALSE)
        {
                $this->test_connection();
            
                $this->curl->include_response_headers($include_response_header);
            
                $url = 'http://' . rtrim($this->remote_address, '/') . '/' . ltrim($uri, '/');
                
                switch($method)
                {
                        case self::METHOD_GET:
                            $result = $this->curl->fetch_url($url);
                            break;
                        
                        case self::METHOD_POST:
                            $result = $this->curl->send_post_data($url);
                            break;
                        
                        default:
                            throw new Exception('Invalid method.');
                }
                
                if($result === FALSE)
                {
                        throw new Exception($this->curl->get_error_msg());
                }
                
                return json_decode($result);
        }
        
}