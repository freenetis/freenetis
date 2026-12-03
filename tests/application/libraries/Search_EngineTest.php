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
 * The reference queries of the global search of the new frontend
 * (Search_Engine): what each kind of query finds and in which order. The
 * same cases are listed in the frontend's docs/SEARCH.md and are to hold for
 * the Laravel backend too.
 *
 * @author Jakub Juračka
 */
class Search_EngineTest extends AbstractModelItCase
{

	/** Base of IDs of fixtures (not used by test data) */
	const ID = 910000;

	protected function setUp(): void
	{
		parent::setUp();
		self::fixtures();
	}

	private static function insert($table, $row)
	{
		self::$connection->query(
				'INSERT INTO ' . $table . ' (' . implode(', ', array_keys($row)) . ')
				VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')',
				array_values($row)
		);
	}

	private static function town($n, $town, $quarter = NULL)
	{
		self::insert('towns', array('id' => self::ID + $n, 'town' => $town,
			'quarter' => $quarter, 'zip_code' => '799 99'));
	}

	private static function address_point($n, $town, $number, $name = NULL)
	{
		self::insert('address_points', array('id' => self::ID + $n, 'name' => $name,
			'country_id' => 55, 'town_id' => self::ID + $town, 'street_number' => $number));
	}

	private static function member($id, $name, $address_point, $type = Member_Model::TYPE_REGULAR, $comment = NULL)
	{
		self::insert('members', array('id' => $id, 'registration' => 0, 'name' => $name,
			'address_point_id' => self::ID + $address_point, 'type' => $type,
			'entrance_date' => '2020-01-01',
			'leaving_date' => $type == Member_Model::TYPE_FORMER ? '2021-01-01' : '0000-00-00',
			'comment' => $comment));

		list($first, $last) = array_pad(explode(' ', $name, 2), 2, '');

		self::insert('users', array('id' => $id, 'member_id' => $id, 'name' => $first,
			'surname' => $last, 'login' => 'u' . $id, 'password_is_onetime' => 0,
			'type' => User_Model::MAIN_USER, 'application_password' => '', 'settings' => ''));
	}

	private static function contact($user, $type, $value)
	{
		static $n = 0;
		$n++;

		self::insert('contacts', array('id' => self::ID + $n, 'type' => $type, 'value' => $value));
		self::insert('users_contacts', array('user_id' => $user, 'contact_id' => self::ID + $n));
	}

	private static function ticket($n, $title, $state, $member = NULL, $phone = NULL)
	{
		self::insert('tickets', array('id' => self::ID + $n, 'type' => 1, 'title' => $title,
			'name' => 'Radim Novák', 'phone' => $phone, 'email' => '', 'comment' => '',
			'state' => $state, 'priority' => 1, 'member_id' => $member,
			'create_date' => '2026-01-01 10:00:00'));
	}

