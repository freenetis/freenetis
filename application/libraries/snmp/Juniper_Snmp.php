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
 * SNMP driver for Juniper switches (tested on Juniper MX204).
 * This class MUST not be initialized directly, use Snmp_Factory!
 * 
 * @author Michal Kliment
 * @see Abstract_Snmp
 */
class Juniper_Snmp extends Abstract_Snmp
{
	
	/**
	 * Checks if the driver is compactible with the driver.
	 * 
	 * @param string $device_ip Device IP address
	 * @return bool Is compactible?
	 */
	public function isCompactibleDriverWith($device_ip)
	{
		if (!valid::ip($device_ip))
		{
			throw new InvalidArgumentException('Wrong IP address of the device');
		}
		
		try
		{
			$this->startErrorHandler();
			snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
			$row = snmp2_get(
					$device_ip, $this->comunity, 'iso.3.6.1.2.1.1.1.0',
					$this->timeout, $this->retries
			);
			$this->stopErrorHandler();
		}
		catch (Exception $e)
		{
			return FALSE;
		}
		
		return (text::starts_with($row, 'Juniper '));
	}
	
	/**
	 * Obtain MAC address of a device with the given IP address from ARP table.
	 * 
	 * @param string $device_ip IP address of the device (we would like to know his MAC)
	 * @return string MAC address in format xx:xx:xx:xx:xx:xx
	 * @throws Exception On SNMP error or wrong SNMP response
	 * @throws InvalidArgumentException On wrong IP address
	 */
	public function getARPMacAddressOf($device_ip)
	{
		if (!valid::ip($device_ip))
		{
			throw new InvalidArgumentException('Wrong IP address of the device');
		}

		$arp_table = $this->getARPTable();

		if (array_key_exists($device_ip, $arp_table))
		{
			return $arp_table[$device_ip];
		}
		else
		{
			throw new Exception('Given IP address ' . $device_ip
				. ' not in ARP table on ' . $this->deviceIp);
		}
	}
	
	/**
	 * Obtain MAC address of a device with the given IP address from DHCP server.
	 * 
	 * @param string $device_ip IP address of the device (we would like to know his MAC)
	 * @return string MAC address in format xx:xx:xx:xx:xx:xx
	 * @throws Exception On SNMP error or wrong SNMP response
	 * @throws InvalidArgumentException On wrong IP address
	 */
	public function getDHCPMacAddressOf($device_ip)
	{
		/**
		 * @todo Do it :-)
		 */
		throw new DHCPMacAddressException('Not implemented');
	}
	
	/**
	 * Obtaint port number with given MAC address.
	 * 
	 * @param string $mac_address MAC address of the device (we would like to know to which port is connected)
	 * @return string MAC address in format xx:xx:xx:xx:xx:xx
	 * @throws Exception On SNMP error or wrong SNMP response
	 * @throws InvalidArgumentException On wrong IP address
	 */
	public function getPortNumberOf($mac_address)
	{
		/**
		 * @todo Do it :-)
		 */
		throw new DHCPMacAddressException('Not implemented');
	}
	
	/**
	 * Obtain names of all network interfaces of device
	 * 
	 * @return array Network interfaces of device
	 * @throws Exception On SNMP error or wrong SNMP response
	 */
	public function getIfaces()
	{
		$this->startErrorHandler();
		snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
		$ifaces = snmp2_real_walk(
				$this->deviceIp, $this->comunity, 
				'iso.3.6.1.2.1.31.1.1.1.1',
				$this->timeout, $this->retries
		);
		$this->stopErrorHandler();

		$items = array();

		foreach ($ifaces as $key => $value)
		{
			$pieces = explode('.', $key);

			$index = $pieces[count($pieces)-1];

			$items[$index] = $value;
		}

		return $items;
	}
	
	/**
	 * Obtain current state of device's ports
	 * 
	 * @return array Current states of all ports
	 * @throws Exception On SNMP error or wrong SNMP response
	 */
	public function getPortStates()
	{
		/**
		 * @todo Do it :-)
		 */
		throw new DHCPMacAddressException('Not implemented');
	}
	
	/**
	 * Obtain ARP table of device
	 * 
	 * @return array Whole ARP table from device
	 * @throws Exception On SNMP error or wrong SNMP response
	 */
	public function getARPTable()
	{
		// obtain whole ARP table
		$this->startErrorHandler();
		snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
		$arp_table = snmp2_real_walk(
				$this->deviceIp, $this->comunity, 
				'iso.3.6.1.2.1.4.22.1.2',
				$this->timeout, $this->retries
		);
		$this->stopErrorHandler();

		$table = array();

		foreach($arp_table as $key => $value)
		{
			$pieces = explode('.', $key);

			$ip_address = implode('.', array_slice($pieces, count($pieces) - 4, 4));
			$mac = network::bin2mac($value);

			$table[$ip_address] = $mac;
		}
		
		return $table;
	}
	
	/**
	 * Obtain DHCP leases of device
	 * 
	 * @return array All DHCP leases
	 * @throws Exception On SNMP error or wrong SNMP response
	 */
	public function getDHCPLeases()
	{
		return array();
	}
	
	/**
	 * Obtain device's hostname from DHCP leases of device
	 * 
	 * @param string $device_ip IP address to which we will search for hostname
	 * @return string Hostname for given IP address
	 * @throws Exception On SNMP error or wrong SNMP response
	 * @throws InvalidArgumentException On wrong IP address
	 */
	public function getDHCPHostnameOf($device_ip)
	{
		return FALSE;
	}
	
	/**
	 * Obtain wireless info of device
	 * 
	 * @return array Current wireless info
	 * @throws Exception On SNMP error or wrong SNMP response
	 */
	public function getWirelessInfo()
	{
		return array();
	}

	public function getPorts()
	{
		$ifaces = $this->getIfaces();

		snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
		$ports = snmp2_real_walk(
				$this->deviceIp, $this->comunity, 
				'iso.3.6.1.2.1.17.1.4.1.2',
				$this->timeout, $this->retries
		);
		$this->stopErrorHandler();

		$items = array();

		foreach ($ports as $key => $value)
		{
			$pieces = explode('.', $key);

			$index = $pieces[count($pieces)-1];

			$items[$index] = $ifaces[$value];
		}

		return $items;
	}
	
	/**
	 * Obtain MAC table from device
	 * 
	 * @return array Whole MAC table
	 * @throws Exception On SNMP error or wrong SNMP response
	 */
	public function getMacTable()
	{
		$ports = $this->getPorts();
		
		// obtain whole ARP table
		$this->startErrorHandler();
		snmp_set_valueretrieval(SNMP_VALUE_PLAIN);
		$mac_table = snmp2_real_walk(
				$this->deviceIp, $this->comunity, 
				'iso.3.6.1.2.1.17.7.1.2.2.1',
				$this->timeout, $this->retries
		);
		$this->stopErrorHandler();

		$items = array();

		foreach($mac_table as $key => $value)
		{
			if (!array_key_exists($value, $ports))
				continue;

			$pieces = explode('.', $key);

			$mac = network::dec2mac(
				implode('.', array_slice($pieces, count($pieces) - 6, 6))
			);

			$items[$mac] = (object) array
			(
				'port_nr' => NULL,
				'port_name' => $ports[$value],
				'mac_address' => $mac
			);
		}

		return array_values($items);
	}
}