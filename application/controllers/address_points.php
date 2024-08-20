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

	const METHOD_OSM_NOMINATIM = 1;
	
	const STREET_NUMBER_MATCH_REGEX = '/((ev\.č\.)?[1-9][0-9]*(\/[1-9][0-9]*[a-zA-Z]*)*)$/m';
	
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
			'zip_code', 'gps', 'items_count'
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
		
		/*$grid->add_new_button(
				'address_points/import',
				__('Import addresses')
		);*/

		$grid->order_field('id')
				->label('ID');
		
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
		) + ORM::factory('member')->select_list_grouped();
		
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

		if ($ap->gps != NULL)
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
	
		// Get photos
		$photos = $ap->get_photos_by_address_point($ap->id);
		
		$contact_model = new Contact_Model();

		$contacts = $contact_model->find_all_address_point_contacts($ap->id);

		$contacts_grid = new Grid('contacts', null, array
		(
			'separator'		   		=> '<br />',
			'use_paginator'	   		=> false,
			'use_selector'	   		=> false,
			'total_items'			=> count($contacts)
		));

		$contacts_grid->field('id');

		$contacts_grid->field('type_name');

		$contacts_grid->field('value');

		$contacts_grid->field('comment');

		$actions = $contacts_grid->grouped_action_field();

		if ($this->acl_check_edit('Address_points_contacts_Controller', 'comments'))
		{
			$actions->add_action('id')
					->icon_action('comment_add')
					->label('Edit comment')
					->class('popup_link')
					->url('address_points_contacts/edit_comment/'. $address_point_id);
		}

		if ($this->acl_check_edit('Email_queues_Controller', 'email_queue'))
		{
			$actions->add_conditional_action('id')
					->condition('is_contact_email')
					->icon_action('write_email')
					->class('popup_link')
					->url('email/send');
		}

		if ($this->acl_check_edit('Sms_Controller', 'sms'))
		{
			$actions->add_conditional_action('value')
					->condition('is_contact_phone')
					->icon_action('send_sms')
					->class('popup_link')
					->url('sms/send');
		}

		if ($this->acl_check_edit('Address_points_contacts_Controller', 'comments'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->class('popup_link')
					->url('address_points_contacts/edit/'. $address_point_id);
		}


		if ($this->acl_check_delete('Address_points_contacts_Controller', 'comments'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->class('delete_link')
					->url('address_points_contacts/delete/' . $address_point_id);
		}

		$contacts_grid->datasource($contacts);

		// Tickets
		$show_tickets_grid = $this->acl_check_view('Ticket_system_Controller', 'ticket')
				&& Settings::get('ticket_system_enabled');

		if($show_tickets_grid)
		{
			$ticket_model = new Ticket_Model();
			
			//Get all member's tickets
			$tickets = $ticket_model->get_tickets_by_address_point($ap->id, 5);
			
			$tickets_total = $ticket_model->count_tickets_by_address_point($ap->id);
			
			$tickets_grid = new Grid('members', NULL, array
			(
				'separator'		   		=> '<br /><br />',
				'use_paginator'	   		=> false,
				'use_selector'	   		=> false,
				'total_items'			=> $tickets_total	
			));
			
			$tickets_grid->add_new_button(
						'ticket_system/show_by_address_point/'. $ap->id,
						__('Show all tickets'),
						array
						(
							'title' => __('Show all tickets'),
							'class' => 'popup_link'
						)
				);

			if ($this->acl_check_new('Ticket_system_Controller', 'ticket'))
			{
				$tickets_grid->add_new_button(
						'ticket_system/add/'. $ap->id . '/' . Ticket_system_Controller::T_ADDRESS_POINT,
						__('Add new ticket'),
						array
						(
							'title' => __('Add new ticket'),
							'class' => 'popup_link'
						)
				);
			}

			$tickets_grid->order_field('id')
					->label('ID');

			$tickets_grid->order_callback_field('create_date')
				->label('Created')
				->callback('callback::datetime');
			
			$tickets_grid->order_callback_field('type')
				->label('Type')
				->callback('callback::ticket_type_field');
			
			$tickets_grid->order_callback_field('comment')
				->label('Comment')
				->callback('callback::limited_text');
			
			$tickets_grid->order_callback_field('state')
				->label('Status')
				->callback('callback::ticket_state_field');

			$tickets_grid->order_callback_field('member_id')
				->label('Member')
				->callback('callback::member_field');

			$tickets_grid->order_callback_field('user_id')
				->label('Added by')
				->callback('callback::user_field');
			
			// action fields
			$actions = $tickets_grid->grouped_action_field();
			
			$actions->add_action('id')
				->icon_action('show')
				->url('ticket_system/show')
				->label(__('Show ticket'))
				->class("popup_link");
			
			if($this->acl_check_edit('Ticket_system_Controller', 'ticket'))
			{
				$actions->add_action('id')
					->icon_action('edit')
					->url('ticket_system/edit')
					->label('Edit ticket');

				$actions->add_action('id')
					->icon_action('transfer')
					->url('ticket_system/change_ticket_state')
					->label('Change state')
					->class("popup_link");
			}
			
			$tickets_grid->datasource($tickets);
		}
		
		$enum_type_model = new Enum_type_Model();
	
		// Get photos
		$photos = $ap->get_photos_by_address_point($ap->id);

		// check access rights
		$photos_array = array();
		if (!$this->acl_check_view('Files_Controller', 'files'))
		{
			foreach ($photos as $photo)
			{
				if (Files_Controller::file_acl_check_view($photo->id))
				{
					$photos_array[] = $photo;
				}
			}
		}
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
		$view->mapycz_enabled = TRUE;
		$view->content = new View('address_points/show');
		$view->content->address_point = $ap;
		$view->content->ticket_grid = $show_tickets_grid ? $tickets_grid : '';
		$view->content->show_ticket_grid = $show_tickets_grid;
		$view->content->members_grid = $members_grid;
		$view->content->devices_grid = $devices_grid;
		$view->content->photos = $photos_array;
		$view->content->gps = $gps;
		$view->content->gpsx = !empty($gps) ? $gps_result->gpsx : '';
		$view->content->gpsy = !empty($gps) ? $gps_result->gpsy : '';
        $view->content->lang = Config::get('lang');
		$view->content->contacts = $contacts;
		$view->content->contacts_grid = $contacts_grid;
		$view->render(TRUE);
	}
	
	/**
	 * Adds new photo to given photo
	 * 
	 * @param integer $address_point_id
	 * 
	 * @author Filip Miskarik
	 */
	public function add_photo($address_point_id)
	{
		$ap = new Address_point_Model($address_point_id);
		$title = __('Add new photo of address point');

		$directory = '';

		if (File_Model::check_path($address_point_id, 'address_points_photos'))
		{
			$directory = 'address_points_photos/' . $address_point_id . '/';
		}
		else
		{
			status::error('Permission denied');
			$this->redirect('address_points/show/' . $address_point_id);
		}

		if (!File_categories_Controller::file_cat_acl_check_edit(File_category_Model::T_DEVICE_PHOTOS))
		{
			Controller::error(ACCESS);
		}

		$form = new Forge();

		$form->set_attr('class', 'form nopopup');

		$form->group('Basic data');

		$form->input('name')
				->rules('required|length[0,200]');

		$form->input('comment')
				->rules('length[0,200]');

		$form->upload('file')
				->rules('required')
				->directory(Config::get('files_basepath') . $directory)
				->rules('allow[png,jpg,bmp,gif]');

		$form->submit('Upload');

		if ($form->validate())
		{
			$form_data = $form->as_array();
			try
			{
				$ap->transaction_start();
				$file = new File_Model();

				$file_name = text::cs_utf2ascii($form_data['name']);

				$suffix = '.' . pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);

				$iterator = 1;
				$file_append = '';
				do
				{
					$exists = $file->file_path_exists($directory . $file_name . $file_append . $suffix);

					if($exists)
					{
						$file_append = '('. $iterator . ')';
					}

					$iterator++;
				}
				while ($exists);

				$file_name = $file_name . $file_append;

				$file_path = Config::get('files_basepath') . $directory . $_FILES['file']['name'];

				$new_file_path = Config::get('files_basepath') . $directory . $file_name . $suffix;

				$newWidth = 120;
				$info = getimagesize(Config::get('files_basepath') . $directory . $_FILES["file"]["name"]);
				$mime = $info['mime'];

				if ($info['1'] != 0)
				{
					$newHeight = round(120 * $info['1'] / $info['0']);
				}
				else
				{
					throw new Exception('Unable to create thumbnail');
				}

				switch ($mime)
				{
					case 'image/jpeg':
						$image_create_func = 'imagecreatefromjpeg';
						$image_save_func = 'imagejpeg';
						$new_image_ext = 'jpg';
						break;

					case 'image/png':
						$image_create_func = 'imagecreatefrompng';
						$image_save_func = 'imagepng';
						$new_image_ext = 'png';
						break;

					case 'image/gif':
						$image_create_func = 'imagecreatefromgif';
						$image_save_func = 'imagegif';
						$new_image_ext = 'gif';
						break;

					default:
						throw new Exception('Unknown image type.');
				}

				$img = $image_create_func(Config::get('files_basepath') . $directory . $_FILES["file"]["name"]);
				list($width, $height) = getimagesize(Config::get('files_basepath') . $directory . $_FILES["file"]["name"]);

				$newHeight = ($height / $width) * $newWidth;
				$tmp = imagecreatetruecolor($newWidth, $newHeight);
				imagecopyresampled($tmp, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

				$image_save_func($tmp, Config::get('files_basepath') . $directory . $file_name . '_thumbnail' . $suffix);

				$new_file_thumbnail_path = Config::get('files_basepath') . $directory . $file_name . '_thumbnail' . $suffix;

				if (!(file_exists($file_path) && rename($file_path, $new_file_path)))
				{
					throw new Exception('Error with saving file.');
				}

				$file_thumbnail = new File_Model();
				$file_thumbnail->comment = $form_data['comment'];
				$file_thumbnail->mime = $_FILES['file']['type'];
				$file_thumbnail->path = $directory . $file_name . '_thumbnail' . $suffix;
				$file_thumbnail->name = $file_name . '_thumbnail' . $suffix;
				$file_thumbnail->size = filesize($new_file_thumbnail_path);
				$file_thumbnail->hash = sha1_file($new_file_thumbnail_path, true);
				$file_thumbnail->created = date("Y-m-d H:i:s");
				$file_thumbnail->creator_id = $_SESSION['user_id'];
				$file_thumbnail->file_category_id = File_category_Model::T_IMAGE_THUMBNAILS;

				$file_thumbnail->save_throwable();


				$file->comment = $form_data['comment'];
				$file->mime = $_FILES['file']['type'];
				$file->file_id = $file_thumbnail->id;
				$file->path = $directory . $file_name . $suffix;
				$file->name = $file_name . $suffix;
				$file->size = $_FILES['file']['size'];
				$file->hash = sha1_file($new_file_path, true);
				$file->created = date("Y-m-d H:i:s");
				$file->creator_id = $_SESSION['user_id'];
				$file->file_category_id = File_category_Model::T_DEVICE_PHOTOS;

				$file->save_throwable();
				
				$ap->add($file);	

				$ap->save_throwable();
				
				$ap->transaction_commit();

				status::success('Photo has been successfully added');
			}
			catch (Exception $e)
			{
				$ap->transaction_rollback();
				status::error($e->getMessage());
			}
			url::redirect('address_points/show/' . $ap->id);

		}

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('address_points/show_all', 'Address points',
						$this->acl_check_view(get_class($this), 'address_point'))
				->disable_translation()
				->link('address_points/show/' . $ap->id, $ap->__toString(),
						$this->acl_check_view(get_class($this), 'address_point'))
				->enable_translation()
				->text('Add photo')
				->html();

		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->headline = $title;
		$view->content->form = $form;
		$view->render(TRUE);
	}

	/**
	 * Function for edit comment and name of photo
	 * 
	 * @param integer $file_id
	 * 
	 * @author Filip Miskarik
	 */
	public function edit_photo($file_id, $thumbnail_id, $address_point_id)
	{
		$ap = new Address_point_Model($address_point_id);
		
		$file_model = new File_Model();

		if (!$file_id)
		{
			Controller::warning(PARAMETER);
		}

		$file = new File_Model($file_id);
		$thumbnail = new File_Model($thumbnail_id);

		// file doesn't exist
		if (!$file->id)
		{
			Controller::error(RECORD);
		}

		if (!File_categories_Controller::file_cat_acl_check_edit(File_category_Model::T_DEVICE_PHOTOS) && !Files_Controller::file_acl_check_edit($file->id))
		{
			Controller::error(ACCESS);
		}

		$file_name = substr($file->name, 0, -4);
		$file_suffix = substr($file->name, -4);

		$form = new Forge();

		$form->set_attr('class', 'form nopopup');

		$form->group('Basic data');

		$form->input('name')
				->rules('required|length[0,200]')
				->value($file_name);

		$form->input('comment')
				->rules('length[0,200]')
				->value($file->comment);

		$form->submit('Save');

		if ($form->validate())
		{
			$form_data = $form->as_array();
			try
			{
				$file_model->transaction_start();

				$old_path = $file->path;
				$old_thumb_path = $thumbnail->path;

				$temp_path = substr($file->path, 0, strrpos($file->path, '/'));
				$temp_thumb_path = substr($thumbnail->path, 0, strrpos($thumbnail->path, '/'));
				
				$path_info = pathinfo($file->path);
				$suffix = $path_info['extension'];

				$iterator = 1;
				$file_append = '';
				do
				{
					$exists = $file->file_path_exists($temp_path . '/' . $form_data['name'] . $file_append . '.' . $suffix);
					if($exists)
					{
						$file_append = '('. $iterator . ')';
					}

					$iterator++;
				}
				while ($exists);
				
				$file_name = $form_data['name'] . $file_append;
				
				$file->name = $file_name . $file_suffix;
				$file->comment = $form_data['comment'];
				$file->path = $temp_path . '/' . $file_name . $file_suffix;

				echo Config::get('files_basepath') . $old_path . '<br>';
				echo Config::get('files_basepath') . $file->path;
				
				if (!(file_exists(Config::get('files_basepath') . $old_path) && rename(Config::get('files_basepath') . $old_path, Config::get('files_basepath') . $file->path)))
				{
					throw new Exception('Error with saving file.');
				}
				
				$file->save_throwable();

				$thumbnail->name = $file_name . '_thumbnail' . $file_suffix;
				$thumbnail->path = $temp_thumb_path . '/' . $file_name . '_thumbnail' . '.' . $suffix;
				$thumbnail->save_throwable();

				if (!(file_exists(Config::get('files_basepath') . $old_thumb_path) && rename(Config::get('files_basepath') . $old_thumb_path, Config::get('files_basepath') . $thumbnail->path)))
				{
					throw new Exception('Error with saving file.');
				}

				$file_model->transaction_commit();

				status::success('Photo has been successfully edited');
			}
			catch (Exception $ex)
			{
				status::error('Error ocurred during editing photo detail.');
				$this->redirect('address_points/show' . $ap->id);
			}

			url::redirect('address_points/show/' . $ap->id);
		}
		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('address_points/show_all', 'Address points',
						$this->acl_check_view(get_class($this), 'address_point'))
				->disable_translation()
				->link('address_points/show/' . $ap->id, $ap->__toString(),
						$this->acl_check_view(get_class($this), 'address_point'))
				->enable_translation()
				->text('Edit photo')
				->html();

		$title = __('Editing photo informations') . " " . $file->name;
		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $breadcrumbs;
		$view->content = new View('form');
		$view->content->headline = $title;
		$view->content->form = $form;
		$view->render(TRUE);
	}

	/**
	 * Function deleting photo assigned to address point
	 * 
	 * @param integer $file_id
	 * 
	 * @author Filip Miskarik
	 */
	public function delete_photo($file_id, $thumbnail_id)
	{
		// bad parameter
		if (!$file_id)
		{
			Controller::warning(PARAMETER);
		}

		$file = new File_Model($file_id);

		$thumbnail = new File_Model($thumbnail_id);

		// file doesn't exist
		if (!$file->id)
		{
			Controller::error(RECORD);
		}

		if (!File_categories_Controller::file_cat_acl_check_edit(File_category_Model::T_DEVICE_PHOTOS) && !Files_Controller::file_acl_check_edit($file->id))
		{
			Controller::error(ACCESS);
		}

		$ap = $file->address_points->current();

		try
		{
			$file->transaction_start();

			$ap->remove($file);

			$ap->save_throwable();

			@unlink(Config::get('files_basepath') . $file->path);

			$thumbnail_file_path = substr_replace($file->path, '_thumbnail', strrpos($file->path, '.'), 0);

			@unlink(Config::get('files_basepath') . $thumbnail_file_path);

			$file->delete_throwable();
			$thumbnail->delete_throwable();

			$file->transaction_commit();

			status::success('photo has been successfully deleted');
		}
		catch (Exception $e)
		{
			$file->transaction_rollback();
			status::error('Error - Cannot delete photo.');
		}

		$this->redirect('address_points/show/', $ap->id);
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
		$form = new Forge('address_points/add/');
		
		$form->dropdown('country_id')
				->label('Country')
				->rules('required')
				->options($arr_countries)
				->selected(Settings::get('default_country'))
				->style('width:200px');

		$form->dropdown('town_id')
				->label('Town')
				->rules('required')
				->options($arr_towns)
				->style('width:200px');
		
		$form->dropdown('street_id')
				->label('Street')
				->options($arr_streets)
				->style('width:200px');
		
		$form->input('street_number')
				->rules('length[1,50]');
		
		$form->input('gpsx')
				->label(__('GPS').' X:&nbsp;'.help::hint('gps_coordinates'))
				->rules('gps');
		
		$form->input('gpsy')
				->label(__('GPS').' Y:&nbsp;'.help::hint('gps_coordinates'))
				->rules('gps');

		$form->submit('Add');

		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();

			$use_gps = !empty($form_data['gpsx']) && !empty($form_data['gpsy']);

			$address_point_model = new Address_point_Model();

			// check if address point just exist
			$address_point = $address_point_model->get_address_point(
					$form_data['country_id'], $form_data['town_id'], 
					$form_data['street_id'], $form_data['street_number'],
					$form_data['gpsx'], $form_data['gpsy']
			);

			$issaved = TRUE;

			// address point is already in database?
			if ($address_point->id)
			{
				// check if it is not same as origin
				status::warning('Address point already in database.');
				$issaved = FALSE;
			}
			else
			{
				// address point doesn't exist
				$issaved = $issaved && $address_point->save();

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
					$issaved = $issaved && $address_point->update_gps_coordinates(
							$address_point->id, $gpsx, $gpsy
					);
				}
			}

			// success
			if ($issaved)
			{
				status::success('Address point has been successfully added.');
				url::redirect('address_points/show/' . $address_point->id);
			}
		}

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('address_points/show_all', 'Address points',
						$this->acl_check_view(get_class($this), 'address_point'))
				->text('Add new')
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

		if ($ap->gps != NULL)
		{
		    $gps_result = $ap->get_gps_coordinates($ap->id);

		    if (! empty($gps_result))
		    {
				$gpsx = gps::real2degrees($gps_result->gpsx, false);
				$gpsy = gps::real2degrees($gps_result->gpsy, false);
		    }
		}

		// creates new form
		$form = new Forge('address_points/edit/'.$address_point_id);
		
		$form->input('name')
				->label(__('Name').': '.help::hint('address_point_name'))
				->value($ap->name);

		$form->dropdown('country_id')
				->label('Country')
				->options($arr_countries)
				->selected($ap->country_id)
				->disabled('disabled')
				->style('width:200px');
		
		$form->dropdown('street_id')
				->label('Street')
				->options($arr_streets)
				->selected($ap->street_id)
				->disabled('disabled')
				->style('width:200px');
		
		$form->input('street_number')
				->label('Street number')
				->value($ap->street_number)
				->disabled('disabled')
				->style('width:200px');
		
		$form->dropdown('town_id')
				->label('Town')
				->options($arr_towns)
				->selected($ap->town_id)
				->disabled('disabled')
				->style('width:200px');
		
		$form->input('gpsx')
				->label(__('GPS').' X:&nbsp;'.help::hint('gps_coordinates'))
				->rules('required|gps')
				->value($gpsx);
		
		$form->input('gpsy')
				->label(__('GPS').' Y:&nbsp;'.help::hint('gps_coordinates'))
				->rules('required|gps')
				->value($gpsy);
		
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

			// success
			if ($issaved && $ap->save())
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
			echo $address_point->gps;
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
		
		$data = self::get_geocode_from_nomanatim ($street, $street_number, $town, $country);

		if (!$data)
			return;

		/* return only precise GPS coordinates
		 *
		 * Valid location types: class=place
		 */
		if ($data[0]->class != "place")
			return;
		
		echo num::decimal_point($data[0]->lat)." ".num::decimal_point($data[0]->lon);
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
		
		if (empty($district))
		{
			$district = $town;
		}
		
		$match = array();
		
		if (preg_match(self::STREET_NUMBER_MATCH_REGEX, $street, $match))
		{
			// street
			$street = trim(preg_replace(self::STREET_NUMBER_MATCH_REGEX, '', $street));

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
				echo $address_point->gps;
				return;
			}
			
			// get address from address point server
			$result = self::get_geocode_from_address_point_server($street, $number, $town, $district, $zip, $country_id);
			if ($result !== FALSE)
			{
				echo $result;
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

			$data = self::get_geocode_from_nomanatim ($street, $number, $town, $country);

			if (!$data)
				return;

			/* return only precise GPS coordinates
			 *
			 * Valid location types: class=place
			 */
			if ($data[0]->class != "place")
				return;
			
			echo num::decimal_point($data[0]->lat)." ".num::decimal_point($data[0]->lon);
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
	private function get_geocode_from_nomanatim($street, $street_number, $town, $country)
	{
		$address = $street." ".$street_number.",".$town.",".$country;

		$opts = array(
			"http" => array(
				"method" => "GET",
				"header" => "Referer: " . url_lang::current() . "\r\n"
			)
		);

		$context = stream_context_create($opts);

		$URL = "http://nominatim.openstreetmap.org/?q=".urlencode($address)
				."&format=json&limit=1";

		$json = file_get_contents($URL, FALSE, $context);
		
		$data = json_decode($json);
		
		if (!$data ||
			!is_array($data) ||
			count($data) == 0 ||
			!is_object($data[0]) ||
			!isset($data[0]->lat) ||
			!isset($data[0]->lon))
		{
			return FALSE;
		}
		
		return $data;
	}
	
	/**
	 * Helper function to get geocode data from address point server
	 * 
	 * @param string $street 
	 * @param string $street_number 
	 * @param string $town 
	 * @param string $district 
	 * @param string $zip 
	 * @param integer $country 
	 * @return string
	 */
	public static function get_geocode_from_address_point_server($street, $street_number, $town, $district, $zip, $country)
	{
		if (self::is_address_point_server_active())
		{
			$curl = new Curl_HTTP_Client();
			$result = $curl->
				fetch_url(
							Settings::get('address_point_url').
							"?country=$country&town=".urlencode($town).
							'&street='.urlencode($street .' '. $street_number).
							'&zip='.urlencode($zip).
							'&district='.urlencode($district).
							"&mode=gps"
						);
			if ($curl->get_http_response_code() == 200 && $result !== FALSE)
			{
				return $result;
			}
			else
			{
				return FALSE;
			}
		}
		else
		{
			return FALSE;
		}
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
					self::METHOD_OSM_NOMINATIM => __('OSM Nominatim')
				));
		
		$form->submit('Update');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			// Google method
			switch ($form_data['method'])
			{
				case self::METHOD_OSM_NOMINATIM:
					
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
						
						// finds gps from Nominatim
						$data = self::get_geocode_from_nomanatim (
								$address_point->street,
								$address_point->street_number,
								$town,
								$address_point->country_name
						);
		
						if (!$data)
							continue;

						/* return only precise GPS coordinates
						 *
						 * Valid location types: class=place
						 */
						if ($data[0]->class != "place")
							continue;
						
						// updates GPS coords
						$address_point_model->update_gps_coordinates(
								$address_point->id,
								num::decimal_point($data[0]->lat),
								num::decimal_point($data[0]->lon)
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
	 * Generates address point input form
	 * 
	 * @author David Raška
	 * @param Forge $form
	 * @param Address_point_Model $address_point
	 * @param boolean $required
	 * @param string $prefix
	 */
	public static function create_address_point_form(&$form, $address_point = NULL, $required = TRUE, $prefix = NULL)
	{
		// countries
		$arr_countries = ORM::factory('country')->where('enabled', 1)->select_list('id', 'country_name');
		if ($address_point !== NULL)
		{
			$arr_countries = $arr_countries + ORM::factory('country')->where('id', $address_point->country_id)->select_list('id', 'country_name');
		}
		
		$named_address_points = array
		(
			NULL => '--- ' . __('Select named address point') . ' ---'
		) + ORM::factory('address_point')->where('name IS NOT NULL')->where('NAME NOT LIKE ""')->select_list('id', 'name');
		
		// streets
		// loads all streets if GET parametr with name 'street_id' exists.
		// otherwise it loads just streets for selected town (request #614)
		$arr_streets = array
		(
			NULL => '--- ' . __('Without street') . ' ---'
		);
		
		if ((array_key_exists('street_id', $_GET) && $prefix === NULL) || $address_point === NULL)
			$arr_streets += ORM::factory('street')->select_list('id', 'street');
		else 
			$arr_streets += $address_point->town->streets->select_list('id', 'street');
		
		// towns with zip code and quarter
		$arr_towns = array
		(
			NULL => '--- ' . __('Select town') . ' ---'
		) + ORM::factory('town')->select_list_with_quater();
		
		// gps
		$gpsx = '';
		$gpsy = '';

		if (!empty($address_point->gps))
		{
			$gps_result = $address_point->get_gps_coordinates($address_point->id);

			if (!empty($gps_result))
			{
				$gpsx = gps::real2degrees($gps_result->gpsx, false);
				$gpsy = gps::real2degrees($gps_result->gpsy, false);
			}
		}
		
		if ($prefix !== NULL)
		{
			$prefix .= "_";
		}
		
		$required = ($required ? 'required': '-required');
		
		$address_point_server_active = self::is_address_point_server_active();
		
		$form->dropdown($prefix.'named_address_point')
					->label('Named address point')
					->style('width:300px')
					->options($named_address_points)
					->selected(($address_point !== NULL ? $address_point->id : NULL));

		if (Controller::instance()->member_id !== 0 && Controller::instance()->acl_check_new('Address_points_Controller', 'invalid_address_point'))
		{
			$form->checkbox($prefix.'allow_invalid')
				->label('Allow invalid address point');
			
		}
		
		// If address database application is set show new form
		if ($address_point_server_active)
		{			
			$form->dropdown($prefix.'country_id')
					->label('Country')
					->rules($required)
					->options($arr_countries)
					->style('width:200px')
					->selected(($address_point !== NULL ? $address_point->country_id : Settings::get('default_country')));

			$form->input($prefix.'town')
				->label(__('Town').' - '.__('District'))
				->rules($required)
				->class('join1')
				->value(($address_point !== NULL ? $address_point->town->town : NULL));

			$form->input($prefix.'district')
				->class('join2')
				->value(($address_point !== NULL ? ($address_point->town->quarter !== NULL ? $address_point->town->quarter : $address_point->town->town) : NULL));

			$form->input($prefix.'street')
				->label('Street')
				->rules($required)
				->value(
				(
					$address_point !== NULL ?
						($address_point->street_id != NULL ?
							$address_point->street->street." ".$address_point->street_number :
							$address_point->street_number
						) :
						NULL
				));

			$form->input($prefix.'zip')
				->label('Zip code')
				->rules($required)
				->value(($address_point !== NULL ? $address_point->town->zip_code : NULL));
		}
		else
		{
			$form->dropdown($prefix.'town_id')
					->label('Town')
					->rules($required)
					->options($arr_towns)
					->selected(($address_point !== NULL ? $address_point->town_id : NULL))
					->style('width:200px')
					->add_button('towns');

			$form->dropdown($prefix.'street_id')
					->label('Street')
					->options($arr_streets)
					->selected(($address_point !== NULL ? $address_point->street_id : NULL))
					->style('width:200px')
					->add_button('streets');

			$form->input($prefix.'street_number')
					->label('Street number')
					->rules('length[1,50]')
					->value(($address_point !== NULL ? $address_point->street_number : NULL));

			$form->dropdown($prefix.'country_id')
					->label('Country')
					->rules($required)
					->options($arr_countries)
					->selected(($address_point !== NULL ? $address_point->country_id : Settings::get('default_country')))
					->style('width:200px');
		}
		
		$form->input($prefix.'gpsx')
				->label(__('GPS').'&nbsp;X:&nbsp;'.help::hint('gps_coordinates'))
				->rules('gps')
				->value($gpsx);

		$form->input($prefix.'gpsy')
				->label(__('GPS').'&nbsp;Y:&nbsp;'.help::hint('gps_coordinates'))
				->rules('gps')
				->value($gpsy);
	}
	
	/**
	 * Returns address point ID from strings
	 * Address point exist - returns ID
	 * Address point doesnt exist - creates it and returns ID
	 * 
	 * @param integer $country_id	Country ID
	 * @param string $town			Town
	 * @param string $town_quarter	Town quarter
	 * @param string $zip_code		ZIP code
	 * @param string $street		Street
	 * @param string $street_number	Street number
	 * @param string $gpsx			GPS X
	 * @param string $gpsy			GPS Y
	 * @throws Address_Point_Server_Not_Active_Exception 
	 * @throws InvalidArgumentException
	 * @throws Invalid_Address_Exception
	 * @throws Duplicate_Town_Database_Exception
	 * @throws Duplicate_Street_Database_Exception
	 * @throws Kohana_Database_Exception
	 * @return integer				Address point ID
	 */
	private static function get_address_point_from_string($country_id, $town, $town_quarter, $zip_code,
															$street, $gpsx, $gpsy, $allow_invalid)
	{
		if (!self::is_address_point_server_active())
		{
			throw new Address_Point_Server_Not_Active_Exception();
		}
		
		$match = array();
		
		if (!$allow_invalid)
		{
			if (!preg_match(self::STREET_NUMBER_MATCH_REGEX, $street, $match))
			{
				throw new InvalidArgumentException();
			}
			
			if (!self::is_address_point_valid(
						$country_id,
						$town,
						$town_quarter,
						$street,
						$zip_code
					))
			{
				throw new Invalid_Address_Exception();
			}
		}
		else
		{
			preg_match(self::STREET_NUMBER_MATCH_REGEX, $street, $match);
		}
		
		$street = trim(preg_replace(self::STREET_NUMBER_MATCH_REGEX, '', $street));
		if (count($match) == 0)
		{
			$number = NULL;
		}
		else
		{
			$number = $match[0];
		}
		
		// gps
		$gpsx = NULL;
		$gpsy = NULL;

		if (!empty($gpsx_param) && !empty($gpsy_param))
		{
			$gpsx = doubleval($gpsx_param);
			$gpsy = doubleval($gpsy_param);

			if (gps::is_valid_degrees_coordinate($gpsx_param))
			{
				$gpsx = gps::degrees2real($gpsx_param);
			}

			if (gps::is_valid_degrees_coordinate($gpsy_param))
			{
				$gpsy = gps::degrees2real($gpsy_param);
			}
		}
		
		$address_point_model = new Address_point_Model();
		
		$t = new Town_Model();
		$s = new Street_Model();
		$t_id = $t->get_town($zip_code, $town, $town_quarter);
		
		if ($t_id === NULL)
		{
			throw new Duplicate_Town_Database_Exception("$town - $town_quarter - $zip_code");
		}
		
		$s_id = NULL;
		if (!empty($street))
		{
			$s_id = $s->get_street($street, $t_id->id);
			
			if ($s_id === NULL)
			{
				throw new Duplicate_Street_Database_Exception("$town - $street");
			}
		}

		$address_point = $address_point_model->get_address_point($country_id, $t_id->id, $s_id->id, $number,
				$gpsx, $gpsy);
		
		// add address point if there is no such
		if (!$address_point->id)
		{
			$address_point->save_throwable();
		}

		// add GPS
		if (!empty($gpsx) && !empty($gpsy))
		{ // save
			$address_point->update_gps_coordinates(
					$address_point->id, $gpsx, $gpsy
			);
		}
		else
		{ // delete gps
			$address_point->gps = '';
			$address_point->save_throwable();
		}
		
		return $address_point->id;
	}
	
	/**
	 * Returns address point ID from IDs
	 * Address point exist - returns ID
	 * Address point doesnt exist - creates it and returns ID
	 * 
	 * @param integer $country_id	Country ID
	 * @param integer $town_id		Town ID
	 * @param integer $street_id	Street ID
	 * @param string $street_number Street number
	 * @param string $gpsx_param	GPS X
	 * @param string $gpsy_param	GPS Y
	 * @throws InvalidArgumentException
	 * @throws Kohana_Database_Exception
	 * @return integer				Address point ID
	 */
	private static function get_address_point_from_id($country_id, $town_id, $street_id, $street_number, $gpsx_param, $gpsy_param, $allow_invalid)
	{
		// gps
		$gpsx = NULL;
		$gpsy = NULL;
		
		if (!$allow_invalid)
		{
			if (!preg_match(self::STREET_NUMBER_MATCH_REGEX, $street_number))
			{
				throw new InvalidArgumentException("Invalid address point");
			}		
		}

		if (!empty($gpsx_param) && !empty($gpsy_param))
		{
			$gpsx = doubleval($gpsx_param);
			$gpsy = doubleval($gpsy_param);

			if (gps::is_valid_degrees_coordinate($gpsx_param))
			{
				$gpsx = gps::degrees2real($gpsx_param);
			}

			if (gps::is_valid_degrees_coordinate($gpsy_param))
			{
				$gpsy = gps::degrees2real($gpsy_param);
			}
		}
	
		$address_point_model = new Address_point_Model();
		
		$address_point = $address_point_model->get_address_point(
			$country_id, $town_id, $street_id, $street_number,
			$gpsx, $gpsy
		);

		// add address point if there is no such
		if (!$address_point->id)
		{
			$address_point->save_throwable();
		}

		// add GPS
		if (!empty($gpsx) && !empty($gpsy))
		{ // save
			$address_point->update_gps_coordinates(
				$address_point->id, $gpsx, $gpsy
			);
		}
		else
		{ // delete gps
			$address_point->gps = '';
			$address_point->save_throwable();
		}
	
		return $address_point->id;
	}
	
	/**
	 * Returns address point ID from received form POST data
	 * Address point exist - returns ID
	 * Address point doesnt exist - creates it and returns ID
	 * 
	 * @author David Ra�ka
	 * @param array $form_data 
	 * @param string $prefix
	 * @return integer Address point ID
	 */
	public static function get_address_point_from_form($form_data, $prefix = NULL)
	{
		if ($prefix !== NULL)
		{
			$prefix .= "_";
		}
		
		$address_point_server_active = self::is_address_point_server_active();
		
		$allow_invalid = (Controller::instance()->acl_check_new('Address_points_Controller', 'invalid_address_point') && 
			isset($form_data[$prefix.'allow_invalid']) &&
			$form_data[$prefix.'allow_invalid'] == "1"
		);
		
		if ($address_point_server_active)
		{
			return self::get_address_point_from_string($form_data[$prefix.'country_id'], $form_data[$prefix.'town'],
														$form_data[$prefix.'district'], $form_data[$prefix.'zip'],
														$form_data[$prefix.'street'], $form_data[$prefix.'gpsx'], $form_data[$prefix.'gpsy'],
														$allow_invalid);
		}
		else
		{
			return self::get_address_point_from_id($form_data[$prefix.'country_id'], $form_data[$prefix.'town_id'],
													$form_data[$prefix.'street_id'], $form_data[$prefix.'street_number'],
													$form_data[$prefix.'gpsx'], $form_data[$prefix.'gpsy'], $allow_invalid);
		}
	}
}

class Invalid_Address_Exception extends Exception {}

class Duplicate_Town_Database_Exception extends Exception {}

class Duplicate_Street_Database_Exception extends Exception {}

class Address_Point_Server_Not_Active_Exception extends Exception {}