	private static function fixtures()
	{
		self::town(1, 'Šanov');
		self::town(2, 'Slavičín', 'Hrádek');

		self::address_point(1, 1, '134');
		self::address_point(2, 2, '115', 'Slavičín Charita');
		self::address_point(3, 2, '12');
		self::address_point(4, 1, '7');
		self::address_point(5, 1, '910101');

		self::member(910001, 'Radim Novák', 1);
		self::contact(910001, Contact_Model::TYPE_PHONE, '776417154');
		self::contact(910001, Contact_Model::TYPE_EMAIL, 'radim.novak@example.cz');

		self::member(910002, 'Jana Nováková', 3);
		self::member(910003, 'Petr Novák', 3, Member_Model::TYPE_FORMER);
		self::member(910004, 'Petr Novák', 3);

		self::member(910005, 'Spolek Šanov', 4);
		self::$connection->query("UPDATE users SET name = 'Karel', surname = 'Správce' WHERE id = 910005");

		self::member(910101, 'Číselný Člen', 4);
		self::member(910102, 'Domovní Člen', 5);
		self::member(910103, 'Telefonní Člen', 4);
		self::contact(910103, Contact_Model::TYPE_PHONE, '776910101');
		self::member(910104, 'Komentářový Člen', 4, Member_Model::TYPE_REGULAR,
				'router 10.143.250.7 u souseda, tiket #' . (self::ID + 1));

		self::insert('accounts', array('id' => self::ID + 1, 'member_id' => 910102,
			'account_attribute_id' => Account_attribute_Model::CREDIT));
		self::insert('variable_symbols', array('account_id' => self::ID + 1,
			'variable_symbol' => '5550001'));

		self::insert('devices', array('id' => self::ID + 1, 'user_id' => 910001,
			'name' => 'Šanov 134 router', 'type' => 1));
		self::insert('ifaces', array('id' => self::ID + 1, 'device_id' => self::ID + 1,
			'type' => Iface_Model::TYPE_ETHERNET, 'mac' => '50:3d:d1:e5:3d:bf'));
		self::insert('subnets', array('id' => self::ID + 1, 'name' => 'Šanov páteř',
			'network_address' => '10.143.250.0', 'netmask' => '255.255.255.0'));
		self::insert('ip_addresses', array('id' => self::ID + 1, 'iface_id' => self::ID + 1,
			'subnet_id' => self::ID + 1, 'ip_address' => '10.143.250.6'));

		self::insert('devices', array('id' => self::ID + 2, 'user_id' => 910002,
			'name' => 'Soused router', 'type' => 1, 'address_point_id' => self::ID + 3));
		self::insert('ifaces', array('id' => self::ID + 2, 'device_id' => self::ID + 2,
			'type' => Iface_Model::TYPE_ETHERNET, 'mac' => 'a5:03:d0:00:00:01'));
		self::insert('ip_addresses', array('id' => self::ID + 2, 'iface_id' => self::ID + 2,
			'subnet_id' => self::ID + 1, 'ip_address' => '10.143.250.60'));

		self::insert('devices', array('id' => self::ID + 3, 'user_id' => 910005,
			'name' => 'Omnitik 5.8.2 test', 'type' => 1));

		self::ticket(1, 'Výměna routeru', Ticket_Model::STATE_NEW, 910001, '+420 776 417 154');
		self::ticket(2, 'Výměna routeru', Ticket_Model::STATE_DONE);

		self::insert('sequences', array('id' => self::ID + 1, 'name' => 'Šanov', 'prefix' => 'A',
			'num_length' => 3, 'type' => Sequence_Model::TYPE_KEY));
		self::insert('sequences', array('id' => self::ID + 2, 'name' => 'Ostatní', 'prefix' => 'B',
			'num_length' => 3, 'type' => Sequence_Model::TYPE_KEY));
		self::key(1, 1, 'A104', 'Šanov vlek rozvaděč', 1, 'Visací zámek u brány');
		self::key(2, 1, 'A021', 'Charita sklep', 2);
		self::key(3, 2, 'B104', 'Hrádek sloup', NULL);
		self::key(4, 2, 'B230', 'Rozvaděč 210/211', NULL);
		self::insert('sequences', array('id' => self::ID + 3, 'name' => 'Kotelny', 'prefix' => 'KL-',
			'num_length' => 3, 'type' => Sequence_Model::TYPE_KEY));
		self::insert('sequences', array('id' => self::ID + 4, 'name' => 'Škola', 'prefix' => 'Š',
			'num_length' => 3, 'type' => Sequence_Model::TYPE_KEY));
		self::key(5, 3, 'KL-003', 'Kotelna', NULL);
		self::key(6, 4, 'Š007', 'Tělocvična', NULL);
		self::key(7, 2, 'B021', 'Sklad', NULL);
		self::insert('sequences', array('id' => self::ID + 5, 'name' => 'Budova', 'prefix' => 'B2-',
			'num_length' => 3, 'type' => Sequence_Model::TYPE_KEY));
		self::insert('sequences', array('id' => self::ID + 6, 'name' => 'Rok', 'prefix' => '2026/',
			'num_length' => 3, 'type' => Sequence_Model::TYPE_KEY));
		self::key(8, 5, 'B2-008', 'Vchod', NULL);
		self::key(9, 6, '2026/009', 'Garáž', NULL);
		self::key(10, 2, 'B208', 'Delší název než Vchod', NULL);
		self::insert('key_borrowings', array('key_id' => self::ID + 2, 'user_id' => 910001,
			'note' => '', 'borrow_datetime' => '2026-01-02 10:00:00'));
		self::insert('key_borrowings', array('key_id' => self::ID + 3, 'user_id' => 910002,
			'note' => '', 'borrow_datetime' => '2026-01-01 10:00:00',
			'return_datetime' => '2026-01-01 12:00:00'));
	}

