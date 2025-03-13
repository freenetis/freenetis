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
 * @author Jakub Juračka, Michal Kliment
 * @package Controller
 */
class Cto_connection_types_Controller extends Controller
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
	 * Shows all connection types according to CTO.
	 * 
	 * @author Michal Kliment
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 */
	public function show_all(
		$limit_results = 200, $order_by = 'id',
		$order_by_direction = 'ASC', $page_word = 'page', $page = 1)
	{
		// check if logged user have access right to view all cto_connection_types
		if (!$this->acl_check_view('Cto_connection_types_Controller', 'cto_connection_types'))
			Controller::error(ACCESS);

		// to-do - pagination
		// get new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		$allowed_order_type = array('id', 'enabled', 'name');
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';
		
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';
		
		$filter_form = new Filter_form();

		$filter_form->add('enabled')
			->type('select')
			->values(array
			(
				1 => __('Active'),
				0 => __('Inactive')
			))
			->label('State');
		
		$filter_form->add('name')
			->callback('json/cto_connectin_type_name');

		$cto_connection_type_model = new Cto_connection_type_Model();
		
		$total_cto_connection_types = $cto_connection_type_model->count_all_cto_connection_types($filter_form->as_sql());
		
		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_cto_connection_types)
			$sql_offset = 0;
		
		$cto_connection_types = $cto_connection_type_model->get_all_cto_connection_types(
			$sql_offset, $limit_results, $order_by, $order_by_direction,
			$filter_form->as_sql()
		);
		
		// path to form
		$path = Config::get('lang') . '/cto_connection_types/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
				. $page;

		// create grid
		$grid = new Grid('cto_connection_types', '', array
		(
				'use_paginator'				=> true,
				'use_selector'				=> true,
				'current'					=> $limit_results,
				'selector_increace'			=> 200,
				'selector_min'				=> 200,
				'selector_max_multiplier'	=> 10,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> $total_cto_connection_types,
				'items_per_page'			=> $limit_results,
				'style'						=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
				'filter'					=> $filter_form
		));

		// add button for new translation
		// check if logged user have access right to add new translation
		if ($this->acl_check_new('Cto_connection_types_Controller', 'cto_connection_types'))
		{
			$grid->add_new_button('cto_connection_types/add', __('Add new connection type'));
		}
		
		if ($this->acl_check_view('Cto_connection_types_Controller', 'cto_connection_types'))
		{
			$grid->add_new_button('cto_connection_types/show_report', __('Show report'));
		}

		// set grid fields
		$grid->order_field('id')
			->label('ID');

		$grid->order_callback_field('enabled')
			->callback('enabled_field', 'cto_connection_types/toggle/')
			->class('center')
			->label('State');
		
		$grid->order_field('name');
		
		$grid->order_field('short_name');
		
		$grid->order_field('adm_flag')
			->label('Adm flag');
		
		$grid->order_callback_field('vhcn')
			->callback('boolean')
			->label('VHCN');
		
		$grid->order_callback_field('docsis')
			->callback('boolean')
			->label('DOCSIS');
		
		$actions = $grid->grouped_action_field();
		
		// check if logged user have access right to show this enum types
		if ($this->acl_check_view('Cto_connection_types_Controller', 'cto_connection_types'))
		{
			$actions->add_action()
				->icon_action('show')
				->url('cto_connection_types/show');
		}

		// check if logged user have access right to edit this enum types
		if ($this->acl_check_edit('Cto_connection_types_Controller', 'cto_connection_types'))
		{
			$actions->add_action()
				->icon_action('edit')
				->url('cto_connection_types/edit');
		}

		// check if logged user have access right to delete this enum_types
		if ($this->acl_check_delete('Cto_connection_types_Controller', 'cto_connection_types'))
		{
			$actions->add_action()
				->icon_action('delete')
				->url('cto_connection_types/delete')
				->class('delete_link');
		}

		$grid->datasource($cto_connection_types);
		
		$title = __('Connection types according to CTO');

		// create view for this template
		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $title;
		$view->content = new View('show_all');
		$view->content->table = $grid;
		$view->content->headline = $title;
		$view->render(TRUE);
	}
	
	/**
	* Shows detail of CTO connection type.
	* 
	* @author Michal Kliment
	* @param integer $cto_connection_type_id ID of connection type to show detail of
	*/
	public function show($cto_connection_type_id = NULL)
	{
		if (!$cto_connection_type_id)
			Controller::warning(PARAMETER);
		
		// access control
		if (!$this->acl_check_view('Cto_connection_types_Controller', 'cto_connection_types'))
			Controller::error(ACCESS);

		$cto_connection_type = new Cto_connection_type_Model($cto_connection_type_id);
		
		// bread crumbs
		$breadcrumbs = breadcrumbs::add()
			->link('cto_connection_types/show_all', 'Connection types according to CTO',
				$this->acl_check_view('Cto_connection_types_Controller', 'cto_connection_types'))
			->text($cto_connection_type);
		
		$headline = __('Show detail of connection type according to CTO');
		
		$links = array();
		
		if ($this->acl_check_edit('Cto_connection_types_Controller', 'cto_connection_types'))
		{
			$links[] = html::anchor('cto_connection_types/edit/'.$cto_connection_type->id, __('Edit'));
		}
		
		if ($this->acl_check_delete('Cto_connection_types_Controller', 'cto_connection_types'))
		{
			$links[] = html::anchor('cto_connection_types/delete/'.$cto_connection_type->id, __('Delete'),
			array
			(
				'class' => 'delete_link'
			));
		}

		// view for adding translation
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('cto_connection_types/show');
		$view->content->headline = $headline;
		$view->content->cto_connection_type = $cto_connection_type;
		$view->content->links = $links;
		$view->render(TRUE);
	}
	
	/**
	* Adds new connection type according to CTO
	* 
	* @author Michal Kliment
	*/
	public function add()
	{
		// access control
		if (!$this->acl_check_edit('Cto_connection_types_Controller', 'cto_connection_types'))
			Controller::error(ACCESS);

		$form = new Forge();
		
		$form->group('Basic information');

		$form->checkbox('enabled')
			->label('Enabled');
		
		$form->input('name')
			->label('Name')
			->rules('required');
			
		$form->input('short_name')
			->label('Short name')
			->rules('required');
			
		$form->input('adm_flag')
			->label('ADM flag')
			->rules('required');
			
		$form->checkbox('vhcn')
			->label('VHCN');
			
		$form->checkbox('docsis')
			->label('DOCSIS');
		
		$form->submit('Add');

		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$cto_connection_type = new Cto_connection_type_Model();
			
			try
			{
				$cto_connection_type->transaction_start();
				
				$cto_connection_type->enabled = $form_data["enabled"];
				$cto_connection_type->name = $form_data["name"];
				$cto_connection_type->short_name = $form_data["short_name"];
				$cto_connection_type->adm_flag = $form_data["adm_flag"];
				$cto_connection_type->vhcn = $form_data["vhcn"];
				$cto_connection_type->docsis = $form_data["docsis"];
				
				$cto_connection_type->save_throwable();
				
				$cto_connection_type->transaction_commit();
				
				status::success('Connection type has been successfully added.');
				
				$this->redirect('cto_connection_types/show/', $cto_connection_type->id);
			}
			catch (Exception $e)
			{
				$cto_connection_type->transaction_rollback();
				status::error('Error - cannot add connection type.');
				Log::add_exception($e);
				
				$this->redirect('cto_connection_types/show_all');
			}
			
		}
		else
		{
			$headline = __('Add new connection type according to CTO');

			// bread crumbs
			$breadcrumbs = breadcrumbs::add()
				->link('cto_connection_types/show_all', 'Connection types according to CTO',
					$this->acl_check_view('Cto_connection_types_Controller', 'cto_connection_types'))
				->text('Add');

			// view for adding translation
			$view = new View('main');
			$view->title = $headline;
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = $headline;
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}
	
	/**
	* Edits connection type according to CTO
	* 
	* @author Michal Kliment
	* @param integer $cto_connection_type_id ID of connection type to edit
	*/
	public function edit($cto_connection_type_id = NULL)
	{
		if (!$cto_connection_type_id)
			Controller::warning(PARAMETER);
		
		// access control
		if (!$this->acl_check_edit('Cto_connection_types_Controller', 'cto_connection_types'))
			Controller::error(ACCESS);

		$cto_connection_type = new Cto_connection_type_Model($cto_connection_type_id);

		$form = new Forge();
		
		$form->group('Basic information');

		$form->checkbox('enabled')
			->label('Enabled')
			->checked($cto_connection_type->enabled);
		
		$form->input('name')
			->label('Name')
			->rules('required')
			->value($cto_connection_type->name);
			
		$form->input('short_name')
			->label('Short name')
			->rules('required')
			->value($cto_connection_type->short_name);
			
		$form->input('adm_flag')
			->label('ADM flag')
			->rules('required')
			->value($cto_connection_type->adm_flag);
			
		$form->checkbox('vhcn')
			->label('VHCN')
			->checked($cto_connection_type->vhcn);
			
		$form->checkbox('docsis')
			->label('DOCSIS')
			->checked($cto_connection_type->docsis);
		
		$form->submit('Edit');

		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$cto_connection_type->transaction_start();
				
				$cto_connection_type->enabled = $form_data["enabled"];
				$cto_connection_type->name = $form_data["name"];
				$cto_connection_type->short_name = $form_data["short_name"];
				$cto_connection_type->adm_flag = $form_data["adm_flag"];
				$cto_connection_type->vhcn = $form_data["vhcn"];
				$cto_connection_type->docsis = $form_data["docsis"];
				
				$cto_connection_type->save_throwable();
				
				$cto_connection_type->transaction_commit();
				
				status::success('Connection type has been successfully updated.');
			}
			catch (Exception $e)
			{
				$cto_connection_type->transaction_rollback();
				status::error('Error - cannot edit connection type.');
				Log::add_exception($e);
			}
			
			$this->redirect('cto_connection_types/show/', $cto_connection_type->id);
		}
		else
		{
			$headline = __('Edit connection type according to CTO');

			// bread crumbs
			$breadcrumbs = breadcrumbs::add()
				->link('cto_connection_types/show_all', 'Connection types according to CTO',
						$this->acl_check_view('Cto_connection_types_Controller', 'cto_connection_types'))
				->link('cto_connection_types/show/'.$cto_connection_type->id, $cto_connection_type,
						$this->acl_check_view('Cto_connection_types_Controller', 'cto_connection_types'))
				->text('Edit');

			// view for adding translation
			$view = new View('main');
			$view->title = $headline;
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = $headline;
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}
	
	/**
	* Deletes connection type according to CTO
	* 
	* @author Michal Kliment
	* @param integer $cto_connection_type_id ID of connection type to delete
	*/
	public function delete($cto_connection_type_id = NULL)
	{
		// wrong parameter
		if (!$cto_connection_type_id || !is_numeric($cto_connection_type_id))
			Controller::warning(PARAMETER);

		// access control
		if (!$this->acl_check_delete('Cto_connection_types_Controller', 'cto_connection_types'))
			Controller::error(ACCESS);

		$cto_connection_type = new Cto_connection_type_Model($cto_connection_type_id);

		// cto connection type doesn't exist
		if (!$cto_connection_type->id)
			Controller::error(RECORD);

		// cto_connection_type is used on some tariffs
		if ($cto_connection_type->fees->count())
		{
			status::warning('Connection type is used in some fees');
			url::redirect(url_lang::base() . 'cto_connection_types/show_all');
		}

		// success
		if ($cto_connection_type->delete())
		{
			status::success('Fee has been successfully deleted');
		}

		url::redirect(url_lang::base() . 'cto_connection_types/show_all');
	}
		
	/**
	* Toggles enabled state of a CTO connection type
	* 
	* @author Michal Kliment
	* @param integer $cto_connection_type_id ID of CTO connection type to toggle
	*/
	public function toggle($cto_connection_type_id = NULL)
	{
		// wrong parameter
		if (!$cto_connection_type_id || !is_numeric($cto_connection_type_id))
			Controller::warning(PARAMETER);

		// access control
		if (!$this->acl_check_delete('Cto_connection_types_Controller', 'cto_connection_types'))
			Controller::error(ACCESS);

		$cto_connection_type = new Cto_connection_type_Model($cto_connection_type_id);

		// connection_type doesn't exist
		if (!$cto_connection_type->id)
			Controller::error(RECORD);

		try
		{
			$cto_connection_type->transaction_start();

			$cto_connection_type->enabled = !$cto_connection_type->enabled;
			$cto_connection_type->save_throwable();

			$cto_connection_type->transaction_commit();
			status::success('Connection type has been successfully updated');
		}
		catch(Exception $e)
		{
			$cto_connection_type->transaction_rollback();
			status::error('Error - Cannot update connection type');
		}

		$this->redirect(path::instance()->previous());
	}

	/**
	 * Function for showing information
	 * for the CTO form 
	 *
	 * @author Jakub Juračka, Michal Kliment
	 * @param date $start_date
	 * @param date $end_date
	 */
	public function show_report($start_date = NULL, $end_date = NULL)
	{
		// access rights
		if (!$this->acl_check_view('Cto_connection_types_Controller', 'cto_connection_types'))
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
				'cto_connection_types/show_report/' .
				date('Y-m-d', $form_data['start_date']) . '/' .
				date('Y-m-d', $form_data['end_date'])
			);
		}
		
		// Get table data
		$start_date = date('Y-m-d', $start_time);
		$end_date = date('Y-m-d', $end_time);

		$cto_connection_type_model = new Cto_connection_type_Model();
		
		$speed_data = $cto_connection_type_model->get_cto_data(
			$start_date,
			$end_date
		);

		// create speed grid
		$speed_grid = new Grid('invoices', '', array
		(
			'use_paginator'				=> false,
			'use_selector'				=> false,
			'style'						=> 'classic'
		));
		
		$speed_grid->field('name')
			->label('Connection type according to CTO');

		$speed_grid->field('total')
			->label('Total');
		
		$speed_grid->field('t2')
			->label('<2 mbit/s');

		$speed_grid->field('f2t10')
			->label('>=2<10 mbit/s');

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
		
		$actions->add_action()
			->icon_action('import')
			->url('cto_connection_types/export_csv/' . $start_date . '/' . $end_date)
			->label('Export csv with address points');

		// create speed grid
		$speed_grid_nonbusiness = new Grid('invoices', '', array
		(
				'use_paginator'				=> false,
				'use_selector'				=> false,
				'style'						=> 'classic'
		));

		$speed_grid_nonbusiness->field('name')
			->label('Connection type according to CTO');

		$speed_grid_nonbusiness->field('nonbussiness')
			->label('Total');
		
		$speed_grid_nonbusiness->field('nt30')
			->label('<30 mbit/s');

		$speed_grid_nonbusiness->field('nf30t100')
			->label('>=30<100 mbit/s');

		$speed_grid_nonbusiness->field('nf100t1000')
			->label('>=100<1000 mbit/s');
			
		$speed_grid_nonbusiness->field('nf1000')
			->label('>=1000 mbit/s');

		$speed_grid_nonbusiness->datasource($speed_data);
		
		$headline = __('Short report for CTO');

		// bread crumbs
		$breadcrumbs = breadcrumbs::add()
			->link('cto_connection_types/show_all', 'Connection types according to CTO',
				$this->acl_check_view('Cto_connection_types_Controller', 'cto_connection_types'))
			->text('Report');

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $headline;
		$view->content = new View('ctu/show_all');
		$view->content->headline = $headline;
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
	 * @param integer $cto_connection_type_id
	 */
	public function export_csv($from, $to, $cto_connection_type_id)
	{
		// access rights
		if (!$this->acl_check_view('Cto_connection_types_Controller', 'cto_connection_types'))
		{
			Controller::Error(ACCESS);
		}
		
		$cto_connection_type = new Cto_connection_type_Model($cto_connection_type_id);
		
		// Check if type exists
		if(!$cto_connection_type->id)
		{
			status::warning(RECORD);
		}
		
		//Header defined by CTO form example
		$header = array
		(
			"Adresní místo (kód RÚIAN)",
			"Technologická kategorie (identifikátor přílohy)",
			"Přístupy (aktivní přípojky) (počet)",
			"Přístupy (aktivní přípojky) nepodnikajících osob (počet)",
			"Pokryté adresní místo (disponibilní přípojkou) (ANO/NE)",
			"Efektivní rychlost download (interval)",
			"Efektivní rychlost upload (interval)",
			"Maximální dosažitelná rychlost download (interval)",
			"Maximální dosažitelná rychlost upload (interval)",
			"VHCN síť (třída)",
			"Adresa",
		);


		$bools = array_map('strtoupper', arr::bool());
		
		$data = $cto_connection_type->get_cto_data($from, $to, $cto_connection_type_id);
		
		$result = array($header);
		
		foreach($data as $row)
		{
			$adm_flag = $row->adm_flag;
			
			$result[] = array
			(
				$row->adm_code,
				$row->adm_flag,
				$row->total,
				$row->nonbussiness,
				$bools[$row->covered],
				$row->download_max,
				$row->upload_max,
				$row->download_max,
				$row->upload_max,
				$row->vhcn,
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
