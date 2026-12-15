<?php defined('SYSPATH') or die('No direct script access.');
/**
 * FORGE base input library.
 *
 * $Id: Form_Input.php 1923 2008-02-05 14:49:08Z Shadowhand $
 *
 * @package    Forge
 * @author     Kohana Team
 * @copyright  (c) 2007-2008 Kohana Team
 * @license    http://kohanaphp.com/license.html
 * 
 * @method Form_Input rules(string $rules)
 * @method Form_Input name(string $name)
 * @method Form_Input type(string $type)
 * @method Form_Input class(string $class)
 * @method Form_Input value(string $value)
 */
class Form_Input implements JsonSerializable
{

	// Input method
	public $method;
	// Element data
	public $data = array
	(
		'type' => 'text',
		'class' => 'textbox',
		'value' => ''
	);
	// Protected data keys
	protected $protect = array();
	// Validation rules, matches, and callbacks
	protected $rules = array();
	protected $matches = array();
	protected $callbacks = array();
	// Validation check
	protected $is_valid;
	// Errors
	protected $errors = array();
	protected $error_messages = array();

	/**
	 * Sets the input element name.
	 */
	public function __construct($name)
	{
		$this->data['name'] = $name;
		$this->data['label'] = __(utf8::ucfirst(inflector::humanize($name))).':';
	}

	/**
	 * Sets form attributes, or return rules.
	 * 
	 * @return Form_Input 
	 */
	public function __call($method, $args)
	{
		if ($method == 'rules')
		{
			if (empty($args))
				return $this->rules;

			// Set rules and action
			$rules = $args[0];
			$action = substr($rules, 0, 1);

			if (in_array($action, array('-', '+', '=')))
			{
				// Remove the action from the rules
				$rules = substr($rules, 1);
			}
			else
			{
				// Default action is append
				$action = '';
			}

			$this->add_rules(explode('|', $rules), $action);
		}
		elseif ($method == 'name')
		{
			// Do nothing. The name should stay static once it is set.
		}
		else
		{
			$this->data[$method] = $args[0];
		}

		return $this;
	}

	/**
	 * Returns form attributes.
	 *
	 * @param   string  attribute name
	 * @return  string
	 */
	public function __get($key)
	{
		if (isset($this->data[$key]))
		{
			return $this->data[$key];
		}
	}

	/**
	 * Sends the user to another address when this field changes.
	 *
	 * An interface's edit form is built for one interface type - each type
	 * has its own fields - so changing the type has to fetch the form for the
	 * new one rather than leave the old fields on screen over a changed type.
	 * views/js/ifaces_add.php rewrites window.location by hand for it
	 * (JS-04).
	 *
	 * The address is a template: `:name` segments are filled in from the
	 * form's own fields, the same way add_button() takes one. Nothing happens
	 * while any of them is still empty.
	 *
	 * @chainable
	 * @param   string  url template, e.g. 'ifaces/edit/:iface_id/:itype'
	 * @return  Form_Input
	 */
	public function navigate_on_change($url)
	{
		$this->data['navigate_on_change'] = $url;

		return $this;
	}

	/**
	 * Marks this field as a phone number.
	 *
	 * The new frontend lets the user write the number with spaces and sends
	 * it without them, so it is stored as digits only, the way the backend
	 * compares it. The old frontend ignores it.
	 *
	 * @chainable
	 * @return Form_Input
	 */
	public function phone()
	{
		$this->data['phone'] = TRUE;

		return $this;
	}

	/**
	 * Marks this field as the one that submits the form when it changes.
	 *
	 * A handful of forms are a single filter with a button next to it -
	 * traffic groups by whatever the dropdown says, address_points/show_all
	 * filters by member, devices/ports_vlans_settings picks the VLAN to edit.
	 * The legacy views hide the button and submit on change (JS-13); this is
	 * the same thing said once, so both frontends do it.
	 *
	 * The new frontend hides the form's submit button when any field carries
	 * this. The old one ignores it - its own script keeps doing the work.
	 *
	 * @chainable
	 * @return Form_Input
	 */
	public function submit_on_change()
	{
		$this->data['submit_on_change'] = TRUE;

		return $this;
	}