	private static function key($n, $sequence, $number, $name, $address_point, $note = NULL)
	{
		self::insert('`keys`', array('id' => self::ID + $n, 'sequence_id' => self::ID + $sequence,
			'sequence_number' => $number, 'name' => $name, 'note' => $note,
			'address_point_id' => $address_point === NULL ? NULL : self::ID + $address_point));
	}

	/**
	 * Runs the search with the keys module switched on or off.
	 */
	private static function with_keys($enabled, $search)
	{
		$before = Settings::get('keys_enabled');
		Settings::set('keys_enabled', $enabled ? 1 : 0);

		try
		{
			return $search();
		}
		finally
		{
			Settings::set('keys_enabled', $before);
		}
	}

	/**
	 * @return array Groups keyed by type, each a list of "id:field:tier"
	 */
	private static function search($text, $allowed = NULL, $engine = NULL)
	{
		$engine = $engine ? $engine : new Search_Engine($allowed);
		$found = array();

		foreach ($engine->search(new Search_Query($text), 20) as $group)
		{
			$found[$group['type']] = array_map(function ($record)
			{
				return $record['id'] . ':' . $record['field'] . ':' . $record['tier'];
			}, $group['records']);
		}

		return $found;
	}

	private static function ids($records)
	{
		return array_map(function ($record)
		{
			return (int) $record;
		}, $records);
	}

	public function test_a_number_is_an_id_then_a_house_number_then_a_phone()
	{
		$found = self::search('910101');

		$this->assertSame(array(
			'910101:id:6',
			'910102:street_number:5',
			'910103:phone:2',
		), $found['member']);
		$this->assertSame('member', key($found));
	}

	public function test_a_number_is_a_variable_symbol()
	{
		$this->assertSame(array('910102:variable_symbol:6'), self::search('5550001')['member']);
	}

	public function test_a_written_phone_finds_the_member_and_the_ticket()
	{
		$found = self::search('+420 776 417 154');

		$this->assertSame(array('910001:phone:6'), $found['member']);
		$this->assertSame(array((self::ID + 1) . ':phone:6'), $found['ticket']);
	}

	public function test_a_part_of_a_phone_written_with_its_country_code()
	{
		$found = self::search('+420 776 417');

		$this->assertSame(array('910001:phone:2'), $found['member']);
		$this->assertSame(array((self::ID + 1) . ':phone:2'), $found['ticket']);
		$this->assertSame(array('910001:phone:2'), self::search('00420 7764')['member']);
	}

	public function test_a_short_number_is_also_the_end_of_a_phone()
	{
		$found = self::search('7154');

		$this->assertContains('910001:phone:2', $found['member']);
		$this->assertContains((self::ID + 1) . ':phone:2', $found['ticket']);
		$this->assertNotContains('910001:phone:2', self::search('7764')['member'] ?? array());
	}

	public function test_a_device_by_its_owner_and_its_address()
	{
		$device = self::ID + 2;

		$this->assertContains("$device:member:3", self::search('jana novakova')['device']);
		$this->assertSame(array("$device:address:3"), self::search('hradek 12')['device']);
	}

	public function test_an_ip_address_with_words_finds_what_has_both()
	{
		$this->assertSame(array((self::ID + 1) . ':ip_address:3'), self::search('10.143.250. radim')['device']);
		$this->assertSame(array((self::ID + 2) . ':ip_address:3'), self::search('hradek 10.143.250.')['device']);
		$this->assertArrayNotHasKey('member', self::search('10.143.250. radim'));

		$found = self::search('10.143.250.6 sanov');

		$this->assertSame(array((self::ID + 1) . ':ip_address:4'), $found['device']);
		$this->assertSame(array((self::ID + 1) . ':network:4'), $found['subnet']);
	}

	public function test_a_device_by_the_user_of_its_member()
	{
		$found = self::search('karel spravce');

		$this->assertSame(array((self::ID + 3) . ':member:3'), $found['device']);
	}

	public function test_a_filter_finding_nothing_with_its_words_is_searched_as_words()
	{
		$engine = new Search_Engine();
		$found = self::search('omnitik 5.8.2', NULL, $engine);

		$this->assertSame(array((self::ID + 3) . ':name:4'), $found['device']);
		$this->assertSame(array(), $engine->dropped);
	}

