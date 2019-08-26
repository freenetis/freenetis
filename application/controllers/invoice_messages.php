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

require_once APPPATH."libraries/dbase/Dbase_Table.php";
require_once APPPATH."libraries/dbase/Dbase_Column.php";


/*
 * Controller performs actions over invoice messages.
 *
 * @author Jakub Juračka
 * @package Controller
 */

class Invoice_messages_Controller extends Controller
{
        /**
	 * Constructor, only test if finance is enabled
	 */
	public function __construct()
	{
		parent::__construct();

		if (!Settings::get('finance_enabled'))
			Controller::error (ACCESS);
	}
        
        
        public function show($id = 0)
        {
                if(!$id)
                {
                        Controller::error (PARAMETER);
                        $this->redirect('invoices/show_all');
                }
                
                $invoice_message_model = new Invoices_message_Model();
                
                $message_detail = $invoice_message_model->get_message_detail($id)[0];
                
                
                if(!$message_detail || !$message_detail->id)
                {
                        status::error("Message not found.");
                        $this->redirect('invoices/show_all');
                }
                
                $file = new File_Model($message_detail->file_id);
                
                // breadcrumbs
		$breadcrumbs = breadcrumbs::add()
				->link('invoices/show/' . $message_detail->invoice_id, 'Invoice detail',
						$this->acl_check_view('Invoices_Controller', 'invoices'))
				->text('message');
                

                $view = new View('main');
                $view->title = __('Invoice message detail');
                $view->breadcrumbs = $breadcrumbs->html();
                $view->content = new View('invoices/messages');
                $view->content->headline = __('Show invoice message detail');
		$view->content->invoice_msg = $message_detail;
		$view->content->file = $file;

		$view->render(TRUE);
                
                
        }
        
        
}