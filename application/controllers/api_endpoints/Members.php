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
        
        if(trim($searchText) == "")
        {
            return array();
        }
        
        $data = $member_model->search_fulltext($searchText, $limit);
        
        return $data->as_array();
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
            return array();
        }
        
        $main_user_id = $member->get_main_user();
        $user = new User_Model($main_user_id);
        
        $emails = self::get_contacts($user->id, Contact_Model::TYPE_EMAIL);
        $phones = self::get_contacts($user->id, Contact_Model::TYPE_PHONE);
        
        $fee = ORM::factory('fee')->get_regular_member_fee_by_member_date(
                $member->id,
                date('Y-m-d')
	);
        
        $account = ORM::factory('account')->where(array
			(
				'member_id' => $member->id,
				'account_attribute_id' => Account_attribute_Model::CREDIT
			))->find();
        
        return array
        (
                "id" => $member->id,
                "name"  => $member->name,
                "type"  => ORM::factory('enum_type')->get_value($member->type),
                "fee"   => $fee,
                "balance"   => $account->balance,
                "comment"   => $member->comment,
                "address_point" => self::address_point_to_array($member->address_point),
                "address_point_domiciles" => self::address_point_to_array($member->members_domicile->address_point),
                "entrance_date" => $member->entrance_date,
                "entrance_fee"  => $member->entrance_fee,
                "user_id"   => $user->id,
                "user_name" => $user->name . " " . $user->surname,
                "login"     => $user->login,
                "application_password" => $user->application_password,
                "emails"     => $emails,
                "phones"     => $phones
        );
    }
    
    
    /**
     * @GET 
     * @Path(/devices/{id:\d+})
     */
    public function get_devices_by_member($id)
    {
        $member = new Member_Model($id);
        
        $user_id = $member->get_main_user();
        
        if(!$member->id || !$user_id)
        {
            return array();
        }
        
        $devices_model = new Device_Model();
        
        $devices = $devices_model->get_devices_of_user($user_id);
        
        return $devices->as_array();
    }
    
    
    
    private static function get_contacts($user_id, $contact_type)
    {
        $model = new Contact_Model();
        $contacts = $model->find_all_users_contacts($user_id, $contact_type);
        $values = array();
        foreach ($contacts as $p)
        {
                $values[] = $p->value;
        }
        return $values;
    }
    
    

    
    private static function address_point_to_array($ap)
    {
        return array
        (
                "street"        => $ap->street->street,
                "street_number" => $ap->street_number,
                "town"          => $ap->town->town,
                "quarter"       => $ap->town->quarter,
                "zip_code"      => $ap->town->zip_code,
                "gps"           => $ap->get_gps_coordinates()
        );
    }
}
