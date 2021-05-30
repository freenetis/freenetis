<?php

use Mpdf\Tag\P;

defined('SYSPATH') or die('No direct script access.');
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
 * This is library for handling with Pohoda invoice item object
 * 
 * @author Jakub Juračka
 * @version 2.0
 */
class Pohoda_invoice_item
{
    /**
     * Invoice item params
     */
    public $remote_id = null;
    public $name = null;
    public $quantity = null;
    public $units = null;
    public $note = null;
    public $code = null;

    public $accounting_id = null;
    public $contract_id = null;

    public $pay_vat = null;
    public $vat_rate = null;

    public $unit_price = null;
    public $price = null;
    public $price_vat = null;
    public $price_sum = null;
    
    public $foreign_unit_price = null;
    public $foreign_price = null;
    public $foreign_price_vat = null;
    public $foreign_price_sum = null;

    /**
     * Store item detail
     */
    public $product_code = null;
    public $guarantee = null; 
    public $guarantee_type = null;

    // Stock detail
    public $store = null;
    public $stock_id = null;
    public $stock_name = null;
    public $ean = null;
    public $serial_number = null;

    /**
     * XML CONTENT
     */
    private $xml;


    /**
     * Constructor
     * 
     * @param SimpleXMLElement|Mysql_Result $data
     * @param Mysql_Result|null $inv_data
     */
    public function __construct($data, $inv_data = null)
    {
        if($data instanceof SimpleXMLElement)
        {
            $xml_content = $data;

            $this->remote_id = Pohoda_invoice::get_child_value($xml_content, 'inv:id');
            $this->name = Pohoda_invoice::get_child_value($xml_content, 'inv:text');
            $this->note = Pohoda_invoice::get_child_value($xml_content, 'inv:note');
            $this->code = Pohoda_invoice::get_child_value($xml_content, 'inv:code');
            $this->quantity = Pohoda_invoice::get_child_value($xml_content, 'inv:quantity');
            $this->units = Pohoda_invoice::get_child_value($xml_content, 'inv:unit');
            $this->vat_rate = Pohoda_invoice::get_child_value($xml_content, 'inv:rateVAT');
            $this->pay_vat = Pohoda_invoice::get_child_value($xml_content, 'inv:payVAT');
            $this->unit_price = Pohoda_invoice::get_child_value($xml_content, 'inv:homeCurrency->typ:unitPrice');
            $this->price = Pohoda_invoice::get_child_value($xml_content, 'inv:homeCurrency->typ:price');
            $this->price_vat = Pohoda_invoice::get_child_value($xml_content, 'inv:homeCurrency->typ:priceVAT');
            $this->price_sum = Pohoda_invoice::get_child_value($xml_content, 'inv:homeCurrency->typ:priceSum');
            $this->foreign_unit_price = Pohoda_invoice::get_child_value($xml_content, 'inv:foreignCurrency->typ:unitPrice');
            $this->foreign_price = Pohoda_invoice::get_child_value($xml_content, 'inv:foreignCurrency->typ:price');
            $this->foreign_price_vat = Pohoda_invoice::get_child_value($xml_content, 'inv:foreignCurrency->typ:priceVAT');
            $this->foreign_price_sum = Pohoda_invoice::get_child_value($xml_content, 'inv:foreignCurrency->typ:priceSum');
            $this->guarantee = Pohoda_invoice::get_child_value($xml_content, 'inv:guarantee');
            $this->guarantee_type = Pohoda_invoice::get_child_value($xml_content, 'inv:guaranteeType');

            $stock_item = $xml_content->xpath('inv:stockItem');

            if(count($stock_item))
            {
                $stock_item = $stock_item[0];

                $this->store = Pohoda_invoice::get_child_value($stock_item, 'typ:store->typ:ids');
                $this->stock_id = Pohoda_invoice::get_child_value($stock_item, 'typ:stockItem->typ:id');
                $this->stock_name = Pohoda_invoice::get_child_value($stock_item, 'typ:stockItem->typ:ids');
                $this->ean = Pohoda_invoice::get_child_value($stock_item, 'typ:stockItem->typ:EAN');
                $this->serial_number = Pohoda_invoice::get_child_value($stock_item, 'typ:serialNumber');
            }
        }
        else if($inv_data->id) // From intenal DB result
        {
            $foreign_curr = $data->currency != Settings::get('currency');

            $total_vat = money::get_vat($data->price * $data->quantity,
                                        $data->vat_included,
                                        $data->vat_rate,
                                        $inv_data->discount);

            $total_price_vat = money::get_price_with_vat($data->price * $data->quantity,
                                                            $data->vat_included,
                                                            $data->vat_rate,
                                                            $inv_data->discount);

            $this->vat_rate = 'none';

            if ($data->type == Vat_rate_Model::FIRST_REDUCED_RATE)
            {
                $this->vat_rate = 'low';
            }
            elseif ($data->type == Vat_rate_Model::STANDARD_RATE)
            {
                $this->vat_rate = 'high';
            }

            $this->quantity = $data->quantity ? intval($data->quantity) : 1;

            if($foreign_curr)
            {
                $this->foreign_unit_price = $data->price;
                $this->foreign_price = $data->price * $this->quantity;
                $this->foreign_price_vat = $total_vat;
                $this->foreign_price_sum = $total_price_vat;
            }
            else
            {
                $this->unit_price = $data->price;
                $this->price = $data->price * $this->quantity;
                $this->price_vat = $total_vat;
                $this->price_sum = $total_price_vat;
            }

            if($data->pohoda_accounting && $data->pohoda_accounting != $inv_data->pohoda_accounting)
            {
                $this->accounting_id = $data->pohoda_accounting;
            }

            if($data->pohoda_contract && $data->pohoda_contract != $inv_data->pohoda_contract)
            {
                $this->contract_id = $data->pohoda_contract;
            }

            $this->code = $data->code;
            $this->name = $data->name;
            $this->pay_vat = $data->vat_included ? 'true' : 'false';
            $this->unit_price = floatval($data->price);
        }
    }

