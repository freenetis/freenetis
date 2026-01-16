<?php

class KO7_ArrConverter
{
    public function _toArray()
	{
		// Get only publicly accessible 
		$reflectionObject    = new ReflectionObject($this);
		$classProps = $reflectionObject->getProperties(ReflectionProperty::IS_PROTECTED) + 
			$reflectionObject->getProperties(ReflectionProperty::IS_PUBLIC);
		
		$result = [];

		foreach($classProps as $prop)
		{
			$k = $prop->name;
			$result[$k] = $this->$k;
		}

		return $result;
	}
}