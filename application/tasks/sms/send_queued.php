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
 * Task sends SMS messages from db queue.
 * Sends 30 SMS messages by one call.
 * 
 * @author Ondrej Fibich, Roman Sevcik
 * @package Task
 */
class Sms_SendQueued_Task extends KO7_Minion_Task
{
    protected $_options = [
        'force' => FALSE,
        'count' => 10
    ];
    
    /**
	 * Build validation rules for task options
	 *
	 * @param Validation $validation
	 * @return Validation
	 */
	public function build_validation(Validation $validation)
    {
        return parent::build_validation($validation)
            ->rule('count', 'numeric');
    }
    
	protected function _execute(array $params)
	{
        // SMS are disabled
        if (!Settings::get('sms_enabled') || !Sms::enabled())
            return $this->_warning('SMS are disabled');
            
        $sms_message_model = new Sms_message_Model();
	
        // gets unsended SMS
       	$unsent_messages = $sms_message_model->where(array
       	(
      		'type'	=> Sms_message_Model::SENT,
      		'state' => Sms_message_Model::SENT_UNSENT
       	))->limit($params['count'])->find_all();
       	
       	// no SMS unsended => bye bye!
       	if (!count($unsent_messages))
      		return $this->_info('No SMS to send.');
       	
       	$sms_drivers = array();
        
        $count = 0;
        
        try
        {
            $sms_message_model->transaction_start();
            
           	// send all SMS
           	foreach ($unsent_messages as $m)
           	{
          		// enabled operator?
          		if (!Phone_operator_Model::is_sms_enabled_for($m->receiver))
          		{
         			$m->state = Sms_message_Model::SENT_FAILED;
         			$m->message = 'Phone operator of number is not enabled for sending SMS';
         			$m->save_throwable();
         			continue;
          		}
          		
          		// init driver if not initialized before
          		if (!array_key_exists($m->driver, $sms_drivers))
          		{
         			$sms = Sms::factory($m->driver);
            
         			// wrong driver
         			if (!$sms)
         			{
            				$m->state = Sms_message_Model::SENT_FAILED;
            				$m->message = __('Unknown driver');
            				$m->save_throwable();
            				continue;
         			}
            
         			// gets variables from config
         			$user = Settings::get('sms_user' . $m->driver);
         			$password = Settings::get('sms_password' . $m->driver);
         			$hostname = Settings::get('sms_hostname' . $m->driver);
         			$test_mode = (Settings::get('sms_test_mode' . $m->driver) == 1);
            
         			// sets config vars to driver
         			$sms->set_hostname($hostname);
         			$sms->set_user($user);
         			$sms->set_password($password);
         			$sms->set_test($test_mode);
         			
         			// save driver
         			$sms_drivers[$m->driver] = $sms;
          		}
          		
          		// prepare message
          		$text = htmlspecialchars_decode($m->text);
          		
          		// sends SMS
          		if (Config::get('unit_tester') || $sms_drivers[$m->driver]->send($m->sender, $m->receiver, $text))
          		{
         			$m->state = Sms_message_Model::SENT_OK;
         			$m->message = $sms_drivers[$m->driver]->get_status();
          		}
          		else
          		{
         			$m->state = Sms_message_Model::SENT_FAILED;
         			$m->message = $sms_drivers[$m->driver]->get_error();
          		}
            
          		// save message
          		$m->save_throwable();
            
           	    $count++;
           	}
            
            $sms_message_model->transaction_commit();
            
            $this->_success('Successfully sent ' . $count . ' SMS.');
        }
        catch (Exception $e)
        {
            $sms_message_model->transaction_rollback();
            
            $this->_error('Cannot send SMS.', $e);
        }
	}
}
