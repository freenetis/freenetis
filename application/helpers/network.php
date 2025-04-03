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
 * Network helper.
 *
 * @author Michal Kliment
 * @package Helper
 */
class network
{
	private static $sizes = array
	(
		'K' => 1024,
		'M' => 1048576,
		'G' => 1073741824,
		'T' => 1099511627776
	);

	/**
	 * Converts netmask in classic format (eg. 255.255.255.0) to CIDR format (/24)
	 * @author Michal Kliment
	 * @param string
	 * @return string
	 */
	public static function netmask2cidr($netmask)
	{
		if (!preg_match("/^\d+\.\d+\.\d+\.\d+$/", $netmask))
		{
			return false;
		}
		return 32 - log((~ip2long($netmask) & 0xffffffff) + 1, 2);
	}

	/**
	 * Converts netmask in CIDR format (eg. 24) to classic format (255.255.255.0)
	 *
	 * @author Michal Kliment
	 * @param string $cidr
	 * @return string
	 */
	public static function cidr2netmask($cidr)
	{
		if (!preg_match("/^\d+$/", $cidr))
		{
			return false;
		}
		return long2ip(~(pow(2, 32 - $cidr) - 1) & 0xffffffff);
	}

	/**
	 * Formats size
	 *
	 * @author Michal Kliment
	 * @param integer $size
	 * @return string
	 */
	public static function size($size, $byte = TRUE)
	{
		// default unit is kilo
		$unit = 'k';

		// size is too big
		if ($size >= 1024)
		{
			// transforms to Mega
			$unit = 'M';
			$size = round($size / 1024, 2);

			// size is still too big
			if ($size >= 1024)
			{
				// transforms to Giga
				$unit = 'G';
				$size = round($size / 1024, 2);
				
				// size is still too big
				if ($size >= 1024)
				{
					// transforms to Giga
					$unit = 'T';
					$size = round($size / 1024, 2);
				}
			}
		}
		
		$unit .= ($byte) ? 'B' : 'b';

		return ($size) ? $size . ' ' . $unit : '0 ' . $unit;
	}
	
	public static function size2($size, $byte = TRUE, $def_unit = '')
	{
		$found = empty($def_unit);
		$prev_unit = '';

		foreach (self::$sizes as $u => $s)
		{
			if (!$found)
				$found = $u === strtoupper($def_unit);
			else
			{
				if ($size >= 1000)
					$size = $size / 1000;
				else
					break;
			}

			$prev_unit = $u;
		}

		if ($prev_unit === 'K')
			$prev_unit = 'k';

		$prev_unit .= ($byte) ? 'B' : 'b';

		return ($size) ? round($size, 2) . ' ' . $prev_unit : '0 ' . $prev_unit;
	}

	/**
	 * Formats speed
	 *
	 * @author Michal Kliment
	 * @param integer $speed In B/s
	 * @param integer $delimiter
	 * @return string
	 */
	public static function speed($speed, $delimiter = 1024)
	{
		// default unit is nothing
		$unit = '';
		
		if ($speed >= $delimiter)
		{
			$unit = 'k';
			$speed = round($speed / $delimiter, 2);

			// size is too big
			if ($speed >= $delimiter)
			{
				// transforms to Mega
				$unit = 'M';
				$speed = round($speed / $delimiter, 2);

				// size is still too big
				if ($speed >= $delimiter)
				{
					// transforms to Giga
					$unit = 'G';
					$speed = round($speed / $delimiter, 2);

					// size is still too big
					if ($speed >= $delimiter)
					{
						// transforms to Giga
						$unit = 'T';
						$speed = round($speed / $delimiter, 2);
					}
				}
			}
		}

		return ($speed) ? $speed . $unit : '0' . $unit;
	}

	/**
	 * Checks whether ip address belongs to default address ranges
	 *
	 * @author Michal Kliment
	 * @param string  $ip_address
	 * @return boolean
	 */
	public static function ip_address_in_ranges($ip_address)
	{
		// default address range is not set, return true
		if (($ranges = Settings::get('address_ranges')) == '')
			return true;

		// transform ip to long
		$ip_address = ip2long($ip_address);

		// transform string to array
		$ranges = explode(',', $ranges);

		foreach ($ranges as $range_address)
		{
			if (self::ip_address_in_range($ip_address, $range_address))
				return true;
		}
		return false;
	}
	
	/**
	 * Checks whether IP address belongs to given address range
	 * 
	 * @author Michal Kliment
	 * @param type $ip_address
	 * @param type $range_address
	 * @return boolean
	 */
	public static function ip_address_in_range($ip_address, $range_address)
	{
		// address contains / => it's in CIDR format
		if (strpos($range_address, '/') !== FALSE)
		// split address and mask
			list ($range_address, $range_mask) = explode('/', $range_address);
		// address is without / => it's single address
		else
			$range_mask = 32;
		
		if (valid::ip($ip_address))
			$ip_address = ip2long ($ip_address);

		$net = ip2long($range_address);
		$mask = ip2long(network::cidr2netmask($range_mask));

		// success
		if (($ip_address & $mask) == $net)
			return true;
	}
	
	/**
	 * Converts speed string to integer (bytes)
	 * 
	 * @author Michal Kliment
	 * @param string $str
	 * @return integer 
	 */
	public static function str2bytes ($str)
	{		
		$unit = strtoupper(substr($str,-1));
		
		$size = isset(self::$sizes[$unit]) ? self::$sizes[$unit] : 1;
		
		return ((int) $str) * $size;
	}
	