	/**
	 * Marks this field as the one the form is rebuilt around when it changes.
	 *
	 * Unlike submit_on_change() above, this is not a save and not a filter:
	 * devices/add builds its four interface groups out of the chosen device
	 * template, so picking one has to come back here for the new rows. The
	 * new frontend posts the form with `rebuild_on_change` naming the field,
	 * keeps the submit button, and skips its own validation - nothing is
	 * being saved, so a required field that is still empty is not an error
	 * yet. The old frontend ignores it and keeps generating the rows in the
	 * browser (JS-05).
	 *
	 * @chainable
	 * @return Form_Input
	 */
	public function rebuild_on_change()
	{
		$this->data['rebuild_on_change'] = TRUE;

		return $this;
	}

	/**
	 * Gives this field a button that asks the backend for its value.
	 *
	 * devices/add has two: the MAC of a device that is already on the network
	 * read over SNMP from its IP (json/obtain_mac_address), and the device and
	 * interface a MAC is connected to, walked from the subnet's gateway
	 * (json/get_connected_to_device_and_iface). views/js/devices_add.php draws
	 * a reload icon for each and shows it once the fields the lookup needs are
	 * filled in (JS-05).
	 *
	 * The spec says where to ask and what to do with the answer:
	 *   'url'     - the endpoint
	 *   'params'  - request parameter => the form field it is read from
	 *   'targets' - a list of array('field', 'value', 'label'): which answer
	 *               key goes into which field, and which key carries its
	 *               label when the target is a searching dropdown
	 *   'title'   - the button's tooltip
	 *   'failure' - what to say when the endpoint says no
	 *
	 * Both endpoints answer with a `state` and, when it is not good, a
	 * `message`; the new frontend reports that instead of writing anything.
	 * The old frontend ignores this - its own script keeps doing the work.
	 *
	 * @chainable
	 * @param array $spec
	 * @return Form_Input
	 */
	public function fill_from(array $spec)
	{
		$this->data['fill_from'] = $spec;

		return $this;
	}

	/**
	 * Tucks this field behind a disclosure - shown only while another field
	 * says so, but part of the form either way.
	 *
	 * Not the same as visible_if: a field that visible_if has switched off
	 * does not apply, and is left out of the request as well. This one only
	 * says the field is out of the way. devices/add needs the difference -
	 * the legacy view keeps each interface row's name, comment, antenna,
	 * speed group and link details in dialogs behind a settings icon, while
	 * the save reads every one of those fields by row index whether anyone
	 * opened the dialog or not (JS-05).
	 *
	 * Same condition shape as visible_if.
	 *
	 * @chainable
	 * @param array $condition
	 * @return Form_Input
	 */
	public function reveal_if(array $condition)
	{
		$this->data['reveal_if'] = $condition;

		return $this;
	}

	/**
	 * Shows this field as a line of text saying what it holds, with a way to
	 * change it - for a field another one fills in, so that it is there to
	 * read but not in the way. The field opens by itself when it has an
	 * error, unless it is drawn `under` another one, where it never opens.
	 *
	 * devices/add says an interface's subnet under its IP address: the
	 * address alone decides it.
	 *
	 * The new frontend only; the field is posted and validated as any other.
	 *
	 * @chainable
	 * @param   array  `source` - the field this one is filled from,
	 *                 `under` - a field to draw this one under, as a line
	 *                 of text that never opens: its value follows from
	 *                 that field alone, and its errors are said there,
	 *                 `empty` - what to say while it holds nothing,
	 *                 `missing` - what to say when the source holds a
	 *                 complete IP address and this still holds nothing,
	 *                 `taken` - what to say when the lookup of the source
	 *                 (json/subnet_for_ip) answers the address is assigned
	 * @return  Form_Input
	 */
	public function summary(array $spec)
	{
		$this->data['summary'] = $spec;

		return $this;
	}

