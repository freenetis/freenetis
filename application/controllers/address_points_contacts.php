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
	public function add_comment($address_point_id, $contact_id) {

		$address_point = new Address_point_Model($address_point_id);
		$address_points_contact_model = new Address_points_contact_Model();

		$form = new Forge();
		$form->set_attr('class', 'form nopopup');

		$form->textarea('comment')
			->value(callback::get_comment_ap($address_point_id, $contact_id));

		$form->submit('Save');
		if ($form->validate())
		{
			$form_data = $form->as_array();

			$comment = $form_data['comment'];

			$address_points_contact_model->set_comment_for_contact($address_point_id, $contact_id, $comment);

			url::redirect("address_points/show/" . $address_point_id);

			status::success('Comment for contact has been successfully added;');
		}
		$breadcrumbs = breadcrumbs::add()
					->link('address_points/show_all', 'Address points',
						$this->acl_check_view('Address_points_Controller', 'address_point'))
					->disable_translation()
					->link('address_points/show/' . $address_point->id, $address_point->__toString(), $this->acl_check_view('Address_points_Controller', 'address_point'))
					->enable_translation()
					->text('Add comment to contact');


		$view = new View('main');
		$view->breadcrumbs = $breadcrumbs->html();
		$view->title = __('add comment to contact');
		$view->content = new View('form');
		$view->content->headline = __('add comment to contact');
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
	 public function add($address_point_id)
	 {
		if (empty($address_point_id) || !is_numeric($address_point_id))
		{
			Controller::error(RECORD);
		}
		
		$address_point = new Address_point_Model($address_point_id);

		$address_points_contact = new Address_points_contact_Model();

		if (!$address_point || !$address_point->id)
		{
			Controller::error(RECORD);
		}
		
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
				->style('width:200px');

		$form->input('value')
				->rules('required')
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

				if (module::e('email'))
				{
					try
					{
						self::send_verify_message($contact_model->id);
						status::success('Verification message have been successfully sent.');
					}
					catch (Exception $ex)
					{
						status::error('Error - cant send Verification message', $ex);
						Log::add_exception($ex);
					}
				}
				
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
			Controller::error(RECORD);
		}

		$address_point = new Address_point_Model($address_point_id);

		if (!$address_point || !$address_point->id)
		{
			Controller::error(RECORD);
		}

		$contact_model = new Contact_Model($contact_id);
		$country_model = new Country_Model();

//		// rights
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

		$can_delete = true;

		// phone and emails can be deleted only if there is another contacts
		// each user has to have one phone and one email
		// this rule can be obtain if user who make this action has admin rules
		if (!$this->acl_check_delete('Users_Controller', 'additional_contacts_admin_delete'))
		{
			if ($contact_model->type == Contact_Model::TYPE_EMAIL ||
				$contact_model->type == Contact_Model::TYPE_PHONE)
			{
				if ($contact_model->count_all_address_points_contacts(
						$address_point_id, $contact_model->type
					) <= 1)
				{
					$can_delete = false;
				}
			}
		}

		if ($can_delete)
		{
			if ($contact_model->count_all_relation() == 1)
			{ // delte whole contact
				$contact_model->delete();
			}
			else
			{ // delete just relation
				$contact_model->remove($address_point);
				$contact_model->save();
			}

			status::success('Contact has been deleted');
		}
		else
		{
			status::warning('Cannot delete, there are other records depending on this one.');
		}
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
	public function edit($address_point_id, $contact_id)
	{
		if (empty($contact_id) || !is_numeric($contact_id))
		{
			Controller::error(RECORD);
		}
		
		if (empty($address_point_id) || !is_numeric($address_point_id))
		{
			Controller::error(RECORD);
		}
		
		$address_point_contact_model = new Address_points_contact_Model();
		
		$address_point = new Address_point_Model($address_point_id);
		
		if (!$address_point || !$address_point->id)
		{
			Controller::error(RECORD);
		}

		$contact_model = new Contact_Model($contact_id);
		$country_model = new Country_Model();
		
		$this->_type = $contact_model->type;
		
		$this->_contact_id = $contact_id;

		$view = new View('main');
		$view->title = __('Administration of additional contacts');

		// rights
		if (!$this->acl_check_edit(
				'Address_points_Controller', 'contact'
			))
		{
			Controller::error(ACCESS);
		}

		if (empty($contact_id) || !is_numeric($contact_id))
		{
			Controller::warning(PARAMETER);
		}

		if (!$contact_model->id)
		{
			Controller::error(RECORD);
		}

		$enum_type_model = new Enum_type_Model();
		$country_code = NULL;

		if ($contact_model->type == Contact_Model::TYPE_PHONE)
		{
			$country_code = $contact_model->get_phone_prefix();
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
						->value(callback::get_comment_ap($address_point_id, $contact_id));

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

					// contact
					$contact_model->clear();

					$contact_model->value = $form_data['value'];
					$contact_model->type = $this->_type;

					$contact_model->save_throwable();

					$contact_model->add($address_point);

					$contact_model->save_throwable();

					if ($contact_model->type == Contact_Model::TYPE_PHONE)
					{
						$contact_model->add_country($country->id, $contact_model->id);
					}

					$contact_model->save_throwable();
					
					$comment = $form_data['comment'];

					$address_point_contact_model->set_comment_for_contact($address_point_id, $contact_model->id, $comment);

				}
				else
				{
					$form_data = $form->as_array();
					
					$contact_model = new Contact_Model($contact_id);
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
	
	/**
	 * Verify contact of user
	 * @param type $user_id
	 * @param type $contact_id 
	 */
	public function verify($contact_id = NULL, $verify = 0)
	{
		if (empty($contact_id) || !is_numeric($contact_id))
		{
			Controller::warning(PARAMETER);
		}
		
		$contact_model = new Contact_Model($contact_id);

		if (!$contact_model->id)
		{
			Controller::error(RECORD);
		}
		
		$user_contacts_model = new Users_contacts_Model();
		$user_id = $user_contacts_model->get_user_of_contact($contact_id);
		
		$user = new User_Model($user_id);


		// rights
		if (!$this->acl_check_edit(
				'Users_Controller', 'additional_contacts', $user->member_id
			) || !condition::is_contact_verifiable($contact_model))
		{
			Controller::error(ACCESS);
		}

		$view = new View('main');
		$view->title = __('Verify contact');

		$enum_type_model = new Enum_type_Model();
		$country_code = NULL;

		if ($contact_model->type == Contact_Model::TYPE_PHONE)
		{
			$country_code = $contact_model->get_phone_prefix();
		}

		$form = new Forge("contacts/verify/$contact_id?verify");
		$form->hidden('contact_id')
			->value($contact_id);
		
		$form->submit('Verify contact');
		
		$form2 = new Forge("contacts/verify/$contact_id?send");
		$form2->hidden('contact_id')
			->value($contact_id);

		$form2->submit('Send verify message');

		if (!module::e('email'))
		{
			$form2->inputs[0]->disabled('disabled');
			$form2->inputs[0]->title(__('E-mail module is required to send verification message.'));
		}

		if ($verify == 1)
		{
			$contact_model->transaction_start();
			// contact
			$contact_model->verify = 1;
			$contact_model->save_throwable();
			// ok
			$contact_model->transaction_commit();
			status::success(
				'Your contact %s have been successfully verified, thank you for your participation in the verification process.',
				TRUE,
				array($contact_model->value)
			);

			$this->redirect('contacts/show_by_user/'.$user_id);
		}

		if ($form->validate())
		{
			if (isset($_GET) && isset($_GET['verify']))
			{
				$form_array = $form->as_array();
				try
				{
					$contact_model->transaction_start();
					// contact
					$contact_model->verify = 1;
					$contact_model->save_throwable();
					// ok
					$contact_model->transaction_commit();
					status::success('Contact have been successfully verified');
						
				}
				catch (Exception $ex)
				{
					$contact_model->transaction_rollback();
					status::error('Error - cant verify additional contact', $ex);
					Log::add_exception($ex);
				}

				$this->redirect(Path::instance()->previous());
			}
			else
			{
				if (module::e('email'))
				{
					try
					{
						self::send_verify_message($contact_id);
						status::success('Verification message have been successfully sent.');
					}
					catch (Exception $ex)
					{
						status::error('Error - cant send verification message', $ex);
						Log::add_exception($ex);
					}
				}

				$this->redirect(Path::instance()->previous());
			}
		}
		else
		{
			// breadcrumbs navigation
			$breadcrumbs = breadcrumbs::add()
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller','members'))
					->disable_translation()
					->link('members/show/' . $user->member->id, 
							"ID ".$user->member->id." - ".$user->member->name,
							$this->acl_check_view(
									'Members_Controller','members',
									$user->member->id
							)
					)->enable_translation()
					->link('users/show_by_member/' . $user->member_id, 'Users',
							$this->acl_check_view(
									'Users_Controller', 'users', $user->member_id
							)
					)->disable_translation()
					->link('users/show/'.$user->id,
							"$user->name $user->surname ($user->login)",
							$this->acl_check_view(
									'Users_Controller','users', $user->member_id
							)
					)->enable_translation()
					->link('contacts/show_by_user/' . $user_id, 
							'User contacts',
							$this->acl_check_view(
									'Users_Controller', 'additional_contacts',
									$user->member_id
							)
					)->disable_translation()
					->text($contact_model->value)
					->enable_translation()
					->text('Verify contact');

			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('contacts/verify');
			$view->content->form = $form->html();
			$view->content->form2 = $form2->html();
			$view->content->contact_type = $enum_type_model->get_value(
					$contact_model->type
			);
			$view->content->country_code = $country_code;
			$view->content->value = $contact_model->value;
			$view->content->verified = $contact_model->verify;
			$view->render(TRUE);
		}
	} 
	
	/**
	 * Sends verification message
	 * 
	 * @param mixed $user_id 
	 * @param mixed $contact_id 
	 */
	public static function send_verify_message($contact_id)
	{
		$contact_model = new Contact_Model($contact_id);
		$message_model = new Message_Model();


		if ($contact_model->verify == 1)
		{
			return;
		}
		
		// find message
		$verify_message = $message_model->
				where('type', Message_Model::VERIFY_CONTACT_MESSAGE)->find();

		$data = $contact_model->get_message_info_by_contact_id($contact_id)->current();
		$data->verify_link = url_lang::site('contacts/verify/'.$contact_id.'/1', FALSE, FALSE);

		if ($contact_model->type == Contact_Model::TYPE_EMAIL)
		{
			Message_Model::send_email(
				$verify_message,
				$contact_model->value,
				$data
			);
		}
	}
}
