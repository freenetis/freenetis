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

require_once "Call_Service.php";
require_once "Sms_Service.php";
require_once "Pay_Service.php";
require_once "Internet_Service.php";
require_once "Fixed_Call_Service.php";
require_once "Vpn_Call_Service.php";

/**
 * Informace o fakturovaných položkách.
 * Obsahuje pole, ve kterých se nachází jednotlivé položky faktury.
 * Položky jsou zastoupeny, speciálními třídami.
 *
 * @author Ondřej Fibich
 *
 * @property string $number
 * @property-read array $calls
 * @property-read array $vpn_calls
 * @property-read array $fixed_calls
 * @property-read array $internet
 * @property-read array $smss
 * @property-read array $pays
 * @property-read array $thirdparty_pays
 * @property-read array $roaming_smss
 */
class Services
{

    /**
     * Fakturované číslo
     * @var string
     */
    protected $number;
    /**
     * Hovory
     * @var array
     */
    protected $calls;
    /**
     * VPN hovory
     * @var array
     */
    protected $vpn_calls;
    /**
     * Hovory do pevné linky
     * @var array
     */
    protected $fixed_calls;
    /**
     * Internetové služby
     * @var array
     */
    protected $internet;
    /**
     * Textové zprávy
     * @var array
     */
    protected $smss;
    /**
     * Platby
     * @var array
     */
    protected $pays;
	/**
	 * Platby třetím stranám
	 * @var array
	 */
    protected $thirdparty_pays;
    /**
     * Roamingoé sms
     * @var array
     */
    protected $roaming_smss;
	/**
     * Cena za služby bez DPH
     * @var double
     */
    protected $services_cost;
	/**
     * Cena za služby s DPH
     * @var double
     */
    protected $services_cost_tax;
	/**
	 * Cena za služby nepodléhající DPH (služby třetích stran)
	 * @var double 
	 */
	protected $services_no_tax_cost;
	/**
     * Cena za poplatky bez DPH
     * @var double
     */
    protected $fees_cost;
	/**
     * Cena za poplatky s DPH
     * @var double
     */
    protected $fees_cost_tax;
	
    /**
     * Konstruktor
     * @param string $number
     */
    function __construct($number)
    {
        $this->number = $number;
        $this->calls = array();
        $this->fixed_calls = array();
        $this->internet = array();
        $this->pays = array();
		$this->thirdparty_pays = array();
        $this->vpn_calls = array();
        $this->roaming_smss = array();
        $this->smss = array();
		$this->services_cost = 0;
		$this->services_cost_tax = 0;
		$this->services_no_tax_cost = 0;
		$this->fees_cost = 0;
		$this->fees_cost_tax = 0;
    }

    public function __get($name)
    {
        if (property_exists(get_class($this), $name))
        {
            return $this->$name;
        }
    }

    public function __set($name, $value)
    {
		switch ($name) {
			case "number":
				$this->number = $value;
				break;
			case "services_cost":
				$this->services_cost = $value;
				break;
			case "services_cost_tax":
				$this->services_cost_tax = $value;
				break;
			case "fees_cost":
				$this->fees_cost = $value;
				break;
			case "fees_cost_tax":
				$this->fees_cost_tax = $value;
				break;
			default:
				throw new InvalidArgumentException();
				break;
		}
    }

    public function add_call(Call_Service $call)
    {
        $this->calls[] = $call;
    }

    public function add_vpn_call(Vpn_Call_Service $vpn_call)
    {
        $this->vpn_calls[] = $vpn_call;
    }

    public function add_fixed_call(Call_Service $fixed_call)
    {
        $this->fixed_calls[] = $fixed_call;
    }

    public function add_sms(Sms_Service $sms)
    {
        $this->smss[] = $sms;
    }

    public function add_roaming_sms(RoamingSms_Service $rss)
    {
        $this->roaming_smss[] = $rss;
    }

    public function add_pay(Pay_Service $pay)
    {
        $this->pays[] = $pay;
    }
	
	public function add_thirdparty_pay(Thirdparty_Pay_Service $pay)
    {
		$this->services_cost -= $pay->price;
		$this->services_cost_tax -= $pay->price;
		$this->services_no_tax_cost += $pay->price;
		
        $this->thirdparty_pays[] = $pay;
    }

    public function add_internet(Internet_Service $internet)
    {
        $this->internet[] = $internet;
    }

}
