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
			->label('CTO connection type')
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
			->label('CTO connection type')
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
			"Adm příloha",
			"Přístupy (aktivní přípojky)",
			"Přístupy (aktivní přípojky) 30-100Mb",
			"Přístupy (aktivní přípojky) nad 100Mb",
			"Přístupy nepodnikajících osob",
			"Přípojky do 30Mb",
			"Přípojky 30-100Mb",
			"Přípojky 100Mb - 1Gb",
			"Přípojky nad 1Gb",
			"Síť VHCN",
			"Standard"
		);

		$bools = array_map('strtoupper', arr::bool());
		
		$fee_model = new Fee_Model();
		
		$data = $fee_model->get_cto_address_point_data($cto_connection_type, $from, $to);
		
		$result = array($header);
		
		foreach($data as $row)
		{
			$result[] = array
			(
				$row->adm_code,
				$fee_model->get_cto_adm_flag($cto_connection_type),
				$row->total_connected ? $row->total_connected : 0,
				$row->f30t100 ? $row->f30t100 : 0,
				$row->f100 ? $row->f100 : 0,
				$row->total_nonbusiness ? $row->total_nonbusiness : 0,
				$row->disT30 ? $row->disT30 : 0,
				$row->disF30T100 ? $row->disF30T100 : 0,
				$row->disF100T1000 ? $row->disF100T1000 : 0,
				$row->disF1000 ? $row->disF1000 : 0,
				$bools[$row->total > 0 && Fee_Model::get_cto_is_vhcn($cto_connection_type)],
				""
			);
		}
		
		//Make CSV file for download
		$file = fopen('CTO_export.csv', 'w');
		
		foreach($result as $row)
		{
			fputcsv($file, $row, ";");
		}
		
		fclose($file);
		
		$attachment_location = DOCROOT . "/CTO_export.csv";
		
        if (file_exists($attachment_location)) {
            header(config::get('Protocol') . " 200 OK");
            header("Cache-Control: public"); // needed for internet explorer
            header("Content-Type: application/csv");
            header("Content-Transfer-Encoding: Binary");
            header("Content-Length:".filesize($attachment_location));
            header("Content-Disposition: attachment; filename=CTO_export.csv");
            readfile($attachment_location);
		}
		
		// Delete file
		unlink($attachment_location);
	}
}
