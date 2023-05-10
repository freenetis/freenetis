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
			Controller::error (ACCESS);
	}

	/**
	 * Index
	 */
	public function index()
	{
		$this->redirect('send');
	}

	/**
	 * Send email to member
	 *
	 * @author Jan Dubina
	 *
	 * @param integer $contact_id
	 */
	public function send($contact_id = NULL)
	{
		// access rights
		if (!$this->acl_check_new('Email_queues_Controller', 'email_queue'))
			Controller::error (ACCESS);

		// check parameter
		if ($contact_id && is_numeric($contact_id))
		{
			$contact = new Contact_Model($contact_id);

			if (!$contact || !$contact->id ||
					$contact->type != Contact_Model::TYPE_EMAIL)
				unset($contact);
		}

		// set attachment options
		$attachment_options = array(
										1 => __('from file'),
										2 => __('from inner file system')
			);

		// form
		$form = new Forge();

		$form->input('from')
				->rules('required')
				->style('width:631px')
				->value(Settings::get('email_default_email'));

		$form->input('to')
				->rules('required|valid_email')
				->style('width:631px')
				->value(isset($contact) ? $contact->value : '');

		$form->input('subject')
				->style('width:631px');

		$form->html_textarea('email_message')
				->label('Message');

		$form->radio('att-source1')
				->label('Attachments')
				->options($attachment_options)
				->default(1)
				->class('radio attachment-source');

		$form->submit('Send');

		if ($form->validate())
		{
			$form_data = $form->as_array(FALSE);
			$email = new Email_queue_Model();
			$file_category_model = new File_category_Model();

			try
			{
				// insert email into queue
				$email->transaction_start();

				$email->from = $form_data['from'];
				$email->to = $form_data['to'];
				$email->subject = $form_data['subject'];
				$email->body = $form_data['email_message'];
				$email->state = Email_queue_Model::STATE_NEW;

				$email->save_throwable();

				// save attachments
				foreach ($_POST as $name => $value)
				{
					if (strpos($name, 'att-source') === 0)
					{
						// strlen('att-source') = 10
						$input_id = intval(substr($name, 10));

						if (empty($input_id))
							continue;

						// from file
						if ($value == 1)
						{
							$file_input = 'att-file' . $input_id;

							if (!empty($_FILES[$file_input]['name']))
							{
								// save the file
								$file = new File_Model();

								$file->name = $_FILES[$file_input]['name'];
								$file->mime = $_FILES[$file_input]['type'];
								$file->size = $_FILES[$file_input]['size'];
								$file->hash = sha1_file($_FILES[$file_input]['tmp_name'], true);
								$file->data = file_get_contents($_FILES[$file_input]['tmp_name']);
								$file->created = date("Y-m-d H:i:s");
								$file->creator_id = $_SESSION['user_id'];
								$file->file_category_id = $file_category_model
															->get_email_attachments_category_id();
								$file->save_throwable();

								// link to email queue
								$email->add($file);
							}
						}
						// from inner file system
						elseif (isset($_POST['att-inner-file' . $input_id]))
						{
							// get file model
							$file = new File_Model($_POST['att-inner-file' . $input_id]);

							// link to email queue
							$email->add($file);
						}
					}
				}

				$email->save_throwable();

				$email->transaction_commit();

				status::success('E-mail was inserted to e-mail queue.');
				$this->redirect('show', $email->id);
			}
			catch (Exception $e)
			{
				$email->transaction_rollback();

				status::error('Error - cannot insert e-mail to queue.');
				$this->redirect('send');
			}
		}
		else
		{
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
							->text('New e-mail');

			$view = new View('main');
			$view->title = __('New e-mail');
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('New e-mail');
			$view->content->link_back = '';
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
		$email = @$_POST['uemail'];
		$uname = @$_POST['uname'];
		$name = @$_POST['name'];
		$message = @$_POST['message'];
		$url = @$_POST['url'];
		$error = @$_POST['error'];
		$description = @$_POST['udescription'];
		$edescription = @$_POST['description'];
		$detail = @$_POST['detail'];
		$trace = @$_POST['trace'];
		$line = @$_POST['line'];
		$file = @$_POST['file'];
		$ename = @$_POST['ename'];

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

		$email_info = $email->from . ' &rarr; ' . $email->to . ' (' . $email->send_time . ')';

		$breadcrumbs = breadcrumbs::add()
				->link('email_queues', 'E-mails')
				->disable_translation()
				->text($email_info);

	    $view = new View('main');
	    $view->title = __('Show e-mail message');
	    $view->content = new View('email/show');
		$view->breadcrumbs = $breadcrumbs->html();
	    $view->content->headline = __('e-mail message');
	    $view->content->email = $email;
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
		$email->read_time = date("Y/m/d h/i/s");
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
		$email->read_time = date("Y/m/d h/i/s");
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
