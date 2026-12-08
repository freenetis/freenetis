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
 * Controller performs contacts actions such as viewing, editing, etc
 * 
 * @package Controller
 */
class Address_points_contacts_Controller extends Controller
{
	private $_type = NULL;
	private $_contact_id = NULL;
	
	/**
	 * Function adding comment to contact
	 * 
	 * @param type $contact_id
	 * 
	 * @author Filip Miskarik
	 */
	public function edit_comment($address_point_id = NULL, $contact_id = NULL)
	{
		if (!$address_point_id || !$contact_id)
			Controller::warning(PARAMETER);

		if (!$this->acl_check_edit(
			'Address_points_contacts_Controller', 'comments'
		))
		{
			Controller::error(ACCESS);
		}

		$address_point = new Address_point_Model($address_point_id);

		// address point does not exist
		if (!$address_point->id)
			Controller::error(RECORD);

		$contact = new Contact_Model($contact_id);
		
		// contact does not exist
		if (!$contact->id)
			Controller::error(RECORD);

		$address_points_contact_model = new Address_points_contact_Model();

		$form = new Forge();
		$form->set_attr('class', 'form nopopup');

		$form->textarea('comment')
			->value(Address_points_contact_Model::get_comment_ap($address_point_id, $contact_id));

		$form->submit('Save');
		if ($form->validate())
		{
			$form_data = $form->as_array();

			$comment = $form_data['comment'];

			$address_points_contact_model->set_comment_for_contact($address_point_id, $contact_id, $comment);

			status::success('Comment for contact has been successfully edited');
			$this->redirect_json_aware("address_points/show/" . $address_point_id);

		}
		$breadcrumbs = breadcrumbs::add()
					->link('address_points/show_all', 'Address points',
						$this->acl_check_view('Address_points_Controller', 'address_point'))
					->disable_translation()
					->link('address_points/show/' . $address_point->id, $address_point->__toString(), $this->acl_check_view('Address_points_Controller', 'address_point'))
					->enable_translation()
					->text($contact->value)
					->text('Edit comment of contact');


		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = __('Edit comment of contact');
		$view->content = new View('form');
		$view->content->headline = __('Edit comment of contact');
		$view->content->form = $form->html();
		$view->content->link_back = '';
		$view->render(TRUE);
	}
	
