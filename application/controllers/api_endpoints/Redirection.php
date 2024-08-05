<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is release under GPLv3 licence.
 *
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 *
 * More info about project can be found:
 * http://www.freenetis.org/
 *
 */

use \phpaxrs\http\ResponseBuilder;

/**
 * The "Redirection_Api" end point class that provides redirection function
 *
 * @author Michal Kliment
 * @Consumes(application/json)
 * @Produces(application/json)
 */
class Redirection_Api
{

	/**
	 * @GET
	 * @Path(/ranges)
	 */
	public function get_redirected_ranges()
	{
		if (!module::e('redirection'))
			return ResponseBuilder::bad_request("Redirection is not enabled.");

		$ranges = ORM::factory('subnet')->get_redirected_ranges();
		
		$items = array();
		
		foreach ($ranges as $range)
		{
			$items[] = $range->subnet_range;
		}

		$summary = filter_input(INPUT_GET, 'summary');

		if ($summary)
		{
			$items = network::summary_ranges($items);
		}

		// set state of module (last activation time)
		Settings::set('redirection_state', date('Y-m-d H:i:s'));

		return $items;
	}

	/**
	 * @GET
	 * @Path(/allowed)
	 */
	public function get_allowed_ip_addresses()
	{
		if (!module::e('redirection'))
			return ResponseBuilder::bad_request("Redirection is not enabled.");

		$allowed_ip_addresses = ORM::factory('ip_address')->get_allowed_ip_addresses();
		
		$items = array();
		
		foreach ($allowed_ip_addresses as $ip_address)
		{
			$items[] = $ip_address->ip_address;
		}

		$summary = filter_input(INPUT_GET, 'summary');

		if ($summary)
		{
			$items = network::summary($items);
		}

		// set state of module (last activation time)
		Settings::set('redirection_state', date('Y-m-d H:i:s'));

		return $items;
	}

	/**
	 * @GET
	 * @Path(/cancelable)
	 */
	public function get_ip_addresses_with_self_cancel()
	{
		if (!module::e('redirection'))
			return ResponseBuilder::bad_request("Redirection is not enabled.");

		$cancelable_ip_addresses = ORM::factory('ip_address')->get_ip_addresses_with_self_cancel();
		
		$items = array();
		
		foreach ($cancelable_ip_addresses as $ip_address)
		{
			$items[] = $ip_address->ip_address;
		}

		// set state of module (last activation time)
		Settings::set('redirection_state', date('Y-m-d H:i:s'));

		return $items;
	}

}