	/**
	 * Converts speed string to array
	 * 
	 * @param string $str
	 * @return array 
	 */
	public static function str2array ($str)
	{		
		$unit = strtoupper(substr($str,-1));
		
		if (!isset(self::$sizes[$unit]))
			$unit = "";
		
		return array
		(
			'size' => (int) $str,
			'unit' => $unit
		);
	}
	
	/**
	 * Converts integer (bytes) to speed string
	 * 
	 * @author Michal Kliment
	 * @param type $bytes
	 * @param type $unit
	 * @return type 
	 */
	public static function bytes2str ($bytes, $unit = "")
	{
		$size = isset(self::$sizes[$unit]) ? self::$sizes[$unit] : 1;
		
		return (ceil($bytes/$size*10)/10).$unit;
	}
	
	/**
	 * Tranfers bytes from unit do unit
	 * 
	 * @author Michal Kliment
	 * @param type $size
	 * @param type $from_unit
	 * @param type $to_unit
	 * @return type 
	 */
	public static function transfer_unit ($size, $from_unit, $to_unit)
	{
		$from_size = isset(self::$sizes[$from_unit]) ? self::$sizes[$from_unit] : 1;
		$to_size = isset(self::$sizes[$to_unit]) ? self::$sizes[$to_unit] : 1;
		
		return ceil($size*($from_size/$to_size*10))/10;
	}
	
	/**
	 * Parses speed string to array
	 * 
	 * @author Michal Kliment
	 * @param type $str
	 * @param type $unit
	 * @return type 
	 */
	public static function speed_size ($str, $unit = 'M')
	{
		if (!valid::speed_size($str))
			return FALSE;
		
		$pieces = explode("/", $str);
		
		$upload_str = $pieces[0];
		
		$download_str = $pieces[count($pieces)-1];
		
		$upload = network::str2array($upload_str);
		$download = network::str2array($download_str);
		
		return array
		(
			'upload' => network::transfer_unit($upload['size'], $upload['unit'], $unit),
			'download' => network::transfer_unit($download['size'], $download['unit'], $unit),
			'unit' => $unit
		);
	}

	/**
	 * Converts MAC address in binary format to classic format
	 * 
	 * @author Michal Kliment
	 * @param string $str
	 * @return string|boolean
	 */
	public static function bin2mac ($str)
	{
		$str = bin2hex($str);
		
		$regex = '/([0-9a-fA-F]{2})([0-9a-fA-F]{2})([0-9a-fA-F]{2})([0-9a-fA-F]{2})([0-9a-fA-F]{2})([0-9a-fA-F]{2})/';
		
		$matches = array();
		
		if (preg_match($regex, $str, $matches))
		{
			unset($matches[0]);
			
			return implode(':', $matches);
		}
		else
		{
			return FALSE;
		}
	}
	
	/**
	 * Converts MAC address in decimal format to classic format
	 * 
	 * @author Michal Kliment
	 * @param type $str
	 * @return boolean
	 */
	public static function dec2mac ($str)
	{
		$pieces = explode('.', $str);
		
		if (count ($pieces) != 6)
			return FALSE;
		
		$pieces = array_map('dechex', $pieces);
		
		$pieces = array_map(
			'num::null_fill',
			$pieces, array('2', '2', '2', '2', '2', '2')
		);
		
		return implode(':', $pieces);
	}

	/**
	 * Summary given IPs
	 * 
	 * @param array $ips
	 * @return array
	 */
	public static function summary($ips)
	{
		$items = array();

		$ips = array_map('ip2long', $ips);

		while (count($ips) > 1)
		{
			$ip = array_shift($ips);

			$mask = 32;

			for($i=1;$i<=32;$i++)
			{
				$p = pow(2, $i);

				if ($ip % pow(2, $i))
					break;

				for($j=1;$j<$p;$j++)
				{
					if (!in_array(($ip + $j), $ips))
						break 2;
				}

				$mask--;
			}

			$ips = array_slice($ips, pow(2, 32-$mask)-1);

			$items[] = long2ip($ip) .'/'. $mask;
		}

		return $items;
	}

	/**
	 * Summary given ranges
	 * 
	 * @param array $ranges
	 * @return array
	 */
	public static function summary_ranges($ranges)
	{
		$ips = array();

		foreach($ranges as $range)
		{
			list($network, $mask) = explode('/', $range);

			$network = ip2long($network);

			for($i=0;$i<pow(2, 32 - (int) $mask); $i++)
			{
				$ips[] = long2ip($network + $i);
			}
		}

		return self::summary($ips);
	}
	
	/**
	 * Converts binary IP address to human-readable format
	 *
	 * @author Michal Kliment
	 * @param string $bin_ip Binary IP address
	 * @return string Human-readable IP address
	 */
	public static function bin2str($bin_ip)
	{
		return inet_ntop($bin_ip);
	}
	
	/**
	 * Converts human-readable IP address to binary format
	 *
	 * @author Michal Kliment
	 * @param string $str_ip Human-readable IP address
	 * @return string|false Binary IP address or false on failure
	 */
	public static function str2bin($str_ip)
	{
		return @inet_pton($str_ip);
	}
}
