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
 * Account assignment is used for accounting of invoices, vouchers, etc.
 * 
 * @author Michal Kliment
 * @package Model
 * 
 * @property integer $id
 * @property string $name
 * @property integer $base_origin_id
 * @property Account_Model $base_origin
 * @property integer $base_destination_id
 * @property Account_Model $base_destination
 * @property integer $standard_vat_rate_origin_id
 * @property Account_Model $standard_vat_rate_origin
 * @property integer $standard_vat_rate_destination_id
 * @property Account_Model $standard_vat_rate_destination
 * @property integer $first_reduced_vat_rate_origin_id
 * @property Account_Model $first_reduced_vat_rate_origin
 * @property integer $first_reduced_vat_rate_destination_id
 * @property Account_Model $first_reduced_vat_rate_destination
 * @property integer $second_reduced_vat_rate_origin_id
 * @property Account_Model $second_reduced_vat_rate_origin
 * @property integer $second_reduced_vat_rate_destination_id
 * @property Account_Model $second_reduced_vat_rate_destination
 * @property ORM_Iterator $external_ids
 */
class Account_assignment_Model extends ORM
{
	protected $belongs_to = array
	(
		'base_origin' => 'account',
		'base_destination' => 'account',
		'standard_vat_rate_origin' => 'account',
		'standard_vat_rate_destination' => 'account',
		'first_reduced_vat_rate_origin' => 'account',
		'first_reduced_vat_rate_destination' => 'account',
		'second_reduced_vat_rate_origin' => 'account',
		'second_reduced_vat_rate_destination' => 'account'
	);
	
	protected $has_and_belongs_to_many = array
	(
		'external_ids'
	);
	
	/**
	 * Returns object as string
	 * 
	 * @author Michal Kliment
	 * @return string
	 */
	public function __toString()
	{
		return $this->name;
	}
	
	/**
	 * Returns all account assignments
	 * 
	 * @author Michal Kliment
	 * @return MySQL_Result
	 */
	public function get_all_account_assignments()
	{
		return $this->db->query("
			SELECT
				aa.id, aa.name, aa.base_origin_id, aa.base_destination_id,
				CONCAT(oa.account_attribute_id, ' - ', oa.name) AS base_origin_name,
				CONCAT(da.account_attribute_id, ' - ', da.name) AS base_destination_name
			FROM account_assignments aa
			JOIN accounts oa ON aa.base_origin_id = oa.id
			JOIN accounts da ON aa.base_destination_id = da.id
		");
	}
	
	/**
	 * Returns name of base origin account name
	 * 
	 * @author Michal Kliment
	 * @return string
	 */
	public function get_base_origin_name()
	{
		if ($this->base_origin_id)
			return $this->base_origin->account_attribute.' - '.$this->base_origin->name;
		else
			return NULL;
	}
	
	/**
	 * Returns name of base destination account name
	 * 
	 * @author Michal Kliment
	 * @return string
	 */
	public function get_base_destination_name()
	{
		if ($this->base_destination_id)
			return $this->base_destination->account_attribute.' - '.$this->base_destination->name;
		else
			return NULL;
	}
	
	/**
	 * Returns name of standard VAT rate origin account name
	 * 
	 * @author Michal Kliment
	 * @return string
	 */
	public function get_standard_vat_rate_origin_name()
	{
		if ($this->standard_vat_rate_origin_id)
			return $this->standard_vat_rate_origin->account_attribute.' - '.$this->standard_vat_rate_origin->name;
		else
			return NULL;
	}
	
	/**
	 * Returns name of standard VAT rate destination account name
	 * 
	 * @author Michal Kliment
	 * @return string
	 */
	public function get_standard_vat_rate_destination_name()
	{
		if ($this->standard_vat_rate_destination_id)
			return $this->standard_vat_rate_destination->account_attribute.' - '.$this->standard_vat_rate_destination->name;
		else
			return NULL;
	}
	
	/**
	 * Returns name of first reduced VAT rate origin account name
	 * 
	 * @author Michal Kliment
	 * @return string
	 */
	public function get_first_reduced_vat_rate_origin_name()
	{
		if ($this->first_reduced_vat_rate_origin_id)
			return $this->first_reduced_vat_rate_origin->account_attribute.' - '.$this->first_reduced_vat_rate_origin->name;
		else
			return NULL;
	}
	
	/**
	 * Returns name of first reduced VAT rate destination account name
	 * 
	 * @author Michal Kliment
	 * @return string
	 */
	public function get_first_reduced_vat_rate_destination_name()
	{
		if ($this->first_reduced_vat_rate_destination_id)
			return $this->first_reduced_vat_rate_destination->account_attribute.' - '.$this->first_reduced_vat_rate_destination->name;
		else
			return NULL;
	}
	
	/**
	 * Returns name of second reduced VAT rate origin account name
	 * 
	 * @author Michal Kliment
	 * @return string
	 */
	public function get_second_reduced_vat_rate_origin_name()
	{
		if ($this->second_reduced_vat_rate_origin_id)
			return $this->second_reduced_vat_rate_origin->account_attribute.' - '.$this->second_reduced_vat_rate_origin->name;
		else
			return NULL;
	}
	
	/**
	 * Returns name of second reduced VAT rate destination account name
	 * 
	 * @author Michal Kliment
	 * @return string
	 */
	public function get_second_reduced_vat_rate_destination_name()
	{
		if ($this->second_reduced_vat_rate_destination_id)
			return $this->second_reduced_vat_rate_destination->account_attribute.' - '.$this->second_reduced_vat_rate_destination->name;
		else
			return NULL;
	}
}