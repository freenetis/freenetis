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
 * Controller performs actions over towns.
 *
 * @package Controller
 */
class Towns_Controller extends Controller
{

	/**
	 * Town ID for callback function
	 *
	 * @var integer
	 */
	private $town_id = 0;

	/**
	 * Index redirects to show all
	 */
	public function index()
	{
		url::redirect('towns/show_all');
	}

	/**
	 * Function shows list of all towns.
	 *
	 * @author Michal Kliment
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function show_all(
			$limit_results = 50, $order_by = 'id', $order_by_direction = 'ASC',
			$page_word = null, $page = 1)
	{
		// access control
		if (!$this->acl_check_view('Address_points_Controller', 'town'))
			Controller::error(ACCESS);

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array('id', 'town_code', 'town', 'quarter', 'zip_code', 'address_points', 'covered_address_points');

		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';

		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';
			
		$town_model = new Town_Model();
		$street_model = new Street_Model();
			
		$filter_form = new Filter_form('t');

		$filter_form->add('town')
			->callback('json/town_name');
		
		$filter_form->add('town_code');

		$filter_form->add('street')
			->type('select')
			->values(
				array_unique(
					$street_model->select_list('street', 'street')
				)
			);

		$filter_form->add('quarter')
			->callback('json/quarter_name');

		$filter_form->add('zip_code')
			->callback('json/zip_code');
			
		$filter_form->add('address_points')
			->type('number')
			->label('Count of address points');
			
		$filter_form->add('covered_address_points')
			->type('number')
			->label('Count of covered address points');

		$town_model = new Town_Model();
		$total_towns = $town_model->count_all_towns($filter_form->as_sql());

		if (($sql_offset = ($page - 1) * $limit_results) > $total_towns)
			$sql_offset = 0;

		$query = $town_model->get_all_towns(
			$sql_offset, (int) $limit_results,
			$order_by, $order_by_direction,
			$filter_form->as_sql()
		);

		// it creates grid to view all address points
		$grid = new Grid('address_points', '', array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min'				=> 50,
			'selector_max_multiplier'	=> 10,
			'base_url'					=> Config::get('lang') . '/towns/show_all/'
										. $limit_results . '/' . $order_by . '/' . $order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=> $total_towns,
			'items_per_page'			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form,
		));

		if ($this->acl_check_new('Address_points_Controller', 'town'))
		{
			$grid->add_new_button('towns/add', __('Add new town'));
		}

		if ($this->acl_check_edit('Address_points_Controller', 'town'))
		{
			$grid->add_new_button('towns/validate_all', __('Verify towns'));
		}

		if ($this->acl_check_delete('Address_points_Controller', 'town'))
		{
			$grid->add_new_button('towns/merge_duplicities', __('Merge duplicities'));
		}

		$grid->order_field('id')
				->label('ID');

		$grid->order_field('town_code')
				->label(__('Town code'));

		$grid->order_field('town')
				->label(__('Town'));

		$grid->order_field('quarter')
				->label(__('Quarter'));

		$grid->order_field('zip_code')
				->label(__('zip code'));
				
		$grid->order_field('address_points')
			->label('Count of address points');
			
		$grid->order_field('covered_address_points')
			->label('Count of covered address points');

		$actions = $grid->grouped_action_field();

		if ($this->acl_check_view('Address_points_Controller', 'town'))
		{
			$actions->add_action()
					->icon_action('show')
					->url('towns/show');
		}
		
		if ($this->acl_check_view('Address_points_Controller', 'town'))
		{
			$actions->add_action()
					->icon_action('map')
					->url('towns/map');
		}

		if ($this->acl_check_edit('Address_points_Controller', 'town'))
		{
			$actions->add_action()
					->icon_action('edit')
					->url('towns/edit');
		}

		if ($this->acl_check_delete('Address_points_Controller', 'town'))
		{
			$actions->add_action()
					->icon_action('delete')
					->url('towns/delete')
					->class('delete_link');
		}

		$grid->datasource($query);

		$links = array();
		$links[] = html::anchor('address_points', __('Address points'));
		$links[] = __('Towns');
		$links[] = html::anchor('streets', __('Streets'));

		$view = new View('main');
		$view->breadcrumbs = __('Towns');
		$view->title = __('List of all towns');
		$view->content = new View('show_all');
		$view->content->submenu = implode(' | ', $links);
		$view->content->headline = __('List of all towns');
		$view->content->table = $grid;
		$view->render(TRUE);
	}

	/**
	 * Function shows town.
	 *
	 * @author Michal Kliment
	 * @param integer $town_id id of town to show
	 */
	public function show($town_id = NULL)
	{
		// no parameter
		if (!$town_id)
			Controller::warning(PARAMETER);

		$town = new Town_Model($town_id);

		// record doesn't exist
		if (!$town->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_view('Address_points_Controller', 'town'))
			Controller::error(ACCESS);

		$grid_streets = new Grid('towns/show/' . $town_id, null, array
		(
			'separator'		   		=> '<br /><br />',
			'use_paginator'	   		=> false,
			'use_selector'	   		=> false,
		));

		$grid_streets->field('id');

		$grid_streets->field('street');

		$actions = $grid_streets->grouped_action_field();

		$actions->add_action()
				->icon_action('show')
				->url('streets/show');

		$actions->add_action()
				->icon_action('edit')
				->url('streets/edit');

		$actions->add_action()
				->icon_action('delete')
				->url('streets/delete')
				->class('delete_link');

		$grid_streets->datasource($town->streets);

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('towns/show_all', 'Towns',
						$this->acl_check_view('Address_points_Controller', 'town'))
				->disable_translation()
				->text($town->__toString());

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = __('Town detail');
		$view->content = new View('towns/show');
		$view->content->town = $town;
		$view->content->grid_streets = $grid_streets;
		$view->content->count_address_points = $town->address_points->count();
		$view->render(TRUE);
	}
	
