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
 * FORGE (FORm GEneration) library.
 *
 * $Id: Forge.php 1923 2008-02-05 14:49:08Z Shadowhand $
 *
 * @package    Forge
 * @author     Kohana Team
 * @copyright  (c) 2007-2008 Kohana Team
 * @license    http://kohanaphp.com/license.html
 * 
 * @method Form_Checkbox checkbox(string $name)
 * @method Form_Checklist checklist(string $name)
 * @method Form_Date date(string $name)
 * @method Form_Datetime datetime(string $name)
 * @method Form_Dateselect dateselect(string $name)
 * @method Form_Dropdown dropdown(string $name)
 * @method Form_Group group(string $name)
 * @method Form_Hidden hidden(string $name)
 * @method Form_Html_textarea html_textarea(string $name)
 * @method Form_Input input(string $name)
 * @method Form_Password password(string $name)
 * @method Form_Radio radio(string $name)
 * @method Form_Submit submit(string $name)
 * @method Form_Textarea textarea(string $name)
 * @method Form_Time time(string $name)
 * @method Form_Upload upload(string $name)
 */
class Forge implements JsonSerializable {

	// Template variables
	protected $template = array
	(
		'title' => '',
		'class' => '',
		'open'  => '',
		'close' => '',
	);

	// Form attributes
	protected $attr = array();

	// Form inputs and hidden inputs
	public $inputs = array();
	public $hidden = array();

	// Error message format, only used with custom templates
	public $error_format = '<p class="error">{message}</p>';
	public $newline_char = "\n";
	
	private $data = array();
	
	public $visible = NULL;

	/**
	 * Form constructor. Sets the form action, title, method, and attributes.
	 *
	 * @return Forge
	 */
	public function __construct($action = NULL, $title = '', $method = NULL, $attr = array())
	{
		// default action
		if (!$action)
		{
			$action = url::base(TRUE).url::current(TRUE);
		}

		// auto action prefix
		if (!text::starts_with($action, url::base()))
		{
			$action = url_lang::base(TRUE) . $action;
		}
		//echo $action.'<br>';
		if (isset($_GET[Path::QSNAME]))
		{
			$parts_action = explode('?', $action);
			$action = $parts_action[0] . '?';
			$path_var_name = Path::QSNAME . '=';
			$vars = array();
			
			if (isset($parts_action[1]))
			{
				$vars = explode('&', $parts_action[1]);
				
				foreach ($vars as $i => $var)
				{
					if (text::starts_with($var, $path_var_name))
					{
						unset($vars[$i]);
					}
				}
			}
			
			$vars[] = $path_var_name . urlencode(urldecode($_GET[Path::QSNAME]));
			
			$action .= implode('&', $vars);
		}
		//echo $action.'<br>';
		// Set form attributes
		$this->attr['action'] = $action;
		$this->attr['method'] = empty($method) ? 'post' : $method;

		// Set template variables
		$this->template['title'] = $title;

		// Empty attributes sets the class to "form"
		empty($attr) and $attr = array('class' => 'form');

		// String attributes is the class name
		is_string($attr) and $attr = array('class' => $attr);

		// Extend the template with the attributes
		$this->attr += $attr;
	}

	/**
	 * Magic __get method. Returns the specified form element.
	 *
	 * @param   string   unique input name
	 * @return  object
	 */
	public function __get($key)
	{
		if (isset($this->inputs[$key]))
		{
			return $this->inputs[$key];
		}
		elseif (isset($this->hidden[$key]))
		{
			return $this->hidden[$key];
		}
	}

