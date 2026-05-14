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
 * Task checks device autobackup configs
 * 
 * @author Jakub Juracka
 * @package Task
 */
class DeviceAutobackup_Check_Task extends KO7_Minion_Task
{
    /**
     * Scheduler time when task should be executed by
     */
    const TIME = '03:10';
    
    /**
     * Execute the task
     *
     * @param array $params
     * @return void
     */
    protected function _execute(array $params)
	{
        // device autobackup is disabled
        if (!Settings::get('device_autobackup_enabled'))
            return $this->_warning('Device autobackup is disabled');
            
        if (date('H:i') != self::TIME && !Valid::true($params['force']))
            return $this->_warning("Skipped, required time " . self::TIME . ". Use --force=true to force execution");
            
        $device_model = ORM::factory('device');
        
        try
        {
            $device_model->transaction_start();
            
    		$autobackup = new Device_autobackup();
    
    		if(!$autobackup->is_connected())
    		{
    			throw new Exception('Autobackup server is not reachable.');
    		}
    
    		$devices = $device_model->where(array
    			(
    				'autobackup_type IS NOT' => NULL,
    			))->select_list();
    
    		foreach($devices as $id => $name)
    		{
    			$d = new Device_Model($id);
    
    			try
    			{
    				$autobackup->is_active($d->id);
    
    				$d->autobackup_state = Device_Model::AB_OK;
    				$d->save_throwable();
    			}
    			catch(Exception $e)
    			{
    				$d->autobackup_state = Device_Model::AB_ERROR;
    				$d->save_throwable();
    			}
    		}
      
            $device_model->transaction_commit();
            return $this->_success('Devices checked successfully');
		
        }
        catch(Exception $e)
        {
            $device_model->transaction_rollback();
            
            return $this->_error('Error occurred during device check', $e);
        }
	}
}
