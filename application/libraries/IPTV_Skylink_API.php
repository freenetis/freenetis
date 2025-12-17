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
 * Class for working with Skylink API
 */
class IPTV_Skylink_API
{
    /**
     * Base URL for Skylink API
     */
    const BASE_URL = 'https://api.skylink.cz/api_isp/xsql/ISP/';

    /**
     * Curl object
     * 
     * @var Curl_HTTP_Client
    */
    private $curl;

    /**
     * Partner hash
     */
    private $partner_hash;

    /** 
     * For caching
     * 
     * @var array
    */
    private static $data = array();

    /**
    * For singleton instance
    * @var IPTV_Skylink_API object
    */
	private static $instance = NULL;

    public static function instance($certificate, $username, $password, $partner_hash)
	{
		// Create the instance if it does not exist
		empty(self::$instance) and new IPTV_Skylink_API($certificate, $username, $password, $partner_hash);

		return self::$instance;
	}

    /**
	 * Constructor, only clear object
	 *
	 * @author Michal Kliment
	 */
	public function __construct ($certificate, $username, $password, $partner_hash)
	{
		if (self::$instance === NULL)
		{
            $this->curl = new Curl_HTTP_Client();

            $this->curl->set_certificate($certificate);
            $this->curl->set_credentials($username, $password);

            $this->partner_hash = $partner_hash;

			self::$instance = $this;
		}
	}

    /**
     * Gets price list for particular ISP
     *
     * @author Michal Kliment
     * @return array
     */
    public function get_isp_price_list()
    {
        return $this->send_request("IspPriceList.xsql");
    }

    /**
     * Gets billed price for member in given period
     *
     * @author Michal Kliment
     * @param integer $member_id
     * @param string $start_date
     * @param string $end_date
     * @return float
     */
    public function get_billed_price($member_id, $start_date, $end_date)
    {
        $start_time = new DateTime($start_date);
        $end_time = new DateTime($end_date);

        $interval = new DateInterval('P1M');
        $period = new DatePeriod(
            $start_time,
            $interval,
            $end_time->modify('last day of this month')->modify('+1 day')
        );

        $price = 0;

        foreach ($period as $date)
        {
            $month = $date->format('Y-m');

            if (!isset(self::$data[$month]))
            {
                self::$data[$month] = $this->send_request(
                    "monthlyBillDetail.xsql",
                    array('monthlyPeriod' => $month)
                );
            }

            foreach (self::$data[$month] as $item)
            {
                if ($item->CUSTOMER_ISP_ID == $member_id)
                    $price += (double) $item->BILLED_PRICE;
            }
        }

        return $price;
    }

    /**
     * Sends a request to Skylink API and returns the parsed XML response
     * 
     * @author Michal Kliment
     * @param string $url
     * @param array $params
     * @return array
     */
    private function send_request($url, $params = array())
    {
        $params['partnerHash'] = $this->partner_hash;

        $data = $this->curl->fetch_url(self::BASE_URL . $url . "?" . http_build_query($params));

        // api error
        if (!$data)
        {
            throw new Exception('Skylink API error: ' . $this->curl->get_error_msg());
        }

        $xml = simplexml_load_string($data);

        $response = array();

        foreach ($xml->ROWSET->ROW as $row)
        {
            if ($row->RESULT == 'FAILED')
            {
                throw new Exception('Skylink API error: ' . $row->ERROR_MESSAGE);
            }

            $response[] = $row;
        }

        return $response;
    }
}