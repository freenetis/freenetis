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
  * Web filter
  *
  * @package Model
  *
  * @property integer $id
  * @property integer $group_id
  * @property Aro_group_Model $group
  * @property string $site
  * @property boolean $state
  */
class Web_filter_Model extends ORM
{
    protected $belongs_to = array("aro_group");

    const STATE_PERMITTED   = 1;
    const STATE_DENIED      = 2;

    /**
     * States
     *
     * @var array
     */
    private static $states = array
    (
        self::STATE_PERMITTED   => 'permitted',
        self::STATE_DENIED      => 'denied',
    );

    /**
     * Returns all states
     *
     * @author Michal Kliment
     * @return array States
     */
    public static function get_states()
    {
        return array_map('__', self::$states);
    }

    /**
     * Returns given name for state
     *
     * @author Michal Kliment
     * @param  integer $state Type
     * @return string       Name
     */
    public static function get_state($state)
    {
        if (array_key_exists($state, self::$states))
        {
            return __(self::$states[$state]);
        }
    }

    /**
     * Returns all sites in web filter
     *
     * @author Jakub Juracka, Michal Kliment
     * @param  array  $params Params
     * @return Mysql_Result         Sites
     */
    public function get_all_sites($params = array())
    {
        // merge params with default values
        $params = array_merge(array
        (
                'order_by' => 'id',
                'order_by_direction' => 'desc'
        ), $params);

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

        return $this->db->query("
            SELECT *
            FROM
            (
                SELECT
                    wf.*,
                    ag.name AS group_name
                FROM web_filters wf
                LEFT JOIN aro_groups ag ON wf.group_id = ag.id
            ) wf
            $where
            ORDER BY $order_by $order_by_direction
            $limit
        ", Config::get('lang'));
    }

    /**
     * Counts all web filters
     *
     * @author Jakub Juracka, Michal Kliment
     * @param  string $filter_sql SQL to filtering
     * @return integer             Count of web filters
     */
    public function count_all_sites($filter_sql = '')
    {
        return $this->get_all_sites(array('filter_sql' => $filter_sql))
            ->count();
    }
}
