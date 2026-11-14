<?php

use Symfony\Component\Mime\Message;

 defined('SYSPATH') or die('No direct script access.');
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
	/** Activation Minute for notification (long action) */
	const AM_NOTIFICATION		= '10';
    /** Activation Minute for Vtiger synchronization - each hour (long action) */
	const AM_VTIGER_SYNC        = '30';
	/** Activation HOUR for config autobackup - once per day */
	const AH_AUTOBACKUP			= '22';
	/** Activation HOUR for check configs on remote server - once per day AFTER autobackup RUN! */
	const AH_AUTOBACKUP_CHECK	= '03';
	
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
		$method = text::str_replace('|', ' ' . __('or') . ' ', $method);
		$text = KO7::lang(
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
		$this->t = time();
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
		// script needs to be run from its server machine
		if (server::remote_addr() != server::server_addr() &&
			server::remote_addr() != "127.0.0.1")
		{
			echo 'access denied';
			die();
		}
		
		// CRON failure detection (#754)
		$last_active = intval(Settings::get('cron_last_active'));
		
		if ($last_active > 0) // not for the first time
		{
			if (($this->t - $last_active) > 110) // diff higher than 110 seconds => log failure
			{
				$data = array
				(
					'from'	=> date('Y-m-d H:i:s', $last_active),
					'to'	=> date('Y-m-d H:i:s', $this->t)
				);

				$desc = __(
					'CRON (scheduler) was offline from %s to %s (%s) some ' .
					'system operation may not be performed', array
					(
						$data['from'], $data['to'],
						($this->t - $last_active) . ' ' . __('seconds')
					)
				);
				
				Log_queue_Model::ferror(__('CRON failure'), $desc);
			}
		}
		
		Settings::set('cron_last_active', $this->t);

		// Sends info about new mobile app version 
		if(Settings::get('last_mobile_app_version_notified') != FREENETIS_MOBILE_VERSION)
		{
			$this->notify_about_new_version_app();
		}

		// daily actions
		
		if (date('H:i', $this->t) == '00:00')
		{
			try
			{
				if (Settings::get('ulogd_enabled') == '1')
				{
					$this->members_traffic_partitions_daily();
				}
			}
			catch (Exception $e)
			{
				self::log_error('members_traffic_partitions_daily', $e);
			}

			try
			{
				// first day in month (per month)
				if (date('d', $this->t) == '01' && Settings::get('ulogd_enabled') == '1')
				{
					$this->members_traffic_partitions_montly();
				}
			}
			catch (Exception $e)
			{
				self::log_error('members_traffic_partitions_monthly', $e);
			}

			try
			{
				if (Settings::get('action_logs_active') == '1')
				{
					$this->logs_partitions_daily();
				}
			}
			catch (Exception $e)
			{
				self::log_error('action_logs_active', $e);
			}

			$this->auto_close_tickets();
		}
		
		/* Each day at 5:xx */
		if (date('H:i', $this->t) == '05:' . self::AM_CONNECTION_TEST)
		{
			try
			{
				$this->update_applicant_connection_test();
			}
			catch (Exception $e)
			{
				self::log_error('update_applicant_connection_test', $e);
			}
		}

		// Make config autobackup once per day - Each day at 23:10
		if (date('H:i', $this->t) == (self::AH_AUTOBACKUP . ':10'))
		{
			try
			{
				$this->backup_device_configs();
			}
			catch (Exception $e)
			{
				self::log_error('update_config_backup', $e);
			}
		}

		// Check config autobackup once per day - Each day at 03:xx
		if (date('H:i', $this->t) == (self::AH_AUTOBACKUP_CHECK . ':10'))
		{
			try
			{
				$this->check_device_backup_configs();
			}
			catch (Exception $e)
			{
				self::log_error('check_device_remote_config_backup', $e);
			}
		}

		// // Update electricity outages - Each hour at xx:20
		if (date('i', $this->t) == '20')
		{
			try
			{
				$this->check_incoming_emails();
				$this->check_electricity_outages();
			}
			catch (Exception $e)
			{
				self::log_error('electricity_outages', $e);
			}
		}
		
		// send emails

		try
		{
			if (Settings::get('email_enabled'))
				$this->send_quened_emails();
		}
		catch (Exception $e)
		{
			self::log_error('send_quened_emails', $e);
		}

		// SMS should be down there because they can take a while
		try
		{
			if (Settings::get('sms_enabled') && Sms::enabled())
			{
				//send quened SMS
				$this->send_quened_sms();

				//receive SMS
				self::receive_sms();
			}
		}
		catch (Exception $e)
		{
			self::log_error('send_quened_sms|receive_sms', $e);
		}

		// update allowed subnets
		
		try
		{
			if (Settings::get('allowed_subnets_enabled'))
			{
				$this->update_allowed_subnets();
			}
		}
		catch (Exception $e)
		{
			self::log_error('update_allowed_subnets', $e);
		}
		
		// update local subnets
		$this->update_local_subnets();
		
		if (Settings::get('monitoring_enabled'))
		{
			// send notification from monitoring
			$this->monitoring_notification();
		}

		// update ulogd
		try
		{
			if (Settings::get('ulogd_enabled'))
			{
				$this->update_ulogd();
			}
		}
		catch (Exception $e)
		{
			self::log_error('update_ulogd', $e);
		}
		
		// interuption message activation and notification on interuption
		// start and end (each day after midnight)
		$this->update_and_redirect_interrupted_members();
		
		// former members message activation (each day after midnight)
		$this->update_and_redirect_former_members();
		
		// bank statements import
		$this->bank_statements_import();

		$this->remind_agreed_tickets();
		
		// automatic notification messages activation
		$this->notification_activation();
		
		// fee deduction (monthly)
		if (Settings::get('finance_enabled'))
		{
			$this->fee_deduction();
		}
		
		//synchronize with vtiger CRM
		$this->vtiger_sync();
		
		// set state of module (last activation time)
		Settings::set('cron_state', date('Y-m-d H:i:s'));
	}

	/**
	 * Remind agreed ticket to technicians
	 * 
	 * @author Jakub Juracka
	 */
	private function remind_agreed_tickets()
	{
		$reminder_model = new Tickets_reminder_Model();
		$notification_device_model = new Api_account_device_Model();

		$to_notify = $reminder_model->get_tickets_to_remind($this->t, 1);

		foreach($to_notify as $reminder)
		{
			$reminder = new Tickets_reminder_Model($reminder->id);
			try
			{	
				$ticket = new Ticket_Model($reminder->ticket_id);

				if($reminder->state !== Tickets_reminder_Model::STATE_PENDING || $ticket->state !== Ticket_Model::STATE_AGREED)
					continue;

				$reminder_model->transaction_start();

				$ticket_title = !$ticket->title ? ($ticket->name ? $ticket->name : $ticket->member->name) : htmlspecialchars_decode($ticket->title);
				$email_subject = "#$ticket->id - $ticket_title";

				$message_model = new Message_Model();
				$message = $message_model->get_message_by_type(Message_Model::TICKET_REMINDER);

				$ap = ($ticket->address_point->street ? $ticket->address_point->street->street : $ticket->address_point->town->quarter)
							. ' ' . $ticket->address_point->street_number . ', ' . $ticket->address_point->town->town;

				$techs = arr::from_objects($ticket->get_assigned_users($ticket->id), 'name');
				$techs_text = implode(', ', $techs);

				$message_data = array
				(
					'name'	=> $ticket->name,
					'title'	=> $ticket->title,
					'address' => $ap,
					'contact' => html::anchor("tel:$ticket->phone", $ticket->phone) . ' ; ' . html::anchor("mailto:$ticket->email", $ticket->email),
					'type'	=> $ticket->get_ticket_type($ticket->type),
					'comment'	=> $ticket->comment,
					'priority'	=> $ticket->get_ticket_priority($ticket->priority),
					'state'	=> $ticket->get_ticket_state($ticket->state),
					'planned_date_start' => $ticket->planned_date_start ? date('d.m.Y', strtotime($ticket->planned_date_start)) : __('Not set'),
					'planned_date_end' => $ticket->planned_date_end ? date('d.m.Y', strtotime($ticket->planned_date_end)) : __('Not set'),
					'agreed_date' => $ticket->agreed_date ? date('d.m.Y H:i', strtotime($ticket->agreed_date)) : __('Not set'),
					'duration'	=> $ticket->duration ? $ticket->duration . 'h' : __('Not set'),
					'link'	=> html::anchor(url_lang::base() . 'ticket_system/show/' . $ticket->id, 'Link'),
					'techs'	=> $techs_text
				);

				$message_text = htmlspecialchars_decode(
					Message_Model::render_template($message->email_text, $message_data)
				);

				// Send internal message
				Mail_message_Model::create(
					User_Model::ASSOCIATION, $reminder->user_id,
					htmlspecialchars($email_subject),
					$message_text
				);

				// Send mobile notifications
				// Send mobile notifications
				if(module::e('mobile_app') && Settings::get('notification_phone_enabled'))
				{
					$users = [$reminder->user_id];

					$tokens = $notification_device_model->get_users_tokens($users, [$notification_device_model::T_INFORM, $notification_device_model::T_TICKET_OWN]);

					$tokens = array_unique($tokens);

					$notification_model = new Phone_notifications();

					// Define notification body data
					$data = array
					(
						'id' => $ticket->id,
						'author' => "System FreenetIS" 
					);

					$notification_model->send_notifications(
						__('Ticket reminder') . ' [' . $ticket->id . ': ' . $ticket_title . ']', 
						__('Agreed date') . ': ' . $message_data['agreed_date'], 
						Phone_notifications::T_TICKET, 
						$data, 
						$tokens);
				}

				$reminder->state = Tickets_reminder_Model::STATE_DONE;
				$reminder->save_throwable();

				$reminder_model->transaction_commit();
			}
			catch(Exception $e)
			{
				$reminder_model->transaction_rollback();
				$reminder->state = $reminder::STATE_ERROR;
				$reminder->save_throwable();
				$m = "Cannot send ticket reminder.";
				self::log_error($m, $e);
				Log_queue_Model::error($m, $e);
			}
		}			
	}

	/**
	 * Auto-close tickets, which should be closed
	 * 
	 * @author Jakub Juracka
	 */
	private function auto_close_tickets()
	{
		$ts = new Ticket_Model();

		try
		{
			$to_close = $ts->get_closing_tickets();

			foreach($to_close as $ticket)
			{
				// Set new state and save
				$ticket->state = $ts::STATE_DONE;
				$ticket->done_date = date('Y-m-d');
				
				// Get changes
				$ticket_changes = $ticket->get_ticket_changes();
				
				$ticket->save_throwable();

				$ticket_changes_model = new Tickets_change_Model();
				$ticket_changes_model->ticket_id = $ticket->id;
				$ticket_changes_model->user_id = NULL;
				$ticket_changes_model->save_throwable();

				// Save changes detail
				foreach($ticket_changes as $attr => $values)
				{
					$ticket_change_detail = new Tickets_changes_detail_Model();

					$ticket_change_detail->tickets_change_id = $ticket_changes_model->id;
					$ticket_change_detail->attribute = $attr;
					$ticket_change_detail->old_value = $values['old'];
					$ticket_change_detail->new_value = $values['new'];

					$ticket_change_detail->save_throwable();
				}
			}

			// Inform admins about auto-closed tickets
			if(count($to_close))
			{
				$mm = new Message_Model();
				$message = $mm->get_message_by_type($mm::TICKET_AUTO_CLOSE);
				$list = [];

				foreach($to_close as $ticket)
				{
					$last = $ticket->get_last_update_info();

					$list[] = html::anchor(url_lang::base().'ticket_system/show/'.$ticket->id, $ticket->name ?? $ticket->member->name, ['target'=>'_blank']).
						": ". $ticket->get_ticket_type($ticket->type).' - [' . __("last update") . ': ' . date('Y-m-d', strtotime($last->create_date)). 
						'/' .$last->username . ']';
				}

				$text = htmlspecialchars_decode(Message_Model::render_template(
					$message->email_text, array
					(
						'total'			=> count($to_close),
						'ticket_list'	=> implode('<br/>', $list)
					)
				));

				// Finally, send email
				$aro = new Aro_group_Model();
				$users = $aro->get_aros(Settings::get('ticket_watching_aro_group_id'));

				foreach($users as $user)
				{
					Mail_message_Model::create(Member_Model::ASSOCIATION, $user->id, __('Auto-closing tickets'), $text);
				}
			}
		}
		catch(Exception $e)
		{
			$m = "Cannot close 'waiting' emails.";
			self::log_error($m, $e);
			Log_queue_Model::error($m, $e);
		}
	}

	/**
	 * Autocheck of electricity planned outages
	 * 
	 * @author Jakub Juracka
	 */
	private function check_electricity_outages()
	{
		$ticket_type = Settings::get('ticket_eon_outage_type');
		$member_name = __('Electricity outage');

		$eon = new Eon();

		if(!Settings::get('ticket_eon_outages') || 
			!Settings::get("ticket_system_enabled") || 
			!Settings::get("networks_enabled") || 
			!Settings::get('ticket_eon_outage_type') || 
			!Settings::get('default_member_fast_add'))
		{
			return;
		}

		// First, proccess all already saved outages tickets
		$outages_tickets = ORM::factory('ticket')->where(array
			(
				'remote_identifier !=' => "NULL",
				'member_id' => Settings::get('default_member_fast_add'),
				'type'		=> Settings::get('ticket_eon_outage_type')
			))
			->find_all();

		foreach($outages_tickets as $ticket)
		{
			$from = strtotime($ticket->agreed_date);
			$to = $from;
			$time = date::parse_time($ticket->duration);

			if($time->hours)
			{
				$to = strtotime("+$time->hours hours", $to);
			}
			if($time->minutes)
			{
				$to = strtotime("+$time->minutes minutes", $to);
			}

			// Change ticket state by date
			$now = strtotime('now');

			if($now > $from)
			{
				$ticket->state = $now >= $to ? Ticket_Model::STATE_DONE : Ticket_Model::STATE_IN_PROGRESS;
				$ticket->done_date = $ticket->agreed_date;
				$ticket->save_throwable();
			}
		}

		// Get all device's towns
		$device_model = new Device_Model();
		$aps = $device_model->get_all_assigned_towns_streets();
		$outages = [];

		foreach($aps as $ap)
		{
			$filter = new Eon_filter();

			$filter->town($ap->town)
				->zip_code($ap->zip_code)
				->street($ap->street)
				->to(strtotime('+1 months'));

			$data = $eon->get_outages($filter);

			foreach($data as $row)
			{
				$outages[] = $row;
			}
		}

		$ap_model = new Address_point_Model();

		// Make new tickets for outages
		foreach($outages as $outage)
		{
			foreach($outage->terms as $term)
			{
				foreach($outage->address_points as $outage_ap)
				{
					// Find address point
					$ap = $ap_model->get_by_string($outage_ap->town, $outage_ap->district, $outage_ap->street, null, $outage_ap->zip_code);
					
					// Update GPS coordinates
					$gpsx = doubleval($outage_ap->gpsx);
					$gpsy = doubleval($outage_ap->gpsy);

					if (gps::is_valid_degrees_coordinate($gpsy))
					{
						$gpsy = gps::degrees2real($gpsy);
					}

					if (gps::is_valid_degrees_coordinate($gpsx))
					{
						$gpsx = gps::degrees2real($gpsx);
					}

					// $ap_model->update_gps_coordinates($ap->id, $gpsx, $gpsy);

					// Check if ticket already exists
					$ticket = ORM::factory('ticket')->where(array
						(
							'remote_identifier' => $outage->number,
							'address_point_id' => $ap->id,
							'type' => $ticket_type,
							'name' => $member_name
						))
						->find();

					$exists = $ticket->id ? TRUE : FALSE;

					// Update/create record
					$ticket->remote_identifier = $outage->number;
					$ticket->state = $ticket->id ? $ticket->state : Ticket_Model::STATE_AGREED;
					$ticket->type = $ticket_type;
					$ticket->planned_date_start = date('Y-m-d', $term->from);
					$ticket->planned_date_end = date('Y-m-d', $term->to);
					$ticket->agreed_date = date('Y-m-d H:i', $term->from);
					$ticket->duration = date('H:i', $term->to - $term->from - 3600);
					$ticket->member_id = Settings::get('default_member_fast_add');
					$ticket->user_id = NULL;
					$ticket->address_point_id = $ap->id;
					$ticket->name = $member_name;
					$ticket->email = null;
					$ticket->phone = null;
					$ticket->priority = Ticket_Model::PRIORITY_HIGH;
					
					// Specify comment with outage detail
					if(date('d.m.Y', $term->from) == date('d.m.Y', $term->to))
					{
						$ticket->comment = date('H:i', $term->from) . ' - ' . date('H:i', $term->to);
					}
					else
					{
						$ticket->comment = date('d.m.Y H:i', $term->from) . ' - ' . date('d.m.Y H:i', $term->to);
					}

					$ticket->comment .= "\n<br/>" . $outage->description;

					if(count($outage_ap->street_numbers))
					{
						$ticket->comment .= "\n<br/><br/>" . __("street numbers") . ': ' . implode(', ', $outage_ap->street_numbers);
					}
					
					$ticket->save_throwable();

					// Send notifications about new ticket
					if(!$exists)
					{
						// Send notif to watchers?
						if(Settings::get('ticket_watching_enabled') || Settings::get('ticket_notification_technicians'))
						{
							$aro_group_id = Settings::get('ticket_watching_aro_group_id');

							$watcher = new Watcher_Model();
							$message_model = new Message_Model();

							// Set new watching rule
							$watcher->add_group_to_object($aro_group_id, Watcher_Model::TICKET, $ticket->id);

							$message_data = array
							(
								'user'	=> $ticket->user->name . ' ' . $ticket->user->surname,
								'name'	=> $ticket->name,
								'address' => $ticket->address_point,
								'contact' => html::anchor("tel:$ticket->phone", $ticket->phone) . ' ; ' . html::anchor("mailto:$ticket->email", $ticket->email),
								'type'	=> $ticket->get_ticket_type($ticket->type),
								'comment'	=> $ticket->comment,
								'priority'	=> $ticket->get_ticket_priority($ticket->priority),
								'state'	=> $ticket->get_ticket_state($ticket->state),
								'planned_date_start' => $ticket->planned_date_start ? date('d.m.Y', strtotime($ticket->planned_date_start)) : __('Not set'),
								'planned_date_end' => $ticket->planned_date_end ? date('d.m.Y', strtotime($ticket->planned_date_end)) : __('Not set'),
								'agreed_date' => $ticket->agreed_date ? date('d.m.Y H:i', strtotime($ticket->agreed_date)) : __('Not set'),
								'done_date' => $ticket->done_date ? date('d.m.Y', strtotime($ticket->done_date)) : __('Not set'),
								'duration'	=> $ticket->duration ? $ticket->duration . 'h' : __('Not set'),
								'link'	=> html::anchor(url_lang::base() . 'ticket_system/show/' . $ticket->id, 'Link'),
								'techs'	=> ''
							);

							// Send info about new ticket if required
							if(Settings::get('ticket_watching_enabled') && Settings::get("ticket_watching_add"))
							{
								$message_new = $message_model->get_message_by_type(Message_Model::TICKET_NEW);
								$tm = new Ticket_Model();
	
								$email_subject = "#$ticket->id - " . $tm->get_ticket_type($ticket->type);

								// Send notification about new ticket added
								$watcher->send_messages_by_object(
									Watcher_Model::TICKET, 
									$ticket->id, 
									$email_subject,
									$message_new, 
									$message_data, 
									True);
							}
						}

						// Send phone notifications
						// if(module::e('mobile_app') && Settings::get('notification_phone_enabled'))
						// {
						// 	$api_account_token_model = new Api_account_device_Model();
						// 	$notification_model = new Phone_notifications();

						// 	$user_model = new User_Model();
						// 	$users = $user_model->select_list_to_ticket();

						// 	// Get tokens
						// 	$all_tokens = $api_account_token_model->get_users_tokens(array_flip($users), $api_account_token_model::T_INFORM);

						// 	// Define notification body data
						// 	$data = array
						// 	(
						// 		'id' => $ticket->id,
						// 		'author' => __("Planned electricity outage") 
						// 	);

						// 	$body =  $ticket->get_ticket_type($ticket->type) . ": " . date('d.m.Y H:i', strtotime($ticket->agreed_date));

						// 	$notification_model->send_notifications($ticket->address_point->to_str() . ' [' . $ticket->id . ']', $body, Phone_notifications::T_TICKET, $data, $all_tokens);
						// }
					}
				}
			}
		}	
	}


	/**
	 * Autobackup device configs
	 * 
	 * @author Jakub Juracka
	 */
	public function backup_device_configs()
	{
		// Check if is enabled
		if(!Settings::get('device_autobackup_enabled'))
		{
			return;
		}

		$autobackup = new Device_autobackup();

		if(!$autobackup->is_connected())
		{
			throw new Exception('Autobackup server is not reachable.');
		}

		$autobackup->update_all();
	}

	/**
	 * Autobackup device configs CHECK
	 * 
	 * @author Jakub Juracka
	 */
	private function check_device_backup_configs()
	{
		// Check if is enabled
		if(!Settings::get('device_autobackup_enabled'))
		{
			return;
		}

		$autobackup = new Device_autobackup();

		if(!$autobackup->is_connected())
		{
			throw new Exception('Autobackup server is not reachable.');
		}

		$devices = ORM::factory('device')->where(array
			(
				'autobackup_type IS NOT' => NULL,
			))->select_list();

		foreach($devices as $id => $name)
		{
			$d = new Device_Model($id);

			try
			{
				$autobackup->is_active($d->id);

				$d->autobackup_state = Device_Model::AB_OK;
				$d->save_throwable();
			}
			catch(Exception $e)
			{
				$d->autobackup_state = Device_Model::AB_ERROR;
				$d->save_throwable();
			}
		}
	}

	/**
	 * Creates new tickets from incoming emails
	 * 
	 * @author Jakub Juračka
	 */
	private function check_incoming_emails()
	{
		if(!Settings::get('imap_enabled') || 
			!Settings::get('imap_autocreate_ticket') || 
			!Settings::get('ticket_system_enabled'))
		{
			return FALSE;
		}

		$contact_model = new Contact_Model();
		$eq_id = NULL;

		try
		{
			$contact_model->transaction_start();

			$imap = new imap();

			$imap->open();

			$overview = $imap->fetch_overview();

			$bl = Settings::get('imap_ticket_blacklist');

			$blacklist = $bl ? explode(';', $bl) : [];

			foreach($overview as $t)
			{
				$eq_id = NULL;
				$date = $t->udate;

				if((Settings::get('imap_ticket_from_time') && $date < Settings::get('imap_ticket_from_time')) ||  
					(Settings::get('imap_ticket_only_unseen') && $t->seen))
				{
					continue;
				}

				// Check if exists
				$exists = ORM::factory('email_queue')->where(array
					(
						'message_id' => $t->message_id
					))->find();

				if($exists && $exists->id)
				{
					continue;
				}

				$key = $imap->get_msg_index_by_uid($t->uid);

				$email = $imap->get_message($key);

				if(in_array($email->sender_email, $blacklist))
				{
					continue;
				}

				$email_text = $email->get_email_content();

				// Is it VOIP message?
				if(Settings::get('imap_ticket_voip_enabled') && 
					Settings::get('imap_ticket_voip_address') == $email->sender_email)
				{
					$contact_model = new Contact_Model();

					//Get phone number from subject
					preg_match('/[\s+\+]\d+\s+/', $email->subject, $matches);

					$phone = $msg_phone = NULL;

					if(!count($matches))
					{
						continue; // No phone number found
					}
					else
					{
						$phone = $msg_phone = text::trim($matches[0]);
					}

					// try iterably find
					$limit = (strlen($phone)-7);
					for($i = 1; $i <= $limit; $i++)
					{
						$record_id = $contact_model->find_contact_id(Contact_Model::TYPE_PHONE, $phone);

						if($record_id > 0)
						{
							break;
						}
						else
						{
							$phone = substr($phone,1); // Remove one starting character
						}
					}

					$record = new Contact_Model($record_id ? $record_id : NULL);
					$assigned_users = $record->get_assigned_users();
					
					if(!count($assigned_users) && Settings::get('imap_ticket_only_known_hosts'))
					{
						continue;
					}

					if(count($assigned_users))
					{
						$member = new Member_Model($assigned_users[0]->member_id);
					}
					else
					{
						$member = new Member_Model(Settings::get('imap_ticket_voip_default_member'));
					}

					if(!$member->id)
					{
						continue;
					}

					// Add email to queue
					$email_queue = new Email_queue_Model();

					$email_queue->prev_email_queue_id = null;
					$email_queue->message_id = $email->message_id;
					$email_queue->from = $email->sender_email;
					$email_queue->from_name = $email->sender_name;
					$email_queue->to = $email->receiver_email;
					$email_queue->to_name = $email->receiver_name;
					$email_queue->subject = $email->subject;
					$email_queue->body = $email_text;
					$email_queue->body_plain_text = $email->get_email_content(TRUE, TRUE);
					$email_queue->state = Email_queue_Model::STATE_RECEIVED;
					$email_queue->access_time = date('Y-m-d H:i:s', strtotime($email->date ?? ""));
					$email_queue->create_date = date('Y-m-d H:i:s', strtotime($email->date ?? ""));

					$email_queue->save_throwable();

					$eq_id = $email_queue->id;

					// Save attachments
					$attach = $email->get_attachments();

					if(count($attach))
					{
						$path = 'media/files/emails/' . $email_queue->id . '/';
						// Check folder structure
						if(!file_exists($path))
						{
							mkdir($path, 0777, TRUE);
						}

						foreach($attach as $p)
						{
							if(!$p->filename)
							{
								continue;
							}

							$filepath = $path . $p->filename;

							// If exists, create new random name
							if(file_exists($filepath))
							{
								$filepath = $path . uniqid("attach_") . "." . pathinfo($p->filename, PATHINFO_EXTENSION);
							}

							$file = fopen($filepath, 'w');
							fwrite($file, $p->content);
							fclose($file);
							
							// Make DB file record
							$file_db = new File_Model();

							$file_db->name = $p->filename;
							$file_db->mime = $p->mime;
							$file_db->hash = sha1_file($filepath, true);
							$file_db->size = $p->bytes;
							$file_db->path = $filepath;
							$file_db->file_category_id = File_category_Model::T_EMAIL_ATTACHMENT;
							$file_db->email_queue_id = $email_queue->id;

							$file_db->save_throwable();
						}
					}

					// Update message text
					$email_queue->body = $email_text;
					$email_queue->save_throwable();

					// save ticket
					$comment = "<b>" . __("Subject") . "</b>:" . $email->subject . '<br><br>';
					$comment .= strip_tags(preg_replace("/<([a-z][a-z0-9]*)[^>]*?(\/?)>/si",'<$1$2>', $email_text), '<p><br><br/>');

					$ticket = new Ticket_Model();

					$ticket->state = Ticket_Model::STATE_NEW;
					$ticket->email_queue_id = $email_queue->id;
					$ticket->create_date = date('Y-m-d H:i:s', strtotime($email->date ?? ""));
					$ticket->planned_date_end = NULL;
					$ticket->planned_date_start = NULL;
					$ticket->agreed_date = NULL;
					$ticket->done_date = NULL;
					$ticket->user_id = 1;
					$ticket->address_point_id = $member->address_point_id;
					$ticket->comment =  $comment;
					$ticket->type = Settings::get('imap_ticket_default_type');
					$ticket->member_id = $member->id;
					$ticket->priority = Ticket_Model::PRIORITY_HIGH;
					$ticket->duration = NULL;
					$ticket->name = $member->name;
					$ticket->phone = $msg_phone;
					$ticket->email = $email->sender_email;

					$ticket->save_throwable();

					continue;
				} // ELSE process message

				// Reply on message from system?
				$exists_parent = null;
				if($email->in_reply_to)
				{
					$exists_parent = ORM::factory('email_queue')->where(array
					(
						'message_id' => $email->in_reply_to,
						'create_date !=' => date('Y-m-d H:i:s', strtotime($email->date ?? ""))
					))->find();
				}

				// if not exists, check if exists with similar subject
				if(!$exists_parent || !$exists_parent->id)
				{
					$exists_parent = ORM::factory('email_queue')->find_parent_email($email->sender_email, $email->subject, $email->date);
				}

				$from = $email->sender_email;

				if(!$exists_parent)
				{
					// Check, if sender has account
					$contact_id = $contact_model->find_contact_id(Contact_Model::TYPE_EMAIL, $from);
					$contact = new Contact_Model($contact_id);

					$users = $contact->get_assigned_users();

					if(!is_countable($users) || !count($users))
					{
						continue;
					}
				}

				// Add email to queue
				$email_queue = new Email_queue_Model();

				$email_queue->prev_email_queue_id = $exists_parent && $exists_parent->id ? $exists_parent->id : null;
				$email_queue->message_id = $email->message_id;
				$email_queue->from = $email->sender_email;
				$email_queue->from_name = $email->sender_name;
				$email_queue->to = $email->receiver_email;
				$email_queue->to_name = $email->receiver_name;
				$email_queue->subject = $email->subject;
				$email_queue->body = $email_text;
				$email_queue->body_plain_text = $email->get_email_content(TRUE, TRUE);
				$email_queue->state = Email_queue_Model::STATE_RECEIVED;
				$email_queue->access_time = date('Y-m-d H:i:s', strtotime($email->date ?? ""));
				$email_queue->create_date = date('Y-m-d H:i:s', strtotime($email->date ?? ""));

				$email_queue->save_throwable();

				$eq_id = $email_queue->id;

				// Save all inline pictures (text viewed)
				$pictures = $email->get_parts_by_type(TYPEIMAGE, TRUE);

				if(is_countable($pictures) && count($pictures))
				{
					$path = 'media/files/emails/' . $email_queue->id . '/';
					// Check folder structure
					if(!file_exists($path))
					{
						mkdir($path, 0777, TRUE);
					}

					foreach($pictures as $p)
					{
						$filepath = $path . $p->filename;

						// If exists, create new random name
						if(file_exists($filepath))
						{
							$filepath = $path . uniqid("attach_") . "." . pathinfo($p->filename, PATHINFO_EXTENSION);
						}

						$file = fopen($filepath, 'w');
						fwrite($file, $p->content);
						fclose($file);
						
						// Make DB file record
						$file_db = new File_Model();

						$file_db->name = $p->filename;
						$file_db->mime = $p->mime;
						$file_db->hash = sha1_file($filepath, true);
						$file_db->size = filesize($filepath);
						$file_db->path = $filepath;
						$file_db->file_category_id = File_category_Model::T_EMAIL_ATTACHMENT;

						$file_db->save_throwable();

						// Update path in message text if required
						if($p->id)
						{
							$pid = text::trim($p->id, '<>');
							$email_text = str_replace('src="cid:' . $pid . '"',
								'src="' . url::base() . $filepath . '"', $email_text);
						}
					}
				}

				// Save attachments
				$attach = $email->get_attachments();

				if(count($attach))
				{
					$path = 'media/files/emails/' . $email_queue->id . '/';
					// Check folder structure
					if(!file_exists($path))
					{
						mkdir($path, 0777, TRUE);
					}

					foreach($attach as $p)
					{
						if(!$p->filename)
						{
							continue;
						}

						$filepath = $path . $p->filename;

						// If exists, create new random name
						if(file_exists($filepath))
						{
							$filepath = $path . uniqid("attach_") . "." . pathinfo($p->filename, PATHINFO_EXTENSION);
						}

						$file = fopen($filepath, 'w');
						fwrite($file, $p->content);
						fclose($file);
						
						// Make DB file record
						$file_db = new File_Model();

						$file_db->name = $p->filename;
						$file_db->mime = $p->mime;
						$file_db->hash = sha1_file($filepath, true);
						$file_db->size = $p->bytes;
						$file_db->path = $filepath;
						$file_db->file_category_id = File_category_Model::T_EMAIL_ATTACHMENT;
						$file_db->email_queue_id = $email_queue->id;

						$file_db->save_throwable();
					}
				}

				// Update message text
				$email_queue->body = $email_text;
				$email_queue->save_throwable();

				if(!$exists_parent)
				{
					// Assigned ticket to first contact
					$user = new User_Model($users[0]->id);
					$member = $user->member;

					// Make new ticket
					$ticket = new Ticket_Model();

					$comment = "<b>" . __("Subject") . "</b>:" . $email->subject . '<br><br>';
					$comment .= strip_tags(preg_replace("/<([a-z][a-z0-9]*)[^>]*?(\/?)>/si",'<$1$2>', $email_text ?? ""), '<p><br><br/>');

					$ticket->state = Ticket_Model::STATE_NEW;
					$ticket->email_queue_id = $email_queue->id;
					$ticket->create_date = date('Y-m-d H:i:s', strtotime($email->date ?? ""));
					$ticket->planned_date_end = NULL;
					$ticket->planned_date_start = NULL;
					$ticket->agreed_date = NULL;
					$ticket->done_date = NULL;
					$ticket->user_id = 1;
					$ticket->address_point_id = $member->address_point_id;
					$ticket->comment =  $comment;
					$ticket->type = Settings::get('imap_ticket_default_type');
					$ticket->member_id = $member->id;
					$ticket->priority = Ticket_Model::PRIORITY_HIGH;
					$ticket->duration = NULL;
					$ticket->name = $member->name;
					$ticket->phone = NULL;
					$ticket->email = $from;

					$ticket->save_throwable();
				}
			}

			Settings::set('imap_ticket_from_time', strtotime("now"));

			$contact_model->transaction_commit();
		}
		catch(Exception $e)
		{
			// Delete attachments if exists
			$path = "media/files/emails/" . $eq_id;
			if(file_exists($path) && $eq_id)
			{
				// Delete folder content
				array_map('unlink', glob($path . '/*.*', GLOB_BRACE));
				// Finally, delete folder
				rmdir($path);
			}

			$contact_model->transaction_rollback();
			$m = "Cannot save ticket from incoming email.";
			self::log_error($m, $e);
			Log_queue_Model::error($m, $e);
		}
	}

	/**
	 * Sends mobile notifications about new mobile app version
	 * 
	 * @author Jakub Juracka
	 */
	public function notify_about_new_version_app()
	{
		Settings::set("last_mobile_app_version_notified", FREENETIS_MOBILE_VERSION);
		
		try
		{
			$api_account_token_model = new Api_account_device_Model();
			$notification_model = new Phone_notifications();

			$tokens = $api_account_token_model->get_all_tokens();

			$notification_model->send_notifications(
				__('New app version'), 
				__('New app version was just released.'),
				Phone_notifications::T_MESSAGE, 
				array(), 
				$tokens);
		}
		catch(Exception $e)
		{
			$m = 'Cannot send notification about new mobile app version.';
			self::log_error($m, $e);
			Log_queue_Model::error($m, $e);
		}
	}
	
	/**
	 * Auto download of statements of bank accounts of association
	 * 
	 * @author Ondrej Fibich
	 */
	private function bank_statements_import()
	{
		$error_prefix = __('Error during automatic import of bank statements');
		
		try
		{
			// models and data
			$bank_account_model = new Bank_account_Model();
			$baad_model = new Bank_accounts_automatical_download_Model();
			
			// for each bank account of association
			$accounts = $bank_account_model->get_assoc_bank_accounts();
			
			// try for each account
			foreach ($accounts as $account)
			{
				// get settings
				try
				{
					$settings = Bank_Account_Settings::factory($account->type);
					$settings->load_column_data($account->settings);
				}
				catch (InvalidArgumentException $e) // no settings
				{
					continue;
				}
				
				// check if enabled
				if (!$settings->can_download_statements_automatically())
				{
					continue;
				}
				
				// bank account
				$bank_account_model->find($account->id);
				$rules = $baad_model->get_bank_account_settings($account->id);
				
				// activate flags
				$activate = $a_email = $a_sms = FALSE;
				// get all rules that match
				$filtered_rules = Time_Activity_Rule::filter_rules(
						$rules, self::AM_BANK_STATEMENTS, $this->t
				);				
				// check all rules if redir/email/sms should be activated now
				foreach ($filtered_rules as $rule)
				{
					$activate = TRUE;
					$a_email = $a_email || $rule->email_enabled;
					$a_sms = $a_sms || $rule->sms_enabled;
				}
				// global options
				$a_email = $a_email && Settings::get('email_enabled');
				$a_sms = $a_sms && Settings::get('sms_enabled');
				// any rule?
				if (!$activate)
				{
					continue;
				}
				// import 
				try
				{
                    $association = new Member_Model(Member_Model::ASSOCIATION);
                    $user_id = $association->get_main_user();
					// download&import
					$bs = Bank_Statement_File_Importer::download(
							$bank_account_model, $settings, $user_id,
                            $a_email, $a_sms
					);
					
					// inform
					if ($bs)
					{
						$tc = $bs->bank_transfers->count();
						$aurl = '/bank_transfers/show_by_bank_statement/' . $bs->id;
						
						$args = array
						(
							($tc > 0) ? html::anchor($aurl, $bs->id) : __('empty', array(), 1),
							$tc, 
							$bank_account_model->name . ' - ' .
							$bank_account_model->account_nr . '/' .
							$bank_account_model->bank_nr
						);
						
						$m = __('Bank statement (%s) with %d transfers for bank account '
								. '"%s" has been automatically downloaded and imported',
								$args);
						
						Log_queue_Model::info($m);
						
						// if empty => delete
						if (!$tc)
						{
							$bs->delete();
						}
					}
				}
				catch (Exception $e)
				{
					$m = $error_prefix . ': ' . $bank_account_model->account_nr
						. '/' . $bank_account_model->bank_nr
						. ' ' . __('caused by') . ': ' . $e->getMessage();
					self::log_error($m, $e, FALSE);
					Log_queue_Model::error($m, $e);
				}
			}
		}
		catch (Exception $e)
		{
			self::log_error($error_prefix, $e, FALSE);
			Log_queue_Model::error($error_prefix, $e);
		}
	}
			
	/**
	 * Auto activation of notification messages
	 * 
	 * @author Ondrej Fibich
	 */
	private function notification_activation()
	{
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
					$report_to = array();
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
						$any = $rule->redirection_enabled || $rule->email_enabled || $rule->sms_enabled;

						if ($any && $rule->send_activation_to_email)
						{
							$report_to += explode(',', $rule->send_activation_to_email);
						}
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
									__($message->name));
							Log_queue_Model::info($m, implode("\n", $info_messages));
							// send report
							if (count($report_to))
							{
								$this->send_message_activation_report($report_to, $m, $info_messages, $members);
							}
						}
					}
					catch (Exception $e)
					{
						self::log_error('notification_activation', $e, FALSE);
						Log_queue_Model::error($e->getMessage(), $e);
					}
				}
			}
			catch (Exception $e)
			{
				self::log_error('notification_activation', $e, FALSE);
				Log_queue_Model::error($error_prefix, $e);
			}
		}
	}

	private function send_message_activation_report($to_emails, $description,
			$actions, $activated_members)
	{
		$email_view = new View('email_templates/notification_activation_report');
		$email_view->header = $description;
		$email_view->actions = $actions;
		$email_view->affected_members = $activated_members;
		$email_subject = Settings::get('email_subject_prefix') . ': ' . $description;
		$email_body = $email_view->render();

		$from = Settings::get('email_default_email');
		$email_model = new Email_queue_Model();

		foreach ($to_emails as $email)
		{
			$email_model->push($from, $email, $email_subject, $email_body);
		}
	}

	/**
	 * Deduct all fees automatically if enabled
	 * 
	 * @author Ondrej Fibich
	 */
	private function fee_deduction()
	{
		$day_of_deduct = date::get_deduct_day_to(date('m', $this->t), date('Y', $this->t));
		
		if (Settings::get('deduct_fees_automatically_enabled') &&
			intval(date('j', $this->t)) == intval($day_of_deduct))
		{
			// preparations
			$association = new Member_Model(Member_Model::ASSOCIATION);
			$user_id = $association->get_main_user();
			
			// members fees (at deduct date 3 minutes after midnight)
			if (date('H:i', $this->t) == '00:' . self::AM_MEMBER_FEES)
			{
				try
				{
					// perform
					$c = Transfers_Controller::worker_deduct_members_fees(
							date('m', $this->t), date('Y', $this->t), $user_id
					);
					// info to logs
					$m = __('Member fees deducted automatically (in sum %d)', $c);
					Log_queue_Model::info($m);
				}
				catch (Exception $e)
				{
					$m = __('Error during automatical deduction of members fees,' .
							'please use manual deduction of fees');
					self::log_error($m, $e, FALSE);
					Log_queue_Model::error($m, $e);
				}
			}
			
			// entrance fees (at deduct date 5 minutes after midnight)
			if (date('H:i', $this->t) == '00:' . self::AM_ENTRANCE_FEES)
			{
				try
				{
					// perform
					$c = Transfers_Controller::worker_deduct_entrance_fees(
							date('m', $this->t), date('Y', $this->t), $user_id
					);
					// info to logs
					$m = __('Entrance fees deducted automatically (in sum %d)', $c);
					Log_queue_Model::info($m);
				}
				catch (Exception $e)
				{
					$m = __('Error during automatical deduction of entrance fees,' .
							'please use manual deduction of fees');
					self::log_error($m, $e, FALSE);
					Log_queue_Model::error($m, $e);
				}
			}
			
			// device deduct fees (at deduct date 7 minutes after midnight)
			if (date('H:i', $this->t) == '00:' . self::AM_DEVICE_FEES)
			{
				try
				{
					// perform
					$c = Transfers_Controller::worker_deduct_devices_fees(
							date('m', $this->t), date('Y', $this->t), $user_id
					);
					// info to logs
					$m = __('Device fees deducted automatically (in sum %d)', $c);
					Log_queue_Model::info($m);
				}
				catch (Exception $e)
				{
					$m = __('Error during automatical deduction of device fees,' .
							'please use manual deduction of fees');
					self::log_error($m, $e, FALSE);
					Log_queue_Model::error($m, $e);
				}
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
	 * Manage partitions of members_traffic_daily table.
	 * Add partition for current day and removes old partition.
	 * 
	 * @author Ondřej Fibich
	 */
	private function members_traffic_partitions_daily()
	{
		$model_members_traffic_daily = new Members_traffic_Model();
		// remove log partition
		$model_members_traffic_daily->remove_daily_old_partitions();
		// add partition for today
		$model_members_traffic_daily->add_daily_partition();
	}

	/**
	 * Manage partitions of members_traffic_montly table.
	 * Add partition for current month and removes old partition.
	 * 
	 * @author Ondřej Fibich
	 */
	private function members_traffic_partitions_montly()
	{
		$model_members_traffic_montly = new Members_traffic_Model();
		// remove log partition
		$model_members_traffic_montly->remove_monthly_old_partitions();
		// add partition for today
		$model_members_traffic_montly->add_monthly_partition();
	}

	/**
	 * Function sends SMS messages from db queue.
	 * Sends 30 SMS messages by one call.
	 * 
	 * @author Ondrej Fibich, Roman Sevcik
	 */
	private function send_quened_sms()
	{
		// gets unsended SMS
		$unsent_messages = ORM::factory('sms_message')->where(array
		(
			'type'	=> Sms_message_Model::SENT,
			'state' => Sms_message_Model::SENT_UNSENT
		))->where('send_date < CURRENT_TIMESTAMP')->limit(30)->find_all();
		
		// no SMS unsended => bye bye!
		if (!count($unsent_messages))
		{
			return;
		}
		
		$sms_drivers = array();

		// send all SMS
		foreach ($unsent_messages as $m)
		{
			// enabled operator?
			if (!Phone_operator_Model::is_sms_enabled_for($m->receiver))
			{
				$m->state = Sms_message_Model::SENT_FAILED;
				$m->message = 'Phone operator of number is not enabled for sending SMS';
				$m->save();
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
					$m->save();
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
			if ($sms_drivers[$m->driver]->send($m->sender, $m->receiver, $text, $m->id))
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
			$m->save();
		}
	}

	/**
	 * Function receive SMS messages from GSM gw.
	 * 
	 * @author Ondrej Fibich, Roman Sevcik
	 */
	private function receive_sms()
	{
		$active_drivers = Sms::get_active_drivers();
		
		// for each active driver
		foreach ($active_drivers as $key => $driver)
		{
			// create driver
			$sms = Sms::factory($key);
			
			if (!$sms)
			{
				continue;
			}
			
			// sets vars to driver
			$sms->set_hostname(Settings::get('sms_hostname' . $key));
			$sms->set_user(Settings::get('sms_user' . $key));
			$sms->set_password(Settings::get('sms_password' . $key));
			
			// receive
			if ($sms->receive())
			{
				// get messages
				$messages = $sms->get_received_messages();
				
				foreach ($messages as $message)
				{
					$recipient = Settings::get('sms_sim_card_number' . $key);
					
					if ($recipient == null || $recipient == '')
					{
						$recipient = Settings::get('sms_sender_number');
					}

					// save message to database
					$sms_model = new Sms_message_Model();
					$sms_model->user_id = 1;
					$sms_model->stamp = $message->date;
					$sms_model->send_date = $message->date;
					$sms_model->text = htmlspecialchars($message->text);
					$sms_model->sender = $message->sender;
					$sms_model->receiver = $recipient;
					$sms_model->driver = $key;
					$sms_model->type = Sms_message_Model::RECEIVED;
					$sms_model->state = Sms_message_Model::RECEIVED_UNREAD;
					$sms_model->save();
				}

				// messages are stored, gate may forget them
				if (count($messages))
				{
					$sms->confirm_received_messages();
				}
			}
		}
	}

	/**
	 * Update ulogd
	 * 
	 * @author Michal Kliment
	 */
	private function update_ulogd()
	{
		// it's time to update
		if ((
				Settings::get('ulogd_update_last') +
				Settings::get('ulogd_update_interval')
			) < time())
		{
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
					date('Y-m-d', $this->t), Settings::get('ulogd_active_type')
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
			
			// updates active members
			$members_traffic_model->update_active_members(
					$avg, $ulogd_active_count,
					Settings::get('ulogd_active_type'),
					date('Y-m-d', $this->t)
			);
		
			// updates variable
			Settings::set('ulogd_update_last', time());
		}
	}

	/**
	 * Updates allowed subnets
	 *
	 * @author Michal Kliment
	 */
	private function update_allowed_subnets()
	{
		// it's time to update
		if (Settings::get('allowed_subnets_enabled') &&
			(
				strtotime(Settings::get('allowed_subnets_update_state')) +
				intval(Settings::get('allowed_subnets_update_interval'))
			) < time())
		{
			// activate
			ORM::factory('message')->activate_unallowed_connecting_place_message(
					User_Model::ASSOCIATION
			);
			// set last update info
			Settings::set('allowed_subnets_update_state', date('Y-m-d H:i:s'));
		}
	}

	/**
	 * Update former members and redirect them or if enabled devices of todays
	 * former members are deleted.
	 *
	 * @author Ondrej Fibich
	 */
	private function update_and_redirect_former_members()
	{
		if (date('H:i', $this->t) == '00:' . self::AM_FORMER_MEMBER)
		{
			$member_model = new Member_Model();
			
			try
			{
				// get message
				$message = ORM::factory('message')->get_message_by_type(
						Message_Model::FORMER_MEMBER_MESSAGE
				);
				// gets today former members
				$today_former_members = $member_model->get_today_former_members();
				// adds new former members
				$member_model->add_today_former_members();
				// gets all former members
				$former_members = $member_model->get_all_former_members();
				// remove devices of todays members if enabled
				if (Settings::get('former_member_auto_device_remove'))
				{
					try
					{
						$mids = array();
						// get member IDs
						foreach ($today_former_members as $m)
						{
							$mids[] = $m->member_id;
						}
						// delete
						$member_model->delete_members_devices($mids);
					}
					catch (Exception $e)
					{
						self::log_error('update_and_redirect_former_members: device delete', $e);
					}
				}
				// only if notification enabled
				if (module::e('notification'))
				{
					// redirect all former members
					Notifications_Controller::notify(
							$message, $former_members, NULL, NULL,
							TRUE, FALSE, FALSE, TRUE
					);
					// inform new former members (email and sms)
					Notifications_Controller::notify(
							$message, $today_former_members, NULL, NULL,
							FALSE, TRUE, TRUE, FALSE, FALSE, TRUE, TRUE
					);
				}
			}
			catch (Exception $e)
			{
				self::log_error('update_and_redirect_former_members', $e);
			}
		}
	}

	/**
	 * Notify new iterrupted members and redirect all of them.
	 *
	 * @author Ondrej Fibich
	 */
	private function update_and_redirect_interrupted_members()
	{
		if (date('H:i', $this->t) == '00:' . self::AM_INTERRUPTED_MEMBER &&
			Settings::get('membership_interrupt_enabled') &&
			module::e('notification'))
		{
			$m_model = new Member_Model();
			
			try
			{
				// get messages
				$i_message = ORM::factory('message')->get_message_by_type(
						Message_Model::INTERRUPTED_MEMBERSHIP_MESSAGE
				);
				$bi_message = ORM::factory('message')->get_message_by_type(
						Message_Model::INTERRUPTED_MEMBERSHIP_BEGIN_NOTIFY_MESSAGE
				);
				$ei_message = ORM::factory('message')->get_message_by_type(
						Message_Model::INTERRUPTED_MEMBERSHIP_END_NOTIFY_MESSAGE
				);
				// get members
				$interr_members = $m_model->get_interrupted_members_on(
						date('Y-m-d', $this->t)
				);
				$begin_interr_members = $m_model->get_interrupted_members_on(
						date('Y-m-d', $this->t), 2
				);
				$end_interr_members = $m_model->get_interrupted_members_on(
						date('Y-m-d', strtotime('-1 day', $this->t)), 3
				);
				// redirect all interrupt members
				Notifications_Controller::notify(
						$i_message, $interr_members, NULL, NULL,
						TRUE, FALSE, FALSE, TRUE, FALSE, FALSE, TRUE
				);
				// inform interrupted members which is interupted from today
				Notifications_Controller::notify(
						$bi_message, $begin_interr_members, NULL, NULL,
						FALSE, TRUE, TRUE, FALSE, FALSE, FALSE, TRUE
				);
				// inform interrupted members which was interupted yesterday
				Notifications_Controller::notify(
						$ei_message, $end_interr_members, NULL, NULL,
						FALSE, TRUE, TRUE, FALSE, FALSE, FALSE, TRUE
				);
			}
			catch (Exception $e)
			{
				self::log_error('update_and_redirect_former_members', $e);
			}
		}
	}

	/**
	 * If  self member registration is enabled then this rutine denies test
	 * connections of applicants after count of days stored in settings property 
	 * 'applicant_connection_test_duration'. Connections will not be denyed
	 * if the applicant became member or submit member registration.
	 *
	 * @author Ondrej Fibich
	 */
	private function update_applicant_connection_test()
	{
		if (Settings::get('self_registration') &&
			(Settings::get('applicant_connection_test_duration') > 0))
		{
			ORM::factory('message')
					->activate_test_connection_end_message(User_Model::ASSOCIATION);
		}
	}
	
	/**
	 * Sent e-mails from queue
	 * 
	 * @author Michal Kliment
	 */
	private function send_quened_emails()
	{
		$email_queue_model = new Email_queue_Model();
		
		$email_queue = $email_queue_model->get_current_queue();

		if (!count($email_queue))
			return; // do not connect to SMTP server for no reason (fixes #336)
		
		$mailer = email::connect();
		
		foreach ($email_queue as $email)
		{
			// E-mail hash
			$hash = sha1($email->id . $email->to . $email->body);
			$email->hash = $hash;
			
			// Send
			$email->state = Email_queue_Model::STATE_OK;

			try
			{
				// Build the HTML message (invalid address throws an exception
				// here, it must not stop sending of the rest of the queue)
				$html_message = email::create_preview_link($hash) . $email->body;
				$message = (new Symfony\Component\Mime\Email())
					->subject($email->subject)
					->html($html_message)
					->from(email::address([$email->from, $email->from_name]))
					->to(email::address([$email->to, $email->to_name]));

				if (!Config::get('unit_tester'))
				{
					$mailer->send($message);
				}
			}
			catch (Exception $e)
			{
				Log::add_exception($e);
				$email->state = Email_queue_Model::STATE_FAIL;
			}
				
			$email->access_time = date('Y-m-d H:i:s');
			$email->save();
		}
	}
	
	/**
	 * Updates local subnets from web
	 * 
	 * @author Michal Kliment
	 * @return type 
	 */
	private function update_local_subnets()
	{
		// it's time to update
		if ((
				Settings::get('local_subnets_update_last') +
				Settings::get('local_subnets_update_interval')
			) < time())
		{
			define('URL', "http://software77.net/geo-ip/?DL=1");

			$country = new Country_Model(Settings::get('default_country'));

			// default country is not set
			if (!$country->id)
				return;

			// read file with all subnets
			$file = @gzfile(URL);

			// bad file
			if (!$file)
				return;

			// select only subnets belongs to default counrty
			$lines = preg_grep("/\"".$country->country_iso."\"/", $file);

			$local_subnet_model = new Local_subnet_Model();

			$subnets = array();
			foreach ($lines as $line)
			{
				// this shouldn't be happen
				if (!preg_match ("/\"([0-9]+)\"\,\"([0-9]+)\"\,\"([a-zA-Z]+)\"\,\"([0-9]+)\"\,\"([A-Z]+)\"\,\"([A-Z]+)\"\,\"([a-zA-Z \(\)\:;\'\.\-]+)\"/", $line, $matches))
					continue;

				$network_address = long2ip($matches[1]);

				$netmask = long2ip(~($matches[2]-$matches[1]));

				$subnets[] = array
				(
					'network_address' => $network_address,
					'netmask' => $netmask
				);
			}

			// no subnets
			if (!count($subnets))
				return;
			
			// do it in transaction
			try
			{
				$local_subnet_model->transaction_start();

				// deletes all subnets
				$local_subnet_model->delete_subnets();

				// adds new subnets
				$local_subnet_model->add_subnets($subnets);

				$local_subnet_model->transaction_commit();
			}
			catch (Exception $e)
			{
				$local_subnet_model->transaction_rollback();
				self::log_error('update_local_subnets', $e);
			}
			
			// updates variable
			Settings::set('local_subnets_update_last', time());
		}
	}
	
	/**
	 * Send notification of down hosts or hosts which returned from down state
	 * 
	 * @author Michal Kliment
	 */
	private function monitoring_notification()
	{
		if (module::e('monitoring') &&
		    Settings::get('monitoring_notification') &&
			(intval(Settings::get('monitoring_notification_update_last')) + intval(Settings::get('monitoring_notification_interval')) * 60) < time())
		{
			// prepare models
			$monitor_host_model	= new Monitor_host_Model();
			$message_model		= new Message_Model();
			$api_account_notif_model = new Api_account_device_Model();
			$phone_notifications = new Phone_notifications();

			//get tokens for notifications
			if(module::e('mobile_app') && Settings::get('notification_phone_enabled'))
			{
				$mobile_tokens_online = $api_account_notif_model->get_monitoring_tokens($api_account_notif_model::T_MONITORING_ONLINE);
				$mobile_tokens_offline = $api_account_notif_model->get_monitoring_tokens($api_account_notif_model::T_MONITORING_OFFLINE);
			}

			try
			{
				$monitor_host_model->transaction_start();

				// find message for host down
				$monitoring_host_down_message = $message_model->
						where('type', Message_Model::MONITORING_HOST_DOWN)->find();

				// find all down hosts
				$down_hosts = $monitor_host_model->get_all_hosts_by_state(
						Monitor_host_Model::STATE_DOWN);

				if(count($down_hosts))
				{
					Message_Model::send_email(
						$monitoring_host_down_message,
						Settings::get('monitoring_email_to'),
						NULL,
						FALSE,
						array('hosts' => $down_hosts->as_array())
					);

					// Send notifications to mobile phones if enabled
					if(count($mobile_tokens_offline))
					{
						// Make body
						$body = '';
						if(count($down_hosts) > 1)
						{
							for($i = 0; $i < 3 && $i < count($down_hosts); $i++)
							{
								$body .= $down_hosts[$i]->device_name . ', ';
							}

							$body = text::rtrim(text::trim($body), ',');

							if(count($down_hosts) > 3)
							{
								$body .= ' ' . __('and another') . ' ' . (count($down_hosts) - 3) . ' ' . strtolower(__('devices'));
							}
						}
						else
						{
							$body = $down_hosts[0]->device_name;
						}

						$phone_notifications->send_notifications(__('Device offline'), $body, Phone_notifications::T_MONITORING, array(), $mobile_tokens_offline);
					}
				}

				// find message for host up
				$monitoring_host_up_message = $message_model->
						where('type', Message_Model::MONITORING_HOST_UP)->find();

				// find all up hosts
				$up_hosts = $monitor_host_model->get_all_hosts_by_state(
						Monitor_host_Model::STATE_UP);

				if(count($up_hosts))
				{
					Message_Model::send_email(
							$monitoring_host_up_message,
							Settings::get('monitoring_email_to'),
							NULL,
							FALSE,
							array('hosts' => $up_hosts->as_array())
					);

					// Send notifications to mobile phones if enabled
					if(count($mobile_tokens_online))
					{
						// Make body
						$body = '';
						if(count($up_hosts) > 1)
						{
							for($i = 0; $i < 3 && $i < count($up_hosts); $i++)
							{
								$body .= $up_hosts[$i]->device_name . ', ';
							}

							$body = text::rtrim(text::trim($body), ',');

							if(count($up_hosts) > 3)
							{
								$body .= ' ' . __('and another') . ' ' . (count($up_hosts) - 3) . ' ' . strtolower(__('devices'));
							}
						}
						else
						{
							$body = $up_hosts[0]->device_name;
						}

						$phone_notifications->send_notifications(__('Device online'), $body, Phone_notifications::T_MONITORING, array(), $mobile_tokens_online);
					}
				}

				$monitor_host_model->transaction_start();
			}
			catch (Exception $e)
			{
				$monitor_host_model->transaction_rollback();
				self::log_error('monitoring_notification', $e);
			}

			Settings::set('monitoring_notification_update_last', time());
		}
	}

	/**
	 * Synchronize members and users to vtiger CRM.
	 * Runs every 30 minutes if Vtiger integration is enabled in settings.
	 * 
	 * @author Jan Dubina
	 */
	private function vtiger_sync()
	{
		if (Settings::get('vtiger_integration') &&
            date('i', $this->t) == self::AM_VTIGER_SYNC)
		{
			try 
			{
				Members_Controller::vtiger_sync();
			} 
			catch (Exception $e) 
			{
				self::log_error('vtiger_synchronization', $e);
			}
		}
	}
}
