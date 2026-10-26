<?php

/*
 *  This file is part of open source system FreenetIS
 *  and it is release under GPLv3 licence.
 *
 *  More info about licence can be found:
 *  http://www.gnu.org/licenses/gpl-3.0.html
 *
 *  More info about project can be found:
 *  http://www.freenetis.org/
 */

/**
 * Integration test of rendering message templates (#1284).
 *
 * @author Michal Kliment
 * @since 1.2
 */
class Message_ModelTest extends AbstractModelItCase
{

	/**
	 * Data used by ticket notifications (see Ticket_system_Controller).
	 *
	 * @var array
	 */
	private static $ticket_data = array
	(
		'ticket_id'				=> 'TICKET_ID',
		'user'					=> 'TICKET_USER',
		'name'					=> 'TICKET_NAME',
		'title'					=> 'TICKET_TITLE',
		'address'				=> 'TICKET_ADDRESS',
		'contact'				=> 'TICKET_CONTACT',
		'type'					=> 'TICKET_TYPE',
		'comment'				=> 'TICKET_COMMENT',
		'new_comment'			=> 'TICKET_NEW_COMMENT',
		'priority'				=> 'TICKET_PRIORITY',
		'state'					=> 'TICKET_STATE',
		'planned_date_start'	=> 'TICKET_PLANNED_START',
		'planned_date_end'		=> 'TICKET_PLANNED_END',
		'agreed_date'			=> 'TICKET_AGREED',
		'done_date'				=> 'TICKET_DONE',
		'duration'				=> 'TICKET_DURATION',
		'link'					=> '<a href="http://localhost/cs/ticket_system/show/1">Link</a>',
		'ticket_anchor'			=> '<a href="http://localhost/cs/ticket_system/show/1">Link</a>',
		'techs'					=> 'TICKET_TECHS',
		'total'					=> 'TICKET_TOTAL',
		'ticket_list'			=> 'TICKET_LIST'
	);

	/**
	 * Asserts that rendered text contains no unreplaced variables or tags.
	 *
	 * @param string $text
	 */
	private function assertNoTemplateSyntax($text)
	{
		$this->assertDoesNotMatchRegularExpression(
				'/\{\{|\}\}|\{%|%\}|\{\s*[a-zA-Z_][a-zA-Z0-9_.]*\s*\}/', $text
		);
	}

	/**
	 * @covers Message_Model::fix_template_syntax
	 */
	public function test_fix_template_syntax()
	{
		$this->assertEquals(
				'{{ member_id }} {{ host.device_name }}',
				Message_Model::fix_template_syntax('{member_id} { host.device_name }')
		);

		// tags broken by upgrade 1.2.0~alpha26
		$this->assertEquals(
				'{% if hosts is not empty %}{% endif %}',
				Message_Model::fix_template_syntax(
						'{{ % if hosts is not empty % }}{{ % endif % }}'
				)
		);

		// valid Twig syntax and CSS are kept
		$text = '{{ member_id }}{{member_id}}{% for a in b %}{% endfor %}'
				. '<style>p {color: red}</style>';
		$this->assertEquals($text, Message_Model::fix_template_syntax($text));

		$this->assertEquals('', Message_Model::fix_template_syntax(NULL));
	}

	/**
	 * @covers Message_Model::render_template
	 */
	public function test_render_template()
	{
		$variables = array('member_id' => 42, 'member_name' => 'Jan');

		// legacy, Twig with and without spaces
		$this->assertEquals('42 Jan 42 Jan', Message_Model::render_template(
				'{member_id} {member_name} {{ member_id }} {{member_name}}',
				$variables
		));

		// object as variables (e.g. row of database result)
		$this->assertEquals('42', Message_Model::render_template(
				'{{ member_id }}', (object) $variables
		));

		// no variables
		$this->assertEquals('-', Message_Model::render_template(
				'-{{ member_id }}', NULL
		));
	}

