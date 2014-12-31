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
 * VoIP settings for NFX provider.
 */
class Nfx_Voip_Settings extends Voip_Settings
{	
	/*
	 * @Override
	 */
	public function get_fields()
	{
		$enum_model = new Enum_type_Model();
		
		return array
		(
			//number interval
			'number_interval' => array
			(
				'type'		=> self::TYPE_INPUT,
				'name'		=> __('Number interval'),
				'rules'		=> 'length[19,19]',
				'callback'	=> array('Settings_Controller', 'valid_voip_number_interval')
			),
			//number interval
			'number_exclude' => array
			(
				'type'		=> self::TYPE_INPUT,
				'name'		=> __('Exclude numbers'),
				'rules'		=> 'length[9,100]',
				'callback'	=> array('Settings_Controller', 'valid_voip_number_exclude')
			),
			//number interval
			'sip_server' => array
			(
				'type'		=> self::TYPE_INPUT,
				'name'		=> __('SIP server'),
				'rules'		=> 'length[9,50]'
			),
			// domain
			'domain' => array
			(
				'type'		=> self::TYPE_INPUT,
				'name'		=> __('Domain') . ' ' . __('for webservice'),
				'help'		=> 'domain_nfx',
				'rules'		=> 'length[10,200]'
			),
			// uri
			'uri' => array
			(
				'type'		=> self::TYPE_INPUT,
				'name'		=> __('Uri') . ' ' . __('for webservice'),
				'help'		=> 'uri_nfx',
				'rules'		=> 'length[10,200]'
			),
			// username
			'username' => array
			(
				'type'		=> self::TYPE_INPUT,
				'name'		=> __('Username') . ' ' . __('for webservice'),
				'rules'		=> 'length[5,20]'
			),
			// password
			'password' => array
			(
				'type'		=> self::TYPE_INPUT,
				'name'		=> __('Password') . ' ' . __('for webservice'),
				'rules'		=> 'length[5,20]'
			),
			//fee type
			'fee' => array
			(
				'type'		=> self::TYPE_DROPDOWN,
				'name'		=> __('Tariff group for provider') . '&nbsp;' . 
								help::hint('voip_fee_type'),
				'options'	=> $enum_model->get_values(Enum_type_Model::FEE_TYPE_ID)
			)
		);
	}	
}