<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is release under GPLv3 licence.
 *
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 *
 * More info about project can be found:
 * http://www.freenetis.org/
 *
 */

use \phpaxrs\http\ResponseBuilder;

/**
 * The "Monitoring_Status_Api" end point class 
 * that provides monitoring data
 * for using for example in mobile app
 * at API path "/monitoring/status".
 *
 * @Consumes(application/json)
 * @Produces(application/json)
 */
class Tickets_Api
{
    // Search types -> must match with the app settings
    const SEARCH_FULLTEXT = 1;
    const SEARCH_BY_MEMBER = 2;
    const SEARCH_BY_DEVICE = 3;
    const SEARCH_BY_ADDRESS_POINT = 4;

    // Ticket order types
    const ORDER_CREATE_DATE = 'create_date';
    const ORDER_AGREED_DATE = 'agreed_date';

    static private $valid_order = array
    (
        self::ORDER_CREATE_DATE,
        self::ORDER_AGREED_DATE
    );

    /**
     * Browse tickets for given settings
     * 
     * @GET
     * @Path(/browse)
     */
    public function browse()
    {
        $ticket_model = new Ticket_Model();

        $offset = filter_input(INPUT_GET, 'offset');
        $limit = filter_input(INPUT_GET, 'limit');
        $device_id = filter_input(INPUT_GET, 'device_id');
        $member_id = filter_input(INPUT_GET, 'member_id');
        $ap_id = filter_input(INPUT_GET, 'address_point_id');
        $username = filter_input(INPUT_GET, 'api_user');
        $state = filter_input(INPUT_GET, 'state');
        $from = filter_input(INPUT_GET, 'from_timestamp');
        $multiple_states = filter_input(INPUT_GET, 'states');
        $multiple_types = filter_input(INPUT_GET, 'types');
        $query = filter_input(INPUT_GET, 'query');
        $order = filter_input(INPUT_GET, 'order');

        $api_acc_model = new Api_account_Model();
        $device = new Device_Model($device_id);
        $member = new Member_Model($member_id);
        $address_point = new Address_point_Model($ap_id);
        $state = $ticket_model->is_valid_state($state) ? $state : NULL;
        $order = in_array($order, self::$valid_order) ? $order : 'create_date';

        $api_user = $api_acc_model->find_by_username($username);

        $multiple_states = explode(",", $multiple_states ?? "");

        // Check states
        foreach($multiple_states as $key => $s)
        {
            if(!$ticket_model->is_valid_state($s) || !is_numeric($s))
            {
                unset($multiple_states[$key]);
            }
        }

        // proccess types
        $multiple_types = explode(",", $multiple_types ?? "");
        foreach($multiple_types as $k => $t)
        {
            if(!is_numeric($t))
            {
                unset($multiple_types[$k]);
            }
        }

        // Make sql restrictions
        $filter_sql = '';

        if($device->id)
        {
            $filter_sql .= " AND t.address_point_id = $device->address_point_id "; 
        }
        if($member->id)
        {
            $filter_sql .= " AND t.address_point_id = $member->address_point_id "; 
        }
        if($address_point->id)
        {
            $filter_sql .= " AND t.address_point_id = $address_point->id "; 
        }
        if($api_user->id)
        {
            $user_id = $api_user->user->id;
            $filter_sql .= " AND t.technician_id = $user_id "; 
        }
        if($state && !count($multiple_states))
        {
            $filter_sql .= " AND t.state = $state ";
        }
        else if(count($multiple_states))
        {
            $filter_sql .= " AND t.state IN (\"" . implode("\",\"", $multiple_states) . "\") "; 
        }
        if(count($multiple_types))
        {
            $filter_sql .= " AND t.type IN (\"" . implode("\",\"", $multiple_types) . "\") "; 
        }
        if($from && $from != 'null')
        {
            $date = date('Y-m-d H:i', $from);
            $filter_sql .= " AND t.agreed_date >= '$date'";
        }
        if($query && strlen($query))
        {
            $q = "%$query%";
            $filter_sql .= " AND t.ft LIKE '$q'";
        }

        $filter_sql = text::trim(preg_replace('/AND/', '', $filter_sql, 1));

        // Get data
        $data = $ticket_model->get_all_tickets($offset, $limit, $order, 'DESC', $filter_sql);

        $result = array();

        foreach($data as $row)
        {
            $member = new Member_Model($row->member_id);

            $state_text = '';

            if($row->state == Ticket_Model::STATE_AGREED || 
                ($row->state == Ticket_Model::STATE_IN_PROGRESS && $row->agreed_date))
            {
                $state_text = Ticket_Model::get_ticket_state($row->state) . ' (' . date('d.m.Y H:i', strtotime($row->agreed_date ?? "")) . ')';
            }
            else if($row->state == Ticket_Model::STATE_DONE || 
                $row->state == Ticket_Model::STATE_FOR_INVOICING || 
                $row->state == Ticket_Model::STATE_MAKE_CONTRACT)
            {
                $state_text = Ticket_Model::get_ticket_state($row->state) . ' (' . date('d.m.Y H:i', strtotime($row->done_date ?? "")) . ')';  
            }
            else if($row->state == Ticket_Model::STATE_PLANNED || $row->state == Ticket_Model::STATE_IN_PROGRESS)
            {
                $state_text = Ticket_Model::get_ticket_state($row->state) . ' (' . date('d.m.Y', strtotime($row->planned_date_start ?? "")) . ' - ' . date('d.m.Y', strtotime($row->planned_date_end ?? "")) .')';  
            }
            else
            {
                $state_text = Ticket_Model::get_ticket_state($row->state);
            }

            $result[] = array
            (
                'id' => $row->id,
                'state_text' => $state_text,
                'state' => $row->state,
                'type' => $ticket_model->get_ticket_type($row->type),
                'name' => $row->name,
                'member' => $member->name,
                'address' => $row->address_point,
                'planned_from' => $row->planned_date_start,
                'planned_to' => $row->planned_date_end,
                'agreed_date'  => $row->agreed_date,
                'create_date' => $row->create_date
            );
        }

        return $result;
    }

