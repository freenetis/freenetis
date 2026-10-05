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
 * Controller performs specified actions at specified time.
 * This part of system has to be added to CRON.
 *
 * @package Controller
 */
class Scheduler_Controller extends Controller
{
	// Constants that represents count of minutes in which an action is
	// performed. These constants are not directly written in code because
	// of avoiding of overlaping of action in order to performance issues
	// (action should not be started in the same time).

	/** Activation Minute for member fees (long action but triggered only monthly) */
	const AM_MEMBER_FEES			= '03';
	/** Activation Minute for entrance fees (take some time but triggered only monthly) */
	const AM_ENTRANCE_FEES		= '05';
	/** Activation Minute for device fees (not oftenly used) */
	const AM_DEVICE_FEES			= '06';
	/** Activation Minute for bank statements downloading (long action) */
	const AM_BANK_STATEMENTS		= '07';
	/** Activation Minute for connection test (daily action) */
	const AM_CONNECTION_TEST	= '09';
	/** Activation Minute for former member message */
	const AM_FORMER_MEMBER		= '09';
	/** Activation Minute for interrupted member message */
	const AM_INTERRUPTED_MEMBER	= '09';
	/** Activation minute for financial automatic actions */
	const AM_FINANCE_AUTOMATIC_ACTIONS = '09';
	/** Activation Minute for notification (long action) */
	const AM_NOTIFICATION		= '10';
	/** Activation Minute for Vtiger synchronization - each hour (long action) */
	const AM_VTIGER_SYNC        = '30';
		/** Activation Minute for VoIP invoicing - monthly action */
	const AM_VOIP_INVOICING     = '40';
		/** Activation Minute for members fees invoicing - monthly action */
	const AM_MEMBERS_FEES_INVOICING		= '55';
		/** Activation Minute for members fees expiraton check - monthly action */
	const AM_MEMBERS_FEES_EXPIRATION	= '59';

	/**
	 * Log scheduler error
	 *
	 * @param string $method
	 * @param Exception $e
	 * @param boolean $log_queue Also log to log queue (database)?
	 */
	private static function log_error($method, Exception $e, $log_queue = TRUE)
	{
		// get humanize method
		$method = str_replace('|', ' ' . __('or') . ' ', $method);
		$text = Kohana::lang(
			'core.scheduler_exception', get_class($e),
			$e->getMessage(), $method,
			$e->getLine()
		);
		// log to database
		if ($log_queue)
		{
			Log_queue_Model::error($text, $e->getTraceAsString());
		}
		// log to file
		Log::add('error', $text);
	}

	/** Time at calling of the controller */
	private $t;

	/**
	 * Set up time
	 */
	public function __construct()
	{
        parent::__construct();
        
        header('X-Accel-Buffering: no');
        header('Content-Encoding: none');

        set_time_limit(0);

        @ini_set('zlib.output_compression', 0);
        @ini_set('implicit_flush', 1);
        ob_implicit_flush(true);
        
        while (ob_get_level() > 0)
            ob_end_flush();
	}

	/**
	 * Redirect to index
	 */
	public function index()
	{
		url::redirect(url::base());
	}

	/**
	 * This function should be regularly launched by scheduler.
	 * Scheduler can be bash script run by cron.
	 *
	 * @author Jiri Svitak
	 */
	public function run()
	{
		if (server::remote_addr() != server::server_addr() && !network::ip_address_in_ranges(server::remote_addr(), Settings::get('cron_allowed_addresses')))
		{
			die(__('CRON (scheduler) can be run only from server or from allowed IP addresses.') . ' ' . __('Add IP address %s to allowed addresses.',  server::remote_addr()));
		}

		echo "Cron started: " . date('Y-m-d H:i:s') . "\n";
		echo "Next tick in " . date('Y-m-d H:i:s', intval(Settings::get('cron_next'))) . ".\n";

		// CRON failure detection (#754)
  		$last_active = intval(Settings::get('cron_last_active'));
            
  		if ($last_active > 0) // not for the first time
  		{
  			$t = time();
            $offline = $t - $last_active;

            if ($offline > Settings::get('cron_interval'))
 			{
				$data = array
				(
   					'from'	=> date('Y-m-d H:i:s', $last_active),
   					'to'	=> date('Y-m-d H:i:s', $t)
				);
            
				$desc = __(
   					'CRON (scheduler) was offline from %s to %s (%s) some ' .
   					'system operation may not be performed', array
   					(
  						$data['from'], $data['to'],
  						$offline . ' ' . __('seconds')
   					)
				);
            
				Log_queue_Model::ferror(__('CRON failure'), $desc);
            
				echo "Cron was offline for " . $offline . " seconds.\n";
 			}
  		}

		while (TRUE)
        {
            $next = intval(Settings::get('cron_next'));
            echo "\n";

            if (time() < $next)
                sleep($next - time());

            echo "Cron tick: " . date('Y-m-d H:i:s') . "\n";

            $this->t = time();
    
    		// daily actions
    
    		if (date('H:i', $this->t) == '00:00' && Settings::get('action_logs_active'))
    		{
				echo "Updating action logs daily...";

				try
    			{
   					$this->logs_partitions_daily();
   					echo "Done.\n";
    			}
    			catch (Exception $e)
    			{
    				self::log_error('action_logs_active', $e);
    				echo "Error: " . $e->getMessage() . "\n";
    			}
    		}
                    
    		/* Send new invoices every day at 6:00 */
    		if(date('H:i', $this->t) == Settings::get('invoices_send_time'))
    		{
    			try
    			{
    				//$this->send_invoices();
    			} 
    			catch (Exception $ex) {
    				self::log_error('send_invoices', $ex);
    			}
    		}
                 
    		/** Checks invoices */
    		if(date("H:i", $this->t) == Settings::get('pohoda_sync_time'))
    		{
                echo "Updating pohoda invoices...";

                try
    			{
    				$count = $this->pohoda_invoices_update();
    				echo " updated $count invoices.\n";
    			}
    			catch(Exception $e)
    			{
    				self::log_error('pohoda_update_invoices', $e);
    				echo "Error: " . $e->getMessage() . "\n";
    			}
    		}
                 
    		/** Send notifiactions about unpaid invoices */
    		if(date("H:i", $this->t) == Settings::get('auto_notif_non_payment_time'))
    		{
    			echo "Sending invoice notifications...";

    			try
    			{
    				$count = $this->invoices_notifications();
    				echo " sent $count notifications.\n";
    			}
    			catch(Exception $e)
    			{
    				self::log_error('invoice_notifications', $e);
    				echo "Error: " . $e->getMessage() . "\n";
    			}
    		}
    
    		// send emails
    		if (Settings::get('email_enabled'))
    		{
    			echo "Sending queued e-mails...";

    			try
    			{
    				$count = $this->send_queued_emails();
    				echo " sent $count e-mails.\n";
    			}
        		catch (Exception $e)
        		{
        			self::log_error('send_queued_emails', $e);
        			echo "Error: " . $e->getMessage() . "\n";
        		}
    		}

 			if (Settings::get('sms_enabled') && Sms::enabled())
 			{
				// send  SMS
				echo "Sending SMS messages...";

                try
                {
   					$count = $this->send_sms_messages();
   					echo " sent $count SMS messages.\n";
                }
                catch (Exception $e)
                {
   					self::log_error('send_sms_messages', $e);
   					echo "Error: " . $e->getMessage() . "\n";
                }

				// receive SMS and reports
				echo "Receiving SMS messages...";

                try
                {
   					$count = $this->receive_sms_messages();
   					echo " received $count SMS messages.\n";
                }
                catch (Exception $e)
                {
   					self::log_error('receive_sms_messages', $e);
   					echo "Error: " . $e->getMessage() . "\n";
                }

                // Check delivery status
                echo "Checking delivery status...";
                try
                {
   					$count = $this->check_delivery_status();
   					echo " checked $count delivery status.\n";
                }
                catch (Exception $e)
                {
   					self::log_error('check_delivery_status', $e);
   					echo "Error: " . $e->getMessage() . "\n";
                }
 			}
    
    		if (Settings::get('notification_contract_expiration'))
    		{
    			// send mail about member contract end
    			echo "Sending contract expiration notifications...";
    			$count = $this->notification_contract_expiration();
    			echo " sent $count notifications.\n";
    		}
    
    		echo "Switching contracts to indefinite...";
    		$count = $this->switch_contracts_to_indefinite();
    		echo " switched $count contracts.\n";
    
    		// automatic notification messages activation
    		echo "Activating notification messages...";
    		$count = $this->notification_activation();
    		echo " $count notifications activated.\n";
    
    		//finance
    		if (Settings::get('finance_enabled'))
    		{
                // invoice voip (monthly)
       			$this->import_voipex();
          
    			// invoice member fees
    			$this->invoice_member_fees();

    		}
    
    		// set state of module (last activation time)
    		Settings::set('cron_state', date('Y-m-d H:i:s'));
    		Settings::set('cron_last_active', time());
    
    		$duration = time() - $this->t;
            $next = time() + max(Settings::get('cron_interval') - $duration, 0);

    		Settings::set('cron_next', $next);

    		echo "Cron tasks took $duration seconds, next tick in " . date('Y-m-d H:i:s', $next) . ".\n";
        }
	}


