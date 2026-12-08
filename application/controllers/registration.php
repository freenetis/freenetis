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
 * PHP8.1-tested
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
			$this->redirect_json_aware('login');
		}
		
		// countries
		$country_model = new Country_Model();
		$arr_countries = $country_model->where('enabled', 1)->select_list('id', 'country_name');
		
		// streets
		$arr_streets = array
		(
			NULL => '--- ' . __('Without street') . ' ---'
		) + ORM::factory('street')->select_list('id', 'street');
		
		// towns with zip code and quarter
		$arr_towns = array
		(
			NULL => '--- ' . __('Select town') . ' ---'
		) + ORM::factory('town')->select_list_with_quater();
		
		// list for phone prefixes
		$phone_prefixes = $country_model->select_country_code_list();

		// registration form
		$form = new Forge('registration');
		
		$group_login = $form->group('Login data');

		$group_login->input('login')
				->label('Username')
				->help(help::hint('login_name'))
				->rules('required|length[5,20]')
				->callback(array($this, 'valid_username'));

		$pass_min_len = Settings::get('security_password_length');

		$group_login->password('password')
				->help(help::hint('password'))
				->rules('required|length['.$pass_min_len.',50]')
				->class('main_password')
				->strength_checked();

		$group_login->password('confirm_password')
				->rules('required|length['.$pass_min_len.',50]')
				->matches($group_login->password);

		$group_basic = $form->group('Basic information');

		$group_basic->input('title1')
				->label('Pre title')
				->rules('length[3,40]');

		$group_basic->input('name')
				->rules('required|length[3,30]');

		$group_basic->input('middle_name')
				->rules('length[3,30]');

		$group_basic->input('surname')
				->rules('required|length[3,60]');

		$group_basic->input('title2')
				->label('Post title')
				->rules('length[3,30]');

		$empty_birthday = Settings::get('users_birthday_empty_enabled');
		$min_age = Settings::get('members_age_min_limit');

		if ($empty_birthday == 0)
		{
			$group_basic->date('birthday')
				->label('Birthday')
				->years(date('Y') - 100, date('Y'))
				->rules('required');
		}
		else
		{
			if (empty($min_age))
			{
				$group_basic->date('birthday')
					->label('Birthday')
					->years(date('Y') - 100, date('Y'))
					->value('');
			}
			else
			{
				$group_basic->checkbox('older_than')
					->label(__("I'm older than %d years", array($min_age)))
					->rules('required');
			}
		}

		$legalp_group = $form->group('Legal person innformation')->visible(FALSE);

		$legalp_group->input('membername')
				->label('Name of organization')
				->rules('length[1,60]');

		$legalp_group->input('organization_identifier')
				->label('Organization identifier')
				->rules('length[3,20]');

		$group_address = $form->group('Address');

		Address_points_Controller::create_address_point_form($group_address);

		$group_contact = $form->group('Contact information');

		$group_contact->dropdown('phone_prefix')
				->label('Phone')
				->rules('required')
				->options($phone_prefixes)
				->selected(Settings::get('default_country'))
				->class('join1')
				->style('width:70px');

		$group_contact->input('phone')
				->rules('required|length[9,40]')
				->phone()
				->callback(array($this, 'valid_phone'))
				->class('join2')
				->style('width:180px');

		$email_required = '';

		if (!Settings::get('self_registration_applicant_email_not_required'))
		{
			$email_required = 'required|';
		}

		$group_contact->input('email')
				->rules($email_required.'length[3,100]|valid_email')
				->callback(array($this, 'valid_email'))
				->style('width:250px');

		$group_additional = $form->group('Additional information');

		$group_additional->textarea('comment')
				->class('comment_ta');

		$form->submit('Register');
		

		// posted form
		if ($form->validate())
		{
			$user = new User_Model;
			
			$form_data = $form->as_array();
				
			try
			{
				// start transaction
				$user->transaction_start();

				$form_data = $form->as_array();

				// gps
				$gpsx = NULL;
				$gpsy = NULL;

				if (!empty($form_data['gpsx']) && !empty($form_data['gpsy']))
				{
					$gpsx = doubleval($form_data['gpsx']);
					$gpsy = doubleval($form_data['gpsy']);

					if (gps::is_valid_degrees_coordinate($form_data['gpsx']))
					{
						$gpsx = gps::degrees2real($form_data['gpsx']);
					}

					if (gps::is_valid_degrees_coordinate($form_data['gpsy']))
					{
						$gpsy = gps::degrees2real($form_data['gpsy']);
					}
				}

				$member = new Member_Model;
				$enum_type = new Enum_type_Model();

				$user->login = $form_data['login'];
				$user->password = sha1($form_data['password']);
				$user->name = $form_data['name'];
				$user->middle_name = $form_data['middle_name'];
				$user->surname = $form_data['surname'];
				$user->pre_title = $form_data['title1'];
				$user->post_title = $form_data['title2'];
				$user->birthday = (empty($form_data['birthday']) ? NULL : date("Y-m-d",$form_data['birthday']));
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

				$member->name = ($form_data['membername'] != '') ? $form_data['membername'] : $user->name . ' ' . $user->surname;
				$member->address_point_id = Address_points_Controller::get_address_point_from_form($form_data);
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
					$this->redirect_json_aware('registration/complete');
				}
			}
			catch (Exception $ex)
			{
				$user->transaction_rollback();
				status::error('Cannot complete registration.', $ex);
				Log::add_exception($ex);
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
			$view->breadcrumbs = $breadcrumbs;
			$view->content = new View('form');
			$view->content->form = $form;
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
		
		if ($user_model->username_exist($input->value) && !text::trim($input->value) == '')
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
		
		if ($user_model->phone_exist($input->value) && !text::trim($input->value) == '')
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
		if ($user_model->email_exist($input->value) && !text::trim($input->value) == '')
		{
			$input->add_error('required', __('Email already exists in database.'));
		}
	}
}
