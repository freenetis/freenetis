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

define("PVI_MODELS_PATH", APPPATH . "libraries/parser_vodafone_invoice_models");

require_once PVI_MODELS_PATH . "/Bill_Data.php";
require_once PVI_MODELS_PATH . "/Services.php";
require_once PVI_MODELS_PATH . "/Call_Service.php";
require_once PVI_MODELS_PATH . "/Vpn_Call_Service.php";
require_once PVI_MODELS_PATH . "/Fixed_Call_Service.php";
require_once PVI_MODELS_PATH . "/Sms_Service.php";
require_once PVI_MODELS_PATH . "/Mms_Service.php";
require_once PVI_MODELS_PATH . "/Internet_Service.php";
require_once PVI_MODELS_PATH . "/Pay_Service.php";
require_once PVI_MODELS_PATH . "/Thirdparty_Pay_Service.php";
require_once PVI_MODELS_PATH . "/Roaming_Call_Service.php";
require_once PVI_MODELS_PATH . "/Roaming_Fixed_Call_Service.php";
require_once PVI_MODELS_PATH . "/Roaming_Sms_Service.php";
require_once PVI_MODELS_PATH . "/Roaming_Mms_Service.php";
require_once PVI_MODELS_PATH . "/Roaming_Internet_Service.php";


/**
 * Cílem parseru je získat informace o faktuře, fakturovaných telefoních číslech
 * a o službách které byly číslům poskytnuty.
 * 
 * TENTO PARSER JE POUŽÍVÁN NA FAKTURY Z VODAFONE ONENET V XML
 *
 * @author David Raška - jeffraska(at)gmail(dot)com
 * @version 1.1
 */
class Vodafone_Onenet_Xml extends Parser_Phone_Invoice
{
	/*
	 * Service type constants
	 */
	const TYPE_UNKNOWN				= 0;
	const TYPE_CALL					= 1;
	const TYPE_VPN_CALL				= 2;
	const TYPE_FIXED_CALL			= 3;
	const TYPE_SMS					= 4;
	const TYPE_MMS					= 5;
	const TYPE_INTERNET				= 6;
	const TYPE_ROAMING_CALL			= 7;
	const TYPE_ROAMING_FIXED_CALL	= 8;
	const TYPE_ROAMING_SMS			= 9;
	const TYPE_ROAMING_MMS			= 10;
	const TYPE_ROAMING_INTERNET		= 11;
	const TYPE_PAY					= 12;
	const TYPE_THIRDPARTY_PAY		= 13;
	const TYPE_TOTAL_COST			= 14;
	