    /**
     * Returns invoice item data as XML
     * 
     * @return SimpleXMLElement
     */
    public function as_xml()
    {
        $this->init_xml();

        if($this->name !== NULL)
        {
            $this->xml->addChild('inv:text', $this->name);
        }
        if($this->quantity !== NULL)
        {
            $this->xml->addChild('inv:quantity', $this->quantity);
        }
        if($this->pay_vat !== NULL)
        {
            $this->xml->addChild('inv:payVat', $this->pay_vat);
        }
        if($this->vat_rate !== NULL)
        {
            $this->xml->addChild('inv:rateVat', $this->vat_rate);
        }

        if($this->price !== NULL)
        {
            $curr_sec = $this->xml->addChild('inv:homeCurrency');
            $curr_sec->addChild('typ:unitPrice', $this->unit_price, Pohoda::NS_TYP);
            $curr_sec->addChild('typ:price', $this->price, Pohoda::NS_TYP);
            $curr_sec->addChild('typ:priceVAT', $this->price_vat, Pohoda::NS_TYP);
            $curr_sec->addChild('typ:priceSum', $this->price_sum, Pohoda::NS_TYP);
        }
        else
        {
            $curr_sec = $this->xml->addChild('inv:foreignCurrency');
            $curr_sec->addChild('typ:unitPrice', $this->foreign_unit_price, Pohoda::NS_TYP);
            $curr_sec->addChild('typ:price', $this->foreign_price, Pohoda::NS_TYP);
            $curr_sec->addChild('typ:priceVAT', $this->foreign_price_vat, Pohoda::NS_TYP);
            $curr_sec->addChild('typ:priceSum', $this->foreign_price_sum, Pohoda::NS_TYP);
        }

        if($this->code)
        {
            $this->xml->addChild('inv:code', $this->code);
        }

        if($this->accounting_id)
        {
            $accounting = $this->xml->addChild('inv:accounting');
            $accounting->addChild('typ:ids', $this->accounting_id, Pohoda::NS_TYP);
        }

        if($this->contract_id)
        {
            $contract = $this->xml->addChild('inv:contract');
            $contract->addChild('typ:ids', $this->contract_id, Pohoda::NS_TYP);
        }

        return $this->xml;
    }

    /**
     * Init XML
     * 
     * @
     */
    private function init_xml()
    {
        $this->xml = new SimpleXMLElement('<inv:invoiceItem 
            xmlns:inv="' . Pohoda::NS_INV . '"
            xmlns:typ="' . Pohoda::NS_TYP . '"
            ></inv:invoiceItem>');
        $this->xml->registerXPathNamespace('inv', Pohoda::NS_INV);
        $this->xml->registerXPathNamespace('typ', Pohoda::NS_TYP);
    }
}