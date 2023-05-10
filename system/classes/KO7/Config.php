<?php
/**
 * Wrapper for configuration arrays. Multiple configuration readers can be
 * attached to allow loading configuration from files, database, etc.
 *
 * Configuration directives cascade across config sources in the same way that
 * files cascade across the filesystem.
 *
 * Directives from sources high in the sources list will override ones from those
 * below them.
 *
 * @package    KO7
 * @category   Configuration
 *
 * @copyright  (c) 2007-2016  Kohana Team
 * @copyright  (c) since 2016 Koseven Team
 * @license    https://koseven.dev/LICENSE
 */
class KO7_Config {

	// Configuration readers
	protected $_sources = [];

	// Array of config groups
	protected $_groups = [];

	/**
	 * Entire configuration
	 *
	 * @var array
	 */
	private static $cache;

	/**
	 * Include paths
	 *
	 * @var array
	 */
	private static $include_paths = array();

	/**
	 * Default variables
	 *
	 * @var array
	 */
	private static $default_variables = array
	(
		// default site lang is czech
		'lang'				=> 'cs',
		// default locale is czech
		'language'			=> 'cs_CZ',
		// allowed site loacles
		'allowed_locales'	=> array
		(
			'cs' => 'cs_CZ',
			'en' => 'en_US',
		),
		// allow to overide config properties
		'allow_config_set'	=> TRUE,
		// logging disabled by default
		'log_threshold'		=> 0,
	);

	/**
	 * Attach a configuration reader. By default, the reader will be added as
	 * the first used reader. However, if the reader should be used only when
	 * all other readers fail, use `FALSE` for the second parameter.
	 *
	 *     $config->attach($reader);        // Try first
	 *     $config->attach($reader, FALSE); // Try last
	 *
	 * @param   KO7_Config_Source    $source instance
	 * @param   boolean                 $first  add the reader as the first used object
	 * @return  $this
	 */
	public function attach(KO7_Config_Source $source, $first = TRUE)
	{
		if ($first === TRUE)
		{
			// Place the log reader at the top of the stack
			array_unshift($this->_sources, $source);
		}
		else
		{
			// Place the reader at the bottom of the stack
			$this->_sources[] = $source;
		}

		// Clear any cached _groups
		$this->_groups = [];

		return $this;
	}

	/**
	 * Get a config item or group.
	 *
	 * @param string $key
	 * @param boolean $slash
	 * @param boolean $required
	 * @return string|array
	 */
	public static function get($key, $slash = FALSE, $required = TRUE)
	{		
		// config.php loading
		if (self::$cache === NULL)
		{
			// Invalid config file
			if (file_exists(DOCROOT . 'config' . EXT))
			{
				require(DOCROOT . 'config' . EXT);
			}

			if (!isset($config))
			{
				$config = array();
			}

			// Load config into self
			self::$cache = $config;

			self::include_paths(TRUE);
		}

		// load from chache
		if (isset(self::$cache[$key]))
		{
			return self::$cache[$key];
		}

		// load from static variables
		if (isset(self::$default_variables[$key]))
		{
			return self::$default_variables[$key];
		}

		// not founded
		return '';
	}

	/**
	 * Sets a configuration item, if allowed.
	 *
	 * @param   string   config key string
	 * @param   string   config value
	 * @return  boolean
	 */
	public static function set($key, $value)
	{
		// Config setting must be enabled
		if (Config::get('allow_config_set') == FALSE)
		{
			Log::add(LOG_DEBUG, 'Config::set was called, but your configuration file does not allow setting.');
			return FALSE;
		}

		// Empty keys and allow_set cannot be set
		if (empty($key) OR $key == 'allow_config_set')
			return FALSE;

		// Do this to make sure that the config array is already loaded
		Config::get($key);

		self::$cache[$key] = $value;

		return TRUE;
	}

	/**
	 * Get all include paths.
	 *
	 * @param   boolean  re-process the include paths
	 * @return  array    include paths, APPPATH first
	 */
	public static function include_paths($process = FALSE)
	{
		if ($process == TRUE)
		{
			// Start setting include paths, APPPATH first
			self::$include_paths = array(APPPATH);

			// Finish setting include paths by adding SYSPATH
			self::$include_paths[] = SYSPATH;
		}

		return self::$include_paths;
	}

	/**
	 * Detach a configuration reader.
	 *
	 *     $config->detach($reader);
	 *
	 * @param   KO7_Config_Source    $source instance
	 * @return  $this
	 */
	public function detach(KO7_Config_Source $source)
	{
		if (($key = array_search($source, $this->_sources)) !== FALSE)
		{
			// Remove the writer
			unset($this->_sources[$key]);
		}

		return $this;
	}

	/**
	 * Load a configuration group. Searches all the config sources, merging all the
	 * directives found into a single config group.  Any changes made to the config
	 * in this group will be mirrored across all writable sources.
	 *
	 *     $array = $config->load($name);
	 *
	 * See [KO7_Config_Group] for more info
	 *
	 * @param   string  $group  configuration group name
	 * @return  KO7_Config_Group
	 * @throws  KO7_Exception
	 */
	public function load($group)
	{
		if ( ! count($this->_sources))
		{
			throw new KO7_Exception('No configuration sources attached');
		}

		if (empty($group))
		{
			throw new KO7_Exception("Need to specify a config group");
		}

		if ( ! is_string($group))
		{
			throw new KO7_Exception("Config group must be a string");
		}

		if (strpos($group, '.') !== FALSE)
		{
			// Split the config group and path
			list($group, $path) = explode('.', $group, 2);
		}

		if (isset($this->_groups[$group]))
		{
			if (isset($path))
			{
				return Arr::path($this->_groups[$group], $path, NULL, '.');
			}
			return $this->_groups[$group];
		}

		$config = [];

		// We search from the "lowest" source and work our way up
		$sources = array_reverse($this->_sources);

		foreach ($sources as $source)
		{
			if ($source instanceof KO7_Config_Reader)
			{
				if ($source_config = $source->load($group))
				{
					$config = Arr::merge($config, $source_config);
				}
			}
		}

		$this->_groups[$group] = new Config_Group($this, $group, $config);

		if (isset($path))
		{
			return Arr::path($config, $path, NULL, '.');
		}

		return $this->_groups[$group];
	}

	/**
	 * Copy one configuration group to all of the other writers.
	 *
	 *     $config->copy($name);
	 *
	 * @param   string  $group  configuration group name
	 * @return  $this
	 */
	public function copy($group)
	{
		// Load the configuration group
		$config = $this->load($group);

		foreach ($config->as_array() as $key => $value)
		{
			$this->_write_config($group, $key, $value);
		}

		return $this;
	}

	/**
	 * Callback used by the config group to store changes made to configuration
	 *
	 * @param string    $group  Group name
	 * @param string    $key    Variable name
	 * @param mixed     $value  The new value
	 * @return KO7_Config Chainable instance
	 */
	public function _write_config($group, $key, $value)
	{
		foreach ($this->_sources as $source)
		{
			if ( ! ($source instanceof KO7_Config_Writer))
			{
				continue;
			}

			// Copy each value in the config
			$source->write($group, $key, $value);
		}

		return $this;
	}

}
