<?php

class Access_log_Model extends ORM {
    public function count_all_access_logs($filter_sql = ''){
        
        $conds = array();
        
        // filter
        if ($filter_sql != '')
                $conds[] = $filter_sql;
        
        $where = count($conds) ? 'WHERE '.implode(' AND ', $conds) : '';
        
        return $this->db->query("SELECT id FROM access_logs $where")->count();
    }
    
    public function get_all_access_logs($params = array()){
        // default params
        $default_params = array
        (
                'order_by' => 'log_in',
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
        
        

        return $this->db->query("SELECT * FROM access_logs $where ORDER BY $order_by $order_by_direction $limit", Config::get('lang'));
    }
}