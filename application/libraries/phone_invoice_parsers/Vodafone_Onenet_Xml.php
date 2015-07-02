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
require_once PVI_MODELS_PATH . "/Sms_Service.php";
require_once PVI_MODELS_PATH . "/Internet_Service.php";
require_once PVI_MODELS_PATH . "/Vpn_Call_Service.php";
require_once PVI_MODELS_PATH . "/Fixed_Call_Service.php";
require_once PVI_MODELS_PATH . "/Pay_Service.php";
require_once PVI_MODELS_PATH . "/Thirdparty_Pay_Service.php";
require_once PVI_MODELS_PATH . "/RoamingSms_Service.php";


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
	const TYPE_UNKNOWN		= 0;
	const TYPE_CALL			= 1;
	const TYPE_VPN_CALL		= 2;
	const TYPE_FIXED_CALL	= 3;
	const TYPE_SMS			= 4;
	const TYPE_ROAMING_SMS	= 5;
	const TYPE_PAY_SERVICE	= 6;
	const TYPE_INTERNET		= 7;
	const TYPE_THIRDPARTY_PAY = 8;
	const TYPE_TOTAL_COST	= 9;
	
	/*
	 * Text constants for recognizing type of service
	 */
	private static $call_service_ids = array
	(
		'Přesměrování hovoru do hlasové schránky',
		'Volání do hlasové schránky',
		'Z mobilní do mobilní sítě Vodafonu',
		'Z mobilní do ostatních národních mobilních sítí',
		'Tísňové a bezplatné volání',
		'Asistenční služby Telefónica O2',
	);
	
	private static $call_service_id_prefixes = array
	(
		'Zvláštní sazby ',
	);
	
	private static $roaming_call_service_id_prefixes = array
	(
		'Roaming - ',
		'Roaming příchozí - ',
		'Mezinár. volání z mobilní sítě do mobilní - ',
	);
	
	private static $vpn_call_service_ids = array
	(
		'Vnitrofiremní volání do mobilní sítě',
	);
	
	private static $fixed_call_service_ids = array
	(
		'Z mobilní do ostatních národních pevných sítí',
		'Z mobilní do pevné sítě Vodafonu',
		'Do pevné sítě Vodafonu',
	);
	
	private static $roaming_fixed_call_service_id_prefixes = array
	(
		'Mezinár. volání z mobilní sítě do pevné - ',
	);
	
	private static $sms_service_ids = array
	(
		'SMS v síti Vodafone',
		'SMS mimo síť Vodafone',
		'SMS E-mail',
		'MMS do národních sítí',
	);
	
	private static $roaming_sms_service_ids = array
	(
		'SMS do zahraničí',
		'SMS Roaming příchozí',
		'MMS do zahraničí',
	);
	
	private static $roaming_sms_service_id_prefixes = array
	(
		'SMS Roaming Zóna',
		'MMS Roaming Zóna',
	);
	
	private static $pay_service_ids = array
	(
	);
	
	private static $internet_service_ids = array
	(
		'Vodafone Internet v mobilu na den',
		'Připojení pro mobil - STANDARD',
		'Připojení pro mobil - SUPER',
		'Připojení pro mobil - PREMIUM+',
		'Připojení na den',
		'Připojení pro mobil super - objem dat',
		'Mobilní připojení 4 GB',
		'Internet v mobilu naplno'
	);
	
	private static $roaming_internet_service_id_prefixes = array
	(
		'Internet Roaming - ',
	);
	
	private static $thirdparty_pays_ids = array
 	(
		'Prémiové služby',
		'Dárcovská SMS',
		'Speciální služby na bázi Premium SMS',
		'Zátěžové SMS služby (televizní hlasování)',
		'SMS platba u lékaře',
		'SMS hlasování',
 	);
	
	private static $total_cost_ids = array
	(
		"Účtováno celkem za Používání služeb a ostatní poplatky",
	);

	private static $billing_time_of_unknown;
	
	/**
	 * Reads base data required to load whole document
	 * 
	 * @return Object
	 */
	private static function read_meta_data(&$text)
	{
		$metadata = new stdClass();
		$str_list_array = array();
		
		$in_str_list = FALSE;
		$str_list = new stdClass();
		
		$xml = new XMLReader();
		
		$xml->XML($text);
		
		while($xml->read())
		{
			if ($xml->nodeType == XMLReader::ELEMENT)
			{
				switch ($xml->name)
				{
					case 'from_date':
						$metadata->from_date = substr($xml->readString(), 0, 10);
						break;
					case 'to_date':
						$metadata->to_date = substr($xml->readString(), 0, 10);
						break;
					case 'invoice_number':
						$metadata->invoice_number = $xml->readString();
						break;
					case 'str_list':
						$in_str_list = TRUE;
						break;
					case 'id':
						if ($in_str_list)
						{
							$str_list->id = $xml->readString();
						}
						break;
					case 'str':
						if ($in_str_list)
						{
							$str_list->str = $xml->readString();
						}
						break;
					case 'wallet_id':
						$metadata->wallet_id = $xml->readString();
						break;
				}
			}
			else if ($xml->nodeType == XMLReader::END_ELEMENT)
			{
				switch ($xml->name)
				{
					case 'str_list':
						$in_str_list = FALSE;
						$str_list_array[$str_list->id] = $str_list->str;
						$str_list = new stdClass();
						break;
				}
			}
		}
		
		$metadata->str_lists = $str_list_array;
		
		$xml->close();
		
		return $metadata;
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
		$meta = self::read_meta_data($text);

		$data = new Bill_Data();
		
		// set billing data
		$data->billing_period_from = DateTime::createFromFormat('Y-m-d', $meta->from_date);
		$data->billing_period_to = DateTime::createFromFormat('Y-m-d', $meta->to_date);
		$data->specific_symbol = $meta->wallet_id;
		$data->variable_symbol = $meta->invoice_number;

	    self::$billing_time_of_unknown = $meta->from_date."T00:00:00";
		
		$xml = new XMLReader();
		$xml->XML($text);
		$xml_path = array();
		
		$service = new stdClass();
		
		$bill_sum_array = array();
		$bill_sum = new stdClass();
		
		$phone_list_total_cost = 0.0;
		$phone_list_total_cost_tax = 0.0;

		$phone_lists = array();
		$phone_list = new stdClass();
		$phone_lists[] = '999999999999999';
		
		$used_services = array();
		
		$sum = 0.0;
		$sum_tax = 0.0;
		
		$thirdparty_pays_sum = 0.0;
		$thirdparty_pays_sum_tax = 0.0;
		
		while ($xml->read())
		{
			if ($xml->nodeType == XMLReader::ELEMENT)
			{
				$xml_path[] = $xml->name;
				// set pointer to end
				end($xml_path);
				
				$prev = prev($xml_path);
				// item
				if ($prev == 'dur')
				{
					switch ($xml->name)
					{
						case 'pA':
							$service->pa = $xml->readString();
							break;
						case 'pB':
							$service->pb = $xml->readString();
							break;
						case 'service':
							$srv = trim($xml->readString());
							$key = $meta->str_lists[$srv];
							$service->service = self::get_type($key);
							$service->srv_id = $srv;
							
							$service->description = $key;
							break;
						case 'event_date':
							$service->event_date = $xml->readString();
							break;
						case 'data':
							$service->data = $xml->readString();
							break;
						case 'cost':
							$service->cost = round((float)$xml->readString(), 2);
							break;
						case 'discount':
							$service->discount = (float)$xml->readString();
							break;
						case 'cost_tax':
							$service->cost_tax = (float)$xml->readString();
							break;
						case 'real_cost':
							$service->real_cost = (float)$xml->readString();
							break;
						case 'r_dur':
							$service->duration = gmdate('H:i:s', $xml->readString());
							break;
						case 'pGroup':
							$service->group = $xml->readString();
							break;
						case 'item':
							$item = trim($xml->readString());
							$used_services[] = $item;
							$service->item = $item;
							break;
					}
				}
				// read billing sumary
				else if ($prev == 'bill_sum')
				{
					switch ($xml->name)
					{
						case 'service':
							$srv = trim($xml->readString());
							$key = $meta->str_lists[$srv];
							$bill_sum->service = self::get_type($key);
							$bill_sum->description = $key;
							break;
						case 'cost':
							$bill_sum->cost = (float)$xml->readString();
							break;
						case 'cost_tax':
							$bill_sum->cost_tax = (float)$xml->readString();
							break;
					}
				}
				else if ($prev == 'phone_list')
				{
					switch ($xml->name)
					{
						case 'pA':
							$phone_list->phone_number = $xml->readString();
							$phone_lists[] = $phone_list->phone_number;
							break;
						case 'cost':
							$phone_list_total_cost += $xml->readString();
							break;
						case 'cost_tax':
							$phone_list_total_cost_tax += $xml->readString();
							break;
						case 'u_cost':
							$phone_list->services_cost = $xml->readString();
							break;
						case 'u_cost_tax':
							$phone_list->services_cost_tax = $xml->readString();
							break;
						case 'op_cost':
							$phone_list->fees_cost = $xml->readString();
							break;
						case 'op_cost_tax':
							$phone_list->fees_cost_tax = $xml->readString();
							break;
					}
				}
				else if ($prev == 'service_detail')
				{
					switch ($xml->name)
					{
						case 'pA':
							$service->pa = $xml->readString();
							break;
						case 'pGroup':
							$service->description = $meta->str_lists[trim($xml->readString())];
							break;
						case 'pLine':
							$service->description .= ' - '.$meta->str_lists[trim($xml->readString())];
							break;
						case 'service':
							$srv = trim($xml->readString());
							$key = $meta->str_lists[$srv];
							$service->service = self::get_type($key);
							$service->description .= ' - '.$key;
							$service->srv_id = $srv;
							break;
						case 'cost':
							$service->cost = (float)$xml->readString();
							break;
						case 'discount':
							$service->discount = (float)$xml->readString();
							break;
						case 'cost_tax':
							$service->cost_tax = (float)$xml->readString();
							break;
						case 'real_cost':
							$service->real_cost = (float)$xml->readString();
							break;
					}
				}
				else if ($prev == 'Document')
				{
					if ($xml->name == 'bill_sum')
					{
						$bill_sum = new stdClass();
						$bill_sum->cost = 0.0;
						$bill_sum->cost_tax = 0.0;
						$bill_sum->description = "";
					}
				}
			}
			else if ($xml->nodeType == XMLReader::END_ELEMENT)
			{
				array_pop($xml_path);
				$end = end($xml_path);
				
				if (
						(
							$xml->name == 'dur' &&
							$end == 'Document'
						) ||
						(
							$xml->name == 'service_detail' &&
							$service->pa != '999999999999999' &&
							!in_array($service->srv_id, $used_services)
						)
					)
				{
					if (abs(round($service->cost, 3) - round($service->real_cost - $service->discount, 3)) > 0.01)
					{
						throw new Exception('Cost and Real cost are not equal');
					}
				
					if ($service->service != self::TYPE_THIRDPARTY_PAY &&
						$service->cost == $service->cost_tax &&
						$service->cost != 0
						)
					{
						$service->service = self::TYPE_THIRDPARTY_PAY;
					}
					
					if ($service->service == self::TYPE_THIRDPARTY_PAY)
					{
						$thirdparty_pays_sum += $service->cost;
						$thirdparty_pays_sum_tax += $service->cost_tax;
					}
					else
					{
						$sum += $service->cost;
						$sum_tax += $service->cost_tax;
					}
					
					try
					{
						$services = $data->get_bill_number($service->pa);

						$services = self::append_service($services, $service, $meta);

						$data->set_bill_number($service->pa, $services);
					}
					catch (InvalidArgumentException $e)
					{
						$services = new Services($service->pa);

						$services = self::append_service($services, $service, $meta);

						$data->add_bill_number($service->pa, $services);
					}
					
					$service = new stdClass();
				}
				else if ($xml->name == 'bill_sum')
				{
					$bill_sum_array[] = $bill_sum;
				}
				else if ($xml->name == 'phone_list' && $end == 'Document')
				{

					try
					{
						$services = $data->get_bill_number($phone_list->phone_number);
					}
					catch (InvalidArgumentException $e)
					{
						$services = new Services($phone_list->phone_number);
					}
					
					$services->services_cost += $phone_list->services_cost;
					$services->services_cost_tax += $phone_list->services_cost_tax;
					$services->fees_cost += $phone_list->fees_cost;
					$services->fees_cost_tax += $phone_list->fees_cost_tax;
					
					try
					{
						$data->set_bill_number($phone_list->phone_number, $services);
					}
					catch (InvalidArgumentException $e)
					{
						$data->add_bill_number($phone_list->phone_number, $services);
					}
				}
			}
		}
		
		if ($integrity_test_enabled)
		{
			foreach ($data->bill_numbers as $p => $d)
				if (!in_array($p, $phone_lists))
					throw new Exception(__("Some phones wasn't finded ").$p);
		}
		
		// parse bill sum
		$other_invoice_pays_cost = 0.0;
		$other_invoice_pays_cost_tax = 0.0;
		$total_cost = 0.0;
		$total_cost_tax = 0.0;
		
		for ($i = 0; $i < count($bill_sum_array); $i++)
		{
			if ($bill_sum_array[$i]->service == self::TYPE_TOTAL_COST)
			{
				$total_cost = $bill_sum_array[$i]->cost;
				$total_cost_tax = $bill_sum_array[$i]->cost_tax;
			}
			else
			{
				$service = new stdClass();
				$service->cost = $bill_sum_array[$i]->cost;
				$num = NULL;
				$service->number = $num;
				$service->service = self::TYPE_PAY_SERVICE;
				$service->description = $bill_sum_array[$i]->description;
				$service->date_time = $data->billing_period_from;
				
				try
				{
					$services = $data->get_bill_number($num);

					$services->services_cost += $service->cost;
					$services->services_cost_tax += $bill_sum_array[$i]->cost_tax;

					$services = self::append_service($services, $service, $meta);

					$data->set_bill_number($num, $services);
				}
				catch (InvalidArgumentException $e)
				{
					$services = new Services($num);

					$services->services_cost += $service->cost;
					$services->services_cost_tax += $bill_sum_array[$i]->cost_tax;

					$services = self::append_service($services, $service, $meta);

					$data->add_bill_number($num, $services);
				}
				
				$other_invoice_pays_cost += $bill_sum_array[$i]->cost;
				$other_invoice_pays_cost_tax += $bill_sum_array[$i]->cost_tax;
			}
		}
		
		
		if (abs($total_cost - $phone_list_total_cost) > 1 ||
			abs($total_cost_tax - $phone_list_total_cost_tax) > 1 ||
			abs($total_cost - $sum - $thirdparty_pays_sum) > 1 || 
			abs($total_cost_tax - $sum_tax - $thirdparty_pays_sum_tax) > 1
			)
		{
			throw new Exception('Sum of costs and total cost are not equal.');
		}
		
		$xml->close();
		$data->dph = ($total_cost_tax - $total_cost) + ($other_invoice_pays_cost_tax - $other_invoice_pays_cost);
		$data->dph_rate = (
							$total_cost + $other_invoice_pays_cost == 0 ?
							0 :
							round
							(
								(
									($total_cost_tax + $other_invoice_pays_cost_tax - $thirdparty_pays_sum) / 
									($total_cost + $other_invoice_pays_cost - $thirdparty_pays_sum) - 1
								) * 100
							)
						);
		$data->total_price = $total_cost + $other_invoice_pays_cost;

		return $data;
    }
	
	/**
	 * Adds new service to services
	 * 
	 * @param Services $services
	 * @param stdClass $data
	 * @param stdClass $meta
	 * @return Services
	 */
	private static function append_service(Services $services, stdClass $data, stdClass $meta)
	{
		if (!isset($data->event_date))
		{
			$data->event_date = self::$billing_time_of_unknown;
		}
		
		if (!isset($data->pb))
		{
			$data->pb = NULL;
		}
		
		switch ($data->service)
		{
			case self::TYPE_CALL: 
				$service = new Call_Service();
				$service->price = $data->cost;
				$service->date_time = DateTime::createFromFormat('Y-m-d\TH:i:s',
					$data->event_date);
				
				$service->number = $data->pb;
				$service->length = $data->duration;
				$service->description = $data->description;
				$service->period = period::NO_PERIOD;
								
				$services->add_call($service);
				break;
			
			case self::TYPE_VPN_CALL:
				$service = new Vpn_Call_Service();
				$service->price = $data->cost;
				$service->date_time = DateTime::createFromFormat('Y-m-d\TH:i:s',
					$data->event_date);
				
				$service->number = $data->pb;
				$service->length = $data->duration;
				$service->description = $data->description;
				
				$service->group = $meta->str_lists[$data->group];
				$service->period = period::NO_PERIOD;
				
				$services->add_vpn_call($service);
				break;
			
			case self::TYPE_FIXED_CALL:
				$service = new Fixed_Call_Service();
				$service->price = $data->cost;
				$service->date_time = DateTime::createFromFormat('Y-m-d\TH:i:s',
					$data->event_date);
				
				$service->number = $data->pb;
				$service->length = $data->duration;
				$service->description = $data->description;
				
				//$service->destiny
				$service->period = period::NO_PERIOD;
				
				$services->add_fixed_call($service);
				break;

			case self::TYPE_SMS:
				$service = new Sms_Service();
				$service->price = $data->cost;
				$service->date_time = DateTime::createFromFormat('Y-m-d\TH:i:s',
					$data->event_date);
				
				$service->number = $data->pb;
				$service->description = $data->description;
				
				$service->period = period::NO_PERIOD;
				
				$services->add_sms($service);
				break;
			
			case self::TYPE_ROAMING_SMS:
				$service = new RoamingSms_Service();
				$service->price = $data->cost;
				$service->date_time = DateTime::createFromFormat('Y-m-d\TH:i:s',
					$data->event_date);

				$service->number = $data->pb;
				$service->roaming_zone = $data->description;
				
				$services->add_roaming_sms($service);
				break;
			
			case self::TYPE_PAY_SERVICE:
				$service = new Pay_Service();
				$service->price = $data->cost;
				$service->date_time = DateTime::createFromFormat('Y-m-d\TH:i:s',
					$data->event_date);
				
				$service->number = $data->pb;
				$service->description = $data->description;
				
				$services->add_pay($service);
				break;
			
			case self::TYPE_THIRDPARTY_PAY:
				$service = new Thirdparty_Pay_Service();
				$service->price = $data->cost;
				$service->date_time = DateTime::createFromFormat('Y-m-d\TH:i:s',
					$data->event_date);
				
				$service->number = $data->pb;
				$service->description = $data->description;
				
				$services->add_thirdparty_pay($service);
				break;

			case self::TYPE_INTERNET:
				$service = new Internet_Service();
				$service->price = $data->cost;
				$service->date_time = DateTime::createFromFormat('Y-m-d\TH:i:s',
					$data->event_date);
				
				$service->number = $data->pb;
				$service->transfered = $data->data;
					
				$service->period = period::NO_PERIOD;
				
				$services->add_internet($service);
				break;
		}
		
		return $services;
	}
	
	/**
	 * Function returns type of service
	 * 
	 * @param string $key	Text value of service
	 * @return integer
	 */
	private static function get_type($key)
	{
		$key = trim($key);
		
		if (in_array($key, self::$call_service_ids))
			return self::TYPE_CALL;
		
		if (in_array($key, self::$vpn_call_service_ids))
			return self::TYPE_VPN_CALL;
		
		if (in_array($key, self::$fixed_call_service_ids))
			return self::TYPE_FIXED_CALL;
		
		if (in_array($key, self::$sms_service_ids))
			return self::TYPE_SMS;
		
		if (in_array($key, self::$roaming_sms_service_ids))
			return self::TYPE_ROAMING_SMS;
		
		if (in_array($key, self::$pay_service_ids))
			return self::TYPE_PAY_SERVICE;
		
		if (in_array($key, self::$internet_service_ids))
			return self::TYPE_INTERNET;
		
		if (in_array($key, self::$thirdparty_pays_ids))
			return self::TYPE_THIRDPARTY_PAY;
 		
		if (in_array($key, self::$total_cost_ids))
			return self::TYPE_TOTAL_COST;
		
		// call service prefix
		foreach (self::$call_service_id_prefixes as $p)
		{
			$pos = strpos($key, $p);
			if (!($pos === FALSE) && $pos == 0)
				return self::TYPE_CALL;
		}
		
		// roaming call service prefix
		foreach (self::$roaming_call_service_id_prefixes as $p)
		{
			$pos = strpos($key, $p);
			if (!($pos === FALSE) && $pos == 0)
				return self::TYPE_CALL;
		}
		
		// roaming fixed call service prefix
		foreach (self::$roaming_fixed_call_service_id_prefixes as $p)
		{
			$pos = strpos($key, $p);
			if (!($pos === FALSE) && $pos == 0)
				return self::TYPE_FIXED_CALL;
		}
		
		// roaming sms service prefix
		foreach (self::$roaming_sms_service_id_prefixes as $p)
		{
			$pos = strpos($key, $p);
			if (!($pos === FALSE) && $pos == 0)
				return self::TYPE_ROAMING_SMS;
		}
		
		// roaming internet service prefix
		foreach (self::$roaming_internet_service_id_prefixes as $p)
		{
			$pos = strpos($key, $p);
			if (!($pos === FALSE) && $pos == 0)
				return self::TYPE_INTERNET;
		}
		
		// else add to payments
		return self::TYPE_PAY_SERVICE;
	}
}