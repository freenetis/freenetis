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

// endpoint is also used outside of the API (e.g. by Json_Controller)
require_once APPPATH . '/vendors/phpax-rs/loader.php';

/**
 * The "Devices_Api" end point class 
 * that provides devices data
 * for using (also) in mobile app
 * at API path "/devices/".
 *
 * @Consumes(application/json)
 * @Produces(application/json)
 */
class Devices_Api
{
    /**
     * Function for browsing all devices for given params
     * 
     * @GET
     * @Path(/browse)
     */
    public function browse()
    {
        $device_model = new Device_Model();

        $offset = filter_input(INPUT_GET, 'offset');
        $limit = filter_input(INPUT_GET, 'limit');
        $address_point_id = filter_input(INPUT_GET, 'address_point_id');
        $member_id = filter_input(INPUT_GET, 'member_id');
        $member = filter_input(INPUT_GET, 'member');
        $name = filter_input(INPUT_GET, 'name');
        $typeID = filter_input(INPUT_GET, 'type');
        $ip_address = filter_input(INPUT_GET, 'ip_address');
        $town = filter_input(INPUT_GET, 'town');
        
        try{
            $memberModel = new Member_Model($member_id);
            $ap = new Address_point_Model($address_point_id);
        
            // Get by member
            if($memberModel->id)
            {
                $data = $device_model->get_all_devices_by_member($memberModel->id);
            }
            else
            {
                $params = array
                (
                    'offset' => $offset,
                    'limit' => $limit,
                    'order_by' => 'id',
                    'order_by_direction' => 'ASC',
                    'filter_sql' => "1"
                );

                if(!empty($member))
                {
                    $member = "%$member%";
                    $params['filter_sql'] .= " AND member_name LIKE '$member'";
                }

                if(!empty($name))
                {
                    $name = "%$name%";
                    $params['filter_sql'] .= " AND name LIKE '$name'";
                }

                if(!empty($typeID))
                {
                    $params['filter_sql'] .= " AND type = $typeID" ;
                }

                if(!empty($ip_address))
                {
                    $ip_address = "%$ip_address%";
                    $params['filter_sql'] .= " AND ip_address LIKE '$ip_address'";
                }

                if(!empty($town))
                {
                    $town = "%$town%";
                    $params['filter_sql'] .= " AND town LIKE '$town'";
                }

                if($ap->id)
                {
                    $params['filter_sql'] .= " AND address_point_id = $ap->id";
                }

                // Get data
                $data = $device_model->get_all_devices($params);
            }

            $result = array();

            foreach($data as $row)
            {
                $device = new Device_Model($row->id);

                $ip = $device->get_service_ip_address();

                $result[] = array
                (
                    'id' => $row->id,
                    'name' => $row->name,
                    'ip_address' => !empty($ip_address) ? $row->ip_address : ($ip ? $ip : ''),
                    'address' => self::get_address_point_string($device->address_point),
                    'gps'     => self::get_address_point_gps($device->address_point),
                    'address_point_id' => $device->address_point_id,
                    'state' => property_exists($row, 'state') ? $row->state : "0"
                );
            }
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e);
        }