	/**
	 * Function shows map of town.
	 *
	 * @author Michal Kliment
	 * @param integer $town_id id of town to show
	 */
	public function map($town_id = NULL)
	{
		// no parameter
		if (!$town_id)
			Controller::warning(PARAMETER);

		$town = new Town_Model($town_id);

		// record doesn't exist
		if (!$town->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_view('Address_points_Controller', 'town'))
			Controller::error(ACCESS);
			
		$address_points = array();
			
		foreach ($town->address_points as $address_point)
		{
			if (empty($address_point->gps))
				continue;
			
			$gps_result = $address_point->get_gps_coordinates($address_point->id);

		    if (empty($gps_result))
				continue;
				
			if (empty($address_point->fee_group_id))
				continue;
				
			$address_points[] = (object) array
			(
				'id' => $address_point->id,
				'address' => (string) $address_point,
				'type' => $address_point->fee_group->cto_connection_type->short_name,
				'lat' => $gps_result->gpsx,
				'lng' => $gps_result->gpsy
			);
		}
			
		// no address points
		if (!count($address_points))
			Controller::error(RECORD);
			
		$form = new Forge();
		$form->group('Bulk update');
		
		$fee_groups = array
		(
			NULL => __('Without fee group'),
		) + ORM::factory('fee_group')->select_list();
		
		$form->dropdown('fee_group_id')
			->options($fee_groups)
			->label('Fee group');
		
		$form->submit('Update selected address points');
		
		if ($form->validate())
		{
			$address_point_model = new Address_Point_Model();
			
			try
			{
				$town->transaction_start();
				
				foreach ($_POST['selected'] as $address_point_id)
				{
					$address_point = new Address_Point_Model($address_point_id);
					$address_point->fee_group_id = $_POST['fee_group_id'];
					$address_point->save_throwable();
				}
				
				$town->transaction_commit();
			}
			catch(Exception $e)
			{
				$town->transaction_rollback();
			}
			
			$this->redirect('map', $town->id);
		}
		else
		{
			$view = new View('towns/map');
			$view->town = $town;
			$view->address_points = $address_points;
			$view->form = $form;
			$view->render(TRUE);
		}

		
	}

