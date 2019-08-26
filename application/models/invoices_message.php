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
 * Invoice items
 * 
 * @package Model
 * 
 * @property integer $id
 * @property integer $invoice_id
 * @property integer $user_id
 * @property integer $file_id
 * @property integer $type
 * @property string $email_text
 * @property string $emails
 * @property string $sms_text
 * @property string $phones
 * @property datetime $date
 */
class Invoices_message_Model extends ORM
{
        //Types of messages
        const TYPE_NOTIFICATION = 0;
        const TYPE_FIRST_REMIND = 1;
        const TYPE_SECOND_REMIND = 2;
        const TYPE_THIRD_REMIND = 3;
        const TYPE_FOURTH_REMIND = 4;
        const TYPE_LAST_REMIND = 5;

    
        /**
	 * 
	 *
	 * @param integer $type
	 * @return Invoices_message model
	 */
	public function get_message_by_invoice_id($invoice_id)
	{
		if (!$invoice_id)
		{
			return NULL;
		}

                $message = ORM::factory('invoices_message')->where('invoice_id', $invoice_id)->orderby('type', 'desc')->limit(1)->find();

		if ($message->id)
		{
			return $message;
		}
		else
		{
			return NULL;
		}
	}
        
        
        public function get_list_by_invoice_id($invoice_id)
        {
                return $this->db->query('SELECT im.id, im.user_id, im.emails, '
                                        . ' CONCAT(u.name, " ", u.surname) as name, '
                                        . ' im.phones, im.date, m.name as type '
                                        . ' FROM invoices_messages AS im'
                                        . ' JOIN messages AS m ON m.type = im.type '
                                        . ' JOIN users as u ON u.id = im.user_id'
                                        . ' WHERE invoice_id = ?',
                        
                                        array($invoice_id)
                                        );
        }
        
        
        public function get_message_detail($msg_id)
        {                
                return $this->db->query('SELECT im.id, im.user_id, im.invoice_id, im.emails, '
                                        . ' CONCAT(u.name, " ", u.surname) as name, '
                                        . ' im.phones, im.date, m.name as type, file_id, '
                                        . ' im.sms_text, im.email_text'
                                        . ' FROM invoices_messages AS im '
                                        . ' JOIN messages AS m ON m.type = im.type '
                                        . ' JOIN users as u ON u.id = im.user_id '
                                        . ' WHERE im.id = ?',
                        
                                        array($msg_id)
                                        );
        }
}