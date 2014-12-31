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
 * Controller performs actions over sequences.
 *
 * @author Jan Dubina
 * @package Controller
 */
class Sequences_Controller extends Controller
{
	/**
	 * Index redirects to sequences show all
	 */
	public function index()
	{
		$this->redirect('show_all');
	}

	/**
	 * Shows sequence
	 * 
	 * @author Jan Dubina
	 * @param integer $sequence	id of sequence to show
	 */
	public function show($sequence_id = NULL)
	{
		// access rights
		if (!$this->acl_check_view('Sequences_Controller', 'sequences'))
			Controller::Error(ACCESS);
		
		if (!$sequence_id || !is_numeric($sequence_id))
			Controller::error (PARAMETER);
		
		$sequence = new Sequence_Model($sequence_id);

		if (!$sequence || !$sequence->id)
			Controller::error (RECORD);
		
		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('sequences/show_all', 'Sequences',
						$this->acl_check_view('Sequences_Controller', 'sequences'))
				->text($sequence->name . ' (' . $sequence->id . ')');

		$view = new View('main');
		$view->title = __('Show sequence');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('sequences/show');
		$view->content->headline = __('Show sequence');
		$view->content->sequence = $sequence;
		$view->render(TRUE);
	}

	/**
	 * Shows all sequences
	 * 
	 * @author Jan Dubina
	 * @param integer $limit_results
	 * @param string $order_by
	 * @param string $order_by_direction
	 * @param integer $page_word
	 * @param integer $page
	 */
	public function show_all(
			$limit_results = 200, $order_by = 'active', $order_by_direction = 'DESC',
			$page_word = null, $page = 1)
	{
		// access rights
		if (!$this->acl_check_view('Sequences_Controller', 'sequences'))
			Controller::Error(ACCESS);

		// gets new selector
		if (is_numeric($this->input->post('record_per_page')))
			$limit_results = (int) $this->input->post('record_per_page');

		// parameters control
		$allowed_order_type = array
		(
			'id', 'name', 'type', 'prefix', 'starting_value', 'num_length', 'active'
		);
		
		if (!in_array(strtolower($order_by), $allowed_order_type))
			$order_by = 'active';
		
		if (strtolower($order_by_direction) != 'desc')
			$order_by_direction = 'asc';
		
		$sequence_model = new Sequence_Model();

		$total_sequences = $sequence_model->count_all();
		
		if (($sql_offset = ($page - 1) * $limit_results) > $total_sequences)
			$sql_offset = 0;

		$sequences = $sequence_model->get_all_sequences(
				$sql_offset, $limit_results, $order_by, 
				$order_by_direction
		);
		
		// path to form
		$path = Config::get('lang') . '/sequences/show_all/' . $limit_results . '/'
				. $order_by . '/' . $order_by_direction.'/'
				. $page_word. '/' . $page;
		
		// create grid
		$grid = new Grid('invoices', '', array
		(
				'use_paginator'				=> true,
				'use_selector'				=> true,
				'current'					=> $limit_results,
				'selector_increace'			=> 200,
				'selector_min'				=> 200,
				'selector_max_multiplier'	=> 10,
				'base_url'					=> $path,
				'uri_segment'				=> 'page',
				'total_items'				=> $total_sequences,
				'items_per_page'			=> $limit_results,
				'style'						=> 'classic',
				'order_by'					=> $order_by,
				'order_by_direction'		=> $order_by_direction,
				'limit_results'				=> $limit_results,
		));

		// access control
		if ($this->acl_check_new('Sequences_Controller', 'sequences'))
		{
			$grid->add_new_button('sequences/add', __('Add new sequence'));
		}
		
		$grid->order_field('id');
		
		$grid->order_field('name');
		
		$grid->order_callback_field('type')
				->callback('callback::sequence_type_field');
		
		$grid->order_field('prefix');
		
		$grid->order_field('starting_value');
		
		$grid->order_field('num_length')
				->label('Length');
		
		$grid->order_callback_field('active')
				->callback('callback::boolean');
		
		$actions = $grid->grouped_action_field();
		
		// access control
		if ($this->acl_check_view('Sequences_Controller', 'sequences'))
		{
			$actions->add_action('id')
					->icon_action('show')
					->url('sequences/show');
		}

		// access control
		if ($this->acl_check_edit('Sequences_Controller', 'sequences'))
		{
			$actions->add_action('id')
					->icon_action('edit')
					->url('sequences/edit');
		}

		// access control
		if ($this->acl_check_delete('Sequences_Controller', 'sequences'))
		{
			$actions->add_action('id')
					->icon_action('delete')
					->url('sequences/delete')
					->class('delete_link');
		}
		
		$grid->datasource($sequences);

		$view = new View('main');
		$view->title = __('List of all sequences');
		$view->breadcrumbs = __('Sequences');
		$view->content = new View('show_all');
		$view->content->headline = __('List of all sequences');
		$view->content->table = $grid;
		$view->render(TRUE);
	}
	
