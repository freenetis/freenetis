<?php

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

require_once APPPATH."libraries/dbase/Dbase_Table.php";
require_once APPPATH."libraries/dbase/Dbase_Column.php";

/**
 * Handles export of data from system tp user in CSV or XLS format.
 * 
 * @package Controller
 */
class Export_Controller extends Controller
{

	/**
	 * Function exports list of items to csv file.
	 * Rows are separated by newlines and it columns by semicolon.
	 * 
	 * @author Jiri Svitak, Ondřej Fibich
	 * @param string $content	Content of export
	 * @param string $encoding	By default the result is encoded in utf-8 
	 *							and encoding can change this
	 * @param mixed $id			ID of item
	 */
	public function csv($content = null, $encoding = null, $id = null)
	{
		$encodings = array
		(
			'utf-8'			=> 'UTF-8',
			'windows-1250'	=> 'WINDOWS-1250'
		);
		
		// display form only if required
		$form_display = !isset($encodings[$encoding]);

		if ($form_display)
		{
			$form = new Forge();

			$form->set_attr('class', 'form nopopup');

			$form->dropdown('encoding')
					->options($encodings)
					->selected($encoding);

			$form->submit('Submit');
		}

		// form is validate
		if (!$form_display || $form->validate())
		{
			if ($form_display)
			{
				$form_data = $form->as_array();
				$encoding = $form_data['encoding'];
			}

			// each content has specific query
			switch ($content)
			{
				// export for members with filter
				case 'members':

					if (!$this->acl_check_view('Members_Controller', 'members'))
					{
						Controller::error(ACCESS);
					}

					$filter_form = new Filter_form('m');
					$filter_form->autoload();
					
					$member = new Member_Model();

					try
					{
						$items = $member->get_all_members_to_export($filter_form->as_sql());
					}
					catch (Exception $e)
					{
						$items = array();
					}
					
					$filename = __('Members') . '.csv';

					break;

				// export emails
				case 'email_queue_sent':
					
					if (!$this->acl_check_view('Email_queues_Controller', 'email_queue'))
					{
						Controller::error(ACCESS);
					}

					$filter_form = new Filter_form();
					$filter_form->autoload();
					
					$email_queue = new Email_queue_Model();

					try
					{
						$items = $email_queue->get_all_sent_emails_for_export($filter_form->as_sql());
					}
					catch (Exception $e)
					{
						$items = array();
					}

					$filename = __('E-mails') . '.csv';

					break;

				// export for items of subnet
				case 'subnets':

					$subnet_model = new Subnet_Model($id);

					if ($subnet_model->id == 0)
					{
						Controller::error(RECORD);
					}

					if (!$this->acl_check_view('Subnets_Controller', 'subnet'))
					{
						Controller::error(ACCESS);
					}

					$items = $subnet_model->get_items_of_subnet($id);
					$filename = $subnet_model->name . '.csv';

					break;

				// auto export for all tables
				default:

					if (!$this->acl_check_view('Export_Controller', 'all_tables'))
					{
						Controller::error(ACCESS);
					}

					if (empty($content))
					{
						Controller::warning(PARAMETER, __('Bad parameter for export'));
					}

					$filename = __(utf8::ucfirst($content)) . '.csv';

					$content = inflector::singular($content);

					if (!Kohana::auto_load($content . '_Model'))
					{
						Controller::warning(PARAMETER, __('Bad parameter for export'));
					}

					try
					{
						$model = ORM::factory($content);
						$all = $model->find_all();
						$items = array();
						
						// header
						$items[0] = array_keys($model->list_fields());
						
						foreach ($all as $one)
						{
							$items[] = $one->as_array();
						}
						
						unset($all);
					}
					catch (Exception $e)
					{
						Controller::warning(PARAMETER, __('Bad parameter for export'));
					}

					break;
			}

			// empty result?
			if (!count($items))
			{
				status::error('Invalid data - no data available');
			}
			else
			{
				/* Generate file */
				
				// set content header
				header('Content-type: application/csv');
				header('Content-Disposition: attachment; filename="' . $filename . '"');
				
				$is_utf = $encoding == 'utf-8';

				// get headers
				foreach ($items[0] as $key => $value)
				{
					// translation of column titles
					$field = __(utf8::ucfirst(inflector::humanize($key)));
					// file cannot start with ID, otherwise excel
					// and openoffice think that the file is invalid
					if ($field == 'ID')
					{
						$field = __('Number');
					}
					// character encoding
					if (!$is_utf)
					{
						$field = iconv('utf-8', $encoding, $value);
					}
					// output
					echo '"' . $field . '";';
				}

				echo "\n";
				
				// for each data row
				foreach ($items as $line)
				{
					// this foreach writes line
					foreach ($line as $key => $value)
					{				
						// character encoding
						if (!$is_utf)
						{
							$field = iconv('utf-8', $encoding, $value);
						}
						// emails body
						if ($content == 'email_queue_sent' && $key == 'message')
						{
							$value = str_replace('"', '\'', strip_tags($value));
						}
						// output
						echo '"';
						echo $value;
						echo '";';
					}
					echo "\n";
				}

				// do not display view
				die();
			}
		}
		
		$title = __('Export');

		$view = new View('main');
		$view->title = $title;
		$view->content = new View('form');
		$view->content->headline = $title;
		$view->content->form = $form;
		$view->render(TRUE);
	}
    
    /**
	 * Function exports contacts to vCard file
	 * 
	 * @author David Raška
	 */
	public function vcard($export = NULL)
	{
		if (!$this->acl_check_view('Members_Controller', 'members'))
		{
			Controller::error(ACCESS);
		}

		$form = new Forge();

		$form->set_attr('class', 'form nopopup');
		
		$form->dropdown('format')
				->options( array
				(
					'vcard21' => 'vCard 2.1',
					'vcard40' => 'vCard 4.0',
				))
				->selected('vcard40');

		if ($export != 'users')
		{
			$form->checkbox('main_only')
				->label('Export only main users')
				->checked(TRUE);
		}
		
		$form->hidden('export')
				->value($export);
		
		$form->submit('Submit');
		
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			$to_export = $form_data['export'];
			
			$main_only = isset($form_data['main_only']) && $form_data['main_only'] == '1';
					
			$filter_form = new Filter_form();
			$filter_form->autoload();

			$user_model = new User_Model();
			
			$items = array();
			
			try
			{
				if ($to_export === 'users')
				{
					// export all users
					$count = $user_model->count_all_users($filter_form->as_sql());
					
					$items = $user_model->get_all_users(
						0, $count, 'id', 'ASC', $filter_form->as_sql()
					);
				}
				else if ($to_export === 'members')
				{
					// export main users
					$member_model = new Member_Model();
					
					$count = $member_model->count_all_members($filter_form->as_sql());
					
					$members = $member_model->get_all_members(
						0, $count, 'id', 'ASC', $filter_form->as_sql()
					);
					
					$member_ids = array();
					foreach ($members as $m)
					{
						$member_ids[] = $m->id;
					}
					
					if (!empty($member_ids))
					{
						$count = $user_model->count_all_users_of_members($member_ids);
						
						$items = $user_model->get_all_users_of_members($member_ids, 0, $count);
					}
				}
				else if (is_numeric($export))
				{
					// export members users
					$count = $user_model->count_all_users_by_member($export);
					
					$items = $user_model->get_all_users_of_member($export, 0, $count);
				}
				
			}
			catch (Exception $e)
			{
				$items = array();
				die;
				
			}

			// empty result?
			if (!count($items))
			{
				status::error('Invalid data - no data available');
			}
			else
			{
				/* Generate file */
				
				// set content header
				header('Content-type: text/vcard; charset=utf-8');
				header('Content-Disposition: attachment; filename="'.__('Contacts').'.vcf"');

				switch ($form_data['format'])
				{
					case 'vcard21':
						echo self::vcard21($items, $main_only);
						break;
					case 'vcard40':
					default:
						echo self::vcard40($items, $main_only);
				}

				// do not display view
				die();
			}
		}
		
		$title = __('Export contacts');

