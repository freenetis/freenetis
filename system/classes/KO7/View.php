<?php
/**
 * Acts as an object wrapper for HTML pages with embedded PHP, called "views".
 * Variables can be assigned with the view object and referenced locally within
 * the view.
 *
 * @package    KO7
 * @category   Base
 *
 * @copyright  (c) 2007-2020  Kohana Team
 * @copyright  (c) since 2016 Koseven Team
 * @license    https://koseven.dev/LICENSE
 */
abstract class KO7_View extends KO7_ArrConverter implements JsonSerializable {

	/**
	 * @var array Global variables
	 */
	static $_global_data = [];

	/**
	 * Returns a new View object. If you do not define the "file" parameter,
	 * you must call [View::set_filename].
	 *
	 * @param   string|null  $file   view filename
	 * @param   iterable     $data   array of values
	 * @return  View
	 */
	public static function factory($file = NULL, iterable $data = [])
	{
		return new View($file, $data);
	}

	/**
	 * Captures the output that is generated when a view is included.
	 * The view data will be extracted to make local variables. This method
	 * is static to prevent object scope resolution.
	 *
	 * @param   string  $ko7_view_filename   filename
	 * @param   array   $ko7_view_data       variables
	 * @return  string
	 * @throws  Throwable
	 */
	protected static function capture($ko7_view_filename, $ko7_view_data)
	{
		if(KO7::$instance)
		{
			return KO7::$instance->capture($ko7_view_filename, $ko7_view_data);
		}

		// Import the view variables to local namespace
		extract($ko7_view_data, EXTR_SKIP);
		
		if (View::$_global_data)
		{
			// Import the global view variables to local namespace
			extract(View::$_global_data, EXTR_SKIP | EXTR_REFS);
		}
		
		// Capture the view output
		ob_start();
		
		try
		{
			// Load the view within the current scope
			include $ko7_view_filename;
			Event::run('system.shutdown');
		}
		catch (Throwable $e)
		{
			// Delete the output buffer
			ob_end_clean();
			throw $e;
		}

		// Get the captured output and close the buffer
		return ob_get_clean();
	}

	/**
	 * Sets a global variable, similar to [View::set], except that the
	 * variable will be accessible to all views.
	 *
	 *     View::set_global($name, $value);
	 *
	 * You can also use an array or Traversable object to set several values at once:
	 *
	 *     // Create the values $food and $beverage in the view
	 *     View::set_global(['food' => 'bread', 'beverage' => 'water']);
	 *
	 * [!!] Note: When setting with using Traversable object we're not attaching the whole object to the view,
	 * i.e. the object's standard properties will not be available in the view context.
	 *
	 * @param   string|iterable  $key    variable name or an array of variables
	 * @param   mixed            $value  value
	 * @return  void
	 */
	public static function set_global($key, $value = NULL)
	{
		if (is_iterable($key))
		{
			foreach ($key as $name => $value)
			{
				View::$_global_data[$name] = $value;
			}
		}
		else
		{
			View::$_global_data[$key] = $value;
		}
	}

	/**
	 * Assigns a global variable by reference, similar to [View::bind], except
	 * that the variable will be accessible to all views.
	 * 
	 * @param   string  $key    variable name
	 * @param   mixed   $value  referenced variable
	 * @return  void
	 */
	public static function bind_global($key, &$value)
	{
		View::$_global_data[$key] =& $value;
	}

	/**
	 * @var string Absolute path to view
	 */
	protected $_raw_file;
	protected $_file;
	protected $_filetype;

	/**
	 * @var string Relative path to view
	 */
	protected $_source_file;

	/**
	 * @var array Local variables
	 */
	protected $_data = [];

	/**
	 * Sets the initial view filename and local data. Views should almost
	 * always only be created using [View::factory].
	 * 
	 * @param   string|null  $file   view filename
	 * @param   iterable     $data   array of values
	 */
	public function __construct($file = NULL, ?array $data = NULL, $type = NULL)
	{
		$this->_raw_file = $file;
		if ($file !== NULL && empty($type))
		{
			$this->set_filename($file);
			$this->_filetype = EXT;
		}
		else if($file !== NULL && !empty($type))
		{
			$this->_file = KO7::find_file('views', $file . '.' . $type, TRUE, $type);
			$this->_filetype = isset(upload::$mimes[$type]) ? upload::$mimes[$type] : $type;
		}

		if ($data !== NULL)
		{
			// Add the values to the current data
			$this->_data = $data + $this->_data;
		}
	}