	/**
	 * Adds new sequence
	 * 
	 * @author Jan Dubina
	 * 
	 * @param integer $type
	 */
	public function add($type = null)
	{
		// access rights
		if (!$this->acl_check_new('Sequences_Controller', 'sequences'))
			Controller::Error(ACCESS);

		if ($type == Sequence_Model::TYPE_INVOICE)
			$types = array(Sequence_Model::TYPE_INVOICE => __('Invoice'));
		elseif ($type == Sequence_Model::TYPE_VOUCHER)
			$types = array(Sequence_Model::TYPE_VOUCHER => __('Voucher'));
		else
			$types = Sequence_Model::get_types();
		
		// creates form
		$this->form = new Forge();

		$this->form->group('Basic information');
		
		$this->form->input('name')
				->rules('required|length[3,100]');
		
		$this->form->dropdown('type')
				->rules('required')
				->options($types);
		
		$this->form->input('prefix')
				->rules('required|length[3,20]')
				->callback(array($this, 'valid_prefix'));
		
		$this->form->input('starting_value')
				->rules('required|length[1,10]|valid_numeric')
				->value(1)
				->callback(array($this, 'valid_starting_value'));
		
		$this->form->input('num_length')
				->rules('required|length[1,5]|valid_numeric')
				->label('Length');

		$this->form->submit('Add');
		
		//if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();

			try
			{
				// creates new sequence
				$sequence = new Sequence_Model();
				$sequence->transaction_start();
				
				$sequence->name = $form_data['name'];
				$sequence->type = $form_data['type'];
				$sequence->prefix = $form_data['prefix'];
				$sequence->starting_value = $form_data['starting_value'];
				$sequence->num_length = $form_data['num_length'];
				
				$sequence->save_throwable();
				$sequence->transaction_commit();
				
				status::success('Sequence has been successfully added.');
				$this->redirect('show', $sequence->id);
			} 
			catch (Exception $e) 
			{
				$sequence->transaction_rollback();
				status::error('Error - cannot add sequence.');
				$this->redirect('show_all');
			}
		} 
		else 
		{
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('sequences/show_all', 'Sequences',
							$this->acl_check_view('Sequences_Controller', 'sequences'))
					->text('Add new sequence');

			$view = new View('main');
			$view->title = __('Add new sequence');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Add new sequence');
			$view->content->link_back = '';
			$view->content->form = $this->form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Edits sequence
	 * 
	 * @author Jan Dubina
	 * @param integer $sequence_id	id of sequence to edit
	 */
	public function edit($sequence_id = NULL)
	{
		// access rights
		if (!$this->acl_check_edit('Sequences_Controller', 'sequences'))
			Controller::Error(ACCESS);

		if (!$sequence_id || !is_numeric($sequence_id))
			Controller::error (PARAMETER);
		
		$sequence = new Sequence_Model($sequence_id);

		if (!$sequence || !$sequence->id)
			Controller::error (RECORD);

		$types = Sequence_Model::get_types();
		
		// creates form
		$this->form = new Forge();

		$this->form->group('Basic information');
		
		$this->form->input('name')
				->rules('required|length[3,100]')
				->value($sequence->name);
		
		$this->form->dropdown('type')
				->rules('required')
				->options($types)
				->selected($sequence->type);
		
		$this->form->input('prefix')
				->rules('required|length[3,20]')
				->value($sequence->prefix)
				->callback(array($this, 'valid_prefix'));
		
		$this->form->input('starting_value')
				->rules('required|length[1,10]|valid_numeric')
				->value($sequence->starting_value)
				->callback(array($this, 'valid_starting_value'));
		
		$this->form->input('num_length')
				->rules('required|length[1,5]|valid_numeric')
				->label('Length')
				->value($sequence->num_length);
		
		$this->form->radio('active')
				->options(arr::bool())
				->default($sequence->active);

		$this->form->submit('Edit');

		//if form is validated
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();
			
			try
			{
				// edit sequence
				$sequence->transaction_start();
				
				$sequence->name = $form_data['name'];
				$sequence->type = $form_data['type'];
				$sequence->prefix = $form_data['prefix'];
				$sequence->starting_value = $form_data['starting_value'];
				$sequence->num_length = $form_data['num_length'];
				$sequence->active = $form_data['active'];
				
				$sequence->save_throwable();
				$sequence->transaction_commit();
				
				status::success('Sequence has been successfully updated.');
				$this->redirect('show', $sequence->id);
			} 
			catch (Exception $e) 
			{
				$sequence->transaction_rollback();
				status::error('Error - cannot update sequence.');
				$this->redirect('show_all');
			}
		}

		// breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('sequences/show_all', 'Sequences',
						$this->acl_check_view('Sequences_Controller', 'sequences'))
				->link('sequences/show/' . $sequence->id,
						$sequence->name . ' (' . $sequence->id . ')',
						$this->acl_check_view('Sequences_Controller', 'sequences'))
				->text('Edit sequence');

