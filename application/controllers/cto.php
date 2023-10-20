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

require_once APPPATH."libraries/dbase/Dbase_Table.php";
require_once APPPATH."libraries/dbase/Dbase_Column.php";
require_once APPPATH."helpers/form.php";

/**
 * Controller performs actions over CTO.
 *
 * PHP8.1-tested
 * 
 * @author Jakub Juračka
 * @package Controller
 */
class Cto_Controller extends Controller
{
	/**
	 * Constructor, only test if network is enabled
	 */
	public function __construct()
	{
		parent::__construct();

		if (!Settings::get('networks_enabled'))
		{
			Controller::error(ACCESS);
		}
	}

	/**
	 * Index redirects to cto show all
	 */
	public function index()
	{
		url::redirect('cto/show_all');
	}


	/**
	 * Function for showing information
	 * for the CTO form 
	 *
	 * @author Jakub Juračka
	 * @param date $start_date
	 * @param date $end_date
	 */
	public function show_all($start_date = NULL, $end_date = NULL)
	{
		// access rights
		if (!$this->acl_check_view('Cto_Controller', 'cto'))
		{
			Controller::Error(ACCESS);
		}
		
		if (!$start_date)
		{
			$start_date = date('Y-01-01', strtotime("-1 year"));
		}
		
		if (!$end_date)
		{
			$end_date = date('Y-12-31', strtotime("-1 year"));
		}
		
		$start_time = strtotime($start_date);
		$end_time = strtotime($end_date);

		$form = new Forge();

		$form->group('Date limit');

		$form->date('start_date')
			->value($start_time)
			->label('Start date')
			->rules('required');

		$form->date('end_date')
			->value($end_time)
			->label('End date')
			->rules('required');
		
		$form->submit('Submit');

		
		if ($form->validate())
		{
			$form_data = $form->as_array();

			url::redirect(
				'cto/show_all/' .
				date('Y-m-d', $form_data['start_date']) . '/' .
				date('Y-m-d', $form_data['end_date'])
			);
		}
		
		// Get table data
		$start_date = date('Y-m-d', $start_time);
		$end_date = date('Y-m-d', $end_time);

		$fee = new Fee_Model();

		$speed_data = $fee->get_cto_data($start_date, $end_date);

		// create speed grid
		$speed_grid = new Grid('invoices', '', array
		(
			'use_paginator'				=> false,
			'use_selector'				=> false,
			'style'						=> 'classic'
		));
		
		$speed_grid->callback_field('cto_type')
			->label('Connection type according to CTO')
			->callback('callback::cto_connection_type');

		$speed_grid->field('total')
			->label('Total');
		
		$speed_grid->field('t2')
			->label('<2 mbit/s');

		$speed_grid->field('e2')
			->label('=2 mbit/s');

		$speed_grid->field('f2t10')
			->label('>2<10 mbit/s');

		$speed_grid->field('f10t30')
			->label('>=10<30 mbit/s');

		$speed_grid->field('f30t100')
			->label('>=30<100 mbit/s');

		$speed_grid->field('f100t1000')
			->label('>=100<1000 mbit/s');

		$speed_grid->field('f1000')
			->label('>=1000 mbit/s');

		$speed_grid->datasource($speed_data);
		
		$actions = $speed_grid->grouped_action_field();
		
		$actions->add_action('cto_type')
					->icon_action('import')
					->url('cto/export_csv/' . $start_date . '/' . $end_date)
					->label('Export csv with address points');
		
		$speed_data_nonbuisness = $fee->get_cto_data($start_date, $end_date, Fee_Model::CTO_TYPE_NON_BUSINESS);

		// create speed grid
		$speed_grid_nonbusiness = new Grid('invoices', '', array
		(
				'use_paginator'				=> false,
				'use_selector'				=> false,
				'style'						=> 'classic'
		));

		$speed_grid_nonbusiness->callback_field('cto_type')
			->label('Connection type according to CTO')
			->callback('callback::cto_connection_type');

		$speed_grid_nonbusiness->field('total')
			->label('Total');
		
		$speed_grid_nonbusiness->field('t30')
			->label('<30 mbit/s');

		$speed_grid_nonbusiness->field('f30t100')
			->label('>=30<100 mbit/s');

		$speed_grid_nonbusiness->field('f100')
			->label('>=100 mbit/s');

		$speed_grid_nonbusiness->datasource($speed_data_nonbuisness);

		$breadcrumbs = breadcrumbs::add()
			->text('CTO');

		$title = __('CTO');
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $title;
		$view->content = new View('ctu/show_all');
		$view->content->headline = $title;
		$view->content->form = $form;
		$view->content->speed_class_grid = $speed_grid;
		$view->content->speed_class_grid_nonbusiness = $speed_grid_nonbusiness;
		$view->render(TRUE);
	}
	
