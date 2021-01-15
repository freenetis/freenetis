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
 * Customer service fee model
 * 
 * @package Model
 * 
 * @property integer $customer_service_id
 * @property integer $fee_id
 * @property integer $type - Specify type of "customer <-> fee" link
 * 
 * @property Customer_service_Model $customer_service
 * @property Fee_Model $fee
 */
class Customer_service_fee_Model extends ORM
{
    /** TYPES */
    const TYPE_STARNDARD = 1;
    const TYPE_REQUIREMENT = 2;

    /** Valid types */
    private static $valid_types = array
    (
        self::TYPE_STARNDARD,
        self::TYPE_REQUIREMENT
    );

    protected $has_one = array
    (
        'fee',
        'customer_service'
    );

    /**
     * Checks if type is valid
     */
    public static function is_valid($type)
    {
        if(!in_array($type, self::$valid_types))
        {
            return false;
        }

        return true;
    }

    /**
     * Delete customer service fees
     * 
     * @param $customer_service_id
     * 
     * @author Jakub Juracka 
     */
    public function delete_service_fees($customer_service_id)
    {
        $this->db->query('
            DELETE FROM customer_service_fees
            WHERE customer_service_id = ?
        ', array($customer_service_id));
    }
}