	/**
	 * Makes this field pick an interface together with its device, from a
	 * search over both - one field where the legacy forms have a device and
	 * then one of its interfaces.
	 *
	 * The field holds the interface; the device goes into `device_field`.
	 * A device that has no interface to pick offers to add one, through
	 * `add_url`, whose `:device` is that device. A change of any field in
	 * `reset_by` lets go of the pick, which was made for its old value, and
	 * switching off every field in `reload_by` runs `selection_effect` for
	 * the pick again.
	 *
	 * The new frontend only.
	 *
	 * @chainable
	 * @param   array  `url` - the search, answering as json/connection_options,
	 *                 `params` - request parameter => form field,
	 *                 `device_field`, `reset_by`, `reload_by`, `add_url`,
	 *                 `placeholder`,
	 *                 `placeholder_by` - `field` and `values`, value of that
	 *                 field => the placeholder it asks for,
	 *                 `selection_effect` - what a pick does next
	 * @return  Form_Input
	 */
	public function connection_picker(array $spec)
	{
		$this->data['connection_picker'] = $spec;

		return $this;
	}

	/**
	 * Puts this field under a heading of its own within its row - the
	 * fields of a row that share one are drawn together beneath it.
	 *
	 * An interface row of devices/add has its link apart from the rest.
	 * The new frontend only.
	 *
	 * @chainable
	 * @param   string  the heading
	 * @return  Form_Input
	 */
	public function subsection($title)
	{
		$this->data['subsection'] = $title;

		return $this;
	}

	/**
	 * Shows this field without letting it be changed while a condition
	 * holds - unlike enabled_if(), it is still posted and validated.
	 *
	 * devices/add posts the link of an interface it connects to, and the
	 * save writes it back into that link; the field is to be read, and
	 * changed only on purpose. The new frontend only.
	 *
	 * @chainable
	 * @param   array  a condition of the shape visible_if() takes
	 * @return  Form_Input
	 */
	public function readonly_if(array $condition)
	{
		$this->data['readonly_if'] = $condition;

		return $this;
	}

	/**
	 * Adds a button beside this field that opens a form for making the thing
	 * the field is about.
	 *
	 * It lived on Form_Dropdown, which is where it is nearly always used -
	 * "no such town yet, make one". It belongs to any field though: the
	 * payment calculator hangs "record this as paid in cash" off the amount,
	 * with the amount typed in carried into the address (JS-08).
	 *
	 * The arguments may name `:field` segments, filled in from the form's own
	 * fields; the button waits until each of them has a value.
	 *
	 * @chainable
	 * @param string $controller
	 * @param string $method     [optional]
	 * @param string $args       [optional]
	 * @return Form_Input
	 */
	public function add_button($controller = NULL, $method = 'add', $args = '')
	{
		if (empty($controller))
		{
			return $this;
		}

		$url = $controller . '/' . $method;

		if (!empty($args))
		{
			$url .= '/' . $args;
		}

		$controller_name = inflector::singular(inflector::humanize($controller));

		$this->data['add_button'] = $url;
		$this->data['add_button_title'] = __('Add ' . $controller_name);

		return $this;
	}

	/**
	 * Adds a button beside this field that opens the record it names.
	 *
	 * A notification's message dropdown has one next to its "add a message"
	 * button - "show me the one I just picked". The legacy view builds that
	 * link by hand and rebuilds it on every change
	 * (views/js/__pieces/notification_message.php, JS-09).
	 *
	 * The address is a template: `:name` segments are filled in from the
	 * form's own fields, and nothing happens while any of them is empty. The
	 * new frontend opens it in a tab of its own - a half-filled form is not
	 * something to navigate away from, which is why the legacy link is a
	 * popup window.
	 *
	 * @chainable
	 * @param string $url    e.g. 'messages/show/:message_id'
	 * @param string $title  [optional]
	 * @return Form_Input
	 */
	/**
	 * Puts a button beside this checkbox that trades this address section's
	 * fields with another one's.
	 *
	 * members/add and members/edit hold two addresses - where the member is
	 * connected, and where they live - and the one that was typed is
	 * regularly the other one. views/js/__pieces/members.php appends the
	 * button next to the domicile section's own checkbox and swaps every
	 * field of both through toggle_addresses(); the sections are built by the
	 * same create_address_point_form(), so naming the other prefix is enough
	 * to say which fields those are.
	 *
	 * @param array $spec  `prefix` of the section to trade with (the empty
	 *                     string for the unprefixed one), `label`, `title`
	 * @return Form_Input
	 */
	public function swap_with(array $spec)
	{
		$this->data['swap_with'] = $spec;

		return $this;
	}

