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
 * 
 * @author Jakub Juracka
 * 
 * @property int $id
 * @property int $material_id
 * @property Material_Model $material
 * @property int $job_report_id
 * @property Job_report_Model $job_report
 * @property int $added_by_id
 * @property User_Model $added_by
 * @property int $last_edit_by_id
 * @property User_Model $last_edit_by
 * @property string $name
 * @property string $comment
 * @property float $quantity
 * @property string $units
 * @property string $ean
 * @property string $serial_number
 * @property string $part_number
 * @property float $unit_price
 * @property string $create_date
 * 
 */
class Job_report_material_Model extends ORM
{
	protected $belongs_to = array
	(
		'job_report',
		'material',
		'added_by' => 'user',
		'last_edit_by' => 'user',
	);
	
	
	/**
	 * Returns name whisper data
	 * 
	 * @param string $name
	 * 
	 * @return array
	 */
	public function get_name_whisper_data($value)
	{
		if(!$value)
		{
			return [];
		}

		$value = "%$value%";

		$data = $this->db->query('
			SELECT DISTINCT t.id, t.name, t.ean, t.serial_number, t.part_number, t.default_units as units, t.default_unit_price as unit_price
			FROM
			(
				SELECT m.*, jrm.count
				FROM materials m
				LEFT JOIN 
				(
					SELECT material_id, COUNT(*) as count
					FROM job_report_materials
					GROUP BY material_id
				) as jrm ON jrm.material_id = m.id
				WHERE m.name LIKE ? AND (is_default != 1 OR is_default IS NULL)
			) as t
			ORDER BY count DESC
		', array($value));

		return $data->as_array();
	}

	/**
	 * Returns all materials by report_id
	 * 
	 * @param int $report_id
	 * 
	 * @author Jakub Juracka
	 */
	public function get_all_materials_by_job_report_id($report_id)
	{
		return $this->db->query('
			SELECT m.id as material_id, m.name as material_name, CONCAT(u1.name, " ", u1.surname) as author, 
				CONCAT(u2.name, " ", u2.surname) as editor, rm.comment,
				rm.quantity, rm.units, rm.ean, rm.part_number, rm.serial_number, rm.create_date,
				rm.unit_price as price, (rm.unit_price * rm.quantity) as total_price
			FROM job_report_materials rm
			JOIN materials m ON m.id = rm.material_id
			LEFT JOIN users u1 ON u1.id = rm.added_by_id
			LEFT JOIN users u2 ON u2.id = rm.last_edit_by_id
			WHERE rm.job_report_id = ?
		', array($report_id));
	}


	/**
	 * Returns material by ticket_id
	 * 
	 * @param int $ticket_id
	 * 
	 * @author Jakub Juracka
	 */
	public function get_by_ticket_id($ticket_id)
	{
		return $this->db->query('
		SELECT m.id as material_id, m.name as material_name, CONCAT(u1.name, " ", u1.surname) as author, 
			CONCAT(u2.name, " ", u2.surname) as editor, rm.comment,
			rm.quantity, rm.units, rm.ean, rm.part_number, rm.serial_number, rm.create_date,
			rm.unit_price as price, (rm.unit_price * rm.quantity) as total_price
		FROM job_report_materials rm
		JOIN job_reports jr ON jr.id = rm.job_report_id
		JOIN materials m ON m.id = rm.material_id
		LEFT JOIN users u1 ON u1.id = rm.added_by_id
		LEFT JOIN users u2 ON u2.id = rm.last_edit_by_id
		WHERE jr.ticket_id = ?
		', array($ticket_id));
	}

}
