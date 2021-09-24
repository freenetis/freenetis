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
 * The "Sms_Api" end point class
 * provides function for working
 * with sms.
 *
 * @Consumes(application/json)
 * @Produces(application/json)
 */
class Sms_Api
{
    /**
     * Sending sms function
     * 
     * @GET
     * @Path(/send)
     */
    public function send()
    {
        $numbers = filter_input(INPUT_GET, 'number');
        $text = filter_input(INPUT_GET, 'text');

        $sms_message = new Sms_message_Model();
        $user = new User_Model(1);

        $numbers_array = explode(",", $numbers);

        $sms_array = array();

        foreach($numbers_array as $num)
        {
            if (!Phone_operator_Model::is_sms_enabled_for($num))
            {
                return ResponseBuilder::bad_request('Phone operator of number is not enabled for sending SMS');
            }
        }

        try
        {
            $sms_message->transaction_start();

            foreach($numbers_array as $num)
            {
                $sms_message->clear();
                $sms_message->user_id = $user->id;
                $sms_message->stamp = date('Y-m-d H:i:s', time());
                $sms_message->send_date = date('Y-m-d H:i:s', time());
                $sms_message->text = $text;
                $sms_message->receiver_number = $num;
                $sms_message->driver = Settings::get('sms_driver');
                $sms_message->type = Sms_message_Model::SENT;
                $sms_message->state = Sms_message_Model::SENT_UNSENT;
                $sms_message->save_throwable();

                array_push($sms_array, $sms_message->as_array());

            }

            $sms_message->transaction_commit();
            return $sms_array;
        }
        catch(Exception $e)
        {
            $sms_message->transaction_rollback();
            Log::add_exception($e);
            return status::error('Error - cant add new SMS message to send.', $e);
        }
    }
}