	/**
	 * Magic method, searches for the given variable and returns its value.
	 * Local variables will be returned before global variables.
	 * 
	 * [!!] If the variable has not yet been set, an exception will be thrown.
	 *
	 * @param   string  $key  Variable name
	 * @return  mixed
	 * @throws  View_Exception
	 */
	public function &__get($key)
	{
		if (array_key_exists($key, $this->_data))
		{
			return $this->_data[$key];
		}
		elseif (array_key_exists($key, View::$_global_data))
		{
			return View::$_global_data[$key];
		}

		if(Request::$accept_type == "text/html")
		{
			throw new View_Exception(
				'Variable is not set: :var',
				[':var' => $key]
			);
		}
		$t = null;
		return $t;
	}

	/**
	 * Magic method, calls [View::set] with the same parameters.
	 * 
	 * @param   string  $key    variable name
	 * @param   mixed   $value  value
	 * @return  void
	 */
	public function __set($key, $value)
	{
		$this->set($key, $value);
	}

	/**
	 * Magic method, determines if a variable is set.
	 * 
	 * [!!] `NULL` variables are not considered to be set by [isset](https://php.net/isset).
	 * 
	 * @param   string  $key  variable name
	 * @return  bool
	 */
	public function __isset($key)
	{
		return isset($this->_data[$key]) OR isset(View::$_global_data[$key]);
	}

	/**
	 * Magic method, unsets a given variable.
	 * 
	 * @param   string  $key    variable name
	 * @return  void
	 */
	public function __unset($key)
	{
		unset($this->_data[$key], View::$_global_data[$key]);
	}

	/**
	 * Magic method, returns the output of [View::render].
	 *
	 * @return string
	 */
	public function __toString()
	{
		try
		{
			return $this->render() ?? "";
		}
		catch (Throwable $e)
		{
			/**
			 * Display the exception message and halt script execution.
			 * We use this method here because it's impossible to throw an
			 * exception from `__toString()`.
			 */
			View_Exception::handler($e);
			// This line will never be reached
			return '';
		}
	}

	/**
	 * Sets the view filename.
	 * 
	 * @param   string  $file   view filename
	 * @return  $this
	 * @throws  View_Exception
	 */
	public function set_filename($file)
	{
		$path = KO7::find_file('views', $file);

		if (! $path)
		{
			throw new View_Exception(
				'The requested view :file could not be found',
				[':file' => $file]
			);
		}

		// Store the file path locally
		$this->_file = $path;
		$this->_source_file = $file;

		return $this;
	}

	/**
	 * Gets the view filename.
	 * 
	 * @param bool $source If true, return source filename, else absolute path
	 * @return string|null
	 */
	public function get_filename(bool $source = false): ?string
	{
		return $source ? $this->_source_file : $this->_file;
	}

	/**
	 * Assigns a variable by name. Assigned values will be available as a
	 * variable within the view file.
	 * 
	 * You can also use an array or Traversable object to set several values at once:
	 *
	 *     // Create the values $food and $beverage in the view
	 *     $view->set(['food' => 'bread', 'beverage' => 'water']);
	 *
	 * [!!] Note: When setting with using Traversable object we're not attaching the whole object to the view,
	 * i.e. the object's standard properties will not be available in the view context.
	 *
	 * @param   string|iterable  $key    variable name or an array of variables
	 * @param   mixed            $value  value
	 * @return  $this
	 */
	public function set($key, $value = NULL)
	{
		if (is_iterable($key))
		{
			foreach ($key as $name => $value)
			{
				$this->_data[$name] = $value;
			}
		}
		else
		{
			$this->_data[$key] = $value;
		}

		return $this;
	}

	/**
	 * Assigns a value by reference. The benefit of binding is that values can
	 * be altered without re-setting them. It is also possible to bind variables
	 * before they have values. Assigned values will be available as a
	 * variable within the view file.
	 * 
	 * @param   string  $key    variable name
	 * @param   mixed   $value  referenced variable
	 * @return  $this
	 */
	public function bind($key, &$value)
	{
		$this->_data[$key] =& $value;

		return $this;
	}

