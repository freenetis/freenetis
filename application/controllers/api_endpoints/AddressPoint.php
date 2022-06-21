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
 * The "AddressPoint_Api" end point class 
 * that provides address points data
 * for using in mobile app
 * at API path "/addresspoints/".
 *
 * @Consumes(application/json)
 * @Produces(application/json)
 */

class AddressPoint_Api
{

    /**
     * @GET
     * @Path(/search)
     */
    public function search()
    {
        $searchText = filter_input(INPUT_GET, 'q');
        $limit = 20;
        
        if(text::trim($searchText) == "")
        {
            return ResponseBuilder::no_content();
        }

        try
        {
            $ap_model = new Address_point_Model();
        
            $data = $ap_model->search_fulltext($searchText, $limit);

            $result = array();

            foreach($data as $row)
            {
                $ap = new Address_point_Model($row->id);

                $result[] = array
                (
                    'id' => $row->id,
                    'value' => Devices_Api::get_address_point_string($ap),
                );
            }

            return $result;
        }
        catch(Exception $e)
        {
            ResponseBuilder::server_error($e);
        }
    }

    /**
     * Try to find address point for given params
     * 
     * @GET
     * @Path(/find)
     */
    public function find()
    {
        $town_id = filter_input(INPUT_GET, 'town_id');
        $street_id = filter_input(INPUT_GET, 'street_id');
        $country_id = filter_input(INPUT_GET, 'country_id');
        $street_number = filter_input(INPUT_GET, 'street_number');

        $ap_model = new Address_point_Model();
        $ap = $ap_model->get_address_point($country_id, $town_id, $street_id, $street_number, NULL, NULL, FALSE);

        if($ap->id)
        {
            return [1];
        }

        return[0];
    }

    /**
     * Adds new address point
     * 
     * @POST
     * @Path(/add)
     */
    public function add($data)
    {
        $town_id = isset($data['town_id']) ? $data['town_id'] : NULL;
        $street_id = isset($data['street_id']) ? $data['street_id'] : NULL;
        $country_id = isset($data['country_id']) ? $data['country_id'] : NULL;
        $street_number = isset($data['street_number']) ? $data['street_number'] : NULL;
        $gpsx = isset($data['gpsx']) ? $data['gpsx'] : NULL;
        $gpsy = isset($data['gpsy']) ? $data['gpsy'] : NULL;

        $town = new Town_Model($town_id);
        $street = new Street_Model($street_id);
        $country = new Country_Model($country_id);

        if(!$town->id || !$country->id || ($street_id && !$street->id))
        {
            return ResponseBuilder::not_found();
        }

        $ap_model = new Address_point_Model();
        $ap = $ap_model->get_address_point($country->id, $town->id, $street_id, $street_number);

        if(!empty($gpsx) && !empty($gpsy))
        {
            $ap->update_gps_coordinates($ap->id, $gpsx, $gpsy);
        }

        return [$ap->id];
    }
    
    /**
     * Get address point detail
     * 
     * @GET
     * @Path(/detail/{id:\d+})
     */
    public function show($id)
    {
        $ap = new Address_point_Model($id);

        if(!$ap->id)
        {
            return ResponseBuilder::not_found('Address point not found.');
        }

        return array
        (
            'id' => $ap->id,
            'name' => $ap->name,
            'address_point' => Devices_Api::get_address_point_string($ap),
            'street' => $ap->street->street,
            'street_number' => $ap->street_number,
            'quarter' => $ap->town->quarter,
            'town' => $ap->town->town,
            'zip_code' => $ap->town->zip_code,
            'gps' => Devices_Api::get_address_point_gps($ap)
        );
    }

    /**
     * Get all enabled countries
     * 
     * @GET
     * @Path(/country/getAll)
     */
    public function get_all_countries()
    {
        $all = ORM::factory('country')->where('enabled', '1')->find_all();

        $res = [];

        foreach($all as $c)
        {
            $res[] = array
            (
                'id' => $c->id,
                'code' => $c->country_code,
                'name' => __($c->country_name)
            );
        }

        return $res;
    }

    /**
     * Get all towns
     * 
     * @GET
     * @Path(/town/getAll)
     */
    public function get_all_towns()
    {
        $all = ORM::factory('town')->orderby('town')->find_all();

        $res = [];

        foreach($all as $c)
        {
            $name = $c->town;

            if($c->quarter && $c->quarter !== '')
            {
                $name .= ' - ' . $c->quarter;
            }

            if($c->zip_code && $c->zip_code !== '')
            {
                $name .= ', ' . $c->zip_code;
            }

            $res[] = array
            (
                'id' => $c->id,
                'zip' => $c->zip_code,
                'town' => $c->town,
                'quarter' => $c->quarter,
                'name'  => $name
            );
        }

        return $res;
    }

    /**
     * Get all streets for given town
     * 
     * @GET
     * @Path(/street/getAll)
     */
    public function get_all_streets()
    {
        $town_id = filter_input(INPUT_GET, 'town_id');

        $t = new Town_Model($town_id);

        if(!$t->id)
        {
            return ResponseBuilder::not_found('Town not found.');
        }

        $all = ORM::factory('street')->where('town_id', $town_id)->orderby('street')->find_all();

        $res = [];

        foreach($all as $c)
        {
            $res[] = array
            (
                'id' => $c->id,
                'name'  => $c->street
            );
        }

        return $res;
    }


    /**
     * Get GPS coordinates for given params
     * 
     * @GET 
     * @Path(/gps/find)
     */
    public function find_gps_coordinates()
    {
        $town_id = filter_input(INPUT_GET, 'town_id');
        $street_id = filter_input(INPUT_GET, 'street_id');
        $country_id = filter_input(INPUT_GET, 'country_id');
        $street_number = filter_input(INPUT_GET, 'street_number');

        $ap_model = new Address_point_Model();

        $ap = $ap_model->get_address_point($country_id, $town_id, $street_id, $street_number);

        return Devices_Api::get_address_point_gps($ap);
    }
}