	private static $type_rules = array
	(
		'Aktivace' => array
		(
			'default' => self::TYPE_PAY
		),
		
		'Jednorázová sleva' => array
		(
			'default' => self::TYPE_PAY
		),
		
		'Jednorázové poplatky' => array
		(
			'default' => self::TYPE_PAY
		),
		
		'MMS' => array
		(
			'descriptions' => array
			(
				'MMS do národních sítí' => self::TYPE_MMS,
				'MMS do zahraničí' => self::TYPE_ROAMING_MMS,
			),
			'description_prefixes' => array
			(
				'MMS Roaming' => self::TYPE_ROAMING_MMS,
			),
			'default' => self::TYPE_ROAMING_MMS,
		),
		
		'Mezinárodní volání' => array
		(
			'description_prefixes' => array
			(
				'Mezinár. volání z mobilní sítě do mobilní - ' => self::TYPE_ROAMING_CALL,
				'Mezinár. volání z mobilní sítě do pevné - ' => self::TYPE_ROAMING_FIXED_CALL,
				'Z mobilní sítě do mobilní - ' => self::TYPE_ROAMING_CALL,
				'Z mobilní sítě do pevné - ' => self::TYPE_ROAMING_FIXED_CALL,
			),
			'default' => self::TYPE_ROAMING_CALL,
		),
		
		'Národní volání' => array
		(
			'descriptions' => array
			(
				'Z mobilní do mobilní sítě Vodafonu' => self::TYPE_CALL,
				'Z mobilní do ostatních národních mobilních sítí' => self::TYPE_CALL,
				'Z mobilní do ostatních národních pevných sítí' => self::TYPE_FIXED_CALL,
				'Z mobilní do pevné sítě Vodafonu' => self::TYPE_FIXED_CALL,
				'Do pevné sítě Vodafonu' => self::TYPE_FIXED_CALL,
			),
			'default' => self::TYPE_CALL,
		),
		
		'Paušální měsíční poplatky' => array
		(
			'default' => self::TYPE_PAY
		),
		
		'Poplatek za uživatele' => array
		(
			'default' => self::TYPE_PAY
		),
		
		'Používání služeb' => array
		(
			'descriptions' => array
			(
				'Internet v mobilu naplno' => self::TYPE_INTERNET,
				'Připojení na den' => self::TYPE_INTERNET,
			),
			'description_prefixes' => array
			(
				'Připojení pro mobil - ' => self::TYPE_INTERNET,
				'Internet Roaming - ' => self::TYPE_ROAMING_INTERNET,
				'Mobilní připojení ' => self::TYPE_INTERNET,
				'OneNet data v zahraničí ' => self::TYPE_ROAMING_INTERNET,
				'OneNet Data v zahraničí ' => self::TYPE_ROAMING_INTERNET,
				'OneNet Mobilní připojení ' => self::TYPE_INTERNET,
				'WAP Roaming' => self::TYPE_ROAMING_INTERNET,
			),
			'description_regexps' => array
			(
				'/Internet.*v mobilu naplno/' => self::TYPE_INTERNET,
			),
			'default' => self::TYPE_PAY
		),
		
		'Premium SMS' => array
		(
			'descriptions' => array
			(
				'Zátěžové SMS služby (televizní hlasování)' => self::TYPE_THIRDPARTY_PAY,
				'objednací SMS' => self::TYPE_SMS,
				'Speciální služby na bázi Premium SMS' => self::TYPE_THIRDPARTY_PAY,
				'Dárcovská SMS' => self::TYPE_THIRDPARTY_PAY,
				'Prémiové služby' => self::TYPE_THIRDPARTY_PAY,
				'SMS E-mail' => self::TYPE_SMS,
				'M-banka' => self::TYPE_SMS,
			),
			'default' => self::TYPE_THIRDPARTY_PAY
		),
		
		'Roamingové volání' => array
		(
			'default' => self::TYPE_ROAMING_CALL,
		),
		
		'SMS' => array
		(
			'descriptions' => array
			(
				'SMS v síti Vodafone' => self::TYPE_SMS,
				'SMS mimo síť Vodafone' => self::TYPE_SMS,
				'SMS do zahraničí' => self::TYPE_ROAMING_SMS,
				'SMS Roaming příchozí' => self::TYPE_ROAMING_SMS,
			),
			'description_prefixes' => array
			(
				'SMS Roaming ' => self::TYPE_ROAMING_SMS,
			),
			'default' => self::TYPE_ROAMING_SMS,
		),
		
		'Vnitrofiremní volání' => array
		(
			'default' => self::TYPE_VPN_CALL,
		),
		
		'Volání na barevné linky' => array
		(
			'default' => self::TYPE_CALL,
		),
		
		'Zvýhodněné destinace' => array
		(
			'default' => self::TYPE_PAY,
		),
	);
	
	const SERVICE_DELIMETER = ' - ';
	
	const TOTAL_SUM_DESCRIPTION = 'Účtováno celkem za Používání služeb a ostatní poplatky';
	
	private static $roaming_types = array
	(
		self::TYPE_ROAMING_CALL,
		self::TYPE_ROAMING_FIXED_CALL,
		self::TYPE_ROAMING_INTERNET,
		self::TYPE_ROAMING_MMS,
		self::TYPE_ROAMING_SMS,
	);
	
	private static $internet_types = array
	(
		self::TYPE_INTERNET,
		self::TYPE_ROAMING_INTERNET
	);
	
	private static $str_lists = array();
	
	private static function get_type($line, $description)
	{
		if (array_key_exists($line, self::$type_rules))
		{
			$rules = self::$type_rules[$line];
			
			if (array_key_exists('descriptions', $rules) &&
				array_key_exists($description, $rules['descriptions']))
			{
				return $rules['descriptions'][$description];
			}
			
			if (array_key_exists('description_prefixes', $rules))
			{
				foreach ($rules['description_prefixes'] as $prefix => $type)
				{
					if (text::starts_with($description, $prefix))
						return $type;
				}
			}
			
			if (array_key_exists('description_regexps', $rules))
			{
				foreach ($rules['description_regexps'] as $regexp => $type)
				{
					if (preg_match($regexp, $description))
						return $type;
				}
			}
			
			if (array_key_exists('default', $rules))
				return $rules['default'];
		}
		
		return self::TYPE_PAY;
	}
	
