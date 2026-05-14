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
 * Task manages partitions of members_traffic_montly table.
 * Adds partition for current month and removes old partition.
 * 
 * @author Ondřej Fibich
 * @package Task
 */
class Ulogd_MembersTrafficPartitionsMonthly_Task extends KO7_Minion_Task
{
    const TIME = '00:00';
    const DAY = 1;
    
	protected function _execute(array $params)
	{
		// ulogd is disabled
	    if (!Settings::get('ulogd_enabled'))
			return $this->_warning('Ulogd is disabled');
			
		if ((date('H:i') != self::TIME || date('j') != self::DAY) && !Valid::true($params['force']))
            return $this->_warning("Skipped, required time " . self::TIME . " and day " . self::DAY . ". Use --force=true to force execution");
	
    	$member_model = new Member_Model();
     
        try
        {
            $member_model->transaction_start();
            
            $model_members_traffic_daily = new Members_traffic_Model();
            
            // remove log partition
           	$model_members_traffic_daily->remove_monthly_old_partitions();
           	
            // add partition for today
           	$model_members_traffic_daily->add_monthly_partition();
            
            $member_model->transaction_commit();
            
            $this->_success('Daily partition updated');
        }
        catch (Exception $e)
        {
            $member_model->transaction_rollback();
            
            $this->_error('Cannot update daily partition', $e);
        }
	}
}
