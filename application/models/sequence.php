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
 * Sequences
 * 
 * @package Model
 * 
 * @property integer $id
 * @property string $name
 * @property string $prefix
 * @property integer $starting_value
 * @property integer $num_length
 * @property integer $active
 * @property integer $type
 */
class Sequence_Model extends ORM
{	
	/* Type: invoice */
	const TYPE_INVOICE = 1;

	/* Type: member */
	const TYPE_MEMBER = 2;

	/* Type: key */
	const TYPE_KEY = 3;
	
	/**
	* Types for sequence
	* 
	* @var array
	*/
	private static $types = array
	(
		self::TYPE_INVOICE => 'Invoice',
		self::TYPE_MEMBER => 'Member',
		self::TYPE_KEY => 'Key'
	);
	
	/**
	 * Returns type in string from integer
	 * 
	 * @author Jan Dubina
	 * @param integer|string $type
	 * @return string 
	 */
	public static function get_type ($type)
	{
		if (isset(self::$types[$type]))
			return __(self::$types[$type]);
		else
			return $type;
	}
	
	/**
	 * Returns translated array with types
	 * 
	 * @author Jan Dubina
	 * @return array 
	 */
	public static function get_types ()
	{
		return array_map('__', self::$types);
	}
	
	/**
	 * Returns valid variable symbol from number
	 * 
	 * @author Jan Dubina
	 * @param string $number
	 */	
	public static function get_variable_symbol_from_number($number)
	{
		$arr = preg_split('/([0-9]{1,9}$)/', $number, -1, 
							PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
		
		return count($arr) ? $arr[count($arr) - 1] : null;
	}
	
	/**
	 * Prints object as string
	 * 
	 * @author Michal Kliment
	 * @return type
	 */
	public function __toString()
	{	
		return $this->name;
	}
	
    /**
     * Returns ORM_Iterator of all sequences
	 * 
     * @author Jan Dubina
     * @param integer $limit_from
     * @param integer $limit_results
     * @param string $order_by
     * @param string $order_by_direction
     * @return Mysql_Result
     */
	public function get_all_sequences(
			$limit_from = 0, $limit_results = 50,
			$order_by = 'id', $order_by_direction = 'ASC')
    {
		// order by direction check
		if (strtolower($order_by_direction) != 'desc')
		{
			$order_by_direction = 'asc';
		}
		// query
        return $this->db->query("
				SELECT *
				FROM sequences 
				ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
				LIMIT " . intval($limit_from) . ", " . intval($limit_results)
		);
    }

	/**
	 * Returns all sequences with given type
	 *
	 * @return Mysql_Result
	 */
	public function filter_select_list($type = null, $active = FALSE)
	{
		$where = array();
		
		if ($type)
			$where['type'] = $type;

		// display only active
		if ($active)
			$where['active'] = TRUE;
		
		// query
        return $this->where($where)->select_list();
	}
	
	/**
	 * Returns sequence number
	 * 
	 * @author Jan Dubina
	 * @param $sequence_number Current number (will not skip, for edit function)
	 */
	public function get_sequence_number($sequence_number = NULL)
	{	
		//get all existing numbers
		if ($this->type == Sequence_Model::TYPE_INVOICE)
			$sequence_numbers = array_values(ORM::factory('invoice')
												->where('sequence_id', $this->id)
												->select_list('id', 'invoice_nr', 'invoice_nr')
											);

		elseif ($this->type == Sequence_Model::TYPE_MEMBER)
			$sequence_numbers = array_values(ORM::factory('member')
												->where('sequence_id', $this->id)
												->select_list('id', 'sequence_number', 'sequence_number')
											);

		elseif ($this->type == Sequence_Model::TYPE_KEY)
			$sequence_numbers = array_values(ORM::factory('key')
												->where('sequence_id', $this->id)
												->select_list('id', 'sequence_number', 'sequence_number')
											);
		
		$value = $this->starting_value;
		
		//if there are no existing numbers
		if (empty($sequence_numbers))
			return $this->prefix . str_pad($value, $this->num_length, "0", STR_PAD_LEFT);

		//else start looking for gaps in sequence
		$i = 0;
		
		$number = $this->prefix . str_pad($value, $this->num_length, "0", STR_PAD_LEFT);
		
		$start_key = arr::search($number, $sequence_numbers);
		
		if ($start_key !== FALSE)
		{
			$i = $start_key;
		}
		
		do
		{
			$number = $this->prefix . str_pad($value, $this->num_length, "0", STR_PAD_LEFT);

			if ($sequence_number && $number == $sequence_number)
				return $number;
			
			if (strlen(strval($value)) > $this->num_length)
				return false;

			if ($number != $sequence_numbers[$i])
				return $number;
			
			$i++;
			$value++;
		}
		while (isset($sequence_numbers[$i]));
		
		//no gaps - return last number
		return $this->prefix . str_pad($value, $this->num_length, "0", STR_PAD_LEFT);
	}

	/**
	 * Test sequence number
	 * 
	 * @author Michal Kliment
	 */
	public function test_sequence_number($sequence_number = NULL)
	{
		if (!text::starts_with($sequence_number, $this->prefix))
			return FALSE;
		
		$number = str_replace($this->prefix, '', $sequence_number ?? "");

		if (strlen($number) != $this->num_length)
			return FALSE;

		if (!valid::numeric($number))
			return FALSE;

		return ((int) $number >= $this->starting_value);
	}
	
}
