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
 * The "Network_Link_Api" end point class that provides data from links
 * at API path "/network/link".
 *
 * @author Ondřej Fibich <ondrej.fibich@gmail.com>
 * @Consumes(application/json)
 * @Produces(application/json)
 */
class Network_Link_Api
{
    /**
     * @GET
     */
    public function get_all()
    {
        return ORM::factory('link')->find_all()->as_arrays();
    }

    /**
     * @GET
     * @Path(/list)
     */
    public function get_list()
    {
        return ORM::factory('link')->select_list();
    }

    /**
     * @GET
     * @Path(/{type}/list)
     */
    public function get_list_of_type($medium)
    {
        $mediums = array();
        switch (strtolower($medium))
        {
            case 'roaming':
                $mediums[] = Link_Model::MEDIUM_ROAMING;
                break;
            case 'air':
                $mediums[] = Link_Model::MEDIUM_AIR;
                break;
            case 'fiber':
                $mediums[] = Link_Model::MEDIUM_SINGLE_FIBER;
                $mediums[] = Link_Model::MEDIUM_MULTI_FIBER;
                break;
            case 'cable':
                $mediums[] = Link_Model::MEDIUM_CABLE;
                break;
            default:
                return ResponseBuilder::not_found();
        }
        return ORM::factory('link')
                ->in('medium', $mediums)
                ->select_list();
    }

    /**
     * @GET
     * @Path(/{id:\d+})
     */
    public function get_item($id)
    {
        $link = ORM::factory('link', $id);
        if ($link->id)
        {
            $alink = $link->as_array();
            // hateoas links
            $alink['_links'] = array
            (
                'app_view' => array
                (
                    'href' => url::base() . '{lang}/links/show/' . $link->id,
                    'parameters' => array('lang')
                )
            );
            return $alink;
        }
        return ResponseBuilder::not_found();
    }

    /**
     * @GET
     * @Path(/subnets)
     */
    public function get_items_subnets()
    {
        $ids = filter_input(INPUT_GET, 'ids');
        if (empty($ids))
        {
            return ResponseBuilder::bad_request('empty ids argument');
        }
        $ids_pars = array_map('intval', explode(',', $ids));
        return ORM::factory('link')->get_subnets_on_link($ids_pars)->as_array();
    }

    /**
     * @GET
     * @Path(/vlans)
     */
    public function get_items_vlans()
    {
        $ids = filter_input(INPUT_GET, 'ids');
        if (empty($ids))
        {
            return ResponseBuilder::bad_request('empty ids argument');
        }
        $ids_pars = array_map('intval', explode(',', $ids));
        return ORM::factory('link')->get_vlans_on_link($ids_pars)->as_array();
    }

    /**
     * @GET
     * @Path(/count)
     */
    public function count()
    {
        return array
        (
            'count' => ORM::factory('link')->count_all()
        );
    }
    
    /**
     * @GET
     * @Path(/devices/{id:\d+})
     */
    public function get_connected_devices($id)
    {
        $link = new Link_Model($id);
        
        if(!$link->id)
        {
            return ResponseBuilder::bad_request('Link was not found.');
        }
        
        $devices = $link->get_items();
        
        return $devices->as_array();
        
    }

    /**
     * @GET
     * @Path(/dhcp_subnets)
     */
    public function get_dhcp_subnets()
    {
        $subnet_model = new Subnet_Model();
        $ip_address_model = new Ip_address_Model();
        $subnets = $subnet_model->get_all_dhcp_subnets();
        $ip_addresses = $ip_address_model->get_all_dhcp_addresses();
        $ips = array();
        $data = array();
        $dns_servers = explode("\n", Settings::get('dns_servers'));

        foreach($subnets as $subnet)
        {   
            $data[$subnet->id] = array
            (
                'id' => $subnet->id,
                'name' => $subnet->name,
                'network_address' => $subnet->network_address,
                'netmask' => $subnet->netmask,
                'broadcast' => $subnet->broadcast,
                'subnet' => $subnet->subnet_address,
                'gateway' => $subnet->gateway,
                'dns_servers' => $subnet->dns_servers ? array_merge(array($subnet->dns_servers), $dns_servers) : $dns_servers,
                'ranges' => array(),
                'hosts' => array()
            );
            $ips[$subnet->id] = array();

            for($i = $subnet->network_start; $i <= $subnet->network_end; $i++)
            {
                $ips[$subnet->id][$i] = 0;
            }
        }

        foreach($ip_addresses as $ip_address)
        {
            $ips[$ip_address->subnet_id][$ip_address->ip_address] = 1;
            $data[$ip_address->subnet_id]['hosts'][] = array
            (
                'id' => $ip_address->id,
                'ip_address' => long2ip($ip_address->ip_address),
                'mac_address' => $ip_address->mac,
                'comment' => $ip_address->comment
            );
        }
        
        foreach($subnets as $subnet)
        {
            $pool = array();
            $pools = array();
            
            foreach($ips[$subnet->id] as $ip_address => $exists)
            {
                if(!$exists)
                {
                    $pool[] = long2ip($ip_address);
                }
                else
                {
                    if(count($pool))
                    {
                        $pools[] = $pool;
                        $pool = array();
                    }
                }
            }
            if(count($pool))
            {
                $pools[] = $pool;
            }
            foreach($pools as $pool)
            {
                $data[$subnet->id]['ranges'][] = array
                (
                    'start' => $pool[0], 
                    'end' => $pool[count($pool)-1]
                );
            }
        }

        return array_values($data);
    }

    /**
     * @POST
     * @Path(/dhcp_leases)
     */
    public function add_dhcp_leases($data)
    {
        $dhcp_lease = new Dhcp_lease_Model();

        try
        {
            $dhcp_lease->transaction_start();
            
            $count = 0;
            foreach ($data['leases'] as $lease)
            {
                $dhcp_lease
                    ->where(array
                    (
                        'device_id' => $data['device_id'],
                        'ip_address' => $lease['ip_address'],
                        'mac' => $lease['mac'],
                        'hostname' => $lease['hostname'],
                        'start' => $lease['start'],
                        'end' => $lease['end']
                    ))
                    ->find();

                if ($dhcp_lease->id)
                    continue;

                $count ++;

                $dhcp_lease->clear();
                $dhcp_lease->device_id = $data['device_id'];
                $dhcp_lease->ip_address = $lease['ip_address'];
                $dhcp_lease->mac = $lease['mac'];
                $dhcp_lease->hostname = $lease['hostname'];
                $dhcp_lease->start = $lease['start'];
                $dhcp_lease->end = $lease['end'];
                $dhcp_lease->save_throwable();
            }

            $dhcp_lease->transaction_commit();
            
            return array
            (
                'count' => $count
            );
        }
        catch (Exception $e)
        {
            $dhcp_lease->transaction_rollback();
            
            return ResponseBuilder::bad_request($e->getMessage());
        }
    }
}
