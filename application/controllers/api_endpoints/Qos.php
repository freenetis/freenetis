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
 * The "Qos_Api" end point class that provides QoS function
 *
 * @author Michal Kliment
 * @Consumes(application/json)
 * @Produces(application/json)
 */
class Qos_Api
{

	/**
	 * @GET
	 * @Path(/classes/{groupid:\d+}/)
	 */
	public function get_classes($groupid)
	{
		if (!module::e('qos'))
			return ResponseBuilder::bad_request("QoS is not enabled.");

		$speed_group = new Speed_group_Model($groupid);

        if (!$speed_group->id)
            return ResponseBuilder::not_found();
		
		$classes = $speed_group->get_classes();

		// set state of module (last activation time)
		Settings::set('qos_state', date('Y-m-d H:i:s'));

		return $classes;
	}

}
