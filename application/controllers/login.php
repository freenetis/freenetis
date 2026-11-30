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
 * Controller performs user login and logout to system.
 * 
 * PHP8.1-tested
 * 
 * @package Controller
 */
class Login_Controller extends Controller
{
	/**
	 * Hadles user login
	 *
	 * @param mixed $error 
	 */
	public function index($error = FALSE, $success = FALSE)
	{
		Cookie::set('testcookie', 'enabled', 3600);

		// redirect if cookies not enabled to ensure that this is not the first
		// time when user access FreenetIS
		if (!isset($_COOKIE['testcookie']) && 
			!isset($_GET['cookies_failed']) && 
			Request::$accept_type != 'application/json')
		{
			url::redirect('login?cookies_failed=true');
		}

		if ($this->input->post('submit') != '')
		{
			// test if cookie is enabled
			if (!isset($_COOKIE['testcookie']) && Request::$accept_type != 'application/json') 
			{
				$error = __('Cookies must be enabled.');
			}
			else
			{
				// Check the username and password
				$user_model = new User_Model();
				
				$user_id = $user_model->login_request(
						$this->input->post('username'),
						$this->input->post('password')
				);

				// correct input?
				if ($user_id)
				{
					$user = ORM::factory('user')->where(array
					(
							'id' => $user_id
					))->find();
					
					$member = ORM::factory('member')->where(array
					(
							'id' => $user->member->id
					))->find();
					
					if ($member->locked)
					{
						$error = __('Your accout has been locked.').' '
								.__('Please contact administrator.');
					}
					elseif ($user->password_is_onetime)
					{
						$this->session->set('onetime_username', $this->input->post('username'));
						$this->session->set('onetime_logintime', time());

						// For the new frontend (JSON requests) say in the response where
						// to go next: fetch would follow the redirect silently, so the
						// one-time session is announced instead of redirected to. The
						// session itself stays as it is - it has no user_id, so it is NOT
						// a logged-in user, only a permission to change the password.
						if (Request::$accept_type == 'application/json')
						{
							// Just return response about required password change
							echo json_encode(array
							(
								'success' => TRUE,
								'redirect' => 'login/change_password',
								'password_change_required' => TRUE
							));
							die;
						}

						url::redirect('login/change_password');
					}
					else
					{
						$this->session->set('username', $this->input->post('username'));
						$this->session->set('user_id', $user_id);
						$user_model->clear();
						
						$user_model->find($user_id);
						$member_id = $user_model->member_id;
						$user_type = $user_model->type;
						$this->session->set('member_id', $user_model->member_id);
						$this->session->set('user_full_name', $user_model->get_full_name());
						$this->session->set('user_name', $user_model->name);
						$this->session->set('user_surname', $user_model->surname);
						$this->session->set('user_type', $user_type);
						$user_model->clear();
						
						$user_model->where(array
						(
								'member_id'	=> $member_id,
								'type!='	=> User_Model::USER
						))->find();
						
						$this->session->set('member_login', $user_model->login);

						// information about users' last login is saved
						$login_log = new Login_log_Model();
						$login_log->user_id = $user_id;
						$login_log->time = date('Y-m-d H:i:s');
						$login_log->IP_address = server::remote_addr();
						$login_log->save();
						
						status::success('You have been successfully logged in.');
						$redirect_to = null;
						
						if ($this->session->get('referer') != '')
						{
							$redirect_to = $this->session->get('referer');
						}
						else
						{
							$favourite = ORM::factory('user_favourite_pages')->get_user_default_page($user_id);

							if ($favourite)
							{
								$redirect_to = $favourite->page;
							}
							else
							{
								if ($user_type != User_Model::USER)
								{
									$redirect_to = 'members/show/'.$member_id;
								}
								else
								{
									$redirect_to = 'users/show/'.$user_id;
								}
							}
						}


						if(Request::$accept_type == 'application/json')
						{
							// Just return response about successfull login
							echo json_encode(array
							(
								'success' => true,
								'redirect' => $redirect_to
							));
							die;
						}

						url::redirect($redirect_to);
						
					}
				}
				else
				{
					$error = __('Username or password do not match.');
				}	
			}
		}

		// check if is logged in 
		else if (isset($_SESSION['username']))
		{
			$favourite = ORM::factory('user_favourite_pages')->get_user_default_page($_SESSION['user_id']);
							
			if ($favourite)
			{
				url::redirect($favourite->page);
			}
			else
			{
				if ($_SESSION['username'] == $_SESSION['member_login'])
				{
					url::redirect('members/show/'.$_SESSION['member_id']);
				}
				else
				{
					url::redirect('users/show/'.$_SESSION['user_id']);
				}
			}
		}
		
		// view
		$login = new View('login/index');
		$login->title = __('Login to');		
		$login->error = (!$error) ? $this->session->get_once('err_message') : $error;
		$login->success = $success;
		
		// connnection request
		if (mb_strpos($this->session->get('referer'), 'connection_requests/add') !== FALSE &&
			!$error)
		{
			$login->error = __('For the connection request creation you must login to your account.');
		}

		$login->render(TRUE);
	}

