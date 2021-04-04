<?php

/**
 * Eon API
 */
class Eon
{
    /*
     * URL of EON API SERVER
     */
    private $URL;
    
    /*
     * Instance of curl 
     */
    protected $curl;
            
    
    /*
     * Phone notifications constructor
     */
    function __construct()
    {
        $this->init();
    }
    
    
    /*
     * Initialization
     */
    private function init()
    {
        // Get authorization token
        $token = Settings::get("eon_token");
        $this->URL = Settings::get("eon_url");
        
        $header = array
        (
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token
        );
        
        $this->curl = new Curl_HTTP_Client();
        
        $this->curl->set_header_params($header);
    }
    

    /**
     * Loads remote data
     * 
     * @param Eon_filter $filter
     * 
     * @return object|null
     */
    public function get_outages($filter)
    {   
        $filter = $filter->make_filter();

        if(!$filter)
        {
            throw new Exception('No filter specified.');
        }

        $result = $this->curl->send_post_data($this->URL, $filter);

        if($result === false)
        {
            throw new Exception('Error occured during getting eon server data. Please, check your server settings.');
        }

        $result = str_replace(["\\n", "\\t", '\\"'], "", $result);
        $result = str_replace(',', ', ', $result);
        // $result = str_replace("\\t", "", $result);

        $result = json_decode($result);

        if(isset($result->data) && 
            isset($result->data->odstavky) && 
            isset($result->data->odstavky->list) && 
            isset($result->data->odstavky->list->data))
            {
                return $result->data->odstavky->list->data;
            }

        return null;
    }
}

class Eon_filter 
{
    /**
     * Town
     */
    private $town;

    /**
     * Zip code
     */
    private $zip_code;

    /**
     * Street
     */
    private $street;

    /**
     * From [timestamp]
     */
    private $from;

    /**
     * To [timestamp]
     */
    private $to;

    /**
     * Set town
     * 
     * @param string $value
     */
    public function town($value)
    {
        $this->town = $value;
    }

    /**
     * Set zip_code
     * 
     * @param string $value
     */
    public function zip_code($value)
    {
        $this->zip_code = $value;
    }

    /**
     * Set street
     * 
     * @param string $value
     */
    public function street($value)
    {
        $this->street = $value;
    }

    /**
     * Set from
     * 
     * @param int $value - TIMESTAMP
     */
    public function from($value)
    {
        $this->from = $value;
    }

    /**
     * Set to
     * 
     * @param int $value - TIMESTAMP
     */
    public function to($value)
    {
        $this->to = $value;
    }


    /**
     * Creates filter 
     * 
     * @param string $town
     * @param string $zip_code
     * @param string $street
     * @param int $from - timestamp
     * @param int $to - timestamp
     * 
     * @return string|null JSON / NULL if all params are missing
     */
    public function make_filter()
    {
        if(!$this->town && !$this->zip_code && !$this->street && !$this->from && !$this->to)
        {
            return null;
        }

        if(!$this->from)
        {
            $this->from = strtotime('now');
        }

        if(!$this->to || $this->from > $this->to)
        {
            $this->to = strtotime('+2 days', $this->from);
        }

        return json_encode(array
        (
            'operationName' => 'filterOutages',
            'variables' => array
            (
                'filter' => array
                (
                    'platne' => false,
                    'fulltext' => array
                    (
                        'obec'  => $this->town ? $this->town : '',
                        'psc'   => $this->zip_code ? $this->zip_code : '',
                        'ean'   => '',
                        'cislo' => '',
                        'ulice' => $this->street ? $this->street : ''
                    ),
                    'datumOd' => date('Y-m-d', $this->from),
                    'datumDo' => date('Y-m-d', $this->to)
                )
            ),
            'query' => 'query filterOutages($filter: OdstavkyFilter!) {  odstavky {    list(filter: $filter) {      data {        ...ExtendedOutageInfo        terminy {          ...BasicTermInfo          ...TermStateInfo          __typename        }        adresy {          ...AddressFields          ...StreetLocation          __typename        }        __typename      }      __typename    }    __typename  }}fragment AddressFields on OdstavkaAdresa {  psc  obec  ulice  castObce  __typename}fragment StreetLocation on OdstavkaAdresa {  stredUlice {    sirka    delka    __typename  }  __typename}fragment BasicTermInfo on OdstavkaTermin {  datumOd  datumDo  __typename}fragment TermStateInfo on OdstavkaTermin {  stav  __typename}fragment ExtendedOutageInfo on OdstavkaData {  cislo  popis  stav  __typename}'
        ));
    }
}
