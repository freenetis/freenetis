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
 * Helper for callback of Grid used at controllers.
 * 
 * @author Jiri Svitak
 */
class callback
{
	/************** Callbacks for global use **********************************/
	
	
	/**
	 * Defines, which callbacks will be called directly on backend server
	 * - Typically callbacks, which need to work with backend data
	 * 
	 * @return bool
	 */
	public static function is_backend_callback($callback)
	{
		// Array-style [instance/class, method] callables (e.g. a Grid field
		// registered via ->callback(array($this, 'method'))) can't be
		// described by a bare string name - always evaluate these on the
		// backend, matching their pre-JSON-API behavior (they were always
		// server-rendered before the JSON API existed).
		if (is_array($callback))
		{
			return TRUE;
		}

		$callback = preg_replace('/^callback::/', '', $callback);

		return in_array($callback, array
		(
			'address_point',
			'member_type_field',
			'round',
			'ticket_type_field',
			'dns_zone_link_field',
			'dns_zone_records_field',
			'fees_name_field',
			'sms_type_field',
			'sms_state_field',
			'votes_of_voter',
			'member_approve_avaiable',
			// These three cannot be said as a row plus a name. phone_number_field
			// and phone_private_checkbox read the session's member and two
			// controller-level caches to decide what a number even is, and
			// phone_private_checkbox renders a form input besides;
			// device_active_links queries a table per row and fills a URL
			// pattern from the device. The frontend has none of that, so the
			// backend keeps rendering them.
			'phone_number_field',
			'phone_private_checkbox',
			'device_active_links',
			// Renders the cell's own form control, and decides its value from
			// the message being sent, the big-debtor boundary and the member's
			// balance - none of which travels with the row.
			'notification_form_field'
		));
	}
	
	/**
	 * Callback function to print boolean as word (yes or no)
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function boolean($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		if ($item->$name)
		{
			return __('Yes');
		}
		else
		{
			return __('No');
		}
	}
	
	/**
	 * Callback for axodoc
	 *
	 * @author David Raška
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function axodoc($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('section_value', 'value')))
			return;
		
		return '<a href="'.AXODOC_URL.'?axo='.urlencode($item->section_value).'/'.
			$item->value.'" target="_blank" class="action_field_icon" title="'.
			__('Show pages where is this AXO (access right) used.').'">'.
			html::image(array
			(
				'width' => '14',
				'height' => '14',
				'alt' => __('Show pages where is this AXO (access right) used.'),
				'src' => url::base().'/media/images/icons/grid_action/axodoc.png'
				
			)).'</a>';
	}
	
	/**
	 * Callback for date
	 *
	 * @author Ondrej Fibich
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function date($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		return date('j.n. Y', strtotime($item->$name));
	}

	/**
	 * Callback function to show datetime in human format
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function datetime($item, $name, $args = [])
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;

		$dt = $item->$name;
		if(in_array('user_friendly', $args) && $dt)
			return "<div class='tooltip center'>" . date::user_friendly_datetime($dt) . '<span>' .  date::pretty($dt).' '.date::pretty_time($dt) . '</span>' . '</div>';
		else
			return date::pretty($dt).' '.date::pretty_time($dt);

	}

	/**
	 * Callback function to show date range in human format
	 * 
	 * @author Jakub Juracka
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function date_range(Object $item, string $name, array $args)
	{
		$from = $item->$name;

		$t = $args[0];
		$to = $item->$t;

		if(!$from && $to)
		{
			return __('To') . ': ' . date::pretty($to);
		}
		else if($from && !$to)
		{
			return __('From') . ': ' . date::pretty($from);
		}
		else if($from && $to)
		{
			return __('From') . ': ' . date::pretty($from) . ' <br/> ' . ucfirst(__('Until')) . ': ' . date::pretty($to);
		}
	}
	
	/**
	 * Returns diff between field and current time
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name
	 * @param type $args
	 * @return string
	 */
	public static function datetime_diff($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		// return in array ('y' => years, 'm' => months, etc.)
		$interval = date::interval(date('Y-m-d H:i:s'), $item->$name);
		
		// don't print days
		unset($interval['days']);
		
		$units = array
		(
				'y' => 'year',
				'm' => 'month',
				'd' => 'day',
				'h' => 'hour',
				'i' => 'minute',
				's' => 'second'
		);
		
		// short output?
		$short = (isset($args[0]) && $args[0] == 'short');
					
		$pieces = array();
		foreach ($interval as $unit => $val)
		{
			// do not work with empty values (fixes #412)
			if (empty($val))
			{
				continue;
			}
			
			// make plural (if needed) and translate
			$unit = strtolower(__($units[$unit]. (($val > 1) ? 's' : '')) ?? "");

			// create short output (if needed)
			if ($short)
				$unit = substr($unit ?? "",0,1);
			
			$pieces[] = $val.' '.$unit;
		}
		
		// return result
		return implode(', ', array_slice($pieces, 0, 3));
	}
	
