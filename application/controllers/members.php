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

require_once APPPATH."libraries/vtwsclib/Vtiger/WSClient.php";

/**
 * Controller performs members actions such as viewing, editing profile,
 * registration export, applicants approval, etc.
 *
 * @package Controller
 */
class Members_Controller extends Controller
{
	/** @var integer $_member_id	Member ID for callbacks */
	protected $_member_id = false;

	/**
	 * Function redirects default member address to show_all function.
	 *
	 * @return unknown_type
	 */
	public function index()
	{
		url::redirect('members/show_all');
	}

	/**
	 * Function shows list of all members.
	 *
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function show_all(
			$limit_results = 40, $order_by = 'order_number',
			$order_by_direction = 'DESC', $page_word = 'page', $page = 1,
			$regs = 0)
	{

		// access rights
		if (!$this->acl_check_view(get_class($this), 'members'))
			Controller::error(ACCESS);

		$filter_form = Members_Controller::create_filter_form();

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'sequence', 'order_number', 'registration', 'name',
			'street','redirect',  'street_number', 'town', 'quarter',
			'ZIP_code', 'entrance_fee', 'debt_payment_rate', 'current_credit',
			'entrance_date', 'comment', 'balance', 'type_name', 'redirect',
			'whitelisted', 'applicant_notif_count', 'import_id'
		);

		// order by check
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';

		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';

		// load members
		$model_members = new Member_Model();

		// hide grid on its first load (#442)
		$hide_grid = Settings::get('grid_hide_on_first_load') && $filter_form->is_first_load();
                
                // If in filter set TYPE = WAITING TYPE member, then show column with applicant form notifications
                $show_applicant_form_notification_column = FALSE;
                
                $filter_array = $filter_form->as_array();
                
                foreach($filter_array as $row)
                {
                        $key = $row['key'];
                        $value = $row['value'][0];
                        
                        if($key == 'type' && $value == Member_Model::TYPE_WAITING)
                        {
                            $show_applicant_form_notification_column = TRUE;
                            break;
                        }
                }
                
		if (!$hide_grid)
		{
			try
			{
				$total_members = $model_members->count_all_members($filter_form->as_sql());

				// limit check
				if (($sql_offset = ($page - 1) * $limit_results) > $total_members)
					$sql_offset = 0;

				// query data
				$query = $model_members->get_all_members(
						$sql_offset, $limit_results, $order_by, $order_by_direction,
						$filter_form->as_sql()
				);
			}
			catch (Exception $e)
			{
				if ($filter_form->is_loaded_from_saved_query())
				{
					status::error('Invalid saved query', $e);
					// disable default query (loop protection)
					if ($filter_form->is_loaded_from_default_saved_query())
					{
						ORM::factory('filter_query')->remove_default($filter_form->get_base_url());
					}
					$this->redirect(url_lang::current());
				}
				throw $e;
			}

		}

		$query_string = '?' . http_build_query($filter_form->as_query_data());

		// path to form
		$path = Config::get('lang') . '/members/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
				. $page.'/'.$regs;

		// it creates grid to view all members
		$grid = new Grid('members', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 40,
			'selector_min' 				=> 40,
			'selector_max_multiplier'   => 25,
			'base_url'					=> $path,
			'uri_segment'				=> 'page',
			'total_items'				=> isset($total_members) ? $total_members : 0,
			'items_per_page' 			=> $limit_results,
			'style'		  				=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));

		// grid buttons
		if ($this->acl_check_new(get_class($this), 'members'))
		{
			$grid->add_new_button('members/add', 'Add new member', array
			(
				'title' => __('Add new member'),
			));
		}

		if ($this->acl_check_new(get_class($this), 'applicants'))
		{
			$grid->add_new_button('registration', 'Registration form', array
			(
				'title' => __('Registration form'),
			));
		}

		if (!$hide_grid && Settings::get('registrations_enabled') && $this->acl_check_edit('Members_Controller', 'registration'))
		{
			if (!$regs)
			{
				$grid->add_new_button(
					'members/show_all/'.$limit_results .
					'/'.$order_by.'/'.$order_by_direction.
					'/'.$page_word.'/'.$page.'/1'.$query_string,
					'Edit registrations'
				);
			}
			else
			{
				$grid->add_new_button(
					'members/show_all/'.$limit_results .
					'/'.$order_by.'/'.$order_by_direction.
					'/'.$page_word.'/'.$page.'/0'.$query_string,
					'End editing of registrations'
				);
			}
		}

		if (!$hide_grid && $this->acl_check_view(get_class($this), 'members'))
		{
			// export
			$grid->add_new_button(
					'members/export/' . $query_string,
					'Export', array
					(
						'title' => __('Export'),
						'class' => 'popup_link'
					)
			);
                        
                        //import using REST API
                        $grid->add_new_button(
					'members/import_api/',
					'Import via REST API', array
					(
						'title' => __('Import via REST API')
					)
			);
                        
                        //import from file
                        $grid->add_new_button(
					'members/import_file/',
					'Import from file', array
					(
						'title' => __('Import from file'),
                                                'class' => 'popup_link'
					)
			);

			if (module::e('notification') &&
				$this->acl_check_new('Notifications_Controller', 'members'))
			{
				$grid->add_new_button(
						'notifications/members/' . $query_string,
						'Notifications'
				);
			}
                        
                        $grid->add_new_button(
                                'members/send_applicant_form/' . $query_string,
                                __('Send applicant form'),
                                array
                                (
                                        'title' => __('Send applicant form'),
                                        'class' => 'popup_link'
                                )
                        );
		}
		// database columns - some are commented out because of lack of space

		$grid->order_field('id')
				->label('ID');
                
                if($show_applicant_form_notification_column)
                {
                        $grid->order_field('import_id')
                                ->label('Import ID');
                }

		$grid->order_field('sequence');

		$grid->order_field('order_number')
				->label('Order number2');

		if (Settings::get('registrations_enabled'))
		{
			if ($regs)
			{
				$grid->order_form_field('registrations')
					->type('checkbox')
					->label('Reg')
					->class('center');

				$grid->form_extra_buttons = array
				(
					form::hidden(
						'url', url_lang::current().$query_string
					)
				);
			}
			else
			{
				$grid->order_callback_field('registration')
					->label('Reg')
					->class('center')
					->callback('callback::registration_field');
			}
		}

		$grid->order_callback_field('type')
				->callback('callback::member_type_field');

		$grid->order_field('name');

		$grid->order_field('street');

		$grid->order_field('street_number');

		$grid->order_field('town');
                
		$grid->order_field('quarter');

		/**
		 * @todo Do it better :-(
		 */
		//$grid->order_field('quarter');

		if (Settings::get('finance_enabled') && Settings::get('credit_accounts_enabled'))
		{
			$grid->order_callback_field('balance')
					->callback('callback::balance_field');
		}

		if (Settings::get('redirection_enabled'))
		{
			$grid->order_callback_field('redirect')
					->label('Redirection')
					->callback('callback::redirect_field');
		}

		if (module::e('notification'))
		{
			$grid->order_callback_field('whitelisted')
					->label('Whitelist')
					->callback('callback::whitelisted_field');
		}
                
        if($show_applicant_form_notification_column)
        {
            $grid->order_field('applicant_notif_count')
                    ->label('Notification count')
					->class('center');
        }

		$actions = $grid->grouped_action_field();

		// action fields
		if ($this->acl_check_view(get_class($this), 'members'))
		{
			$actions->add_action('id')
					->icon_action('member')
					->url('members/show')
					->label('Show member');
		}

		if (Settings::get('finance_enabled'))
		{
			if (Settings::get('credit_accounts_enabled') &&	$this->acl_check_edit(get_class($this), 'members'))
			{
				$actions->add_action('aid')
					->icon_action('money')
					->url('transfers/show_by_account')
					->label('Show transfers');
			}
			
			$actions->add_action('id')
				->icon_action('dumps')
				->url('contracts/show_by_member')
				->label('Show contracts');
			
			$actions->add_action('id')
				->icon_action('transfer')
				->url('members_fees/show_by_member')
				->label('Show tariffs');
			
			$actions->add_action('id')
				->icon_action('money')
				->url('invoices/show_by_member')
				->label('Show invoices');
		}

		if (!$hide_grid)
		{
			// load data
			$grid->datasource($query);
		}

		if (Settings::get('registrations_enabled') && isset($_POST) && count($_POST) > 1)
		{
			$ids = $_POST["ids"];
			$regs = $_POST["registrations"];

			ORM::factory('member')->update_member_registrations($ids, $regs);

			status::success('Registrations has been successfully updated.');

			url::redirect($_POST['url']);
		}

		$headline = __('List of all members');