	/**
	 * Magic __call method. Creates a new form element object.
	 *
	 * @throws  KO7_Exception
	 * @param   string   input type
	 * @param   string   input name
	 * @return  object
	 */
	public function __call($method, $args)
	{
		// Class name
		$input = 'Form_'.ucfirst($method);

		// Create the input
		switch(count($args))
		{
			case 1:
				$input = new $input($args[0]);
			break;
			case 2:
				$input = new $input($args[0], $args[1]);
			break;
		}

		if ( ! ($input instanceof Form_Input) AND ! ($input instanceof Forge))
			throw new KO7_Exception('forge.invalid_input', get_class($input));

		$input->method = $this->attr['method'];

		if ($name = $input->name)
		{
			// Assign by name
			if ($method == 'hidden')
			{
				$this->hidden[$name] = $input;
			}
			else
			{
				$this->inputs[$name] = $input;
			}
		}
		else
		{
			// No name, these are unretrievable
			$this->inputs[] = $input;
		}
		return $input;
	}

	/**
	 * Marks this form as an intentional mid-step of a wizard: a successful
	 * submit that only redirects (no new form of its own) points to ANOTHER
	 * form, not to a final page. The new frontend's ModalFormDialog uses
	 * this to decide whether to follow that redirect within the same modal
	 * (continuing the wizard) instead of just closing - mirrors what the
	 * legacy jQuery UI did by rewriting the popup dialog's own href on
	 * submit (see application/views/js/ifaces_add.php).
	 *
	 * @param   boolean  $enabled
	 * @return  Forge
	 */
	public function follow_redirect($enabled = TRUE)
	{
		$this->data['follow_redirect'] = $enabled;
		return $this;
	}

	/**
	 * Set a form attribute. This method is chainable.
	 *
	 * @param   string|array  attribute name, or an array of attributes
	 * @param   string        attribute value
	 * @return  object
	 */
	public function set_attr($key, $val = NULL)
	{
		if (is_array($key))
		{
			// Merge the new attributes with the old ones
			$this->attr = array_merge($this->attr, $key);
		}
		else
		{
			// Set the new attribute
			$this->attr[$key] = $val;
		}

		return $this;
	}

	/**
	 * Validates the form by running each inputs validation rules.
	 *
	 * @return bool
	 */
	public function validate()
	{
		$upload_filesize = file::shortened_size_to_bytes(ini_get('upload_max_filesize'));
		$post_size = file::shortened_size_to_bytes(ini_get('post_max_size'));
		if ($upload_filesize > $post_size)
		{
			$upload_filesize = $post_size;
		}
		
		if (server::content_length() !== NULL &&
			server::content_length() > $upload_filesize)
		{
			status::warning('Uploaded data exceeded PHP size limit');
			return FALSE;
		}
		$status = TRUE;

		// validate inputs
		foreach($this->inputs as $input)
		{
			if ($input->validate() == FALSE)
			{
				$status = FALSE;
			}
		}

		// validate hidden inputs
		foreach ($this->hidden as $input)
		{
			if ($input->validate() == FALSE)
			{
				$status = FALSE;
			}
		}

		return $status;
	}
	
	/**
	 * Loads inputs
	 * 
	 * @author Michal Kliment
	 * @param type $object 
	 */
	private function load_inputs ($object)
	{
		foreach(array_merge($object->hidden, $object->inputs) as $input)
		{
			if ($input->inputs)
			{
				$this->load_inputs($input);
			}
			
			if (!($input instanceof Form_Group) && ($name = $input->name))
			{
				$name = text::str_replace('[]', '', $name);
				// Return only named inputs
				$this->data[$name] = $input->value;
			}
		}
	}

	/**
	 * Returns the form as an array of input names and values.
	 *
	 * @param boolean clean	If set to TRUE (default) returned values are escaped
	 *						Otherwise they are not.
	 * @return  array
	 */
	public function as_array($clean = TRUE)
	{
		$this->load_inputs($this);
		return $clean ? array_map('html::specialchars', $this->data) : $this->data;
	}

	/**
	 * Changes the error message format. Your message formatting must
	 * contain a {message} placeholder.
	 *
	 * @throws  KO7_Exception
	 * @param   string   new message format
	 * @return  void
	 */
	public function error_format($string = '')
	{
		if (strpos((string) $string, '{message}') === FALSE)
			throw new KO7_Exception('validation.error_format');

		$this->error_format = $string;
	}

