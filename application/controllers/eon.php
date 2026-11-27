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
 * EON controller
 * 
 * @author Jakub Juracka
 * @package Controller
 */
class Eon_Controller extends Controller
{
	/**
	 * Redirects to show all
	 */
	public function index()
	{
		url::redirect('eon/show_all');
	}
	
	
	/**
	 * Function shows all .
	 * 
	 */
	public function show_all()
	{	
		$eon = new Eon();
		$eon_filter = new Eon_filter();

		// Filter form
		$filter_form = new Filter_form('');

		$filter_form->add('town')
			->callback('json/whisper_town');

		$filter_form->add('zip_code');

		$filter_form->add('street');

		$filter_form->add('from')
			->type('date');

		$filter_form->add('to')
			->type('date')
			->label(ucfirst(__('until')));

		$filter_data = array();

		foreach($filter_form->as_simple_array() as $row)
		{
			if (!Arr::key_exists('key', $row) ||
			    !Arr::key_exists('value', $row) ||
				!Arr::key_exists(0, $row['value'])
			)
			    continue;
			
			$filter_data[$row['key']] = $row['value'][0];
		}

		$eon_filter->town(isset($filter_data['town']) ? $filter_data['town'] : null);
		$eon_filter->street(isset($filter_data['street']) ? $filter_data['street'] : null);
		$eon_filter->zip_code(isset($filter_data['zip_code']) ? $filter_data['zip_code'] : null);
		$eon_filter->from(isset($filter_data['from']) ? strtotime($filter_data['from']) : strtotime('now'));
		$eon_filter->to(isset($filter_data['to']) ? strtotime($filter_data['to']) : strtotime('+7 days'));
		$outages = []; 

		try
		{
			// $outages = $eon->get_outages($eon_filter, false);

			// if($outages === null)
			// {
			// 	throw new Exception('Cannot get remote server data.');
			// }
			status::error("API is temporarily unavailable.");
		}
		catch(Exception $e)
		{
			status::error($e);
		}

		$breadcrumbs = breadcrumbs::add()
			->text('EON');

		$headline = "EON: " . __("planned outages");
		
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('eon/outages');
		$view->content->outages = $outages;
		$view->content->filter_form = $filter_form->html();
		$view->content->headline = $headline;
		$view->render(TRUE);
	} // end of show_all function
}
