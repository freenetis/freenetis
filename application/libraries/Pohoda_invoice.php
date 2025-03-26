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
 * Library for handling with Pohoda invoice object
 * 
 * 
 * @author Jakub Juračka
 * @version 2.0
 */
class Pohoda_invoice
{
    /**
     * Invoice version parser
     */
    const VERSION = "2.0";

    /** Invoice params */
    public $invoice_type = null;
    public $remote_id = null;
    public $member_id = null;
    public $pohoda_accounting_id = null;
    public $pohoda_accounting = null;
    public $pohoda_contract_id = null;
    public $pohoda_contract = null;
    public $pohoda_centre_id = null;
    public $pohoda_centre = null;
    public $pohoda_classification_vat = "UD";

    public $partner_pohoda_id = null;
    public $partner_id = null;
    public $partner_name = null;
    public $partner_company = null;
    public $partner_street = null;
    public $partner_street_number = null;
    public $partner_town = null;
    public $partner_zip_code = null;
    public $partner_country = null;
    public $partner_organization_identifier = null;
    public $partner_vat_organization_identifier = null;
    public $partner_phone = null;
    public $partner_mobile_phone = null;
    public $partner_email = null;

    public $assoc_company = null;
    public $assoc_street = null;
    public $assoc_street_number = null;
    public $assoc_town = null;
    public $assoc_zip_code = null;
    public $assoc_country = null;
    public $assoc_organization_identifier = null;
    public $assoc_vat_organization_identifier = null;
    public $assoc_phone = null;
    public $assoc_mobile_phone = null;
    public $assoc_email = null;
    public $assoc_www = null;

    public $paymentType = null;
    public $account_nr = null;
    public $account_bank_code = null;
    public $var_symbol = null;
    public $const_symbol = null;
    public $spec_symbol = null;

    public $text = null;
    public $note = null;
    public $invoice_number = null;
    public $status = null;
    public $liquidation_home = null;
    public $liquidation_foreign = null;

    public $order_number = null;
    public $order_date = null;
    
    public $date_inv = null;
    public $date_due = null;
    public $date_vat = null;
    public $date_pay = null;
    public $accounting_date = null;
    public $accounting_id = null;
    public $accounting = null;
    public $rounding_type = null;
    public $pohoda_rounding_type = null;
    
    public $currency = null;
    public $price_sum = null;
    public $price_round = null;
    public $prices = null;

    public $use_home_currency = True;

    /** Invoice types */
    const TYPE_ISSUED = 'issuedInvoice';
    const TYPE_RECEIVED = 'receivedInvoice';

    /** Items holder 
     * @var Pohoda_invoice_item[] $items
    */
    public $items = [];

    /**
     * XML content
     */
    private $xml;

