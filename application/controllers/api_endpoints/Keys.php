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
 * The "Keys_Api" end point class 
 * that provides keys data
 * for using in mobile app
 * at API path "api/keys/".
 *
 * @Consumes(application/json)
 * @Produces(application/json)
 */
class Keys_Api
{
    /**
     * Function for getting all keys
     * 
     * @GET
     * @Path(/)
     */
    public function get_all()
    {
        $key_model = new Key_Model();
        $keys = $key_model->find_all();

        $result = [];

        foreach($keys as $key)
        {
            $result[] = array
            (
                'id' => $key->id,
                'name' => $key->name,
                'sequence_number' => $key->sequence_number,
                'availability' => $key->is_borrowed() ? 0 : 1,
                'address' => Devices_Api::get_address_point_string($key->address_point),
                'gps' => Devices_Api::get_address_point_gps($key->address_point),
            );
        }
        return $result;
    }

    /**
     * Function for getting key detail
     * 
     * @GET
     * @Path(/{id:\d+})
     */
    public function get($id)
    {
        $key = new Key_Model($id);
        $borr_model = new Key_borrowing_Model();

        if(!$key->id)
        {
            return ResponseBuilder::not_found('Key not found.');
        }

        $borrowings = [];

        $borrs = $borr_model->get_all($key->id);

        foreach($borrs as $b)
        {
            $borrowings[] = array
            (
                'name' => $b->user_name,
                'note' => $b->note,
                'borrow_date' => $b->borrow_datetime,
                'return_date' => $b->return_datetime
            );
        }

        $borrowing = $key->get_borrowing();

        return array
        (
            'id' => $key->id,
            'name' => $key->name,
            'sequence_number' => $key->sequence_number,
            'sequence' => $key->sequence->name,
            'sequence_id' => $key->sequence_id,
            'prefix' => $key->sequence->prefix,
            'availability' => $key->is_borrowed() ? 0 : 1,
            'comment' => $key->note,
            'address' => Devices_Api::get_address_point_string($key->address_point),
            'address_point_id' => $key->address_point_id,
            'gps' => Devices_Api::get_address_point_gps($key->address_point),
            'author' => $key->user->name . ' ' . $key->user->surname, 
            'borrowings' => $borrowings
        );
    }

    /**
     * Delete key
     * 
     * @DELETE
     * @Path(/{id:\d+})
     */
    public function delete($id)
    {
        $key = new Key_Model($id);

        if(!$key->id)
        {
            return ResponseBuilder::not_found('Key not found.');
        }

        try
        {
            $key->transaction_start();
            $key->delete_throwable();
            $key->transaction_commit();
        }
        catch(Exception $ex)
        {
            $key->transaction_rollback();
            return ResponseBuilder::server_error($ex);
        }

        return ResponseBuilder::ok();
    }

    /**
     * Borrow key
     * 
     * @POST
     * @Path(/borrow)
     */
    public function borrow($data)
    {
        $id = isset($data['id']) ? $data['id'] : NULL;
        $username = isset($data['api_user']) ? $data['api_user'] : NULL;
        $note = isset($data['note']) ? $data['note'] : NULL;

        $api_acc_model = new Api_account_Model();

        $api_user = $api_acc_model->find_by_username($username);

        if(!$api_user->id || !$api_user->user || !$api_user->user->id)
        {
            return ResponseBuilder::bad_request('Invalid user.');
        }

        $key = new Key_Model($id);

        if(!$key->id)
        {
            return ResponseBuilder::not_found('Key not found.');
        }

        if($key->is_borrowed())
        {
            return ResponseBuilder::bad_request('Key is already borrowed.');
        }

        $curr_user = $api_user->user;

        try
        {
            $key->transaction_start();

            // save new record about borrowing
            $key->borrow($curr_user->id, $note);
            
            $key->transaction_commit();
           
        }
        catch(Exception $ex)
        {
            $key->transaction_rollback();
            return ResponseBuilder::server_error($ex);
        }

        return ResponseBuilder::ok();
    }


    /**
     * Set key state as returned
     * 
     * @POST
     * @Path(/return)
     */
    public function return($data)
    {
        $id = isset($data['id']) ? $data['id'] : NULL;

        $key = new Key_Model($id);

        if(!$key->id)
        {
            return ResponseBuilder::not_found('Key not found.');
        }

        if(!$key->is_borrowed())
        {
            return ResponseBuilder::bad_request('Key not borrowed.');
        }

        try
        {
            $key->transaction_start();

            $key->return();

            $key->transaction_commit();
        }
        catch(Exception $ex)
        {
            $key->transaction_rollback();
            return ResponseBuilder::server_error($ex);
        }

        return ResponseBuilder::ok();
    }