        return $result;
    }

    /**
     * Search device for given query
     * 
     * @GET
     * @Path(/search)
     */
    public function search()
    {
        $device_model = new Device_Model();
        $searchText = filter_input(INPUT_GET, 'q');
        $limit = 20;
        $result = array();
        
        if(text::trim($searchText) == "")
        {
            return ResponseBuilder::no_content();
        }

        try{
            $data = $device_model->search_fulltext($searchText, $limit);
        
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
                    'gps'     => self::get_address_point_gps($device->address_point),
                    'address_point_id' => $device->address_point_id
                );
            }
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e);
        }
        
        return $result;
    }

    /**
     * Return devices with gps coordinates to the map
     * 
     * @GET
     * @Path(/map)
     */
    public function getMapDevices()
    {
        $types = filter_input(INPUT_GET, 'types');
        $types = explode(',', text::trim($types, ','));

        $deviceModel = new Device_Model();
        $enum_model = new Enum_type_Model();
        $monitor_model = new Monitor_host_Model();

        $data = $deviceModel->get_by_types($types);

        $result = [];

        $last_gps = self::get_address_point_gps(new Address_point_Model());

        $last_arr = [];

        foreach($data as $device)
        {
            $d = new Device_Model($device->id);
            $gps = self::get_address_point_gps($d->address_point);
            $monitor = $monitor_model->where('device_id', $d->id)->find();

            $status = __('Unknown');
            $downtime = '';

            // get status
            if($monitor->id)
            {
                $status = __($monitor_model->get_label($monitor->state));
                if($monitor->state == Monitor_host_Model::STATE_DOWN)
                {
                    $downtime = Monitoring_Api::seconds_to_time(strtotime($monitor->last_attempt_date) - strtotime($monitor->state_changed_date));
                }
            }

            if(self::compare_gps($gps, $last_gps))
            {
                $last_arr[] = array
                (
                    'id' => $d->id,
                    'name' => $d->name,
                    'type_id' => $d->type,
                    'type' => ucfirst($enum_model->get_value($d->type)),
                    'status' => ucfirst($status),
                    'downtime' => $downtime,
                    'address_point_id' => $d->address_point_id,
                    'address' => self::get_address_point_string($d->address_point),
                );
                continue;
            }

            if(count($last_arr))
            {
                $result[] = array
                (
                    'gps' => $last_gps,
                    'data' => $last_arr
                );
            }

            $last_arr = [
                array
                (
                    'id' => $d->id,
                    'name' => $d->name,
                    'type_id' => $d->type,
                    'type' => ucfirst($enum_model->get_value($d->type)),
                    'status' => ucfirst($status),
                    'downtime' => $downtime,
                    'address_point_id' => $d->address_point_id,
                    'address' => self::get_address_point_string($d->address_point),
                )
            ];

            $last_gps = $gps;
        }

        if(count($last_arr))
        {
            $result[] = array
            (
                'gps' => $last_gps,
                'data' => $last_arr
            );
        }

        return $result;
    }

    /**
     * Return offline devices with gps coordinates to the map
     * 
     * @GET
     * @Path(/map/offline)
     */
    public function getMapOfflineDevices()
    {
        $ids = filter_input(INPUT_GET, 'ids');
        $ids = explode(',', text::trim($ids, ','));

        $enum_model = new Enum_type_Model();
        $monitor_model = new Monitor_host_Model();

        $order_by = 'gps ';
        $filter_sql = 'state = ' . Monitor_host_Model::STATE_DOWN;

        if(!empty($ids))
        {
            $filter_sql .= " AND mh.device_id IN ('" . implode("','", $ids) . "')";
        }

        $data = $monitor_model->get_all_monitored_hosts($order_by, $filter_sql);

        $result = [];

        $last_gps = self::get_address_point_gps(new Address_point_Model());

        $last_arr = [];

        foreach($data as $device)
        {
            $d = new Device_Model($device->device_id);
            $gps = self::get_address_point_gps($d->address_point);

            $status = __('Offline');

            if(self::compare_gps($gps, $last_gps))
            {
                $last_arr[] = array
                (
                    'id' => $d->id,
                    'name' => $d->name,
                    'type_id' => $d->type,
                    'type' => ucfirst($enum_model->get_value($d->type)),
                    'status' => ucfirst($status),
                    'downtime' => Monitoring_Api::seconds_to_time(strtotime($device->last_attempt_date) - strtotime($device->state_changed_date)),
                    'address_point_id' => $d->address_point_id,
                    'address' => self::get_address_point_string($d->address_point),
                );
                continue;
            }

            if(count($last_arr))
            {
                $result[] = array
                (
                    'gps' => $last_gps,
                    'data' => $last_arr
                );
            }

            $last_arr = [
                array
                (
                    'id' => $d->id,
                    'name' => $d->name,
                    'type_id' => $d->type,
                    'type' => ucfirst($enum_model->get_value($d->type)),
                    'status' => ucfirst($status),
                    'downtime' => Monitoring_Api::seconds_to_time(strtotime($device->last_attempt_date) - strtotime($device->state_changed_date)),
                    'address_point_id' => $d->address_point_id,
                    'address' => self::get_address_point_string($d->address_point),
                )
            ];

            $last_gps = $gps;
        }

        if(count($last_arr))
        {
            $result[] = array
            (
                'gps' => $last_gps,
                'data' => $last_arr
            );
        }

        return $result;
    }

    /**
     * Return link of device from main router to the given device
     * 
     * @GET
     * @Path(/map/link/{id:\d+})
     */
    public function getDeviceLink($id)
    {
        $device = new Device_Model($id);
        $enum_model = new Enum_type_Model();
        $monitor_model = new Monitor_host_Model();

        if(!$device->id)
        {
            return ResponseBuilder::not_found('Device not found.');
        }

        // Get path to the endpoint
        $endpoint_id = 19730;

        $ids = $device->get_path($endpoint_id);

        $filter_sql = '';

        if(!empty($ids))
        {
            $filter_sql = " id IN ('" . implode("','", $ids) . "')";
        }
        else
        {
            return ResponseBuilder::not_found('Device link not found.');
        }

        $params = [
            'order_by' => 'gps',
            'filter_sql' => $filter_sql
        ];

        $data = $device->get_all_devices($params);

        $result = [];

        $last_gps = self::get_address_point_gps(new Address_point_Model());

        $last_arr = [];

        foreach($data as $device)
        {
            $d = new Device_Model($device->id);
            $gps = self::get_address_point_gps($d->address_point);
            $monitor = $monitor_model->where('device_id', $d->id)->find();

            $status = __('Unknown');
            $downtime = '';

            // get status
            if($monitor->id)
            {
                $status = __($monitor_model->get_label($monitor->state));
                if($monitor->state == Monitor_host_Model::STATE_DOWN)
                {
                    $downtime = Monitoring_Api::seconds_to_time(strtotime($monitor->last_attempt_date) - strtotime($monitor->state_changed_date));
                }
            }

            $index = array_search($d->id, $ids);

            $connected_to = $index == 0 ? "" : $ids[$index-1];
            $connected_from = $index == (count($ids) - 1) ? "" : $ids[$index+1];

            if(self::compare_gps($gps, $last_gps))
            {
                $last_arr[] = array
                (
                    'id' => $d->id,
                    'order' => $index + 1,
                    'name' => $d->name,
                    'type_id' => $d->type,
                    'type' => $enum_model->get_value($d->type),
                    'status' => ucfirst($status),
                    'downtime' => $downtime,
                    'connected_from_id' => $connected_from,
                    'connected_to_id' => $connected_to,
                    'address_point_id' => $d->address_point_id,
                    'address' => self::get_address_point_string($d->address_point),
                );
                continue;
            }

            if(count($last_arr))
            {
                $result[] = array
                (
                    'gps' => $last_gps,
                    'data' => $last_arr
                );
            }

            $last_arr = [
                array
                (
                    'id' => $d->id,
                    'name' => $d->name,
                    'order' => $index + 1,
                    'type_id' => $d->type,
                    'type' => $enum_model->get_value($d->type),
                    'status' => ucfirst($status),
                    'downtime' => $downtime,
                    'connected_from_id' => $connected_from,
                    'connected_to_id' => $connected_to,
                    'address_point_id' => $d->address_point_id,
                    'address' => self::get_address_point_string($d->address_point),
                )
            ];

            $last_gps = $gps;
        }

        if(count($last_arr))
        {
            $result[] = array
            (
                'gps' => $last_gps,
                'data' => $last_arr
            );
        }

        return $result;
    }
    
    /**
     * Returns device detail
     * 
     * @GET 
     * @Path(/detail/{id:\d+})
     */
    public function show($id)
    {
        $device = new Device_Model($id);
        
        if(!$device)
        {
            return ResponseBuilder::bad_request();
        }

        $active_links_model = new Device_active_link_Model();
		$active_links = $active_links_model->get_device_active_links($device->id);

        try{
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
                
                while(isset($url[$pos_temp]) && ctype_digit($url[$pos_temp]))
                {
                    $pos_temp++;
                }
                
                $count = $pos_temp - $start_pos;
                
                $port = substr($url, $start_pos, $count);
            }

            
            // Get access port
            if(isset($active_links[0]))
            {
                $url = htmlspecialchars_decode($active_links[0]->url_pattern);
                $start_pattern = '{ip_address}:';
                $start_pos = strpos($url, $start_pattern) + strlen($start_pattern);
                $pos_temp = $start_pos;
                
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
            
            // Get monitoring state
            $monitor_host_model = new Monitor_host_Model();
            $monitor_host = $monitor_host_model->get_host($device->id);
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e);
        }

        $links = array();
		
		foreach ($active_links AS $al)
		{
            $url_pattern = $al->url_pattern;

			$ip_address_model = new Ip_address_Model();
            $ips = $ip_address_model->get_ip_addresses_of_device($device->id);
            
            // replace {ip_address}
            if ($ips->current() && $ips->current()->ip_address)
            {
                $url_pattern = str_replace('{ip_address}', $ips->current()->ip_address, $url_pattern);
                
                $sm = new Subnet_Model();
                $subnet = $sm->get_subnet_of_ip_address($ips->current()->ip_address);
                
                if ($subnet && $subnet->id)
                {
                    $gw = $device->get_gateway_of_subnet($subnet->id);
                    
                    if ($gw && $gw->id)
                    {
                        $gw_ip = $ip_address_model->get_ip_addresses_of_device($gw->id);
                        
                        if ($gw_ip->current() && $gw_ip->current()->ip_address)
                        {
                            $url_pattern = str_replace('{gateway_ip}', $gw_ip->current()->ip_address, $url_pattern);
                        }
                    }
                }
            }

            // Access data
            $url_pattern = str_replace('{login}', $device->login, $url_pattern);
            $url_pattern = str_replace('{password}', $device->password, $url_pattern);

            $al->url_pattern = $url_pattern;
		}

        return array
        (
            "id" => $device->id,
            "name"  => $device->name,
            "type"  => $type,
            "state" => $monitor_host ? $monitor_host_model->get_label($monitor_host->state) : __("Unknown"),
            "ip_address" => $ip_address,
            "port"  => $port,
            "trade_name" => $device->trade_name,
            "login" => $device->login,
            "password" => $device->password,
            "comment" => $device->comment,
            "member_id" => $device->user->member_id,
            "member_name" => $device->user->member->name,
            "port"  => $port,
            "address_point" => $AP,
            "address_point_id" => $address_point->id,
            "gps"   => self::get_address_point_gps($device->address_point),
            "active_links" => $active_links
        );
    }

    
    /**
     * Returns device interfaces
     * 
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
            return ResponseBuilder::not_found('Device was not found.');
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
     * Returns connected devices to the given interface
     * 
     * @GET
     * @Path(/ifaceConnectedDevices/{iface:\d+})
     */
    public function get_iface_connected_devices($iface)
    {
        $iface = new Iface_Model($iface);
        
        if(!$iface)
        {
            return ResponseBuilder::bad_request('Interface was not found.');
        }

        $connected_ifaces = $iface->get_ifaces_connected_to_iface();
        $devices = [];

        foreach($connected_ifaces as $if)
        {
            $dev = $if->device;

            if(!$dev->id)
            {
                continue;
            }

            $ap = self::get_address_point_string($dev->address_point);

            $devices[] = array
            (
                'id' => $dev->id,
                'member' => $dev->user->member->name,
                'member_id' => $dev->user->member->id,
                'address'   => $ap,
                'address_point_id' => $dev->address_point_id,
                'name'      => $dev->name,
                'type'      => ORM::factory('enum_type')->get_value($dev->type),
                'trade_name' => $dev->trade_name,
                'comment'   => $dev->comment
            );
        }

        return $devices;
    }
    
    
    /**
     * Returns device ipAddresses
     * 
     * @GET 
     * @Path(/ipaddresses/{id:\d+})
     */
    public function get_ip_addresses($id)
    {
        $device = new Device_Model($id);
        
        if(!$device)
        {
            return ResponseBuilder::bad_request('Device was not found.');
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
            return ResponseBuilder::bad_request('Device was not found.');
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
    
    
    /**
     * Returns all device enum types
     * 
     * @GET 
     * @Path(/types)
     */
    public function get_all_types()
    {
        $types = ORM::factory('Enum_type')->get_values(Enum_type_model::DEVICE_TYPE_ID);

        $types = Tickets_Api::transform_array($types);
        
        return $types;
    }
    
    /**
     * @param Address_point_Model $AP
     */
    public static function get_address_point_gps($AP)
    {
        if(!$AP->id)
        {
            return (object)array('gpsx' => '', 'gpsy' => '');
        }

        $gps = $AP->get_gps_coordinates();
        
        if($gps)
        {
            return $gps;
        }
        
        return (object)array('gpsx' => '', 'gpsy' => '');
    }

    /**
     * Compares two GPS
     * 
     * @param object $gps1
     * @param object $gps2
     * 
     * @return bool - TRUE IF ARE SAME, ELSE FALSE
     */
    public static function compare_gps($gps1, $gps2)
    {
        return $gps1->gpsx == $gps2->gpsx && $gps1->gpsy == $gps2->gpsy; 
    }

    /**
     * Returns string form of address point
     * 
     * @param Address_point_Model $AP
     * 
     * @return string
     */
    public static function get_address_point_string($AP)
    {
        if(!$AP)
        {
            return '';
        }

        $street = $AP->street->street ? $AP->street->street : $AP->town->quarter;
        
        $res = $street . ' '
              . $AP->street_number . ', '
              . $AP->town->town . ', '
              . $AP->town->zip_code;

        $res = text::trim(text::trim(text::trim($res), ','));

        if($AP->name && $AP->name !== '')
        {
            $res = $AP->name . ' - ' . $res;
        }

        return $res;
    }
}
