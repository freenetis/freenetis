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
 * Task auto downloads of statements of bank accounts of association
 * 
 * @author Ondrej Fibich
 * @package Task
 */
class Finance_ImportBankStatements_Task extends KO7_Minion_Task
{
    protected $_options = [
        'force' => FALSE,
        'email' => TRUE,
        'sms' => TRUE,
    ];
    
    const MINUTE = '07';
    
    /**
	 * Build validation rules for task options
	 *
	 * @param Validation $validation
	 * @return Validation
	 */
	public function build_validation(Validation $validation)
    {
        return parent::build_validation($validation)
            ->rule('email', 'boolean')
            ->rule('sms', 'boolean');
    }
    
	protected function _execute(array $params)
	{
        $association = new Member_Model(Member_Model::ASSOCIATION);
        $user_id = $association->get_main_user();
        
        $bank_account_model = new Bank_account_Model();
        
        // for each bank account of association
        $accounts = $bank_account_model->get_assoc_bank_accounts();
       	
       	try
       	{
            // models and data
      		$baad_model = new Bank_accounts_automatical_download_Model();
      		
      		// try for each account
      		foreach ($accounts as $account)
      		{
     			// get settings
     			try
     			{
    				$settings = Bank_Account_Settings::factory($account->type);
    				$settings->load_column_data($account->settings);
     			}
     			catch (InvalidArgumentException $e) // no settings
     			{
                    continue;
     			}
     			
     			// check if enabled
     			if (!$settings->can_download_statements_automatically())
     			{
                    continue;
     			}
     			
     			// bank account
     			$bank_account_model->find($account->id);
        
                // check activity rules
                if (!Valid::true($params['force']))
                {
                    $rules = $baad_model->get_bank_account_settings($account->id);
                    
         			// activate flags
         			$activate = $a_email = $a_sms = FALSE;
         			// get all rules that match
         			$filtered_rules = Time_Activity_Rule::filter_rules(
        				$rules, self::MINUTE, time()
         			);				
         			// check all rules if redir/email/sms should be activated now
         			foreach ($filtered_rules as $rule)
         			{
        				$activate = TRUE;
        				$a_email = $a_email || $rule->email_enabled;
        				$a_sms = $a_sms || $rule->sms_enabled;
         			}
         			
                    // any rule?
         			if (!$activate)
         			{
                        $this->_warning("Skipped, no rule matches. Use --force=true to force execution");
                        continue;
         			}
                }
                else
                {
                    $a_email = TRUE;
                    $a_sms = TRUE;
                }
                
                // global options
     			$a_email = $a_email && Settings::get('email_enabled') && Valid::true($params['email']);
     			$a_sms = $a_sms && Settings::get('sms_enabled') && Valid::true($params['sms']);
                
                // download&import
                $bs = Bank_Statement_File_Importer::download(
                    $bank_account_model,
                    $settings,
                    $user_id,
                    $a_email,
                    $a_sms
                );
    				
				// inform
				if ($bs)
				{
   					$tc = $bs->bank_transfers->count();
   					$aurl = '/bank_transfers/show_by_bank_statement/' . $bs->id;
				
   					$args = array
   					(
  						($tc > 0) ? html::anchor($aurl, $bs->id) : __('empty', array(), 1),
  						$tc, 
  						$bank_account_model->name . ' - ' .
  						$bank_account_model->account_nr . '/' .
  						$bank_account_model->bank_nr
   					);
				
   					$m = __('Bank statement (%s) with %d transfers for bank account '
    				. '"%s" has been automatically downloaded and imported',
    				$args);
				
				    $this->_success($m);
				
   					// if empty => delete
   					if (!$tc)
   					{
  						$bs->delete_throwable();
   					}
				}
      		}
       	}
       	catch (Exception $e)
       	{
      		$this->_error('Cannot download and import bank statement for account ' . $bank_account_model->name, $e);
       	}
	}
}
