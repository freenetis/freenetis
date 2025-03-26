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
	protected $belongs_to = array
	(
		'bank_account',
		'sequence'
	);
	
	protected $has_and_belongs_to_many = array('external_ids');
	
	/* Type: invoice */
	const TYPE_INVOICE = 1;
	/* Type: voucher */
	const TYPE_VOUCHER = 2;
	/* Type: member */
	const TYPE_MEMBER = 3;
	
	/**
	* Types for sequence
	* 
	* @var array
	*/
	private static $types = array
	(
		self::TYPE_INVOICE => 'Invoice',
		self::TYPE_VOUCHER => 'Voucher',
		self::TYPE_MEMBER => 'Member'
	);
	
	/**
	* Array which indicates if sequence type has another sequence
	* 
	* @var array
	*/
	private static $has_another_sequence = array
	(
		self::TYPE_INVOICE => FALSE,
		self::TYPE_VOUCHER => FALSE,
		self::TYPE_MEMBER => self::TYPE_INVOICE
	);
	
	/**
	* Array which indicates if sequence type has to fill out bank account
	* 
	* @var array
	*/
	private static $has_bank_account = array
	(
		self::TYPE_INVOICE => FALSE,
		self::TYPE_VOUCHER => FALSE,
		self::TYPE_MEMBER => TRUE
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
	* Returns another sequence if sequence type has another sequence, otherwise returns FALSE
	* 
	* @author Michal Kliment
	* @param integer $type
	* @return integer|boolean 
	*/
	public static function has_another_sequence ($type)
	{
		if (isset(self::$has_another_sequence[$type]))
			return self::$has_another_sequence[$type];
		else
			return FALSE;
	}
	
	/**
	* Returns array children types of other sequences
	*
	* @author Michal Kliment
	* @return array Array of unique sequence type IDs that are children of other sequences
	*/
	public static function child_types()
	{
		return array_unique(
			array_filter(
				array_values(self::$has_another_sequence)
			)
		);
	}
	
	/**
	* Returns TRUE if sequence type has bank account
	* 
	* @author Michal Kliment
	* @param integer $type
	* @return boolean 
	*/
	public static function has_bank_account ($type)
	{
		if (isset(self::$has_bank_account[$type]))
			return self::$has_bank_account[$type];
		else
			return FALSE;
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
		
		return $arr[count($arr) - 1];
	}

	/**
	 * Returns allowed sequences to the contract
	 * 
	 * @author Jakub Juracka
	 * @return array
	 */
	public function get_for_export()
	{
		$allowed_ids = str_replace(';', ',', Settings::get('contract_sequences'));

		$data = $this->db->query("
			SELECT *
			FROM sequences
			WHERE id IN ($allowed_ids)
		");

		return arr::from_objects($data);
	}
	
	/**
	 * Prints object as string
	 * 
	 * @author Michal Kliment
	 * @return type
	 */
	public function __toString()
	{	
		return $this->name . ' (' . $this->prefix . ')';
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
				SELECT
					s.*,
					ss.id AS another_sequence_id,
					ss.name AS another_sequence_name,
					ba.name AS bank_account
				FROM sequences s
				LEFT JOIN sequences ss ON s.sequence_id = ss.id
				LEFT JOIN bank_accounts ba ON s.bank_account_id = ba.id
				ORDER BY " . $this->db->escape_column($order_by) . " $order_by_direction
				LIMIT " . intval($limit_from) . ", " . intval($limit_results)
		);
    }
	
	/**
	 * Returns all active sequences with given type
	 *
	 * @return Mysql_Result
	 */
	public function get_active_sequences($type = null)
	{
		$filter = '';
		
		if (!empty($type))
			$filter = " AND type = $type";
		
		// query
        return $this->db->query("
				SELECT id, name, prefix
				FROM sequences 
				WHERE active = 1
				$filter
		");
	}
	
	/**
	 * Returns sequence number
	 * 
	 * @author Jan Dubina
	 */
	public function get_sequence_number()
	{	
		//get all existing numbers
		if ($this->type == Sequence_Model::TYPE_INVOICE)
			$sequence_numbers = array_values(ORM::factory('invoice')
												->where('sequence_id', $this->id)
												->select_list('id', 'invoice_nr', 'invoice_nr')
											);
		elseif ($this->type == Sequence_Model::TYPE_VOUCHER)
			$sequence_numbers = array_values(ORM::factory('voucher')
												->where('sequence_id', $this->id)
												->select_list('id', 'voucher_nr', 'voucher_nr')
											);
		elseif ($this->type == Sequence_Model::TYPE_MEMBER)
			$sequence_numbers = array_values(ORM::factory('member')
												->where('order_number <> ""')
												->select_list('id', 'order_number', 'order_number')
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
	
}
