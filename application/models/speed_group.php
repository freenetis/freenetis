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
 * Speed group defines member download and upload ceil speeds for QoS.
 * 
 * @author MIchal Kliment
 * @package Model
 *
 * @property integer $id
 * @property string $name
 * @property integer $d_ceil
 * @property integer $u_ceil
 * @property Member_Model $member
 */
class Speed_group_Model extends ORM
{	
	protected $belongs_to = array('speed_group');

	protected $has_many = array('subnets');

	/**
	 * Returns object as string
	 * 
	 * @author Michal Kliment
	 * @return string
	 */
	public function __toString()
	{
		return self::get_text($this);
	}

	/**
	 * Returns given object as string
	 * 
	 * @author Michal Kliment
	 * @param $speed_group
	 * @return string
	 */
	public static function get_text($speed_group)
	{
		// invalid speed group
		if (!test::object_has_attribute($speed_group, 'id') || !$speed_group->id)
			return '';
		
		return $speed_group->name. "  (" . self::get_ceil($speed_group) . ")";
	}

	/**
	 * Returns ceil for given speed group
	 * 
	 * @author Michal Kliment
	 * @param $speed_group
	 * @return string
	 */
	public static function get_ceil($speed_group)
	{
		// invalid speed group
		if (!test::object_has_attributes($speed_group, array('d_ceil', 'u_ceil')))
			return '';
		
		$ceil = network::speed($speed_group->d_ceil);
		
		if ($speed_group->d_ceil != $speed_group->u_ceil)
		{
			$ceil = network::speed($speed_group->u_ceil) . '/' . network::speed($speed_group->d_ceil);
		}

		return $ceil;
	}
	
	/**
	 * Gets all speed groups
	 * 
	 * !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
	 * This method does not have protection
	 * for SQL injections, security should be made at controller site using
	 * Filter_form class.
	 * !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
	 * 
	 * @param integer $speed_group_id Parent speed group (NULL for all)
	 * @param integer $limit_from
	 * @param integer $limit_results NULL for no limit
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $filter_sql
	 * @return Mysql_Result
	 */
	public function get_all_speed_groups(
			$speed_group_id = NULL, $limit_from = 0, $limit_results = NULL,
			$order_by = 'name', $order_by_direction = 'ASC', $filter_sql = '')
	{
		$where = array();
		
		if ($speed_group_id)
		{
			$where[] = 'sg.speed_group_id = ' . intval($speed_group_id);
		}
		
		// filter
		if ($filter_sql != '')
		{
			$where[] = $filter_sql;
		}
		
		$where = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';
		
		// order by check
		$order_by_columns = array
		(
			'id', 'name', 'speed_group_id', 'speed_group_name',
			'subnets_count', 'children_count'
		);
		
		if ($order_by == 'ceil')
		{
			$order_by = 'd_ceil';
		}
		else if ($order_by == 'speed_group_id')
		{
			$order_by = 'speed_group_name';
		}
		else if (!in_array($order_by, $order_by_columns))
		{
			$order_by = 'name';
		}
		
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}
		
		$limit = '';
		
		if ($limit_results !== NULL)
		{
			$limit = 'LIMIT ' . intval($limit_from) . ', ' . intval($limit_results);
		}
		
		return $this->db->query("
			SELECT * FROM
			(
				" . $this->get_all_speed_groups_sql() . "
			) sg
			$where
			ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
			$limit
		");
	}
	
