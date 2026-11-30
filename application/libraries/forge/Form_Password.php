<?php defined('SYSPATH') or die('No direct script access.');
/**
 * FORGE password input library.
 *
 * $Id: Form_Password.php 1923 2008-02-05 14:49:08Z Shadowhand $
 *
 * @package    Forge
 * @author     Kohana Team
 * @copyright  (c) 2007-2008 Kohana Team
 * @license    http://kohanaphp.com/license.html
 * 
 * @method Form_Password label(string $label)
 * @method Form_Password rules(string $rules)
 * @method Form_Password class(string $class)
 * @method Form_Password value(string $value)
 */
class Form_Password extends Form_Input {

	public $data = array
	(
		'type'  => 'password',
		'class' => '',
		'value' => '',
	);

	protected $protect = array('type');

	/**
	 * Holds this password to the strength the security settings ask for.
	 *
	 * The legacy forms rate a `main_password` field in the browser
	 * (media/js/jquery.validate.password.js) and refuse one rated below
	 * `security_password_level`; nothing on the server checked it. The rule
	 * makes the check the server's, and the rating limits go to the new
	 * frontend for its strength meter.
	 *
	 * @chainable
	 * @return Form_Password
	 */
	public function strength_checked()
	{
		$this->rules('valid_strong_password');
		$this->error_messages('valid_strong_password', __('Password is too weak.'));
		$this->data['password_strength'] = array
		(
			'length'	=> (int) Settings::get('security_password_length'),
			'level'		=> (int) Settings::get('security_password_level')
		);

		return $this;
	}

} // End Form Password