	/**
	 * Renders the view object to a string. Global and local data are merged
	 * and extracted to create local variables within the view file.
	 *
	 *     $output = $view->render();
	 *
	 * [!!] Global variables with the same key name as local variables will be
	 * overwritten by the local variable.
	 *
	 * @param   string  $file   view filename
	 * @return  string
	 * @throws  View_Exception
	 * @uses    View::capture
	 */
	public function render($print = FALSE, $renderer = FALSE)
	{
		if (empty($this->_file))
		{
			throw new View_Exception('You must set the file to use within your view before rendering');
		}

		// Anything other than JSON falls back to the HTML render path below - this
		// keeps rendering robust if Request::$accept_type ever ends up unset/FALSE
		// (e.g. an Accept header that matches neither 'text/html', 'application/json'
		// nor a wildcard), instead of silently leaving $output undefined.
		$format = Request::$accept_type;
		if($format != 'application/json')
		{
			// // Set response headers
			// KO7::$response->headers('Content-Type', 'text/html');

			if ($this->_filetype)
			{
				// Merge global and local data, local overrides global with the same name
				$data = array_merge(View::$_global_data, $this->_data, ['this' => KO7::instance()]);

				// Load the view in the controller for access to $this
				$output = $this->capture($this->_file, $data);

				if ($renderer == TRUE AND is_callable($renderer, TRUE))
				{
					// Pass the output through the user defined renderer
					$output = call_user_func($renderer, $output);
				}

				if ($print == TRUE)
				{
					// Display the output
					echo $output;
					return;
				}
			}
			else
			{
				// Set the content type and size
				header('Content-Type: '.$this->kohana_filetype[0]);

				if ($print == TRUE)
				{
					if ($file = fopen($this->kohana_filename, 'rb'))
					{
						// Display the output
						fpassthru($file);
						fclose($file);
					}
					return;
				}

				// Fetch the file contents
				$output = file_get_contents($this->kohana_filename);
			}
		}
		else
		{
			// Set response headers
			if(KO7::$response)
			{
				KO7::$response->headers('Content-Type', 'application/json');
			}

			$output = json_encode($this, JSON_PRETTY_PRINT);

			if ($output === FALSE)
			{
				throw new View_Exception(
						'View cannot be serialized to JSON: :error. A binary or '
						. 'non-UTF-8 value in the view data is the usual cause; '
						. 'convert it before assigning it to the view.',
						array(':error' => json_last_error_msg())
				);
			}
		}

		// Set and return response
		if(KO7::$response && $print)
		{
			KO7::$response->body($output);
		}

		// Required for fronted access (prevents CORS erros)
		return $output;
	}

	/**
	 * Prepare data for JSON parser
	 * 
	 * @return array
	 */
	public function jsonSerialize() : mixed
    {
		// Prepare data separately
		$data = View::$_global_data;

		$i_data = [$this->_data];

		if($this->content != null)
		{
			$i_data[] = $this->content->_data;
		}

		foreach($i_data as $set)
		{
			foreach($set as $key => $row)
			{
				if(is_object($row))
				{
					$val = ['_instance' => get_class($row), 'data' => $row];
				}
				else
				{
					$val = $row;
				}

				$data[$key] = $val;
			}
		}

		if(isset($data['content']))
		{
			unset($data['content']);
		}

		$output = array
		(
			'data' => $data,
			'_global' => (array) KO7::instance(),
			'_view' => array
			(
				"name" => $this->content != null ? $this->content->_raw_file : $this->_raw_file
			)
		);

		// Current URI must be included for proper parsing!
		$query = $_GET;

		unset($query['isModal'], $query['path_qsurl']);

		$output['_global']['uri'] = url::current()
				. (empty($query) ? '' : '?' . http_build_query($query));

		if (class_exists('status'))
		{
			$output['_global']['status_messages'] =
				(!empty($_GET['isModal']) || !empty($_POST['isModal']))
					? status::consume_memory()
					: status::consume();
		}
		
        return $output;
    }

	/**
	 * Prepare all data to json structure
	 * 
	 * @param mixed $obj
	 * @return array
	 */
	public function get_object_vars($obj)
	{
		if(is_object($obj) && method_exists($obj, '_toArray')) 
			$obj = $obj->_toArray();
		if(is_object($obj) && method_exists($obj, 'as_array')) // Db results
			$obj = $obj->as_array();
		else if(is_object($obj)) 
			$obj = (array) $obj;
		if(is_array($obj)) 
		{
			$new = array();
			foreach($obj as $key => $val) {
				$new[$key] = $this->get_object_vars($val);
			}
		}
		else $new = $obj;
		return $new;
	}
}