	/**
	 * Counts all speed groups
	 * 
	 * @param string $filter_sql
	 * @return integer
	 */
	public function count_all_speed_groups($filter_sql = '')
	{
		$where = '';
		
		// filter
		if ($filter_sql != '')
		{
			$where = "WHERE $filter_sql";
		}
		
		return $this->db->query("
			SELECT COUNT(*) AS total FROM
			(
				" . $this->get_all_speed_groups_sql() . "
			) sg
			$where
		")->current()->total;
	}
	
	/**
	 * Returns SQL query of all speed groups with name of parent group
	 * and counts of subnets and children groups
	 * 
	 * @return string
	 */
	private function get_all_speed_groups_sql()
	{
		return "
				SELECT
					sg.*,
					psg.name AS speed_group_name,
					IFNULL(s.subnets_count, 0) AS subnets_count,
					IFNULL(csg.children_count, 0) AS children_count
				FROM speed_groups sg
				LEFT JOIN speed_groups psg ON sg.speed_group_id = psg.id
				LEFT JOIN
				(
					SELECT speed_group_id, COUNT(*) AS subnets_count
					FROM subnets
					WHERE speed_group_id IS NOT NULL
					GROUP BY speed_group_id
				) s ON s.speed_group_id = sg.id
				LEFT JOIN
				(
					SELECT speed_group_id, COUNT(*) AS children_count
					FROM speed_groups
					WHERE speed_group_id IS NOT NULL
					GROUP BY speed_group_id
				) csg ON csg.speed_group_id = sg.id
		";
	}

	/**
	 * Returns all subnet which belong to given speed group
	 * 
	 * !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
	 * This method does not have protection
	 * for SQL injections, security should be made at controller site using
	 * Filter_form class.
	 * !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!
	 * 
	 * @author Michal Kliment
	 * @param integer $speed_group_id
	 * @param integer $limit_from
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $filter_sql
	 * @return Mysql_Result
	 */
	public function get_all_subnets(
			$speed_group_id, $limit_from = 0, $limit_results = 50,
			$order_by = 'cidr', $order_by_direction = 'ASC', $filter_sql = '')
	{
		$where = '';
		
		// filter
		if ($filter_sql != '')
		{
			$where = "WHERE $filter_sql";
		}
		
		// order by check
		if (!in_array($order_by, array('id', 'name', 'cidr')))
		{
			$order_by = 'cidr';
		}
		
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}
		
		return $this->db->query("
			SELECT * FROM
			(
				" . $this->get_all_subnets_sql($speed_group_id) . "
			) s
			$where
			ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
			LIMIT " . intval($limit_from) . ", " . intval($limit_results) . "
		");
	}
	
	/**
	 * Counts all subnet which belong to given speed group
	 * 
	 * @param integer $speed_group_id
	 * @param string $filter_sql
	 * @return integer
	 */
	public function count_all_subnets($speed_group_id, $filter_sql = '')
	{
		$where = '';
		
		// filter
		if ($filter_sql != '')
		{
			$where = "WHERE $filter_sql";
		}
		
		return $this->db->query("
			SELECT COUNT(*) AS total FROM
			(
				" . $this->get_all_subnets_sql($speed_group_id) . "
			) s
			$where
		")->current()->total;
	}
	
	/**
	 * Returns SQL query of all subnets which belong to given speed group
	 * 
	 * @param integer $speed_group_id
	 * @return string
	 */
	private function get_all_subnets_sql($speed_group_id)
	{
		return "
				SELECT
					s.id,
					s.name,
					s.network_address,
					s.netmask,
					CONCAT(network_address,'/', 32-log2((~inet_aton(netmask) & 0xffffffff) + 1)) AS cidr_address,
					INET_ATON(network_address) AS cidr
				FROM subnets s
				WHERE s.speed_group_id = " . intval($speed_group_id) . "
		";
	}

	/**
	 * Returns tree of speed groups, optional filtered
	 * 
	 * @author Michal Kliment
	 * @param $filter integer|NULL
	 * @return array
	 */
	public function get_tree($filter = NULL)
	{
		$list = $this
			->orderby('name')
			->select_list('id', 'speed_group_id');

		$groups = array();

		foreach ($this->find_all() as $group)
		{
			$groups[$group->id] = (object) $group->as_array();
		}

		$queue = array($this->id);

		$tree = array();

		$parents = array();

		while(count($queue))
		{
			$group_id = array_shift($queue);
			$childs = array_keys($list, $group_id);

			if ($group_id)
			{
				if ($group_id == $filter)
					continue;
				
					$group = $groups[$group_id];

				// group has parent
				if ($group->speed_group_id)
				{
					if (!in_array($group->speed_group_id, $parents))
					{
						array_push($parents, $group->speed_group_id);
					}
					else
					{
						$parents = array_slice(
							$parents, 0, array_search(
								$group->speed_group_id, $parents
							) + 1
						);
					}
				}
				else
				{
					$parents = array();
				}

				$group->depth = 0;
				$group->parents = array();
				$group->children = array();

				foreach ($parents as $parent)
				{
					if(!array_key_exists($parent, $tree))
						continue;

					$group->depth++;

					$group->parents[] = $parent;
					$tree[$parent]->children[] = $group_id;
				}

				$tree[$group_id] = $group;
			}

			$queue = array_merge($childs, $queue);
		}

		return $tree;
	}

	/**
	 * Returns tree select list
	 * 
	 * @author Michal Kliment
	 * @param $filter integer|NULL
	 * @return array
	 */
	public function tree_select_list($filter = NULL)
	{
		$tree = $this->get_tree($filter);

		$list = array();

		foreach ($tree as $group_id => $group)
		{
			$list[$group_id] = str_repeat("&nbsp;", $group->depth * 5) . self::get_text($group);
		}

		return $list;
	}

	/**
	 * Returns all parents of speed group
	 * 
	 * @author Michal Kliment
	 * @return array
	 */
	public function get_parents()
	{
		$parents = array();
		$parent = $this->speed_group;

		while ($parent->id)
		{
			$parents = array($parent->id => $parent) + $parents;
			$parent = $parent->speed_group;
		}

		return $parents;
	}

	/**
	 * Returns all children of speed group
	 * 
	 * @author Michal Kliment
	 * @return array
	 */
	public function get_children()
	{
		return $this
			->where('speed_group_id', $this->id)
			->find_all();
	}

	/**
	 * Returns all speed groups with their speed classes
	 * 
	 * @author Michal Kliment
	 * @return array
	 */
	public function get_classes()
	{
		$speed_classes = ORM::factory('speed_class')
			->get_grouped_speed_classes();

		$speed_groups = $this->get_tree();

		$classes = array();
		$ids = array();

		foreach ($speed_groups as $speed_group_id => $speed_group)
		{
			if (!count($speed_group->children) && !array_key_exists($speed_group_id, $speed_classes))
				continue;

			$class_id = count($classes) + 1;

			$ids[$speed_group_id] = $class_id;

			if ($speed_group->speed_group_id && array_key_exists($speed_group->speed_group_id, $ids))
			{
				$parent = $ids[$speed_group->speed_group_id];

				$classes[$parent]->children[] = $class_id;
			}
			else
				$parent = NULL;

			$classes[$class_id] = (object) array
			(
				'parent' => $parent,
				'children' => array(),
				'name' => self::get_text($speed_group),
				'd_ceil' => (int) $speed_group->d_ceil,
				'u_ceil' => (int) $speed_group->u_ceil,
				'd_rate' => 0,
				'u_rate' => 0,
				'ip_addresses' => array()
			);

			if (!array_key_exists($speed_group_id, $speed_classes))
				continue;

			foreach ($speed_classes[$speed_group_id] as $speed_class)
			{
				$class_id = count($classes) + 1;

				$parent = $ids[$speed_group_id];

				$classes[$class_id] = (object) array
				(
					'parent' => $parent,
					'children' => array(),
					'name' => text::object_format($speed_class, "ID {member_id} - {member_name} - {speed_class_name}"),
					'd_ceil' => (int) $speed_class->d_ceil,
					'u_ceil' => (int) $speed_class->u_ceil,
					'd_rate' => (int) $speed_class->d_rate,
					'u_rate' => (int) $speed_class->u_rate,
					'ip_addresses' => explode(',', $speed_class->ip_addresses)
				);
				
				$classes[$parent]->d_rate += $speed_class->d_rate;
				$classes[$parent]->u_rate += $speed_class->u_rate;

				$classes[$parent]->children[] = $class_id;

				foreach ($speed_group->parents as $speed_group_parent)
				{
					$parent = $ids[$speed_group_parent];

					$classes[$parent]->d_rate += $speed_class->d_rate;
					$classes[$parent]->u_rate += $speed_class->u_rate;
				}
			}
		}

		$d_ratios = array();
		$u_ratios = array();

		foreach ($classes as $class_id => $class)
		{
			if (!$class->parent)
				continue;

			$d_ratios[$class_id] = $class->d_rate / $classes[$class->parent]->d_rate;
			$u_ratios[$class_id] = $class->u_rate / $classes[$class->parent]->u_rate;
		}

		foreach ($classes as $class_id => $class)
		{
			if ($class->parent)
			{
				$class->d_rate = round($d_ratios[$class_id] * $classes[$class->parent]->d_rate);
				$class->u_rate = round($u_ratios[$class_id] * $classes[$class->parent]->u_rate);
			}

			$class->d_rate = min($class->d_rate, $class->d_ceil);
			$class->u_rate = min($class->u_rate, $class->u_ceil);
		}

		return $classes;
	}
}
