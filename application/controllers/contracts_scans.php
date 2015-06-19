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
 * Manages scans of contracts
 * 
 * @author Michal Kliment
 * @package	Controller
 */
class Contracts_scans_Controller extends Controller
{
	/**
	 * Adds new scan to given contract
	 * 
	 * @author Michal Kliment
	 * @param type $contract_id
	 */
	public function add($contract_id = NULL)
	{
		// bad parameter
		if (!$contract_id)
			Controller::warning (PARAMETER);
		
		$contract = new Contract_Model($contract_id);
		
		// contract doesn't exist
		if (!$contract->id)
			Controller::error (RECORD);
		
		// access control
		if (!$this->acl_check_new('Contracts_Controller', 'contract', $contract->member_id))
			Controller::error(ACCESS);
		
		$form = new Forge();
		
		$form->set_attr('class', 'form nopopup');
		
		$form->group('Basic data');
		
		$form->input('name')
			->label('name')
			->rules('length[3,255]');
		
		$form->upload('file')
			->rules('required');
		
		$form->submit('Upload');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
			
			try
			{
				$contract->transaction_start();
				
				// create new file
				$file = new File_Model();

				if (empty($form_data['name']))
					$file->name = $_FILES['file']['name'];
				else 				
					$file->name = $form_data['name'];
				
				$file->mime = $_FILES['file']['type'];
				$file->size = $_FILES['file']['size'];
				$file->hash = sha1_file($form_data['file'], true);
				$file->data = file_get_contents($form_data['file']);
				$file->created = date("Y-m-d H:i:s");
				$file->creator_id = $_SESSION['user_id'];
				$file->file_category_id = ORM::factory('file_category')
					->get_contract_scans_category_id();
				
				$file->save_throwable();
				
				// delete temporary file
				unlink($form->file->value);
				
				$contract->add($file);
				
				$contract->save_throwable();
				
				$contract->transaction_commit();
				
				status::success('Scan has been successfully added.');
			} 
			catch (Exception $e) 
			{
				$contract->transaction_rollback();
				status::error('Error - cannot add scan.');
			}
			
			url::redirect('contracts/show/'.$contract->id);
		}
		else
		{
			// breadcrumbs
			$breadcrumbs = breadcrumbs::add()
					->link('members/show_all', 'Members',
							$this->acl_check_view('Members_Controller', 'members'))
					->disable_translation()
					->link('members/show/'.$contract->member->id,
							$contract->member,
							$this->acl_check_view(
									'Members_Controller', 'members', $contract->member->id
							)
					)
					->enable_translation()
					->link('contracts/show_by_member/'.$contract->member->id, 'Contracts',
							$this->acl_check_view('Contracts_Controller', 'contract', $contract->member->id));

			if ($contract->type == Contract_Model::TYPE_CONTRACT)
			{
				$breadcrumbs->link('contracts/show/'.$contract->id, $contract,
						$this->acl_check_view('Contracts_Controller', 'contract', $contract->member->id));

				$title =  __('Add new scan to contract');
			}
			else
			{
				$title = __('Add new scan to amendment');
			}

			$breadcrumbs->text('Add new scan');

			$view = new View('main');
			$view->breadcrumbs = $breadcrumbs;
			$view->title = $title;
			$view->content = new View('form');
			$view->content->headline = $title;
			$view->content->form = $form;
			$view->render(TRUE);
		}
	}
	
	/**
	 * Deletes scan of contract
	 * 
	 * @author Michal Kliment
	 * @param integer $file_id
	 */
	public function delete($file_id = NULL)
	{
		// bad parameter
		if (!$file_id)
			Controller::warning(PARAMETER);
		
		$file = new File_Model($file_id);
		
		// file doesn't exist
		if (!$file->id)
			Controller::error(RECORD);
		
		// access control
		if (!$this->acl_check_delete('Files_Controller', 'files'))
			Controller::error(ACCESS);
		
		$contract = $file->contracts->current();
		
		try
		{
			$file->transaction_start();
			
			$contract->remove($file);
			
			$contract->save_throwable();
			
			$file->delete_throwable();
			
			$file->transaction_commit();
			status::success('Scan has been successfully deleted.');
		}
		catch (Exception $e)
		{
			$file->transaction_rollback();
			status::error('Error - Cannot delete scan.');
		}
		
		$this->redirect('contracts/show/', $contract->id);
	}
}