		$view = new View('main');
		$view->title = $title;
		$view->content = new View('form');
		$view->content->headline = $title;
		$view->content->form = $form;
		$view->render(TRUE);
	}
	
	/**
	 * Function Generates vCard in 4.0 format
	 * 
	 * @param array $users		Array of all users
	 * @param bool $main_only	Export only main users	
	 */
	private function vcard40($users = NULL, $main_only = false)
	{
		$vCard = '';

		/* Generate vCard for each user */
		foreach ($users AS $user)
		{
			/* Skip all users except main users */
			if ($main_only && $user->type != User_Model::MAIN_USER)
			{
				continue;
			}

			$pre_title = empty($user->pre_title) ? '' : "$user->pre_title "; 
			$name = empty($user->name) ? '' : "$user->name ";
			$middle_name = empty($user->middle_name) ? '' : "$user->middle_name ";
			$post_title = empty($user->post_title) ? '' : " $user->post_title"; 

			/* Begining of vCard */
			$vCard .=
				"BEGIN:VCARD\n".
				"VERSION:4.0\n".
				"N:$user->surname;$user->name;$user->middle_name;$user->pre_title;$user->post_title\n".
				"FN:$pre_title$name$middle_name$user->surname$post_title\n";

			$cm = new Contact_Model();
			$contacts = $cm->find_all_users_contacts($user->id);
			$mm = new Member_Model($user->member_id);

			/* Add all contacts of user */
			foreach ($contacts AS $c)
			{
				$unknown = false;

				switch ($c->type)
				{
					case Contact_Model::TYPE_ICQ:
						$vCard .= "X-ICQ:";
						break;
					case Contact_Model::TYPE_JABBER:
						$vCard .= "X-JABBER:";
						break;
					case Contact_Model::TYPE_EMAIL:
						$vCard .= "EMAIL;TYPE=PREF,INTERNET:";
						break;
					case Contact_Model::TYPE_PHONE:
						$vCard .= "TEL;TYPE=HOME,VOICE:+";
						break;
					case Contact_Model::TYPE_SKYPE:
						$vCard .= "X-SKYPE:";
						break;
					case Contact_Model::TYPE_MSN:
						$vCard .= "X-MSN:";
						break;
					case Contact_Model::TYPE_WEB:
						$vCard .= "URL:";
						break;
					default:
						$vCard .= "";
						$unknown = true;
						break;
				}

				if (!$unknown)
				{
					$vCard .= "$c->value\n";
				}
			}
			
			$ap = $mm->address_point;

			$street = ($ap->street != NULL ? $ap->street->street." " : "");
			$street .= $ap->street_number;
			$town = $ap->town->town;
			$zip = $ap->town->zip_code;
			$country = $ap->country->country_name;
			
			$vCard .= "ADR;TYPE=HOME:;;$street;$town;;$zip;$country\n";
			$vCard .= "END:VCARD\n\n";
		}
		
		return $vCard;
	}

	/**
	 * Function Generates vCard in 2.1 format
	 * 
	 * @param array $users		Array of all users
	 * @param bool $main_only	Export only main users	
	 */
	private function vcard21($users = NULL, $main_only = false)
	{
		$vCard = '';

		/* Generate vCard for each user */
		foreach ($users AS $user)
		{
			/* Skip all users except main users */
			if ($main_only && $user->type != User_Model::MAIN_USER)
			{
				continue;
			}

			$name = empty($user->name) ? '' : "$user->name ";

			/* Begining of vCard */
			$vCard .=
				"BEGIN:VCARD\n".
				"VERSION:2.1\n".
				"N:$user->surname;$user->name\n".
				"FN:$name$user->surname\n";

			$cm = new Contact_Model();
			$contacts = $cm->find_all_users_contacts($user->id);
			$mm = new Member_Model($user->member_id);

			/* Add all contacts of user */
			foreach ($contacts AS $c)
			{
				$unknown = false;

				switch ($c->type)
				{
					case Contact_Model::TYPE_ICQ:
						$vCard .= "X-ICQ:";
						break;
					case Contact_Model::TYPE_JABBER:
						$vCard .= "X-JABBER:";
						break;
					case Contact_Model::TYPE_EMAIL:
						$vCard .= "EMAIL;PREF;INTERNET:";
						break;
					case Contact_Model::TYPE_PHONE:
						$vCard .= "TEL;HOME;VOICE:+";
						break;
					case Contact_Model::TYPE_SKYPE:
						$vCard .= "X-SKYPE:";
						break;
					case Contact_Model::TYPE_MSN:
						$vCard .= "X-MSN:";
						break;
					case Contact_Model::TYPE_WEB:
						$vCard .= "URL:";
						break;
					default:
						$vCard .= "";
						$unknown = true;
						break;
				}

				if (!$unknown)
				{
					$vCard .= "$c->value\n";
				}
			}
			
			$ap = $mm->address_point;

			$street = ($ap->street != NULL ? $ap->street->street." " : "");
			$street .= $ap->street_number;
			$town = $ap->town->town;
			$zip = $ap->town->zip_code;
			$country = $ap->country->country_name;
			
			$vCard .= "ADR;HOME:;;$street;$town;;$zip;$country\n";
			$vCard .= "END:VCARD\n\n";
		}
		
		return $vCard;
	}
	
	/**
	 * Function returns organization logo for export
	 * 
	 * @author David Raska
	 */
	public function logo()
	{
		$logo = Settings::get('registration_logo');
		
		if (!empty($logo) && file_exists($logo))
		{
			download::force($logo);
		}
	}
	
	/**
	 * Function returns organization stamp for export
	 * 
	 * @author Michal Kliment
	 */
	public function stamp()
	{
		$logo = Settings::get('registration_stamp');
		
		if (!empty($logo) && file_exists($logo))
		{
			download::force($logo);
		}
	}
	
	/**
	 * Function to export invoice in isdoc format
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_id	id of invoice to export
	 */
	public function invoice_isdoc($invoice_id)
	{
		if (!$invoice_id)
			Controller::error(PARAMETER);
		
		$invoice = new Invoice_Model($invoice_id);

		if (!$invoice->id)
			Controller::error (RECORD);
		
		// access rights
		if (!$this->acl_check_view('Invoices_Controller', 'invoices', $invoice->member_id))
			Controller::Error(ACCESS);
		
		//cant export invoice with no items
		if ($invoice->invoice_items->count() == 0) {
			status::error('Error - cannot export invoice with no items');
			url::redirect('invoices/show/' . $invoice_id);
		}
	
		//create an array of constants
		$const = array(
			'version'		=> '1.0',
			'encoding'		=> 'utf-8',
			'namespace'		=> 'http://isdoc.cz/namespace/invoice',
			'isdoc_version' => '5.3.1',
			'vat_method'	=> 0,
			'guid'			=> guid::getGUID()
		);
		
		//set header
		header('Content-type: "text/xml"; charset="utf8"');
		header('Content-disposition: attachment; filename=inv_isdoc_' 
				. $invoice->invoice_nr . '.isdoc');

		$view = new View('export/invoice_isdoc');
		$view->const = $const;
		$view->invoice = $invoice;
		$view->render(TRUE);
	}
	
	/**
	 * Function exports list of invoices to XML
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_id	id of invoice to export
	 */
	public function invoice_pxml($invoice_id = null)
	{
		//access rights
		if (!$this->acl_check_view('Invoices_Controller', 'invoices'))
			Controller::error(ACCESS);
		
		//export one invoice or filtered selection
		if(!empty($invoice_id) && is_numeric($invoice_id))
			$filter = 'iv.id = ' . $invoice_id;
		else
		{
			$filter_form = new Filter_form('iv');
			$filter_form->autoload();
			$filter = $filter_form->as_sql();
		}

		$invoice_model = new Invoice_Model();

		try
		{
			$invoices = $invoice_model->get_all_invoices_export($filter);
		}
		catch (Exception $e)
		{
			Controller::error(RECORD);		
		}

		//no invoices selected
		if ($invoices->count() == 0) {
			status::error('Invalid data - no data available');
			url::redirect('invoices/show_all/');
		}
		
		//cant export invoice with no items
		foreach ($invoices as $invoice)
			if ($invoice->comments_count == 0) {
				status::error('Error - cannot export invoice with no items');
				url::redirect('invoices/show/' . $invoice->id);
			}
		
		//organization identifier must be set
		$association = new Member_Model(Member_Model::ASSOCIATION);
		
		if (!$association->organization_identifier) {
			status::error('Error - organization identifier must be set');
			url::redirect('invoices/show_all/');
		}
		
		if ($invoices->count() == 1)
		{
			$invoices->rewind();
			$filename = $invoices->current()->invoice_nr;
		}
		else
			$filename = date("Y-m-d_H-i-s");

		//create an array of constants
		$const = array(
			'version'		=> '1.0',
			'encoding'		=> 'utf-8',
			'id'			=> 'inv_xml_' . $filename,
			'org_id'		=> $association->organization_identifier,
			'application'	=> Settings::get('title'),
			'currency'		=> Settings::get('currency'),
			'invoice_ver'	=> '2.0',
			'data_ns'		=> 'http://www.stormware.cz/schema/version_2/data.xsd',
			'invoice_ns'	=> 'http://www.stormware.cz/schema/version_2/invoice.xsd',
			'type_ns'		=> 'http://www.stormware.cz/schema/version_2/type.xsd'
		);
		
		//set header
		header('Content-type: "text/xml"; charset="utf8"');
		header('Content-disposition: attachment; filename=' 
				. $const['id'] . '.xml');
		
		$view = new View('export/invoice_pxml');
		$view->const = $const;
		$view->invoices = $invoices;
		$view->render(TRUE);
	}
	
	/**
	 * Function to export invoice(s) in dbase format
	 * 
	 * @author Jan Dubina
	 * @param integer $type	issued/received invoices see Invoice_Model
	 * @param integer $invoice_id	id of invoice to export
	 */
	public function invoice_dbf($type, $invoice_id = null)
	{
		// access rights
		if (!$this->acl_check_view('Invoices_Controller', 'invoices'))
			Controller::Error(ACCESS);

		//get an array of field names
		$fields = Invoice_template_Model::$fields;
		
		//check type parameter
		if ($type != Invoice_Model::TYPE_ISSUED)
			$type = Invoice_Model::TYPE_RECEIVED;
		
		//get invoice/s
		if (!empty($invoice_id) && is_numeric($invoice_id))
			$filter = 'iv.id = ' . $invoice_id;
		else
		{
			$filter_form = new Filter_form('iv');
			$filter_form->autoload();
			$filter = $filter_form->as_sql();
		}

		$invoice_model = new Invoice_Model();
		
		try
		{
			$invoices = $invoice_model->get_all_invoices_export($filter);
		}
		catch (Exception $e)
		{
			Controller::error(PARAMETER);		
		}

		//no invoices selected
		if ($invoices->count() == 0) 
		{
			status::error('Invalid data - no data available');
			url::redirect('invoices/show_all/');
		}
		
		//cant export invoice with no items
		foreach ($invoices as $invoice)
			if ($invoice->comments_count == 0) {
				status::error('Error - cannot export invoice with no items');
				url::redirect('invoices/show/' . $invoice->id);
			}
			
		if ($invoices->count() == 1)
		{
			$invoices->rewind();
			$filename = $invoices->current()->id;
		}
		else
			$filename = date("dm");
			
		//create an array of columns
		$columns = array(
			array($fields['type'], Dbase_Column::DBFFIELD_TYPE_CHAR, 254),
			array($fields['payment_method'], Dbase_Column::DBFFIELD_TYPE_CHAR, 254),
			array($fields['pm_code'], Dbase_Column::DBFFIELD_TYPE_NUMERIC, 20, 5),
			array($fields['invoice_nr'], Dbase_Column::DBFFIELD_TYPE_CHAR, 11),
			array($fields['account_assignment'], Dbase_Column::DBFFIELD_TYPE_CHAR, 254),
			array($fields['var_sym'], Dbase_Column::DBFFIELD_TYPE_CHAR, 20),
			array($fields['con_sym'], Dbase_Column::DBFFIELD_TYPE_CHAR, 4),
			array($fields['spec_sym'], Dbase_Column::DBFFIELD_TYPE_CHAR, 20),
			array($fields['date_inv'], Dbase_Column::DBFFIELD_TYPE_DATE),
			array($fields['date_due'], Dbase_Column::DBFFIELD_TYPE_DATE),
			array($fields['date_vat'],Dbase_Column::DBFFIELD_TYPE_DATE),
			array($fields['order_nr'], Dbase_Column::DBFFIELD_TYPE_CHAR, 16),
			array($fields['order_date'],Dbase_Column::DBFFIELD_TYPE_DATE),
			array($fields['price_none'], Dbase_Column::DBFFIELD_TYPE_NUMERIC, 20, 5),
			array($fields['price_low'], Dbase_Column::DBFFIELD_TYPE_NUMERIC, 20, 5),
			array($fields['price_low_vat'], Dbase_Column::DBFFIELD_TYPE_NUMERIC, 20, 5),
			array($fields['price_high'], Dbase_Column::DBFFIELD_TYPE_NUMERIC, 20, 5),
			array($fields['price_high_vat'], Dbase_Column::DBFFIELD_TYPE_NUMERIC, 20, 5),
			array($fields['price_sum'], Dbase_Column::DBFFIELD_TYPE_NUMERIC, 20, 5),
			array($fields['rounding_amount'], Dbase_Column::DBFFIELD_TYPE_NUMERIC, 20, 5),
			array($fields['price_liq'], Dbase_Column::DBFFIELD_TYPE_NUMERIC, 20, 5),
			array($fields['company'], Dbase_Column::DBFFIELD_TYPE_CHAR, 96),
			array($fields['name'], Dbase_Column::DBFFIELD_TYPE_CHAR, 32),
			array($fields['street'], Dbase_Column::DBFFIELD_TYPE_CHAR, 64),
			array($fields['zip_code'], Dbase_Column::DBFFIELD_TYPE_CHAR, 15),
			array($fields['town'], Dbase_Column::DBFFIELD_TYPE_CHAR, 45),
			array($fields['country'], Dbase_Column::DBFFIELD_TYPE_CHAR, 254),
			array($fields['organization_identifier'], Dbase_Column::DBFFIELD_TYPE_CHAR, 15),
			array($fields['vat_organization_identifier'], Dbase_Column::DBFFIELD_TYPE_CHAR, 18),
			array($fields['email'], Dbase_Column::DBFFIELD_TYPE_CHAR, 98),
			array($fields['phone'], Dbase_Column::DBFFIELD_TYPE_CHAR, 40),
			array($fields['account_nr'], Dbase_Column::DBFFIELD_TYPE_CHAR, 34),
			array($fields['bank_code'], Dbase_Column::DBFFIELD_TYPE_CHAR, 11),
			array($fields['currency'], Dbase_Column::DBFFIELD_TYPE_CHAR, 254),
			array($fields['note'], Dbase_Column::DBFFIELD_TYPE_CHAR, 250)
		);
		
		$records = array();

		//create an array of records
		foreach ($invoices as $invoice) {
			if ($invoice->invoice_type == $type)
			{
				$inv = new Invoice_Model($invoice->id);
				
				$record = array();

				$record[$fields['type']] = 'Faktura';
				
				switch ($invoice->payment_method) {
					case Invoice_Model::PM_CASH:
						$record[$fields['payment_method']] = 'hotově';
						$record[$fields['pm_code']] = 2;
						break;
					case Invoice_Model::PM_CARD:
						$record[$fields['payment_method']] = 'plat.kartou';
						$record[$fields['pm_code']] = 5;
						break;
					case Invoice_Model::PM_TRANSFER:
						$record[$fields['payment_method']] = 'příkazem';
						$record[$fields['pm_code']] = 1;
						break;
					case Invoice_Model::PM_COD:
						$record[$fields['payment_method']] = 'dobírkou';
						$record[$fields['pm_code']] = 4;
						break;
					case Invoice_Model::PM_CHEQUE:
						$record[$fields['payment_method']] = 'šekem';
						$record[$fields['pm_code']] = 8;
						break;
					case Invoice_Model::PM_POSTAL_ORDER:
						$record[$fields['payment_method']] = 'složenkou';
						$record[$fields['pm_code']] = 3;
						break;
					default:
						$record[$fields['payment_method']] = null;
						break;
				}
				
				$record[$fields['account_assignment']] = (!empty($invoice->pohoda) ? 
											$invoice->pohoda : 'Bez');
				$record[$fields['note']] = $invoice->note;
				$record[$fields['invoice_nr']] = $invoice->invoice_nr;
				$record[$fields['date_inv']] = $invoice->date_inv;
				$record[$fields['date_due']] = $invoice->date_due;
				$record[$fields['date_vat']] = $invoice->date_vat;

				if (!empty($invoice->order_nr))
				{
					$record[$fields['order_nr']] = $invoice->order_nr;
					$record[$fields['order_date']] = $invoice->date_inv;
				}

				if ($invoice->payment_method == Invoice_Model::PM_TRANSFER ||
						$invoice->payment_method == Invoice_Model::PM_POSTAL_ORDER)
				{
					if (!empty($invoice->account_nr)) {
						@list($account_nr, $bank_code) = explode('/', $invoice->account_nr);
						$record[$fields['account_nr']] = $account_nr;
						$record[$fields['bank_code']] = $bank_code;
					}
					if (!empty($invoice->con_sym))
						$record[$fields['con_sym']] = str_pad($invoice->con_sym, 4, '0', STR_PAD_LEFT);

					if (!empty($invoice->var_sym))
						$record[$fields['var_sym']] = $invoice->var_sym;

					if (!empty($invoice->spec_sym))
						$record[$fields['spec_sym']] = $invoice->spec_sym;
				}

				$prices = $inv->get_vat_prices();

				$record[$fields['price_none']] = $prices[Vat_rate_Model::ZERO_RATE]['price'];
				$record[$fields['price_low']] = $prices[Vat_rate_Model::FIRST_REDUCED_RATE]['price'];
				$record[$fields['price_low_vat']] = $prices[Vat_rate_Model::FIRST_REDUCED_RATE]['vat'];
				$record[$fields['price_high']] = $prices[Vat_rate_Model::STANDARD_RATE]['price'];
				$record[$fields['price_high_vat']] = $prices[Vat_rate_Model::STANDARD_RATE]['vat'];

				$rounded = Invoice_Model::get_rounded_price($inv->get_total_price_vat(), $invoice->rounding_type);
				
				$record[$fields['price_sum']] = $rounded;
				$record[$fields['price_liq']] = $rounded;
				$record[$fields['rounding_amount']] = round($rounded - $inv->get_total_price_vat(), 2);

				if ($invoice->invoice_type == Invoice_Model::TYPE_RECEIVED &&
						empty($invoice->partner_company))
				{
					$record[$fields['company']] = $invoice->partner_name;
				}
				else
				{
					$record[$fields['company']] = $invoice->partner_company;
					$record[$fields['name']] = $invoice->partner_name;
				}
				
				$record[$fields['street']] = address::street_join($invoice->partner_street, 
																	$invoice->partner_street_number);	
				$record[$fields['zip_code']] = $invoice->partner_zip_code;
				$record[$fields['town']] = $invoice->partner_town;
				$record[$fields['country']] = $invoice->partner_country_code2;
				$record[$fields['organization_identifier']] = $invoice->partner_organization_identifier;
				$record[$fields['vat_organization_identifier']] = $invoice->partner_vat_organization_identifier;
				$record[$fields['phone']] = $invoice->partner_phone_number;
				$record[$fields['email']] = $invoice->partner_email;

				if ($invoice->currency != Settings::get('currency'))
					$record[$fields['currency']] = $invoice->currency;

				$records[] = $record;
			}
		}

		//all selected invoices have different type than selected 
		if (empty($records)) {
			status::error('Invalid data - no data available');
			url::redirect('invoices/show_all/');
		}
		
		//create dbase table
		$dbf_table = new Dbase_Table();
		$dbf_contents = $dbf_table->create_table($columns, $records);
		
		//set header
		header('Content-Type: application/dbf');
		header('Content-Disposition: attachment; filename=idbf' . $filename . '.dbf');
		header('Content-Description: PHP Generated Data');
		echo $dbf_contents;
	}
	
	/**
	 * Function to export invoice in eForm format
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_id	id of invoice to export
	 */
	public function invoice_eform($invoice_id)
	{
		// access rights
		if (!$this->acl_check_view('Invoices_Controller', 'invoices'))
			Controller::Error(ACCESS);
		
		if (!$invoice_id)
			Controller::error(PARAMETER);
		
		$invoice = new Invoice_Model($invoice_id);

		if (!$invoice->id)
			Controller::error (RECORD);
		
		//cant export invoice with no items
		if ($invoice->invoice_items->count() == 0) {
			status::error('Error - cannot export invoice with no items');
			url::redirect('invoices/show/' . $invoice->id);
		}
	
		//create an array of constants
		$const = array(
			'version'			=> '1.0',
			'encoding'			=> 'CP852',
			'eform_version'		=> '1.3',
			'invoice_version'	=> '1.5',
		);
		
		//create an array of encodings
		$enc = array(
			'in'	=> 'UTF-8',
			'out'	=> 'CP852'
		);

		//set header
		header('Content-type: "text/xml"; charset="windows-1250"');
		header('Content-disposition: attachment; filename=inv_eform_' 
											. $invoice->invoice_nr . '.xph');
		
		$view = new View('export/invoice_eform');
		$view->const = $const;
		$view->invoice = $invoice;
		$view->enc = $enc;
		$view->render(TRUE);
	}
	
	/**
	 * Function returns invoice in html.
	 * 
	 * @author Jan Dubina
	 * @param Invoice_Model $invoice
	 * 
	 * @return string invoice in html
	 */
	private static function get_invoice_html($invoice)
	{
		$prices = $invoice->get_vat_prices();
			
		$page_width = '18cm';
		$page_height = '25.5cm';
		
		// html head
		$page = '<!doctype html><html>';
		$page .= '<head>';
		$page .= "<title>".__('Invoice'). '</title>';
		$page .= "<STYLE type=\"text/css\">
					p { font-size: 10px; padding: 0; margin: 0}
					table { font-size:12px; width:100%; border-collapse:collapse; }
					td { vertical-align:top; }
					table.main { border:1px solid black; height:25cm; min-height:25cm; }
					table.main td { padding:10px 25px 5px 25px; border:1px solid black; }
					table.main td.bold { border:3px solid black; }
					table.main td.nopad { padding:10px 0px 5px 0px; }
					table.main td.foot { padding:10px 0px 70px 25px; }
					table.main td.middle { height:100%; min-height:100%; }
					table.in { width:7.6cm; border:none; }
					table.in td { padding:0px; border:none; }
					table.in td.right { width:50%; text-align:right; }
					table.in td.paym { width:2cm; text-align:right; }
					table.in td.date { width:2cm; border: 1px solid black; text-align:center; }
					table.in td.ba { width:2cm; padding:0px; border:none; }
					table.in td.account { width:4cm; text-align:right; border: 1px solid black; padding-right: 5px; }
					table.in td.bank { width:1.5cm; border: 1px solid black; padding-left: 5px; }
					table.in2 { height:100%; min-height:100%; }
					table.in2 td { padding:0px; border:none; }
					table.in2 td.issuer { width:1.5cm; }
					table.in2 td.text { height:100%; min-height:100%; vertical-align:bottom; }
					table.items { width:17.96cm; border:none; }
					table.items td { border:none; padding: 1px; padding-right: 10px; text-align:right; }
					table.items td.dname { width:30%; text-align:left; padding:0px 0px 5px 25px; }
					table.items td.quan { width:8%; padding-bottom:5px; }
					table.items td.unitp { width:10%; padding-bottom:5px }
					table.items td.disc { width:6%; padding-bottom:5px }
					table.items td.price { padding-bottom:5px }
					table.items td.vatp { width:7%; padding-bottom:5px }
					table.items td.vat { padding-bottom:5px }
					table.items td.total { width:15%; padding:0px 25px 5px 0px; }
					table.items td.right {  padding-right:25px; }
					table.items td.left {  padding-left:25px; text-align:left; }
					table.items td.last { border-top: 1px solid black; padding: 5px 10px 2px 0px; }
					table.items td.lastright { border-top: 1px solid black; padding:5px 25px 2px 0px; }
					table.items td.lastleft { border-top: 1px solid black; padding:5px 0px 2px 25px; text-align:left; }
					table.items td.text {  padding:10px 25px 10px 25px; text-align:left; border-top: 1px solid black; }
					table.items td.recap {  width:40%; padding:0px 0px 0px 25px; text-align:left; }
					table.head { font-size:18px; border:none; }
					table.head td.right { text-align:right; }
				  </STYLE>";
		$page .= '</head>';
		$page .= '<body>';
		$page .= '<div style="width: ' . $page_width . 
							'; height: ' . $page_height . 
							'; min-height: ' . $page_height . ';">';

		//header
		$page .= '<table class="head">';
		$page .= '<tr><td><b>' .$invoice->assoc_name . '</b></td>';
		$page .= '<td class="right"><b>';
		$page .= __('Tax invoice no');
		$page .= '&nbsp;' . $invoice->invoice_nr . '</b></td></tr>';
		$page .= '</table>';
		
		//main table
		$page .= '<table class="main">';
		$page .= '<tr><td rowspan=3>';
		
		//contractor
		$page .= '<p>' . __('Contractor') . '</p>';
		
		//logo
		$logo = Settings::get('registration_logo');
		$logo_exists = file_exists($logo);
		
		if ($logo_exists)
		{
			$page .= '<table class="in"><tr><td>' .
					'<img src="' . url_lang::base() . 'export/logo" alt="logo">' .
					'</td><td>';
		}
		
		//association info
		$page .= '<b>' . $invoice->assoc_name . '<br>';
		$page .= $invoice->assoc_street . ' ' .
				$invoice->assoc_street_number . '<br>';
		$page .= $invoice->assoc_town .
					', ' . $invoice->assoc_zip_code . '</b><br><br>';
		
		$page .= __('Organization identifier') . ':&nbsp;' . 
					$invoice->assoc_organization_identifier . '<br>';
		$page .= __('VAT organization identifier') . ':&nbsp;' . 
					$invoice->assoc_vat_organization_identifier . '<br>';
		
		$page .= __('Phone') . ':&nbsp;' . $invoice->assoc_phone_number . '<br>';
		$page .= __('E-mail') . ':&nbsp;' . $invoice->assoc_email . '<br>';
		
		if ($logo_exists)
		{
			$page .= '</td></tr></table>';
		}
		
		//account number
		$account_nr = null;
		$bank_code = null;

		if (!empty($invoice->account_nr))
			@list($account_nr, $bank_code) = explode('/', $invoice->account_nr);
		
		$page .= '<br>';
		$page .= '<table class="in">';
		$page .= '<tr><td class="ba">' . __('Account number') . ':</td>';
		$page .= '<td class="account">' . $account_nr . '</td>';
		$page .= '<td class="bank">' . $bank_code . '</td></tr>';
		$page .= '</table>';
		$page .= '<br>';
		
		//payment type
		$invoice_model = new Invoice_Model();
		
		$page .= '<table class="in">';
		$page .= '<tr><td>' . __('Payment method') . ':</td>';
		$page .= '<td class="paym">' . $invoice_model->get_payment_method($invoice->payment_method) . '</td></tr>';
		
		//dates
		$page .= '<tr><td>' . __('Issue date') . ':</td>';
		$page .= '<td class="date">' . 
					date('d.m.Y', strtotime($invoice->date_inv)) . '</td></tr>';

		$page .= '<tr><td>' . __('Payment date') . ':</td>';
		$page .= '<td class="date">' . 
					date('d.m.Y', strtotime($invoice->date_due)) . '</td></tr>';

		$page .= '<tr><td>' . __('vat date') . ':</td>';
		$page .= '<td class="date">' . 
					date('d.m.Y', strtotime($invoice->date_vat)) . '</td></tr></table>';
		$page .= '</td>';
		
		//variable, specific, constant symbols and order number
		$page .= '<td>';
		$page .= '<table class="in">';
		$page .= '<tr><td>' . __('Variable symbol') . ':</td>';
		$page .= '<td class="right">' . $invoice->var_sym . '</td></tr>';
		$page .= '<tr><td>' . __('Specific symbol') . ':</td>';
		$page .= '<td class="right">' . $invoice->spec_sym . '</td></tr>';
		$page .= '<tr><td>' . __('Constant symbol') . ':</td>';
		$page .= '<td class="right">' . $invoice->con_sym . '</td></tr>';
		$page .= '<tr><td>' . __('Order nr.') . ':</td>';
		$page .= '<td class="right">' . $invoice->order_nr . '</td></tr>';
		$page .= '</table>';
		$page .= '</td></tr>';
		
		//partner info
		$page .= '<tr><td class="bold"><p>';
		$page .= __('Customer');
				
		$page .= '</p>';
		$page .= '<b>' . $invoice->partner_name . '<br>';
		$page .= $invoice->partner_street . ' ' .
				$invoice->partner_street_number. '<br>';
		$page .= $invoice->partner_town .
					', ' . $invoice->partner_zip_code . '</b><br><br>';
		
		$page .= __('Organization identifier') . ':&nbsp;' . 
					$invoice->partner_organization_identifier . '<br>';
		$page .= __('VAT organization identifier') . ':&nbsp;' . 
					$invoice->partner_vat_organization_identifier;

		$page .= '</td></tr>';
		
		//end recipient
		$page .= '<tr><td>';
		$page .= '<p>';
		$page .= __('End recipient');
		$page .= '</p>';
		$page .= '<br><br><br>';
		$page .= '</td></tr>';
		
		//items header
		$page .= '<tr><td colspan="2" class="nopad">';
		$page .= '<table class="items"><tr>';
		$page .= '<td class="dname">' . __('Delivery name') . '</td>';
		$page .= '<td class="quan">' . __('Quantity') . '</td>';
		$page .= '<td class="unitp">' . __('Unit price') . '</td>';
		$page .= '<td class="disc">' . __('Discount') . '</td>';
		$page .= '<td class="price">' . __('Price') . '</td>';
		$page .= '<td class="vatp">%&nbsp;' . __('VAT') . '</td>';
		$page .= '<td class="vat">' . __('VAT') . '</td>';
		$page .= '<td class="total">' . __($invoice->currency) . '&nbsp;' . 
						__('Total') . '</td>';
		$page .= '</tr>';
		
		//invoice text
		$page .= '<tr><td colspan="8" class="text">';
		$page .= $invoice->text . '</td></tr>';
		
		foreach ($invoice->invoice_items as $item)
		{
			$unit_price = money::get_price($item->price, $item->vat_included, 
											$item->vat_rate->vat_rate, 
											$invoice->discount);
			$price = money::get_price($item->price * $item->quantity,
										$item->vat_included, 
										$item->vat_rate->vat_rate, 
										$invoice->discount);
			$vat = money::get_vat($item->price * $item->quantity,
									$item->vat_included, 
									$item->vat_rate->vat_rate, 
									$invoice->discount);
			
			$page .= '<tr>';
			$page .= '<td class="left">' . $item->name . '</td>';
			$page .= '<td>' . $item->quantity . '</td>';
			$page .= '<td>' . money::format($unit_price) . '</td>';
			$page .= '<td>' . $invoice->discount * 100 . '%</td>';
			$page .= '<td>' . money::format($price) . '</td>';
			$page .= '<td>' . $item->vat_rate->vat_rate_perc . '%</td>';
			$page .= '<td>' . money::format($vat) . '</td>';
			$page .= '<td class="right">' . money::format($price + $vat) . '</td>';
			$page .= '</tr>';
		}
		
		$total_price_vat = $invoice->get_total_price_vat();
		
		$total_rounded_price_vat = Invoice_Model::get_rounded_price(
			$total_price_vat,
			$invoice->rounding_type
		);
		
		$rounding_amount = round($total_rounded_price_vat - $total_price_vat, 2);
		
		//items total
		$page .= '<tr>';
		$page .= '<td class="lastleft">' . __('Items total') . '</td>';
		$page .= '<td class="last"></td>';
		$page .= '<td class="last"></td>';
		$page .= '<td class="last"></td>';
		$page .= '<td class="last">' . money::format($invoice->get_total_price()) . '</td>';
		$page .= '<td colspan="2"  class="last">' . money::format($invoice->get_total_vat()) . '</td>';
		$page .= '<td class="lastright">' . money::format($total_price_vat) . '</td>';
		$page .= '</tr>';
		$page .= '<tr>';
		$page .= '<td colspan="7" class="left">' . __('Rounding') . '</td>';
		$page .= '<td class="right">' . money::format($rounding_amount) . '</td>';
		$page .= '</tr>';
		$page .= '<tr>';
		$page .= '<td colspan="7" class="left"><b>' . __('Amount to pay') . '</b></td>';
		$page .= '<td class="right"><b>' . money::format($total_rounded_price_vat) . '</b></td>';
		$page .= '</tr>';
		$page .= '</table></td></tr>';
		
		//issuer
		$user_model = new User_Model();
		$emails = $user_model->get_user_emails($invoice->issuer_id);
		$email = $emails->current()->email;
		
		$page .= '<tr><td colspan="2" class="middle">';
		$page .= '<table class="in2"><tr>';		
		$page .= '<td class="issuer">' . __('Issued by') . ':</td>';
		$page .= '<td>' . $invoice->issuer->name . '&nbsp;' . 
					$invoice->issuer->surname . '</td>';
		$page .= '</tr>';
		$page .= '<tr>';
		$page .= '<td></td>';
		$page .= '<td>' . $email . '</td>';
		$page .= '</tr>';
		$page .= '<tr>';
		$page .= '<td></td>';
		$page .= '<td>';
		
		if (file_exists(Settings::get('registration_stamp')))
		{	
			$page .= '<img src="' . url_lang::base() . 'export/stamp" alt="stamp">';
		}
		
		$page .= '</td>';
		$page .= '</tr>';
		$page .= '<tr><td colspan="2" class="text">';
		$page .= Settings::get('invoice_info_text');
		$page .= '</td></tr></table>';
		$page .= '</td></tr>';
		
		//recapitulation
		$page .= '<tr><td colspan="2" class="nopad">';
		$page .= '<table class="items"><tr>';
		$page .= '<td rowspan="4" class="recap">' . __('Tax recapitulation in') . '&nbsp;' . __($invoice->currency) . ':</td>';
		$page .= '<td>' . __('Tax base in') . '&nbsp;' . __($invoice->currency) . '</td>';
		$page .= '<td>' . __('Rate') . '</td>';
		$page .= '<td>' . __('Tax in') . '&nbsp;' . __($invoice->currency) . '</td>';
		$page .= '<td class="right">' . __('Total with tax in') . '&nbsp;' . __($invoice->currency) . '</td>';
		$page .= '</tr>';

		foreach ($prices as $rate)
		{
			$page .= '<tr>';
			$page .= '<td>' . money::format($rate['price']) . '</td>';
			$page .= '<td>' . $rate['vat_rate_perc'] . '%</td>';
			$page .= '<td>' . money::format($rate['vat']) . '</td>';
			$page .= '<td class="right">' . money::format($rate['price_vat']) . '</td>';
			$page .= '</tr>';
		}
		
		$page .= '</table></td></tr>';
		
		//footer
		$page .= '<tr><td class="foot">' . __('Served to') . ':</td>';
		$page .= '<td class="foot">'; 
		$page .= __('Stamp');
		
		$page .= ':</td></tr>';
		$page .= '</table></div>';
		
		$page .= '<div style="float:left;font-size: 10px">';
		$page .= __('Generated by') . ' ' . Settings::get('title') . '.' . '</div>';
		$page .= '</body></html>';
		
		return $page;
	}
	
	/**
	 * Function exports invoice in html
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_id
	 */
	public function invoice_html($invoice_id)
	{
		if (!$invoice_id)
			Controller::error(PARAMETER);
		
		$invoice = new Invoice_Model($invoice_id);

		if (!$invoice->id)
			Controller::error (RECORD);
		
		// access rights
		if (!$this->acl_check_view('Invoices_Controller', 'invoices', $invoice->member_id))
			Controller::Error(ACCESS);

		echo self::get_invoice_html($invoice);
	}
	
	/**
	 * Function exports invoice in pdf format
	 * 
	 * @author Jan Dubina
	 * @param integer $invoice_id
	 */
	public function invoice_pdf($invoice_id)
	{
		if (!$invoice_id)
			Controller::error(PARAMETER);
		
		$invoice = new Invoice_Model($invoice_id);

		if (!$invoice->id)
			Controller::error (RECORD);
		
		// access rights
		if (!$this->acl_check_view('Invoices_Controller', 'invoices', $invoice->member_id))
			Controller::Error(ACCESS);
		
		$data = self::invoice_pdf_as_string($invoice);
		
		$filename = url::title(__('Invoice').'-'.$invoice->invoice_nr).'.pdf';
		
		//set headers
		header('Content-Disposition: attachment; filename="'.$filename.'"');
		header('Content-Type: application/pdf');
		header('Connection: close');

		//send file data
		echo $data;
	}
	
	/**
	 * Function returns invoice in PDF format as string
	 * 
	 * @author Jan Dubina
	 * 
	 * @param Invoice_Model $invoice
	 * @return string
	 */
	public static function invoice_pdf_as_string($invoice)
	{	
		// include pdf library
		require_once(APPPATH.'vendors/mpdf/mpdf.php');
		
		// get HTML content
		$html = self::get_invoice_html($invoice);
		
		// logo image change (cannot load image from export/logo)
		$html = str_replace(
				url_lang::base() . 'export/logo',
				Settings::get('registration_logo'),
				$html
		);
		
		// stamp image change (cannot load image from export/stamp)
		$html = str_replace(
				url_lang::base() . 'export/stamp',
				Settings::get('registration_stamp'),
				$html
		);
		
		// transform it to PDF
		$mpdf = new mPDF('utf-8', 'A4');
		$mpdf->WriteHTML($html);
		
		return $mpdf->Output('', 'S');
	}
	
	/**
	 * Function returns voucher in html.
	 * 
	 * @author Jan Dubina
	 * @param Voucher_Model $voucher
	 * 
	 * @return string voucher in html
	 */
	private static function get_voucher_html($voucher)
	{
		$issuer = new User_Model($voucher->issuer_id);
		
		$price = Vouchers_Controller::get_total($voucher->id);
			
		$page_width = '18cm';
		
		// html head
		$page = "<!doctype html><html>";
		$page .= "<head>";
		$page .= "<title>".__('Receipt voucher'). '</title>';
		$page .= "<STYLE type=\"text/css\">
					p { font-size: 10px; padding: 0; margin: 0}
					table { width:100%; border-collapse:collapse; }
					td { vertical-align:top; width:50%; }
					table.main { font-size:12px; border:1px solid black; }
					table.main td { padding:10px 25px 5px 25px; border:1px solid black; }
					table.main td.bold { border:3px solid black; }
					table.main td.sig { padding:10px 0px 100px 25px; }
					table.in { width:7.5cm; border:none; }
					table.in td { padding:0px; border:none; }
					table.in td.right { text-align:right; }
					table.head{ border:none; }
					table.head td.right { text-align:right; }
				  </STYLE>";
		$page .= "</head>";
		$page .= '<body>';
		$page .= '<div style="font-size:18px; width: ' . $page_width . ';">';

		//header
		$page .= '<table class="head">';
		$page .= '<tr><td><b>' . $voucher->assoc_name . '</b></td>';
		$page .= '<td class="right"><b>';
		
		if ($voucher->voucher_type == Voucher_Model::TYPE_RECEIPT)
			$page .= __('Receipt voucher no.');
		else
			$page .= __('Issued voucher no.');
			
		$page .= '&nbsp;' . $voucher->voucher_nr . '</b></td></tr>';
		$page .= '</table>';
		
		//main table
		$page .= '<table class="main">';
		$page .= '<tr><td>';
		
		//association info
		$page .= '<p>' . __('Company') . '</p>';
		
		//logo
		$logo = Settings::get('registration_logo');
		$logo_exists = file_exists($logo);
		
		if ($logo_exists)
		{
			$page .= '<table class="in"><tr><td>' .
					'<img src="' . url_lang::base() . 'export/logo" alt="logo">' .
					'</td><td>';
		}
		
		$page .= '<b>' . $voucher->assoc_name . '<br>';
		$page .= $voucher->assoc_street . ' ' .
				$voucher->assoc_street_number . '<br>';
		$page .= $voucher->assoc_town .
					', ' . $voucher->assoc_zip_code . '</b><br><br>';
		
		$page .= __('Organization identifier') . ':&nbsp;' . 
					$voucher->assoc_organization_identifier . '<br>';
		$page .= __('VAT organization identifier') . ':&nbsp;' . 
					$voucher->assoc_vat_organization_identifier . '<br>';
		
		$page .= __('Phone') . ':&nbsp;' . $voucher->assoc_phone_number . '<br>';
		$page .= __('E-mail') . ':&nbsp;' . $voucher->assoc_email . '</td>';
		
		if ($logo_exists)
		{
			$page .= '</tr></table></td>';
		}
		
		//partner info
		$page .= '<td class="bold"><p>';
		
		if ($voucher->voucher_type == Voucher_Model::TYPE_RECEIPT)
			$page .= __('Received from');
		else
			$page .= __('Payed out to');
				
		$page .= '</p>';
		$page .= '<b>';
		$page .= !empty($voucher->partner_company) ? $voucher->partner_company . '<br>' : '';
		$page .= !empty($voucher->partner_name) ? $voucher->partner_name . '<br>' : '';
		$page .= $voucher->partner_street . ' ' .
				$voucher->partner_street_number. '<br>';
		$page .= $voucher->partner_town .
					', ' . $voucher->partner_zip_code . '</b><br><br>';
		
		$page .= __('Organization identifier') . ':&nbsp;' . 
					$voucher->partner_organization_identifier . '<br>';
		$page .= __('VAT organization identifier') . ':&nbsp;' . 
					$voucher->partner_vat_organization_identifier;

		$page .= '</td></tr>';

		//dates
		$page .= '<tr><td>';
		$page .= '<table class="in">';
		$page .= '<tr><td>' . __('Issue date') . ':</td>';
		$page .= '<td class="right">' . 
					date('d.m.Y', strtotime($voucher->date_issued)) . '</td></tr>';
		$page .= '<tr><td>' . __('Payment date') . ':</td>';
		$page .= '<td class="right">' . 
					date('d.m.Y', strtotime($voucher->date_paid)) . '</td></tr></table>';
		$page .= '</td>';
		
		//cash
		$page .= '<td>';
		$page .= '<table class="in">';
		$page .= '<tr><td>' . __('Cash') . ':</td>';
		$page .= '<td class="right">' . 
					$voucher->cash->name . '</td></tr>';
		$page .= '</table>';
		$page .= '</td></tr>';
		
		//text
		$page .= '<tr><td colspan="2">';
		$page .= __('Text') . ':&nbsp;' . $voucher->text;
		$page .= '</td></tr>';
		
		//issued by
		$page .= '<tr><td>';
		$page .= '<table class="in">';
		$page .= '<tr><td>' . __('Issued by') . ':</td>';
		$page .= '<td class="right">' . 
					$issuer->name . '&nbsp;' . $issuer->surname;
		$page .= '</td></tr>';
		$page .= '</table></td>';
		
		//cash
		$page .= '<td class="bold">';
		$page .= '<table class="in">';
		$page .= '<tr><td>' . __('Total') . 
					'&nbsp;' . __(Settings::get('currency')) . ':</td>';
		$page .= '<td class="right"><b>' . 
					money::format($price) .
					'</b></td></tr>';
		$page .= '</table></td></tr>';
		
		//signatures
		$page .= '<tr><td class="sig">' . __('Signature of cashier') . ':</td>';
		$page .= '<td class="sig">'; 
		
		if ($voucher->voucher_type == Voucher_Model::TYPE_RECEIPT)
			$page .= __('Signature of payer');
		else
			$page .= __('Signature of recipient');
		
		$page .= ':</td></tr>';
		$page .= '</table></div>';
		
		$page .= '<div style="float:left;font-size: 10px">';
		$page .= __('Generated by') . ' ' . Settings::get('title') . '.' . '</div>';
		$page .= '</body></html>';
		
		return $page;
	}
	
	/**
	 * Function exports voucher to html and pops the print dialog window.
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_id
	 */
	public function voucher_html($voucher_id)
	{
		if (!$voucher_id)
			Controller::error (PARAMETER);

		$voucher = new Voucher_Model($voucher_id);

		if (!$voucher_id || !$voucher->id)
			Controller::error (RECORD);

		if (!$this->acl_check_view('Vouchers_Controller', 'vouchers', $voucher->member_id))
			Controller::Error(ACCESS);
		
		echo self::get_voucher_html($voucher);
	}
	
	/**
	 * Function exports voucher to pdf
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_id
	 */
	public function voucher_pdf($voucher_id)
	{
		if (!$voucher_id)
			Controller::error (PARAMETER);

		$voucher = new Voucher_Model($voucher_id);

		if (!$voucher_id || !$voucher->id)
			Controller::error (RECORD);

		if (!$this->acl_check_view('Vouchers_Controller', 'vouchers', $voucher->member_id))
			Controller::Error(ACCESS);
		
		// include pdf library
		require_once(APPPATH.'vendors/mpdf/mpdf.php');
		
		// get HTML content
		$html = self::get_voucher_html($voucher);
		
		// logo image change (cannot load image from export/logo)
		$html = str_replace(
				url_lang::base() . 'export/logo',
				Settings::get('registration_logo'),
				$html
		);
		
		// transform it to PDF
		$filename = url::title(__('Voucher').'-'.$voucher->voucher_nr).'.pdf';
		$mpdf = new mPDF('utf-8', 'A4');
		$mpdf->WriteHTML($html);
		$mpdf->Output($filename, 'I');
	}
	
	/**
	 * Function exports vouchers to Pohoda XML
	 * 
	 * @author Jan Dubina
	 * @param integer $voucher_id
	 */
	public function vouchers_pxml($voucher_id = null)
	{
		//access rights
		if (!$this->acl_check_view('Vouchers_Controller', 'vouchers'))
		{
			Controller::error(ACCESS);
		}
		
		//export one invoice or filtered selection
		if(!empty($voucher_id))
			$filter = 'vo.id = ' . $voucher_id;
		else
		{
			$filter_form = new Filter_form('vo');
			$filter_form->autoload();
			$filter = $filter_form->as_sql();
		}

		$voucher_model = new Voucher_Model($voucher_id);

		try
		{
			$vouchers = $voucher_model->get_all_vouchers_export($filter);
		}
		catch (Exception $e)
		{
			Controller::error(PARAMETER);		
		}

		//no vouchers selected
		if ($vouchers->count() == 0) {
			status::error('Invalid data - no data available');
			url::redirect('vouchers/show_all/');
		}

		//get filename
		if ($vouchers->count() == 1) 
			$filename = $vouchers->current()->voucher_nr;
		else
			$filename = date('Y-m-d', time());
		
		$association = new Member_Model(Member_Model::ASSOCIATION);
		
		//create an array of constants
		$const = array(
			'version'		=> '1.0',
			'encoding'		=> 'utf-8',
			'id'			=> 'voucher_xml_' . $filename,
			'application'	=> Settings::get('title'),
			'org_id'		=> $association->organization_identifier,
			'vch_ver'		=> '2.0',
			'data_ns'		=> 'http://www.stormware.cz/schema/version_2/data.xsd',
			'vch_ns'		=> 'http://www.stormware.cz/schema/version_2/voucher.xsd',
			'type_ns'		=> 'http://www.stormware.cz/schema/version_2/type.xsd'
		);
		
		//set header
		header('Content-type: "text/xml"; charset="utf8"');
		header('Content-disposition: attachment; filename=' 
				. $const['id'] . '.xml');

		$view = new View('export/voucher_pxml');
		$view->const = $const;
		$view->vouchers = $vouchers;
		$view->render(TRUE);
	}
	
	/**
	 * Returns list of calls in html.
	 *
	 * @author Jan Dubina
	 * @param integer $member_id
	 * @param integer $user_id
	 * @param date $from
	 * @param date $to
	 * @param boolean $detail
	 * @param integer $provider
	 */
	private function get_list_of_calls_html($member_id, $user_id, $from, $to, 
												$detail, $provider)
	{
		try 
		{
			$factory = Voip_Factory::factory(Voip_sip_Model::get_providers_name($provider));
		}
		catch (InvalidArgumentException $e)
		{
			status::error(__('Error - VoIP not enabled'));
			url::redirect((empty($member_id) ? 'users/show/' . $user_id : 
												'members/show/' . $member_id));
		}
		
		if (!$factory->test_conn())
		{
			status::error('Connection to voip exchange has failed.');
			url::redirect((empty($member_id) ? 'users/show/' . $user_id : 
												'members/show/' . $member_id));
		}
		
		if (!empty($member_id))
		{
			$member = new Member_Model($member_id);

			$phone_calls = $factory->get_account_calls($member_id, $from, $to, true);
		}
		else
		{
			$user = new User_Model($user_id);
			$member = new Member_Model($user->member_id);
			$voip = $user->voip_sips->current();

			$phone_calls = $factory->get_subscriber_calls($voip->name, $from, $to, true);
		}

		if ($phone_calls === false)
		{
			status::error(__('Failed to retrieve data from web service.') . ' ' . 
							__('Error') . ' - ' . $factory->get_error() );
			url::redirect((empty($member_id) ? 'users/show/' . $user_id : 
												'members/show/' . $member_id));
		}
		
		$country_model = new Country_Model();
		
		if ($detail)
		{
			$col_widths = array(18, 14, 14, 25, 17, 12);
			$status = "table.list td.datetime { width: $col_widths[2]%; }";
		}
		else
		{
			$col_widths = array(20, 15, 0, 30, 20, 15);
			$status = '';
		}
		
		$page_width = '18cm';
		
		// html head
		$page = '<!doctype html><html>';
		$page .= '<head>';
		$page .= '<title>'.__('List of calls'). '</title>';
		$page .= "<STYLE type=\"text/css\">
					p { font-size:1.5em;font-weight:bold }
					table.assoc {  float:right; }
					table.member { float:left; }
					table.member td { text-align:left; }
					table.list { font-size:12px; width:100%; border-collapse:collapse; border:1px solid black; }
					table.list tr { border:1px solid black; }
					table.list td { border:1px solid black; text-align:center; }
					table.list td.number { width: $col_widths[0]%; }
					table.list td.type { width: $col_widths[1]%; }
					$status
					table.list td.datetime { width: $col_widths[3]%; }
					table.list td.duration { width: $col_widths[4]%; }
					table.list td.price { width: $col_widths[5]%; }
				  </STYLE>";
		$page .= '</head>';
		$page .= '<body style="font-size:14px">';

		// logo
		$logo = Settings::get('registration_logo');
		$page .= '<div style="width:' . $page_width . '">';
		
		if (file_exists($logo))
		{
			$page .= '<div style="float:left; width: 50%">'.
					'<img src="'.url_lang::base().'export/logo" width=143 height=59 alt="logo">'.
					'</div>';
		}
		else	//if logo doesn't exist, insert only blank div
		{
			$page .= '<div style="float:left; width: 50%" width=274 height=101></div>';
		}
		
		// association
		$page .= '<div style="float:right; width: 47%">';
		$page .= '<table class="assoc">';
		$association = new Member_Model(Member_Model::ASSOCIATION);
		
		$page .= '<tr><td colspan="2"><b>' . $association->name . '</b></td></tr>';
		$page .= '<tr><td colspan="2">' . $association->address_point->street->street.'&nbsp;'.
				$association->address_point->street_number. '</td></tr>';
		$page .= '<tr><td colspan="2">' . $association->address_point->town->town .
					',&nbsp;' . $association->address_point->town->zip_code . '</td></tr>';
		
		if (!empty($association->organization_identifier))
		{
			$page .= '<tr><td>' . __('Organization identifier') . ':</td>
					<td>'.$association->organization_identifier. '</td></tr>';
		}
		
		if (!empty($association->vat_organization_identifier))
		{
			$page .= '<tr><td>' . __('VAT organization identifier') . ':</td>
					<td>'.$association->vat_organization_identifier. '></td></tr>';
		}
		
		$page .= '</table></div>';
		
		// main title
		$page .= '<div style="clear:both;text-align:center;margin-top:50px;
					margin-bottom:20px;padding:1px;width:' . $page_width . '">';
		$page .= '<p>' . __('List of calls') . ' - ' . 
					date::interval_string($from, $to) . "</p>";
		$page .= '</div>';
		
		// account information
		$page .= '<div style="float:left;margin-bottom:30px;width:' . $page_width . '">';
		$page .= '<table class="member">';

		$page .= '<tr><td colspan="2"><b>' . $member->name . '</b></td></tr>';
		$page .= '<tr><td colspan="2">' . $member->address_point->street->street . 
					'&nbsp;' . $member->address_point->street_number . '</td></tr>';
		$page .= '<tr><td colspan="2">' . $member->address_point->town->town .
					',&nbsp;' . $member->address_point->town->zip_code . '</td></tr>';
		
		if (!empty($member->organization_identifier))
		{
			$page .= '<tr><td>' . __('Organization identifier') . ':</td>
					<td>'. $member->organization_identifier . '</td></tr>';
		}
		
		if (!empty($member->vat_organization_identifier))
		{
			$page .= '<tr><td>' . __('VAT organization identifier') . ':</td>
					<td>'. $member->vat_organization_identifier . '</td></tr>';
		}
		
		$page .= '</table></div>';

		// list of calls
		foreach ($phone_calls as $number => $calls) 
		{
			//pretty number
			$stripped = phone::get_phone_number($number, false);
			$country_code = $country_model->find_phone_country_code($stripped);

			$number_no_cc = substr($stripped, strlen($country_code),
								strlen($stripped) - strlen($country_code));

			// pretty format of number - for later use
			$pretty_number = text::phone_number($number_no_cc, $country_code);
			
			// number
			$page .= '<div style="text-align: left;margin-top:50px"><b>'
						. __('Number') . ' - ' . $pretty_number .'</b></div>';
			
			// calls header
			$tbl = '<table class="list">';
			$tbl .= '<tr>';
			$tbl .= '	<td class="number"><b>'. __('Number') . '</b></td>';
			$tbl .= '	<td class="type"><b>'. __('Type') . '</b></td>';
			
			if ($detail)
				$tbl .= '	<td class="status"><b>'. __('Status') . '</b></td>';
			
			$tbl .= '	<td class="datetime"><b>'. __('Date and time') . '</b></td>';
			$tbl .= '	<td class="duration"><b>'. __('Duration') . '</b></td>';
			$tbl .= '	<td class="price"><b>'. __('Price') . '</b></td>';
			$tbl .= '</tr>';

			// calls
			$total_price = 0;
			$total_duration = 0;
			
			foreach ($calls as $call)
			{
				if ($call->realized || $detail)
				{
					// get pretty format for phone number
					$stripped = phone::get_phone_number($call->partner_number, false);
					$country_code = $country_model->find_phone_country_code($stripped);

					$number_no_cc = substr($stripped, strlen($country_code),
										strlen($stripped) - strlen($country_code));

					// pretty format of number - for later use
					$pretty_number = text::phone_number($number_no_cc, $country_code);
					
					$tbl .= "<tr>";
					$tbl .= "	<td>". $pretty_number . "</td>";
					$tbl .= "	<td>". 
							($call->outgoing == 1 ? __('Outgoing') : __('Incoming')) . 
							"</td>";
					
					if ($detail)
						$tbl .= "	<td>". __($call->status) . "</td>";
					
					$tbl .= "	<td>". 
							date::pretty($call->datetime) . '  ' .
							date::pretty_time($call->datetime).
							"</td>";
					$tbl .= "	<td>". date::seconds_to_time($call->duration) . "</td>";
					$tbl .= "	<td>". money::format($call->price) . "</td>";
					$tbl .= "</tr>";
					
					$total_price += $call->price;
					$total_duration += $call->duration;
				}
			}
			
			// total
			$tbl .= "<tr>";
			$tbl .= '	<td colspan=' . ($detail ? 4 : 3) . '><b>' . __('Total') . '</b></td>';
			$tbl .= "	<td><b>". date::seconds_to_time($total_duration) . "</b></td>";
			$tbl .= "	<td><b>". money::format($total_price) . ' ' . 
							__(Settings::get('currency')) . "</b></td>";
			$tbl .= "</tr>";
			
			$tbl .= "</table>";
			
			$page .= $tbl;
		}
		
		$page .= '</div>';
		
		return $page;
	}
	
	/**
	 * Function exports list of calls to html
	 *
	 * @author Jan Dubina
	 * @param integer $member_id
	 * @param integer $user_id
	 * @param date $from
	 * @param date $to
	 * @param boolean $detail
	 * @param integer $provider	needed only if member has users with VoIP from different
	 *							providers
	 */
	public function list_of_calls_html($member_id, $user_id, $from, $to, 
										$provider = null, $detail = false)
	{
		//check if member id or user id is set
		if (!empty($member_id) && is_numeric($member_id))
		{
			$member = new Member_Model($member_id);

			// record doesn't exist
			if (!$member || !$member->id)
				Controller::error (RECORD);

			//check if member has any users with voip and find all voip providers
			$voip_model = new Voip_sip_Model();
			$providers = $voip_model->get_members_providers($member->id);

			//no voip found
			if (empty($providers))
				Controller::error (RECORD);
			
			if (!in_array($provider, $providers))
			{
				if (count($providers) == 1)
					$provider = $providers[0];
				else
					Controller::error (RECORD);
			}
		}
		else
		{
			if (empty($user_id) || !is_numeric($user_id))
				Controller::error (PARAMETER);
			
			$user = new User_Model($user_id);

			// record doesn't exist
			if (!$user || !$user->id)
				Controller::error (RECORD);
			
			if (count($user->voip_sips) == 0)
				Controller::error (RECORD);
			
			$voip = $user->voip_sips->current();
			$provider = $voip->provider;
		}

		//access rights
		$ar_member_id = empty($member) ? $user->member_id : $member->id;
		
		if (!$this->acl_check_view('VoIP_Controller', 'voip') && 
				!$this->acl_check_view('VoIP_Controller', 'voip', $ar_member_id))
			Controller::error(ACCESS);
		
		//check dates
		if (!valid::date_string($from))
			$from = date ('Y-m-01');
				
		if (!valid::date_string($to))
			$to = date ('Y-m-t');
		
		// get HTML content
		echo $this->get_list_of_calls_html($member_id, $user_id, $from, 
											$to, $detail, $provider);
	}
	
	/**
	 * Function exports list of calls to pdf
	 *
	 * @author Jan Dubina
	 * @param integer $member_id
	 * @param integer $user_id
	 * @param date $from
	 * @param date $to
	 * @param boolean $detail
	 * @param integer $provider	needed only if member has users with VoIP from different
	 *							providers
	 */
	public function list_of_calls_pdf($member_id, $user_id, $from, $to, $provider, $detail = false)
	{
		//check if member id or user id is set
		if (!empty($member_id) && is_numeric($member_id))
		{
			$member = new Member_Model($member_id);

			// record doesn't exist
			if (!$member || !$member->id)
				Controller::error (RECORD);

			//check if member has any users with voip and find all voip providers
			$voip_model = new Voip_sip_Model();
			$providers = $voip_model->get_members_providers($member->id);

			//no voip found
			if (empty($providers))
				Controller::error (RECORD);
			
			if (!in_array($provider, $providers))
			{
				if (count($providers) == 1)
					$provider = $providers[0];
				else
					Controller::error (RECORD);
			}
		}
		else
		{
			if (empty($user_id) || !is_numeric($user_id))
				Controller::error (RECORD);
			
			$user = new User_Model($user_id);

			// record doesn't exist
			if (!$user || !$user->id)
				Controller::error (RECORD);
			
			if (count($user->voip_sips) == 0)
				Controller::error (RECORD);
			
			$voip = $user->voip_sips->current();
			$provider = $voip->provider;
		}

		//access rights
		$ar_member_id = empty($member) ? $user->member_id : $member->id;
		
		if (!$this->acl_check_view('VoIP_Controller', 'voip') && 
				!$this->acl_check_view('VoIP_Controller', 'voip', $ar_member_id))
			Controller::error(ACCESS);
		
		//check dates
		if (!valid::date_string($from))
			$from = date ('Y-m-01');
				
		if (!valid::date_string($to))
			$to = date ('Y-m-t');
		
		// include pdf library
		require_once(APPPATH.'vendors/mpdf/mpdf.php');
		
		// get HTML content
		$html = $this->get_list_of_calls_html($member_id, $user_id, $from, 
												$to, $detail, $provider);

		// logo image change (cannot load image from export/logo)
		$html_logo_correct = str_replace(
				url_lang::base() . 'export/logo',
				Settings::get('registration_logo'),
				$html
		);
		
		//get members or users name
		$name = empty($member) ? ($user->name . ' ' . $user->surname) : $member->name;
		
		// transform it to PDF
		$filename = url::title(__('List of calls').'-'.$name).'.pdf';
		$mpdf = new mPDF('utf-8', 'A4');
		$mpdf->WriteHTML($html_logo_correct);
		$mpdf->Output($filename, 'I');
	}
}
