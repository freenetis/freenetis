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
 * Auto activation of notification messages
 * 
 * @author Ondrej Fibich
 * @package Task
 */
class Notification_Activation_Task extends KO7_Minion_Task
{
    protected $_options = [
        'force' => FALSE,
        'redirection' => TRUE,
        'email' => TRUE,
        'sms' => TRUE,
    ];
    
    const MINUTE = '10';
    
	protected function _execute(array $params)
	{
    	if (!module::e('notification'))
            return $this->_warning('Notification is disabled.');

  		try
  		{
 			// models and data
 			$member_model = new Member_Model();
 			$messages_aa = new Messages_automatical_activation_Model();
 			$messages = ORM::factory('message')->find_all();

 			// for each message
 			foreach ($messages as $message)
 			{
				// auto activation possible?
				if (!Message_Model::can_be_activate_automatically($message->type))
				{
   					continue; // No!
				}
				
				$report_to = array();
				
				// check activity rules
                if (!Valid::true($params['force']))
                {
    				// find rules
    				$rules = $messages_aa->get_message_settings($message->id);
    				// activate flags
    				$a_redir = $a_email = $a_sms = FALSE;
    				
    				// get all rules that match
    				$filtered_rules = Time_Activity_Rule::filter_rules(
      		            $rules, self::MINUTE, time()
    				);
    				// check all rules if redir/email/sms should be activated now
    				foreach ($filtered_rules as $rule)
    				{
       					$a_redir = $a_redir || $rule->redirection_enabled;
       					$a_email = $a_email || $rule->email_enabled;
       					$a_sms = $a_sms || $rule->sms_enabled;
       					$any = $rule->redirection_enabled || $rule->email_enabled || $rule->sms_enabled;
    
       					if ($any && $rule->send_activation_to_email)
       					{
      						$report_to += explode(',', $rule->send_activation_to_email);
       					}
    				}
                }
                else
                {
                    $a_redir = $a_email = $a_sms = TRUE;
                }
                
                // global options
				$a_redir = $a_redir && Settings::get('redirection_enabled') && Valid::true($params['redirection']);
				$a_email = $a_email && Settings::get('email_enabled') && Valid::true($params['email']);
				$a_sms = $a_sms && Settings::get('sms_enabled') && Valid::true($params['sms']);
				
				// do not do next if nothing should be made
				if (!$a_redir && !$a_email && !$a_sms)
				{
                    $this->_warning("Message {$message->name} skipped, no rule matches. Use --force=true to force execution");
   					continue;
				}
       		
				// get all members for messages
				$members = $member_model->get_members_to_messages($message->type);
			
				// send notifications
				$stats = Notifications_Controller::notify(
    				$message, $members, NULL, NULL, $a_redir,
    				$a_email, $a_sms, $a_redir
				);
				
				// info messages
				$info_messages = notification::build_stats_string(
				    $stats, $a_redir, $a_email, $a_sms, $a_redir
				);
				
				// no activations, skip
				if (!count($info_messages))
				    continue;
								
				$m = __('Notification message "%s" has been automatically activated.', __($message->name)). "\n" .
                    implode("\n", $info_messages);
                
                $this->_success($m);
				
                // no report recipients, skip
                if (!count($report_to))
                    continue;
                    
                // send report
                $email_view = new View('email_templates/notification_activation_report');
          		$email_view->header = $m;
          		$email_view->actions = $info_messages;
          		$email_view->affected_members = $members;
          		$email_subject = Settings::get('email_subject_prefix') . ': ' . $m;
          		$email_body = $email_view->render();
                    
          		$from = Settings::get('email_default_email');
          		$email_model = new Email_queue_Model();
                    
          		foreach ($report_to as $email)
          		{
         			$email_model->push($from, $email, $email_subject, $email_body);
                    $this->_success("Report sent to $email");
          		}
 			}
  		}
  		catch (Exception $e)
  		{
            $this->_error('Cannot activate notification message.', $e);
  		}
	}
}
