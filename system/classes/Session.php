<?php defined('SYSPATH') OR die('No direct script access.');

class Session extends KO7_Session {
    /**
	 * Session singleton
	 * 
	 * @var Session
	 */
	private static $instance;
	
	/**
	 * Protected key names (cannot be set by the user)
	 *
	 * @var array
	 */
	protected static $protect = array
	(
			'session_id', 'user_agent', 'last_activity',
			'ip_address', 'total_hits', '_kf_flash_'
	);
	
	/**
	 * Configuration
	 *
	 * @var array
	 */
	protected static $config;
	
	/**
	 * Instance of driver
	 *
	 * @var Session_Driver
	 */
	protected static $driver;
	
	/**
	 * Driver name
	 *
	 * @var string
	 */
	protected static $driver_name = 'cookie';
	
	/**
	 * Session name
	 *
	 * @var string
	 */
	protected static $name = 'freenetissession';
	
	/**
	 * Validate
	 *
	 * @var mixed
	 */
	protected static $validate = array('user_agent');
	
	/**
	 * Flash messages
	 *
	 * @var mixed
	 */
	protected static $flash;
	
	/**
	 * Input library
	 *
	 * @var Input
	 */
	protected $input;

    
	/**
	 * Loads the raw session data string and returns it.
	 *
	 * @param   string  $id session id
	 * @return  string
	 */
	protected function _read($id = NULL)
    {

    }

	/**
	 * Generate a new session id and return it.
	 *
	 * @return  string
	 */
	protected function _regenerate()
    {

    }

	/**
	 * Writes the current session.
	 *
	 * @return  boolean
	 */
	protected function _write()
    {

    }

	/**
	 * Destroys the current session.
	 *
	 * @return  boolean
	 */
	protected function _destroy()
    {

    }

	/**
	 * Restarts the current session.
	 *
	 * @return  boolean
	 */
	protected function _restart()
    {

    }

	/**
	 * Singleton instance of Session.
	 * 
	 * @return Session
	 */
	public static function instance($type = NULL, $id = NULL)
	{
		return parent::instance($type, $id);
	}

	/**
	 * On first session instance creation, sets up the driver and creates session.
	 */
	public function __construct()
	{
		$this->input = new Input;

		if (Config::get('session_driver') != '')
			self::$driver_name = Config::get('session_driver');

		if (Config::get('session_name') != '')
			self::$name = $this->_name = Config::get('session_name');

		if (Config::get('session_validate') != '')
			self::$validate = Config::get('session_validate');

		// This part only needs to be run once
		if (self::$instance === NULL)
		{
			// Makes a mirrored array, eg: foo=foo
			self::$protect = array_combine(self::$protect, self::$protect);

			if (self::$driver_name != 'native')
			{
				// Set driver name
				$driver = 'Session_' . ucfirst(self::$driver_name) . '_Driver';

				// Load the driver
				if (!KO7::auto_load($driver))
					throw new KO7_Exception('session.driver_not_supported', self::$config['driver']);

				// Initialize the driver
				self::$driver = new $driver();

				// Validate the driver
				if (!(self::$driver instanceof Session_Driver))
					throw new KO7_Exception('session.driver_implements', self::$config['driver']);
			}

			// Create a new session
			$this->create();

			// Regenerate session id
			if (Config::get('session_regenerate') > 0 AND ($_SESSION['total_hits'] % Config::get('session_regenerate')) === 0)
			{
				$this->regenerate();
			}

			// Close the session just before sending the headers, so that
			// the session cookie(s) can be written.
			Event::add('system.send_headers', array($this, 'write_close'));

			// Singleton instance
			self::$instance = $this;
		}

		Log::add(LOG_DEBUG, 'Session Library initialized');
	}

	/**
	 * Get the session id.
	 *
	 * @return  string
	 */
	public function id()
	{
		return $_SESSION['session_id'];
	}

