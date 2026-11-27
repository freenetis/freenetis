<?php defined('SYSPATH') or die('No direct script access.');
/*
 * This file is part of open source system FreenetIS
 * and it is release under GPLv3 licence.
 * 
 * More info about licence can be found:
 * http://www.gnu.org/licenses/gpl-3.0.html
 * 
 * More info about project can be found:
 * http://www.freenetis.org/
 * 
 */

require_once APPPATH . '/vendors/phpax-rs/loader.php';
require_once APPPATH . '/vendors/php-http-auth-server/loader.php';

/**
 *
 * @author Filip Miskarik
 * @package Controller
 * @since 1.2
 */
class User_contacts_Controller extends Controller
{
	/**
	 * Function for editing comment on member contact
	 * 
	 * @param type $user_id
	 * @param type $contact_id
	 * 
	 * @author Filip Miskarik
	 */
	public function edit_comment($user_id = NULL, $contact_id = NULL)
	{
		if (empty($user_id) || !is_numeric($user_id))
		{
			Controller::warning(PARAMETER);
		}
		
		if (empty($contact_id) || !is_numeric($contact_id))
		{
			Controller::warning(PARAMETER);
		}
			
		$user_contact_model = new Users_contacts_Model();
		$contact = new Contact_Model($contact_id);
		$user = new User_Model($user_id);

		if (!$this->acl_check_edit(
			'User_contacts_Controller', 'comments'
		))
		{
			Controller::error(ACCESS);
		}

		if (!$contact || !$contact->id)
		{
			Controller::error(RECORD);
		}

		if (!$user || !$user->id)
		{
			Controller::error(RECORD);
		}

		$form = new Forge();
		$form->set_attr('class', 'form nopopup');
		$users_contacts_model = new Users_contacts_Model();
		$comment = $users_contacts_model->get_comment($user_id, $contact_id);

		$form->textarea('comment')
			->value($comment);

		$form->submit('Save');
		if ($form->validate())
		{
			$form_data = $form->as_array();

			$comment = $form_data['comment'];

			$user_contact_model->set_comment_for_contact($user_id, $contact_id, $comment);
			status::success('Comment for contact has been successfully edited');

			$this->redirect_json_aware("members/show/" . $user->member->id);
		}

		$breadcrumbs = breadcrumbs::add()
			->link('members/show_all', 'Members',
				$this->acl_check_view('Members_Controller', 'members'))
			->disable_translation()
			->link('members/show/' . $user->id, $user->name . ' ' . $user->surname, $this->acl_check_view('Members_Controller', 'user_id'))
			->enable_translation()
			->text($contact->value)
			->text('Edit comment of contact');

		

		$view = new View('main');
		$view->title = __('Edit comment of contact');
		$view->content = new View('form');
		$view->content->headline = __('Edit comment of contact');
		$view->content->form = $form->html();
		$view->content->link_back = '';
		$view->breadcrumbs = $breadcrumbs;
		$view->render(TRUE);
	}
}