	/**
	 * Monitoring notification is rendered from hosts of database query
	 * (see Scheduler_Controller::monitoring_notification).
	 *
	 * @covers Message_Model::render_template
	 */
	public function test_render_monitoring_messages()
	{
		$device = new Device_Model();
		$device->user_id = 1;
		$device->name = 'Test device 1284';
		$device->type = 1;
		$device->save_throwable();

		$iface = new Iface_Model();
		$iface->device_id = $device->id;
		$iface->type = Iface_Model::TYPE_ETHERNET;
		$iface->save_throwable();

		$ip = new Ip_address_Model();
		$ip->iface_id = $iface->id;
		$ip->ip_address = '10.12.84.1';
		$ip->save_throwable();

		self::$connection->query("
			INSERT INTO monitor_hosts
				(device_id, state, state_changed, state_changed_date,
				last_attempt_date, last_notification_date)
			VALUES (?, ?, 1, '2026-10-21 10:00:00', '2026-10-21 11:00:00',
				NOW() + INTERVAL 1 DAY)
		", array($device->id, Monitor_host_Model::STATE_DOWN));

		$monitor_host_model = new Monitor_host_Model();
		$hosts = $monitor_host_model->get_all_hosts_by_state(
				Monitor_host_Model::STATE_DOWN
		)->as_array();

		foreach (array(
				Message_Model::MONITORING_HOST_DOWN,
				Message_Model::MONITORING_HOST_UP) as $type)
		{
			$message = ORM::factory('message')->where('type', $type)->find();
			$this->assertNotEmpty($message->id);

			$text = Message_Model::render_template(
					htmlspecialchars_decode($message->email_text),
					array('hosts' => $hosts)
			);

			$this->assertStringContainsString('Test device 1284', $text);
			$this->assertStringContainsString('2026-10-21 10:00:00', $text);
			$this->assertNoTemplateSyntax($text);
		}
	}

	/**
	 * All ticket notifications (new, edit, comment, technicians, reminder
	 * and auto-close) are fully rendered.
	 *
	 * @covers Message_Model::render_template
	 */
	public function test_render_ticket_messages()
	{
		foreach (array(
				Message_Model::TICKET_NEW,
				Message_Model::TICKET_EDIT,
				Message_Model::TICKET_ADD_COMMENT,
				Message_Model::TICKET_NOTIF_TECHS,
				Message_Model::TICKET_AUTO_CLOSE,
				Message_Model::TICKET_REMINDER) as $type)
		{
			$message = ORM::factory('message')->where('type', $type)->find();

			// auto-close and reminder messages are missing in some fixtures
			if (!$message->id && $type >= Message_Model::TICKET_AUTO_CLOSE)
			{
				continue;
			}

			$this->assertNotEmpty($message->id, "Message of type $type");

			$text = htmlspecialchars_decode(Message_Model::render_template(
					$message->email_text, self::$ticket_data
			));

			$this->assertStringContainsString('TICKET_', $text);
			$this->assertNoTemplateSyntax($text);
		}
	}

	/**
	 * New ticket notification gets address point object (see
	 * Ticket_system_Controller::add and Tickets_Api), it has to be rendered
	 * also for address point without street and street number.
	 *
	 * @covers Message_Model::render_template
	 */
	public function test_render_ticket_address_point()
	{
		$town = new Town_Model();
		$town->town = 'Testov 1284';
		$town->save_throwable();

		$street = new Street_Model();
		$street->street = 'Testovací';
		$street->town_id = $town->id;
		$street->save_throwable();

		$message = ORM::factory('message')
				->where('type', Message_Model::TICKET_NEW)
				->find();

		foreach (array(
				array($street->id, '12', 'Testovací 12, Testov 1284'),
				array($street->id, NULL, 'Testovací, Testov 1284'),
				array(NULL, NULL, 'Testov 1284')) as $case)
		{
			list($street_id, $street_number, $expected) = $case;

			$ap = new Address_point_Model();
			$ap->country_id = 1;
			$ap->town_id = $town->id;
			$ap->street_id = $street_id;
			$ap->street_number = $street_number;
			$ap->save_throwable();

			$data = self::$ticket_data;
			$data['address'] = new Address_point_Model($ap->id);

			$text = htmlspecialchars_decode(Message_Model::render_template(
					$message->email_text, $data
			));

			$this->assertStringContainsString($expected, $text);
			$this->assertNoTemplateSyntax($text);
		}
	}

	/**
	 * Watchers of ticket get rendered internal message.
	 *
	 * @covers Watcher_Model::send_messages_by_object
	 */
	public function test_send_messages_by_object()
	{
		$ticket_id = 999999;

		self::$connection->query("
			INSERT INTO users
				(member_id, name, surname, login, password_is_onetime, type,
				application_password, settings)
			VALUES (1, 'Test', 'Watcher', 'test_watcher_1284', 0, 1, '', '')
		");
		$user_id = self::$connection->query('SELECT LAST_INSERT_ID() AS id')
				->current()->id;

		$watcher = new Watcher_Model();
		$watcher->add_watchers_to_object(
				array($user_id), Watcher_Model::TICKET, $ticket_id
		);

		$message = ORM::factory('message')
				->where('type', Message_Model::TICKET_EDIT)
				->find();

		$count = self::count_rows('mail_messages');

		$watcher->send_messages_by_object(
				Watcher_Model::TICKET, $ticket_id, 'Subject 1284',
				$message, self::$ticket_data, FALSE
		);

		$this->assertEquals($count + 1, self::count_rows('mail_messages'));

		$mail = ORM::factory('mail_message')
				->where('subject', 'Subject 1284')
				->find();

		$this->assertStringContainsString('TICKET_NAME', $mail->body);
		$this->assertStringContainsString(
				'<a href="http://localhost/cs/ticket_system/show/1">Link</a>',
				$mail->body
		);
		$this->assertNoTemplateSyntax($mail->body);
	}

}
