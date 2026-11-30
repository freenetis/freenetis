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
 * Controller performs action for change preferences and settings of system.
 * 
 * PHP8.1-tested
 * 
 * @package Controller
 */
class Settings_Controller extends Controller
{

	private $links;
	public $sections;
	private $form;
	
	/**
	 * Definitions of modules and their dependencies
	 * 
	 * @author Michal Kliment
	 * @var array 
	 */
	public static $modules = array
	(
		'allowed_subnets'		=> array
		(
			'name'			=> 'allowed_subnets_enabled',
			'dependencies'	=> array('notification', 'redirection')
		),
		'approval'				=> array
		(
			'name'			=> 'approval_enabled',
			'dependencies'	=> array()
		),
		'connection_request'	=> array
		(
			'name'			=> 'connection_request_enable',
			'dependencies'	=> array('networks'),
		),
		'email'					=> array
		(
			'name'			=> 'email_enabled',
			'dependencies'	=> array()
		),
		'finance'				=> array
		(
			'name'			=> 'finance_enabled',
			'dependencies'	=> array()
		),
		'forgotten_password'	=> array
		(
			'name'			=> 'forgotten_password',
			'dependencies'	=> array('email')
		),
		'membership_interrupt'	=> array
		(
			'name'			=> 'membership_interrupt_enabled',
			'dependencies'	=> array()
		),
		'mobile_app'		=> array
		(
			'name'			=> 'mobile_app',
			'dependencies'	=> array('api')
		),
		'monitoring'			=> array
		(
			'name'			=> 'monitoring_enabled',
			'dependencies'	=> array('networks', 'email', 'notification')
		),
		'networks'				=> array
		(
			'name'			=> 'networks_enabled',
			'dependencies'	=> array()
		),
		'notification'			=> array
		(
			'name'			=> 'notification_enabled',
			'dependencies'	=> array()
		),
		'office'				=> array
		(
			'name'			=> 'office_enabled',
			'dependencies'	=> array()
		),
		'keys'				=> array
		(
			'name'			=> 'keys_enabled',
			'dependencies'	=> array()
		),
		'phone_invoices'		=> array
		(
			'name'			=> 'users_enabled',
			'dependencies'	=> array()
		),
		'qos'					=> array
		(
			'name'			=> 'qos_enabled',
			'dependencies'	=> array('networks')
		),
		'redirection'			=> array
		(
			'name'			=> 'redirection_enabled',
			'dependencies'	=> array('networks', 'notification')
		),
		'self_registration'		=> array
		(
			'name'			=> 'self_registration',
			'dependencies'	=> array()
		),
		'sms'					=> array
		(
			'name'			=> 'sms_enabled',
			'dependencies'	=> array()
		),
		'ticket_system'		=> array
		(
			'name'			=> 'ticket_system_enabled',
			'dependencies'	=> array()
		),
		'api'					=> array
		(
			'name'			=> 'api_enabled',
			'dependencies'	=> array()
		),
		'snmp'					=> array
		(
			'name'			=> 'snmp_enabled',
			'dependencies'	=> array('networks')
		),
		'cgi'					=> array
		(
			'name'			=> 'cgi_enabled',
			'dependencies'	=> array('networks')
		),
		'ulogd'					=> array
		(
			'name'			=> 'ulogd_enabled',
			'dependencies'	=> array('networks')
		),
		'users'					=> array
		(
			'name'			=> 'users_enabled',
			'dependencies'	=> array()
		),
		'vtiger'			=> array
		(
			'name'			=> 'vtiger_integration',
			'dependencies'	=> array()
		),
		'works'					=> array
		(
			'name'			=> 'works_enabled',
			'dependencies'	=> array('approval')
		),
	);
	
	/**
	 * Test whether module is enabled
	 * 
	 * @author Michal Kliment
	 * @param string $module
	 * @return boolean
	 * @throws Exception
	 */
	public static function isModuleEnabled($module)
	{
		if (isset(self::$modules[$module]['name']))
		{
			return Settings::get(self::$modules[$module]['name']);
		}
		else
		{
			throw new Exception('Unknown module: '.$module);
		}
	}
	
	/**
	 * Disable given module
	 * 
	 * @author Michal Kliment
	 * @param type $module
	 * @return type
	 * @throws Exception
	 */
	private static function disableModule($module)
	{
		if (isset(self::$modules[$module]['name']))
		{
			return Settings::set(self::$modules[$module]['name'], 0);
		}
		else
		{
			throw new Exception('Unknown module: '.$module);
		}
	}

	/**
	 * Contruct of controller sets tabs names
	 */
	public function __construct()
	{
		parent::__construct();

		$this->sections = array();

		if ($this->acl_check_view('Settings_Controller', 'info'))
			$this->sections['info']         = __('Info');
		
		if ($this->acl_check_edit('Settings_Controller', 'system_settings'))
			$this->sections['system'] 		= __('System');

		if ($this->acl_check_edit('Settings_Controller', 'users_settings'))
			$this->sections['users'] 		= __('Users');

		// are finance enabled
		if (self::isModuleEnabled('finance') &&
			$this->acl_check_edit('Settings_Controller', 'finance_settings'))
			$this->sections['finance'] 		= __('Finance');

		// is approval enabled
		if (self::isModuleEnabled('approval') &&
			$this->acl_check_edit('Settings_Controller', 'approval_settings'))
			$this->sections['approval'] 	= __('Approval');

		// are networks enabled
		if (self::isModuleEnabled('networks') &&
			$this->acl_check_edit('Settings_Controller', 'networks_settings'))
			$this->sections['networks']		= __('Networks');

		if (self::isModuleEnabled('email') &&
			$this->acl_check_edit('Settings_Controller', 'email_settings'))
			$this->sections['email'] 		= __('Email');

		// are SMS enabled
		if (self::isModuleEnabled('sms') &&
			$this->acl_check_edit('Settings_Controller', 'sms_settings'))
			$this->sections['sms'] 			= __('SMS');

		// is notification enabled
		if (self::isModuleEnabled('notification') &&
			$this->acl_check_edit('Settings_Controller', 'notification_settings'))
			$this->sections['notifications'] = __('Notifications');

		// is QoS enabled
		if (self::isModuleEnabled('qos') &&
			$this->acl_check_edit('Settings_Controller', 'qos_settings'))
			$this->sections['qos'] 			= __('QoS');
		
		// Is mobile app notifications enabled
		if (self::isModuleEnabled('mobile_app'))
			$this->sections['mobile_app'] 	= __('Mobile app');

		// is monitoring enabled
		if (self::isModuleEnabled('monitoring') &&
			$this->acl_check_edit('Settings_Controller', 'monitoring_settings'))
			$this->sections['monitoring'] 	= __('Monitoring');

		// are keys enabled
		if (self::isModuleEnabled('keys') &&
			$this->acl_check_edit('Keys_Controller', 'keys'))
			$this->sections['keys'] 	= __('Keys');

		// is ticket system enabled
		if (self::isModuleEnabled('ticket_system') &&
			$this->acl_check_edit('Ticket_system_Controller', 'ticket'))
			$this->sections['ticket_system'] 	= __('Ticket system');

		// is vtiger integration enabled
		if (self::isModuleEnabled('vtiger') &&
			$this->acl_check_edit('Settings_Controller', 'vtiger_settings'))
			$this->sections['vtiger']		= __('Vtiger');

		if ($this->acl_check_edit('Settings_Controller', 'logging_settings'))
			$this->sections['logging'] 		= __('Logging');
		
		if (count($this->sections) <= 1)
			$this->sections = NULL;
	}

	/**
	 * Redirects to info
	 */
	public function index()
	{
		if ($this->acl_check_view('Settings_Controller', 'info'))
			$this->info();
		else if ($this->acl_check_edit('Settings_Controller', 'system_settings'))
			$this->system();
		else if ($this->acl_check_edit('Settings_Controller', 'users_settings'))
			$this->users();
		else if ($this->acl_check_edit('Settings_Controller', 'finance_settings'))
			$this->finance();
		else if ($this->acl_check_edit('Settings_Controller', 'approval_settings'))
			$this->approval();
		else if ($this->acl_check_edit('Settings_Controller', 'networks_settings'))
			$this->networks();
		else if ($this->acl_check_edit('Settings_Controller', 'email_settings'))
			$this->email();
		else if ($this->acl_check_edit('Settings_Controller', 'sms_settings'))
			$this->sms();
		else if ($this->acl_check_edit('Settings_Controller', 'notification_settings'))
			$this->notifications();
		else if ($this->acl_check_edit('Settings_Controller', 'qos_settings'))
			$this->qos();
		else if ($this->acl_check_edit('Settings_Controller', 'monitoring_settings'))
			$this->monitoring();
		else if ($this->acl_check_edit('Settings_Controller', 'vtiger_settings'))
			$this->vtiger();
		else if ($this->acl_check_edit('Settings_Controller', 'logging_settings'))
			$this->logging();
		else
			Controller::error(ACCESS);
	}
	
	/**
	 * info() displays various system information
	 * 
	 * @author Tomas Dulik
	 */
	public function info()
	{
		if (!$this->acl_check_view('Settings_Controller', 'info'))
			Controller::error(ACCESS);

		$data = array();
		$info_items = array();
		
		if (defined('FREENETIS_VERSION'))
		{
			$data['FreenetIS ' . __('version')] = FREENETIS_VERSION;
			$info_items[] = array
			(
				'type'	=> 'text',
				'label'	=> 'FreenetIS ' . __('version'),
				'value'	=> FREENETIS_VERSION
			);
		}
		
		$data[__('DB schema revision')] = Settings::get('db_schema_version');
		$info_items[] = array
		(
			'type'	=> 'text',
			'label'	=> __('DB schema revision'),
			'value'	=> Settings::get('db_schema_version')
		);

		$data[__('CRON state')] = module::get_state('cron');
		$info_items[] = $this->module_info_item(__('CRON state'), 'cron');
		
		// redirection is enabled
		if (Settings::get('redirection_enabled'))
		{
			$data[__('Redirection state')] = module::get_state('redirection');
			$info_items[] = $this->module_info_item(__('Redirection state'), 'redirection');
		}
		
		if (Settings::get('qos_enabled'))
		{
			$data[__('QoS state')] = module::get_state('qos');
			$info_items[] = $this->module_info_item(__('QoS state'), 'qos');
		}
		
		if (Settings::get('monitoring_enabled'))
		{
			$data[__('Monitoring state')] = module::get_state('monitoring');
			$info_items[] = $this->module_info_item(__('Monitoring state'), 'monitoring');
		}
		
		if (Settings::get('logging_enabled'))
		{
			$data[__('Logging state')] = module::get_state('logging');
			$info_items[] = $this->module_info_item(__('Logging state'), 'logging');
		}
		
		if (Settings::get('allowed_subnets_enabled'))
		{
			$data[__('Allowed subnet state')] = module::get_state('allowed_subnets_update');
			$info_items[] = $this->module_info_item(__('Allowed subnet state'), 'allowed_subnets_update');
		}
		
		ob_start();
		
		$html = '';
		
		if (function_exists('phpinfo'))
		{
			phpinfo();
			$html = ob_get_contents();
			ob_end_clean();
			// Delete styles from output (credits: Moodle.org)
			$html = preg_replace('#(\n?<style[^>]*?>.*?</style[^>]*?>)|(\n?<style[^>]*?/>)#is', '', $html);
			$html = preg_replace('#(\n?<head[^>]*?>.*?</head[^>]*?>)|(\n?<head[^>]*?/>)#is', '', $html);
			// Delete DOCTYPE from output
			$html = preg_replace('/<!DOCTYPE html PUBLIC.*?>/is', '', $html);
			// Delete body and html tags
			$html = preg_replace('/<html.*?>.*?<body.*?>/is', '', $html);
			$html = preg_replace('/<\/body><\/html>/is', '', $html);
            if (PHP_VERSION_ID >= 50600) {
                $html = preg_replace('/<table>/is', '<table class="extended" width="720" style="table-layout:fixed; overflow: hidden">', $html);
            } else {
                $html = preg_replace('/table border="0"/is', 'table class="extended"', $html);
                $html = preg_replace('/width="600"/is', 'width="720" style="table-layout:fixed; overflow: hidden"', $html);
            }
		}

		
		$table = new View('table_2_columns');
		$table->table_data = $data;

		$view = new View('main');
		$view->title = __('System') . ' - ' . __('Info');
		$view->content = new View('settings/main');
		$view->content->current = 'info';
		$view->content->headline = __('Info');
		$view->content->content = $table . $html;
		$view->content->info_items = $info_items;

		$view->render(TRUE);
	}

	private function module_info_item($label, $module)
	{
		$last_time_text = Settings::get($module . '_state');
		$last_time_int = strtotime($last_time_text);
		$timeout = Settings::get('module_status_timeout');
		$is_active = $last_time_int && ((time() - $last_time_int) / 60) < $timeout;

		return array
		(
			'type'		=> 'status',
			'label'		=> $label,
			'active'	=> $is_active,
			'last_seen'	=> $last_time_text,
			'status'	=> $is_active ? __('active') : __('inactive')
		);
	}

