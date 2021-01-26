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
class Contacts_Controller extends Controller
{
	private $_type = NULL;
	private $_contact_id = NULL;
	
	/**
	 * Shows contacts of user
	 * 
	 * @author Ondřej Fibich
	 * @param type $user_id
	 * @param type $contact_id 
	 */
	public function show_by_user(
			$user_id = NULL, $contact_id = NULL)
	{
		if (empty($user_id) || !is_numeric($user_id))
		{
			Controller::error(RECORD);
		}

		$user = new User_Model($user_id);

		if (!$user || !$user->id)
		{
			Controller::error(RECORD);
		}

		$contact_model = new Contact_Model($contact_id);

		$view = new View('main');
		$view->title = __('Administration of additional contacts');

		// rights
		if (!$this->acl_check_view(
				'Users_Controller', 'additional_contacts',
				$user->member_id
			))
		{
			Controller::error(ACCESS);
		}

		$grid_contacts = new Grid(url::current(true), null, array
		(
			'use_paginator' => false,
			'use_selector' => false
		));

		$grid_contacts->field('id')
				->label('ID');

		$grid_contacts->callback_field('type')
				->callback('callback::additional_contacts_type_callback');

		$grid_contacts->callback_field('value')
				->callback("callback::contact_value_field");

		$actions = $grid_contacts->grouped_action_field();

		if ($this->acl_check_edit(
				'Users_Controller', 'additional_contacts',
				$user->member_id
			))
		{
			$actions->add_action()
					->icon_action('edit')
					->url('contacts/edit/'.$user_id)
					->class('popup_link');
		}

		if ($this->acl_check_delete(
				'Users_Controller', 'additional_contacts',
				$user->member_id
			))
		{
			$actions->add_action()
					->icon_action('delete')
					->url('contacts/delete/'.$user_id)
					->class('delete_link');
		}

		$grid_private_contacts = NULL;
		$grid_contacts->datasource($contact_model->find_all_users_contacts($user_id));

		if (Settings::get('phone_invoices_enabled') && $this->acl_check_new(
				'Private_phone_contacts_Controller', 'contacts',
				$user->member_id
			))
		{
			$grid_private_contacts = new Grid(
					url::base(TRUE) . url::current(true), null, array
			(
				'use_paginator' => false,
				'use_selector' => false
			));

			$grid_private_contacts->field('id')
					->label('ID');

			$grid_private_contacts->callback_field('type')
					->callback('callback::additional_contacts_type_callback');

			$grid_private_contacts->field('value');

			$grid_private_contacts->field('description');

			$actions = $grid_private_contacts->grouped_action_field();

			$actions->add_action()
					->icon_action('edit')
					->url('private_phone_contacts/edit');

			$actions->add_action()
					->icon_action('delete')
					->url('private_phone_contacts/delete')
					->class('delete_link');

			$grid_private_contacts->datasource(
					$contact_model->find_all_private_users_contacts($user_id)
			);
		}

		// breadcrumbs navigation
		$breadcrumbs = breadcrumbs::add()
				->link('members/show_all', 'Members',
						$this->acl_check_view('Members_Controller','members'))
				->disable_translation()
				->link('members/show/' . $user->member->id, 
						$user->member,
						$this->acl_check_view(
								'Members_Controller','members', $user->member->id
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
				->text('User contacts');

		$view->breadcrumbs = $breadcrumbs->html();
		$view->content = new View('contacts/show_by_user');
		$view->content->grid_contacts = $grid_contacts;
		$view->content->grid_private_contacts = $grid_private_contacts;
		$view->content->user_id = $user_id;
		$view->content->can_add = $this->acl_check_new(
				'Users_Controller', 'additional_contacts', $user->member_id
		);
		
		$view->render(TRUE);
	} // end of additional_contacts function
	

	/**
	 * Approves given contact
	 * 
	 * @param int $user_id
	 * @param int $contact_id
	 * 
	 * @author Jakub Juracka
	 */
	public function verify($user_id, $contact_id)
	{
		$user = new User_Model($user_id);
		$contact = new Contact_Model($contact_id);
		$customer_model = new Customer_Model();

		if(!$user->id || !$contact->id)
		{
			Controller::warning(PARAMETER);
		}

		$user_contact_model = new Users_contacts_Model();

		if(!$user_contact_model->user_has_contact($user->id, $contact->id))
		{
			Controller::error('Invalid contact.');
		}

		$email_or_phone = ($contact->type === Contact_Model::TYPE_EMAIL) || ($contact->type === Contact_Model::TYPE_PHONE);

		$redirect = Path::instance()->previous();
		$prev_contact_val = $user_contact_model->get_verified_contact($user->id, $contact->type);
		$curr_contact_val = $contact->value;

		if(!$curr_contact_val)
		{
			status::error('Invalid contact value.');
			$this->redirect($redirect);
		}

		$contracts = array
		(
			NULL => '----- ' . __('Select contract') . ' -----'
			) + ORM::factory('contract')->select_type_member_list(
				Contract_Model::TYPE_CONTRACT,
				$user->member_id
		);

		$form = new Forge();

		$form->dropdown('contract_id')
			->label('Contract')
			->options($contracts)
			->rules('required');

		$form->submit('Confirm');


		if($form->validate())
		{
			$form_data = $form->as_array();
			try
			{
				$user->transaction_start();

				// Unlabel all as unverified for given type
				$user_contact_model->unverify_user_contacts_by_type($user->id, $contact->type);

				// Set new as verified
				$user_contact_model->verify_contact($user->id, $contact->id);

				// Update customer accounts info
				$customers = $customer_model->get_all_member_accounts($user->member_id);

				foreach($customers as $c)
				{
					$c = new Customer_Model($c->id);
					if($contact->type == Contact_Model::TYPE_EMAIL)
					{
						$c->email = $contact->value;
					}
					else if($contact->type == Contact_Model::TYPE_PHONE)
					{
						$prefix = $contact->get_phone_prefix();
						$c->phone = $prefix . $contact->value;
					}

					$c->save_throwable();
				}

				// If contacts are different, then make amendment with detail
				if($email_or_phone && $prev_contact_val && trim(strval($prev_contact_val)) !== trim(strval($curr_contact_val)))
				{
					$key = $contact->type === Contact_Model::TYPE_EMAIL ? 'email' : 'phone';
					$changes = array
					(
						$key => array
						(
							'prev' => $prev_contact_val,
							'curr' => $curr_contact_val
						)
					);

					$contract = new Contract_Model();
					$contract->make_member_edit_amendment($user->member_id, $form_data['contract_id'], $changes);
				}

				$user->transaction_commit();

				status::success('Contact was labeled as verified.');
			}
			catch(Exception $e)
			{
				$user->transaction_rollback();
				status::error('Problem occured while verifiing contact.', $e);
			}
			$this->redirect($redirect);
		}
		else
		{
			$title = __('Approve contact');

			$view = new View('main');
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}
	

	/**
	 * Adds new contact to user
	 * 
	 * @author Ondřej Fibich
	 * @param type $user_id
	 * @param type $contact_id 
	 */
	public function add(
			$user_id = NULL, $contact_id = NULL)
	{
		if (empty($user_id) || !is_numeric($user_id))
		{
			Controller::error(RECORD);
		}

		$user = new User_Model($user_id);

		if (!$user || !$user->id)
		{
			Controller::error(RECORD);
		}
		
		$this->_contact_id = NULL;

		$contact_model = new Contact_Model($contact_id);
		$country_model = new Country_Model();

		$view = new View('main');
		$view->title = __('Administration of additional contacts');

		// rights
		if (!$this->acl_check_new(
				'Users_Controller', 'additional_contacts', $user->member_id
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
		
		if (Settings::get('email_enabled'))
		{
			$form->checkbox('mail_redirection')
				->label(__('Inner mail redirection enabled to this e-mail box') . '?');
		}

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
				
				if ($contact_id)
				{
					$contact_model = new Contact_Model($contact_id);
					$contact_model->add($user);
					$contact_model->save_throwable();
				}
				else
				{ // add whole contact
					$contact_model->type = $form_values['type'];
					$contact_model->value = $form_values['value'];
					$contact_model->save_throwable();

					$contact_model->add($user);

					if ($contact_model->type == Contact_Model::TYPE_PHONE)
					{
						$country = ORM::factory('country', $form_values['country_code']);
						$contact_model->add($country);
					}
					else if (Settings::get('email_enabled') &&
						$contact_model->type == Contact_Model::TYPE_EMAIL)
					{
						$redirect = $form_values['mail_redirection'] ? 1 : 0;
						$contact_model->set_user_redirected_email($user->id, $redirect);
					}

					$contact_model->save_throwable();
				}
				
				$country_model->transaction_commit();
				status::success('Additional contacts have been successfully updated');
				$this->redirect('contacts/show_by_user/',$user_id);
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
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller','members'))
					->disable_translation()
					->link('members/show/' . $user->member->id, 
							$user->member,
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
							))
					->text('Add');

			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->headline = __('Add contact');
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	} // end of additional_contacts function
	
	/**
	 * Edits contact of user
	 * @param type $user_id
	 * @param type $contact_id 
	 */
	public function edit($user_id = NULL, $contact_id = NULL)
	{
		if (empty($user_id) || !is_numeric($user_id))
		{
			Controller::error(RECORD);
		}

		$user = new User_Model($user_id);
		$customer_model = new Customer_Model();

		if (!$user || !$user->id)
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
				'Users_Controller', 'additional_contacts', $user->member_id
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
                        $country = $country_model->where('country_code', $country_code)->find();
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
				->callback(array($this, 'valid_value'))
                                ->style('width:200px'); 
                    
		// inner mail redirection option
		if (Settings::get('email_enabled') &&
			$contact_model->type == Contact_Model::TYPE_EMAIL)
		{
			$form->checkbox('mail_redirection')
					->label(__('Inner mail redirection enabled to this e-mail box') . '?')
					->checked($contact_model->is_user_redirected_email($user_id));
		}

		// Log change?
		$uc_model = new Users_contacts_Model();
		$current_verified = $uc_model->is_contact_verified($user->id, $contact_id);

		if($current_verified)
		{
			$contract_model = new Contract_Model();
			$contracts = $contract_model->get_all_contracts_by_member($user->member_id, Contract_Model::TYPE_CONTRACT);
			$form_contracts = [];

			foreach($contracts as $c)
			{
				$form_contracts[$c->id] = $c->number . " [" . date::pretty($c->start_date) . ' - ' . date::pretty($c->end_date) . ']';
			}

			$form->dropdown('amendment_contract_id')
				->label('Amendment contract')
				->options($form_contracts)
				->style('width:400px')
				->rules('required');
		}

		$form->submit('Update');

		$old_val = $contact_model->value;

		if ($form->validate())
		{
			$contact_id = $contact_model->find_contact_id(
				$this->_type, $form->value->value 
			);
			try
			{
				// Log change
				$key = $contact_model->type == Contact_Model::TYPE_EMAIL ? 'email' : NULL;
				$key = $contact_model->type == Contact_Model::TYPE_PHONE ? 'phone' : $key;

				$contact_model->remove($user);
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

					$contact_model->add($user);

					$contact_model->save_throwable();

					if ($contact_model->type == Contact_Model::TYPE_PHONE)
					{
						$contact_model->add_country($country->id, $contact_model->id);
					}
					
					// Save as verified if required
					if($key && $current_verified)
					{
						$uc_model->verify_contact($user->id, $contact_model->id);

						$changes = array
						(
							$key => array
							(
								'prev' => $old_val,
								'curr' => $contact_model->value 
							)
						);

						// Update customer accounts info
						$customers = $customer_model->get_all_member_accounts($user->member_id);

						foreach($customers as $c)
						{
							$c = new Customer_Model($c->id);
							if($contact_model->type == Contact_Model::TYPE_EMAIL)
							{
								$c->email = $contact_model->value;
							}
							else if($contact_model->type == Contact_Model::TYPE_PHONE)
							{
								$prefix = $contact_model->get_phone_prefix();
								$c->phone = $prefix . $contact_model->value;
							}

							$c->save_throwable();
						}

						$contract_model->make_member_edit_amendment($user->member_id, $form_data['amendment_contract_id'], $changes);
					}

					// mail redirection
					if (Settings::get('email_enabled') &&
							$contact_model->type == Contact_Model::TYPE_EMAIL)
					{  
							$redirect = $form_data['mail_redirection'] ? 1 : 0;
							$contact_model->set_user_redirected_email($user_id, $redirect);

					}

					$contact_model->save_throwable();
				}
				else 
				{
					$form_data = $form->as_array();
					$contact_model = new Contact_Model($contact_id);
					$contact_model->add($user);
					$contact_model->save_throwable();
					if (Settings::get('email_enabled') &&
							$contact_model->type == Contact_Model::TYPE_EMAIL)
					{  
						$redirect = $form_data['mail_redirection'] ? 1 : 0;
						$contact_model->set_user_redirected_email($user_id, $redirect);
					}

					// Save as verified if required
					if($key && $current_verified)
					{
						$uc_model->verify_contact($user->id, $contact_model->id);

						$changes = array
						(
							$key => array
							(
								'prev' => $old_val,
								'curr' => $contact_model->value 
							)
						);

						// Update customer accounts info
						$customers = $customer_model->get_all_member_accounts($user->member_id);

						foreach($customers as $c)
						{
							$c = new Customer_Model($c->id);
							if($contact_model->type == Contact_Model::TYPE_EMAIL)
							{
								$c->email = $contact_model->value;
							}
							else if($contact_model->type == Contact_Model::TYPE_PHONE)
							{
								$prefix = $contact_model->get_phone_prefix();
								$c->phone = $prefix . $contact_model->value;
							}

							$c->save_throwable();
						}

						$contract_model->make_member_edit_amendment($user->member_id, $form_data['amendment_contract_id'], $changes);
					}
				}
				$contact_model->transaction_commit();
				status::success('Additional contacts have been successfully updated');
				$this->redirect('contacts/show_by_user/', $user_id);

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
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller','members'))
					->disable_translation()
					->link('members/show/' . $user->member->id, 
							$user->member,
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
					->text('Edit');

			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('contacts/edit');
			$view->content->contact_type = $enum_type_model->get_value(
					$contact_model->type
			);
			$view->content->country_code = $country_code;
			$view->content->user_id = $user_id;
			$view->content->form = $form->html();
			$view->render(TRUE);
		}
	} // end of additional_contacts function
	
	/**
	 * Deletes contact of user
	 * 
	 * @author Ondřej Fibich
	 * @param type $user_id
	 * @param type $contact_id 
	 */
	public function delete($user_id = NULL, $contact_id = NULL)
	{
		if (empty($user_id) || !is_numeric($user_id))
		{
			Controller::error(RECORD);
		}

		$user = new User_Model($user_id);

		if (!$user || !$user->id)
		{
			Controller::error(RECORD);
		}

		$contact_model = new Contact_Model($contact_id);
		$country_model = new Country_Model();

		// rights
		if (!$this->acl_check_delete(
				'Users_Controller', 'additional_contacts', $user->member_id
			))
		{
			Controller::error(ACCESS);
		}

		if (!$contact_model->id)
		{
			Controller::error(RECORD);
		}

		$uc_model = new Users_contacts_Model();
		$current_verified = $uc_model->is_contact_verified($user->id, $contact_id);

		if($current_verified)
		{
			status::error('Cannot delete verified contact.');
			$this->redirect(Path::instance()->previous());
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
				if ($contact_model->count_all_users_contacts(
						$user_id, $contact_model->type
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
				$contact_model->remove($user);
				$contact_model->save();
			}

			status::success('Contact has been deleted');
		}
		else
		{
			status::warning('Cannot delete, there are other records depending on this one.');
		}
		$this->redirect('contacts/show_by_user/',$user_id);
		
	} // end of additional_contacts function
	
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
