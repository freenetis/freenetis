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

/**
 * Description of Symbol_Model
 *
 * @author David Raška, Michal Kliment
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $member_id
 * @property Member_Model $member
 * @property integer $type
 * @property string	 $symbol
 */
class Symbol_Model extends ORM
{
	// variable symbol
	const TYPE_VARIABLE = 1;
	
	// specific symbol
	const TYPE_SPECIFIC = 2;
	
	protected $belongs_to = array('member');
	
	/**
	 * Array with all types of symbols
	 * 
	 * @var array 
	 */
	private static $types = array
	(
		self::TYPE_VARIABLE	=> 'Variable',
		self::TYPE_SPECIFIC => 'Specific'
	);
	
	/**
	 * Returns all types of symbols
	 * 
	 * @author Michal Kliment
	 * @return array
	 */
	public static function get_types()
	{
		return array_map('__', self::$types);
	}
	
	/**
	 * Returns all symbols belong to member
	 * 
	 * @author Michal Kliment
	 * @param integer $member_id
	 * @param integer $type
	 * @return MySQL_Iterator
	 */
	public function get_symbols_by_member($member_id, $type = NULL)
	{
		$type_where = "";
		
		if ($type)
		{
			$type_where = "AND type = ".intval($type);
		}
		
		return $this->db->query("
			SELECT *
			FROM symbols s
			WHERE s.member_id = ? $type_where
		", array($member_id));
	}
	
	/**
	 * Returns member ID of given symbol and type
	 * 
	 * @param int $symbol
	 * @return null|int
	 */
	public function get_member_id($symbol, $type)
	{
		$member_id = NULL;
		
		$symbol = $this->db->query("
				SELECT s.member_id
				FROM symbols s
				WHERE s.symbol = ? AND type = ?
			", array($symbol, $type))->current();
		
		if ($symbol->id)
		{
			$member_id = $symbol->member_id;
		}
		
		return $member_id;
	}
	
	/**
	 * Returns variable symbol id of given symbol
	 * 
	 * @param int $symbol
	 * @return Mysql_Result
	 */
	public function get_symbol_id($symbol, $type)
	{
		$symbol_id = NULL;
		
		$symbol = $this->db->query("
				SELECT *
				FROM symbols
				WHERE symbol = ? AND type = ?
			", array($symbol, $type))->current();
		
		if ($symbol)
		{
			$symbol_id = $symbol->id;
		}
		
		return $symbol_id;
	}
	
	/**
	 * Tests whether symbol is used in bank transfers
	 * 
	 * @author Michal Kliment
	 * @return boolean
	 */
	public function is_used()
	{	
		switch ($this->type)
		{
			case self::TYPE_VARIABLE:
				$where = "WHERE variable_symbol = ".intval($this->symbol);
				break;
			
			case self::TYPE_SPECIFIC:
				$where = "WHERE specific_symbol = ".intval($this->symbol);
				break;
			
			default:
				return FALSE;
				break;
		}
		
		$bank_transfers = $this->db->query("
			SELECT *
			FROM bank_transfers bt
			$where
		");
		
		return ($bank_transfers->count() > 0);
	}
}