	private static function is_roaming($type)
	{
		return in_array($type, self::$roaming_types);
	}
	
	private static function is_internet($type)
	{
		return in_array($type, self::$internet_types);
	}

	/**
     * Parsovací funkce.
     *
     * @param string $text		       Text k parsování(vstup)
     * @param boolean $integrity_test_enabled  Povolení testování integrity čísel
     *					       v podrobných výpisech
     * @return Bill_Data Data faktury
     * @throws Exception Při chybě při parsování
     * @throws InvalidArgumentException  Při prázdném vstupu
     */
    public static function parse($text, $integrity_test_enabled = TRUE)
    {
		set_time_limit(0);
		
		$xml = simplexml_load_string($text);
		
		self::$str_lists = array();
		foreach ($xml->str_list as $str_list)
		{	
			self::$str_lists[(string) $str_list->id] = trim((string) $str_list->str);
		}
		
		$to_date = self::get_date(
			$xml->Customer->to_date
		);
		
		$bill_data = new Bill_Data();
		
		$bill_data->date_of_issuance = $to_date;
		
		$bill_data->billing_period_from = self::get_date(
			$xml->Customer->from_date
		);
		
		$bill_data->billing_period_to = $to_date;
		
		$bill_data->specific_symbol = (string) $xml->Customer->wallet_id;
		$bill_data->variable_symbol = (string) $xml->Customer->invoice_number;
		
		$total_sum_cost = 0;
		$total_sum_cost_tax = 0;
		
		$iterators = array
		(
			"dur",
			"service_detail",
			"bill_sum"
		);
		
		foreach ($iterators as $iterator)
		{
			foreach ($xml->$iterator as $item)
			{	
				$phone_number = (string) $item->pA;
				
				if ($phone_number == "999999999999999")
					continue;
				
				$line = self::get_string($item->pLine);
				
				$description = self::get_string($item->service);
				
				if ($line == "")
				{
					if ($description == self::TOTAL_SUM_DESCRIPTION)
					{
						$total_sum_cost += (double) $item->cost;
						$total_sum_cost_tax += (double) $item->cost_tax;
					}
					
					continue;
				}
				
				$type = self::get_type($line, $description);
				
				$service = self::get_service($type);
				
				$number = (string) $item->pB;
				
				if ($type == self::TYPE_THIRDPARTY_PAY &&
					preg_match('/^([0-9]+)([^0-9]+)$/', $number, $matches))
				{
					$number = $matches[1];
					$description = $matches[2];
				}
				
				$service->number = $number;
				
				$service->group = self::get_string($item->pGroup);
				
				$service->line = $line;

				if (self::is_roaming($type))
				{
					@list($description, $roaming_zone) = explode(
						self::SERVICE_DELIMETER,
						$description
					);

					$service->roaming_zone = $roaming_zone;
				}

				$service->description = $description;
				
				$event_date = (string) $item->event_date;
				
				if ($event_date != "")
					$service->date_time = self::get_date($event_date);
				else
					$service->date_time = $bill_data->billing_period_from;

				$service->length = gmdate('H:i:s', (double) $item->dur);

				if (self::is_internet($type))
					$service->transfered = (double) $item->data;

				$service->price = (double) $item->cost;
				$service->price_tax = (double) $item->cost_tax;

				$service->period = period::NO_PERIOD;
				
				try
				{
					$services = $bill_data->get_bill_number($phone_number);
				}
				catch (Exception $e)
				{
					$services = new Services($phone_number);

					$bill_data->add_bill_number($phone_number, $services);
				}

				$services = self::add_service($services, $service, $type);

				$bill_data->set_bill_number($phone_number, $services);
			}
		}
		
		$phone_list = array();
		foreach ($xml->phone_list as $phone)
		{
			$phone_list[(string) $phone->pA] = array
			(
				'price' => (double) $phone->cost,
				'price_tax' => (double) $phone->cost_tax
			);
		}
		
		$total_price = 0;
		$total_price_tax = 0;
		$total_tax_base = 0;
		
		foreach ($bill_data->bill_numbers as $phone_number => $bill_number)
		{
			$price = $bill_number->get_price();
			$price_tax = $bill_number->get_price_tax();
			
			if ($phone_number && $integrity_test_enabled)
			{
				if (!array_key_exists($phone_number, $phone_list))
				{
					throw new Exception(__("Some phones wasn't finded ").$phone_number);
				}
				
				if (abs(floor($price) - floor($phone_list[$phone_number]['price'])) > 1 ||
					abs(floor($price_tax) - floor($phone_list[$phone_number]['price_tax'])) > 1)
				{
					throw new Exception(__("Some costs are not equal."));
				}
			}
			
			$total_price += $price;
			$total_price_tax += $price_tax;
			
			$total_tax_base += $bill_number->get_tax_base();
			
			if ($phone_number == "")
			{
				$total_sum_cost += $price;
				$total_sum_cost_tax += $price_tax;
			}
		}
		
		if (abs(floor($total_sum_cost) - floor($total_price)) > 1 ||
			abs(floor($total_sum_cost_tax) - floor($total_price_tax)) > 1)
		{
			throw new Exception(__("Some costs are not equal."));
		}
		
		$bill_data->total_price = $total_price;
		$bill_data->dph = ($total_price_tax - $total_price);
		
		if ($total_tax_base)
		{
			$bill_data->dph_rate = round(
				$bill_data->dph / $total_tax_base * 100
			);
		}
		else
			$bill_data->dph_rate = 0;

		return $bill_data;
    }
	
