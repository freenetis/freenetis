<?php defined('SYSPATH') or die('No direct script access.');
/**
 * FORGE dateselect input library.
 *
 * @package    Forge
 * @author     Jakub Juračka - done according Form_Date
 * 
 * 
 * @method Form_Datetime label(string $label)
 * @method Form_Datetime rules(string $rules)
 * @method Form_Datetime class(string $class)
 * @method Form_Datetime months(int $month)
 * @method Form_Datetime days(int $day)
 * @method Form_Datetime years(int $year)
 * @method Form_Datetime hours(int $hour)
 * @method Form_Datetime minutes(int $minute)
 */
class Form_Datetime extends Form_Input {

	public $data = array
	(
		'name'  => '',
		'class' => 'datetime',
	);

	protected $protect = array('type');

	// Precision for the parts, you can use @ to insert a literal @ symbol
	protected $parts = array
	(
		'day'     => array(),
		'month'   => array(),
		'year'    => array(),
		'hour'    => array(),
		'minute'  => array(),
	);

	protected $parent_form = NULL;
        
	public function __construct($name)
	{
		// Set name
		$this->data['name'] = text::rtrim($name, "[]") . "[]";

		// Default to the current time
		$this->data['value'] = time();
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

	/**
	 * Gives the new frontend the bounds the legacy datepicker keeps to.
	 *
	 * @return mixed
	 */
	public function jsonSerialize(): mixed
	{
		$json = parent::jsonSerialize();

		foreach (Form_Date::relative_bounds($this->parts) as $key => $date)
		{
			if ($date !== NULL && !isset($json['data'][$key]))
			{
				$json['data'][$key] = $date;
			}
		}

		return $json;
	}

	public function html_element()
	{
		// Import base data
		$data = $this->data;

		// No labels or values
		unset($data['label']);

		// count date limit
		$maxDate = '';
		$minDate = '';
		$maxTime = '';
		$minTime = '';
		
		foreach($this->parts as $type => $val)
		{
			if (empty($val))
			{
				continue;
			}
			
			if ($type == 'year')
			{
				$minDate .= '-'.(intval(date('Y')) - intval($val[0])).'Y ';
				
				if (count($val) > 1)
				{
					$diff = intval($val[1]) - intval(date('Y'));
					
					$maxDate .= '+'.$diff.'Y ';
				}
			}
			else if ($type == 'month')
			{
				$minDate .= '-'.(intval(date('m')) - intval($val[0])).'m ';
				
				if (count($val) > 1)
				{
					$diff = intval($val[1]) - intval(date('m'));
					
					$maxDate .= '+'.$diff.'m ';
				}
			}
			else if ($type == 'day')
			{
				$minDate .= '-'.(intval(date('d')) - intval($val[0])).'d ';
				
				if (count($val) > 1)
				{
					$diff = intval($val[1]) - intval(date('d'));
					
					$maxDate .= '+'.$diff.'d ';
				}
			}
			else if ($type == 'hour')
			{
					$minTime .= '-'.intval($val[0]).'H ';
				
				if (count($val) > 1)
				{
					$diff = intval($val[1]) - intval(date('H'));
                                    
					$maxTime .= '+'.intval($val[1]).'H ';
				}
			}
			else if ($type == 'minute')
			{
				$minTime .= '-'.intval($val[0])."i ";
				
				if (count($val) > 1)
				{
					$diff = intval($val[1]) - intval(date('i'));
                                    
					$maxTime .= '-'.intval($val[1])."i ";
				}
			}
		}

		// convert timestamp to readable format
		$date_input_data = $data;
		$date_input_data['id'] = rtrim($data['name'], "[]").'_date';
		$date_input_data['value'] = ($data['value'] ? (is_numeric($data['value']) ? date('Y-m-d', $data['value']) : date('Y-m-d', strtotime($data['value']))) : '');
		$date_input_data['class'] = 'date ' . rtrim($data['name'], "[]");;
		$date_input_data['minDate'] = text::trim($minDate);
		$date_input_data['maxDate'] = text::trim($maxDate);
                
		$time_input_data = $data;
		$time_input_data['id'] = rtrim($data['name'], "[]").'_time';
		$time_input_data['name'] = text::trim($data['name']);
		$time_input_data['value'] = ($data['value'] ? (is_numeric($data['value']) ? date('H:i', $data['value']) : date('H:i', strtotime($data['value']))) : '');
		$time_input_data['class'] = 'time ' . rtrim($data['name'], "[]");
		$time_input_data['type'] = 'time';
		$time_input_data['step'] = '900';
		$time_input_data['minTime'] = text::trim($minTime);
		$time_input_data['maxTime'] = text::trim($maxTime);

		$input_date = form::input($date_input_data);
		$input_time = form::input($time_input_data);
                
		return $input_date . $input_time;
	}
	
	public function rule_time_interval()
	{
		// timestamp
		$ts = $this->data['value'];
		
		// get min date
		// min year
		if (empty($this->parts['year']))
		{
			$min_y = date('Y');
		}
		else
		{
			$min_y = $this->parts['year'][0];
		}
		
		// min month
		if (empty($this->parts['month']))
		{
			$min_m = date('m');
		}
		else
		{
			$min_m = $this->parts['month'][0];
		}
		
		// min day
		if (empty($this->parts['day']))
		{
			$min_d = date('d');
		}
		else
		{
			$min_d = $this->parts['day'][0];
		}
		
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
		
		
		
		// get max date
		// max year
		if (count($this->parts['year']) == 2)
		{
			$max_y = $this->parts['year'][1];
			$max_set = TRUE;
		}
		else
		{
			$max_y = date('Y');
		}
		
		// max month
		if (count($this->parts['month']) == 2)
		{
			$max_m = $this->parts['month'][1];
			$max_set = TRUE;
		}
		else
		{
			$max_m = date('m');
		}
		
		// max day
		if (count($this->parts['day']) == 2)
		{
			$max_d = $this->parts['day'][1];
			$max_set = TRUE;
		}
		else
		{
			$max_d = date('d');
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
		$min_ts = mktime($min_h, $min_minute, 0, $min_m, $min_d, $min_y);
				
		// check if given date is in interval
		if ($ts && $ts < $min_ts)
		{
			$this->errors['date_interval'] = TRUE;
		}
		
		// max interval set
		if (isset($max_set) && $max_set)
		{
			$max_ts = mktime($max_h, $max_minute, 0, $max_m, $max_d, $max_y);
			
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

		// Posted value is absent entirely (not just empty) when this field
		// was hidden by the frontend's own visible_if-driven logic and
		// therefore left out of the request - the legacy HTML form always
		// submits both parts (only CSS-hidden), so this never came up before.
		$input = $this->input_value($this->name);
		$date = is_array($input) ? ($input[0] ?? '') : '';
		$time = is_array($input) ? ($input[1] ?? '') : '';

		$this->data['value'] = ($date !== '' || $time !== '') ? strtotime(trim($date . ' ' . $time)) : 0;
	}

} // End Form Datetime