	/**
	 * The earliest, and the latest, this date field may be.
	 *
	 * A bound is either a date of its own ('2026-09-13') or another field of
	 * the form (array('field' => 'from')), which is how a from/to pair keeps
	 * itself in order - views/js/members_fees_edit.php re-points the two
	 * datepickers at each other on every pick, so neither can cross the other
	 * (JS-17).
	 *
	 * @param string|array $date
	 * @return Form_Input
	 */
	public function min_date($date)
	{
		$this->data['min_date'] = $date;

		return $this;
	}

	/**
	 * @see Form_Input#min_date()
	 * @param string|array $date
	 * @return Form_Input
	 */
	public function max_date($date)
	{
		$this->data['max_date'] = $date;

		return $this;
	}

	public function show_button($url, $title = NULL)
	{
		$this->data['show_button'] = $url;
		$this->data['show_button_title'] = $title === NULL
				? __('Show') : $title;

		return $this;
	}

	/**
	 * Makes this field a running count of another one's text.
	 *
	 * A text message is sent in parts, and the person writing it wants to
	 * know how many. views/js/__pieces/sms_message_counter.php writes the
	 * sentence into a disabled input on every keystroke; declaring it means
	 * the sizes live in one place and the new frontend says the same thing
	 * (JS-09).
	 *
	 * @chainable
	 * @param string $field      the field whose text is counted
	 * @param integer $part_size how many characters fit in one part
	 * @param integer $max_parts how many parts a message may have
	 * @return Form_Input
	 */
	public function character_counter($field, $part_size, $max_parts)
	{
		$this->data['character_counter'] = array
		(
			'field'		=> $field,
			'part_size'	=> $part_size,
			'max_parts'	=> $max_parts
		);

		return $this;
	}

	/**
	 * Adds rules that apply only while another field has a given value.
	 *
	 * The declarative form of a pattern the legacy views hand-write in jQuery
	 * (JS-12): a whitelist needs its dates only while it is not permanent, a
	 * link needs its bitrate unless it is roaming, a password pair is required
	 * only when it is not generated. Declaring it here means one statement is
	 * enforced on both sides - validate() below applies the rules when the
	 * condition holds, and the new frontend reads the same declaration to
	 * decide what to check and where to draw the required marker.
	 *
	 * The condition has the same shape as visible_if(): a `field` plus one of
	 * `equals` / `value` / `in` / `not_equals` / `not_in` / `empty`, or
	 * `all` / `any` over a list of such conditions.
	 *
	 * Write a checkbox as `equals => 1` or `not_equals => 1`, never
	 * `equals => 0`: an unticked box is not posted at all, so this side sees
	 * an empty value where the frontend sees "0", and only comparing against
	 * 1 makes both read the condition the same way.
	 *
	 * The old frontend ignores this - its jQuery keeps doing the same thing -
	 * and html::attributes() skips array values, so nothing of it reaches the
	 * rendered HTML.
	 *
	 * @chainable
	 * @param   string  rules, separated by "|" the way rules() takes them
	 * @param   array   condition under which they apply
	 * @return  Form_Input
	 */
	public function rules_if($rules, array $condition)
	{
		if (!isset($this->data['rules_if']))
		{
			$this->data['rules_if'] = array();
		}

		$this->data['rules_if'][] = array_merge($condition, array
		(
			'rules' => explode('|', $rules)
		));

		return $this;
	}

	/**
	 * The rules of rules_if() whose condition currently holds.
	 *
	 * @return array
	 */
	protected function conditional_rules()
	{
		$rules = array();

		if (empty($this->data['rules_if']))
		{
			return $rules;
		}

		foreach ($this->data['rules_if'] as $entry)
		{
			if ($this->condition_holds($entry))
			{
				$rules = array_merge($rules, $entry['rules']);
			}
		}

		return $rules;
	}

