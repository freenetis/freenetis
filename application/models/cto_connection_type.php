<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is released under GPLv3 licence.
 * 
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 * 
 * More info about project can be found:
 * http://www.freenetis.org/
 * 
 */

/**
 * Address point specified point on map with address and GPS.
 * 
 * @package Model
 * 
 * @property integer $id
 * @property Country_Model $country
 * @property integer $country_id
 * @property Town_Model $town
 * @property integer $town_id
 * @property Street_Model $street
 * @property integer $street_id
 * @property integer $street_number
 * @property mixed $gps
 * @property string $adm_code
 * @property int $cto_connection_type
 * @property int $dwelling_count
 * @property ORM_Iterator $members
 * @property ORM_Iterator $devices
 */
class Cto_connection_type_Model extends ORM
{
	protected $has_many = array
	(
		'fees',
	);
	
	public function __toString()
	{
		return $this->name;
	}
	
	public function get_all_cto_connection_types($limit_from = NULL, $limit_results = NULL, $order_by = NULL, $order_by_direction = NULL, $filter_sql = '')
	{
		$order = '';
		$limit = '';
		$where = '';

		if (!is_null($order_by) && !is_null($order_by_direction))
		{
			$order = "ORDER BY " . $this->db->escape_column($order_by) . " " . $order_by_direction;
		}

		if (!is_null($limit_from) && !is_null($limit_results))
		{
			$limit = "LIMIT " . intval($limit_from) . ", " . intval($limit_results);
		}

		if ($filter_sql != '')
		{
			$where = "WHERE " . $filter_sql;
		}
		
		return $this->db->query("
			SELECT
				cct.id,
				cct.enabled,
				cct.name,
				cct.short_name,
				cct.adm_flag,
				cct.vhcn,
				cct.docsis
			FROM cto_connection_types cct
			$where
			$order
			$limit
		");
	}
	
	public function count_all_cto_connection_types($filter_sql = '')
	{
		return $this->get_all_cto_connection_types(NULL, NULL, NULL, NULL, $filter_sql)
			->count();
	}
	
	/**
	 * Returns CTO data
	 * 
	 * @param string $from datetime
	 * @param string $to datetime
	 * @return array
	 */
	public function get_cto_data($from, $to, $cto_connection_type_id = NULL)
	{
		$where = $cto_connection_type_id ? "cct.id = " . intval($cto_connection_type_id) : "1";
		$group_by = $cto_connection_type_id ? "ap.id" : "cct.id";
		$inner_group_by = $cto_connection_type_id ? "ap.id" : "fg.cto_connection_type_id";
		
		// Speeds
		$M2 = network::transfer_unit(2, 'M', 1);
		$M10 = network::transfer_unit(10, 'M', 1);
		$M30 = network::transfer_unit(30, 'M', 1);
		$M100 = network::transfer_unit(100, 'M', 1);
		$M300 = network::transfer_unit(300, 'M', 1);
		$M1000 = network::transfer_unit(1, 'G', 1);
		
		return $this->db->query("
			SELECT
				cct.id,
				cct.name,
				cct.adm_flag,
				cct.vhcn,
				adm_code,
				total,
				nonbussiness,
				t2,
				f2t10,
				f10t30,
				f30t100,
				f100t1000,
				f1000,
				nt30,
				nf30t100,
				nf100t1000,
				nf1000,
				covered,
				address,
				download_max,
				upload_max
			FROM cto_connection_types cct
			LEFT JOIN
			(
				SELECT
					ap.id,
					ap.adm_code,
					fg.cto_connection_type_id,
					IFNULL(SUM(total), 0) AS total,
					IFNULL(SUM(nonbussiness), 0) AS nonbussiness,
					SUM(t2) AS t2,
					SUM(f2t10) AS f2t10,
					SUM(f10t30) AS f10t30,
					SUM(f30t100) AS f30t100,
					SUM(f100t1000) AS f100t1000,
					SUM(f1000) AS f1000,
					SUM(nt30) AS nt30,
					SUM(nf30t100) AS nf30t100,
					SUM(nf100t1000) AS nf100t1000,
					SUM(nf1000) AS nf1000,
					CONCAT(
						IFNULL(s.street, t.quarter),
						' ',
						ap.street_number,
						', ',
						t.town,
						IF(
							t.town <> t.quarter,
							CONCAT(' - ', t.quarter), ''
						),
						' ',
						t.zip_code
					) AS address,
					1 AS covered,
					download_max,
					upload_max
				FROM address_points ap
				JOIN fee_groups fg ON ap.fee_group_id = fg.id
				JOIN
				(
					SELECT
						fgf.fee_group_id,
						IF(
							MAX(sc.d_ceil) >= ?,
							IF(
								MAX(sc.d_ceil) >= ?,
								IF(
									MAX(sc.d_ceil) >= ?,
									IF(
										MAX(sc.d_ceil) >= ?,
										IF(
											MAX(sc.d_ceil) >= ?,
											IF(
												MAX(sc.d_ceil) >= ?,
												'1000',
												'300_1000'
											),
											'100_300'
										),
										'30_100'
									),
									'10_30'
								),
								'2_10'
							),
							''
						) AS download_max,
						IF(
							MAX(sc.u_ceil) >= ?,
							IF(
								MAX(sc.u_ceil) >= ?,
								IF(
									MAX(sc.u_ceil) >= ?,
									IF(
										MAX(sc.u_ceil) >= ?,
										IF(
											MAX(sc.u_ceil) >= ?,
											IF(
												MAX(sc.u_ceil) >= ?,
												'1000',
												'300_1000'
											),
											'100_300'
										),
										'30_100'
									),
									'10_30'
								),
								'2_10'
							),
							''
						) AS upload_max
					FROM fee_groups_fees fgf
					JOIN fees f ON fgf.fee_id = f.id
					JOIN speed_classes sc ON f.speed_class_id = sc.id
					GROUP BY fgf.fee_group_id
				) s ON s.fee_group_id = fg.id
				JOIN towns t ON ap.town_id = t.id
				LEFT JOIN streets s ON ap.street_id = s.id
				LEFT JOIN
				(
					SELECT
						mf.address_point_id,
						mf.cto_connection_type_id,
						COUNT(mf.member_id) AS total,
						SUM(nonbussiness) AS nonbussiness,
						SUM(speed < ?) AS t2,
						SUM(speed >= ? AND speed < ?) AS f2t10,
						SUM(speed >= ? AND speed < ?) AS f10t30,
						SUM(speed >= ? AND speed < ?) AS f30t100,
						SUM(speed >= ? AND speed < ?) AS f100t1000,
						SUM(speed >= ?) AS f1000,
						SUM(nonbussiness AND speed < ?) AS nt30,
						SUM(nonbussiness AND speed >= ? AND speed < ?) AS nf30t100,
						SUM(nonbussiness AND speed >= ? AND speed < ?) AS nf100t1000,
						SUM(nonbussiness AND speed >= ?) AS nf1000
					FROM
					(
						SELECT
							IFNULL(c.address_point_id, m.address_point_id) AS address_point_id,
							mf.member_id,
							(IFNULL(m.organization_identifier, '') = '') AS nonbussiness,
							SUBSTRING_INDEX(
								GROUP_CONCAT(
									f.cto_connection_type_id
									ORDER BY mf.activation_date DESC
								), ',', 1
							) AS cto_connection_type_id,
							SUBSTRING_INDEX(
								GROUP_CONCAT(
									sc.d_ceil
									ORDER BY mf.activation_date DESC
								), ',', 1
							) AS speed
						FROM members_fees mf 
						JOIN fees f ON mf.fee_id = f.id
						JOIN speed_classes sc ON f.speed_class_id = sc.id
						JOIN members m ON mf.member_id = m.id
						LEFT JOIN contracts c ON mf.contract_id = c.id
						WHERE mf.deactivation_date >= ? AND mf.activation_date <= ?
						GROUP BY IFNULL(c.address_point_id, m.address_point_id), m.id
					) mf
					GROUP BY mf.address_point_id, mf.cto_connection_type_id
				) mf ON mf.address_point_id = ap.id AND mf.cto_connection_type_id = fg.cto_connection_type_id
				WHERE ap.adm_code IS NOT NULL
				GROUP BY $inner_group_by
			) ap ON ap.cto_connection_type_id = cct.id
			WHERE $where
			GROUP BY $group_by
		",
		array
		(
			$M2,
			$M10,
			$M30,
			$M100,
			$M300,
			$M1000,
			$M2,
			$M10,
			$M30,
			$M100,
			$M300,
			$M1000,
			$M2,
			$M2, $M10,
			$M10, $M30,
			$M30, $M100,
			$M100, $M1000,
			$M1000,
			$M30,
			$M30, $M100,
			$M100, $M1000,
			$M1000,
			$from,
			$to
		));
	}
}
