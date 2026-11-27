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
 * Controller performs action for monitoring of devices
 * 
 * PHP8.1-tested
 * 
 * @package Controller
 */
class Monitoring_Controller extends Controller
{
	/**
	 * Only enable if notification enabled
	 */
	public function __construct()
	{
		parent::__construct();
		
	    if (!module::e('monitoring'))
			self::error(ACCESS);
	}
	
	/**
	 * Index method - only redirect to list of all monitored hosts
	 * 
	 * @author Michal Kliment 
	 */
	public function index()
	{
		$this->redirect('show_all');
	}
	
	/**
	 * Shows all monitored hosts
	 * 
	 * @author Michal Kliment
	 * @param string $group_by 
	 */
	public function show_all($group_by = '')
	{	
		// access control
		if (!$this->acl_check_view('Monitoring_Controller', 'monitoring'))
		{
			Controller::error (ACCESS);
		}
		
		// definition options for group by
		$group_by_options = array
		(
			'all' => 'all devices',
			'member_id' => 'member_name',
			'type' => 'type_name',
			'state' => 'state_name',
			'town_id' => 'town_name',
			'address_point_id' => 'address_point_name',
		);
		
		$monitor_host_model = new Monitor_host_Model();
		
		$form = new Forge();
		
		$group_by_options_values = array
		(
			'all'				=> __('All devices'),
			'member_id'			=> __('Member'),
			'state'				=> __('State'),
			'type'				=> __('Type'),
			'town_id'			=> __('Town'),
			'address_point_id'	=> __('Address point')
		);
		
		$user_model = new User_Model($this->user_id);
		$group_by_setting = $user_model->get_user_setting(User_Model::SETTINGS_MONITORING_GROUP_BY);
		
		// empty value in users settings
		if (!empty($group_by_setting))
		{
			// use database settings if not set explicitly
			if (empty($group_by))
			{
				$group_by = $group_by_setting;
			}
		}
		// empty value in users settings
		else
		{
			$group_by = 'all';
		}
		
		// update database settings
		if ($group_by != $group_by_setting)
		{
			$user_model->set_user_setting(User_Model::SETTINGS_MONITORING_GROUP_BY, $group_by);
		}
		
		$form->dropdown('group_by')
			->options($group_by_options_values)
			->selected($group_by)
			->submit_on_change();
		
		$form->submit('Group by');
		
		// redirect to this method group by option
		if ($form->validate() &&  $form->group_by->value)
		{
			$this->dialog_redirect_json_aware(
				'monitoring/show_all/'.$form->group_by->value
			);
		}
		
		// default group by option
		if (!isset($group_by_options[$group_by]))
		{
			$group_by = 'all';
		}
		
		// filter
		$filter_form = new Filter_form('mh');
		
		$filter_form->add('device_name');
		
		$filter_form->add('member_name')
			->callback('json/member_name');
		
		$filter_form->add('state')
			->type('select')
			->values(array
			(
				Monitor_host_Model::STATE_UP => __('Online'),
				Monitor_host_Model::STATE_DOWN => __('Offline'),
			));
		
		$filter_form->add('town')
			->type('combo')
			->callback('json/town_name');
		
		$filter_form->add('street')
			->type('combo')
			->callback('json/street_name');
		
		$filter_form->add('type')
			->type('select')
			->values(
				ORM::factory('enum_type')
					->get_values(Enum_type_Model::DEVICE_TYPE_ID)
			);
		
		$filter_form->add('ip_address')
			->type('network_address')
			->class(array
			(
				Filter_form::OPER_IS => 'ip_address',
				Filter_form::OPER_IS_NOT => 'ip_address',
				Filter_form::OPER_NETWORK_IS_IN => 'cidr',
				Filter_form::OPER_NETWORK_IS_NOT_IN => 'cidr',
			));
		
		$hosts = $monitor_host_model->get_all_monitored_hosts('state_changed_date', $filter_form->as_sql());
			
		$devices = array();
		$labels = array();
		
		// divides hosts to groups
		foreach ($hosts as $host)
		{	
			$index = isset($host->$group_by) ? $host->$group_by : $group_by;
			
			if (!isset($devices[$index]))
				$devices[$index] = array();
			
			$devices[$index][] = $host;

			if (isset($host->{$group_by_options[$group_by]}))
				$labels[$index] = $host->{$group_by_options[$group_by]};
		}
		
		$grids = array();
		foreach (array_keys($devices) as $group)
		{
			// for each group  create own grid
			
			$grids[$group] = new Grid('', null, array
			(
				'use_paginator'	   			=> false,
				'use_selector'	   			=> false
			));
			
			$grids[$group]->form_field('host_id')
					->label('')
					->order(false)
					->type('checkbox');
			
			$grids[$group]->link_field('device_id')
					->link('devices/show', 'device_name')
					->label('Device name');
			
			$grids[$group]->callback_field('member_id')
					->callback('callback::member_field')
					->label('Member');
			
			$grids[$group]->callback_field('ip_address')
					->callback('callback::ip_address_field');
			
			$grids[$group]->callback_field('state')
					->callback('callback::monitor_state_field')
					->class('center')
					->order(false);
			
			$grids[$group]->callback_field('state_changed_date')
					->callback('callback::datetime_diff', 'short')
					->label('Uptime / Downtime')
					->class('center')
					->order(false);
			
			$grids[$group]->callback_field('state_changed_date')
					->class('center');
			
			$actions = $grids[$group]->grouped_action_field()
					->class('center');
	
			$actions->add_action('id')
					->icon_action('delete')
					->url('monitoring/delete')
					->label('Remove device from monitoring')
					->class('delete_link');
					
			$grids[$group]->mobile_layout(array
			(
				'title'		=> 'device_id',
				'badges'	=> array('state'),
				'meta'		=> array('state_changed_date', 'ip_address')
			));

			$grids[$group]->datasource($devices[$group]);

			// The new frontend ticks rows in the grid itself and acts on the
			// selection; the checkbox column and the submit button below are
			// how the old view does the same thing, and both stay.
			$grids[$group]->selectable();
			$grids[$group]->add_bulk_action(
					'monitoring/bulk_delete',
					'Remove devices from monitoring',
					array('class' => 'delete_link')
			);
			
			// adds extra buttons
			$grids[$group]->form_extra_buttons = array
			(
				form::checkbox('grid-'.$group.'-mark_all', 'on', FALSE, 'class="checkbox mark_all"') .
				form::label('mark_all', __('Mark all'), 'class="mark_all_label"')
			);
			$grids[$group]->form_submit_value = __('Delete');
		}
		
		// deleting hosts from  monitoring
		if ($_POST && isset($_POST['host_id']))
		{
			$result = $monitor_host_model->delete_hosts(array_keys($_POST['host_id']), 'id');
			status::success('Monitoring has been successfully deactivated.');
			
			$this->redirect(Path::instance()->previous());
		}

		$title = __('Monitoring');
		
		$count_down_devices = ORM::factory('preprocessor')->count_off_down_devices();
		
		if ($count_down_devices > 0)
		{
			$title .= " ($count_down_devices)";
		}
		
		$view = new View('main');
		$view->title = $title;
		$view->content = new View('monitoring/show_all');
		$view->content->form = $form;
		$view->content->filter_form = $filter_form;
		$view->content->tables = $grids;
		$view->content->labels = $labels;
		$view->content->headline = $title;
		$view->content->title = $title;
		// views/js/monitoring_show_all.php reloads the window every minute:
		// a monitoring board nobody is typing into is worth nothing once it
		// is stale.
		$view->content->auto_refresh = 60;

		$state_counts = $monitor_host_model->count_hosts_by_state();

		$view->content->summary = array
		(
			'online'	=> $state_counts[Monitor_host_Model::STATE_UP],
			'offline'	=> $state_counts[Monitor_host_Model::STATE_DOWN],
			'unknown'	=> $state_counts[Monitor_host_Model::STATE_UNKNOWN],
			'total'		=> array_sum($state_counts)
		);

		$last_check = Settings::get('monitoring_state');
		$seconds_ago = $last_check ? time() - strtotime($last_check) : NULL;

		$view->content->monitoring_state = array
		(
			'last_check'	=> $last_check ? $last_check : NULL,
			'seconds_ago'	=> $seconds_ago,
			'active'		=> $seconds_ago !== NULL &&
					$seconds_ago < Settings::get('module_status_timeout') * 60
		);
		$view->render(TRUE);
	}
	