	/**
	 * Evaluates one rules_if() condition against what was posted.
	 *
	 * Mirrors matchesFieldCondition() in the frontend's visibilityUtils.ts -
	 * the two have to agree, or a form passes on one side and fails on the
	 * other.
	 *
	 * @param   array  condition
	 * @return  boolean
	 */
	protected function condition_holds($condition)
	{
		if (isset($condition['all']) && is_array($condition['all']))
		{
			foreach ($condition['all'] as $sub)
			{
				if (!$this->condition_holds($sub))
				{
					return FALSE;
				}
			}

			return TRUE;
		}

		if (isset($condition['any']) && is_array($condition['any']))
		{
			foreach ($condition['any'] as $sub)
			{
				if ($this->condition_holds($sub))
				{
					return TRUE;
				}
			}

			return FALSE;
		}

		if (empty($condition['field']))
		{
			return TRUE;
		}

		$actual = self::condition_values($this->input_value($condition['field']));

		if (array_key_exists('empty', $condition))
		{
			$is_empty = count(array_diff($actual, array(''))) == 0;

			return $condition['empty'] ? $is_empty : !$is_empty;
		}

		foreach (array('equals', 'value', 'in') as $key)
		{
			if (array_key_exists($key, $condition))
			{
				return count(array_intersect(
						$actual, self::condition_values($condition[$key])
				)) > 0;
			}
		}

		foreach (array('not_equals', 'not_in') as $key)
		{
			if (array_key_exists($key, $condition))
			{
				return count(array_intersect(
						$actual, self::condition_values($condition[$key])
				)) == 0;
			}
		}

		return TRUE;
	}

	/**
	 * A condition's values as a flat array of strings, so that the two sides
	 * of a comparison are the same type whatever the caller wrote.
	 *
	 * @param   mixed  $value
	 * @return  array
	 */
	protected static function condition_values($value)
	{
		$values = is_array($value) ? $value : array($value);
		$out = array();

		foreach ($values as $item)
		{
			if ($item === NULL || $item === FALSE)
			{
				continue;
			}

			$out[] = (string) $item;
		}

		return $out;
	}

	/**
	 * Sets a form element that this element must match the value of.
	 *
	 * @chainable
	 * @param   object  another Forge input
	 * @return Form_Input 
	 */
	public function matches($input)
	{
		if (!in_array($input, $this->matches, TRUE))
		{
			$this->matches[] = $input;
		}

		return $this;
	}

	/**
	 * Sets a callback method as a rule for this input.
	 *
	 * @chainable
	 * @param   callback
	 * @return Form_Input 
	 */
	public function callback($callback)
	{
		if (!in_array($callback, $this->callbacks, TRUE))
		{
			$this->callbacks[] = $callback;
		}

		return $this;
	}

	/**
	 * Sets name
	 *
	 * @param mixed $val
	 * @return Form_Input 
	 */
	public function name($val = NULL)
	{
		if ($val === NULL)
		{
			return $this->data['name'];
		}
		else
		{
			$this->data['name'] = $val;
			return $this;
		}
	}

	/**
	 * Sets or returns the input label.
	 *
	 * @chainable
	 * @param   string   label to set
	 * @return Form_Input 
	 */
	public function label($val = NULL)
	{
		if ($val === NULL)
		{
			if (isset($this->data['name']) AND isset($this->data['label']))
			{
				return form::label($this->data['name'], $this->data['label']);
			}
			return FALSE;
		}
		else
		{
			if ($val === TRUE)
			{
				$this->data['label'] = utf8::ucwords(inflector::humanize($this->name));
			}
			else if (!preg_match('/<.*>/', $val))
			{
				$val = __($val);
				
				if (!($this instanceof Form_Checkbox) &&
					strstr($val, ':') === FALSE)
				{
					$val .= ':';
				}
				
				$this->data['label'] = $val;
			}
			else
			{
				$this->data['label'] = $val;
			}
			
			return $this;
		}
	}

	/**
	 * Sets help
	 *
	 * @param string $val
	 * @return Form_Input 
	 */
	public function help($val = NULL)
	{
		if ($val === NULL)
		{
			if (isset($this->data['help']))
				return $this->data['help'];
		}
		else
		{
			// is there any HTML tag in label?
			if (!preg_match('/<.*>/', $val))
			{ // no => than translate!
				
				$val = help::hint($val);
			}
			
			$this->data['help'] = $val;
			return $this;
		}
	}

