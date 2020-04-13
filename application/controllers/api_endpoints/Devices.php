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
class Devices_Api
{

    /**
     * @GET
     * @Path(/search)
     */
    public function search()
    {
        $device_model = new Device_Model();
        
        $searchText = filter_input(INPUT_GET, 'q');
        
        $limit = 20;
        
        if(trim($searchText) == "")
        {
            return array();
        }
        
        $data = $device_model->search_fulltext($searchText, $limit);
        
        $result = array();
        
        foreach($data as $row)
        {
            $device = new Device_Model($row->id);

            // Make address point string
            $AP = self::get_address_point_string($device->address_point);

            $result[] = array
            (
                'id' => $row->id,
                'name' => $row->name,
                'pattern' => $row->pattern,
                'address' => $AP,
                'gps'     => self::get_address_point_gps($device->address_point)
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
        $device = new Device_Model($id);
        
        if(!$device)
        {
            return array();
        }
        
        $type = ORM::factory('enum_type')->get_value($device->type);
        
        $ip_address = $device->get_service_ip_address();
        
        $active_links_model = new Device_active_link_Model();
	    $active_links = $active_links_model->get_device_active_links($device->id)->as_array();
        
        $port = "";
        
        // Get access port
        if(isset($active_links[0]))
        {
            $url = htmlspecialchars_decode($active_links[0]->url_pattern);
            $start_pattern = '{ip_address}:';
            $start_pos = strpos($url, $start_pattern) + strlen($start_pattern);
            $pos_temp = $start_pos;
            $t = '';
            
            
            while(isset($url[$pos_temp]) && ctype_digit($url[$pos_temp]))
            {
                $pos_temp++;
            }
            
            $count = $pos_temp - $start_pos;
            
            $port = substr($url, $start_pos, $count);
        }
        
        // Make address point string
        $address_point = $device->address_point;
        
        $AP = self::get_address_point_string($address_point);
        
        return array
        (
            "id" => $device->id,
            "name"  => $device->name,
            "type"  => $type,
            "ip_address" => $ip_address,
            "trade_name" => $device->trade_name,
            "login" => $device->login,
            "password" => $device->password,
            "comment" => $device->comment,
            "member_id" => $device->user->member_id,
            "member_name" => $device->user->member->name,
            "port"  => $port,
            "address_point" => $AP,
            "gps"   => self::get_address_point_gps($device->address_point)
                
        );
    }

    
    /**
     * @GET 
     * @Path(/interfaces/{id:\d+})
     */
    public function get_interfaces($id)
    {
        $device = new Device_Model($id);
        
        $iface_types_enum = array
        (
                Iface_Model::TYPE_BRIDGE => "Bridge",
                Iface_Model::TYPE_ETHERNET => "Ethernet",
                Iface_Model::TYPE_INTERNAL => "Internal",
                Iface_Model::TYPE_PORT  => "Port",
                Iface_Model::TYPE_VIRTUAL_AP => "Virtual_AP",
                Iface_Model::TYPE_VLAN => "VLAN",
                Iface_Model::TYPE_WIRELESS => "Wireless"
        );
        
        if(!$device->id)
        {
            return ResponseBuilder::bad_request('Device was not found.');
        }
        
        $iface_model = new Iface_Model();
        $interfaces = $iface_model->get_all_ifaces_of_device($device->id);
        
        $result = array();
        
        foreach($interfaces as $iface)
        {
            $index = $iface_types_enum[$iface->type];
            if(!isset($result[$index]))
            {
                $result[$index] = array();
            }
            
            $result[$index][] = array
            (
                    "id" => $iface->iface_id,
                    "link_name" => $iface->link_name,
                    "link_id" => $iface->link_id,
                    "mac"   => $iface->mac,
                    "iface_name" => $iface->name,
                    "connected_to_id" => $iface->connected_to_device_id,
                    "connected_to_name" => $iface->connected_to_device_name,
                    "connected_devices_count" => $iface->connected_to_devices_count,
                    "port_vlan" => $iface->port_vlan
            );
        }
        
        return $result;
    }
    
    
    /**
     * @GET 
     * @Path(/ipaddresses/{id:\d+})
     */
    public function get_ip_addresses($id)
    {
        $device = new Device_Model($id);
        
        if(!$device)
        {
            return array();
        }
        
        $ip_address_model = new Ip_address_Model();
        $ips = $ip_address_model->get_ip_addresses_of_device($device->id);
        
        $result = array();
        
        foreach($ips as $ip)
        {
                $result[] = array
                (
                        'ip'    => $ip->ip_address,
                        'subnet_network'    => $ip->subnet_network,
                        'netmask'  => $ip->subnet_netmask,
                        'subnet_range'  => $ip->subnet_range,
                        'subnet_name'   => $ip->subnet_name,
                        'iface' => $ip->iface_name,
                        'gateway'   => $ip->gateway
                        
                );
        }
        
        return $result;
    }
    
    
    /**
     * @GET 
     * @Path(/dhcp/{id:\d+})
     */
    public function get_dhcp_servers($id)
    {
        $device = new Device_Model($id);
        
        if(!$device)
        {
            return array();
        }
        
        $subnet_model = new Subnet_Model();
        $subnets = $subnet_model->get_all_subnets_by_device($device->id, TRUE, TRUE);
        
        $result = array();
        
        foreach($subnets as $subnet)
        {
                $result[] = array
                (
                        "name" => $subnet->name,
                        "network_address" => $subnet->network_address,
                        "netmask" => $subnet->netmask,
                        "subnet_range"   => $subnet->subnet_range,
                        "subnet_range_start"    => $subnet->subnet_range_start,
                        "subnet_range_end"    => $subnet->subnet_range_end,
                        "broadcast"     => $subnet->broadcast,
                        "iface"     => $subnet->iface_name
                );
        }
        
        return $result;
    }
    
    
    private static function get_address_point_gps($AP)
    {
        $gps = $AP->get_gps_coordinates();
        
        if($gps)
        {
            return $gps;
        }
        
        return array('gpsx' => '', 'gpsy' => '');
    }

    /**
     * Returns string form of address point
     * 
     * @param Address_point_Model $AP
     * 
     * @return string
     */
    private static function get_address_point_string($AP)
    {
        if(!$AP)
        {
            return '';
        }

        $street = $AP->town->quarter ? $AP->town->quarter : $AP->street->street;
        
        $res = $street . ' '
              . $AP->street_number . ', '
              . $AP->town->town . ', '
              . $AP->town->zip_code;

        return $res;
    }
}