	/**
	 * Export CSV in format required in CTO form
	 * 
	 * @param string $from date
	 * @param string $to date
	 * @param integer $cto_connection_type
	 */
	public function export_csv($from, $to, $cto_connection_type)
	{
		// access rights
		if (!$this->acl_check_view('Cto_Controller', 'cto'))
		{
			Controller::Error(ACCESS);
		}
		
		// Check if type exists
		if(!array_key_exists($cto_connection_type, Fee_Model::get_cto_connection_types()))
		{
			status::warning(PARAMETER);
		}
		
		//Header defined by CTO form example
		$header = array
		(
			"AdmIdent",
			"AdmPriloha",
			"Přístupy běžně dostupná rychlost (download) do 30Mb (počet)",
			"Přístupy běžně dostupná rychlost (download) 30-100Mb (počet)",
			"Přístupy běžně dostupná rychlost (download) nad 100Mb (počet)",
			"Přístupy nepodnikajících osob (počet)",
			"Disp. přípojky (počet)",
			"Disp. přípojky efektivní rychlost download (interval)",
			"Disp. přípojky efektivní rychlost upload (interval)",
			"Disp. přípojky max. dosažitelná rychlost download (interval)",
			"Disp. přípojky max. dosažitelná rychlost upload (interval)",
			"VHCN síť (kategorie)",
			"Standard DOCSIS 3.1 a vyšší (ANO/NE)",
			"Adresa",
		);

		$bools = array_map('strtoupper', arr::bool());
		$adm_flag = Fee_model::get_cto_adm_flag($cto_connection_type);
		$vhcn = (int) Fee_Model::get_cto_is_vhcn($cto_connection_type);
		$is_docsis = Fee_Model::get_cto_is_docsis($cto_connection_type);;
		
		$fee_model = new Fee_Model();
		
		$data = $fee_model->get_cto_address_point_data($cto_connection_type, $from, $to);
		
		$result = array($header);
		
		foreach($data as $row)
		{
			$result[] = array
			(
				$row->adm_code,
				$adm_flag,
				$row->active_download_l30,
				$row->active_download_ge30_l100,
				$row->active_download_ge100,
				$row->active_nonbusiness,
				$row->total,
				$row->total_download,
				$row->total_upload,
				$row->total_max_download,
				$row->total_max_upload,
				$vhcn,
				$bools[$is_docsis],
				$row->address
			);
		}

		$filename = $adm_flag . ".csv";
		
		//Make CSV file for download
		$file = fopen($filename, 'w');
		
		foreach($result as $row)
		{
			fputcsv($file, $row, ";");
		}
		
		fclose($file);
		
		$attachment = DOCROOT . "/" . $filename;
		
        if (file_exists($attachment)) {
            header(config::get('Protocol') . " 200 OK");
            header("Cache-Control: public"); // needed for internet explorer
            header("Content-Type: application/csv");
            header("Content-Transfer-Encoding: Binary");
            header("Content-Length:".filesize($attachment));
            header("Content-Disposition: attachment; filename=".$filename);
            readfile($attachment);
			
			// Delete file
			@unlink($attachment);
		}
		
	}
}