	/**
	 * Form to set up system variables
	 * 
	 * @author Michal Kliment
	 */
	public function system()
	{
		// access control
		if (!$this->acl_check_edit('Settings_Controller', 'system_settings'))
			Controller::error(ACCESS);

		// creating of new forge
		$this->form = new Forge('settings/system');
		
		$this->form->set_attr('id', 'settings-system-form');

		$group_system_variables = $this->form->group('System variables');

		// page title
		$group_system_variables->input('title')
				->label('Page title')
				->rules('length[3,40]|required')
				->value(Settings::get('title'));

		$countries = ORM::factory('country')->select_list('id', 'country_name');

		$group_system_variables->dropdown('default_country')
				->label('Country')
				->rules('required')
				->options($countries)
				->selected(Settings::get('default_country'))
				->style('width:200px');

		$group_system_variables->radio('grid_hide_on_first_load')
				->label('Hide grid on its first load')
				->options(arr::bool())
				->default(Settings::get('grid_hide_on_first_load'))
				->help('grid_hide_on_first_load');

		$upload_filesize = file::shortened_size_to_bytes(ini_get('upload_max_filesize'));
		$post_size = file::shortened_size_to_bytes(ini_get('post_max_size'));
		if ($upload_filesize > $post_size)
		{
			$upload_filesize = $post_size;
		}

		$group_system_variables->input('upload_max_filesize')
				->label('Max size of uploaded files')
				->rules('valid_file_size')
				->help('upload_max_filesize')
				->value(network::speed($upload_filesize));
		
		$form_modules = array();
                
		$group_modules = $this->form->group(__('Modules').' '.help::hint('modules'));

		// self-registration
		$form_modules['self_registration'] = $group_modules->radio('self_registration')
				->label('Self-registration')
				->options(arr::bool())
				->default(Settings::get('self_registration'));

		// connection requests
		$form_modules['connection_request'] = $group_modules->radio('connection_request_enable')
				->label('Connection requests')
				->options(arr::bool())
				->default(Settings::get('connection_request_enable'));

		// forgotten password
		$form_modules['forgotten_password'] = $group_modules->radio('forgotten_password')
				->label('Forgotten password')
				->options(arr::bool())
				->default(Settings::get('forgotten_password'));

		// membership interrupts
		$form_modules['membership_interrupt'] = $group_modules->radio('membership_interrupt_enabled')
				->label('Membership interrupt')
				->options(arr::bool())
				->default(Settings::get('membership_interrupt_enabled'));

		// ticket system
		$form_modules['ticket_system'] = $group_modules->radio('ticket_system_enabled')
				->label('Ticket system')
				->options(arr::bool())
				->default(Settings::get('ticket_system_enabled'));

		// keys
		$form_modules['keys'] = $group_modules->radio('keys_enabled')
				->label('Keys')
				->options(arr::bool())
				->default(Settings::get('keys_enabled'));

		// office
		$form_modules['office'] = $group_modules->radio('office_enabled')
				->label('Office')
				->options(arr::bool())
				->default(Settings::get('office_enabled'));

		// finance
		$form_modules['finance'] = $group_modules->radio('finance_enabled')
				->label('Finance')
				->options(arr::bool())
				->default(Settings::get('finance_enabled'));

		// approval
		$form_modules['approval'] = $group_modules->radio('approval_enabled')
				->label('Approval')
				->options(arr::bool())
				->default(Settings::get('approval_enabled'));

		// Works
		$form_modules['works'] = $group_modules->radio('works_enabled')
				->label('Works')
				->options(arr::bool())
				->default(Settings::get('works_enabled'));

		// Phone invoice
		$form_modules['phone_invoices'] = $group_modules->radio('phone_invoices_enabled')
				->label('Phone invoices')
				->options(arr::bool())
				->default(Settings::get('phone_invoices_enabled'));

		// e-mail
		$form_modules['email'] = $group_modules->radio('email_enabled')
				->label('E-mail')
				->options(arr::bool())
				->default(Settings::get('email_enabled'));

		// SMS
		$form_modules['sms'] = $group_modules->radio('sms_enabled')
				->label('SMS')
				->options(arr::bool())
				->default(Settings::get('sms_enabled'));

		// Network
		$form_modules['networks'] = $group_modules->radio('networks_enabled')
				->label('Networks')
				->options(arr::bool())
				->default(Settings::get('networks_enabled'));

		// API
		$form_modules['api'] = $group_modules->radio('api_enabled')
				->label('API')
				->options(arr::bool())
				->default(Settings::get('api_enabled'));

		// SNMP
		$form_modules['snmp'] = $group_modules->radio('snmp_enabled')
				->label('SNMP')
				->options(arr::bool())
				->default(Settings::get('snmp_enabled'));

		// CGI
		$form_modules['cgi'] = $group_modules->radio('cgi_enabled')
				->label('CGI scripts')
				->options(arr::bool())
				->default(Settings::get('cgi_enabled'));

		// QoS
		$form_modules['qos'] = $group_modules->radio('qos_enabled')
				->label('QoS')
				->options(arr::bool())
				->default(Settings::get('qos_enabled'));

		// Mobile App
		$form_modules['mobile_app'] = $group_modules->radio('mobile_app')
				->label('Mobile app')
				->options(arr::bool())
				->default(Settings::get('mobile_app'));

		// Monitoring
		$form_modules['monitoring'] = $group_modules->radio('monitoring_enabled')
				->label('Monitoring')
				->options(arr::bool())
				->default(Settings::get('monitoring_enabled'));

		// Redirection
		$form_modules['redirection'] = $group_modules->radio('redirection_enabled')
				->label('Redirection')
				->options(arr::bool())
				->default(Settings::get('redirection_enabled'));

		// Notification
		$form_modules['notification'] = $group_modules->radio('notification_enabled')
				->label('Notifications')
				->options(arr::bool())
				->default(Settings::get('notification_enabled'));

		// vtiger CRM integration
		$form_modules['vtiger'] = $group_modules->radio('vtiger_integration')
				->label('Vtiger integration')
				->options(arr::bool())
				->default(Settings::get('vtiger_integration'));
		
		// add info about modules dependencies
		foreach ($form_modules as $module => $item)
		{
			// module have at least one dependency
			if (count(self::$modules[$module]['dependencies']))
			{
				$form_modules[$module]->additional_info(
					__('Require module') . ': <b>' . 
					implode(', ', array_map(
						'__', self::$modules[$module]['dependencies'])
					) . '</b>'
				);

				if (Request::accepts_json())
				{
					$form_modules[$module]->additional_info_while_disabled(TRUE);
				}

				// views/js/settings_system.php disables a module while
				// anything it requires is off - all of them have to be on
				// (JS-16). A disabled field is not posted, so the setting
				// keeps the value it had, same as in the old view.
				$conditions = array();

				foreach (self::$modules[$module]['dependencies'] as $dependency)
				{
					$conditions[] = array
					(
						'field' => self::$modules[$dependency]['name'],
						'equals' => 1
					);
				}

				$form_modules[$module]->enabled_if(count($conditions) == 1
						? $conditions[0]
						: array('all' => $conditions));
			}
		}

		$group_module_settings = $this->form->group('Module settings');

		$timeout = Settings::get('module_status_timeout');

		$group_module_settings->input('module_status_timeout')
				->rules('required|valid_numeric')
				->class('increase_decrease_buttons')
				->value($timeout)
				->style('width:30px')
				->help('Time threshold in minutes, before module is shown as inactive');

		$group_url_settings = $this->form->group(__('URL settings') . ' ' . help::hint('url_settings'));

		$group_url_settings->dropdown('protocol')
				->rules('required|length[3,100]')
				->options(array
				(
					'http' => 'http',
					'https' => 'https'
				))->selected(url::protocol());

		$group_url_settings->input('domain')
				->rules('required|length[3,100]')
				->callback(array($this, 'valid_domain'))
				->value(url::domain());

		$group_url_settings->input('suffix')
				->rules('required')
				->callback(array($this, 'valid_suffix'))
				->value(url::suffix());

		$group_address_points = $this->form->group(__('Address points'));

		$group_address_points->checkbox('cuzk_whisper_enabled')
				->label('Enable CUZK whisper')
				->value(1)
				->checked(Settings::get('cuzk_whisper_enabled'));


		$selected_countries = ORM::factory('country')->select('id')->where('enabled', 1)->find_all()->as_array();

		$group_address_points->dropdown('enabled_countries[]')
					->label('Enabled countries')
					->options($countries)
					->selected($selected_countries)
					->multiple('multiple')
					->size(10);

		$group_address_points->input('ruian_url')
					->label('Ruian server URL')
					->value(Settings::get('ruian_url'));

		$group_address_points->input('cuzk_whisper_url')
					->label('CUZK whisper server URL')
					->value(Settings::get('cuzk_whisper_url'));


		$group_address_points->input('mapycz_token')
				->label('MapyCZ API token')
				->value(Settings::get('mapycz_token'));

		$group_address_points->input('mapycz_token')
				->label('MapyCZ API token')
				->value(Settings::get('mapycz_token'));

		// load .htaccess sample file
		if (($htaccessFile = @file('.htaccess-sample')) != FALSE)
		{
			foreach ($htaccessFile as $line_num => $line)
			{
				// find line with RewriteBase
				if (preg_match("/^RewriteBase (.+)/", $line, $matches))
				{
					// and set there our suffix (subdirectory)
					$htaccessFile[$line_num] = preg_replace(
							"/^(RewriteBase )(.+)/",
							'${1}' . url::suffix(), $line
					);
				}
			}

			// write textarea with content of .htaccess sample file
			if (!is_writable('.') && !file_exists('.htaccess'))
			{
				$textarea = '';
				
				foreach ($htaccessFile as $line)
				{
					$textarea .= htmlentities($line);
				}
				
				$help = __('It\'s not possible to write your htacess file for clean URLS.');
				$help .= ' ' . __('You must create it manually and paste the following text into it.');

				$group_address_points->textarea('htaccess')
						->label('Content of file htaccess')
						->value($textarea)
						->help($help);
			}
		}
		
		$this->form->submit('Save');

		// form validate
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();

			$issaved = TRUE;
			$message = '';
			
			$issaved = $issaved && ORM::factory('country')->enable_countries($form_data['enabled_countries']);
			
			unset($form_data['enabled_countries']);
			
			// write suffix to .htaccess
			if (!file_exists('.htaccess'))
			{
				$htaccess = '.htaccess-sample';
			}
			else
			{
				$htaccess = '.htaccess';
			}
			
			if (is_writable('.') || (file_exists('.htaccess') && is_writable('.htaccess')))
			{
				// load .htaccess file
				$htaccessFile = @file($htaccess);

				if ($htaccessFile)
				{
					$upload_max_filesize_changed = FALSE;
					$post_max_size_changed = FALSE;

					$max_filesize = $form_data['upload_max_filesize'];

					if (network::str2bytes($max_filesize) < 1024*1024)	// If less than 1M, set to 1M
					{
						$max_filesize = network::speed(1024*1024);
					}

					// do not save to DB, it's useless
					unset($form_data['upload_max_filesize']);

					foreach ($htaccessFile as $line_num => $line)
					{
						// find line with RewriteBase
						if (preg_match("/^RewriteBase (.+)/", $line))
						{
							// and set there our suffix (subdirectory)
							$htaccessFile[$line_num] = preg_replace(
									"/^(RewriteBase )(.+)/", 
									'${1}/'.text::trim($form_data['suffix'], " /").'/', $line
							);
						}
						else if (preg_match("/^php_value upload_max_filesize (.+)/", $line))
						{
							$htaccessFile[$line_num] = preg_replace(
									"/^(php_value upload_max_filesize )(.+)/", 
									'${1}'.$max_filesize, $line
							);
							$upload_max_filesize_changed = TRUE;
						}
						else if (preg_match("/^php_value post_max_size (.+)/", $line))
						{
							$htaccessFile[$line_num] = preg_replace(
									"/^(php_value post_max_size )(.+)/", 
									'${1}'.$max_filesize, $line
							);
							$post_max_size_changed = TRUE;
						}
					}

					if (!$upload_max_filesize_changed)
					{
						$htaccessFile[] = "\nphp_value upload_max_filesize ".$max_filesize."\n";
					}
					
					if (!$post_max_size_changed)
					{
						$htaccessFile[] = "\nphp_value post_max_size ".$max_filesize."\n";
					}
					
					$handle = @fopen('.htaccess', 'w');

					if ($handle)
					{
						foreach($htaccessFile as $line)
						{
							@fwrite($handle, $line);
						}

						@fclose($handle);
					}
					else
					{
						$issaved = FALSE;
						$message = __('Cannot open %s for writing', '.htaccess');
					
						// if not saved to htaccess do not save to database
						unset($form_data['suffix']);
					}
				}
				else
				{
					$issaved = FALSE;
					$message = __('Failed to read from %s', '.htaccess');
					
					// if not saved to htaccess do not save to database
					unset($form_data['suffix']);
				}
			}
			else
			{
				$issaved = FALSE;
				$message = __('File %s does not exists and cannot be created', '.htaccess');

				// if not saved to htaccess do not save to database
				unset($form_data['suffix']);
			}
			
			foreach ($form_data as $name => $value)
			{
				if ($name == 'module_status_timeout')
				{
					$value = max($value, 1);
				}
				else if ($name == 'security_password_length')
				{
					$value = min(50, max(1, $value)); // <1..50>
				}

				$issaved = $issaved && Settings::set($name, $value);
			}
			
			foreach (self::$modules as $module => $module_info)
			{
				foreach ($module_info['dependencies'] as $dependency)
				{
					if (self::isModuleEnabled($module) && !self::isModuleEnabled($dependency))
					{
						status::error(__('Cannot enable module %s, enabled module %s is required.', array($module, $dependency)));
						self::disableModule($module);
						break;
					}
				}
			}
			
			if ($issaved)
			// if all action were succesfull
			{
				status::success(
						__('System variables have been successfully updated.').
						'<br />' . $message, FALSE
				);
			}
			else
			// if not
			{
				status::error(
						__('System variables havent been updated.').
						'<br />' . $message, NULL, FALSE
				);
			}

			$this->redirect_json_aware('settings/system');
		}

		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('System');
		$view->content = new View('settings/main');
		$view->content->current = 'system';
		$view->content->content = $this->form->html();
		$view->content->form = $this->form;
		$view->content->headline = __('System');