	/**
	 * Send notifications about unpaid invoices
	 * 
	 * @author Jakub Juracka
	 */
	private function invoices_notifications()
	{
		if(!Settings::get("auto_notif_non_payment_enabled"))
		{
			return 0;
		}

		// Check days
		$current_day_number = date('N');
		$valid_days = explode(';', Settings::get('auto_notif_non_payment_days'));

		if(!in_array($current_day_number, $valid_days))
		{
			return 0;
		}

		// Check, if notification should be send
		$last_pohoda_update = Settings::get('pohoda_last_update');
		$last_send = Settings::get('invoices_last_notif_sent');

		if($last_pohoda_update && $last_send &&
				strtotime($last_pohoda_update) < strtotime($last_send))
		{
			$text = __('Invoices notifications cannot be send.') . ' ' 
				. __('No Pohoda sync done after last notifications send.');

			// Send info about crash
			if(Settings::get('notification_nopaid_notif_enabled'))
			{
				$aro = new Aro_group_Model(Settings::get('notification_nopaid_group'));

				if($aro->id)
				{
					$users = $aro->get_aros();

					$subject = __('Invoices notifications crash');

					foreach($users as $user)
					{
						Mail_message_Model::create(
							User_Model::ASSOCIATION, $user->id,
							htmlspecialchars($subject),
							$text
						);
					}
				}
			}
			
			Log_queue_Model::error($text);
			return;
		}

		$users_contacts_model = new Users_contacts_Model();
		$invoice_model = new Invoice_Model();
		$message_model = new Message_Model();
		$invoice_message = new Invoices_message_Model();
		$association = new Member_Model(Member_Model::ASSOCIATION);
		$user_id = $association->get_main_user();

		$unpaid_invoices = $invoice_model->get_all_unpaid_invoices();

		$new_invoice_nrs = array();
		$unpaid_invoices_nrs = array();

		$default_country = new Country_Model(
			Settings::get('default_country')
		);

		$default_country_code = $default_country->id ?
			$default_country->country_code : '';

		$member_info = array();

		$total_sent = 0;

		$total_notif = array
		(
			Message_Model::NOT_PAID_1_MESSAGE => array
			(
				'overdue_start' => Settings::get('invoice_notification_first_reminder_days') + 1,
				'overdue_end' => Settings::get('invoice_notification_second_reminder_days'),
				'total' => 0,
				'sent' => 0,
				'id_members' => array()
			),
			Message_Model::NOT_PAID_2_MESSAGE => array
			(
				'overdue_start' => Settings::get('invoice_notification_second_reminder_days') + 1,
				'overdue_end' => Settings::get('invoice_notification_third_reminder_days'),
				'total' => 0,
				'sent' => 0,
				'id_members' => array()
			),
			Message_Model::NOT_PAID_3_MESSAGE => array
			(
				'overdue_start' => Settings::get('invoice_notification_third_reminder_days') + 1,
				'overdue_end' => Settings::get('invoice_notification_fourth_reminder_days'),
				'total' => 0,
				'sent' => 0,
				'id_members' => array()
			),
			Message_Model::NOT_PAID_4_MESSAGE => array
			(
				'overdue_start' => Settings::get('invoice_notification_fourth_reminder_days') + 1,
				'overdue_end' => Settings::get('invoice_notification_last_reminder_days'),
				'total' => 0,
				'sent' => 0,
				'id_members' => array()
			),
			Message_Model::NOT_PAID_5_MESSAGE => array
			(
				'overdue_start' => Settings::get('invoice_notification_last_reminder_days') + 1,
				'overdue_end' => Settings::get('invoice_notification_limit_days'),
				'total' => 0,
				'sent' => 0,
				'id_members' => array()
			)
		);

		try
		{
			$invoice_model->transaction_start();

			foreach($unpaid_invoices as $unpaid_invoice)
			{
				$invoice_message->clear();

				$invoice = $invoice_model
					->where('id', $unpaid_invoice->id)
					->find();

				$invoice_data = $invoice->get_data();

				// Dont send new invoices
				if($unpaid_invoice->notif_new)
					continue;

				if($unpaid_invoice->notif_last)
				{
					$message = $message_model->get_message_by_type(
						Message_Model::NOT_PAID_5_MESSAGE
					);

					$invoice_data['overdue'] = $unpaid_invoice->notif_last;
				}

				elseif($unpaid_invoice->notif_fourth)
				{
					$message = $message_model->get_message_by_type(
						Message_Model::NOT_PAID_4_MESSAGE
					);

					$invoice_data['overdue'] = $unpaid_invoice->notif_fourth;
				}

				elseif($unpaid_invoice->notif_third)
				{
					$message = $message_model->get_message_by_type(
						Message_Model::NOT_PAID_3_MESSAGE
					);

					$invoice_data['overdue'] = $unpaid_invoice->notif_third;
				}

				elseif($unpaid_invoice->notif_second)
				{
					$message = $message_model->get_message_by_type(
						Message_Model::NOT_PAID_2_MESSAGE
					);

					$invoice_data['overdue'] = $unpaid_invoice->notif_second;
				}

				elseif($unpaid_invoice->notif_first)
				{
					$message = $message_model->get_message_by_type(
						Message_Model::NOT_PAID_1_MESSAGE
					);

					$invoice_data['overdue'] = $unpaid_invoice->notif_first;
				}
				else
					continue;

				$total_notif[$message->type]['total']++;
				$total_notif[$message->type]['member_ids'][] = $invoice->member_id;

				// Check if message was sent yet
				$invoice_last_message = $invoice_message->get_message_by_invoice_id($unpaid_invoice->id);

				if($invoice_last_message &&
					$invoice_last_message->type === $message->type)
						continue;

				// Getting member emails and phones and checking validity
				if(!array_key_exists($invoice->member_id, $member_info))
				{
						$member_emails = $users_contacts_model
								->get_contacts_by_member_and_type(
									$invoice->member_id,
									Contact_Model::TYPE_EMAIL,
									TRUE, TRUE, TRUE, TRUE);

						$emails = array();
						foreach ($member_emails as $member_email)
										$emails[] = $member_email->value;

						$phones = array();
						$member_phones = $users_contacts_model
												->get_contacts_by_member_and_type(
													$invoice->member_id,
													Contact_Model::TYPE_PHONE,
													TRUE, TRUE, TRUE, TRUE);

						foreach ($member_phones as $member_phone)
						{
							if ($member_phone->country_code)
								$country_code = $member_phone->country_code;
							else
								$country_code = $default_country_code;

							$phones[] = $country_code . $member_phone->value;
						}

						$member_info[$invoice->member_id] = array
						(
							'emails' => $emails,
							'phones' => $phones
						);
				}

				$emails = $member_info[$invoice->member_id]['emails'];
				$phones = $member_info[$invoice->member_id]['phones'];

				//Proccessing phones and emails from invoice detail
				$invoice_emails = explode(";", $invoice->partner_email);
				$invoice_phones = explode(";", $invoice->partner_phone_number);

				//Adding country code and deleting empty phones
				for($i = 0; $i < count($invoice_phones); $i++)
				{
					if($invoice_phones[$i] == '')
					{
						unset($invoice_phones[$i]);
						continue;
					}

					$invoice_phones[$i] = $default_country_code . $invoice_phones[$i];
				}

				//Deleting empty emails
				for($i = 0; $i < count($invoice_emails); $i++)
				{
					if($invoice_emails[$i] == '')
						unset($invoice_emails[$i]);
				}

				// Merge informations
				$emails = array_unique(array_merge($emails, $invoice_emails));
				$phones = array_unique(array_merge($phones, $invoice_phones));


				// Check if exists emails or phone numbers
				if(!count($emails) && !count($phones))
					continue;


				// Creating and saving invoice file
				$file_data = Export_Controller::invoice_pdf_as_string($invoice);
				if($file_data == NULL){
					status::error(__('Problem with making file.'));
					throw new Exception('Problem with making file.');
				}

				$file_category_id = ORM::factory('file_category')
					->get_email_attachments_category_id();

				$directory = '';

				if (File_Model::check_path($invoice->member->id, 'invoices'))
				{
					$directory = DOCROOT . 'media/upload/members/' . $invoice->member->id.'/invoices/';
				}
				else
				{
					status::error('permission denied');
					throw new Exception('Error - permission denied or other error');
				}

				$file_name = $invoice->invoice_nr.'_'.date("Y-m-d_H-i-s").'.pdf';

				$new_file = fopen($directory.$file_name, 'wb');
				fwrite($new_file, $file_data);
				fclose($new_file);

				if(!file_exists($directory.$file_name))
				{
					status::Error('file was not created');
					throw new Exception();
				}

				// Add message details
				$message->add_payment_table(
					$invoice_data['var_sym'],
					$invoice_data['total_payment'],
					$invoice->date_due,
					$invoice_data['debt']
				);

				// $message->add_standing_payment_table(
				// 	$invoice_data['account_nr'],
				// 	$invoice_data['member_variable_symbol'],
				// 	$invoice_data['total_payment']
				// );

				$message->add_qr_code($invoice);

				// create file attachment
				$file = new File_Model();

				$file->name = __('Tax invoice no') . ' ' . $invoice->invoice_nr . '.pdf';
				$file->mime = upload::get_mime('pdf');
				$file->size = strlen($file_data);
				$file->hash = sha1($file_data, true);
				$file->data = NULL;
				$file->path = $directory . $file_name;
				$file->created = date("Y-m-d H:i:s");
				$file->creator_id = $user_id;
				$file->file_category_id = NULL;

				$file->save_throwable();

				foreach($emails as $email)
				{
					Message_Model::send_email(
						$message,
						$email,
						$invoice_data,
						FALSE,
						__($message->name),
						$file
					);
				}

				if(Settings::get('sms_enabled'))
				{
					foreach($phones as $phone)
					{
						Message_Model::send_sms_message(
							$message,
							intval($phone),
							$invoice_data,
							$user_id
						);
					}
				}

				// Processing texts
				$email_text = $message->email_text;
				$sms_text = $message->sms_text;

				foreach ($invoice_data as $key => $value)
				{
					$email_text = str_replace('{'.$key.'}', $value, $email_text);
					$sms_text = str_replace('{'.$key.'}', $value, $sms_text);
				}

				// Sending invoice message
				$invoice_message->invoice_id = $invoice->id;
				$invoice_message->user_id = $user_id;
				$invoice_message->file_id = $file == NULL ? $file : $file->id;
				$invoice_message->type = $message->type;
				$invoice_message->emails = implode('; ', $emails);
				$invoice_message->email_text = $message->email_text;
				$invoice_message->sms_text = $message->sms_text;
				$invoice_message->phones = implode('; ', $phones);

				$invoice_message->save_throwable();

				$unpaid_invoices_nrs[] = $invoice->invoice_nr;
				$total_notif[$message->type]['sent']++;
				$total_notif[$message->type]['id_members'][] = $invoice->member_id;;

				$total_sent++;
			}

			$invoice_model->update_statuses(Invoice_Model::STATUS_SENT, $new_invoice_nrs);
			$invoice_model->increase_count_notif($unpaid_invoices_nrs);

			$invoice_model->transaction_commit();

			$text = __('Invoice notifications were successfully sent.');

			foreach ($total_notif as $notif)
			{
				$text .= '<br />' . __(
					'Found %s invoices overdue %d-%d days, sent notifications to %s.',
					array
					(
						$notif['total'],
						$notif['overdue_start'],
						$notif['overdue_end'],
						$notif['sent']
					)
				);
			}

			//Send message to invoice notification group with detail

			if(Settings::get('notification_nopaid_notif_enabled') && Settings::get('notification_nopaid_group') && $total_sent)
			{
				$message_data = array
				(
					'total_count'   => $total_sent,
					'count_g1'      => $total_notif[Message_Model::NOT_PAID_1_MESSAGE]['sent'],
					'g1_start'      => $total_notif[Message_Model::NOT_PAID_1_MESSAGE]['overdue_start'],
					'g1_end'      => $total_notif[Message_Model::NOT_PAID_1_MESSAGE]['overdue_end'],
					'g1_ids'      => implode("; ", $total_notif[Message_Model::NOT_PAID_1_MESSAGE]['id_members']),
					'count_g2'      => $total_notif[Message_Model::NOT_PAID_2_MESSAGE]['sent'],
					'g2_start'      => $total_notif[Message_Model::NOT_PAID_2_MESSAGE]['overdue_start'],
					'g2_end'      => $total_notif[Message_Model::NOT_PAID_2_MESSAGE]['overdue_end'],
					'g2_ids'      => implode("; ", $total_notif[Message_Model::NOT_PAID_2_MESSAGE]['id_members']),
					'count_g3'      => $total_notif[Message_Model::NOT_PAID_3_MESSAGE]['sent'],
					'g3_start'      => $total_notif[Message_Model::NOT_PAID_3_MESSAGE]['overdue_start'],
					'g3_end'      => $total_notif[Message_Model::NOT_PAID_3_MESSAGE]['overdue_end'],
					'g3_ids'      => implode("; ", $total_notif[Message_Model::NOT_PAID_3_MESSAGE]['id_members']),
					'count_g4'      => $total_notif[Message_Model::NOT_PAID_4_MESSAGE]['sent'],
					'g4_start'      => $total_notif[Message_Model::NOT_PAID_4_MESSAGE]['overdue_start'],
					'g4_end'      => $total_notif[Message_Model::NOT_PAID_4_MESSAGE]['overdue_end'],
					'g4_ids'      => implode("; ", $total_notif[Message_Model::NOT_PAID_4_MESSAGE]['id_members']),
					'count_g5'      => $total_notif[Message_Model::NOT_PAID_5_MESSAGE]['sent'],
					'g5_start'      => $total_notif[Message_Model::NOT_PAID_5_MESSAGE]['overdue_start'],
					'g5_end'      => $total_notif[Message_Model::NOT_PAID_5_MESSAGE]['overdue_end'],
					'g5_ids'      => implode("; ", $total_notif[Message_Model::NOT_PAID_5_MESSAGE]['id_members'])
				);

				$message = $message_model->get_message_by_type(Message_Model::NOT_PAID_INVOICE_NOTIF_ADMINS);

				$agm = new Aro_group_Model();
				$aros = $agm->get_aros(Settings::get('notification_nopaid_group'));

				$subject = Settings::get('email_subject_prefix') . ' - ' .
							__('Outgoing notification for not paid invoices');

				$email_message = $message->email_text;

				//Process message
				foreach ($message_data as $key => $value)
				{
					$email_message = str_replace('{'.$key.'}', $value, $email_message);
				}

				foreach ($aros as $aro)
				{
					Mail_message_Model::create(
							User_Model::ASSOCIATION,
							$aro->id,
							$subject,
							$email_message
					);
				}
			}

			Log_queue_Model::info($text);

			// Save info about sending notifications
			Settings::set('invoices_last_notif_sent', date('Y-m-d H:i:s'));

			return $total_sent;
		}

		catch(Exception $ex)
		{
			$invoice_model->transaction_rollback();
			$text = __('Error occured during sending notifications about non-pays.' . $ex->getMessage());
			self::log_error($text, $ex, FALSE);
			Log_queue_Model::error($text, $ex);

			return 0;
		}
	}

