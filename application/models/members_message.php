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
 * @property integer $member_id
 * @property integer $type
 * @property string $email_text
 * @property string $emails
 * @property string $sms_text
 * @property string $phones
 * @property string $sms_text
 * @property datetime $create_date
 */
class Members_message_Model extends ORM
{
        //Types of messages
        const TYPE_APPLICANT_FORM = 1;

        
        protected $has_one = array
        (
                'members'
        );
        
        protected $belongs_to = array
        (
                'member'
        );
        
        
        public function get_count_by_member_id($member_id)
        {
                if(!$member_id)
                {
                        return 0;
                }
                
                return count($this->where('member_id', $member_id)->find_all());
        }
        
        
        public function get_messages_by_member_id($member_id)
        {
                if(!$member_id)
                {
                        return NULL;
                }
                
                return $this->where('member_id', $member_id)->find_all();
        }
        
}
