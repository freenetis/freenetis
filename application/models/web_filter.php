<?php

class Web_filter_Model extends ORM {
    public function count_all_sites($filter_sql = ''){
        
        $conds = array();
        
        // filter
        if ($filter_sql != '')
                $conds[] = $filter_sql;
        
        $where = count($conds) ? 'WHERE '.implode(' AND ', $conds) : '';
        
        return $this->db->query("SELECT id FROM web_filters $where")->count();
    }
    
    
    public function get_all_sites($params = array()){
        // default params
        $default_params = array
        (
                'order_by' => 'id',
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
        
        return $this->db->query("SELECT id, site, IF(priority=100, 'Studenti i učitelé', IF(priority=50, 'Studenti', 'Učitelé')) as priority, IF(status=0, 'Zakázáno', 'Povoleno') as status FROM web_filters $where ORDER BY $order_by $order_by_direction $limit", Config::get('lang'));
    }
    
    
    
    public function webfilter_save($address, $priority, $status){
        return $this->db->insert('web_filters', array('site' => $address, 'priority' => $priority, 'status' => $status));
    }
    
    public function get_detail($id){
        return $this->db->query("SELECT * FROM web_filters WHERE id = ?", array($id));
    }
    
    public function get_sync_data($group, $type){
        if ($group == 'teachers')
            $group = 10;
        else
            $group = 50;
        
        
        if($type == 'allowed')
            $type = 1;
        else
            $type = 0;
        
        
        return $this->db->query("SELECT * FROM web_filters WHERE (priority = ? OR priority = 100) AND status = ?", array($group, $type));
    }
    
    
    public function webfilter_update($id, $address, $priority, $status){
        return $this->db->query("UPDATE web_filters SET site = ?, priority = ?, status = ? WHERE id = ?", array($address, $priority, $status, $id));
    }
    
    public function webfilter_delete($id){
        return $this->db->query("DELETE FROM web_filters WHERE id = ?", array($id));
    }
}