	/**
	 * Sync invoices with Pohoda
	 * 
	 * @author Jakub Juracka
	 */
	private function pohoda_invoices_update()
	{
		if(!Settings::get('pohoda_sync_enabled'))
		{
			return 0;
		}

		$filter = new Pohoda_filter();
		$invoice_model = new Invoice_Model();

		$from_year = Settings::get('pohoda_sync_from_year');
		$to_year = intval(date('Y'));

		if(!$from_year || 
			$to_year - intval($from_year) > 5 ||  // Max 5 years back
			intval($from_year) > $to_year) 
		{
			$from_year = date('Y', strtotime('-1 year'));
		}

		$from_year = intval($from_year);

		$success = 0;
		$fail = 0;

		// Update data per one month
		for($year = $to_year; $year >= $from_year; $year--)
		{
			// Iterate over months
			for($month = 12; $month > 0; $month--)
			{
				$month = $month < 10 ? "0$month" : $month;

				$from_date = "$year-$month-01";
				$to_date = date('Y-m-d', strtotime('+1 month', strtotime($from_date)));

				if(strtotime($from_date) > strtotime('now'))
				{
					continue;
				}

				try
				{
					$invoice_model->transaction_start();

					$pohoda = new Pohoda();

					$filter->create_date($from_date, $to_date);

					$pohoda_invoices = $pohoda->get_invoices($filter);

					$debts = [];
					$days_pay = [];

					foreach($pohoda_invoices as $pohoda_invoice)
					{
						$inv_debt = $pohoda_invoice->liquidation_home;
						$inv_date_pay = $pohoda_invoice->date_pay;
						$inv_number = $pohoda_invoice->invoice_number;

						if(!$inv_number || ($inv_date_pay === NULL && $inv_debt === NULL))
						{
							continue;
						}

						// Is full paid?
						if($inv_date_pay && $inv_debt === NULL)
						{
							$inv_debt = 0;
						}

						$inv_debt = strval($inv_debt);

						if(isset($debts[$inv_debt]))
						{
							$debts[$inv_debt][] = $inv_number;
						}
						else
						{
							$debts[$inv_debt] = [$inv_number];
						}

						if($inv_date_pay)
						{
							$inv_date_pay = date('Y-m-d', strtotime($inv_date_pay));

							if(isset($days_pay[$inv_date_pay]))
							{
								$days_pay[$inv_date_pay][] = $inv_number;
							}
							else
							{
								$days_pay[$inv_date_pay] = [$inv_number];
							}
						}
					}

					foreach($debts as $debit => $invoice_nrs)
					{
						$invoice_model->update_debits($debit, $invoice_nrs);
					}

					foreach($days_pay as $date => $invoice_nrs)
					{
						$invoice_model->update_dates($date, $invoice_nrs);
					}

					$invoice_model->transaction_commit();
					$success++;
				}
				catch(Exception $e)
				{
					$invoice_model->transaction_rollback();
					
					$fail++;

					$text = __('Problem occured during Pohoda sync proccess - date: ' . $from_date . ' -> ' . $to_date);
					$text .= ":\n\n\n";
					$text .= $e->getMessage();

					// Send info about crash
					if(Settings::get('pohoda_crash_reports_enabled'))
					{
						$aro = new Aro_group_Model(Settings::get('pohoda_crash_reports_aro_id'));

						if($aro->id)
						{
							$users = $aro->get_aros();

							$subject = __('Pohoda sync crash');

							foreach($users as $user)
							{
								Mail_message_Model::create(
									User_Model::ASSOCIATION, $user->id,
									htmlspecialchars($subject),
									$text
								);
							}
						}
					}
					
					self::log_error($text, $e, FALSE);
					Log_queue_Model::error($text, $e);
				}
			}
		}

		// Save info about update
		if($success > $fail)
		{
			Settings::set('pohoda_last_update', date('Y-m-d H:i'));
		}

		return $success;
	}

