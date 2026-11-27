<?php

use proj4php\Point;
use proj4php\Proj;
use proj4php\Proj4php;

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
 * This is library for Ruian
 * 
 * @author Jakub Juracka
 */
class Ruian
{
    /**
     * Server address
     */
    public $url;

    /**
     * Whisper server address
     */
    public $cuzk_url;

    /*
     * Instance of curl 
     */
    protected $curl;

    /**
     * Is connected
     */
    private $connected = false;

    /** ADDRESS POINT TYPES */
    const TYPE_ADDRESS_POINT = 'AdresniMisto';
    const TYPE_PARCEL_POINT = 'ParcelaDefinicniBod';

    /** COORDINATE TYPES */
    const CO_WGS84 = 'EPSG:4326';
    const CO_KROVAK = 'EPSG:5514';

    /**
     * Constructor
     */
    function __construct()
    {
        $this->url = rtrim(Settings::get('ruian_url'), "/") . "/api/suggestions/";
        $this->cuzk_url = Settings::get('cuzk_whisper_url');

        $header = array
        (
            'Content-Type: application/json',
        );
        
        $this->curl = new Curl_HTTP_Client();
        $this->curl->set_header_params($header);
    }

    /**
     * Transform coordinates
     */
    public function transform_coordinates($gpsx, $gpsy, $from = self::CO_WGS84, $to = self::CO_KROVAK)
    {
        $proj4 = new Proj4php();

        try
        {
            $from = new Proj($from, $proj4);
            $to = new Proj($to, $proj4);
            $pointSrc = new Point($gpsx, $gpsy);

            $p = $proj4->transform($to, $from, $pointSrc);
            
            return (object)array
            (
                'x' => $p->x,
                'y' => $p->y
            );
        }
        catch(Exception $e)
        {
            throw new Exception('Cannot transform coordinates');
        }
    }

    /**
     * Checks, if remote server is reachable
     * 
     * @return boolean
     */
    public function is_connected()
    {
        if($this->connected)
        {
            return TRUE;
        }

        $this->connected = self::is_reachable();
        return $this->connected;
    }

    /**
     * Checks statically, if ruian server is reachable
     * 
     * @return boolean
     */
    public static function is_reachable()
    {
        $url = rtrim(Settings::get('ruian_url'), "/") . "/api/suggestions/";

        if(!$url)
        {
            return False;
        }

        $header = array
        (
            'Content-Type: application/json',
        );
        
        $curl = new Curl_HTTP_Client();
        $curl->set_header_params($header);

        $url = $url . 'city?city';
        $result = $curl->fetch_url($url);

        return $result !== false;
    }

    /**
     * Gives a form's town, quarter and street fields the suggestions
     * views/js/__pieces/ruian.php binds to them while the RUIAN server can
     * be reached - a town narrowed by its zip code, a quarter by its town, a
     * street by both. Only for the new frontend: the legacy page keeps its
     * own script, and its form template reads `autocomplete` as a plain URL.
     *
     * @param array $fields  'town', 'district', 'street', 'zip_code' =>
     *                       the Form_Input of each that the form has
     */
    public static function add_whisperers(array $fields)
    {
        static $reachable = NULL;

        if (!Request::accepts_json())
        {
            return;
        }

        if ($reachable === NULL)
        {
            $reachable = self::is_reachable();
        }

        if (!$reachable)
        {
            return;
        }

        $name = function ($key) use ($fields)
        {
            return isset($fields[$key]) ? $fields[$key]->name : NULL;
        };

        $whisperers = array
        (
            'town'		=> array('json/whisper_town', array('zip_code' => 'zip_code')),
            'district'	=> array('json/whisper_district', array('town' => 'town')),
            'street'	=> array('json/whisper_street', array
            (
                'town'		=> 'town',
                'district'	=> 'district'
            ))
        );

        foreach ($whisperers as $key => $whisperer)
        {
            if (!isset($fields[$key]))
            {
                continue;
            }

            $params = array();

            foreach ($whisperer[1] as $param => $field)
            {
                if ($name($field))
                {
                    $params[$param] = $name($field);
                }
            }

            $fields[$key]->script('autocomplete', array
            (
                'url'					=> $whisperer[0],
                'minimum_input_length'	=> 3,
                'params'				=> $params
            ));
        }
    }

    /**
     * Whisper for town input
     * 
     * @param string $val
     * 
     * @return array
     */
    public function whisper_town($val)
    {
        $uri = 'city';

        $params = array
        (
            'city' => $val
        );

        $uri .= '?' . self::parse_params($params);
        $url = $this->url . $uri;

        $result = $this->curl->fetch_url($url);

        if($result === false || $result === null)
        {
            return [];
        }

        $result = json_decode($result);

        // Proccess data
        $data = array();

        foreach($result as $value)
        {
            $data[] = array
            (
                'label' => $value,
                'value' => $value
            );
        }

        return $data;
    }

