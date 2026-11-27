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
use \phpaxrs\http\ResponseBuilder;

/**
 * The "Access_Api" end point class 
 * that provides authorization procedures
 * for using in mobile app
 * at API path "api/access/".
 *
 * @Consumes(application/json)
 * @Produces(application/json)
 */
class Access_Api
{
    /**
     * Returns api version for mobile app
     * 
     * @GET
     * @Path(/version)
     */
    public function get_mobile_app_version()
    {
        // Get anchor of new version of app for in-app download
        $target_file = 'freenetis_' . FREENETIS_MOBILE_VERSION . '.apk';
        $folder = str_replace(['var', 'www', 'html', 'freenetis'], '', Config::get('mobile_app_files'));
        $folder = '/' . text::ltrim($folder, '/');
        $anchor = url::base() . $folder . $target_file;
        
        // Check, if exists
        $exists = file_exists(Config::get('mobile_app_files') . $target_file);

        return array
        (
            'version' => FREENETIS_MOBILE_VERSION,
            'app_anchor' => $exists ? $anchor : ""
        );
    }

    /**
     * Function for testing connection
     * 
     * @GET
     * @Path(/test)
     */
    public function test_connection()
    {
        return ResponseBuilder::ok();
    }

    /**
     * Function for logging in and saving notification token plus another default settings of device
     * 
     * @POST
     * @Path(/login)
     */
    public function login($data)
    {
        $token = isset($data['firebaseToken']) ? $data['firebaseToken'] : '';
        $username = isset($data['username']) ? $data['username'] : '';

        if($token == '' || $username == '')
        {
            return ResponseBuilder::bad_request();
        }

        $api_acc_model = new Api_account_Model();

        try
        {
            $api_acc_model->transaction_start();

            $api_user = $api_acc_model->find_by_username($username);

            if(!$api_user->id)
            {
                return ResponseBuilder::bad_request("User not found");
            }
            
            $exists = ORM::factory('api_account_device')->where(array
                (
                    'token' => $token
                ))->find();
            
            // Token already exists?
            if($exists->id)
            {
                $device_token = new Api_account_device_Model($exists->id);
                
                // Just login
                if($device_token->api_account_id == $api_user->id)
                {
                    $device_token->enabled = Api_account_device_Model::ENABLED;
                    $device_token->save_throwable();

                    $api_acc_model->transaction_commit();

                    return ResponseBuilder::ok();
                }
                // Else delete old and create new one
                $device_token->delete_throwable();
            }

            // Make new token
            $notif_token = new Api_account_device_Model();

            $notif_token->api_account_id = $api_user->id;
            $notif_token->token = $token;

            $notif_token->save_throwable();

            $api_acc_model->transaction_commit();
        }
        catch(Exception $e)
        {
            $api_acc_model->transaction_rollback();
            return ResponseBuilder::server_error($e);
        }
        
        return ResponseBuilder::ok();
    }