		// view
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = __('Members');
		$view->content = new View('show_all');
		$view->content->table = $grid;
		$view->content->headline = $headline;
		$view->render(TRUE);
	} // end of show_all function

	/**
	 * Function shows list of all registered applicants.
	 *
	 * @author Ondřej Fibich
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function applicants(
			$limit_results = 40, $order_by = 'id',
			$order_by_direction = 'ASC', $page_word = 'page', $page = 1,
			$regs = 0)
	{
		// access rights
		if (!$this->acl_check_view(get_class($this),'members'))
			Controller::error(ACCESS);

		$town_model = new Town_Model();
		$street_model = new Street_Model();

		// filter form
		$filter_form = new Filter_form('m');

		$filter_form->add('name')
				->callback('json/member_name');

		$filter_form->add('id')
				->type('number');

		$filter_form->add('applicant_connected_from')
				->type('date')
				->label('Connected from');

		$filter_form->add('applicant_registration_datetime')
				->type('date')
				->label('Registration time');

		$filter_form->add('comment');

		if (Settings::get('registrations_enabled'))
		{
			$filter_form->add('registration')
				->type('select')
				->values(arr::bool());
		}

		$filter_form->add('town')
				->type('select')
				->values(array_unique($town_model->select_list('town', 'town')));

		$filter_form->add('street')
				->type('select')
				->values(array_unique($street_model->select_list('street', 'street')));

		$filter_form->add('street_number')
				->type('number');

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'registration', 'name', 'street', 'street_number', 'town',
			'applicant_connected_from', 'applicant_registration_datetime',
			'comment'
		);

		// order by check
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'id';

		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';

		// load members
		$model_members = new Member_Model();
		$total_members = $model_members->count_all_registered_applicants($filter_form->as_sql());

		// limit check
		if (($sql_offset = ($page - 1) * $limit_results) > $total_members)
			$sql_offset = 0;

		// query data
		$query = $model_members->get_registered_applicants(
				$sql_offset, $limit_results, $order_by, $order_by_direction,
				$filter_form->as_sql()
		);

		// path to form
		$path = Config::get('lang') . '/members/applicants/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'.$page_word.'/'
				. $page.'/'.$regs;

		// grid
		$grid = new Grid(null, null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 40,
			'selector_min' 				=> 40,
			'selector_max_multiplier'   => 25,
			'base_url'					=> $path,
			'uri_segment'				=> 'page',
			'total_items'				=> $total_members,
			'items_per_page' 			=> $limit_results,
			'style'		  				=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form,
			'method'					=> 'get'
		));

		// approve applicant checkbox
		$grid->order_form_field('toapprove')
				->callback('callback::member_approve_avaiable')
				->type('checkbox')
				->class('center')
				->label(' ');

		$grid->form_submit_value = __('Approve selected applicants');

		// database columns - some are commented out because of lack of space
		$grid->order_field('id')
				->label('ID');

		$grid->order_field('name');

		$grid->order_field('street');

		$grid->order_field('street_number');

		$grid->order_field('town');

		$grid->order_field('applicant_registration_datetime')
				->label('Registration time');

		$grid->order_field('applicant_connected_from')
				->label('Connected from');

		if (Settings::get('registrations_enabled'))
		{
			$grid->order_callback_field('registration')
				->callback('callback::registration_field');
		}

		$grid->order_callback_field('comment')
				->callback('callback::limited_text');

		$actions = $grid->grouped_action_field();

		// action fields
		if ($this->acl_check_view(get_class($this), 'members'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('members/show');
		}

		if ($this->acl_check_edit(get_class($this), 'members'))
		{
			$actions->add_conditional_action('id')
					->condition('is_applicant_registration')
					->icon_action('member')
					->url('members/approve_applicant')
					->label('Approve application for membership')
					->class('popup_link');
		}

		if ($this->acl_check_delete(get_class($this), 'members'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('members/delete_applicant')
					->class('delete_link');
		}

		// source
		$grid->datasource($query);

		// headline
		$headline = __('Registered applicants');

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view(get_class($this),'members'))
				->disable_translation()
				->text($headline);

		// description
		$desc = '<br>' . __(
				'Registered applicants can be approved using action button (placed in each line)'
		) . '.<br>'. __(
				'Delete applicants for refusing of their request'
		) . '.';

		if (isset($_GET) && count(@$_GET) && isset($_GET['toapprove']))
		{
			$this->multiple_applicants_details(@$_GET['toapprove']);
		}
		else
		{
			// view
			$view = new View('main');
			$view->title = $headline;
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('show_all');
			$view->content->description = $desc;
			$view->content->table = $grid;
			$view->content->headline = $headline;
			$view->render(TRUE);
		}
	} // end of registered function

	/**
	 * Form for approving multiple members
	 *
	 * @param array $selected
	 */
	private function multiple_applicants_details($selected)
	{
		if (!$this->acl_check_edit('Variable_Symbols_Controller', 'variable_symbols') ||
			!$this->acl_check_edit(get_class($this), 'qos_ceil') ||
			!$this->acl_check_edit(get_class($this), 'qos_rate'))
		{
			Controller::error(ACCESS);
		}

		if (!Settings::get('finance_enabled'))
		{
			status::warning('Enable financial module before approving applicants.');
			$this->redirect('members/applicants');
		}

		if (!Settings::get('variable_symbol_generator_id'))
		{
			status::warning('Set variable key generator before approving applicants.');
			$this->redirect('members/applicants');
		}

		//form
		$form = new Forge('members/approve_multiple_applicants');

		$member = new Member_Model();
		$association = new Member_Model(Member_Model::ASSOCIATION);

		$items = array();

		// prepare data
		foreach ($selected AS $id)
		{
			$item = new stdClass();
			$item->id = $id;
			$item->name = $member->find($id)->name;
			$item->registration = $member->find($id)->registration;

			$items[] = $item;

			$form->hidden('toapprove['.$item->id.']')
					->value($item->id);
		}

		// create form items
		$form->group('Basic information');

		$form->date('entrance_date')
				->label('Entrance date')
				->years(date('Y', strtotime($association->entrance_date)), date('Y'))
				->rules('required')
				->value(time());

		$speed_class = new Speed_class_Model();
		$speed_classes = array(NULL => '') + $speed_class->select_list();
		$def_speed_class = $speed_class->get_members_default_class();

		$form->dropdown('speed_class')
				->options($speed_classes)
				->selected($def_speed_class ? $def_speed_class->id : NULL)
				->add_button('speed_classes')
				->style('width:200px');

		$form->submit('Approve');

		//description
		$desc = __('Variable symbol will be automaticaly generated for every applicant.');

		//grid
		$grid = new Grid('members', __('Selected applicants'), array
		(
			'use_paginator' => false,
			'use_selector' => false
		));

		$grid->order_field('name');

		if (Settings::get('registrations_enabled'))
		{
			$grid->order_callback_field('registration')
				->callback('callback::registration_field');
		}

		$grid->datasource($items);

		// headline
		$headline = __('Approve selected applicants');

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view(get_class($this),'members'))
				->link('members/applicants', 'Registered applicants',
						$this->acl_check_view(get_class($this),'members'))
				->text($headline);

		// view
		$view = new View('main');
		$view->title = $headline;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('show_all');
		$view->content->table = $grid;
		$view->content->form = $form;
		$view->content->description = $desc;
		$view->content->headline = $headline;
		$view->render(TRUE);
	}

	/**
	 * Approves multiple applicants
	 *
	 * @throws Exception
	 */
	public function approve_multiple_applicants()
	{
		if (!$this->acl_check_edit('Variable_Symbols_Controller', 'variable_symbols') ||
			!$this->acl_check_edit(get_class($this), 'qos_ceil') ||
			!$this->acl_check_edit(get_class($this), 'qos_rate'))
		{
			Controller::error(ACCESS);
		}

		if (!isset($_POST) || !isset($_POST['toapprove']) || !isset($_POST['entrance_date']) ||
				!isset($_POST['speed_class']))
		{
			Controller::error(PARAMETER);
		}

		$approved_count = 0;
		$selected = @$_POST['toapprove'];
		$date = @$_POST['entrance_date'];
		$speed_class = @$_POST['speed_class'];

		// approve selected applicants
		foreach ($selected AS $applicant_id)
		{
			$member = new Member_Model($applicant_id);

			try
			{
				$member->transaction_start();

				// change member
				$member->entrance_date = $date;

				// get members account
				$account = ORM::factory('account')->where(array
				(
					'member_id' => $member->id,
					'account_attribute_id' => Account_attribute_Model::CREDIT
				))->find();

				// generate variable symbol
				$var_sym = Variable_Key_Generator::factory()->generate($member->id);

				$vs = new Variable_Symbol_Model();

				$vs_not_unique = $vs->get_variable_symbol_id($var_sym);

				if ($vs_not_unique && $vs_not_unique->id)
				{
					if ($vs_not_unique->account_id != $account->id)
					{
						throw new Exception(__('Variable symbol already exists in database.'));
					}
				}
				else
				{
					$vs->account_id = $account->id;
					$vs->variable_symbol = $var_sym;
					$vs->save_throwable();
				}

				// set speed class
				$member->speed_class_id = $speed_class;

				// unlock and set to Regular member
				$member->type = Member_Model::TYPE_REGULAR;
				$member->locked = 0;

				$member->save_throwable();

				// access rights
				$group_aro_map = new Groups_aro_map_Model();

				// get main user
				$main_user_id = NULL;

				foreach ($member->users as $user)
				{
					if ($user->type == User_Model::MAIN_USER)
					{
						$main_user_id = $user->id;
						break;
					}
				}

				if (!$main_user_id)
					throw new Exception('Main user of applicant is missing');

				// if is not member yet
				if (!$group_aro_map->exist_row(
						Aro_group_Model::REGULAR_MEMBERS, $main_user_id
					))
				{
					// delete rights of applicant
					$group_aro_map->detete_row(
							Aro_group_Model::REGISTERED_APPLICANTS, $main_user_id
					);

					// insert regular member access rights
					$groups_aro_map = new Groups_aro_map_Model();
					$groups_aro_map->aro_id = $main_user_id;
					$groups_aro_map->group_id = Aro_group_Model::REGULAR_MEMBERS;
					$groups_aro_map->save_throwable();

					// reload messages
					ORM::factory('member')->reactivate_messages($applicant_id);

					// inform new member
					if (module::e('notification'))
					{
						Message_Model::activate_special_notice(
								Message_Model::APPLICANT_APPROVE_MEMBERSHIP,
								$member->id, $this->session->get('user_id'),
								Notifications_Controller::ACTIVATE,
								Notifications_Controller::KEEP
						);
					}

					$member->transaction_commit();
				}

				$approved_count++;
			}
			catch (Exception $e)
			{
				Log::add_exception($e);
				$member->transaction_rollback();
				// error
				status::error('Applicant for membership cannot be approved', $e);
			}
		}

		status::info('Applicants for membership accepted (%d / %d)', TRUE, array($approved_count, count($selected)));

		$this->redirect('members/applicants');
	}

	/**
	 * Form for approving of member
	 *
	 * @author Ondřej Fibich
	 * @see #369
	 * @param integer $member_id
	 */
	public function approve_applicant($member_id = NULL)
	{
		// parameter is wrong
		if (!$member_id || !is_numeric($member_id))
			Controller::warning(PARAMETER);

		$association = new Member_Model(Member_Model::ASSOCIATION);
		$member = new Member_Model($member_id);

		if (!condition::is_applicant_registration($member))
		{
			self::error(RECORD);
		}

		if (Settings::get('finance_enabled'))
		{
			$member_fee = new Members_fee_Model();

			$additional_payment_amount = $member_fee->calculate_additional_payment_of_applicant(
					$member->applicant_connected_from, date('Y-m-d')
			);
		}

		// member doesn't exist
		if (!$member->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_new(get_class($this), 'members') ||
			!$this->acl_check_edit(get_class($this), 'entrance_date') ||
			!$this->acl_check_new('Accounts_Controller', 'transfers'))
			Controller::error(ACCESS);

		// delete is enabled only on applicants
		if ($member->type != Member_Model::TYPE_APPLICANT)
			Controller::warning(PARAMETER);

		// form
		$form = new Forge();

		$form->group('Basic information');

		$form->date('entrance_date')
				->label('Entrance date')
				->years(date('Y', strtotime($association->entrance_date)), date('Y'))
				->rules('required')
				->value(time());

		if (Settings::get('registrations_enabled') && $this->acl_check_edit(get_class($this), 'registration'))
		{
			$form->dropdown('registration')
					->options(arr::rbool())
					->selected($member->registration);
		}

		if (Settings::get('finance_enabled') &&
			$this->acl_check_edit('Variable_Symbols_Controller', 'variable_symbols'))
		{
			$form->input('variable_symbol')
					->rules('length[1,10]')
					->class('join1')
					->callback(array($this, 'valid_variable_symbol'))
					->style('width:120px');

			if (Settings::get('variable_symbol_generator_id'))
			{
				$form->checkbox('variable_symbol_generate')
						->label('Generate automatically')
						->checked(TRUE)
						->class('join2')
						->style('width:auto;margin-left:5px');
			}
		}

		if ($this->acl_check_edit(get_class($this), 'qos_ceil') &&
			$this->acl_check_edit(get_class($this), 'qos_rate'))
		{
			$speed_class = new Speed_class_Model();
			$speed_classes = array(NULL => '') + $speed_class->select_list();
			$def_speed_class = $speed_class->get_members_default_class();

			$form->dropdown('speed_class')
					->options($speed_classes)
					->selected($def_speed_class ? $def_speed_class->id : $member->id)
					->add_button('speed_classes')
					->style('width:200px');
		}

		if ($this->acl_check_edit(get_class($this), 'comment'))
		{
			$form->textarea('comment')
					->rules('length[0,250]')
					->value($member->comment);
		}

		if (Settings::get('finance_enabled') &&
			Settings::get('self_registration_enable_additional_payment'))
		{
			$form->group(__('Additional demolition of membership fees') . ' ' . help::hint('applicant_additional_payment'));

			$form->checkbox('allow_additional_payment')
					->label('Allow additional payment')
					->value(1);

			$form->input('connection_payment_amount')
					->label('Amount')
					->value($additional_payment_amount)
					->style('width: 70px');
		}

		$form->submit('Approve');

		// sended
		if ($form->validate())
		{
			try
			{
				$member->transaction_start();

				$form_data = $form->as_array();

				// change member
				$member->entrance_date = date('Y-m-d', $form_data['entrance_date']);

				if (Settings::get('registrations_enabled') && $this->acl_check_edit('Members_Controller', 'registration'))
				{
					$member->registration = $form_data['registration'];
				}

				if ($this->acl_check_edit(get_class($this), 'comment'))
				{
					$member->comment = $form_data['comment'];
				}

				if ($this->acl_check_edit('Variable_Symbols_Controller', 'variable_symbols') &&
					(!empty($form_data['variable_symbol']) || (
							isset($form_data['variable_symbol_generate']) &&
							$form_data['variable_symbol_generate']
					)))
				{
					$account = ORM::factory('account')->where(array
					(
						'member_id' => $member->id,
						'account_attribute_id' => Account_attribute_Model::CREDIT
					))->find();

					if (!isset($form_data['variable_symbol_generate']) ||
						!$form_data['variable_symbol_generate'])
					{
						$var_sym = $form_data['variable_symbol'];
					}
					else
					{
						$var_sym = Variable_Key_Generator::factory()->generate($member->id);
					}

					$vs = new Variable_Symbol_Model();

					$vs_not_unique = $vs->get_variable_symbol_id($var_sym);

					if ($vs_not_unique && $vs_not_unique->id)
					{
						if ($vs_not_unique->account_id != $account->id)
						{
							throw new Exception(__('Variable symbol already exists in database.'));
						}
					}
					else
					{
						$vs->account_id = $account->id;
						$vs->variable_symbol = $var_sym;
						$vs->save_throwable();
					}
				}

				if ($this->acl_check_edit(get_class($this), 'qos_ceil') &&
					$this->acl_check_edit(get_class($this), 'qos_rate'))
				{
					$member->speed_class_id = $form_data['speed_class'];
				}

				$member->type = Member_Model::TYPE_REGULAR;
				$member->locked = 0;

				$member->save_throwable();

				// access rights
				$group_aro_map = new Groups_aro_map_Model();

				// get main user
				$main_user_id = NULL;

				foreach ($member->users as $user)
				{
					if ($user->type == User_Model::MAIN_USER)
					{
						$main_user_id = $user->id;
						break;
					}
				}

				if (!$main_user_id)
					throw new Exception('Main user of applicant is missing');

				// if is not member yet
				if (!$group_aro_map->exist_row(
						Aro_group_Model::REGULAR_MEMBERS, $main_user_id
					))
				{
					// delete rights of applicant
					$group_aro_map->detete_row(
							Aro_group_Model::REGISTERED_APPLICANTS, $main_user_id
					);

					// insert regular member access rights
					$groups_aro_map = new Groups_aro_map_Model();
					$groups_aro_map->aro_id = $main_user_id;
					$groups_aro_map->group_id = Aro_group_Model::REGULAR_MEMBERS;
					$groups_aro_map->save_throwable();
				}

				// make transfer for connection
				if (isset($form_data['allow_additional_payment']) &&
					$form_data['allow_additional_payment'] &&
					($form_data['connection_payment_amount'] > 0))
				{
					$operating_account = ORM::factory('account')
							->where('account_attribute_id', Account_attribute_Model::OPERATING)
							->find();

					$credit_account = ORM::factory('account')->where(array
					(
						'member_id'				=> $member->id,
						'account_attribute_id'	=> Account_attribute_Model::CREDIT
					))->find();

					Transfer_Model::insert_transfer(
							$credit_account->id, $operating_account->id, null,
							null, $this->session->get('user_id'),
							null, $member->entrance_date,
							date('Y-m-d H:i:s'),
							__('Additional payment for member fees before membership'),
							$form_data['connection_payment_amount']
					);
				}

				// reload messages of worker
				ORM::factory('member')->reactivate_messages($member_id);

				// inform new member
				if (module::e('notification'))
				{
					Message_Model::activate_special_notice(
							Message_Model::APPLICANT_APPROVE_MEMBERSHIP,
							$member->id, $this->session->get('user_id'),
							Notifications_Controller::ACTIVATE,
							Notifications_Controller::KEEP
					);
				}

				unset($form_data);

				$member->transaction_commit();

				$this->redirect('members/show', $member_id);
			}
			catch (Exception $e)
			{
				Log::add_exception($e);
				$member->transaction_rollback();
				// error
				status::error('Applicant for membership cannot be approved', $e);
			}
		}

		$headline = __('Approve application for membership');

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view(get_class($this), 'members'))
				->disable_translation()
				->link('members/show/'.$member->id,
						$member,
						$this->acl_check_view(get_class($this), 'members', $member->id)
				)->text($headline);

		// view
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $headline;
		$view->content = new View('form');
		$view->content->headline = $headline;
		$view->content->form = $form->html();
		$view->content->link_back = '';
		$view->render(TRUE);
	}
        
	/**
	 * Deletes waiting members
	 *
	 * @author Jakub Juračka
	 * @param integer $member_id
	 */
	public function delete_waiting_member($member_id = NULL)
	{
		// parameter is wrong
		if (!$member_id || !is_numeric($member_id))
		{
			Controller::warning(PARAMETER);
		}
		
		$member = new Member_Model($member_id);

		// member doesn't exist
		if (!$member->id)
		{
			Controller::error(RECORD);
		}
				
		$name = $member->name;
				
		// access control
		if (!$this->acl_check_delete(get_class($this), 'members'))
		{
			Controller::error(ACCESS);
		}
				
		// delete is enabled only on waiting members
		if ($member->type != Member_Model::TYPE_WAITING)
		{
			Controller::warning(PARAMETER);
		}

		// delete user
		foreach ($member->users as $user)
		{
			$user->delete();
		}

		// delete account
		$member->delete_accounts($member->id);

		// delete member
		$member->delete();
				
		//Show info bar
		status::success('Waiting for membership [%s] was deleted.', true, array($name));

		// redirection to registered applicants
		url::redirect('members/show_all');
	}

        
	/**
	 * Deletes registered applicants
	 *
	 * @author Ondřej Fibich
	 * @param integer $member_id
	 */
	public function delete_applicant($member_id = NULL)
	{
		// parameter is wrong
		if (!$member_id || !is_numeric($member_id))
			Controller::warning(PARAMETER);

		$member = new Member_Model($member_id);

		// member doesn't exist
		if (!$member->id)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_delete(get_class($this), 'members'))
			Controller::error(ACCESS);

		// delete is enabled only on applicants
		if ($member->type != Member_Model::TYPE_APPLICANT)
			Controller::warning(PARAMETER);

		// send notice with details
		if (module::e('notification'))
		{
			Message_Model::activate_special_notice(
					Message_Model::APPLICANT_REFUSE_MEMBERSHIP,
					$member->id, $this->session->get('user_id'),
					Notifications_Controller::ACTIVATE,
					Notifications_Controller::KEEP
			);
		}

		// delete user
		foreach ($member->users as $user)
		{
			$user->delete_depends_items($user->id);
			$user->delete();
		}

		// delete account
		$member->delete_accounts($member->id);

		// delete member
		$member->delete();

		// redirection to registered applicants
		url::redirect('members/applicants');
	}

	/**
	 * Shows details of member.
	 *
	 * @param integer $member_id id of member to show
	 * @param string $order_by sorting column
	 * @param string $order_by_direction sorting direction
	 */
	public function show(
			$member_id = NULL, $limit_results = 20, $order_by = 'ip_address',
			$order_by_direction = 'ASC', $page_word = null, $page = 1)
	{
		// parameter is wrong
		if (!$member_id || !is_numeric($member_id))
			Controller::warning(PARAMETER);

		$this->member = $member = new Member_Model($member_id);

		// member doesn't exist
		if (!$member->id)
			Controller::error(RECORD);

		$membership_transfer_model = new Membership_transfer_Model();

		// test if member is association itself
		$is_association = ($member->id == Member_Model::ASSOCIATION);

		// test if member is former member
		$is_former = ($member->type == Member_Model::TYPE_FORMER);

		// test if member is applicant
		$is_applicant = ($member->type == Member_Model::TYPE_APPLICANT);
                
                // test if member is waiting for membership
                $is_waiting = ($member->type == Member_Model::TYPE_WAITING);

		// member is former member
		if ($is_former)
		{
			// find possible membership transfer from member
			$membership_transfer_from_member = $membership_transfer_model
				->get_transfer_from_member($member->id);
		}

		// find possible membership transfer to member
		$membership_transfer_to_member = $membership_transfer_model
				->get_transfer_to_member($member->id);

		// access control
		if (!$this->acl_check_view(get_class($this), 'members', $member->id))
			Controller::error(ACCESS);

		// finds main user of member
		$user = ORM::factory('user')->where(array
		(
			'member_id' => $member->id,
			'type' => User_Model::MAIN_USER
		))->find();

		// building of user's name
		$user_name = $user->name;

		if ($user->middle_name != '')
		{
			$user_name .= ' '.$user->middle_name;
		}

		$user_name .= ' '.$user->surname;

		if ($user->pre_title != '')
		{
			$user_name = $user->pre_title . ' ' .$user_name;
		}

		if ($user->post_title != '')
		{
			$user_name .= ', '.$user->post_title;
		}

		// translates member's type
		$type = ORM::factory('enum_type')->get_value($member->type);

		// has member active membership interrupt?
		$active_interrupt = ORM::factory('membership_interrupt')
				->has_member_interrupt_in_date($member->id, date('Y-m-d'));

		$end_membership = ORM::factory('membership_interrupt')
				->has_member_end_after_interrupt_end_in_date($member->id, date('Y-m-d'));

		$flags = array();

		if ($active_interrupt)
		{
			$flags[] = __('I');
		}

		if ($end_membership)
		{
			$flags[] = __('E');
		}

		$title = ($flags) ? $type . ' '.$member->name
				. ' ('. implode(' + ', $flags) .')' : $type . ' '.$member->name;

		if ($is_applicant &&
			condition::is_applicant_registration($member) &&
			$this->acl_check_edit(get_class($this), 'members', $member->id))
		{
			$title .= ' <small style="font-size: 60%; font-weight: normal">(' . html::anchor(
					'members/approve_applicant/' . $member_id,
					__('Approve application for membership'),
					array('class' => 'popup_link')
			) . ')</small>';
		}

		// finds credit account of member
		if (Settings::get('finance_enabled') && Settings::get('credit_accounts_enabled') && !$is_association)
		{
			$account = ORM::factory('account')->where(array
			(
				'member_id' => $member_id,
				'account_attribute_id' => Account_attribute_Model::CREDIT
			))->find();

			if (!$is_former)
			{
				// find current regular member fee of member
				$fee = ORM::factory('fee')->get_regular_member_fee_by_member_date(
					$member->id,
					date('Y-m-d')
				);
			}

			$entrance_fee_paid = ORM::factory('transfer')->count_entrance_fee_transfers_of_account($account->id);
			$entrance_fee_left = $member->entrance_fee - $entrance_fee_paid;
		}

		// gps coordinates
		$gps = '';

		// finds address of member
		if ($member->address_point_id &&
			$member->address_point->id)
		{
			$address = '';

			if ($member->address_point->street_id &&
				$member->address_point->street->id)
			{
				$address = $member->address_point->street->street;
			}

			if ($member->address_point->street_number)
			{
				$address .= ' '.$member->address_point->street_number;
			}

			if ($member->address_point->town_id &&
				$member->address_point->town->id)
			{
				$town = $member->address_point->town->town;

				if ($member->address_point->town->quarter)
				{
					$town .= '-'.$member->address_point->town->quarter;
				}

				$town .= ', '.$member->address_point->town->zip_code;
			}

			if ($member->address_point->country_id &&
				$member->address_point->country->id)
			{
				$country = $member->address_point->country->country_name;
			}

			// gps coordinates
			if (!empty($member->address_point->gps))
			{
				$gps_result = ORM::factory('address_point')->get_gps_coordinates(
						$member->address_point->id
				);

				if (! empty($gps_result))
				{
					$gps = gps::degrees($gps_result->gpsx, $gps_result->gpsy, true);
				}
			}

			// query for GMaps
			if (empty($gps))
			{
				$map_query = $address . ', ' .$town;
			}
			else
			{
				$map_query = $gps_result->gpsx . ', ' . $gps_result->gpsy;
			}
		}
		else
		{
			$map_query = $address = '';
		}

		// gps domicile coordinates
		$domicile_gps = '';

		if ($member->members_domicile->address_point->id)
		{
			$domicile_address = '';

			if ($member->members_domicile->address_point->street_id &&
				$member->members_domicile->address_point->street->id)
			{
				$domicile_address = $member->members_domicile->address_point->street->street;
			}

			if ($member->members_domicile->address_point->street_number)
			{
				$domicile_address .= ' '.$member->members_domicile->address_point->street_number;
			}

			if ($member->members_domicile->address_point->town_id &&
				$member->members_domicile->address_point->town->id)
			{
				$domicile_town = $member->members_domicile->address_point->town->town;

				if ($member->members_domicile->address_point->town->quarter)
				{
					$domicile_town .= '-'.$member->members_domicile->address_point->town->quarter;
				}

				$domicile_town .= ', '.$member->members_domicile->address_point->town->zip_code;
			}

			if ($member->members_domicile->address_point->country_id &&
				$member->members_domicile->address_point->country->id)
			{
				$domicile_country = $member->members_domicile->address_point->country->country_name;
			}

			// gps coordinates
			if (!empty($member->members_domicile->address_point->gps))
			{
				$gps_result = ORM::factory('address_point')->get_gps_coordinates(
						$member->members_domicile->address_point->id
				);

				if (! empty($gps_result))
				{
					$domicile_gps = gps::degrees($gps_result->gpsx, $gps_result->gpsy, true);
				}
			}

			// query for GMaps domicile
			if (empty($domicile_gps))
			{
				$map_d_query = $domicile_address . ', ' .$domicile_town;
			}
			else
			{
				$map_d_query = $gps_result->gpsx . ', ' . $gps_result->gpsy;
			}
		}

		/********              VoIP         ***********/

		if (Settings::get('voip_enabled'))
		{
			// VoIP SIP model
			$voip_sip = new Voip_sip_Model();
			// Gets sips
			$voip = $voip_sip->get_members_records_grouped_by_provider($member->id);

			$voip_accounts = array();

			$voip_grid = new Grid('members', null, array
			(
				'separator'		   		=> '<br /><br />',
				'use_paginator'	   		=> false,
				'use_selector'	   		=> false
			));

			$voip_grid->callback_field('provider')
					->label(__('Provider'))
					->callback('callback::voip_provider_field');

			$voip_grid->callback_field('comments')
					->label('Phone numbers count')
					->callback('callback::comments_field');

			$actions = $voip_grid->grouped_action_field();

			if ($this->acl_check_view('VoIP_Controller', 'voip', $member->id))
			{
				$actions->add_action()
						->icon_action('show')
						->url('voip/show')
						->label('Show VoIP account');
			}

			$voip_grid->datasource($voip);

			if ($this->acl_check_view('VoIP_Controller', 'voip', $member->id))
			{
				$voip_grid->add_new_button(
						'voip_calls/show_by_member/'.$member->id,
						__('List of all calls')
				);
			}


			if (Settings::get('finance_enabled') &&
				$this->acl_check_new('Accounts_Controller', 'transfers', $member->id) &&
				!$is_association &&
				Voip_Factory::has_prepaid_member($member->id))
			{
				$account = ORM::factory('account')
								->where('member_id', $member->id)
								->where('account_attribute_id', Account_attribute_Model::CREDIT)
								->find();

				$voip_grid->add_new_button(
						'transfers/add_voip/'.$account->id,
						__('Recharge VoIP credit')
				);
			}

		}

		// finds date of expiration of member fee
		$expiration_date = '';

		if (Settings::get('finance_enabled') && Settings::get('credit_accounts_enabled')
			&& isset($account) && !$is_applicant && !$is_former)
		{
			$expiration_date = self::get_expiration_date($account);
		}

		// finds total traffic of member
		if (Settings::get('ulogd_enabled'))
		{
			$mtm = new Members_traffic_Model();
			$total_traffic = $mtm->get_total_member_traffic($member->id);
			$today_traffic = $mtm->get_today_member_traffic($member->id);
			$month_traffic = $mtm->get_month_member_traffic($member->id);
		}

		// finds all contacts of main user
		$contact_model = new Contact_Model();
		$enum_type_model = new Enum_type_Model();

		// contacts of main user of member
		$contacts = $contact_model->find_all_users_contacts($user->id);

		if ($member_id != Member_Model::ASSOCIATION &&
			Settings::get('finance_enabled'))
		{
			$symbol_model = new Symbol_Model();

			if (Settings::get('variable_symbols_enabled'))
			{
				$variable_symbols = $symbol_model->get_symbols_by_member(
					$member->id,
					Symbol_Model::TYPE_VARIABLE
				);
			}

			if (Settings::get('specific_symbols_enabled'))
			{
				$specific_symbols = $symbol_model->get_symbols_by_member(
					$member->id,
					Symbol_Model::TYPE_SPECIFIC
				);
			}
		}

		$contact_types = array();
		foreach($contacts as $i => $contact)
			$contact_types[$i] = $enum_type_model->get_value($contact->type);

		// finds all users of member
		$users = ORM::factory('user')->where('member_id', $member->id)->find_all();

		// grid with lis of users
		$users_grid = new Grid(url_lang::base().'members', null, array
		(
			'separator'		   		=> '<br /><br />',
			'use_paginator'	   		=> false,
			'use_selector'	   		=> false,
		));

		if ($this->acl_check_new('Users_Controller','users') ||
			($this->session->get('user_type') == User_Model::MAIN_USER &&
			 $this->acl_check_new('Users_Controller', 'users', $member->id)))
		{
			$users_grid->add_new_button('users/add/'.$member->id, __('Add new user'));
		}
                
		$users_grid->field('id')
				->label('ID');

		$users_grid->field('name');

		$users_grid->field('surname');

		$users_grid->field('login')
				->label('Username');

		$actions = $users_grid->grouped_action_field();

		if ($this->acl_check_view('Users_Controller', 'users', $member_id))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('users/show');
		}

		if ($this->acl_check_edit('Users_Controller', 'users') ||
			($this->session->get('user_type') == User_Model::MAIN_USER &&
			 $this->acl_check_edit('Users_Controller','users',$member_id)))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('users/edit');
		}

		if ($this->acl_check_delete('Users_Controller', 'users', $member_id))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('users/delete')
					->class('delete_link');
		}

		if ($this->acl_check_view('Devices_Controller', 'devices', $member_id))
		{
			$actions->add_action('id')
					->icon_action('devices')
					->url('devices/show_by_user')
					->label('Show devices');
		}

		if (Settings::get('works_enabled') &&
			$this->acl_check_edit('Works_Controller', 'work', $member_id))
		{
			$actions->add_action('id')
					->icon_action('work')
					->url('works/show_by_user')
					->label('Show works');
		}

		$users_grid->datasource($users);
                
		// Create section with logs about notifications
		$notif_log_grid = NULL;
		
		if($is_waiting)
		{
			$member_message_model = new Members_message_Model();
			
			$notifs = $member_message_model->get_messages_by_member_id($member->id, Members_message_Model::TYPE_APPLICANT_FORM);
			
			$notif_log_grid = new Grid(url_lang::base().'members', null, array
			(
				'separator'		   		=> '<br /><br />',
				'use_paginator'	   		=> false,
				'use_selector'	   		=> false,
			));

			$notif_log_grid->field('id')
				->label('ID');

			$notif_log_grid->callback_field('email_text')
				->label('Email text')
				->callback('callback::limited_text');

			$notif_log_grid->field('emails')
				->label('Emails');

			$notif_log_grid->callback_field('sms_text')
				->label('SMS text')
				->callback('callback::limited_text');

			$notif_log_grid->field('phones')
				->label('Phones');

			$notif_log_grid->callback_field('create_date')
				->label('Date and time')
				->callback('callback::datetime');
			
			$notif_log_grid->datasource($notifs);
		}                        

		// membership interrupts
		if (Settings::get('membership_interrupt_enabled'))
		{
			$membership_interrupts = ORM::factory('membership_interrupt')->get_all_by_member($member_id);

			$membership_interrupts_grid = new Grid('members', null, array
			(
				'separator'		   		=> '<br /><br />',
				'use_paginator'	   		=> false,
				'use_selector'	   		=> false,
			));

			if ($this->acl_check_new(get_class($this), 'membership_interrupts', $member_id))
			{
				$membership_interrupts_grid->add_new_button(
					'membership_interrupts/add/'.$member_id,
					__('Add new interrupt of membership'),
					array
					(
						'title' => __('Add new interrupt of membership'),
						'class' => 'popup_link'
					)
				);
			}

			$membership_interrupts_grid->field('id')
				->label('ID');

			$membership_interrupts_grid->field('from')
				->label(__('Date from'));

			$membership_interrupts_grid->field('to')
				->label(__('Date to'));

			$membership_interrupts_grid->callback_field('end_after_interrupt_end')
				->callback('callback::boolean')
				->class('center')
				->label('End membership after end');

			$membership_interrupts_grid->field('comment');

			$actions = $membership_interrupts_grid->grouped_action_field();

			if ($this->acl_check_edit(get_class($this), 'membership_interrupts', $member_id))
			{
				$actions->add_action('id')
					->icon_action('edit')
					->url('membership_interrupts/edit')
					->class('popup_link');
			}

			if ($this->acl_check_delete(get_class($this), 'membership_interrupts'))
			{
				$actions->add_action('id')
					->icon_action('delete')
					->url('membership_interrupts/delete')
					->class('delete_link');
			}

			$membership_interrupts_grid->datasource($membership_interrupts);
		}

		if (Settings::get('redirection_enabled'))
		{
			// activated redirections of member, including short statistic of whitelisted IP addresses

			$ip_model = new Ip_address_Model();

			$total_ips = $ip_model->count_ips_and_redirections_of_member($member_id);

			// limit check
			if (($sql_offset = ($page - 1) * $limit_results) > $total_ips)
				$sql_offset = 0;

			$ip_addresses = $ip_model->get_ips_and_redirections_of_member(
					$member_id, $sql_offset, $limit_results,
					$order_by, $order_by_direction
			);

			$redir_grid = new Grid('members', null, array
			(
				'use_selector'				=> false,
				'selector_min'				=> 20,
				'current'					=> $limit_results,
				'base_url'					=> Config::get('lang'). '/members/show/' . $member_id . '/'
											. $limit_results.'/'.$order_by.'/'.$order_by_direction,
				'uri_segment'				=> 'page',
				'total_items'				=> $total_ips,
				'items_per_page' 			=> $limit_results,
				'style'						=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
				'variables'					=> $member_id . '/',
				'url_array_ofset'			=> 1
			));

			if ($this->acl_check_new('Redirect_Controller', 'redirect') &&
				$total_ips < 1000) // limited count
			{
				$redir_grid->add_new_button(
						'redirect/activate_to_member/'.$member_id,
						__('Activate redirection to member'), array(),
						help::hint('activate_redirection_to_member')
				);
			}

			$redir_grid->order_callback_field('ip_address')
					->label(__('IP address'))
					->callback('callback::ip_address_field');

			$redir_grid->order_callback_field('whitelisted')
					->label(__('Whitelist').'&nbsp;'.help::hint('whitelist'))
					->callback('callback::whitelisted_field');

			$redir_grid->order_callback_field('message')
					->label(__('Activated redirection').'&nbsp;'.help::hint('activated_redirection'))
					->callback('callback::message_field');

			if ($this->acl_check_view('Messages_Controller', 'member'))
			{
				$redir_grid->callback_field('ip_address')
						->label(__('Preview').'&nbsp;'.help::hint('redirection_preview'))
						->callback('callback::redirection_preview_field');
			}

			if ($this->acl_check_delete('Redirect_Controller', 'redirect'))
			{
				$redir_grid->callback_field('redirection')
						->label(__('Canceling of message for redirection'))
						->callback('callback::cancel_redirection_of_member');
			}

			$redir_grid->datasource($ip_addresses);

		}

		/********** BUILDING OF LINKS   *************/

		$member_links = array();
		$user_links = array();

		// member edit link
		if (!$is_former &&
			$this->acl_check_edit(get_class($this), 'members', $member->id))
		{
			$member_links[] = html::anchor(
					'members/edit/'.$member->id,
					__('Edit'),
					array
					(
						'title' => __('Edit')
					)
			);
		}

		// contracts
		if (!$is_former &&  $member->id != Member_Model::ASSOCIATION &&
			$this->acl_check_view('Contracts_Controller', 'contract', $member->id))
		{
			$member_links[] = html::anchor(
					'contracts/show_by_member/'.$member->id,
					__('Show contracts')
			);
		}

		if (Settings::get('finance_enabled'))
		{
			// members's transfers link
			if (!$is_association && Settings::get('credit_accounts_enabled') &&
				$this->acl_check_view('Accounts_Controller', 'transfers', $member->id))
			{
				$member_links[] = html::anchor(
						'transfers/show_by_account/'.$account->id, __('Show transfers')
				);
			}

			// member's tariffs link
			if ($this->acl_check_view(get_class($this), 'fees', $member->id))
			{
				$member_links[] = html::anchor(
						'members_fees/show_by_member/'.$member->id, __('Show tariffs')
				);
			}

			// members's invoices link
			if (!$is_association &&
				$this->acl_check_view('Invoices_Controller', 'invoices', $member->id))
			{
				$member_links[] = html::anchor(
						'invoices/show_by_member/'.$member->id, __('Show invoices')
				);
			}

			// members's vouchers
			if (!$is_association && Settings::get('vouchers_enabled') &&
				$this->acl_check_view('Vouchers_Controller', 'vouchers', $member->id))
			{
				$member_links[] = html::anchor(
						'vouchers/show_by_member/'.$member->id, __('Show vouchers')
				);
			}
		}

		if (!$is_association)
		{
			if (!$is_former)
			{
				// allowed subnets are enabled
				if (Settings::get('allowed_subnets_enabled') &&
					$this->acl_check_view('Allowed_subnets_Controller', 'allowed_subnet', $member->id))
				{
					$member_links[] = html::anchor(
							'allowed_subnets/show_by_member/'.$member->id,
							__('Allowed subnets'),
							array
							(
								'title' => __('Show allowed subnets'),
								'class' => 'popup_link'
							)
					);
				}

			}

			if (Settings::get('phone_invoices_enabled') &&
					$this->acl_check_view('Phone_groups_Controller', 'phone_groups', $member->id))
				{
					$member_links[] = html::anchor(
							'phone_groups/show_by_member/'.$member->id,
							__('Phone groups'));
				}

			if (module::e('notification'))
			{
				if ($this->acl_check_new('Notifications_Controller', 'member'))
				{
					$member_links[] = html::anchor(
							'notifications/member/'.$member->id, __('Notifications'),
							array('title' => __('Set notification to member'))
					);
				}

				if ($this->acl_check_view('Members_whitelists_Controller', 'whitelist'))
				{
					$member_links[] = html::anchor(
							'members_whitelists/show_by_member/'.$member->id, __('Whitelists')
					);
				}
			}

			// export contacts
			if ($this->acl_check_view('Members_Controller', 'members'))
			{
				$member_links[] = html::anchor(
						'members/export/' . $member_id,
						__('Export'),
						array
						(
							'title' => __('Export'),
							'class' => 'popup_link'
						)
				);
			}

			// access control
			if (Settings::get('registrations_enabled') && $this->acl_check_view(get_class($this), 'registration_export', $member->id))
			{
				$member_links[] = html::anchor(
						'members/registration_export/'.$member->id,
						__('Export of registration'),
						array
						(
							'title' => __('Export of registration'),
							'class' => 'popup_link'
						)
				);
			}

			if ($this->acl_check_edit('Members_Controller', 'notification_settings', $member->id))
			{
				$member_links[] = html::anchor(
						'members/settings/'.$member->id,
						__('Edit member settings'),
						array
						(
							'class' => 'popup_link'
						)
				);
			}

			if (!$is_applicant)
			{
				if (!$is_former && !$is_waiting)
				{
					// end membership link
					if ($this->acl_check_edit(get_class($this), 'members') &&
						!$end_membership)
					{
						$member_links[] = html::anchor(
								'members/end_membership/'.$member->id,
								__('End membership'),
								array
								(
									'title' => __('End membership'),
									'class' => 'popup_link'
								)
						);
					}
				}
                                else if($is_waiting)
                                {
                                        // Activation
					if ($this->acl_check_edit(get_class($this), 'members'))
					{
                                                // Activation
                                                $m = __('Do you want to activate membership of this member');
                                                $member_links[] = html::anchor(
                                                                'members/activate_membership/'.$member->id,
                                                                __('Activate membership')
                                                );
                                            
                                                //Open form for membership request
                                                $member_links[] = html::anchor(
								'members/applicant_form/'.$member->remote_access_hash,
								__('Open applicant form'),
                                                                array
								(
									'title'     => __('Open applicant form'),
                                                                        'target'    => '_blank'
								)
						);
                                                
                                                //Delete waiting member
                                                $member_links[] = html::anchor(
								'members/delete_waiting_member/'.$member->id,
								__('Delete waiting member'),
                                                                array
								(
									'title'     => __('Delete waiting member'),
                                                                        'class'     => 'delete_link'
								)
						);
                                                
                                                
					}
                                }
				else
				{
					// restore membership link
					if ($this->acl_check_edit(get_class($this), 'members'))
					{
						$m = __('Do you want to restore membership of this member');
						$member_links[] = html::anchor(
								'members/restore_membership/'.$member->id,
								__('Restore membership'), array
								(
									'onclick' => 'return window.confirm(\''.$m.'?\')'
								)
						);
					}

					// only former member without debt can transfer his membership
					if ($member->get_balance() >= 0)
					{
						// add new membership transfer
						if (!$membership_transfer_from_member)
						{
							if ($this->acl_check_new('Membership_transfers_Controller', 'membership_transfer', $member->id))
							{
								$member_links[] = html::anchor(
										'membership_transfers/add/'.$member_id,
										__('Add membership transfer'),
										array('class' => 'popup_link')
								);
							}
						}
						// edit membership transfer
						else
						{
							if ($this->acl_check_edit('Membership_transfers_Controller', 'membership_transfer', $member->id))
							{
								$member_links[] = html::anchor(
										'membership_transfers/edit/'.$membership_transfer_from_member->id,
										__('Edit membership transfer'),
										array('class' => 'popup_link')
								);
							}

							if ($this->acl_check_delete('Membership_transfers_Controller', 'membership_transfer', $member->id))
							{
								$member_links[] = html::anchor(
										'membership_transfers/delete/'.$membership_transfer_from_member->id,
										__('Delete membership transfer'),
										array('class' => 'delete_link')
								);
							}
						}
					}
				}
			}
		}



		// user show link
		if ($this->acl_check_view('Users_Controller', 'users', $member->id))
		{
			$user_links[] = html::anchor('users/show/'.$user->id, __('Show'));
		}

		// user edit link
		if (!$is_former &&
			$this->acl_check_edit('Users_Controller','users', $member->id))
		{
			$user_links[] = html::anchor(
				'users/edit/'.$user->id, __('Edit'),
				array
				(
					'title' => __('Edit'),
					'class' => 'popup_link'
				)
			);
		}

		if ($this->user_id == $user->id)
		{
			$user_links[] = html::anchor(
					'user_favourite_pages/show_all', __('Favourites')
			);
		}

		// user's devices link
		if (Settings::get('networks_enabled') &&
			$this->acl_check_view('Devices_Controller', 'devices', $member->id))
		{
			$user_links[] = html::anchor(
					'devices/show_by_user/'.$user->id,
					__('Show devices')
			);
		}

		// connection requests
		if (Settings::get('connection_request_enable') &&
			$this->acl_check_view('Connection_Requests_Controller', 'request', $member->id))
		{
			$user_links[] = html::anchor(
					'connection_requests/show_by_member/'.$member->id,
					__('Show connection requests')
			);
		}

		if (!$is_association && module::e('approval'))
		{
			// user's works link
			if (Settings::get('works_enabled') &&
				$this->acl_check_view('Works_Controller', 'work', $member->id))
			{
				$user_links[] = html::anchor(
						'works/show_by_user/'.$user->id,
						__('Show works')
				);
			}

			// user's work reports link
			if (Settings::get('works_enabled') &&
				$this->acl_check_view('Works_Controller', 'work', $member->id))
			{
				$user_links[] = html::anchor(
						'work_reports/show_by_user/'.$user->id,
						__('Show work reports')
				);
			}

			// user's requests link
			if ($this->acl_check_view('Requests_Controller', 'request', $member->id))
			{
				$user_links[] = html::anchor(
						'requests/show_by_user/'.$user->id,
						__('Show requests')
				);
			}
		}

		// member is not former
		if (!$is_former)
		{   
			// change password link
			if ($this->acl_check_edit('Users_Controller', 'password', $member->id) &&
				!($user->is_user_in_aro_group($user->id, Aro_group_Model::ADMINS) &&
					$user->id != $this->user_id
				))
			{
				$user_links[] = html::anchor(
						'users/change_password/'.$user->id, __('Change password'),
						array
						(
							'title' => __('Change password'),
							'class' => 'popup_link'
						)
				);
			}

			// change application password link
			if ($this->acl_check_edit('Users_Controller', 'application_password', $member->id))
			{
				$user_links[] = html::anchor(
						'users/change_application_password/'.$user->id,
						__('Change application password'),
						array
						(
							'title' => __('Change application password'),
							'class' => 'popup_link'
						)
				);
			}
		}

		// Form for user contact info validations
		if ($this->acl_check_edit('Users_Controller','users', $member->id))
		{
			$user_links[] = html::anchor(
					'export/show_by_member/'.$member->id,
					__('Show connection requests')
			);
		}

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view(get_class($this),'members'))
				->disable_translation()
				->text($member);


		// view
		$view = new View('main');
		$view->title = $title;
		$view->breadcrumbs = $breadcrumbs->html();
		$view->action_logs = action_logs::object_last_modif($member, $member_id);
		$view->content = new View('members/show');
		$view->content->title = $title;
		$view->content->member = $member;
		$view->content->user = $user;
		$view->content->user_name = $user_name;
		$view->content->users_grid = $users_grid;
		$view->content->notif_grid = $notif_log_grid;
		$view->content->redir_grid = Settings::get('redirection_enabled') ? $redir_grid : '';
		$view->content->voip_grid = (Settings::get('voip_enabled')) ? $voip_grid : '';
		$view->content->membership_interrupts_grid = Settings::get('membership_interrupt_enabled') ?
																	$membership_interrupts_grid : '';
		$view->content->contacts = $contacts;
		$view->content->contact_types = $contact_types;
		$view->content->variable_symbols = (isset($variable_symbols)) ? $variable_symbols : NULL;
		$view->content->specific_symbols = (isset($specific_symbols)) ? $specific_symbols : NULL;
		$view->content->expiration_date = $expiration_date;
		$view->content->entrance_fee_paid = (isset($entrance_fee_paid)) ? $entrance_fee_paid : NULL;
		$view->content->entrance_fee_left = (isset($entrance_fee_left)) ? $entrance_fee_left : NULL;
		$view->content->account = (isset($account)) ? $account : NULL;
		$view->content->fee = (isset($fee)) ? $fee : NULL;
		$view->content->comments = (isset($account)) ? $account->get_comments() : '';
		$view->content->address = (isset($address)) ? $address : '';
		$view->content->map_query = $map_query;
		$view->content->map_domicile_query = isset($map_d_query) ? $map_d_query : '';
        $view->content->lang = Config::get('lang');
		$view->content->gps = $gps;
		$view->content->domicile_address = (isset($domicile_address)) ? $domicile_address : '';
		$view->content->domicile_town = (isset($domicile_town)) ? $domicile_town : '';
		$view->content->domicile_country = (isset($domicile_country)) ? $domicile_country : '';
		$view->content->domicile_gps = $domicile_gps;
		$view->content->town = (isset($town)) ? $town : '';
		$view->content->country = (isset($country)) ? $country : '';
		$view->content->voip_accounts = (Settings::get('voip_enabled')) ? $voip_accounts : NULL;
		$view->content->count_voip = (Settings::get('voip_enabled')) ? count($voip) : 0;
		$view->content->total_traffic = @$total_traffic;
		$view->content->today_traffic = @$today_traffic;
		$view->content->month_traffic = @$month_traffic;
		$view->content->membership_transfer_from_member = isset($membership_transfer_from_member) ? $membership_transfer_from_member : NULL;
		$view->content->membership_transfer_to_member = $membership_transfer_to_member;
		$view->content->member_links = implode(' | ', $member_links);
		$view->content->user_links = implode(' | ', $user_links);
		$view->content->is_association = $is_association;
		$view->content->invoice_sequence = $member->get_invoice_sequence();
		$view->content->bank_account = $member->get_bank_account();
		$view->render(TRUE);
	} // end of show function



	/**
	 * Gets expiration date of member's payments.
	 *
	 * @author Michal Kliment, Ondrej Fibich
	 * @param object $account
	 * @return string
	 */
	public static function get_expiration_date($account)
	{
		// member's actual balance
		$balance = $account->balance;

		$transfer_model = new Transfer_Model();

		$close_date = date_parse(
			date::get_closses_deduct_date_to(
				$transfer_model->get_last_transfer_datetime_of_account($account->id)
			)
		);

		// date
		$day = $close_date['day'];
		$month = $close_date['month'];
		$year = $close_date['year'];

		// balance is in positive, we will go to the future
		if ($balance > 0)
		{
			$sign = 1;
		}
		// balance is in negative, we will go to the past
		else
		{
			$sign = -1;
		}

		// ttl = time to live - it is count how many ending conditions
		// will have to happen to end cycle
		// negative balance needs one extra more
		$ttl =  ($balance < 0) ? 2 : 1;

		$payments = array();

		// finds entrance date of member
		$entrance_date_str = date::get_closses_deduct_date_to($account->member->entrance_date);
		$entrance_date = date_parse($entrance_date_str);

		// finds debt payment rate of entrance fee
		$debt_payment_rate = ($account->member->debt_payment_rate > 0)
				? $account->member->debt_payment_rate : $account->member->entrance_fee;

		// finds all debt payments of entrance fee
		self::find_debt_payments(
				$payments, $entrance_date['month'], $entrance_date['year'],
				$account->member->entrance_fee, $debt_payment_rate
		);

		// finds all member's devices with debt payments
		$devices = ORM::factory('device')->get_member_devices_with_debt_payments($account->member_id);

		foreach ($devices as $device)
		{
			// finds buy date of this device
			$buy_date = date_parse(date::get_closses_deduct_date_to($device->buy_date));

			// finds all debt payments of this device
			self::find_debt_payments(
					$payments, $buy_date['month'], $buy_date['year'],
					$device->price, $device->payment_rate
			);
		}

		$fee_model = new Fee_Model();

		// protection from unending loop
		$too_long = FALSE;

		// finds min and max date = due to prevent before unending loop
		$min_fee_date = $fee_model->get_min_fromdate_fee_by_type ('regular member fee');
		$max_fee_date = $fee_model->get_max_todate_fee_by_type ('regular member fee');

		while (true)
		{
			$date = date::create(date::get_deduct_day_to($month, $year), $month, $year);

			// date is bigger/smaller than max/min fee date, ends it (prevent before unending loop)
			if (($sign == 1 && $date > $max_fee_date) || ($sign == -1 && $date < $min_fee_date))
				break;

			// finds regular member fee for this month
			$fee = $fee_model->get_regular_member_fee_by_member_date($account->member_id, $date);

			// if exist payment for this month, adds it to the fee
			if (isset($payments[$year][$month]))
				$fee += $payments[$year][$month];

			// attributed / deduct fee to / from balance
			$balance -= $sign * $fee;

			if ($sign == -1 && $balance == 0)
				$ttl--;

			if ($balance * $sign < 0)
				$ttl--;

			if ($ttl == 0)
				break;

			$month += $sign;

			if ($month == 0 OR $month == 13)
			{
				$month = ($month == 13) ? 1 : 12;
				$year += $sign;
			}
		}

		$month--;
		if ($month == 0)
		{
			$month = 12;
			$year--;
		}

		$date = date::create(date::days_of_month($month), $month, $year);

		if (strtotime($date) < strtotime($entrance_date_str))
			$date = $entrance_date_str;

		return $date;
	}

	/**
	 * It stores debt payments into double-dimensional array (indexes year, month)
	 *
	 * @author Michal Kliment
	 * @param array $payments
	 * @param int $month
	 * @param int $year
	 * @param float $payment_left
	 * @param float $payment_rate
	 */
	protected static function find_debt_payments(
			&$payments, $month, $year, $payment_left, $payment_rate)
	{
		while ($payment_left > 0)
		{
			if ($payment_left > $payment_rate)
				$payment = $payment_rate;
			else
				$payment = $payment_left;

			if (isset($payments[$year][$month]))
				$payments[$year][$month] += $payment;
			else
				$payments[$year][$month] = $payment;

			$month++;
			if ($month > 12)
			{
				$year++;
				$month = 1;
			}
			$payment_left -= $payment;
		}
	}

	/**
	 * Function adds new member to database.
	 * 
	 * @param $import_id - member_id for importing data from another freenetis
	 * 
	 * Creates user of type member assigned to this member.
	 * 
	 * Added import from another Freenetis using REST API 
	 */
	public function add($import_id = NULL, $type_id = null)
	{
		// access rights
		if (!$this->acl_check_new(get_class($this),'members'))
		{
			Controller::error(ACCESS);
		}       
		
		// data structure
		$import_data = (object) array
		(
			'member'            => new Member_Model(),
			'user'              => new User_Model(),
			'address_point'     => new Address_point_Model(),
			'address_point_str' => '',
			'ap_gpsx' => '',
			'ap_gpsy' => '',
			'address_point_dom' => new Address_point_Model(),
			'ap_dom_gpsx' => '',
			'ap_dom_gpsy' => '',
			'address_point_dom_str' => '',
			'emails'            => array(),
			'phones'            => array()
		);

		$enum_types = new Enum_type_Model();
		
		$ruian = new Ruian();

		$allow_empty = $type_id == $enum_types->get_type_id('Pre-approved member');

		// Load data from remote server
		if($import_id)
		{
			$is_imported = ORM::factory('member')->where('import_id', $import_id)->find();

			if($is_imported->id)
			{
					status::error(__('Member(ID:%s) with [import_id = %s] is already in DB.', array($is_imported->id, $import_id)));
					$this->redirect('members/add');
			}

			$endpoint_uri = '/export/member/' . $import_id;

			try
			{
				$api = new API_request();

				$loaded_data = $api->send_request($endpoint_uri);

				$address_point_model = new Address_point_Model();

				$import_data = $loaded_data;

				if(json_encode($import_data) == 'null' || empty(json_encode($import_data)))
						throw new Exception('No data recieved from remote server.');

				// Get address point 
				if(isset($import_data->address_point->country))
				{
					$country = ORM::factory('country')->where('country_name', $import_data->address_point->country)
								->find();

					if($country->id)
					{
						$address_point_id = $address_point_model->find_address_point(
								$import_data->address_point->town, 
								$import_data->address_point->quarter, 
								$import_data->address_point->zip_code, 
								$import_data->address_point->street, 
								$import_data->address_point->street_number,
								$country->country_iso);

						$ap = new Address_point_Model($address_point_id);

						$import_data->address_point->town = $ap->town_id;
						$import_data->address_point->country = $ap->country_id;
						$import_data->address_point->street = $ap->street_id;
						$import_data->address_point->street_number = $ap->street_number;
						$import_data->address_point_str = $ap->to_str();

						// Find GPS if exists
						$candidates = $ruian->find_candidates($ap->to_str());

						if(count($candidates) == 1 && isset($candidates[0]['gps']))
						{
							$import_data->ap_gpsx = $candidates[0]['gps']['y'];
							$import_data->ap_gpsy = $candidates[0]['gps']['x'];
						}
					}
				}
				else
				{
					$import_data->address_point = new Address_point_Model();
				}	

				// Get domicile address point
				if(isset($import_data->address_point_dom->country))
				{
					$country = ORM::factory('country')->where('country_name', $import_data->address_point_dom->country)
								->find();

					if($country->id)
					{
						$address_point_id = $address_point_model->find_address_point(
								$import_data->address_point_dom->town, 
								$import_data->address_point_dom->quarter, 
								$import_data->address_point_dom->zip_code, 
								$import_data->address_point_dom->street, 
								$import_data->address_point_dom->street_number,
								$country->country_iso);

						$ap =  new Address_point_Model($address_point_id);

						$import_data->address_point_dom->town = $ap->town_id;
						$import_data->address_point_dom->country = $ap->country_id;
						$import_data->address_point_dom->street = $ap->street_id;
						$import_data->address_point_dom->street_number = $ap->street_number;
						$import_data->address_point_dom_str = $ap->to_str();

						// Find GPS if exists
						$candidates = $ruian->find_candidates($ap->to_str());

						if(count($candidates) == 1 && isset($candidates[0]['gps']))
						{
							$import_data->ap_dom_gpsx = $candidates[0]['gps']['y'];
							$import_data->ap_dom_gpsy = $candidates[0]['gps']['x'];
						}
					}
				}
				else
				{
					$import_data->address_point_dom = new Address_point_Model();
				}

				// Remove default country code from number
				$country = new Country_Model(Settings::get('default_country'));

				if(isset($import_data->phones[0]) && substr($import_data->phones[0], 0, strlen($country->country_code)) == $country->country_code)
				{
					$import_data->phones[0] = substr($import_data->phones[0], strlen($country->country_code));
				}

			} 
			catch (Exception $ex) 
			{
					status::warning($ex->getMessage());
					$this->redirect('members/add');
			}
		}
		
		$types = $enum_types->get_values(Enum_type_Model::MEMBER_TYPE_ID);
		asort($types);
		
		$bank_accounts = array
		(
			NULL => '----- ' . __('Select account') . ' -----'
		) + ORM::factory('bank_account')
			->where('member_id', Member_Model::ASSOCIATION)
			->select_list();
		
		$fee_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + ORM::factory('enum_type')->get_values(Enum_type_Model::FEE_TYPE_ID);
		
		$fees = array
		(
			NULL => '----- ' . __('Select fee') . ' -----'
		) + ORM::factory('fee')->select_list_enabled('count', 'DESC');
		
		$speed_class_model = new Speed_class_Model();
			
		$members_default_class = $speed_class_model->get_members_default_class();

		$members_default_class_id = $members_default_class ? $members_default_class->id : NULL;

		$speed_classes = array
		(
			NULL => '----- ' . __('Select speed class') . ' -----'
		) + $speed_class_model->select_list();

		$cto_connection_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + ORM::factory('cto_connection_type')
				->where('enabled', TRUE)
				->select_list('id', 'short_name');

		$phone_group_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + Phone_group_Model::get_types();

		$invoicing_periods = array
		(
			NULL => '---- ' . __('Select period') . ' -----'
		) + Members_fee_Model::get_invoicing_periods();

		$invoicing_types = array
		(
			NULL => '----- ' . __('Select type') . ' -----'
		) + Members_fee_Model::get_invoicing_types();

		$account_assignments = array
		(
			NULL => '----- ' . __('Select account assignment') . ' -----'
		) + ORM::factory('account_assignment')->select_list();

		$orders = array
		(
			NULL => '----- ' . __('Select order') . ' -----'
		) + ORM::factory('order')->select_list();

		// start entrance date
		$association = new Member_Model(Member_Model::ASSOCIATION);
		$entrace_start_year = date('Y', strtotime($association->entrance_date));

		// cannot add former member
		unset($types[Member_Model::TYPE_FORMER]);
		unset($types[Member_Model::TYPE_APPLICANT]);

		// regular member by default
		if(!$type_id)
			$type_id = $enum_types->get_type_id('Regular member');

		/**
		 * @todo Add new settings for entrance fee
		 */
		$entrance_fee = 0;

		// countries
		$arr_countries = ORM::factory('country')->where('enabled', 1)->select_list('id', 'country_name');

		// streets
		$arr_streets = array
		(
			NULL => '--- ' . __('Without street') . ' ---'
		) + ORM::factory('street')->select_list('id', 'street');

		// towns with zip code and quarter
		$arr_towns = array
		(
			NULL => '--- ' . __('Select town') . ' ---'
		) + ORM::factory('town')->select_list_with_quater();

		// phone prefixes
		$country_model = new Country_Model();
		$phone_prefixes = $country_model->select_country_code_list();                
                
		$this->_member_id = NULL;
                
		// form
		$form = new Forge();
                
		$form->group('Basic information');

		$sequence_model = new Sequence_Model();

		$sequences = array
		(
			NULL => '----- ' . __('Select sequence') . ' -----'
		) + $sequence_model
			->where(array
			(
				'active' => TRUE,
				'type' => Sequence_Model::TYPE_MEMBER
			))
			->select_list();
			
		$invoice_sequences = array
		(
			NULL => '----- ' . __('Select sequence') . ' -----'
		) + $sequence_model
			->where(array
			(
				'active' => TRUE,
				'type' => Sequence_Model::TYPE_INVOICE
			))
			->select_list();

		$form->dropdown('sequence_id')
			->options($sequences)
			->selected(Settings::get('default_member_order_number_sequence'))
			->label('Sequence')
			->add_button('sequences', 'add', Sequence_Model::TYPE_MEMBER)
			->callback(array($this, 'valid_sequence'))
			->class('combobox');

		$form->input('order_number')
			->label('Order number2')
			->callback(array($this, 'valid_order_number'));
		
		$form->dropdown('type')
			->options($types)
			->rules('required')
			->selected($type_id)
			->class('combobox');
                
		$form->input('import_id')
			->label('Import id')
			->value($import_id ? $import_id : null);
                
		$form->input('title1')
			->label('Pre title')
			->rules('length[3,40]')
			->value($import_data->user->pre_title);

		$form->input('name')
			->rules(($allow_empty ? '' : 'required|') . 'length[1,30]')
			->value($import_data->user->name);

		$form->input('middle_name')
			->rules('length[1,30]')
			->value($import_data->user->middle_name);

		$form->input('surname')
			->rules(($allow_empty ? '' : 'required|') . 'length[1,60]')
			->value($import_data->user->surname);

		$form->input('title2')
			->label('Post title')
			->rules('length[1,30]')
			->value($import_data->user->pre_title);			
		
		$form->input('membername')
			->label('Name of organization')
			->help(help::hint('member_name'))
			->rules('length[1,100]')
			->value($import_data->member->name);

		// access control
		if ($this->acl_check_new('Members_Controller', 'organization_id'))
		{
			$form->input('organization_identifier')
				->rules('length[3,20]')
				->value($import_data->member->organization_identifier);
		}

		// access control
		if ($this->acl_check_new('Members_Controller', 'vat_organization_identifier'))
		{
			$form->input('vat_organization_identifier')
				->rules('length[3,30]')
				->value($import_data->member->vat_organization_identifier);
		}

		$form->input('identity_card_number');

		$form->input('birth_certificate_number');

		$contract_group = $form->group('Contract');

		$contract_group->checkbox('contract_add')
			->label('Add contract')
			->checked(!$allow_empty);
		
		$contract_group->input('contract_num')
			->label('Number')
			->value($import_id != '' ? $import_id . "/" . date('Y') : "");
		
		$contract_group->textarea('contract_comment')
			->rules('length[0,140]')
			->label('comment');
		
		$contract_group->date('start_date')
			->label('Start date')
			->value(strtotime(date('Y-m-d', strtotime(' +1 day'))))
			->callback(array($this, 'valid_start_date'));
		
		$contract_group->date('end_date')
			->label('End date');
		
		$contract_group->input('duration')
			->value(24)
			->rules('valid_numeric')
			->class('increase_decrease_buttons');
		
		$contract_group->checkbox('auto_switch_to_indefinite')
			->label('Automatically switch to indefinite period')
			->checked(TRUE)
			->help(help::hint('auto_switch_to_indefinite'));

		$fee_group = $form->group('Tariff');
		
		$fee_group->checkbox('fee_add')
			->label('Add fee')
			->checked(!$allow_empty);
			
		$fee_group->dropdown('fee_type_id')
			->label('Fee type')
			->class('combobox')
			->options($fee_types)
			->selected(Settings::get('default_fee_type_member_add'));
			
		$fee_group->dropdown('cto_connection_type_id')
			->label('Connection type according to CTO')
			->class('combobox')
			->options($cto_connection_types)
			->callback(array($this, 'valid_cto_connection_type'));
	
		$fee_group->dropdown('speed_class_id')
			->label('Speed class')
			->class('combobox')
			->options($speed_classes)
			->callback(array($this, 'valid_speed_class'))
			->add_button('speed_classes');
		
		$fee_group->dropdown('fee_id')
			->options($fees)
			->label('Fee')
			->class('combobox')
			->add_button('fees');
		
		$fee_group->input('fee_amount')
			->rules('valid_numeric')
			->label('Amount');
			
		$fee_group->input('fee_minimal_invoice_amount')
			->rules('valid_numeric')
			->value(Settings::get('automatic_invoicing_minimum_price'))
			->label('Minimal invoice amount');

		$fee_group->input('fee_minimal_fulfilment_amount')
			->rules('valid_numeric')
			->label('Minimal fulfilment amount');

		$fee_group->date('fee_activation_date')
			->label('Activation date')
			->value(strtotime(date('Y-m-d', strtotime(' +1 day'))))
			->callback(array($this, 'valid_fee_activation_date'));

		$fee_group->date('fee_deactivation_date')
			->label('Deactivation date')
			->value(0)
			->callback(array($this, 'valid_fee_deactivation_date'));

		$fee_group->textarea('fee_comment')
			->label('Comment');

		$phone_group_group = $form->group('Phone group');

		$phone_group_group->input('phone_group_name')
			->label('Name')
			->rules('length[3,200]')
			->callback(array($this, 'valid_phone_group'));

		$phone_group_group->dropdown('phone_group_type')
			->label('Type')
			->options($phone_group_types)
			->callback(array($this, 'valid_phone_group'))
			->class('combobox');
		
		$invoicing_group = $form->group('Invoicing');

		$invoicing_group->checkbox('invoicing')
			->label('Invoicing');
			
		$invoicing_group->dropdown('invoice_sequence_id')
			->options($invoice_sequences)
			->label('Sequence for invoices')
			->class('combobox');
			
		$invoicing_group->dropdown('bank_account_id')
			->options($bank_accounts)
			->label('Bank account')
			->class('combobox');

		$invoicing_group->checkbox('invoicing_auto')
			->label('Automatic invoicing');

		$invoicing_group->dropdown('invoicing_period')
			->options($invoicing_periods)
			->callback(array($this, 'valid_invoicing_period'))
			->class('combobox');

		$invoicing_group->dropdown('invoicing_type')
			->options($invoicing_types)
			->callback(array($this, 'valid_invoicing_type'))
			->class('combobox');

		$invoicing_group->input('due_days')
			->label('Due days')
			->value(Settings::get('automatic_invoicing_due_days'))
			->callback(array($this, 'valid_due_days'));

		$invoicing_group->dropdown('account_assignment_id')
			->options($account_assignments)
			->label('Account assignment')
			->class('combobox')
			->add_button('account_assignments');

		$invoicing_group->dropdown('order_id')
			->options($orders)
			->label('Order2')
			->class('combobox')
			->add_button('orders');

		$invoicing_group->checkbox('invoicing_grouped')
			->label('Grouping items')
			->help('members_fees_invoicing_grouped');

		$invoicing_group->checkbox('invoicing_with_date')
			->label('Invoicing with date')
			->checked(TRUE)
			->help('members_fees_invoicing_with_date');

		$invoicing_group->checkbox('invoicing_with_number')
			->label('Invoicing with number')
			->checked(TRUE)
			->help('members_fees_invoicing_with_number');
                
		$form->group('Login data');

		$gen_login = 'u_' . strtotime('now');

		$form->input('login')
			->label('Username')
			->rules('required|length[5,20]')
			->callback(array($this, 'valid_username'))
			->value(!$allow_empty ? $import_data->user->login : $gen_login);

		$pass_min_len = Settings::get('security_password_length');

		$form->password('password')
			->label('Password')
			->help(help::hint('password'))
			->rules('required|length['.$pass_min_len.',50]')
			->value($allow_empty ? $gen_login : '')
			->class('main_password');

		$form->password('confirm_password')
			->rules('required|length['.$pass_min_len.',50]')
			->value($allow_empty ? $gen_login : '')
			->matches($form->password);

		$form->group('Address of connecting place');

		// If address database application is set show new form
		if($ruian->is_connected())
		{
			$form->checkbox('simple_adress_format')
				->label(__(
					'Use simple address format'
				))
				->value('1')
				->checked(true);

			$form->input('simple_address')
				->label('Address point')
				->value(property_exists($import_data, 'address_point_str') ? $import_data->address_point_str : "")
				->style('width: 400px;');

			$form->dropdown('town_id')
				->label('Town')
				->options($arr_towns)
				->style('width:200px')
				->add_button('towns');

			$form->dropdown('street_id')
				->label('Street')
				->options($arr_streets)
				->style('width:200px')
				->add_button('streets');

			$form->input('street_number')
				->rules('length[1,50]');

			$form->dropdown('country_id')
				->label('Country')
				->options($arr_countries)
				->style('width:200px')
				->selected(Settings::get('default_country'));
		}
		else
		{
			if(!empty(Settings::get('ruian_url')))
			{
				status::warning('Cannot connect to RUIAN server.');
			}
			
			$form->dropdown('town_id')
				->label('Town')
				->rules($allow_empty ? '' : 'required')
				->options($arr_towns)
				->style('width:200px')
				->add_button('towns')
				->selected($import_data->address_point->town)
				->class('combobox');

			$form->dropdown('street_id')
				->label('Street')
				->options($arr_streets)
				->style('width:200px')
				->add_button('streets')
				->selected($import_data->address_point->street)
				->class('combobox');

			$form->input('street_number')
				->rules('length[1,50]')
				->value($import_data->address_point->street_number);

			$form->dropdown('country_id')
				->label('Country')
				->rules($allow_empty ? '' : 'required')
				->options($arr_countries)
				->style('width:200px')
				->selected($import_data->address_point->country)
				->class('combobox');
		}

		$form->input('gpsx')
			->label(__('GPS').'&nbsp;X:&nbsp;'.help::hint('gps_coordinates'))
			->value(property_exists($import_data, 'ap_gpsx') ? $import_data->ap_gpsx : "")
			->rules('gps');

		$form->input('gpsy')
			->label(__('GPS').'&nbsp;Y:&nbsp;'.help::hint('gps_coordinates'))
			->value(property_exists($import_data, 'ap_gpsy') ? $import_data->ap_gpsy : "")
			->rules('gps');

		$form->group('Address of domicile');

		$form->checkbox('use_domicile')
			->label(__(
					'Address of connecting place is different than address of domicile'
			))
			->checked($import_data->address_point_dom->town != '');

		if($ruian->is_connected())
		{
			$form->checkbox('domicile_simple_adress_format')
					->label(__(
						'Use simple address format'
					))
					->value('1')
					->checked(true);

			$form->input('domicile_simple_address')
				->label('Address point')
				->value(property_exists($import_data, 'address_point_dom_str') ? $import_data->address_point_dom_str : "")
				->style('width: 400px;');

			$form->dropdown('domicile_town_id')
				->label('Town')
				->options($arr_towns)
				->style('width:200px')
				->add_button('towns');

			$form->dropdown('domicile_street_id')
				->label('Street')
				->options($arr_streets)
				->style('width:200px')
				->add_button('streets');

			$form->input('domicile_street_number')
				->label('Street number')
				->rules('length[1,50]')
				->callback(array($this, 'valid_docimile_street_number'))
				->style('width:200px');

			$form->dropdown('domicile_country_id')
				->label('Country')
				->options($arr_countries)
				->selected(Settings::get('default_country'))
				->style('width:200px');
		}
		else
		{		
			$form->dropdown('domicile_town_id')
				->label('Town')
				->options($arr_towns)
				->style('width:200px')
				->add_button('towns')
				->selected($import_data->address_point_dom->town)
				->class('combobox');

			$form->dropdown('domicile_street_id')
				->label('Street')
				->options($arr_streets)
				->style('width:200px')
				->add_button('streets')
				->selected($import_data->address_point_dom->street)
				->class('combobox');

			$form->input('domicile_street_number')
				->label('Street number')
				->rules('length[1,50]')
				->callback(array($this, 'valid_docimile_street_number'))
				->style('width:200px')
				->value($import_data->address_point_dom->street_number);

			$form->dropdown('domicile_country_id')
				->label('Country')
				->options($arr_countries)
				->selected($import_data->address_point_dom->country)
				->class('combobox');
		}

		$form->input('domicile_gpsx')
			->label(__('GPS').'&nbsp;X:&nbsp;'.help::hint('gps_coordinates'))
			->value(property_exists($import_data, 'ap_dom_gpsx') ? $import_data->ap_dom_gpsx : "")
			->rules('gps');

		$form->input('domicile_gpsy')
			->label(__('GPS').'&nbsp;Y:&nbsp;'.help::hint('gps_coordinates'))
			->value(property_exists($import_data, 'ap_dom_gpsy') ? $import_data->ap_dom_gpsy : "")
			->rules('gps');		

		$form->group('Contact information');

		$form->dropdown('phone_prefix')
			->label('Phone')
			->rules($allow_empty ? '' : 'required')
			->options($phone_prefixes)
			->selected(Settings::get('default_country'))
			->class('join1')
			->style('width:70px');

		$form->input('phone')
			->rules(($allow_empty ? '' : 'required|') . 'length[9,40]')
			->callback(array($this, 'valid_phone'))
			->class('join2')
			->style('width:180px')
			->value(isset($import_data->phones[0]) ? $import_data->phones[0] : '');

		$form->input('email')
			->rules('valid_email')
			->style('width:250px')
			->value(isset($import_data->emails[0]) ? $import_data->emails[0] : '');

		if (Settings::get('finance_enabled'))
		{
			$form->group('Account information');

			if (Settings::get('variable_symbols_enabled'))
			{
				$form->input('variable_symbol')
					->label('Variable symbol')
					->help(help::hint('variable_symbol'))
					->rules('length[1,10]|valid_numeric')
					->class('join1')
					->callback(array($this, 'valid_variable_symbol'));

				if (Settings::get('variable_symbols_generator_id'))
				{
					$form->checkbox('variable_symbol_generate')
						->label('Generate automatically')
						->checked(TRUE)
						->class('join2')
						->style('width:auto;margin-left:5px');
				}
				else
				{
					$form->variable_symbol->rules('required|length[1,10]');
				}
			}

			if (Settings::get('specific_symbols_enabled'))
			{
				$form->input('specific_symbol')
					->label('Specific symbol')
					->help(help::hint('specific_symbol'))
					->rules('length[1,10]|valid_numeric')
					->class('join1')
					->callback(array($this, 'valid_specific_symbol'));

				if (Settings::get('specific_symbols_generator_id'))
				{
					$form->checkbox('specific_symbol_generate')
						->label('Generate automatically')
						->checked(TRUE)
						->class('join2')
						->style('width:auto;margin-left:5px');
				}
				else
				{
					$form->specific_symbol->rules('required|length[1,10]');
				}
			}

			if (Settings::get('credit_accounts_enabled'))
			{
				$form->input('entrance_fee')
					->label('Entrance fee')
					->help(help::hint('entrance_fee'))
					->rules('valid_numeric')
					->value($entrance_fee);

				$form->input('debt_payment_rate')
					->label('Monthly instalment of entrance')
					->help(help::hint('entrance_fee_instalment'))
					->rules('valid_numeric')
					->value($entrance_fee);
			}
		}

		$form->group('Additional information');

		$form->date('birthday')
			->label('Birthday')
			->years(date('Y')-100, date('Y'))
			->rules($allow_empty ? '' : 'required')
			->value(strtotime($import_data->user->birthday));
                
		$form->input('birth_certificate_number')
			->label('Birth certificate number')
			->rules('length[0,11]');

		$form->date('entrance_date')
			->label('Entrance date')
			->years($entrace_start_year)
			->rules('required');

		$form->textarea('comment')
			->rules('length[0,250]');

		$form->submit('Add');

		// posted
		if($form->validate())
		{
			$form_data = $form->as_array();

			$member = new Member_Model();

			try
			{
				//$profiler = new Profiler();
				// let's start safe transaction processing
				$member->transaction_start();

				// RUAIN ADDRESS INPUTS
				$simple_address = isset($form_data['simple_address']) ? $form_data['simple_address'] : null;
				$simple_domicile_address = isset($form_data['domicile_simple_address']) ? $form_data['domicile_simple_address'] : null;
				$use_simple_address = isset($form_data['simple_adress_format']) ? $form_data['simple_adress_format'] : false;
				$use_domicile_simple_address = isset($form_data['domicile_simple_adress_format']) ? $form_data['domicile_simple_adress_format'] : false;

				// validate address
				$ruian_error = null;
				$ruian_dom_error = null;
				
				if($use_simple_address)
				{
					$parsed_addr = $ruian->parse_address($simple_address, false, True);

					// If not found, try to check on ruian server and parse manually
					if(!$parsed_addr || (isset($parsed_addr['town']) && empty($parsed_addr['town'])))
					{
						$candidates = $ruian->find_candidates($simple_address, [], true);

						// is unique?
						if(count($candidates) == 1 && $candidates[0]['address_point']['street_number'])
						{
							$parsed_addr = $candidates[0]['address_point'];
						}
						else if(count($candidates) > 1)
						{
							$ruian_error = 'Specify address from the list.';
						}
						else if(!$allow_empty || $simple_address)
						{
							$ruian_error = 'Address point not found on remote server.';
						}
					}
				}
				if($form_data['use_domicile'] && $use_domicile_simple_address)
				{
					$parsed_domicile_addr = $ruian->parse_address($simple_domicile_address,false, true);

					// If not found, try to check on ruian server and parse manually
					if(!$parsed_domicile_addr)
					{
						$candidates = $ruian->find_candidates($simple_domicile_address, [], true);

						// is unique?
						if(count($candidates) == 1 && $candidates[0]['address_point']['street_number'])
						{
							$parsed_domicile_addr = $candidates[0]['address_point'];
						}
						else if(count($candidates) > 1)
						{
							$ruian_dom_error = 'Specify address from the list.';
						}
						else if(!$allow_empty || $simple_domicile_address)
						{
							$ruian_dom_error = 'Address point not found on remote server.';
						}
					}
				}

				if($ruian_error)
				{
					$form->simple_address->add_error('required', __($ruian_error));
				}
				else if($ruian_dom_error)
				{
					$form->domicile_simple_address->add_error('required', __($ruian_dom_error));
				}
				else
				{
					// gps domicicle
					$domicile_gpsx = NULL;
					$domicile_gpsy = NULL;

					if (!empty($form_data['domicile_gpsx']) && !empty($form_data['domicile_gpsy']))
					{
						$domicile_gpsx = doubleval($form_data['domicile_gpsx']);
						$domicile_gpsy = doubleval($form_data['domicile_gpsy']);

						if (gps::is_valid_degrees_coordinate($form_data['domicile_gpsx']))
						{
							$domicile_gpsx = gps::degrees2real($form_data['domicile_gpsx']);
						}

						if (gps::is_valid_degrees_coordinate($form_data['domicile_gpsy']))
						{
							$domicile_gpsy = gps::degrees2real($form_data['domicile_gpsy']);
						}
					}

					$fee = new Fee_Model($form_data["fee_id"]);
					
					$has_phone_group = in_array(
						$fee->type_id,
						array
						(
							Settings::get('fee_type_vpn'),
							Settings::get('fee_type_voip')
						)
					);

					$user = new User_Model();
					$account = new Account_Model();
					$members_fee = new Members_fee_Model();
					$contract = new Contract_Model();
					$address_point_model = new Address_point_Model();

					// gps
					$gpsx = NULL;
					$gpsy = NULL;

					if (!empty($form_data['gpsx']) && !empty($form_data['gpsy']))
					{
						$gpsx = doubleval($form_data['gpsx']);
						$gpsy = doubleval($form_data['gpsy']);

						if (gps::is_valid_degrees_coordinate($form_data['gpsx']))
						{
							$gpsx = gps::degrees2real($form_data['gpsx']);
						}

						if (gps::is_valid_degrees_coordinate($form_data['gpsy']))
						{
							$gpsy = gps::degrees2real($form_data['gpsy']);
						}
					}

					if($use_simple_address && $parsed_addr['town'])
					{
						$address_point = $address_point_model->get_by_string(
							$parsed_addr['town'], 
							$parsed_addr['district'], 
							$parsed_addr['street'], 
							$parsed_addr['street_number'], 
							$parsed_addr['zip_code'],
							Settings::get('default_country')); // Only for czech republic
					}
					else if($form_data['town_id'])
						$address_point = $address_point_model->get_address_point(
								$form_data['country_id'], $form_data['town_id'],
								$form_data['street_id'], $form_data['street_number'],
								$gpsx, $gpsy
						);
					else
						$address_point = new Address_point_Model();

					// add address point if there is no such
					if ($address_point->id)
					{
						$address_point->save_throwable();
					}

					// add GPS
					if (!empty($gpsx) && !empty($gpsy) && $address_point->id)
					{ // save
						$address_point->update_gps_coordinates(
								$address_point->id, $gpsx, $gpsy
						);
					}
					else if($address_point->id)
					{ // delete gps
						$address_point->gps = '';
						$address_point->save_throwable();
					}

					$member->address_point_id = $address_point->id ? $address_point->id : NULL;

					$member->sequence_id = $form_data['sequence_id'];
										
					$member->import_id = $form_data['import_id'];
					
					$member->birth_certificate_number = $form_data['birth_certificate_number'];

					$member->order_number = $form_data['order_number'];
					
					$member->invoice_sequence_id = $form_data['invoice_sequence_id'];
					
					$member->bank_account_id = $form_data['bank_account_id'];

					$account->account_attribute_id = Account_attribute_Model::CREDIT;

					if ($form_data['membername'] == '')
					{
						$account->name = $form_data['surname'].' '.$form_data['name'];
					}
					else
					{
						$account->name = $form_data['membername'];
					}

					if (trim($account->name) == '')
					{
						$account->name = __('Unknown name') . ($form_data['import_id'] ? ' [import_id: ' . $form_data['import_id'] . ']' : '');
					}

					$user->name = $form_data['name'];
					$user->middle_name = $form_data['middle_name'];
					$user->login = $form_data['login'];
					$user->surname = $form_data['surname'];
					$user->pre_title = $form_data['title1'];
					$user->post_title = $form_data['title2'];
					$user->birthday	= date("Y-m-d",$form_data['birthday']);
					$user->password	= sha1($form_data['password']);
					$user->type = User_Model::MAIN_USER;
					$user->application_password = security::generate_password();

					// id of user who added member
					$member->user_id = $this->session->get('user_id');
					$member->comment = $form_data['comment'];

					if ($form_data['membername'] == '')
					{
						$member->name = $form_data['name'].' '.$form_data['surname'];
					}
					else
					{
						$member->name = $form_data['membername'];
					}

					if (trim($member->name) == '')
					{
						$member->name = __('Unknown name') . ($form_data['import_id'] ? ' [import_id: ' . $form_data['import_id'] . ']' : '');
					}

					$member->type = $form_data['type'];

					// access control
					if ($this->acl_check_new('Members_Controller', 'organization_id'))
					{
						$member->organization_identifier = $form_data['organization_identifier'];
					}

					// access control
					if ($this->acl_check_new('Members_Controller', 'vat_organization_identifier'))
					{
						$member->vat_organization_identifier = $form_data['vat_organization_identifier'];
					}

					$member->identity_card_number = $form_data['identity_card_number'];
					$member->birth_certificate_number = $form_data['birth_certificate_number'];

					//$member->speed_class_id = $form_data['speed_class'];

					if (Settings::get('finance_enabled') && Settings::get('credit_accounts_enabled'))
					{
						$member->entrance_fee = $form_data['entrance_fee'];
						$member->debt_payment_rate = $form_data['debt_payment_rate'];
					}

					if ($member->type == Member_Model::TYPE_APPLICANT)
					{
						$member->entrance_date = NULL;
					}
					else
					{
						$member->entrance_date = date('Y-m-d', $form_data['entrance_date']);
					}

					// saving member
					$member->save_throwable();

					// saving user
					$user->member_id = $member->id;
					$user->save_throwable();
					
					if(isset($form_data['fee_add']) && $form_data['fee_add'])
					{
						if(isset($form_data['contract_num']) && $form_data['contract_num'] != '')
						{
							// Add member contract
							$contract->member_id = $member->id;
							$contract->type = Contract_Model::TYPE_CONTRACT;
							$contract->comment = $form_data['contract_comment'];

							$contract->start_date = date('Y-m-d', $form_data['start_date']);

							if ($form_data["end_date"])
								$contract->end_date = date("Y-m-d", $form_data["end_date"]);
							else
								$contract->end_date = date::INFINITY_DATE;

							$contract->duration = $form_data['duration'];
							$contract->number = $form_data['contract_num'];
							$contract->auto_switch_to_indefinite = $form_data['auto_switch_to_indefinite'];
							$contract->remote_access_hash = $member->remote_access_hash;

							$contract->save_throwable();
						}

						// Add member fee
						$members_fee = new Members_fee_Model();
						$members_fee->member_id = $member->id;
						$members_fee->fee_id = $form_data["fee_id"];
						$members_fee->contract_id = $contract->id ? $contract->id : NULL;
						$members_fee->activation_date = date("Y-m-d", $form_data["fee_activation_date"]);

						if ($form_data["fee_deactivation_date"])
							$members_fee->deactivation_date = date("Y-m-d", $form_data["fee_deactivation_date"]);
						else
							$members_fee->deactivation_date = date::INFINITY_DATE;
						
						$members_fee->amount = $form_data["fee_amount"];
						$members_fee->comment = $form_data["fee_comment"];
						$members_fee->minimal_invoice_amount = $form_data["fee_minimal_invoice_amount"];
						$members_fee->minimal_fulfilment_amount = $form_data["fee_minimal_fulfilment_amount"];

						if ($has_phone_group)
						{
							$phone_group = new Phone_group_Model();
							$phone_group->member_id = $member->id;
							$phone_group->name = $form_data["phone_group_name"];
							$phone_group->type = $form_data["phone_group_type"];
							$phone_group->save_throwable();

							$members_fee->phone_group_id = $phone_group->id;
						}

						$members_fee->invoicing = $form_data["invoicing"];

						if ($members_fee->invoicing)
						{
							$members_fee->invoicing_auto = $form_data["invoicing_auto"];
							$members_fee->invoicing_period = $form_data["invoicing_period"];
							$members_fee->invoicing_type = $form_data["invoicing_type"];
							$members_fee->invoicing_grouped = (int) $form_data["invoicing_grouped"];
							$members_fee->invoicing_with_date = (int) $form_data["invoicing_with_date"];
							$members_fee->account_assignment_id = $form_data["account_assignment_id"];
							$members_fee->order_id = $form_data["order_id"];
							$members_fee->due_days = $form_data["due_days"];

							if ($has_phone_group)
							{
								$members_fee->invoicing_with_number = (int) $form_data["invoicing_with_number"];
							}
						}

						$members_fee->save_throwable();
					}

					// telephone
					$contact_model = new Contact_Model();

					// search for contacts
					if(!empty($form_data['phone']))
					{
						$contact_id = $contact_model->find_contact_id(
								Contact_Model::TYPE_PHONE, $form_data['phone']
						);

						if ($contact_id)
						{
							$contact_model = ORM::factory('contact', $contact_id);
							$contact_model->add($user);
							$contact_model->save_throwable();
						}
						else
						{ // add whole contact
							$contact_model->type = Contact_Model::TYPE_PHONE;
							$contact_model->value = $form_data['phone'];
							$contact_model->save_throwable();

							$contact_model->add($user);

							$phone_country = new Country_Model($form_data['phone_prefix']);
							$contact_model->add($phone_country);

							$contact_model->save_throwable();
						}

						$contact_model->clear();
					}

					// email
					if (!empty($form_data['email']))
					{
						$contact_id = $contact_model->find_contact_id(
							Contact_Model::TYPE_EMAIL, $form_data['email']);
						if ($contact_id)
						{
							$contact_model = ORM::factory('contact', $contact_id);
							$contact_model->add($user);
							$contact_model->save_throwable();
						}
						
						else
						{ // add whole contact
							$contact_model->type = Contact_Model::TYPE_EMAIL;
							$contact_model->value = $form_data['email'];
							$contact_model->save_throwable();

							$contact_model->add($user);
							
							$contact_model->save_throwable();
						}
					}

					// saving account
					$account->member_id	= $member->id;
					$account->save_throwable();

					if (Settings::get('finance_enabled'))
					{
						if (Settings::get('variable_symbols_enabled'))
						{
							if (Settings::get('variable_symbols_generator_id') &&
								isset($form_data['variable_symbol_generate']) &&
								$form_data['variable_symbol_generate'])
							{
								$var_sym = Variable_Key_Generator::factory(
									Settings::get('variable_symbols_generator_id')
								)->generate($member->id);
							}
							else
							{
								$var_sym = $form_data['variable_symbol'];
							}

							if (empty($var_sym))
							{
								throw new Exception(__('Empty variable symbol.'));
							}

							$variable_symbol = new Symbol_Model();
							$variable_symbol->type = Symbol_Model::TYPE_VARIABLE;
							$variable_symbol->member_id = $member->id;
							$variable_symbol->symbol = $var_sym;
							$variable_symbol->save_throwable();
						}

						if (Settings::get('specific_symbols_enabled'))
						{
							if (Settings::get('specific_symbols_generator_id') &&
								isset($form_data['specific_symbol_generate']) &&
								$form_data['specific_symbol_generate'])
							{
								$spec_sym = Variable_Key_Generator::factory(
									Settings::get('specific_symbols_generator_id')
								)->generate($member->id);
							}
							else
							{
								$spec_sym = $form_data['specific_symbol'];
							}

							if (empty($spec_sym))
							{
								throw new Exception(__('Empty specific symbol.'));
							}

							$specific_symbol = new Symbol_Model();
							$specific_symbol->type = Symbol_Model::TYPE_SPECIFIC;
							$specific_symbol->member_id = $member->id;
							$specific_symbol->symbol = $spec_sym;
							$specific_symbol->save_throwable();
						}
					}

					// save allowed subnets count of member
					$allowed_subnets_count = new Allowed_subnets_count_Model();
					$allowed_subnets_count->member_id = $member->id;
					$allowed_subnets_count->count = Settings::get('allowed_subnets_default_count');
					$allowed_subnets_count->save();

					// address of connecting place is different than address of domicile
					if ($form_data['use_domicile'])
					{
						if($use_domicile_simple_address)
						{
							$address_point = $address_point_model->get_by_string(
								$parsed_domicile_addr['town'], 
								$parsed_domicile_addr['district'], 
								$parsed_domicile_addr['street'], 
								$parsed_domicile_addr['street_number'], 
								$parsed_domicile_addr['zip_code'],
								Settings::get('default_country')); // Only for czech republic
						}
						else
						{
							$address_point = $address_point_model->get_address_point(
								$form_data['domicile_country_id'],
								$form_data['domicile_town_id'],
								$form_data['domicile_street_id'],
								$form_data['domicile_street_number'],
								$domicile_gpsx, $domicile_gpsy);
						}
						// add address point if there is no such
						if (!$address_point->id)
						{
							$address_point->save_throwable();
						}

						// test if address of connecting place is really
						// different than address of domicile
						if ($member->address_point_id != $address_point->id)
						{
							// add GPS
							if (!empty($domicile_gpsx) && !empty($domicile_gpsy))
							{ // save
								$address_point->update_gps_coordinates(
										$address_point->id, $domicile_gpsx,
										$domicile_gpsy
								);
							}
							else
							{ // delete gps
								$address_point->gps = '';
								$address_point->save_throwable();
							}
							// add domicicle
							$members_domicile = new Members_domicile_Model();
							$members_domicile->member_id = $member->id;
							$members_domicile->address_point_id = $address_point->id;
							$members_domicile->save_throwable();
						}
					}

					// insert regular member access rights
					$groups_aro_map = new Groups_aro_map_Model();
					$groups_aro_map->aro_id = $user->id;
					$groups_aro_map->group_id = Aro_group_Model::REGULAR_MEMBERS;
					$groups_aro_map->save_throwable();

					// reset post
					unset($form_data);

					// send welcome message to member
					Mail_message_Model::create(
							Member_Model::ASSOCIATION, $user->id,
							mail_message::format('welcome_subject'),
							mail_message::format('welcome'), 1
					);

					// commit transaction
					$member->transaction_commit();
					status::success('Member has been successfully added.');

					// add information about last added member by logged user
					// for selecting member in dropdown for connection request
					$this->session->set('last_added_member_id', $member->id);

					// redirect
					url::redirect('members/show/'.$member->id);
				}
			}
			catch (Exception $e)
			{
				// rollback transaction
				$member->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cant add new member.', $e);
				$this->redirect('members/show_all');
			}
		}

		$headline = __('Add new member');

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view(get_class($this),'members'))
				->disable_translation()
				->text($headline);

		// view
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $headline;
		$view->content = new View('form');
		$view->content->headline = $headline;
		$view->content->form = $form->html();

		$view->content->link_back = '';
		$view->render(TRUE);
	} // end of add function

	/**
	 * Form for editing member.
	 *
	 * @param integer $member_id	id of member to edit
	 */
	public function edit($member_id = NULL, $import_id = NULL)
	{
		// bad parameter
		if (!isset($member_id) || !is_numeric($member_id))
			Controller::warning(PARAMETER);

		$member = new Member_Model($member_id);

		// member doesn't exist
		if (!$member->id)
			Controller::error(RECORD);

		// access control
		if ($member->type == Member_Model::TYPE_FORMER ||
			!$this->acl_check_edit(get_class($this), 'members', $member->id))
			Controller::error(ACCESS);

		$this->_member_id = $member->id;

		$is_preapproved = $member->type == ORM::factory('enum_type')->get_type_id('Pre-approved member');

		// Load data from remote server
		if($import_id)
		{
			$is_imported = ORM::factory('member')->where('import_id', $import_id)->find();

			if($is_imported->id && $is_imported->id != $member->id)
			{
				status::error(__('Member(ID:%s) with [import_id = %s] is already in DB.', array($is_imported->id, $import_id)));
				$this->redirect('members/edit/'.$member_id);
			}

			$endpoint_uri = '/export/member/' . $import_id;

			try
			{
				$api = new API_request();

				$loaded_data = $api->send_request($endpoint_uri);

				$address_point_model = new Address_point_Model();

				$import_data = $loaded_data;

				if(json_encode($import_data) == 'null' || empty(json_encode($import_data)))
						throw new Exception('No data recieved from remote server.');

				// Get address point 
				if(isset($import_data->address_point->country))
				{
					$country = ORM::factory('country')->where('country_name', $import_data->address_point->country)
								->find();

					if($country->id)
					{
						$address_point_id = $address_point_model->find_address_point(
								$import_data->address_point->town, 
								$import_data->address_point->quarter, 
								$import_data->address_point->zip_code, 
								$import_data->address_point->street, 
								$import_data->address_point->street_number,
								$country->country_iso);

						$ap = new Address_point_Model($address_point_id);

						$import_data->address_point->town = $ap->town_id;
						$import_data->address_point->country = $ap->country_id;
						$import_data->address_point->street = $ap->street_id;
						$import_data->address_point->street_number = $ap->street_number;
					}
				}
				else
				{
					$import_data->address_point = new Address_point_Model();
				}	

				// Get domicile address point
				if(isset($import_data->address_point_dom->country))
				{
					$country = ORM::factory('country')->where('country_name', $import_data->address_point_dom->country)
								->find();

					if($country->id)
					{
						$address_point_id = $address_point_model->find_address_point(
								$import_data->address_point_dom->town, 
								$import_data->address_point_dom->quarter, 
								$import_data->address_point_dom->zip_code, 
								$import_data->address_point_dom->street, 
								$import_data->address_point_dom->street_number,
								$country->country_iso);

								
						$ap =  new Address_point_Model($address_point_id);

						$import_data->address_point_dom->town = $ap->town_id;
						$import_data->address_point_dom->country = $ap->country_id;
						$import_data->address_point_dom->street = $ap->street_id;
						$import_data->address_point_dom->street_number = $ap->street_number;
					}
				}
				else
				{
					$import_data->address_point_dom = new Address_point_Model();
				}

				// Remove default country code from number
				$country = new Country_Model(Settings::get('default_country'));

				if(isset($import_data->phones[0]) && substr($import_data->phones[0], 0, strlen($country->country_code)) == $country->country_code)
				{
					$import_data->phones[0] = substr($import_data->phones[0], strlen($country->country_code));
				}

			} 
			catch (Exception $ex) 
			{
					status::warning($ex->getMessage());
					$this->redirect('members/edit/' . $member_id);
			}
		}

		// start entrance date
		$entrace_start_year = date('Y') - 100;
		$entrace_start_month = 1;
		$entrace_start_day = 1;

		if ($member->id != Member_Model::ASSOCIATION)
		{
			$association = new Member_Model(Member_Model::ASSOCIATION);
			$entrace_start_year = date('Y', strtotime($association->entrance_date));
			$entrace_start_month = date('m', strtotime($association->entrance_date));
			$entrace_start_day = date('d', strtotime($association->entrance_date));
		}

		// countries
		$arr_countries = ORM::factory('country')->where('enabled', 1)->select_list('id', 'country_name');
		$arr_countries = $arr_countries + ORM::factory('country')->where('id', $member->address_point->country_id)->select_list('id', 'country_name');

		// phone prefixes
		$country_model = new Country_Model();
		$phone_prefixes = $country_model->select_country_code_list();    

		// streets
		// loads all streets if GET parametr with name 'street_id' exists.
		// otherwise it loads just streets for selected town (request #614)
		// streets
		$arr_streets = array
		(
			NULL => '--- ' . __('Without street') . ' ---'
		) + ORM::factory('street')->select_list('id', 'street');

		if (array_key_exists('street_id', $_GET))
			$arr_streets += ORM::factory('street')->select_list('id', 'street');
		else
			$arr_streets += $member->address_point->town->streets->select_list('id', 'street');

		// streets
		// streets
		$arr_domicile_streets = array
		(
			NULL => '--- ' . __('Without street') . ' ---'
		) + ORM::factory('street')->select_list('id', 'street');

		// towns with zip code and quarter
		$arr_towns = array
		(
			NULL => '--- ' . __('Select town') . ' ---'
		) + ORM::factory('town')->select_list_with_quater();

		// engineers
		$concat = "CONCAT(
				COALESCE(surname, ''), ' ',
				COALESCE(name, ''), ' - ',
				COALESCE(login, '')
		)";

		$arr_engineers = array
		(
			NULL => '----- '.__('select user').' -----'
		) + ORM::factory('user')->select_list('id', $concat);

		$allowed_subnets_count = ($member->allowed_subnets_count) ?
				$member->allowed_subnets_count->count : 0;
				
		$bank_accounts = array
		(
			NULL => '----- ' . __('Select account') . ' -----'
		) + ORM::factory('bank_account')
			->where('member_id', Member_Model::ASSOCIATION)
			->select_list();

		$form = new Forge('members/edit/'.$member->id);

		$form->group('Basic information');

		$sequence_model = new Sequence_Model();
		
		$sequences = array
		(
			NULL => '----- ' . __('Select sequence') . ' -----'
		) + $sequence_model
			->where(array
			(
				'active' => TRUE,
				'type' => Sequence_Model::TYPE_MEMBER
			))
			->select_list();
			
		$invoice_sequences = array
		(
			NULL => '----- ' . __('Select sequence') . ' -----'
		) + $sequence_model
			->where(array
			(
				'active' => TRUE,
				'type' => Sequence_Model::TYPE_INVOICE
			))
			->select_list();

		$form->dropdown('sequence_id')
				->options($sequences)
				->selected($member->sequence_id)
				->label('Sequence')
				->add_button('sequences', 'add', Sequence_Model::TYPE_MEMBER)
				->callback(array($this, 'valid_sequence'))
				->class('combobox');

		$form->input('order_number')
				->value($member->order_number)
				->label('Order number2')
				->callback(array($this, 'valid_order_number'));

		$form->input('import_id')
				->label('Import ID')
				->value(isset($import_data) ? $import_id : $member->import_id)
				->redirect_button('members/edit/' . $member->id, __('Fill missing data from remote server'));

		if ($this->acl_check_edit(get_class($this),'name',$member->id))
		{
			$form->input('membername')
					->label('Member name')
					->rules('required|length[1,100]')
					->value(!isset($import_data) || ($member->name && strpos($member->name, __('Unknown name')) !== 0) ? 
							$member->name :
							$import_data->member->name);
		}

		if ($this->acl_check_edit(get_class($this),'type',$member->id) &&
			$member->type != Member_Model::TYPE_APPLICANT)
		{
			$enum_type_model = new Enum_type_Model();
			$types = $enum_type_model->get_values(Enum_type_Model::MEMBER_TYPE_ID);
			unset($types[Member_Model::TYPE_FORMER]);
			unset($types[Member_Model::TYPE_APPLICANT]);

			$form->dropdown('type')
					->options($types)
					->selected($member->type)
					->callback(array($this, 'valid_member_type'))
					->class('combobox');
		}

		// access control
		if ($this->acl_check_edit('Members_Controller', 'organization_id', $member->id))
		{
			$form->input('organization_identifier')
					->rules('length[3,20]')
					->value(isset($import_data) && !$member->organization_identifier ?
						$import_data->member->organization_identifier :
					 	$member->organization_identifier);
		}

		// access control
		if ($this->acl_check_edit('Members_Controller', 'vat_organization_identifier', $member->id))
		{
			$form->input('vat_organization_identifier')
					->rules('length[3,20]')
					->value(isset($import_data) && !$member->vat_organization_identifier ?
						$import_data->member->vat_organization_identifier :
					 	$member->vat_organization_identifier);
		}

		$form->input('identity_card_number')
			->value($member->identity_card_number);

		$form->input('birth_certificate_number')
			->value($member->birth_certificate_number);

		if ($this->acl_check_edit(get_class($this), 'address', $member->id))
		{
			// gps
			$gpsx = '';
			$gpsy = '';

			if (!empty($member->address_point->gps))
			{
				$gps_result = $member->address_point->get_gps_coordinates(
						$member->address_point->id
				);

				if (!empty($gps_result))
				{
					$gpsx = gps::real2degrees($gps_result->gpsx, false);
					$gpsy = gps::real2degrees($gps_result->gpsy, false);
				}
			}

			// gps
			$domicile_gpsx = '';
			$domicile_gpsy = '';

			if (!empty($member->members_domicile->address_point->gps))
			{
				$gps_result = $member->address_point->get_gps_coordinates(
						$member->members_domicile->address_point->id
				);

				if (!empty($gps_result))
				{
					$domicile_gpsx = gps::real2degrees($gps_result->gpsx, false);
					$domicile_gpsy = gps::real2degrees($gps_result->gpsy, false);
				}
			}

			$ruian = new Ruian();

			$form->group('Address of connecting place');
				
			// If address database application is set show new form
			if($ruian->is_connected())
			{
				$form->checkbox('simple_adress_format')
					->label(__(
						'Use simple address format'
					))
					->value('1')
					->checked(true);

				$form->input('simple_address')
					->label('Address point')
					->value($member->address_point->to_str())
					->style('width: 400px;');

				$form->dropdown('town_id')
					->label('Town')
					->options($arr_towns)
					->selected($member->address_point->town_id)
					->style('width:200px')
					->add_button('towns');

				$form->dropdown('street_id')
					->label('Street')
					->options($arr_streets)
					->selected($member->address_point->street_id)
					->style('width:200px')
					->add_button('streets');

				$form->input('street_number')
					->rules('length[1,50]')
					->value($member->address_point->street_number);

				$form->dropdown('country_id')
					->label('Country')
					->options($arr_countries)
					->selected($member->address_point->country_id)
					->style('width:200px');
			}
			else
			{
				if(!empty(Settings::get('ruian_url')))
				{
					status::warning('Cannot connect to RUIAN server.');
				}

				$form->dropdown('town_id')
						->label('Town')
						->rules($is_preapproved ? '' : 'required')
						->options($arr_towns)
						->selected(isset($import_data) && !$member->address_point_id ? 
							$import_data->address_point->town :
							$member->address_point->town_id)
						->class('combobox')
						->add_button('towns');

				$form->dropdown('street_id')
						->label('Street')
						->options($arr_streets)
						->selected(isset($import_data) && !$member->address_point_id ? 
							$import_data->address_point->street :
							$member->address_point->street_id)
						->class('combobox')
						->add_button('streets');
								
				$form->input('street_number')
						->rules('length[1,50]')
						->value(isset($import_data) && !$member->address_point_id ? 
							$import_data->address_point->street_number :
							$member->address_point->street_number);

				$form->dropdown('country_id')
						->label('Country')
						->rules($is_preapproved ? '' : 'required')
						->options($arr_countries)
						->selected(isset($import_data) && !$member->address_point_id ? 
							$import_data->address_point->country :
							$member->address_point->country_id)
						->class('combobox');
			}

			$form->input('gpsx')
					->label(__('GPS').'&nbsp;X:&nbsp;'.help::hint('gps_coordinates'))
					->rules('gps')
					->value($gpsx);

			$form->input('gpsy')
					->label(__('GPS').'&nbsp;Y:&nbsp;'.help::hint('gps_coordinates'))
					->rules('gps')
					->value($gpsy);

			$form->group('Address of domicile');

			$form->checkbox('use_domicile')
					->label('Address of connecting place is different than address of domicile')
					->checked((bool) $member->members_domicile->id || (isset($import_data) && $import_data->address_point_dom->town != ''));

			if($ruian->is_connected())
			{
				$form->checkbox('domicile_simple_adress_format')
					->label(__(
						'Use simple address format'
					))
					->value('1')
					->checked(true);

				$form->input('domicile_simple_address')
					->label('Address point')
					->value($member->members_domicile->address_point->to_str())
					->style('width: 400px;');

				$form->dropdown('domicile_town_id')
					->label('Town')
					->options($arr_towns)
					->selected($member->members_domicile->address_point->town_id)
					->style('width:200px')
					->add_button('towns');

				$form->dropdown('domicile_street_id')
					->label('Street')
					->options($arr_domicile_streets)
					->selected($member->members_domicile->address_point->street_id)
					->style('width:200px')
					->add_button('streets');

				$form->input('domicile_street_number')
					->label('Street number')
					->rules('length[1,50]')
					->value($member->members_domicile->address_point->street_number)
					->callback(array($this, 'valid_docimile_street_number'));

				$form->dropdown('domicile_country_id')
					->label('Country')
					->options($arr_countries)
					->selected(($member->members_domicile->id != 0 ? $member->members_domicile->address_point->country_id : Settings::get('default_country')))
					->style('width:200px');
			}
			else
			{			
				$form->dropdown('domicile_town_id')
					->label('Town')
					->options($arr_towns)
					->selected(isset($import_data) && !$member->members_domicile->id ?
						$import_data->address_point_dom->town :
						$member->members_domicile->address_point->town_id)
					->class('combobox')
					->add_button('towns');

				$form->dropdown('domicile_street_id')
					->label('Street')
					->options($arr_domicile_streets)
					->selected(isset($import_data) && !$member->members_domicile->id ?
						$import_data->address_point_dom->street :
						$member->members_domicile->address_point->street_id)
					->class('combobox')
					->add_button('streets');

				$form->input('domicile_street_number')
					->label('Street number')
					->rules('length[1,50]')
					->value(isset($import_data) && !$member->members_domicile->id ?
						$import_data->address_point_dom->street_number :
						$member->members_domicile->address_point->street_number)
					->callback(array($this, 'valid_docimile_street_number'));

				$form->dropdown('domicile_country_id')
					->label('Country')
					->options($arr_countries)
					->selected(
						($member->members_domicile->id != 0 ? $member->members_domicile->address_point->country_id : (
							isset($import_data) ? 
							$import_data->address_point_dom->country : 
							Settings::get('default_country')
						)))
					->class('combobox');
			}

			$form->input('domicile_gpsx')
					->label(__('GPS').'&nbsp;X:&nbsp;'.help::hint('gps_coordinates'))
					->rules('gps')
					->value($domicile_gpsx);

			$form->input('domicile_gpsy')
					->label(__('GPS').'&nbsp;Y:&nbsp;'.help::hint('gps_coordinates'))
					->rules('gps')
					->value($domicile_gpsy);
		}

		if (Settings::get('finance_enabled'))
		{
			if (Settings::get('credit_accounts_enabled'))
			{
				$form->group('Account information');

				if ($this->acl_check_edit(get_class($this), 'en_fee', $member->id))
				{
					$form->input('entrance_fee')
							->label('Entrance fee')
							->help(help::hint('entrance_fee'))
							->rules('valid_numeric')
							->value($member->entrance_fee);
				}
				if ($this->acl_check_edit(get_class($this),'debit', $member->id))
				{
					$form->input('debt_payment_rate')
							->label('Monthly instalment of entrance')
							->help(help::hint('entrance_fee_instalment'))
							->rules('valid_numeric')
							->value($member->debt_payment_rate);
				}
			}
		}
		
		$invoicing_group = $form->group('Invoicing')
			->visible($member->invoice_sequence_id || $member->bank_account_id);
		
		$invoicing_group->dropdown('invoice_sequence_id')
			->options($invoice_sequences)
			->selected($member->invoice_sequence_id)
			->label('Sequence for invoices')
			->class('combobox');
				
		$invoicing_group->dropdown('bank_account_id')
			->options($bank_accounts)
			->selected($member->bank_account_id)
			->label('Bank account')
			->class('combobox');
		
		// additional information
		$form->group('Additional information');

		if ($this->acl_check_edit(get_class($this), 'qos_ceil', $member->id) &&
			$this->acl_check_edit(get_class($this), 'qos_rate', $member->id))
		{
			/*$speed_classes = array(NULL => '') + ORM::factory('speed_class')->select_list();

			$form->dropdown('speed_class')
					->options($speed_classes)
					->selected($member->speed_class_id)
					->add_button('speed_classes')
					->style('width:200px');*/
		}

		$form->input('allowed_subnets_count')
				->label('Count of allowed subnets')
				->help(help::hint('allowed_subnets_count'))
				->rules('valid_numeric')
				->value($allowed_subnets_count);

		if ($this->acl_check_edit(get_class($this), 'entrance_date', $member->id) &&
			$member->type != Member_Model::TYPE_APPLICANT)
		{
			$form->date('entrance_date')
					->label('Entrance date')
					->years($entrace_start_year)
					->months($entrace_start_month)
					->days($entrace_start_day)
					->rules('required')
					->value(strtotime($member->entrance_date));
		}

		if ($member->id != 1 &&
			$this->acl_check_edit(get_class($this), 'locked', $member->id))
		{
			$arr_lock = array
			(
				'0'=> __('Unlocked'),
				'1'=> __('Locked')
			);

			$form->dropdown('locked')
					->label('Access to system')
					->options($arr_lock)
					->selected($member->locked)
					->class('combobox');
		}

		if (Settings::get('registrations_enabled') && $member->id != Member_Model::ASSOCIATION &&
			$this->acl_check_edit('Members_Controller', 'registration', $member->id))
		{
			$form->dropdown('registration')
					->options(arr::rbool())
					->selected($member->registration)
					->class('combobox');
		}

		if ($this->acl_check_edit('Members_Controller', 'user_id'))
		{
			$form->dropdown('user_id')
					->label('Added by')
					->options($arr_engineers)
					->selected($member->user_id)
					->class('combobox');
		}

		if ($this->acl_check_edit(get_class($this), 'comment', $member->id))
		{
			$form->textarea('comment')
					->rules('length[0,250]')
					->value($member->comment)
					->style('width:500px');
		}

		$main_user = new User_Model($member->get_main_user());

		if($is_preapproved)
		{
			$form->group("Main user info");

			$form->input('name')
				->rules('length[1,30]')
				->value(isset($import_data) && !$main_user->name ?
					$import_data->user->name :
					$main_user->name);

			$form->input('surname')
				->rules('length[1,30]')
				->value(isset($import_data) && !$main_user->surname ?
					$import_data->user->surname :
					$main_user->surname);
			
			$form->date('birthday')
				->label('Birthday')
				->years(date('Y')-100, date('Y'))
				->rules('required')
				->value(isset($import_data) && !$main_user->name ?
					strtotime($import_data->user->birthday) :
					strtotime($main_user->birthday));

			$phones = ORM::factory('contact')->find_all_users_contacts($main_user->id, Contact_Model::TYPE_PHONE);
			$emails = ORM::factory('contact')->find_all_users_contacts($main_user->id, Contact_Model::TYPE_EMAIL);
			
			if(count($phones) < 2 || count($emails) < 2)
				$form->group('Contact information');

			if(count($phones) < 2)
			{
				$form->dropdown('phone_prefix')
					->label('Phone')
					->rules($is_preapproved ? '' : 'required')
					->options($phone_prefixes)
					->selected(Settings::get('default_country'))
					->class('join1')
					->style('width:70px');

				$form->input('phone')
					->rules(($is_preapproved ? '' : 'required|') . 'length[9,40]')
					->callback(array($this, 'valid_phone'))
					->class('join2')
					->style('width:180px')
					->value(isset($phones[0]) ? $phones[0]->value : (isset($import_data->phones[0]) ? $import_data->phones[0] : ''));
			}
			if(count($emails) < 2)
				$form->input('email')
					->rules('valid_email')
					->style('width:250px')
					->value(isset($emails[0]) ? $emails[0]->value : (isset($import_data->emails[0]) ? $import_data->emails[0] : ''));
		}

		// additional information
		$form->group('Records of changes');

		$contract_model = new Contract_Model();
		$contracts = $contract_model->get_all_contracts_by_member($member->id, Contract_Model::TYPE_CONTRACT);
		$form_contracts = [];

		foreach($contracts as $c)
		{
			$form_contracts[$c->id] = $c->number . " [" . date::pretty($c->start_date) . ' - ' . date::pretty($c->end_date) . ']';
		}

		$form->dropdown('amendment_contract_id')
			->label('Amendment contract')
			->options($form_contracts)
			->class('combobox');

		$form->submit('Edit');

		// form validation
		if($form->validate())
		{
			$form_data = $form->as_array();

			$contract_id = $form_data['amendment_contract_id'];
			$log_changes = array();
			$no_error = false;

			// validate address
			try
			{
				$member->transaction_start();

				// RUAIN ADDRESS INPUTS
				$simple_address = isset($form_data['simple_address']) ? $form_data['simple_address'] : null;
				$simple_domicile_address = isset($form_data['domicile_simple_address']) ? $form_data['domicile_simple_address'] : null;
				$use_simple_address = isset($form_data['simple_adress_format']) ? $form_data['simple_adress_format'] : false;
				$use_domicile_simple_address = isset($form_data['domicile_simple_adress_format']) ? $form_data['domicile_simple_adress_format'] : false;
				
				// Update type status
				$is_preapproved = $form_data['type'] == ORM::factory('enum_type')->get_type_id('Pre-approved member');

				// validate address
				$ruian_error = null;
				$ruian_dom_error = null;

				if($use_simple_address)
				{
					$parsed_addr = $ruian->parse_address($simple_address, false, true);

					// If not found, try to check on ruian server and parse manually
					if(!$parsed_addr || (isset($parsed_addr['town']) && empty($parsed_addr['town'])))
					{
						$candidates = $ruian->find_candidates($simple_address, [], true);

						// is unique?
						if(count($candidates) == 1 && $candidates[0]['address_point']['street_number'])
						{
							$parsed_addr = $candidates[0]['address_point'];
						}
						else if(count($candidates) > 1)
						{
							$ruian_error = 'Specify address from the list.';
						}
						else
						{
							$ruian_error = 'Address point not found on remote server.';
						}
					}
				}
				if($form_data['use_domicile'] && $use_domicile_simple_address)
				{
					$parsed_domicile_addr = $ruian->parse_address($simple_domicile_address, false, true);

					// If not found, try to check on ruian server and parse manually
					if(!$parsed_domicile_addr)
					{
						
						$candidates = $ruian->find_candidates($simple_domicile_address, [], true);

						// is unique?
						if(count($candidates) == 1 && $candidates[0]['address_point']['street_number'])
						{
							$parsed_domicile_addr = $candidates[0]['address_point'];
						}
						else if(count($candidates) > 1)
						{
							$ruian_dom_error = 'Specify address from the list.';
						}
						else
						{
							$ruian_dom_error = 'Address point not found on remote server.';
						}
					}
				}

				if($ruian_error && !$is_preapproved)
				{
					$form->simple_address->add_error('required', __($ruian_error));
				}
				else if($ruian_dom_error && !$is_preapproved)
				{
					$form->domicile_simple_address->add_error('required', __($ruian_dom_error));
				}
				else
				{
					$no_error = true;
					// gps
					$gpsx = NULL;
					$gpsy = NULL;

					if (!empty($form_data['gpsx']) && !empty($form_data['gpsy']))
					{
						$gpsx = doubleval($form_data['gpsx']);
						$gpsy = doubleval($form_data['gpsy']);

						if (gps::is_valid_degrees_coordinate($form_data['gpsx']))
						{
							$gpsx = gps::degrees2real($form_data['gpsx']);
						}

						if (gps::is_valid_degrees_coordinate($form_data['gpsy']))
						{
							$gpsy = gps::degrees2real($form_data['gpsy']);
						}
					}

					// gps domicicle
					$domicile_gpsx = NULL;
					$domicile_gpsy = NULL;

					if (!empty($form_data['domicile_gpsx']) && !empty($form_data['domicile_gpsy']))
					{
						$domicile_gpsx = doubleval($form_data['domicile_gpsx']);
						$domicile_gpsy = doubleval($form_data['domicile_gpsy']);

						if (gps::is_valid_degrees_coordinate($form_data['domicile_gpsx']))
						{
							$domicile_gpsx = gps::degrees2real($form_data['domicile_gpsx']);
						}

						if (gps::is_valid_degrees_coordinate($form_data['domicile_gpsy']))
						{
							$domicile_gpsy = gps::degrees2real($form_data['domicile_gpsy']);
						}
					}

					// access control
					if ($this->acl_check_edit(get_class($this),'address',$member_id))
					{
						// find his address point
						$address_point_model = new Address_point_Model();
						
						if($use_simple_address && $parsed_addr['town'])
						{
							$address_point = $address_point_model->get_by_string(
								$parsed_addr['town'], 
								$parsed_addr['district'], 
								$parsed_addr['street'], 
								$parsed_addr['street_number'], 
								$parsed_addr['zip_code'],
								Settings::get('default_country')); // Only for czech republic
						}
						else if($form_data['town_id'])
							$address_point = $address_point_model->get_address_point(
									$form_data['country_id'], $form_data['town_id'],
									$form_data['street_id'], $form_data['street_number'],
									$gpsx, $gpsy
							);
						else
							$address_point = new Address_point_Model();

						// add address point if there is no such
						if (!$address_point->id && $address_point->town_id)
						{
							// save
							$address_point->save_throwable();
						}
						// new address point
						if ($address_point->id && $address_point->id != $member->address_point_id)
						{
							// Save log changes - CANNOT BE DELETED OLD ADDRESS POINT!
							$log_changes['address_point_id'] = array
							(
								'prev' => $member->address_point_id,
								'curr' => $address_point->id
							);

							$addr_id = $member->address_point->id;
							// add to member
							$member->address_point_id = $address_point->id;
							$member->save();
						}

						// add GPS
						if ($address_point->id && !empty($gpsx) && !empty($gpsy))
						{ // save
							$address_point->update_gps_coordinates(
									$address_point->id, $gpsx, $gpsy
							);
						}
						else if ($address_point->id)
						{ // delete gps
							$address_point->gps = '';
							$address_point->save();
						}

						// address of connecting place is different than address of domicile
						if ($form_data['use_domicile'])
						{
							if($use_domicile_simple_address && $parsed_domicile_addr['town'])
							{
								$address_point = $address_point_model->get_by_string(
									$parsed_domicile_addr['town'], 
									$parsed_domicile_addr['district'], 
									$parsed_domicile_addr['street'], 
									$parsed_domicile_addr['street_number'], 
									$parsed_domicile_addr['zip_code'],
									Settings::get('default_country')); // Only for czech republic
							}
							else
							{
								$address_point = $address_point_model->get_address_point(
									$form_data['domicile_country_id'],
									$form_data['domicile_town_id'],
									$form_data['domicile_street_id'],
									$form_data['domicile_street_number'],
									$domicile_gpsx, $domicile_gpsy);
							}

							// add address point if there is no such
							if (!$address_point->id && $address_point->town_id)
							{
								// save
								$address_point->save();
							}
							// new address point
							if ($address_point->id && $address_point->id != $member->members_domicile->address_point_id)
							{
								// Save log changes - CANNOT BE DELETED OLD ADDRESS POINT!
								$log_changes['address_point_domicile_id'] = array
								(
									'prev' => $member->members_domicile->address_point_id,
									'curr' => $address_point->id
								);

								// add to member
								$member->members_domicile->member_id = $member->id;
								$member->members_domicile->address_point_id = $address_point->id;
								$member->members_domicile->save();
							}

							// add GPS
							if ($address_point->id && !empty($domicile_gpsx) && !empty($domicile_gpsy))
							{ // save
								$address_point->update_gps_coordinates(
										$address_point->id, $domicile_gpsx, $domicile_gpsy
								);
							}
							else if($address_point->id)
							{ // delete gps
								$address_point->gps = '';
								$address_point->save();
							}
						}
						// address of connecting place is same as address of domicile
						else if ($member->members_domicile)
						{
							$log_changes['address_point_domicile_id'] = array
								(
									'prev' => $member->members_domicile->address_point_id,
									'curr' => NULL
								);

							// $addrp_id = $member->members_domicile->address_point_id;
							$member->members_domicile->delete();

							// // delete orphan address point
							// if ($address_point_model->count_all_items_by_address_point_id(
							// 		$addrp_id
							// 	) < 1)
							// {
							// 	ORM::factory('address_point')->delete($addrp_id);
							// }
						}
						// removes duplicity
						if (($member->members_domicile->address_point_id == $member->address_point_id) &&
							$member->members_domicile)
						{
							$member->members_domicile->delete();
						}
					}

					if ($this->acl_check_edit(get_class($this),'type',$member->id) &&
						$member->type != Member_Model::TYPE_APPLICANT &&
						$form_data['type'] != Member_Model::TYPE_APPLICANT)
					{
						$member->type = $form_data['type'];
					}

					$log_changes += array
					(
						'order_number' => array
						(
							'prev' => $member->order_number,
							'curr' => $form_data['order_number']
						),
						'name' => array
						(
							'prev' => $member->name,
							'curr' => $form_data['membername']
						),
						'organization_identifier' => array
						(
							'prev' => $member->organization_identifier,
							'curr' => $form_data['organization_identifier']
						),
						'vat_organization_identifier' => array
						(
							'prev' => $member->vat_organization_identifier,
							'curr' => $form_data['vat_organization_identifier']
						),
						'birth_certificate_number' => array
						(
							'prev' => $member->birth_certificate_number,
							'curr' => $form_data['birth_certificate_number']
						),
						'identity_card_number' => array
						(
							'prev' => $member->identity_card_number,
							'curr' => $form_data['identity_card_number']
						),
					);

					if($is_preapproved)
					{
						// telephone
						$contact_model = new Contact_Model();

						// search for contacts
						if(!empty($form_data['phone']))
						{
							$contact_id = $contact_model->find_contact_id(
									Contact_Model::TYPE_PHONE, $form_data['phone']
							);

							if(!isset($phones[0]) || $phones[0]->id !== $contact_id)
							{
								if(isset($phones[0]) && $contact_id !== $phones[0]->id)
								{
									$phones[0]->remove($main_user);
									$phones[0]->save_throwable();
								}

								if ($contact_id)
								{
									$contact_model = ORM::factory('contact', $contact_id);
									$contact_model->add($main_user);
									$contact_model->save_throwable();
								}
								else
								{ // add whole contact
									$contact_model->type = Contact_Model::TYPE_PHONE;
									$contact_model->value = $form_data['phone'];
									$contact_model->save_throwable();

									$contact_model->add($main_user);

									$phone_country = new Country_Model($form_data['phone_prefix']);
									$contact_model->add($phone_country);

									$contact_model->save_throwable();
								}
							}

							$contact_model->clear();
						}

						// email
						if (!empty($form_data['email']))
						{
							$contact_id = $contact_model->find_contact_id(
								Contact_Model::TYPE_EMAIL, $form_data['email']);

							if(!isset($emails[0]) || $emails[0]->id !== $contact_id)
							{
								if(isset($emails[0]) && $contact_id !== $emails[0]->id)
								{
									$emails[0]->remove($main_user);
									$emails[0]->save_throwable();
								}

								if ($contact_id)
								{
									$contact_model = ORM::factory('contact', $contact_id);
									$contact_model->add($main_user);
									$contact_model->save_throwable();
								}
								
								else
								{ // add whole contact
									$contact_model->type = Contact_Model::TYPE_EMAIL;
									$contact_model->value = $form_data['email'];
									$contact_model->save_throwable();

									$contact_model->add($main_user);
									
									$contact_model->save_throwable();
								}
							}
						}
					}

					$member->sequence_id = $form_data['sequence_id'];

					$member->import_id = $form_data['import_id'];

					$member->order_number = $form_data['order_number'];
					
					$member->invoice_sequence_id = $form_data['invoice_sequence_id'];
					
					$member->bank_account_id = $form_data['bank_account_id'];

					if($is_preapproved && isset($main_user) && $main_user->id)
					{
						if(!empty($form_data['name']) && !empty($form_data['surname']))
						{
							$main_user->name = $form_data['name'];
							$main_user->surname = $form_data['surname'];
						}

						$main_user->birthday = date('Y-m-d', $form_data['birthday']);

						$main_user->save_throwable();
					}

					// access control
					if ($this->acl_check_edit('Members_Controller', 'organization_id', $member->id))
					{
						$member->organization_identifier = $form_data['organization_identifier'];
					}

					// access control
					if ($this->acl_check_edit('Members_Controller', 'vat_organization_identifier', $member->id))
					{
						$member->vat_organization_identifier = $form_data['vat_organization_identifier'];
					}

					if ($this->acl_check_edit(get_class($this),'locked',$member->id) &&
						$member->id != Member_Model::ASSOCIATION)
					{
						$member->locked = $form_data['locked'];
					}

					if (Settings::get('registrations_enabled') && $member->id != Member_Model::ASSOCIATION &&
						$this->acl_check_edit('Members_Controller', 'registration', $member->id))
					{
						$member->registration = $form_data['registration'];
					}

					if ($this->acl_check_edit('Members_Controller', 'user_id'))
						$member->user_id = $form_data['user_id'];

					if ($this->acl_check_edit(get_class($this),'comment',$member->id))
						$member->comment = $form_data['comment'];

					$entrance_date_changed = FALSE;

					// member data
					if ($this->acl_check_edit(get_class($this),'entrance_date',$member->id))
					{
						if ($member->type != Member_Model::TYPE_APPLICANT)
						{
							$entrance_date_changed = ($member->entrance_date != date("Y-m-d",$form_data['entrance_date']));
							$member->entrance_date = date("Y-m-d",$form_data['entrance_date']);
						}
						else
							$member->entrance_date = NULL;
					}

					if ($this->acl_check_edit(get_class($this),'name',$member->id))
						$member->name = $form_data['membername'];

					$member->identity_card_number = $form_data['identity_card_number'];
					$member->birth_certificate_number = $form_data['birth_certificate_number'];

					/*if ($this->acl_check_edit(get_class($this), 'qos_ceil',$member->id) &&
						$this->acl_check_edit(get_class($this), 'qos_rate',$member->id))
						$member->speed_class_id = $form_data['speed_class'];*/

					if (Settings::get('finance_enabled') && Settings::get('credit_accounts_enabled'))
					{
						$entrance_fee_changed = FALSE;

						if ($this->acl_check_edit(get_class($this),'en_fee',$member->id))
						{
							$entrance_fee_changed = ($member->entrance_fee != $form_data['entrance_fee']);

							$member->entrance_fee = $form_data['entrance_fee'];
						}

						$debt_payment_rate_changed = FALSE;

						if ($this->acl_check_edit(get_class($this),'debit',$member->id))
						{
							$debt_payment_rate_changed = ($member->debt_payment_rate != $form_data['debt_payment_rate']);

							$member->debt_payment_rate = $form_data['debt_payment_rate'];
						}
					}

					$member->save_throwable();

					// entrance date, fee or debt payment has been changed => recalculate entrance fee's transfers
					if (Settings::get('finance_enabled') && Settings::get('credit_accounts_enabled') && ($entrance_date_changed || $entrance_fee_changed || $debt_payment_rate_changed))
					{
						Accounts_Controller::recalculate_entrance_fees($member->get_credit_account()->id);
					}

					// entrance date has been changed => recalculate member fee's transfers
					if (Settings::get('finance_enabled') && $entrance_date_changed)
					{
						Accounts_Controller::recalculate_member_fees($member->get_credit_account()->id);
					}

					// Save changes as new amendment
					if($contract_id)
						$contract_model->make_member_edit_amendment($member->id, $contract_id, $log_changes);

					$member->transaction_commit();

					ORM::factory('member')->reactivate_messages($member->id);

					status::success('Member has been successfully updated.');
				}
			}
			catch (Exception $e)
			{
				$member->transaction_rollback();
				status::error('Error - cant update member.', $e);
			}

			if($no_error)
				$this->redirect('members/show/', $member_id);
		}

		$headline = __('Edit member');

		if ($member->type == Member_Model::TYPE_APPLICANT)
		{
			$headline = __('Edit applicant for membership');
		}

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view(get_class($this),'members'))
				->disable_translation()
				->link('members/show/'.$member->id,
						$member,
						$this->acl_check_view(
								get_class($this),'members', $member->id
						)
				)
				->text($headline);

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $headline;
		$view->content = new View('form');
		$view->content->headline = $headline . ' ' . $member->name;
		$view->content->form = $form->html();
		$view->content->link_back = '';
		$view->render(TRUE);
	} // end of edit function

	/**
	 * Enables to edid member settings (e.g. notification settings).
	 *
	 * @param integer $member_id Member ID
	 */
	public function settings($member_id = NULL)
	{
		// bad parameter
		if (!isset($member_id) || !is_numeric($member_id))
			self::warning(PARAMETER);

		$member = new Member_Model($member_id);

		// member doesn't exist
		if (!$member->id)
			self::error(RECORD);

		if (!$this->acl_check_edit('Members_Controller', 'notification_settings', $member_id))
			self::error(ACCESS);

		// form
		$form = new Forge('members/settings/'.$member->id);

		$form->hidden('checkbox_hack');

		$ns_group = $form->group(__('Notification settings') . ' ' .
								 help::hint('notification_member_settings'));

		$ns_group->checkbox('notification_by_redirection')
			->label('Enable notification by redirection')
			->checked($member->notification_by_redirection);

		$ns_group->checkbox('notification_by_email')
			->label('Enable notification by e-mail')
			->checked($member->notification_by_email);

		$ns_group->checkbox('notification_by_sms')
			->label('Enable notification by SMS messages')
			->checked($member->notification_by_sms);

		$form->submit('Edit');

		// form validation
		if($form->validate())
		{
			$form_data = $form->as_array();

			try
			{
				$member->transaction_start();

				$member->notification_by_redirection = $form_data['notification_by_redirection'];
				$member->notification_by_email = $form_data['notification_by_email'];
				$member->notification_by_sms = $form_data['notification_by_sms'];
				$member->save_throwable();

				$member->transaction_commit();

				status::success('Member settings has been successfully updated.');
				$this->redirect('members/show/', $member_id);
			}
			catch (Exception $e)
			{
				$member->transaction_rollback();
				status::error('Error - cant update member settings.', $e);
			}
		}

		$headline = __('Edit member settings');

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view(get_class($this), 'members'))
				->disable_translation()
				->link('members/show/'.$member->id,
						$member,
						$this->acl_check_view(
								get_class($this), 'members', $member->id
						)
				)
				->text($headline);

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $headline;
		$view->content = new View('form');
		$view->content->headline = $headline . ' ' . $member->name;
		$view->content->form = $form->html();
		$view->content->link_back = '';
		$view->render(TRUE);
	}

	/**
	 * Function ends membership of member.
	 *
	 * @param integer $member_id
	 *
	 */
	public function end_membership($member_id = null)
	{
		// wrong argument
		if (!isset($member_id) || !is_numeric($member_id))
			Controller::warning(PARAMETER);

		$member = new Member_Model($member_id);

		$end_membership = ORM::factory('membership_interrupt')
				->has_member_end_after_interrupt_end_in_date($member->id, date('Y-m-d'));

		// wrong id
		if (!$member->id)
			Controller::error(RECORD);

		// access
		if (!$this->acl_check_edit(get_class($this), 'members', $member_id))
			Controller::error(ACCESS);

		if ($end_membership)
		{
			status::warning('Cannot end membership when interrupt with end membership is activated.');
			$this->redirect('members/show/', $member->id);
		}

		// cannot end membership to association (#725)
		if ($member->id == Member_Model::ASSOCIATION)
		{
			status::warning('Cannot end membership to association.');
			$this->redirect('members/show/', $member->id);
		}

		// form
		$form = new Forge();

		$form->date('leaving_date')
				->label('Leaving date');

		$form->submit('End membership');

		// validation
		if ($form->validate())
		{
			$form_data = $form->as_array();

			try
			{
				$member->transaction_start();

				$member->leaving_date = date('Y-m-d', $form_data['leaving_date']);

				// leaving date is in past or today
				if ($member->leaving_date <= date('Y-m-d'))
				{
					$member->type = Member_Model::TYPE_FORMER;
					$member->locked = 1; // lock account
				}

				$member->save_throwable();

				// leaving date is in past or today and deletion of devices is enabled
				if ($member->leaving_date <= date('Y-m-d') &&
					Settings::get('former_member_auto_device_remove'))
				{
					$member->delete_members_devices($member_id);
				}

				// reactivate messages
				$member->reactivate_messages();

				// recalculates member's fees
				Accounts_Controller::recalculate_member_fees(
					$member->get_credit_account()->id
				);

				// leaving date is in past or today
				if (module::e('notification') &&
					$member->leaving_date <= date('Y-m-d'))
				{
					// get message
					$message = ORM::factory('message')->get_message_by_type(
							Message_Model::FORMER_MEMBER_MESSAGE
					);
					// create notification object
					$member_notif = array
					(
						'member_id'		=> $member->id,
						'whitelisted'	=> $member->has_whitelist()
					);
					// notify by email
					Notifications_Controller::notify(
							$message, array($member_notif), $this->user_id,
							NULL, FALSE, TRUE, TRUE, FALSE, FALSE, TRUE
					);
				}

				$member->transaction_commit();

				status::success('Membership of the member has been ended.');
			}
			catch (Exception $e)
			{
				$member->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - cant end membership.', $e);
			}

			$this->redirect('members/show/', $member_id);
		}

		$headline = __('End membership');

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view(get_class($this),'members'))
				->disable_translation()
				->link('members/show/'.$member->id,
						$member,
						$this->acl_check_view(
								get_class($this),'members', $member->id
						)
				)
				->text($headline);

		// view
		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $headline;
		$view->content = new View('form');
		$view->content->headline = $headline;
		$view->content->form = $form->html();
		$view->content->link_back = '';
		$view->render(TRUE);
	}

        /**
	 * Function for activating members who are waiting for membership.
	 *
	 * @param integer $member_id
	 */
        
        public function activate_membership($member_id = null)
        {
                // wrong parametr
		if (!isset($member_id) || !is_numeric($member_id))
			Controller::warning(PARAMETER);
                
                $member = new Member_Model($member_id);
                
                // wrong id
		if (!$member->id)
			Controller::error(RECORD);
                
                // access
		if ($member->type != Member_Model::TYPE_WAITING)
			Controller::error(ACCESS);
                
                try 
                {
                        $member->transaction_start();
                        
                        // Check if member has order number
                        if (!$member->order_number || $member->order_number == '')
                        {
                                throw new Exception(__('No order number found - please, fill whole applicant form.'));
                        }

                        // set member to regular member
                        $member->leaving_date = '0000-00-00';
                        $member->type = Member_Model::TYPE_REGULAR;
                        $member->locked = 0;
                        // set entrance date
                        $member->entrance_date = date('Y-m-d');

                        // Activate last user's fee
                        $fee = ORM::factory('members_fee')->where(array
                                (
                                    'member_id' => $member->id 
                                ))
                                ->orderby('id', 'desc')
                                ->limit(1)
                                ->find();

                        if(!$fee->id)
                                throw new Exception(__('No tariff for activation was found.'));

                        if(!$fee->contract_id)
                                throw new Exception(__('Contract was not found.'));

                        
                        $fee->activation_date = $fee->contract->start_date;
                        $fee->deactivation_date = '2033-12-31';

                        $fee->save_throwable();
                        $member->save_throwable();

                        status::success('Membership was sucessfully activated.');

                        $member->transaction_commit();
                    
                } catch (Exception $e) {
                        $member->transaction_rollback();
                        status::error($e->getMessage());
                }
                
                $this->redirect('members/show/' . $member_id);
        }
        
        /**
	 * Form generator for new applicants
	 *
	 * @param integer $member_id
	 * @param integer $limit_results
	 * @param integer $order_by
	 * @param integer $order_by_direction
	 */
        public function send_applicant_form($limit_results = 40, 
                $order_by = 'order_number', $order_by_direction = 'DESC', 
                $page_word = 'page', $page = 1, $regs = 0)
        {
                $filter_form = Members_Controller::create_filter_form();
                
                $member_model = new Member_Model();
                
                $total_members = $member_model->count_all_members($filter_form->as_sql());
                
                // limit check
                if (($sql_offset = ($page - 1) * $limit_results) > $total_members)
                        $sql_offset = 0;
                
                $form = new Forge();
                
                $form->checkbox('send_email')
                        ->label('Send email')
                        ->value('1')
                        ->checked(TRUE);
                
                $form->checkbox('send_sms')
                        ->label('Send sms')
                        ->value('1')
                        ->checked(TRUE);
                
                $form->checkbox('send_repeatedly')
                        ->label('Send repeatedly')
                        ->value('1');
                
                $form->submit('Send');
                
                
                
                if($form->validate())
                {   
                        $members = $member_model->get_all_members(
						NULL, NULL, 'id', 'asc',
						$filter_form->as_sql()
				);                        
                        
                        $contact_model = new Contact_Model();
                        $message_model = new Message_Model();
                        
                        $form_data = $form->as_array(FALSE);
                        $member_model->transaction_start();
                        
                        $user_id = $this->session->get('user_id');
                        
                        $send_email = intval($form_data['send_email']) == 1;
                        $send_sms = intval($form_data['send_sms']) == 1;
                        $send_repeatedly = intval($form_data['send_repeatedly']) == 1;
                        
                        $sent_count = 0;
                        $unset_count = 0;
                        
                        try
                        {
                                foreach($members as $member)
                                {
                                    
                                        $log_message = new Members_message_Model();
                                        $user = new User_Model($member_model->get_main_user($member->id));
                                        
                                        // Load contacts
                                        $emails_model = $contact_model->find_all_users_contacts($user->id, Contact_Model::TYPE_EMAIL);
                                        $phones_model = $contact_model->find_all_users_contacts($user->id, Contact_Model::TYPE_PHONE);
                                        
                                        // Was message already sent?
                                        $already_sent = $log_message->get_count_by_member_id($member->id) > 0;
                                        
                                        // Check input data
                                        if($member->type != Member_Model::TYPE_WAITING || $member->remote_access_hash === NULL
                                                || !$user->id || !count($emails_model->as_array())
                                                || (!$send_repeatedly && $already_sent))
                                        {
                                                $unset_count++;
                                                continue;
                                        }
                                        
                                        $emails = '';
                                        foreach($emails_model as $email)
                                        {
                                                if(!empty($email))
                                                {
                                                        $emails .= $email->value . ';';
                                                }
                                        }
                                        
                                        $phones = '';
                                        foreach($phones_model as $phone)
                                        {
                                                if(!empty($phone))
                                                {
                                                        $phones .= $phone->value . ';';
                                                }
                                        }

                                        // Get message
                                        $message = $message_model->get_message_by_type(Message_Model::APPLICANT_FORM_MESSAGE);

                                        $data = array
                                        (
                                                'remote_address'    => Settings::get("protocol") . '://' . Settings::get("domain") . '/cs/members/applicant_form/' . $member->remote_access_hash,
                                                'email'             => rtrim($emails, ';')
                                        );
                                        
                                        $email_text = $message->email_text;
                                        $sms_text = $message->sms_text;
                                        
                                        // Fill variables in message text
                                        foreach ($data as $key => $value)
                                        {
                                                $email_text = str_replace('{'.$key.'}', $value, $email_text);
                                                $sms_text = str_replace('{'.$key.'}', $value, $sms_text);
                                        }
                                        
                                        // Save log about sending message
                                        $log_message->member_id = $member->id;
                                        $log_message->type = Members_message_Model::TYPE_APPLICANT_FORM;

                                        // Send messages
                                        if($send_email)
                                        {  
                                                $sent_emails = 0;
                                                
                                                foreach($emails_model as $email)
                                                {
                                                        if(!empty($email))
                                                        {
                                                                Message_Model::send_email(
                                                                        $message,
                                                                        $email->value,
                                                                        $data,
                                                                        FALSE,
                                                                        __('applicant form subject')
                                                                );
                                                                
                                                                $sent_emails++;
                                                        }
                                                }
                                                
                                                if($sent_emails > 0)
                                                {
                                                        $log_message->email_text = $email_text;
                                                        $log_message->emails = $emails;
                                                }
                                        }
                                        
                                        if($send_sms)
                                        {      
                                                $sent_sms = 0;
                                                
                                                foreach($phones_model as $phone)
                                                {
                                                        if(!empty($phone))
                                                        {
                                                                Message_Model::send_sms_message(
                                                                        $message,
                                                                        intval($phone->value),
                                                                        $data,
                                                                        $user_id
                                                                );
                                                                
                                                                $sent_sms++;
                                                        }
                                                }
                                                
                                                if($sent_sms > 0)
                                                {
                                                        $log_message->sms_text = $sms_text;
                                                        $log_message->phones = $phones;
                                                }
                                        }
                                        
                                        $log_message->save_throwable();
                                        $sent_count++;
                                }
                                
                                $member_model->transaction_commit();
                                
                                if($sent_count)
                                {
                                        status::success('Messages [%s] has been successfully sent.', TRUE, array($sent_count));
                                }
                                
                                if($unset_count)
                                {
                                        status::warning('Messages [%s] were not sent.', TRUE, array($unset_count));
                                }
                                
                                $this->redirect('show_all/');
                                
                        } catch (Exception $ex) {
                                status::error($ex->getMessage());
                                $member_model->transaction_rollback();
                                $this->redirect('show_all/');
                        }
                }
                
                
                $view = new View('main');
                $view->title = __('Send applicant form');
                $view->content = new View('form');
                $view->content->headline  = __('Send applicant form') . " - " . __("Total") . ": " . $total_members;
                $view->content->form  = $form;
                $view->render(TRUE);
        }
        
        
	/**
	 * Form generator for new applicants
	 *
	 * @param integer $member_hash
	 */
	public function applicant_form($member_hash = null)
	{
		// wrong parametr
		if (!isset($member_hash))
		{
			Controller::warning(PARAMETER);
		}

		$member = ORM::factory('member')->where('remote_access_hash', $member_hash)
				->find();
		
		// wrong id
		if (!$member->id)
		{
			Controller::error(RECORD);
		}

		// access
		if ($member->type != Member_Model::TYPE_WAITING)
		{
			Controller::error(ACCESS);
		}

		// save user_id if logged in
		$user_id = $this->session->get('user_id');
		
		$is_logged_in = is_numeric($user_id);
		
		$data = $member->get_applicant_form_data($member->id);
		
		$required_company = array
		(
			'organization_identifier' => "IČO",
			'comp_name' => "Název firmy",
			'name' => "Jméno",
			'surname'  => "Přijmení"
		);
		
		$required_person = array
		(
			'name' => "Jméno",
			'surname' => "Přijmení",
			'birth_certificate_number' => "Rodné číslo" 
		);
		
		$required_dom = array
		(
			'town_dom', 'street_number_dom', 'zip_code_dom', 'country_id_dom'
		);
		
		$required_addr = array
		(
			'town_id', 
			'street_number',
			'country_id'
		);
				
		
		if($data['member']->organization_identifier == '')
		{
			$data['member']->comp_name = '';
		}
		
		$data['member']->birthday = date('d.m.Y', strtotime($data['member']->birthday));
		
		
		$arr_countries = ORM::factory('country')
				->where('enabled', 1)
				->select_list('id', 'country_name');
		
		$arr_streets = array
		(
			NULL => '--- ' . __('Without street') . ' ---'
		);

		$arr_streets += ORM::factory('street')->select_list('id', 'street');
		
		$arr_towns = array
		(
			NULL => '--- ' . __('Select town') . ' ---'
		) + ORM::factory('town')->select_list_applicant_form();
                
                
		$data['countries'] = $arr_countries;
		$data['streets'] = $arr_streets;
		$data['towns'] = $arr_towns;
		
		$user = ORM::factory('user')->where('member_id', $member->id)
				->orderby('id', 'ASC')
				->limit(1)
				->find();
		
		// Make contract default start date
		$month = date('m');
		$year = date('Y');
		
		if(date('d') > 16)
		{
			if($month < 12)
			{
				$month++;
			}
			else
			{
				$month = 1;
				$year++;
			}
		}
		
		$month = $month < 10 ? '0' . strval(intval($month)) : $month;
		
		$data['contract_start_date'] = $contract_start_date = $year . '-' . $month . '-' . '01';
		
		// proccess post data
		if($_POST)
		{
			$post_data = $_POST;
			
			if(isset($post_data['type']) && $post_data['type'] == 'change_data') 
			{
				$member->order_number = NULL;
				
				$member->save_throwable();
			}
			
			else
			{

				$missing_data = array();

				//Check data validity
				$is_company = $post_data['info_type'] == 'company';
				$is_same_dom_as_conn_addr = isset($post_data['dom_con']);

				if($is_company)
				{
					foreach($required_company as $param => $text)
					{
						if(!array_key_exists($param, $post_data) || trim($post_data[$param]) == '')
						{
							$missing_data[] = $text;
						}
					}
				}

				else
				{
					foreach($required_person as $param => $text)
					{
						if(!array_key_exists($param, $post_data) || trim($post_data[$param]) == '')
						{
							$missing_data[] = $text;
						}
					}
				}

				if(!$is_same_dom_as_conn_addr)
				{
					foreach($required_dom as $param)
					{
						if(!array_key_exists($param, $post_data) || trim($post_data[$param]) == '')
						{
							$missing_data[] = "Adresa trvalého bydliště";
						}
					}
				}

				foreach($required_addr as $param)
				{
					if(!array_key_exists($param, $post_data) || trim($post_data[$param]) == '')
					{
						$missing_data[] = "Adresa přípojného místa";
					}
				}

				//Update data
				foreach($post_data as $key => $value)
				{
					if(property_exists($data['member'], $key))
					{
						$data['member']->$key = trim($value);
					}
				}

				$address_point = new Address_point_Model();

				//Get address of connection place
				$address_point_con = $address_point->where(array
					(
						'country_id'    => $post_data['country_id'],
						'town_id'       => $post_data['town_id'],
						'street_id'     => $post_data['street_id'] != '' ? $post_data['street_id'] : NULL,
						'street_number' => $post_data['street_number']
					))
					->limit(1)
					->find();

				if(!$address_point_con->id)
				{
					$missing_data[] = 'Adresa přípojného místa nebyla nalezena';
				}

				//Return filled form for next edit
				if(count($missing_data))
				{
					$data['error'] = "Ve formuláři chybí nějaké informace.<br/><br/> Zkontrolujte následující položky: ";
					foreach($missing_data as $param)
					{
						$data['error'] .= '<br/><b>' . $param . '</b>';
					}
				}

				//Valid? Then save to DB
				else
				{
					try
					{
						$member->transaction_start();

						$member->remove_all_contracts();

						$member->remove_all_variable_symbols();
						
						$data['member']->comp_name = $data['member']->comp_name == '' ?
						$data['member']->name . ' ' . $data['member']->surname : $data['member']->comp_name;

						$emails = $post_data['emails'];
						$phones = $post_data['phones'];

						//Get birthday
						if(strpos($data['member']->birth_certificate_number, "/") 
								|| strpos($data['member']->birth_certificate_number, '.') === FALSE)
						{
							$birthday = $user->get_birthday_from_certificate($data['member']->birth_certificate_number);
						}
						else
						{
							$temp = $data['member']->birth_certificate_number;
							$Y = substr($temp, strrpos($temp, '.')+1);
							$m = substr($temp, strpos($temp, '.')+1, strrpos($temp, '.') - strpos($temp, '.') -1 );
							$d = substr($temp, 0, strpos($temp, '.'));

							$m = strlen($m) == 1 ? '0' . $m : $m;
							$d = strlen($d) == 1 ? '0' . $d : $d;

							$birthday = $Y . '-' . $m . '-' . $d;

							$data['member']->birth_certificate_number = '';
						}
						
						//Get address point id of domicile address
						if(!$is_same_dom_as_conn_addr)
						{
							$address_point_id_dom = $address_point->find_address_point(
								$data['member']->town_dom, 
								$data['member']->quarter_dom, 
								$data['member']->zip_code_dom, 
								$data['member']->street_dom, 
								$data['member']->street_number_dom
							);
						}
						else
						{
							$address_point_id_dom = $address_point_con->id;
						}

						//Update member data
						$member->address_point_id = $address_point_con->id;
						$member->order_number = $member->sequence->get_sequence_number();
						$member->name = $data['member']->comp_name;
						$member->organization_identifier = $is_company ? $data['member']->organization_identifier : NULL;
						$member->vat_organization_identifier = $is_company ? $data['member']->vat_organization_identifier : NULL;
						$member->birth_certificate_number = $data['member']->birth_certificate_number;
						
						// save user who filled form
						if($user_id)
						{
							$member->user_id = $user_id;
						}
						else
						{// if not set, save as main user
							$member->user_id = User_Model::MAIN_USER;
						}
						
						$member->save_throwable();
						
						// Create Variable symbol
						$var_sym = Variable_Key_Generator::factory(
							Settings::get('variable_symbols_generator_id'))->generate($member->id);

						$variable_symbol = new Symbol_Model();
						$variable_symbol->type = Symbol_Model::TYPE_VARIABLE;
						$variable_symbol->member_id = $member->id;
						$variable_symbol->symbol = $var_sym;
						$variable_symbol->save_throwable();

						//Update user data
						$user->name = $data['member']->name;
						$user->surname = $data['member']->surname;
						$user->birthday = $birthday;

						$user->save_throwable();

						//Update domiciles if not same as connection address
						if(!$is_same_dom_as_conn_addr)
						{
							$dom_addr = ORM::factory('members_domicile')->where('member_id', $member->id)
									->find();

							//Not found? Create new
							if(!$dom_addr->id)
									$dom_addr = new Members_domicile_Model();

							$dom_addr->member_id = $member->id;
							$dom_addr->address_point_id = $address_point_id_dom;

							$dom_addr->save_throwable();
						}

						//Update contacts
						$contact_model = new Contact_Model();
						$contact_model->update_contacts($user->id, $emails, $phones);

						$mem_fee = ORM::factory('members_fee')->where('member_id', $member->id)
								->limit(1)
								->find();

						if(!$mem_fee->id)
						{
							echo ($member->id);
							die();
							status::error('Fee was not found.');
							$address_point->transaction_rollback();
							return;
						}

						if($mem_fee->contract_id == NULL)
						{   
							//Make contract
							$contract = new Contract_Model();
							$contract->member_id = $member->id;
							$contract->type = 1;
							$contract->number = $member->import_id . "/" . date("Y");
							$contract->start_date = isset($post_data['contract_start_date']) && $is_logged_in ? $post_data['contract_start_date'] : $contract_start_date;
							$contract->end_date = '2033-12-31';
							$contract->duration = 0;
							$contract->remote_access_hash = $member->remote_access_hash;
							$contract->auto_switch_to_indefinite = 1;

							$contract->save_throwable();

							$mem_fee->contract_id = $contract->id;
						}
						
						//Update fee
						$fee = new Fee_Model($post_data['tarif_type']);

						$mem_fee->fee_id = $fee->id;
						$mem_fee->amount = $fee->default_amount;
						$mem_fee->speed_class_id = $fee->default_speed_class_id;
						$mem_fee->invoicing_period = $post_data['invoicing_period'];
						$mem_fee->invoicing_with_date = 1;

						$mem_fee->save_throwable();

						$member->transaction_commit();

						$this->redirect('members/applicant_form/' . $member_hash);		
					}
					catch(Exception $ex)
					{
						$data['error'] = 'Při ukládání dat nastala chyba. Zkontrolujte údaje a zkuste to znovu.';
						$member->transaction_rollback();
					}
				}
			}
		}
		
		$contact_model = new Contact_Model();
		
		$data['emails'] = $contact_model->find_all_users_contacts($user->id, Contact_Model::TYPE_EMAIL);
		$data['phones'] = $contact_model->find_all_users_contacts($user->id, Contact_Model::TYPE_PHONE);
		
		
		$fee = ORM::factory('members_fee')->where(array
			(
				'member_id' => $member->id,
				'contract_id IS NOT ' => NULL
			))
			->limit(1)
			->find();
		
		if($fee->id)
		{	
			$data['fee'] = $fee;
		}
		else
		{
			$data['fee'] = (object)array();
		}
		
		$already_filled_in = false;
		
		if($member->order_number && $member->order_number != ''){
			
			$already_filled_in = true;
			$data['contract'] = new Contract_Model($fee->contract_id);
			
			if(in_array($fee->fee_id, $data['tarif_groups']['mini']))
			{
					$data['contract_suffix'] = 'mini';
			}
			else
			{
					$data['contract_suffix'] = 'standard';
			}
			$data['success'] = 'Vaše smlouva je připravena k podpisu.';
		}
		
		$view = new View('contracts/applicant_form');
		$view->form_data = $data;
		$view->is_logged_in = $is_logged_in;
		$view->already_filled = $already_filled_in;
                
		$view->render(TRUE);
	}
        
	/**
	 * Function restores membership of member.
	 *
	 * @param integer $member_id
	 */
	public function restore_membership($member_id = null)
	{
		// wrong parametr
		if (!isset($member_id) || !is_numeric($member_id))
			Controller::warning(PARAMETER);

		$member = new Member_Model($member_id);

		// wrong id
		if (!$member->id)
			Controller::error(RECORD);

		// acess
		if (!$this->acl_check_edit(get_class($this), 'members', $member_id))
			Controller::error(ACCESS);

		try
		{
			$member->transaction_start();

			// this sets member to regular member
			$member->leaving_date = '0000-00-00';
			$member->type = Member_Model::TYPE_REGULAR;
			$member->locked = 0;

			$member->save_throwable();

			$membership_transfer_model = new Membership_transfer_Model();

			// remove membership transfer from member (if exist)
			$membership_transfer_model->delete_transfer_from_member($member->id);

			// reload messages of worker
			ORM::factory('member')->reactivate_messages($member->id);

			// recalculates member's fees
			Accounts_Controller::recalculate_member_fees(
				$member->get_credit_account()->id
			);

			$member->transaction_commit();
			status::success('Membership of the member has been successfully restored.');
		}
		catch (Exception $e)
		{
			$member->transaction_rollback();
			status::error('Error - cant restore membership.', $e);
			Log::add_exception($e);
		}

		// redirect
		$this->redirect('members/show/', $member->id);
	}

	/**
	 * Function to export member's registration to PDF or HTML format
	 *
	 * @author Michal Kliment
	 * @param integer $member_id
	 */
	public function registration_export($member_id = NULL)
	{
		// registrations are disabled
		if (!Settings::get('registrations_enabled'))
			Controller::error (ACCESS);

		// no parameter
		if (!isset($member_id))
			Controller::warning(PARAMETER);

		$member = new Member_Model($member_id);

		// record doesn't exist
		if ($member->id == 0)
			Controller::error(RECORD);

		// access control
		if (!$this->acl_check_view(get_class($this), 'registration_export', $member_id))
			Controller::error(ACCESS);

		// creates new form
		$form = new Forge('members/registration_export/'.$member_id.'?noredirect=0');

		$form->set_attr('class', 'form nopopup');

		$form->group('Choose format of export');

		$form->dropdown('format')
				->rules('required')
				->options(array
				(
					'pdf'	=>	'PDF '.__('document'),
					'html'	=>	'HTML'
				))
				->class('combobox');

		$form->submit('Export');

		// form is validate
		if($form->validate())
		{
			$form_data = $form->as_array();

			switch ($form_data["format"])
			{
				case 'html':
					// do html export
					die($this->registration_html_export($member_id));
					break;

				case 'pdf':
					// do pdf export
					if ($this->registration_pdf_export($member_id))
					{
						die();
					}
					else
					{
						status::error('Cannot append PDF document to registration, please create PDF document in MS Word, PDF Creator or Adobe Illustrator.');
						$this->redirect(url_lang::previous());
					}
					break;
			}
		}

		$headline = __('Export of registration');

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view(get_class($this),'members'))
				->disable_translation()
				->link('members/show/'.$member->id,
						$member,
						$this->acl_check_view(
								get_class($this),'members', $member->id
						)
				)
				->text($headline);

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = $headline;
		$view->content = new View('form');
		$view->content->headline = __('Export of registration');
		$view->content->link_back = '';
		$view->content->form = $form->html();
		$view->render(TRUE);
	}

	/**
	 * Export member registration to HTML
	 *
	 * @param integer $member_id
	 * @param string $page_width Width of result page [default 18cm]
	 * @return string Registration in HTML format
	 */
	private function registration_html_export($member_id, $page_width = '18cm')
	{
		$member = new Member_Model($member_id);

		// record doesn't exist
		if ($member->id == 0)
			throw new Exception('Invalid member ID');

		// html head
		$page = "<html>";
		$page .= "<head>";
		$page .= "<title>".__('Export of registration').' - '.$member->name."</title>";
		$page .= "</head>";
		$page .= '<body style="font-size:14px">';

		// -------------------- LOGO -------------------------------

		$logo = Settings::get('registration_logo');
		$page .= '<div style="width:' . $page_width . '">';

		if (file_exists($logo))
		{
			$page .= '<div style="float:left; width: 50%">'.
					'<img src="'.url_lang::base().'export/logo" width=274 height=101>'.
					'</div>';
		}
		else	//if logo doesn't exist, insert only blank div
		{
			$page .= '<div style="float:left; width: 50%" width=274 height=101></div>';
		}

		// --------------- INFO ABOUT ASSOCIATION -----------------

		$page .= '<div style="float:right; position: relative; width: 47%">';
		$page .= '<table style="float:right;">';
		$a_member = new Member_Model(Member_Model::ASSOCIATION);

		if (Settings::get('finance_enabled'))
		{
			$ba_model = new Bank_account_Model();
			$a_bank_account_number = NULL;

			if (Settings::get('export_header_bank_account'))
			{
				$ba_model->find(Settings::get('export_header_bank_account'));
			}

			// not set in settings
			if (!$ba_model->id)
			{
				$bank_accounts = $ba_model->get_assoc_bank_accounts();

				if ($bank_accounts->count())
				{
					$a_bank_account_number = $bank_accounts->current()->account_number;
				}
			}
			else
			{
				$a_bank_account_number = $ba_model->account_nr . '/' . $ba_model->bank_nr;
			}
		}

		$page .= '<tr><td colspan="2"><b>' . $a_member->name . '</b></td></tr>';

		if (!empty($a_member->organization_identifier))
		{
			$page .= '<tr><td>' . __('Organization identifier') . ':</td>
					<td><b>'.$a_member->organization_identifier. '</b></td></tr>';
		}

		if (!empty($a_member->vat_organization_identifier))
		{
			$page .= '<tr><td>' . __('VAT organization identifier') . ':</td>
					<td><b>'.$a_member->vat_organization_identifier. '</b></td></tr>';
		}

		if (Settings::get('finance_enabled'))
		{
			$page .= '<tr><td>' . __('Account number').':</td>';
			$page .= '<td><b>' . $a_bank_account_number. '</b></td></tr>';
		}

		$page .= '<tr><td colspan="2"><b>' . $a_member->address_point->street->street.' '.
				$a_member->address_point->street_number. '</b></td></tr>';
		$page .= '<tr><td colspan="2"><b>' . $a_member->address_point->town->zip_code .' '.
				$a_member->address_point->town->town. '</b></td></tr>';

		$page .= '</table></div>'.
				'<div style="clear:both;text-align:center;font-weight:bold;margin:0px;">';

		// --------------------- MAIN TITLE -------------------------

		$page .= '<p style="font-size:1.5em">'.__('Request for membership'). ' – '
				. __('registration in association')."</p>";

		// --------------------- INFO -------------------------

		$page .= '<div style="text-align: left">'
			  . $this->settings->get('registration_info').'</div>';

		// ----------- TABLE WITH INFORMATION ABOUT MEMBER --------

		$member_name = $member->name;

		$street = $member->address_point->street->street.' '
				.$member->address_point->street_number;

		$town = $member->address_point->town->town;

		if ($member->address_point->town->quarter != '')
			$town .= '-'.$member->address_point->town->quarter;

		$zip_code = $member->address_point->town->zip_code;

		if (Settings::get('finance_enabled'))
		{
			$account_model = new Account_Model();
			$account_id = $account_model->where('member_id',$member_id)->find()->id;

			$variable_symbol_model = new Variable_Symbol_Model();

			$variable_symbols = array();
			$var_syms = $variable_symbol_model->find_account_variable_symbols($account_id);

			foreach ($var_syms as $var_sym)
			{
				$variable_symbols[] = $var_sym->variable_symbol;
			}
		}

		$entrance_date = date::pretty($member->entrance_date);

		$user_model = new User_Model();

		$user = $user_model->where('member_id', $member_id)
				->where('type', User_Model::MAIN_USER)
				->find();

		$emails = $user->get_user_emails($user->id);
		$email = '';
		if ($emails && $emails->current())
		{
			$email = $emails->current()->email;
		}
		$birthday = date::pretty($user->birthday);

		$enum_type_model = new Enum_type_Model();
		$types = $enum_type_model->get_values(Enum_type_Model::CONTACT_TYPE_ID);
		$contact_model = new Contact_Model();
		$contacts = $contact_model->find_all_users_contacts($user->id);

		$phones = array();
		$arr_contacts = array();

		foreach ($contacts as $contact)
		{
			if ($contact->type == Contact_Model::TYPE_PHONE)
			{
			    $phones[] = $contact->value;
			}
			else if($contact->type == Contact_Model::TYPE_ICQ ||
					$contact->type == Contact_Model::TYPE_MSN ||
					$contact->type == Contact_Model::TYPE_JABBER ||
					$contact->type == Contact_Model::TYPE_SKYPE)
			{
			    $arr_contacts[] = $types[$contact->type].': '.$contact->value;
			}
		}

		$contact_info = implode('<br />', $arr_contacts);

		if (Settings::get('networks_enabled'))
		{
			$device_engineer_model = new Device_engineer_Model();
			$device_engineers = $device_engineer_model->get_engineers_of_user($user->id);
			$arr_engineers = array();

			foreach ($device_engineers as $device_engineer)
			{
				$arr_engineers[] = $device_engineer->surname;
			}

			$engineers = (count($arr_engineers)) ? implode(', ',$arr_engineers) : $member->user->surname;

			$subnet = new Subnet_Model();
			$subnet = $subnet->get_subnet_of_user($user->id);
			$subnet_name = isset($subnet->name) ? $subnet->name : '';
		}

		$tbl = '<table border="1" cellpadding="5" cellspacing="0" width="100%" style="font-size:14px;">';
		$tbl .= "<tr>";
		$tbl .= "	<td><b>". __('Name') .", ";
		$tbl .= __('Surname') .",".__('Title') ."</b></td>";
		$tbl .= "	<td align=\"center\">$member_name</td>";
		$tbl .= "	<td><b>". __('ID of member') ."</b><br /> (";
		$tbl .= __('according to freenetis') .")</td>";
		$tbl .= "	<td align=\"center\"><b>$member_id</b></td>";
		$tbl .= "</tr>";
		$tbl .= "<tr>";
		$tbl .= "	<td><b>". __('Address of connecting place');
		$tbl .= "</b> (". __('Street') .", ";
		$tbl .= __('Street number') .", ";
		$tbl .=  __('Town') . ", " . __('ZIP code') .")</td>";
		$tbl .= "	<td align=\"center\">$street<br />$town<br />$zip_code</td>";
		$tbl .= "	<td><b>". __('Email') ."</b></td>";
		$tbl .= "	<td align=\"center\">$email</td>";
		$tbl .= "</tr>";
		$tbl .= "<tr>";
		$tbl .= "	<td><b>". __('Birthday') ."</b></td>";
		$tbl .= "	<td align=\"center\">$birthday</td>";
		$tbl .= "	<td><b>". __('Phone') ."<b/></td>";
		$tbl .= "	<td align=\"center\">".implode("<br />", $phones)."</td>";
		$tbl .= "</tr>";
		$tbl .= "<tr>";
		if (Settings::get('finance_enabled'))
		{
			$tbl .= "	<td><b>".__('Variable symbol') ."</b></td>";
			$tbl .= "	<td align=\"center\">".implode("<br />", $variable_symbols)."</td>";
		}
		else
			$tbl .= "	<td></td><td></td>";
		$tbl .= "	<td><b>ICQ, Jabber, Skype, ". __('etc') .".</b></td>";
		$tbl .= "	<td align=\"center\">$contact_info</td>";
		$tbl .= "</tr>";
		if (Settings::get('networks_enabled'))
		{
			$tbl .= "<tr>";
			$tbl .= "	<td><b>".__('Subnet')."</b></td>";
			$tbl .= "	<td align=\"center\">$subnet_name</td>";
			$tbl .= "	<td><b>". __('Engineer') ."</b></td>";
			$tbl .= "	<td align=\"center\">$engineers</td>";
			$tbl .= "</tr>";
		}
		$tbl .= "<tr>";
		$tbl .= "	<td><b>". __('Entrance date') ."</b></td>";
		$tbl .= "	<td align=\"center\">$entrance_date</td>";
		$tbl .= "	<td>&nbsp;</td>";
		$tbl .= "	<td align=\"center\">&nbsp;</td>";
		$tbl .= "</tr>";
		$tbl .= "</table>";

		$page .= $tbl;

		$page .= '<div style="text-align:left">';
		$page .= $this->settings->get('registration_license');
		$page .= "</div>";

		$page .= '<br><p style="text-align:right;font-size:1.1em">'
			  .__('Signature of applicant member', NULL, 1)
			  .' : ........................................</p>';

		$page .= '<p style="margin-top: 50px; font-size:1.2em">'.
				__('Decision Counsil about adoption of member').'</p>';

		$page .= '<p style="text-align:left">'.__('Member adopted on').
				':    .........................................</p>';

		$page .= '<p style="text-align:left">'.__('Signature and stamp').
				':    .........................................</p>';

		$page .= "</div></div>";
		$page .= "</body>";
		$page .= "</html>";

		return $page;
	}

	/**
	 * Function to export registration of member to pdf-format
	 *
	 * @author Ondřej Fibich
	 * @param integer $member_id	id of member to export
	 */
	private function registration_pdf_export($member_id)
	{
		$member = new Member_Model($member_id);

		// record doesn't exist
		if ($member->id == 0)
			throw new Exception('Invalid member ID');

		// include pdf library
		require_once(APPPATH.'vendors/mpdf/mpdf.php');

		// get HTML content
		$html = $this->registration_html_export($member_id);
		// logo image change (cannot load image from export/logo)
		$html_logo_correct = str_replace(
				url_lang::base() . 'export/logo',
				Settings::get('registration_logo'),
				$html
		);

		// transform it to PDF
		$filename = url::title(__('registration').'-'.$member->name).'.pdf';
		$mpdf = new mPDF('utf-8', 'A4');
		$mpdf->WriteHTML($html_logo_correct);
		$mpdf->SetImportUse();
		if (Settings::get('registration_document'))
		{
			try
			{
				$pages_count = $mpdf->SetSourceFile(Settings::get('registration_document'));
			}
			catch (Exception $e)
			{
				return false;
			}
			if ($pages_count !== false)
			{
				for ($i = 1; $i <= $pages_count; $i++)
				{
					$import_page = $mpdf->ImportPage($i);
					$s = $mpdf->GetTemplateSize($i);
					if ($s['w'] > $s['h'])
					{
						$mpdf->AddPage('L');
					}
					else
					{
						$mpdf->AddPage();
					}
					$mpdf->UseTemplate($import_page);
				}
			}
		}
		$mpdf->Output($filename, 'I');
		return true;
	}
	
	public function valid_fee_activation_date ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$fee_deactivation_time = strtotime($this->input->post('fee_deactivation_date'));
		
		if ($fee_deactivation_time && $input->value > $fee_deactivation_time)
		{
			$input->add_error('required', __('Date of activation cannot be greater than date of deactivation.'));
		}
	}
	
	public function valid_fee_deactivation_date ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$fee_activation_time = strtotime($this->input->post('fee_activation_date'));
		
		if ($input->value && $input->value < $fee_activation_time)
		{
			$input->add_error('required', __('Date of deactivation cannot be smaller than date of activation.'));
		}
	}
	
	public function valid_fee_speed_class ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$fee_speed_class_id = (int) $input->value;
		
		$fee = new Fee_Model((int) $this->input->post('fee_id'));
		
		if (in_array($fee->type_id, explode(';', Settings::get('fee_types_internet'))) && !$fee_speed_class_id)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}

	/**
	 * Validates value of connection type according to CTO
	 * 
	 * @author Michal Kliment
	 * @param object $input
	 */
	public function valid_fee_cto_connection_type ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$fee_cto_connection_type = (int) $input->value;
		
		$fee = new Fee_Model((int) $this->input->post('fee_id'));
		
		if (in_array($fee->type_id, explode(';', Settings::get('fee_types_internet'))) && !$fee_cto_connection_type)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}

	public function valid_phone_group ($input = NULL)
	{
		$fee = new Fee_Model((int) $this->input->post('fee_id'));

		if (
			in_array(
				$fee->type_id,
				array
				(
					Settings::get('fee_type_vpn'),
					Settings::get('fee_type_voip')
				)
			) && !$input->value
		)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}
	
	public function valid_invoicing_period ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$invoicing = (int) $this->input->post('invoicing');
		
		$invoicing_period = (int) $input->value;
		
		if ($invoicing && !$invoicing_period)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}
	
	public function valid_due_days ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$invoicing = (int) $this->input->post('invoicing');
		
		$due_days = (int) $input->value;
		
		if ($invoicing && !$due_days)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}
	
	public function valid_invoicing_type ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$invoicing = (int) $this->input->post('invoicing');
		
		$invoicing_type = (int) $input->value;
		
		if ($invoicing)
		{
			if (!$invoicing_type)
			{
				$input->add_error('required', __('This field is required.'));
			}

			$fee_type_id = (int) $this->input->post('fee_type_id');

			if (
				in_array(
					$fee_type_id,
					array
					(
						Settings::get('fee_type_vpn'),
						Settings::get('fee_type_voip')
					)
				) && $invoicing_type == Members_fee_Model::TYPE_FORWARD
			)
			{
				$input->add_error('required', __('Forward invoicing is not possible with this fee type.'));
			}
		}
	}


	/**
	 * Checks if username already exists.
	 *
	 * @param string $input new username
	 */
	public static function valid_username($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$user_model = new User_Model();
		$username_regex = Settings::get('username_regex');

		if ($user_model->username_exist($input->value) && !trim($input->value)=='')
		{
			$input->add_error('required', __('Username already exists in database'));
		}
		else if (!preg_match($username_regex, $input->value))
		{
			$input->add_error('required', __(
					'Login must contains only a-z and 0-9 and starts with literal.'
			));
		}
	}

	/**
	 * Checks validity of phone number.
	 *
	 * @param $input new phone number
	 */
	public function valid_phone($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$user_model=new User_Model();
		$value = trim($input->value);

		if ($value && !preg_match("/^[0-9]{9,9}$/",$value))
		{
			$input->add_error('required', __('Bad phone format.'));
		}
	}

	/**
	 * Leaving has to be after entrance.
	 *
	 * @param object $input
	 * @return unknown_type
	 */
	public function valid_leaving_date($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$entrance = $this->input->post('entrance_date');

		$time = mktime(
				0, 0, 0, $entrance['month'],
				$entrance['day'], $entrance['year']
		);

		if ($input->value <= $time)
		{
			$input->add_error('required', __(
					'Member cannot left association before entrance.'
			));
		}
	}
	
	/**
	 * Callback function to validate start date of amendment
	 *
	 * @author David Raška
	 * @param type $input
	 */
	public function valid_start_date ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		if (!isset($_POST['contract_id']) || empty($_POST['contract_id']))
		{
			return;
		}

		$contract_id = intval($_POST['contract_id']);

		$contract = new Contract_Model($contract_id);

		if (strtotime($_POST['start_date']) < strtotime($contract->start_date))
		{
			$input->add_error('required', __('Amendment start date cannot be before contract start date.'));
		}
	}

	/**
	 * Function checks validity of member type.
	 *
	 * @param object $input
	 * @return unknown_type
	 */
	public function valid_member_type($input= NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$enum = new Enum_type_Model();

		if ($this->input->post('end_membership') &&
			$input->value != $enum->get_type_id('Former member'))
		{
			$input->add_error('required', __(
					'Membership can be ended only to former member.'
			));
		}
		else if (!$this->input->post('end_membership') &&
				$input->value == $enum->get_type_id('Former member'))
		{
			$input->add_error('required', __(
					'Member cannot be former, if his membership was not ended.'
			));
		}
	}

	/**
	 * Callback function to validate docimile street number
	 *
	 * @author Michal Kliment
	 * @param object $input
	 */
	public function valid_docimile_street_number ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		if ($this->input->post('use_domicile') == 1 && $input->value == '' && empty($this->input->post('domicile_simple_address')))
		{
			$input->add_error('required', __('This information is required.'));
		}
	}

	/*
	 * Callback function to validate sequence
	 *
	 * @author Michal Kliment
	 * @param object $input
	 */
	public function valid_sequence ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$sequence_id = (int) $input->value;

		$order_number = $this->input->post('order_number');

		if ($order_number != "" && !$sequence_id)
		{
			$input->add_error('required', __('This information is required.'));
		}
	}

	/**
	 * Callback function to validate order number
	 *
	 * @author Michal Kliment
	 * @param object $input
	 */
	public function valid_order_number ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$sequence_id = (int) $this->input->post('sequence_id');

		$order_number = trim($input->value);
                
                $member_model = new Member_Model();
                
                $member = $member_model->where('order_number', $order_number)->find();
                
                if($member->id && $this->_member_id != $member->id)
                {
                        $input->add_error('required', __('order number is allready exists'));
                }

		if ($sequence_id)
		{
			if ($order_number != "")
			{
				$sequence = new Sequence_Model($sequence_id);

				if ((substr($order_number, 0, strlen($sequence->prefix)) != $sequence->prefix) ||
					(strlen($order_number) != strlen($sequence->prefix) + $sequence->num_length))
				{
					$input->add_error('required', __('Order number doesn\'t belong to given sequence.'));
				}
			}
			else
			{
				$input->add_error('required', __('This information is required.'));
			}
		}
	}
	
	/**
	* Check validity of speed class
	* 
	* @author Michal Kliment
	* @param object $input Input object; NULL value cannot be used for direct calling
	*/
	public function valid_speed_class ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$speed_class_id = (int) $input->value;
		
		$fee = new Fee_Model((int) $this->input->post('fee_id'));
		
		if (in_array($fee->type_id, explode(';', Settings::get('fee_types_internet'))) && !$speed_class_id)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}

	/**
	 * Validates value of connection type according to CTO
	 * 
	 * @author Michal Kliment
	 * @param object $input
	 */
	public function valid_cto_connection_type ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$cto_connection_type_id = (int) $input->value;
		
		$fee = new Fee_Model((int) $this->input->post('fee_id'));
		
		if (in_array($fee->type_id, explode(';', Settings::get('fee_types_internet'))) && !$cto_connection_type_id)
		{
			$input->add_error('required', __('This field is required.'));
		}
	}

	/**
	 * Static function for creating filter form
	 * due to this filter is used in multiple controllers
	 *
	 * @return \Filter_form
	 */
	public static function create_filter_form()
	{
		$enum_type_model = new Enum_type_Model();
		$town_model = new Town_Model();
		$street_model = new Street_Model();

		// filter form
		$filter_form = new Filter_form('m');

		$filter_form->add('name')
				->callback('json/member_name');

		$filter_form->add('id')
				->type('number');
                
                $filter_form->add('import_id')
                                ->label('Import ID')
                                ->type('is_in');

		$filter_form->add('sequence_id')
				->label('Sequence')
				->type('select')
				->values(
					arr::from_objects(
						ORM::factory('sequence')
							->get_active_sequences(Sequence_Model::TYPE_MEMBER)
					)
				);

		$filter_form->add('order_number')
				->label('Order number2')
				->callback('json/member_order_number');

		$filter_form->add('contract_number')
				->label('Contract number')
				->callback('json/contract_number');

		$filter_form->add('type')
				->type('select')
				->values(
					$enum_type_model->get_values(
						Enum_type_Model::MEMBER_TYPE_ID
					)
				);

		if (Settings::get('membership_interrupt_enabled'))
		{
			$filter_form->add('membership_interrupt')
					->type('select')
					->values(arr::bool());
		}

		if (Settings::get('finance_enabled'))
		{
			$filter_form->add('balance')
					->table('a')
					->type('number');

			$filter_form->add('variable_symbol')
					->table('vs')
					->callback('json/variable_symbol');
		}

		$filter_form->add('entrance_date')
				->type('date');

		if (module::e('self_registration'))
		{
			$filter_form->add('applicant_connected_from')
					->label('Applicant connected from')
					->type('date');
		}

		$filter_form->add('leaving_date')
				->type('date');

		if (Settings::get('finance_enabled') && Settings::get('credit_accounts_enabled'))
		{
			$filter_form->add('entrance_fee')
					->type('number');
		}

		$filter_form->add('comment');

		if (Settings::get('registrations_enabled'))
		{
			$filter_form->add('registration')
				->type('select')
				->values(arr::bool());
		}

		$filter_form->add('organization_identifier')
				->callback('json/organization_identifier');

		$filter_form->add('vat_organization_identifier')
				->callback('json/vat_organization_identifier');

		$filter_form->add('town')
				->type('select')
				->table('t')
				->values(
					array_unique(
						$town_model->select_list('town', 'town')
					)
				);

		$filter_form->add('quarter')
			->table('t')
			->callback('json/quarter_name');

		$filter_form->add('street')
				->type('select')
				->table('s')
				->values(
					array_unique(
						$street_model->select_list('street', 'street')
					)
				);

		$filter_form->add('street_number')
				->table('ap');

		if (Settings::get('redirection_enabled'))
		{
			$filter_form->add('redirect_type_id')
					->label(__('Redirection'))
					->type('select')
					->values(array
					(
						Message_Model::INTERRUPTED_MEMBERSHIP_MESSAGE => __('Membership interrupt'),
						Message_Model::DEBTOR_MESSAGE => __('Debtor'),
						Message_Model::PAYMENT_NOTICE_MESSAGE => __('Payment notice'),
						Message_Model::UNALLOWED_CONNECTING_PLACE_MESSAGE => __('Unallowed connecting place'),
						Message_Model::CONNECTION_TEST_EXPIRED => __('Connection test expired'),
						Message_Model::USER_MESSAGE => __('User message')
					))->table('ms');
		}

		if (module::e('notification'))
		{
			$filter_form->add('whitelisted')
					->label(__('Whitelist'))
					->type('select')
					->table('ip')
					->values(Ip_address_Model::get_whitelist_types());
		}

		$filter_form->add('speed_class_id')
				->table('m')
				->label('Speed class')
				->type('select')
				->values(ORM::factory('speed_class')->select_list());

		if (Settings::get('networks_enabled'))
		{
			$filter_form->add('cloud')
				->table('cl')
				->type('select')
				->values(ORM::factory('cloud')->select_list());
		}

		$filter_form->add('login')
				->label('Login name')
				->table('u')
				->callback('json/user_login');
				
		$filter_form->add('applicant_notif_count')
			->type('number')
			->label('Notification count');

		$filter_form->add('fee_name')
			->name('Fee name');

		$filter_form->add('activation_state')
			->type('select')
			->label('Fee activation state')
			->values(Members_fee_Model::get_activation_states());

		return $filter_form;
	}

	/**
	 * Syncs contacts from FreenetIS to Vtiger CRM.
	 *
	 * @author Jan Dubina
	 */
	public static function vtiger_sync()
	{
		ini_set('max_execution_time', 3600);

		//set size of chucks used to create and update records vie webservice
		$chunk_size = 100;

		// vtiger web service client
		$client = new Vtiger_WSClient(Settings::get('vtiger_domain'));

		//login
		$login = $client->doLogin(Settings::get('vtiger_username'),
									Settings::get('vtiger_user_access_key'));

		// if logged in
		if ($login)
		{
			//number of contact (phone and email) fields in vtiger
			$contacts_max = 3;

			// module names
			$module_contacts = 'Contacts';
			$module_accounts = 'Accounts';

			$user_model = new User_Model();
			$member_model = new Member_Model();

			// get vtiger field names from settings
			$account_fields = json_decode(Settings::get('vtiger_member_fields'), true);
			$contact_fields = json_decode(Settings::get('vtiger_user_fields'), true);

			//check fields in vtiger - accounts
			$accounts_desc = $client->doDescribe($module_accounts);

			if (is_array($accounts_desc))
			{
				$fields = array();

				foreach ($accounts_desc['fields'] as $desc)
				{
					$fields[] = $desc['name'];

					// check mandatory fields
					if ($desc['mandatory'] == 1 && !in_array($desc['name'], $account_fields) &&
							$desc['name'] != 'assigned_user_id')
						throw new Exception(__('Error - wrong vtiger fields settings'));
				}

				foreach ($account_fields as $field)
					if (!in_array($field, $fields))
						throw new Exception(__('Error - wrong vtiger fields settings'));
			}
			else
				throw new Exception(__('Error - vtiger webservice is not responding'));

			//check fields in vtiger - contacts
			$contacts_desc = $client->doDescribe($module_contacts);

			if(is_array($contacts_desc))
			{
				$fields = array();

				foreach ($contacts_desc['fields'] as $desc)
				{
					$fields[] = $desc['name'];

					//check mandatory fields
					if ($desc['mandatory'] == 1 && !in_array($desc['name'], $contact_fields) &&
							$desc['name'] != 'assigned_user_id')
						throw new Exception(__('Error - wrong vtiger fields settings'));
				}

				foreach ($contact_fields as $field)
					if (!in_array($field, $fields))
						throw new Exception(__('Error - wrong vtiger fields settings'));
			}
			else
				throw new Exception(__('Error - vtiger webservice is not responding'));

			// create new accounts
			// get member ids from vtiger
			$query = 'SELECT id,' . $account_fields['id'] . ' FROM ' . $module_accounts;
			$accounts_create_ids = array();

			$result = $client->doQueryNotLimited($query);

			if(is_array($result))
			{
				// array with links between vtiger ids and fntis ids
				$links = array();

				foreach ($result as $value) {
					$links[$value['id']] = $value[$account_fields['id']];
				}

				$vtiger_ids = array_values($links);

				// get member ids from freenetis
				$result = $member_model->select_list('id');
				$freenetis_ids = array();

				foreach ($result as $key => $value) {
					$freenetis_ids[] = $key;
				}

				// ids of members that need to be created
				$accounts_create_ids = array_unique(array_filter(array_diff($freenetis_ids, $vtiger_ids)));

				//if there are members to be created
				if(!empty($accounts_create_ids))
				{
					$accounts_create = $member_model->get_members_to_sync_vtiger($accounts_create_ids, true);

					$accounts_create_vtiger = array();

					foreach ($accounts_create as $account)
					{
						$acc_arr = array();
						$acc_arr[$account_fields['id']] = $account->id;
						$acc_arr[$account_fields['name']] = $account->name;
						$acc_arr[$account_fields['acc_type']] = 'Customer';
						$acc_arr[$account_fields['entrance_date']] = $account->entrance_date;
						$acc_arr[$account_fields['organization_identifier']] = $account->organization_identifier;
						$acc_arr[$account_fields['var_sym']] = $account->variable_symbol;
						$acc_arr[$account_fields['type']] = Member_Model::get_type($account->type);
						$acc_arr[$account_fields['street']] = address::street_join($account->street,
																					$account->street_number);
						$acc_arr[$account_fields['town']] = $account->town;
						$acc_arr[$account_fields['country']] = $account->country_name;
						$acc_arr[$account_fields['zip_code']] = $account->zip_code;
						$acc_arr[$account_fields['employees']] = $account->employees;
						$acc_arr[$account_fields['do_not_send_emails']] = false;
						$acc_arr[$account_fields['notify_owner']] = true;
						$acc_arr[$account_fields['comment']] = $account->comment;

						$phone = explode(';', $account->phone);

						for ($i = 0; $i<$contacts_max; $i++)
						{
							$key = 'phone' . ($i + 1);
							if(array_key_exists($i, $phone))
								$acc_arr[$account_fields[$key]] = $phone[$i];
						}

						$email = explode(';', $account->email);

						for ($i = 0; $i<$contacts_max; $i++)
						{
							$key = 'email' . ($i + 1);
							if(array_key_exists($i, $email))
								$acc_arr[$account_fields[$key]] = $email[$i];
						}

						$accounts_create_vtiger[] = $acc_arr;
					}

					if (count($accounts_create_vtiger) > $chunk_size)
					{
						$create_arrays = array_chunk($accounts_create_vtiger, $chunk_size);

						foreach ($create_arrays as $create_array)
						{
							$records = $client->doCreateBulk($module_accounts, $create_array);

							if(is_array($records))
								foreach ($records as $record)
									if (array_key_exists($account_fields['id'], $record))
										$links[$record['id']] = $record[$account_fields['id']];
						}
					}
					else
					{
						$records = $client->doCreateBulk($module_accounts, $accounts_create_vtiger);

						//create array with links between freenetis ID and vtiger ID
						if(is_array($records))
							foreach ($records as $record)
								if (array_key_exists($account_fields['id'], $record))
									$links[$record['id']] = $record[$account_fields['id']];
					}
				}
			}
			else
				throw new Exception(__('Error - vtiger webservice is not responding'));

			// create new contacts
			// get user ids from vtiger
			$query = 'SELECT ' . $contact_fields['id'] . ' FROM ' . $module_contacts;
			$contacts_create_ids = array();

			$result = $client->doQueryNotLimited($query);

			if(is_array($result))
			{
				$vtiger_ids = array();

				foreach ($result as $value) {
					$vtiger_ids[] = $value[$contact_fields['id']];
				}

				//get member ids from freenetis
				$result = $user_model->select_list('id');
				$freenetis_ids = array();

				foreach ($result as $key => $value)
					$freenetis_ids[] = $key;

				// ids of users that need to be created
				$contacts_create_ids = array_unique(array_filter(array_diff($freenetis_ids, $vtiger_ids)));

				//if there are users to be created
				if(!empty($contacts_create_ids))
				{
					$contacts_create = $user_model->get_users_to_sync_vtiger($contacts_create_ids, true);

					$contacts_create_vtiger = array();

					foreach ($contacts_create as $contact)
					{
						$con_arr = array();
						$con_arr[$contact_fields['id']] = $contact->id;
						$con_arr[$contact_fields['name']] = $contact->name;
						$con_arr[$contact_fields['middle_name']] = $contact->middle_name;
						$con_arr[$contact_fields['surname']] = $contact->surname;
						$con_arr[$contact_fields['pre_title']] = $contact->pre_title;
						$con_arr[$contact_fields['post_title']] = $contact->post_title;
						$con_arr[$contact_fields['birthday']] = $contact->birthday;
						$con_arr[$contact_fields['comment']] = $contact->comment;
						$con_arr[$contact_fields['street']] = address::street_join($contact->street,
																					$contact->street_number);
						$con_arr[$contact_fields['town']] = $contact->town;
						$con_arr[$contact_fields['zip_code']] = $contact->zip_code;
						$con_arr[$contact_fields['country']] = $contact->country_name;
						$con_arr[$contact_fields['do_not_call']] = false;
						$con_arr[$contact_fields['do_not_send_emails']] = false;
						$con_arr[$contact_fields['notify_owner']] = true;

						// try to link member and user record
						$key = array_search($contact->member_id, $links);
						if($key != false)
							$con_arr[$contact_fields['member_id']] = $key;
						else
						{
							//refresh links from vtiger
							$query = 'SELECT id,' . $account_fields['id'] .
										' FROM ' . $module_accounts;

							$result = $client->doQueryNotLimited($query);

							if(is_array($result))
							{
								$links = array();

								foreach ($result as $value)
									$links[$value['id']] = $value[$account_fields['id']];

								$key = array_search($contact->member_id, $links);

								if($key != false)
									$con_arr[$contact_fields['member_id']] = $key;
							}
						}

						$phone = explode(';', $contact->phone);

						for ($i = 0; $i<$contacts_max; $i++)
						{
							$key = 'phone' . ($i + 1);
							if(array_key_exists($i, $phone))
								$con_arr[$contact_fields[$key]] = $phone[$i];
						}

						$email = explode(';', $contact->email);

						for ($i = 0; $i<$contacts_max; $i++)
						{
							$key = 'email' . ($i + 1);
							if(array_key_exists($i, $email))
								$con_arr[$contact_fields[$key]] = $email[$i];
						}

						$contacts_create_vtiger[] = $con_arr;
					}

					if (count($contacts_create_vtiger) > $chunk_size)
					{
						$create_arrays = array_chunk($contacts_create_vtiger, $chunk_size);

						foreach ($create_arrays as $create_array)
							$records = $client->doCreateBulk($module_contacts, $create_array);
					}
					else
					{
						$records = $client->doCreateBulk($module_contacts, $contacts_create_vtiger);
					}
				}
			}
			else
				throw new Exception(__('Error - vtiger webservice is not responding'));

			// delete users
			$contacts_delete_ids = array_unique(array_filter(array_diff($vtiger_ids, $freenetis_ids)));

			if (!empty($contacts_delete_ids))
			{
				$query = 'SELECT id FROM ' . $module_contacts . ' WHERE ' .
							$contact_fields['id'] . ' IN (' .
							implode(',', $contacts_delete_ids) . ')';

				$results = $client->doQueryNotLimited($query);

				if(is_array($results))
					foreach ($results as $result)
						$client->doDelete($result['id']);
			}

			// update accounts
			$accounts_update = $member_model->get_members_to_sync_vtiger($accounts_create_ids, false);

			if($accounts_update->count() != 0)
			{
				$query = 'SELECT * FROM ' . $module_accounts;

				$results = $client->doQueryNotLimited($query);

				if(is_array($results))
				{
					$accounts_update_vtiger = array();

					// "NOT IN" statement not working in vtiger ws query
					foreach ($results as $result)
						if (!in_array($result[$account_fields['id']], $accounts_create_ids))
							$accounts_update_vtiger[$result[$account_fields['id']]] = $result;

					$update = array();

					foreach ($accounts_update as $record)
					{
						$record_vtiger = $accounts_update_vtiger[$record->id];

						if ($record->name != $record_vtiger[$account_fields['name']])
							$record_vtiger[$account_fields['name']] = $record->name;

						if ($record->organization_identifier != $record_vtiger[$account_fields['organization_identifier']])
							$record_vtiger[$account_fields['organization_identifier']] = $record->organization_identifier;

						if ($record->entrance_date != $record_vtiger[$account_fields['entrance_date']] &&
								!(empty($record->entrance_date) && $record_vtiger[$account_fields['entrance_date']] != '1970-01-01'))
							$record_vtiger[$account_fields['entrance_date']] = $record->entrance_date;

						if ($record->variable_symbol != $record_vtiger[$account_fields['var_sym']])
							$record_vtiger[$account_fields['var_sym']] = $record->variable_symbol;

						if (Member_Model::get_type($record->type) != $record_vtiger[$account_fields['type']])
							$record_vtiger[$account_fields['type']] = Member_Model::get_type($record->type);

						$street = address::street_join($record->street, $record->street_number);

						if ($street != $record_vtiger[$account_fields['street']])
							$record_vtiger[$account_fields['street']] = $street;

						if ($record->town != $record_vtiger[$account_fields['town']])
							$record_vtiger[$account_fields['town']] = $record->town;

						if ($record->country_name != $record_vtiger[$account_fields['country']])
							$record_vtiger[$account_fields['country']] = $record->country_name;

						if ($record->zip_code != $record_vtiger[$account_fields['zip_code']])
							$record_vtiger[$account_fields['zip_code']] = $record->zip_code;

						if ($record->employees != $record_vtiger[$account_fields['employees']])
							$record_vtiger[$account_fields['employees']] = $record->employees;

						if ($record->comment != $record_vtiger[$account_fields['comment']])
							$record_vtiger[$account_fields['comment']] = $record->comment;

						// update contact information - phone
						$phone = explode(';', $record->phone);

						$phone_vtiger = array(
												$accounts_update_vtiger[$record->id][$account_fields['phone1']],
												$accounts_update_vtiger[$record->id][$account_fields['phone2']],
												$accounts_update_vtiger[$record->id][$account_fields['phone3']]
						);

						$phone_vtiger_orig = $phone_vtiger;

						$phone_vtiger = array_filter($phone_vtiger);

						$add_phone_nos = array_diff($phone, $phone_vtiger);
						$phone_diff = array_diff($phone_vtiger, $phone);

						if (!empty($phone_diff) || !empty($add_phone_nos))
						{
							if (!empty($phone_diff))
								foreach($phone_diff as $key => $value)
									unset($phone_vtiger[$key]);

							if (!empty($add_phone_nos) && (count($phone_vtiger) < $contacts_max))
								foreach($add_phone_nos as $phone_no)
									if (count($phone_vtiger) < $contacts_max)
										$phone_vtiger[] = $phone_no;

							$new_phone_nos = array_values(array_diff($phone_vtiger, array_filter($phone_vtiger_orig)));

							for ($i = 0; $i < $contacts_max; $i++)
							{
								if (!in_array($phone_vtiger_orig[$i], $phone_vtiger))
								{
									if (!empty($new_phone_nos))
									{
										$record_vtiger[$account_fields['phone'.($i+1)]] = $new_phone_nos[0];
										unset($new_phone_nos[0]);
										$new_phone_nos = array_values($new_phone_nos);
									}
									else
										$record_vtiger[$account_fields['phone'.($i+1)]] = '';
								}
							}
						}

						// update contact information - email
						$email = explode(';', $record->email);

						$email_vtiger = array(
												$accounts_update_vtiger[$record->id][$account_fields['email1']],
												$accounts_update_vtiger[$record->id][$account_fields['email2']],
												$accounts_update_vtiger[$record->id][$account_fields['email3']]
						);

						$email_vtiger_orig = $email_vtiger;

						$email_vtiger = array_filter($email_vtiger);

						$add_emails = array_diff($email, $email_vtiger);
						$email_diff = array_diff($email_vtiger, $email);

						if (!empty($email_diff) || !empty($add_emails))
						{
							if (!empty($email_diff))
								foreach($email_diff as $key => $value)
									unset($email_vtiger[$key]);

							if (!empty($add_emails) && (count($email_vtiger) < $contacts_max))
								foreach($add_emails as $emails)
									if (count($email_vtiger) < $contacts_max)
										$email_vtiger[] = $emails;

							$new_emails = array_values(array_diff($email_vtiger, $email_vtiger_orig));

							for ($i = 0; $i < $contacts_max; $i++)
							{
								if (!in_array($email_vtiger_orig[$i], $email_vtiger))
								{
									if (!empty($new_emails))
									{
										$record_vtiger[$account_fields['email'.($i+1)]] = $new_emails[0];
										unset($new_emails[0]);
										$new_emails = array_values($new_emails);
									}
									else
										$record_vtiger[$account_fields['email'.($i+1)]] = '';
								}
							}
						}

						// checks if original and updated records are different
						$update_diff = array_diff($record_vtiger, $accounts_update_vtiger[$record->id]);

						if (!empty($update_diff))
							$update[] = $record_vtiger;
					}

					if (count($update) > $chunk_size)
					{
						$create_arrays = array_chunk($update, $chunk_size);

						foreach ($create_arrays as $create_array)
							$client->doUpdateBulk($module_accounts, $create_array);
					}
					else
					{
						$client->doUpdateBulk($module_accounts, $update);
					}
				}
				else
					throw new Exception(__('Error - vtiger webservice is not responding'));
			}

			//update contacts
			$contacts_update = $user_model->get_users_to_sync_vtiger($contacts_create_ids, false);

			if ($contacts_update->count() != 0)
			{
				$query = 'SELECT * FROM ' . $module_contacts;

				$results = $client->doQueryNotLimited($query);

				if(is_array($results))
				{
					$contacts_update_vtiger = array();

					// "NOT IN" statement not working in vtiger ws query
					foreach ($results as $result)
						if (!in_array($result[$contact_fields['id']], $contacts_create_ids))
							$contacts_update_vtiger[$result[$contact_fields['id']]] = $result;

					$update = array();

					foreach ($contacts_update as $record)
					{
						$record_vtiger = $contacts_update_vtiger[$record->id];

						if ($record->name != $record_vtiger[$contact_fields['name']])
							$record_vtiger[$contact_fields['name']] = $record->name;

						if ($record->middle_name != $record_vtiger[$contact_fields['middle_name']])
							$record_vtiger[$contact_fields['middle_name']] = $record->middle_name;

						if ($record->surname != $record_vtiger[$contact_fields['surname']])
							$record_vtiger[$contact_fields['surname']] = $record->surname;

						if ($record->pre_title != $record_vtiger[$contact_fields['pre_title']])
							$record_vtiger[$contact_fields['pre_title']] = $record->pre_title;

						if ($record->post_title != $record_vtiger[$contact_fields['post_title']])
							$record_vtiger[$contact_fields['post_title']] = $record->post_title;

						if ($record->birthday != $record_vtiger[$contact_fields['birthday']] &&
								!(empty($record->birthday) && $record_vtiger[$contact_fields['birthday']] != '1970-01-01'))
							$record_vtiger[$contact_fields['birthday']] = $record->birthday;

						if ($record->comment != $record_vtiger[$contact_fields['comment']])
							$record_vtiger[$contact_fields['comment']] = $record->comment;

						$street = address::street_join($record->street, $record->street_number);

						if ($street != $record_vtiger[$contact_fields['street']])
							$record_vtiger[$contact_fields['street']] = $street;

						if ($record->town != $record_vtiger[$contact_fields['town']])
							$record_vtiger[$contact_fields['town']] = $record->town;

						if ($record->zip_code != $record_vtiger[$contact_fields['zip_code']])
							$record_vtiger[$contact_fields['zip_code']] = $record->zip_code;

						if ($record->country_name != $record_vtiger[$contact_fields['country']])
							$record_vtiger[$contact_fields['country']] = $record->country_name;

						if (isset($links[$record_vtiger[$contact_fields['member_id']]]) &&
							($record->member_id != $links[$record_vtiger[$contact_fields['member_id']]]))
						{
							$key = array_search ($record->member_id, $links);
							if($key != false)
								$record_vtiger[$contact_fields['member_id']] = $key;
						}

						//update contact information - phone
						$phone = explode(';', $record->phone);

						$phone_vtiger = array(
												$contacts_update_vtiger[$record->id][$contact_fields['phone1']],
												$contacts_update_vtiger[$record->id][$contact_fields['phone2']],
												$contacts_update_vtiger[$record->id][$contact_fields['phone3']]
						);

						$phone_vtiger_orig = $phone_vtiger;

						$phone_vtiger = array_filter($phone_vtiger);

						$add_phone_nos = array_diff($phone, $phone_vtiger);
						$phone_diff = array_diff($phone_vtiger, $phone);

						if (!empty($phone_diff) || !empty($add_phone_nos))
						{
							if (!empty($phone_diff))
								foreach($phone_diff as $key => $value)
									unset($phone_vtiger[$key]);

							if (!empty($add_phone_nos) && (count($phone_vtiger) < $contacts_max))
								foreach($add_phone_nos as $phone_no)
									if (count($phone_vtiger) < $contacts_max)
										$phone_vtiger[] = $phone_no;

							$new_phone_nos = array_values(array_diff($phone_vtiger, array_filter($phone_vtiger_orig)));

							for ($i = 0; $i < $contacts_max; $i++)
							{
								if (!in_array($phone_vtiger_orig[$i], $phone_vtiger))
								{
									if (!empty($new_phone_nos))
									{
										$record_vtiger[$contact_fields['phone'.($i+1)]] = $new_phone_nos[0];
										unset($new_phone_nos[0]);
										$new_phone_nos = array_values($new_phone_nos);
									}
									else
										$record_vtiger[$contact_fields['phone'.($i+1)]] = '';
								}
							}
						}

						//update contact information - email
						$email = explode(';', $record->email);

						$email_vtiger = array(
												$contacts_update_vtiger[$record->id][$contact_fields['email1']],
												$contacts_update_vtiger[$record->id][$contact_fields['email2']],
												$contacts_update_vtiger[$record->id][$contact_fields['email3']]
						);

						$email_vtiger_orig = $email_vtiger;

						$email_vtiger = array_filter($email_vtiger);

						$add_emails = array_diff($email, $email_vtiger);
						$email_diff = array_diff($email_vtiger, $email);

						if (!empty($email_diff) || !empty($add_emails))
						{
							if (!empty($email_diff))
								foreach($email_diff as $key => $value)
									unset($email_vtiger[$key]);

							if (!empty($add_emails) && (count($email_vtiger) < $contacts_max))
								foreach($add_emails as $emails)
									if (count($email_vtiger) < $contacts_max)
										$email_vtiger[] = $emails;

							$new_emails = array_values(array_diff($email_vtiger, $email_vtiger_orig));

							for ($i = 0; $i < $contacts_max; $i++)
							{
								if (!in_array($email_vtiger_orig[$i], $email_vtiger))
								{
									if (!empty($new_emails))
									{
										$record_vtiger[$contact_fields['email'.($i+1)]] = $new_emails[0];
										unset($new_emails[0]);
										$new_emails = array_values($new_emails);
									}
									else
										$record_vtiger[$contact_fields['email'.($i+1)]] = '';
								}
							}
						}

						// checks if original and updated records are different
						$update_diff = array_diff($record_vtiger, $contacts_update_vtiger[$record->id]);

						if (!empty($update_diff))
							$update[] = $record_vtiger;
					}

					if (count($update) > $chunk_size)
					{
						$create_arrays = array_chunk($update, $chunk_size);

						foreach ($create_arrays as $create_array)
							$client->doUpdateBulk($module_contacts, $create_array);
					}
					else
					{
						$client->doUpdateBulk($module_contacts, $update);
					}
				}
				else
					throw new Exception(__('Error - vtiger webservice is not responding'));
			}
		}
		else
		{
			//login failed
			throw new Exception(__('Connection to vtiger server has failed'));
		}
	}

	/**
	 * Method used for popup filtering
	 *
	 * @author Michal Kliment
	 */
	public function filter()
	{
		// access rights
		if (!$this->acl_check_view(get_class($this), 'members'))
			Controller::error(ACCESS);

		// create filter form
		$filter_form = self::create_filter_form();

		// filter form is submited => print only result in JSON format
		if (!$filter_form->is_first_load())
		{
			$filter_sql = $filter_form->as_sql();

			$member_model = new Member_Model();

			// counts all members
			$total_members = $member_model->count_all_members($filter_sql);

			// returns all members
			$members = $member_model->get_all_members(
					0, $total_members, 'surname', 'asc',
					$filter_sql
			);

			$data = array();

			// transform members from objects to array
			$x = 0;
			foreach ($members as $member)
			{
				$data[$x++] = array
				(
					'id' => $member->id,
					'name' => $member->surname.' '.$member->firstname.' (ID '.$member->id.')'
				);
			}

			// print array with members in JSON
			die(json_encode($data));
		}
		// filter form is not submited => print only form
		else
		{
			$title = __('Filter members');

			$view = new View('main');
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $filter_form;
			$view->render(TRUE);
		}
	}

	public function export ($member_id = NULL)
	{
		// member is set
		if ($member_id)
		{
			// bad parameter
			if (!is_numeric($member_id))
				Controller::warning(PARAMETER);

			$member = new Member_Model($member_id);

			// record doesn't exist
			if (!$member->id)
				Controller::error(RECORD);

			// access control
			if (!$this->acl_check_view(
				'Members_Controller',
				'members',
				$member->id
			))
			{
				Controller::error(ACCESS);
			}
		}
		else
		{
			// access control
			if (!$this->acl_check_view('Members_Controller', 'members'))
				Controller::error(ACCESS);
		}

		$form = new Forge();

		$form->set_attr('class', 'form nopopup');

		$formats = array
		(
			NULL => '----- ' . __('Select format') . ' -----',
		);

		if (!$member_id)
		{
			$formats['csvutf8'] = 'CSV UTF-8';
			$formats['csvwindows1250'] = 'CSV WINDOWS-1250';
		}

		$formats['pxml'] = 'Pohoda XML';
		$formats['vcard40'] = 'vCard 4.0';
		$formats['vcard21'] = 'vCard 2.1';

		$form->dropdown('format')
			->options($formats)
			->class('combobox');

		$form->submit('Send');

		if ($form->validate())
		{
			$form_data = $form->as_array();

			switch ($form_data['format'])
			{
				case 'csvutf8':
				case 'csvwindows1250':
					$encodings = array
					(
						'csvutf8'			=> 'utf-8',
						'csvwindows1250'	=> 'windows-1250',
					);

					url::redirect(
						url_lang::base() .
						'export/csv/members/' .
						$encodings[$form_data['format']] .
						server::query_string()
					);
					break;

				case 'vcard40':
				case 'vcard21':
					$export = $member_id ? $member_id : 'members';

					url::redirect(
						url_lang::base() .
						'export/vcard/' . $export . '/' .
						$form_data['format'] .
						server::query_string()
					);
					break;

				case 'pxml':
					url::redirect(
						url_lang::base() .
						'export/member_pxml/' .
						$member_id .
						server::query_string()
					);
					break;
			}
		}
		else
		{
			$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members', $this->acl_check_view(
					'Members_Controller', 'members')
				);

			if ($member_id)
			{
				$breadcrumbs->link(
					'members/show/' . $member_id,
					$member,
					$this->acl_check_view(
						'Members_Controller', 'members', $member_id
				));

				$title = __('Export member');
			}
			else
			{
				$title = __('Export members');
			}

			$breadcrumbs->text('Export');

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs;
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}

        
        public function import_api()
        {
                // Import form
                $form_import = new Forge();
                
                $form_import->group('Import member');
                
                $form_import->input('import_id')
                        ->label('Member id')
                        ->rules('required|valid_numeric');
                
                $form_import->submit(__('Load info'));
                
                if($form_import->validate())
                {
                        $form_data = $form_import->as_array();
                        $this->redirect('members/add/' . $form_data['import_id']);
                }
                else
                {
                        $breadcrumbs = breadcrumbs::add()
                                    ->link('members/show_all', 'Members', $this->acl_check_view(
                                            'Members_Controller', 'members')
                                    );

                        $title = __('Import member');

                        $breadcrumbs->text('Import via REST API');

                        $view = new View('main');
                        $view->breadcrumbs = $breadcrumbs;
                        $view->title = $title;
                        $view->content = new View('form');
                        $view->content->headline = $title;
                        $view->content->form = $form_import;
                        $view->render(TRUE);
                }
        }
        
        
	public function import_file()
	{
		$formats_struct = array
		(
			'freenetis' => array
			(
				'id'                => 'id',
				'name'              => 'member_name',
				'ico'               => 'ICO',
				'dic'               => 'DIC',
				'comment'           => 'comment',
				'country'           => 'state',
				'town'              => 'town',
				'quarter'           => 'quarter',
				'zip_code'          => 'zip_code',
				'street'            => 'street',
				'street_num'        => 'street_num',
				'email'             => 'email',
				'phone'             => 'phone',
				'country_dom'       => 'state_dom',     
				'town_dom'          => 'town_dom',
				'quarter_dom'       => 'quarter_dom',
				'zip_code_dom'      => 'zip_code_dom',
				'street_dom'        => 'street_dom',
				'street_num_dom'    => 'street_num_dom',
				'name_user'         => 'u.name',
				'surname_user'      => 'u.surname',
				'pretitle'          => 'pretitle',
				'posttitle'         => 'posttitle',
				'birth'             => 'birth',
				'login'             => 'login',
				'password'          => 'password',
				'comment_user'      => 'u.comment',
				'app_pass'          => 'app_pass',
				'subnet_type'       => 'subnet'
			)
		);
		
		$allowed_subnets = array('WIFI', 'OPT');
            
		$form = new Forge();

		$form->set_attr('class', 'form nopopup');

		$formats = array
		(
			NULL => '----- ' . __('Select format') . ' -----',
		);

		$formats['freenetis'] = 'Freenetis';

		$form->dropdown('format')
			->options($formats)
            ->rules('required')
			->class('combobox');
                
		$form->upload('file')
					->rules('required');

		$form->submit('Send');

		if ($form->validate())
		{
			$form_data = $form->as_array(FALSE);

			if ($form_data['format'] == 'freenetis')
			{
				$columns_template = $formats_struct['freenetis'];
                                
				$member = new Member_Model();
				$address_point = new Address_point_Model();
				$mem_domicile = new Members_domicile_Model();
				$user = new User_Model();
				$contact = new Contact_Model();
				
				$member->transaction_start();
				
				try
				{
					$data = explode(
							"\r\n",
							file_get_contents($form_data['file'])
					);
					
					$columns = explode(";", array_shift($data));
					
					$columns = array_map(
									"trim",
									$columns,
									array_fill(0, count($columns), '"')
							);
					
					$columns_inxs = array();
					$total_imported = 0;
					
					foreach($columns_template as $key => $col_name)
					{
						if(($index = array_search($col_name,$columns)) === false)
						{
								throw new Exception(__('Column "%s" was not found.', array($col_name)));
						}

						$columns_inxs[$key] = $index;
					}
															
					foreach($data as $row)
					{                                            
						$values = explode(';', $row);
						
						//Empty rows
						if(count($values) < 2)
								continue;
						
						//Getting data
						$mem_data = array
						(
							'import_id' => $values[$columns_inxs['id']],
							'name'  => $values[$columns_inxs['name']],
							'ico'  => $values[$columns_inxs['ico']],
							'dic'  => $values[$columns_inxs['dic']],
							'comment'  => $values[$columns_inxs['comment']],
							'country'  => $values[$columns_inxs['country']],
							'town'  => $values[$columns_inxs['town']],
							'zip_code'  => $values[$columns_inxs['zip_code']],
							'quarter'  => $values[$columns_inxs['quarter']],
							'street'  => $values[$columns_inxs['street']],
							'street_num'  => $values[$columns_inxs['street_num']],
							'town_dom'  => $values[$columns_inxs['town_dom']],
							'country_dom'  => $values[$columns_inxs['country_dom']],
							'quarter_dom'  => $values[$columns_inxs['quarter_dom']],
							'zip_code_dom'  => $values[$columns_inxs['zip_code_dom']],
							'street_dom'  => $values[$columns_inxs['street_dom']],
							'street_num_dom'  => $values[$columns_inxs['street_num_dom']]
						);
						
						$user_data = array
						(
							'name'  => $values[$columns_inxs['name_user']],
							'surname'  => $values[$columns_inxs['surname_user']],
							'pretitle'  => $values[$columns_inxs['pretitle']],
							'posttitle'  => $values[$columns_inxs['posttitle']],
							'birth'  => $values[$columns_inxs['birth']],
							'login'  => $values[$columns_inxs['login']],
							'password'  => $values[$columns_inxs['password']],
							'comment'  => $values[$columns_inxs['comment_user']],
							'app_pass'  => $values[$columns_inxs['app_pass']]
						);
						
						$mem_data = array_map('trim', $mem_data);
						$user_data = array_map('trim', $user_data);
						
						//Check transaction validity
						if($mem_data['town'] == '' || $mem_data['quarter'] == '')
						{
							if($mem_data['town_dom'] != '' && $mem_data['quarter_dom'] != '' &&
									$mem_data['street_num_dom'] != '')
							{
									$mem_data['town'] = $mem_data['town_dom'];
									$mem_data['quarter'] = $mem_data['quarter_dom'];
									$mem_data['street_num'] = $mem_data['street_num_dom'];
							}
							else
							{
								throw new Exception(__("Address point on line %s has wrong format.", array($total_imported)));
							}
						}
						
						if($mem_data['street_num_dom'] == '')
						{
							$mem_data['street_num_dom'] = NULL;
						}
						
						$emails = explode('|', $values[$columns_inxs['email']]);
						$phones = explode('|', $values[$columns_inxs['phone']]);
						
						//Proccess emails
						foreach($emails as $key => $email)
						{
							if(trim($email) == '')
							{
								unset($emails[$key]);
								continue;
							}
							
							$emails[$key] = trim($email);
						}
						
						//Proccess phones
						foreach($phones as $key => $phone)
						{
							if(trim($phone) == ''){
								unset($phones[$key]);
								continue;
							}
							
							$phones[$key] = trim($phone);  
						}
						
						$subnet = trim(strtoupper($values[$columns_inxs['subnet_type']]));
						
						if(!in_array($subnet, $allowed_subnets))
						{       
							$err = __('Subnet %s on line %s was not recognized.', array($subnet, $total_imported));
							$err .= '<br/>' . __('Allowed subnets') . ':';
							
							foreach($allowed_subnets as $subnet)
								$err .= '<br/>' . $subnet;
							
							throw new Exception($err);
						}
						
						//----- Save data -----//
						$member->clear();
						$address_point->clear();
						
						//Find or save new member address point
						$address_point_id = $address_point->find_address_point(
							$mem_data['town'], 
							$mem_data['quarter'], 
							$mem_data['zip_code'] , 
							$mem_data['street'], 
							$mem_data['street_num'],
							$mem_data['country']);
						
						
						$member->address_point_id = $address_point_id;
						$member->import_id = $mem_data['import_id'];
						$member->sequence_id = 2;
						$member->order_number = NULL;
						$member->user_id = 1;
						$member->registration = 0;
						$member->name = $mem_data['name'];
						$member->type = Member_Model::TYPE_WAITING;
						$member->organization_identifier = $mem_data['ico'];
						$member->vat_organization_identifier = $mem_data['dic'];
						$member->identity_card_number = '';
						$member->birth_certificate_number = '';
						$member->entrance_date = date('Y-m-d');
						$member->comment = $mem_data['comment'];
						
						$member->save_throwable();
						
						$member->remote_access_hash = security::generate_member_access_hash($member->id);
						
						$member->save_throwable();
						
						//Save domicile address if exists
						if($mem_data['town_dom'] != '' && $mem_data['quarter_dom'] != '' &&
								$mem_data['street_num_dom'] != '')
						{
							$address_point_id = $address_point->find_address_point(
											$mem_data['town_dom'], 
											$mem_data['quarter_dom'], 
											$mem_data['zip_code_dom'] , 
											$mem_data['street_dom'], 
											$mem_data['street_num_dom'],
											$mem_data['country_dom']
									);
							
							$mem_domicile->clear();
							$mem_domicile->address_point_id = $address_point_id;
							$mem_domicile->member_id = $member->id;
							
							$mem_domicile->save_throwable();
						}
						
						//Save user
						
						$user->clear();
						$user->member_id = $member->id;
						$user->login = $user_data['login'];
						$user->password = $user_data['password'];
						$user->name = $user_data['name'];
						$user->middle_name = '';
						$user->surname = $user_data['surname'];
						$user->pre_title = $user_data['pretitle'];
						$user->post_title = $user_data['posttitle'];
						$user->birthday = date("Y-m-d", strtotime($user_data['birth']));
						$user->type = User_Model::MAIN_USER;
						$user->comment = $user_data['comment'];
						$user->application_password = $user_data['app_pass'];
						
						$user->save_throwable();
						
						$contact = new Contact_Model();
						
						//Adding contact informations
						foreach($emails as $email)
						{       
							$contact->clear();
							
							//Exists yet?
							$e = $contact->where(array
								(
									'value' => $email,
									'type'  => Contact_Model::TYPE_EMAIL
								))
								->find();
							
							if(!$e->id)
							{
								$contact = new Contact_Model();
								$contact->type = Contact_Model::TYPE_EMAIL;
								$contact->value = $email;
							}                                           
							
							$contact->save_throwable();
							
							$contact->add($user);
							
							$contact->save_throwable();
						}
						
						foreach($phones as $phone)
						{
							$contact->clear();
							
							//Exists yet?
							$e = $contact->where(array
								(
									'value' => $email,
									'type'  => Contact_Model::TYPE_PHONE
								))
								->find();
							
							if(!$e->id)
							{
								$contact = new Contact_Model();
								$contact->type = Contact_Model::TYPE_PHONE;
								$contact->value = $phone;
							}
							
							$contact->save_throwable();
							
							$contact->add($user);
							
							$country = new Country_Model(Settings::get('default_country'));
							$contact->add($country);
							
							$contact->save_throwable();
						}
						
						
						//Creating deafult fee
						$member_fee = new Members_fee_Model();
						
						if($subnet == 'WIFI')
						{
							$fee = ORM::factory('fee')->where('special_type_id', Fee_Model::MINIWIFI)->find();
						}
						elseif($subnet == 'OPT')
						{
							$fee = ORM::factory('fee')->where('special_type_id', Fee_Model::MINIOPT)->find();
						}

						if(!$fee->id)
						{
							throw new Exception(__('Fee for subnet %s was not found.', array($subnet)));
						}

						$member_fee->fee_id = $fee->id;
						$member_fee->member_id = $member->id;
						$member_fee->contract_id = NULL;
						$member_fee->account_assignment_id = $fee->default_account_assignment_id;
						$member_fee->order_id = $fee->default_order_id;
						$member_fee->speed_class_id = $fee->default_speed_class_id;
						$member_fee->amount = $fee->default_amount;
						$member_fee->invoicing = 1;
						$member_fee->invoicing_auto = 1;
						$member_fee->invoicing_period = $fee->default_invoicing_period;
						$member_fee->invoicing_type = $fee->default_invoicing_type;
						
						$member_fee->save_throwable();
						
						$total_imported++;
					}
						
					status::success(__('Members (%s) were succesfully imported.', array($total_imported)));
					
					$member->transaction_commit();
									
				} catch (Exception $ex) {
					status::error($ex->getMessage());
					$member->transaction_rollback();
				}
					
				$this->redirect('show_all');
			}
		}
		else
		{
			$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members', $this->acl_check_view(
					'Members_Controller', 'members')
				);
                        
                        $title = __('Import members');

			$breadcrumbs->text('Import');

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs;
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}
        
        
	/**
	 * Check validity of variable symbol
	 *
	 * @param object $input
	 */
	public function valid_variable_symbol($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$symbol_id = ORM::factory('symbol')
			->get_symbol_id(trim($input->value), Symbol_Model::TYPE_VARIABLE);

		if ($symbol_id)
		{
			$input->add_error('required', __(
				'Symbol already exists in database.'
			));
		}
	}

	/**
	 * Check validity of specific symbol
	 *
	 * @param object $input
	 */
	public function valid_specific_symbol($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}

		$symbol_id = ORM::factory('symbol')
			->get_symbol_id(trim($input->value), Symbol_Model::TYPE_SPECIFIC);

		if ($symbol_id)
		{
			$input->add_error('required', __(
				'Symbol already exists in database.'
			));
		}
	}
}