    /**
     * Whisper for street input
     * 
     * @param string $val
     * 
     * @return array
     */
    public function whisper_street($val, $town = NULL, $district = NULL)
    {
        $uri = 'street';

        $params = array
        (
            "city" => $town,
            "district" => $district,
            "street" => $val
        );

        $uri .= '?' . self::parse_params($params);
        $url = $this->url . $uri;

        $result = $this->curl->fetch_url($url);

        if($result === false)
        {
            return [];
        }

        $result = json_decode($result);

        // Proccess data
        $data = array();

        foreach($result as $value)
        {
            $data[] = array
            (
                'label' => $value,
                'value' => $value
            );
        }

        return $data;
    }

    /**
     * Whisper for district input
     * 
     * @param string $val
     * 
     * @return array
     */
    public function whisper_district($val, $town = NULL)
    {
        $uri = 'district';

        $params = array
        (
            'city' => $town,
            'district' => $val
        );

        $uri .= '?' . self::parse_params($params);
        $url = $this->url . $uri;

        $result = $this->curl->fetch_url($url);

        if($result === false)
        {
            return [];
        }

        $result = json_decode($result);

        // Proccess data
        $data = array();

        foreach($result as $value)
        {
            $data[] = array
            (
                'label' => $value,
                'value' => $value
            );
        }

        return $data;
    }

    /**
     * Finds candidate addresses for given string
     * 
     * @param string $value
     * 
     * @return array
     */
    public function find_candidates($value, $types = array(), $with_online_check = false)
    {
        $url = $this->cuzk_url;

        if(!$url)
        {
            return [];
        }

        $params = array
        (
            'f' => 'pjson',
            'SingleLine' => $value,
        );

        $url .= '?' . self::parse_params($params);

        $result = $this->curl->fetch_url($url);

        if($result === false)
        {
            return [];
        }

        $result = json_decode($result);

        if(!$result || !property_exists($result, 'candidates'))
        {
            return [];
        }

        $result = $result->candidates;

        if(empty($types))
        {
            $types = array
            (
                self::TYPE_ADDRESS_POINT,
                // self::TYPE_PARCEL_POINT
            );
        }

        // Proccess data
        $data = array();

        foreach($result as $row)
        {
            if(!in_array($row->attributes->Type, $types))
            {
                continue;
            }

            try
            {
                $gps = $this->transform_coordinates($row->location->x, $row->location->y, self::CO_WGS84, self::CO_KROVAK);
            }
            catch(Exception $e)
            {
                $gps = null;
            }

            $t = array
            (
                'address_point' => $this->parse_address($row->address, false, $with_online_check),
                'gps' => array
                (
                    'x' => $gps ? $gps->x : null,
                    'y' => $gps ? $gps->y : null
                )
            );

            if($with_online_check && 
                $value == $t['address_point']['value'])
            {
                return [$t];
            }

            $data[] = $t;
        }

        return $data;
    }

