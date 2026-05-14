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
 * Deduct member fees
 * 
 * Options:
 * - year: Year of the month to deduct member fees for (default current year)
 * - month: Month to deduct member fees for (default current month)
 * - member: Deduct member fees (default true)
 * - entrance: Deduct entrance fees (default true)
 * - device: Deduct device fees (default true)
 * 
 * @author Ondrej Fibich
 * @package Task
 */
class Finance_DeductFees_Task extends KO7_Minion_Task
{
    const MINUTE = 3;
    
    protected $_options = [
        'force' => FALSE,
        'year' => NULL,
        'month' => NULL,
        'member' => TRUE,
        'entrance' => TRUE,
        'device' => TRUE
    ];
    
    /**
     * Build validation rules for the task options.
     *
     * @param Validation $validation
     * @return Validation
     */
    public function build_validation(Validation $validation)
    {
        return parent::build_validation($validation)
            ->rule('year', 'year')
            ->rule('month', 'month')
            ->rule('member', 'boolean')
            ->rule('entrance', 'boolean')
            ->rule('device', 'boolean');
    }
	
    /**
     * Execute the task.
     *
     * @param array $params
     * @return void
     */
    protected function _execute(array $params)
	{
	    // finance is not enabled
		if (!Settings::get('finance_enabled'))
			return $this->_info(__('Finance is disabled'));
     
  		// preparations
  		$association = new Member_Model(Member_Model::ASSOCIATION);
  		$user_id = $association->get_main_user();
    
        // set default year and month if not provided
        if (!$params['year'] || !$params['month'])
        {
            // automatically deducting fees is disabled
            if (!Settings::get('deduct_fees_automatically_enabled'))
                return $this->_warning('Automatically deducting fees is disabled');
            
            $params['year'] = date('Y');
            $params['month'] = date('n');
            
            // get the deduct date for the given month and year
            $deduct_date = date::get_deduct_day_to(
                $params['month'],
                $params['year']
            ) . '.' . $params['month'] . '.' . $params['year'];
            
            if ((date('G.n.Y') != $deduct_date || date('i') != self::MINUTE) && !Valid::true($params['force']))
                return $this->_warning("Skipped, required date $deduct_date and minute ". self::MINUTE . ". Use --force=true to force execution");
        }

        try
        {
            // deducting member fees
            if (Valid::true($params['member']))
            {
                $this->_info(__('Deducting member fees for month %d/%d ...', [$params['month'], $params['year']]));
                
                // perform
     			$count = Transfers_Controller::worker_deduct_members_fees(
                    $params['month'],
                    $params['year'],
                    $user_id
     			);
        
                if ($count)
                    $this->_success(__('Member fees deducted automatically (in sum %d)', $count));
                    
                else
                    $this->_warning(__('No members fees to deduct'));
            }
            
            // deducting entrance fees
            if (Valid::true($params['entrance']))
            {
                $this->_info(__('Deducting entrance fees for month %d/%d ...', [$params['month'], $params['year']]));
                
                // perform
     			$count = Transfers_Controller::worker_deduct_entrance_fees(
                    $params['month'],
                    $params['year'],
                    $user_id
     			);
        
                if ($count)
                    $this->_success(__('Entrance fees deducted automatically (in sum %d)', $count));
                    
                else
                    $this->_warning(__('No entrance fees to deduct'));
            }
            
            // deducting device fees
            if (Valid::true($params['device']))
            {
                $this->_info(__('Deducting device fees for month %d/%d ...', [$params['month'], $params['year']]));
                
     			// perform
     			$count = Transfers_Controller::worker_deduct_devices_fees(
                    $params['month'],
                    $params['year'],
                    $user_id
     			);
        
                if ($count)
                    $this->_success(__('Device fees deducted automatically (in sum %d)', $count));
                    
                else
                    $this->_warning(__('No device fees to deduct'));
            }
        }
        catch (Exception $e)
        {
 			$this->_error(__('Error during automatical deduction of fees'), $e);
        }
	}
}