	public function test_a_subnet_and_an_email_with_words()
	{
		$this->assertSame(array((self::ID + 1) . ':network:4'), self::search('10.143.250.0/24 sanov')['subnet']);
		$this->assertSame(array('910001:email:4'), self::search('radim.novak@ radim')['member']);
	}

	public function test_a_mac_address_with_words()
	{
		$this->assertSame(array((self::ID + 1) . ':mac:4'), self::search('50:3d:d1 sanov')['device']);

		// The other device is called so, but has not the address
		$engine = new Search_Engine();
		$this->assertSame(array((self::ID + 1) . ':mac:2'), self::search('50:3d:d1 soused', NULL, $engine)['device']);
		$this->assertSame(array('soused'), $engine->dropped);
	}

	public function test_a_phone_with_its_country_code_and_words()
	{
		$found = self::search('+420 7764 radim');

		$this->assertSame(array('910001:phone:4'), $found['member']);
		$this->assertSame(array((self::ID + 1) . ':phone:3'), $found['ticket']);

		$engine = new Search_Engine();
		$this->assertSame(array('910001:phone:2'), self::search('+420 7764 jana', NULL, $engine)['member']);
		$this->assertSame(array('jana'), $engine->dropped);
	}

	public function test_words_finding_nothing_with_a_filter_leave_the_filter()
	{
		$engine = new Search_Engine();
		$found = self::search('10.143.250. neexistujici', NULL, $engine);

		$this->assertCount(2, $found['device']);
		$this->assertSame(array('neexistujici'), $engine->dropped);
	}

	public function test_an_email_finds_the_member()
	{
		$this->assertSame(array('910001:email:6'), self::search('Radim.Novak@example.cz')['member']);
		$this->assertSame(array('910001:email:2'), self::search('radim.novak@')['member']);
	}

	public function test_the_whole_name_goes_first()
	{
		$found = self::search('radim novak');

		$this->assertSame('910001:name:5', $found['member'][0]);
		$this->assertSame('member', key($found));
	}

	public function test_words_starting_words_of_a_name_without_diacritics()
	{
		// Equally good records go by the shorter name, a former member last
		$this->assertSame(
				array(910004, 910001, 910002, 910003),
				self::ids(self::search('novak')['member'])
		);
	}

	public function test_a_former_member_ranks_below_an_active_one()
	{
		$this->assertSame(
				array('910004:name:5', '910003:name:5'),
				self::search('petr novak')['member']
		);
	}

	public function test_every_word_has_to_match_across_name_and_address()
	{
		$this->assertSame(array('910001:address:3'), self::search('novak sanov')['member']);
	}

	public function test_a_house_number_with_its_town()
	{
		$this->assertSame(array('910001:address:3'), self::search('Šanov 134')['member']);
	}

	public function test_words_finding_nothing_are_left_out_from_the_end()
	{
		$engine = new Search_Engine();
		$found = self::search('radim novak neexistujici', NULL, $engine);

		$this->assertSame(array('neexistujici'), $engine->dropped);
		$this->assertSame('910001:name:5', $found['member'][0]);
	}

	public function test_a_named_address_point()
	{
		$this->assertSame(
				array((self::ID + 2) . ':name:4'),
				self::search('charita')['address_point']
		);
	}

	public function test_an_address_point_without_a_name_is_not_found()
	{
		$this->assertArrayNotHasKey('address_point', self::search('Šanov 134'));
	}

	public function test_a_ticket_by_its_number_and_a_closed_one_lower()
	{
		$this->assertSame(
				array((self::ID + 1) . ':id:6'),
				self::search('#' . (self::ID + 1))['ticket']
		);
		$this->assertSame(
				array((self::ID + 1) . ':title:5', (self::ID + 2) . ':title:5'),
				self::search('vymena routeru')['ticket']
		);
	}

	public function test_a_mac_address_in_any_notation()
	{
		$device = self::ID + 1;

		$this->assertSame(array("$device:mac:6"), self::search('50-3D-D1-E5-3D-BF')['device']);
		$this->assertSame(array("$device:mac:6"), self::search('503dd1e53dbf')['device']);
		$this->assertSame(array("$device:mac:2"), self::search('50:3d:d1')['device']);
		$this->assertSame(array("$device:mac:6"), self::search('503d.d1e5.3dbf')['device']);
	}

