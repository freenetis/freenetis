<?php defined('SYSPATH') OR die('No direct access allowed.');
/**
 *
 */

// Load google API library
require_once APPPATH . '/vendors/google_api/vendor/autoload.php';

class Google_API 
{
	/** SERVICE CALENDAR */
	const SERVICE_CALENDAR = 1;
	
	
	protected $client;
	
	protected $service_id;

	protected $service;
	
	const folder = APPPATH . '/vendors/google_api/vendor/';
	const token_path = self::folder . 'token.json';
	const credentials_path = self::folder . 'credentials.json';
	
	
	

	/**
	* Creates a new Google API instance.
	*
	* @return  void
	*/
	public function __construct($authorization = FALSE)
	{
		$this->get_api_client($authorization);
	}
	
	/**
	 * 
	 * @param string $service
	 */
	public function set_service($service, $service_id = NULL)
	{
		if($service == self::SERVICE_CALENDAR)
		{
			$this->service = new Google_Service_Calendar($this->client);
			$this->service_id = $service_id;
		}
	}
	
	/**
	 * 
	 */
	public function get_calendar_events($calendar_id = NULL, $from = NULL, $limit_results = NULL, 
			$order_by = 'startTime', $single_events = TRUE)
	{
		if(!($this->service instanceof Google_Service_Calendar))
		{
			throw new Exception('Class service is not set to calendar.');
		}
		
		// Check input params
		if(!$calendar_id && $this->service_id)
		{
			$calendar_id = $this->service_id;
		}
		
		if(!$calendar_id)
		{
			$calendar_id = 'primary';
		}
		
		$params = array();
		
		if($from)
		{
			$params['timeMin'] = $from;
		}
		
		if($limit_results)
		{
			$params['maxResults'] = $limit_results;
		}
		
		if($order_by)
		{
			$params['orderBy'] = $order_by;
		}
		
		if($single_events)
		{
			$params['singleEvents'] = true;
		}
		
		$results = $this->service->events->listEvents($calendar_id, $params);
		
		return $results->getItems();
	}
	
	/**
	 * Init API client
	 * 
	 * @return boolean
	 * @throws Exception
	 */
	public function get_api_client($authorization)
	{
		$this->client = new Google_Client();
		$this->client->setApplicationName('Freenetis');
		$this->client->setScopes(Google_Service_Calendar::CALENDAR_READONLY);
		$this->client->setAuthConfig(self::credentials_path);
		$this->client->setAccessType('offline');
		$this->client->setPrompt('select_account consent');
		
		// Load previously authorized token from a file, if it exists.
		// The file token.json stores the user's access and refresh tokens, and is
		// created automatically when the authorization flow completes for the first
		// time.
		$tokenPath = self::token_path;
		
		if (file_exists($tokenPath)) 
		{
			$accessToken = json_decode(file_get_contents($tokenPath), true);
			$this->client->setAccessToken($accessToken);
		}
		
		// If there is no previous token or it's expired.
		if ($this->client->isAccessTokenExpired()) 
		{
			// Refresh the token if possible, else must be fetch new one.
			if ($this->refresh_token() || $authorization) 
			{
				return True;
			} 
			else
			{
				throw new Exception('Not authorized. Please, go to the settings and authorize Google API client.');
			}
			
			// Save the token to a file.
			if (!file_exists(dirname($tokenPath))) 
			{
				mkdir(dirname($tokenPath), 0700, true);
			}
			file_put_contents($tokenPath, json_encode($this->client->getAccessToken()));
		}
		
		return TRUE;
	}
	
	/**
	 * 
	 * @return boolean
	 */
	public function refresh_token()
	{
		if(!$this->client)
		{
			throw new Exception('Client is not initialized.');
		}
		
		if($this->client->getRefreshToken())
		{
			$this->client->fetchAccessTokenWithRefreshToken($this->client->getRefreshToken());
			return True;
		}
	}
	
	/**
	 * 
	 * @return type
	 * @throws Exception
	 */
	public function get_auth_url()
	{
		if(!$this->client)
		{
			throw new Exception('Client is not initialized.');
		}
		
		// Request authorization from the user.
		return $this->client->createAuthUrl();
	}
	
	/**
	 * 
	 * @param string $authCode
	 * @throws Exception
	 */
	public function save_auth_code($authCode)
	{
		if(!$this->client)
		{
			throw new Exception('Client is not initialized.');
		}

		$authCode = text::trim($authCode);
		$tokenPath = self::token_path;

		// Exchange authorization code for an access token.
		$accessToken = $this->client->fetchAccessTokenWithAuthCode($authCode);
		$this->client->setAccessToken($accessToken);

		// Check to see if there was an error.
		if (array_key_exists('error', $accessToken)) 
		{
			throw new Exception(join(', ', $accessToken));
		}
		
		// Save the token to a file.
		if (!file_exists(dirname($tokenPath))) 
		{
			mkdir(dirname($tokenPath), 0700, true);
		}
		file_put_contents($tokenPath, json_encode($this->client->getAccessToken()));
	}

} // End Google API