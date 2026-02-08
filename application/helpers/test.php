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
 * Helper for testing
 * 
 * @author Michal Kliment
 */
class test
{
	/**
	 * Check object has attribute
	 * 
	 * @author Michal Kliment
	 * @param object $object
	 * @param array $attributes
	 */
	public static function object_has_attribute($object, $attribute)
	{		
		return $object && is_object($object) && $attribute && (property_exists($object, $attribute) || isset($object->$attribute));
	}
	
	/**
	 * Check object has attributes
	 * 
	 * @author Michal Kliment
	 * @param object $object
	 * @param array $attributes
	 */
	public static function object_has_attributes($object, $attributes)
	{
		// check object is real object
		if (!$object || !is_object($object) || !is_array($attributes))
			return false;
		
		foreach ($attributes as $attribute)
		{
			// check attribute exist
			if (!$attribute || !property_exists($object, $attribute) && !isset($object->$attribute))
				return false;
		}
		
		return true;
	}
}