	public function test_a_part_of_a_mac_address_starts_at_a_byte()
	{
		// "50:3d" is also inside a5:03:d0 of the other device, across bytes
		$this->assertSame(array((self::ID + 1) . ':mac:2'), self::search('50:3d')['device']);
	}

	public function test_a_whole_ip_address()
	{
		$id = self::ID + 1;
		$found = self::search('10.143.250.6');

		$this->assertSame(array("$id:ip_address:6"), $found['device']);
		$this->assertSame(array("$id:ip_address:6"), $found['ip_address']);
		$this->assertSame(array("$id:network:4"), $found['subnet']);
	}

	public function test_a_whole_ip_address_is_not_the_beginning_of_others()
	{
		// 10.143.250.60 starts with 10.143.250.6
		$found = self::search('10.143.250.6');

		$this->assertCount(1, $found['device']);
		$this->assertCount(1, $found['ip_address']);
	}

	public function test_a_typed_dot_ends_a_part_of_an_ip_address()
	{
		$this->assertArrayNotHasKey('device', self::search('10.143.25.'));
		$this->assertCount(2, self::search('10.143.25')['device']);
	}

	public function test_a_part_of_an_ip_address()
	{
		$id = self::ID + 1;
		$found = self::search('10.143.250');

		$this->assertEqualsCanonicalizing(
				array("$id:ip_address:2", ($id + 1) . ':ip_address:2'),
				$found['device']
		);
		$this->assertSame(array("$id:network:2"), $found['subnet']);
		$this->assertArrayNotHasKey('ip_address', $found);
	}

	public function test_an_ip_address_in_a_comment()
	{
		$this->assertSame(array('910104:comment:1'), self::search('10.143.250.7')['member']);
	}

	public function test_a_subnet_with_its_prefix()
	{
		$this->assertSame(
				array((self::ID + 1) . ':network:6'),
				self::search('10.143.250.0/24')['subnet']
		);
		$this->assertSame(
				array((self::ID + 1) . ':network:6'),
				self::search('10.143.250.77/24')['subnet']
		);
	}

	public function test_a_ticket_number_and_a_subnet_are_not_looked_for_in_comments()
	{
		$this->assertSame(array('ticket'), array_keys(self::search('#' . (self::ID + 1))));
		$this->assertArrayNotHasKey('member', self::search('10.143.250.0/24'));
	}

	public function test_a_zip_code_finds_its_towns()
	{
		$this->assertSame(
				array((self::ID + 1) . ':zip_code:6', (self::ID + 2) . ':zip_code:6'),
				self::search('@t 79999')['town']
		);
	}

	public function test_an_unknown_tag_is_not_searched_for()
	{
		$this->assertSame('910001:name:5', self::search('@xz radim novak')['member'][0]);
	}

	public function test_tags_limit_the_kinds()
	{
		$this->assertSame(array('ticket'), array_keys(self::search('@k novak')));
		$this->assertSame(
				array((self::ID + 1) . ':id:6'),
				self::search('@d ' . (self::ID + 1))['device']
		);
	}

	public function test_a_key_by_its_number()
	{
		$found = self::with_keys(TRUE, function ()
		{
			return array(self::search('@o a104'), self::search('@o A1'), self::search('@o B10'));
		});

		$this->assertSame(array((self::ID + 1) . ':sequence_number:6'), $found[0]['key']);
		$this->assertSame(array((self::ID + 1) . ':sequence_number:2'), $found[1]['key']);
		$this->assertSame(array((self::ID + 3) . ':sequence_number:2'), $found[2]['key']);
	}

	public function test_a_key_by_its_number_without_the_leading_zeros()
	{
		$found = self::with_keys(TRUE, function ()
		{
			return array(self::search('@o A21'), self::search('@o a0021'), self::search('@o b104'),
					self::search('@o C21'));
		});

		$this->assertSame(array((self::ID + 2) . ':sequence_number:6'), $found[0]['key']);
		$this->assertSame(array((self::ID + 2) . ':sequence_number:6'), $found[1]['key']);
		$this->assertSame(array((self::ID + 3) . ':sequence_number:6'), $found[2]['key']);
		$this->assertArrayNotHasKey('key', $found[3]);
	}