	/**
	* Callback field for filesize
	*
	* @author Jan Dubina
	* @param object $item
	* @param string $name
	* @return string
	*/
	public static function filesize_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		return network::size2($item->$name);
	}

	/**
	* Callback field for file category
	*
	* @author Filip Miškařík
	* @param object $item
	* @param string $name
	* @return string
	*/
	public static function file_category($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		$file_cat_model = new File_category_Model();

		return $file_cat_model->get_enum_type($item->$name);
	}
	
	/**
	* Callback field for hash
	*
	* @author Jan Dubina
	* @param object $item
	* @param string $name
	* @return string
	*/
	public static function hash_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
		    return;
	
		return bin2hex($item->$name);
	}

	/**
	 * Callback for display GPS
	 * 
	 * @author Ondřej Fibich
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function gps_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
	    return gps::degrees_from_str($item->$name, true);
	}
	
	/**
	 * Callback for limited text, text over 50 character is stripped and added to title.
	 *
	 * @author Ondrej Fibich
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function limited_text($item, $name, $args=array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		$text = strip_tags($item->$name ?? "");

		$limit = isset($args['limit']) ? $args['limit'] : 50;
		
		if (mb_strlen($text) > $limit)
		{
			// Prevent having too long tooltips
			// decoded to not cut entities in half, so escape it again
			$title = html::specialchars(text::limit_chars(htmlspecialchars_decode($text), 450));
			$text = html::specialchars(text::limit_chars(htmlspecialchars_decode($text), $limit));
			
			return '<div class="tooltip">' . $text . '<span class="big">'.$title.'</span></div>';
		}
		else
		{
			return $text;
		}
	}
	
	/**
	 * Callback for making anchor to detail of ticket email communication
	 *
	 * @author Jakub Juracka
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function email_communication($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		if($item->$name)
		{
			return html::anchor(url_lang::base() . 'email/show_communication/' . $item->$name, __("Show e-mail communication"));
		}
		else
		{
			return __('Not exists.');
		}
	}
	
	/**
	
	 * Callback for money, gets price from property with name given by args.
	 *
	 * @author Ondrej Fibich, Honza Dubina
	 * @param object $item
	 * @param string $name
	 * @param array $args	
	 *						no_transfer - do not print link to transfer
	 *						round - custom rounding according to rounding type property
	 *						print_zero - prints zero price with correct formating  
	 * @return string
	 */
	public static function money($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		if (in_array('print_zero', $args))
		{
			
			if (is_null($item->$name))
				return; // NULL value
		}
		else
		{
			if (empty($item->$name))
				return; // 0 value
			
		}


		$price = $item->$name;
		
		// has rounding type?
		
		/*if (property_exists($item, 'rounding_type') && 
						in_array('round', $args))
		{
			$price = Invoices_Controller::round_price($price, $item->rounding_type);
		}
		else
		{*/
			$price = round($price ?? 0, 2);
		//}
		
		$price = number_format($price ?? 0, 2, ',', ' ') . ' ';
		$price = str_replace(' ', '&nbsp;', $price ?? "");
		
		// has currency?
		if (test::object_has_attribute($item, 'currency'))
		{
			$price .= __($item->currency);
		}
		// default currency
		else
		{
			$price .= __(Settings::get('currency'));
		}
		
		// has transfer?
		if (Settings::get('finance_enabled') && 
				test::object_has_attribute($item, 'transfer_id') && $item->transfer_id &&
				!in_array('no_transfer', $args))
		{
			return html::anchor('transfers/show/' . $item->transfer_id, $price);
		}
		// just price
		else
		{
			return $price;
		}
	}
	
	/**
	 * Prints value only if it is not empty, else prints dash (or given string)
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name
	 * @param type $args 
	 * @return string
	 */
	public static function not_empty($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		if ($item->$name === NULL)
		{
			return (isset($args[0])) ? $args[0] : '-';
		}
		else
			return $item->$name;
	}
	
	/**
	 * Callback for percents.
	 * 
	 * @author Ondrej Fibich
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function percent($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		return $item->$name.'%';
	}
	
	/**
	 * Callback for percents.
	 * 
	 * @author Jan Dubina
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function percent2($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		return ($item->$name * 100) .'%';
	}
	
	/**
	 * Round value by first argument. If first argument is lower than 0,
	 * value is rouded right from decimal point, left otherwise.
	 * 
	 * @author Ondrej Fibich
	 * @param object $item
	 * @param name $name
	 * @param array $args 
	 * @return string
	 */
	public static function round($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		$precision = isset($args[0]) ? intval($args[0]) : 2; 

		if($item->$name === NULL)
		{
			return "";
		}

		return round($item->$name, $precision);
	}
	
	/**
	 * Callback function to print count with title (column of thew title is
	 * stored in args)
	 * 
	 * @param object $item
	 * @param string $name 
	 * @param array $args
	 * @return string
	 */
	public static function count_field($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		$title = @$args[0];
		if (!empty($title) && test::object_has_attribute($item, $title))
			return '<span class="help" title="' . $item->$title . '">' . $item->$name . "</span>";
		else
			return $item->$name;
	}
	
	/************** Callbacks for using in special ocations *******************/
	
	/**
	 * Callback function to print ACOs count with their preview of values
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function aco_count_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'aco_count'))
			return;
		
		if ($item->aco_count && test::object_has_attribute($item, 'aco_names'))
		{
			return "<span class='help' title='$item->aco_names'>$item->aco_count</span>";
		}
		else
			return $item->aco_count;
	}
	
	/**
	 * Callback function to print ACOs value
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function aco_value_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'value'))
			return;
		
		return Aco_Model::get_action($item->value);
	}
	
	/**
	 * Callback to draw active/inactive image in grid field
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function active_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		$color = 'red';
		$state = 'Yes';
		
		if (!$item->$name)
		{
			$state = 'No';
			$color = 'green';
		}
		
		return '<span style="color: '.$color.'">'.__(''.$state).'</span>';
	}

	/**
	 * Callback to draw autobackup state
	 * 
	 * @author Jakub Juracka
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function autobackup_type_state($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'autobackup_state'))
			return;

		$dev_model = new Device_Model();
		$state = $dev_model->get_enum_autobackup_state($item->autobackup_state);

		if(!$item->$name)
		{
			return '<span style="color: red">'.__('Inactive').'</span>';
		}
		else if($item->autobackup_state == $dev_model::AB_ERROR)
		{
			return '<span style="color: orange">'.__('Inactive'). " - " . __('Error occured') .'</span>';
		}
		else
		{
			return '<span style="color: green">'.__('Active').'</span>' . ($item->autobackup_state != $dev_model::AB_OK ? " - $state" : '');
		}
	}
	
	/**
	 * Callback for type field
	 * 
	 * @author Ondřej Fibich
	 * @staticvar string $enum_type_model
	 * @param Contact_Model $item
	 * @param string $name
	 * @return string
	 */
	public static function additional_contacts_type_callback($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'type'))
			return;
		
	    static $enum_type_model = NULL;

	    if ($enum_type_model == NULL)
	    {
			$enum_type_model = new Enum_type_Model();
	    }

	    $value = $enum_type_model->get_value($item->type);
		
		if ($item->type == Contact_Model::TYPE_EMAIL && test::object_has_attributes($item, array('id', 'user_id')))
		{
			$contact_model = new Contact_Model($item->id);
			
			if ($contact_model->is_user_redirected_email($item->user_id))
			{
				$value .= ' ' . html::image(array
				(
					'src'	=> '/media/images/icons/mail-forward.png',
					'title'	=> __('Your inner mail is redirected to this e-mail box'),
				));
			}
		}
		
		return $value;
	}

	/**
	 * Callback function to print type of members address points
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function address_point_member_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'type'))
			return;
		
		switch ($item->type)
		{
			// it's domicile of member
			case 1:
				return __('Domicile'). ' '
					. help::hint('address_point_member_domicile');
				break;
			// it's only connecting place of member, he has domicile on another address point
			case 2:
				return __('Connecting place'). ' '
					. help::hint('address_point_member_connecting_place');
				break;
		}
	}

	/**
	 * Callback function to print address point detail
	 *
	 * @author Jakub Juračka
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function address_point($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;

		return html::anchor('address_points/show/' . $item->address_point_id, $item->address_point);
	}

	/**
	 * Callback for amount field in transfers of account
	 * 
	 * @author Jiri Svitak
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function amount_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'amount'))
			return;
		
		if ($item->amount > 0)
		{
			return  '<span style="color:green">'
				. number_format((float)$item->amount, 2, ',', ' ')
				. '</span>';
		}
		else if ($item->amount < 0)
		{
			return  '<span style="color:red">'
				. number_format((float)$item->amount, 2, ',', ' ')
				. '</span>';
		}
		else
		{
			return $item->amount;
		}
	}

	/**
	 * @author David Raska
	 * @param $item
	 * @param $name
	 * @return string
	 */
	public static function amount_after_transfer_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'subtotal'))
			return;
		
		if ($item->subtotal > 0)
		{
			return  '<span style="color:green">'
				. number_format((float)$item->subtotal, 2, ',', ' ')
				. '</span>';
		}
		else if ($item->subtotal < 0)
		{
			return  '<span style="color:red">'
				. number_format((float)$item->subtotal, 2, ',', ' ')
				. '</span>';
		}
		else
		{
			return $item->subtotal;
		}
	}
	
	/**
	 * API account log type callback - simply prints name of type.
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function api_account_log_type($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		return Api_account_log_Model::get_type_name($item->{$name});
	}

	/**
	 * Callback function to print ARO groups count with their preview of values
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function aro_groups_count_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'aro_groups_count'))
			return;
		
		if ($item->aro_groups_count && test::object_has_attribute($item, 'aro_groups_names'))
			return "<span class='help' title='$item->aro_groups_names'>$item->aro_groups_count</span>";
		else
			return $item->aro_groups_count;
	}
	
	/**
	 * Callback function to print ARO groups count with their preview of values
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function axo_count_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'axo_count'))
			return;
		
		if ($item->axo_count && test::object_has_attribute($item, 'axo_names'))
			return '<span class="help" title="'.$item->axo_names.'">'.$item->axo_count.'</span>';
		else
			return $item->axo_count;
	}
	
	/**
	 * Callback for balance field in accounts.
	 * 
	 * @author Jiri Svitak
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function balance_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'balance'))
			return;

		$balance = $item->balance;
		
		if ($item->balance != 0)
		{
			$balance = number_format((float)$item->balance, 2, ',', ' ');
		}
		
		$color = '';
		
		if ($item->balance > 0)
		{
			$color = ' style="color:green"';
		}
		elseif ($item->balance < 0)
		{
			$color = ' style="color:red"';
		}

		$value = "<span$color>$balance</span>";
		
		if (test::object_has_attribute($item, 'a_comment') && $item->a_comment != '')
		{
			$value .= "<span class='help' title='".$item->a_comment."'>";
			$value .= "<img src='".url::base()."media/images/icons/comment.png'>";
			$value .= "</span>";
		}

		if (test::object_has_attributes($item, array('member_id', 'a_comments_thread_id', 'aid')) && $item->member_id != 1)
		{
			$value .= ' '.html::anchor(
					($item->a_comments_thread_id) ? 
						'comments/add/'.$item->a_comments_thread_id :
						'comments/add_thread/account/'.$item->aid,
					html::image('media/images/icons/ico_add.gif'), array
					(
						'title' => __('Add comment to financial state of member')
					)
			);
		}
		
		return $value;
	}
	
	/**
	 * Bank account type field.
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function bank_account_type($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		return Bank_account_Model::get_type_name($item->$name);
	}
	
	/**
	 * Callback function to print rate of speed class
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function speed_class_ceil_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('d_ceil', 'u_ceil')))
			return;
			
		$value = '';
		
		if ($item->d_ceil != $item->u_ceil)
		{
			$value .= network::speed($item->u_ceil) . '/';
			$value .= network::speed($item->d_ceil);
		}
		else
		{
			$value .= network::speed($item->d_ceil);
		}
		
		return $value;
	}
	
	/**
	 * Callback function to print ceil of speed class
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function speed_class_rate_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('d_rate', 'u_rate')))
			return;
			
		$value = '';
		
		if ($item->d_rate != $item->u_rate)
		{
			$value .= network::speed($item->u_rate) . '/';
			$value .= network::speed($item->d_rate);
		}
		else
		{
			$value .= network::speed($item->d_rate);
		}
		
		return $value;
	}
	
	/**
	 * Callback function to print bitrate of link
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function bitrate_field ($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'bitrate'))
			return;
		
		if($item->bitrate)
		{
			$byte = TRUE;

			if (isset($args[0]))
				$byte = $args[0];

			return network::size($item->bitrate/1024, $byte);
		}
		else
			return '-';
	}

	/**
	 * Callback for device field.
	 * 
	 * @author Jiri Svitak
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function device_field($item, $name)
	{	
		if (test::object_has_attributes($item, array('device_id', 'device_name')) && $item->device_id)
		{
			return html::anchor("devices/show/$item->device_id", $item->device_name);
		}
		else if (test::object_has_attribute($item, 'device_name') && $item->device_name != '')
		{
			return $item->device_name;
		}
		else if (!test::object_has_attribute($item, 'ip_address_id') || !$item->ip_address_id)
		{
			return '<span style="color: green">'.__('Free').'</span>';
		}
	}
	
	/**
	 * Callback function to print count of ports and grouped ports as title
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function devices_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'devices_count'))
			return;
		
		if ($item->devices_count && test::object_has_attribute($item, 'devices'))
		{
			return '<span class="help" title="'.$item->devices.'">'.$item->devices_count.'</span>';
		}
		else
		{
			return $item->devices_count;
		}
	}

	/**
	 * Callback field for canceling redirection of
	 * one IP address on member's profile screen.
	 * 
	 * @author Jiri Svitak
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function cancel_redirection_of_member($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'message_id'))
			return;
			
		$value = '';
		
		if ($item->message_id && test::object_has_attributes($item, array('ip_address_id', 'member_id')))
		{					
			$value .= __('Cancel').' ';
			
			$value .= html::anchor(
					"redirect/delete/$item->ip_address_id/$item->message_id/member",
					__('one IP address')
			);
			
			$value .= ' | ';
			
			$value .= html::anchor(
					"redirect/delete_from_member/$item->member_id/$item->message_id",
					__('all IP addresses of member')
			);
		}
		else
		{
			$value .= '&nbsp;-&nbsp;';
		}
		
		return $value;
	}
	
	/**
	 * Callback function to print network address in CIDR format
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function cidr_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('network_address', 'netmask', 'cidr_address')))
			return;
		
		$last_ip = long2ip(ip2long($item->network_address) + (~ip2long($item->netmask) & 0xffffffff));
		
		return "<span class='help' title='$item->network_address - $last_ip'>$item->cidr_address</span>";
	}

	/**
	 * Callback to print comments count with comments as title
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function comments_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'comments_count'))
			return;
		
		$value = $item->comments_count;

		if ($item->comments_count && test::object_has_attribute($item, 'comments'))
		{
			$value .= "<span title='$item->comments' class='help'>";
			$value .= "<img src='".url::base()."media/images/icons/comment.png'>";
			$value .= "</span>";
		}
		
		return $value;
	}
	
	/**
	 * Callback function to print subject of comment
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function comment_to_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'type'))
			return;
		
		switch ($item->type)
		{
			case 'account':
			
				// check object has required attributes
				if (!test::object_has_attributes($item, array('member_id', 'member_name')))
					return;

				return  __('Financial state of member') . ' ' . html::anchor(
							'members/show/'.$item->member_id, $item->member_name,
							array('title' => __('Show member'))
				);
				break;

			case 'job':

				// check object has required attributes
				if (!test::object_has_attributes($item, array('work_id', 'work_user_id', 'work_user_name')))
					return;
			
				return html::anchor(
						'works/show/'.$item->work_id, __('Work'), 
						array('title' => __('Show work'))
				).' '.__('of user').' '.html::anchor(
						'users/show/'.$item->work_user_id,
						$item->work_user_name,
						array('title' => __('Show user'))
				);
				break;
		}
	}
	
	/**
	 * Callback function to print connected device
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function connected_to_device ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'connected_to_device_id'))
			return;
			
		$value = '';
		
		if ($item->connected_to_device_id && test::object_has_attribute($item, 'connected_to_devices_count'))
		{
			if ($item->connected_to_devices_count == 1)
			{
				// check object has required attributes
				if (!test::object_has_attributes($item, array('connected_to_device_name', 'connected_to_iface_name')))
					return;
				
				if (Controller::instance()->acl_check_view('Devices_Controller', 'devices'))
				{
					$value .= html::anchor(
							'devices/show/'.$item->connected_to_device_id,
							$item->connected_to_device_name
					);
				}
				else
				{
					$value .= $item->connected_to_device_name;
				}
				
				if (Controller::instance()->acl_check_view('Ifaces_Controller', 'iface') && test::object_has_attribute($item, 'connected_to_iface_id'))
				{
					$value .= " (". html::anchor(
							'ifaces/show/'.$item->connected_to_iface_id,
							$item->connected_to_iface_name
					).")";
				}
				else
				{
					$value .= " (".$item->connected_to_iface_name.")";
				}
			}
			else
			{
				// check object has required attributes
				if (!test::object_has_attribute($item, 'connected_to_devices'))
					return;
				
				if (Controller::instance()->acl_check_view('Links_Controller', 'link') &&
					test::object_has_attribute($item, 'link_id'))
				{
					$value .= html::anchor(
							'links/show/'.$item->link_id,
							__('More devices'), array
							(
								'class' => 'more',
								'title' => $item->connected_to_devices
							)
					);
				}
				else
				{
					$value .= '<span class="more" title="'.$item->connected_to_devices.'">'.__('More devices').'</span>';
				}
			}
		}
		else
		{		
			if (test::object_has_attribute($item, 'type') && Iface_Model::type_has_link($item->type))
				$value .= '<span style="color: green">'.__('Not connected').'</span>';
			else
				$value .= '-';
		}
		
		return $value;
	}
	
	/**
	 * Callback function to print connected device to device
	 * 
	 * @author Ondřej Fibich
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function device_connected_to_device ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'id'))
			return;
			
		$value = '';
		
		$connected = ORM::factory('device')->get_all_connected_to_device($item->id);
		
		if (test::object_has_attribute($connected, 'connected_to_device_id') &&
			$connected->connected_to_device_id)
		{
			if ($connected->connected_to_devices_count == 1)
			{
				// check object has required attributes
				if (!test::object_has_attributes($connected, array('connected_to_device_name', 'connected_to_iface_name')))
					return;
				
				if (Controller::instance()->acl_check_view('Devices_Controller', 'devices'))
				{
					$value .= html::anchor(
							'devices/show/'.$connected->connected_to_device_id,
							$connected->connected_to_device_name
					);
				}
				else
				{
					$value .= $connected->connected_to_device_name;
				}
				
				if (Controller::instance()->acl_check_view('Ifaces_Controller', 'iface') &&
					test::object_has_attribute($connected, 'connected_to_iface_id'))
				{
					$value .= " (". html::anchor(
							'ifaces/show/'.$connected->connected_to_iface_id,
							$connected->connected_to_iface_name
					).")";
				}
				else
				{
					$value .= " (".$connected->connected_to_iface_name.")";
				}
			}
			elseif(test::object_has_attribute($connected, 'connected_to_devices'))
			{
				$value .= "<span class='more' title='".$connected->connected_to_devices."'>".__('More devices')."</span>";
			}
		}
		else
		{		
			$value .= "<span style='color: green'>".__('Not connected')."</span>";
		}
		
		return $value;
	}
	
	/**
	 * DHCP last access color diff.
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function dhcp_servers_last_access_diff_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		$timeout = Settings::get('dhcp_server_reload_timeout');
		
		if (empty($item->$name))
		{
			return '<b class="error_text">' . __('Never') . '</b>';
		}
		else if (abs(time() - strtotime($item->$name)) > $timeout)
		{
			return '<b class="error_text">' . self::datetime_diff($item, $name) . '</b>';
		}
		else
		{
			return self::datetime_diff($item, $name);
		}
	}
	
	/**
	 * DNS last access color diff.
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function dns_servers_last_access_diff_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		$timeout = Settings::get('dns_server_reload_timeout');
		
		if (empty($item->$name))
		{
			return '<b class="error_text">' . __('Never') . '</b>';
		}
		else if (abs(time() - strtotime($item->$name)) > $timeout)
		{
			return '<b class="error_text">' . self::datetime_diff($item, $name) . '</b>';
		}
		else
		{
			return self::datetime_diff($item, $name);
		}
	}

	/**
	 * Link to the DNS zone's own hostname.
	 *
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function dns_zone_link_field($item, $name)
	{
		// check object has required attribute
		if (!test::object_has_attribute($item, 'zone'))
			return;

		return "<a target='_blank' href='http://" . $item->zone . "'>" . $item->zone . "</a>";
	}

	/**
	 * List of record types present in a DNS zone.
	 *
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function dns_zone_records_field($item, $name)
	{
		// check object has required attribute
		if (!test::object_has_attribute($item, 'id'))
			return;

		$dr = new Dns_record_Model();

		return $dr->get_records_types_in_zone($item->id);
	}

	/**
	 * Callback function to print name of a fee (translated when it's a
	 * read-only, predefined fee).
	 *
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function fees_name_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('readonly', 'name')))
			return;

		return $item->readonly ? __('' . $item->name) : $item->name;
	}

	/**
	 * Callback function to print an icon for the type of an SMS message.
	 *
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function sms_type_field($item, $name)
	{
		// check object has required attribute
		if (!test::object_has_attribute($item, 'type'))
			return;

		if ($item->type == Sms_message_Model::RECEIVED)
		{
			return html::image(array
			(
				'src'	=> resource::sms('receive'),
				'alt'	=> __('Received message'),
				'title'	=> __('Received message')
			));
		}
		else if ($item->type == Sms_message_Model::SENT)
		{
			return html::image(array
			(
				'src'	=> resource::sms('send'),
				'alt'	=> __('Sent message'),
				'title'	=> __('Sent message')
			));
		}
	}

	/**
	 * Callback function to print the state of an SMS message.
	 *
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function sms_state_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('type', 'state')))
			return;

		if ($item->type == Sms_message_Model::RECEIVED)
		{
			if ($item->state == Sms_message_Model::RECEIVED_READ)
			{
				return '<div style="color:black;">' . __('Read') . '</div>';
			}
			else if ($item->state == Sms_message_Model::RECEIVED_UNREAD)
			{
				return '<b style="color:black;">' . __('Unread') . '</b>';
			}
		}
		else if ($item->type == Sms_message_Model::SENT)
		{
			if ($item->state == Sms_message_Model::SENT_OK)
			{
				return '<div style="color:green;">' . __('Sent') . '</div>';
			}
			else if ($item->state == Sms_message_Model::SENT_UNSENT)
			{
				return '<div style="color:grey;">' . __('Unsent') . '</div>';
			}
			else if ($item->state == Sms_message_Model::SENT_FAILED)
			{
				return '<b style="color:red;">' . __('Failed') . '</b>';
			}
		}
	}

	/**
	 * Callback function to print e-mail From address
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function email_from_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'from'))
			return;
		
		if (test::object_has_attributes($item, array('from_user_id', 'from_user_name')))
		{
			return html::anchor(
					'users/show/'.$item->from_user_id,
					$item->from_user_name,
					array('title' => $item->from)
			);
		}
		else
		{
			return $item->from;
		}
	}
	
	/**
	 * Callback function to print e-mail To address
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function email_to_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'to'))
			return;
		
		if (test::object_has_attributes($item, array('to_user_id', 'to_user_name')))
		{
			return html::anchor(
					'users/show/'.$item->to_user_id,
					$item->to_user_name,
					array('title' => $item->to)
			);
		}
		else
		{
			return $item->to;
		}
	}
	
	/**
	 * Callback function to print e-mail subject
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function email_subject_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'subject'))
			return;
		
		$value = "<span";
		if (test::object_has_attribute($item, 'body'))
		{
			$body = strip_tags(nl2br($item->body));
			$sbody = strip_tags($body);
			$value .= " class='help' title='$sbody'";
		}
		$value .= ">$item->subject</span>";
		
		return $value;
	}
	
	/**
	 * Callback function to print e-mail state
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function email_state_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'state'))
			return;
		
		switch ($item->state)
		{
			case Email_queue_Model::STATE_NEW:
				return __('New');
				break;
			
			case Email_queue_Model::STATE_OK:
				return "<span style='color: green'>".__('Sent')."</span>";
				break;
			
			case Email_queue_Model::STATE_FAIL:
				return "<span style='color: red'>".__('Failed')."</span>";
				break;
		}
	}
	
	/**
	 * Passthrough callback - the actual relative-time formatting ("5 days
	 * ago", ...) happens on the new frontend (see
	 * components/helpers/callbacks.tsx's relative_datetime_field), this is
	 * only here so the legacy HTML grid still has a callback to call and
	 * keeps showing the raw value instead of erroring.
	 *
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function relative_datetime_field($item, $name)
	{
		// check object has required attribute
		if (!test::object_has_attribute($item, $name))
			return;

		return $item->$name;
	}

	/**
	 * Callback function to return sender as link, marks unread message.
	 * Passthrough on the new frontend - the actual bold/unread styling is
	 * done by mail_from_field in components/helpers/callbacks.tsx, this is
	 * only here so the legacy HTML grid still has a callback to call.
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 */
	public static function mail_from_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('readed', 'user_name', 'from_id', 'member_id')))
			return;

		if (!$item->readed)	echo '<b>';

		$user_name = $item->user_name;

		if ($item->from_id == Member_Model::ASSOCIATION)
		{
			$user_name = __('System message');
		}

		// access conntrol
		if (Controller::instance()->acl_check_view(
				'Users_Controller', 'users', $item->member_id
			))
		{
			echo html::anchor('users/show/'.$item->from_id, $user_name, array
			(
				'title' => __('Show user')
			));
		}
		else
		{
			echo $user_name;
		}

		if (!$item->readed) echo '</b>';
	}

	/**
	 * Callback function to return recipient as link, marks unread message.
	 * Passthrough on the new frontend, see mail_from_field.
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 */
	public static function mail_to_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('readed', 'user_name', 'to_id', 'member_id')))
			return;

		if (!$item->readed) echo '<b>';

		// access conntrol
		if (Controller::instance()->acl_check_view(
				'Users_Controller', 'users', $item->member_id
			))
		{
			echo html::anchor('users/show/' . $item->to_id, $item->user_name, array
			(
				'title' => __('Show user')
			));
		}
		else
		{
			echo $item->user_name;
		}

		if (!$item->readed) echo '</b>';
	}

	/**
	 * Callback function to return subject as link, marks unread message.
	 * Passthrough on the new frontend, see mail_from_field.
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 */
	public static function mail_subject_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('readed', 'subject', 'id')))
			return;

		$subject = $item->subject;

		if (mail_message::is_formated($subject))
		{
			$subject = mail_message::printf($subject);
		}

		if (!$item->readed) echo '<b>';
		{
			echo html::anchor('mail/show_message/'.$item->id, $subject, array
			(
				'title' => __('Read message')
			));
		}

		if (!$item->readed)
			echo '</b> ('.strtolower(__('unread')).')';
	}

	/**
	 * Callback function to print time in human format (Google style).
	 * Passthrough on the new frontend, see mail_from_field.
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 */
	public static function mail_time_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('readed', 'time')))
			return;

		if (!$item->readed)
			echo '<b>';

		echo date::mail_time($item->time);

		if (!$item->readed)
			echo '</b>';
	}

	/**
	 * Callback function to print connection request state
	 *
	 * @author Ondřej Fibich
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function connection_request_state_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'state'))
			return;
			
		$value = "";
		
		switch ($item->state)
		{
			case Connection_request_Model::STATE_UNDECIDED:
				$value .= "<span style='color: #999'>".__('Undecided')."</span>";
				break;
			
			case Connection_request_Model::STATE_APPROVED:
				$value .= "<span style='color: green'>".__('Approved')."</span>";
				break;
			
			case Connection_request_Model::STATE_REJECTED:
				$value .= "<span style='color: red'>".__('Rejected')."</span>";
				break;
		}
		
		if (test::object_has_attribute($item, 'a_comment') && !empty($item->a_comment))
		{
			$value .= '<span class="help" title="'.$item->a_comment.'">' . html::image('media/images/icons/comment.png') . '</span>';
		}
		
		if (test::object_has_attributes($item, array('member_id', 'a_comment_add')) &&
			$item->a_comment_add &&
			test::object_has_attributes($item, array('a_comments_thread_id', 'id')))
		{
			$url = (isset($item->a_comments_thread_id) && $item->a_comments_thread_id) ? 
						'comments/add/'.$item->a_comments_thread_id :
						'comments/add_thread/connection_request/'.$item->id;
			
			$value .= html::anchor($url, html::image('media/images/icons/ico_add.gif'), array
			(
				'title' => __('Add comment to connection request'),
				'class'	=> 'popup_link'
			));
		}
		
		return $value;
	}

	/**
	 * Callback to print enable/disable image
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @param array $args
	 * @return string
	 */
	public static function enabled_field($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		// 1 => active, 0 => inactive
		switch ($item->$name)
		{
			case 1:
				$state = 'active';
				break;
			case 0:
				$state = 'inactive';
				break;
			default:
				$state = 'inactive';
				break;
		}

		if (isset($args[0]) && $args[0] != '' && test::object_has_attribute($item, 'id'))
		{
			return html::anchor($args[0] . $item->id, html::image(array
			(
				'src'	=> 'media/images/states/' . $state . '.png',
				'title'	=> __('' . $state))
			));
		}
		else
		{
			return html::image(array
			(
				'src'	=> 'media/images/states/' . $state . '.png',
				'title'	=> __('' . $state)
			));
		}
	}
	
	/**
	 * Callback function to print type of interface
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function iface_type_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'type'))
			return;
		
		switch ($item->type)
		{
			case Iface_Model::TYPE_WIRELESS:
				return html::image(array
				(
					'src' => 'media/images/icons/ifaces/wireless.png',
					'title' => __('Wireless')
				));
				break;
			
			case Iface_Model::TYPE_ETHERNET:
				return html::image(array
				(
					'src' => 'media/images/icons/ifaces/ethernet.png',
					'title' => __('Ethernet')
				));
				break;
			
			case Iface_Model::TYPE_PORT:
				return html::image(array
				(
					'src' => 'media/images/icons/ifaces/port.png',
					'title' => __('Port')
				));
				break;
			
			case Iface_Model::TYPE_BRIDGE:
				return html::image(array
				(
					'src' => 'media/images/icons/ifaces/bridge.png',
					'title' => __('Bridge')
				));
				break;
			
			case Iface_Model::TYPE_VLAN:
				return html::image(array
				(
					'src' => 'media/images/icons/ifaces/vlan.png',
					'title' => __('Vlan')
				));
				break;
			
			case Iface_Model::TYPE_VIRTUAL_AP:
				return html::image(array
				(
					'src' => 'media/images/icons/ifaces/vlan_ap.png',
					'title' => __('Virtual AP')
				));
				break;
			
			case Iface_Model::TYPE_INTERNAL:
				return html::image(array
				(
					'src' => 'media/images/icons/ifaces/internal.png',
					'title' => __('Internal')
				));
				break;
		}
	}

	/**
	 * Callback function to print type of invoice
	 * 
	 * @author Jan Dubina
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function invoice_type_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		return Invoice_Model::get_type($item->$name);
	}
	
	/**
	 * Callback function to print partner name or company
	 * 
	 * @author Jan Dubina
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function partner_field ($item, $name)
	{
		if (test::object_has_attribute($item, 'company') && !empty($item->company))
			return $item->company;
		elseif(test::object_has_attribute($item, 'name'))
			return $item->name;
	}
	
	/**
	 * Callback field for ip address. Leaves blank ip if needed.
	 * 
	 * @author Jiri Svitak
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function ip_address_field($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'ip_address'))
			return;
			
		$value = '';
		
		$class = 'popup_link';
		$title = '';
		
		$ip_address = (isset($args[0]) && $args[0] && test::object_has_attribute($item, 'subnet_range')) ?
							$item->ip_address.'/'.$item->subnet_range :
							$item->ip_address;
		
		if (test::object_has_attribute($item, 'ip_addresses'))
		{
			$title = $item->ip_addresses;
			
			if (count(explode(',', $item->ip_addresses)) > 2)
			{
				$class = 'more';
			}
		}

		if ((!isset($args[1]) || $args[1]) && test::object_has_attribute($item, 'ip_address_id') && $item->ip_address_id)
		{
			if (url_lang::current(1) == 'devices')
			{
				$value .= html::anchor(
					"ip_addresses/show/$item->ip_address_id",
					$ip_address, array('class' => $class, 'title' => $title)
				);
			}
			else
			{
				$value .= html::anchor(
					"ip_addresses/show/$item->ip_address_id",
					$ip_address,
					array('class' => $class, 'title' => $title)
				);
			}
		}
		else if ($item->ip_address != '')
		{
			if (!isset($args[2]) || $args[2])
				$value .= '<span style="color: green" class="'.$class.'" title="'.$title.'">'.$ip_address.'</span>';
			else
				$value .= $ip_address;
		}
		else
			$value .= '&nbsp';
			
		return $value;
	}
	
	/**
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function items_count_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('items_count_title', 'items_count')))
			return;
		
		return '<span class="help" title="'.$item->items_count_title.'">'.$item->items_count.'</span>';
	}

	/**
	 * @author Jakub Juračka
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function key_availability ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array($name, 'borrow_datetime')))
			return;

		$text = 'Available';
		$color = 'green';

		if($item->$name && $item->borrow_datetime)
		{
			$text = 'Borrowed';
			$color = 'red';
		}

		return '<span style="color: '.$color.'">'.__($text).'</span>';
	}

	
	/**
	 * Callback print latency (from monitoring)
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function latency_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('latency_current', 'latency_min', 'latency_avg', 'latency_max')))
			return;
		
		$title = __('Last').": $item->latency_current ".__('ms')." \n"
				.__('Minimum').": ".round($item->latency_min ?? 0,2)." ".__('ms')."\n"
				.__('Average').": ".round($item->latency_avg ?? 0,2)." ".__('ms')."\n"
				.__('Maximum').": ".round($item->latency_max ?? 0,2)." ".__('ms')."\n";
		
		$text = $item->latency_avg ? round($item->latency_avg ?? 0,2).' '.__('ms') : '-';
		
		return "<span class='help' title='$title'>$text</span>";
	}
	
	/**
	 * Callback for action of log
	 * 
	 * @author Ondřej Fibich
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function log_action_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'action'))
			return;
		
		switch ($item->action)
		{
			case Log_Model::ACTION_ADD:
				return __('Added');
				break;
			case Log_Model::ACTION_DELETE:
				return __('Deleted');
				break;
			case Log_Model::ACTION_UPDATE:
				return __('Updated');
				break;
		}
	}

	/**
	 * Callback fields prints either translated system message or
	 * user message for redirection.
	 * 
	 * @author Jiri Svitak
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function message_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'type'))
			return;
		
		if ($item->type !== NULL)
		{
			// check object has required attributes
			if (!test::object_has_attribute($item, 'message'))
				return;
			
			// system messages
			if ($item->type > 0)
			{
				// system messages
				return __($item->message);
			}
			else
			{
				// user messages
				return $item->message;
			}
		}
		else
		{
			// null value means no message
			return '<span style="color: #999">' . __('No redirection') . '</span>';
		}
	}

	/**
	 * Callback for message type, it distinguishes between system and user redirection messages.
	 * 
	 * @author Jiri Svitak
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function message_type_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'type'))
			return;
		
		if ($item->type == 0)
		{
			return __('User message');
		}
		else
		{
			return __('System message');
		}
	}
	
	/**
	 * Callback to print host state (from monitoring)
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function monitor_state_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		switch ($item->$name)
		{
			case Monitor_host_Model::STATE_UP:
				$image = url::base().'media/images/states/active.png';
				$title = __('Online');
				break;
				
			case Monitor_host_Model::STATE_DOWN:
				$image = url::base().'media/images/states/inactive.png';
				$title = __('Offline');
				break;
				
			case Monitor_host_Model::STATE_UNKNOWN:
				$image = url::base().'media/images/states/inactive.png';
				$title = __('Offline');
				break;
		}
		
		return html::image(array
		(
				'src' => $image,
				'title' => $title,
				'class' => 'monitor-state'
		));
	}
	
	/**
	 * Callback function to print name of month
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function month_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'month'))
			return;
	
		return __(date('F', mktime(0,0,0,$item->month)));
	}

	/**
	 * Callback function to print form field for notification action
	 * 
	 * @param type $item
	 * @param type $name
	 * @param type $input
	 * @param type $args 
	 * @return string
	 */
	public static function notification_form_field ($item, $name, $input, $args = array())
	{
		$selected = Notifications_Controller::KEEP;
		$message = $args[0];
		
		// valid message?
		if ($message instanceof Message_Model && $message && $message->id)
		{
			// check object has required attributes
			// `ignore_whitelist` is a column of the message, which is the
			// thing already checked above - asking the listed member for it
			// meant this returned for every row, and the cells that let you
			// activate anything have been empty ever since.
			if (!test::object_has_attributes($item, array('interrupt', 'type', 'whitelisted')))
				return;
			
			switch ($message->type)
			{
				case Message_Model::BIG_DEBTOR_MESSAGE:
				
					// check object has required attributes
					if (!test::object_has_attribute($item, 'balance'))
						return;

					if ($item->balance < Settings::get('big_debtor_boundary')
						&& !$item->interrupt
						&& ($item->type != Member_Model::TYPE_FORMER)
						&& (!$item->whitelisted || $message->ignore_whitelist))
					{
						$selected = Notifications_Controller::ACTIVATE;
					}

					break;

				case Message_Model::DEBTOR_MESSAGE:
				
					// check object has required attributes
					if (!test::object_has_attribute($item, 'balance'))
						return;

					if ($item->balance >= Settings::get('big_debtor_boundary')
						&& $item->balance < Settings::get('debtor_boundary')
						&& !$item->interrupt
						&& ($item->type != Member_Model::TYPE_FORMER)
						&& (!$item->whitelisted || $message->ignore_whitelist))
					{
						$selected = Notifications_Controller::ACTIVATE;
					}

					break;

				case Message_Model::PAYMENT_NOTICE_MESSAGE:
				
					// check object has required attributes
					if (!test::object_has_attribute($item, 'balance'))
						return;

					if ($item->balance >= Settings::get('debtor_boundary')
						&& $item->balance < Settings::get('payment_notice_boundary')
						&& !$item->interrupt
						&& ($item->type != Member_Model::TYPE_FORMER)
						&& (!$item->whitelisted || $message->ignore_whitelist))
					{
						$selected = Notifications_Controller::ACTIVATE;
					}

					break;

				case Message_Model::USER_MESSAGE:

					if (!$item->interrupt
						&& ($item->type != Member_Model::TYPE_FORMER)
						&& (!$item->whitelisted || $message->ignore_whitelist))
					{
						$selected = Notifications_Controller::ACTIVATE;
					}

					break;

			}

			// member notification settings if message is self cancelable
			// overrides global settings
			if ($selected == Notifications_Controller::ACTIVATE &&
				$message->self_cancel != Message_Model::SELF_CANCEL_DISABLED)
			{
				switch ($name)
				{
					case 'redirection':
						if (test::object_has_attribute($item, 'notification_by_redirection') &&
							!$item->notification_by_redirection)
						{
							$selected = Notifications_Controller::KEEP;
							$input->title(__('Disabled in member settings'));
						}
						break;
					case 'email':
						if (test::object_has_attribute($item, 'notification_by_email') &&
							!$item->notification_by_email)
						{
							$selected = Notifications_Controller::KEEP;
							$input->title(__('Disabled in member settings'));
						}
						break;
					case 'sms':
						if (test::object_has_attribute($item, 'notification_by_sms') &&
							!$item->notification_by_sms)
						{
							$selected = Notifications_Controller::KEEP;
							$input->title(__('Disabled in member settings'));
						}
						break;
				}
			}

			$input->selected($selected);
			echo $input->html();
		}
	}

	/**
	 * Callback field for user name. Leaves blank name if needed.
	 *
	 * @author David Raska
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function 	user_field($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'user_id'))
			return;
			
		$value = '';
		
		if ($item->user_id && test::object_has_attribute($item, 'user_name'))
		{
			$user = new User_Model($item->user_id);
			if($user->id && property_exists($item, 'user_name'))
				$value .= html::anchor("users/show/$item->user_id", $item->user_name);
			else if($user->id)
			$value .= html::anchor("users/show/$item->user_id", $user->name . ' ' . $user->surname);
			else
				$value .= 'System';
		}
		elseif (isset($args[0]))
		{
			$value .= $args[0];
		}
		else
		{
			$value .= '&nbsp';
		}
		
		return $value;
	}

	/**
	 * Callback field for reminder time. 
	 * 
	 * @author Jakub Juracka
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function reminder_time_field($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'minutes') && !test::object_has_attribute($item, 'hours') && !test::object_has_attribute($item, 'days'))
			return;

		$val = $item->minutes ?? $item->hours ?? $item->days;
		
		if(isset($args[0]))
		{
			$ticket = $args[0];
		}

		if($val > 0)
		{
			$attr = $item->minutes > 0 ? 'minutes' : ($item->hours > 0 ? 'hours' : 'days');
			return "<label style='text-decoration: underline; text-decoration-style: dotted; text-underline-offset: 2px; cursor: help;' title='" . (isset($ticket) ? date('Y-m-d H:i:s', strtotime('-' . $val . ' ' . $attr, strtotime($ticket->agreed_date))) : '') . "'>$val " . __($attr) . ' ' . __('before event') . "</label>";
		}
		else
		{
			return "<label>" . __('In event time') . "</label>";
		}
	}

	/**
	 * Callback field for reminder state.
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function reminder_state_field($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;

		if($item->$name == Tickets_reminder_Model::STATE_PENDING)
		{
			return '<span style="color: #ffc107;">' . __('Waiting') . '</span>';
		}
		else if($item->$name == Tickets_reminder_Model::STATE_DONE)
		{
			return '<span style="color: #28a745;">' . __('Sent') . '</span>';
		}
		else if($item->$name == Tickets_reminder_Model::STATE_ERROR)
		{
			return '<span style="color: #dc3545;">' . __('Error') . '</span>';
		}
	}

	/**
	 * Callback field for reminder protected state.
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function reminder_protected_field($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;

		if($item->$name == Tickets_reminder_Model::NO)
		{
			return '<span style="color: #dc3545;">' . __('No') . '</span>';
		}
		else if($item->$name == Tickets_reminder_Model::YES)
		{
			return '<span style="color: #28a745;">' . __('Yes') . '</span>';
		}
	}
	
	/**
	 * Callback field for material name
	 *
	 * @author Jakub Juracka
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function 	material_field($item, $name, $args = array())
	{
		if (test::object_has_attribute($item, 'material_id') && $item->material_id)
		{
			return html::anchor("work_reports/show_material/$item->material_id", $item->material_name);
		}
		elseif (isset($args[0]))
		{
			return $args[0];
		}
		else
		{
			return '&nbsp';
		}
	}

	
	/**
	 * Callback field for material quantity
	 *
	 * @author Jakub Juracka
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function 	material_quantity($item, $name, $args = array())
	{
		if (!test::object_has_attribute($item, $name))
			return;

		$units = "";

		if(isset($args[0]))
		{
			$t = $args[0];

			if (!test::object_has_attribute($item, $t))
				return;

			$units = $item->$t;
		}

		return $item->$name . ' ' . $units;
	}
	
	/**
	 * Callback field for barcode generator
	 *
	 * @author Jakub Juracka
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function barcode($item, $name)
	{
		if(test::object_has_attribute($item, $name) && $item->$name)
		{
			return '<div class="barcode-item" data-value="' . $item->$name . '">' . $item->$name . 
				html::image(array('src' => '/media/images/icons/barcode.png', 'style' => 'width: 16px; margin-left: 5px;')) .
				'<div class="barcode">
					<svg class="barcode"
						data-value="' . $item->$name . '">
					</svg>
					</div></div>';
		}
	}

	/**
	 * Prints username from object
	 * 
	 * @author Jakub Juracka
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function user($item, $name, $args = array())
	{
		if(test::object_has_attribute($item, 'user') && $item->user && $item->user->id)
		{
			return html::anchor("users/show/" . $item->user->id, $item->user->name . ' ' . $item->user->surname);
		}
		else
		{
			return '&nbsp';
		}
	}	

	/**
	 * Callback field for reports
	 * 
	 * @author Jakub Juracka
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function report_field($item, $name, $args = array())
	{
		if(test::object_has_attribute($item, $name) && $item->$name)
		{
			return html::anchor(url_lang::base() . 'work_reports/show/' . $item->$name, $item->$name);
		}
	}

	/**
	 * Callback field for lists
	 * 
	 * @author Jakub Juracka
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function list_field($item, $name, $args = array())
	{
		$separator = ',';

		if(isset($args[0]))
		{
			$separator = $args[0];
		}

		$list = explode($separator, $item->$name ?? "");

		$res = '';

		foreach($list as $element)
		{
			if(!text::trim($element))
			{
				continue;
			}

			if(strlen($element) < 20)
			{
				$element = str_replace(' ', '&nbsp;', $element);
			}

			$res .= $element . '<br/>';
		}

		$text = $res;
		
		if (mb_strlen($text) > 80)
		{
			$title = str_replace("<br/>", "; ", $text);
			$text = text::limit_chars($text, 80);
			
			return '<p class="help" title="' . $title . '">' . $text . '</p>';
		}
		else
		{
			return $text;
		}
	}

	/**
	 * Callback field for member name. Leaves blank name if needed.
	 * 
	 * @author Jiri Svitak
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function member_field($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'member_id'))
			return;
		
		if ($item->member_id && test::object_has_attribute($item, 'member_name'))
		{
			return html::anchor("members/show/$item->member_id", $item->member_name);
		}
		elseif (isset($args[0]))
		{
			return $args[0];
		}
		else
		{
			return '&nbsp';
		}
	}

	/**
	 * Callback field for member name and member ID. Leaves blank name if needed.
	 *
	 * @author Ondřej Fibich
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function member_field_with_id($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'member_id'))
			return;
		
		if ($item->member_id)
		{
			if (test::object_has_attribute($item, 'member_name') && $item->member_name)
			{
				$title = $item->member_name . ' (' . $item->member_id . ')';
			}
			else
			{
				$title = $item->member_id;
			}
			return html::anchor("members/show/$item->member_id", $title);
		}
		else
		{
			return '&nbsp';
		}
	}
	
	/**
	 * Callback function to print type of member
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function member_type_field ($item, $name)
	{
		if (test::object_has_attribute($item, 'type_name'))
		{
			return $item->type_name;
		}
		elseif (test::object_has_attribute($item, $name))
		{
			return Member_Model::get_type($item->$name);
		}
		// redirection flag
		if (test::object_has_attribute($item, 'interrupt') && $item->interrupt)
		{
			return ' (' . __('I') . ')';
		}
	}
	
	/**
	 * Callback function to print avarage of traffic of members
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name
	 * @param type $args 
	 * @return string
	 */
	public static function members_traffic_avg_field($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		$val = $item->$name;
		
		if (isset($args[0]))
		{
			switch ($args[0])
			{
				case 'weekly':
					$val /= 7;
					break;
				
				case 'monthly':
				
					// check object has required attributes
					if (!test::object_has_attribute($item, 'month'))
						return;
				
					$val /= date::days_of_month($item->month);
					break;
				
				case 'yearly':
					$val /= 365;
					break;
			}
		}
		
		return network::size($val);
	}

	/**
	 * Activates multiple redirections. All interrupted members, all debtors
	 * with credit below debtor boundary and all should-pay members with
	 * credit below payment notice boundary may be redirected.
	 * 
	 * @author Jiri Svitak
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function message_activate_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'id'))
			return;
		
		$message = new Message_Model($item->id);
		
		if (!Message_Model::can_be_activate_directly($message->type))
		{
			return '&nbsp;';
		}
		else
		{
			return html::anchor('messages/activate/'.$message->id, __('Activate'));
		}
	}

	/**
	 * Deactivates all activated redirections for given message.
	 * 
	 * @author Jiri Svitak
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function message_deactivate_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'id'))
			return;
		
		$message = new Message_Model($item->id);
		
		if (!Message_Model::can_be_activate_directly($message->type))
		{
			return '&nbsp;';
		}
		else
		{
			return html::anchor('messages/deactivate/'.$message->id, __('Deactivate'));
		}
	}

	/**
	 * Callback function to print preview link of redirection message
	 * 
	 * @author Michal Kliment
	 * @param unknown_type $item
	 * @param unknown_type $name 
	 * @return string
	 */
	public static function message_preview_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'id'))
			return;
		
		$message = new Message_Model($item->id);
		
		if (empty($message->text))
		{
			return '<span class="red">' . __('Empty') . '</span>';
		}
		else
		{
			return html::anchor(
					url::base().'redirection/?id='.$message->id,
					__('Preview'), array('target' => '_blank')
			);
		}
	}
	
	/**
	 * Callback function to print self-cancel state of message
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function message_self_cancel_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'self_cancel'))
			return;
		
		switch ($item->self_cancel)
		{
			case Message_Model::SELF_CANCEL_DISABLED:
				return __('No');
				break;
			
			case Message_Model::SELF_CANCEL_MEMBER:
				$title = __('Possibility of canceling redirection to all IP addresses of member');
				return "<span class='help' title='".$title."'>".__('Yes')."</span>";
				break;
			
			case Message_Model::SELF_CANCEL_IP:
				$title = __('Possibility of canceling redirection to only current IP address');
				return "<span class='help' title='".$title."'>".__('Yes')."</span>";
				break;
		}
	}
	
	/**
	 * Message auto activation settings type field
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function message_auto_setting_type($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		return strtolower(Messages_automatical_activation_Model::get_type_message($item->$name));
	}
	
	/**
	 * Message auto activation settings attributes field
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function message_auto_setting_attribute($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('type', 'attribute')))
			return;
			
		$value = '';
		
		$ats = Messages_automatical_activation_Model::get_type_attributes($item->type);
		$attrs = explode('/', $item->attribute);
		
		foreach ($ats as $at)
		{
			$value .= array_shift($attrs);
			
			if (isset($at['title']))
			{
				$value .= ' (' . __($at['title'], array(), 1) . ')';
			}
			
			if (count($attrs))
			{
				$value .= ', ';
			}
		}
		
		return $value;
	}
	
	/**
	 * Number
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function number($item, $name)
	{
		if(test::object_has_attribute($item, $name) && $item->$name)
		{
			return $item->$name;
		}
		else
		{
			return 0;
		}
	}
	
	/**
	 * Number times
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function number_times($item, $name)
	{
		if(test::object_has_attribute($item, $name) && $item->$name)
		{
			return $item->$name . "x";
		}
		else
		{
			return 0 . "x";
		}
	}


	/**
	 * Callback for object of log
	 * 
	 * @author Ondřej Fibich
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function object_log_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('table_name', 'object_id')))
			return;
		
		return html::anchor(
			'logs/show_object/'.$item->table_name.'/'.$item->object_id,
			$item->object_id
		);
	}
	
	/**
	 * Callback for order number field in grid
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @param array $args
	 * @return string
	 */
	public static function order_number_field($item, $name, $args = array())
	{
		// check object has required attributes
		if(!count($args) < 2)
			return;
		
		static $order_number;

		// first time set default number
		if (!isset($order_number))
			$order_number = $args[0];

		// direction
		switch ($args[1])
		{
			// increases
			case 1:
				$order_number++;
				break;
			// decreases
			case -1:
				$order_number--;
				break;
			default:
				// do nothing
				break;
		}

		return $order_number.'.';
	}

	/**
	 * Callback for locked private field in phone invoices
	 * 
	 * @author Ondřej Fibich
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function phone_invoice_private_field_locked($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'private'))
			return;
		
		if ($item->private == 1)
		{
			return '<span style="color: green">' . __('yes') . '</span>';
		}
		else
		{
			return '<span style="color: red">' . __('no') . '</span>';
		}
	}
	
	/**
	 * Callback for showing state of invoice
	 * 
	 * @author Ondřej Fibich
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function phone_invoice_user_state($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'locked'))
			return;
		
		if ($item->locked == 1)
		{
			$title = __('Locked by admin');
			$src = 'media/images/states/readonly_16x16.png';
		}
		else if (test::object_has_attribute($item, 'filled') && $item->filled == 1)
		{
			$title = __('Already filled in');
			$src = 'media/images/states/good_16x16.png';
		}
		else
		{
			$title = __('Not filled in');
			$src = 'media/images/states/publish_x.png';
		}
		
		return Html::image(array
		(
			'src'	=> $src,
			'title'	=> $title
		));
	}
	
	/**
	 * Callback for showing state of invoice
	 * 
	 * @author Ondřej Fibich
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function phone_invoice_user_state2($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'filled'))
			return;

		if ($item->filled == 1)
		{
			return Html::image(array
			(
				'src'	=> 'media/images/states/good_16x16.png',
				'title'	=> __('Already filled in')
			));
		}
		else
		{
			return Html::image(array
			(
				'src'	=> 'media/images/states/publish_x.png',
				'title'	=> __('Not filled in')
			));
		}
	}

	/**
	 * Callback for phone period field
	 * 
	 * @author Ondřej Fibich
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function phone_period_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'period'))
			return;
		
		return period::get_name($item->period);
	}

	/**
	 * Callback for phone field in phone invoices
	 * 
	 * @author Ondřej Fibich
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function phone_number_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'number'))
			return;
			
		$value = '';
		
		static $pucontact = null;

		if ($pucontact == null)
		{
			$pucontact = new Private_users_contact_Model();
		}
		
		if (!mb_eregi("^[0-9]+$", $item->number))
		{
			$value .= $item->number;
		}
		
		// check object has required attributes
		if (!test::object_has_attribute($item, 'user_id'))
			return;

		$pucontact_id = Private_phone_contacts_Controller::private_contacts_cache($item->user_id, $item->number);
		$user = new User_Model($item->user_id);

		if ($pucontact_id > 0)
		{
			$pucontact = $pucontact->find($pucontact_id);

			if ($user->id && $user->member_id == $_SESSION['member_id'])
			{
				$value .= '<span style="color: green;" title="' . $pucontact->contact->value . '">' .
				$pucontact->description . '</span> ';

				$value .= html::anchor(
					'private_phone_contacts/edit/' . $pucontact_id,
					html::image(array('src' => 'media/images/icons/gtk_edit.png')),
					array('rel' => 'dialog', 'class' => 'link_private_contact_edit',
					    'title' => __('Edit'))
				);

				$value .= ' ' . html::anchor(
					'private_phone_contacts/delete/' . $pucontact_id,
					html::image(array('src' => 'media/images/icons/delete.png')),
					array('rel' => 'dialog', 'class' => 'link_private_contact_delete',
					    'title' => __('Delete'))
				);
			}
			else
			{
				$value .= '<b style="color: #888;" title="' . $pucontact->description . '">' .
				$item->number . '</b>';

				if ($pucontact->user_id && test::object_has_attribute($item, 'phone_invoice_user_id'))
				{
					$value .= ' ' . html::anchor(
						'phone_invoices/show_history/' .
						$pucontact->user_id . '/' . $item->number . '/' . $item->phone_invoice_user_id,
						html::image(array('src' => 'media/images/icons/history.png')),
						array('rel' => 'dialog', 'class' => 'link_private_contact_delete',
						    'title' => __('History'))
					);
				}
			}
		}
		else
		{
			$uid = Phone_invoices_Controller::user_number_cache($item->number);
			if ($uid == 0)
			{ // number is not in database => display it and allow to add
				// b  title is jused for selection of number by javascript
				$value .= '<b title="' . $item->number . '">' . $item->number . '</b> ';

				if ($user->id && $user->member_id == $_SESSION['member_id'])
				{

					$value .= html::anchor(
						'private_phone_contacts/add/' . $item->user_id . '/' . $item->number,
						html::image(array('src' => 'media/images/icons/ico_add.gif')),
						array('rel' => 'dialog', 'class' => 'link_private_contact_add',
						    'title' => __('Add'))
					);
				}

				if ($item->user_id && test::object_has_attribute($item, 'phone_invoice_user_id'))
				{
					$value .= ' ' . html::anchor(
						'phone_invoices/show_history/' .
						$item->user_id . '/' . $item->number . '/' . $item->phone_invoice_user_id,
						html::image(array('src' => 'media/images/icons/history.png')),
						array('rel' => 'dialog', 'class' => 'link_private_contact_delete',
						    'title' => __('History'))
					);
				}
			}
			else
			{ // number bellow to user of free net is, display his name
				$user->find($uid);

				$value .= '<span style="color: green;">' . $user->name . ' ' . $user->surname . '</span>';
			}
		}
		
		return $value;
	}

	/**
	 * Callback for private checkbox field in phone invoices
	 * 
	 * @author Ondřej Fibich
	 * @param object $item
	 * @param string $name
	 * @param object $input  Checkbox
	 * @return string
	 */
	public static function phone_private_checkbox($item, $name, $input)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'private'))
			return;
		
		$value = $input->html();

		if ($item->private == 1 && test::object_has_attributes($item, array('user_id', 'number')))
		{
			$contact_id = Private_phone_contacts_Controller::private_contacts_cache(
					$item->user_id, $item->number
			);

			if ($contact_id > 0)
			{
				$value .= ' <span style="color: green">' .
					__('private contact') . '</span>';
			}
		}
		
		return $value;
	}
	
	/**
	 * Callback function to print mode of port
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function port_mode_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'port_mode'))
			return;
		
		return Iface_Model::get_port_mode($item->port_mode);
	}
	
	/**
	 * Callback function to print port VLAN
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name
	 * @return string
	 */
	public static function port_vlan_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('port_vlan', 'port_vlan_tag_802_1q')))
			return;
		
		return '<span class="help" title="'.$item->port_vlan.'">'.$item->port_vlan_tag_802_1q.'</span>';
	}
	
	/**
	 * Callback function to print count of ports and grouped ports as title
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function ports_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'ports_count'))
			return;
		
		if ($item->ports_count && test::object_has_attribute($item, 'ports'))
		{
			return '<span class="help" title="'.$item->ports.'">'.$item->ports_count.'</span>';
		}
		else
		{
			return $item->ports_count;
		}
	}
	
	/**
	 * Callback function to print tax-included price
	 * 
	 * @author Jan Dubina
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function price_vat_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'vat'))
			return;
		
		// is vat set?
		if (isset($item->vat))
		{
			$price = $item->$name * (1 + $item->vat);
		}
		else
		{
			$price = $item->$name;
		}
		
		$price = number_format($price ?? 0, 2, ',', ' ') . ' ';
		$price = str_replace(' ', '&nbsp;', $price);
		
		// has currency?
		if (test::object_has_attribute($item, 'currency'))
		{
			$price .= __($item->currency);
		}
		// default currency
		else
		{
			$price .= __(Settings::get('currency'));
		}
		
		return $price;
	}
	
	/**
	 * Callback function to print TX and RX rate of device
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function rate_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('tx_rate', 'rx_rate')))
			return;
		
		return network::speed($item->tx_rate, 1000).' / '.network::speed($item->rx_rate, 1000);
	}

	/**
	 * Callback field for redirection.
	 * 
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function redirect_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('redirect_text', 'redirect')))
			return;
		
		return "<span class='help' title='$item->redirect_text'>$item->redirect</span>";
	}

	/**
	 * Callback field for user login.
	 * 
	 * @author Jiri Svitak
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function redirection_preview_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'ip_address'))
			return;
		
		return html::anchor(
				url::base().'redirection/?ip_address='.$item->ip_address,
				__('Show')
		);
	}
	
	/**
	 * Callback function to print registration state
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function registration_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'registration'))
			return;
		
		if ($item->registration && $item->registration != __('No'))
		{
			return '<span style="color: green">'.__('Yes').'</span>';
		}
		else
		{
			return '<span style="color: red">'.__('No').'</span>';
		}
	}
	
	/**
	 * Callback function for request type. 
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function request_type($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		return Request_Model::get_type_name($item->$name);
	}


	/**
	 * Callback function to print multiple applicants of membership checkbox
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function member_approve_avaiable ($item, $name)
	{
		if (test::object_has_attribute($item, 'id') && condition::is_applicant_registration($item))
		{
			return form::checkbox('toapprove[]', $item->id, FALSE, 'class="checkbox"');
		}
	}
	
	/**
	 * Callback function to print state of login log
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function log_queues_type_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'type'))
			return;
		
		return '<b class="error_text" style="background-color:'
			. Log_queue_Model::get_type_color($item->type) . '">'
			. Log_queue_Model::get_type_name($item->type) . '<b>';
	}
	
	/**
	 * Callback function to print state of login log
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function log_queues_state_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'state'))
			return;
			
		$value = '';
		
		if ($item->state == Log_queue_Model::STATE_NEW)
		{
			$value .= '<b style="color:green">' . __('New') . '</b>';
		}
		else
		{
			$value .= __('Closed');
		}
		
		if (test::object_has_attribute($item, 'a_comment') && !empty($item->a_comment))
		{
			$value .= ' <span class="help" title="'.$item->a_comment.'">' . html::image('media/images/icons/comment.png') . '</span>';
		}
		
		if (test::object_has_attributes($item, array('id', 'a_comment_add')) &&
			$item->a_comment_add &&
			test::object_has_attribute($item, 'a_comments_thread_id'))
		{
			$url = (isset($item->a_comments_thread_id) && $item->a_comments_thread_id) ? 
						'comments/add/'.$item->a_comments_thread_id :
						'comments/add_thread/log_queue/'.$item->id;
			
			$value .= ' ' . html::anchor($url, html::image('media/images/icons/ico_add.gif'), array
			(
				'title' => __('Add comment'),
				'class'	=> 'popup_link'
			));
		}
		
		return $value;
	}
	
	/**
	 * Callback function to print name of segment's item
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function link_item_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('id', 'name')))
			return;
		
		return html::anchor('ifaces/show/'.$item->id, $item->name);
	}

	/**
	 * Callback to print segment medium
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function link_medium_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'medium'))
			return;
		
		return Link_Model::get_medium_type($item->medium);
	}
	
	/**
	 * Callback to print segment medium as icon
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name
	 * @return string
	 */
	public static function link_medium_icon_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'medium'))
			return;
		
		switch ($item->medium)
		{
			case Link_Model::MEDIUM_SINGLE_FIBER:
			case Link_Model::MEDIUM_MULTI_FIBER:
				return html::image(array
				(
					'src' => 'media/images/icons/ifaces/sfp.png',
					'title' => Link_Model::get_medium_type($item->medium)
				));
			break;
		
			case Link_Model::MEDIUM_CABLE:
				return html::image(array
				(
					'src' => 'media/images/icons/ifaces/tp.png',
					'title' => Link_Model::get_medium_type($item->medium)
				));
			break;
		}
	}

	/**
	 * Callback function to print type of sequence
	 *
	 * @author Jan Dubina, Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function sequence_type_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		return Sequence_Model::get_type($item->$name);
	}
	
	/**
	 * Callback function to print SMS receiver
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function sms_receiver_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('receiver_id', 'receiver')))
			return;
		
		if ($item->receiver_id && test::object_has_attribute($item, 'receiver_name'))
		{
			return html::anchor(
				url_lang::base().'users/show/'.$item->receiver_id,
				$item->receiver_name,
				array('title' => $item->receiver)
			);
		}
		else
			return $item->receiver;
		
	}

	/**
	 * Callback function to print SMS sender
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function sms_sender_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('sender_id', 'sender')))
			return;
		
		if ($item->sender_id && test::object_has_attribute($item, 'sender_name'))
		{
			return html::anchor(
				url_lang::base().'users/show/'.$item->sender_id,
				$item->sender_name,
				array('title' => $item->sender)
			);
		}
		else
			return $item->sender;
	}
        
    /**
	 * Callback field for member name. Leaves blank name if needed.
	 * 
	 * @author Jiri Svitak
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function ticket_member_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array($name, 'member_id')))
			return;
		
		if ($item->member_id)
		{
			return html::anchor("members/show/$item->member_id", $item->$name);
		}
		else
		{
			return $item->$name;
		}
	}

    /**
	 * Callback field for ticket agreed date
	 * 
	 * @author Jakub Juracka
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function ticket_agreed_date_field($item, $name)
	{
		// check object has required attribute
		if (!test::object_has_attribute($item, $name))
			return;

		$dt = $item->$name;

		if(test::object_has_attributes($item, array('planned_date_start', 'planned_date_end')) && 
			$item->planned_date_start && 
			$item->planned_date_end && 
			$item->$name)
		{
			$start = strtotime($item->planned_date_start ?? "");
			$end = strtotime($item->planned_date_end ?? "");
			$agreed = strtotime($item->$name ?? "");
			$agreed_rounded = strtotime(date('Y-m-d', $agreed ?? ""));

			if($agreed_rounded >= $start && $agreed_rounded <= $end)
			{
				return "<div style='color:green;' class='tooltip center'>" . date::user_friendly_datetime($dt) . '<span>' .  date::pretty($dt).' '.date::pretty_time($dt) . '</span>' . '</div>';
			}
			else
			{
				return "<div style='color:red;' class='tooltip center'>" . date::user_friendly_datetime($dt) . '<span>' .  __('Out of planned term').": " . date::pretty($dt).' '.date::pretty_time($dt) . '</span>' . '</div>';
			}
		}
		else if($item->$name)
		{
			return "<div class='tooltip center'>" . date::user_friendly_datetime($dt) . '<span>' .  date::pretty($dt).' '.date::pretty_time($dt) . '</span>' . '</div>';
		}
	}

    /**
	 * Callback field for ticket last change date
	 * 
	 * @author Jakub Juracka
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function ticket_last_change_datetime($item, $name)
	{
		$event = strtotime($item->$name ?? "");

		if(!$event)
		{
			return;
		}

		if($event > strtotime('-3 days'))
		{
			return '<label style="color: green;">' . date('d. m. Y H:i', $event) . '</label>';
		}
		else if($event > strtotime('-7 days'))
		{
			return '<label style="color: orange;">' . date('d. m. Y H:i', $event) . '</label>';
		}
		else
		{
			return '<label style="color: black;">' . date('d. m. Y H:i', $event) . '</label>';
		}
	}
        
        
	/**
	 * Callback function to print priority of ticket
	 * 
	 * @author Jakub Juračka
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function ticket_priority_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;

		$id_priority = $item->$name;

		$ticket_model = new Ticket_Model();

		$priority = __($ticket_model->get_ticket_priority($id_priority));

		if($id_priority == Ticket_Model::PRIORITY_HIGH)
		{
			return "<div class='ticket-priority tooltip'><img src='/media/images/icons/priority_high.png'/><span>$priority</span></div>";
		}
		elseif($id_priority == Ticket_Model::PRIORITY_MEDIUM)
		{
			return "<div class='ticket-priority tooltip'><img src='/media/images/icons/priority_normal.png'/><span>$priority</span></div>";
		}
		else
		{
			return "<div class='ticket-priority tooltip'><img src='/media/images/icons/priority_low.png'/><span>$priority</span></div>";
		}
	}
        
        /**
	 * Callback function to print state of ticket
	 * 
	 * @author Jakub Juračka
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function ticket_state_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
			
		$value = '';
		
		$id_state = $item->$name;
		
		$ticket = new Ticket_Model(isset($item->id) ? $item->id : null);
		$state = $ticket->get_ticket_state($id_state);

		$has_report = $ticket->id && count($ticket->job_reports) ? TRUE : FALSE;

		switch($id_state)
		{
			case Ticket_Model::STATE_NEW:
				$value .= '<span style="color: #000">' . __($state) . '</span>';
				break;

			case Ticket_Model::STATE_PLANNED:
				$value .= '<b><span style="color: #005cf0">' . __($state) . '</span></b>';
				break;

			case Ticket_Model::STATE_AGREED:
				$value .= '<b><span style="color: #7f00ba">' . __($state) . '</span></b>';
				break;

			case Ticket_Model::STATE_IN_PROGRESS:
				$value .= '<b><span style="color: #f00">' . __($state) . '</span></b>';
				break;
			
			case Ticket_Model::STATE_DONE:
				if($ticket->is_auto_closed())
					$value .= '<b><span style="color: #009c29">' . __('Auto-closed') . '</span></b>';
				else
					$value .= '<b><span style="color: #009c29">' . __($state) . '</span></b>';
				break;

			case Ticket_Model::STATE_FOR_INVOICING:
				$value .= '<b><span style="color: #9c0278">' . __($state) . '</span></b>';
				break;

			case Ticket_Model::STATE_MAKE_CONTRACT:
				$value .= '<b><span style="color: #9c0278">' . __($state) . '</span></b>';
				break;

			case Ticket_Model::STATE_WAITING:
				$value .= '<b><span class="tooltip" style="color: #c77716">' . __($state) . '<span style="font-weight:normal;">' .  __("Auto-close") . ": " . $ticket->auto_close_date . '</span></span></b>';
				break;
				
			default:
				$value .= $id_state;
				break;
		}

		if(Settings::get('works_enabled') && in_array($id_state, [
			Ticket_Model::STATE_DONE,
			Ticket_Model::STATE_IN_PROGRESS,
			Ticket_Model::STATE_WAITING,
			Ticket_Model::STATE_FOR_INVOICING,
			Ticket_Model::STATE_MAKE_CONTRACT
		]))
		{
			$value .= $has_report ? 
				'&nbsp;<span title="' . __("Report exists") .  '"><img style="width: 10px;" src="/media/images/icons/activate.png"></img></span>' : 
				'&nbsp;<span title="' . __("Report not exists") .  '"><img src="/media/images/icons/required.gif"></img></span>';
		}
		
		return $value;
	}
        
    /**
	 * Callback function to print type of ticket
	 * 
	 * @author Jakub Juračka
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function ticket_type_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		$enum_model = new Enum_type_Model();
		return $enum_model->get_value($item->$name);
	}
        
    /**
	 * Callback function to print ticket type/title - Title is preffered
	* 
	 * @author Jakub Juračka
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function ticket_type_title_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array($name, 'title')))
			return;

		$title = $item->title;
		$enum_model = new Enum_type_Model();
		
		if(!$title)
			return $enum_model->get_value($item->$name);
		else
			return '<div class="tooltip"><i>'.$title.'</i><span>' .__('Type').': ' . $enum_model->get_value($item->$name) . '</span></div>';
	}
        
    /**
	 * Callback function to print ticket comment/title - Title is preffered
	* 
	 * @author Jakub Juračka
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function ticket_comment_title ($item, $name, $args = [])
	{
		if(!isset($item->title))
		{
			return self::limited_text($item, $name, $args);
		}

		$title = $item->title;
		$comment = $item->$name;
		if($comment)
			return '<div class="tooltip"><i>'.$title.'</i><span class="big">' . $comment . '</span></div>';
		else
			return '<i>' . $title . '</i>';
	}
        
    /**
	 * Callback function to show colored datetime in human format
	 * 
	 * @author Jakub Juračka
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function ticket_upper_limit_datetime($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array($name, 'state')))
			return;
		
		if($item->state == Ticket_Model::STATE_DONE)
		{
			return date::pretty($item->$name).' '.date::pretty_time($item->$name);
		}
	
		$secToDaysMultiply = 60*60*24;

		$current = strtotime("now");
		$datetime = strtotime($item->$name);
		$diff = $datetime - $current;
		
		$days = (int) ($diff / $secToDaysMultiply);

		if($days < 3)
		{
			return '<span style="color: #f00">' . date::pretty($item->$name).' '.date::pretty_time($item->$name) . '</span>';
		}
		elseif($days >= 0 && $days <= 7)
		{
			return '<span style="color: #c9bc00">' . date::pretty($item->$name).' '.date::pretty_time($item->$name) . '</span>';
		}
		else
		{
			return '<span style="color: #009c29">' . date::pretty($item->$name).' '.date::pretty_time($item->$name) . '</span>';
		}
	}

	/**
	 * Callback for traffic field
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function traffic_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		return network::size($item->$name);
	}
	
	/**
	 * Callback function to download traffic
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function traffic_download_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		return network::size($item->$name).' '.html::image(array('src' => url::base().'media/images/icons/download.png'));
	}
	
	/**
	 * Callback function to upload traffic
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function traffic_upload_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		return html::image(array('src' => url::base().'media/images/icons/upload.png')).' '.network::size($item->$name);
	}
	
	/**
	 * Callback for transfer
	 *
	 * @author Ondrej Fibich
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function transfer_link($item, $name)
	{
		if (test::object_has_attributes($item, array('transfer_id', 'amount')) && $item->transfer_id)
		{
			return html::anchor(
					'transfers/show/' . $item->transfer_id,
					number_format($item->amount  ?? 0, 2, ',', ' ') .
					' ' . __(Settings::get('currency'))
			);
		}
	}

	/**
	 * Callback to print value of used (e. g. used of ip addresses in subnet)
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function used_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'used'))
			return;
		
		$color = '';

		if ($item->used > 80)
			$color = 'red';

		if ($item->used < 20)
			$color = 'green';

		return ($color != '') ?
				'<span style="color: '.$color.'">'.$item->used.' %</span>' :
				$item->used.' %';
	}

	/**
	 * Callback function to print traffic field in ulogd
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function ulogd_traffic_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('member_id', 'ip_address')))
			return;
		
		$value = "<span";
		
		if (!$item->member_id && network::ip_address_in_ranges($item->ip_address))
			$value .= " class='red'";
		
		$value .= ">" . self::traffic_field($item, $name) . "</span>";
		
		return $value;
	}

	/**
	 * Callback function to print order number field in ulogd
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @param array $args
	 * @return string
	 */
	public static function ulogd_order_number_field($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('member_id', 'ip_address')))
			return;
		
		$value = "<span";
		
		if (!$item->member_id && network::ip_address_in_ranges($item->ip_address))
			$value .= " class='red'";
		
		$value .= ">" . self::order_number_field($item, $name, $args) . "</span>";
		
		return $value;
	}

	/**
	 * Callback function to print ip address field in ulogd
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function ulogd_ip_address_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('member_id', 'ip_address')))
			return;
		
		$value = "<span";
		
		if (!$item->member_id && network::ip_address_in_ranges($item->ip_address))
			$value .= " class='red'";
		
		$value .= ">" . $item->ip_address . "</span>";
		
		return $value;
	}

	/**
	 * Callback function to print member field in ulogd
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @param array $args
	 * @return string
	 */
	public static function ulogd_member_field($item, $name, $args = array())
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('member_id', 'ip_address')))
			return;
		
		$value = "<span";
		
		if (!$item->member_id && network::ip_address_in_ranges($item->ip_address))
			$value .= " class='red'";
		
		$value .= ">" . self::member_field($item, $name, $args) . "</span>";
		
		return $value;
	}
	
	/**
	 * Callback field for user name of user given by id.
	 * 
	 * @author Ondřej Fibich
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function user_id_log_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'user_id'))
			return;
			
		$value = '';
		
		$user = new User_Model($item->user_id);

		if ($user->id)
		{
			$value .= html::anchor('users/show/'.$user->id, $user->get_full_name());
			$value .= ' ';
			$value .= html::anchor('logs/show_by_user/'.$user->id, html::image(array

			(
				'src' => 'media/images/icons/history.png',
				'title' => __('Show user actions')
			)));
		}
		else
		{
			$value .= $item->user_id;
		}
		
		return $value;
	}
	
	/**
	 * Callback for values of log
	 * 
	 * @author Ondřej Fibich
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function value_log_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'values'))
			return;
			
		$value = '';
		
		if (!empty($item->values))
		{
			$array = json_decode($item->values);

			foreach ($array as $key => $value)
			{
				$value .= htmlspecialchars($key) .' = '.
				     htmlspecialchars($value ?? "") . '<br />';
			}
		}
		
		return $value;
	}

	/**
	 * Callback for verified contact
	 * 
	 * @author Ondřej Fibich
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function verified_contact($item , $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('type', 'value')))
			return;
		
		if ($item->type == Contact_Model::TYPE_EMAIL)
		{
			if (test::object_has_attribute($item, 'verify') && $item->verify == 1)
			{
				return "<span class=\"more\" title=\"".__('Contact verified')."\">" . $item->value."</span>";
			}
			else
			{
				return "<span class=\"more notverified\" title=\"".__('Contact not verified')."\">" . $item->value."</span>";
			}
		}

		return $item->value;
	}
	
	/**
	 * Callback function to print VLANS count with preview of names
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function vlans_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'vlans_count'))
			return;
		
		if ($item->vlans_count && test::object_has_attribute($item, 'vlans'))
			return '<span class="help" title="'.$item->vlans.'">'.$item->vlans_count.'</span>';
		else
			return $item->vlans_count;
	}

	/**
	 * Callback function to show vote as image
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function vote($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('vote', 'id')))
			return;
		
		switch ($item->vote)
		{
			case 1:
				$img = 'agree';
				break;
			case -1:
				$img = 'disagree';
				break;
			case 0:
				$img = 'abstain';
				break;
		}
		
		return html::image(array
		(
			'src'	=> 'media/images/states/' . $img . '.png',
			'alt'	=> __($img),
			'title'	=> __($img),
			'id'	=> 'i' . $item->id
		));
	}

	/**
	 * Callback to print work report state
	 * 
	 * @author Jakub Juracka
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function work_report_state($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;

		$jrm = new Job_report_Model();

		switch($item->$name)
		{
			case Job_report_Model::STATE_NEW:
				return '<span style="color: blue">' . $jrm->get_enum_state($item->$name) . "</span>";
				break;
			case Job_report_Model::STATE_CLOSED:
				return '<span style="color: green">' . $jrm->get_enum_state($item->$name) . "</span>";
				break;
			case Job_report_Model::STATE_FOR_INVOICING:
				return '<span style="color: red">' . $jrm->get_enum_state($item->$name) . "</span>";
				break;
			case Job_report_Model::STATE_INVOICED:
				return '<span style="color: green">' . $jrm->get_enum_state($item->$name) . "</span>";
				break;
		}
	}
	
	/**
	 * Callback to print vote state with vote comments as title
	 *
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function vote_state_field ($item, $name)
	{
	    $value = '';
	
		if(!property_exists($item, 'report_state') || $item->report_state === NULL)
		{
			// check object has required attributes
			if (!test::object_has_attributes($item, array('state', 'agree_count', 'disagree_count', 'abstain_count')))
				return;
			
			$value .= "<span style='color: ".Vote_Model::get_state_color($item->state)."'>";
			$value .= Vote_Model::get_state_name($item->state);
			$value .= "</span>";
			
			$value .= " (";
			
			if (test::object_has_attribute($item, 'vote_comments'))
			{
				$value .= self::work_report_state($item, 'report_state');
			}
			
			$value .= '<span style="color: green">'.$item->agree_count.'</span>';
			$value .= '/';
			$value .= '<span style="color: red">'.$item->disagree_count.'</span>';if(property_exists($item, 'report_state') && $item->report_state !== NULL)
			$value .= '/';
			$value .= $item->abstain_count;
				
			if (test::object_has_attribute($item, 'vote_comments'))
			{
				$value .= "<span style='color: ".Vote_Model::get_state_color($item->state)."'>";
				$value .= Vote_Model::get_state_name($item->state);
				$value .= "</span>";
				
				$value .= " (";
				
				if (property_exists($item, 'vote_comments'))
				{
					$value .= "<span title='$item->vote_comments' class='help'>";
				}
				
				$value .= '<span style="color: green">'.$item->agree_count.'</span>';
				$value .= '/';
				$value .= '<span style="color: red">'.$item->disagree_count.'</span>';
				$value .= '/';
				$value .= $item->abstain_count;
					
				if (property_exists($item, 'vote_comments'))
				{
					$value .= "</span>";
				}
				
				$value .= ")";
			}
		}
		else
			$value .= self::work_report_state($item, 'report_state');
		
		return $value;
	}
	
	/**
	 * Callback function to print week
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function week_field ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('week', 'year')))
			return;
		
		$start = date::start_of_week($item->week, $item->year);
		$end = date::end_of_week($item->week, $item->year);
		
		return '<span title="'.$start. ' - ' . $end.'">'.$item->week.'.</span>';
	}
	
	/**
	 * Callback field for correct view of whitelisted option of ip address.
	 * 
	 * @author Jiri Svitak
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function whitelisted_field($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'whitelisted'))
			return;
		
		switch ($item->whitelisted)
		{
			case Ip_address_Model::PERMANENT_WHITELIST:
				return __('Permanent whitelist');
			break;
			case Ip_address_Model::TEMPORARY_WHITELIST:
				return __('Temporary whitelist');
			break;
			default:
				return __('No whitelist');
		}
	}
	
	/**
	 * Callback function to print mode of wireless interface
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function wireless_mode ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		return Iface_Model::get_wireless_mode($item->$name);
	}
	
	/**
	 * Callback function to print frequence of wireless segment
	 * 
	 * @author Michal Kliment
	 * @param type $item
	 * @param type $name 
	 * @return string
	 */
	public static function wireless_segment_frequence ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('channel', 'frequence')))
			return;
		
		$class = $title = '';
		
		if ($item->channel != '')
		{
			$class = 'help';
			$title = __('Channel %s', $item->channel);
		}
		
		return "<span class='$class' title='$title'>$item->frequence MHz</span>";
	}
	
	/**
	 * Callback function to print norm of wireless segment
	 * 
	 * @author Michal Kliment
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function wireless_link_norm ($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'wireless_norm'))
			return;
		
		return Link_Model::get_wireless_norm($item->wireless_norm);
	}
	
	/**
	 * Callback for true false values.
	 *
	 * @author Ondrej Fibich
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function work_approved($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		$bool = $item->$name;
		
		return html::image(array
		(
			'src' => 'media/images/states/' . ($bool ? 'agree.png' : 'disagree.png')
		));
	}
	
	/**
	 * Callback for work report rating
	 *
	 * @author Ondrej Fibich
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function work_report_rating($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
		
		$rating = $item->$name;
		
		if (is_numeric($rating) && test::object_has_attribute($item, 'transfer_id'))
		{
			return html::anchor(
					'transfers/show/'.$item->transfer_id,
					number_format($rating, 2, ',', ' ').' '.
					__(Settings::get('currency'))
			);
		}
		else
		{
			return '<span class="red">' . $rating . '</span>';
		}
	}
	
	/**
	 * Callback for work report type
	 *
	 * @author Ondrej Fibich
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function work_report_type($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, $name))
			return;
			
		$value  = '';
		
		$type = $item->$name;
		
		if ($type && preg_match("/^[0-9]{4}-[0-9]{1,2}$/", $type))
		{
			$date = explode('-', $type);
			
			$value .= '<span title="' . __('Work report per month') . '" class="more">' . __('MWR', '', 3) . '</span> ';
			$value .= __('for', '', 1);
			$value .= ' <b>' . __(date::$months[intval($date[1])]) . ' ' . $date[0] . '</b>';
		}
		else if(!$type && property_exists($item, 'ticket_id') && $item->ticket_id)
		{
			$value .= "<span>" . html::anchor("ticket_system/show/" . $item->ticket_id, __('Disposable ticket report') . " [$item->ticket_id]") . "</span>";
		}
		elseif (test::object_has_attributes($item, array('date_from', 'date_to')))
		{
			$value .= '<span title="' . __('Grouped works') . '" class="more">' . __('GW', '', 3) . '</span> ';
			$value .= __('since', '', 1) . ' ';
			$value .= date('j.n.Y', strtotime($item->date_from)) . ' ';
			$value .= __('until', '', 1) . ' ';
			$value .= date('j.n.Y', strtotime($item->date_to));
		}
		
		return $value;
	}
	
	/**
	 * Callback for work report hours
	 *
	 * @author Jakub Juracka
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function job_report_hours($item, $name)
	{
		if(test::object_has_attribute($item, $name) && $item->$name)
		{
			return round($item->$name, 2) . " h";
		}
		else if(test::object_has_attribute($item, 'workers_hours') && $item->workers_hours)
		{
			$hs = explode(',', $item->workers_hours);
			$total = 0;

			foreach($hs as $h)
			{
				$t = strtotime("$h");
				// Add hours
				$total += intval(date('H', $t));
				// Add minutes
				$total += intval(date('i', $t)) / 60;
			}

			$h = intval($total);
			$m = (round($total,2) - $h) * 60;

			return $h . ":" . $m;
		}
	}

	/**
	 * Callback for kilometres values
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function kilometer_field($item, $name)
	{
		return round($item->$name ?? 0, 2) . ' km';
	}
	
	/**
	 * Callback for work reports. Displayes votes of a voter on a report.
	 *
	 * @author Ondrej Fibich
	 * @param object $item
	 * @param string $name 
	 * @return string
	 */
	public static function votes_of_voter($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attributes($item, array('user_id', 'id')))
			return;
			
		$value = '';
		
		static $job_report_model = NULL;

		if($item->report_state !== NULL)
		{
			return;
		}
		
		if ($job_report_model == NULL)
		{
			$job_report_model = new Job_report_Model();
		}
		
		$votes = $job_report_model->get_votes_of_voter_on_work_report(
				$item->id, Session::instance()->get('user_id')
		);
		
		if (!$votes->count())
			return;
		
		$tvotes = array
		(
			Vote_Model::DISAGREE => 0,
			Vote_Model::ABSTAIN => 0,
			Vote_Model::AGREE => 0
		);
		$count_votes = 0;
		$icon = 'abstain';
		
		foreach ($votes as $vote)
		{
			if ($vote->id)
			{
				$count_votes++;
				$tvotes[$vote->vote]++;
			}
		}
		
		if ($count_votes > 0)
		{
			$max = max(array
			(
				$tvotes[Vote_Model::DISAGREE],
				$tvotes[Vote_Model::AGREE],
				$tvotes[Vote_Model::ABSTAIN]
			));
			
			if ($max == $tvotes[Vote_Model::DISAGREE])
			{
				$icon = 'disagree';
			}
			else if ($max == $tvotes[Vote_Model::AGREE])
			{
				$icon = 'agree';
			}
		}
	
		$value .= '<img alt="voted" src="' . url::base() . '/media/images/states/' . $icon . '.png" title="';
		
		if ($count_votes > 0)
		{
			$value .= __('You have voted in') . ' ' . $count_votes . ' ' . __('of') . ' ' . $votes->count() . "\n";
			$value .= __('Your votes') . ': ' . $tvotes[Vote_Model::AGREE] . '/' 
				. $tvotes[Vote_Model::DISAGREE] . '/' . $tvotes[Vote_Model::ABSTAIN];
			$value .= ' (' . __('Agree') . '/' . __('Disagree') . '/' . __('Abstain') . ')';
		}
		
		$value .= '" />';
		
		return $value;
	}
	
	/**
	 * Replaces {ip_address} tag with device's first IP address
	 * 
	 * @param string $url_pattern	URL pattern
	 * @param integer $device_id	Device ID
	 * @return string
	 */
	public static function device_active_link_url_prepare($url_pattern, $device_id)
	{
		$controller = Controller::instance();
		$dm = new Device_Model($device_id);
		$ip_address_model = new Ip_address_Model();
		$service_ip_address = $dm->get_service_ip_address(NULL, FALSE);
		
		// replace {ip_address}
		if ($service_ip_address)
		{
			$url_pattern = str_replace('{ip_address}', $service_ip_address->ip_address, $url_pattern ?? "");
			
			$sm = new Subnet_Model();
			$subnet = $sm->get_subnet_of_ip_address($service_ip_address->ip_address);
			
			if ($subnet && $subnet->id)
			{
				$gw = $dm->get_gateway_of_subnet($subnet->id);
				
				if ($gw && $gw->id)
				{
					$gw_ip = $ip_address_model->get_ip_addresses_of_device($gw->id);
					
					if ($gw_ip->current() && $gw_ip->current()->ip_address)
					{
						$url_pattern = str_replace('{gateway_ip}', $gw_ip->current()->ip_address, $url_pattern ?? "");
					}
				}
			}
		}
		
		if ($controller->acl_check_view('Devices_Controller', 'login') && 
			$dm->login)
		{
			$url_pattern = str_replace('{login}', $dm->login, $url_pattern ?? "");
		}
		
		if ($controller->acl_check_view('Devices_Controller', 'password') && 
			$dm->password)
		{
			$url_pattern = str_replace('{password}', $dm->password, $url_pattern ?? "");
		}
		
		return $url_pattern;
	}
	
	/**
	 * Callback for printing device's active links
	 * 
	 * @param object $item
	 * @param string $name
	 * @return string
	 */
	public static function device_active_links($item, $name)
	{
		// check object has required attributes
		if (!test::object_has_attribute($item, 'id'))
			return;
		
		$device_active_links_model = new Device_active_link_Model();
		
		$active_links = $device_active_links_model->get_device_active_links($item->id);
		
		$links = array();
		
		foreach ($active_links AS $al)
		{
			$link = '';
			
			if (($name == 'show_by_user' && $al->show_in_user_grid) ||
				($name == 'device_grid' && $al->show_in_grid) ||
				$name == 'device_show'
				)
			{
				$url = callback::device_active_link_url_prepare(htmlspecialchars_decode($al->url_pattern), $item->id);

				if ($url !== NULL)
				{
					if ($al->as_form)
					{
						// create link using POST method
						$p = explode('?', $url);
						
						if (isset($p[0]))
						{
							$url = $p[0];
						}

						if (isset($p[1]))
						{
							// create form
							parse_str($p[1], $qs);
							
							$link = '<form target="_blank" action="'.$url.'" method="post" enctype="multipart/form-data">';
						
							foreach ($qs AS $k => $v)
							{
								$link .= '<input type="hidden" name="'.$k.'" value="'.$v.'">';
							}

							$link .= '<a class="as_form" href="'.$url.'" title="'.$al->title.'">'.($al->name? $al->name : $url).'</a></form>';
						}
					}
					else
					{
						// create link using GET method
						$link = '<div><a href="'.$url.'" title="'.$al->title.'" target="_blank">'.($al->name? $al->name : $url).'</a></div>';
					}
					
					if ($link)
					{
						$links[] = $link;
					}
				}
			}
		}
		return implode($links);
	}

	/**
	 * Function displaying comment for address point and contact
	 * 
	 * @author Filip Miskarik
	 * @param int $address_point_id
	 * @param int $contact_id
	 * @return string
	 */
	public static function get_comment_ap($address_point_id, $contact_id)
	{
		$address_points_contact_model = new Address_points_contact_Model();
		return $address_points_contact_model->get_comment($address_point_id, $contact_id);
	}
	
	/**
	 * Function displaying comment for user and contact
	 * 
	 * @author Filip Miskarik
	 * @param int $user_id
	 * @param int $contact_id
	 * @return string
	 */
	public static function get_comment_user($user_id, $contact_id)
	{
		$users_contacts_model = new Users_contacts_Model();
		return $users_contacts_model->get_comment($user_id, $contact_id);
	}

	/**
	 * Function displaying permission edit status
	 * 
	 * @author Filip Miskarik
	 * @param object $edit
	 * @return string
	 */
	public static function permission_edit($edit)
	{
		// check object has required attributes
		if (!test::object_has_attribute($edit, 'edit'))
			return;
		
		if($edit->edit == '1')
		{
			return __('Enabled');
		}
		else if ($edit->edit == '0')
		{
			return __('denied');
		}
	}

	
	/**
	 * Function displaying device state with down time
	 * 
	 * @author Filip Miskarik
	 * @param type $device
	 * @return string
	 */
	public static function device_monitoring_state($device)
	{
		// check object has required attributes
		if (!test::object_has_attribute($device, 'id'))
			return;
			
		$value = '';
		
		$monitor_host_model = new Monitor_host_Model();
		$monitor_host = $monitor_host_model->get_host($device->id);
		
		$interval = date::interval(date('Y-m-d H:i:s'), $monitor_host->state_changed_date);
		// don't print days
		unset($interval['days']);
		
		$units = array
		(
				'y' => 'year',
				'm' => 'month',
				'd' => 'day',
				'h' => 'hour',
				'i' => 'minute',
				's' => 'second'
		);
		
		// short output?
		$short = (isset($args[0]) && $args[0] == 'short');
					
		$pieces = array();
		foreach ($interval as $unit => $val)
		{
			// do not work with empty values (fixes #412)
			if (empty($val))
			{
				continue;
			}
			
			// make plural (if needed) and translate
			$unit = strtolower(__($units[$unit]. (($val > 1) ? 's' : '')));

			// create short output (if needed)
			if ($short)
			{
				$unit = substr($unit,0,1);
			}
			
			$pieces[] = $val.' '.$unit;
		}
		
		if($monitor_host->state == 1)
		{
			$value .= '<span style="color: green">Online</span>';
			$value .= ' | ' . implode(' ', array_slice($pieces, 0, 3));
		}
		else
		{
			$value .= '<span style="color: red">Offline</span>';
			$value .= ' | ' . implode(' ', array_slice($pieces, 0, 3));
		}
		
		return $value;
	}

}