	/**
	 * Merge all duplicity towns
	 * 
	 * @author Jakub Juracka
	 */
	public function merge_duplicities()
	{
		// access control
		if (!$this->acl_check_view('Address_points_Controller', 'town'))
			Controller::error(ACCESS);

		$town_model = new Town_Model();

		$duplicities = $town_model->get_duplicities();

		$total_groups = 0;
		$total_towns = 0;

		if(!count($duplicities))
		{
			status::success('No duplicities found.');
			$this->redirect('show_all');
		}

		try
		{
			$town_model->transaction_start();

			foreach($duplicities as $ids)
			{
				if(!count($ids))
				{
					continue;
				}

				$final_id = array_shift($ids);
				$final_town = new Town_Model($final_id);

				if(!$final_town->id)
				{
					continue;
				}

				// Proccess all towns
				foreach($ids as $id)
				{
					$t = new Town_Model($id);

					if(!$t->id)
					{
						continue;
					}

					// Assign all streets to final_town
					$streets = ORM::factory('street')->where('town_id', $id)->find_all();

					foreach($streets as $street)
					{
						$street->town_id = $final_town->id;
						$street->save_throwable();
					}

					// Update town_id if address points
					$aps = ORM::factory('address_point')->where('town_id', $id)->find_all();

					foreach($aps as $ap)
					{
						$ap->town_id = $final_town->id;
						$ap->save_throwable();
					}

					// Finally remove town
					$t->delete_throwable();

					$total_towns++;
				}

				$total_groups++;
			}

			status::success('Total %s towns merged to %s groups.', true, [$total_towns, $total_groups]);

			$town_model->transaction_commit();
		}
		catch(Exception $e)
		{
			status::error('Cannot merge duplicities.', $e);
			$town_model->transaction_rollback();
		}

		$this->redirect('show_all');
	}

