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
        $key_model = new Office_key_Model();
        $keys = $key_model->find_all();

        $result = [];

        foreach($keys as $key)
        {
            $key = new Office_key_Model($key->id);

            $result[] = array
            (
                'id' => $key->id,
                'name' => $key->name,
                'number' => $key->office_key_order->prefix . $key->key_number,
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
        $key = new Office_key_Model($id);
        $borr_model = new Office_key_borrowing_Model();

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
            'number' => $key->office_key_order->prefix . $key->key_number,
            'order' => $key->office_key_order->name,
            'prefix' => $key->office_key_order->prefix,
            'availability' => $key->is_borrowed() ? 0 : 1,
            'comment' => $key->note,
            'order_id' => $key->office_key_order_id,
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

        $key = new Office_key_Model($id);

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

            $borrow = new Office_key_borrowing_Model($key->office_key_borrowing_id);
            $borrow->return_datetime = date('Y-m-d H:i:s');
            $borrow->save_throwable();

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
        return ORM::factory('office_key_order')->select_list('id', 'name');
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

        $key = new Office_key_Model($id);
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

            // Save new record about borrowing
            $key_borrow = new Office_key_borrowing_Model();

            $key_borrow->key_id = $key->id;
            $key_borrow->user_id = $curr_user->id;
            $key_borrow->note = $note;
            $key_borrow->borrow_datetime = date('Y-m-d H:i:s');

            $key_borrow->save_throwable();

            // Update key detail
            $key->office_key_borrowing_id = $key_borrow->id;
            $key->save_throwable();
            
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

        $key = new Office_key_Model($id);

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
        $order_id = filter_input(INPUT_GET, 'order_id');

        $order = new Office_key_order_Model($order_id);

        if(!$order->id)
        {
            return ResponseBuilder::not_found('Invalid order id.');
        }

        $key_model = new Office_key_Model();
        $number = $key_model->generate_new_key_number($order->id);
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
        $order_id = filter_input(INPUT_GET, 'order_id');
        $key_number = filter_input(INPUT_GET, 'key_number');
        $name = filter_input(INPUT_GET, 'name');
        $key_id = filter_input(INPUT_GET, 'key_id');

        $order = new Office_key_order_Model($order_id);
        if(!$order->id)
        {
            return ResponseBuilder::not_found('Invalid order id.');
        }

        $key = new Office_key_Model($key_id);

        if($key->id && intval($key->key_number) == intval($key_number))
        {
            return [1];
        }

        $exists = ORM::factory('office_key')->where(array
            (
                'office_key_order_id' => $order_id,
                'key_number' => $key_number,
                'id !=' => $key->id   
            ))
            ->find();

        if($exists->id)
        {
            return [__("Key number already exists [%s].", [$exists->name])];
        }

        $exists = ORM::factory('office_key')->where(array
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

        $order_model = new Office_key_order_Model();

        try
        {
            $exists_name =  ORM::factory('office_key_order')->where('name', $name)->find();
            $exists_prefix =  ORM::factory('office_key_order')->where('prefix', $prefix)->find();

            if($exists_name->id)
            {
                return [__('Order with given name already exists.')];
            }
            if($exists_prefix->id)
            {
                return [__('Order with given prefix already exists.')];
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

        $order_model = new Office_key_order_Model();

        try
        {
            $exists_name =  ORM::factory('office_key_order')->where('name', $name)->find();
            $exists_prefix =  ORM::factory('office_key_order')->where('prefix', $prefix)->find();

            if($exists_name->id)
            {
                throw new Exception('Order with given name already exists.');
            }
            if($exists_prefix->id)
            {
                throw new Exception('Order with given prefix already exists.');
            }

            $order_model->name = $name;
            $order_model->prefix = $prefix;

            $order_model->save_throwable();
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
        $order_id = isset($data['order_id']) ? $data['order_id'] : NULL;
        $number = isset($data['number']) ? $data['number'] : NULL;
        $name = isset($data['name']) ? $data['name'] : NULL;
        $comment = isset($data['comment']) ? $data['comment'] : NULL;
        $address_point_id = isset($data['address_point_id']) ? $data['address_point_id'] : NULL;
        $username = isset($data['username']) ? $data['username'] : NULL;

        $order = new Office_key_order_Model($order_id);
        $ap = new Address_point_Model($address_point_id);

        $api_acc_model = new Api_account_Model();
        $api_user = $api_acc_model->find_by_username($username);

        if(!$api_user->id || !$api_user->user || !$api_user->user->id)
        {
            return ResponseBuilder::bad_request('Invalid user.');
        }

        if(!$order->id)
        {
            return ResponseBuilder::not_found('Invalid order.');
        }

        if(!$ap->id)
        {
            return ResponseBuilder::not_found('Invalid address point.');
        }

        $exists_number = ORM::factory('office_key')->where(array
        (
            'office_key_order_id' => $order_id,
            'key_number' => $number   
        ))
        ->find();

        if($exists_number->id)
        {
            return ResponseBuilder::bad_request('Key number already exists.');
        }

        $exists_name = ORM::factory('office_key')->where(array
        (
            'name' => $name,
        ))
        ->find();

        if($exists_name->id)
        {
            return ResponseBuilder::bad_request(__("Key with given name already exists [id: %s].", [$exists_name->id]));
        }

        $key = new Office_key_Model();

        try
        {
            $key->transaction_start();

            $key->office_key_order_id = $order->id;
            $key->name = $name;
            $key->address_point_id = $ap->id;
            $key->user_id = $api_user->user->id;
            $key->key_number = $number;
            $key->note = $comment;
            $key->office_key_borrowing_id = NULL;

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
        $order_id = isset($data['order_id']) ? $data['order_id'] : NULL;
        $number = isset($data['number']) ? $data['number'] : NULL;
        $name = isset($data['name']) ? $data['name'] : NULL;
        $comment = isset($data['comment']) ? $data['comment'] : NULL;
        $address_point_id = isset($data['address_point_id']) ? $data['address_point_id'] : NULL;
        $username = isset($data['username']) ? $data['username'] : NULL;

        $order = new Office_key_order_Model($order_id);
        $ap = new Address_point_Model($address_point_id);
        $key = new Office_key_Model($id);

        $api_acc_model = new Api_account_Model();
        $api_user = $api_acc_model->find_by_username($username);

        if(!$key->id)
        {
            return ResponseBuilder::not_found('Invalid key id.');
        }

        if(!$api_user->id || !$api_user->user || !$api_user->user->id)
        {
            return ResponseBuilder::bad_request('Invalid user.');
        }

        if(!$order->id)
        {
            return ResponseBuilder::not_found('Invalid order.');
        }

        if(!$ap->id)
        {
            return ResponseBuilder::not_found('Invalid address point.');
        }

        $exists_number = ORM::factory('office_key')->where(array
        (
            'office_key_order_id' => $order_id,
            'key_number' => $number,
            'id !=' => $key->id 
        ))
        ->find();

        if($exists_number->id)
        {
            return ResponseBuilder::bad_request('Key number already exists.');
        }

        $exists_name = ORM::factory('office_key')->where(array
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

            $key->office_key_order_id = $order->id;
            $key->name = $name;
            $key->address_point_id = $ap->id;
            $key->key_number = $number;
            $key->note = $comment;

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