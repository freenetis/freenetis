<?php

class dhcp_lease_Model extends ORM {
    public function count_all_dhcp_leases($filter_sql = ''){
 
        $conds = array();
        
        // filter
        if ($filter_sql != '')
                $conds[] = $filter_sql;
        
        $where = count($conds) ? 'WHERE '.implode(' AND ', $conds) : '';
                
        return $this->db->query("SELECT hostname FROM dhcp_leases $where")->count();
    }
    
    public function get_all_dhcp_leases($params = array()){
        // default params
        $default_params = array
        (
                'order_by' => 'expire_time_ipv4',
                'order_by_direction' => 'desc'
        );
        
        $order_by; $order_by_direction;
        $params = array_merge($default_params, $params);
        $conds = array();
        
        // filter
        if (isset($params['filter_sql']) && $params['filter_sql'] != '')
                $conds[] = $params['filter_sql'];
        
        $where = count($conds) ? 'WHERE '.implode(' AND ', $conds) : '';
        
        $order_by = $this->db->escape_column($params['order_by']);
        
        // order by direction check
        if (strtolower($params['order_by_direction']) != 'desc')
                $order_by_direction = 'asc';
        else
                $order_by_direction = 'desc';
        
        //Limit check
        if (isset($params['limit']) && isset($params['offset']))
                $limit = "LIMIT " . intval($params['offset']) . ", " . intval($params['limit']);
        else
                $limit = "";
        
        

        return $this->db->query("SELECT * FROM dhcp_leases $where ORDER BY $order_by $order_by_direction $limit", Config::get('lang'));
    }
}