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
 * Task updates local subnets from web
 * 
 * @author Michal Kliment
 * @package Task
 */
class LocalSubnets_Update_Task extends KO7_Minion_Task
{
	protected function _execute(array $params)
	{
  		$update_last = intval(strtotime(Settings::get('local_subnets_update_last')));
  		$update_interval = intval(Settings::get('local_subnets_update_interval'));
     
        if (($update_last + $update_interval) > time() && !Valid::true($params['force']))
            return $this->_warning('Update interval is not over yet, use --force=true to force update.');
    		
        define('URL', "http://software77.net/geo-ip/?DL=1");
        
        ini_set('default_socket_timeout', 3);
        
        $local_subnet_model = new Local_subnet_Model();
  		
  		// do it in transaction
  		try
  		{
            $local_subnet_model->transaction_start();
        
            $country = new Country_Model(Settings::get('default_country'));
        
      		// default country is not set
      		if (!$country->id)
     			throw new Exception('Default country is not set.');
        
      		// read file with all subnets
      		$file = @gzfile(URL);
        
      		// bad file
      		if (!$file)
     			throw new Exception('Failed to read file from '. URL);
        
      		// select only subnets belongs to default counrty
      		$lines = preg_grep("/\"".$country->country_iso."\"/", $file);
        
      		$subnets = array();
      		foreach ($lines as $line)
      		{
     			// this shouldn't be happen
     			if (!preg_match ("/\"([0-9]+)\"\,\"([0-9]+)\"\,\"([a-zA-Z]+)\"\,\"([0-9]+)\"\,\"([A-Z]+)\"\,\"([A-Z]+)\"\,\"([a-zA-Z \(\)\:;\'\.\-]+)\"/", $line, $matches))
        				continue;
        
     			$network_address = long2ip($matches[1]);
        
     			$netmask = long2ip(~($matches[2]-$matches[1]));
        
     			$subnets[] = array
     			(
        				'network_address' => $network_address,
        				'netmask' => $netmask
     			);
      		}
        
      		// no subnets
      		if (!count($subnets))
     			throw new Exception('No subnets found for default country.');
    
 			// deletes all subnets
 			$local_subnet_model->delete_subnets();
    
 			// adds new subnets
 			$local_subnet_model->add_subnets($subnets);
    
 			$local_subnet_model->transaction_commit();
    
            // updates variable
            Settings::set('local_subnets_update_last', time());
            
            return $this->_success('Local subnet update completed successfully.');
  		}
  		catch (Exception $e)
  		{
 			$local_subnet_model->transaction_rollback();
 			
            return $this->_error('Error occurred during local subnet update', $e);
  		}
	}
}
