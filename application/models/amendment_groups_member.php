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
 * Amendment group member model
 * 
 * @package Model 
 * 
 * @property int $id
 * @property int $member_id
 * @property int $amendment_group_id
 * @property int $status
 * @property string $open_form_date
 * @property string $answer_date
 * @property string $remote_access_hash
 * @property string $datetime
 * 
 * @property ORM_Iterator $email_queues
 * @property Amendment_group_Model $amendment
 * 
 * @author Jakub Juracka
 */
class Amendment_groups_member_Model extends ORM
{
    /** STATUS UNSENT */
    const STATUS_UNSENT = -1;

    /** STATUS SENT */
    const STATUS_SENT = 0;

    /** STATUS OPENED BY USER */
    const STATUS_OPENED = 1;

    /** STATUS REJECTED */
    const STATUS_REJECTED = 2;

    /** STATUS ACCEPTED */
    const STATUS_ACCEPTED = 3;

    /**
     * Enum statuses
     */
    private static $enum_statuses = array
    (
        self::STATUS_UNSENT => 'Unsent',
        self::STATUS_SENT => 'Sent',
        self::STATUS_OPENED => 'Form opened',
        self::STATUS_REJECTED => 'Rejected',
        self::STATUS_ACCEPTED => "Accepted"
    );

    protected $has_one = array
    (
        'amendment'
    );

    protected $has_and_belongs_to_many = array
    (
        'email_queues'
    );


    /**
     * Returns enum status
     * 
     * @param int $status_id
     * 
     * @return string|null
     */
    public function get_enum_status($status_id = NULL)
    {
        if(!$status_id && $this)
        {
            $status_id = $this->status;
        }

        if(!array_key_exists($status_id, self::$enum_statuses))
        {
            return NULL;
        }

        return __(self::$enum_statuses[$status_id]);
    }

    /**
     * Counts all amendments
     * 
     * @param string $amendment_group_id
     * @param string $filter_sql
     * 
     * @return int
     */
    public function count_all_members($amendment_group_id, $filter_sql = '')
    {
        $where = ' WHERE amendment_group_id = ? ';

        if($filter_sql)
        {
            $where .= ' AND ' . $filter_sql;
        }

        return $this->db->query("
            SELECT COUNT(*) count
            FROM amendment_groups_members
            $where
        ", array($amendment_group_id))->current()->count;
    }

    /**
     * Returns all amendments
     * 
     * @param 
     * @param int $sql_offset
     * @param int $limit
     * @param string $order_by
     * @param string $order_by_direction
     * @param string $filter_sql
     * 
     * @return Mysql_Results
     */
    public function get_all_members(
        $amendment_group_id,
        $sql_offset = 0, $limit_results = 20, 
        $order_by = 'id', $order_by_direction = 'asc', 
        $filter_sql = NULL)
    {
        $where = " WHERE amendment_group_id = ?";
		
		if ($filter_sql != '')
			$where = " AND $filter_sql";
		
		$order = "";
		
		if (!is_null($order_by) && !is_null($order_by_direction))
			$order = "ORDER BY $order_by $order_by_direction";
		
		$limit = "";
		
		if (!is_null($sql_offset) && !is_null($limit_results))
			$limit = "LIMIT  $sql_offset, $limit_results";
		
		return $this->db->query("
			SELECT c.*, COUNT(c.email_id) as email_count
			FROM
			(
				SELECT
                    a.*,
                    m.name,
                    e.email_queue_id as email_id
				FROM amendment_groups_members a
                LEFT JOIN members m ON a.member_id = m.id
                LEFT JOIN amendment_groups_members_email_queues e ON e.amendment_groups_member_id = a.id
			) c
            $where
            GROUP BY id
			$order
            $limit
		", array($amendment_group_id));
    }
}