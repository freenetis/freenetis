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

	/** @var Swift_Mailer instance */ 
	protected static $mail;

	/**
	 * Creates a SwiftMailer instance.
	 *
	 * @param   string  DSN connection string
	 * @return  Swift_Mailer  Swift object
	 */
	public static function connect($config = NULL)
	{
		if ( ! class_exists('Swift_Mailer', FALSE))
		{
			// Load SwiftMailer
			require_once APPPATH . 'vendors/vendor/autoload.php';
		}

		$email_driver = Settings::get('email_driver');

		switch ($email_driver)
		{
			case 'smtp':
				$conn_encryption = null;

				switch (Settings::get('email_encryption')) {
					case 'tsl':
						$conn_encryption = 'tls';
						// break;
					case 'ssl':
						$conn_encryption = 'ssl';
						break;
				}

				// Create a SMTP connection
				$connection = new Swift_SmtpTransport
				(
					Settings::get('email_hostname'),
					Settings::get('email_port'),
					Settings::get('email_encryption')
				);

				// Do authentication, if part of the DSN
				(Settings::get('email_username')=='') or $connection->setUsername(Settings::get('email_username'));
				(Settings::get('email_password')=='') or $connection->setPassword(Settings::get('email_password'));

				// Set the timeout to 5 seconds
				$connection->setTimeout(15);
			break;
			case 'sendmail':
				throw new Exception('Driver `sendmail` is not implemented.');
				// Create a sendmail connection
				// $connection = new Swift_Connection_Sendmail
				// (
					/**
					 * @todo Add config settings to email with sendmail
					 */
					//empty($config['options']) ? Swift_Connection_Sendmail::AUTO_DETECT : $config['options']
					// Swift_Connection_Sendmail::AUTO_DETECT
				// );

				// Set the timeout to 5 seconds
				// $connection->setTimeout(15);
			break;
			default:
				// Throw exception
				throw new Exception('Email driver is not set.');
			break;
		}

		// Create the SwiftMailer instance
		return self::$mail = new Swift_Mailer($connection);
	}

	/**
	 * Send an email message.
	 *
	 * @param   string|array  recipient email (and name)
	 * @param   string|array  sender email (and name)
	 * @param   string        message subject
	 * @param   string        message body
	 * @param   boolean       send email as HTML
	 * @return  integer       number of emails sent
	 */
	public static function send($to, $from, $subject, $message, $html = FALSE)
	{
		// Connect to SwiftMailer
		(self::$mail === NULL) and email::connect();

		// Determine the message type
		$html = ($html === TRUE) ? 'text/html' : 'text/plain';

		// Create the message
		$message = new Swift_Message($subject, $message, $html, '8bit', 'utf-8');

		$message->setFrom($from);
		$message->setTo($to);

		return self::$mail->send($message);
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