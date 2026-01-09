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
 * The "Work_Report_Api" end point class 
 * that provides data about works and work reports
 * at API path "api/work_report/".
 *
 * @Consumes(application/json)
 * @Produces(application/json)
 */
class Work_Report_Api
{
    /**
     * Returns all possible material units
     * 
     * @GET
     * @Path(/get_material_units)
     */
    public function get_material_units()
    {
        return array_values(Material_Model::get_all_units());
    }

    /**
     * Material whisper
     * 
     * @GET
     * @Path(/material_whisper)
     */
    public function material_name_whisper()
    {
        $query = filter_input(INPUT_GET, 'q');

        $material_model = new Material_Model();
        $results = $material_model->get_whisper_data($query);

        return $results->as_array();
    }

    /**
     * Returns work report states
     * 
     * @GET
     * @Path(/get_states)
     */
    public function get_states()
    {
        return array_map('__', Job_report_Model::get_all_states());
    }

    /**
	 * Saves new material item
	 * 
	 * @POST
	 * @Path(/add_material)
	 */
    public function add_material($data)
    {
        $name = isset($data['name']) ? $data['name'] : null;
        $units = isset($data['default_units']) ? $data['default_units'] : null;
        $price = isset($data['default_unit_price']) ? $data['default_unit_price'] : null;
        $ean = isset($data['default_ean']) ? $data['default_ean'] : null;
        $sn = isset($data['default_sn']) ? $data['default_sn'] : null;
        $pn = isset($data['default_pn']) ? $data['default_pn'] : null;

        if(!$name || !Material_Model::valid_units($units))
        {
            return ResponseBuilder::bad_request($units);
        }

        try
        {
            $material = new Material_Model();

            // Check if exists
            $exists = ORM::factory('material')->where('name', $name)->find();

            if($exists->id)
            {
                throw new Exception(__('Material name already exists.'));
            }

            $material->name = $name;
            $material->default_units = $units;
            $material->default_unit_price = $price;
            $material->ean = $ean;
            $material->serial_number = $sn;
            $material->part_number = $pn;

            $material->save_throwable();

            return [$material->id];
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e->getMessage());
        }
    }

    /**
	 * Edits material item
	 * 
	 * @POST
	 * @Path(/edit_material)
	 */
    public function edit_material($data)
    {
        $id = isset($data['id']) ? $data['id'] : null;
        $name = isset($data['name']) ? $data['name'] : null;
        $units = isset($data['default_units']) ? $data['default_units'] : null;
        $price = isset($data['default_unit_price']) ? $data['default_unit_price'] : null;
        $ean = isset($data['default_ean']) ? $data['default_ean'] : null;
        $sn = isset($data['default_sn']) ? $data['default_sn'] : null;
        $pn = isset($data['default_pn']) ? $data['default_pn'] : null;

        $material = new Material_Model($id);

        if(!$material->id)
        {
            return ResponseBuilder::not_found();
        }

        if(!$name || !Material_Model::valid_units($units))
        {
            return ResponseBuilder::bad_request($units);
        }

        try
        {
            // Check if exists
            $exists = ORM::factory('material')->where(array
            (
                "name" => $name,
                "id !=" => $material->id
            ))->find();

            if($exists->id)
            {
                throw new Exception(__('Material name already exists.'));
            }

            $material->name = $name;
            $material->default_units = $units;
            $material->default_unit_price = $price;
            $material->ean = $ean;
            $material->serial_number = $sn;
            $material->part_number = $pn;

            $material->save_throwable();

            return [$material->id];
        }
        catch(Exception $e)
        {
            return ResponseBuilder::bad_request($e->getMessage());
        }
    }

    /**
	 * Returns all material records
	 * 
	 * @GET
	 * @Path(/material)
	 */
    public function get_all_material()
    {
        $id = filter_input(INPUT_GET, 'id');

        try
        {
            $material_model = new Material_Model($id);

            if($material_model->id)
            {
                return array
                (
                    'id' => $material_model->id,
                    'name' => $material_model->name,
                    'ean' => $material_model->ean,
                    'serial_number' => $material_model->serial_number,
                    'part_number' => $material_model->part_number,
                    'default_units' => $material_model->default_units,
                    'is_default' => $material_model->is_default ? 1 : 0,
                    'default_unit_price' => $material_model->default_unit_price
                );
            }

            $material = $material_model->get_all_materials(0,100000, 'name');

            $result = [];

            foreach($material as $m)
            {
                $result[] = array
                (
                    'id' => $m->id,
                    'total_used' => $m->count ? $m->count : 0,
                    'name' => $m->name,
                    'ean' => $m->ean,
                    'serial_number' => $m->serial_number,
                    'part_number' => $m->part_number,
                    'default_units' => $m->default_units,
                    'is_default' => $m->is_default ? 1 : 0,
                    'default_unit_price' => $m->default_unit_price
                );
            }

            return $result;
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e->getMessage());
        }
    }

    /**
     * 
     * Deletes material record
     * 
     * @POST
     * @Path(/delete_material)
     */
    public function delete_material($data)
    {
        $id =  isset($data['id']) ? $data['id'] : null;

        $material = new Material_Model($id);

        if(!$material->id)
        {
            return ResponseBuilder::not_found(__('Material item not found.'));
        }

        try
        {
            $material->transaction_start();

            // Is material assigned?
            $total = ORM::factory('job_report_material')->where('material_id', $material->id)->find_all();
            $total = count($total);

            if($total)
            {
                throw new Exception(__('Cannot delete item - material is assigned to some reports.'));
            }

            $material->delete_throwable();
            $material->transaction_commit();
        }
        catch(Exception $e)
        {
            $material->transaction_rollback();
            return ResponseBuilder::server_error($e->getMessage());
        }
    }

    /**
	 * Assignes new report material
	 * 
	 * @POST
	 * @Path(/add_report_material)
	 */
    public function add_report_material($data)
    {
        $material_id = isset($data['material_id']) ? $data['material_id'] : null;
        $report_id = isset($data['report_id']) ? $data['report_id'] : null;
        $comment = isset($data['comment']) ? $data['comment'] : null;
        $units = isset($data['units']) ? $data['units'] : null;
        $amount = isset($data['amount']) ? $data['amount'] : null;
        $unit_price = isset($data['unit_price']) ? $data['unit_price'] : null;
        $ean = isset($data['ean']) ? $data['ean'] : null;
        $sn = isset($data['sn']) ? $data['sn'] : null;
        $pn = isset($data['pn']) ? $data['pn'] : null;
        $username = isset($data['username']) ? $data['username'] : null;

        $api_acc_model = new Api_account_Model();
        $api_user = $api_acc_model->find_by_username($username);

        $material = new Material_Model($material_id);
        $report = new Job_report_Model($report_id);

        if(!$material->id || !$api_user->user->id)
        {
            return ResponseBuilder::not_found(__('Material not found.'));
        }

        if(!$report->id)
        {
            return ResponseBuilder::not_found(__('Report not found.'));
        }

        if(!Material_Model::valid_units($units))
        {
            return ResponseBuilder::bad_request(__('Invalid units.'));
        }

        try
        {
            $item = new Job_report_material_Model();

            // Check, if exists
            $exists = $item->where(array
            (
                'job_report_id' => $report->id,
                'material_id'   => $material->id
            ))->find();

            // Cannot add new record, if material is already assigned
            if($exists->id)
            {
                return ResponseBuilder::bad_request(__('Item already exists.'));
            }

            $item->material_id = $material->id;
            $item->added_by_id = $api_user->user->id;
            $item->job_report_id = $report->id;
            $item->comment = $comment;
            $item->units = $units;
            $item->quantity = $amount;
            $item->unit_price = $unit_price;
            $item->ean = $ean;
            $item->serial_number = $sn;
            $item->part_number = $pn;

            $item->save_throwable();
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e->getMessage());
        }
    }

    /**
	 * EDITs report material
	 * 
	 * @POST
	 * @Path(/edit_report_material)
	 */
    public function edit_report_material($data)
    {
        $prev_id = isset($data['prev_id']) ? $data['prev_id'] : null;
        $material_id = isset($data['material_id']) ? $data['material_id'] : null;
        $comment = isset($data['comment']) ? $data['comment'] : null;
        $units = isset($data['units']) ? $data['units'] : null;
        $amount = isset($data['amount']) ? $data['amount'] : null;
        $unit_price = isset($data['unit_price']) ? $data['unit_price'] : null;
        $ean = isset($data['ean']) ? $data['ean'] : null;
        $sn = isset($data['sn']) ? $data['sn'] : null;
        $pn = isset($data['pn']) ? $data['pn'] : null;

        $record = new Job_report_material_Model($prev_id);
        $material = new Material_Model($material_id);

        if(!$material->id)
        {
            return ResponseBuilder::not_found(__('Material not found.'));
        }

        if(!$record->id)
        {
            return ResponseBuilder::not_found(__('Report not found.'));
        }

        if(!Material_Model::valid_units($units))
        {
            return ResponseBuilder::bad_request(__('Invalid units.'));
        }

        try
        {
            // Validation
            if($record->material_id !== $material->id)
            {
                // Check, if exists
                $exists = $record->where(array
                (
                    'job_report_id' => $record->job_report_id,
                    'material_id'   => $material->id
                ))->find();

                if($exists->id)
                {
                    return ResponseBuilder::bad_request(__('Item already exists.'));
                }
            }

            // Change old record
            $record = new Job_report_material_Model($prev_id);

            $record->material_id = $material->id;
            $record->comment = $comment;
            $record->units = $units;
            $record->quantity = $amount;
            $record->unit_price = $unit_price;
            $record->ean = $ean;
            $record->serial_number = $sn;
            $record->part_number = $pn;

            $record->save_throwable();
        }
        catch(Exception $e)
        {
            return ResponseBuilder::server_error($e->getMessage());
        }
    }

    /**
     * Returns work detail
     * 
     * @param int $id
     * 
     * @GET
     * @Path(/get_work/{id:\d+})
     */
    public function get_work_detail($id)
    {
        $job = new Job_Model($id);

        if(!$job->id)
        {
            return ResponseBuilder::not_found();
        }

        // Parse hours
        $h = $job->hours;
        if($h)
        {
            $t = intval($h) < 10 ? "0" . strval(intval($h)) : intval($h);
            $t .= ":";
            $h = $h - intval($h);
            $m = $h * 60;
            $t .= $m < 10 ? '0' . strval($m) : strval($m);
            $h = $t;
        }

        return array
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
            'hours' => $h,
            'km' => $job->km,
        );
    }

    /**
     * Edits work detail
     * 
     * @POST
     * @Path(/edit_work)
     */
    public function edit_work_detail($data)
    {   
        $job_id = isset($data['id']) ? $data['id'] : null;
        $worker_id = isset($data['worker_id']) ? $data['worker_id'] : null;
        $comment = isset($data['comment']) ? $data['comment'] : null;
        $km = isset($data['km']) ? $data['km'] : null;
        $hours = isset($data['hours']) ? $data['hours'] : null;
        $date = isset($data['date']) ? $data['date'] : null;
        $amount = isset($data['amount']) ? $data['amount'] : null;

        $job = new Job_Model($job_id);
        $worker = new User_Model($worker_id);

        if(!$job->id)
        {
            return ResponseBuilder::not_found();
        }

        if(!$hours || !$date || !$worker->id)
        {
            return ResponseBuilder::bad_request();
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
            $job->transaction_start();

            $job->user_id = $worker->id;
            $job->description = $comment;
            $job->km = $km;
            $job->hours = $hours;
            $job->date = date('Y-m-d', strtotime($date));
            $job->suggest_amount = $amount;
            
            $job->save_throwable();

            $job->transaction_commit();
        }
        catch(Exception $e)
        {
            $job->transaction_rollback();
            return ResponseBuilder::server_error($e->getMessage());
        }
    }
}