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
 * Controller performs actions over speed classes.
 * 
 * PHP8.1-tested
 *
 * @author Ondřej Fibich
 * @package Controller
 */
class Speed_classes_Controller extends Controller
{	
	/**
	 * Redirect to list of all speed classes
	 */
	public function index()
	{
		url::redirect('speed_classes/show_all');
	}
	
	/**
	 * Show all speedn classes
	 * 
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param string $page_word
	 * @param string $page 
	 */
	public function show_all()
	{
		// access
		if (!$this->acl_check_view('Speed_classes_Controller', 'speed_classes'))
			self::error(ACCESS);
		
		$speed_class_model = new Speed_class_Model();
		
		$speed_classes = $speed_class_model->get_all_speed_classes();
		
		$title = __('List of all speed classes');
		
		$grid = new Grid('speed_classes', null, array
		(
			'use_paginator'	   		=> false,
			'use_selector'	   		=> false,
		));
		
		if ($this->acl_check_new('Speed_classes_Controller', 'speed_classes'))
		{
			$grid->add_new_button(
					'speed_classes/add', 'Add new speed class',
					array('class' => 'popup_link')
			);
		}
		
		$grid->field('id')
				->label('ID');
		
		$grid->field('name');
		
		$grid->callback_field('ceil')
				->label('QoS ceil')
				->help(help::hint('qos_ceil'))
				->callback('callback::speed_class_ceil_field');
		
		$grid->callback_field('rate')
				->label('QoS rate')
				->help(help::hint('qos_rate'))
				->callback('callback::speed_class_rate_field');
		
		$actions = $grid->grouped_action_field();

		if ($this->acl_check_view('Speed_classes_Controller', 'speed_classes'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('speed_classes/show');
		}
		
		if ($this->acl_check_edit('Speed_classes_Controller', 'speed_classes'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('speed_classes/edit')
					->label('Delete')
					->class('popup_link');
		}
		
		if ($this->acl_check_delete('Speed_classes_Controller', 'speed_classes'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('speed_classes/delete')
					->label('Delete')
					->class('delete_link');
		}
		
		$grid->datasource($speed_classes);
		
		$view = new View('main');
		$view->breadcrumbs = breadcrumbs::add()->text( __('Speed classes'));
		$view->title = $title;
		$view->content = new View('show_all');
		$view->content->headline = $title;
		$view->content->table = $grid;
		$view->render(TRUE);
	}

	/**
	 * Shows speed class - hack for popup adding
	 * 
	 * @param integer $speed_class_id
	 */
	public function show($speed_class_id = NULL)
	{
		// access
		if (!$this->acl_check_view('Speed_classes_Controller', 'speed_classes'))
			self::error(ACCESS);

		// bad paremeter
		if (!$speed_class_id || !is_numeric($speed_class_id))
			Controller::warning (PARAMETER);
		
		$speed_class = new Speed_class_Model($speed_class_id);
		
		// record doesn't exis
		if (!$speed_class->id)
			Controller::error(RECORD);

		$title = __('Detail of speed class') . ' ' . $speed_class->name;

		$links = array();

		// access
		if ($this->acl_check_edit('Speed_classes_Controller', 'speed_classes'))
		{
			$links[] = html::anchor('speed_classes/edit/' . $speed_class_id, __('Edit'));
		}

		// access
		if ($this->acl_check_delete('Speed_classes_Controller', 'speed_classes'))
		{
			$links[] = html::anchor(
					'speed_classes/delete/' . $speed_class_id, __('Delete'),
					array('class' => 'delete_link')
			);
		}

		$breadcrumbs = breadcrumbs::add()
			->link('speed_classes/show_all', 'Speed classes')
			->text($speed_class->name);

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = $title;
		$view->content = new View('speed_classes/show');
		$view->content->headline = $title;
		$view->content->links = $links;
		$view->content->speed_class = $speed_class;
		$view->render(TRUE);
	}
	
	/**
	 * Adds new speed class
	 */
	public function add()
	{
		// access
		if (!$this->acl_check_new('Speed_classes_Controller', 'speed_classes'))
			self::error(ACCESS);
		
		// form
		$form = new Forge();

		$group_basic = $form->group('Basic information');

		$group_basic->input('name')
				->rules('required');

		$group_basic->input('qos_ceil')
				->label('QoS ceil')
				->help(help::hint('qos_ceil'))
				->rules('required|valid_speed_size');

		$group_basic->input('qos_rate')
				->label('QoS rate')
				->help(help::hint('qos_rate'))
				->rules('required|valid_speed_size');
		
		$form->submit('Add');
		
		// posted
		if($form->validate())
		{
			$form_data = $form->as_array();
			$speed_class = new Speed_class_Model();
			
			// parse ceil and rate
			$d_ceil = $u_ceil = $form_data['qos_ceil'];
			$d_rate = $u_rate = $form_data['qos_rate'];

			if (strpos($form_data['qos_ceil'], '/'))
			{
				$u_ceil = substr($u_ceil, 0, strpos($u_ceil, '/'));
				$d_ceil = substr($d_ceil, strpos($d_ceil, '/') + 1);
			}

			if (strpos($form_data['qos_rate'], '/'))
			{
				$u_rate = substr($u_rate, 0, strpos($u_rate, '/'));
				$d_rate = substr($d_rate, strpos($d_rate, '/') + 1);
			}
			
			try
			{
				$speed_class->transaction_start();
				
				$speed_class->name = $form_data['name'];
				$speed_class->d_ceil = network::str2bytes($d_ceil);
				$speed_class->u_ceil = network::str2bytes($u_ceil);
				$speed_class->d_rate = network::str2bytes($d_rate);
				$speed_class->u_rate = network::str2bytes($u_rate);
				$speed_class->save_throwable();
				
				$speed_class->transaction_commit();
				status::success('Speed class has been successfully added.');
				$this->redirect('speed_classes/show_all');
			}
			catch (Exception $e)
			{
				$speed_class->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - Cannot add speed class.', $e);
				$this->redirect('speed_classes/show_all');
			}
		}
		else
		{
			$headline = __('Add new speed class');

			// breadcrumbs navigation			
			$breadcrumbs = breadcrumbs::add()
					->link('speed_classes/show_all', 'Speed classes',
							$this->acl_check_view('Speed_classes_Controller', 'speed_classes'))
					->disable_translation()
					->text($headline);

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->title = $headline;
			$view->content = new View('form');
			$view->content->headline = $headline;
			$view->content->form = $form->html();
			$view->content->link_back = '';
			$view->render(TRUE);
		}
	}
	
	/**
	 * Edits new speed class
	 * 
	 * @param integer $speed_class_id
	 */
	public function edit($speed_class_id = NULL)
	{
		// access
		if (!$this->acl_check_edit('Speed_classes_Controller', 'speed_classes'))
			self::error(ACCESS);
		
		// bad paremeter
		if (!$speed_class_id || !is_numeric($speed_class_id))
			Controller::warning (PARAMETER);
		
		$sc = new Speed_class_Model($speed_class_id);
		
		// record doesn't exis
		if (!$sc->id)
			Controller::error(RECORD);
		
		$ceil = network::speed($sc->d_ceil);
		$rate = network::speed($sc->d_rate);
		
		if ($sc->d_ceil != $sc->u_ceil)
		{
			$ceil = network::speed($sc->u_ceil) . '/' . network::speed($sc->d_ceil);
		}
		
		if ($sc->d_rate != $sc->u_rate)
		{
			$rate = network::speed($sc->u_rate) . '/' . network::speed($sc->d_rate);
		}
		
		// form
		$form = new Forge();

		$group_basic = $form->group('Basic information');

		$group_basic->input('name')
				->rules('required')
				->value($sc->name);

		$group_basic->input('qos_ceil')
				->label('QoS ceil')
				->help(help::hint('qos_ceil'))
				->rules('required|valid_speed_size')
				->value($ceil);

		$group_basic->input('qos_rate')
				->label('QoS rate')
				->help(help::hint('qos_rate'))
				->rules('required|valid_speed_size')
				->value($rate);
		
		$form->submit('Update');

		// posted
		if($form->validate())
		{
			$form_data = $form->as_array();
			
			// parse ceil and rate
			$d_ceil = $u_ceil = $form_data['qos_ceil'];
			$d_rate = $u_rate = $form_data['qos_rate'];

			if (strpos($form_data['qos_ceil'], '/'))
			{
				$u_ceil = substr($u_ceil, 0, strpos($u_ceil, '/'));
				$d_ceil = substr($d_ceil, strpos($d_ceil, '/') + 1);
			}

			if (strpos($form_data['qos_rate'], '/'))
			{
				$u_rate = substr($u_rate, 0, strpos($u_rate, '/'));
				$d_rate = substr($d_rate, strpos($d_rate, '/') + 1);
			}
			
			try
			{
				$sc->transaction_start();
				
				$sc->name = $form_data['name'];
				$sc->d_ceil = network::str2bytes($d_ceil);
				$sc->u_ceil = network::str2bytes($u_ceil);
				$sc->d_rate = network::str2bytes($d_rate);
				$sc->u_rate = network::str2bytes($u_rate);
				$sc->save_throwable();
				
				$sc->transaction_commit();
				status::success('Speed class has been successfully updated.');
				$this->redirect('speed_classes/show_all');
			}
			catch (Exception $e)
			{
				$sc->transaction_rollback();
				Log::add_exception($e);
				status::error('Error - Cannot update speed class.', $e);
				$this->redirect('speed_classes/show_all');
			}
		}
		else
		{
			$headline = __('Edit speed class');

			// breadcrumbs navigation			
			$breadcrumbs = breadcrumbs::add()
					->link('speed_classes/show_all', 'Speed classes',
							$this->acl_check_view('Speed_classes_Controller', 'speed_classes'))
					->disable_translation()
					->text($sc->name)
					->text($headline);

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->title = $headline;
			$view->content = new View('form');
			$view->content->headline = $headline;
			$view->content->form = $form->html();
			$view->content->link_back = '';
			$view->render(TRUE);
		}
	}
	
	/**
	 * Delete speed class
	 * 
	 * @param integer $speed_class_id 
	 */
	public function delete($speed_class_id = NULL)
	{
		// access
		if (!$this->acl_check_delete('Speed_classes_Controller', 'speed_classes'))
			Controller::error(ACCESS);
		
		// bad paremeter
		if (!$speed_class_id || !is_numeric($speed_class_id))
			Controller::warning (PARAMETER);
		
		$speed_class = new Speed_class_Model($speed_class_id);
		
		// record doesn't exis
		if (!$speed_class->id)
			Controller::error(RECORD);
		
		// prevent database exception
		try
		{
			$speed_class->delete_throwable();
			
			status::success('Speed class has been successfully deleted.');
		}
		catch (Exception $e)
		{
			Log::add_exception($e);
			status::error('Error - Cannot delete speed class.', $e);
		}
		
		$this->redirect_plain_for_legacy('speed_classes/show_all');
	}
}
