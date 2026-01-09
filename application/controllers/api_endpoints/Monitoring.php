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
class Monitoring_Api
{
    /**
     * Cluster types used for data grouping
     * in form 'cluster_type' => 'table_attribute'
     */
    private static $clusters = array 
    (
        'member' => 'member_name',
        'town' => 'town',
        'addressPoint' => 'address_point_name',
        'type' => 'type',
    );


    /**
     * @GET
     * @Path(/get/down)
     */
    public function get_monitoring_data()
    {
        // Load params
        $member = filter_input(INPUT_GET, 'member');
        $ip_address = filter_input(INPUT_GET, 'ipAddress');
        $device_name = filter_input(INPUT_GET, 'name');
        $town = filter_input(INPUT_GET, 'town');
        $type_id = filter_input(INPUT_GET, 'type');
        $cluster = filter_input(INPUT_GET, 'cluster');
        $limit = filter_input(INPUT_GET, 'limit');

        $order_by = 'state_changed_date ';

        // Is cluster valid?
        if(!array_key_exists($cluster, self::$clusters))
        {
            $cluster = null;
        }
        else
        {
            $order_by = self::$clusters[$cluster] . ", $order_by";
        }

        $mh = new Monitor_host_Model();
        $enum_type_model = new Enum_type_Model();
        
        // .. Load only "state down" devices
        $filter_sql = 'state = ' . $mh::STATE_DOWN;

        //Make filter by given params
        if($ip_address && text::trim($ip_address) != '')
        {
            $ip_address = '%' . $ip_address . '%';
            $filter_sql .= " AND ip_address LIKE '$ip_address'";
        }

        if($member && text::trim($member) != '')
        {
            $member = '%' . $member . '%';
            $filter_sql .= " AND member_name LIKE '$member'";
        }

        if($device_name && text::trim($device_name) != '')
        {
            $device_name = '%' . $device_name . '%';
            $filter_sql .= " AND device_name LIKE '$device_name'";
        }

        if($town && text::trim($town) != '')
        {
            $town = '%' . $town . '%';
            $filter_sql .= " AND town_name LIKE '$town'";
        }

        if($type_id && text::trim($type_id) != '')
        {
            $filter_sql .= " AND type = $type_id";
        }

        if($limit && text::trim($limit) != '')
        {
            $limit = date('Y-m-d H:i', $limit);
            $filter_sql .= " AND state_changed_date > '$limit'";
        }

        $monitoring_data = $mh->get_all_monitored_hosts($order_by, $filter_sql);
        
        $result_data = array();
        
        foreach($monitoring_data as $row)
        {
            $row_cluster = __('All devices');

            if($cluster)
            {
                $cluster_attr = self::$clusters[$cluster];

                if(property_exists($row, $cluster_attr) && $row->$cluster_attr != '' && $row->$cluster_attr)
                {
                    if($cluster_attr === 'type')
                    {
                        $row_cluster = $enum_type_model->get_value($row->$cluster_attr);
                    }
                    else if($cluster_attr === 'address_point_name')
                    {
                        $val =  $row->$cluster_attr;
                        $end = strrpos($val, '(');

                        $row_cluster = $end ? substr($val, 0, $end) : $val;
                    }
                    else
                    {
                        $row_cluster = $row->$cluster_attr;
                    }
                }
                else
                {
                    $row_cluster = __('Other devices');
                }
            }

            $ap = new Address_point_Model($row->address_point_id);

            $result_data[] = array
            (
                'device_id' => $row->device_id,
                'device_name' => $row->device_name,
                'offline_since' => $row->state_changed_date,
                'downtime'  => $this->seconds_to_time(strtotime($row->last_attempt_date) - strtotime($row->state_changed_date)),
                'ip_address' => $row->ip_address,
                'address_point_name' => $row->address_point_name,
                'address_point' => Devices_Api::get_address_point_string($ap),
                'gps'           => Devices_Api::get_address_point_gps($ap),
                'type_name' => $row->type_name,
                'member_id' => $row->member_id,
                'member_name' => $row->member_name,
                'cluster' => $row_cluster
            );
        }
        
        return $result_data;
    }
    
    /**
     * 
     */
    public static function seconds_to_time($t)
    {
        $sec_in_min = 60;
        $sec_in_hour = $sec_in_min * 60;
        $sec_in_day = $sec_in_hour * 24;

        $days = floor($t / $sec_in_day);
        $t = $t - ($days * $sec_in_day);

        $hours = floor($t / $sec_in_hour);
        $t = $t - ($hours * $sec_in_hour);
        
        $minutes = floor($t / $sec_in_min);
        $t = $t - ($minutes * $sec_in_min);
        
        $seconds = $t;
        
        $res_time = $days ? $days . 'd ' : '';
        $res_time .= $hours ? $hours . 'h:' : '';
        $res_time .= $minutes ? $minutes . 'm:' : '';
        $res_time .= $seconds ? $seconds . 's' : '';
        
        $res_time = text::rtrim(text::rtrim($res_time), ':');
        
        return $res_time;
    }

}
