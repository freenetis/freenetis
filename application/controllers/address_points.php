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
 * Controller performs address points actions.
 *
 * @package Controller
 */
class Address_points_Controller extends Controller
{

	const METHOD_GOOGLE = 1;

	/**
	 * Index redirects to show all
	 */
	public function index()
	{
		url::redirect('address_points/show_all');
	}

	/**
	 * Function shows list of all address points.
	 *
	 * @author Michal Kliment
	 * @param $limit_results
	 * @param $order_by
	 * @param $order_by_direction
	 * @param $page_word
	 * @param $page
	 */
	public function show_all(
			$member_id = 0, $limit_results = 50, $order_by = 'items_count',
			$order_by_direction = 'DESC', $page_word = null, $page = 1)
	{
		// access rights
		if (!$this->acl_check_view(get_class($this), 'address_point'))
			Controller::error(ACCESS);

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'name', 'street', 'street_number', 'town', 'quarter',
			'zip_code', 'gps', 'items_count', 'adm_code', 'fee_id', 'cto_connection_type'

		);

		// order by check
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';

		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';

		$town_model = new Town_Model();
		$street_model = new Street_Model();

		$filter_form = new Filter_form('ap');

		$filter_form->add('name')
			->callback('json/address_point_name');
		
		$filter_form->add('adm_code')
			->label('ADM code');

		$filter_form->add('country_name')
			->label('Country')
			->callback('json/country_name');

		$filter_form->add('street')
			->type('select')
			->values(
				array_unique(
					$street_model->select_list('street', 'street')
				)
			);

		$filter_form->add('street_number')
			->type('number');

		$filter_form->add('town')
			->type('select')
			->values(
				array_unique(
					$town_model->select_list('town', 'town')
				)
			);

		$filter_form->add('quarter')
			->callback('json/quarter_name');

		$filter_form->add('zip_code')
			->callback('json/zip_code');

		$filter_form->add('gps')
			->callback('json/gps');

		$filter_form->add('items_count')
			->type('number');

		$filter_form->add('fee_group_id')
			->type('select')
			->values(
				ORM::factory('fee_group')
					->select_list()
			)
			->label('Fee group');

		$address_point_model = new Address_point_Model();

