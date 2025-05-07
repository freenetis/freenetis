<?php defined('SYSPATH') or die('No direct script access.');
/**
 * Dns helper class.
 *
 * $Id: dns.php
 *
 * @package    Core
 * @author     Kliment Michal
 * @copyright  (c) 2009 Kliment Michal
 */
 
class dns {

	/**
	 * Create reverse dns lookup from ip address
	 * 
	 * @author Michal Kliment
	 * @param   string  ip address
	 * @return  string
	 */
	public static function create_reverse_dns_lookup_from_ip_address($ip_address)
	{
		if ($ip_address == '') return '';

		$segments = explode('.', $ip_address);
		$segments = array_reverse($segments);

		return implode('.', $segments).'.IN-ADDR.ARPA.';
	}

	/**
	 * Get ptr (reverse) record from ip address
	 * 
	 * @author Michal Kliment
	 * @param   string  ip address
	 * @return  string
	 */
	public static function get_ptr_record($ip_address)
	{
		if (!valid::ip($ip_address)) return '';

		$result = @dns_get_record(dns::create_reverse_dns_lookup_from_ip_address($ip_address), DNS_PTR);

		if (!$result || count($result)!=1) return '';
		return $result[0]['target'];
	}
	
	/**
	 * Converts TTL to seconds
	 * 
	 * @author David Raška
	 * @param string $ttl Time To Live
	 * @return int Time in seconds
	 */
	public static function get_seconds_from_ttl($ttl)
	{
		$multiplier = substr($ttl, -1);
		
		// Given TTL is in seconds
		if (is_numeric($multiplier))
		{
			return $ttl;
		}
		
		$value = substr($ttl, 0, -1);
		
		switch (strtolower($multiplier))
		{
			// minute
			case 'm':
				return $value * 60;
				break;
			// hour
			case 'h':
				return $value * 60 * 60;
				break;
			// day
			case 'd':
				return $value * 60 * 60 * 24;
				break;
			// week
			case 'w':
				return $value * 60 * 60 * 24 * 7;
				break;
			// Error
			default:
				return NULL;
		}
	}

	public static function parse_reverse_dns_lookup($lookup)
	{
		return trim(implode(
			'.',
			array_reverse(
				explode(
					".",
					str_replace('in-addr.arpa', '', $lookup)
				)
			)
		), '.');
	}

	public static function is_reverse($record)
	{
		return text::ends_with($record, 'in-addr.arpa');
	}

	public static function short($record, $zone)
	{
		if (text::ends_with($record, $zone))
		{
			$record = rtrim(str_replace($zone, '', $record), '.');

			if ($record == "")
				$record = "@";
		}
		else
			$record .= ".";

		return $record;
	}

	public static function record_zones($record, $reverse=FALSE)
	{
		$parts = explode(".", $record);

		$zones = array();
		
		for ($i=0; $i<count($parts); $i++)
		{
			$zones[] = (object) array
			(
				'zone' => implode(".", array_slice($parts, $i, count($parts))),
				'part' => $parts[$i] . ($i < count($parts)-1 ? "." : "")
			);
		}

		return $reverse ? array_reverse($zones) : $zones;
	}

} // End dns
