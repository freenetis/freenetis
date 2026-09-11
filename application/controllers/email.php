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
 * Email controller. Enables writing and sending emails from system.
 * 
 * PHP8.1-tested
 * 
 * @author  Sevcik Roman
 * @package Controller
 */
class Email_Controller extends Controller
{
	/**
	 * Constructor, only test if email is enabled
	 * 
	 * @author Michal Kliment
	 */
	public function __construct()
	{
		parent::__construct();
		
		if (!module::e('email'))
		{
			self::error(ACCESS);
		}
	}
	
	/**
	 * Shows email form
	 */
	public function index()
	{
		$this->redirect('send');
	}

	/**
	 * Shows email communication via IMAP
	 * 
	 * @param int $email_queue_id
	 * @param bool $check_online - Connect to server and check new incoming emails to thread?
	 * 
	 * @author Jakub Juracka
	 */
	public function show_communication($email_queue_id = NULL, $check_online = FALSE)
	{
		// access check
		if (!$this->acl_check_view('Email_queues_Controller', 'email_queue'))
		{
			Controller::error(ACCESS);
		}

		$emq = new Email_queue_Model($email_queue_id);
		$parent = $emq->get_top_parent($emq->id);

		if(!$emq->id || !$emq->message_id)
		{
			Controller::error(RECORD);
		}

		// Form for sending emails
		$form = new Forge('email/reply/');

		$form->html_textarea('email_content');

		$attachments = [];

		try
		{
			// Get all assigned messages from DB
			$db_messages = $emq->get_message_thread($emq->id);
			$db_messages = $db_messages->as_array();

			// Process names
			foreach($db_messages as $k => $m)
			{
				$db_messages[$k]->from_name = $db_messages[$k]->from_name == '@INTERNAL' ? Settings::get('title') : $db_messages[$k]->from_name;
				$db_messages[$k]->to_name = $db_messages[$k]->to_name == '@INTERNAL' ? Settings::get('title') : $db_messages[$k]->to_name;
			}

			// Get emails attachments
			foreach($db_messages as $m)
			{
				$ats = ORM::factory('file')->where('email_queue_id', $m->id)->find_all();
				$attachments[$m->id] = $ats;
			}
		}
		catch(Exception $e)
		{
			status::error(__('Cannot load email thread.'), $e);
			$this->redirect(Path::instance()->previous());
		}

		$breadcrumbs = new breadcrumbs();
		
		if(count($parent->tickets))
		{
			$t = $parent->tickets[0];
			$breadcrumbs
				->link('members/show/' . $t->member->id, __("Member") . ": " . $t->member->name . " [" . $emq->from . "]")
				->link('ticket_system/show/' . $t->id, __("Ticket") . ": " . $t->id)
				->text(__("Email communication") . ' [ID:' . $emq->id . ']');
		}

		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs;
		$view->title = __('Email communication');
		$view->content = new View('email/communication');
		$view->content->headline = __('Email communication');
		$view->content->messages = $db_messages;
		$view->content->attachments = $attachments;
		$view->content->form = $form;
		$view->render(TRUE);
	}

