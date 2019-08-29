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


/*
 * Controller performs actions over invoice messages.
 *
 * @author Jakub Juračka
 * @package Controller
 */

class Invoices_messages_Controller extends Controller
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


		public function show($invoices_message_id = NULL)
		{
				if(!$invoices_message_id)
						Controller::warning (PARAMETER);

				$invoice_message_model = new Invoices_message_Model();

				$message_detail = $invoice_message_model
					->get_message_detail($invoices_message_id);

				if(!$message_detail || !$message_detail->id)
				{
						Controller::error(RECORD);
				}

				$file = new File_Model($message_detail->file_id);

				$invoice = new Invoice_Model($message_detail->invoice_id);

				// breadcrumbs
				$breadcrumbs = breadcrumbs::add()
						->link('invoices/show_all', 'Invoices',
								$this->acl_check_view('Invoices_Controller', 'invoices'))
						->link('invoices/show/' . $message_detail->invoice_id, $invoice,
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