	/**
	 * Sets script
	 *
	 * @param string $type
	 * @param string $val
	 * @return Form_Input 
	 */
	public function script($type, $val = NULL)
	{
		if ($val === NULL)
		{
			if (isset($this->data[$type]))
				return $this->data[$type];
		}
		else
		{
			$this->data[$type] = $val;
			return $this;
		}
	}

	/**
	 * Set or return the error message.
	 *
	 * @chainable
	 * @param   string  error message
	 * @return Form_Input 
	 */
	public function message($val = NULL)
	{
		if ($val === NULL)
		{
			if (isset($this->data['message']))
				return $this->data['message'];
		}
		else
		{
			$this->data['message'] = $val;
			return $this;
		}
	}

	/**
	 * Prepares this input for the JSON API - mirrors the frontend's ForgeItem
	 * TypeScript interface (frontend/components/_core/interfaces/forge.ts).
	 *
	 * @return array
	 */
	public function jsonSerialize(): mixed
	{
		$data = Forge::extract_help_from_label($this->data);

		if (!empty($data['help']))
		{
			$data['help_text'] = is_object($data['help']) ? $data['help'] : strip_tags($data['help']);
		}

		return array
		(
			'data' => $data,
			'rules' => array_values($this->rules),
			'matches' => array_map(function($input)
			{
				return is_object($input) ? $input->name : $input;
			}, $this->matches),
			// A callback named valid_* gave the legacy input a class of the
			// same name, and jQuery Validate checked it in the browser by it.
			'callbacks' => array_map(function($callback)
			{
				return is_array($callback) && isset($callback[1]) && is_string($callback[1])
					? $callback[1] : TRUE;
			}, $this->callbacks),
			'is_valid' => $this->is_valid,
			'errors' => array_keys($this->errors),
			'error_messages' => empty($this->errors) ? array() : $this->error_messages()
		);
	}

	/**
	 * Runs validation and returns the element HTML.
	 *
	 * @return  string
	 */
	public function html()
	{
		// sets input value to a value of GET parameter with same name (request #614)
		$value = Input::instance()->get($this->name());
		
		if(!empty($value))
			$this->value ($value);
		
		// Make sure validation runs
		$this->validate();

		return $this->html_element();
	}

	/**
	 * Returns the form input HTML.
	 *
	 * @return  string
	 */
	protected function html_element()
	{
		$data = $this->data;

		unset($data['label']);
		unset($data['message']);
		unset($data['help']);
		unset($data['autocomplete']);
		unset($data['phone']);

		// array with aliases of validation function
		$alias = array('numeric' => 'number');

		// convert to array
		$data['class'] = array($data['class']);

		foreach ($this->rules as $rule)
		{
			if ($rule == 'required')
				$data['class'][] = 'required';
			else if (substr($rule, 0, 6) == 'valid_')
			{
				$arr = explode('_', $rule);
				array_shift($arr);
				$rule = implode('_', $arr);

				$rule = (isset($alias[$rule])) ? $alias[$rule] : $rule;

				$data['class'][] = $rule;
			}
			else
			{
				if (preg_match("/length\[([0-9]+),([0-9]+)\]/", $rule, $matches))
				{
					$data['minlength'] = $matches[1];
					$data['maxlength'] = $matches[2];
				}
			}
		}

		foreach ($this->callbacks as $callback)
		{
			$callback = $callback[1];
			if (substr($callback, 0, 6) == 'valid_')
			{
				$arr = explode('_', $callback);
				array_shift($arr);
				$callback = implode('_', $arr);

				$callback = (isset($alias[$callback])) ? $alias[$callback] : $callback;

				$data['class'][] = $callback;
			}
		}

		$data['class'] = implode(' ', $data['class']);

		return form::input($data);
	}

	/**
	 * Replace, remove, or append rules.
	 *
	 * @param   array   rules to change
	 * @param   string  action to use: replace, remove, append
	 */
	protected function add_rules(array $rules, $action)
	{
		if ($action === '=')
		{
			// Just replace the rules
			$this->rules = $rules;
			return;
		}

		foreach ($rules as $rule)
		{
			if ($action === '-')
			{
				if (($key = array_search($rule, $this->rules)) !== FALSE)
				{
					// Remove the rule
					unset($this->rules[$key]);
				}
			}
			else
			{
				if (!in_array($rule, $this->rules))
				{
					if ($action == '+')
					{
						array_unshift($this->rules, $rule);
					}
					else
					{
						$this->rules[] = $rule;
					}
				}
			}
		}
	}