	/**
	 * Method for add contact
	 * 
	 * @param type $address_point_id
	 * 
	 * @author Filip Miskarik
	 */	
	 public function add($address_point_id = NULL)
	 {
		// invalid parameter
		if (!$address_point_id)
			Controller::warning(PARAMETER);
		
		$address_point = new Address_point_Model($address_point_id);

		// address point not found
		if (!$address_point->id)
			Controller::error(RECORD);
		
		$address_points_contact = new Address_points_contact_Model();
		
		$this->_contact_id = NULL;

		$contact_model = new Contact_Model();
		$country_model = new Country_Model();

		$view = new View('main');
		$view->title = __('Administration of additional contacts');

//		 rights
		if (!$this->acl_check_new(
				'Address_points_Controller', 'contact'
			))
		{
			Controller::error(ACCESS);
		}
		$enum_type_model = new Enum_type_Model();
		$contact_types = $enum_type_model->get_values(Enum_type_Model::CONTACT_TYPE_ID);
		$countries_list = $country_model->select_country_list();

		$form = new Forge();

		$form->dropdown('type')
				->rules('required')
				->options($contact_types)
				->id('type_dropdown')
				->style('width:200px');

		$form->dropdown('country_code')
				->options($countries_list)
				->id('country_code_dropdown')
				->selected($this->settings->get('default_country'))
				->visible_if(array(
					'field' => 'type',
					'equals' => Contact_Model::TYPE_PHONE
				))
				->style('width:200px');

		$form->input('value')
				->rules('required')
				// The edit form knows the type up front and puts these in
				// rules() directly; here the type is a live dropdown, so the
				// rule follows it (JS-12). valid_value() checks the same thing
				// server-side either way.
				->rules_if('valid_email', array(
					'field' => 'type',
					'equals' => Contact_Model::TYPE_EMAIL
				))
				->rules_if('valid_phone', array(
					'field' => 'type',
					'equals' => Contact_Model::TYPE_PHONE
				))
				->callback(array($this, 'valid_value'));
		
		$form->textarea('comment');

		$form->submit('Add');

		if ($form->validate())
		{
			// search for contacts
			$contact_id = $contact_model->find_contact_id(
					$form->type->value, $form->value->value
			);

			try
			{
				$country_model->transaction_start();
				$form_values = $form->as_array();
				
				if($contact_id)
				{
					$contact_model = new Contact_Model($contact_id);

					if ($contact_model->type == Contact_Model::TYPE_PHONE)
					{
						$contact_model->value = $form_values['value'];
					}

					$contact_model->add($address_point);
					$contact_model->save_throwable();
					
					$comment = $form_values['comment'];
					$address_point_contact = new Address_points_contact_Model();
					$address_point_contact->set_comment_for_contact($address_point_id,  $contact_model->id, $comment);
				}
				else
				{ // add whole contact
					$contact_model->type = $form_values['type'];
					$contact_model->value = $form_values['value'];
					$contact_model->verify = 0;

					$contact_model->add($address_point);
					
					$contact_model->save_throwable();
					
					if ($contact_model->type == Contact_Model::TYPE_PHONE)
					{
						$country = ORM::factory('country', $form_values['country_code']);
						$contact_model->add($country);
					}
					
					$comment = $form_values['comment'];
					$address_point_contact = new Address_points_contact_Model();
					$address_point_contact->set_comment_for_contact($address_point_id,  $contact_model->id, $comment);

					$contact_model->save_throwable();
				}
				
				$country_model->transaction_commit();
				
				status::success('Additional contacts have been successfully updated');
				$this->redirect('address_points/show/',$address_point_id);
			}
			catch (Exception $e)
			{
				$country_model->transaction_rollback();
				status::error('Error - cant update additional contacts', $e);
				Log::add_exception($e);
			}
		}
		else
		{
			// breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
					->link('address_points/show_all', 'Address points',
						$this->acl_check_view('Address_points_Controller', 'address_point'))
					->disable_translation()
					->link('address_points/show/' . $address_point->id, $address_point->__toString(), $this->acl_check_view('Address_points_Controller', 'address_point'))
					->enable_translation()
					->text('Add contact');

			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Add contact');
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	 }
	
	 /**
	  * Method for delete contact
	  * 
	  * @param type $address_point_id
	  * @param type $contact_id
	  * 
	  * @author Filip Miskarik
	  */
	public function delete($address_point_id = NULL, $contact_id = NULL)
	{
		$address_point_contact = new Address_points_contact_Model();
		$address_point = new Address_point_Model($address_point_id);	
		
		if (empty($address_point_id) || !is_numeric($address_point_id))
		{
			Controller::warning(PARAMETER);
		}

		$address_point = new Address_point_Model($address_point_id);

		if (!$address_point || !$address_point->id)
		{
			Controller::error(RECORD);
		}

		$contact_model = new Contact_Model($contact_id);
		$country_model = new Country_Model();

		// rights
		if (!$this->acl_check_delete(
				'Address_points_Controller', 'contact'
			))
		{
			Controller::error(ACCESS);
		}

		if (!$contact_model->id)
		{
			Controller::error(RECORD);
		}

		if ($contact_model->count_all_relation() == 1)
		{ 
			// delete whole contact
			$contact_model->delete();
		}
		else
		{ 
			// delete just relation
			$contact_model->remove($address_point);
			$contact_model->save();
		}

		status::success('Contact has been deleted');

		$this->redirect('address_points/show/',$address_point_id);
	} 
	
	/**
	 * Method for editing contact
	 * 
	 * @param type $address_point_id
	 * @param type $contact_id
	 * 
	 * @author Filip Miskarik
	 */
	public function edit($address_point_id = NULL, $contact_id = NULL)
	{
		// invalid parameters
		if (!$address_point_id || !$contact_id)
			Controller::warning(PARAMETER);
		
		$address_point = new Address_point_Model($address_point_id);
		
		// address point not found
		if (!$address_point->id)
			Controller::error(RECORD);
		
		$contact_model = new Contact_Model($contact_id);

		// contact not found
		if (!$contact_model->id)
			Controller::error(RECORD);
			
		// rights
		if (!$this->acl_check_edit(
				'Address_points_Controller', 'contact'
			))
		{
			Controller::error(ACCESS);
		}
		
		$address_point_contact_model = new Address_points_contact_Model();
		$country_model = new Country_Model();
		
		$this->_type = $contact_model->type;
		
		$this->_contact_id = $contact_id;

		$view = new View('main');
		$view->title = __('Administration of additional contacts');

		$enum_type_model = new Enum_type_Model();
		$country_code = NULL;

		if ($contact_model->type == Contact_Model::TYPE_PHONE)
		{
			$country_code = $contact_model->get_phone_prefix();
			$country_id = $country_model->find_country_id($country_code)->id;
		}

		$form = new Forge();

		$rules = 'required';

		if ($contact_model->type == Contact_Model::TYPE_EMAIL)
		{
			$rules .= '|valid_email';
		}
		else if ($contact_model->type == Contact_Model::TYPE_PHONE)
		{
			$rules .= '|valid_phone';
		}

		$form->input('value')
				->rules($rules)
				->value($contact_model->value)
				->callback(array($this, 'valid_value'));
		
		$form->textarea('comment')
						->value(Address_points_contact_Model::get_comment_ap($address_point_id, $contact_id));

		$form->submit('Update');

		if ($form->validate())
		{
			$contact_id = $contact_model->find_contact_id(
					$this->_type, $form->value->value
			);
			try
			{
				$contact_model->remove($address_point);
				$contact_model->save_throwable();
				$contact_model->transaction_start();
				if (!$contact_id)
				{
					$form_data = $form->as_array();

					$new_contact = new Contact_Model();

					$new_contact->value = $form_data['value'];
					$new_contact->type = $this->_type;

					$new_contact->save_throwable();

					$new_contact->add($address_point);

					$new_contact->save_throwable();

					if ($new_contact->type == Contact_Model::TYPE_PHONE)
					{
						$country =  ORM::factory('country', $country_id);
						$new_contact->add($country);
					}

					$new_contact->save_throwable();
					
					$comment = $form_data['comment'];

					$address_point_contact_model->set_comment_for_contact($address_point_id, $new_contact->id, $comment);
				}
				else
				{
					$form_data = $form->as_array();
					
					$contact_model = new Contact_Model($contact_id);

					if ($contact_model->type == Contact_Model::TYPE_PHONE)
					{
						$contact_model->value = $form_data['value'];
					}

					$contact_model->add($address_point);
					
					$contact_model->save_throwable();

					$comment = $form_data['comment'];

					$address_point_contact_model->set_comment_for_contact($address_point_id, $contact_model->id, $comment);
				}
				$contact_model->transaction_commit();
				status::success('Additional contacts have been successfully updated');
				$this->redirect('address_points/show/', $address_point_id);
			}
			catch (Exception $ex)
			{
				$contact_model->transaction_rollback();
				status::error('Error - cant update additional contacts', $ex);
				Log::add_exception($ex);
			}
		}
		else
		{
			// breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
					->link('address_points/show_all', 'Address points',
						$this->acl_check_view('Address_points_Controller', 'address_point'))
					->disable_translation()
					->link('address_points/show/' . $address_point->id, $address_point->__toString(), $this->acl_check_view('Address_points_Controller', 'address_point'))
					->enable_translation()
					->text('Edit contact');

			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('contacts/edit');
			$view->content->contact_type = $enum_type_model->get_value(
					$contact_model->type
			);
			$view->content->country_code = $country_code;
			$view->content->headline = __('Edit contact');
			$view->content->detail = array('sections' => array(array('rows' => array(
				array(
					'label' => __('Type'),
					'value' => $enum_type_model->get_value($contact_model->type)
				),
				array(
					'label' => __('Country code'),
					'value' => $country_code,
					'condition' => !empty($country_code)
				)
			))));
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	}
	
	/**
	 * Callback function to validate form for adding/editing of contact
	 * 
	 * @author Michal Kliment
	 * @param type $input 
	 */
	public function valid_value($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$type = ($this->_type) ? $this->_type : $this->input->post('type');
		
		if ($type == Contact_Model::TYPE_EMAIL 
				&& !valid::email(trim($input->value)))		
		{
			$input->add_error('required', __('Wrong email'));
		}
		else if ($type == Contact_Model::TYPE_PHONE
				&& !valid::phone(trim($input->value)))		
		{
			$input->add_error('required', __('Wrong phone number'));
		}
	}
}
