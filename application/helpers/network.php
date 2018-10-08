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
	const PROTOCOL_HOPOPT = 0;
	const PROTOCOL_ICMP = 1;
	const PROTOCOL_IGMP = 2;
	const PROTOCOL_GGP = 3;
	const PROTOCOL_IPV4 = 4;
	const PROTOCOL_ST = 5;
	const PROTOCOL_TCP = 6;
	const PROTOCOL_CBT = 7;
	const PROTOCOL_EGP = 8;
	const PROTOCOL_IGP = 9;
	const PROTOCOL_BBN_RCC_MON = 10;
	const PROTOCOL_NVP_II = 11;
	const PROTOCOL_PUP = 12;
	const PROTOCOL_ARGUS = 13;
	const PROTOCOL_EMCON = 14;
	const PROTOCOL_XNET = 15;
	const PROTOCOL_CHAOS = 16;
	const PROTOCOL_UDP = 17;
	const PROTOCOL_MUX = 18;
	const PROTOCOL_DCN_MEAS = 19;
	const PROTOCOL_HMP = 20;
	const PROTOCOL_PRM = 21;
	const PROTOCOL_XNS_IDP = 22;
	const PROTOCOL_TRUNK_1 = 23;
	const PROTOCOL_TRUNK_2 = 24;
	const PROTOCOL_LEAF_1 = 25;
	const PROTOCOL_LEAF_2 = 26;
	const PROTOCOL_RDP = 27;
	const PROTOCOL_IRTP = 28;
	const PROTOCOL_ISO_TP4 = 29;
	const PROTOCOL_NETBLT = 30;
	const PROTOCOL_MFE_NSP = 31;
	const PROTOCOL_MERIT_INP = 32;
	const PROTOCOL_DCCP = 33;
	const PROTOCOL_3PC = 34;
	const PROTOCOL_IDPR = 35;
	const PROTOCOL_XTP = 36;
	const PROTOCOL_DDP = 37;
	const PROTOCOL_IDPR_CMTP = 38;
	const PROTOCOL_TP = 39;
	const PROTOCOL_IL = 40;
	const PROTOCOL_IPV6 = 41;
	const PROTOCOL_SDRP = 42;
	const PROTOCOL_IPV6_ROUTE = 43;
	const PROTOCOL_IPV6_FRAG = 44;
	const PROTOCOL_IDRP = 45;
	const PROTOCOL_RSVP = 46;
	const PROTOCOL_GRE = 47;
	const PROTOCOL_DSR = 48;
	const PROTOCOL_BNA = 49;
	const PROTOCOL_ESP = 50;
	const PROTOCOL_AH = 51;
	const PROTOCOL_I_NLSP = 52;
	const PROTOCOL_SWIPE = 53;
	const PROTOCOL_NARP = 54;
	const PROTOCOL_MOBILE = 55;
	const PROTOCOL_TLSP = 56;
	const PROTOCOL_SKIP = 57;
	const PROTOCOL_IPV6_ICMP = 58;
	const PROTOCOL_IPV6_NONXT = 59;
	const PROTOCOL_IPV6_OPTS = 60;
	const PROTOCOL_CFTP = 62;
	const PROTOCOL_SAT_EXPAK = 64;
	const PROTOCOL_KRYPTOLAN = 65;
	const PROTOCOL_RVD = 66;
	const PROTOCOL_IPPC = 67;
	const PROTOCOL_SAT_MON = 69;
	const PROTOCOL_VISA = 70;
	const PROTOCOL_IPCV = 71;
	const PROTOCOL_CPNX = 72;
	const PROTOCOL_CPHB = 73;
	const PROTOCOL_WSN = 74;
	const PROTOCOL_PVP = 75;
	const PROTOCOL_BR_SAT_MON = 76;
	const PROTOCOL_SUN_ND = 77;
	const PROTOCOL_WB_MON = 78;
	const PROTOCOL_WB_EXPAK = 79;
	const PROTOCOL_ISO_IP = 80;
	const PROTOCOL_VMTP = 81;
	const PROTOCOL_SECURE_VMTP = 82;
	const PROTOCOL_VINES = 83;
	const PROTOCOL_TTP = 84;
	const PROTOCOL_IPTM = 84;
	const PROTOCOL_NSFNET_IGP = 85;
	const PROTOCOL_DGP = 86;
	const PROTOCOL_TCF = 87;
	const PROTOCOL_EIGRP = 88;
	const PROTOCOL_OSPFIGP = 89;
	const PROTOCOL_SPRITE_RPC = 90;
	const PROTOCOL_LARP = 91;
	const PROTOCOL_MTP = 92;
	const PROTOCOL_AX25 = 93;
	const PROTOCOL_IPIP = 94;
	const PROTOCOL_MICP = 95;
	const PROTOCOL_SCC_SP = 96;
	const PROTOCOL_ETHERIP = 97;
	const PROTOCOL_ENCAP = 98;
	const PROTOCOL_GMTP = 100;
	const PROTOCOL_IFMP = 101;
	const PROTOCOL_PNNI = 102;
	const PROTOCOL_PIM = 103;
	const PROTOCOL_ARIS = 104;
	const PROTOCOL_SCPS = 105;
	const PROTOCOL_QNX = 106;
	const PROTOCOL_A_N = 107;
	const PROTOCOL_IPCOMP = 108;
	const PROTOCOL_SNP = 109;
	const PROTOCOL_COMPAQ_PEER = 110;
	const PROTOCOL_IPX_IN_IP = 111;
	const PROTOCOL_VRRP = 112;
	const PROTOCOL_PGM = 113;
	const PROTOCOL_L2TP = 115;
	const PROTOCOL_DDX = 116;
	const PROTOCOL_IATP = 117;
	const PROTOCOL_STP = 118;
	const PROTOCOL_SRP = 119;
	const PROTOCOL_UTI = 120;
	const PROTOCOL_SMP = 121;
	const PROTOCOL_SM = 122;
	const PROTOCOL_PTP = 123;
	const PROTOCOL_ISIS_OVER_IPV4 = 124;
	const PROTOCOL_FIRE = 125;
	const PROTOCOL_CRTP = 126;
	const PROTOCOL_CRUDP = 127;
	const PROTOCOL_SSCOPMCE = 128;
	const PROTOCOL_IPLT = 129;
	const PROTOCOL_SPS = 130;
	const PROTOCOL_PIPE = 131;
	const PROTOCOL_SCTP = 132;
	const PROTOCOL_FC = 133;
	const PROTOCOL_RSVP_E2E_IGNORE = 134;
	const PROTOCOL_MOBILITY_HEADER = 135;
	const PROTOCOL_UDPLITE = 136;
	const PROTOCOL_MPLS_IN_IP = 137;
	const PROTOCOL_MANET = 138;
	const PROTOCOL_HIP = 139;
	const PROTOCOL_SHIM6 = 140;
	const PROTOCOL_WESP = 141;
	const PROTOCOL_ROHC = 142;

	/**
	 * List of network protocols with given numbers
	 *
	 * @see https://www.iana.org/assignments/protocol-numbers/protocol-numbers.xhtml
	 * @var array
	 */
	private static $protocols = array
	(
		self::PROTOCOL_HOPOPT => 'HOPOPT',
		self::PROTOCOL_ICMP => 'ICMP',
		self::PROTOCOL_IGMP => 'IGMP',
		self::PROTOCOL_GGP => 'GGP',
		self::PROTOCOL_IPV4 => 'IPv4',
		self::PROTOCOL_ST => 'ST',
		self::PROTOCOL_TCP => 'TCP',
		self::PROTOCOL_CBT => 'CBT',
		self::PROTOCOL_EGP => 'EGP',
		self::PROTOCOL_IGP => 'IGP',
		self::PROTOCOL_BBN_RCC_MON => 'BBN-RCC-MON',
		self::PROTOCOL_NVP_II => 'NVP-II',
		self::PROTOCOL_PUP => 'PUP',
		self::PROTOCOL_ARGUS => 'ARGUS',
		self::PROTOCOL_EMCON => 'EMCON',
		self::PROTOCOL_XNET => 'XNET',
		self::PROTOCOL_CHAOS => 'CHAOS',
		self::PROTOCOL_UDP => 'UDP',
		self::PROTOCOL_MUX => 'MUX',
		self::PROTOCOL_DCN_MEAS => 'DCN-MEAS',
		self::PROTOCOL_HMP => 'HMP',
		self::PROTOCOL_PRM => 'PRM',
		self::PROTOCOL_XNS_IDP => 'XNS-IDP',
		self::PROTOCOL_TRUNK_1 => 'TRUNK-1',
		self::PROTOCOL_TRUNK_2 => 'TRUNK-2',
		self::PROTOCOL_LEAF_1 => 'LEAF-1',
		self::PROTOCOL_LEAF_2 => 'LEAF-2',
		self::PROTOCOL_RDP => 'RDP',
		self::PROTOCOL_IRTP => 'IRTP',
		self::PROTOCOL_ISO_TP4 => 'ISO-TP4',
		self::PROTOCOL_NETBLT => 'NETBLT',
		self::PROTOCOL_MFE_NSP => 'MFE-NSP',
		self::PROTOCOL_MERIT_INP => 'MERIT-INP',
		self::PROTOCOL_DCCP => 'DCCP',
		self::PROTOCOL_3PC => '3PC',
		self::PROTOCOL_IDPR => 'IDPR',
		self::PROTOCOL_XTP => 'XTP',
		self::PROTOCOL_DDP => 'DDP',
		self::PROTOCOL_IDPR_CMTP => 'IDPR-CMTP',
		self::PROTOCOL_TP => 'TP++',
		self::PROTOCOL_IL => 'IL',
		self::PROTOCOL_IPV6 => 'IPv6',
		self::PROTOCOL_SDRP => 'SDRP',
		self::PROTOCOL_IPV6_ROUTE => 'IPv6-Route',
		self::PROTOCOL_IPV6_FRAG => 'IPv6-Frag',
		self::PROTOCOL_IDRP => 'IDRP',
		self::PROTOCOL_RSVP => 'RSVP',
		self::PROTOCOL_GRE => 'GRE',
		self::PROTOCOL_DSR => 'DSR',
		self::PROTOCOL_BNA => 'BNA',
		self::PROTOCOL_ESP => 'ESP',
		self::PROTOCOL_AH => 'AH',
		self::PROTOCOL_I_NLSP => 'I-NLSP',
		self::PROTOCOL_SWIPE => 'SWIPE',
		self::PROTOCOL_NARP => 'NARP',
		self::PROTOCOL_MOBILE => 'MOBILE',
		self::PROTOCOL_TLSP => 'TLSP',
		self::PROTOCOL_SKIP => 'SKIP',
		self::PROTOCOL_IPV6_ICMP => 'IPv6-ICMP',
		self::PROTOCOL_IPV6_NONXT => 'IPv6-NoNxt',
		self::PROTOCOL_IPV6_OPTS => 'IPv6-Opts',
		self::PROTOCOL_CFTP => 'CFTP',
		self::PROTOCOL_SAT_EXPAK => 'SAT-EXPAK',
		self::PROTOCOL_KRYPTOLAN => 'KRYPTOLAN',
		self::PROTOCOL_RVD => 'RVD',
		self::PROTOCOL_IPPC => 'IPPC',
		self::PROTOCOL_SAT_MON => 'SAT-MON',
		self::PROTOCOL_VISA => 'VISA',
		self::PROTOCOL_IPCV => 'IPCV',
		self::PROTOCOL_CPNX => 'CPNX',
		self::PROTOCOL_CPHB => 'CPHB',
		self::PROTOCOL_WSN => 'WSN',
		self::PROTOCOL_PVP => 'PVP',
		self::PROTOCOL_BR_SAT_MON => 'BR-SAT-MON',
		self::PROTOCOL_SUN_ND => 'SUN-ND',
		self::PROTOCOL_WB_MON => 'WB-MON',
		self::PROTOCOL_WB_EXPAK => 'WB-EXPAK',
		self::PROTOCOL_ISO_IP => 'ISO-IP',
		self::PROTOCOL_VMTP => 'VMTP',
		self::PROTOCOL_SECURE_VMTP => 'SECURE-VMTP',
		self::PROTOCOL_VINES => 'VINES',
		self::PROTOCOL_TTP => 'TTP',
		self::PROTOCOL_IPTM => 'IPTM',
		self::PROTOCOL_NSFNET_IGP => 'NSFNET-IGP',
		self::PROTOCOL_DGP => 'DGP',
		self::PROTOCOL_TCF => 'TCF',
		self::PROTOCOL_EIGRP => 'EIGRP',
		self::PROTOCOL_OSPFIGP => 'OSPFIGP',
		self::PROTOCOL_SPRITE_RPC => 'Sprite-RPC',
		self::PROTOCOL_LARP => 'LARP',
		self::PROTOCOL_MTP => 'MTP',
		self::PROTOCOL_AX25 => 'AX.25',
		self::PROTOCOL_IPIP => 'IPIP',
		self::PROTOCOL_MICP => 'MICP (deprecated)',
		self::PROTOCOL_SCC_SP => 'SCC-SP',
		self::PROTOCOL_ETHERIP => 'ETHERIP',
		self::PROTOCOL_ENCAP => 'ENCAP',
		self::PROTOCOL_GMTP => 'GMTP',
		self::PROTOCOL_IFMP => 'IFMP',
		self::PROTOCOL_PNNI => 'PNNI',
		self::PROTOCOL_PIM => 'PIM',
		self::PROTOCOL_ARIS => 'ARIS',
		self::PROTOCOL_SCPS => 'SCPS',
		self::PROTOCOL_QNX => 'QNX',
		self::PROTOCOL_A_N => 'A/N',
		self::PROTOCOL_IPCOMP => 'IPComp',
		self::PROTOCOL_SNP => 'SNP',
		self::PROTOCOL_COMPAQ_PEER => 'Compaq-Peer',
		self::PROTOCOL_IPX_IN_IP => 'IPX-IN-IP',
		self::PROTOCOL_VRRP => 'VRRP',
		self::PROTOCOL_PGM => 'PGM',
		self::PROTOCOL_L2TP => 'L2TP',
		self::PROTOCOL_DDX => 'DDX',
		self::PROTOCOL_IATP => 'IATP',
		self::PROTOCOL_STP => 'STP',
		self::PROTOCOL_SRP => 'SRP',
		self::PROTOCOL_UTI => 'UTI',
		self::PROTOCOL_SMP => 'SMP',
		self::PROTOCOL_SM => 'SM',
		self::PROTOCOL_PTP => 'PTP',
		self::PROTOCOL_ISIS_OVER_IPV4 => 'ISIS over IPv4',
		self::PROTOCOL_FIRE => 'FIRE',
		self::PROTOCOL_CRTP => 'CRTP',
		self::PROTOCOL_CRUDP => 'CRUDP',
		self::PROTOCOL_SSCOPMCE => 'SSCOPMCE',
		self::PROTOCOL_IPLT => 'IPLT',
		self::PROTOCOL_SPS => 'SPS',
		self::PROTOCOL_PIPE => 'PIPE',
		self::PROTOCOL_SCTP => 'SCTP',
		self::PROTOCOL_FC => 'FC',
		self::PROTOCOL_RSVP_E2E_IGNORE => 'RSVP-E2E-IGNORE',
		self::PROTOCOL_MOBILITY_HEADER => 'Mobility Header',
		self::PROTOCOL_UDPLITE => 'UDPLite',
		self::PROTOCOL_MPLS_IN_IP => 'MPLS-in-IP',
		self::PROTOCOL_MANET => 'manet',
		self::PROTOCOL_HIP => 'HIP',
		self::PROTOCOL_SHIM6 => 'Shim6',
		self::PROTOCOL_WESP => 'WESP',
		self::PROTOCOL_ROHC => 'ROHC',
	);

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
	 * Returns protocol names
	 *
	 * @author Michal Kliment
	 * @return array         Protocols
	 */
	public static function protocols()
	{
		return self::$protocols;
	}

	/**
	 * Returns protocol name by its given number
	 *
	 * @author Michal Kliment
	 * @param  integer $number Protocol number
	 * @return string         Protocol name
	 */
	public static function protocol($number)
	{
		if (array_key_exists($number, self::$protocols))
		{
			return self::$protocols[$number];
		}
	}
}