	/**
	 * Add an error to the input.
	 *
	 * @chainable
	 * @return object
	 */
	public function add_error($key, $val)
	{
		if (!isset($this->errors[$key]))
		{
			$this->errors[$key] = $val;
		}

		return $this;
	}

	/**
	 * Set or return the error messages.
	 *
	 * @chainable
	 * @param   string|array  failed validation function, or an array of messages
	 * @param   string        error message
	 * @return  object|array
	 */
	public function error_messages($func = NULL, $message = NULL)
	{
		// Set custom error messages
		if (!empty($func))
		{
			if (is_array($func))
			{
				// Replace all
				$this->error_messages = $func;
			}
			else
			{
				if (empty($message))
				{
					// Single error, replaces all others
					$this->error_messages = $func;
				}
				else
				{
					// Add custom error
					$this->error_messages[$func] = $message;
				}
			}
			return $this;
		}

		// Make sure validation runs
		is_null($this->is_valid) and $this->validate();

		// Return single error
		if (!is_array($this->error_messages) AND !empty($this->errors))
			return array($this->error_messages);

		$messages = array();
		foreach ($this->errors as $func => $args)
		{
			if (is_string($args))
			{
				$error = $args;
			}
			else
			{
				// Force args to be an array
				$args = is_array($args) ? $args : array();

				// Add the label or name to the beginning of the args
				array_unshift($args, $this->label ? utf8::strtolower($this->label) : $this->name);

				if (isset($this->error_messages[$func]))
				{
					// Use custom error message
					$error = vsprintf($this->error_messages[$func], $args);
				}
				else
				{
					// Get the proper i18n entry, very hacky but it works
					switch ($func)
					{
						case 'valid_url':
						case 'valid_email':
						case 'valid_emails':
						case 'valid_ip':
							// Fetch an i18n error message
							$error = Kohana::lang('validation.' . $func, $args);
							break;
						case 'valid_suffix':
							$error = Kohana::lang('validation.valid_suffix', $args);
							break;
						case substr($func, 0, 6) === 'valid_':
							// Strip 'valid_' from func name
							$func = (substr($func, 0, 6) === 'valid_') ? substr($func, 6) : $func;
						case 'alpha':
						case 'alpha_dash':
						case 'digit':
						case 'numeric':
							// i18n strings have to be inserted into valid_type
							$args[] = Kohana::lang('validation.' . $func);
							$error = Kohana::lang('validation.valid_type', $args);
							break;
						default:
							$error = Kohana::lang('validation.' . $func, $args);
					}
				}
			}

			// Add error to list
			$messages[] = $error;
		}

		return $messages;
	}

	/**
	 * Get the global input value.
	 *
	 * @return  string|bool
	 */
	protected function input_value()
	{
		static $input, $method;

		if ($input === NULL)
		{
			// Load the Input library
			$input = new Input;
		}

		// Fetch the method for this object
		$method = $this->method;
		
		if (func_num_args() > 0)
		{
			$name = func_get_arg(0);

			if (preg_match("/^([^\[]+)(\[([0-9]*)\])+$/", $name, $matches))
			{
				$name = $matches[1];
				
				if ($matches[3] == '')
					return $input->$method($name);
				
				$value = $input->$method($name);
				return (isset($value[$matches[3]])) ? $value[$matches[3]] : '';
			}
			
			return $input->$method($name);
		}
		else
			return $input->$method();
	}

	/**
	 * Load the value of the input, if form data is present.
	 *
	 * @return  void
	 */
	protected function load_value()
	{	
		if (is_bool($this->is_valid))		
			return;

		if ($name = $this->name)
		{
			// Load POSTed value, but only for named inputs
			$this->data['value'] = $this->input_value($name);
		}

		if (is_string($this->data['value']))
		{
			// Trim string values
			$this->data['value'] = text::trim($this->data['value']);
		}
	}

