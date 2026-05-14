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
 * Task manages partitions of log table.
 * Adds partition for given day and removes partitions older than specified number of days.
 * 
 * Options:
 * - date: Date for which partition should be added (required)
 * - days: Number of days old partitions should be removed (default: 0 - not remove old partitions)
 * 
 * @see Logs_Controller
 * @author Ondřej Fibich
 * @package Task
 */
class Logs_UpdatePartitions_Task extends KO7_Minion_Task
{
    const TIME = '00:00';
    
    protected $_options = [
        'force' => FALSE,
        'date' => NULL,
        'days' => 31
    ];
    
    public function build_validation(Validation $validation)
    {
        return parent::build_validation($validation)
            ->rule('date', 'date_string');
    }
    
    /**
     * Execute the task
     * 
     * @param array $params
     */
    protected function _execute(array $params)
    {
        // action logs are disabled
        if (!Settings::get('action_logs_active'))
            return $this->_warning('Action logs are disabled');
        
        $log_model = new Log_Model();
        
        if (!$params['date'])
        {
            if (date('H:i') != self::TIME && !Valid::true($params['force']))
                return $this->_warning("Skipped, required time " . self::TIME . ". Use --force=true to force execution");
                
            $params['date'] = date('Y-m-d');
        }
        
        try
        {
            $log_model->transaction_start();
            
            if ($params['days'])
            {
                $this->_info('Removing partitions older than ' . $params['days'] . ' days...');
                
                // remove log partitions older than specified number of days
                $log_model->remove_old_partitions($params['date'], $params['days']);
            }
            
            $this->_info('Adding partition for ' . $params['date'] . '...');
            
            // add partition for given date
            $log_model->add_partition($params['date']);
            
            $log_model->transaction_commit();
            
            $this->_success('Partitions updated successfully');
        }
        catch(Exception $e)
        {
            $log_model->transaction_rollback();
            
            $this->_error('Failed to update partitions', $e);
        }
    }
}