	public function test_a_key_number_written_with_a_separator_or_a_prefix_of_several_letters()
	{
		$found = self::with_keys(TRUE, function ()
		{
			$queries = array('A 21', 'a-21', 'kl3', 'KL-003', 'kl 3', 'š7', 'S 007');

			return array_map(function ($text)
			{
				return self::search('@o ' . $text)['key'];
			}, array_combine($queries, $queries));
		});

		$this->assertSame((self::ID + 2) . ':sequence_number:6', $found['A 21'][0]);
		$this->assertSame((self::ID + 2) . ':sequence_number:6', $found['a-21'][0]);
		$this->assertSame((self::ID + 5) . ':sequence_number:6', $found['kl3'][0]);
		$this->assertSame((self::ID + 5) . ':sequence_number:6', $found['KL-003'][0]);
		$this->assertSame((self::ID + 5) . ':sequence_number:6', $found['kl 3'][0]);
		$this->assertSame((self::ID + 6) . ':sequence_number:6', $found['š7'][0]);
		$this->assertSame((self::ID + 6) . ':sequence_number:6', $found['S 007'][0]);
	}

	public function test_a_key_whose_prefix_has_a_digit_or_a_separator()
	{
		$found = self::with_keys(TRUE, function ()
		{
			$queries = array('B2-008', 'b28', 'b2 8', '2026/009', '2026/9', 'KL-0', 'KL-00', '2026.9');

			return array_map(function ($text)
			{
				$groups = self::search('@o ' . $text);

				return isset($groups['key']) ? $groups['key'][0] : NULL;
			}, array_combine($queries, $queries));
		});

		$this->assertSame((self::ID + 8) . ':sequence_number:6', $found['B2-008']);
		$this->assertSame((self::ID + 8) . ':sequence_number:5', $found['b28']);
		$this->assertSame((self::ID + 8) . ':sequence_number:5', $found['b2 8']);
		$this->assertSame((self::ID + 9) . ':sequence_number:6', $found['2026/009']);
		$this->assertSame((self::ID + 9) . ':sequence_number:5', $found['2026/9']);

		foreach (array('KL-0', 'KL-00') as $text)
		{
			$this->assertSame((self::ID + 5) . ':sequence_number:2', $found[$text], $text);
		}

		// Not its number, only what the query starts with
		$this->assertSame((self::ID + 9) . ':sequence_number:2', $found['2026.9']);
	}

	public function test_a_key_number_written_whole_goes_before_one_of_a_prefix_with_a_digit()
	{
		$this->assertSame(
				array((self::ID + 10) . ':sequence_number:6', (self::ID + 8) . ':sequence_number:5'),
				self::with_keys(TRUE, function ()
				{
					return self::search('@o b208');
				})['key']
		);
	}

	public function test_a_phone_with_a_word_too_many_still_finds_the_member()
	{
		$this->assertSame('910001', explode(':', self::search('+420 776417154 novak xyz')['member'][0])[0]);
	}

	public function test_a_bare_number_is_the_number_of_a_key_without_its_prefix()
	{
		$found = self::with_keys(TRUE, function ()
		{
			return array(self::search('@o 104'), self::search('@o 21'), self::search('@o 0021'));
		});

		$this->assertSame(
				array((self::ID + 3) . ':sequence_number:5', (self::ID + 1) . ':sequence_number:5'),
				$found[0]['key']
		);
		$this->assertSame(
				array((self::ID + 7) . ':sequence_number:5', (self::ID + 2) . ':sequence_number:5',
					(self::ID + 4) . ':name:4'),
				$found[1]['key']
		);
		$this->assertSame(
				array((self::ID + 7) . ':sequence_number:5', (self::ID + 2) . ':sequence_number:5'),
				$found[2]['key']
		);
	}

	public function test_a_key_by_its_name_its_address_and_its_note()
	{
		$found = self::with_keys(TRUE, function ()
		{
			return array(self::search('@o vlek'), self::search('@o hradek'),
				self::search('@o sanov 134'), self::search('@o zamek'));
		});

		$this->assertSame(array((self::ID + 1) . ':name:4'), $found[0]['key']);
		$this->assertSame(
				array((self::ID + 3) . ':name:4', (self::ID + 2) . ':address:3'),
				$found[1]['key']
		);
		$this->assertSame(array((self::ID + 1) . ':address:3'), $found[2]['key']);
		$this->assertSame(array((self::ID + 1) . ':note:1'), $found[3]['key']);
	}

