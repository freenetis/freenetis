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
 * Controller performs user registration by him self.
 * 
 * @package Controller
 */
class Registration_Controller extends Controller
{

	/**
	 * Function to self-registration of candidates about membership (applicants
	 * 
	 * @author Michal Kliment, Jiri Svitak, Ondřej Fibich
	 */
	public function index()
	{
		// if self-registration is not allow, redirect to login page
		if ((!$this->session->get('user_id', 0) && !$this->settings->get('self_registration')) ||
			($this->session->get('user_id', 0) && !$this->acl_check_new('Members_Controller', 'applicants'))
			)
		{
			url::redirect('login');
		}
		
		// countries
		$country_model = new Country_Model();

		// list for phone prefixes
		$phone_prefixes = $country_model->select_country_code_list();

		// registration form
		$form = new Forge('registration');
		
		$form->group('Login data');
		
		$form->input('login')
				->label('Username')
				->help(help::hint('login_name'))
				->rules('required|length[5,20]')
				->callback(array($this, 'valid_username'));
		
		$pass_min_len = Settings::get('security_password_length');
		
		$form->password('password')
				->help(help::hint('password'))
				->rules('required|length['.$pass_min_len.',50]')
				->class('main_password');
		
		$form->password('confirm_password')
				->rules('required|length['.$pass_min_len.',50]')
				->matches($form->password);
		
		$form->group('Basic information');
		
		$form->input('title1')
				->label('Pre title')
				->rules('length[3,40]');
		
		$form->input('name')
				->rules('required|length[3,30]');
		
		$form->input('middle_name')
				->rules('length[3,30]');
		
		$form->input('surname')
				->rules('required|length[3,60]');
		
		$form->input('title2')
				->label('Post title')
				->rules('length[3,30]');
		
		$form->date('birthday')
				->label('Birthday')
				->years(date('Y') - 100, date('Y'))
				->rules('required');
		
		$legalp_group = $form->group('Legal person innformation')->visible(FALSE);
		
		$legalp_group->input('membername')
				->label('Name of organization')
				->rules('length[1,60]');
		
		$legalp_group->input('organization_identifier')
				->label('Organization identifier')
				->rules('length[3,20]');

		$form->group('Address');
		
		Address_points_Controller::create_address_point_form($form);
		
		$form->group('Contact information');
		
		$form->dropdown('phone_prefix')
				->label('Phone')
				->rules('required')
				->options($phone_prefixes)
				->selected(Settings::get('default_country'))
				->class('join1')
				->style('width:70px');
		
		$form->input('phone')
				->rules('required|length[9,40]')
				->callback(array($this, 'valid_phone'))
				->class('join2')
				->style('width:180px');
		
		$email_required = '';
		
		if (!Settings::get('self_registration_applicant_email_not_required'))
		{
			$email_required = 'required|';
		}
		
		$form->input('email')
				->rules($email_required.'length[3,100]|valid_email')
				->callback(array($this, 'valid_email'))
				->style('width:250px');
		
		$form->group('Additional information');
		
		$form->textarea('comment')
				->class('comment_ta');

		$form->submit('Register');
		

		// posted form
		if ($form->validate())
		{
			$user = new User_Model;
			
			$form_data = $form->as_array();
			
			$ap_valid = false;
			$address_point_id = NULL;
			
			try
			{
				$address_point_id = Address_points_Controller::get_address_point_from_form($form_data);
				$ap_valid = true;
			}
			catch (InvalidArgumentException $e)		// REGEX validation failed
			{
				$group_address->street->add_error('required', __('Invalid address point.'));
			}
			catch (Invalid_Address_Exception $e)	// Address point server validation failed
			{
				$group_address->street->add_error('required', __('Invalid address point.'));
			}
			catch (Duplicate_Town_Database_Exception $e)	// Duplicate town
			{
				Log_queue_Model::error('Duplicate town in database', $e);
			}
			catch (Duplicate_Street_Database_Exception $e)	// Duplicate street
			{
				Log_queue_Model::error('Duplicate street in database', $e);
			}
			
			if ($ap_valid)
			{
				try
				{
					// start transaction
					$user->transaction_start();

					$member = new Member_Model;
					$enum_type = new Enum_type_Model();

					$user->login = $form_data['login'];
					$user->password = sha1($form_data['password']);
					$user->name = $form_data['name'];
					$user->middle_name = $form_data['middle_name'];
					$user->surname = $form_data['surname'];
					$user->pre_title = $form_data['title1'];
					$user->post_title = $form_data['title2'];
					$user->birthday = date('Y-m-d', $form_data['birthday']);
					$user->type = User_Model::MAIN_USER;

					// entrance fee
					$fee_model = new Fee_Model();
					$fee = $fee_model->get_by_date_type(date('Y-m-d'), 'entrance fee');

					if (is_object($fee) && $fee->id)
					{
						$entrance_fee = $fee->fee;
					}
					else
					{
						$entrance_fee = 0;
					}

					// speed class
					$speed_class_model = new Speed_class_Model();
					$default_speed_class = $speed_class_model->get_applicants_default_class();

					if ($default_speed_class)
					{
						$member->speed_class_id = $default_speed_class->id;
					}

					$member->name = ($form_data['membername'] != '') ?
							$form_data['membername'] : $user->name . ' ' . $user->surname;
					$member->address_point_id = $address_point_id;
					$member->type = Member_Model::TYPE_APPLICANT;
					$member->organization_identifier = $form_data['organization_identifier'];
					$member->entrance_fee = $entrance_fee;
					$member->applicant_registration_datetime = date('Y-m-d H:i:s');
					$member->comment = $form_data['comment'];
					$member->save_throwable();

					$user->member_id = $member->id;
					$user->save_throwable();

					$member->user_id = $user->id;
					$member->save_throwable();

					// telephone
					$contact = new Contact_Model();
					$contact->type = Contact_Model::TYPE_PHONE;
					$contact->value = $form_data['phone'];
					$contact->save_throwable();
					$contact->add($user);
					$contact->save_throwable();
					$phone_country = new Country_Model($form_data['phone_prefix']);
					$contact->add($phone_country);
					$contact->save_throwable();
					$contact->clear();
					// email
					$contact->type = Contact_Model::TYPE_EMAIL;
					$contact->value = $form_data['email'];
					$contact->save_throwable();
					$contact->add($user);
					$contact->save_throwable();

					// account
					$account = new Account_Model();
					$account->member_id = $member->id;
					$account->account_attribute_id = Account_attribute_Model::CREDIT;
					if ($form_data['membername'] == '')
						$account->name = $form_data['surname'] . ' ' . $form_data['name'];
					else
						$account->name = $form_data['membername'];
					$account->save_throwable();

					// save allowed subnets count of member
					$allowed_subnets_count = new Allowed_subnets_count_Model();
					$allowed_subnets_count->member_id = $member->id;
					$allowed_subnets_count->count = Settings::get('allowed_subnets_default_count');
					$allowed_subnets_count->save_throwable();

					// access rights of expectant for membership (wannabe - aro group 23)
					$groups_aro_map = new Groups_aro_map_Model();
					$groups_aro_map->aro_id = $user->id;
					$groups_aro_map->group_id = Aro_group_Model::REGISTERED_APPLICANTS;
					$groups_aro_map->save_throwable();

					// commit transaction
					$user->transaction_commit();

					if ($this->user_id)
					{
						status::success('Registration has been sended');
						$this->redirect('members/show_all');
					}
					else
					{
						url::redirect('registration/complete');
					}
				}
				catch (Exception $ex)
				{
					$user->transaction_rollback();
					status::error('Cannot complete registration.', $ex);
					Log::add_exception($ex);
				}
			}
		}
		
		if ($this->user_id)
		{
			$headline = __('Register applicant');

			// breadcrumbs navigation			
			$breadcrumbs = breadcrumbs::add()
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller','members'))
					->disable_translation()
					->text($headline);
			
			$view = new View('main');
			$view->title = $headline;
			$view->breadcrumbs = $breadcrumbs->html();
			$view->content = new View('form');
			$view->content->form = $form->html();
			$view->content->headline = $headline;
			$view->render(TRUE);
		}
		else
		{
			$headline = __('Registration form');

			$view = new View('registration/index');
			$view->title = $headline;
			$view->form = $form->html();
			$view->render(TRUE);
		}
	}
	
