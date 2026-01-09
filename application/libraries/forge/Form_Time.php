<?php defined('SYSPATH') or die('No direct script access.');
/**
 * FORGE dateselect input library.
 *
 * @package    Forge
 * @author     Jakub Juračka
 * 
 * 
 * @method Form_Time label(string $label)
 * @method Form_Time rules(string $rules)
 * @method Form_Time class(string $class)
 * @method Form_Time months(int $month)
 * @method Form_Time days(int $day)
 * @method Form_Time years(int $year)
 * @method Form_Time hours(int $hour)
 * @method Form_Time minutes(int $minute)
 */
class Form_Time extends Form_Input {

	protected $data = array
	(
		'name'  => '',
		'class' => 'datetime',
	);

	protected $protect = array('type');

	// Precision for the parts, you can use @ to insert a literal @ symbol
	protected $parts = array
	(
		'hour'    => array(),
		'minute'  => array(),
		'second'  => array()
	);

	protected $parent_form = NULL;
        
	public function __construct($name)
	{
		// Set name
		$this->data['name'] = $name;

		// Default to the current time
		$this->data['value'] = '00:00';
	}

	public function __call($method, $args)
	{
		if (isset($this->parts[substr($method, 0, -1)]))
		{
			// Set options for date generation
			$this->parts[substr($method, 0, -1)] = $args;
			
			// Add rule
			
			$this->rules('time_interval');
			
			return $this;
		}

		return parent::__call($method, $args);
	}

	public function html_element()
	{
		// Import base data
		$data = $this->data;

		// No labels or values
		unset($data['label']);

		// count date limit
		$maxTime = '';
		$minTime = '';
		
		foreach($this->parts as $type => $val)
		{
			if (empty($val))
			{
				continue;
			}
			
			if ($type == 'hour')
			{
				$minTime .= '-'. intval($val[0]).'H ';
				
				if (count($val) > 1)
				{
					$maxTime .= '+'.intval($val[1]).'H ';
				}
			}
			else if ($type == 'minute')
			{
				$minTime .= '-'. intval($val[0])."i ";
				
				if (count($val) > 1)
				{
					$maxTime .= '+'.intval($val[1])."i ";
				}
			}
		}
                
		$input_data = $data;
		$input_data['name'] = text::trim($data['name']);
		$input_data['value'] = ($data['value'] ? (is_numeric($data['value']) ? date('H:i', $data['value']) : date('H:i', strtotime($data['value']))) : '');
		$input_data['class'] = 'time';
		$input_data['type'] = 'time';
		$input_data['step'] = '900';
		$input_data['minTime'] = text::trim($minTime);
		$input_data['maxTime'] = text::trim($maxTime);
		
		$input_time = form::input($input_data);
                
		return $input_time;
	}
	
	public function rule_time_interval()
	{
		// timestamp
		$ts = $this->data['value'];
		
		// min hour
		if (empty($this->parts['hour']))
		{
			$min_h = 0;
		}
		else
		{
			$min_h = $this->parts['hour'][0];
		}
		
		// min minute
		if (empty($this->parts['minute']))
		{
			$min_minute = 0;
		}
		else
		{
			$min_minute = $this->parts['minute'][0];
		}
		
		// max hour
		if (count($this->parts['hour']) == 2)
		{
			$max_h = $this->parts['hour'][1];
			$max_set = TRUE;
		}
		else
		{
			$max_h = 0;
		}
		
		// max minute
		if (count($this->parts['minute']) == 2)
		{
			$max_minute = $this->parts['minute'][1];
			$max_set = TRUE;
		}
		else
		{
			$max_minute = 0;
		}
		
		// get min, max timestamps
		$min_ts = mktime($min_h, $min_minute);
				
		// check if given date is in interval
		if ($ts && $ts < $min_ts)
		{
			$this->errors['date_interval'] = TRUE;
		}
		
		// max interval set
		if (isset($max_set) && $max_set)
		{
			$max_ts = mktime($max_h, $max_minute);
			
			if ($ts && $ts > $max_ts)
			{
				$this->errors['date_interval'] = TRUE;
			}
		}
		
		if (!$ts)
		{
			$this->data['value'] = 0;
		}
	}
        

	protected function load_value()
	{
		if (is_bool($this->valid))
			return;

		$time = $this->input_value($this->name);
		
		$this->data['value'] = strval($time);
	}

} // End Form Datetime