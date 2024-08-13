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

/**
 * The "Monitoring_Status_Api" end point class 
 * that provides monitoring data
 * for using for example in mobile app
 * at API path "/monitoring/status".
 *
 * @Consumes(application/json)
 * @Produces(application/json)
 */
class Monitoring_Status_Api
{

    /**
     * @GET
     */
    public function get_monitoring_data()
    {
            $mh = new Monitor_host_Model();
            
            // Setting
            $priority = NULL;
            $order_by = 'state_changed_date DESC';
            
            // .. Load only "state down" devices
            $filter_sql = 'state = ' . $mh::STATE_DOWN;
            
            $monitoring_data = $mh->get_all_monitored_hosts($priority, $order_by, $filter_sql);
            
            $result_data = array();
            
            foreach($monitoring_data as $row)
            {
                // Need to make non-numeric unique ID to maintain order!
                $id = 'device_' . $row->device_id; 
                
                $result_data[$id] = array
                (
                        'device_id' => $row->device_id,
                        'device_name' => $row->device_name,
                        'offline_since' => $row->state_changed_date,
                        'downtime'  => $this->seconds_to_time(strtotime($row->last_attempt_date) - strtotime($row->state_changed_date)),
                        'ip_address' => $row->ip_address,
                        'address_point_name' => $row->address_point_name,
                        'type_name' => $row->type_name,
                        'member_id' => $row->member_id,
                        'member_name' => $row->member_name
                );
            }
            
            return $result_data;
    }
    
    
    private function seconds_to_time($t)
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
            
            $res_time = rtrim(rtrim($res_time), ':');
            
            return $res_time;
    }

}
