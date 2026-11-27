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
 * The "Office_Api" end point class 
 * that provides office data
 * for using in mobile app
 * at API path "api/office/".
 * 
 * @note This class is only for backward compatibility to use with old mobile app
 *
 * @Consumes(application/json)
 * @Produces(application/json)
 */
class Office_Api
{
    /**
     * Function for getting all office keys
     * 
     * @GET
     * @Path(/keys/get_all)
     */
    public function get_all_keys()
    {
        $key_model = new Key_Model();
        $keys = $key_model->find_all();

        $result = [];

        foreach($keys as $key)
        {
            $key = new Key_Model($key->id);

            $result[] = array
            (
                'id' => $key->id,
                'name' => $key->name,
                'number' => $key->sequence_number,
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
     * @Path(/keys/get/{id:\d+})
     */
    public function get_key($id)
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

        return array
        (
            'id' => $key->id,
            'name' => $key->name,
            'number' => $key->sequence_number,
            'order' => $key->sequence->name,
            'prefix' => $key->sequence->prefix,
            'availability' => $key->is_borrowed() ? 0 : 1,
            'comment' => $key->note,
            'order_id' => $key->sequence_id,
            'address' => Devices_Api::get_address_point_string($key->address_point),
            'address_point_id' => $key->address_point_id,
            'gps' => Devices_Api::get_address_point_gps($key->address_point),
            'author' => $key->user->name . ' ' . $key->user->surname, 
            'borrowings' => $borrowings
        );
    }

    /**
     * Set key state as returned
     * 
     * @POST
     * @Path(/keys/return)
     */
    public function return_key($data)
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
     * Returns all key orders
     * 
     * @GET
     * @Path(/keys/orders)
     */
    public function get_key_orders()
    {
        return ORM::factory('sequence')->select_list('id', 'name');
    }


    /**
     * Borrow key
     * 
     * @POST
     * @Path(/keys/borrow)
     */
    public function borrow_key($data)
    {
        $username = isset($data['api_user']) ? $data['api_user'] : NULL;
        $id = isset($data['id']) ? $data['id'] : NULL;
        $note = isset($data['note']) ? $data['note'] : NULL;

        $key = new Key_Model($id);
        $api_acc_model = new Api_account_Model();

        $api_user = $api_acc_model->find_by_username($username);

        if(!$api_user->id || !$api_user->user || !$api_user->user->id)
        {
            return ResponseBuilder::bad_request('Invalid user.');
        }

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
     * Delete key
     * 
     * @POST
     * @Path(/keys/delete)
     */
    public function delete_key($data)
    {
        $id = isset($data['id']) ? $data['id'] : NULL;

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
     * Function for getting next valid key number
     * 
     * @GET
     * @Path(/keys/getNextKeyNumber)
     */
    public function get_next_valid_key_number()
    {
        $sequence_id = filter_input(INPUT_GET, 'order_id');

        $sequence = new Sequence_Model($sequence_id);

        if(!$sequence->id)
        {
            return ResponseBuilder::not_found('Invalid sequence id.');
        }

        $number = $sequence->get_sequence_number();
        return [$number];
    }

    /**
     * Function for validating data for new key adding
     * 
     * @GET
     * @Path(/keys/validate)
     */
    public function check_key_number()
    {
        $sequence_id = filter_input(INPUT_GET, 'order_id');
        $sequence_number = filter_input(INPUT_GET, 'key_number');
        $name = filter_input(INPUT_GET, 'name');
        $key_id = filter_input(INPUT_GET, 'key_id');

        $sequence = new Sequence_Model($sequence_id);
        if(!$sequence->id)
        {
            return ResponseBuilder::not_found('Invalid sequence id.');
        }

        $key = new Key_Model($key_id);

        if($key->id && $key->sequence_number == $sequence_number)
        {
            return [1];
        }

        $exists = ORM::factory('key')->where(array
            (
                'sequence_id' => $sequence_id,
                'sequence_number' => $sequence_number,
                'id !=' => $key->id
            ))
            ->find();

        if($exists->id)
        {
            return [__("Key number already exists [%s].", [$exists->name])];
        }

        $exists = ORM::factory('key')->where(array
            (
                'name' => $name,
                'id !=' => $key->id
            ))
            ->find();

        if($exists->id)
        {
            return [__("Key with given name already exists [id: %s].", [$exists->id])];
        }

        return [1];
    }

    /**
     * Checks, if given data are valid for adding new key row
     * 
     * @POST
     * @Path(/keys/validateOrder)
     */
    public function validate_key_order($data)
    {
        $name = isset($data['name']) ? $data['name'] : NULL;
        $prefix = isset($data['prefix']) ? $data['prefix'] : NULL;

        if($name === NULL)
        {
            return ResponseBuilder::bad_request('Name parameter is not set.');
        }

        if($prefix === NULL)
        {
            return ResponseBuilder::bad_request('Prefix parameter is not set.');
        }

        try
        {
            $exists_name = ORM::factory('sequence')
                ->where(array
                (
                    'name' => $name,
                    'type' => Sequence_Model::TYPE_KEY
                ))->find();
            
            $exists_prefix = ORM::factory('sequence')
                ->where(array
                (
                    'prefix' => $prefix,
                    'type' => Sequence_Model::TYPE_KEY
                ))->find();

            if($exists_name->id)
            {
                return [__('Sequence with given name already exists.')];
            }
            if($exists_prefix->id)
            {
                return [__('Sequence with given prefix already exists.')];
            }
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e);
        }

        return [1];
    }


    /**
     * Adds new key order
     * 
     * @POST
     * @Path(/keys/addOrder)
     */
    public function add_key_order($data)
    {
        $name = isset($data['name']) ? $data['name'] : NULL;
        $prefix = isset($data['prefix']) ? $data['prefix'] : NULL;

        if($name === NULL)
        {
            return ResponseBuilder::bad_request('Name parameter is not set.');
        }

        if($prefix === NULL)
        {
            return ResponseBuilder::bad_request('Prefix parameter is not set.');
        }

        $sequence_model = new Sequence_Model();

        try
        {
            $exists_name =  ORM::factory('sequence')->where('name', $name)->find();
            $exists_prefix =  ORM::factory('sequence')->where('prefix', $prefix)->find();

            if($exists_name->id)
            {
                throw new Exception('Sequence with given name already exists.');
            }
            if($exists_prefix->id)
            {
                throw new Exception('Sequence with given prefix already exists.');
            }

            $sequence_model->name = $name;
            $sequence_model->prefix = $prefix;

            $sequence_model->save_throwable();
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e);
        }

        return [1];
    }

    /**
     * Function for adding new key
     * 
     * @POST
     * @Path(/keys/add)
     */
    public function add_key($data)
    {
        $sequence_id = isset($data['order_id']) ? $data['order_id'] : NULL;
        $sequence_number = isset($data['number']) ? $data['number'] : NULL;
        $name = isset($data['name']) ? $data['name'] : NULL;
        $comment = isset($data['comment']) ? $data['comment'] : NULL;
        $address_point_id = isset($data['address_point_id']) ? $data['address_point_id'] : NULL;
        $username = isset($data['username']) ? $data['username'] : NULL;

        $api_acc_model = new Api_account_Model();
        $api_user = $api_acc_model->find_by_username($username);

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

        $exists_number = ORM::factory('key')->where(array
        (
            'sequence_id' => $sequence_id,
            'sequence_number' => $sequence_number   
        ))
        ->find();

        if($exists_number->id)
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
     * @POST
     * @Path(/keys/edit)
     */
    public function edit_key($data)
    {
        $id = isset($data['id']) ? $data['id'] : NULL;
        $sequence_id = isset($data['order_id']) ? $data['order_id'] : NULL;
        $sequence_number = isset($data['number']) ? $data['number'] : NULL;
        $name = isset($data['name']) ? $data['name'] : NULL;
        $comment = isset($data['comment']) ? $data['comment'] : NULL;
        $address_point_id = isset($data['address_point_id']) ? $data['address_point_id'] : NULL;
        $username = isset($data['username']) ? $data['username'] : NULL;

        $key = new Key_Model($id);

        if(!$key->id)
        {
            return ResponseBuilder::not_found('Invalid key id.');
        }

        $api_acc_model = new Api_account_Model();
        $api_user = $api_acc_model->find_by_username($username);

        if(!$api_user->id || !$api_user->user || !$api_user->user->id)
        {
            return ResponseBuilder::bad_request('Invalid user.');
        }

        $sequence = new Sequence_Model($sequence_id);

        if(!$sequence->id)
        {
            return ResponseBuilder::not_found('Invalid order.');
        }

        $ap = new Address_point_Model($address_point_id);

        if(!$ap->id)
        {
            return ResponseBuilder::not_found('Invalid address point.');
        }

        $exists_number = ORM::factory('key')->where(array
        (
            'sequence_id' => $sequence_id,
            'sequence_number' => $sequence_number,
            'id !=' => $key->id 
        ))
        ->find();

        if($exists_number->id)
        {
            return ResponseBuilder::bad_request('Key number already exists.');
        }

        $exists_name = ORM::factory('key')->where(array
        (
            'name' => $name,
            'id !=' => $key->id,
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