	/**
	 * Info about registration after correct sending
	 * 
	 * @author Ondřej Fibich
	 */
	public function complete()
	{
		$view = new View('registration/done');
		$view->render(TRUE);
	}
	
	/**
	 * Check if username is valid
	 *
	 * @param string $input 
	 */
	public static function valid_username($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$user_model = new User_Model();
		$username_regex = Settings::get('username_regex');
		
		if ($user_model->username_exist($input->value) && !trim($input->value) == '')
		{
			$input->add_error('required', __('Username already exists in database'));
		}
		else if (preg_match($username_regex, $input->value) == 0)
		{
			$input->add_error(
					'required', __('Login must contains only a-z and 0-9 and starts with literal.')
			);
		}
	}

	/**
	 * Check if phone is valis
	 *
	 * @param string $input 
	 */
	public static function valid_phone($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$user_model = new User_Model();
		
		if ($user_model->phone_exist($input->value) && !trim($input->value) == '')
		{
			$input->add_error('required', __('Phone already exists in database.'));
		}
	}

	/**
	 * Check if email is valis
	 *
	 * @param string $input 
	 */
	public static function valid_email($input = NULL)
	{
		// validators cannot be accessed
		if (empty($input) || !is_object($input))
		{
			self::error(PAGE);
		}
		
		$user_model = new User_Model();
		if ($user_model->email_exist($input->value) && !trim($input->value) == '')
		{
			$input->add_error('required', __('Email already exists in database.'));
		}
	}
}