	private static function get_string($id)
	{
		$id = (string) $id;
		
		if (array_key_exists($id, self::$str_lists))
			return self::$str_lists[$id];
		else
			return "";
	}
	
	private static function get_date($date, $input_format = 'Y-m-d\TH:i:s')
	{
		return DateTime::createFromFormat(
			$input_format,
			(string) $date
		);
	}


	private static function get_service($type)
	{
		switch ($type)
		{
			case self::TYPE_CALL:
				$service = new Call_Service();
				break;
			case self::TYPE_VPN_CALL:
				$service = new Vpn_Call_Service();
				break;
			case self::TYPE_FIXED_CALL:
				$service = new Fixed_Call_Service();
				break;
			case self::TYPE_SMS:
				$service = new Sms_Service();
				break;
			case self::TYPE_MMS:
				$service = new Mms_Service();
				break;
			case self::TYPE_INTERNET:
				$service = new Internet_Service();
				break;
			case self::TYPE_ROAMING_CALL:
				$service = new Roaming_Call_Service();
				break;
			case self::TYPE_ROAMING_FIXED_CALL:
				$service = new Roaming_Fixed_Call_Service();
				break;
			case self::TYPE_ROAMING_SMS:
				$service = new Roaming_Sms_Service();
				break;
			case self::TYPE_ROAMING_MMS:
				$service = new Roaming_Mms_Service();
				break;
			case self::TYPE_ROAMING_INTERNET:
				$service = new Roaming_Internet_Service();
				break;
			case self::TYPE_PAY:
				$service = new Pay_Service();
				break;
			case self::TYPE_THIRDPARTY_PAY:
				$service = new Thirdparty_Pay_Service();
				break;
			default:
				throw new Exception('Invalid type');
				break;
		}
		
		return $service;
	}
	
	private static function add_service(Services $services, $service, $type)
	{
		switch ($type)
		{
			case self::TYPE_CALL:
				if ($service->number)
					$services->add_call($service);
				break;
			case self::TYPE_VPN_CALL:
				if ($service->number)
					$services->add_vpn_call($service);
				break;
			case self::TYPE_FIXED_CALL:
				if ($service->number)
					$services->add_fixed_call($service);
				break;
			case self::TYPE_SMS:
				if ($service->number)
					$services->add_sms($service);
				break;
			case self::TYPE_MMS:
				if ($service->number)
					$services->add_mms($service);
				break;
			case self::TYPE_INTERNET:
				if ($service->number)
					$services->add_internet($service);
				break;
			case self::TYPE_ROAMING_CALL:
				if ($service->number)
					$services->add_roaming_call($service);
				break;
			case self::TYPE_ROAMING_FIXED_CALL:
				if ($service->number)
					$services->add_roaming_fixed_call($service);
				break;
			case self::TYPE_ROAMING_SMS:
				if ($service->number)
					$services->add_roaming_sms($service);
				break;
			case self::TYPE_ROAMING_MMS:
				if ($service->number)
					$services->add_roaming_mms($service);
				break;
			case self::TYPE_ROAMING_INTERNET:
				if ($service->number)
					$services->add_roaming_internet($service);
				break;
			case self::TYPE_PAY:
				$services->add_pay($service);
				break;
			case self::TYPE_THIRDPARTY_PAY:
				if ($service->number)
					$services->add_thirdparty_pay($service);
				break;
			default:
				throw new Exception('Invalid type');
				break;
		}
		
		return $services;
	}
}