	/**
	 * Validate all towns
	 * 
	 * @author Jakub Juracka
	 */
	public function validate_all()
	{
		// access control
		if (!$this->acl_check_view('Address_points_Controller', 'town'))
			Controller::error(ACCESS);

		$ruian = new Ruian();

		if(!$ruian->is_connected())
		{
			status::error('Cannot connect to ruian server.');
			$this->redirect('show_all');
		}

		$form = new Forge('towns/validate_all');

		$town_model = new Town_Model();

		$towns = $town_model->get_country_towns(Settings::get('default_country'));
		$unassigned_towns = $town_model->get_empty_towns();
		$unverified = array();

		$total_validated = 0;
		$total_deleted = 0;

		if(!$_POST)
		{
			// Delete unused towns
			try
			{
				foreach($unassigned_towns as $t)
				{
					$town = new Town_Model($t->id);

					if(!$town->id)
					{
						continue;
					}

					// Delete streets
					$streets = ORM::factory('street')->where('town_id', $town->id)->find_all();

					foreach($streets as $s)
					{
						$s->delete_throwable();
					}

					// Delete town
					$town->delete_throwable();
					$total_deleted++;
				}
			}
			catch(Exception $e)
			{
				status::error('Cannot delete town.', $e);
			}

			if($total_deleted)
			{
				status::success('Total %s unused towns deleted.', true, [$total_deleted]);
			}

			foreach($towns as $t)
			{
				// Check town and district
				$candidates = $ruian->whisper_district($t->quarter, $t->town);
				$exists = false;

				foreach($candidates as $c)
				{
					if($c['value'] == $t->quarter)
					{
						$exists = true;
						break;
					}
				}

				if(!$exists || !$t->quarter)
				{
					$unverified[] = $t;	
				}
				else
				{
					$total_validated++;
				}
			}

			if($total_validated)
			{
				status::success('Total %s towns validated.', true, [$total_validated]);
			}
		}
		else
		{
			try
			{
				$form_data = $_POST;

				// Get ids of towns
				$town_ids = array();

				foreach($form_data as $key => $val)
				{
					if(strpos($key, 'town_') !== false)
					{
						$town_ids[] = intval(str_replace('town_', '', $key));
					}
				}

				// Proccess towns and save, if they are valid
				foreach($town_ids as $id)
				{
					$town = new Town_Model($id);

					$form_district = isset($form_data['district_' . $id]) ? $form_data['district_' . $id] : null;
					$form_town = isset($form_data['town_' . $id]) ? $form_data['town_' . $id] : null;
					$form_zip_code = isset($form_data['zip_code_' . $id]) ? $form_data['zip_code_' . $id] : null;
					$form_country_id = isset($form_data['country_' . $id]) ? $form_data['country_' . $id] : null;
					$country = new Country_Model($form_country_id);

					// Check if exists
					$candidates = $ruian->whisper_district($form_district, $form_town);
					$exists = false;

					foreach($candidates as $c)
					{
						if($c['value'] == $form_district)
						{
							$exists = true;
							break;
						}
					}

					if((!$exists || !$form_district || !$form_town || !$form_zip_code || !$country->id) && $country->id == Settings::get('default_country'))
					{
						$unverified[] = $town;
					}
					else
					{
						$town->town = $form_town;
						$town->quarter = $form_district;
						$town->zip_code = $form_zip_code;

						$town->save_throwable();

						$aps = ORM::factory('address_point')->where(
							array
							(
								'town_id' => $town->id
							))
							->find_all();

						// Change all assigned address poiints country
						foreach($aps as $ap)
						{
							$ap->country_id = $country->id;
							$ap->save_throwable();
						}

						$total_validated++;
					}
				}

				if($total_validated)
				{
					status::success('Total %s towns validated.', true, [$total_validated]);
				}
			}
			catch(Exception $e)
			{
				status::error('Problem occured.', $e);
				$this->redirect('validate_all');
			}
		}		

		if(!count($unverified))
		{
			status::success('All towns validated.');
			$this->redirect('show_all');
		}
		else
		{
			status::warning('Total %s towns remains to validate.', TRUE, [count($unverified)]);
		}

		foreach($unverified as $town)
		{
			$name = $town->town;
			$name .= $town->quarter ? '-' . $town->quarter : '';
			$name .= ' ' . $town->zip_code;

			$form->group($name);

			$form->input('town_' . $town->id)
				->label('town')
				->rules('required')
				->class('whisper')
				->value($town->town);

			$form->input('district_' . $town->id)
				->label('district')
				->value($town->quarter);

			$form->input('zip_code_' . $town->id)
				->label('zip code')
				->rules('required')
				->value($town->zip_code);

			$form->dropdown('country_' . $town->id)
				->label('Country')
				->rules('required')
				->options(ORM::factory('country')->where('enabled', 1)->select_list('id', 'country_name'))
				->value(Settings::get('default_country'));
		}

		$form->submit('Verify');

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
			->link('towns/show_all', 'Towns',
					$this->acl_check_view('Address_points_Controller', 'town'))
			->text('Verify towns');


		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = __('Verify towns');
		$view->content = new View('form');
		$view->content->headline = __('Verify towns');
		$view->content->form = $form->html();
		$view->render(TRUE);

	}

