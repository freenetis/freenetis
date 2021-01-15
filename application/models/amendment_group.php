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
 * Amendment group model
 * 
 * @package Model 
 * 
 * @property int $id
 * @property string $name
 * @property string $comment
 * @property string $start_date Date from which will be offer available
 * @property string $end_date Date until the offer is available
 * @property string $email_subject
 * @property string $email_text
 * @property string $web_text
 * @property int $invoicing_type
 * @property int $duration
 * @property int $user_id
 * @property string $datetime - When was record created
 * 
 * @property ORM_Iterator $fees
 * @property ORM_Iterator $amendment_groups_members
 * @property ORM_Iterator $user
 * 
 * @author Jakub Juracka
 */
class Amendment_group_Model extends ORM
{
    protected $has_one = array
    (
        'user'
    );

    protected $has_many = array
    (
        'amendment_groups_members'
    );

    protected $has_and_belongs_to_many = array
	(
        'fees'
	);

    /**
     * Counts all amendments
     * 
     * @param string $filter_sql
     * 
     * @return int
     */
    public function count_all_amendments($filter_sql)
    {
        $where = '';

        if($filter_sql)
        {
            $where = 'WHERE ' . $filter_sql;
        }

        return $this->db->query("
            SELECT COUNT(*) count
            FROM amendment_groups
            $where
        ")->current()->count;
    }

    /**
     * Returns amendment_group total price
     * 
     * @param int $amendment_group_id
     * 
     * @return float|null
     */
    public function get_amendment_total_price($amendment_group_id = NULL)
    {
        if(!$amendment_group_id && $this)
        {
            $amendment_group_id = $this->id;
        }

        if(!$amendment_group_id)
        {
            return NULL;
        }

        $am = new Amendment_group_Model($amendment_group_id);

        $total = 0;

        foreach($am->fees as $f)
        {
            $total += $f->default_amount;
        }

        return $total;
    }

    /**
     * Returns all amendments
     * 
     * @param int $sql_offset
     * @param int $limit
     * @param string $order_by
     * @param string $order_by_direction
     * @param string $filter_sql
     * 
     * @return Mysql_Results
     */
    public function get_all_amendments(
        $sql_offset = 0, $limit_results = 20, 
        $order_by = 'id', $order_by_direction = 'asc', 
        $filter_sql = NULL)
    {
        $where = "";
		
		if ($filter_sql != '')
			$where = "WHERE $filter_sql";
		
		$order = "";
		
		if (!is_null($order_by) && !is_null($order_by_direction))
			$order = "ORDER BY $order_by $order_by_direction";
		
		$limit = "";
		
		if (!is_null($sql_offset) && !is_null($limit_results))
			$limit = "LIMIT  $sql_offset, $limit_results";
		
		return $this->db->query("
			SELECT *
			FROM
			(
				SELECT
                    a.*,
                    CONCAT(u.name, ' ', u.surname) as username
				FROM amendment_groups a
				LEFT JOIN users u ON a.user_id = u.id
			) c
			$where
			$order
			$limit
		");
    }
}