    /**
     * Function for adding new key
     * 
     * @POST
     * @Path(/)
     */
    public function add($data)
    {
        $sequence_id = isset($data['sequence_id']) ? $data['sequence_id'] : NULL;
        $sequence_number = isset($data['sequence_number']) ? $data['sequence_number'] : NULL;
        $name = isset($data['name']) ? $data['name'] : NULL;
        $comment = isset($data['comment']) ? $data['comment'] : NULL;
        $address_point_id = isset($data['address_point_id']) ? $data['address_point_id'] : NULL;
        $username = isset($data['username']) ? $data['username'] : NULL;

        $api_user = ORM::factory('api_account')->find_by_username($username);

        if(!$api_user->id || !$api_user->user || !$api_user->user->id)
        {
            return ResponseBuilder::bad_request('Invalid user.');
        }

        $sequence = new Sequence_Model($sequence_id);

        if(!$sequence->id)
        {
            return ResponseBuilder::not_found('Invalid sequence.');
        }

        $ap = new Address_point_Model($address_point_id);

        if(!$ap->id)
        {
            return ResponseBuilder::not_found('Invalid address point.');
        }

        $exists_sequence_number = ORM::factory('key')->where(array
        (
            'sequence_id' => $sequence->id,
            'sequence_number' => $sequence_number
        ))
        ->find();

        if($exists_sequence_number->id)
        {
            return ResponseBuilder::bad_request('Key number already exists.');
        }

        $exists_name = ORM::factory('key')->where(array
        (
            'name' => $name,
        ))
        ->find();

        if($exists_name->id)
        {
            return ResponseBuilder::bad_request(__("Key with given name already exists [id: %s].", [$exists_name->id]));
        }

        $key = new Key_Model();

        try
        {
            $key->transaction_start();

            $key->address_point_id = $ap->id;
            $key->user_id = $api_user->user->id;
            $key->sequence_id = $sequence->id;
            $key->note = $comment;
            $key->name = $name;
            $key->sequence_number = $sequence_number;

            $key->save_throwable();

            $key->transaction_commit();
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e);
            $key->transaction_rollback();
        }

        return ResponseBuilder::ok();
    }

    /**
     * Function for editing key
     * 
     * @PUT
     * @Path(/)
     */
    public function edit($data)
    {
        $id = isset($data['id']) ? $data['id'] : NULL;
        $sequence_id = isset($data['sequence_id']) ? $data['sequence_id'] : NULL;
        $sequence_number = isset($data['sequence_number']) ? $data['sequence_number'] : NULL;
        $name = isset($data['name']) ? $data['name'] : NULL;
        $comment = isset($data['comment']) ? $data['comment'] : NULL;
        $address_point_id = isset($data['address_point_id']) ? $data['address_point_id'] : NULL;
        $username = isset($data['username']) ? $data['username'] : NULL;

        $api_user = ORM::factory('api_account')->find_by_username($username);

        if(!$api_user->id || !$api_user->user || !$api_user->user->id)
        {
            return ResponseBuilder::bad_request('Invalid user.');
        }

        $sequence = new Sequence_Model($sequence_id);

        if(!$sequence->id)
        {
            return ResponseBuilder::not_found('Invalid sequence.');
        }

        $ap = new Address_point_Model($address_point_id);

        if(!$ap->id)
        {
            return ResponseBuilder::not_found('Invalid address point.');
        }

        $key = new Key_Model($id);

        if (!$key->id)
        {
            return ResponseBuilder::not_found('Invalid key.');
        }

        $exists_sequence_number = ORM::factory('key')->where(array
        (
            'sequence_id' => $sequence->id,
            'sequence_number' => $sequence_number,
            'id !=' => $key->id
        ))
        ->find();

        if($exists_sequence_number->id)
        {
            return ResponseBuilder::bad_request('Key number already exists.');
        }

        $exists_name = ORM::factory('key')->where(array
        (
            'name' => $name,
            'id !=' => $key->id
        ))
        ->find();

        if($exists_name->id)
        {
            return ResponseBuilder::bad_request(__("Key with given name already exists [id: %s].", [$exists_name->id]));
        }

        try
        {
            $key->transaction_start();

            $key->address_point_id = $ap->id;
            $key->user_id = $api_user->user->id;
            $key->sequence_id = $sequence->id;
            $key->note = $comment;
            $key->name = $name;
            $key->sequence_number = $sequence_number;

            $key->save_throwable();

            $key->transaction_commit();
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e);
            $key->transaction_rollback();
        }

        return ResponseBuilder::ok();
    }
}