	/**
	 * Removes every host ticked in the new frontend's grid from monitoring.
	 *
	 * The same thing the checkbox column and the Delete button underneath do
	 * in the old view, which posts them as host_id[<id>]; those stay. A host
	 * the user may not remove is skipped rather than refused, the way the
	 * other bulk actions treat a row that is not theirs.
	 */
	public function bulk_delete()
	{
		$ids = (isset($_GET['ids']) && is_array($_GET['ids']))
				? $_GET['ids'] : array();
		$deletable = array();

		foreach ($ids as $id)
		{
			$monitor_host = new Monitor_host_Model((int) $id);

			if ($monitor_host->id && $this->acl_check_delete(
					'Monitoring_Controller', 'monitoring',
					$monitor_host->device->user->member_id))
			{
				$deletable[] = $monitor_host->id;
			}
		}

		if (count($deletable))
		{
			$monitor_host_model = new Monitor_host_Model();
			$monitor_host_model->delete_hosts($deletable, 'id');
			status::success('Monitoring has been successfully deactivated.');
		}

		$this->redirect_json_aware('monitoring/show_all');
	}

	/**
	 * Deletes host from monitoring
	 * 
	 * @author Michal Kliment
	 * @param type $monitor_host_id 
	 */
	public function delete($monitor_host_id = NULL)
	{
		// bad parameter
		if (!$monitor_host_id || !is_numeric($monitor_host_id))
			Controller::warning(PARAMETER);
		
		$monitor_host = new Monitor_host_Model($monitor_host_id);
		
		// record doesn't exist
		if (!$monitor_host->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_delete('Monitoring_Controller', 'monitoring',
			$monitor_host->device->user->member_id))
		{
			Controller::error(ACCESS);
		}
		
		// do everything in transaction
		try
		{
			$monitor_host->transaction_start();

			$monitor_host->delete_throwable();

			$monitor_host->transaction_commit();
			status::success('Monitoring has been successfully deactivated.');
		}
		catch(Exception $e)
		{
			$monitor_host->transaction_rollback();
			Log::add_exception($e);
			status::error('Error - Cannot update monitoring.', $e);
		}

		$this->redirect(Path::instance()->previous());
	}
	/**
	 * Function for enable monitoring on device
	 * @param type $device_id
	 * 
	 * @author Filip Miskarik
	 */
	public function enable_monitoring($device_id = NULL)
	{
		// bad parameter
		if (!$device_id || !is_numeric($device_id))
		{
			Controller::warning (PARAMETER);
		}

		$device = new Device_Model($device_id);

		// record doesn't exist
		if (!$device->id)
		{
			Controller::error (RECORD);
		}

		$device_ids = array($device->id);

		$monitor_host = new Monitor_host_Model();
		
		try
		{
			$monitor_host->transaction_start();
			
			$device_ids = array_diff(
				$device_ids,
				arr::from_objects(
					$monitor_host->get_all_monitored_hosts(),
					'device_id'
				)
			);
			
			$monitor_host->insert_hosts($device_ids);
			status::success('Monitoring has been successfully activated.');
			
			$monitor_host->transaction_commit();
		} 
		catch (Exception $e) 
		{
			$monitor_host->transaction_rollback();
			Log::add_exception($e);
			status::error('Error - Cannot update monitoring.', $e);
		}
		
		$this->redirect(Path::instance()->previous());
	}
	
	/**
	 * Function disable monitoring on device
	 * @param type $device_id
	 * 
	 * @author Filip Miskarik
	 */
	public function disable_monitoring($device_id = NULL)
	{
		// bad parameter
		if (!$device_id || !is_numeric($device_id))
		{
			Controller::warning (PARAMETER);
		}

		$device = new Device_Model($device_id);

		// record doesn't exist
		if (!$device->id)
		{
			Controller::error (RECORD);
		}

		$device_ids = array($device->id);
		$monitor_host = new Monitor_host_Model();
		
		try
		{
			$monitor_host->transaction_start();
			
			$monitor_host->delete_hosts($device_ids);
			
			status::success('Monitoring has been successfully deactivated.');
			
			$monitor_host->transaction_commit();
		} 
		catch (Exception $e) 
		{
			$monitor_host->transaction_rollback();
			Log::add_exception($e);
			status::error('Error - Cannot update monitoring.', $e);
		}
		
		$this->redirect(Path::instance()->previous());
	}
}