    /**
     * Parse result address into array
     * 
     * @param string $address - MUST HAVE CORRECT FORMAT! {street/district/town} {street_number}, [{district},] {zip_code} {town} 
     * 
     * @return array
     */
    public function parse_address($address, $check_online = true, $validate_online = false)
    {
        if(!$address)
        {
            return null;
        }

        // Doesnt work on all addresses!
        if($check_online)
        {
            $uri = $this->url . "CompileAddress/json";

            $params = array
            (
                'SearchText' => $address,
                'ExtraInformation' => 'standard'
            );

            $uri .= '?' . self::parse_params($params);

            $result = $this->curl->fetch_url($uri);

            if($result === false)
            {
                return $this->parse_address($address, false, $validate_online);
            }

            $result = preg_replace('!\"\s\"!', '","', $result);

            $result = json_decode($result, true);

            if(!$result || count($result) !== 1)
            {
                return null;
            }

            $result = $result['FormattedOutput1'];

            $street_number = isset($result['č.ev.']) ? $result['č.ev.'] : null;
            $street_number = isset($result['č.p.']) ? $result['č.p.'] : $street_number;

            return array
            (
                'value' => $address,
                'town' => isset($result['obec']) ? $result['obec'] : null,
                'street' => isset($result['ulice']) ? $result['ulice'] : null,
                'street_number' => $street_number,
                'district' => isset($result['část_obce']) ? $result['část_obce'] : null,
                'zip_code' => isset($result['PSČ']) ? $result['PSČ'] : null
            );
        }
        else // Just parse string
        {
            $address = trim($address ?? "");
            $arr = explode(',', $address);

            $result = array
            (
                'value' => $address,
                'town' => '',
                'street' => '',
                'street_number' => '',
                'street_full' => '',
                'district' => '',
                'zip_code' => ''
            );

            if(count($arr) == 2)
            {   
                $street_part = trim($arr[0] ?? "");
                $town_part = trim($arr[1] ?? "");
                $district_part = null;
            }
            elseif(count($arr) == 3)
            {
                $street_part = trim($arr[0] ?? "");
                $town_part = trim($arr[2] ?? "");
                $district_part = trim($arr[1] ?? "");
            }
            else
            {
                $street_part = null;
                $town_part = null;
                $district_part = null;
            }

            if(!$street_part && !$town_part)
            {
                return $result;
            }

            if( is_numeric($town_part) )
            {
                return $this->parse_address($address, TRUE);
            }

            $result['street_full'] = $street_part;

            // Parse street
            $street_part = str_replace(['č.p.', 'ev.č.', 'č.ev.'], "", $street_part);

            // remove multi spaces
            $street_part = preg_replace('!\s!', ' ', $street_part);
            $street_part = explode(' ', $street_part);

            for($i = 0; $i < count($street_part); $i++)
            {
                if($i < count($street_part) -1)
                {
                    $result['street'] .= $street_part[$i] . ' ';
                }
                else
                {
                    $result['street_number'] = $street_part[$i];
                }
            }

            // Parse town
            $town_part = explode(' ', $town_part);

            if(isset($town_part[0]) && is_numeric($town_part[0]) && strlen(strval(intval($town_part[0]))) == 5)
            {
                $result['zip_code'] = $town_part[0];
                for($i = 1; $i < count($town_part); $i++)
                {
                    $result['town'] .= $town_part[$i] . ' ';
                }
            }
            // Oposite order?
            else
            {
                $result['zip_code'] = array_pop($town_part);
                for($i = 0; $i < count($town_part); $i++)
                {
                    $result['town'] .= $town_part[$i] . ' ';
                }
            }

            $result['town'] = trim($result['town'] ?? "");
            $result['street'] = trim($result['street'] ?? "");
            $result['street_number'] = trim($result['street_number'] ?? "");
            $result['district'] = $district_part;

            // Street cannot have the same name as town
            $result['street'] = $result['street'] == $result['town'] ? null : $result['street']; 

            if($validate_online)
            {
                // IF street is defined and district NOT, then check online if should be switched
                if($result['street'] && 
                    !$result['district'] && 
                    $this->check_parsed_address_validity(
                        $result['town'],
                        $result['street'],
                        $result['district'],
                        $result['street_number'],
                        $result['zip_code']
                    ))
                {
                
                    $t = $result['district'];
                    $result['district'] = $result['street'];
                    $result['street'] = $t;
                }
            }

            $result['value'] = $result['street'] ? $result['street'] : $result['district'];

            if(empty($result['value']))
            {
                $result['district'] = $result['town'];
                $result['value'] = $result['town'] . ' ' . $result['street_number'] . ', ' . $result['town'] . ' ' . $result['zip_code'];
                return $result;
            }

            $result['value'] .= ' ' . $result['street_number'] . ', ';
            // Add district, if possible
            $result['value'] .= !empty($result['district']) && 
                strpos($result['value'], $result['district'] . ' ' . $result['street_number']) === false ? 
                $result['district'] . ', ' 
                : '';

            // Finally add town
            $result['value'] .= $result['zip_code'] . ' ' . $result['town'];

            if(empty($result['district']))
            {
                $result['district'] = $result['town'];
            }

            return $result;
        }
    }

    /**
     * Checks, if formated address is valid
     * 
     * @param string $town
     * @param string $district
     * @param string $street
     * @param string $street_number
     * @param string $zip_code
     */
    public function check_parsed_address_validity($town, $district, $street, $street_number, $zip_code)
    {
        $url = $this->url . 'houseNumber';

        $params = array
        (
            'city' => $town,
            'district' => $district,
            'street' => $street,
            'houseNumber' => $street_number,
        );

        $url .= "?" . self::parse_params($params);

        $result = $this->curl->fetch_url($url);

        if($result === false)
        {
            return false;
        }

        $result = json_decode($result);

        return count($result) && $result[0] == $street_number;
    }


    /**
     * Parse params into GET request string
     * 
     * @param array $params
     * 
     * @return string
     */
    private static function parse_params($params)
    {
        $r = '';

        foreach($params as $key => $val)
        {
            $val = urlencode($val ?? "");
            $r .= "$key=$val&";
        }

        $r = rtrim($r ?? "", '&');

        return $r;
    }
}