	public function test_a_key_by_numbers_with_a_slash_in_its_name()
	{
		$this->assertSame(
				array((self::ID + 4) . ':name:4'),
				self::with_keys(TRUE, function ()
				{
					return self::search('@o 210/211');
				})['key']
		);
	}

	public function test_a_borrowed_key_tells_who_has_it()
	{
		$records = self::with_keys(TRUE, function ()
		{
			$groups = (new Search_Engine())->search(new Search_Query('@o charita sklep'), 20);

			return $groups[0]['records'];
		});

		$this->assertSame('Charita sklep', $records[0]['title']);
		$this->assertSame('A021 · 115, Slavičín-Hrádek · Radim Novák', $records[0]['subtitle']);
		$this->assertNotNull($records[0]['badge']);
		$this->assertSame('keys/show/' . (self::ID + 2), $records[0]['url']);

		$returned = self::with_keys(TRUE, function ()
		{
			$groups = (new Search_Engine())->search(new Search_Query('@o hradek sloup'), 20);

			return $groups[0]['records'][0];
		});

		$this->assertSame('B104', $returned['subtitle']);
		$this->assertNull($returned['badge']);

		$nameless = self::with_keys(TRUE, function ()
		{
			self::insert('key_borrowings', array('key_id' => self::ID + 5, 'user_id' => 910002,
				'note' => '', 'borrow_datetime' => '2026-01-03 10:00:00'));
			Database::instance()->query('UPDATE users SET name = NULL WHERE id = ?', array(910002));

			$groups = (new Search_Engine())->search(new Search_Query('@o kotelna'), 20);

			return $groups[0]['records'][0];
		});

		$this->assertNotNull($nameless['badge']);
	}

	public function test_keys_only_with_their_module_and_the_right_to_see_them()
	{
		$this->assertArrayNotHasKey('key', self::with_keys(FALSE, function ()
		{
			return self::search('vlek');
		}));

		$this->assertArrayNotHasKey('key', self::with_keys(TRUE, function ()
		{
			return self::search('vlek', function ($access)
			{
				return $access[0] != 'Keys_Controller';
			});
		}));

		$this->assertArrayHasKey('key', self::with_keys(TRUE, function ()
		{
			return self::search('vlek');
		}));
	}

	public function test_kinds_the_reader_may_not_see_are_left_out()
	{
		$found = self::search('novak', function ($access)
		{
			return $access[0] != 'Members_Controller';
		});

		$this->assertArrayNotHasKey('member', $found);
		$this->assertArrayHasKey('user', $found);
	}

	/**
	 * A reader who may see members, but not the fields the member's detail
	 * shows only to whom it may.
	 */
	private static function without($denied)
	{
		return function ($access) use ($denied)
		{
			return !in_array($access[0] . '/' . $access[1], $denied);
		};
	}

	private static function member_ids($found)
	{
		return isset($found['member']) ? self::ids($found['member']) : array();
	}

	public function test_a_comment_the_reader_may_not_see_is_not_searched()
	{
		$allowed = self::without(array('Members_Controller/comment'));

		$this->assertNotContains(910104, self::member_ids(self::search('10.143.250.7', $allowed)));
		$this->assertNotContains(910104, self::member_ids(self::search('souseda', $allowed)));
		$this->assertContains(910104, self::member_ids(self::search('souseda')));
	}

	public function test_a_variable_symbol_is_searched_as_the_member_detail_shows_it()
	{
		// The detail lists the symbols to whom may see the member
		$allowed = self::without(array('Variable_Symbols_Controller/variable_symbols'));

		$this->assertSame(array('910102:variable_symbol:6'), self::search('5550001', $allowed)['member']);
	}

	public function test_contacts_of_users_the_reader_may_not_see_are_not_searched()
	{
		$allowed = self::without(array('Users_Controller/users'));

		$this->assertSame(array(), self::member_ids(self::search('radim.novak@', $allowed)));
		$this->assertNotContains(910001, self::member_ids(self::search('776417154', $allowed)));

		// The words alone still find the member by the name
		$found = self::search('radim.novak@ radim', $allowed);
		$this->assertContains(910001, self::member_ids($found));
		$this->assertSame(array(), preg_grep('/:(email|phone):/', $found['member']));
	}

}