    /**
     * Returns mobile app overview ticket info
     * 
     * @GET
     * @Path(/overview_info)
     */
    public function get_overview_info()
    {
        // $from_timestamp = filter_input(INPUT_GET, 'from_timestamp');
        $username = filter_input(INPUT_GET, 'username');

        $api_acc_model = new Api_account_Model();
        $api_user = $api_acc_model->find_by_username($username);

        if(!$api_user->user->id)
        {
            return ResponseBuilder::not_found();
        }

        // if($from_timestamp)
        // {
        //     $from_timestamp = date('Y-m-d H:i', intval($from_timestamp));
        // }

        try
        {
            $ticket_model = new Ticket_Model();

            // Get next ticket
            $ticket = $ticket_model->get_following_technician_ticket($api_user->user->id);

            // Get number of tickets in current day
            $cur_day_ticket_number = $ticket_model->get_number_of_approved_tickets($api_user->user->id);

            // Get currently active ticket work
            $active_ticket = $ticket_model->get_active_technician_ticket($api_user->user->id);
            

            return array
            (
                'ticket' => !$ticket->id ? [] : array
                (
                    'id' => $ticket->id,
                    'state_text' => $ticket_model->get_ticket_state($ticket->state),
                    'state' => $ticket->state,
                    'type' => $ticket_model->get_ticket_type($ticket->type),
                    'name' => $ticket->name,
                    'member' => $ticket->member->name,
                    'address' => Devices_Api::get_address_point_string($ticket->address_point),
                    'planned_from' => $ticket->planned_date_start,
                    'planned_to' => $ticket->planned_date_end,
                    'agreed_date'  => $ticket->agreed_date,
                    'create_date' => $ticket->create_date
                ),
                'active_ticket' => !$active_ticket->id ? [] : array
                (
                    'id' => $active_ticket->id,
                    'state_text' => $ticket_model->get_ticket_state($active_ticket->state),
                    'state' => $active_ticket->state,
                    'type' => $ticket_model->get_ticket_type($active_ticket->type),
                    'name' => $active_ticket->name,
                    'member' => $active_ticket->member->name,
                    'address' => Devices_Api::get_address_point_string($active_ticket->address_point),
                    'planned_from' => $active_ticket->planned_date_start,
                    'planned_to' => $active_ticket->planned_date_end,
                    'agreed_date'  => $active_ticket->agreed_date,
                    'create_date' => $active_ticket->create_date
                ),
                'current_day_count' => $cur_day_ticket_number
            );
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e->getMessage());
        }

    }

    /**
     * Removes report material record
     * 
     * @param int $job_report_material_id
     * 
     * @GET
     * @Path(/delete_report_material/{id:\d+})
     */
    public function delete_report_material($job_report_material_id)
    {
        $record = new Job_report_material_Model($job_report_material_id);

        if(!$record->id)
        {
            return ResponseBuilder::not_found(__('Record not found.'));
        }

        try
        {
            $record->transaction_start();

            $record->delete_throwable();

            $record->transaction_commit();
        }
        catch(Exception $e)
        {
            $record->transaction_rollback();
            return ResponseBuilder::server_error($e->getMessage());
        }
    }

    /**
     * Removes report worker record
     * 
     * @param int $job_id
     * 
     * @GET
     * @Path(/delete_report_worker/{id:\d+})
     */
    public function delete_report_worker($job_id)
    {
        $record = new Job_Model($job_id);

        if(!$record->id || !$record->ticket_id)
        {
            return ResponseBuilder::not_found(__('Record not found.'));
        }

        try
        {
            $record->transaction_start();

            $record->delete_throwable();

            $record->transaction_commit();
        }
        catch(Exception $e)
        {
            $record->transaction_rollback();
            return ResponseBuilder::server_error($e->getMessage());
        }
    }

    /**
     * Get report detail
     * 
     * @param int $id
     * 
     * @GET
     * @Path(/get_report/{id:\d+})
     */
    public function get_ticket_report($id)
    {
        $ticket = new Ticket_Model($id);

        if(!$ticket->id)
        {
            return ResponseBuilder::not_found();
        }

        // Check, if report exists
        $report_id = count($ticket->job_reports) ? $ticket->job_reports[0]->id : NULL;
        $report = new Job_report_Model($report_id);

        if(!$report->id)
        {
            return ResponseBuilder::not_found('Report not exists.');
        }

        $result = array
        (
            'id' => $report->id,
            'state_id' => $report->state,
            'state' => self::protect_comment_string($report->get_enum_state()),
            'is_editable' => $report->state == Job_report_Model::STATE_NEW ? 1 : 0,
            "ticket_id" => $report->ticket_id,
            "ticket_state" => $report->ticket->get_ticket_state($report->ticket->state),
            "ticket_type" => $report->ticket->get_ticket_type($report->ticket->type),
            'member' => $report->ticket->name,
            'member_id' => $report->ticket->member_id,
            'address' => $report->ticket->address_point->to_str(),
            'ticket_comment' => self::protect_comment_string($report->ticket->comment),
            'comment' => self::protect_comment_string($report->description),
            'author' => $report->added_by->name . ' ' . $report->added_by->surname,
            'material' => [],
            'jobs' => []
        );

        foreach($report->jobs as $job)
        {
            $t = array
            (
                'id' => $job->id,
                'worker_id' => $job->user->id,
                'worker' => $job->user->name . ' ' . $job->user->surname,
                'author_id' => $job->added_by->id,
                'author' => $job->added_by->name . ' ' . $job->added_by->surname,
                'comment' => $job->description,
                'amount' => $job->suggest_amount, 
                'date' => $job->date,
                'create_date' => date("Y-m-d", strtotime($job->create_date)),
                'hours' => $job->hours,
                'km' => $job->km,
                'comments' => []
            );

            if($job->comments_thread_id)
            {
                $comments = ORM::factory('comment')->where(array
                (
                    'comments_thread_id' => $job->comments_thread_id
                ))
                ->find_all();

                foreach($comments as $c)
                {
                    $t['comments'][] = array
                    (
                        'user_id' => $c->user_id,
                        'user' => $c->user->name . ' ' . $c->user->surname,
                        'text' => $c->text,
                        'create_date' => $c->datetime
                    );
                }
            }

            $result['jobs'][] = $t;
        }

        foreach($report->job_report_materials as $material)
        {
            $result['material'][] = array
            (
                'id' => $material->id,
                'material_id' => $material->material->id,
                'name' => $material->material->name,
                'author' => $material->added_by ? ($material->added_by->name . ' ' . $material->added_by->surname) : NULL,
                'editor' => $material->last_edit_by ? ($material->last_edit_by->name . ' ' . $material->last_edit_by->surname) : NULL,
                'comment' => $material->comment,
                'quantity' => $material->quantity,
                'units' => $material->units,
                'unit_price' => $material->unit_price,
                'ean' => $material->ean,
                'serial_number' => $material->serial_number,
                'part_number' => $material->part_number,
                'create_date' => $material->create_date
            );
        }

        return $result;
    }

    /**
     * Get report material detail
     * 
     * @param int $id
     * 
     * @GET
     * @Path(/get_report_material/{id:\d+})
     */
    public function get_report_material_detail($id)
    {
        $material = new Job_report_material_Model($id);

        if(!$material->id)
        {
            return ResponseBuilder::not_found();
        }

        $result = array
        (
            'id' => $material->id,
            'material_id' => $material->material->id,
            'name' => $material->material->name,
            'author' => $material->added_by ? ($material->added_by->name . ' ' . $material->added_by->surname) : NULL,
            'editor' => $material->last_edit_by ? ($material->last_edit_by->name . ' ' . $material->last_edit_by->surname) : NULL,
            'comment' => $material->comment,
            'quantity' => $material->quantity,
            'units' => $material->units,
            'unit_price' => $material->unit_price,
            'ean' => $material->ean,
            'serial_number' => $material->serial_number,
            'part_number' => $material->part_number,
            'create_date' => $material->create_date
        );

        return $result;
    }



    /**
     * Adds new very basic ticket report
     * 
     * @POST
     * @Path(/add_report)
     */
    public function add_report($data)
    {
        $ticket_id = isset($data['id']) ? $data['id'] : null;
        $comment = isset($data['comment']) ? $data['comment'] : null;
        $username = isset($data['username']) ? $data['username'] : null;

        $api_acc_model = new Api_account_Model();
        $api_user = $api_acc_model->find_by_username($username);

        if(!$api_user->user->id)
        {
            return ResponseBuilder::not_acceptable('Access denied.');
        }

        $ticket = new Ticket_Model($ticket_id);

        if(!$ticket->id)
        {
            return ResponseBuilder::not_found(__('Ticket not found.'));
        }

        if(count($ticket->job_reports))
        {
            return ResponseBuilder::bad_request(__('Ticket report already exists.'));
        }

        try
        {
            $job_report = new Job_report_Model();

            $job_report->ticket_id = $ticket->id;
            $job_report->state = Job_report_Model::STATE_NEW;
            $job_report->user_id = $api_user->user->id; 
            $job_report->added_by_id = $api_user->user->id; 
            $job_report->description = $comment;

            $job_report->save_throwable();

            // Assign existing works
            $works = ORM::factory('job')->where('ticket_id', $ticket->id)->find_all();

            foreach($works as $work){
                $work->job_report_id = $job_report->id;
                $work->save_throwable();
            }
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e->getMessage());
        }

    }


    /**
     * Edits report comment
     * 
     * @POST
     * @Path(/edit_report)
     */
    public function edit_report($data)
    {
        $ticket_id = isset($data['id']) ? $data['id'] : null;
        $comment = isset($data['comment']) ? $data['comment'] : null;
        $state = isset($data['state']) ? $data['state'] : null;
        $username = isset($data['username']) ? $data['username'] : null;

        $api_acc_model = new Api_account_Model();
        $api_user = $api_acc_model->find_by_username($username);

        if(!$api_user->user->id)
        {
            return ResponseBuilder::not_acceptable('Access denied.');
        }

        $ticket = new Ticket_Model($ticket_id);

        if(!$ticket->id)
        {
            return ResponseBuilder::not_found(__('Ticket not found.'));
        }

        if(!count($ticket->job_reports))
        {
            return ResponseBuilder::bad_request(__('Ticket report not exists.'));
        }

        if(!Job_report_Model::check_state($state))
        {
            return ResponseBuilder::bad_request(__("Invalid state value."));
        }

        try
        {
            $job_report = $ticket->job_reports[0];

            $job_report->description = $comment;
            $job_report->state = $state;

            $job_report->save_throwable();
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e->getMessage());
        }

    }


    /**
     * Adds new ticket work
     * 
     * @POST
     * @Path(/add_work)
     */
    public function add_work($data)
    {
        $report_id = isset($data['report_id']) ? $data['report_id'] : null;
        $ticket_id = isset($data['ticket_id']) ? $data['ticket_id'] : null;
        $worker_id = isset($data['worker_id']) ? $data['worker_id'] : null;
        $comment = isset($data['comment']) ? $data['comment'] : null;
        $km = isset($data['km']) ? $data['km'] : null;
        $hours = isset($data['hours']) ? $data['hours'] : null;
        $date = isset($data['date']) ? $data['date'] : null;
        $amount = isset($data['amount']) ? $data['amount'] : null;
        $username = isset($data['username']) ? $data['username'] : null;

        $api_acc_model = new Api_account_Model();
        $api_user = $api_acc_model->find_by_username($username);


        $report = new Job_report_Model($report_id);
        $ticket = new Ticket_Model($ticket_id);
        $worker = new User_Model($worker_id);

        if(!$ticket->id && $report->id)
        {
            $ticket = new Ticket_Model($report->ticket_id);
        }

        if(!$ticket->id || !$worker->id || !$date || !$hours || !$api_user->user->id)
        {
            return ResponseBuilder::not_found();
        }

        if(!$report->id)
        {
            $report = $report->where('ticket_id', $ticket->id)->find();
        }

        // Parse hours
        $h = explode(':', $hours);
        if(count($h) < 2)
        {
            return ResponseBuilder::bad_request();
        }

        $hours = floatval($h[0]);
        $hours += floatval($h[1]) / 60;

        try
        {
            $job = new Job_Model();

            $job->user_id = $worker->id;
            $job->added_by_id = $api_user->user->id;
            $job->ticket_id = $ticket->id;
            $job->job_report_id = $report->id ? $report->id : null;
            $job->description = $comment;
            $job->date = date('Y-m-d', strtotime($date));
            $job->hours = $hours;
            $job->create_date = date('Y-m-d');
            $job->km = $km;
            $job->suggest_amount = $amount;

            $job->save_throwable();
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e->getMessage());
        }
    }

    /**
     * Returns all calendar events for given params
     * 
     * @param int $timestamp - From which time to start finding
     * 
     * @GET
     * @Path(/calendar/{timestamp:\d+})
     */
    public function calendar_events($timestamp)
    {
        // Get tickets for given techs
        $techs = filter_input(INPUT_GET, 'technicians');
        // Get tickets with given types
        $types = filter_input(INPUT_GET, 'types');
        $from = strtotime('today', $timestamp);
        $to = strtotime('today', $timestamp + (3600*24)) - 1; // Only to 23:59:59
        $username = filter_input(INPUT_GET, 'username');

        $api_acc_model = new Api_account_Model();
        $api_user = $api_acc_model->find_by_username($username);

        // Get tickets for given day
        $ticketModel = new Ticket_Model();

        $tickets = $ticketModel->get_tickets_in_interval($from, $to, NULL, $techs, $types);

        $result = array();
        $result_null = array();

        foreach($tickets as $t)
        {
            $ticket = new Ticket_Model($t->id);

            $h = 2;
            $m = 0;

            // Dont include tickets, which are DONE but are NOT DONE in given day
            if($ticket->state === Ticket_Model::STATE_DONE || 
                $ticket->state === Ticket_Model::STATE_MAKE_CONTRACT ||
                $ticket->state === Ticket_Model::STATE_FOR_INVOICING || 
                $ticket->state === Ticket_Model::STATE_AGREED)
            {
                // $agreed_datetime = strtotime($ticket->agreed_date);
                if($ticket->done_date && $ticket->state !== Ticket_Model::STATE_AGREED)
                {
                    $done_datetime = strtotime($ticket->done_date);
                    if($done_datetime < $from || $done_datetime >= $to)
                    {
                        // echo $ticket->id . '- / ';
                        continue;
                    }
                }

                if($ticket->agreed_date && $ticket->state === Ticket_Model::STATE_AGREED)
                {
                    $agreed_datetime = strtotime($ticket->agreed_date);
                    if($agreed_datetime < $from || $agreed_datetime >= $to)
                    {
                        // echo $ticket->id . ' / ';
                        continue;
                    }
                }
            }

            if($ticket->duration)
            {
                $duration = self::get_hours_from_time($ticket->duration);
                $h = $duration->hours;
                $m = $duration->minutes;
            }

            if(($ticket->agreed_date || $ticket->done_date) && $ticket->state !== Ticket_Model::STATE_PLANNED)
            {
                if($ticket->done_date && ($ticket->state == Ticket_Model::STATE_DONE || 
                    $ticket->state == Ticket_Model::STATE_FOR_INVOICING || 
                    $ticket->state == Ticket_Model::STATE_MAKE_CONTRACT))
                {
                    $from_to = date('H:i', strtotime($ticket->done_date));
                }
                else
                {
                    $from_to = date('H:i', strtotime($ticket->agreed_date)) . ' - ' . date('H:i', strtotime("+$h hours +$m minutes", strtotime($ticket->agreed_date)));
                }
            }
            else
            {
                $from_to = null;
            }

            if($ticket->planned_date_start && $ticket->planned_date_end)
            {
                $from_to_planned = date('d. m. Y', strtotime($ticket->planned_date_start)) . ' - ' . date('d. m. Y', strtotime($ticket->planned_date_end));
            }
            else
            {
                $from_to_planned = NULL;
            }

            $state_text = '';

            if($from_to)
            {
                $state_text = $from_to . ' (' . Ticket_Model::get_ticket_state($ticket->state) . ')';
            }
            else if($from_to_planned)
            {
                $state_text = $from_to_planned . ' (' . Ticket_Model::get_ticket_state($ticket->state) . ')';
            }

            // Check if current user is assigned to ticket
            $is_assigned = 0;

            if($api_user->user->id)
            {
                $a_users = $ticket->get_assigned_users();

                foreach($a_users as $a)
                {
                    if($a->user_id == $api_user->user->id)
                    {
                        $is_assigned = 1;
                        break;
                    }
                }
            }

            if($ticket->state === Ticket_Model::STATE_PLANNED)
            {
                $result_null[$ticket->id] = array
                (
                    'id' => $ticket->id,
                    'member' => $ticket->member->name,
                    'address' => $ticket->address_point->to_str(),
                    'type' => $ticket->get_ticket_type($ticket->type),
                    'comment' => self::protect_comment_string($ticket->comment),
                    'phone' => $ticket->phone,
                    'from_to' => $from_to,
                    'from_to_planned' => $from_to_planned,
                    'state' => $ticket->state,
                    'state_text' => $state_text,
                    'assigned_to' => $is_assigned,
                    'report_id' => count($ticket->job_reports) ? $ticket->job_reports[0]->id : null
                );
            }
            else
            {
                $result[$ticket->id] = array
                (
                    'id' => $ticket->id,
                    'member' => $ticket->member->name,
                    'address' => $ticket->address_point->to_str(),
                    'type' => $ticket->get_ticket_type($ticket->type),
                    'comment' => self::protect_comment_string($ticket->comment),
                    'phone' => $ticket->phone,
                    'from_to' => $from_to,
                    'from_to_planned' => $from_to_planned,
                    'state' => $ticket->state,
                    'state_text' => $state_text,
                    'assigned_to' => $is_assigned,
                    'report_id' => count($ticket->job_reports) ? $ticket->job_reports[0]->id : null
                );
            }
        }

        return array_values($result + $result_null);
    }

    /**
     * Returns number of hours/minutes from time string 
     * E.g. 00:30 => 0.5
     * 
     * @param string $time
     *
     * @return object
     */
    private static function get_hours_from_time($time)
    {
        if(!$time || !strpos($time, ':'))
        {
            if(intval($time) < 24)
            {
                return (object)array
                (
                    'hours'     => $time,
                    'minutes'   => 0
                );
            }

            return (object)array
                (
                    'hours'     => 0,
                    'minutes'   => 0
                );
        }

        $time = explode(':', $time);
        $hours = floatval($time[0]);
        $minutes = floatval($time[1]);

        return (object)array
        (
            'hours'     => $hours,
            'minutes'   => $minutes
        );
    }

    /**
     * Returns all changes for given ticket
     * 
     * @GET
     * @Path(/changes/{id:\d+})
     */
    public function get_ticket_changes($id)
    {
        $ticket = new Ticket_Model($id);

        if(!$ticket->id)
        {
            return ResponseBuilder::not_found('Ticket was not found.');
        }

        $ticket_ch = new Tickets_change_Model();

        $changes = $ticket_ch->get_all_ticket_changes($ticket->id);

        $attribute_names = array_map('__', $ticket->get_enum_attributes());

        $result = array();

        foreach($changes as $id)
        {
            $result[$id] = array();

            $t_ch = new Tickets_change_Model($id);

            foreach($t_ch->tickets_changes_details as $change)
            {
                $attr = $change->attribute;
                if(array_key_exists($attr, $attribute_names))
                {
                    $attr = $attribute_names[$attr];
                }

                $from = $change->old_value != '' ? $ticket->call_attribute_callback($attr, $change->old_value) : '[' . __('Empty') . ']';
			    $to = $change->new_value != '' ? $ticket->call_attribute_callback($attr, $change->new_value) : '[' . __('Empty') . ']';

                $result[$id][] = array
                (
                    'attribute' => $attr,
                    'old_value' => $from,
                    'new_value' => $to
                );
            }
        }

        return $result;
    }


    /**
     * Search tickets for given type and query
     * 
     * @GET
     * @Path(/search)
     */
    public function search()
    {
        $type = intval(filter_input(INPUT_GET, 'type'));
        $query = filter_input(INPUT_GET, 'q');

        // Default value if missing
        $type = !$type ? self::SEARCH_FULLTEXT : $type;

        if(!$query || text::trim($query) == '')
        {
            return ResponseBuilder::no_content();
        }

        $ticket_model = new Ticket_Model();
        
        $limit = 50;

        $data = [];

        switch($type)
        {
            case self::SEARCH_FULLTEXT:
                $data = $ticket_model->search_fulltext($query, $limit);
                break;

            case self::SEARCH_BY_MEMBER:
                $data = $ticket_model->search_by_member($query, $limit);
                break;

            case self::SEARCH_BY_ADDRESS_POINT:
                $data = $ticket_model->search_by_address_point($query, $limit);
                break;
        }

        $result = array();

        foreach($data as $row)
        {
            $t = new Ticket_Model($row->id);

            if(!$t->id)
            {
                continue;
            }

            $result[] = array
            (
                'id' => $t->id,
                'type' => $t->get_ticket_type($t->type),
                'create_datetime' => date('d.m.Y', strtotime($t->create_date)),
                'state' => $t->state,
                'address_point' => $t->address_point->to_str(),
                'member' => $t->member ? $t->member->name : "",
            );
        }
        
        return $result;
    }

    /**
     * Deletes attachment for given ticket
     * 
     * @POST
     * @Path(/delete/attachment)
     */
    public function delete_attachment($data)
    {
        $ticket_id = isset($data['ticket_id']) ? $data['ticket_id'] : NULL; 
        $attachment_id = isset($data['attachment_id']) ? $data['attachment_id'] : NULL; 

        $ticket = new Ticket_Model($ticket_id);
        $attachment = new File_Model($attachment_id);

        if(!$ticket->id)
        {
            return ResponseBuilder::not_found('Ticket not found.');
        }

        if(!$attachment->id)
        {
            return ResponseBuilder::not_found('Attachment not found.');
        }

        // Check if attachment is assigned to the ticket
        if(!$ticket->has_attachment($attachment->id))
        {
            return ResponseBuilder::bad_request('Attachment is not assigned to the given ticket.');
        }

        try
        {
            $attachment->transaction_start();

			$ticket->remove($attachment);
            $ticket->save_throwable();
            
            $path = $attachment->path;

            $attachment->delete_throwable();

            @unlink(Config::get('files_basepath') . $path);
            
            $attachment->transaction_commit();
            
			status::success('Attachment successfully deleted');
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e);
        }

        return ResponseBuilder::ok();
    }

    /**
     * Adds new attachment to the ticket
     * 
     * @POST
     * @Path(/add_attachment)
     */
    public function add_attachment($data)
    {
        $fileData = isset($data['file']) ? $data['file'] : NULL;
        $ticket_id = isset($data['ticket_id']) ? $data['ticket_id'] : NULL;
        $fileName = isset($data['name']) ? text::cs_utf2ascii($data['name']) : NULL;
        $comment = isset($data['comment']) ? $data['comment'] : NULL;
        $username = isset($data['username']) ? $data['username'] : NULL;
        $suffix = isset($data['suffix']) ? $data['suffix'] : NULL;

        $ticket = new Ticket_Model($ticket_id);
        $api_acc_model = new Api_account_Model();
        $fileModel = new File_Model();
        $api_user = $api_acc_model->find_by_username($username);
        
        if(!$ticket->id)
        {
            return ResponseBuilder::not_found('Ticket not found.');
        }

        if(!$api_user->user->id)
        {
            return ResponseBuilder::not_found('Api user not found.');
        }

        if(!$suffix)
        {
            return ResponseBuilder::not_found('Invalid file type.');
        }

        if(!$fileName || text::trim($fileName == ''))
        {
            $fileName = strtotime('now');
        }

        try
        {
            $ticket->transaction_start();

            //check if directory exists or create appropriate directory
            if (File_Model::check_path($ticket_id, 'tickets_attachments'))
            {
                $directory = 'tickets_attachments/' . $ticket_id . '/';
            }
            else
            {
                throw new Exception('Permission denied.');
            }

            $fileName = text::rtrim($fileName, $suffix);
            $fileName = text::rtrim($fileName, '.');

            $iterator = 1;
            $file_append = '';
            do
            {
                $exists = $fileModel->file_path_exists($directory . $fileName . $file_append . ".$suffix");

                if($exists)
                {
                    $file_append = '('. $iterator . ')';
                }

                $iterator++;
            }
            while ($exists);

            // Decode file and save to the folder
            $file_path = Config::get('files_basepath') . $directory . $fileName . $file_append . ".$suffix";
            $file = fopen($file_path, 'wb');
            fwrite($file, base64_decode($fileData));
            fclose($file);

            $fileModel->name = $fileName . $file_append . ".$suffix";
            $fileModel->comment = $comment;
            $fileModel->mime = mime_content_type($file_path);
            $fileModel->path = $directory . $fileName . $file_append . ".$suffix";
            $fileModel->size = filesize($file_path);
            $fileModel->hash = sha1_file($file_path, true);
            $fileModel->created = date("Y-m-d H:i:s");
            $fileModel->creator_id = $api_user->user->id;
            $fileModel->file_category_id = File_category_Model::T_TICKET_ATTACHMENTS;
            $fileModel->save_throwable();

            $ticket->add($fileModel);

            $ticket->save_throwable();

            $ticket->transaction_commit();

        }
        catch(Exception $e)
        {
            $ticket->transaction_rollback();
            return ResponseBuilder::server_error($e);
        }

        return ResponseBuilder::ok();
    }

    private static function protect_comment_string($comment, $to_html = FALSE)
    {
        $comment = text::trim($comment);
        if($to_html)
        {
            $comment = preg_replace('/\n+/', '<br>', $comment);
        }
        else
        {
            // Proccess comment spaces
            $comment = str_replace('<br>', "\n", $comment);
            $comment = preg_replace('/<\/p>/', "</p>\n", $comment);
            $comment = preg_replace('/\n+\s+/', "\n", $comment);
            $comment = str_replace('&nbsp;', " ", $comment);
            $comment = preg_replace('/\s+$/', "", $comment);
            $comment = strip_tags($comment);
        }

        return $comment;
    }


    /**
     * Returns detail of ticket
     * 
     * @GET 
     * @Path(/detail/{id:\d+})
     */
    public function show($id)
    {
        $ticket = new Ticket_Model($id);
        
        if(!$ticket->id)
        {
            return ResponseBuilder::not_found('Ticket was not found.');
        }

        $techs = $ticket->get_assigned_users();
        $techs_string = '';

        foreach($techs as $t)
        {
            $techs_string .= $t->name . ', ';
        }

        $techs_string = text::rtrim(text::trim($techs_string), ',');

        $comments = $ticket->get_comments(NULL, 0, 'create_date', 'ASC');
        $comment_arr = [array
            (
                'user' => $ticket->user_id ? $ticket->user->name . " " . $ticket->user->surname : __("Automatic comment"),
                'comment' => self::protect_comment_string($ticket->comment),
                'date' => date('H:i d.m.Y', strtotime($ticket->create_date))    
            )
        ];

        foreach($comments as $c)
        {
            $comment_arr[] = array
            (
                'user' => $c->user_name,
                'comment' => self::protect_comment_string($c->comment),
                'date' => date('H:i d.m.Y', strtotime($c->create_date)) 
            );
        }

        $ticket_ch = new Tickets_change_Model();

        $changes = $ticket_ch->get_all_ticket_changes($ticket->id);

        $attribute_names = array_map('__', $ticket->get_enum_attributes());

        $all_changes = array();

        foreach($changes as $id)
        {
            $t_ch = new Tickets_change_Model($id);

            $chs = array
            (
                'id' => $id,
                'datetime' => date('H:i d.m.Y', strtotime($t_ch->create_date)),
                'author' => $t_ch->user->name . ' ' . $t_ch->user->surname,
                'detail' => array()
            );

            foreach($t_ch->tickets_changes_details as $change)
            {
                $attr = $change->attribute;

                $from = $change->old_value != '' ? strip_tags($ticket->call_attribute_callback($attr, $change->old_value)) : '[' . __('Empty') . ']';
                $to = $change->new_value != '' ? strip_tags($ticket->call_attribute_callback($attr, $change->new_value)) : '[' . __('Empty') . ']';

                if(array_key_exists($attr, $attribute_names))
                {
                    $attr = $attribute_names[$attr];
                }

                $chs['detail'][] = array
                (
                    'attribute' => $attr,
                    'old_value' => $from,
                    'new_value' => $to
                );
            }

            $all_changes[] = $chs;
        }

        // Get attachments
        $attachments = [];
        $att = $ticket->get_ticket_attachments();

        foreach($att as $a)
        {
            $filePath = str_replace(['var', 'www', 'html', 'freenetis'], '', Config::get('files_basepath'));
            $filePath = '/' . text::ltrim($filePath, '/');
            $filePath = url::base() . text::ltrim($filePath, "/") . $a->path;

            $attachments[] = array
            (
                'id'    => $a->id,
                'name' => $a->name,
                'comment' => $a->comment,
                'mime'  => $a->mime,
                'author' => $a->added_by, 
                'size'  => $a->size,
                'url'   => $filePath
            );
        }

        $state_text = '';

        $time = date::parse_time($ticket->duration);
        $h = $time->hours;
        $m = $time->minutes;

        if($ticket->state == Ticket_Model::STATE_AGREED || 
            ($ticket->state == Ticket_Model::STATE_IN_PROGRESS && $ticket->agreed_date))
        {
            if($h || $m)
            {
                $end = $h ? strtotime("+$h hours", strtotime($ticket->agreed_date)) : null;
                $end = $m ? strtotime("+$m minutes", $end ? $end : strtotime($ticket->agreed_date)) : $end;
            }

            $state_text = Ticket_Model::get_ticket_state($ticket->state) . ' (' . date('d.m.Y H:i', strtotime($ticket->agreed_date)) . (isset($end) && $end ? " - " . date('H:i', $end) : '') . ')';
        }
        else if($ticket->state == Ticket_Model::STATE_DONE || 
            $ticket->state == Ticket_Model::STATE_FOR_INVOICING || 
            $ticket->state == Ticket_Model::STATE_MAKE_CONTRACT)
        {
            $state_text = Ticket_Model::get_ticket_state($ticket->state) . ' (' . date('d.m.Y H:i', strtotime($ticket->done_date)) . ')';  
        }
        else if($ticket->state == Ticket_Model::STATE_PLANNED || $ticket->state == Ticket_Model::STATE_IN_PROGRESS)
        {
            $state_text = Ticket_Model::get_ticket_state($ticket->state) . ' (' . date('d.m.Y', strtotime($ticket->planned_date_start)) . ' - ' . date('d.m.Y', strtotime($ticket->planned_date_end)) .')';  
        }
        else
        {
            $state_text = Ticket_Model::get_ticket_state($ticket->state);
        }

        // Check, if ticket report exists
        $report_id = count($ticket->job_reports) ? $ticket->job_reports[0]->id : NULL;

        return array
        (
            "id" => $ticket->id,
            'state' => $ticket->state,
            'state_text' => $state_text,
            'priority' => $ticket->priority,
            'type' => $ticket->get_ticket_type($ticket->type),
            "member"  => $ticket->name,
            "member_id"  => $ticket->member->id,
            'duration' => $ticket->duration,
            'planned_start' => $ticket->planned_date_start ? date('d.m.Y', strtotime($ticket->planned_date_start)) : '',
            'planned_end' => $ticket->planned_date_end ? date('d.m.Y', strtotime($ticket->planned_date_end)) : '',
            'done_date' => $ticket->done_date ? date('d.m.Y - H:i', strtotime($ticket->done_date)) : '',
            'agreed_date' => $ticket->agreed_date ? date('d.m.Y - H:i', strtotime($ticket->agreed_date)) : '',
            'created' => $ticket->create_date ? date('d.m.Y - H:i', strtotime($ticket->create_date)) : '',
            "comment"   => self::protect_comment_string($ticket->comment),
            "address_point_id" => $ticket->address_point_id,
            "address" => $ticket->address_point->to_str(),
            "added_by"   => $ticket->user->name . " " . $ticket->user->surname,
            "email"     => $ticket->email,
            "phone"     => $ticket->phone,
            'technicians' => $techs_string,
            'comments' => $comment_arr,
            'changes' => $all_changes,
            'attachments' => $attachments,
            'report_id' => $report_id
        );
    }


    /**
     * Returns required data to the ticket editor
     * 
     * @GET 
     * @Path(/edit/{id:\d+})
     */
    public function get_editor_data($id)
    {
        $ticket = new Ticket_Model($id);
        
        if(!$ticket->id)
        {
            return ResponseBuilder::not_found('Ticket was not found.');
        }

        // Get assigned technicians
        $techs = $ticket->get_assigned_users();
        $assigned_techs = array();

        foreach($techs as $t)
        {
            $assigned_techs[] = $t->user_id;
        }

        // Get all technicians
        $user_model = new User_Model();
		$all_techs = $user_model->select_list_to_ticket();

        // Get all ticket types
        $enum_type_model = new Enum_type_Model();
        $all_types = $enum_type_model->get_values(Enum_type_Model::TICKET_TYPE_ID);
        asort($all_types);

        return array
        (
            "id" => $ticket->id,
            'state' => $ticket->state,
            'all_states' => self::transform_array(array_map('__', Ticket_Model::get_all_ticket_states())),
            'priority' =>$ticket->priority,
            'all_priorities' => self::transform_array(array_map('__', Ticket_Model::get_all_ticket_priorities())),
            'type' => $ticket->type,
            'all_types' => self::transform_array($all_types),
            "member_id"  => $ticket->member_id,
            "member_name"  => $ticket->member->name,
            'planned_start' => $ticket->planned_date_start ? date('Y-m-d', strtotime($ticket->planned_date_start)) : '',
            'planned_end' => $ticket->planned_date_end ? date('Y-m-d', strtotime($ticket->planned_date_end)) : '',
            'done_date' => $ticket->done_date ? date('Y-m-d H:i', strtotime($ticket->done_date)) : '',
            'agreed_date' => $ticket->agreed_date ? date('Y-m-d H:i', strtotime($ticket->agreed_date)) : '',
            'duration' => $ticket->duration,
            "comment"   => self::protect_comment_string($ticket->comment),
            "address" => $ticket->address_point->to_str(),
            "added_by"   => $ticket->user->name . " " . $ticket->user->surname,
            "email"     => $ticket->email,
            "phone"     => $ticket->phone,
            'technicians' => array
            (
                "assigned"  => $assigned_techs,
                "all"       => self::transform_array($all_techs)
            ),
        );
    }

    /**
     * Edits ticket
     * 
     * @POST 
     * @Path(/edit)
     */
    public function edit($data)
    {
        $ticket_id = isset($data['ticket_id']) ? $data['ticket_id'] : NULL;
        $member_id = isset($data['member_id']) ? $data['member_id'] : NULL;
        $member = isset($data['member']) ? $data['member'] : NULL;
        $address_point_id = isset($data['address_point_id']) ? $data['address_point_id'] : NULL;
        $email = isset($data['email']) ? $data['email'] : NULL;
        $phone = isset($data['phone']) ? $data['phone'] : NULL;
        $comment = isset($data['comment']) ? $data['comment'] : NULL;
        $state = isset($data['state']) ? $data['state'] : NULL;
        $priority = isset($data['priority']) ? $data['priority'] : NULL;
        $duration = isset($data['duration']) ? $data['duration'] : NULL;
        $planned_date_start = isset($data['planned_date_start']) ? date("Y-m-d", strtotime($data['planned_date_start'])) : NULL;
        $planned_date_end = isset($data['planned_date_end']) ? date("Y-m-d", strtotime($data['planned_date_end'])) : NULL;
        $agreed_date = isset($data['agreed_date']) ? date("Y-m-d H:i:s", strtotime($data['agreed_date'])) : NULL;
        $technicians = isset($data['technicians']) ? $data['technicians'] : NULL;
        $type = isset($data['type']) ? $data['type'] : NULL;
        $username = isset($data['username']) ? $data['username'] : NULL;
        $done_date = isset($data['done_date']) ? date('Y-m-d H:i:s', strtotime($data['done_date'])) : date('Y-m-d H:i:s');

        $api_acc_model = new Api_account_Model();

        $api_user = $api_acc_model->find_by_username($username);

        $ticket = new Ticket_Model($ticket_id);

        /* Get users */
		$user_model = new User_Model();
		$users = $user_model->select_list_to_ticket();

        if(!$ticket->id || !$api_user->user_id)
        {
            return ResponseBuilder::not_found();
        }

        $main_user = new User_Model($api_user->user_id);

        // Save dates by state
        try
        {
            $ticket->transaction_start();

            $old_ticket = clone $ticket;

            $old_adp = new Address_point_Model($ticket->address_point_id);

            // Check planned_dates
            $temp = Ticket_Model::check_planned_dates_interval($planned_date_start, $planned_date_end);
            $planned_date_start = $temp->from;
            $planned_date_end = $temp->to;

            //Get assigned users
            $assigned_users = array();
            $temp_au = $ticket->get_assigned_users();

            foreach ($temp_au as $record)
            {
                $assigned_users[] = $record->user_id;
            }

            // Change only member/address_point
            if(!$state)
            {
                $ticket->address_point_id = $address_point_id ? $address_point_id : $ticket->address_point_id;
                $ticket->member_id = $member_id ? $member_id : $ticket->member_id;
                $ticket->name = $member ? $member : $ticket->name;
                $ticket->phone = $phone ? $phone : $ticket->phone;
                $ticket->email = $email ? $email : $ticket->email;
            }
            else
            {
                $rem_model = new Tickets_reminder_Model();

                // Save dates by state
                if ($state == Ticket_Model::STATE_NEW)
                {
                    $ticket->planned_date_start = NULL;
                    $ticket->planned_date_end = NULL;
                    $ticket->agreed_date = NULL;
                    $ticket->done_date = NULL;
                    // Remove all reminders
                    $rem_model->remove_all_reminders($ticket->id);
                }
                else if ($state == Ticket_Model::STATE_PLANNED)
                {
                    $ticket->planned_date_start = $planned_date_start;
                    $ticket->planned_date_end = $planned_date_end;
                    $ticket->agreed_date = NULL;
                    $ticket->done_date = NULL;
                    // Remove all reminders
                    $rem_model->remove_all_reminders($ticket->id);
                }
                else if($state == Ticket_Model::STATE_IN_PROGRESS)
                {
                    $ticket->done_date = NULL;
                    $ticket->agreed_date = $ticket->state == Ticket_Model::STATE_AGREED ? $ticket->agreed_date : NULL;
                }
                else if ($state == Ticket_Model::STATE_AGREED)
                {
                    $ticket->agreed_date = $agreed_date;
                    $ticket->done_date = NULL;
                }
                else if ($state == Ticket_Model::STATE_DONE || 
                        $state == Ticket_Model::STATE_FOR_INVOICING || 
                        $state == Ticket_Model::STATE_MAKE_CONTRACT)
                {
                    $ticket->done_date = $done_date;
                }
                else
                {
                    throw new Exception("Wrong ticket state.");
                }

                $ticket->address_point_id = $address_point_id ? $address_point_id : $ticket->address_point_id;
                $ticket->comment = $comment ? self::protect_comment_string($comment, TRUE) : $ticket->comment;
                $ticket->type = $type && $ticket->is_valid_type($type) ? $type : $ticket->type;
                $ticket->member_id = $member_id ? $member_id : $ticket->member_id;
                $ticket->name = $member ? $member : $ticket->name;
                $ticket->state = $state ? $state : $ticket->state;
                $ticket->priority = $priority ? $priority : $ticket->priority;
                $ticket->duration = $duration ? $duration : $ticket->duration;
                $ticket->phone = $phone ? $phone : $ticket->phone;
                $ticket->email = $email ? $email : $ticket->email;
            }

            // Get changes and save
            $ticket_changes = $ticket->get_ticket_changes();

            if(count($ticket_changes))
            {
                $ticket_changes_model = new Tickets_change_Model();
                $ticket_changes_model->ticket_id = $ticket->id;
                $ticket_changes_model->user_id = $api_user->user_id;

                $ticket_changes_model->save_throwable();

                // Save changes detail
                foreach($ticket_changes as $attr => $values)
                {
                    $ticket_change_detail = new Tickets_changes_detail_Model();

                    $ticket_change_detail->tickets_change_id = $ticket_changes_model->id;
                    $ticket_change_detail->attribute = $attr;
                    $ticket_change_detail->old_value = $values['old'];
                    $ticket_change_detail->new_value = $values['new'];

                    $ticket_change_detail->save_throwable();
                }
            }

            $ticket->save_throwable();
            $old_techs = $assigned_users;
            $techs = !is_array($technicians) ? $old_techs : $technicians;

            // Delete old and save new assigned technicians
            $ticket->delete_assigned_technicians();

            foreach ($techs as $user_id)
            {
                $user = new User_Model($user_id);
                $ticket->add($user);
            }

            $ticket->save_throwable();

            // Send notification users watching current ticket
            if(count($ticket_changes) > 0 || count(array_diff($old_techs, $techs)) > 0 || count(array_diff($techs, $old_techs)) > 0)
            {
                $watcher = new Watcher_Model();
                $TSC = new Ticket_system_Controller();

                $address_point = new Address_point_Model($address_point_id);

                // Send info about ticket editing
                $message_model = new Message_Model();
                $message = $message_model->get_message_by_type(Message_Model::TICKET_EDIT);

                // Get and compare address points
                $old_ap = ($old_adp->street ? $old_adp->street->street : $old_adp->town->quarter)
                        . ' ' . $old_adp->street_number . ', ' . $old_adp->town->town;
                $new_ap = ($address_point->street ? $address_point->street->street : $address_point->town->quarter)
                        . ' ' . $address_point->street_number . ', ' . $address_point->town->town;
                $message_data = $TSC->get_ticket_changes_to_message($old_ticket, $ticket, $old_techs, $techs, $api_user->user_id);
                $message_data['address'] = Ticket_system_Controller::compare_changes($old_ap, $new_ap);

                $ticket_title = !$ticket->title ? ($ticket->name ? $ticket->name : $ticket->member->name) : htmlspecialchars_decode($ticket->title);
                $email_subject = "#$ticket->id - $ticket_title";

                $watcher->send_messages_by_object(
                    Watcher_Model::TICKET, 
                    $ticket->id, 
                    $email_subject,
                    $message, 
                    $message_data, 
                    Settings::get('ticket_watching_enabled') && Settings::get("ticket_watching_edit"));
            }

            // Send phone notifications
            if(module::e('mobile_app') && Settings::get('notification_phone_enabled') && (count($ticket_changes) > 0 || count(array_diff($techs, $old_techs)) > 0 || count(array_diff($old_techs, $techs)) > 0))
            {
                $api_account_token_model = new Api_account_device_Model();
                $notification_model = new Phone_notifications();

                // Dont notify editor!
                $new_techs = array_diff($techs, $old_techs, [$main_user->id]);
                $users = array_diff(array_flip($users) + $techs, [$main_user->id], $new_techs);

                // Get tokens
                $tokens = $api_account_token_model->get_users_tokens($users, [$api_account_token_model::T_TICKET_EDIT, $api_account_token_model::T_TICKET_OWN]);
                $new_techs_tokens = $api_account_token_model->get_users_tokens($new_techs, $api_account_token_model::T_TICKET_OWN);

                // Define notification body data
                $data = array
                (
                    'id' => $ticket->id,
                    'author' => $main_user->name . ' ' . $main_user->surname 
                );
                
                $body =  $ticket->name . ' - ' . $ticket->get_ticket_type($ticket->type);

                $notification_model->send_notifications(__('Ticket edited') . ' [' . $ticket->id . ']', $body, Phone_notifications::T_TICKET, $data, $tokens);
                $notification_model->send_notifications(__('Ticket assigned') . ' [' . $ticket->id . ']', $body, Phone_notifications::T_TICKET, $data, $new_techs_tokens);
            }

            $ticket->transaction_commit();
        }
        catch(Exception $e)
        {
            $ticket->transaction_rollback();
            return ResponseBuilder::server_error($e);
        }

        return ResponseBuilder::no_content();
    }

    /**
     * Returns required data for adding new tickets
     * 
     * @GET 
     * @Path(/add/)
     */
    public function get_add_data()
    {
        // Get all technicians
        $user_model = new User_Model();
		$all_techs = $user_model->select_list_to_ticket();

        // Get all ticket types
        $enum_type_model = new Enum_type_Model();
        $all_types = $enum_type_model->get_values(Enum_type_Model::TICKET_TYPE_ID);
        asort($all_types);

        // Get enabled country codes
        $countries = ORM::factory('country')
            ->where('enabled', 1)
            ->select_list('id', 'country_code');

        return array
        (
            'all_states' => self::transform_array(array_map('__', Ticket_Model::get_all_ticket_states())),
            'all_priorities' => self::transform_array(array_map('__', Ticket_Model::get_all_ticket_priorities())),
            'all_types' => self::transform_array($all_types),
            'all_technicians' =>self::transform_array($all_techs),
            'country_codes' => self::transform_array($countries),
        );
    }

    /**
     * Returns required data for FAST adding of new tickets
     * 
     * @GET 
     * @Path(/addFast/)
     */
    public function get_fast_add_data()
    {
        // Get all ticket types
        $enum_type_model = new Enum_type_Model();
        $all_types = $enum_type_model->get_values(Enum_type_Model::TICKET_TYPE_ID);
        asort($all_types);

        $member_id = Settings::get('default_member_fast_add');
        $member = new Member_Model($member_id);
        $default_type = Settings::get('default_ticket_fast_add');

        $user = new User_Model($member->get_main_user());
        $phone = '';

        if($user->id)
        {
            $contacts = $this->get_contacts($user->id, Contact_Model::TYPE_PHONE);

            if(count($contacts))
            {
                $phone = $contacts[0];
            }
        }

        return array
        (
            'all_states' => self::transform_array(array_map('__', Ticket_Model::get_all_ticket_states())),
            'all_priorities' => self::transform_array(array_map('__', Ticket_Model::get_all_ticket_priorities())),
            'all_types' => self::transform_array($all_types),
            'type' => $default_type,
            'member' => array
            (
                'id' => $member->id,
                'name' => $member->name,
                'address_point_id' => $member->address_point_id,
                'address_point' => $member->address_point->to_str(),
                'phone' => $phone
            )
        );
    }

    /**
     * Adds new ticket
     * 
     * @POST 
     * @Path(/add/)
     */
    public function add($data)
    {
        $member_id = isset($data['member_id']) && $data['member_id'] ? $data['member_id'] : NULL;
        $member = isset($data['member']) ? text::trim($data['member']) : NULL;
        $address_point_id = isset($data['address_point_id']) && $data['address_point_id'] ? $data['address_point_id'] : NULL;
        $email = isset($data['email']) ? $data['email'] : NULL;
        $phone = isset($data['phone']) ? strval($data['phone']) : NULL;
        $phone_country_code = isset($data['phone_country_code']) ? strval($data['phone_country_code']) : NULL;
        $comment = isset($data['comment']) ? $data['comment'] : NULL;
        $state = isset($data['state']) ? $data['state'] : NULL;
        $priority = isset($data['priority']) ? $data['priority'] : NULL;
        $duration = isset($data['duration']) ? $data['duration'] : NULL;
        $planned_date_start = isset($data['planned_date_start']) ? date("Y-m-d", strtotime($data['planned_date_start'])) : NULL;
        $planned_date_end = isset($data['planned_date_end']) ? date("Y-m-d", strtotime($data['planned_date_end'])) : NULL;
        $technicians = isset($data['technicians']) ? $data['technicians'] : NULL;
        $type = isset($data['type']) ? $data['type'] : NULL;
        $doneDate = isset($data['done_date']) ? date("Y-m-d H:i:s", strtotime($data['done_date'])) : NULL;
        $agreed_date = isset($data['agreed_date']) ? date("Y-m-d H:i:s", strtotime($data['agreed_date'])) : NULL;
        $username = isset($data['username']) ? $data['username'] : NULL;
        $fastAdd = isset($data['fastAdd']) ? true : false;

        $api_acc_model = new Api_account_Model();
        $api_user = $api_acc_model->find_by_username($username);

        /* Get users */
		$user_model = new User_Model();
		$users = $user_model->select_list_to_ticket();

        if(!$api_user || !$api_user->id)
        {
            return ResponseBuilder::not_found();
        }

        $main_user = new User_Model($api_user->user_id);

        $ticket = new Ticket_Model();

        if(!$ticket->is_valid_type($type) || !$ticket->is_valid_state($state))
        {
            return ResponseBuilder::bad_request();
        }


        // If phone county code == default, then hide
        $default_country = new Country_Model(Settings::get('default_country'));
        if($default_country->id && $phone_country_code == $default_country->country_code)
        {
            $phone_country_code = '';
        }

        if($fastAdd && empty($technicians))
        {
            $technicians = explode(',', Settings::get('default_techs_fast_add'));
        }

        // Check planned_dates
        $planned_dates = Ticket_Model::check_planned_dates_interval($planned_date_start, $planned_date_end);
        $planned_date_start = $planned_dates->from;
        $planned_date_end = $planned_dates->to;

        try
        {
            $ticket->transaction_start();

            // Save dates by state
            if ($state == Ticket_Model::STATE_NEW)
            {
                $ticket->planned_date_start = NULL;
                $ticket->planned_date_end = NULL;
                $ticket->agreed_date = NULL;
                $ticket->done_date = NULL;
            }
            else if ($state == Ticket_Model::STATE_PLANNED)
            {
                $ticket->planned_date_start = $planned_date_start;
                $ticket->planned_date_end = $planned_date_end;
                $ticket->done_date = NULL;
            }
            else if ($state == Ticket_Model::STATE_AGREED || $state == Ticket_Model::STATE_IN_PROGRESS)
            {
                $ticket->agreed_date = $agreed_date;
                $ticket->done_date = NULL;
            }
            else if ($state == Ticket_Model::STATE_DONE || 
                    $state == Ticket_Model::STATE_FOR_INVOICING || 
                    $state == Ticket_Model::STATE_MAKE_CONTRACT)
            {
                $ticket->done_date = $doneDate;
            }
            else
            {
                throw new Exception("Wrong ticket state.");
            }

            $ticket->address_point_id = $address_point_id;
            $ticket->name = $member;
            $ticket->type = $type;
            $ticket->state = $state;
            $ticket->priority = $priority;
            $ticket->member_id = $member_id;
            $ticket->duration = $duration;
            $ticket->comment = self::protect_comment_string($comment, true);
            $ticket->email = $email;
            $ticket->phone = $phone_country_code . $phone;
            $ticket->user_id = $api_user->user->id;
            
            $ticket->save_throwable();

            // Add technicians
            $techs_text = '';
            foreach ($technicians as $user_id)
            {
                $user = new User_Model($user_id);
                if(!$user->id)
                {
                    continue;
                }

                $ticket->add($user);

                $techs_text .= $user->name . ' ' . $user->surname . ', ';
            }

            $ticket->save_throwable();

            // Add watchers
            // Send notif to watchers?
            if(Settings::get('ticket_watching_enabled') || Settings::get('ticket_notification_technicians'))
            {
                $aro_group_id = Settings::get('ticket_watching_aro_group_id');

                $watcher = new Watcher_Model();
                $message_model = new Message_Model();

                // Set new watching rule
                $watcher->add_group_to_object($aro_group_id, Watcher_Model::TICKET, $ticket->id);

                $message_data = array
                (
                    'user'	=> $ticket->user->name . ' ' . $ticket->user->surname,
                    'name'	=> $ticket->name,
                    'address' => $ticket->address_point,
                    'contact' => html::anchor("tel:$ticket->phone", $ticket->phone) . ' ; ' . html::anchor("mailto:$ticket->email", $ticket->email),
                    'type'	=> $ticket->get_ticket_type($ticket->type),
                    'comment'	=> $ticket->comment,
                    'priority'	=> $ticket->get_ticket_priority($ticket->priority),
                    'state'	=> $ticket->get_ticket_state($ticket->state),
                    'planned_date_start' => $ticket->planned_date_start ? date('H:i - d.m.Y', strtotime($ticket->planned_date_start)) : __('Not planned'),
                    'planned_date_end' => $ticket->planned_date_end ? date('H:i - d.m.Y', strtotime($ticket->planned_date_end)) : __('Not planned'),
                    'agreed_on' => $ticket->agreed_date ? date('H:i - d.m.Y', strtotime($ticket->agreed_date)) : __('Not agreed'),
                    'duration'	=> $ticket->duration ? $ticket->duration . 'h' : __('Not set'),
                    'link'	=> html::anchor(url_lang::base() . 'ticket_system/show/' . $ticket->id, 'Link'),
                    'techs'	=> $techs_text
                );

                // Send info about new ticket if required
                if(Settings::get('ticket_watching_enabled') && Settings::get("ticket_watching_add"))
                {
                    $message_new = $message_model->get_message_by_type(Message_Model::TICKET_NEW);
                    $ticket_title = !$ticket->title ? ($ticket->name ? $ticket->name : $ticket->member->name) : htmlspecialchars_decode($ticket->title);
					$email_subject = "#$ticket->id - $ticket_title";;

                    // Send notification about new ticket added
                    $watcher->send_messages_by_object(
                        Watcher_Model::TICKET, 
                        $ticket->id, 
                        $email_subject,
                        $message_new, 
                        $message_data, 
                        True);
                }

                // Send notification to technicians
                if(count($technicians) && Settings::get('ticket_notification_technicians'))
                {
                    $message_tech = $message_model->get_message_by_type(Message_Model::TICKET_NOTIF_TECHS);
                    $email_tech_subject = __('New ticket assigned to you');
                    $message_text = $message_tech->email_text;

                    // Proccess message text
                    foreach($message_data as $key => $value)
                    {
                        $message_text = str_replace("{{{$key}}}", $value, $message_text);
                    }

                    // Set watching to technicians?
                    if(Settings::get('ticket_technicians_autowatch'))
                    {
                        $watcher->add_watchers_to_object($technicians, Watcher_Model::TICKET, $ticket->id);

                        $message_suffix = __('You will be automatically informed on future ticket changes.');
                        $message_suffix .= ' ' .  __('Ticket watching can be turned off in %s.', html::anchor(url_lang::base() . 'ticket_system/show/' . $ticket->id, __('here')));

                        $message_text .= '<br/><label style="color: red;">' . $message_suffix . '</label>';
                    }
                    
                    foreach($technicians as $user_id)
                    {
                        Mail_message_Model::create(
                            User_Model::ASSOCIATION, $user_id,
                            htmlspecialchars($email_tech_subject),
                            $message_text
                        );
                    }
                }
                
                // Send phone notifications
				if(module::e('mobile_app') && Settings::get('notification_phone_enabled'))
				{
					$api_account_token_model = new Api_account_device_Model();
                    $notification_model = new Phone_notifications();
                    
                    $technicians = array_diff($technicians, [$main_user->id]);
                    $users = array_diff(array_flip($users), [$main_user->id]);

					// Get tokens
					$techs_tokens = $api_account_token_model->get_users_tokens($technicians, $api_account_token_model::T_TICKET_OWN);
					// Delete techs from user list
					$users = array_diff($users, $technicians);
					$all_tokens = $api_account_token_model->get_users_tokens($users, $api_account_token_model::T_TICKET_NEW);
                    
					// Define notification body data
					$data = array
					(
						'id' => $ticket->id,
						'author' => $main_user->name . ' ' . $main_user->surname 
                    );
                    
					$body =  $ticket->name . ' - ' . $ticket->get_ticket_type($ticket->type);

					$notification_model->send_notifications(__('New ticket assigned') . ' [' . $ticket->id . ']', $body, Phone_notifications::T_TICKET, $data, $techs_tokens);
					$notification_model->send_notifications(__('New ticket') . ' [' . $ticket->id . ']', $body, Phone_notifications::T_TICKET, $data, $all_tokens);
				}
            }
            
            $ticket->transaction_commit();
        }
        catch(Exception $e)
        {
            $ticket->transaction_rollback();
            return ResponseBuilder::server_error($e);
        }

        return ['id' => $ticket->id];
    }

    /**
     * 
     */
    public static function transform_array($arr)
    {
        $result = array();

        foreach($arr as $id => $val)
        {
            $result[] = array
            (  
                'id' => $id,
                'value' => $val
            );
        }

        return $result;
    }

    /**
     * @GET 
     * @Path(/comments/get/{id:\d+})
     */
    public function get_comments($id)
    {
        $ticket = new Ticket_Model($id);
        
        if(!$ticket->id)
        {
            return ResponseBuilder::not_found();
        }

        $comments = $ticket->get_comments(NULL, 0, 'create_date', 'ASC');
        $comment_arr = [
            array
            (
                'user' => $ticket->user_id ? ($ticket->user->name . " " . $ticket->user->surname) : __("Automatic comment"),
                'comment' => self::protect_comment_string($ticket->comment),
                'date' => date('H:i d.m.Y', strtotime($ticket->create_date))    
            )
        ];

        foreach($comments as $c)
        {
            $comment_arr[] = array
            (
                'user' => $c->user_name,
                'comment' => self::protect_comment_string($c->comment),
                'date' => date('H:i d.m.Y', strtotime($c->create_date)) 
            );
        }

        return $comment_arr;
    }

    /**
     * Adds comment to the ticket
     * 
     * @POST 
     * @Path(/comments/save)
     */
    public function add_comment($data)
    {
        $api_user = isset($data['api_user']) ? $data['api_user'] : NULL;
        $comment = isset($data['comment']) ? $data['comment'] : NULL;
        $ticket_id = isset($data['ticket_id']) ? $data['ticket_id'] : NULL;

        if(!$comment || !$api_user || !$ticket_id)
        {
            return ResponseBuilder::bad_request();
        }

        $api_acc_model = new Api_account_Model();

        $ticket = new Ticket_Model($ticket_id);
        $api_account = $api_acc_model->find_by_username($api_user);
        
        if(!$ticket->id || !$api_account || !$api_account->user)
        {
            return ResponseBuilder::not_found();
        }

        //Get assigned users
		$assigned_users = array();
		$temp_au = $ticket->get_assigned_users();

		foreach ($temp_au as $record)
		{
			$assigned_users[] = $record->user_id;
        }
        
        /* Get users with access*/
		$user_model = new User_Model();
		$all_users = $user_model->select_list_to_ticket();

        try
        {
            $ticket_comment = new Tickets_comment_Model();

            $ticket_comment->ticket_id = $ticket->id;
            $ticket_comment->user_id = $api_account->user->id;
            $ticket_comment->comment = self::protect_comment_string($comment, TRUE);

            $ticket_comment->save_throwable();

            // Send notification users watching current ticket
            if(Settings::get('ticket_watching_enabled') || Settings::get('ticket_notification_technicians'))
            {
                $watcher = new Watcher_Model();
                $ticket_contr = new Ticket_system_Controller();

                // Send info about ticket editing
                $message_model = new Message_Model();
                $message = $message_model->get_message_by_type(Message_Model::TICKET_ADD_COMMENT);

                $ap = ($ticket->address_point->street ? $ticket->address_point->street->street : $ticket->address_point->town->quarter)
                        . ' ' . $ticket->address_point->street_number . ', ' . $ticket->address_point->town->town;

                $message_data = $ticket_contr->get_ticket_changes_to_message($ticket, $ticket, $assigned_users, $assigned_users);
                $message_data['address'] = $ap;
                $message_data['new_comment'] = $ticket_comment->comment;

                $ticket_title = !$ticket->title ? ($ticket->name ? $ticket->name : $ticket->member->name) : htmlspecialchars_decode($ticket->title);
                $email_subject = "#$ticket->id - $ticket_title";

                $watcher->send_messages_by_object(
                    Watcher_Model::TICKET, 
                    $ticket->id, 
                    $email_subject,
                    $message, 
                    $message_data, 
                    Settings::get('ticket_watching_enabled') && Settings::get("ticket_watching_comments"));
            }

            // Send phone notifications
            if(module::e('mobile_app') && Settings::get('notification_phone_enabled'))
            {
                $curr_user = $api_account->user;
                $api_account_token_model = new Api_account_device_Model();
                $notification_model = new Phone_notifications();

                // Get tokens
                $assigned_users = array_diff($assigned_users, [$curr_user->id]);
                $users = array_diff(array_flip($all_users), [$curr_user->id]);
                $tokens = $api_account_token_model->get_users_tokens($users, [$api_account_token_model::T_TICKET_COMMENT]);
                $tokens += $api_account_token_model->get_users_tokens($assigned_users, [$api_account_token_model::T_TICKET_OWN]);

                $tokens = array_unique($tokens);

                // Define notification body data
                $data = array
                (
                    'id' => $ticket->id,
                    'author' => $curr_user->name . ' ' . $curr_user->surname 
                );

                $body =  $comment;
                $notification_model->send_notifications( __('New ticket comment') . ' [' . $ticket->id . '] - ' . $ticket->name . ' - ' . $ticket->get_ticket_type($ticket->type), $body, Phone_notifications::T_TICKET, $data, $tokens);
            }

        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e);
        }

        return array($api_user, $comment, $ticket_id);
    }

    
    /**
     * Returns all possible technicians
     * 
     * @GET 
     * @Path(/technicians/)
     */
    public function get_all_techs()
    {
        // Get all technicians
        $user_model = new User_Model();
        $all_techs = $user_model->select_list_to_ticket();
        
        return self::transform_array($all_techs);
    }

    /**
     * Returns all ticket types
     * 
     * @GET 
     * @Path(/types/)
     */
    public function get_all_types()
    {
        // Get all ticket types
        $enum_type_model = new Enum_type_Model();
        $all_types = $enum_type_model->get_values(Enum_type_Model::TICKET_TYPE_ID);
        asort($all_types);
        
        return self::transform_array($all_types);
    }   
    
    
    private static function get_contacts($user_id, $contact_type)
    {
        $model = new Contact_Model();
        $contacts = $model->find_all_users_contacts($user_id, $contact_type);
        $values = array();
        foreach ($contacts as $p)
        {
            $values[] = $p->value;
        }
        return $values;
    }

    
    private static function address_point_to_array($ap)
    {
        return array
        (
            "street"        => $ap->street->street,
            "street_number" => $ap->street_number,
            "town"          => $ap->town->town,
            "quarter"       => $ap->town->quarter,
            "zip_code"      => $ap->town->zip_code,
            "gps"           => $ap->get_gps_coordinates()
        );
    }
}
