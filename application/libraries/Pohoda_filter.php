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
 * This is library representing filter for Pohoda stormware queries
 * 
 * @author Jakub Juračka
 * @version 2.0
 */
class Pohoda_filter
{
    /**
     * 
     */
    private $create_date_start = null; 
    private $created_date_end = null; 
    private $last_change_date = null;
    private $partners_names = []; 
    private $organization_identifiers = [];
    private $registration_numbers = [];
    private $remote_identifiers = [];
    private $ean = [];
    private $product_name = [];
    private $evidence_number = null;



    /**
     * Clears filter
     * 
     * @return Pohoda_filter
     */
    public function clear()
    {
        $this->create_date_start = null;
        $this->created_date_end = null;
        $this->last_change_date = null;
        $this->partners_names = [];
        $this->organization_identifiers = [];

        return $this;
    }

    /**
     * Filter by ID number (equals to symVar)
     * 
     * @param $number
     */
    public function id_number($number)
    {
        $this->evidence_number = $number;
        return $this;
    }

    /**
     * Sets create date param
     * 
     * @param string $from
     * @param string|null $to - If null, then current timestamp is set 
     * 
     * POHODA \dateFrom\ - \dateTill\ attribute
     * 
     * @return Pohoda_filter
     */
    public function create_date($from, $to = null)
    {
        if(!$to)
        {
            $to = date('Y-m-d');
        }

        $from = strtotime($from);
        $to = strtotime($to);


        $this->created_date_end = $to;
        $this->create_date_start = $from;

        return $this;
    }

    /**
     * Sets filter last change datetime
     * 
     * @param string $date
     * 
     * POHODA \lastChanges\ attribute
     * 
     * @return Pohoda_filter
     */
    public function last_update($date)
    {
        $this->last_change_date = strtotime($date);

        return $this;
    }

    /**
     * Sets filter for registration numbers
     * 
     * @param array|int $reg_numbers
     * 
     * POHODA \selectedNumbers\ attribute
     * 
     * @return Pohoda_filter
     */
    public function registration_number($reg_numbers)
    {
        if(!is_array($reg_numbers))
        {
            $reg_numbers = [$reg_numbers];
        }

        $this->registration_numbers = $reg_numbers;

        return $this;
    }

    /**
     * Filtering by remote identifiers
     * 
     * @param array|int $identifiers ?????????????????????????????????????????????????????
     * 
     * POHODA \extId\ attribute
     * 
     * @return Pohoda_filter
     */
    public function remote_identifier($identifiers)
    {
        if(!is_array($identifiers))
        {
            $identifiers = [$identifiers];
        }

        $this->remote_identifiers = $identifiers;

        return $this;
    }

    /**
     * Filtering by EAN code
     * 
     * @param array|int $ean ?????????????????????????????????????????????????????
     * 
     * POHODA \EAN\ attribute
     * 
     * @return Pohoda_filter
     */
    public function ean($ean)
    {
        if(!is_array($ean))
        {
            $ean = [$ean];
        }

        $this->ean = $ean;

        return $this;
    }

    
    /**
     * Filtering by product name
     * 
     * @param array|int $ean ?????????????????????????????????????????????????????
     * 
     * POHODA \name\ attribute
     * 
     * @return Pohoda_filter
     */
    public function product_name($name)
    {
        if(!is_array($name))
        {
            $name = [$name];
        }

        $this->product_name = $name;

        return $this;
    }

    /**
     * Sets filter partner name
     * 
     * @param array|string $names
     * 
     * POHODA \selectedCompanys\ attribute
     * 
     * @return Pohoda_filter
     */
    public function partner_name($names)
    {
        if(!is_array($names))
        {
            $names = [$names];
        }

        foreach($names as $n)
        {
            $this->partners_names[] = $n;
        }
        
        return $this;
    }

    /**
     * Sets filter organization identifier
     * 
     * @param int|array $organization_identifiers
     * 
     * POHODA \selectedIco\ attribute
     * 
     * @return Pohoda_filter
     */
    public function organization_identifier($organization_identifiers)
    {
        if(!is_array($organization_identifiers))
        {
            $organization_identifiers = [$organization_identifiers];
        }

        foreach($organization_identifiers as $i)
        {
            $this->organization_identifiers[] = $i;
        }

        return $this;
    }

    /**
     * Returns filter data
     * 
     * @return object
     */
    public function get_filter_data()
    {
        return (object) array
        (
            'create_date_start' => $this->create_date_start,
            'create_date_end'   => $this->created_date_end,
            'last_update_date'  => $this->last_change_date,
            'names'              => $this->partners_names,
            'organization_identifiers' => $this->organization_identifiers,
            'id_number'         => $this->evidence_number
        );
    }
}