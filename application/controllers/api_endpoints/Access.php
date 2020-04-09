<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is release under GPLv3 licence.
 *
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 *
 * More info about project can be found:
 * http://www.freenetis.org/
 *
 */

/**
 * The "Monitoring_Status_Api" end point class 
 * that provides monitoring data
 * for using for example in mobile app
 * at API path "/monitoring/status".
 *
 * @Consumes(application/json)
 * @Produces(application/json)
 */
class Access_Api
{
    /**
     * Function for testing connection from remote devices
     * 
     * @GET
     * @Path(/test)
     */
    public function test_connection()
    {
        return array();
    }
    
    /**
     * Function for testing connection from remote devices
     * 
     * @POST
     * @Path(/sync-token)
     */
    public function save_notification_token($data)
    {      
            $token = isset($data['token']) ? $data['token'] : '';
            $username = isset($data['u']) ? $data['u'] : '';

            if($token == '' || $username == '')
            {
                    return array('response' => false);
            }

            $api_user = ORM::factory('api_account')->where('username', $username)->find();

            if(!$api_user->id)
            {
                    return array("response" => false);
            }
            
            $exists = ORM::factory('api_notification_token')->where(array
                    (
                        'api_account_id' => $api_user->id, 
                        'token'     => $token
                    ))->find();
            
            if($exists->id)
            {
                return array('response' => true);
            }

            $notif_token = new Api_notification_token_Model();

            $notif_token->api_account_id = $api_user->id;
            $notif_token->token = $token;

            $notif_token->save_throwable();

            return array("response" => true);
    }
    
    /**
     * Function for send
     * 
     * @GET
     * @Path(/sendNotif)
     */
    public function send_notifications()
    {
        $title = filter_input(INPUT_GET, 'title');
        $text = filter_input(INPUT_GET, 'text');
        
        return array("title" => $title, 'text' => $text);
    }
}