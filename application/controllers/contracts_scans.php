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
		
		$filename = $contract_id."_".utf8::transliterate_to_ascii(str_replace(' ', '_', $contract->member->name)).date("Y-m-d_H-i-s");
                
                $directory = '';

                if (File_Model::check_path($contract->member->id, 'contracts_scan'))
                {
                        $directory = 'media/upload/members/'.$contract->member->id.'/contracts_scan/';
                }
                else 
                {
                        status::error('permission denied');
                        throw new Exception('Error - permission denied or other error');
                }
                
		$form->upload('file')
			->rules('required')
                        ->directory($directory)
                        ->new_name($filename);
                
		$form->submit('Upload');
		
		// form is validate
		if ($form->validate())
		{
			$form_data = $form->as_array();
                        
			try
			{
				$contract->transaction_start();
                                
                                $suffix = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
                                
                                $file_path = '/var/www/html/' . $directory . $filename;
                                
                                if (!(file_exists($file_path) 
                                        && rename($file_path, $file_path . "." . $suffix)))
                                {
                                        throw new Exception('Error with saving file.');
                                }

				$file = new File_Model();
				
				$file->mime = $_FILES['file']['type'];
                                $file->path = $file_path. "." . $suffix;
                                if($file->mime != 'application/pdf' && $file->mime != 'image/jpeg' && $file->mime != 'image/png')
                                {
                                    @unlink($file->path);
                                    status::error('error with saving file unsupported file type');
                                    throw new Exception();
                                }
				$file->name = $filename.'.'.ltrim(strstr($file->mime, '/'), '/');
				$file->size = $_FILES['file']['size'];
				$file->hash = sha1_file($file_path. "." . $suffix, true);
				$file->created = date("Y-m-d H:i:s");
				$file->creator_id = $_SESSION['user_id'];

				$file->save_throwable();			
				
				$contract->add($file);
				
				$contract->save_throwable();
				
				$contract->transaction_commit();
				
				status::success('Scan has been successfully added.');

			} 
			catch (Exception $e) 
			{
				$contract->transaction_rollback();
				status::error($e->getMessage());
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
                                $text = __('Add new scan to amendment');
                                $parent_contract = new Contract_Model($contract->contract_id);
                                $breadcrumbs->enable_translation()
                                    ->link('contracts/show/'.$contract->contract_id, $parent_contract,
                                            $this->acl_check_view('Contracts_Controller', 'contract', $contract->member->id))
                                    ->enable_translation()
                                    ->text('Amendments')
                                    ->disable_translation()
                                    ->text($text);
				$title = __('Add new scan to amendment');
			}

//			$breadcrumbs->text('Add new scan');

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
                        
                        @unlink($file->path);
			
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