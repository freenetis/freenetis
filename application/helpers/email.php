<?php defined('SYSPATH') or die('No direct script access.');
/**
 * Email helper class.
 *
 * $Id: email.php 1970 2008-02-06 21:54:29Z Shadowhand $
 *
 * @package    Email Helper
 * @author     Kohana Team
 * @copyright  (c) 2007-2008 Kohana Team
 * @license    http://kohanaphp.com/license.html
 */
class email {

	// SwiftMailer instance
	/** @var Swift */
	protected static $mail;

	/**
	 * Creates a SwiftMailer instance.
	 *
	 * @param   string  DSN connection string
	 * @return  object  Swift object
	 */
	public static function connect($config = NULL, $imap_settings = FALSE)
	{
		if ( ! class_exists('Swift', FALSE))
		{
			// Load SwiftMailer
			require_once Kohana::find_file('vendor', 'swift/Swift');

			// Register the Swift ClassLoader as an autoload
			spl_autoload_register(array('Swift_ClassLoader', 'load'));
		}

		if($imap_settings)
		{
			$conn_encryption = null;

			switch (Settings::get('imap_reply_smtp_encryption')) {
				case 'tsl':
					$conn_encryption = Swift_Connection_SMTP::ENC_TLS;
					break;
				case 'ssl':
					$conn_encryption = Swift_Connection_SMTP::ENC_SSL;
					break;
			}

			// Create a SMTP connection
			$connection = new Swift_Connection_SMTP
			(
				Settings::get('imap_reply_smtp_server'),
				Settings::get('imap_reply_smtp_port'),
				$conn_encryption
			);

			// Do authentication, if part of the DSN
			(Settings::get('imap_email')=='') or $connection->setUsername(Settings::get('imap_email'));
			(Settings::get('imap_password')=='') or $connection->setPassword(Settings::get('imap_password'));

			// Set the timeout to 5 seconds
			$connection->setTimeout(15);
		}

		else
		{
			$email_driver = Settings::get('email_driver');

			switch ($email_driver)
			{
				case 'smtp':

					$conn_encryption = null;

					switch (Settings::get('email_encryption')) {
						case 'tsl':
							$conn_encryption = Swift_Connection_SMTP::ENC_TLS;
							break;
						case 'ssl':
							$conn_encryption = Swift_Connection_SMTP::ENC_SSL;
							break;
					}

					// Create a SMTP connection
					$connection = new Swift_Connection_SMTP
					(
						Settings::get('email_hostname'),
						Settings::get('email_port'),
						$conn_encryption
					);

					// Do authentication, if part of the DSN
					(Settings::get('email_username')=='') or $connection->setUsername(Settings::get('email_username'));
					(Settings::get('email_password')=='') or $connection->setPassword(Settings::get('email_password'));

					// Set the timeout to 5 seconds
					$connection->setTimeout(15);
				break;
				case 'sendmail':
					// Create a sendmail connection
					$connection = new Swift_Connection_Sendmail
					(
						/**
						 * @todo Add config settings to email with sendmail
						 */
						//empty($config['options']) ? Swift_Connection_Sendmail::AUTO_DETECT : $config['options']
						Swift_Connection_Sendmail::AUTO_DETECT
					);

					// Set the timeout to 5 seconds
					$connection->setTimeout(15);
				break;
				default:
					// Use the native connection
					$connection = new Swift_Connection_NativeMail;
				break;
			}
		}

		// Create the SwiftMailer instance
		return self::$mail = new Swift($connection);
	}

	/**
	 * Send an email message.
	 *
	 * @param   string|array  recipient email (and name)
	 * @param   string|array  sender email (and name)
	 * @param   string        message subject
	 * @param   string|Swift_Message        message body
	 * @param   boolean       send email as HTML
	 * @return  integer       number of emails sent
	 */
	public static function send($to, $from, $subject, $message, $html = FALSE, $message_id = NULL, $reply_message_id = NULL)
	{
		// Connect to SwiftMailer
		(self::$mail === NULL) and email::connect();

		// Determine the message type
		$html = ($html === TRUE) ? 'text/html' : 'text/plain';

		// Create the message
		$message = new Swift_Message($subject, $message, $html, '8bit', 'UTF-8');

		if($reply_message_id)
		{
			$message->headers->set('In-Reply-To', $reply_message_id);
			$message->headers->set('References', $reply_message_id);
		}

		if($message_id)
		{
			$message->headers->set('Message-ID', $message_id);
		}
		else
		{
			$message->generateId();
		}

		// Make a personalized From: address
		$to = is_array($to) ? new Swift_Address($to[0], $to[1]) : new Swift_Address($to);

		// Make a personalized From: address
		$from = is_array($from) ? new Swift_Address($from[0], $from[1]) : new Swift_Address($from);

		return self::$mail->send($message, $to, $from);
	}

	/**
	 * Message ID generator
	 * 
	 * @return string
	 */
	public static function generateId($idstring=null)
	{
		$midparams =  array(
		"utctime" => gmstrftime("%Y%m%d%H%M%S"),
		"pid" => getmypid(),
		"randint" => mt_rand(),
		"customstr" => (preg_match("/^(?<!\\.)[a-z0-9\\.]+(?!\\.)\$/iD", $idstring) ? $idstring : "swift") ,
		"hostname" => (isset($_SERVER["SERVER_NAME"]) ? $_SERVER["SERVER_NAME"] : php_uname("n")),
		);
		return vsprintf("<%s.%d.%d.%s@%s>", $midparams);
	}

	/**
	 * Makes indended message as history
	 * 
	 * @param string $text
	 * 
	 * @return $text
	 */
	public static function make_history_text($text, $from_email = null, $from_name = null, $to_email = null, $to_name = null, $datetime = null, $subject = null)
	{
		$r =  '<div style="border-top: solid #E1E1E1 1.0pt; padding: 3.0pt 0 0 5.0pt">';
		if($from_email || $to_email || $datetime || $subject)
		{
			$r .= '<p class="MsoNormal" style="border:none; padding: 0;">';

			if($from_email)
				$r .= '<b>' . __("From") . ':</b> ' . html::anchor('mailto:' . $from_email, $from_name ? $from_name : $from_email) . '<br/>';

			if($to_email)
				$r .= '<b>' . __('To') . ':</b> ' . html::anchor('mailto:'. $to_email, $to_name ? $to_name : $to_email) . '<br/>';

			if($datetime)
				$r .= '<b>' . __('Sent') . ':</b> ' . date('d. m. Y H:i:s', strtotime($datetime)) . '<br/>';

			if($subject)
				$r .= '<b>' . __("Subject") . ':</b> ' . $subject . '</br>';

			$r .= '<br/></p>';
		}

		$r .= $text . '</div>';

		return $r;
	}

	/**
	 * Creates "show e-mail in browser" link
	 * @param string $hash 
	 * @return string
	 */
	public static function create_preview_link($hash = NULL)
	{
		if ($hash === NULL)
		{
			return '';
		}
		
		return '<a href="' . url_lang::base() . 'email/preview?id='. $hash. '">' . __('Show e-mail in browser') .
				'</a><br /><br /><img src="' . url_lang::base() . 'email/displayed/?id=' . $hash . '" /><br />';
	}

} // End email