	/**
	 * Returns hidden inputs of the form including those of its groups
	 *
	 * @param Forge $object
	 * @return array
	 */
	private function collect_hidden($object)
	{
		$hidden = array_values($object->hidden);

		foreach ($object->inputs as $input)
		{
			if ($input instanceof Form_Group)
			{
				$hidden = array_merge($hidden, $this->collect_hidden($input));
			}
		}

		return $hidden;
	}

	/**
	 * Checks whether the form or any of its groups contains an upload input
	 *
	 * @param Forge $object
	 * @return boolean
	 */
	private function has_upload($object)
	{
		foreach ($object->inputs as $input)
		{
			if ($input instanceof Form_Upload ||
				($input instanceof Form_Group && $this->has_upload($input)))
			{
				return TRUE;
			}
		}

		return FALSE;
	}

	/**
	 * Creates the form HTML
	 *
	 * @param   string   form view template name
	 * @param   boolean  use a custom view
	 * @return  string
	 */
	public function html($template = 'forge_template', $custom = FALSE)
	{
		// Load template
		$form = new View($template);

		if ($custom)
		{
			// Using a custom view

			$data = array();
			foreach ($this->inputs as $input)
			{
				$data[$input->name] = $input;

				// Compile the error messages for this input
				$messages = '';
				$errors = $input->error_messages();
				if (is_array($errors) AND ! empty($errors))
				{
					foreach($errors as $error)
					{
						// Replace the message with the error in the html error string
						$messages .= text::str_replace('{message}', $error, $this->error_format).$this->newline_char;
					}
				}

				$data[$input->name.'_errors'] = $messages;
			}

			$form->set($data);
		}
		else
		{
			// Using a template view

			$form->set($this->template);
			$hidden = array();
			foreach ($this->collect_hidden($this) as $input)
			{
				$input->validate();
				$hidden[$input->name] = $input->value;
			}

			$form_type = $this->has_upload($this) ? 'open_multipart' : 'open';

			// Set the form open and close
			$form->open  = form::$form_type(arr::remove('action', $this->attr), $this->attr, $hidden);
			$form->close = form::close();

			// Set the inputs
			$form->inputs = $this->inputs;
		}

		if(Request::$accept_type == "application/json")
		{
			return $this;
		}

		return $form->render();
	}

	/**
	 * Prepares this form for the JSON API - the same flat, ordered $inputs list
	 * used for HTML rendering, each entry serialized by its own jsonSerialize().
	 * Frontend groups consecutive non-group entries under the preceding
	 * `data.type == "group"` entry itself (see frontend `[...shared]/edit.tsx`).
	 *
	 * @return array
	 */
	public function jsonSerialize(): mixed
	{
		return array
		(
			'inputs' => array_values($this->inputs),
			'hidden' => array_values($this->hidden),
			'data' => $this->data,
			'attr' => $this->attr
		);
	}

	/**
	 * Extracts a help image from a label into structured label/help fields.
	 *
	 * @param array $data
	 * @return array
	 */
	public static function extract_help_from_label($data)
	{
		if (empty($data['label']))
		{
			return $data;
		}

		$label = $data['label'];

		if (preg_match('/<img\b[^>]*>/i', $label, $image_match))
		{
			$image = $image_match[0];
			$help = NULL;

			if (preg_match('/\btitle=(["\'])(.*?)\1/i', $image, $match))
			{
				$help = $match[2];
			}
			else if (preg_match('/\balt=(["\'])(.*?)\1/i', $image, $match))
			{
				$help = $match[2];
			}

			if ($help !== NULL)
			{
				$data['help_text'] = html_entity_decode($help, ENT_QUOTES, 'UTF-8');
			}

			$label = preg_replace('/<img\b[^>]*>/i', '', $label);
		}

		$data['label_text'] = trim(strip_tags($label));

		return $data;
	}

	/**
	 * Returns the form HTML
	 */
	public function __toString()
	{
		return $this->html();
	}

} // End Forge
