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
 * Web filters
 *
 * @author Jakub Juracka, Michal Kliment
 * @package	Controller
 */
Class Web_filters_Controller extends Controller {

    /**
     * Index method, redirect to show of all
     */
    public function index()
	{
		url::redirect('web_filters/show_all');
	}

    /**
     * Shows all web filters
     *
     * @author Jakub Juracka, Michal Kliment
     * @param  integer $limit_results
     * @param  string  $order_by
     * @param  string  $order_by_direction
     * @param  string  $page_word
     * @param  integer $page
     * @param  integer $sql_offset
     */
    public function show_all(
        $limit_results = 50, $order_by = 'id',
        $order_by_direction = 'ASC', $page_word = 'page', $page = 1, $sql_offset = 0)
    {

        // access rights
        if (!$this->acl_check_view(get_class($this), 'web_filter'))
                Controller::error(ACCESS);

        $web_filter_model = new Web_filter_Model();

        $sql_offset = ($page-1)*$limit_results;

        // headline
        $headline = __('Web filter');

        // Filter
        $filter_form = new Filter_form();

        $filter_form->add('group_id')
            ->type('select')
            ->values(Aro_group_Model::get_groups())
            ->label('Group');

        $filter_form->add('site')
                ->label("website");

        $filter_form->add('state')
            ->type('select')
            ->values(Web_filter_Model::get_states());

        $total_sites = $web_filter_model->count_all_sites($filter_form->as_sql());

        $sites = $web_filter_model->get_all_sites(array
		(
			'offset'					=> $sql_offset,
			'limit'						=> (int) $limit_results,
			'order_by'					=> $order_by,
			'order_by_direction'                            => $order_by_direction,
			'filter_sql'                                    => $filter_form->as_sql()
		));

        //Grid of logs
        $grid = new Grid('web_filters', null, array
		(
			'current'					=> $limit_results,
			'selector_increace'			=> 50,
			'selector_min' 				=> 50,
			'selector_max_multiplier'   => 20,
			'base_url'					=> Config::get('lang'). '/web_filters/show_all/'
										. $limit_results.'/'.$order_by.'/'.$order_by_direction,
			'uri_segment'				=> 'page',
			'total_items'				=>  $total_sites,
			'items_per_page' 			=> $limit_results,
			'style'						=> 'classic',
			'order_by'					=> $order_by,
			'order_by_direction'		=> $order_by_direction,
			'limit_results'				=> $limit_results,
			'filter'					=> $filter_form
		));

        $grid->add_new_button(
            'web_filters/add/',
            __('Add new website'),
            array('class' => 'popup_link'));

        $grid->order_field('id')
            ->label('ID')
            ->class('center');

        $grid->order_link_field('group_id')
            ->link('aro_groups/show', 'group_name')
            ->label('Group');

        $grid->order_field('site')
            ->label('website');

        $grid->order_callback_field('state')
            ->callback('web_filter_state');

        $actions = $grid->grouped_action_field();

        $actions->add_action('id')
            ->icon_action('edit')
            ->url('web_filters/edit')
            ->label('Edit record')
            ->class('popup_link');

        $actions->add_action('id')
            ->icon_action('delete')
            ->url('web_filters/delete')
            ->label('Delete record')
            ->class('delete_link');

        $grid->datasource($sites);

        //View
        $view = new View("main");
        $view->title = $headline;
        $view->breadcrumbs = __('Webový filter');
        $view->content = new View('show_all');
        $view->content->headline = $headline;
        $view->content->table = $grid;
        $view->render(TRUE);
    }

    /**
     * Adds new web filter
     *
     * @author Jakub Juracka, Michal Kliment
     * @param  integer $web_filter_id ID of web filter to edit
     */
    public function add()
    {
        // access control
        if (!$this->acl_check_view(get_class($this), 'web_filter'))
            Controller::error(ACCESS);

        $form = new Forge();

        $form->group('Basic information');

        $groups = array
        (
            NULL => '---- ' . __('Select group') . ' -----'
        ) + Aro_group_Model::get_groups();

        $form->dropdown('group_id')
            ->options($groups)
            ->label('Group');

        $form->input('site')
            ->label('Website')
            ->rules('required');

        $states = array
        (
            NULL => '----- ' . __('Select state') . ' -----'
        ) + Web_filter_Model::get_states();

        $form->dropdown('state')
            ->rules('required')
            ->options($states);

        $form->submit('Save');

        if ($form->validate())
        {
            $form_data = $form->as_array();

            $site = str_replace('http://', '', $form_data['site']);
            $site = str_replace('https://', '', $site);
            $site = rtrim($site, '/');

            $web_filter = new Web_filter_Model();

            try
            {
                $web_filter->transaction_start();

                $web_filter->group_id = $form_data['group_id'];
                $web_filter->site = $site;
                $web_filter->state = $form_data['state'];

                $web_filter->save_throwable();

                $web_filter->transaction_commit();

                status::success("Web filter record was successfully added.");
            }
            catch (Exception $e)
            {
                $web_filter->transaction_rollback();

                status::error("Error - cannot add web filter.", $e);
            }

            $this->redirect('web_filters/show_all');
        }
        else
        {
            $view = new View('main');
            $view->title = __('Add new website');
            $view->content = new View('form');
            $view->content->headline = __('Add new website');
            $view->content->link_back = '';
            $view->content->form = $form->html();
            $view->render(TRUE);
        }
	}

    /**
     * Edits given web filter
     *
     * @author Jakub Juracka, Michal Kliment
     * @param  integer $web_filter_id ID of web filter to edit
     */
    public function edit($web_filter_id = NULL)
    {
        // access control
        if (!$this->acl_check_view(get_class($this), 'web_filter'))
            Controller::error(ACCESS);

        // param is required
        if (!$web_filter_id)
            Controller::warning(PARAMETER);

        $web_filter = new Web_filter_Model($web_filter_id);

        // record doesn't exist
        if (!$web_filter->id)
            Controller::error(RECORD);

        $form = new Forge();

        $form->group('Basic information');

        $groups = array
        (
            NULL => '---- ' . __('Select group') . ' -----'
        ) + Aro_group_Model::get_groups();

        $form->dropdown('group_id')
            ->options($groups)
            ->label('Group')
            ->selected($web_filter->group_id);

        $form->input('site')
            ->label('Website')
            ->rules('required')
            ->value($web_filter->site);

        $states = array
        (
            NULL => '----- ' . __('Select state') . ' -----'
        ) + Web_filter_Model::get_states();

        $form->dropdown('state')
            ->rules('required')
            ->options($states)
            ->selected($web_filter->state);

        $form->submit('Save');

        if ($form->validate())
        {
            $form_data = $form->as_array();

            $site = str_replace('http://', '', $form_data['site']);
            $site = str_replace('https://', '', $site);
            $site = rtrim($site, '/');

            try
            {
                $web_filter->transaction_start();

                $web_filter->group_id = $form_data['group_id'];
                $web_filter->site = $site;
                $web_filter->state = $form_data['state'];

                $web_filter->save_throwable();

                $web_filter->transaction_commit();

                status::success("Web filter record was successfully edited.");
            }
            catch (Exception $e)
            {
                $web_filter->transaction_rollback();

                status::error("Error - cannot edit web filter.", $e);
            }

            $this->redirect('web_filters/show_all');
        }
        else
        {
            $view = new View('main');
            $view->title = __('Edit webfilter record');
            $view->content = new View('form');
            $view->content->headline = __('Edit webfilter record');
            $view->content->link_back = '';
            $view->content->form = $form->html();
            $view->render(TRUE);
        }
	}


    /**
     * Deletes given web filter
     *
     * @author Jakub Juracka, Michal Kliment
     * @param  integer $web_filter_id ID of web filter to delete
     */
    public function delete($web_filter_id)
    {
        // access control
        if (!$this->acl_check_view(get_class($this), 'web_filter'))
            Controller::error(ACCESS);

        // param is required
        if (!$web_filter_id)
            Controller::warning(PARAMETER);

        $web_filter = new Web_filter_Model($web_filter_id);

        // record doesn't exist
        if (!$web_filter->id)
            Controller::error(RECORD);

        try
        {
            $web_filter->transaction_start();

            $web_filter->delete_throwable();

            $web_filter->transaction_commit();

            status::success("Web filter record was successfully deleted.");
        }
        catch (Exception $e)
        {
            $web_filter->transaction_rollback();

            status::error("Error - cannot delete web filter.", $e);
        }

        $this->redirect('web_filters/show_all');
    }
}
