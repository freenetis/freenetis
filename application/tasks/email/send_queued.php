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
 * Task sends e-mails from queue
 * 
 * Options:
 * - count: number of e-mails to send (default: 10)
 * 
 * @author Michal Kliment
 * @package Task
 */
class Email_SendQueued_Task extends KO7_Minion_Task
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
    
    /**
     * Execute task
     */
	protected function _execute(array $params)
	{
        // e-mails are disabled
        if (!Settings::get('email_enabled'))
            return $this->_warning('E-mails are disabled');
	
    	$email_queue_model = new Email_queue_Model();
    	
    	$email_queue = $email_queue_model->get_current_queue($params['count']);
    
        // do not connect to SMTP server for no reason (fixes #336)
    	if (!count($email_queue))
            return $this->_warning('E-mail queue is empty');
            
        try
        {
            $email_queue_model->transaction_start();
            
            $swift = email::connect();
           	
           	foreach ($email_queue as $email)
           	{
           		// Build recipient lists
           		$recipients = [$email->to];
           		
           		// E-mail hash
           		$hash = sha1($email->id . $email->to . $email->body);
           		$email->hash = $hash;
           		
           		// Build the HTML message
           		$html_message = email::create_preview_link($hash) . $email->body;
           		$message = new Swift_Message($email->subject, $html_message, 'text/html');
           		$message->setFrom($email->from, $email->from_name)
           			->setTo($recipients);
           		
           		// Send
           		if (Config::get('unit_tester') || 
           			$swift->send($message))
           		{
           			$email->state = Email_queue_Model::STATE_OK;
           		}
           		else
           		{
           			$email->state = Email_queue_Model::STATE_FAIL;
           		}
           			
           		$email->access_time = date('Y-m-d H:i:s');
           		$email->save_throwable();
           	}
            
            $email_queue_model->transaction_commit();
            
            return $this->_success('Successfully sent ' . count($email_queue) . ' e-mails');
        }
        catch (Exception $e)
        {
            $email_queue_model->transaction_rollback();
            
            return $this->_error('Failed to send ' . count($email_queue) . ' e-mails', $e);
        }
	}
}