	/**
	 * Function logs out user from the system.
	 */
	public function logout()
	{
		$this->session->destroy();	
		$this->index(FALSE, __('You have been successfully logged out.'));
	}

	/**
	 * Function shows page for changing one time password
	 */
	public function change_password()
	{
		$error = '';

		if (@$_SESSION['onetime_username'] == NULL ||
			@$_SESSION['onetime_logintime'] == NULL ||
			@$_SESSION['onetime_logintime'] < time() - 60*60)
		{
			// For the new frontend (JSON requests) the same message as the old
			// frontend gets via err_message is returned in the response instead
			// of the silent redirect, which fetch would follow.
			if (Request::$accept_type == 'application/json')
			{
				echo json_encode(array
				(
					'success' => FALSE,
					'error' => __('Error - cant change password').' '.url_lang::lang('states.Access denied')
				));
				die;
			}

			$this->session->set('err_message', __('Error - cant change password').' <br/> '.url_lang::lang('states.Access denied'));
			url::redirect('login');
		}

		$user_model = ORM::factory('user')->where(array
		(
			'login' => $_SESSION['onetime_username']
		))->find();

		if ($user_model->password_is_onetime != 1)
		{
			// For the new frontend (JSON requests) the refusal is returned in the
			// response, the old frontend keeps the silent redirect.
			if (Request::$accept_type == 'application/json')
			{
				echo json_encode(array
				(
					'success' => FALSE,
					'error' => url_lang::lang('states.Access denied')
				));
				die;
			}

			url::redirect('login');
		}

		if ($this->input->post('submit') != '')
		{
			if ($this->input->post('password') == $this->input->post('confirm_password'))
			{
				try
				{
					$user_model->transaction_start();

					$user_model->password_is_onetime = 0;
					$user_model->password = sha1($this->input->post('password'));

					$user_model->save_throwable();

					$user_model->transaction_commit();

					// Clean up $_SESSION data
					$this->session->del(array('onetime_username', 'onetime_logintime'));

					// Clean up $_POST data
					$_POST = array();

					// For the new frontend (JSON requests) return an instruction to
					// log in again with the new password. The one-time session is gone
					// and never becomes a logged-in user, so there is nothing to sign
					// the user in with - the plain login screen is the next stop.
					if (Request::$accept_type == 'application/json')
					{
						echo json_encode(array
						(
							'success' => TRUE,
							'redirect' => 'login',
							'message' => __('Password has been successfully changed')
						));
						die;
					}

					$this->index(FALSE, __('Password has been successfully changed'));
					die;
				}
				catch (Exception $e)
				{
					$user_model->transaction_rollback();

					throw $e;
				}
			}
			else
			{
				$error = url_lang::lang('validation.matches', array(__('Password'), __('Confirm password')));

				// For the new frontend (JSON requests) the validation message is
				// returned in the response instead of being rendered into the view.
				if (Request::$accept_type == 'application/json')
				{
					echo json_encode(array
					(
						'success' => FALSE,
						'error' => $error
					));
					die;
				}
			}
		}

		$view = new View('login/change_password');
		$view->title = __('New password');
		$view->error = (!$error) ? $this->session->get_once('err_message') : $error;
		$view->render(TRUE);
	}
}