    /**
     * Function for logging in and saving notification token plus another default settings of device
     * 
     * @POST
     * @Path(/setting)
     */
    public function setting($data)
    {
        $token = isset($data['firebaseToken']) ? $data['firebaseToken'] : '';
        $username = isset($data['username']) ? $data['username'] : '';
        $notificationEnabled = isset($data['notificationEnabled']) && $data['notificationEnabled'] ? $data['notificationEnabled'] : NULL;
        $notificationMonitoringOnline = isset($data['notificationMonitoringOnline']) && $data['notificationMonitoringOnline'] ? $data['notificationMonitoringOnline'] : NULL;
        $notificationMonitoringOffline = isset($data['notificationMonitoringOffline']) && $data['notificationMonitoringOffline'] ? $data['notificationMonitoringOffline'] : NULL;
        $notificationTicketMy = isset($data['notificationTicketMy']) && $data['notificationTicketMy'] ? $data['notificationTicketMy'] : NULL;
        $notificationTicketNew = isset($data['notificationTicketNew']) && $data['notificationTicketNew'] ? $data['notificationTicketNew'] : NULL;
        $notificationTicketEdit = isset($data['notificationTicketEdit']) && $data['notificationTicketEdit'] ? $data['notificationTicketEdit'] : NULL;
        $notificationTicketComment = isset($data['notificationTicketComment']) && $data['notificationTicketComment'] ? $data['notificationTicketComment'] : NULL;

        if($token == '' || $username == '')
        {
            return ResponseBuilder::bad_request();
        }

        $api_acc_model = new Api_account_Model();

        try
        {
            $api_acc_model->transaction_start();

            $api_user = $api_acc_model->find_by_username($username);

            if(!$api_user->id)
            {
                return ResponseBuilder::bad_request("User not found");
            }
            
            $exists = ORM::factory('api_account_device')->where(array
                (
                    'api_account_id' => $api_user->id, 
                    'token'     => $token
                ))->find();
            
            if(!$exists->id)
            {
                return ResponseBuilder::not_found();
            }

            // Make new token
            $notif_token = new Api_account_device_Model($exists->id);

            $notif_token->notification_enabled = self::is_bool($notificationEnabled) ? self::get_numeric_bool($notificationEnabled) : $notif_token->notification_enabled;
            $notif_token->notification_monitoring_offline = self::is_bool($notificationMonitoringOffline) ? self::get_numeric_bool($notificationMonitoringOffline) : $notif_token->notification_monitoring_offline;
            $notif_token->notification_monitoring_online = self::is_bool($notificationMonitoringOnline) ? self::get_numeric_bool($notificationMonitoringOnline) : $notif_token->notification_monitoring_online;
            $notif_token->notification_ticket_new = self::is_bool($notificationTicketNew) ? self::get_numeric_bool($notificationTicketNew) : $notif_token->notification_ticket_new;
            $notif_token->notification_ticket_edit = self::is_bool($notificationTicketEdit) ? self::get_numeric_bool($notificationTicketEdit) : $notif_token->notification_ticket_edit;
            $notif_token->notification_ticket_comment = self::is_bool($notificationTicketComment) ? self::get_numeric_bool($notificationTicketComment) : $notif_token->notification_ticket_comment;
            $notif_token->notification_ticket_own = self::is_bool($notificationTicketMy) ? self::get_numeric_bool($notificationTicketMy) : $notif_token->notification_ticket_own;

            $notif_token->save_throwable();

            $api_acc_model->transaction_commit();
        }
        catch(Exception $e)
        {
            $api_acc_model->transaction_rollback();
            return ResponseBuilder::server_error($e);
        }
        
        return ResponseBuilder::ok();
    }


    private function is_bool($val)
    {
        return $val == true || $val == false || $val == 'true' || $val == 'false' || $val == 1 || $val == 0 || $val == '1' || $val == '0';
    }

    private function get_numeric_bool($val)
    {
        if(($val || $val == 'true') && $val !== 'false')
        {
            return 1;
        }

        return 0;
    }

    /**
     * Logout function - disables sending notification to the given token
     * 
     * @POST
     * @Path(/logout)
     */
    public function logout($data)
    {
        $token = isset($data['firebaseToken']) ? $data['firebaseToken'] : '';
        $username = isset($data['username']) ? $data['username'] : '';

        if($token == '' || $username == '')
        {
            return ResponseBuilder::bad_request();
        }

        $api_acc_model = new Api_account_Model();

        try
        {
            $api_acc_model->transaction_start();

            $api_user = $api_acc_model->find_by_username($username);

            if(!$api_user->id)
            {
                return ResponseBuilder::bad_request("User not found");
            }
            
            $exists = ORM::factory('api_account_device')->where(array
                (
                    'api_account_id' => $api_user->id, 
                    'token'     => $token
                ))->find();
            
            if(!$exists->id)
            {
                return ResponseBuilder::ok();
            }

            // Make new token
            $notif_token = new Api_account_device_Model($exists->id);

            $notif_token->enabled = Api_account_device_Model::DISABLED;

            $notif_token->save_throwable();

            $api_acc_model->transaction_commit();
        }
        catch(Exception $e)
        {
            $api_acc_model->transaction_rollback();
            return ResponseBuilder::server_error($e);
        }
        
        return ResponseBuilder::ok();
    }
}
