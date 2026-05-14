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
 * Task autobackups device configs
 * 
 * @author Jakub Juracka
 * @package Task
 */
class DeviceAutobackup_Backup_Task extends KO7_Minion_Task
{
    /**
     * Scheduler time when task should be executed by
     */
    const TIME = '23:10';
    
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

		$autobackup = new Device_autobackup();
		
		try
		{
    		if(!$autobackup->is_connected())
    		{
    			throw new Exception('Autobackup server is not reachable.');
    		}
			
            $autobackup->update_all();
            
            return $this->_success('Device autobackup completed successfully.');
		}
		catch(Exception $e)
		{
			return $this->_error('Device autobackup failed', $e);
		}
	}
}
