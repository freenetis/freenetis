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
  * Logs with accesses to network
  *
  * @package Model
  *
  * @property integer $id
  * @property integer $member_id
  * @property Member_Model $member
  * @property integer $type
  * @property string $username
  * @property string $realm
  * @property string $ipv4_address
  * @property string $ipv6_address
  * @property string $mac_address
  * @property datetime $start_datetime
  * @property datetime $end_datetime
  */
class Access_log_Model extends ORM
{
    protected $belongs_to = array("member");

    const TYPE_RADIUS           = 1;
    const TYPE_WINDOWS_LOGGING  = 2;

    /**
     * Types of connection
     *
     * @var array
     */
    private static $types = array
    (
        self::TYPE_RADIUS           => 'RADIUS',
        self::TYPE_WINDOWS_LOGGING  => 'Windows logging',
    );

    /**
     * Returns all types of connections
     *
     * @author Michal Kliment
     * @return array Types
     */
    public static function get_types()
    {
        return array_map('__', self::$types);
    }

    /**
     * Returns given name for type
     *
     * @author Michal Kliment
     * @param  integer $type Type
     * @return string       Name
     */
    public static function get_type($type)
    {
        if (array_key_exists($type, self::$types))
        {
            return __(self::$types[$type]);
        }
    }

    /**
     * Returns all logs with accesses to network
     *
     * @author Jakub Juracka, Michal Kliment
     * @param  array  $params Parameters
     * @return Mysql_Result        Logs with accesses to network
     */
    public function get_all_access_logs($params = array())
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
                FROM access_logs al
                LEFT JOIN members m ON al.member_id = m.id
            ) al
            $where
            ORDER BY $order_by $order_by_direction $limit
        ", Config::get('lang'));
    }

    /**
     * Counts all logs with accesses to network
     *
     * @author Jakub Juracka, Michal Kliment
     * @param  string $filter_sql SQL string from filter to where condition
     * @return integer             Count of logs with accesses to network
     */
    public function count_all_access_logs($filter_sql = '')
    {

        return $this->get_all_access_logs(array('filter_sql' => $filter_sql))
            ->count();
    }

    /**
     * Returns all logs with accesses to network by given member
     *
     * @author Jakub Juracka, Michal Kliment
     * @param integer $member_id
     * @param  array  $params Parameters
     * @return Mysql_Result        Logs with accesses to network
     */
    public function get_all_access_logs_by_member($member_id, $params = array())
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
                FROM access_logs al
                WHERE al.member_id = ?
            ) al
            $where
            ORDER BY $order_by $order_by_direction $limit
        ", $member_id);
    }

    /**
     * Counts all logs with accesses to network
     *
     * @author Jakub Juracka, Michal Kliment
     * @param  string $filter_sql SQL string from filter to where condition
     * @return integer             Count of logs with accesses to network
     */
    public function count_all_access_logs_by_member($member_id, $filter_sql = '')
    {

        return $this->get_all_access_logs_by_member(
                $member_id,
                array('filter_sql' => $filter_sql)
            )
            ->count();
    }
}