		$view->render(TRUE);
	}
	
	/**
	 * Settings of users variables
	 * 
	 * @author Michal Kliment
	 */
	public function users()
	{
		// access control
		if (!$this->acl_check_edit('Settings_Controller', 'users_settings'))
			Controller::error(ACCESS);

		// creating of new forge
		$this->form = new Forge();
		
		$group_members = $this->form->group('Members');

		$group_members->checkbox('former_member_auto_device_remove')
				->label('Enable automatical deletion of devices of former members')
				->checked(Settings::get('former_member_auto_device_remove'));

		$group_members->input('former_member_auto_device_remove_delay')
				->label('Delay of deletion of devices of former members (months)')
				->rules('valid_digit')
				->class('increase_decrease_buttons')
				->style('width:35px')
				->help(help::hint('former_member_auto_device_remove_delay'))
				->visible_if(array(
						'field' => 'former_member_auto_device_remove',
						'equals' => 1
				))
				->value(Settings::get('former_member_auto_device_remove_delay'));

        $group_members->checkbox('user_phone_duplicities_enabled')
                ->label('Enable multiple users to have assigned same phone contact')
				->checked(Settings::get('user_phone_duplicities_enabled'));

        $group_members->checkbox('user_email_duplicities_enabled')
                ->label('Enable multiple users to have assigned same e-mail contact')
				->checked(Settings::get('user_email_duplicities_enabled'));

		$group_members->checkbox('member_sequence_numbers_enabled')
                ->label('Enable order numbers of members')
				->checked(Settings::get('member_sequence_numbers_enabled'));

		$group_members_date_of_born = $this->form->group('Members - date of born');

		$group_members_date_of_born->checkbox('users_birthday_empty_enabled')
			->label('Users birthday can be empty')
			->checked(Settings::get('users_birthday_empty_enabled'));

		$group_members_date_of_born->input('members_age_min_limit')
			->label('Minimum age of main user')
			->rules('valid_digit')
			->class('increase_decrease_buttons')
			->style('width:30px')
			->visible_if(array(
					'field' => 'users_birthday_empty_enabled',
					'equals' => 1
			))
			->value(Settings::get('members_age_min_limit'));

		$group_security = $this->form->group('Security');

		$group_security->input('security_password_length')
				->label('Minimal password length')
				->rules('required|valid_digit')
				->class('increase_decrease_buttons')
				->style('width:30px')
				->value(Settings::get('security_password_length'));

		$pass_levels = array
		(
			1 => __('very weak'),
			2 => __('weak'),
			3 => __('good'),
			4 => __('strong'),
		);

		$group_security->dropdown('security_password_level')
				->options($pass_levels)
				->label('Minimal password level')
				->rules('required')
				->selected(Settings::get('security_password_level'));


		if (Settings::get('membership_interrupt_enabled'))
		{
			$group_membership_interrupt = $this->form->group('Membership interrupt');

			$group_membership_interrupt->input('membership_interrupt_minimum')
					->label('Minimum membership interrupt period (months)')
					->rules('valid_digit')
					->class('increase_decrease_buttons')
					->style('width:35px')
					->value(Settings::get('membership_interrupt_minimum'));

			$group_membership_interrupt->input('membership_interrupt_maximum')
					->label('Maximum membership interrupt period (months)')
					->rules('valid_digit')
					->class('increase_decrease_buttons')
					->style('width:35px')
					->value(Settings::get('membership_interrupt_maximum'));
		}

		if (Settings::get('self_registration'))
		{
			$group_applicant_for_membership = $this->form->group('Applicant for membership');

			$group_applicant_for_membership->checkbox('self_registration_enable_approval_without_registration')
					->label('Enable approval of membership without submited registration')
					->checked(Settings::get('self_registration_enable_approval_without_registration'));

			if (Settings::get('finance_enabled'))
			{
				$group_applicant_for_membership->checkbox('self_registration_enable_additional_payment')
						->label('Enable additional member fee during the approval of membership')
						->checked(Settings::get('self_registration_enable_additional_payment'));
			}

			$group_registration_form = $this->form->group('Registration form');

			$group_registration_form->checkbox('self_registration_applicant_email_not_required')
					->label('Applicant e-mail is not required')
					->checked(Settings::get('self_registration_applicant_email_not_required'));

			$group_registration_form->html_textarea('registration_form_info')
					->label('Info')
					->rows(5)
					->cols(100)
					->value(Settings::get('registration_form_info'));
		}

		$group_export_of_registration = $this->form->group('Export of registration');

		if (Settings::get('finance_enabled'))
		{
			$bank_account = new Bank_account_Model();
			$concat = "CONCAT(account_nr, '/', bank_nr, IF(name IS NULL, '', CONCAT(' - ', name)))";

			$group_export_of_registration->dropdown('export_header_bank_account')
					->label('Bank account')
					->options($bank_account->where('member_id', Member_Model::ASSOCIATION)->select_list('id', $concat))
					->selected(Settings::get('export_header_bank_account'))
					->rules('required');
		}

		// directory is writable
		if (is_writable('upload'))
		{
			$additional_info = '';
			$logo = Settings::get('registration_logo');
			$document = Settings::get('registration_document');

			if (file_exists($logo))
			{
				$additional_info = '<img src="'. url_lang::base().'export/logo" style="margin-left:10%;height:50px;vertical-align:middle"/>';
			}

			$group_export_of_registration->upload('registration_logo')
					->label('Logo')
					->rules('allow[jpg]')
					->new_name('registration_logo.jpg')
					->help(help::hint('registration_logo'))
					->additional_info($additional_info);

			if (file_exists($document))
			{
				$additional_info = '<img src="'. url::base().'media/images/icons/activate.png" style="margin-left:10%;vertical-align:middle"/>';
			}
			else
			{
				$additional_info = '';
			}

			$group_export_of_registration->upload('registration_document')
					->label('Attached document')
					->rules('allow[pdf]')
					->new_name('registration_document.pdf')
					->help(help::hint('registration_document'))
					->additional_info($additional_info);
		}

		$group_export_of_registration->html_textarea('registration_info')
				->label('Info')
				->rows(5)
				->cols(100)
				->value(Settings::get('registration_info'));

		$group_export_of_registration->html_textarea('registration_license')
				->label('License')
				->rows(5)
				->cols(100)
				->value(Settings::get('registration_license'));

		$this->form->submit('Save');

		// form validate
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array(FALSE);
			// HTML from WYSIWYG editor (XSS)
			foreach (array('registration_form_info', 'registration_info', 'registration_license') as $html_field)
			{
				if (isset($form_data[$html_field]))
				{
					$form_data[$html_field] = html::purify($form_data[$html_field]);
				}
			}

			$issaved = true;

			foreach ($form_data as $name => $value)
			{
				if ((is_a($group_export_of_registration->$name, "Form_Upload") && $value !== '') ||
					!is_a($group_export_of_registration->$name, "Form_Upload")
					)
				{
					$issaved = $issaved && Settings::set($name, $value);
				}
			}

			if ($issaved)
			// if all action were succesfull
			{
				status::success('System variables have been successfully updated.');
			}
			else
			// if not
			{
				status::error('System variables havent been successfully updated.');
			}

			$this->redirect_json_aware('settings/users');
		}

		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('Users');
		$view->content = new View('settings/main');
		$view->content->current = 'users';
		$view->content->content = $this->form->html();
		$view->content->form = $this->form;
		$view->content->headline = __('Users');
		
		// directory is not writable
		if (!is_writable('upload'))
		{
			$view->content->warning = __(
					'Directory "upload" is not writable, change access ' .
					'rights to be able upload your own logo.'
			);
		}
		
		$view->render(TRUE);
	}
	
	/**
	 * Settings of finance variables
	 * 
	 * @author Ondrej Fibich
	 */
	public function finance()
	{
		// access control
		if (!module::e('finance') ||
			!$this->acl_check_edit('Settings_Controller', 'finance_settings'))
			Controller::error(ACCESS);

		// creating of new forge
		$this->form = new Forge();
		
		$group_finance_settings = $this->form->group('Finance settings');

		$group_finance_settings->input('currency')
				->rules('length[3,40]|required')
				->value(Settings::get('currency'));

		$group_automatic_actions = $this->form->group('Automatic actions');

		$deduct_day = Settings::get('deduct_day');

		$group_automatic_actions->checkbox('deduct_fees_automatically_enabled')
				->value('1')
				->checked(Settings::get('deduct_fees_automatically_enabled'))
				->label(__('Deduct fees automatically') . ' ' .
						help::hint('deduct_fees_automatically_enabled', $deduct_day));

		$group_variable_symbol_settings = $this->form->group('Variable symbol settings');

		$group_variable_symbol_settings->dropdown('variable_key_generator_id')
				->options(array(NULL => '') + Variable_Key_Generator::get_drivers_for_dropdown())
				->label('Algorithm for generation of variable symbols')
				->selected(Variable_Key_Generator::get_active_driver())
				->style('width:200px');

		$this->form->submit('Save');

		// form validate
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array(FALSE);

			$issaved = true;

			foreach ($form_data as $name => $value)
			{
				$issaved = $issaved && Settings::set($name, $value);
			}
			
			if ($issaved)
			// if all action were succesfull
			{
				status::success('System variables have been successfully updated.');
			}
			else
			// if not
			{
				status::error('System variables havent been successfully updated.');
			}

			$this->redirect_json_aware('settings/finance');
		}

		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('Finance');
		$view->content = new View('settings/main');
		$view->content->current = 'finance';
		$view->content->content = $this->form->html();
		$view->content->form = $this->form;
		$view->content->headline = __('Finance');
		
		$view->render(TRUE);
	}
	
	/**
	 * Settings for QoS 
	 */
	public function qos()
	{
		// access control
		if (!module::e('qos') ||
			!$this->acl_check_edit('Settings_Controller', 'qos_settings'))
			Controller::error(ACCESS);
		
		// creating of new forge
		$this->form = new Forge('settings/qos');
		
		$group_variables_for_qos = $this->form->group('Variables for QoS');

		if (Settings::get('ulogd_enabled'))
		{
			$group_variables_for_qos->input('qos_active_speed')
				->label(__('Speed for active members') . ': '.help::hint('qos_active_speed'))
				->rules('valid_speed_size')
				->value(Settings::get('qos_active_speed'));
		}

		$group_variables_for_qos->input('qos_high_priority_speed')
				->rules('valid_speed_size')
				->label(__('Speed for high priority IP addresses') . ': '.help::hint('qos_high_priority_speed'))
				->value(Settings::get('qos_high_priority_speed'));

		$group_variables_for_qos->textarea('qos_high_priority_ip_addresses')
				->rules('valid_ip_address')
				->label(__('High priority IP addresses'). ': '.help::hint('qos_high_priority_ip_addresses'))
				->value(text::str_replace(",","\n",Settings::get('qos_high_priority_ip_addresses')));

		$speed_groups = array
		(
			NULL => '---- ' . __('Select speed group') . ' -----'
		) + ORM::factory('speed_group')->tree_select_list();

		$group_variables_for_qos->dropdown('default_speed_group')
				->options($speed_groups)
				->selected(Settings::get('default_speed_group'))
				->label('Default speed group');

		$speed_classes = array
		(
			NULL => '---- ' . __('Select class') . ' -----'
		) + ORM::factory('speed_class')->select_list();

		$group_variables_for_qos->dropdown('default_regular_member_speed_class')
				->options($speed_classes)
				->selected(Settings::get('default_regular_member_speed_class'))
				->label('Default speed class for regular members');

		if (Settings::get('self_registration'))
		{
				$group_variables_for_qos->dropdown('default_applicant_speed_class')
						->options($speed_classes)
						->selected(Settings::get('default_applicant_speed_class'))
						->label('Default speed class for applicants');
		}

		$this->form->submit('Save');

		// form validate
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();
			
			// transform lines to one line
			$form_data["qos_high_priority_ip_addresses"] = implode(
				",",
				array_map("long2ip",
					arr::sort(
						array_map("ip2long",
							array_unique(
								explode(
									",",
									text::str_replace(
										"\n",
										",",
										$form_data["qos_high_priority_ip_addresses"]
									)
								)
							)
						)
					)
				)
			);

			$issaved = true;

			foreach ($form_data as $name => $value)
			{	
				$issaved = $issaved && Settings::set($name, $value);
			}
			
			if ($issaved)
			// if all action were succesfull
			{
				status::success('QoS variables have been successfully updated.');
			}
			else
			// if not
			{
				status::error('QoS variables havent been successfully updated.');
			}

			$this->redirect_json_aware('settings/qos');
		}

		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('QoS');
		$view->content = new View('settings/main');
		$view->content->current = 'qos';
		$view->content->content = $this->form->html();
		$view->content->form = $this->form;
		$view->content->headline = __('QoS');
		$view->content->description = module::get_state('qos', TRUE);
		
		$view->render(TRUE);
	}

	/**
	 * Settings of email variables
	 * 
	 * @author Michal Kliment
	 */
	public function email()
	{
		// access control
		if (!module::e('email') ||
			!$this->acl_check_edit('Settings_Controller', 'email_settings'))
		{
			Controller::error(ACCESS);
		}

		// creating of new forge
		$this->form = new Forge('settings/email');

		$group_email_settings = $this->form->group('E-mail settings');

		$group_email_settings->input('email_default_email')
				->label('Default e-mail')
				->rules('length[3,100]|valid_email')
				->value(Settings::get('email_default_email'));

		$group_email_variables = $this->form->group('E-mail variables');

		$group_email_variables->dropdown('email_driver')
				->label('Driver')
				->options(array
				(
					// 'native'	=> __('Native'),
					'smtp'		=> __('SMTP'),
					// 'sendmail'	=> __('Sendmail')
				))->selected(Settings::get('email_driver'));

		// views/js/settings_email.php disables the five below whenever the
		// driver is not SMTP - which is also what their help text says. A
		// disabled field is not posted, so the setting keeps the value it
		// had, same as in the old view.
		$smtp_only = array('field' => 'email_driver', 'equals' => 'smtp');

		$group_email_variables->input('email_hostname')
				->label('Hostname')
				->value(Settings::get('email_hostname'))
				->enabled_if($smtp_only)
				->help(__('For SMTP settings only.'));

		$group_email_variables->input('email_port')
				->label('Port')
				->rules('valid_numeric')
				->value(Settings::get('email_port'))
				->enabled_if($smtp_only)
				->help(__('For SMTP settings only.'));

		$group_email_variables->dropdown('email_encryption')
				->label('Connection encryption')
				->options(array
				(
					'none'	=> __('none'),
					'tsl'	=> __('TLS'),
					'ssl'	=> __('SSL')
				))->selected(Settings::get('email_encryption'))
				->enabled_if($smtp_only)
				->help(__('For SMTP settings only.'));

		$group_email_variables->input('email_username')
				->label('User name')
				->value(Settings::get('email_username'))
				->enabled_if($smtp_only)
				->help(__('For SMTP settings only.'));

		$group_email_variables->input('email_password')
				->label('Password')
				->value(Settings::get('email_password'))
				->enabled_if($smtp_only)
				->help(__('For SMTP settings only.'));

		$group_imap_settings = $this->form->group('IMAP settings');

		$group_imap_settings->checkbox('imap_enabled')
					->label('Enabled')
					->checked(Settings::get('imap_enabled'));

		$group_imap_settings->input('imap_email')
					->label('E-mail')
					->value(Settings::get('imap_email'));

		$group_imap_settings->input('imap_password')
					->label("Password")
					->value(Settings::get('imap_password'));

		$group_imap_settings->input('imap_server')
					->label("Server address")
					->value(Settings::get('imap_server'));

		$group_imap_settings->checkbox('imap_reply_enabled')
					->label('Enable reply on incoming emails')
					->checked(Settings::get('imap_reply_enabled'));

		$group_imap_settings->input('imap_reply_smtp_server')
					->label('SMTP server')
					->value(Settings::get('imap_reply_smtp_server'));

		$group_imap_settings->input('imap_reply_smtp_port')
					->label('Port')
					->value(Settings::get('imap_reply_smtp_port'));

		$group_imap_settings->dropdown('imap_reply_smtp_encryption')
					->label('Connection encryption')
					->options(array
					(
						'none'	=> __('none'),
						'tsl'	=> __('TSL'),
						'ssl'	=> __('SSL')
					))->selected(Settings::get('imap_reply_smtp_encryption'))
					->help(__('For SMTP settings only.'));

		$this->form->submit('Save');

		// form validate
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array(FALSE);

			$issaved = true;

			foreach ($form_data as $name => $value)
			{
				$issaved = $issaved && Settings::set($name, $value);
			}

			// Check validity
			if(Settings::get('imap_enabled'))
			{
				// Check connection
				try
				{
					$imap = new imap();
					$imap->open(TRUE);
				}
				catch(Exception $e)
				{
					status::error(__("Cannot establish IMAP connection."), $e);
					Settings::set('imap_enabled', 0);
				}
			}
			
			if ($issaved)
			// if all action were succesfull
			{
				status::success('E-mail variables have been successfully updated.');
			}
			else
			// if not
			{
				status::error('E-mail variables havent been successfully updated.');
			}

			$this->redirect_json_aware('settings/email');
		}

		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('E-mail');
		$view->content = new View('settings/main');
		$view->content->current = 'email';
		$view->content->content = $this->form->html();
		$view->content->form = $this->form;
		$view->content->headline = __('E-mail');
		
		if (!empty($message))
			$view->content->message = $message;
		
		$view->render(TRUE);
	}

	/**
	 * Approval settings
	 */
	public function approval()
	{
		// access control
		if (!module::e('approval') ||
			!$this->acl_check_edit('Settings_Controller', 'approval_settings'))
			Controller::error(ACCESS);

		$approval_templates = ORM::factory('approval_template')->select_list('id', 'name');
		
		$arr_approval_templates = array
		(
			NULL => '----- ' . __('Select approval template') . ' -----'
		) + $approval_templates;

		// creating of new forge
		$this->form = new Forge('settings/approval');
		
		if (Settings::get('works_enabled'))
		{
		    $group_work = $this->form->group('Work');

		    $group_work->dropdown('default_work_approval_template')
				    ->label('Default approval template')
				    ->options($arr_approval_templates)
				    ->selected(Settings::get('default_work_approval_template'))
				    ->rules('required');

		    $group_work_report = $this->form->group('Work report');

		    $group_work_report->dropdown('default_work_report_approval_template')
				    ->label('Default approval template')
				    ->options($arr_approval_templates)
				    ->selected(Settings::get('default_work_report_approval_template'))
				    ->rules('required');
		}

		$group_request = $this->form->group('Request');

		$group_request->dropdown('default_request_approval_template')
				->label('Default approval template for "proposals to association"')
				->options($arr_approval_templates)
				->selected(Settings::get('default_request_approval_template'))
				->rules('required');

		$group_request->dropdown('default_request_support_approval_template')
				->label('Default approval template for "support requests"')
				->options($arr_approval_templates)
				->selected(Settings::get('default_request_support_approval_template'))
				->rules('required');


		$this->form->submit('Save');

		if ($this->form->validate())
		{
			$form_data = $this->form->as_array(FALSE);
			$issaved = true;
			
			foreach ($form_data as $name => $value)
			{
				$issaved = $issaved && Settings::set($name, $value);
			}
			
			if ($issaved)
			{
				status::success('System variables have been successfully updated.');
			}
			else
			{
				status::error('System variables havent been successfully updated.');
			}

			$this->redirect_json_aware('settings/approval');
		}

		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('Approval');
		$view->content = new View('settings/main');
		$view->content->current = 'approval';
		$view->content->headline = __('Approval');
		$view->content->link_back = $this->links;
		$view->content->content = $this->form->html();
		$view->content->form = $this->form;
		$view->render(TRUE);
	}
	
	/**
	 * Networks settings
	 */
	public function networks()
	{
		// access control
		if (!module::e('networks') ||
			!$this->acl_check_edit('Settings_Controller', 'networks_settings'))
			Controller::error(ACCESS);

		// creating of new forge
		$this->form = new Forge();
		
		$group_network_settings = $this->form->group('Network settings');

		$group_network_settings->textarea('address_ranges')
				->help('address_ranges')
				->rules('valid_address_ranges')
				->value(text::str_replace(",","\n", Settings::get('address_ranges')))
				->class('autosize');

		$group_network_settings->textarea('dns_servers')
				->help('dns_servers')
				->rules('valid_ip_address')
				->value(text::str_replace(",","\n", Settings::get('dns_servers')))
				->class('autosize');

		$group_network_settings->input('dhcp_server_reload_timeout')
				->label('DHCP server maximal timeout')
				->rules('required|valid_numeric')
				->class('increase_decrease_buttons')
				->value(Settings::get('dhcp_server_reload_timeout'))
				->style('width:50px')
				->help('dhcp_server_reload_timeout');

		$group_network_settings->input('dns_server_reload_timeout')
				->label('DNS server maximal timeout')
				->rules('required|valid_numeric')
				->class('increase_decrease_buttons')
				->value(Settings::get('dns_server_reload_timeout'))
				->style('width:50px')
				->help('dns_server_reload_timeout');

		if (Settings::get('connection_request_enable'))
		{
			$group_connection_requests = $this->form->group('Connection requests');

			// enum types for device
			$enum_type_model = new Enum_type_Model();
			$types = $enum_type_model->get_values(Enum_type_Model::DEVICE_TYPE_ID);

			$allowed_types = explode(':', Settings::get('connection_request_device_types'));
			$default_types = $types;

			// throw away unallowed types
			if (Settings::get('connection_request_device_types'))
			{
				foreach ($default_types as $key => $val)
				{
					if (array_search($key, $allowed_types) === FALSE)
					{
						unset($default_types[$key]);
					}
				}
			}

			$default_types[NULL] = '--- ' . __('Select type') . ' ---';
			asort($default_types);

			$group_connection_requests->dropdown('connection_request_device_default_type')
					->label('Default device type')
					->options($default_types)
					->selected(Settings::get('connection_request_device_default_type'))
					->style('width:200px');

			$group_connection_requests->dropdown('connection_request_device_types[]')
					->label('Allowed device types')
					->options($types)
					->selected($allowed_types)
					->multiple('multiple')
					->size(10);

			$group_connection_requests->html_textarea('connection_request_info')
					->label('Add form information')
					->help(help::hint('connection_request_info_form'))
					->rows(5)
					->cols(100)
					->value(Settings::get('connection_request_info'));
		}

		$group_other_settings = $this->form->group('Other settings');

		$group_other_settings->checkbox('device_add_auto_link_enabled')
				->label('Enable automatic loading of "connected to" field during adding of device')
				->checked(Settings::get('device_add_auto_link_enabled'));

		// CGI scripts
		if (module::e('cgi'))
		{
			$group_cgi_scripts = $this->form->group('CGI scripts');

			$group_cgi_scripts->input('cgi_arp_url')
				->label('URL for ARP table')
				->value(Settings::get('cgi_arp_url'))
				->style('width: 400px');
		}

		// EON API
		$group_eon_api = $this->form->group('EON API');

		$group_eon_api->input('eon_url')
			->label('URL')
			->value(Settings::get('eon_url'));
		$group_eon_api->input('eon_token')
			->label('Token')
			->value(Settings::get('eon_token'));

		// Google maps
		$group_google_maps = $this->form->group('Google maps');

		$group_google_maps->input('google_maps_token')
			->label('Access token')
			->value(Settings::get('google_maps_token'));

		$group_google_maps->input('google_maps_center')
			->label('Default center')
			->help(help::hint('google_maps_center'))
			->value(Settings::get('google_maps_center'));

		// Config autobackup
		$autobackup = new Device_autobackup();

		if(!$autobackup->is_connected())
		{
			status::error('Cannot connect to autobackup server.');
			Settings::set('device_autobackup_enabled', 0);
		}

		$group_devices_autobackup = $this->form->group('Devices autobackup');

		$group_devices_autobackup->checkbox('device_autobackup_enabled')
			->label('Enable device autobackup')
			->checked(Settings::get('device_autobackup_enabled'));

		$group_devices_autobackup->input('device_autobackup_address')
			->label('Server address')
			->value(Settings::get('device_autobackup_address'));

		$group_devices_autobackup->input('device_autobackup_username')
			->label('Username')
			->value(Settings::get('device_autobackup_username'));

		$group_devices_autobackup->input('device_autobackup_password')
			->label('Password')
			->value(Settings::get('device_autobackup_password'));

		if(Settings::get('device_autobackup_enabled'))
		{
			try
			{
				// All device templates
				$arr_device_templates = array
				(
					NULL => '----- '.__('Select template').' -----'
				) + ORM::factory('device_template')->select_list();

				// Set autobackup types
				$autobackup_types = $autobackup->get_types();

				foreach($autobackup_types as $t)
				{
					$group_devices_autobackup->dropdown('type_' . $t->type . '[]')
						->label(__('Type') . " $t->type")
						->options($arr_device_templates)
						->multiple('multiple')
						->selected(ORM::factory('device_template')->where('autobackup_type', $t->type)->select_list('name', 'id'))
						->size(10)
						->help($t->hint);
				}

				$group_devices_autobackup->checkbox('autobackup_existing')
						->label('Update settings on existing devices.');
			}
			catch(Exception $e)
			{
				status::error("Cannot get server data.", $e);
			}
		}

		$this->form->submit('Save');

		if ($this->form->validate())
		{
			$form_data = $this->form->as_array(FALSE);
			// HTML from WYSIWYG editor (XSS)
			foreach (array('connection_request_info') as $html_field)
			{
				if (isset($form_data[$html_field]))
				{
					$form_data[$html_field] = html::purify($form_data[$html_field]);
				}
			}
			$issaved = true;
			$saved_templates = [];

			if(Settings::get('device_autobackup_enabled') && $form_data['device_autobackup_enabled'])
			{
				// Clear templates
				$device_temp_model = new Device_template_Model();
				$device_temp_model->clear_all_backup_types();
			}

			foreach ($form_data as $name => $value)
			{
				if ($name == 'address_ranges')
				{
					$value = text::str_replace("\n", ",", $value);
				}
				if($name == 'google_maps_center' && $value)
				{
					$vals = explode(';', $value);

					if(count($vals) < 2 || !$vals[0] || !$vals[1])
					{
						$group_google_maps->google_maps_center->add_error('required', __('Invalid GPS coordinates format.'));
						$issaved = false;
						break;
					}
				}
				else if ($name == 'connection_request_device_types')
				{
					$value = empty($value) ? '' : implode(':', $value);
				}
				else if ($name == 'dns_servers')
				{
					$old_value = Settings::get('dns_servers');
					// expire DHCP? (#472)
					if (text::trim($value) != text::trim($old_value))
					{
						ORM::factory('subnet')->set_expired_all_subnets();
					}
				}
				else if(substr($name, 0, 5) == 'type_')
				{
					if(!is_array($value))
					{
						continue;
					}

					$type = substr($name, 5);

					// Check, if multiple templates doesnt have the same type 
					foreach($value as $val)
					{
						try
						{
							$template = new Device_template_Model($val);

							if(!$template->id)
							{
								continue;
							}

							if(!array_key_exists($type, $saved_templates))
							{
								$saved_templates[$type] = [];
							}

							$saved_templates[$type][] = $val;

							$template->autobackup_type = $type;
							$template->save_throwable();
						}
						catch(Exception $e)
						{
							status::error('Cannot save system variables.', $e);
							$issaved = false;
							break;
						}
					}
					continue;
				}
				else if($name == 'autobackup_existing')
				{
					if(!$value)
					{
						continue;
					}

					// First, set NULL on all device autobackup
					$device_model = new Device_Model();
					$device_model->delete_all_autobackup_types();

					foreach($saved_templates as $type => $templates)
					{
						foreach($templates as $id)
						{
							$template = new Device_template_Model($id);
							$temp_name = "$template->name%";

							$devices = $device_model->get_by_template_name($temp_name);

							foreach($devices as $d)
							{
								$d = new Device_Model($d->id);

								// Check, if is not already filled
								if(!$d->id || $d->autobackup_type && $d->trade_name !== $template->name)
								{
									continue;
								}

								try
								{
									$template->transaction_start();
									$d->autobackup_type = $template->autobackup_type;
									$d->save_throwable();

									// Save config on remote server
									$autobackup->add_device($d);
									$template->transaction_commit();
								}
								catch(Exception $e)
								{
									$template->transaction_rollback();
									status::error('Some device settings could not be saved on remote server.', $e);
									$this->redirect_json_aware('settings/networks');
								}
							}
						}
					}
					continue;
				}
				
				$issaved = $issaved && Settings::set($name, $value);
			}
			
			if ($issaved)
			{
				status::success('System variables have been successfully updated.');
				$this->redirect_json_aware('settings/networks');
			}
			else
			{
				status::error('System variables havent been successfully updated.');
			}
		}

		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('Networks');
		$view->content = new View('settings/main');
		$view->content->current = 'networks';
		$view->content->headline = __('Networks');
		$view->content->link_back = $this->links;
		$view->content->content = $this->form->html();
		$view->content->form = $this->form;
		$view->render(TRUE);
	}

	/**
	 * SMS settings
	 */
	public function sms()
	{
		// access control
		if (!module::e('sms') || 
			!$this->acl_check_edit(get_class($this), 'sms_settings'))
		{
			Controller::error(ACCESS);
		}
		
		// enabled SMS?
		if (!Sms::enabled())
		{
			$view = new View('main');
			$view->title = __('Settings') . ' - ' . __('SMS');
			$view->content = new View('settings/main');
			$view->content->current = 'sms';
			$view->content->content = new View('sms/not_enabled');
			$view->content->headline = __('Error - SMS not enabled');
			// View::render()'s JSON branch only returns the body, it does not
			// echo it (unlike its HTML branch) - since exit prevents the normal
			// end-of-request output step from ever running, the body must be
			// echoed explicitly here.
			echo $view->render(TRUE);
			exit;
		}

		$drivers = Sms::get_active_drivers();

		// creating of new forge
		$this->form = new Forge('settings/sms');

		$group_sms_settings = $this->form->group('SMS settings');

		// page title
		$group_sms_settings->input('sms_sender_number')
				->label('Number of the sender')
				->rules('length[12,12]|required|valid_phone')
				->value(Settings::get('sms_sender_number'));

		$group_sms_settings->dropdown('sms_driver')
				->label('Default driver')
				->options($drivers)
				->selected(Settings::get('sms_driver'));

		/* Forms for all drivers */

		$aditional_info = '';
		$drivers = Sms::get_drivers();

		foreach ($drivers as $driver)
		{
			$key = $driver['id'];

			/* Build form */

			$group_sms_driver = $this->form->group(Sms::get_driver_name($key, TRUE));

			$group_sms_driver->dropdown('sms_driver_state' . $key)
					->label('Driver state')
					->options(array
					(
						Sms::DRIVER_INACTIVE	=> __('Inactive'),
						Sms::DRIVER_ACTIVE		=> __('Active')
					))->selected(Settings::get('sms_driver_state' . $key));

			// hostname not defined by config driver array?
			if (!array_key_exists('hostname', $driver))
			{
				$group_sms_driver->input('sms_hostname' . $key)
						->label('Hostname')
						->rules('length[1,255]')
						->value(Settings::get('sms_hostname' . $key));
			}

			$group_sms_driver->input('sms_user' . $key)
					->label('User')
					->rules('length[1,50]')
					->value(Settings::get('sms_user' . $key));

			$group_sms_driver->input('sms_password' . $key)
					->label('Password')
					->rules('length[1,50]')
					->value(Settings::get('sms_password' . $key));

			// test mode on?
			if ($driver['test_mode_enabled'])
			{
				$group_sms_driver->dropdown('sms_test_mode' . $key)
						->label(__('Test mode') . ':')
						->help(__('SMS will not be send if test mode is enabled, ' .
								  'driver will only try to send them'))
						->options(arr::rbool())
						->selected(Settings::get('sms_test_mode' . $key));
			}
			
			/* Testing of gates */
			
			if (Settings::get('sms_driver_state' . $key) == Sms::DRIVER_ACTIVE)
			{
				$aditional_info .= __('Testing driver') . ' : '
								. Sms::get_driver_name($key)
								. '......<span style="color:';
				
				// sms
				$sms = Sms::factory($key);

				// loaded?
				if (!$sms)
				{
					$aditional_info .= 'red">' . __('Load failed') . '</span><br />';
					continue;
				}

				// sets vars to class
				$sms->set_hostname(Settings::get('sms_hostname' . $key));
				$sms->set_user(Settings::get('sms_user' . $key));
				$sms->set_password(Settings::get('sms_password' . $key));
				$sms->set_test(Settings::get('sms_test_mode' . $key) == 1);

				if ($sms->test_conn())
				{
					$aditional_info .= 'green">OK</span><br />';
				}
				else
				{
					$aditional_info .= 'red">' . __('Failed') . '</span><br />';
				}
			}
		}

		$this->form->submit('Save');

		// form validate
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array(FALSE);
			$issaved = true;

			foreach ($form_data as $name => $value)
			{
				$value = empty($value) ? '' : $value;
				$issaved = $issaved && Settings::set($name, $value);
			}
			
			if ($issaved)
			{
				status::success('System variables have been successfully updated.');
			}
			else
			{
				status::error('System variables havent been successfully updated.');
			}
			
			$this->redirect_json_aware('settings/sms');
		}
		
		// description
		$description = html::anchor_html('phone_operators', __(
				'Approved phone operators and prefixes'
		)) . ' ' . help::hint('sms_enabled');

		// create view for this template
		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('SMS');
		$view->content = new View('settings/main');
		$view->content->current = 'sms';
		$view->content->content = $this->form->html();
		$view->content->form = $this->form;
		$view->content->headline = __('SMS');
		$view->content->description = $description;
		$view->content->link_back = $this->links;
		$view->content->additional_info = $aditional_info;
		$view->render(TRUE);
	}
	
	/**
	 * Mobile app settings
	 */
	public function mobile_app()
	{
		// access control
		if (!module::e('mobile_app'))
		{
			Controller::error(ACCESS);
		}

		// creating of new forge
		$this->form = new Forge('settings/mobile_app');
		
		$group_notifications = $this->form->group('Notifications');

		$group_notifications->checkbox('enable_notifications')
				->label('Enable notifications')
				->checked(Settings::get('notification_phone_enabled'));

		$group_notifications->input('server_url')
				->label('Server url')
				->value(Settings::get("notification_server_url"));

		$group_notifications->textarea('auth_server_token')
				->label('Server token')
				->value(Settings::get("notification_server_token"));
				
		
		$this->form->submit('Save');

		// form validate
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array(FALSE);

			try
			{
				if($form_data['auth_server_token'] == '')
				{
					throw new Exception('Invalid authorization server token.');
				}

				if($form_data['server_url'] == '')
				{
					throw new Exception('Invalid authorization server.');
				}

				Settings::set('notification_server_url', $form_data['server_url']);
				Settings::set('notification_server_token', $form_data['auth_server_token']);
				Settings::set('notification_phone_enabled', $form_data['enable_notifications']);

				status::success('Saved.');
			}
			catch(Exception $e)
			{
				status::error('Error.', $e);
			}
			
			$this->redirect_json_aware('settings/mobile_app');
		}

		// create view for this template
		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('Mobile app');
		$view->content = new View('settings/main');
		$view->content->current = 'mobile_app';
		$view->content->content = $this->form->html();
		$view->content->form = $this->form;
		$view->content->headline = __('Mobile app');
		$view->content->link_back = $this->links;
		$view->render(TRUE);
	}

	/**
	 * Ticket system settings
	 */
	public function ticket_system()
	{
		// access control
		if (!module::e('ticket_system') || 
			!$this->acl_check_edit(get_class($this), 'sms_settings'))
		{
			Controller::error(ACCESS);
		}

		/* Get technicians */
		$user_model = new User_Model();
		$techs = $user_model->select_list_to_ticket();
		
		$ticket_model = new Ticket_Model();

		// Get enum types
		$enum_type_model = new Enum_type_Model();

		$types = $enum_type_model->get_values(Enum_type_Model::TICKET_TYPE_ID);
		asort($types);
		
		// Get members to dropdown
		$members = array
		(
			0 => '--- ' . __('Non-member') . ' ---'
		) + whisper::options(
				ORM::factory('member'), 'id', 'name',
				Settings::get('default_member_fast_add')
		);

		// Get all aro groups with access to ticket system
		$aro_groups = $ticket_model->get_all_aros_with_access();

		// Get all ticket watching types
		$watcher = new Watcher_Model();

		$watching_types = $watcher->get_all_ticket_watching_types();

		// Get selected watching types
		$selected_watching_types = array();

		if(Settings::get("ticket_watching_comments"))
		{
			$selected_watching_types[] = Watcher_Model::TICKET_ADD_COMMENT;
		}

		if(Settings::get("ticket_watching_edit"))
		{
			$selected_watching_types[] = Watcher_Model::TICKET_EDIT;
		}

		if(Settings::get("ticket_watching_add"))
		{
			$selected_watching_types[] = Watcher_Model::TICKET_NEW;
		}
		
		// creating of new forge
		$this->form = new Forge('settings/ticket_system');

		$group_default_values_for_adding_ticket = $this->form->group('Default values for adding ticket');

		$group_default_values_for_adding_ticket->dropdown('default_member')
				->label('Default ticket for member')
				->options($types)
				->selected(Settings::get('default_ticket_member'));

		$group_default_values_for_adding_ticket->dropdown('default_device')
				->label('Default ticket for device')
				->options($types)
				->selected(Settings::get('default_ticket_device'));

		$group_default_values_for_adding_ticket->dropdown('default_address_point')
				->label('Default ticket for address point')
				->options($types)
				->selected(Settings::get('default_ticket_address_point'));

		$group_default_values_for_adding_ticket->dropdown('default_fast_add')
				->label('Default ticket for fast add')
				->options($types)
				->selected(Settings::get('default_ticket_fast_add'));

		$group_default_values_for_adding_ticket->dropdown('default_member_fast_add')
				->label('Default member for fast add')
				->options($members)
				->selected(Settings::get('default_member_fast_add'))
				->search_options(
						'json/settings_member_options', 2,
						__('Search member by name or ID')
				);

		$group_default_values_for_adding_ticket->dropdown('default_techs_fast_add[]')
				->label('Default technicians for fast add')
				->options($techs)
				->selected(explode(',', Settings::get('default_techs_fast_add')))
				->multiple('multiple')
				->size(5);

		$group_default_values_for_adding_ticket->input('default_ticket_waiting_days')
				->label('Default `waiting ticket` duration')
				->value(Settings::get('default_ticket_waiting_days'))
				->help('default_ticket_waiting_days');

		$group_tickets_watching = $this->form->group('Tickets watching');

		$group_tickets_watching->checkbox('ticket_watching')
				->label('Turn on tickets watching')
				->value('1')
				->checked(Settings::get('ticket_watching_enabled'))
				->help(help::hint('tickets_watching'));

		$group_tickets_watching->dropdown('watching_group')
				->label('Set up group')
				->options($aro_groups)
				->selected(Settings::get('ticket_watching_aro_group_id'))
				->help(help::hint('tickets_watching_group'));

		$group_tickets_watching->dropdown('watching_types[]')
				->label('Set up watching')
				->options($watching_types)
				->selected($selected_watching_types)
				->multiple('multiple')
				->size(10);

		$group_notifications = $this->form->group('Notifications');

		$group_notifications->checkbox('tech_notifications')
				->label('Turn on notifications for technicians')
				->value('1')
				->checked(Settings::get('ticket_notification_technicians'))
				->help(help::hint('tickets_technicians_notifications'));

		$group_notifications->checkbox('tech_auto_watcher')
				->label('Automatically turn on watching ticket to technician')
				->value('1')
				->checked(Settings::get('ticket_technicians_autowatch'));

		$group_calendar = $this->form->group('Calendar');

		$group_calendar->input('ticket_system_calendar_refresh_timeout')
				->rules('valid_numeric|length[2,4]')
				->label('Automatically update when idle [s]')
				->value(Settings::get("ticket_system_calendar_refresh_timeout"));

		if(Settings::get('networks_enabled'))
		{
			$group_eon = $this->form->group('EON');

			$group_eon->checkbox('ticket_eon_outages')
					->label('Automatically create tickets for EON outages')
					->value('1')
					->checked(Settings::get('ticket_eon_outages'))
					->help(help::hint('ticket_eon_outages'));

			$group_eon->dropdown('ticket_eon_outage_type')
					->label('EON outage ticket type')
					->options($types)
					->selected(Settings::get('ticket_eon_outage_type'));
		}

		if(Settings::get('imap_enabled') && Settings::get('ticket_system_enabled'))
		{
			$group_imap = $this->form->group('IMAP');

			$group_imap->checkbox('imap_autocreate_ticket')
					->label('Create tickets from incoming emails')
					->help('imap_autocreate_ticket')
					->checked(Settings::get('imap_autocreate_ticket'));

			$group_imap->input('imap_ticket_blacklist')
					->label("Ignore address")
					->help('imap_ticket_blacklist')
					->value(Settings::get('imap_ticket_blacklist'));

			$group_imap->dropdown('imap_ticket_default_type')
					->label(__('Default ticket type'))
					->options($types)
					->selected(Settings::get('imap_ticket_default_type'));

			$group_imap->date('imap_ticket_from_time')
					->label('Process emails from date')
					->value(Settings::get('imap_ticket_from_time'));

			$group_imap->checkbox('imap_ticket_only_unseen')
					->label('Process only unseen emails')
					->help('imap_ticket_only_unseen')
					->checked(Settings::get('imap_ticket_only_unseen'));

			$group_imap->checkbox('imap_ticket_voip_enabled')
					->label('Enable creating tickets from missed call emails')
					->checked(Settings::get('imap_ticket_voip_enabled'));

			$group_imap->input('imap_ticket_voip_address')
					->label('E-mail')
					->help('imap_ticket_voip_address')
					->value(Settings::get('imap_ticket_voip_address'));

			$group_imap->dropdown('imap_ticket_voip_type')
					->label(__('Default ticket type'))
					->options($types)
					->selected(Settings::get('imap_ticket_voip_type'));

			$group_imap->checkbox('imap_ticket_voip_only_known_hosts')
				->label('Create tickets only for known phone numbers')
				->help('imap_ticket_only_known_hosts')
				->checked(Settings::get('imap_ticket_voip_only_known_hosts'));

			$group_imap->dropdown('imap_ticket_voip_default_member')
				->label('Default member')
				->help('imap_ticket_voip_default_member')
				->options(whisper::from_list(
						$members, Settings::get('imap_ticket_voip_default_member')
				))
				->search_options('json/settings_member_options', 2, __('Search member by name or id'))
				->selected(Settings::get('imap_ticket_voip_default_member'));
		}


		$this->form->submit('Save');

		// form validate
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array(FALSE);
			
			try
			{
				// Set default tickets
				Settings::set('default_ticket_waiting_days', $form_data['default_ticket_waiting_days']);
				Settings::set('default_ticket_member', $form_data['default_member']);
				Settings::set('default_ticket_address_point', $form_data['default_address_point']);
				Settings::set('default_ticket_device', $form_data['default_device']);
				Settings::set('default_ticket_fast_add', $form_data['default_fast_add']);
				Settings::set('default_member_fast_add', $form_data['default_member_fast_add']);
				Settings::set('ticket_eon_outages', $form_data['ticket_eon_outages']);
				Settings::set('ticket_eon_outage_type', $form_data['ticket_eon_outage_type']);
				
				if(Settings::get('imap_enabled') )
				{
					Settings::set('imap_ticket_only_unseen', $form_data['imap_ticket_only_unseen']);
					Settings::set('imap_ticket_voip_enabled', $form_data['imap_ticket_voip_enabled']);
					Settings::set('imap_ticket_voip_address', $form_data['imap_ticket_voip_address']);
					Settings::set('imap_ticket_voip_only_known_hosts', $form_data['imap_ticket_voip_only_known_hosts']);
					Settings::set('imap_ticket_voip_default_member', $form_data['imap_ticket_voip_default_member']);
					
					Settings::set('imap_ticket_voip_type', $form_data['imap_ticket_voip_type']);
					Settings::set('imap_autocreate_ticket', $form_data['imap_autocreate_ticket']);
					Settings::set('imap_ticket_default_type', $form_data['imap_ticket_default_type']);
					Settings::set('imap_ticket_from_time', $form_data['imap_ticket_from_time']);

					Settings::set('imap_ticket_blacklist', $form_data['imap_ticket_blacklist']);
				}

				Settings::set('ticket_system_calendar_refresh_timeout', intval($form_data['ticket_system_calendar_refresh_timeout']));

				// Default techs for fast add
				$fast_add_default_techs = is_array($form_data['default_techs_fast_add']) ? implode(',', $form_data['default_techs_fast_add']) : '';

				Settings::set('default_techs_fast_add', $fast_add_default_techs);

				// Set notifications
				$tech_notif = isset($form_data['tech_notifications']) ? $form_data['tech_notifications'] : FALSE;

				if($tech_notif)
				{
					Settings::set('ticket_notification_technicians', "1");
				}
				else
				{
					Settings::set('ticket_notification_technicians', "0");
				}

				// Set auto watching
				$auto_watch_tech = isset($form_data['tech_auto_watcher']) ? $form_data['tech_auto_watcher'] : FALSE;

				if($auto_watch_tech)
				{
					Settings::set('ticket_technicians_autowatch', "1");
				}
				else
				{
					Settings::set('ticket_technicians_autowatch', "0");
				}

			}
			catch (Exception $ex) 
			{
				status::error('Error ocurred during saving ticket system settings.', $ex);
			}

			// Set ticket watching
			try
			{
				$set_watching = isset($form_data['ticket_watching']) ? $form_data['ticket_watching'] : False;

				$ticket_model->transaction_start();

				$tickets = $ticket_model->get_all_tickets(0, False);
				$watcher = new Watcher_Model();

				$old_aro = Settings::get("ticket_watching_aro_group_id");

				if($set_watching)
				{
					$aro_group_id = $form_data['watching_group'];

					$aro = new Aro_group_Model($aro_group_id);

					if(!$aro->id)
					{
						throw new Exception('Aro group not found.');
					}

					$watching_types = isset($form_data['watching_types']) ? $form_data['watching_types'] : array();

					if(empty($watching_types))
					{
						status::warning(__('Ticket watching was not set up. You must set some watching type.'));
						$this->dialog_redirect_json_aware('settings/ticket_system');
					}

					Settings::set('ticket_watching_enabled', "1");
					Settings::set("ticket_watching_aro_group_id", $aro_group_id);

					if(in_array(Watcher_Model::TICKET_ADD_COMMENT, $watching_types))
					{
						// Check if exists message for sending notification emails
						$message_model = new Message_Model();
						$message = $message_model->get_message_by_type(Message_Model::TICKET_ADD_COMMENT);

						if(!$message)
						{
							Settings::set("ticket_watching_comments", "0");
							throw new Exception('Cannot set watcher. No message template is defined. Please, contact your administrator.');
						}

						Settings::set("ticket_watching_comments", "1");
					}
					else
					{
						Settings::set("ticket_watching_comments", "0");
					}

					if(in_array(Watcher_Model::TICKET_EDIT, $watching_types))
					{
						// Check if exists message for sending notification emails
						$message_model = new Message_Model();
						$message = $message_model->get_message_by_type(Message_Model::TICKET_EDIT);

						if(!$message)
						{
							Settings::set("ticket_watching_edit", "0");
							throw new Exception('Cannot set watcher. No message template for ticket editing is defined. Please, contact your administrator.');
						}

						Settings::set("ticket_watching_edit", "1");
					}
					else
					{
						Settings::set("ticket_watching_edit", "0");
					}

					if(in_array(Watcher_Model::TICKET_NEW, $watching_types))
					{
						// Check if exists message for sending notification emails
						$message_model = new Message_Model();
						$message = $message_model->get_message_by_type(Message_Model::TICKET_NEW);

						if(!$message)
						{
							Settings::set("ticket_watching_add", "0");
							throw new Exception('Cannot set watcher. No message template for new tickets is defined. Please, contact your administrator.');
						}

						Settings::set("ticket_watching_add", "1");
					}
					else
					{
						Settings::set("ticket_watching_add", "0");
					}

					// Change watchers if group is changed
					if(intval($old_aro) !== intval($aro_group_id))
					{
						// Delete old watchers
						$watcher->delete_watchers_by_aro($old_aro, Watcher_Model::ARO_GROUP, $watcher::TICKET);

						// Save watcher records
						foreach($tickets as $ticket)
						{
							if($watcher->is_set_watcher($aro_group_id, Watcher_Model::ARO_GROUP, Watcher_Model::TICKET, $ticket->id))
							{
								continue;
							}

							$watcher->add_group_to_object($aro_group_id, Watcher_Model::TICKET, $ticket->id);
						}
					}
				}
				else
				{
					if(!empty($form_data['watching_types']) && !Settings::get('ticket_watching_enabled'))
					{
						status::warning('Turn on watching tickets before setting it.');
					}

					// Delete old watchers
					$watcher->delete_watchers_by_aro($old_aro, Watcher_Model::ARO_GROUP, $watcher::TICKET);

					Settings::set('ticket_watching_enabled', "0");
					Settings::set("ticket_watching_add", "0");
					Settings::set("ticket_watching_edit", "0");
					Settings::set("ticket_watching_comments", "0");
					Settings::set("ticket_watching_aro_group_id", "0");
				}

				$ticket_model->transaction_commit();

				status::success(__('Saved.'));
			} 
			catch (Exception $ex) 
			{
				$ticket_model->transaction_rollback();
				status::error('Error during saving ticket watching settings.', $ex);
			}

			$this->dialog_redirect_json_aware('settings/ticket_system');
		}

		// create view for this template
		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('Ticket system');
		$view->content = new View('settings/main');
		$view->content->current = 'ticket_system';
		$view->content->content = $this->form->html();
		$view->content->form = $this->form;
		$view->content->headline = __('Ticket system');
		$view->content->link_back = $this->links;
		$view->render(TRUE);
	}

	/**
	 * Shows notification settings and enables their editing.
	 * 
	 * @author Jiri Svitak 
	 */
	public function notifications()
	{
		// access control
		if (!self::isModuleEnabled('notification') ||
			!$this->acl_check_edit('Settings_Controller', 'notification_settings'))
			Controller::error(ACCESS);
		
		// creating of new forge
		$this->form = new Forge('settings/notifications');
		
		$group_general_settings = $this->form->group('General settings');

		$group_general_settings->input('payment_notice_boundary')
				->label(__('Payment notice boundary')." (".
						Settings::get('currency')."):&nbsp;".
						help::hint('payment_notice_boundary'))
				->rules('valid_numeric')
				->value(Settings::get('payment_notice_boundary'));

		$group_general_settings->input('debtor_boundary')
				->label(__('Debtor boundary')." (".
						Settings::get('currency')."):&nbsp;".
						help::hint('debtor_boundary'))
				->rules('valid_numeric')
				->value(Settings::get('debtor_boundary'));

		$group_general_settings->input('big_debtor_boundary')
				->label(__('Big debtor boundary')." (".
						Settings::get('currency')."):&nbsp;".
						help::hint('big_debtor_boundary'))
				->rules('valid_numeric')
				->value(Settings::get('big_debtor_boundary'));

		$group_general_settings->input('initial_immunity')
				->label(__('Initial immunity').': '.
					help::hint('initial_immunity'))
				->rules('required|valid_numeric')
				->value(Settings::get('initial_immunity'));

		$group_general_settings->input('initial_debtor_immunity')
				->label(__('Initial debtor immunity').': '.
					help::hint('initial_debtor_immunity'))
				->rules('required|valid_numeric')
				->value(Settings::get('initial_debtor_immunity'));

		if (Settings::get('self_registration'))
		{
			$group_general_settings->input('applicant_connection_test_duration')
					->label('Test connection duration')
					->help(help::hint('applicant_connection_test_duration'))
					->rules('valid_numeric')
					->value(Settings::get('applicant_connection_test_duration'));
		}

		// redirection is enabled
		$group_redirection = $this->form;

		if (Settings::get('redirection_enabled'))
		{
			$group_redirection = $this->form->group('Redirection');

			$group_redirection->input('gateway')
					->label(__('Gateway IP address').":")
					->value(Settings::get('gateway'));

			$group_redirection->input('redirection_port_self_cancel')
					->label(__('Port for self-canceling').": ".help::hint('redirection_port_self_cancel'))
					->rules('valid_numeric')
					->value(Settings::get('redirection_port_self_cancel'));

			// directory is writable
			if (is_writable('upload'))
			{
				$additional_info = '';
				$logo = Settings::get('redirection_logo_url');

				if (file_exists($logo))
				{
					$additional_info = '<img src="'. url_lang::base().'redirect/logo" style="margin-left:10%;height:49px;vertical-align:middle"/>';
				}

				$group_redirection->upload('redirection_logo_url')
						->label('Redirection logo URL')
						->rules('allow[jpg,png]')
						->new_name('redirection_logo.jpg')
						->help(help::hint('redirection_logo'))
						->additional_info($additional_info);
			}

			$group_redirection->input('self_cancel_text')
					->label(__('Text for self cancel anchor').":&nbsp;".
							help::hint('self_cancel_text'))
					->value(Settings::get('self_cancel_text'));

			// allowed subnets
			$group_allowed_subnets = $this->form->group(__('Allowed subnets') . ' ' . help::hint('allowed_subnets'));

			$group_allowed_subnets->checkbox('allowed_subnets_enabled')
				->value('1')
				->checked(Settings::get('allowed_subnets_enabled'))
				->label('Enable allowed subnets');

			if (Settings::get('allowed_subnets_enabled'))
			{
				$group_allowed_subnets->input('allowed_subnets_default_count')
						->label('Default allowed subnets count')
						->help(help::hint('allowed_subnets_default_count'))
						->rules('required_with_zero|valid_digit')
						->value(Settings::get('allowed_subnets_default_count'));

				$group_allowed_subnets->input('allowed_subnets_update_interval')
						->label('Interval of update')
						->help(help::hint('allowed_subnets_update_interval'))
						->rules('required|valid_numeric')
						->value(Settings::get('allowed_subnets_update_interval'));
			}
		}

		$group_email = $this->form->group('E-mail');

		$group_email->input('email_subject_prefix')
				->label(__('E-mail subject prefix').':')
				->value(Settings::get('email_subject_prefix'));

		$group_email->checkbox('notification_email_message_name_in_subject')
				->label(__('Append notification message name to e-mail message subject'))
				->checked(Settings::get('notification_email_message_name_in_subject'));
		
		$this->form->submit('submit')->value(__('Save'));
		
		// form validate
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array(FALSE);
			$issaved = true;
			
			foreach ($form_data as $name => $value)
			{
				if ((is_a($group_redirection->$name, "Form_Upload") && $value !== '') ||
					!is_a($group_redirection->$name, "Form_Upload")
					)
				{
					$issaved = $issaved && Settings::set($name, $value);
				}
			}
			
			if ($issaved)
			{	// if all action were succesfull
				status::success('Notification settings have been successfully updated.');
			}
			else
			{	// if not
				status::error('Notification settings have not been updated.');
			}

			$this->redirect_json_aware('settings/notifications');
		}
		
		// states of modules
		$states = array();
		
		if (Settings::get('redirection_enabled'))
			$states[] = module::get_state('redirection', TRUE);
		
		if (Settings::get('allowed_subnets_enabled'))
			$states[] = module::get_state('allowed_subnets_update', TRUE);
		
		// create view for this template
		$view = new View('main');
		$view->title = __('System') . ' - ' . __('Notification settings');
		$view->content = new View('settings/main');
		$view->content->current = 'notifications';
		$view->content->content = $this->form->html();
		$view->content->form = $this->form;
		$view->content->headline = __('Notification settings');
		$view->content->description = implode('<br />', $states);
		
		$view->render(TRUE);		
	}
	
	/**
	 * Settings for logging
	 *
	 * @author Michal Kliment
	 */
	public function logging()
	{
		// access control
		if (!$this->acl_check_edit(get_class($this), 'logging_settings'))
			Controller::error(ACCESS);

		$user_model = new User_Model();

		// creating of new forge
		$this->form = new Forge('settings/logging');
		
		$this->form->group('Centralized logging');

		$group_ulogd = $this->form->group('ulogd ' . help::hint('ulogd'));
		$group_ulogd->message();

		$group_ulogd->checkbox('ulogd_enabled')
				->value('1')
				->label('Enable ulogd');

		if (version_compare($user_model->get_mysql_version(), '5.1.0', '<'))
		{
			$group_ulogd->ulogd_enabled->label(
					__('Enable ulogd') . ' - <span class="error">' .
					__('require MySQL %s and higher', array('5.1')) . '</span>')
					->disabled('disabled');
		}
		else
		{
			$group_ulogd->input('ulogd_update_interval')
					->label(__('Interval of update') . ': ' .
							help::hint('ulogd_update_interval'))
					->rules('required|valid_numeric')
					->value(Settings::get('ulogd_update_interval'));

			$group_active_members = $this->form->group('')
					->label(__('Active members') . ' ' .
							help::hint('ulogd_active'));

			$group_active_members->input('ulogd_active_count')
					->label(__('Base') . ': ' .
							help::hint('ulogd_active_count'))
					->rules('required|valid_ulogd_active_count')
					->value(Settings::get('ulogd_active_count'));

			$group_active_members->dropdown('ulogd_active_type')
					->label(__('Type of traffic') . ': ' .
							help::hint('ulogd_active_type'))
					->rules('required')
					->options(array
					(
						0			=> '----- ' . __('Select type') . ' -----',
						'upload'	=> __('upload'),
						'download'	=> __('download'),
						'total'		=> __('both') . ' (' . __('upload') . ' + ' . __('download') . ')'
					))->selected(Settings::get('ulogd_active_type'))
					->style('width:200px');

			$group_active_members->input('ulogd_active_min')
					->label(__('Minimum of traffic') . ': ' .
							help::hint('ulogd_active_min'))
					->rules('valid_byte_size')
					->value(Settings::get('ulogd_active_min'));
		}

		$group_syslog_ng_mysql_api = $this->form->group(__('Syslog NG MySQL API').' '.help::hint('syslog_ng_mysql_api'));

		$group_syslog_ng_mysql_api->checkbox('syslog_ng_mysql_api_enabled')
				->value('1')
				->label('Turn on');

		if (Settings::get('syslog_ng_mysql_api_enabled') == 1)
			$group_syslog_ng_mysql_api->syslog_ng_mysql_api_enabled->checked('checked');

		$group_syslog_ng_mysql_api->input('syslog_ng_mysql_api_url')
				->label(__('API URL').': '.help::hint('syslog_ng_mysql_api_url'))
				->value(Settings::get('syslog_ng_mysql_api_url'))
				->style('width: 500px;');

		$group_action_logs = $this->form->group(__('Action logs') . ' ' . help::hint('action_logs_active'));

		$group_action_logs->checkbox('action_logs_active')
				->value('1')
				->label('Enable action logs');
		
		$this->form->submit('Save');
		
		if (version_compare($user_model->get_mysql_version(), '5.1.0', '<'))
		{
			$group_action_logs->action_logs_active->label(
					__('Enable action logs') . ' - <span class="error">' .
					__('require MySQL %s and higher', array('5.1')) . '</span>'
			);
			$group_action_logs->action_logs_active->disabled('disabled');
		}
		else if (Settings::get('action_logs_active') == 1)
		{
			$group_action_logs->action_logs_active->checked('checked');
		}

		$ulog2_ct_model = new Ulog2_ct_Model();

		if (!$ulog2_ct_model->check_pre_requirements() &&
			!$user_model->check_permission('CREATE ROUTINE'))
		{
			$group_ulogd->ulogd_enabled->label(
					__('Enable ulogd') . ' - <span class="error">' .
					__('it requires already created functions for '.
							'ulogd or MySQL permission CREATE ROUTINE for create them'
					) . '</span>');

			$group_ulogd->ulogd_enabled->disabled('disabled');
		}
		else if (Settings::get('ulogd_enabled') == 1)
		{
			$group_ulogd->ulogd_enabled->checked('checked');
		}

		// form validate
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array(FALSE);

			// action logs value
			if (isset($form_data['action_logs_active']) &&
				$form_data['action_logs_active'] == 1)
			{
				$action_logs_active = '1';
			}
			else
			{
				$action_logs_active = '0';
			}

			// action logs value
			if (Settings::get('networks_enabled') && isset($form_data['ulogd_enabled']) &&
				$form_data['ulogd_enabled'] == 1)
			{
				$ulogd_enabled = '1';
			}
			else
			{
				$ulogd_enabled = '0';
			}
			
			// syslog-ng mysql
			if (Settings::get('networks_enabled') && isset($form_data['syslog_ng_mysql_api_enabled']) &&
				$form_data['syslog_ng_mysql_api_enabled'] == 1)
			{
				$syslog_ng_mysql_api_enabled = '1';
			}
			else
			{
				$syslog_ng_mysql_api_enabled = '0';
			}

			// set logs checkbox value to db
			Settings::set('action_logs_active', $action_logs_active);
			
			Settings::set('syslog_ng_mysql_api_enabled', $syslog_ng_mysql_api_enabled);

			$issaved = true;
			
			// try to create log table if not exists
			if ($action_logs_active == '1')
			{
				try
				{
					// create table
					Log_Model::create_table();
					// create partition fo today (fixes #363)
					try
					{
						ORM::factory('log')->add_partition();
					}
					catch (Exception $ignore)
					{ // ignore errors (partition already exists)
					}
				}
				catch (Exception $e)
				{
					$issaved = false;
					Settings::set('action_logs_active', 0);
					status::error('Cannot enable logs, error: ' . $e->getMessage());
				}
			}

			// try to create ulogd function if not exists
			if ($ulogd_enabled == '1' && $user_model->check_permission('CREATE ROUTINE'))
			{
				try
				{
					Members_traffic_Model::create_tables(TRUE);
					Ulog2_ct_Model::create_functions();
					Settings::set('ulogd_enabled', 1);
				}
				catch (Exception $e)
				{
					$issaved = false;
					Settings::set('ulogd_enabled', 0);
					Ulog2_ct_Model::destroy_functions();
					status::error('Cannot enable ulogd, error: ' . $e->getMessage());
				}
			}
			else
			{
				Ulog2_ct_Model::destroy_functions();
				Settings::set('ulogd_enabled', 0);
			}
			
			foreach ($form_data as $name => $value)
			{
				if ($name == 'action_logs_active' OR
					$name == 'ulogd_enabled' OR
					$name == 'syslog_ng_mysql_api_enabled')
				{
					continue;
				}
				
				$issaved = $issaved && Settings::set($name, $value);
			}
			
			if ($issaved)
			{
				status::success('System variables have been successfully updated.');
			}
			else
			{
				status::error('System variables havent been successfully updated.');
			}
			
			$this->redirect_json_aware(url::base().url::current());
		}
		// create view for this template
		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('logging');
		$view->content = new View('settings/main');
		$view->content->current = 'logging';
		$view->content->content = $this->form->html();
		$view->content->form = $this->form;
		$view->content->headline = __('Logging');
		$view->content->description = module::get_state('logging', TRUE);
		$view->render(TRUE);
	}
	
	/**
	 * Settings for monitoring
	 * 
	 * @author Michal Kliment 
	 */
	public function monitoring()
	{
		// access control
		if (!module::e('monitoring') ||
			!$this->acl_check_edit('Settings_Controller', 'monitoring_settings'))
			Controller::error(ACCESS);
		
		// creating of new forge
		$this->form = new Forge();

		$group_variables_for_monitoring = $this->form->group('Variables for monitoring');

		$group_variables_for_monitoring->input('monitoring_server_ip_address')
				->rules('valid_ip_address')
				->value(Settings::get('monitoring_server_ip_address'))
				->label('IP address of monitoring server')
				->help('monitoring_server_ip_address');

		$group_notifications = $this->form->group('Notifications');

		$group_notifications->checkbox('monitoring_notification')
				->checked(Settings::get('monitoring_notification'))
				->label('Send notifications');

		$group_notifications->input('monitoring_email_to')
				->rules('valid_email')
				->value(Settings::get('monitoring_email_to'))
				->label('Send to e-mail address')
				->help('monitoring_email_to')
				->reveal_if(array(
						'field' => 'monitoring_notification',
						'equals' => 1
				));

		$group_notifications->input('monitoring_notification_interval')
				->label('Interval of loop')
				->value(Settings::get('monitoring_notification_interval'))
				->help('monitoring_notification_interval')
				->class('number increase_decrease_buttons')
				// The legacy form checks the number in the browser only.
				->rules('valid_numeric')
				->reveal_if(array(
						'field' => 'monitoring_notification',
						'equals' => 1
				));

		$group_notifications->input('monitoring_notification_down_host_interval')
				->label('Maximum period of notification from host failure')
				->value(Settings::get('monitoring_notification_down_host_interval'))
				->help('monitoring_notification_down_host_interval')
				->class('number increase_decrease_buttons')
				->rules('valid_numeric')
				->reveal_if(array(
						'field' => 'monitoring_notification',
						'equals' => 1
				));

		$group_notifications->input('monitoring_notification_up_host_interval')
				->label('Maximum period of notification from host functionality again')
				->value(Settings::get('monitoring_notification_up_host_interval'))
				->help('monitoring_notification_up_host_interval')
				->class('number increase_decrease_buttons')
				->rules('valid_numeric')
				->reveal_if(array(
						'field' => 'monitoring_notification',
						'equals' => 1
				));

		$group_notifications->input('monitoring_notification_minimum_down_host_time')
				->label('Minimum period of notification from host failure')
				->value(Settings::get('monitoring_notification_minimum_down_host_time'))
				->help('monitoring_notification_minimum_down_host_time')
				->class('number increase_decrease_buttons')
				->rules('valid_numeric')
				->reveal_if(array(
						'field' => 'monitoring_notification',
						'equals' => 1
				));

		$this->form->submit('Save');

		// form validate
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();
			
			$issaved = TRUE;
			
			foreach ($form_data as $key => $val)
				$issaved = $issaved && Settings::set($key, $val);
			
			if ($issaved)
				status::success('System variables have been successfully updated.');
			else
				status::error('System variables havent been successfully updated.');
			
			$this->dialog_redirect_json_aware($this->url());
		}

		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('Monitoring');
		$view->content = new View('settings/main');
		$view->content->current = 'monitoring';
		$view->content->content = $this->form->html();
		$view->content->form = $this->form;
		$view->content->headline = __('Monitoring');
		$view->content->description = module::get_state('monitoring', TRUE);		
		$view->render(TRUE);
	}
	
	/**
	 * Settings for keys
	 * 
	 * @author Jakub Juracka, Michal Kliment
	 */
	public function keys()
	{
		// access control
		if (!module::e('keys') ||
			!$this->acl_check_edit('Settings_Controller', 'keys_settings'))
			Controller::error(ACCESS);
		
		// creating of new forge
		$this->form = new Forge();

		$group_key_repository = $this->form->group('Key repository');

		$group_key_repository->input('keys_grid_size')
			->rules('required')
			->value(Settings::get('keys_grid_size'))
			->label('Grid size')
			->help('grid_size');

		$this->form->submit('Save');

		// form validate
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();
			
			$issaved = TRUE;
			
			foreach ($form_data as $key => $val)
			{
				// Check validity of grid
				if($key == 'keys_grid_size')
				{
					preg_match('/^[0-9]{1,2}x[0-9]{1,2}$/', $val, $matches);

					if(!count($matches))
					{
						status::error('Invalid grid size.');
						break;
					}
				}

				$issaved = $issaved && Settings::set($key, $val);
			}

			if ($issaved)
				status::success('System variables have been successfully updated.');
			else
				status::error('System variables havent been successfully updated.');
			
			$this->dialog_redirect_json_aware($this->url());
		}

		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('Keys');
		$view->content = new View('settings/main');
		$view->content->current = 'keys';
		$view->content->content = $this->form->html();
		$view->content->form = $this->form;
		$view->content->headline = __('Keys');
		$view->render(TRUE);
	}

	/**
	 * Form to set up vtiger variables
	 * 
	 * @author Jan Dubina
	 */
	public function vtiger()
	{
		// access control
		if (!module::e('vtiger') ||
			!$this->acl_check_edit('Settings_Controller', 'vtiger_settings'))
			Controller::error(ACCESS);

		$values_member = json_decode(Settings::get('vtiger_member_fields'), true);
		$values_user = json_decode(Settings::get('vtiger_user_fields'), true);
		
		// creating of new forge
		$this->form = new Forge();
		
		$group_vtiger_integration = $this->form->group('Vtiger integration');

		$group_vtiger_integration->input('vtiger_domain')
				->label('Domain')
				->rules('valid_url|required')
				->value(Settings::get('vtiger_domain'));

		$group_vtiger_integration->input('vtiger_username')
				->label('Username')
				->rules('required')
				->value(Settings::get('vtiger_username'));

		$group_vtiger_integration->input('vtiger_user_access_key')
				->label('User access key')
				->rules('required')
				->value(Settings::get('vtiger_user_access_key'));

		$group_vtiger_field_names_accounts = $this->form->group(__('Vtiger field names').' - '.__('Accounts'));

		$group_vtiger_field_names_accounts->input('member_id')
				->label('FreenetIS ID')
				->rules('required')
				->value($values_member['id']);

		$group_vtiger_field_names_accounts->input('member_name')
				->rules('required')
				->value($values_member['name']);

		$group_vtiger_field_names_accounts->input('member_acc_type')
				->label('Account type')
				->rules('required')
				->value($values_member['acc_type']);

		$group_vtiger_field_names_accounts->input('member_employees')
				->label('Employees')
				->rules('required')
				->value($values_member['employees']);

		$group_vtiger_field_names_accounts->input('member_type')
				->label('Type')
				->rules('required')
				->value($values_member['type']);

		$group_vtiger_field_names_accounts->input('member_entrance_date')
				->label('Entrance date')
				->rules('required')
				->value($values_member['entrance_date']);

		$group_vtiger_field_names_accounts->input('member_var_sym')
				->label('Variable symbol')
				->rules('required')
				->value($values_member['var_sym']);

		$group_vtiger_field_names_accounts->input('member_organization_identifier')
				->label('Organization identifier')
				->rules('required')
				->value($values_member['organization_identifier']);

		$group_vtiger_field_names_accounts->input('member_do_not_send_emails')
				->label('Do not send emails')
				->rules('required')
				->value($values_member['do_not_send_emails']);

		$group_vtiger_field_names_accounts->input('member_notify_owner')
				->label('notify owner')
				->rules('required')
				->value($values_member['notify_owner']);

		$group_vtiger_field_names_accounts->input('member_phone1')
				->label('Phone')
				->rules('required')
				->value($values_member['phone1']);

		$group_vtiger_field_names_accounts->input('member_phone2')
				->label(__('Phone').' 2')
				->rules('required')
				->value($values_member['phone2']);

		$group_vtiger_field_names_accounts->input('member_phone3')
				->label(__('Phone').' 3')
				->rules('required')
				->value($values_member['phone3']);

		$group_vtiger_field_names_accounts->input('member_email1')
				->label('Email')
				->rules('required')
				->value($values_member['email1']);

		$group_vtiger_field_names_accounts->input('member_email2')
				->label(__('Email').' 2')
				->rules('required')
				->value($values_member['email2']);

		$group_vtiger_field_names_accounts->input('member_email3')
				->label(__('Email').' 3')
				->rules('required')
				->value($values_member['email3']);

		$group_vtiger_field_names_accounts->input('member_street')
				->label('Street')
				->rules('required')
				->value($values_member['street']);

		$group_vtiger_field_names_accounts->input('member_town')
				->label('Town')
				->rules('required')
				->value($values_member['town']);

		$group_vtiger_field_names_accounts->input('member_country')
				->label('Country')
				->rules('required')
				->value($values_member['country']);

		$group_vtiger_field_names_accounts->input('member_zip_code')
				->label('Zip code')
				->rules('required')
				->value($values_member['zip_code']);

		$group_vtiger_field_names_accounts->input('member_comment')
				->label('Comment')
				->rules('required')
				->value($values_member['comment']);

		$group_vtiger_field_names_contacts = $this->form->group(__('Vtiger field names').' - '.__('Contacts'));

		$group_vtiger_field_names_contacts->input('user_id')
				->label('FreenetIS ID')
				->rules('required')
				->value($values_user['id']);

		$group_vtiger_field_names_contacts->input('user_name')
				->label('Name')
				->rules('required')
				->value($values_user['name']);

		$group_vtiger_field_names_contacts->input('user_middle_name')
				->label('Middle name')
				->rules('required')
				->value($values_user['middle_name']);

		$group_vtiger_field_names_contacts->input('user_surname')
				->label('surname')
				->rules('required')
				->value($values_user['surname']);

		$group_vtiger_field_names_contacts->input('user_pre_title')
				->label('Pre title')
				->rules('required')
				->value($values_user['pre_title']);

		$group_vtiger_field_names_contacts->input('user_post_title')
				->label('Post title')
				->rules('required')
				->value($values_user['post_title']);

		$group_vtiger_field_names_contacts->input('user_member_id')
				->label('Member ID')
				->rules('required')
				->value($values_user['member_id']);

		$group_vtiger_field_names_contacts->input('user_birthday')
				->label('Birthday')
				->rules('required')
				->value($values_user['birthday']);

		$group_vtiger_field_names_contacts->input('user_do_not_call')
				->label('Do not call')
				->rules('required')
				->value($values_user['do_not_call']);

		$group_vtiger_field_names_contacts->input('user_do_not_send_emails')
				->label('Do not send emails')
				->rules('required')
				->value($values_user['do_not_send_emails']);

		$group_vtiger_field_names_contacts->input('user_notify_owner')
				->label('Notify owner')
				->rules('required')
				->value($values_user['notify_owner']);

		$group_vtiger_field_names_contacts->input('user_phone1')
				->label('Phone')
				->rules('required')
				->value($values_user['phone1']);

		$group_vtiger_field_names_contacts->input('user_phone2')
				->label(__('Phone').' 2')
				->rules('required')
				->value($values_user['phone2']);

		$group_vtiger_field_names_contacts->input('user_phone3')
				->label(__('Phone').' 3')
				->rules('required')
				->value($values_user['phone3']);

		$group_vtiger_field_names_contacts->input('user_email1')
				->label('Email')
				->rules('required')
				->value($values_user['email1']);

		$group_vtiger_field_names_contacts->input('user_email2')
				->label(__('Email').' 2')
				->rules('required')
				->value($values_user['email2']);

		$group_vtiger_field_names_contacts->input('user_email3')
				->label(__('Email').' 3')
				->rules('required')
				->value($values_user['email3']);

		$group_vtiger_field_names_contacts->input('user_street')
				->label('Street')
				->rules('required')
				->value($values_user['street']);

		$group_vtiger_field_names_contacts->input('user_town')
				->label('Town')
				->rules('required')
				->value($values_user['town']);

		$group_vtiger_field_names_contacts->input('user_country')
				->label('Country')
				->rules('required')
				->value($values_user['country']);

		$group_vtiger_field_names_contacts->input('user_zip_code')
				->label('Zip code')
				->rules('required')
				->value($values_user['zip_code']);

		$group_vtiger_field_names_contacts->input('user_comment')
				->label('Comment')
				->rules('required')
				->value($values_user['comment']);
		
		$this->form->submit('Save');

		// form validate
		if ($this->form->validate())
		{
			$form_data = $this->form->as_array();
			
			$values_member['id'] = $form_data['member_id'];
			$values_member['name'] = $form_data['member_name'];
			$values_member['acc_type'] = $form_data['member_acc_type'];
			$values_member['employees'] = $form_data['member_employees'];
			$values_member['type'] = $form_data['member_type'];
			$values_member['entrance_date'] = $form_data['member_entrance_date'];
			$values_member['var_sym'] = $form_data['member_var_sym'];
			$values_member['organization_identifier'] = $form_data['member_organization_identifier'];
			$values_member['do_not_send_emails'] = $form_data['member_do_not_send_emails'];
			$values_member['notify_owner'] = $form_data['member_notify_owner'];
			$values_member['phone1'] = $form_data['member_phone1'];
			$values_member['phone2'] = $form_data['member_phone2'];
			$values_member['phone3'] = $form_data['member_phone3'];
			$values_member['email1'] = $form_data['member_email1'];
			$values_member['email2'] = $form_data['member_email2'];
			$values_member['email3'] = $form_data['member_email3'];
			$values_member['street'] = $form_data['member_street'];
			$values_member['town'] = $form_data['member_town'];
			$values_member['country'] = $form_data['member_country'];
			$values_member['zip_code'] = $form_data['member_zip_code'];
			$values_member['comment'] = $form_data['member_comment'];
			
			$values_user['id'] = $form_data['user_id'];
			$values_user['name'] = $form_data['user_name'];
			$values_user['middle_name'] = $form_data['user_middle_name'];
			$values_user['surname'] = $form_data['user_surname'];
			$values_user['pre_title'] = $form_data['user_pre_title'];
			$values_user['post_title'] = $form_data['user_post_title'];
			$values_user['member_id'] = $form_data['user_member_id'];
			$values_user['birthday'] = $form_data['user_birthday'];
			$values_user['do_not_call'] = $form_data['user_do_not_call'];
			$values_user['do_not_send_emails'] = $form_data['user_do_not_send_emails'];
			$values_user['notify_owner'] = $form_data['user_notify_owner'];
			$values_user['phone1'] = $form_data['user_phone1'];
			$values_user['phone2'] = $form_data['user_phone2'];
			$values_user['phone3'] = $form_data['user_phone3'];
			$values_user['email1'] = $form_data['user_email1'];
			$values_user['email2'] = $form_data['user_email2'];
			$values_user['email3'] = $form_data['user_email3'];
			$values_user['street'] = $form_data['user_street'];
			$values_user['town'] = $form_data['user_town'];
			$values_user['country'] = $form_data['user_country'];
			$values_user['zip_code'] = $form_data['user_zip_code'];
			$values_user['comment'] = $form_data['user_comment'];
			
			$issaved = true;
			
			$issaved = $issaved && Settings::set('vtiger_domain', $form_data['vtiger_domain']);
			$issaved = $issaved && Settings::set('vtiger_username', $form_data['vtiger_username']);
			$issaved = $issaved && Settings::set('vtiger_user_access_key', $form_data['vtiger_user_access_key']);
			$issaved = $issaved && Settings::set('vtiger_member_fields', json_encode($values_member));
			$issaved = $issaved && Settings::set('vtiger_user_fields', json_encode($values_user));
			
			if ($issaved)
			// if all action were succesfull
			{
				status::success('System variables have been successfully updated.');
			}
			else
			// if not
			{
				status::error('System variables havent been successfully updated.');
			}

			$this->redirect_json_aware('settings/vtiger');
		}

		$view = new View('main');
		$view->title = __('Settings') . ' - ' . __('Vtiger integration');
		$view->content = new View('settings/main');
		$view->content->current = 'vtiger';
		$view->content->content = $this->form->html();
		$view->content->form = $this->form;
		$view->content->headline = __('Vtiger integration');
		
		$view->render(TRUE);
	}

	/**
	 * Validates suffix
	 * 
	 * @param object $input
	 */
	public function valid_suffix($input = null)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		if (!preg_match ("/^\/([A-Za-z0-9\-_]+\/)*$/", $input->value))
		{
			$input->add_error('required', __("Suffix has to start with slash character, has to end with slash character and contains only a-z, 0-9, - and /"));
		}
	}
	
	/**
	 * Validates domain
	 * 
	 * @param object $input
	 */
	public function valid_domain($input = null)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		if (!preg_match ("/^[A-Za-z0-9\-_\.:]+$/", $input->value))
		{
			$input->add_error('required', __("Domain has to contain only a-z, 0-9, -, / and dot characters"));
		}
	}
}
