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
 * Task synchronizes members and users to vtiger CRM.
 * Runs every 30 minutes if Vtiger integration is enabled in settings.
 * 
 * @author Jan Dubina
 * @package Task
 */
class Vtiger_Sync_Task extends KO7_Minion_Task
{
    const TIME = '00:30';
    
	protected function _execute(array $params)
	{
	    if (!Settings::get('vtiger_integration'))
			$this->_warning('Vtiger integration is disabled.');
			
		if (date('H:i') != self::TIME && !Valid::true($params['force']))
            return $this->_warning("Skipped, required time " . self::TIME . ". Use --force=true to force execution");
	
  		try
  		{
 			Members_Controller::vtiger_sync();
    
            $this->_success('Vtiger synchronization completed successfully.');
  		} 
  		catch (Exception $e) 
  		{
 			$this->_error('Vtiger synchronization failed.', $e);
  		}
	}
}
