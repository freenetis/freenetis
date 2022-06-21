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
 * The "Contacts_Api" end point class 
 * that provides contacts data
 * for using (also) in mobile app
 * at API path "/contacts/".
 *
 * @Consumes(application/json)
 * @Produces(application/json)
 */
class Contacts_Api
{
    /**
     * Function for browsing contacts by given params
     * 
     * @GET
     * @Path(/browse)
     */
    public function browse()
    {
        $contact_model = new Contact_Model();

        $member_id = filter_input(INPUT_GET, 'member_id');
        $ap_id = filter_input(INPUT_GET, 'ap_id');

        $member = new Member_Model($member_id);
        $ap = new Address_point_Model($ap_id);

        if(!$ap->id && !$member->id)
        {
            return ResponseBuilder::not_found();
        }

        $data = array
        (
            'phones' => [],
            'emails' => []
        );

        try{
            // Get by member
            if($member->id)
            {
                $main_user_id = $member->get_main_user();
                $data = array
                (
                    'phones' => Members_Api::get_contacts($main_user_id, Contact_Model::TYPE_PHONE),
                    'emails' => Members_Api::get_contacts($main_user_id, Contact_Model::TYPE_EMAIL),
                );
            } // Get by address point
            else if($ap->id)
            {
                $phones = $contact_model->find_all_address_point_contacts($ap->id, Contact_Model::TYPE_PHONE);
                $emails = $contact_model->find_all_address_point_contacts($ap->id, Contact_Model::TYPE_EMAIL);

                foreach($phones as $p)
                {
                    $data['phones'][] = array
                    (
                        'id' => $p->id,
                        'value' => $p->value,
                        'comment' => $p->comment
                    );
                }

                foreach($emails as $e)
                {
                    $data['emails'][] = array
                    (
                        'id' => $e->id,
                        'value' => $e->value,
                        'comment' => $e->comment
                    );
                }
            }
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e);
        }

