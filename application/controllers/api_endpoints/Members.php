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
 * The "Monitoring_Status_Api" end point class 
 * that provides monitoring data
 * for using for example in mobile app
 * at API path "/monitoring/status".
 *
 * @Consumes(application/json)
 * @Produces(application/json)
 */
class Members_Api
{

    /**
     * @GET
     * @Path(/search)
     */
    public function search()
    {
        $member_model = new Member_Model();
        
        $searchText = filter_input(INPUT_GET, 'q');
        
        $limit = 20;
        
        if(text::trim($searchText) == "")
        {
            return ResponseBuilder::no_content();
        }
        
        $data = $member_model->search_fulltext($searchText, $limit);

        $result = array();

        foreach($data as $row)
        {
            $ap = new Address_point_Model($row->address_point_id);
            $member = new Member_Model($row->id);

            $main_user_id = $member->get_main_user();
            $user = new User_Model($main_user_id);
            
            $emails = self::get_contacts($user->id, Contact_Model::TYPE_EMAIL);
            $phones = self::get_contacts($user->id, Contact_Model::TYPE_PHONE);

            $result[] = array
            (
                'id' => $row->id,
                'name' => $row->name,
                'address' => Devices_Api::get_address_point_string($ap),
                'gps'   => Devices_Api::get_address_point_gps($ap),
                'address_point_id' => $ap->id ? $ap->id : "",
                "email"     => isset($emails[0]) ? $emails[0]['value'] : '',
                "phone"     => isset($phones[0]) ? array
                (
                    'value' => $phones[0]['value'],
                    'code' => $phones[0]['code'],
                    'country_id' => $phones[0]['country_id']
                ) : "",
            );
        }
        
        return $result;
    }

    /**
     * Browse members
     * 
     * @GET
     * @Path(/browse)
     */
    public function browse()
    {
        $ap_id = filter_input(INPUT_GET, 'address_point_id');

        $ap = new Address_point_Model($ap_id);
        $member_model = new Member_Model();
        $e = new Enum_type_Model();

        $filter_sql = '';

        if($ap->id)
        {
            $filter_sql .= " AND (m.address_point_id = $ap->id OR mdom.address_point_id = $ap->id)"; 
        }

        $filter_sql = text::ltrim(text::trim($filter_sql), 'AND');

        $data = $member_model->get_all_members(0,200,'id', 'asc', $filter_sql);

        $result = [];

        foreach($data as $row)
        {
            $e = new Enum_type_Model($row->type);

            $result[] = array
            (
                'id' => $row->id,
                'name' => $row->name,
                'type' => __($e->value)
            );
        }

        return $result;
    }
    
    
    /**
     * @GET 
     * @Path(/detail/{id:\d+})
     */
    public function show($id)
    {
        $member = new Member_Model($id);
        
        if(!$member->id)
        {
            return ResponseBuilder::not_found("Member not found.");
        }
        
        $main_user_id = $member->get_main_user();
        $user = new User_Model($main_user_id);
        
        $emails = self::get_contacts($user->id, Contact_Model::TYPE_EMAIL);
        $phones = self::get_contacts($user->id, Contact_Model::TYPE_PHONE);
        
        $account = ORM::factory('account')->where(array
			(
				'member_id' => $member->id,
				'account_attribute_id' => Account_attribute_Model::CREDIT
			))->find();
        
        return array
        (
            "id" => $member->id,
            "name"  => $member->name,
            "email"     => isset($emails[0]) ? $emails[0]['value'] : '',
            "phone"     => isset($phones[0]) ? $phones[0]['value'] : '',
            "type"  => ORM::factory('enum_type')->get_value($member->type),
            "balance"   => $account->balance,
            "comment"   => $member->comment,
            "gps"       => Devices_Api::get_address_point_gps($member->address_point),
            "address_point_id" => $member->address_point->id,
            "address_point" => Devices_Api::get_address_point_string($member->address_point),
            "address_point_domiciles" => Devices_Api::get_address_point_string($member->members_domicile->address_point),
            "entrance_date" => date("d.m.Y", strtotime($member->entrance_date)),
            "user_id"   => $user->id,
            "user_name" => $user->name . " " . $user->surname,
            "login"     => $user->login,
            "application_password" => $user->application_password,
        );
    } 
    
    
    public static function get_contacts($user_id, $contact_type)
    {
        $model = new Contact_Model();
        $contacts = $model->find_all_users_contacts($user_id, $contact_type);
        $values = array();
        foreach ($contacts as $p)
        {
            $c = new Contact_Model($p->id);

            $code = '';
            $c_id = '';

            foreach($c->countries as $country)
            {
                $code = $country->country_code;
                $c_id = $country->id;
                break;
            }

            $values[] = array
            (
                'id'    => $p->id,
                'code' => $code,
                'country_id' => $c_id,
                'value' => $c->value,
                'comment' => $p->comment 
            );
        }
        return $values;
    }

    /**
     * @GET
     * @Path(/get_by_ip)
     */
    public function get_member_by_ip()
    {
        $ip_address = filter_input(INPUT_GET, 'ip_address');
        $model = new Member_Model();
        $member = $model->get_member_by_ip($ip_address);
        
        return $member;
    }
}
