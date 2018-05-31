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
 * @property-read double $calls_price
 * @property-read double $calls_price_tax
 * @property-read array $vpn_calls
 * @property-read double $vpn_calls_price
 * @property-read double $vpn_calls_price_tax
 * @property-read array $fixed_calls
 * @property-read double $fixed_calls_price
 * @property-read double $fixed_calls_price_tax
 * @property-read array $internet
 * @property-read double $internet_price
 * @property-read double $internet_price_tax
 * @property-read array $smss
 * @property-read double $smss_price
 * @property-read double $smss_price_tax
 * @property-read array $mmss
 * @property-read double $mmss_price
 * @property-read double $mmss_price_tax
 * @property-read array $pays
 * @property-read double $pays_price
 * @property-read double $pays_price_tax
 * @property-read array $thirdparty_pays
 * @property-read double $thirdparty_pays_price
 * @property-read double $thirdparty_pays_price_tax
 * @property-read array $roaming_calls
 * @property-read double $roaming_calls_price
 * @property-read double $roaming_calls_price_tax
 * @property-read array $roaming_fixed_calls
 * @property-read double $roaming_fixed_calls_price
 * @property-read double $roaming_fixed_calls_price_tax
 * @property-read array $roaming_smss
 * @property-read double $roaming_smss_price
 * @property-read double $roaming_smss_price_tax
 * @property-read array $roaming_mmss
 * @property-read double $roaming_mmss_price
 * @property-read double $roaming_mmss_price_tax
 * @property-read array $roaming_internet
 * @property-read double $roaming_internet_price
 * @property-read double $roaming_internet_price_tax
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
     * Cena za hovory bez DPH
     * @var double
     */
    protected $calls_price;
	/**
     * Cena za hovory s DPH
     * @var double
     */
    protected $calls_price_tax;
	
    /**
     * VPN hovory
     * @var array
     */
    protected $vpn_calls;
	/**
     * Cena za VPN hovory bez DPH
     * @var double
     */
    protected $vpn_calls_price;
	/**
     * Cena za VPN hovory s DPH
     * @var double
     */
    protected $vpn_calls_price_tax;
	
    /**
     * Hovory do pevné linky
     * @var array
     */
    protected $fixed_calls;
	/**
     * Cena za hovory do pevné linky bez DPH
     * @var double
     */
    protected $fixed_calls_price;
	/**
     * Cena za hovory do pevné linky s DPH
     * @var double
     */
    protected $fixed_calls_price_tax;
	
    /**
     * Internetové služby
     * @var array
     */
    protected $internet;
	/**
     * Cena za internetové služby bez DPH
     * @var double
     */
    protected $internet_price;
	/**
     * Cena za internetové služby s DPH
     * @var double
     */
    protected $internet_price_tax;
	
    /**
     * Textové zprávy
     * @var array
     */
    protected $smss;
	/**
     * Cena za textové zprávy bez DPH
     * @var double
     */
    protected $smss_price;
	/**
     * Cena za textové zprávy s DPH
     * @var double
     */
    protected $smss_price_tax;
	
	/**
	 * Multimediální zprávy
	 * @var array 
	 */
	protected $mmss;
	/**
	 * Cena za multimediální zprávy bez DPH
	 * @var double 
	 */
	protected $mmss_price;
	/**
	 * Cena za multimediální zprávy s DPH
	 * @var double 
	 */
	protected $mmss_price_tax;
	
	/**
     * Platby
     * @var array
     */
    protected $pays;
	/**
     * Cena za platby bez DPH
     * @var double
     */
    protected $pays_price;
	/**
     * Cena za platby s DPH
     * @var double
     */
    protected $pays_price_tax;
	
	/**
	 * Platby třetím stranám
	 * @var array
	 */
    protected $thirdparty_pays;
	/**
	 * Cena za platby třetím stranám bez DPH
	 * @var double
	 */
    protected $thirdparty_pays_price;
	/**
	 * Cena za platby třetím stranám s DPH
	 * @var double
	 */
    protected $thirdparty_pays_price_tax;
	
	/**
	 * Roamingové hovory
	 * @var array
	 */
	protected $roaming_calls;
	/**
	 * Cena za roamingové hovory bez DPH
	 * @var double
	 */
	protected $roaming_calls_price;
	/**
	 * Cena za roamingové hovory s DPH
	 * @var double
	 */
	protected $roaming_calls_price_tax;
	
	/**
     * Roamingové hovory do pevné linky
     * @var array
     */
    protected $roaming_fixed_calls;
	/**
     * Cena za roamingové hovory do pevné linky bez DPH
     * @var double
     */
    protected $roaming_fixed_calls_price;
	/**
     * Cena za roamingové hovory do pevné linky s DPH
     * @var double
     */
    protected $roaming_fixed_calls_price_tax;
	
    /**
     * Roamingoé sms
     * @var array
     */
    protected $roaming_smss;
	/**
     * Cena za roamingové sms bez DPH
     * @var double
     */
    protected $roaming_smss_price;
	/**
     * Cena za roamingové sms s DPH
     * @var double
     */
    protected $roaming_smss_price_tax;
	
	/**
	 * Roamingové mms
	 * @var array
	 */
	protected $roaming_mmss;
	/**
	 * Cena za roamingové mms bez DPH
	 * @var double
	 */
	protected $roaming_mmss_price;
	/**
	 * Cena za roamingové mms s DPH
	 * @var double
	 */
	protected $roaming_mmss_price_tax;
	
	/**
     * Roamingové internetové služby
     * @var array
     */
    protected $roaming_internet;
	/**
     * Cena za roamingové internetové služby bez DPH
     * @var double
     */
    protected $roaming_internet_price;
	/**
     * Cena za roamingové internetové služby s DPH
     * @var double
     */
    protected $roaming_internet_price_tax;
	
    /**
     * Konstruktor
     * @param string $number
     */
    function __construct($number)
    {
        $this->number = $number;
		
		/**
		 * Volání
		 */
        $this->calls = array();
		$this->calls_price = 0;
		$this->calls_price_tax = 0;
		
		/**
		 * VPN volání
		 */
		$this->vpn_calls = array();
		$this->vpn_calls_price = 0;
		$this->vpn_calls_price_tax = 0;
		
		/**
		 * Volání na pevnou linku
		 */
		$this->fixed_calls = array();
		$this->fixed_calls_price = 0;
		$this->fixed_calls_price_tax = 0;
		
		/**
		 * Internet
		 */
		$this->internet = array();
		$this->internet_price = 0;
		$this->internet_price_tax = 0;
		
		/**
		 * SMS
		 */
		$this->smss = array();
		$this->smss_price = 0;
		$this->smss_price_tax = 0;
		
		/**
		 * MMS
		 */
		$this->mmss = array();
		$this->mmss_price = 0;
		$this->mmss_price_tax = 0;
		
		/**
		 * Platby
		 */
		$this->pays = array();
		$this->pays_price = 0;
		$this->pays_price_tax = 0;
		
		/**
		 * Platby třetích stran
		 */
		$this->thirdparty_pays = array();
		$this->thirdparty_pays_price = 0;
		$this->thirdparty_pays_price_tax = 0;
		
		/**
		 * Roamingové volání
		 */
		$this->roaming_calls = array();
		$this->roaming_calls_price = 0;
		$this->roaming_calls_price_tax = 0;
		
		/**
		 * Roamingové volání na pevnou linku
		 */
		$this->roaming_fixed_calls = array();
		$this->roaming_fixed_calls_price = 0;
		$this->roaming_fixed_calls_price_tax = 0;
		
		/**
		 * Roamingové SMS
		 */
		$this->roaming_smss = array();
		$this->roaming_smss_price = 0;
		$this->roaming_smss_price_tax = 0;
		
		/**
		 * Roamingové MMS
		 */
		$this->roaming_mmss = array();		
		$this->roaming_mmss_price = 0;
		$this->roaming_mmss_price_tax = 0;
		
		/**
		 * Roamingový internet
		 */
		$this->roaming_internet = array();
		$this->roaming_internet_price = 0;
		$this->roaming_internet_price_tax = 0;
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
			default:
				throw new InvalidArgumentException();
				break;
		}
    }

    public function add_call(Call_Service $call)
    {
        $this->calls[] = $call;
		
		$this->calls_price += $call->price;
		$this->calls_price_tax += $call->price_tax;
    }

    public function add_vpn_call(Vpn_Call_Service $vpn_call)
    {
        $this->vpn_calls[] = $vpn_call;
		
		$this->vpn_calls_price += $vpn_call->price;
		$this->vpn_calls_price_tax += $vpn_call->price_tax;
    }

    public function add_fixed_call(Call_Service $fixed_call)
    {
        $this->fixed_calls[] = $fixed_call;
		
		$this->fixed_calls_price += $fixed_call->price;
		$this->fixed_calls_price_tax += $fixed_call->price_tax;
    }
	
	public function add_internet(Internet_Service $internet)
    {
        $this->internet[] = $internet;
		
		$this->internet_price += $internet->price;
		$this->internet_price_tax += $internet->price_tax;
    }
	
	public function add_sms(Sms_Service $sms)
    {
        $this->smss[] = $sms;
		
		$this->smss_price += $sms->price;
		$this->smss_price_tax += $sms->price_tax;
    }
	
	public function add_mms(Mms_Service $mms)
    {
        $this->mmss[] = $mms;
		
		$this->mmss_price += $mms->price;
		$this->mmss_price_tax += $mms->price_tax;
    }
	
	public function add_pay(Pay_Service $pay)
    {
        $this->pays[] = $pay;
		
		$this->pays_price += $pay->price;
		$this->pays_price_tax += $pay->price_tax;
    }
	
	public function add_thirdparty_pay(Thirdparty_Pay_Service $thirdparty_pay)
    {
        $this->thirdparty_pays[] = $thirdparty_pay;
		
		$this->thirdparty_pays_price += $thirdparty_pay->price;
		$this->thirdparty_pays_price_tax += $thirdparty_pay->price_tax;
    }
	
	public function add_roaming_call(Roaming_Call_Service $roaming_call)
    {
        $this->roaming_calls[] = $roaming_call;
		
		$this->roaming_calls_price += $roaming_call->price;
		$this->roaming_calls_price_tax += $roaming_call->price_tax;
    }
	
	public function add_roaming_fixed_call(Roaming_Fixed_Call_Service $roaming_fixed_call)
    {
        $this->roaming_fixed_calls[] = $roaming_fixed_call;
		
		$this->roaming_fixed_calls_price += $roaming_fixed_call->price;
		$this->roaming_fixed_calls_price_tax += $roaming_fixed_call->price_tax;
    }

    public function add_roaming_sms(Roaming_Sms_Service $roaming_sms)
    {
        $this->roaming_smss[] = $roaming_sms;
		
		$this->roaming_smss_price += $roaming_sms->price;
		$this->roaming_smss_price_tax += $roaming_sms->price_tax;
    }
	
	public function add_roaming_mms(Roaming_Mms_Service $roaming_mms)
    {
        $this->roaming_mmss[] = $roaming_mms;
		
		$this->roaming_mmss_price += $roaming_mms->price;
		$this->roaming_mmss_price_tax += $roaming_mms->price_tax;
    }
	
	public function add_roaming_internet(Roaming_Internet_Service $roaming_internet)
    {
        $this->roaming_internet[] = $roaming_internet;
		
		$this->roaming_internet_price += $roaming_internet->price;
		$this->roaming_internet_price_tax += $roaming_internet->price_tax;
    }
	
	public function get_price()
	{
		return round(
		(
			$this->calls_price +
			$this->vpn_calls_price +
			$this->fixed_calls_price +
			$this->internet_price +
			$this->smss_price +
			$this->mmss_price +
			$this->pays_price +
			$this->thirdparty_pays_price +
			$this->roaming_calls_price +
			$this->roaming_fixed_calls_price +
			$this->roaming_smss_price +
			$this->roaming_mmss_price +
			$this->roaming_internet_price
		), 2);
	}
	
	public function get_price_tax()
	{
		return round(
		(
			$this->calls_price_tax +
			$this->vpn_calls_price_tax +
			$this->fixed_calls_price_tax +
			$this->internet_price_tax +
			$this->smss_price_tax +
			$this->mmss_price_tax +
			$this->pays_price_tax +
			$this->thirdparty_pays_price_tax +
			$this->roaming_calls_price_tax +
			$this->roaming_fixed_calls_price_tax +
			$this->roaming_smss_price_tax +
			$this->roaming_mmss_price_tax +
			$this->roaming_internet_price_tax
		), 2);
	}

	public function get_tax_base()
	{
		return round(
		(
			$this->calls_price +
			$this->vpn_calls_price +
			$this->fixed_calls_price +
			$this->internet_price +
			$this->smss_price +
			$this->mmss_price +
			$this->pays_price +
			$this->roaming_calls_price +
			$this->roaming_fixed_calls_price +
			$this->roaming_smss_price +
			$this->roaming_mmss_price +
			$this->roaming_internet_price
		), 2);
	}
}