		$total_address_points = $address_point_model->count_all_address_points(
				$member_id, $filter_form->as_sql()
		);

		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_address_points)
			$sql_offset = 0;

		$query = $address_point_model->get_all_address_points(
				$sql_offset, (int)$limit_results, $order_by, $order_by_direction,
				$member_id, $filter_form->as_sql()
		);

		// it creates grid to view all address points
		$grid = new Grid('address_points', '', array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 10,
			'base_url'					=> Config::get('lang').'/address_points/show_all/'.
											$member_id.'/'.$limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> $total_address_points,
			'items_per_page' 			=> $limit_results,
			'style'		  				=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form,
			'variables'					=> $member_id.'/',
			'url_array_ofset'			=> 1,
		));

		$grid->add_new_button('address_points/add', __('Add address point'));

		$grid->add_new_button(
				'address_points/autocomplete_gps',
				__('Automatically fill in GPS coordinates')
		);

		$grid->add_new_button('address_points/update_address_points', __('Update address points'));

		$grid->add_new_button(
			'address_points/merge_duplicities',
			__('Merge duplicities')
		);

		$grid->order_field('id')
				->label('ID');

		$grid->order_field('adm_code')
			->label('ADM code');

		$grid->order_field('name');

		$grid->order_field('country_name')
				->label('Country');

		$grid->order_field('street');

		$grid->order_field('street_number');

		$grid->order_field('town');

		$grid->order_field('quarter');

		$grid->order_field('zip_code');

		$grid->order_callback_field('gps')
				->callback('callback::gps_field');

		$grid->order_callback_field('items_count')
				->callback('callback::items_count_field');
		
		$grid->order_link_field('fee_group_id')
			->link('fee_groups/show', 'fee_group_name')
			->label('Fee group');		

		$actions = $grid->grouped_action_field();

		if ($this->acl_check_view(get_class($this), 'address_point'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('address_points/show');
		}

		if ($this->acl_check_edit(get_class($this), 'address_point'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('address_points/edit');
		}

		if ($this->acl_check_delete(get_class($this), 'address_point'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('address_points/delete')
					->class('delete_link');
		}

		$grid->datasource($query);

		$links = array();
		$links[] = __('Address points');
		$links[] = html::anchor('towns', __('Towns'));
		$links[] = html::anchor('streets', __('Streets'));

		$members = array
		(
			NULL => '----- '.__('Select member').' -----'
		) + Member_Model::select_list_grouped();

		// form to group by type
		$form = new Forge(url::base(TRUE).url::current(TRUE));

		$form->dropdown('member_id')
				->options($members)
				->selected($member_id);

		$form->submit('submit');

		if ($form->validate() && !isset($_POST['record_per_page']))
		{
			url::redirect('address_points/show_all/'.$form->member_id->value);
		}

		// view
		$view = new View('main');
		$view->breadcrumbs = __('Address points');
		$view->title = __('List of all address points');
		$view->content = new View('show_all');
		$view->content->submenu = implode(' | ',$links);
		$view->content->headline = __('List of all address points');
		$view->content->form = $form;
		$view->content->table = $grid;
		$view->render(TRUE);
	}

	/**
	 * Merge all duplicity address points
	 * 
	 * @author Jakub Juracka
	 */
	public function merge_duplicities()
	{
		// access control
		if (!$this->acl_check_edit('Address_points_Controller', 'address_point'))
			Controller::error(ACCESS);

		$ap_model = new Address_point_Model();

		$duplicities = $ap_model->get_duplicities();

		$total_groups = 0;
		$total_aps = 0;

		if(!count($duplicities))
		{
			status::success('No duplicities found.');
			$this->redirect('show_all');
		}

		try
		{
			$ap_model->transaction_start();

			foreach($duplicities as $ids)
			{
				$ids = explode(',',$ids->ids);

				if(!count($ids))
				{
					continue;
				}

				$final_id = array_shift($ids);
				$final_ap = new Address_point_Model($final_id);
				
				if(!$final_ap->id)
				{
					continue;
				}
				
				$names = [$final_ap->name];
				// Proccess all APs
				foreach($ids as $id)
				{
					$names[] = ORM::factory('address_point', $id)->name;
					$ap_model->join_address_points($final_id, $id);
					$total_aps++;
				}

				// At least one name should be persist
				$names = array_unique($names);
				$final_ap->name = count($names) && strlen($names[0]) ? $names[0] : NULL;
				$final_ap->save_throwable();

				$total_aps++;
				$total_groups++;
			}

			status::success('Total %s address points merged to %s groups.', true, [$total_aps, $total_groups]);

			$ap_model->transaction_commit();
		}
		catch(Exception $e)
		{
			$ap_model->transaction_rollback();
			status::error('Cannot merge duplicities.', $e);
		}

		$this->redirect('show_all');
	}

	/**
	 * Function shows address point detail.
	 *
	 * @author Michal Kliment
	 * @param integer $address_point_id id of address point to show
	 */
	public function show($address_point_id = NULL)
	{
		// bad parameter
		if (!$address_point_id)
			Controller::warning(PARAMETER);

		$ap = new Address_point_Model($address_point_id);

		// address point doesn't exist
		if (!$ap->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_view(get_class($this), 'address_point'))
			Controller::error(ACCESS);

		$gps = "";

		if (! empty ($ap->gps))
		{
		    $gps_result = $ap->get_gps_coordinates($ap->id);

		    if (! empty($gps_result))
		    {
				$gps = gps::degrees($gps_result->gpsx, $gps_result->gpsy, true);
		    }
		}

		// finds all members on this address
		$members = $ap->get_all_members();

		$members_grid = new Grid('members', null, array
		(
			'separator'		   		=> '<br /><br />',
			'use_paginator'	   		=> false,
			'use_selector'	   		=> false,
			'total_items'			=> count($members)
		));

		$members_grid->field('member_id')
				->label('ID');

		$members_grid->link_field('member_id')
				->link('members/show', 'member_name');

		$members_grid->callback_field('type')
				->callback('callback::address_point_member_field');

		$members_grid->datasource($members);

		// finds all devices on this address
		$devices = $ap->get_all_devices();

		$devices_grid = new Grid('devices', null,array
		(
			'separator'		   		=> '<br /><br />',
			'use_paginator'	   		=> false,
			'use_selector'	   		=> false,
			'total_items'			=> count($devices)
		));

		$devices_grid->field('device_id')
				->label('ID');

		$devices_grid->callback_field('device_id')
				->label(__('Device'))
				->callback('callback::device_field');

		$devices_grid->link_field('user_id')
				->link('users/show', 'user_name')
				->label('User');

		$devices_grid->link_field('member_id')
				->link('members/show', 'member_name')
				->label('Member');

		$devices_grid->datasource($devices);
		
		// finds all contracts on this address
		$contracts = $ap->get_all_contracts();

		$contracts_grid = new Grid('contracts', null,array
		(
			'separator'		   		=> '<br /><br />',
			'use_paginator'	   		=> false,
			'use_selector'	   		=> false,
			'total_items'			=> count($contracts)
		));

		$contracts_grid->field('id')
			->label('ID');
			
		$contracts_grid->link_field('id')
			->link('contracts/show', 'number')
			->label('Number');
		
		$contracts_grid->callback_field('type')
			->callback('callback::amendment_type_field');

		$contracts_grid->link_field('member_id')
			->link('members/show', 'member_name')
			->label('Member');

		$contracts_grid->datasource($contracts);

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('address_points/show_all', 'Address points',
						$this->acl_check_view(get_class($this), 'address_point'))
				->disable_translation()
				->text($ap->__toString())
				->html();

		// view
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = __('Address point detail');
		$view->content = new View('address_points/show');
		$view->content->address_point = $ap;
		$view->content->members_grid = $members_grid;
		$view->content->devices_grid = $devices_grid;
		$view->content->contracts_grid = $contracts_grid;
		$view->content->gps = $gps;
		$view->content->gpsx = !empty($gps) ? $gps_result->gpsx : '';
		$view->content->gpsy = !empty($gps) ? $gps_result->gpsy : '';
                $view->content->lang = Config::get('lang');
		$view->render(TRUE);
	}



        /**
	 * Importer for adding and updating address points
	 *
	 * @author Jakub Juračka
	 */
        public function update_address_points()
        {
            $formats = array
                (
                    'csv' => array
                    (
                        'name'                      => 'CSV format',
                        'encoding'                  => 'WINDOWS-1250',
                        'adm_code'                  => 'Kód ADM',
                        'so_type'                   => 'Typ SO',
                        'city_code'                 => 'Kód obce',
                        'city_name'                 => 'Název obce',
                        'city_part_code'            => 'Kód části obce',
                        'city_part_name'            => 'Název části obce',
                        'street_name'               => 'Název ulice',
                        'street_number'             => 'Číslo domovní',
                        'post_code'                 => 'PSČ',
                        'geo_Y'                     => 'Souřadnice Y',
                        'geo_X'                     => 'Souřadnice X'
                    )
                );
                $format = $formats['csv'];

                $address_point_model = new Address_point_Model();

                try
                {
                        $folder = 'upload/';

                        $towns_codes = $address_point_model->get_town_codes();
                        $town_code_dates = array();

                        //Getting ZIPs and unziping data
                        foreach($towns_codes as $town_code)
                        {
                                $url = 'http://vdp.cuzk.cz/vymenny_format/csv/'; //20190731_OB_585751_ADR.csv.zip
                                $suffix = '.csv.zip';

                                $month_minus = -1;
                                $date = date('Ymt', strtotime($month_minus . " month"));


                                $file_url = $url . $date . '_OB_' . $town_code->town_code . '_ADR' . $suffix;

                                //Find last updated file
                                while(!$handle = @fopen($file_url, 'r') || $month_minus > -3)
                                {
                                        $month_minus--;
                                        $date = date('Ymt', strtotime($month_minus . " month"));
                                }

                                if($month_minus < -2)
                                        continue;

                                $town_code_dates[$town_code->town_code] = $date;

                                //Creating temporary .zip file
                                $file = fopen('upload/temp_zip.zip', 'w+');

                                flock($file, LOCK_EX);

                                fwrite($file, file_get_contents($file_url));
                                $zip_model = new ZipArchive();
                                $content = $zip_model->open('upload/temp_zip.zip');

                                if($content == TRUE)
                                {
                                    $zip_model->extractTo('upload/');
                                    $zip_model->close();
                                }

                                fclose($file);
                                unlink('upload/temp_zip.zip');
                        }


                        $address_point_model->transaction_start();

                        //Delete old ADMs - used for recognizing old APs
                        $address_point_model->delete_old_adms();

                        //Processing data
                        foreach($towns_codes as $town_code)
                        {
                                //Load file content a proccess data
                                $file_name = $folder . $town_code_dates[$town_code->town_code] . '_OB_' . $town_code->town_code . '_ADR.csv' ;
                                $data = explode("\n", iconv($format['encoding'], 'UTF-8', file_get_contents($file_name)));

                                $columns = explode(";", array_shift($data));

                                $columns = array_map(
                                        "trim",
                                        $columns,
                                        array_fill(0, count($columns), '"')
                                );

                                $indexes = array
                                        (
                                            'adm_code'          => arr::search($format['adm_code'], $columns),
                                            'so_type'          => arr::search($format['so_type'], $columns),
                                            'city_code'         => arr::search($format['city_code'], $columns),
                                            'city_name'         => arr::search($format['city_name'], $columns),
                                            'city_part_code'    => arr::search($format['city_part_code'], $columns),
                                            'city_part_name'    => arr::search($format['city_part_name'], $columns),
                                            'street_name'       => arr::search($format['street_name'], $columns),
                                            'street_number'     => arr::search($format['street_number'], $columns),
                                            'post_code'         => arr::search($format['post_code'], $columns),
                                            'geo_Y'             => arr::search($format['geo_Y'], $columns),
                                            'geo_X'             => arr::search($format['geo_X'], $columns)
                                        );


                                //Check indexes validity
                                foreach ($indexes as $key => $index)
                                        if ($index == -1)
                                                throw new Exception ('Invalid column name %s', array($key));


                                $towns_all = ORM::factory('town')->find_all();
                                //Works olny for czech republic
                                $country_id = ORM::factory('country')->where('country_code', '420')->find()->id;

                                $street_model = new Street_Model();

                                //Proccess rows
                                foreach ($data as $line)
                                {

                                        $values = explode(";", $line);

                                        if(!isset($values[$indexes['city_name']]))
                                            continue;

                                        //Get data
                                        $adm = trim($values[$indexes['adm_code']], '"');
                                        $so = trim($values[$indexes['so_type']], '"');
                                        $city_code = trim($values[$indexes['city_code']], '"');
                                        $city_name = trim($values[$indexes['city_name']], '"');
                                        $city_part_code = trim($values[$indexes['city_part_code']], '"');
                                        $city_part_name = trim($values[$indexes['city_part_name']], '"');
                                        $street_name = trim($values[$indexes['street_name']], '"');
                                        $street_number = trim($values[$indexes['street_number']], '"');
                                        $zip_code = trim($values[$indexes['post_code']], '"');
                                        $geo_Y = trim($values[$indexes['geo_Y']], '"');
                                        $geo_X = trim($values[$indexes['geo_X']], '"');

                                        //Proccess GEO data
                                        $gpsx = doubleval($geo_X);
                                        $gpsy = doubleval($geo_Y);

                                        $coordinates = $address_point_model->convert_coordinates_JTSK_TO_WGS84($gpsx, $gpsy);


                                        $town = ORM::factory('town')->where(array
                                                (
                                                    'town' => $city_name,
                                                    'quarter' => $city_part_name
                                                ))
                                                ->find();

                                        if(!$town->id)
                                                continue;

                                        if($street_name != '')
                                        {
                                                $street = $street_model->get_street($street_name, $town->id);

                                                if(!$street->id)
                                                {
                                                        $street = new Street_Model();
                                                        $street->town_id = $town->id;
                                                        $street->street = $street_name;

                                                        $street->save_throwable();
                                                }
                                        }

                                        $street = $street_name == '' ? NULL : $street->id;

                                        //try to find by GPS coords
                                        if($so != 'č.p.')
                                        {
                                                $address_point = $address_point_model->get_address_point_by_gps(
                                                            $coordinates['x'],
                                                            $coordinates['y']);
                                        }

                                        else
                                        {
                                                $address_point = $address_point_model->get_address_point(
                                                                    $country_id,
                                                                    $town->id,
                                                                    $street,
                                                                    $street_number);
                                        }

                                        //Found? Then update data.
                                        if($address_point->id)
                                        {
                                                $address_point_model->update_data(
                                                            $address_point->id,
                                                            $coordinates['x'],
                                                            $coordinates['y'],
                                                            $adm);
                                        }

                                        //else add new record
                                        elseif($so == 'č.p.')
                                        {
                                                $address_point = new Address_point_Model();

                                                $address_point->country_id = $country_id;
                                                $address_point->town_id = $town->id;
                                                $address_point->street_id = $street;
                                                $address_point->street_number = $street_number;
                                                $address_point->adm_code = $adm;

                                                $address_point->save_throwable();

                                                $address_point_model->update_gps_coordinates(
                                                            $address_point->id,
                                                            $coordinates['x'],
                                                            $coordinates['y']);
                                        }
                                }
                                unlink($file_name);
                        }

                        $address_point_model->transaction_commit();
                        status::success('Address points has been successfully updated.');
                }
                catch (Exception $e)
                {
                        $address_point_model->transaction_rollback();
                        status::error('Something went wrong while uploading.', $e);
                }

                $this->redirect('show_all');
        }


        public function rewrite_table()
        {
                //Get all quarters
                $addres_point_model = new Address_point_Model();
                $addres_point_model->rewrite_table();
        }



	/**
	 * Function allow to add address point.
	 *
	 * @author Ondřej Fibich
	 */
	public function add()
	{
			// access rights
			if (!$this->acl_check_new(get_class($this),'address_point'))
				Controller::error(ACCESS);

			// country
			$arr_countries = ORM::factory('country')->where('enabled', 1)->select_list('id', 'country_name');

			// streets
			$arr_streets = array
			(
					NULL => '----- '.__('without street').' -----'
			) + ORM::factory('street')->select_list('id', 'street');

			// towns
			$arr_towns = array
			(
					NULL => '----- '.__('select town').' -----'
			) + ORM::factory('town')->select_list_with_quater();

			// creates new form
			$form = new Forge();

			$form->input('name')
					->label(__('Name').': '.help::hint('address_point_name'));

			$form->input('adm_code')
					->label(__('ADM code').': ')
	        ->rules('valid_numeric');

			$form->dropdown('country_id')
					->label('Country')
					->options($arr_countries)
					->rules('required');

			$form->dropdown('town_id')
					->label('Town')
					->options($arr_towns)
					->rules('required');

			$form->dropdown('street_id')
					->label('Street')
					->options($arr_streets);

			$form->input('street_number')
					->label('Street number');

			$form->input('gpsx')
					->label(__('GPS').' X:&nbsp;'.help::hint('gps_coordinates'))
					->rules('required|gps');

			$form->input('gpsy')
					->label(__('GPS').' Y:&nbsp;'.help::hint('gps_coordinates'))
					->rules('required|gps');
					
			$fee_groups = array
			(
				NULL => '----- ' . __('Select group') . ' -----'
			) + ORM::factory('fee_group')->select_list();
							
			$form->dropdown('fee_group_id')
				->options($fee_groups)
				->label('Fee group');

			$form->submit('Add');

			// form is validate
			if ($form->validate())
			{
				$form_data = $form->as_array();

				$use_gps = !empty($form_data['gpsx']) && !empty($form_data['gpsy']);

				$issaved = TRUE;

				$ap = new Address_point_Model();

				// save GPS if it is set
				if ($use_gps)
				{
				    $gpsx = doubleval($form_data["gpsx"]);
				    $gpsy = doubleval($form_data["gpsy"]);

				    if (gps::is_valid_degrees_coordinate($form->gpsx->value))
				    {
							$gpsx = gps::degrees2real($form->gpsx->value);
				    }

				    if (gps::is_valid_degrees_coordinate($form->gpsy->value))
				    {
							$gpsy = gps::degrees2real($form->gpsy->value);
				    }

				    // save
				    $issaved = $issaved && $ap->update_gps_coordinates(
							$ap->id, $gpsx, $gpsy
					);
				}

				$ap->name = $form_data['name'];
	      $ap->adm_code = $form_data['adm_code'];
	      $ap->country_id = $form_data['country_id'];
	      $ap->street_id = $form_data['street_id'];
	      $ap->street_number = $form_data['street_number'];
	      $ap->town_id = $form_data['town_id'];
				$ap->fee_group_id = $form_data['fee_group_id'];

				// success
				if ($issaved && $ap->save_throwable())
				{
					status::success('Address point has been successfully added.');
				}

				$this->redirect('address_points/show/', $ap->id);
			}
			else
			{
				// breadcrumbs navigation
				$breadcrumbs = breadcrumbs::add()
						->link('address_points/show_all', 'Address points',
								$this->acl_check_view(get_class($this), 'address_point'))
						->text('Add')
						->html();

				// view
				$view = new View('main');
				$view->breadcrumbs = $breadcrumbs;
				$view->title = __('Add address point');
				$view->content = new View('form');
				$view->content->headline = __('Add address point');
				$view->content->form = $form->html();
				$view->render(TRUE);
			}
	}

	/**
	 * Form for editing address point (just for filling in GPS coordinates).
	 *
	 * @author Michal Kliment, Ondřej Fibich
	 * @param integer $address_point_id id of address point to edit
	 */
	public function edit($address_point_id = NULL)
	{
		// no parameter
		if (!$address_point_id)
			Controller::warning(PARAMETER);

		$ap = new Address_point_Model($address_point_id);

		// record doesn't exist
		if (!$ap->id)
			Controller::error(RECORD);

		// access rights
		if (!$this->acl_check_edit(get_class($this),'address_point'))
			Controller::error(ACCESS);

		// country
		$arr_countries = ORM::factory('country')->where('enabled', 1)->select_list('id', 'country_name');
		$arr_countries = $arr_countries + ORM::factory('country')->where('id', $ap->country_id)->select_list('id', 'country_name');

		// streets
		$arr_streets = array
		(
				NULL => '----- '.__('without street').' -----'
		) + ORM::factory('street')->select_list('id', 'street');

		// towns
		$arr_towns = array
		(
				NULL => '----- '.__('select town').' -----'
		) + ORM::factory('town')->select_list_with_quater();

		// gps
		$gpsx = NULL;
		$gpsy = NULL;

		if (!empty($ap->gps))
		{
		    $gps_result = $ap->get_gps_coordinates($ap->id);

		    if (! empty($gps_result))
		    {
				$gpsx = gps::real2degrees($gps_result->gpsx, false);
				$gpsy = gps::real2degrees($gps_result->gpsy, false);
		    }
		}

		// creates new form
		$form = new Forge();

		$form->input('name')
				->label(__('Name').': '.help::hint('address_point_name'))
				->value($ap->name);

		$form->input('adm_code')
				->label(__('ADM code').': ')
        ->rules('valid_numeric')
				->value($ap->adm_code);

		$form->dropdown('country_id')
				->label('Country')
				->options($arr_countries)
				->selected($ap->country_id)
				->rules('required');

			$form->dropdown('town_id')
					->label('Town')
					->options($arr_towns)
					->selected($ap->town_id)
					->rules('required');

		$form->dropdown('street_id')
				->label('Street')
				->options($arr_streets)
				->selected($ap->street_id);

		$form->input('street_number')
				->label('Street number')
				->value($ap->street_number);

		$form->input('gpsx')
				->label(__('GPS').' X:&nbsp;'.help::hint('gps_coordinates'))
				->rules('required|gps')
				->value($gpsx);

		$form->input('gpsy')
				->label(__('GPS').' Y:&nbsp;'.help::hint('gps_coordinates'))
				->rules('required|gps')
				->value($gpsy);
				
		$fee_groups = array
		(
			NULL => '----- ' . __('Select group') . ' -----'
		) + ORM::factory('fee_group')
			->select_list();
				
		$form->dropdown('fee_group_id')
			->options($fee_groups)
			->label('Fee group')
			->selected($ap->fee_group_id);

		$form->submit('Edit');

		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();

			$use_gps = !empty($form_data['gpsx']) && !empty($form_data['gpsy']);

			$issaved = TRUE;

			// save GPS if it is set
			if ($use_gps)
			{
			    $gpsx = doubleval($form_data["gpsx"]);
			    $gpsy = doubleval($form_data["gpsy"]);

			    if (gps::is_valid_degrees_coordinate($form->gpsx->value))
			    {
					$gpsx = gps::degrees2real($form->gpsx->value);
			    }

			    if (gps::is_valid_degrees_coordinate($form->gpsy->value))
			    {
					$gpsy = gps::degrees2real($form->gpsy->value);
			    }

			    // save
			    $issaved = $issaved && $ap->update_gps_coordinates(
						$ap->id, $gpsx, $gpsy
				);
			}

			$ap->name = $form_data['name'];
      $ap->adm_code = $form_data['adm_code'];
      $ap->country_id = $form_data['country_id'];
      $ap->street_id = $form_data['street_id'];
      $ap->street_number = $form_data['street_number'];
      $ap->town_id = $form_data['town_id'];
			$ap->fee_group_id = $form_data['fee_group_id'];

			// success
			if ($issaved && $ap->save_throwable())
			{
				status::success('Address point has been successfully updated.');
			}

			$this->redirect('address_points/show/', $ap->id);
		}
		else
		{
			// breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
					->link('address_points/show_all', 'Address points',
							$this->acl_check_view(get_class($this), 'address_point'))
					->disable_translation()
					->link('address_points/show/' . $ap->id, $ap->__toString(),
							$this->acl_check_view(get_class($this), 'address_point'))
					->enable_translation()
					->text('Fill in GPS')
					->html();

			// view
			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs;
			$view->title = __('Edit address point');
			$view->content = new View('form');
			$view->content->headline = __('Editing of address point');
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Function deletes address point
	 *
	 * @author Michal Kliment
	 * @param integer $address_point_id id of address point to delete
	 */
	public function delete($address_point_id = NULL)
	{
		// access rights
		if (!$this->acl_check_delete(get_class($this), 'address_point'))
			Controller::error(ACCESS);

		// no parameter
		if (!$address_point_id)
			Controller::warning(PARAMETER);

		$ap = new Address_point_Model($address_point_id);

		// record doesn't exist
		if (!$ap->id)
			Controller::error(RECORD);

		if (!$ap->count_all_items_by_address_point_id($address_point_id))
		{
			$ap->delete();

			status::success('Address point has been successfully deleted.');
		}
		else
		{
			status::warning('At least one item still has this address point.');
		}

		// redirect
		url::redirect('address_points/show_all');
	}

	/**
	 * Help AJAX function to fill GPS by street, street_id, town and country
	 *
	 * @author Michal Kliment, Ondřej Fibich
	 */
	public function get_gps_by_address()
	{
		$street_id = (int) $this->input->get('street_id');
		$street_number = (int) $this->input->get('street_number');
		$town_id = (int) $this->input->get('town_id');
		$country_id = (int) $this->input->get('country_id');

		// first try find in already exist address points
		$address_point = ORM::factory('address_point')
				->get_address_point_with_gps_by_street_street_number_town_country
		(
				$street_id, $street_number, $town_id, $country_id
		);

		// success, we end
		if ($address_point && strlen($address_point->gps))
		{
			$gps = explode(' ', $address_point->gps);
			echo gps::real2degrees($gps[0], FALSE) . ' ';
			echo gps::real2degrees($gps[1], FALSE);

			return;
		}

		// try find by google API
		$street_model = new Street_Model($street_id);
		$town_model= new Town_Model($town_id);
		$country_model = new Country_Model($country_id);

		$street = ($street_model) ? $street_model->street : '';

		$town = '';
		if ($town_model && $town_model->id)
		{
			$town = $town_model->town;

			if ($town_model->quarter != '')
				$town .= " - ".$town_model->quarter;

			$town .= ", ".$town_model->zip_code;
		}

		$country = ($country_model) ? $country_model->country_name : '';

		if (!$street_number || $town == '' || $country == '')
			return;

		$data = self::get_geocode_from_google ($street, $street_number, $town, $country);

		if (!$data)
			return;

		/* return only precise GPS coordinates
		 *
		 * Valid location types: ROOFTOP
		 */
		$type = $data->results[0]->geometry->location_type;
		if ($type != "ROOFTOP")
			return;

		echo gps::real2degrees(num::decimal_point($data->results[0]->geometry->location->lat), FALSE)." ".
			gps::real2degrees(num::decimal_point($data->results[0]->geometry->location->lng), FALSE);
	}

	/**
	 * Help AJAX function to fill GPS by street, town, district, zip and country
	 *
	 * @author David Raška
	 */
	public function get_gps_by_address_string()
	{
		$country_id = (int) $this->input->get('country_id');
		$town = $this->input->get('town');
		$district = $this->input->get('district');
		$street = $this->input->get('street');
		$zip = $this->input->get('zip');

		$match = array();

		if (preg_match('((ev\.č\.)?[0-9][0-9]*(/[0-9][0-9]*[a-zA-Z]*)*)', $street, $match))
		{
			// street
			$street = trim(preg_replace(' ((ev\.č\.)?[0-9][0-9]*(/[0-9][0-9]*[a-zA-Z]*)*)', '', $street));

			$number = $match[0];


			// first try find in already exist address points
			$address_point = ORM::factory('address_point')
					->get_address_point_with_gps_by_country_id_town_district_street_zip
			(
					$country_id, $town, $district, $street, $number, $zip
			);

			// success, we end
			if ($address_point && strlen($address_point->gps))
			{
				$gps = explode(' ', $address_point->gps);
				echo gps::real2degrees($gps[0], FALSE) . ' ';
				echo gps::real2degrees($gps[1], FALSE);

				return;
			}

			// try find by google API
			$country_model = new Country_Model($country_id);
			$country = ($country_model) ? $country_model->country_name : '';

			if ($district)
			{
				$town .= ", $district";
			}

			$town .= ", $zip";

			if (!$number || $town == '' || $country == '')
				return;

			$data = self::get_geocode_from_google ($street, $number, $town, $country);

			if (!$data)
				return;

			/* return only precise GPS coordinates
			 *
			 * Valid location types: ROOFTOP
			 */
			$type = $data->results[0]->geometry->location_type;
			if ($type != "ROOFTOP")
				return;

			echo gps::real2degrees(num::decimal_point($data->results[0]->geometry->location->lat), FALSE)." ".
				gps::real2degrees(num::decimal_point($data->results[0]->geometry->location->lng), FALSE);
		}
	}

	/**
	 * Helper function to get geocode data from Google Map API
	 *
	 * @author Michal Kliment
	 * @param type $street
	 * @param type $street_number
	 * @param type $town
	 * @param type $country
	 * @return type
	 */
	private function get_geocode_from_google($street, $street_number, $town, $country)
	{
		$address = $street." ".$street_number.",".$town.",".$country;

		$URL = "http://maps.googleapis.com/maps/api/geocode/json?address="
			.urlencode($address)."&sensor=false";

		$json = file_get_contents($URL);

		$data = json_decode($json);

		if (!$data ||
			!is_object($data) ||
			$data->status != 'OK' ||
			!isset($data->results[0]))
		{
			return FALSE;
		}

		return $data;
	}

	/**
	 * Function to autocomplete empty GPS coords
	 *
	 * @author Michal Kliment
	 */
	public function autocomplete_gps()
	{
		$headline = __('Autocomplete of GPS coords');

		// creates new form
		$form = new Forge('address_points/autocomplete_gps');

		$form->dropdown('method')
				->options(array
				(
					self::METHOD_GOOGLE => __('Google API')
				));

		$form->submit('Update');

		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();

			// Google method
			switch ($form_data['method'])
			{
				case self::METHOD_GOOGLE:

					$address_point_model = new Address_point_Model();

					// finds all address points with empty GPS coords
					$address_points = $address_point_model
							->get_all_address_points_with_empty_gps();

					$updated = 0;
					foreach ($address_points as $address_point)
					{
						$town = $address_point->town;

						if ($address_point->quarter != '')
							$town .= ', '.$address_point->quarter;

						$town .= ', '.$address_point->zip_code;

						// finds gps from google
						$data = self::get_geocode_from_google (
								$address_point->street,
								$address_point->street_number,
								$town,
								$address_point->country_name
						);

						if (!$data)
							continue;

						// updates GPS coords
						$address_point_model->update_gps_coordinates(
								$address_point->id,
								num::decimal_point($data->results[0]->geometry->location->lat),
								num::decimal_point($data->results[0]->geometry->location->lng)
						);
						$updated++;

					}

					status::success(__('It has been autocompleted %s GPS coords.', $updated), FALSE);
					url::redirect('address_points/show_all');

					break;
			}
		}

		$ai = '<b>!!! '.__('Warning').': '.__('This operation can take a long time').' !!!</b>';

		$view = new View('main');
		$view->title = $headline;
		$view->content = new View('form');
		$view->content->headline = $headline;
		$view->content->form = $form;
		$view->content->aditional_info = $ai;
		$view->render(TRUE);
	}

	/**
	 * Test if address point server is active
	 *
	 * @return boolean
	 */
	public static function is_address_point_server_active()
	{
		static $address_point_server_active = NULL;

		if ($address_point_server_active === NULL)
		{
			if (Settings::get('address_point_url'))
			{
				$curl = new Curl_HTTP_Client();
				$result = $curl->fetch_url(Settings::get('address_point_url').'?mode=test');

				if ($curl->get_http_response_code() == 200 && $result !== FALSE)
				{
					// Address point server responses
					$result = json_decode($result);

					$address_point_server_active = ($result && $result->state);
				}
				else	// Address point server is not active
				{
					Log_queue_Model::error(
							'Error in address point validation: Server is not active'
					);

					$address_point_server_active = FALSE;
				}
			}
			else	// Address point server not set
			{
				$address_point_server_active = FALSE;
			}
		}

		return $address_point_server_active;
	}

	/**
	 * Test if given address point is valid
	 *
	 * @return boolean
	 */
	public static function is_address_point_valid($country = NULL, $town = '', $district = '', $street = '', $zip = '')
	{
		$country = urlencode($country);
		$town = urlencode($town);
		$district = urlencode($district);
		$street = urlencode($street);
		$zip = urlencode($zip);

		$curl = new Curl_HTTP_Client();
		$result = $curl->fetch_url(Settings::get('address_point_url')."?country=$country&town=$town&street=$street&zip=$zip&district=$district&mode=validate");

		if ($curl->get_http_response_code() == 200 && $result !== FALSE)
		{
			$result = json_decode($result);

			return ($result && $result->state);
		}
		else
		{
			Log_queue_Model::error(
					'Error in address point validation: Cannot validate'
			);

			return FALSE;
		}
	}
	
	/**
	* Creates filter form for address points
	* 
	* @author Michal Kliment
	* @return Filter_form Filter form with defined fields
	*/
	public static function create_filter_form()
	{
		$town_model = new Town_Model();
		$street_model = new Street_Model();

		$filter_form = new Filter_form('address_points');

		$filter_form->add('name')
			->callback('json/address_point_name');
		
		$filter_form->add('adm_code')
			->label('ADM code');

		$filter_form->add('country_name', 'countries')
			->label('Country')
			->callback('json/country_name');

		$filter_form->add('street', 'streets')
			->type('select')
			->values(
				array_unique(
					$street_model->select_list('street', 'street')
				)
			);

		$filter_form->add('street_number')
			->type('number');

		$filter_form->add('town', 'towns')
			->type('select')
			->values(
				array_unique(
					$town_model->select_list('town', 'town')
				)
			);

		$filter_form->add('quarter', 'towns')
			->callback('json/quarter_name');

		$filter_form->add('zip_code', 'towns')
			->callback('json/zip_code');

		$filter_form->add('gps')
			->callback('json/gps');
			
		return $filter_form;
	}
}