	/**
	 * Create a new session.
	 *
	 * @param   array  variables to set after creation
	 * @return  void
	 */
	private function create($vars = NULL)
	{
		// Destroy the session
		$this->destroy();

		// Set the session name after having checked it
		if (!ctype_alnum(self::$name) OR ctype_digit(self::$name))
			throw new KO7_Exception('session.invalid_session_name', self::$name);

		session_name(self::$name);

		// Configure garbage collection
		ini_set('session.gc_probability', (int) Config::get('session_gc_probability'));
		ini_set('session.gc_divisor', 100);
		ini_set('session.gc_maxlifetime', (Config::get('session_expiration') == 0) ? 86400 : Config::get('session_expiration'));

		// Set the session cookie parameters
		// Note: the httponly parameter was added in PHP 5.2.0
		if (version_compare(PHP_VERSION, '5.2', '>='))
		{
			session_set_cookie_params(
					(int)Config::get('session_expiration'),
					//Config::get('cookie.path'),
					'/', Config::get('cookie.domain'),
					Config::get('cookie.secure'),
					Config::get('cookie.httponly')
			);
		}
		else
		{
			session_set_cookie_params(
					Config::get('session_expiration'),
					//Config::get('cookie.path'),
					'/', Config::get('cookie.domain'),
					Config::get('cookie.secure')
			);
		}

		// Register non-native driver as the session handler
		if (self::$driver_name != 'native')
		{
			// Passing individual callbacks is deprecated since PHP 8.4,
			// so the driver is wrapped by SessionHandlerInterface
			session_set_save_handler(new class(self::$driver) implements SessionHandlerInterface
			{
				private $driver;

				public function __construct(Session_Driver $driver)
				{
					$this->driver = $driver;
				}

				public function open(string $path, string $name): bool
				{
					return (bool) $this->driver->open($path, $name);
				}

				public function close(): bool
				{
					return (bool) $this->driver->close();
				}

				public function read(string $id): string|false
				{
					$data = $this->driver->read($id);
					return ($data === FALSE) ? FALSE : (string) $data;
				}

				public function write(string $id, string $data): bool
				{
					return (bool) $this->driver->write($id, $data);
				}

				public function destroy(string $id): bool
				{
					return (bool) $this->driver->destroy($id);
				}

				public function gc(int $max_lifetime): int|false
				{
					$result = $this->driver->gc($max_lifetime);
					return ($result === FALSE) ? FALSE : (int) $result;
				}
			});
		}

		// Start the session!
		session_start();

		// Put session_id in the session variable
		$_SESSION['session_id'] = session_id();

		// Set defaults
		if (!isset($_SESSION['_kf_flash_']))
		{
			$_SESSION['total_hits'] = 0;
			$_SESSION['_kf_flash_'] = array();

			if (in_array('user_agent', self::$validate))
			{
				$_SESSION['user_agent'] = KO7::$user_agent;
			}

			if (in_array('ip_address', self::$validate))
			{
				$_SESSION['ip_address'] = $this->input->ip_address();
			}
		}

		// Set up flash variables
		self::$flash = & $_SESSION['_kf_flash_'];

		// Update constant session variables
		$_SESSION['last_activity'] = time();
		$_SESSION['total_hits'] += 1;

		// Validate data only on hits after one
		if ($_SESSION['total_hits'] > 1)
		{
			// Validate the session
			foreach (self::$validate as $valid)
			{
				switch ($valid)
				{
					case 'user_agent':
						if ($_SESSION[$valid] !== KO7::$user_agent)
							return $this->create();
						break;
					case 'ip_address':
						if ($_SESSION[$valid] !== $this->input->$valid())
							return $this->create();
						break;
				}
			}

			// Remove old flash data
			if (!empty(self::$flash))
			{
				foreach (self::$flash as $key => $state)
				{
					if ($state == 'old')
					{
						$this->del($key);
						unset(self::$flash[$key]);
					}
					else
					{
						self::$flash[$key] = 'old';
					}
				}
			}
		}

		// Set the new data
		$this->set($vars);
	}