	/**
	 * Auto activation of notification messages
	 *
	 * @author Ondrej Fibich
	 */
	private function notification_activation()
	{
		$count = 0;

		if (module::e('notification'))
		{
			$error_prefix = __('Error during automatic activation of notification messages');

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
					// find rules
					$rules = $messages_aa->get_message_settings($message->id);
					// activate flags
					$a_redir = $a_email = $a_sms = FALSE;
					// get all rules that match
					$filtered_rules = Time_Activity_Rule::filter_rules(
							$rules, self::AM_NOTIFICATION, $this->t
					);
					// check all rules if redir/email/sms should be activated now
					foreach ($filtered_rules as $rule)
					{
						$a_redir = $a_redir || $rule->redirection_enabled;
						$a_email = $a_email || $rule->email_enabled;
						$a_sms = $a_sms || $rule->sms_enabled;
					}
					// global options
					$a_redir = $a_redir && Settings::get('redirection_enabled');
					$a_email = $a_email && Settings::get('email_enabled');
					$a_sms = $a_sms && Settings::get('sms_enabled');
					// do not do next if nothing should be made
					if (!$a_redir && !$a_email && !$a_sms)
					{
						continue;
					}
					// get all members for messages
					$members = $member_model->get_members_to_messages($message->type);
					// activate notification
					try
					{
						// notify
						$stats = Notifications_Controller::notify(
								$message, $members, NULL, NULL, $a_redir,
								$a_email, $a_sms, $a_redir
						);
						// info messages
						$info_messages = notification::build_stats_string(
								$stats, $a_redir, $a_email, $a_sms, $a_redir
						);
						// log action
						if (count($info_messages))
						{
							$m = __('Notification message "%s" has been automatically activated',
									array(__($message->name)));
							Log_queue_Model::info($m, implode("\n", $info_messages));
						}

						$count += count($info_messages);
					}
					catch (Exception $e)
					{
						self::log_error($e->getMessage(), $e, FALSE);
						Log_queue_Model::error($e->getMessage(), $e);
					}
				}

				return $count;
			}
			catch (Exception $e)
			{
				self::log_error($error_prefix, $e, FALSE);
				Log_queue_Model::error($error_prefix, $e);

				return 0;
			}
		}
	}

	/**
	 * Manage partitions of log table.
	 * Add partition for current day and removes 31 days old partition.
	 *
	 * @see Logs_Controller
	 * @author Ondřej Fibich
	 */
	private function logs_partitions_daily()
	{
		$model_log = new Log_Model();
		// remove log partition
		$model_log->remove_old_partitions();
		// add partition for today
		$model_log->add_partition();
	}
	
	/**
	 * Function sends SMS messages from db queue.
	 * Sends 20 SMS messages by one call.
	 *
	 * @author Ondrej Fibich, Roman Sevcik, Jakub Juračka
	 */
	private function send_sms_messages()
	{
		$sms_message_model = new Sms_message_Model();
		$user_model = new User_Model();

		$drivers = array();
		$users = array();

		try
		{
			$sms_message_model->transaction_start();

			// gets unsent SMS
			$sms_messages = $sms_message_model
				->where(array
				(
					'send_date < ' => date('Y-m-d H:i:s', $this->t),
					'type' => Sms_message_Model::SENT
				))
				->in('state', array
				(
					Sms_message_Model::SENT_UNSENT,
					Sms_message_Model::SENT_QUEUED
				))
				->limit(20)
				->orderby('send_date', 'desc')
				->find_all();

			$count = 0;

			foreach ($sms_messages as $sms_message)
			{
				try
				{
					// enabled operator?
					if (!Phone_operator_Model::is_sms_enabled_for(
						$sms_message->receiver_number
					))
					{
						throw new Exception(
							'Phone operator of number is not enabled for sending SMS'
						);
					}

					if (!array_key_exists($sms_message->driver, $drivers))
					{
						$driver = Sms::factory($sms_message->driver);

						// driver is not OK
						if (!$driver)
							throw new Exception('Invalid driver');

						// set hostname
						$driver->set_hostname(
							Settings::get('sms_hostname' . $sms_message->driver)
						);

						// set user
						$driver->set_user(
							Settings::get('sms_user' . $sms_message->driver)
						);

						// set password
						$driver->set_password(
							Settings::get('sms_password' . $sms_message->driver)
						);

						// set password
						$driver->set_phone_number(
							Settings::get('sms_phone_number' . $sms_message->driver)
						);

						// set test mode
						$driver->set_unicode(
							(Settings::get('sms_unicode' . $sms_message->driver) == 1)
						);

						// set test mode
						$driver->set_test(
							(Settings::get('sms_test_mode' . $sms_message->driver) == 1)
						);

						$drivers[$sms_message->driver] = $driver;
					}
					else
					{
						$driver = $drivers[$sms_message->driver];
					}

					// Receiver name
					$r_name = $sms_message->receiver ? 
								$sms_message->receiver->name . ' ' . $sms_message->receiver->surname :
								'';

					// sends new SMS
					$driver_message = $driver->send(
						$sms_message->id,
						$sms_message->receiver_number,
						$sms_message->text,
						$r_name);

					if ($driver_message->sent)
					{
						$sms_message->state = Sms_message_Model::SENT_OK;
						
						$sms_message->driver_message_id = NULL;
                                                
						$count++;
					}

					if (!array_key_exists($driver_message->sender, $users))
					{
						$user = $user_model->get_user_by_phone_number(
							$driver_message->sender
						);

						$users[$driver_message->sender] = $user ? $user->id : NULL;
					}

					$sms_message->sender_number = $driver_message->sender;
					$sms_message->sender_id = $users[$driver_message->sender];

					$sms_message->parts = $driver_message->parts;
					$sms_message->billed = $driver_message->billed;
				}
				catch (Exception $e)
				{
					$sms_message->state = Sms_message_Model::SENT_FAILED;
					$sms_message->error_message = $e->getMessage();

					Log_queue_Model::error(
						__('Sms message has not been sent'),
						print_r($sms_message->as_array(), TRUE)
					);
				}

				$sms_message->stamp = date('Y-m-d H:i:s');
				$sms_message->send_date = date('Y-m-d H:i:s');

				$sms_message->save_throwable();

				
			}

			if ($count)
			{
				Log_queue_Model::info(
					__('Sms message has been sent for %d phone numbers', array
					(
						$count
					))
				);
			}

			$sms_message_model->transaction_commit();

			return $count;
		}
		catch (Exception $e)
		{
			$sms_message_model->transaction_rollback();
			self::log_error('Cannot send SMS messages', $e, FALSE);
			Log_queue_Model::error('Cannot send SMS messages', $e);

			return 0;
		}
	}

	/**
	 * Function sending unsent invoices.
	 *
	 * @author Jakub Juračka
	 */
	private function send_invoices()
	{
		$invoice_model = new Invoice_Model();

		$invoices = $invoice_model->where(
			'status', Invoice_Model::STATUS_CREATED
			)
			->find_all();
		
		$default_country = new Country_Model(Settings::get('default_country'));

		$default_country_code = $default_country->id ?
		$default_country->country_code : '';
		
		$total_sent_invoices = 0;
		$total_unsent_invoices = 0;
		
		try
		{
			foreach($invoices as $invoice)
			{
				$invoice = new Invoice_Model($invoice->id);
				
				$user_id = $invoice->issuer_id;
				
				$emails = explode(";", $invoice->partner_email);
				$phones = explode(";", $invoice->partner_phone_number);
				
				//Deleting empty email addresses
				foreach($emails as $key => $em)
				{
					if(trim($em) == '')
					{
						unset($emails[$key]);
					}
				}

					//Deleting empty phones
				foreach($phones as $key => $phone)
				{
					if(trim($phone) == '')
					{
						unset($phones[$key]);
					}
				}		

				if(!count($emails))
				{
					$total_unsent_invoices++;
					continue;
				}
				
				for($i = 0; $i < count($phones); $i++)
				{
					$phones[$i] = $default_country_code . $phones[$i];
				}
				
				$invoice_model->transaction_start();

				$invoice_notify_message = ORM::factory('message')
											->where('type', Message_Model::INVOICE_NOTIFY_MESSAGE)
											->find();
				
				
				$data = Export_Controller::invoice_pdf_as_string($invoice);
				
				// create file attachment
				
				$directory = '';
				
				if (File_Model::check_path($invoice->member->id, 'invoices'))
				{
					$directory = DOCROOT . 'media/upload/members/'.$invoice->member->id.'/invoices/';
				}
				else
				{
					status::error('Permission denied');
					throw new Exception('Permission denied or other error');
				}
				
				$file_name = $invoice->invoice_nr.'_'.date("Y-m-d_H-i-s").'.pdf';

				$new_file = fopen($directory.$file_name, 'wb');
				fwrite($new_file, $data);
				fclose($new_file); 
				
				if(!file_exists($directory.$file_name))
				{
					status::Error('file was not created');
					throw new Exception();
				}
				
				$file = new File_Model();
				$file->name = __('Tax invoice no') . ' ' . $invoice->invoice_nr . '.pdf';
				$file->mime = upload::get_mime('pdf');
				$file->size = strlen($data);
				$file->hash = sha1($data, true);
				$file->data = NULL;
				$file->path = $directory.$file_name;
				$file->created = date("Y-m-d H:i:s");
				$file->creator_id = $user_id;
				$file->file_category_id = NULL;
				$file->save_throwable();

				$subject = Settings::get('email_subject_prefix') . ' - ' .
														__('Tax invoice no') . ' ' . $invoice->invoice_nr;

				$invoice_data = $invoice->get_data();

				// Add message details
				$invoice_notify_message->add_payment_table(
					$invoice_data['var_sym'],
					$invoice_data['total_payment'],
					$invoice->date_due
				);

				$invoice_notify_message->add_standing_payment_table(
					$invoice_data['account_nr'],
					$invoice_data['member_variable_symbol'],
					$invoice_data['total_payment']
				);

				$invoice_notify_message->add_qr_code($invoice);

				foreach ($emails as $email)
				{
					$email_queue = Message_Model::send_email(
							$invoice_notify_message,
							$email,
							$invoice_data,
							FALSE,
							$subject,
							$file
					);

					$invoice->add($email_queue);
				}


				if(module::e('sms') && Settings::get('sms_enabled') && Sms::enabled())
				{ 
					foreach ($phones as $phone)
					{
						Message_Model::send_sms_message(
							$invoice_notify_message,
							$phone,
							$invoice_data,
							$user_id
						);
					}
				}
				
				$sms_message = $invoice_notify_message->sms_text;
				$email_message = $invoice_notify_message->email_text;

				//Process messages
				foreach ($invoice_data as $key => $value)
				{
					$sms_message = str_replace('{'.$key.'}', $value, $sms_message);
					$email_message = str_replace('{'.$key.'}', $value, $email_message);
				}


				// change invoice status
				$invoice->status = Invoice_Model::STATUS_SENT;

				//Save message info
				$invoice_msg = new Invoices_message_Model();
				$invoice_msg->file_id = $file->id;
				$invoice_msg->date = date("Y-m-d H:i:s");
				$invoice_msg->phones = implode(';', $phones);
				$invoice_msg->emails = implode(';', $emails);
				$invoice_msg->user_id = $user_id;
				$invoice_msg->type = $invoice_notify_message->type;
				$invoice_msg->invoice_id = $invoice->id;
				$invoice_msg->email_text = $email_message;
				$invoice_msg->sms_text = $sms_message;
				
				$invoice->save_throwable();
				$invoice_msg->save_throwable();
				
				$total_sent_invoices++;

				$invoice_model->transaction_commit();
			}
			
			if(Settings::get('notification_invoicing') &&
					($total_sent_invoices != 0 || $total_unsent_invoices != 0))
			{
				$inv_nums = array
				(
					'sent_invoices' => $total_sent_invoices,
					'unsent_invoices' => $total_unsent_invoices
				);
			
				//Send notifications email for admins with autosend status
				$admin_notify_msg = ORM::factory('message')
						->where('type', Message_Model::INVOICE_NOTIF_ADMINS)
						->find();

				$agm = new Aro_group_Model();
				$aros = $agm->get_aros(Settings::get('notification_invoicing_group'));

				$subject = Settings::get('email_subject_prefix') . ' - ' .
																__('Outgoing invoices notification');
				
				$email_message = $admin_notify_msg->email_text;
				
				//Process message
				foreach ($inv_nums as $key => $value)
				{
					$email_message = str_replace('{'.$key.'}', $value, $email_message);
				}
				
				foreach ($aros as $aro)
				{
					Mail_message_Model::create(
						User_Model::ASSOCIATION, 
						$aro->id,
						$subject,
						$email_message
					);
				}
			}
				
		}                
		
		catch(Exception $e)
		{
			throw new Exception($e);
		}
	}
		
	/**
	 * Checking delivery status of sent sms messages
	 * 
	 * @author Jakub Juracka
	 */
	private function check_delivery_status()
	{
		$count = 0;
	
		$sms_message = new Sms_message_Model();

		// Get not delivered messages
		$messages = $sms_message->get_sms_for_deliverycheck();

		try 
		{
			$sms_message->transaction_start();

			$active_drivers = Sms::get_active_drivers();

			// for each active driver
			foreach ($active_drivers as $key => $driver) 
			{
				// create driver
				$driver = Sms::factory($key);

				// bad driver
				if (!$driver)
					continue;

				// set hostname
				$driver->set_hostname(
					Settings::get('sms_hostname' . $key)
				);

				// set user
				$driver->set_user(
					Settings::get('sms_user' . $key)
				);

				// set password
				$driver->set_password(
					Settings::get('sms_password' . $key)
				);

				// set password
				$driver->set_phone_number(
					Settings::get('sms_phone_number' . $key)
				);

				// Get messages_ids
				$ids = array();

				foreach($messages as $m)
				{
					$ids[] = $m->id;
				}

				// Get all new delivery notifications
				$driver_messages = $driver->check_delivery();

				if (!is_array($driver_messages) || $driver_messages === False) 
				{
					throw new Exception('Error during downloading message status.');
				}

				foreach ($driver_messages as $driver_message) 
				{
					// change message status
					$sms_message = new Sms_message_Model($driver_message->id);

					if (!$sms_message->id) 
					{
						continue;
					}

					$delivered_date = $driver_message->delivery_date != '' ? 
						date('Y-m-d H:i:s', strtotime($driver_message->delivery_date)) : date('Y-m-d H:i:s');

					$sms_message->state = $driver_message->status;

					if($driver_message->status == Sms_message_Model::SENT_FAILED)
					{
						$sms_message->error_message = $driver_message->status_text;
					}

					$sms_message->delivered_date = $delivered_date;
					$sms_message->save_throwable();

					$count++;
				}
			}

			$sms_message->transaction_commit();

			return $count;
		} 
		catch (Exception $e) 
		{
			$sms_message->transaction_rollback();
			throw new Exception($e);
		}
	}
        
        
	/**
	 * Function receive SMS messages from GSM gw.
	 *
	 * @author Ondrej Fibich, Roman Sevcik, Jakub Juračka
	 */
	private function receive_sms_messages()
	{
		$sms_message = new Sms_message_Model();
		$user_model = new User_Model();

		$users = array();	
		
		$active_drivers = Sms::get_active_drivers();

					
		// for each active driver
		foreach ($active_drivers as $key => $driver)
		{
			try 
			{
				$sms_message->transaction_start();

				// create driver
				$driver = Sms::factory($key);

				// bad driver
				if (!$driver)
					continue;

				// set hostname
				$driver->set_hostname(
					Settings::get('sms_hostname' . $key)
				);

				// set user
				$driver->set_user(
					Settings::get('sms_user' . $key)
				);

				// set password
				$driver->set_password(
					Settings::get('sms_password' . $key)
				);

				// set password
				$driver->set_phone_number(
					Settings::get('sms_phone_number' . $key)
				);
								
				$driver_messages = $driver->receive();

				if(!is_array($driver_messages))
				{
					throw new Exception('Error during getting incoming messages.');
				}

				$recieved_remote_ids = array();

				foreach ($driver_messages as $driver_message)
				{   
					$phone_numbers = array
					(
						ltrim($driver_message->sender, '+'),
						ltrim($driver_message->recipient, '+')
					);

					foreach ($phone_numbers as $phone_number)
					{
						if (!array_key_exists($phone_number, $users))
						{
							$user = $user_model->get_user_by_phone_number(
								$phone_number
							);

							$users[$phone_number] = $user ? $user->id : NULL;
						}
					}

					$delivered_date = $driver_message->date != '' ? date('Y-m-d H:i:s', strtotime($driver_message->date)) : date('Y-m-d H:i:s');

					// save message to database
					$new_message = new Sms_message_Model();
					$new_message->driver_message_id = $driver_message->index;
					
					$new_message->sender_number = str_replace("+", "", $driver_message->sender);
					$new_message->receiver_number = str_replace("+", "", $driver_message->recipient);

					$new_message->sender_id = $users[$new_message->sender_number];
					$new_message->receiver_id = $users[$new_message->receiver_number];

					$new_message->user_id = 1;
					$new_message->stamp = date('Y-m-d H:i:s');
					$new_message->send_date = $delivered_date;
					$new_message->delivered_date = $delivered_date;
					$new_message->text = $driver_message->text;
					$new_message->driver = $key;
					$new_message->parts = $driver_message->parts;
					$new_message->type = Sms_message_Model::RECEIVED;
					$new_message->state = Sms_message_Model::RECEIVED_UNREAD;
					
					$new_message->save_throwable();
					
					$recieved_remote_ids[] = $driver_message->index;
				}
								
				if (count($recieved_remote_ids))
				{
					Log_queue_Model::info(
						__('%d sms message has been received.', array
						(
								count($recieved_remote_ids)
						))
					);
				}

				$sms_message->transaction_commit();

				// Saved, then label sms on remote server as saved
				$driver->label_as_received($recieved_remote_ids);

				return count($recieved_remote_ids);
			}
			catch (Exception $e)
			{
				$sms_message->transaction_rollback();
				throw new Exception($e);
			}

		}
	}

	/**
	 * Notifies adminstrator about end of member contract
	 *
	 * @author David Raška
	 */
	private function notification_contract_expiration()
	{
		$count = 0;
		if (date('H:i', $this->t) == '00:' . self::AM_FINANCE_AUTOMATIC_ACTIONS)
		{
			if (Settings::get('notification_contract_expiration_group'))
			{
				try
				{
					$cm = new Contract_Model();
					$ending_contracts = $cm->where('end_date', date::append_days(date('Y-m-d', $this->t), Settings::get('days_before_contract_expiration_notification')))->find_all();

					$agm = new Aro_group_Model();
					$aros = $agm->get_aros(Settings::get('notification_contract_expiration_group'));

					foreach ($ending_contracts as $contract)
					{
						$message = 'contract_end';

						if ($contract->auto_switch_to_indefinite)
						{
							$message = 'contract_indefinite';
						}

						foreach ($aros as $aro)
						{
							Mail_message_Model::create(
								User_Model::ASSOCIATION, $aro->id,
								mail_message::format(
									$message.'_subject',
									array
									(
										$contract->number
									)),
								mail_message::format(
									$message,
									array
									(
										date('Y-m-d', strtotime($contract->end_date)),
										$contract->member->name,
										$contract->number
									))
							);
						}

						$count++;
					}
				} catch (Exception $e)
				{
					self::log_error('notification_contract_expiration', $e);
				}
			}
		}

		return $count;
	}

	/**
	 * Changes end date of contracts to indefinite
	 *
	 * @author David Raška
	 */
	private function switch_contracts_to_indefinite()
	{
		$count = 0;
		if (date('H:i', $this->t) == '00:' . self::AM_FINANCE_AUTOMATIC_ACTIONS)
		{
			try
			{
				$cm = new Contract_Model();
				$cm->transaction_start();
				$ending_contracts = $cm->where(array
				(
					'end_date' => date('Y-m-d', $this->t),
					'auto_switch_to_indefinite' => 1
				))->find_all();

				foreach ($ending_contracts as $contract)
				{
					$parent = new Contract_Model($contract->contract_id);
					// Find maximum possible end date
					if($parent->id && !$parent->auto_switch_to_indefinite && $parent->end_date)
					{
						$contract->end_date = $parent->end_date;
					}
					else
					{
						$contract->end_date = Settings::get('fee_default_date_to');
					}

					$contract->duration = 0;
					$contract->save_throwable();

					$count++;
				}
				$cm->transaction_commit();
			} catch (Exception $e)
			{
				$cm->transaction_rollback();
				self::log_error('notification_contract_expiration', $e);
			}
		}

		return $count;
	}

	/**
	 * Sent e-mails from queue
	 *
	 * @author Michal Kliment
	 */
	private function send_queued_emails()
	{
	    $count = 0;
	
		$email_queue_model = new Email_queue_Model();

		$email_queue = $email_queue_model->get_current_queue();

		if (!count($email_queue))
			return 0; // do not connect to SMTP server for no reason (fixes #336)

		$swift = email::connect();

		foreach ($email_queue as $email)
		{
			// Build recipient lists
			$recipients = new Swift_RecipientList;
			$recipients->addTo($email->to);

			// E-mail hash
			$hash = sha1($email->id . $email->to . $email->body);
			$email->hash = $hash;

			// Build the HTML message
			$html_message = email::create_preview_link($hash) . $email->body;

			// email has attachment
			if (count($email->files))
			{
				$message = new Swift_Message($email->subject);
				$message->addChild(new Swift_Message_Part($html_message, "text/html"));

				// Add attachments
				foreach ($email->files as $file)
				{
					// create attachment
					$attachment = new Swift_Message_Attachment(
						$file->get_data(),
						$file->name,
						$file->mime
					);

					// attach to message
					$message->attach($attachment);
				}
			}
			else
			{
				// Build the HTML message
				$message = new Swift_Message($email->subject, $html_message, "text/html");
			}

			// Send
			if (Config::get('unit_tester') ||
				$swift->send($message, $recipients, $email->from))
			{
				$email->state = Email_queue_Model::STATE_OK;
			}
			else
			{
				$email->state = Email_queue_Model::STATE_FAIL;
			}

			$email_queue->send_time = date('Y-m-d H:i:s');
			$email->save();

			$count++;
		}

		$swift->disconnect();

		return $count;
	}

	/**
	 * Invoices VoIP services
	 *
	 * @author Jan Dubina
	 */
	public function import_voipex()
	{
		if (Settings::get('invoicing_voip_automatically_enabled') &&
			date('i', $this->t) == self::AM_VOIP_INVOICING)
		{
		    echo "Importing VOIP...";

			$date = new Datetime('last day of previous month');
			
			try
			{
				$count = Phone_invoices_Controller::import_voipex(
					$date->format('Y-m-d')
				);

				echo " $count items imported.\n";
			}
			catch (Exception $e)
			{
				self::log_error('voip_invoicing', $e);

				echo "Error: " . $e->getMessage() . "\n";
			}
		}
	}

	/**
	 * Invoices members fees forward
	 *
	 * @author Jan Dubina, Michal Kliment
	 */
	public function invoice_member_fees()
	{
		if (Settings::get('automatic_invoicing_enabled') &&
			date('H:i', $this->t) == '04:' . self::AM_MEMBERS_FEES_INVOICING)
		{
            echo "Invoicing member fees...";

            $date = date('Y-m-d', $this->t);

			try
			{
				$count = Invoices_Controller::worker_invoicing_members_fees($date);
				echo " $count invoices generated.\n";
			}
			catch (Exception $e)
			{
				self::log_error('voip_invoicing', $e);

				echo "Error: " . $e->getMessage() . "\n";
			}
		}
	}
}
