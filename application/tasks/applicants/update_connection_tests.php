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
 * Task updates applicant connection tests
 * 
 * If self member registration is enabled then this routine denies test
 * connections of applicants after count of days stored in settings property 
 * 'applicant_connection_test_duration'. Connections will not be denied
 * if the applicant became member or submit member registration.
 *
 * @author Ondrej Fibich
 * @package Task
 */
class Applicants_UpdateConnectionTests_Task extends KO7_Minion_Task
{
    /**
     * Scheduler time when task should be executed by
     */
    const TIME = '05:09';
    
	protected function _execute(array $params)
	{
        // self registration is disabled
        if (!Settings::get('self_registration'))
            return $this->_warning('Self registration is disabled.');

    	if (Settings::get('applicant_connection_test_duration'))
    	    return $this->_warning('Connection test duration is not set.');
         
        if (date('H:i') != self::TIME && !Valid::true($params['force']))
            return $this->_warning("Skipped, required time " . self::TIME . ". Use --force=true to force execution");

  		ORM::factory('message')
            ->activate_test_connection_end_message(User_Model::ASSOCIATION);
            
        return $this->_success('Connection tests updated.');
	}
}