	/**
	 * Regenerates the global session id.
	 */
	public function regenerate()
	{
		if (self::$driver_name == 'native')
		{
			// Thank god for small gifts
			session_regenerate_id(TRUE);

			// Update session with new id
			$_SESSION['session_id'] = session_id();
		}
		else
		{
			// Pass the regenerating off to the driver in case it wants to do anything special
			$_SESSION['session_id'] = self::$driver->regenerate();
		}
	}

	/**
	 * Destroys the current session.
	 *
	 * @return  boolean
	 */
	public function destroy()
	{
		if (isset($_SESSION))
		{
			// Remove all session data
			session_unset();

			// Delete the session cookie
			cookie::delete(session_name());

			// Destroy the session
			return session_destroy();
		}
	}

	/**
	 * Runs the system.session_write event, then calls session_write_close.
	 *
	 * @return void
	 */
	public function write_close()
	{
		static $run;

		if ($run === NULL)
		{
			$run = TRUE;

			// Run the events that depend on the session being open
			Event::run('system.session_write');

			// Close the session
			session_write_close();
		}
	}

	/**
	 * Set a session variable.
	 *
	 * @param   string|array  key, or array of values
	 * @param   mixed         value (if keys is not an array)
	 * @return  void
	 */
	public function set($keys, $val = FALSE)
	{
		if (empty($keys))
			return FALSE;

		if (!is_array($keys))
		{
			$keys = array($keys => $val);
		}

		foreach ($keys as $key => $val)
		{
			if (isset(self::$protect[$key]))
				continue;

			// Set the key
			$_SESSION[$key] = $val;
		}
	}

	/**
	 * Set a flash variable.
	 *
	 * @param   string|array  key, or array of values
	 * @param   mixed         value (if keys is not an array)
	 * @return  void
	 */
	public function set_flash($keys, $val = FALSE)
	{
		if (empty($keys))
			return FALSE;

		if (!is_array($keys))
		{
			$keys = array($keys => $val);
		}

		foreach ($keys as $key => $val)
		{
			if ($key == FALSE)
				continue;

			self::$flash[$key] = 'new';
			self::set($key, $val);
		}
	}

	/**
	 * Freshen a flash variable.
	 *
	 * @param   string   variable key
	 * @return  boolean
	 */
	public function keep_flash($key)
	{
		if (isset(self::$flash[$key]))
		{
			self::$flash[$key] = 'new';
			return TRUE;
		}

		return FALSE;
	}

	/**
	 * Get a variable. Access to sub-arrays is supported with key.subkey.
	 *
	 * @param   string  variable key
	 * @param   mixed   default value returned if variable does not exist
	 * @return  mixed   Variable data if key specified, otherwise array containing all session data.
	 */
	public function get($key = FALSE, $default = FALSE)
	{
		if (empty($key))
			return $_SESSION;

		$result = (isset($_SESSION[$key])) ? $_SESSION[$key] : KO7::key_string($key, $_SESSION);

		return ($result === NULL) ? $default : $result;
	}

	/**
	 * Get a variable, and delete it.
	 *
	 * @param   string  variable key
     * @param mixed $default Default value to return
	 * @return  mixed
	 */
	public function get_once($key, $default = NULL)
	{
		$return = $this->get($key, $default);
		$this->del($key);

		return $return;
	}

	/**
	 * Delete one or more variables.
	 *
	 * @param   variable key(s)  $keys
	 * @return  void
	 */
	public function del($keys)
	{
		if (empty($keys))
			return FALSE;

		if (func_num_args() > 1)
		{
			$keys = func_get_args();
		}

		foreach ((array) $keys as $key)
		{
			if (isset(self::$protect[$key]))
				continue;

			// Unset the key
			unset($_SESSION[$key]);
		}
	}
}
