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
 * Voucher items
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $voucher_id
 * @property Voucher_model $voucher
 * @property integer $account_id
 * @property Account_model $account
 * @property string $name
 * @property string $code
 * @property double $quantity
 * @property double $price
 * @property integer $vat_included
 * @property integer $vat_rate_id
 * @property Vat_rate_model $vat_rate
 * @property ORM_Iterator $transfers
 */
class Voucher_item_Model extends ORM
{	
    protected $belongs_to = array('voucher', 'account', 'vat_rate');
	
	protected $has_and_belongs_to_many = array('voucher_items_transfers' => 'transfers');

	/**
	 * Gets items of voucher
	 *
	 * @param integer $voucher_id
	 * @return Mysql_Result
	 */
	public function get_items_of_voucher($voucher_id)
	{
		return $this->db->query("
				SELECT id, voucher_id, name, code, quantity, vat_rate_perc,
					price, vat_included, currency, type, total_vat,
					ROUND(
							IF(vat_included = 1,
								price * quantity, 
								price * quantity + total_vat)
							, 2) AS total_price_vat,
					ROUND(
							IF(vat_included = 1,
								price * quantity - total_vat, 
								price * quantity)
							, 2) AS total_price
				FROM
				(
					SELECT v.id, voucher_id, v.name, code, quantity, price,
						vat_rate_perc, vr.type, vat_rate, vat_included, currency,
						ROUND(
								IF(vat_included = 1, 
									(price * quantity * round(vat_rate / (vat_rate + 1), 4)),
									price * quantity * vat_rate)
								, 2) AS total_vat
					FROM voucher_items v
					LEFT JOIN vat_rates vr
					ON vr.id = v.vat_rate_id
					LEFT JOIN
					(
						SELECT id, currency
						FROM vouchers vo
					) vu
					ON vu.id = v.voucher_id
					WHERE voucher_id = ?
				) vv
		", $voucher_id);
	}
	
	/**
	 * Gets items of voucher for export
	 *
	 * @param integer $voucher_id
	 * @return Mysql_Result
	 */
	public function get_items_of_voucher_export($voucher_id)
	{
		return $this->db->query("
				SELECT v.id, voucher_id, v.name, code, quantity, price,
					vr.type, vat_included, vat_rate, pohoda
				FROM voucher_items v
				LEFT JOIN vat_rates vr
				ON vr.id = v.vat_rate_id
				LEFT JOIN account_external_ids e
				ON e.account_id = v.account_id
				WHERE voucher_id = ?
		", $voucher_id);
	}
}
