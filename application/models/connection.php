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
  * Logs with connections
  *
  * @package Model
  *
  * @property integer $id
  * @property integer $member_id
  * @property Member_Model $member
  * @property string $source_ip_address
  * @property string $destination_ip_address
  * @property integer $transmitted
  * @property integer $received
  * @property integer $protocol
  * @property integer $source_port
  * @property integer $destination_port
  * @property datetime $start_datetime
  * @property datetime $end_datetime
  */
class Connection_Model extends ORM
{
    protected $belongs_to = array("member");

    /**
     * Returns all logs with connections to network
     *
     * @author Michal Kliment
     * @param  array  $params Parameters
     * @return Mysql_Result        Logs with accesses to network
     */
    public function get_all_connections($params = array())
    {
        // merge params with default values
        $params = array_merge(array
        (
                'order_by' => 'start_datetime',
                'order_by_direction' => 'desc'
        ), $params);

        $conds = array();

        // filter
        if (isset($params['filter_sql']) && $params['filter_sql'] != '')
                $conds[] = $params['filter_sql'];

        $where = count($conds) ? 'WHERE ' . implode(' AND ', $conds) : '';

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

        return $this->db->query("
            SELECT *
            FROM
            (
                SELECT
                    al.*,
                    m.name AS member_name
                FROM connections al
                LEFT JOIN members m ON al.member_id = m.id
            ) al
            $where
            ORDER BY $order_by $order_by_direction $limit
        ", Config::get('lang'));
    }

    /**
     * Counts all logs with connections to network
     *
     * @author Michal Kliment
     * @param  string $filter_sql SQL string from filter to where condition
     * @return integer             Count of logs with accesses to network
     */
    public function count_all_connections($filter_sql = '')
    {

        return $this->get_all_connections(array('filter_sql' => $filter_sql))
            ->count();
    }

    /**
     * Returns all logs with connections to network
     *
     * @author Michal Kliment
     * @param  array  $params Parameters
     * @return Mysql_Result        Logs with accesses to network
     */
    public function get_all_connections_by_member($member_id, $params = array())
    {
        // merge params with default values
        $params = array_merge(array
        (
                'order_by' => 'start_datetime',
                'order_by_direction' => 'desc'
        ), $params);

        $conds = array();

        // filter
        if (isset($params['filter_sql']) && $params['filter_sql'] != '')
                $conds[] = $params['filter_sql'];

        $where = count($conds) ? 'WHERE ' . implode(' AND ', $conds) : '';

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

        return $this->db->query("
            SELECT *
            FROM
            (
                SELECT
                    al.*
                FROM connections al
                WHERE al.member_id = ?
            ) al
            $where
            ORDER BY $order_by $order_by_direction $limit
        ", $member_id);
    }

    /**
     * Counts all logs with connections to network
     *
     * @author Michal Kliment
     * @param  string $filter_sql SQL string from filter to where condition
     * @return integer             Count of logs with accesses to network
     */
    public function count_all_connections_by_member($member_id, $filter_sql = '')
    {

        return $this->get_all_connections_by_member(
                $member_id,
                array('filter_sql' => $filter_sql
            ))
            ->count();
    }

    /**
     * Add new partition
     *
     * @author Michal Kliment
     * @param string $date
     */
    public function add_partition($date = NULL)
    {
        try
        {
            $date = new Datetime($date);

            $name = 'p' . $date->format('Ymd');

            $tomorrow = $date->modify("+1 day")
                ->format('Y-m-d');

            $this->db->query("
                ALTER TABLE connections
                ADD PARTITION (PARTITION $name VALUES LESS THAN (?));
            ", $tomorrow);

            return TRUE;
        }
        catch (Exception $e)
        {
            return FALSE;
        }
    }
}