		$view = new View('main');
		$view->title = __('Edit sequence');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('form');
		$view->content->headline = __('Edit sequence');
		$view->content->form = $this->form->html();
		$view->render(TRUE);
	}

	/**
	 * Deletes sequence
	 * 
	 * @author Jan Dubina
	 * @param integer $sequence_id	id of sequence to delete
	 */
	public function delete($sequence_id = NULL)
	{
		// access rights
		if (!$this->acl_check_delete('Sequences_Controller', 'sequences'))
			Controller::Error(ACCESS);
		
		if (!$sequence_id || !is_numeric($sequence_id))
			Controller::error (PARAMETER);
		
		$sequence = new Sequence_Model($sequence_id);

		if (!$sequence || !$sequence->id)
			Controller::error (RECORD);
		
		if ($sequence->type == Sequence_Model::TYPE_INVOICE)
			$count = ORM::factory('invoice')->where('sequence_id', $sequence->id)
												->count_all();
		else
			$count = ORM::factory('voucher')->where('sequence_id', $sequence->id)
												->count_all();

		if ($count != 0)
		{
			status::error (__('Error - cannot delete sequence') . ' - ' .
							__('at least one invoice or voucher uses this sequence.'));
			$this->redirect('show_all');
		}

		try
		{
			// delete sequence
			$sequence->transaction_start();
			$sequence->delete_throwable();
			$sequence->transaction_commit();

			status::success('Sequence has been successfully deleted');
			$this->redirect('show_all');
		} 
		catch (Exception $e) 
		{
			$sequence->transaction_rollback();
			status::error('Error - cannot delete sequence');
			$this->redirect('show', $sequence->id);
		}
	}
	
	/**
	 * Checks if the length of starting value is shorter or equal than given length
	 * 
	 * @param $input
	 */
	public function valid_starting_value ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		if (strlen(strval($input->value)) > $this->input->post('num_length')) 
			$input->add_error('required', __('Starting value is longer than length.'));
	}
	
	/**
	 * Returns sequence number
	 * 
	 * @author Jan Dubina
	 * @param integer $sequence_id	id of sequence
	 */
	public static function get_sequence_number($sequence_id)
	{
		$sequence = new Sequence_Model($sequence_id);
		
		//get all existing numbers
		if ($sequence->type == Sequence_Model::TYPE_INVOICE)
			$sequence_numbers = array_values(ORM::factory('invoice')
												->where('sequence_id', $sequence->id)
												->select_list('id', 'invoice_nr', 'invoice_nr')
											);
		elseif ($sequence->type == Sequence_Model::TYPE_VOUCHER)
			$sequence_numbers = array_values(ORM::factory('voucher')
												->where('sequence_id', $sequence->id)
												->select_list('id', 'voucher_nr', 'voucher_nr')
											);
		
		$value = $sequence->starting_value;
		
		//if there are no existing numbers
		if (empty($sequence_numbers))
			return $sequence->prefix . str_pad($value, $sequence->num_length, "0", STR_PAD_LEFT);

		//else start looking for gaps in sequence
		$i = 0;
		
		do {
			$number = $sequence->prefix . str_pad($value, $sequence->num_length, "0", STR_PAD_LEFT);
			
			if (strlen(strval($value)) > $sequence->num_length)
				return false;

			if ($number != $sequence_numbers[$i])
				return $number;
			
			$i++;
			$value++;
		} while (isset($sequence_numbers[$i]));
		
		//no gaps - return last number
		return $sequence->prefix . str_pad($value, $sequence->num_length, "0", STR_PAD_LEFT);
	}
	
	/**
	 * Returns valid variable symbol from number
	 * 
	 * @author Jan Dubina
	 * @param string $number
	 */	
	public static function get_variable_symbol_from_number($number)
	{
		$arr = preg_split('/([0-9]{1,9}$)/', $number, -1, 
							PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
		
		return $arr[count($arr) - 1];
	}
	
	/**
	 * Returns shortened number
	 * 
	 * @author Jan Dubina
	 * @param string $number
	 * @param integer $length
	 */	
	public static function get_shortened_number($number, $length)
	{
		if (strlen($number) <= $length)
			return $number;
		
		return substr($number, -$length);
	}
	
	/**
	 * Checks if the prefix is unique.
	 * 
	 * @param $input
	 */
	public function valid_prefix ($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$type = $this->input->post('type');
		
		$prefixes = ORM::factory('sequence')->where('type', $type)
											->select_list('id', 'prefix');
		
		if (in_array($input->value, $prefixes)) 
			$input->add_error('required', __('Prefix already exists.'));
	}
}
