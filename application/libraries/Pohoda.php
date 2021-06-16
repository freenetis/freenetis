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
 * This is library communicating with Pohoda server
 * 
 * @author Jakub Juračka
 * @version 2.0 - corresponds to the Pohoda API version
 */
class Pohoda
{
    /** VERSION 2.0 */
    const VERSION_2_0 = "2.0";

    /** REMOTE ADDRESS */
    private $host;

    /** VAT NUMBER OF COMPANY */
    private $vat_number;

    /** USED VERSION */
    private $version;

    /** CURL handler */
    private $curl;

    /** XML request content */
    private $xml_content = null;

    /**
     * XML NAMESPACES
     */
    const NS_DAT = "http://www.stormware.cz/schema/version_2/data.xsd";
    const NS_FTR = "http://www.stormware.cz/schema/version_2/filter.xsd";
    const NS_LST = "http://www.stormware.cz/schema/version_2/list.xsd";
    const NS_TYP = "http://www.stormware.cz/schema/version_2/type.xsd";
    const NS_INV = "http://www.stormware.cz/schema/version_2/invoice.xsd";

    /** XML HEADER */
    const XML_HEADER = '<dat:dataPack 
        xmlns:dat="' . self::NS_DAT . '"
        xmlns:ftr="' . self::NS_FTR . '" 
        xmlns:lst="' . self::NS_LST . '" 
        xmlns:typ="' . self::NS_TYP . '"
        xmlns:inv="' . self::NS_INV . '"></dat:dataPack>';

    /**
     * Supported POHODA API versions
     */
    private static $supported_versions = array
    (
        self::VERSION_2_0
    );

    /**
     * Constructor
     */
    public function __construct($version = self::VERSION_2_0)
    {
        if(!Settings::get("pohoda_sync_enabled"))
        {
            throw new Exception('Pohoda sync is not enabled. Check your settings.');
        }

        if(!in_array($version, self::$supported_versions))
        {
            throw new Exception('Unsupported Pohoda API version.');
        }

        $association = new Member_Model(Member_Model::ASSOCIATION);

        if (!$association->organization_identifier) {
			throw new Exception('Error - organization identifier must be set');
		}

        // Load params
        $this->host = Settings::get("pohoda_url");
        $this->version = $version;
        $this->vat_number = $association->organization_identifier;

        $this->host = rtrim($this->host, '/') . '/';

        $name = Settings::get("pohoda_username");
        $pass = Settings::get("pohoda_password");

        // Get access token
        $token = base64_encode($name . ':' . $pass);

        // Init curl
        $this->curl = new Curl_HTTP_Client(True);

        // Set header with authorization info
        $this->curl->set_credentials($name, $pass);
        $this->curl->set_headers([
            'Content-Type: application/xml',
            'Stw-Authorization: BASIC ' . $token
        ]);

        // test connection
        if(!$this->is_reachable())
        {
            throw new Exception('Pohoda mServer is unreachable.');
        }
    }

    /**
     * Test connection
     */
    public function is_reachable()
    {
        $result = $this->curl->fetch_url(
            $this->host . 'status'
        );

        return $result !== FALSE;
    }

    /**
     * Inits request content header
     * 
     * @return Pohoda
     */
    private function init_xml()
    {
        // Reinit content
        $this->xml_content = new SimpleXMLElement(self::XML_HEADER);

        // Set namespaces
        $this->xml_content->registerXPathNamespace('dat', self::NS_DAT);
        $this->xml_content->registerXPathNamespace('ftr', self::NS_FTR);
        $this->xml_content->registerXPathNamespace('lst', self::NS_LST);
        $this->xml_content->registerXPathNamespace('typ', self::NS_TYP);
        $this->xml_content->registerXPathNamespace('inv', self::NS_INV);

        // Add attributes
        $this->xml_content->addAttribute('application', Settings::get('title'));
        $this->xml_content->addAttribute('ico', $this->vat_number);
        $this->xml_content->addAttribute('version', $this->version);
        $this->xml_content->addAttribute('id', "001"); // Required?
        $this->xml_content->addAttribute('note', Settings::get('title') . " " . __('request'));
    }

    /**
     * Function for exporting issued invoices from Pohoda storware software
     * 
     * @param Pohoda_filter|null $pohoda_filter
     * 
     * @return Pohoda_invoice[]
     */
    public function get_invoices($pohoda_filter = NULL)
    {
        $filter_data = $pohoda_filter !== NULL ? $pohoda_filter->get_filter_data() : NULL;

        $filter = $this->init_invoice_request();

        // Add filter data
        if($filter_data)
        {
            if($filter_data->create_date_start && $filter_data->create_date_end)
            {
                $filter->addChild('ftr:dateFrom', date('Y-m-d', $filter_data->create_date_start));
                $filter->addChild('ftr:dateTill', date('Y-m-d', $filter_data->create_date_end));
            }

            if($filter_data->last_update_date)
            {
                $filter->addChild('ftr:lastChanges', date('Y-m-d', $filter_data->last_update_date) . "T" . date('H:i:s', $filter_data->last_update_date));
            }

            if($filter_data->names && count($filter_data->names))
            {
                $comp = $filter->addChild('ftr:selectedCompanys');
                foreach($filter_data->names as $company_name)
                {
                    $comp->addChild('ftr:company', $company_name);
                }
            }

            if($filter_data->id_number)
            {
                $comp = $filter->addChild('ftr:selectedNumbers');
                $t = $comp->addChild('ftr:number');
                $t->addChild('typ:numberRequested', $filter_data->id_number, self::NS_TYP);
            }

            if($filter_data->organization_identifiers && count($filter_data->organization_identifiers))
            {
                $comp = $filter->addChild('ftr:selectedIco', null);
                foreach($filter_data->organization_identifiers as $ico)
                {
                    $comp->addChild('ftr:ico', $ico);
                }
            }
        }

        // Send request
        $result = $this->request();

        // Parse results
        $invoices = $result->xpath('//lst:invoice');

        $result = [];

        // Parse all invoices in response
        foreach($invoices as $invoice_xml)
        {
            $result[] = new Pohoda_invoice($invoice_xml);
        }

        return $result;
    }

    /**
     * Inits request for invoice export
     * 
     * @return SimpleXMLElement
     */
    private function init_invoice_request()
    {
        $this->init_xml();

        // Init XML form
        $dataPack = $this->xml_content->addChild('dat:dataPackItem');
        $dataPack->addAttribute('id', 'li1');
        $dataPack->addAttribute('version', $this->version);

        $listInvoice = $dataPack->addChild('lst:listInvoiceRequest', null, self::NS_LST);
        $listInvoice->addAttribute('version', $this->version);
        $listInvoice->addAttribute('invoiceType', 'issuedInvoice');
        $listInvoice->addAttribute('invoiceVersion', Pohoda_invoice::VERSION);

        return $listInvoice->addChild('lst:requestInvoice', null)->addChild('ftr:filter', null, self::NS_FTR);
    }

    /**
     * Creates HTTP POST request over CURL
     *
     * @author Jakub Juračka
     * @param  string  $data Data to send to API in XML format
     * @return SimpleXMLElement         Response data from API
     */
    protected function request()
    {
        $result = $this->curl->send_post_data(
            $this->host . 'xml', 
            $this->xml_content->asXML(),
            null,
            30 * 60);

        if ($result === FALSE) 
        {
            throw new Exception($this->curl->get_error_msg());
        }

        // Return XML as object
        $xml = new SimpleXMLElement($result);

        return $xml;
    }
}