	/**
	 * Validate this input based on the set rules.
	 *
	 * @return  bool
	 */
	public function validate()
	{
		// Validation has already run
		if (is_bool($this->is_valid))
			return $this->is_valid;
		
		// No data to validate
		if ($this->input_value() == FALSE)
			return $this->is_valid = FALSE;

		// Load the submitted value
		$this->load_value();

		// Rules that apply only under a condition on another field
		// (rules_if), evaluated against what was actually posted.
		$rules = array_merge($this->rules, $this->conditional_rules());

		// No rules to validate
		if (count($rules) == 0 AND count($this->matches) == 0 AND count($this->callbacks) == 0)
			return $this->is_valid = TRUE;

		if (!empty($rules))
		{
			foreach ($rules as &$rule)
			{
				if (($offset = strpos($rule, '[')) !== FALSE)
				{
					// Get the args
					$args = preg_split('/, ?/', text::trim(substr($rule, $offset), '[]'));

					// Remove the args from the rule
					$rule = substr($rule, 0, $offset);
				}

				if (substr($rule, 0, 6) === 'valid_' AND method_exists('valid', substr($rule, 6)))
				{
					$func = substr($rule, 6);

					if ($this->value != '' AND !valid::$func($this->value))
					{
						$this->errors[$rule] = TRUE;
					}
				}
				elseif (method_exists($this, 'rule_' . $rule))
				{
					// The rule function is always prefixed with rule_
					$rule = 'rule_' . $rule;

					if (isset($args))
					{
						// Manually call up to 2 args for speed
						switch (count($args))
						{
							case 1:
								$this->$rule($args[0]);
								break;
							case 2:
								$this->$rule($args[0], $args[1]);
								break;
							default:
								call_user_func_array(array($this, $rule), $args);
								break;
						}
					}
					else
					{
						// Just call the rule
						$this->$rule();
					}

					// Prevent args from being re-used
					unset($args);
				}
				else
				{
					throw new KO7_Exception('validation.invalid_rule', $rule);
				}

				// Stop when an error occurs
				if (!empty($this->errors))
					break;
			}
		}

		if (!empty($this->matches))
		{
			foreach ($this->matches as $input)
			{
				if ($this->value != $input->value)
				{
					// Field does not match
					$this->errors['matches'] = array($input->name);
					break;
				}
			}
		}

		if (!empty($this->callbacks))
		{
			foreach ($this->callbacks as $callback)
			{
				call_user_func($callback, $this);

				// Stop when an error occurs
				if (!empty($this->errors))
					break;
			}
		}

		// If there are errors, validation failed
		return $this->is_valid = empty($this->errors);
	}

	/**
	 * Check if value is GPS coordinate if it is not empty
	 * 
	 * @author Ondřej Fibich
	 */
	protected function rule_gps()
	{
		if ($this->value)
		{
			if (preg_match("/^[0-9]+\.[0-9]+$/", strval($this->value)) == 0)
			{
				if (!gps::is_valid_degrees_coordinate(strval($this->value)))
				{
					$this->errors['gps'] = TRUE;
				}
			}
		}
	}

	/**
	 * Check if value is pregex if it is not empty
	 * 
	 * @author Ondřej Fibich
	 */
	protected function rule_preg_regex()
	{
		if ($this->value)
		{
			if (@preg_match($this->value, '') === FALSE)
			{
				$this->errors['preg_regex'] = TRUE;
			}
		}
	}

	/**
	 * Validate required.
	 */
	protected function rule_required()
	{
		if ($this->value == FALSE)
		{
			$this->errors['required'] = TRUE;
		}
	}

	/**
	 * Validate required that works for zero number.
	 */
	protected function rule_required_with_zero()
	{
		if ($this->value == FALSE && $this->value !== '0')
		{
			$this->errors['required'] = TRUE;
		}
	}

	/**
	 * Validate length.
	 */
	protected function rule_length($min, $max = NULL)
	{
		// Get the length, return if zero
		if (($length = strlen((string)$this->value)) === 0)
			return;

		if ($max == NULL)
		{
			if ($length != $min)
			{
				$this->errors['exact_length'] = array($min);
			}
		}
		else
		{
			if ($length < $min)
			{
				$this->errors['min_length'] = array($min);
			}
			elseif ($length > $max)
			{
				$this->errors['max_length'] = array($max);
			}
		}
	}

}

// End Form Input
