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
        
        if(trim($searchText) == "")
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
     * Returns address point photos
     * 
     * @GET
     * @Path(/photos/{id:\d+})
     */
    public function get_photos($id)
    {
        $ap_model = new Address_point_Model($id);

        if(!$ap_model)
        {
            return ResponseBuilder::not_found();
        }

        $files = $ap_model->get_photos_by_address_point($id);

        $result = array();

        foreach($files as $f)
        {
            $result[] = array
            (
                'id' => $f->id,
                'name' => $f->name,
                'comment' => $f->comment,
                'url' => url::base() . 'media/upload/' . $f->path,
                'thumbnail_url' => url::base() . 'media/upload/' . $f->thumbnail_path,
            );
        }

        return $result;
    }
    
}
