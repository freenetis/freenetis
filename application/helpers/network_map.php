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
 * Helper for the network map (devices on the map, the link of a device to
 * the main router). It was part of the REST API of the old mobile app.
 *
 * @author Jakub Juračka
 * @package Helper
 */
class network_map
{
	/**
	 * Device which ends the path of a device link (main router)
	 */
	const LINK_ENDPOINT_DEVICE_ID = 19730;

	/**
	 * Returns GPS coordinates of address point
	 *
	 * @param Address_point_Model $ap
	 * @return object with gpsx and gpsy
	 */
	public static function address_point_gps($ap)
	{
		if (!$ap->id)
		{
			return (object) array('gpsx' => '', 'gpsy' => '');
		}

		$gps = $ap->get_gps_coordinates();

		if ($gps)
		{
			return $gps;
		}

		return (object) array('gpsx' => '', 'gpsy' => '');
	}

	/**
	 * Compares two GPS coordinates
	 *
	 * @param object $gps1
	 * @param object $gps2
	 * @return bool TRUE if they are same
	 */
	public static function compare_gps($gps1, $gps2)
	{
		return $gps1->gpsx == $gps2->gpsx && $gps1->gpsy == $gps2->gpsy;
	}

	/**
	 * Returns string form of address point
	 *
	 * @param Address_point_Model $ap
	 * @return string
	 */
	public static function address_point_string($ap)
	{
		if (!$ap)
		{
			return '';
		}

		$street = $ap->street->street ? $ap->street->street : $ap->town->quarter;

		$res = $street . ' '
				. $ap->street_number . ', '
				. $ap->town->town . ', '
				. $ap->town->zip_code;

		$res = text::trim(text::trim(text::trim($res), ','));

		if ($ap->name && $ap->name !== '')
		{
			$res = $ap->name . ' - ' . $res;
		}

		return $res;
	}

	/**
	 * Formats duration in seconds as e.g. "2d 3h:15m:4s"
	 *
	 * @param integer $t seconds
	 * @return string
	 */
	public static function seconds_to_time($t)
	{
		$sec_in_min = 60;
		$sec_in_hour = $sec_in_min * 60;
		$sec_in_day = $sec_in_hour * 24;

		$days = floor($t / $sec_in_day);
		$t = $t - ($days * $sec_in_day);

		$hours = floor($t / $sec_in_hour);
		$t = $t - ($hours * $sec_in_hour);

		$minutes = floor($t / $sec_in_min);
		$t = $t - ($minutes * $sec_in_min);

		$seconds = $t;

		$res_time = $days ? $days . 'd ' : '';
		$res_time .= $hours ? $hours . 'h:' : '';
		$res_time .= $minutes ? $minutes . 'm:' : '';
		$res_time .= $seconds ? $seconds . 's' : '';

		return text::rtrim(text::rtrim($res_time), ':');
	}

	/**
	 * Returns link of device from main router to the given device, devices
	 * on the same place are grouped
	 *
	 * @param integer $device_id
	 * @return array|NULL NULL if device or its link is not found
	 */
	public static function device_link($device_id)
	{
		$device = new Device_Model($device_id);
		$enum_model = new Enum_type_Model();
		$monitor_model = new Monitor_host_Model();

		if (!$device->id)
		{
			return NULL;
		}

		// get path to the endpoint
		$ids = $device->get_path(self::LINK_ENDPOINT_DEVICE_ID);

		if (empty($ids))
		{
			return NULL;
		}

		$data = $device->get_all_devices(array
		(
			'order_by'		=> 'gps',
			'filter_sql'	=> " id IN ('" . implode("','", $ids) . "')"
		));

		$result = array();
		$last_gps = self::address_point_gps(new Address_point_Model());
		$last_arr = array();

		foreach ($data as $device)
		{
			$d = new Device_Model($device->id);
			$gps = self::address_point_gps($d->address_point);
			$monitor = $monitor_model->where('device_id', $d->id)->find();

			$status = __('Unknown');
			$downtime = '';

			// get status
			if ($monitor->id)
			{
				$status = __($monitor_model->get_label($monitor->state));

				if ($monitor->state == Monitor_host_Model::STATE_DOWN)
				{
					$downtime = self::seconds_to_time(
							strtotime($monitor->last_attempt_date) -
							strtotime($monitor->state_changed_date)
					);
				}
			}

			$index = array_search($d->id, $ids);

			$item = array
			(
				'id'				=> $d->id,
				'order'				=> $index + 1,
				'name'				=> $d->name,
				'type_id'			=> $d->type,
				'type'				=> $enum_model->get_value($d->type),
				'status'			=> ucfirst($status),
				'downtime'			=> $downtime,
				'connected_from_id'	=> $index == (count($ids) - 1) ? '' : $ids[$index + 1],
				'connected_to_id'	=> $index == 0 ? '' : $ids[$index - 1],
				'address_point_id'	=> $d->address_point_id,
				'address'			=> self::address_point_string($d->address_point),
			);

			if (self::compare_gps($gps, $last_gps))
			{
				$last_arr[] = $item;
				continue;
			}

			if (count($last_arr))
			{
				$result[] = array
				(
					'gps'	=> $last_gps,
					'data'	=> $last_arr
				);
			}

			$last_arr = array($item);
			$last_gps = $gps;
		}

		if (count($last_arr))
		{
			$result[] = array
			(
				'gps'	=> $last_gps,
				'data'	=> $last_arr
			);
		}

		return $result;
	}
}