        return $data;
    }

    /**
     * Deletes label of contact to given object
     * 
     * @POST
     * @Path(/delete)
     */
    public function delete($data)
    {
        $id = isset($data['id']) ? $data['id'] : null;
        $member_id = isset($data['member_id']) ? $data['member_id'] : null;
        $address_point_id = isset($data['address_point_id']) ? $data['address_point_id'] : null;

        $contact = new Contact_Model($id);
        $member = new Member_Model($member_id);
        $ap = new Address_point_Model($address_point_id);

        if(!$contact->id || (!$member->id && !$ap->id))
        {
            return ResponseBuilder::bad_request();
        }

        try
        {
            $contact->transaction_start();

            if($member->id)
            {
                $user = new User_Model($member->get_main_user());
                $contact->remove($user);
            }

            if($ap->id)
            {
                $contact->remove($ap);
            }

            $contact->save_throwable();

            $contact->transaction_commit();
        }
        catch(Exception $e)
        {
            $contact->transaction_rollback();
            return ResponseBuilder::server_error($e);
        }

        return ResponseBuilder::no_content();
    }

    /**
     * Edits contact
     * 
     * @POST
     * @Path(/edit)
     */
    public function edit($data)
    {
        $id = isset($data['id']) ? $data['id'] : null;
        $member_id = isset($data['member_id']) ? $data['member_id'] : null;
        $address_point_id = isset($data['address_point_id']) ? $data['address_point_id'] : null;
        $comment = isset($data['comment']) ? $data['comment'] : null;
        $value = isset($data['value']) ? $data['value'] : null;
        $countryID = isset($data['countryID']) ? $data['countryID'] : null;

        $contact = new Contact_Model($id);
        $member = new Member_Model($member_id);
        $ap = new Address_point_Model($address_point_id);
        $country = new Country_Model($countryID);

        if(!$contact->id)
        {
            return ResponseBuilder::bad_request();
        }

        if(!$country->id)
        {
            $country = new Country_Model(Config::get('default_country'));
        }

        $contact_type = $contact->type;

        try
        {
            $contact->transaction_start();

            $contact_id = $contact->find_contact_id(
                $contact->type, $value
            );

            if (!$contact_id)
            {
                if($member->id)
                {
                    $user = new User_Model($member->get_main_user());
                    $contact->remove($user);
                    $contact->save_throwable();
                }

                $new_contact = new Contact_Model();

                $new_contact->value = $value;
                $new_contact->type = $contact_type;

                $new_contact->save_throwable();

                // Add to user/AP and add comment
                if($member->id)
                {
                    $user = new User_Model($member->get_main_user());
                    $new_contact->add($user);

                    $new_contact->save_throwable();

                    $user_contact_model = new Users_contacts_Model();
                    $user_contact_model->set_comment_for_contact($user->id, $new_contact->id, $comment);
                    
                }
                if($ap->id)
                {
                    $new_contact->add($ap);

                    $new_contact->save_throwable();

                    $ap_contacts_model = new Address_points_contact_Model();
                    $ap_contacts_model->set_comment_for_contact($ap->id, $new_contact->id, $comment);
                }
                // Add country
                if($contact_type === Contact_Model::TYPE_PHONE)
                {
                    $new_contact->add($country);
                }

                $new_contact->save_throwable();
            }
            else
            {
                if($member->id)
                {
                    $user = new User_Model($member->get_main_user());
                    $contact->remove($user);
                    $contact->save_throwable();
                }

                $new_contact = new Contact_Model($contact_id);

                //Edit comment
                if($member->id)
                {
                    $users_contacts_model = new Users_contacts_Model();
                    $user = new User_Model($member->get_main_user());

                    $new_contact->add($user);
                    $new_contact->save_throwable();

                    $users_contacts_model->set_comment_for_contact($user->id, $new_contact->id, $comment);
                }
                else if($ap->id)
                {
                    $new_contact->add($ap);
                    $new_contact->save_throwable();

                    $ap_contacts_model = new Address_points_contact_Model();
                    $ap_contacts_model->set_comment_for_contact($ap->id, $new_contact->id, $comment);
                }

                $contact->value = !empty($value) && text::trim($value) != '' ? $value : $new_contact->value;

                if($new_contact->type == Contact_Model::TYPE_PHONE)
                {
                    $new_contact->add($country);
                }

                $new_contact->save_throwable();
            }

            $contact->transaction_commit();
        }
        catch(Exception $e)
        {
            $contact->transaction_rollback();
            return ResponseBuilder::server_error($e);
        }

        return ResponseBuilder::no_content();
    }

    /**
     * Returns required data for editing contact
     * 
     * @GET
     * @Path(/edit/{id:\d+})
     */
    public function get_edit_info($id)
    {
        $ap_id = filter_input(INPUT_GET, 'address_point_id');
        $member_id = filter_input(INPUT_GET, 'member_id');
        
        $contact = new Contact_Model($id);

        if(!$contact->id)
        {
            return ResponseBuilder::bad_request();
        }

        $type = $contact->type == Contact_Model::TYPE_EMAIL ? 'email' : ($contact->type === Contact_Model::TYPE_PHONE ? 'phone' : 'unknown');

        $code = '';
        $c_id = '';

        foreach($contact->countries as $country)
        {
            $code = $country->country_code;
            $c_id = $country->id;
            break;
        }

        // Get comment
        $comment = '';

        if(!empty($ap_id))
        {
            $ap_contacts_model = new Address_points_contact_Model();
            $comment = $ap_contacts_model->get_comment($ap_id, $contact->id);
        }

        if (!empty($member_id))
        {
            $member = new Member_Model($member_id);
            $users_contacts_model = new Users_contacts_Model();
            // Get members main user
            $user_id = $member->get_main_user();

            $comment = $users_contacts_model->get_comment($user_id, $contact->id);
        }

        // Get enabled country codes
        $countryCodes = ORM::factory('country')
            ->where('enabled', 1)
            ->select_list('id', 'country_code');

        return array
        (
            'id' => $contact->id,
            'type' => $type,
            'value' => $contact->value,
            'country_code' => $code,
            'country_id' => $c_id,
            'comment' => $comment,
            'countryCodes' => Tickets_Api::transform_array($countryCodes)
        );
    }


    /**
     * Returns required data for adding new contact
     * 
     * @GET
     * @Path(/add)
     */
    public function get_adding_info()
    {
        // Get enabled country codes
        $countryCodes = ORM::factory('country')
            ->where('enabled', 1)
            ->select_list('id', 'country_code');

        return array
        (
            'default_country_id' => Settings::get("default_country"),
            'countryCodes' => Tickets_Api::transform_array($countryCodes),
            'default_type' => Contact_Model::TYPE_PHONE,
            'types' => array 
            (
                array
                (
                    "id" => Contact_Model::TYPE_PHONE,
                    "value" => 'phone' 
                ),
                array
                (
                    "id" => Contact_Model::TYPE_EMAIL,
                    "value" => 'email' 
                ),
            )
        );
    }


    /**
     * Adds new contact
     * 
     * @POST
     * @Path(/add)
     */
    public function add($data)
    {
        $type = isset($data['type']) ? $data['type'] : NULL;
        $value = isset($data['value']) ? $data['value'] : NULL;
        $comment = isset($data['comment']) ? $data['comment'] : NULL;
        $countryID = isset($data['countryID']) ? $data['countryID'] : NULL;
        $member_id = isset($data['member_id']) ? $data['member_id'] : NULL;
        $address_point_id = isset($data['address_point_id']) ? $data['address_point_id'] : NULL;

        $type = $type == 'phone' ? Contact_Model::TYPE_PHONE : ($type == 'email' ? Contact_Model::TYPE_EMAIL : NULL);
        $country = new Country_Model($countryID);
        $member = new Member_Model($member_id);
        $ap = new Address_point_Model($address_point_id);

        // Check input
        if(!$type || !$value || (!$member_id && !$address_point_id) ||
            ($type == Contact_Model::TYPE_PHONE && !$country->id) ||
            ($member_id && !$member->id) ||
            ($address_point_id && !$ap->id))
        {
            return ResponseBuilder::bad_request();
        }

        $contact = new Contact_Model();

        $contact_id = $contact->find_contact_id(
            $type, $value
        );

        $contact = new Contact_Model($contact_id);
        $user_contact_model = new Users_contacts_Model();
        $ap_contact_model = new Address_points_contact_Model();

        try{
            $contact->transaction_start();

            if(!$contact->id)
            {
                $contact->value = $value;
                $contact->type = $type;

                $contact->save_throwable();

                if($contact->type == Contact_Model::TYPE_PHONE)
                {
                    $contact->add($country);
                    $contact->save_throwable();
                }
            }

            if($member->id)
            {
                $user = new User_Model($member->get_main_user());
                $contact->add($user);
                $contact->save_throwable();

                $user_contact_model->set_comment_for_contact($member->get_main_user(), $contact->id, $comment);
            }

            if($ap->id)
            {
                $contact->add($ap);
                $contact->save_throwable();

                $ap_contact_model->set_comment_for_contact($ap->id, $contact->id, $comment);
            }

            $contact->transaction_commit();
        }
        catch(Exception $e)
        {
            $contact->transaction_rollback();
            return ResponseBuilder::server_error($e);
        }

        return ResponseBuilder::ok();
    }
}
