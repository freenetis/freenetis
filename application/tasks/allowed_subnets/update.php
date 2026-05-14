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
 * Task updates allowed subnets
 * 
 * Options:
 * - force: force update even if interval is not over yet
 *
 * @author Michal Kliment
 * @package Task
 */
class AllowedSubnets_Update_Task extends KO7_Minion_Task
{
    /**
	 * Execute task
	 *
	 * @param array $params
	 * @return void
	 */
	protected function _execute(array $params)
	{
        // allowed subnets are disabled
        if (!Settings::get('allowed_subnets_enabled'))
            return $this->_warning('Allowed subnets are disabled.');
            
        $update_state = intval(strtotime(Settings::get('allowed_subnets_update_state')));
        $update_interval = intval(Settings::get('allowed_subnets_update_interval'));
            
        if (($update_state + $update_interval) > time() && !Valid::true($params['force']))
            return $this->_warning('Update interval is not over yet, use --force=true to force update.');
  		
        // activate
  		ORM::factory('message')->activate_unallowed_connecting_place_message(
			User_Model::ASSOCIATION
  		);
  		
        // set last update info
  		Settings::set('allowed_subnets_update_state', date('Y-m-d H:i:s'));
    
        return $this->_success('Allowed subnets updated.');
	}
}