	/**
	 * Function adds new town.
	 *
	 * @author Michal Kliment
	 */
	public function add()
	{
		// access control
		if (!$this->acl_check_new('Address_points_Controller', 'town'))
			Controller::error(ACCESS);

		// creates new form
		$form = new Forge();

		$form->input('town')
				->label(__('Town') . ':')
				->rules('required|length[1,50]')
				->callback(array($this, 'check_town'));

		$form->input('quarter')
				->label(__('Quarter') . ':')
				->rules('length[1,50]');

		$form->input('zip_code')
				->label(__('Zip code') . ':')
				->rules('required|length[5,5]|valid_numeric');

		$form->input('post_office')
				->label('Post office')
				->rules('required');

		$form->input('town_code')
				->label('Town code')
				->rules('length[1,50]|valid_numeric');

		$form->submit('Add');

		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();

			$town = new Town_Model();

			try
			{
					$town->transaction_start();

					$town->town = $form_data["town"];
					$town->quarter = $form_data["quarter"];
					$town->zip_code = $form_data["zip_code"];
					$town->post_office = $form_data["post_office"];
					$town->town_code = $form_data["town_code"];

					$town->save_throwable();

					$town->transaction_commit();
					status::success('Town has been successfully added.');

					$this->redirect('show', $town->id);
			}
			catch (Exception $e)
			{
					$town->transaction_rollback();
					status::error('Error - cannot add town.');

					$this->redirect('show_all');
			}
		}
		else
		{
			// breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
					->link('towns/show_all', 'Towns',
							$this->acl_check_view('Address_points_Controller', 'town'))
					->text('Add new town');


			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->title = __('Add new town');
			$view->town = isset($town) && $town->id ? $town : NULL;
			$view->content = new View('form');
			$view->content->headline = __('Add new town');
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Function edits town.
	 *
	 * @author Michal Kliment
	 * @param integer $town_id id of town to edit
	 */
	public function edit($town_id = NULL)
	{
		// no parameter
		if (!$town_id)
			Controller::warning(PARAMETER);

		$town = new Town_Model($town_id);

		// record doesn't exist
		if (!$town->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_edit('Address_points_Controller', 'town'))
			Controller::error(ACCESS);

		// saving for callback function
		$this->town_id = $town_id;

		// creates new form
		$form = new Forge();

		$form->input('town')
				->label(__('Town') . ':')
				->rules('required|length[1,50]')
				->value($town->town);

		$form->input('quarter')
				->label(__('Quarter') . ':')
				->rules('length[1,50]')
				->value($town->quarter);

		$form->input('zip_code')
				->label(__('Zip code') . ':')
				->rules('required|length[5,5]|valid_numeric')
				->value($town->zip_code);

		$form->input('post_office')
				->label('Post office')
				->value($town->post_office)
				->rules('required');

		$form->input('town_code')
				->label('Town code')
				->rules('length[1,50]|valid_numeric')
				->value($town->town_code);

		$form->submit('Edit');

		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();

			try
			{
					$town->transaction_start();

					$town->town = $form_data["town"];
					$town->quarter = $form_data["quarter"];
					$town->zip_code = $form_data["zip_code"];
					$town->post_office = $form_data["post_office"];
					$town->town_code = $form_data["town_code"];

					$town->save_throwable();

					$town->transaction_commit();
					status::success('Town has been successfully updated.');
			}
			catch (Exception $e)
			{
					$town->transaction_rollback();
					status::error('Error - cannot update town.');
			}

			$this->redirect('show', $town->id);
		}

		$name = $town->town;
		$name .= ( $town->quarter != '') ? ' - ' . $town->quarter : '';
		$name .= ', ' . $town->zip_code;

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('towns/show_all', 'Towns',
						$this->acl_check_view('Address_points_Controller', 'town'))
				->disable_translation()
				->link('towns/show/' . $town->id, $name,
						$this->acl_check_view('Address_points_Controller', 'town'))
				->enable_translation()
				->text('Edit');

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = __('Edit town');
		$view->content = new View('form');
		$view->content->headline = __('Editing of town');
		$view->content->form = $form->html();
		$view->render(TRUE);
	}

	/**
	 * Function deletes town.
	 *
	 * @author Michal Kliment
	 * @param integer $town_id id of town to delete
	 */
	public function delete($town_id = NULL)
	{
		// no parameter
		if (!$town_id)
			Controller::warning(PARAMETER);

		$town = new Town_Model($town_id);

		// record doesn't exist
		if (!$town->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_delete('Address_points_Controller', 'town'))
			Controller::error(ACCESS);

		$address_points = $town->address_points;

		if (count($address_points) == 0)
		{
			if ($town->delete())
			{
				status::success('Town has been successfully deleted.');
			}
			else
			{
				status::error('Error - cant delete town.');
			}
		}
		else
		{
			status::warning('At least one address point uses this town.');
		}

		url::redirect('towns/show_all');
	}

	/**
	 * Function checks if town already exist.
	 *
	 * @author Michal Kliment
	 * @param object $input
	 */
	public function check_town($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$town = $this->input->post('town');

		if (($quarter = $this->input->post('quarter')) == '')
			$quarter = NULL;

		$zip_code = $this->input->post('zip_code');

		$town_model = new Town_Model();

		$towns_count = $town_model->where(array
		(
			'town' => $town,
			'quarter' => $quarter,
			'zip_code' => $zip_code,
			'id <>' => $this->town_id
		))->count_all();

		if ($towns_count)
		{
			$input->add_error('required', __('Town already exists.'));
		}
	}

}
