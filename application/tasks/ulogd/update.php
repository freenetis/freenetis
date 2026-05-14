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
 * Task updates ulogd
 * 
 * @author Michal Kliment
 * @package Task
 */
class Ulogd_Update_Task extends KO7_Minion_Task
{
	protected function _execute(array $params)
	{
        // ULOGD is disabled
        if (!Settings::get('ulogd_enabled'))
            return $this->_warning('Ulogd is disabled');
            
        $last = Settings::get('ulogd_update_last');
        $interval = Settings::get('ulogd_update_interval');
	
    	// it's time to update
    	if (($last + $interval) >= time())
            return $this->_warning('Update interval is not over yet, use --force=true to force update.');
    	
    	$members_traffic_model = new Members_traffic_Model();
    		
  		// finding of count of active members
  		$ulogd_active_count = Settings::get('ulogd_active_count');

  		// count is in percents
  		if (substr($ulogd_active_count, -1) == '%')
  		{
 			// finds total members to ulogd
 			$total = ORM::factory('member')->count_all_members_to_ulogd();
 			
 			// calculates count of active members from percents
 			$ulogd_active_count = (int) round(
   					((int) substr($ulogd_active_count, 0, -1)) / 100 * $total
 			);
  		}
  		
  		// finding of avarage
  		$avg = $members_traffic_model->avg_daily_traffics(
				date('Y-m-d'), Settings::get('ulogd_active_type')
  		);

  		if (($ulogd_active_min = Settings::get('ulogd_active_min')) != '')
  		{
 			$min = doubleval($ulogd_active_min);

 			switch (substr($ulogd_active_min, -2, 1))
 			{
				case 'k':
   					// do nothing
   					break;
				case 'M':
   					$min *= 1024;
   					break;
				case 'G':
   					$min *= 1024 * 1024;
   					break;
				case 'T':
   					$min *= 1024 * 1024 * 1024;
   					break;
				default:
   					$min /= 1024;
   					break;
 			}

 			if ($avg < $min)
				$avg = $min;
  		}
    
        $member_model = new Member_Model();
        
        try
        {
            $member_model->transaction_start();
    	
      		// updates active members
      		$members_traffic_model->update_active_members(
    				$avg, $ulogd_active_count,
    				Settings::get('ulogd_active_type'),
    				date('Y-m-d')
      		);
        
            $member_model->transaction_commit();
            
            $this->_success('Active members updated successfully.');
        
            // updates variable
      		Settings::set('ulogd_update_last', time());
        }
        catch (Exception $e)
        {
            $member_model->transaction_rollback();
            $this->_error('Cannot update active members', $e);
        }
	}
}