    /**
     * Constructor
     * Creates Pohoda invoice object either from incoming Pohoda query OR from current Invoice_Model
     * 
     * @param SimpleXMLElement|Invoice_Model $data
     */
    public function __construct($data)
    {
        if($data instanceof SimpleXMLElement)
        {
            $xml_content = $data;
        
            $header = $xml_content->xpath('inv:invoiceHeader');
            $detail = $xml_content->xpath('inv:invoiceDetail');
            $summary = $xml_content->xpath('inv:invoiceSummary');

            // Must be included
            if(!count($header))
            {
                return;
            }

            $header = $header[0];

            // Parse header
            $this->invoice_type = $this->get_child_value($header, 'inv:invoiceType');

            $this->remote_id = $this->get_child_value($header, 'inv:id');
            $this->invoice_number = $this->get_child_value($header, 'inv:number->typ:numberRequested');
            $this->var_symbol = $this->get_child_value($header, 'inv:symVar');

            $this->pohoda_accounting = $this->get_child_value($header, 'inv:accounting->typ:id');
            $this->pohoda_accounting_id = $this->get_child_value($header, 'inv:accounting->typ:ids');
            $this->pohoda_contract = $this->get_child_value($header, 'inv:contract->typ:id');
            $this->pohoda_contract_id = $this->get_child_value($header, 'inv:contract->typ:ids');
            $this->pohoda_centre = $this->get_child_value($header, 'inv:centre->typ:id');
            $this->pohoda_centre_id = $this->get_child_value($header, 'inv:centre->typ:ids');
            $this->pohoda_classification_vat = $this->get_child_value($header, 'inv:classificationVAT->typ:ids');

            $this->date_inv = $this->get_child_value($header, 'inv:date');
            $this->date_due = $this->get_child_value($header, 'inv:dateDue');
            $this->date_vat = $this->get_child_value($header, 'inv:dateTax'); 

            $this->text = $this->get_child_value($header, 'inv:text');
            $this->note = $this->get_child_value($header, 'inv:note');

            $this->partner_pohoda_id = $this->get_child_value($header, 'inv:partnerIdentity->typ:id');
            $this->partner_company = $this->get_child_value($header, 'inv:partnerIdentity->typ:address->typ:company');
            $this->partner_name = $this->get_child_value($header, 'inv:partnerIdentity->typ:address->typ:name');
            $this->partner_town = $this->get_child_value($header, 'inv:partnerIdentity->typ:address->typ:city');
            $this->partner_street = $this->get_child_value($header, 'inv:partnerIdentity->typ:address->typ:street');
            $this->partner_street_number = $this->get_child_value($header, 'inv:partnerIdentity->typ:address->typ:number');
            $this->partner_zip_code = $this->get_child_value($header, 'inv:partnerIdentity->typ:address->typ:zip');
            $this->partner_organization_identifier = $this->get_child_value($header, 'inv:partnerIdentity->typ:address->typ:ico');
            $this->partner_vat_organization_identifier = $this->get_child_value($header, 'inv:partnerIdentity->typ:address->typ:dic');
            $this->partner_email = $this->get_child_value($header, 'inv:partnerIdentity->typ:address->typ:email');
            $this->partner_phone = $this->get_child_value($header, 'inv:partnerIdentity->typ:address->typ:phone');
            $this->partner_mobile_phone = $this->get_child_value($header, 'inv:partnerIdentity->typ:address->typ:mobilPhone');

            if(!$this->partner_street_number && $this->partner_street)
            {
                $expl = explode($this->partner_street, ' ');

                if(count($expl) > 1 && is_numeric(end($expl)))
                {
                    $this->partner_street_number = array_pop($expl);
                    $this->partner_street = implode(' ', $expl);
                }
            }

            $this->assoc_company = $this->get_child_value($header, 'inv:myIdentity->typ:address->typ:company');
            $this->assoc_town = $this->get_child_value($header, 'inv:myIdentity->typ:address->typ:city');
            $this->assoc_street = $this->get_child_value($header, 'inv:myIdentity->typ:address->typ:street');
            $this->assoc_street_number = $this->get_child_value($header, 'inv:myIdentity->typ:address->typ:number');
            $this->assoc_zip_code = $this->get_child_value($header, 'inv:myIdentity->typ:address->typ:zip');
            $this->assoc_organization_identifier = $this->get_child_value($header, 'inv:myIdentity->typ:address->typ:ico');
            $this->assoc_vat_organization_identifier = $this->get_child_value($header, 'inv:myIdentity->typ:address->typ:dic');
            $this->assoc_phone = $this->get_child_value($header, 'inv:myIdentity->typ:address->typ:phone');
            $this->assoc_mobile_phone = $this->get_child_value($header, 'inv:myIdentity->typ:address->typ:mobilePhone');
            $this->assoc_email = $this->get_child_value($header, 'inv:myIdentity->typ:address->typ:email');
            $this->assoc_www = $this->get_child_value($header, 'inv:myIdentity->typ:address->typ:www');

            $this->paymentType = $this->get_child_value($header, 'inv:paymentType->typ:paymentType');
            
            $this->const_symbol = $this->get_child_value($header, 'inv:symConst');
            $this->spec_symbol = $this->get_child_value($header, 'inv:symSpec');
            $this->account_nr = $this->get_child_value($header, 'inv:account->typ:accountNo');
            $this->account_bank_code = $this->get_child_value($header, 'inv:account->typ:bankCode');

            $this->liquidation_home = $this->get_child_value($header, 'inv:liquidation->typ:amountHome');
            $this->liquidation_foreign = $this->get_child_value($header, 'inv:liquidation->typ:amountForeign');
            $this->date_pay = $this->get_child_value($header, 'inv:liquidation->typ:date');

            if($this->date_pay && $this->liquidation_home === NULL)
            {
                $this->liquidation_home = 0;
            }
            elseif($this->date_pay && $this->liquidation_foreign === NULL)
            {
                $this->liquidation_foreign = 0;
            }

            /// Payment type
            if(count($summary))
            {
                $summary = $summary[0];
                $home_curr = $this->get_child_block($summary, 'inv:homeCurrency');
                $foreign_curr = $this->get_child_block($summary, 'inv:foreignCurrency');

                $this->pohoda_rounding_type = $this->get_child_value($home_curr, 'inv:roundingDocument');
                $this->rounding_type = self::get_rounding_type($this->rounding_type);

                if($home_curr)
                {
                    $this->use_home_currency = TRUE;
                    $this->prices = self::parse_currency($home_curr);
                    $this->price_round = $this->get_child_value($home_curr, 'typ:round->typ:priceRound');
                }
                else
                {
                    $this->use_home_currency = FALSE;
                    $this->prices = self::parse_currency($foreign_curr);
                    $this->price_round = $this->get_child_value($foreign_curr, 'typ:round->typ:priceRound');
                }
            }

            // Get items
            $this->items = [];

            if(count($detail))
            {
                $detail = $detail[0];

                $items = $detail->xpath('inv:invoiceItem');

                // Parse invoice items
                foreach($items as $item)
                {
                    $this->items[] = new Pohoda_invoice_item($item);
                }
            }
        }
        else if($data instanceof Invoice_Model && $data->id)
        {
            $this->member_id = $data->member_id;
            // init export data
            $data = $data->get_invoice_in_export_format();

            if($data->invoice_type == Invoice_Model::TYPE_RECEIVED)
            {
                $this->invoice_type = self::TYPE_RECEIVED;
            }
            else
            {
                $this->invoice_type = self::TYPE_ISSUED;
            }

            $this->invoice_number = Sequences_Controller::get_shortened_number($data->invoice_nr, 10);

            $this->pohoda_accounting_id = $data->pohoda_accounting;
            $this->pohoda_contract_id = $data->pohoda_contract;
            $this->pohoda_centre_id = $data->pohoda_centre;
            $this->pohoda_classification_vat = 'UD';

            $this->date_inv = $data->date_inv;
            $this->date_pay = $data->date_pay;
            $this->date_due = $data->date_due;
            $this->date_vat = $data->date_vat;

            if(!empty($data->order_nr) && $data->invoice_type == Invoice_Model::TYPE_ISSUED)
            {
                $this->order_number = $data->invoice_nr;
                $this->order_date = $data->date_inv;
            }

            switch ($data->payment_method) {
                case Invoice_Model::PM_CASH:
                    $this->paymentType = 'cash';
                    break;
                case Invoice_Model::PM_CARD:
                    $this->paymentType = 'creditcard';
                    break;
                case Invoice_Model::PM_TRANSFER:
                    $this->paymentType = 'draft';
                    break;
                case Invoice_Model::PM_COD:
                    $this->paymentType = 'delivery';
                    break;
                case Invoice_Model::PM_CHEQUE:
                    $this->paymentType = 'cheque';
                    break;
                case Invoice_Model::PM_POSTAL_ORDER:
                    $this->paymentType = 'postal';
                    break;
                default:
                    $this->paymentType = '';
                    break;
            }

            if (!empty($data->account_nr) && $data->invoice_type == Invoice_Model::TYPE_ISSUED) 
            {
                @list($account_nr, $bank_code) = explode('/', $data->account_nr);
                $this->account_bank_code = $bank_code;
                $this->account_nr = $account_nr;
            }

            $this->var_symbol = $data->var_sym;
            
            if (!empty($data->con_sym))
            {
                $this->const_symbol = str_pad($data->con_sym, 4, '0', STR_PAD_LEFT);
            }

            if(!empty($data->spec_sym) && $data->invoice_type == Invoice_Model::TYPE_RECEIVED)
            {
                $this->spec_symbol = $data->spec_sym;
            }

            $this->partner_id = $this->member_id;
            $this->partner_company = $data->partner_company;
            $this->partner_name = $data->partner_name;
            $this->partner_street = $data->partner_street;
            $this->partner_street_number = $data->partner_street_number;
            $this->partner_town = $data->partner_town;
            $this->partner_zip_code = $data->partner_zip_code;
            $this->partner_country = $data->partner_country_name;
            $this->partner_organization_identifier = $data->partner_organization_identifier;
            $this->partner_vat_organization_identifier = $data->partner_vat_organization_identifier;
            $this->partner_phone = $data->partner_phone_number;
            $this->partner_email = $data->partner_email;

            $this->assoc_company = $data->assoc_name;
            $this->assoc_street = $data->assoc_street;
            $this->assoc_street_number = $data->assoc_street_number;
            $this->assoc_town = $data->assoc_town;
            $this->assoc_zip_code = $data->assoc_zip_code;
            $this->assoc_organization_identifier = $data->assoc_organization_identifier;
            $this->assoc_vat_organization_identifier = $data->assoc_vat_organization_identifier;
            $this->assoc_phone = $data->assoc_phone_number;
            $this->assoc_email = $data->assoc_email;

            $this->text = $data->text;
            $this->note = $data->note;
            $this->invoice_number = $data->invoice_nr;

            // Parse data for summary section
            $inv = new Invoice_Model($data->id);
            $this->prices = $inv->get_vat_prices();

            $this->rounding_type = $data->rounding_type;
            $this->pohoda_rounding_type = self::get_rounding_type($this->rounding_type);
            
            $this->price_sum = Invoice_Model::get_rounded_price($inv->get_total_price_vat(), $data->rounding_type);
            $this->price_round = round($this->price_sum - $inv->get_total_price_vat(), 2);

            // Foreign currency?
            if($data->currency != Settings::get('currency'))
            {   
                $this->use_home_currency = FALSE;
                $this->currency = $data->currency;
            }
            else
            {
                $this->use_home_currency = TRUE;
            }

            // Parse invoice items
            $inv_item_model = new Invoice_item_Model();
            $invoice_items = $inv_item_model->get_items_of_invoice_export($data->id);

            $this->items = [];

            foreach($invoice_items as $item)
            {
                $this->items[] = new Pohoda_invoice_item($item, $data);
            }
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

        $header = $this->xml->addChild('inv:invoiceHeader');

        $header->addChild('inv:invoiceType', $this->invoice_type);

        if($this->invoice_number)
        {
            $header->addChild('inv:number')->addChild('inv:numberRequested', $this->invoice_number);
        }
        if($this->var_symbol)
        {
            $header->addChild('inv:symVar', $this->var_symbol);
        }
        if($this->date_inv)
        {
            $header->addChild('inv:date', $this->date_inv);
        }
        if($this->date_vat)
        {
            $header->addChild('inv:dateTax', $this->date_vat);
            $header->addChild('inv:dateAccounting', $this->date_vat);
        }
        if($this->date_due)
        {
            $header->addChild('inv:dateDue', $this->date_due);
        }

        if($this->pohoda_accounting_id)
        {
            $acc = $header->addChild('inv:accounting');
            if($this->pohoda_accounting)
            {
                $acc->addChild('typ:id', $this->pohoda_accounting, Pohoda::NS_INV);
            }
            $acc->addChild('typ:ids', $this->pohoda_accounting_id, Pohoda::NS_INV);
        }

        if($this->pohoda_contract_id)
        {
            $acc = $header->addChild('inv:contract');
            if($this->pohoda_contract)
            {
                $acc->addChild('typ:id', $this->pohoda_contract, Pohoda::NS_INV);
            }
            $acc->addChild('typ:ids', $this->pohoda_contract_id, Pohoda::NS_INV);
        }
        
        if($this->pohoda_centre_id)
        {
            $acc = $header->addChild('inv:centre');
            if($this->pohoda_centre)
            {
                $acc->addChild('typ:id', $this->pohoda_centre, Pohoda::NS_INV);
            }
            $acc->addChild('typ:ids', $this->pohoda_centre_id, Pohoda::NS_INV);
        }

        if($this->pohoda_classification_vat)
        {
            $header->addChild('inv:classificationVAT')->addChild('typ:ids', $this->pohoda_classification_vat, Pohoda::NS_TYP);
        }
        if($this->text)
        {
            $header->addChild('inv:text', $this->text);
        }

        // Partner info
        $partner = $header->addChild('inv:partnerIdentity');

        $ext_id = $partner->addChild('typ:extId', null, Pohoda::NS_TYP);
        
        if($this->member_id)
        {
            $ext_id->addChild('typ:ids', $this->member_id, Pohoda::NS_TYP);
        }

        $ext_id->addChild('typ:exSystemName', Settings::get('title'), Pohoda::NS_TYP);
        $partner_address = $partner->addChild('typ:address');

        if($this->invoice_type == 'received' && !$this->partner_company && $this->partner_name)
        {
            $partner_address->addChild('typ:company', $this->partner_name, Pohoda::NS_TYP);
            $partner_address->addChild('typ:name', " ", Pohoda::NS_TYP);
        }
        else if($this->partner_company)
        {
            $partner_address->addChild('typ:company', $this->partner_company, Pohoda::NS_TYP);
            $partner_address->addChild('typ:name', $this->partner_name ? $this->partner_name : ' ', Pohoda::NS_TYP);
        }

        if($this->partner_town && $this->partner_street && $this->partner_zip_code)
        {
            $partner_address->addChild('typ:city', $this->partner_town, Pohoda::NS_TYP);
            $partner_address->addChild('typ:street', address::street_join($this->partner_street, $this->partner_street_number), Pohoda::NS_TYP);
            $partner_address->addChild('typ:zip', $this->partner_zip_code, Pohoda::NS_TYP);
        }
        if($this->partner_organization_identifier)
        {
            $partner_address->addChild('typ:ico', $this->partner_organization_identifier, Pohoda::NS_TYP);
        }
        if($this->partner_vat_organization_identifier)
        {
            $partner_address->addChild('typ:dic', $this->partner_vat_organization_identifier, Pohoda::NS_TYP);
        }
        if($this->partner_country)
        {
            $partner_address->addChild('typ:country', null, Pohoda::NS_TYP)->addChild('typ:ids', $this->partner_country, Pohoda::NS_TYP);
        }
        if($this->partner_phone)
        {
            $partner_address->addChild('typ:phone', $this->partner_phone, Pohoda::NS_TYP);
        }
        if($this->partner_mobile_phone)
        {
            $partner_address->addChild('typ:mobilPhone', $this->partner_mobile_phone, Pohoda::NS_TYP);
        }
        if($this->partner_email)
        {
            $partner_address->addChild('typ:email', $this->partner_email, Pohoda::NS_TYP);
        }
        // Association
        $assoc = $header->addChild('inv:myIdentity');

        $assoc_addr = $assoc->addChild('typ:address', null, Pohoda::NS_TYP);
        if($this->assoc_company)
        {
            $assoc_addr->addChild('typ:company', $this->assoc_company, Pohoda::NS_TYP);
        }
        if($this->assoc_town && $this->assoc_street && $this->assoc_zip_code)
        {
            $assoc_addr->addChild('typ:city', $this->assoc_town, Pohoda::NS_TYP);
            $assoc_addr->addChild('typ:street', address::street_join($this->assoc_street, $this->assoc_street_number), Pohoda::NS_TYP);
            $assoc_addr->addChild('typ:zip', $this->assoc_zip_code, Pohoda::NS_TYP);
        }
        if($this->assoc_organization_identifier)
        {
            $assoc_addr->addChild('typ:ico', $this->assoc_organization_identifier, Pohoda::NS_TYP);
        }
        if($this->assoc_vat_organization_identifier)
        {
            $assoc_addr->addChild('typ:dic', $this->assoc_vat_organization_identifier, Pohoda::NS_TYP);
        }
        if($this->assoc_phone)
        {
            $assoc_addr->addChild('typ:phone', $this->assoc_phone, Pohoda::NS_TYP);
        }
        if($this->assoc_mobile_phone)
        {
            $assoc_addr->addChild('typ:mobilPhone', $this->assoc_mobile_phone, Pohoda::NS_TYP);
        }
        if($this->assoc_email)
        {
            $assoc_addr->addChild('typ:email', $this->assoc_email, Pohoda::NS_TYP);
        }

        // Order
        if($this->order_number)
        {
            $header->addChild('inv:numberOrder', $this->order_number);
        }

        if($this->order_date)
        {
            $header->addChild('inv:dateOrder', $this->date_inv);
        }

        // Payment type
        if($this->paymentType)
        {
            $header->addChild('inv:paymentType')->addChild('typ:paymentType', $this->paymentType, Pohoda::NS_TYP);
        }

        // Account info
        if($this->account_nr && $this->account_bank_code)
        {
            if($this->invoice_type == 'issuedInvoice')
            {
                $acc = $header->addChild('inv:account');
            }
            else
            {
                $acc = $header->addChild('inv:paymentAccount');
            }

            $acc->addChild('typ:accountNo', $this->account_nr, Pohoda::NS_TYP);
            $acc->addChild('typ:bankCode', $this->account_bank_code, Pohoda::NS_TYP);
        }

        // Const symbol
        if($this->const_symbol)
        {
            $header->addChild('inv:symConst', $this->const_symbol);
        }

        // Spec symbol
        if($this->spec_symbol)
        {
            $header->addChild('inv:symSpec', $this->spec_symbol);
        }

        if($this->note)
        {
            $header->addChild('inv:note', $this->note);
        }
        
        $header->addChild('inv:intNote', 'Import XML - ' . Settings::get('title'));

        // #### HEADER END #### //

        $detail = $this->xml->addChild('inv:invoiceDetail');

        // Add invoice items
        foreach($this->items as $item)
        {
            $item_xml = $item->as_xml();

            if(!$item_xml)
            {
                continue;
            }

            $target_xml = dom_import_simplexml($detail);
            $item_xml = dom_import_simplexml($item_xml);

            $item_xml = $target_xml->ownerDocument->importNode($item_xml, TRUE);

            $target_xml->appendChild($item_xml);
        }

        // #### Summary section ##### //
        $summary = $this->xml->addChild('inv:invoiceSummary');

        $summary->addChild('inv:roundingDocument', $this->pohoda_rounding_type);

        if($this->use_home_currency)
        {
            $curr = $summary->addChild('inv:homeCurrency');
            $curr->addChild('typ:priceNone', $this->prices[Vat_rate_Model::ZERO_RATE]['price'], Pohoda::NS_TYP);
            $curr->addChild('typ:priceLow', $this->prices[Vat_rate_Model::FIRST_REDUCED_RATE]['price'], Pohoda::NS_TYP);
            $curr->addChild('typ:priceLowVAT', $this->prices[Vat_rate_Model::FIRST_REDUCED_RATE]['vat'], Pohoda::NS_TYP);
            $curr->addChild('typ:priceLowSum', $this->prices[Vat_rate_Model::FIRST_REDUCED_RATE]['price_vat'], Pohoda::NS_TYP);
            $curr->addChild('typ:priceHigh', $this->prices[Vat_rate_Model::STANDARD_RATE]['price'], Pohoda::NS_TYP);
            $curr->addChild('typ:priceHighVAT', $this->prices[Vat_rate_Model::STANDARD_RATE]['vat'], Pohoda::NS_TYP);
            $curr->addChild('typ:priceHighSum', $this->prices[Vat_rate_Model::STANDARD_RATE]['price_vat'], Pohoda::NS_TYP);
            $curr->addChild('typ:round', null, Pohoda::NS_TYP)->addChild("typ:priceRound", $this->price_round, Pohoda::NS_TYP);
        }
        else
        {
            $curr = $summary->addChild('inv:foreignCurrency');
            $curr->addChild('typ:currency',null, Pohoda::NS_TYP)->addChild('typ:ids', $this->currency, Pohoda::NS_TYP);
            $curr->addChild('typ:priceSum', $this->price_sum, Pohoda::NS_TYP);
        }

        return $this->xml->asXML();
    }

    /**
     * Init XML
     * 
     * @
     */
    private function init_xml()
    {
        $this->xml = new SimpleXMLElement(
            '<?xml version="1.0" encoding="utf-8"?>
            <dat:dataPack id="inv_xml_' . $this->invoice_number . '" ico="' . $this->assoc_organization_identifier .'"
            application="' . Settings::get('title') . '" version="' . self::VERSION . '"
            xmlns:dat="' . Pohoda::NS_DAT . '"
            xmlns:inv="' . Pohoda::NS_INV . '"
            xmlns:typ="' . Pohoda::NS_TYP . '">
            </dat:dataPack>'
        );

        $this->xml->registerXPathNamespace('inv', Pohoda::NS_INV);
        $this->xml->registerXPathNamespace('typ', Pohoda::NS_TYP);
        $this->xml->registerXPathNamespace('dat', Pohoda::NS_DAT);

        $inv = $this->xml->addChild('inv:invoice');
        $inv->addAttribute('version', self::VERSION);
    }


    /**
     * Parses currency detail
     * 
     * @param SimpleXMLObject $data
     * 
     * @return array|null
     */
    private static function parse_currency($data)
    {
        if(!$data)
        {
            return null;
        }

        return array
        (
            Vat_rate_Model::ZERO_RATE => array
            (
                'price' => self::get_child_value($data, 'typ:priceNone')
            ),
            Vat_rate_Model::FIRST_REDUCED_RATE => array
            (
                'price' => self::get_child_value($data, 'typ:priceLow'),
                'vat' => self::get_child_value($data, 'typ:priceLowVAT'),
                'price_vat' => self::get_child_value($data, 'typ:priceLowSum'),
            ),
            Vat_rate_Model::STANDARD_RATE => array
            (
                'price' => self::get_child_value($data, 'typ:priceHigh'),
                'vat' => self::get_child_value($data, 'typ:priceHighVAT'),
                'price_vat' => self::get_child_value($data, 'typ:priceHighSum'),
            ),
        );
    }


    /**
     * Returns rounding type
     * 
     * @param string|int|null $type - For numeric value returns string and for string returns numeric
     * 
     * @return string|int|null
     */
    public static function get_rounding_type($type)
    {
        if(!$type)
        {
            return null;
        }

        if(is_numeric($type))
        {
            switch ($type) 
            {
                case Invoice_Model::RT_MATH2ONE:
                    return 'math2one';
                case Invoice_Model::RT_MATH2HALF:
                    return 'math2half';
                case Invoice_Model::RT_MATH2TENTH:
                    return 'math2tenth';
                case Invoice_Model::RT_UP2ONE:
                    return 'up2one';
                case Invoice_Model::RT_UP2HALF:
                    return 'up2half';
                case Invoice_Model::RT_UP2TENTH:
                    return 'up2tenth';
                case Invoice_Model::RT_DOWN2ONE:
                    return 'down2one';
                case Invoice_Model::RT_DOWN2HALF:
                    return 'down2half';
                case Invoice_Model::RT_DOWN2TENTH:
                    return 'down2tenth';
                default:
                    return 'none';
            }
        }
        else
        {
            switch ($type) 
            {
                case 'math2one';
                    return Invoice_Model::RT_MATH2ONE;
                case 'math2half';
                    return Invoice_Model::RT_MATH2HALF;
                case 'math2tenth';
                    return Invoice_Model::RT_MATH2TENTH;
                case 'up2one';
                    return Invoice_Model::RT_UP2ONE;
                case 'up2half';
                    return Invoice_Model::RT_UP2HALF;
                case 'up2tenth';
                    return Invoice_Model::RT_UP2TENTH;
                case 'down2one';
                    return Invoice_Model::RT_DOWN2ONE;
                case 'down2half';
                    return Invoice_Model::RT_DOWN2HALF;
                case 'down2tenth';
                    return Invoice_Model::RT_DOWN2TENTH;
                default:
                    return null;
            }
        }
    }

    /**
     * 
     * 
     * @param SimpleXMLElement $xml_block
     * @param string $attr
     * 
     * @return SimpleXMLElement
     */
    public static function get_child_block($xml_block, $attr)
    {
        if(!($xml_block instanceof SimpleXMLElement))
        {
            return null;
        }

        $child = $xml_block->xpath($attr);

        if(count($child))
        {
            return $child[0];
        }

        return null;
    }

    /**
     * Returns param value from xml block
     * Path can be set in object form - Header->param->subparam
     * 
     * 
     * @param SimpleXMLElement $xml_block
     * @param string $attr
     * 
     * @return mixed
     */
    public static function get_child_value($xml_block, $attr)
    {
        if(!($xml_block instanceof SimpleXMLElement))
        {
            return null;
        }

        $path = explode('->', $attr);

        $temp = $xml_block;

        foreach($path as $at)
        {
            $ch = $temp->xpath("$at");

            if(!$ch || !count($ch))
            {
                return null;
            }

            $temp = $ch[0];
        }

        return strval($temp);
    }
}
