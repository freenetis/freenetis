<?php

use Mpdf\Tag\Address;

defined('SYSPATH') or die('No direct script access.');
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
 * PHP8.1-tested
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
		
		$grid->add_new_button(
				'address_points/autocomplete_gps',
				__('Automatically fill in GPS coordinates')
		);

		$grid->order_field('id')
				->label('ID');
		
		$grid->order_field('name');
		
		$grid->order_field('country_name')
				->label('Country');
		
		$grid->order_field('street');
		
		$grid->order_field('street_number');
		
		$grid->order_field('town');
		
		$grid->order_field('quarter');
		
		$grid->order_field('zip_code')
			->label('Zip code');
		
		$grid->order_callback_field('gps')
				->callback('callback::gps_field')
				->label('GPS coordinates');
		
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
				->options(whisper::from_list($members, $member_id))
				->search_options(
						'json/address_point_member_options', 2,
						__('Search member by name or id')
				)
				->selected($member_id)
				->submit_on_change();
		
		$form->submit('submit');
		
		if ($form->validate() && !isset($_POST['record_per_page']))
		{
			$this->redirect_json_aware('address_points/show_all/'.$form->member_id->value);
		}
		
		// view
		$view = new View('main');
		$view->breadcrumbs = __('Address points');
		$view->title = __('List of all address points');
		$view->content = new View('show_all');
		$view->content->submenu = $links;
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
							'title' => __('Show all tickets')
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
					
			$tickets_grid->order_callback_field('state')
					->label('Status')
					->callback('callback::ticket_state_field')
					->modal('ticket_system/change_ticket_state', 'id', __('Change ticket state'));

			$tickets_grid->order_callback_field('type')
					->label('Type')
					->callback('callback::ticket_type_field');
	
			$tickets_grid->order_callback_field('comment')
					->label('Subject/comment')
					->callback('callback::ticket_comment_title');
					
			$tickets_grid->order_callback_field('member_id')
					->label('Member')
					->callback('callback::member_field');
					
			$tickets_grid->order_callback_field('user_id')
					->label('Added by')
					->callback('callback::user_field');
					
			$tickets_grid->order_callback_field('create_date')
				->label('Created')
				->callback('callback::datetime', 'user_friendly');
			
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

		// keys
		$show_keys_grid = $this->acl_check_view('Keys_Controller', 'keys')
				&& Settings::get('keys_enabled');

		if($show_keys_grid)
		{
			$key_model = new Key_Model();
			
			// get all keys for address point
			$keys = $key_model->get_keys_by_address_point($ap->id);
			
			$keys_grid = new Grid('members', NULL, array
			(
				'separator'		   		=> '<br /><br />',
				'use_paginator'	   		=> false,
				'use_selector'	   		=> false,
				'total_items'			=> count($keys)
			));

			if ($this->acl_check_new('Keys_Controller', 'keys'))
			{
				$keys_grid->add_new_button(
						'keys/add/'. $ap->id,
						__('Add new key'),
						array
						(
							'title' => __('Add new key'),
							'class' => 'popup_link'
						)
				);
			}

			$keys_grid->order_field('id')
                ->class("center")
                ->label('ID');

			$keys_grid->order_link_field('sequence_id')
					->link('sequences/show', 'sequence_name')
					->label('Sequence');

			$keys_grid->order_field('sequence_number')
					->class("center");

			$keys_grid->order_callback_field('name')
					->label('Key name');

			$keys_grid->order_callback_field('borrowed')
					->label('availability')
					->callback('callback::key_availability');

			$keys_grid->order_callback_field('note')
					->label('Comment')
					->callback('callback::limited_text');

			$keys_grid->order_callback_field('borrow_datetime')
					->label('Last borrow')
					->callback('callback::datetime');

			$keys_grid->order_callback_field('return_datetime')
					->label('Returned')
					->callback('callback::datetime');

			$keys_grid->order_callback_field('borrow_note')
					->label('Note');

			$keys_grid->order_link_field('user_id')
					->link('users/show', 'user_name')
					->label('Author');

			// action fields
			$actions = $keys_grid->grouped_action_field();

			$actions->add_action('id')
					->icon_action('show')
					->url('keys/show')
					->label(__('Show'));
			
			if ($this->acl_check_edit('Keys_Controller', 'keys'))
			{
				$actions->add_action('id')
					->icon_action('edit')
					->url('keys/edit')
					->label('Edit');

				$actions->add_conditional_action('id')
					->label('Borrow key')
					->icon_action('transfer')
					->url('keys/borrow')
					->condition('is_available_key')
					->class("popup_link");

				$actions->add_conditional_action('id')
					->label('Return key')
					->icon_action('activate')
					->url('keys/return')
					->condition('is_borrowed_key');
			}

			if ($this->acl_check_delete('Keys_Controller', 'keys'))
			{
				$actions->add_action('id')
					->icon_action('delete')
					->url('keys/delete')
					->class('delete_link');
			}
			
			$keys_grid->datasource($keys);
		}
		
		$contact_model = new Contact_Model();

		$contacts = $contact_model->find_all_address_point_contacts($ap->id);
		
		// Get photos
		$photos_array = self::visible_photos_of($ap);

		$contacts_grid = new Grid('contacts', null, array
		(
			'separator'		   		=> '<br />',
			'use_paginator'	   		=> false,
			'use_selector'	   		=> false,
			'total_items'			=> count($contacts)
		));

		$contacts_grid->field('id');

		$contacts_grid->field('type_name');

		if (Request::$accept_type == 'application/json')
		{
			$contacts_grid->callback_field('value')
					->callback('callback::contact_value');
		}
		else
		{
			$contacts_grid->field('value');
		}

		$contacts_grid->field('comment');

		$actions = $contacts_grid->grouped_action_field();

		if ($this->acl_check_edit('Address_points_contacts_Controller', 'comments'))
		{
			$actions->add_action('id')
					->icon_action('edit')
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
		$view->content->keys_grid = $show_keys_grid ? $keys_grid : '';
		$view->content->show_keys_grid = $show_keys_grid;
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

		// What the new frontend draws this page from (PAGE-11). The view
		// above reads none of it, so the legacy page is left as it was: it
		// prints its own heading, its own links and each grid by name.
		$ap_links = array();

		if ($this->acl_check_edit(get_class($this), 'address_point'))
		{
			$ap_links[] = $gps == ''
					? html::anchor(
							'address_points/edit/' . $ap->id, __('Fill in GPS')
					)
					: html::anchor(
							'address_points/edit/' . $ap->id, __('Edit'),
							array('title' => __('Edit'), 'class' => 'popup_link')
					);
		}

		if ($this->acl_check_delete(get_class($this), 'address_point'))
		{
			$ap_links[] = html::anchor(
					'address_points/delete/' . $ap->id, __('Delete'),
					array('class' => 'delete_link')
			);
		}

		$may_change_photos = File_categories_Controller::file_cat_acl_check_edit(
				File_category_Model::T_DEVICE_PHOTOS
		);

		$gallery = array();

		foreach ($photos_array as $photo)
		{
			$photo = (object) $photo;
			$caption = trim((string) $photo->comment);
			$photo_links = array();

			if ($may_change_photos || Files_Controller::file_acl_check_edit($photo->id))
			{
				$photo_links[] = html::anchor(
						'address_points/edit_photo/' . $photo->id . '/' .
						$photo->thumbnail_id . '/' . $ap->id,
						__('Edit'), array('class' => 'popup_link')
				);

				$photo_links[] = html::anchor(
						'address_points/delete_photo/' . $photo->id . '/' .
						$photo->thumbnail_id,
						__('Delete'), array('class' => 'delete_link')
				);
			}

			$gallery[] = array
			(
				'id'			=> $photo->id,
				'thumbnail_id'	=> $photo->thumbnail_id,
				'caption'		=> $caption === '' ? $photo->name : $caption,
				'links'			=> $photo_links
			);
		}

		$ap_data = self::get_address_point_data($ap);

		$view->content->headline = trim(__('Address point detail') . ' ' . $ap->name);
		$view->content->links = $ap_links;

		$ap_street = trim(
				(empty($ap->street->id) ? '' : $ap->street->street) . ' ' .
				$ap->street_number
		);

		$view->content->detail = array
		(
			'subtitle' => implode(', ', array_filter(array(
				$ap_street,
				$ap->town->town . ($ap->town->quarter ? ' - ' . $ap->town->quarter : ''),
				$ap->town->zip_code
			))),
			'sections' => array
			(
				array
				(
					'title'	=> __('Basic information'),
					'rows'	=> array
					(
						array('label' => __('ID'), 'value' => $ap->id),
						array(
							'label' => __('Country'),
							'value' => $ap->country->country_name
						),
						array(
							'label' => __('Town'),
							'value' => html::anchor(
									'towns/show/' . $ap->town->id, $ap->town->town
							)
						),
						array(
							'label'		=> __('Quarter'),
							'value'		=> html::anchor(
									'towns/show/' . $ap->town->id, $ap->town->quarter
							),
							'condition'	=> $ap->town->quarter != ''
						),
						array(
							'label' => __('ZIP code'),
							'value' => html::anchor(
									'towns/show/' . $ap->town->id, $ap->town->zip_code
							)
						),
						array(
							'label'		=> __('Street'),
							'value'		=> empty($ap->street->id) ? '' : html::anchor(
									'streets/show/' . $ap->street->id,
									$ap->street->street
							),
							'condition'	=> !empty($ap->street->id)
						),
						array(
							'label'		=> __('Street number'),
							'value'		=> $ap->street_number,
							'condition'	=> !empty($ap->street_number)
						),
						array(
							// gps::degrees() writes the degree and minute
							// marks as html entities.
							'label'		=> __('GPS'),
							'value'		=> $gps,
							'html'		=> TRUE,
							'condition'	=> !empty($gps)
						)
					)
				),
				array
				(
					'title'	=> __('Map'),
					'map'	=> array
					(
						'gpsx'		=> !empty($gps) ? $gps_result->gpsx : NULL,
						'gpsy'		=> !empty($gps) ? $gps_result->gpsy : NULL,
						'address'	=> trim(
								(isset($ap_data['address']) ? $ap_data['address'] : '') . ' ' .
								(isset($ap_data['town']) ? $ap_data['town'] : '') . ' ' .
								(isset($ap_data['country']) ? $ap_data['country'] : '')
						)
					)
				),
				// The legacy view prints the gallery under its grids, so this
				// one is drawn there too.
				array
				(
					'title'			=> __('Device photos on this address'),
					'below_tables'	=> TRUE,
					'links'			=> $may_change_photos ? array(html::anchor(
							'address_points/add_photo/' . $ap->id, __('Add photo'),
							array('title' => __('Add photo'), 'class' => 'popup_link')
					)) : array(),
					'gallery'		=> array('photos' => $gallery)
				)
			)
		);

		$tables = array('members' => $members_grid);
		$table_labels = array('members' => __('Members on this address'));

		if ($show_keys_grid)
		{
			$tables['keys'] = $keys_grid;
			$table_labels['keys'] = __('Keys for this address point');
		}

		$tables['contacts'] = $contacts_grid;
		$table_labels['contacts'] = __('Contacts');
		$tables['devices'] = $devices_grid;
		$table_labels['devices'] = __('Devices on this address');

		if ($show_tickets_grid)
		{
			$tables['tickets'] = $tickets_grid;
			$table_labels['tickets'] = __('Recent tickets on that address point');
		}

		$view->content->tables = $tables;
		$view->content->labels = $table_labels;
		// The legacy view prints "Add contact" above the contacts table; the
		// grid itself carries no such button, and giving it one would add it
		// to the legacy page as well, next to the anchor already there.
		$view->content->table_links = $this->acl_check_new(
				'Address_points_Controller', 'contact'
		) ? array('contacts' => array(html::anchor(
				'address_points_contacts/add/' . $ap->id, __('Add contact'),
				array('title' => __('Add contact'), 'class' => 'popup_link')
		))) : array();
		$view->render(TRUE);
	}

	/**
	 * Returns compact address point data (address, town, country, GPS
	 * coordinates and map query) for the given address point id, without
	 * the member/device/ticket listings that show() also loads.
	 *
	 * Used by frontend components that only need to render an address
	 * summary and a map (e.g. a universal address point card).
	 *
	 * @param integer $address_point_id
	 */
	/**
	 * The photos of an address point this user may see.
	 *
	 * The check used to read `if (!acl_check_view(...))`, which let the
	 * photos through only for a user who may *not* see files - so anyone with
	 * the blanket permission saw none at all, on a page whose whole lower
	 * half is the gallery. Blanket permission now means all of them, and
	 * without it the ones this user is allowed one by one (JS-09).
	 *
	 * @param Address_point_Model $ap
	 * @return array
	 */
	private static function visible_photos_of($ap)
	{
		$photos = $ap->get_photos_by_address_point($ap->id);

		if (Controller::instance()->acl_check_view('Files_Controller', 'files'))
		{
			return $photos->result_array(TRUE);
		}

		$visible = array();

		foreach ($photos as $photo)
		{
			if (Files_Controller::file_acl_check_view($photo->id))
			{
				$visible[] = $photo;
			}
		}

		return $visible;
	}

	public function show_summary($address_point_id = NULL)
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

		$data = self::get_address_point_data($ap);

		$view = new View('main');
		$view->content = new View('address_points/show_summary');
		$view->content->address_point_id = $ap->id;
		$view->content->name = isset($data['name']) ? $data['name'] : '';
		$view->content->address = isset($data['address']) ? $data['address'] : '';
		$view->content->town = isset($data['town']) ? $data['town'] : '';
		$view->content->town_name = isset($data['town_name']) ? $data['town_name'] : '';
		$view->content->zip_code = isset($data['zip_code']) ? $data['zip_code'] : '';
		$view->content->country = isset($data['country']) ? $data['country'] : '';
		$view->content->gps = isset($data['gps']) ? $data['gps'] : '';
		$view->content->gpsx = isset($data['gpsx']) ? $data['gpsx'] : '';
		$view->content->gpsy = isset($data['gpsy']) ? $data['gpsy'] : '';
		$view->content->map_query = isset($data['map_query']) ? $data['map_query'] : '';
		// The gallery the legacy page shows below the details; the new
		// frontend reads this page for its own (JS-09).
		$view->content->photos = array_map(function ($photo)
		{
			$photo = (object) $photo;
			$caption = trim((string) $photo->comment);

			return array
			(
				'id'			=> $photo->id,
				'thumbnail_id'	=> $photo->thumbnail_id,
				'caption'		=> $caption === '' ? $photo->name : $caption
			);
		}, self::visible_photos_of($ap));

		$map_query = $view->content->map_query;
		$full_address = trim(
				$view->content->address . ' ' . $view->content->town . ' ' .
				$view->content->country
		);

		$view->content->headline = $full_address;
		$view->title = $view->content->headline;
		$links = array();

		if ($map_query)
		{
			$links[] = html::anchor(
					'http://mapy.cz?q=' . urlencode($map_query) . '&z=18', __('Map')
			);
		}

		// The edit action, for the new frontend's quick preview (PAGE-11).
		if ($this->acl_check_edit(get_class($this), 'address_point'))
		{
			$links[] = html::anchor(
					'address_points/edit/' . $ap->id, __('Edit'),
					array('title' => __('Edit'), 'class' => 'popup_link')
			);
		}

		$view->content->links = $links;
		$view->content->detail = array
		(
			'sections' => array
			(
				array
				(
					'title'	=> __('Address'),
					'rows'	=> array
					(
						array('label' => __('Address'), 'value' => $full_address),
					)
				)
			)
		);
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
	 * Adds new photo to given photo
	 * 
	 * @param integer $address_point_id
	 * 
	 * @author Filip Miskarik
	 */
	public function add_photo($address_point_id = NULL)
	{
		// bad parameter
		if (!$address_point_id)
			Controller::warning(PARAMETER);
		
		$ap = new Address_point_Model($address_point_id);
		
		// address point doesn't exist
		if (!$ap->id)
			Controller::error(RECORD);
		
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

		$group_basic = $form->group('Basic data');

		$group_basic->input('name')
				->rules('required|length[0,200]');

		$group_basic->input('comment')
				->rules('length[0,200]');

		$group_basic->upload('file')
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

				$newHeight = intval($height / $width * $newWidth);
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
			$this->redirect_json_aware('address_points/show/' . $ap->id);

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
		// The new frontend draws this one itself: it takes several photos at
		// once and sends them here one after another, each under its own name,
		// which is all this action accepts at a time. The legacy view reads
		// none of this and prints the form as before.
		$view->content->form_renderer = 'address_point_photos';
		$view->render(TRUE);
	}
	
	/**
	 * Function for edit comment and name of photo
	 * 
	 * @param integer $file_id
	 * 
	 * @author Filip Miskarik
	 */
	public function edit_photo($file_id = NULL, $thumbnail_id = NULL, $address_point_id = NULL)
	{
		// bad parameter
		if (!$file_id || !$thumbnail_id || !$address_point_id)
			Controller::warning(PARAMETER);
		
		$ap = new Address_point_Model($address_point_id);
		
		// address point doesn't exist
		if (!$ap->id)
			Controller::error(RECORD);

		$file = new File_Model($file_id);
		
		// file doesn't exist
		if (!$file->id)
			Controller::error(RECORD);
		
		$thumbnail = new File_Model($thumbnail_id);
		
		// thumbnail doesn't exist
		if (!$thumbnail->id)
			Controller::error(RECORD);

		if (!File_categories_Controller::file_cat_acl_check_edit(File_category_Model::T_DEVICE_PHOTOS) && !Files_Controller::file_acl_check_edit($file->id))
		{
			Controller::error(ACCESS);
		}

		$file_name = pathinfo($file->name, PATHINFO_FILENAME);
		$file_suffix = '.' . pathinfo($file->name, PATHINFO_EXTENSION);

		$form = new Forge();

		$form->set_attr('class', 'form nopopup');

		$group_basic = $form->group('Basic data');

		$group_basic->input('name')
				->rules('required|length[0,200]')
				->value($file_name);

		$group_basic->input('comment')
				->rules('length[0,200]')
				->value($file->comment);

		$form->submit('Save');

		if ($form->validate())
		{
			$form_data = $form->as_array();
			try
			{
				$file->transaction_start();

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
					$new_path = $temp_path . '/' . $form_data['name'] . $file_append . '.' . $suffix;
					$exists = $new_path != $file->path && $file->file_path_exists($new_path);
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

				$file->transaction_commit();

				status::success('Photo has been successfully edited');
			}
			catch (Exception $ex)
			{
				$file->transaction_rollback();
				status::error('Error ocurred during editing photo detail.');
			}

			$this->redirect_json_aware('address_points/show/' . $ap->id);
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
	public function delete_photo($file_id = NULL, $thumbnail_id = NULL)
	{
		// bad parameter
		if (!$file_id || !$thumbnail_id)
			Controller::warning(PARAMETER);

		$file = new File_Model($file_id);

		// file doesn't exist
		if (!$file->id)
			Controller::error(RECORD);
		
		$thumbnail = new File_Model($thumbnail_id);
		
		// thumbnail doesn't exist
		if (!$thumbnail->id)
			Controller::error(RECORD);
		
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

		// creates new form
		$form = new Forge('address_points/add/');

		$group_basic = $form->group('Basic data');

		Address_points_Controller::create_address_point_form($group_basic);

		$form->submit('Add');

		// validation
		if($form->validate())
		{
			$form_data = $form->as_array();

			$address_point_model = new Address_point_Model();
			
			try
			{
				$address_point_model->transaction_start();

				$address_point_id = Address_points_Controller::get_address_point_from_form($form_data);

				$address_point_model->transaction_commit();
				status::success('Address point has been successfully added.');
				$this->redirect('show', $address_point_id);
			}
			catch (Exception $e)
			{
				$address_point_model->transaction_rollback();
				Log::add_exception($e);
				status::error('Address point has not been added.', $e);
				$this->redirect('show_all');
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

		$address_point = new Address_point_Model($address_point_id);

		// record doesn't exist
		if (!$address_point->id)
			Controller::error(RECORD);

		// access rights
		if (!$this->acl_check_edit(get_class($this),'address_point'))
			Controller::error(ACCESS);

		// creates new form
		$form = new Forge('address_points/edit/'.$address_point_id);
		
		$group_basic = $form->group('Basic data');

		Address_points_Controller::create_address_point_form($group_basic, $address_point);

		$form->submit('Edit');

		// validation
		if($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$address_point->transaction_start();

				$address_point_id = Address_points_Controller::get_address_point_from_form($form_data, NULL, $address_point);

				$address_point->transaction_commit();
				status::success('Address point has been successfully updated.');
			}
			catch (Exception $e)
			{
				$address_point->transaction_rollback();
				Log::add_exception($e);
				status::error('Address point has not been updated.', $e);
			}
			$this->redirect('show', $address_point_id);
		}
		else
		{
			// breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
					->link('address_points/show_all', 'Address points',
							$this->acl_check_view(get_class($this), 'address_point'))
					->disable_translation()
					->link('address_points/show/' . $address_point->id, $address_point->__toString(),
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
		$this->redirect_plain_for_legacy('address_points/show_all');
	}

	/**
	 * Sends a request to Nominatim and returns response
	 * - Geocoding is a best-effort convenience feature, so any failure to
	 *   reach Nominatim (offline, blocked, rate-limited, timed out, ...) must
	 *   not break the caller - an empty result is returned instead.
	 *
	 * @author Michal Kliment
	 * @param string $data
	 * @return array
	 */
	private static function send_nomanatim_request($data)
	{
		$opts = array(
			"http" => array(
				"method" => "GET",
				"header" => "Referer: " . url_lang::current() . "\r\n" .
							"User-Agent: FreenetIS / ". FREENETIS_VERSION,
				"timeout" => 5
			)
		);

		$context = stream_context_create($opts);

		$URL = "http://nominatim.openstreetmap.org/?q=".urlencode($data ?? "")
				."&format=json";

		// Suppressed on purpose - a failed/unreachable request must not throw
		// (this framework's error handler turns PHP warnings into exceptions).
		$json = @file_get_contents($URL, FALSE, $context);

		if ($json === FALSE)
		{
			return array();
		}

		$data = json_decode($json);

		return is_array($data) ? $data : array();
	}
	
	
	/**
	 * Finds geocode from Nominatim by given street, street_number, town, quarter, zip_code and country
	 * 
	 * @author Michal Kliment
	 * @param string $street
	 * @param string $street_number
	 * @param string $town
	 * @param string $quarter
	 * @param string $zip_code
	 * @param string $country
	 * @return stdClass|FALSE
	 */
	public static function get_geocode_from_nomanatim($street, $street_number, $town, $quarter, $zip_code, $country)
	{
		if ($street == $quarter)
			$address = $street." ".$street_number.",".$zip_code.",".$country;
		else
			$address = $street." ".$street_number.",".$town.",".$country;

		$data = self::send_nomanatim_request($address);

		if (count($data))
		{
			return $data[0];
		}
		else
		{
			return FALSE;
		}
	}

	/**
	 * Finds quarter from Nominatim by given street and town
	 * 
	 * @author Michal Kliment
	 * @param string $street
	 * @param string $town
	 * @return string
	 */
	public static function get_quarter_from_nomanatim($street, $town)
	{
		$data = self::send_nomanatim_request($street);

		foreach ($data as $item)
		{
			$parts = explode(', ', $item->display_name);

			if ($parts[1] == $town && in_array($item->addresstype, array('village', 'suburb')))
				return $street;
		}

		return $town;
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
					self::METHOD_OSM_NOMINATIM => __('OSM Nominatim'),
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
					$this->redirect_json_aware('address_points/show_all');
					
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
	 * Generates address point input form
	 * 
	 * @author David Raška
	 * @param Forge $form
	 * @param Address_point_Model $address_point
	 * @param boolean $required
	 * @param string $prefix
	 */
	public static function create_address_point_form(
		&$form,
		$address_point = NULL,
		$required = TRUE,
		$prefix = NULL,
		$label = ''
	)
	{	// countries
		$arr_countries = array
		(
			NULL => '--- ' . __('Select country') . ' ---'
		) + ORM::factory('country')->where('enabled', 1)->select_list('id', 'country_name');
		
		$named_address_points = array
		(
			NULL => '--- ' . __('Select named address point') . ' ---'
		) + whisper::options(
				ORM::factory('address_point')
						->where('name IS NOT NULL')->where('NAME NOT LIKE ""'),
				'id', 'name',
				$address_point && $address_point->id ? $address_point->id : NULL
		);
		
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
		
		$use = $form->checkbox($prefix.'use')
			->label($label)
			->checked($required || ($address_point && $address_point->id));
		
		if ($required)
			$use->class('dispNone');
		
		$required = ($required ? 'required': '-required');

		// If address database application is set show new form
		if (Settings::get('cuzk_whisper_enabled'))
		{
			$form->input($prefix.'whisper_address')
				->label('Whisper address')
				->style('width: 400px;');
		}

		$form->dropdown($prefix.'named_address_point')
					->label('Named address point')
					->style('width:300px')
					->options($named_address_points)
					->search_options(
							'json/address_point_options', 2,
							__('Search address point by name, street or town')
					)
					->selected($address_point && $address_point->id ? $address_point->id : NULL);

		if (Controller::instance()->member_id !== 0 && Controller::instance()->acl_check_new('Address_points_Controller', 'invalid_address_point'))
		{
			$form->checkbox($prefix.'allow_invalid')
				->label('Allow invalid address point')
				->checked($address_point && $address_point->id && !preg_match(self::STREET_NUMBER_MATCH_REGEX, $address_point->street_number ?? ""));
		}

		$form->input($prefix.'address_point_name')
				->label('Address point name')
				->value($address_point && $address_point->id ? $address_point->name : NULL)
				->style('width:200px');

		$form->dropdown($prefix.'town_id')
				->label('Town')
				->rules($required)
				->callback(array('Address_points_Controller', 'valid_address_point_town'))
				->options($arr_towns)
				->selected($address_point && $address_point->id ? $address_point->town_id : NULL)
				->style('width:200px')
				->add_button('towns');

		$form->dropdown($prefix.'street_id')
				->label('Street')
				->options($arr_streets)
				->callback(array('Address_points_Controller', 'valid_address_point_street'))
				->selected($address_point && $address_point->id ? $address_point->street_id : NULL)
				->style('width:200px')
				->add_button('streets', 'add', $address_point && $address_point->id ? $address_point->town_id : NULL);

		$form->input($prefix.'street_number')
				->label('Street number')
				->rules('length[1,50]')
				->callback(array('Address_points_Controller', 'valid_address_point_street_number'))
				->value($address_point && $address_point->id ? $address_point->street_number : NULL);

		$form->dropdown($prefix.'country_id')
				->label('Country')
				->rules($required)
				->callback(array('Address_points_Controller', 'valid_address_point_country'))
				->options($arr_countries)
				->selected($address_point && $address_point->id ? $address_point->country_id : Settings::get('default_country'))
				->style('width:200px');
		
		$form->input($prefix.'gpsx')
				->label(__('GPS').'&nbsp;X:&nbsp;'.help::hint('gps_coordinates'))
				->rules('gps')
				->callback(array('Address_points_Controller', 'valid_address_point_gpsx'))
				->value($gpsx);

		$form->input($prefix.'gpsy')
				->label(__('GPS').'&nbsp;Y:&nbsp;'.help::hint('gps_coordinates'))
				->rules('gps')
				->callback(array('Address_points_Controller', 'valid_address_point_gpsy'))
				->value($gpsy);
	}
	
	/**
	 * Returns address point ID from received form POST data
	 * Address point exist - returns ID
	 * Address point doesnt exist - creates it and returns ID
	 * 
	 * @author David Raška, Michal Kliment
	 * @param array $form_data 
	 * @param string $prefix
	 * @return integer Address point ID
	 */
	public static function get_address_point_from_form($form_data, $prefix = NULL, $address_point = NULL)
	{
		if ($prefix !== NULL)
		{
			$prefix .= "_";
		}
		
		$allow_invalid = (Controller::instance()->acl_check_new('Address_points_Controller', 'invalid_address_point') && 
			isset($form_data[$prefix.'allow_invalid']) &&
			$form_data[$prefix.'allow_invalid'] == "1"
		);
		
		if (!$allow_invalid)
		{
			if (!preg_match(self::STREET_NUMBER_MATCH_REGEX, $form_data[$prefix.'street_number']))
			{
				throw new InvalidArgumentException("Invalid address point");
			}		
		}

		// gps
		$gpsx = NULL;
		$gpsy = NULL;

		if (!empty($form_data[$prefix.'gpsx']) && !empty($form_data[$prefix.'gpsy']))
		{
			$gpsx = doubleval($form_data[$prefix.'gpsx']);
			$gpsy = doubleval($form_data[$prefix.'gpsy']);

			if (gps::is_valid_degrees_coordinate($form_data[$prefix.'gpsx']))
			{
				$gpsx = gps::degrees2real($form_data[$prefix.'gpsx']);
			}

			if (gps::is_valid_degrees_coordinate($form_data[$prefix.'gpsy']))
			{
				$gpsy = gps::degrees2real($form_data[$prefix.'gpsy']);
			}
		}

		if (!$address_point)
		{
			$address_point_model = new Address_point_Model();
			
			$address_point = $address_point_model->get_address_point(
				$form_data[$prefix.'country_id'],
				$form_data[$prefix.'town_id'],
				$form_data[$prefix.'street_id'],
				$form_data[$prefix.'street_number'],
				$gpsx,
				$gpsy
			);
		}

		// add address point if there is no such
		if (!$address_point)
		{
			$address_point = new Address_point_Model();
		}

		$address_point->name = $form_data[$prefix.'address_point_name'];
		$address_point->country_id = $form_data[$prefix.'country_id'];
		$address_point->town_id = $form_data[$prefix.'town_id'];
		$address_point->street_id = $form_data[$prefix.'street_id'] ? $form_data[$prefix.'street_id'] : NULL;
		$address_point->street_number = $form_data[$prefix.'street_number'];

		$address_point->save_throwable();

		$address_point->update_gps_coordinates(
			$address_point->id, $gpsx, $gpsy
		);
	
		return $address_point->id;
	}

/**
 * Returns address point data in array format.
 *
 * Array contains:
 *  - address: address of member
 *  - town: name of town
 *  - country: name of country
 *  - gps: GPS coordinates in format "49.123456, 16.123456"
 *  - gpsx: GPS coordinate X
 *  - gpsy: GPS coordinate Y
 *  - map_query: query for Google Maps
 *
 * If GPS coordinates are not set, gps, gpsx, gpsy are set to empty strings.
 *
 * @author Michal Kliment
 * @param Address_point_Model $address_point
 * @return array
 */
	public static function get_address_point_data($address_point)
	{
		$data = array();
		// gps coordinates
		$data['gps'] = '';

		// finds address of member
		if (!$address_point->id)
			return $data;

		$data['name'] = $address_point->name;
		$data['address'] = '';
		
		if ($address_point->street_id &&
			$address_point->street->id)
		{
			$data['address'] = $address_point->street->street;
		}
		
		if ($address_point->street_number)
		{
			$data['address'] .= ' '.$address_point->street_number;
		}

		if ($address_point->town_id &&
			$address_point->town->id)
		{
			$data['town'] = $address_point->town->town;

			if ($address_point->town->quarter)
			{
				$data['town'] .= '-'.$address_point->town->quarter;
			}

			$data['town'] .= ', '.$address_point->town->zip_code;

			$data['town_name'] = $address_point->town->town;

			if ($address_point->town->quarter)
			{
				$data['town_name'] .= '-'.$address_point->town->quarter;
			}

			$data['zip_code'] = $address_point->town->zip_code;
		}

		if ($address_point->country_id &&
			$address_point->country->id)
		{
			$data['country'] = $address_point->country->country_name;
		}
		
		// gps coordinates
		if ($address_point->gps != NULL)
		{
			$gps_result = $address_point->get_gps_coordinates(
				$address_point->id
			);

			if (!empty($gps_result))
			{
				$data['gps'] = gps::degrees($gps_result->gpsx, $gps_result->gpsy, true);
				$data['gpsx'] = $gps_result->gpsx;
				$data['gpsy'] = $gps_result->gpsy;
			}
		}

		// query for GMaps
		if (empty($data['gps']))
		{
			$data['map_query'] = $data['address'] . ', ' .$data['town'];
		}
		else
		{
			$data['map_query'] = $gps_result->gpsx . ', ' . $gps_result->gpsy;
		}

		return $data;
	}

	/**
	 * Validates town for address point form.
	 *
	 * If use checkbox is checked and town is empty, it adds an error for required field.
	 *
	 * @author Michal Kliment
	 * @param object $input Validation input object
	 * @return void
	 */
	public static function valid_address_point_town($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$prefix = str_replace("town_id", "", $input->name);

		$use = (bool) Input::instance()->post($prefix."use");

		if ($use && text::trim($input->value) == "")
		{
			$input->add_error('required', url_lang::lang('validation.required'));
		}
	}

	public static function valid_address_point_street($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$prefix = str_replace("street_id", "", $input->name);

		$use = (bool) Input::instance()->post($prefix."use");
		$allow_invalid = (bool) Input::instance()->post($prefix."allow_invalid");

		if ($use && !$allow_invalid && text::trim($input->value) == "")
		{
			$input->add_error('required', url_lang::lang('validation.required'));
		}
	}

	public static function valid_address_point_street_number($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$prefix = str_replace("street_number", "", $input->name);

		$use = (bool) Input::instance()->post($prefix."use");
		$allow_invalid = (bool) Input::instance()->post($prefix."allow_invalid");

		if ($use && !$allow_invalid && !preg_match(self::STREET_NUMBER_MATCH_REGEX, text::trim($input->value)))
		{
			$input->add_error('required', url_lang::lang('validation.street_number'));
		}
	}

	public static function valid_address_point_country($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$prefix = str_replace("country_id", "", $input->name);

		$use = (bool) Input::instance()->post($prefix."use");

		if ($use && text::trim($input->value) == "")
		{
			$input->add_error('required', url_lang::lang('validation.required'));
		}
	}

	public static function valid_address_point_gpsx($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$value = text::trim($input->value);

		$prefix = str_replace("gpsx", "", $input->name);

		$use = (bool) Input::instance()->post($prefix."use");
		$gpsy = text::trim(Input::instance()->post($prefix."gpsy"));

		if ($use && $gpsy != "" && !gps::is_valid_degrees_coordinate(gps::real2degrees($value, FALSE)))
		{
			$input->add_error('required', url_lang::lang('validation.required'));
		}
	}

	public static function valid_address_point_gpsy($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$value = text::trim($input->value);

		$prefix = str_replace("gpsy", "", $input->name);

		$use = (bool) Input::instance()->post($prefix."use");
		$gpsx = text::trim(Input::instance()->post($prefix."gpsx"));

		if ($use && $gpsx != "" && !gps::is_valid_degrees_coordinate(gps::real2degrees($value, FALSE)))
		{
			$input->add_error('required', url_lang::lang('validation.required'));
		}
	}
}
