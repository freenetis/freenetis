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
 * Controller performs actions over network map
 * 
 * @author Jakub Juracka
 * 
 * @package Controller
 */
class Network_map_Controller extends Controller
{
	/**
	 * Constructor, only test if networks is enabled
	 */
	public function __construct()
	{
		parent::__construct();
		
		// access control
		if (!Settings::get('networks_enabled'))
			Controller::error (ACCESS);
	}
	
	/**
	 * Redirects to show all
	 */
	public function index()
	{
		url::redirect('network_map/show');
	}

	
	/**
	 * Shows network map
	 * 
	 * @author Jakub Juracka
	 */
	public function show()
	{
		// Access control
		if (!$this->acl_check_view('Network_map_Controller', 'network_map'))
			Controller::error(ACCESS);

		$device_model = new Device_Model();

		$filter_form = new Filter_form('d');
	
		$filter_form->add('name')
			->callback('json/device_name');
		
		$filter_form->add('user_name')
			->type('combo')
			->label('Firstname of user')
			->callback('json/user_name');
		
		$filter_form->add('user_surname')
			->type('combo')
			->label('Surname of user')
			->callback('json/user_surname');
		
		$filter_form->add('member_name')
			->callback('json/member_name');
		
		$filter_form->add('town')
			->type('combo')
			->callback('json/town_name');
		
		$filter_form->add('quarter')
			->callback('json/quarter_name');
		
		$filter_form->add('street')
			->type('combo')
			->callback('json/street_name');
		
		$filter_form->add('mac')
				->label('MAC address')
				->class('mac')
				->callback('json/iface_mac');

		if($filter_form->as_sql())
		{
			$init_coordinates = $device_model->get_device_gps($filter_form->as_sql());
		}
		else
		{
			$init_coordinates = null;
		}

		if(!$init_coordinates)
		{
			$c = Settings::get('google_maps_center');
			$c = explode(';', $c);

			if(count($c) == 2)
			{
				$init_coordinates = (object) array
				(
					'gpsx' => $c[0],
					'gpsy' => $c[1],
					'zoom' => 14
				);
			}
		}

		$links = array
		(
			// html::anchor('network_map/device_whisper', __('Helper for device adding'))
		);

		$headline = __('Network map');
		
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = __('Network map');
		$view->content = new View('network_map/show');
		$view->content->title = $headline;
		$view->content->links = $links;
		$view->content->filter_form = $filter_form;
		$view->content->init_coordinates = $init_coordinates;
		// $view->content->json_devices = $json_devices;
		$view->render(TRUE);
	}
}