	/**
	 * Function for email reply via imap
	 * 
	 * @param $parent_message_id
	 * 
	 * @author Jakub Juracka
	 */
	public function reply($parent_message_id = NULL)
	{
		// Access control
		if (!$this->acl_check_new('Email_queues_Controller', 'email_queue'))
		{
			Controller::error(ACCESS);
		}

		$parent_email = new Email_queue_Model($parent_message_id);

		if(!$parent_email->id)
		{
			Controller::error(RECORD);
		}

		// Abstract form
		$form = new Forge('email/reply/' . $parent_email->id);

		$form->html_textarea('email_content');

		$form->input('subject');

		if($form->validate())
		{
			try
			{
				$parent_email->transaction_start();
				$form_data = $form->as_array();

				// Make email record
				$rep = new Email_queue_Model();

				$rep->message_id = email::generateId();
				$rep->prev_email_queue_id = $parent_email->id;
				$rep->from = $parent_email->to;
				$rep->from_name = $parent_email->to_name;
				$rep->to = $parent_email->from;
				$rep->to_name = $parent_email->from_name;
				$rep->subject = $form_data['subject'];
				$rep->body = html_entity_decode($form_data['email_content']);
				$rep->state = Email_queue_Model::STATE_OK;

				$rep->save_throwable();

				// Send email over smtp
				email::connect(NULL, TRUE);
				email::send(
					$rep->to,
					[$rep->from, $rep->from_name],
					$rep->subject,
					$rep->body,
					true,
					$rep->message_id,
					$parent_email->message_id);

				// Reconnect back
				email::connect();

				$parent_email->transaction_commit();
				status::success(__('Email was successfully sent.'));
			}
			catch(Exception $e)
			{
				$parent_email->transaction_rollback();
				status::error(__("Cannot send email"), $e);
			}
		}

		$this->redirect('email/show_communication/' . $parent_email->id);
	}

	
	/**
	 * Sends email to contact
	 * 
	 * @param type $contact_id
	 * @author Filip Miskarik
	 */
	public function send($contact_id = NULL){
		if (empty($contact_id) || !is_numeric($contact_id))
		{
			Controller::error(RECORD);
		}
		
		$previous_controller = Path::instance()->previous(4,1);
		
		$contact = new Contact_Model($contact_id);
		
		$form = new Forge();
		
		$form->input('from')
				->value(Settings::get('email_default_email'));
		
		$form->input('to')
				->value($contact->value);
		
		$form->input('subject');
		
		$form->html_textarea('body')
					->label(__('Content of the message for E-mail').':&nbsp;')
					->rows(5)
					->cols(100);
		
		$form->submit('Send');
		
		if ($form->validate())
		{
			$form_data = $form->as_array(FALSE);
			$email_queue = new Email_queue_Model();
			
			try
			{
				$email_queue->transaction_start();

				$email_queue->from = $form_data['from'];
				$email_queue->to = 	$form_data['to'];
				$email_queue->subject = $form_data['subject'];
				$email_queue->body = $form_data['body'];
				$email_queue->state = Email_queue_Model::STATE_NEW;
				$email_queue->save_throwable();
				
				$email_queue->transaction_commit();	
				status::success('Email was successfully sent');
			}
			catch (Exception $ex)
			{
				$email_queue->transaction_rollback();
				status::error('Error - cannot send email.', $ex);
				Log::add_exception($ex);
			}
			$this->redirect('email_queues/show_all_unsent/');
		}
		else
		{
			$breadcrumbs = breadcrumbs::add()
				->link('email_queues/show_all_unsent', 'Show all unsent e-mails',
					$this->acl_check_view('Email_queues_Controller', 'email_queue'))
				->enable_translation()
				->text('Write email');

			$view = new View('main');
			$view->content = new View('Form');
			$view->breadcrumbs = $breadcrumbs;
			$view->title = __('Write email');
			$view->content->headline = __('Write email');
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}

	/**
	 * Send email to developers wia AJAX.
	 * If send was successful it prints: '1' else it prints '0'
	 * @see Email address of developers is in file /index.php in constant DEVELOPER_EMAIL_ADDRESS
	 * @author Ondřej Fibich
	 */
	public function send_email_to_developers()
	{
		// From, subject and HTML message
		$email = @$_POST['uemail'] ?? "";
		$uname = @$_POST['uname'] ?? "";
		$name = @$_POST['name'] ?? "";
		$message = @$_POST['message'] ?? "";
		$url = @$_POST['url'] ?? "";
		$error = @$_POST['error'] ?? "";
		$description = @$_POST['udescription'] ?? "";
		$edescription = @$_POST['description'] ?? "";
		$detail = @$_POST['detail'] ?? "";
		$trace = @$_POST['trace'] ?? "";
		$line = @$_POST['line'] ?? "";
		$file = @$_POST['file'] ?? "";
		$ename = @$_POST['ename'] ?? "";
		
		if (!valid::email($email))
		{
			// Redirect
			status::error('Wrong email filled in!');
			url::redirect(url::base());
		}

		$sender_email = Settings::get('email_default_email');
		
		if (!valid::email($sender_email))
		{
			// Redirect
			status::error('Cannot send email, server email address is invalid. Please, contact administrator.');
			url::redirect(url::base());
		}
		
		// Use connect() method to load Swiftmailer and connect using the 
		// parameters set in the email config file
		$swift = email::connect();

		$fn_version = '-';
		
		if (defined('FREENETIS_VERSION'))
		{
			$fn_version = FREENETIS_VERSION;
		}
		
		// Build content
		$subject = __('FreenetIS bug report: ' . (empty($ename) ? $url : $ename));
		$message_body = nl2br($description);
		$attachment = '<html><body>' .
				'<h1>' . __('Bug report from') . ": . $url (file: $file, line: $line)</h1>" .
				'<p>FreenetIS ' . __('version') . ': ' . $fn_version . '</p>' .
				'<p>PHP ' . __('version') . ': ' . phpversion() . '</p>' .
				'<p>' . __('Reported by') . ': ' . $uname . '</p>' .
				'<p>' . __('Description') . ': ' . nl2br($description) . '</p>' .
				'<h2>' . $error . '</h2>' .
				'<p>' . htmlspecialchars_decode($edescription) . '</p>' .
				'<p class="message">' . htmlspecialchars_decode($message) . '</p>' .
				'<p class="detail">' . htmlspecialchars_decode($detail) . '</p>' .
				'<div>' . htmlspecialchars_decode($trace) . '</div>' .
				'</body></html>';
		$attachment = text::cs_utf2ascii($attachment);
		
		// Build recipient lists
		$recipients = array(DEVELOPER_EMAIL_ADDRESS);

		// Build the HTML message
		$message = new Swift_Message($subject);
		$message->setBody($message_body);
		$message->attach(new Swift_Attachment($attachment, 'log.html', 'text/html'));
		$message->setTo($recipients);
		$message->setFrom($sender_email);

		// Send
		$swift->send($message, $recipients, $email);

		// Redirect
		status::success('Thank you for your error report');
		url::redirect(url::base());
	}
	
	/**
	 * This function show message in database
	 * 
	 * @author Roman Sevcik, David Raska
	 * @param integer $email_id
	 */
	public function show($email_id = null)
	{
		// access
		if (!$this->acl_check_view('Email_queues_Controller', 'email_queue'))
		{
			Controller::error(ACCESS);
		}
		
	    if (!isset($email_id))
		{
			Controller::warning(PARAMETER);
		}

		$email = new Email_queue_Model($email_id);

	    if (!$email || !$email->id)
		{
			Controller::error(RECORD);
		}

		$email_info = $email->from . ' &rarr; ' . $email->to . ' (' . $email->access_time . ')';
		
		$breadcrumbs = breadcrumbs::add()
				->link('email_queues', 'E-mails')
				->disable_translation()
				->text($email_info);
	    
	    $view = new View('main');
	    $view->title = __('Show e-mail message');
	    $view->content = new View('email/show');
		$view->breadcrumbs = $breadcrumbs->html();
	    $view->content->headline = __('Show e-mail message');
	    $view->content->links = array(html::anchor(
			'email/show_communication/' . $email->id,
			__('Show e-mail communication')
	    ));
	    $view->content->email = $email;
	    $view->content->detail = array
	    (
			'sections' => array
			(
				array
				(
					'title'	=> __('About e-mail message'),
					'rows'	=> array
					(
						array('label' => __('ID'), 'value' => $email->id),
						array('label' => __('Receiver'), 'value' => $email->to),
						array(
							'label'		=> __('State'),
							'callback'	=> 'email_state_field',
							'key'		=> 'state',
							'object'	=> array('state' => $email->state)
						),
						array(
							'label' => __('Date and time'),
							'value' => $email->access_time
						),
						array('label' => __('Subject'), 'value' => $email->subject),
						array('label' => __('Sender'), 'value' => $email->from),
					)
				),
				array
				(
					'title'		=> __('Text'),
					'content'	=> $email->body
				)
			)
	    );
	    $view->render(true);
	}
	
	/**
	 * This function show email without FreenetIS GUI
	 * 
	 * @author David Raska
	 */
	public function preview()
	{
		$email_hash = $this->input->get('id');
		if (!isset($email_hash))
		{
			Controller::warning(PARAMETER);
		}

		$eq_model = new Email_queue_Model();
		$email = $eq_model->where('hash', $email_hash)->find_all();
		
		if (!count($email))
		{
			Controller::error(ACCESS);
		}
		
		$email = $email->current();
		
		echo $email->body;
		
		$email->state = Email_queue_Model::STATE_READ;
		$email->save();
	}
	
	/**
	 * Return image and marks e-mail as read
	 * 
	 * @author David Raška
	 */
	public function displayed()
	{
		$im = imagecreatetruecolor(1, 1);
		$color = imagecolorallocate($im, 255,255,255);
		imagefill($im, 0, 0, $color);
		header('Content-Type: image/png');
		imagepng($im);
		imagedestroy($im);
		
		$email_hash = $this->input->get('id');
		if (!isset($email_hash))
		{
			die;
		}

		$eq_model = new Email_queue_Model();
		$email = $eq_model->where('hash', $email_hash)->find_all();
		
		if (!count($email))
		{
			die;
		}
		
		$email = $email->current();
		
		$email->state = Email_queue_Model::STATE_READ;
		$email->save();
	}
	
	/**
	 * Callback for state of SMS message
	 *
	 * @param object $item
	 * @param string $name 
	 */
	protected static function state($item, $name)
	{
		if ($item->state == Email_queue_Model::STATE_OK)
		{
			echo '<div style="color:green;">' . __('Sent') . '</div>';
		}
		elseif ($item->state == Email_queue_Model::STATE_READ)
		{
			echo '<div style="color:green;">' . __('Read') . '</div>';
		}
		elseif ($item->state == Email_queue_Model::STATE_NEW)
		{
			echo '<div style="color:grey;">' . __('Unsent') . '</div>';
		}
		elseif ($item->state == Email_queue_Model::STATE_FAIL)
		{
			echo '<b style="color:red;">' . __('Failed') . '</b>';
		}
	}
}
