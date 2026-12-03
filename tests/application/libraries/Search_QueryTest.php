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

use PHPUnit\Framework\TestCase;

/**
 * What a query of the global search is read as (Search_Query).
 *
 * @author Jakub Juračka
 */
class Search_QueryTest extends TestCase
{

	public function test_a_bare_number_is_an_id_a_house_number_and_words()
	{
		$query = new Search_Query('123');

		$this->assertSame('123', $query->number);
		$this->assertNull($query->phone);
		$this->assertTrue($query->text_search);
		$this->assertSame(array('123'), $query->words);
	}

	public function test_a_long_number_can_be_a_phone_too()
	{
		$query = new Search_Query('776417154');

		$this->assertSame('776417154', $query->number);
		$this->assertSame('776417154', $query->phone);
		$this->assertTrue($query->text_search);
	}

	public function test_a_written_phone_is_its_national_digits_and_not_words()
	{
		foreach (array('+420 776 417 154', '00420776417154', '420776417154', '776 417 154') as $text)
		{
			$query = new Search_Query($text);

			$this->assertSame('776417154', $query->phone, $text);
			$this->assertSame(ctype_digit($text), $query->text_search, $text);
		}
	}

	public function test_numbers_with_a_slash_are_words_too()
	{
		$query = new Search_Query('357/358');

		$this->assertSame('357358', $query->phone);
		$this->assertTrue($query->text_search);
		$this->assertSame(array('357', '358'), $query->words);
		$this->assertNull($query->without_last_word());
	}

	public function test_a_phone_with_its_country_code_and_a_slash_is_not_words()
	{
		foreach (array('+420 776/417 154', '+420776/417154', '00420776/417154') as $text)
		{
			$query = new Search_Query($text, array('420', '421'));

			$this->assertSame('776417154', $query->phone, $text);
			$this->assertFalse($query->text_search, $text);
		}

		$query = new Search_Query('+420776/417154 novak', array('420', '421'));

		$this->assertSame('+420776/417154', $query->filter);
		$this->assertSame(array('novak'), $query->words);
	}

	public function test_a_date_and_a_part_of_a_subnet_with_a_slash_are_not_words()
	{
		$this->assertFalse((new Search_Query('11/12/2026'))->text_search);
		$this->assertFalse((new Search_Query('10.143.1/24'))->text_search);
	}

	public function test_a_phone_with_words_leaves_out_the_last_word()
	{
		$query = new Search_Query('+420 776417154 novak xyz', array('420', '421'));
		$relaxed = $query->without_last_word();

		$this->assertNotNull($relaxed);
		$this->assertSame('+420 776417154', $relaxed->filter);
		$this->assertSame(array('novak'), $relaxed->words);
	}

	public function test_a_part_of_a_phone_written_with_its_country_code()
	{
		$codes = array('420', '421', '49');

		$this->assertSame('776417', (new Search_Query('+420 776 417', $codes))->phone);
		$this->assertSame('7764', (new Search_Query('00420 7764', $codes))->phone);
		$this->assertFalse((new Search_Query('+420 776 417', $codes))->text_search);
		$this->assertNull((new Search_Query('+420 776', $codes))->phone);
		$this->assertFalse((new Search_Query('+420 776', $codes))->text_search);
	}

	public function test_00_glued_to_digits_is_a_country_code_only_before_a_whole_phone()
	{
		$codes = array('1', '420');

		$this->assertSame('12345', (new Search_Query('0012345', $codes))->phone);
		$this->assertSame('122026', (new Search_Query('00.12.2026', $codes))->phone);
		$this->assertSame('776417154', (new Search_Query('00420776417154', $codes))->phone);
	}

	public function test_a_short_number_is_also_the_end_of_a_phone()
	{
		$this->assertSame('7154', (new Search_Query('7154'))->phone_end);
		$this->assertSame('17154', (new Search_Query('17154'))->phone_end);
		$this->assertSame('7154', (new Search_Query('7154'))->number);
		$this->assertNull((new Search_Query('154'))->phone_end);
		$this->assertNull((new Search_Query('417154'))->phone_end);
		$this->assertNull((new Search_Query('71 54'))->phone_end);
	}

	public function test_a_short_written_number_is_not_a_phone()
	{
		$query = new Search_Query('12 34');

		$this->assertNull($query->phone);
		$this->assertTrue($query->text_search);
	}

	public function test_an_ip_address_whole_or_in_part()
	{
		$whole = new Search_Query('10.143.102.6');
		$this->assertSame('10.143.102.6', $whole->ip);
		$this->assertTrue($whole->ip_whole);
		$this->assertFalse($whole->text_search);

		$part = new Search_Query('10.143.102.');
		$this->assertSame('10.143.102', $part->ip);
		$this->assertFalse($part->ip_whole);
		$this->assertSame('10.143.102.', $part->ip_start);
		$this->assertSame('10.143.10', (new Search_Query('10.143.10'))->ip_start);

		$this->assertNull((new Search_Query('10.300.1.1'))->ip);
	}

	public function test_a_subnet_written_with_its_prefix()
	{
		$query = new Search_Query('10.143.102.0/24');

		$this->assertSame('10.143.102.0/24', $query->cidr);
		$this->assertNull($query->ip);
		$this->assertFalse($query->text_search);
		$this->assertSame('10.143.102.0/24', (new Search_Query('10.143.102.77/24'))->cidr);
		$this->assertSame('0.0.0.0/0', (new Search_Query('10.1.1.1/0'))->cidr);
	}

	public function test_a_mac_address_in_any_notation()
	{
		foreach (array('50:3D:D1', '50-3d-d1', '503dd1e53dbf', '50:3d:d1:e5:3d:bf', '503d.d1e5.3dbf') as $text)
		{
			$query = new Search_Query($text);

			$this->assertSame(strtolower(preg_replace('/[^0-9a-f]/i', '', $text)), $query->mac, $text);
		}

		$this->assertFalse((new Search_Query('50:3D:D1'))->text_search);
		$this->assertNull((new Search_Query('cafe'))->mac);
		$this->assertNull((new Search_Query('123456'))->mac);
	}

	public function test_an_email_is_looked_for_only_as_an_email()
	{
		$query = new Search_Query('Jan.Novak@Example.cz');

		$this->assertSame('jan.novak@example.cz', $query->email);
		$this->assertFalse($query->text_search);
	}

	public function test_a_ticket_written_with_a_hash()
	{
		$query = new Search_Query('#120');

		$this->assertSame(120, $query->ticket);
		$this->assertNull($query->number);
		$this->assertFalse($query->text_search);
	}

	public function test_a_vat_identifier()
	{
		$this->assertSame('CZ12345678', (new Search_Query('cz 12345678'))->vat);
	}

	public function test_words_without_diacritics_case_and_punctuation()
	{
		$query = new Search_Query('  Jan   NOVÁK, Šanov-Hrádek ');

		$this->assertSame(array('jan', 'novak', 'sanov', 'hradek'), $query->words);
		$this->assertSame('Jan NOVÁK, Šanov-Hrádek', $query->text);
	}

	public function test_tags_limit_the_kinds_of_records()
	{
		$query = new Search_Query('@mk novak');

		$this->assertSame(array('member', 'ticket'), $query->types);
		$this->assertSame('novak', $query->text);
		$this->assertTrue($query->wants('member'));
		$this->assertFalse($query->wants('device'));
		$this->assertFalse($query->only('member'));
		$this->assertTrue((new Search_Query('@d 12'))->only('device'));
	}

	public function test_an_unknown_tag_is_left_out()
	{
		$query = new Search_Query('@xz novak');

		$this->assertSame(array(), $query->types);
		$this->assertSame('novak', $query->text);
		$this->assertSame('@seznam', (new Search_Query('@seznam'))->email);
	}

	public function test_a_zip_code()
	{
		$this->assertSame('76321', (new Search_Query('763 21'))->zip);
		$this->assertSame('76321', (new Search_Query('76321'))->zip);
		$this->assertNull((new Search_Query('7632'))->zip);
	}

	public function test_a_filter_with_words()
	{
		$query = new Search_Query('5.104.16. Lipina', array('420'));

		$this->assertTrue($query->mixed());
		$this->assertSame('5.104.16.', $query->filter);
		$this->assertSame('5.104.16.', $query->ip_start);
		$this->assertSame(array('lipina'), $query->words);
		$this->assertTrue($query->text_search);

		$phone = new Search_Query('novak +420 7764', array('420'));

		$this->assertSame('+420 7764', $phone->filter);
		$this->assertSame('7764', $phone->phone);
		$this->assertSame(array('novak'), $phone->words);

		$this->assertSame('503dd1', (new Search_Query('50:3D:D1 sanov', array()))->mac);
		$this->assertSame('jan@', (new Search_Query('jan@ novak', array()))->email);
		$this->assertSame('10.143.250.0/24', (new Search_Query('pater 10.143.250.0/24', array()))->cidr);

		$whole = new Search_Query('+420 776 417 154 15 novak', array('420'));
		$this->assertSame('776417154', $whole->phone);
		$this->assertSame(array('15', 'novak'), $whole->words);
	}

	public function test_a_number_or_a_word_is_not_a_filter()
	{
		$this->assertFalse((new Search_Query('Lipina 29', array()))->mixed());
		$this->assertFalse((new Search_Query('776 417 154', array()))->mixed());
		$this->assertFalse((new Search_Query('jan novak', array()))->mixed());
		$this->assertFalse((new Search_Query('5.104.16.', array()))->mixed());

		foreach (array('schuze 1.2.2026', 'vypadek 2026-01-15', 'lipina 01/02/2026',
				'novak 776-417-123', 'lipina 12.5.', 'omnitik 5.8', '10.143. novak',
				'ab-cd novak', '50:3d novak', 'novak @', 'novak @m', '+novak 12',
				'C+ +a 1 2', '+420a 776 jan') as $text)
		{
			$this->assertFalse((new Search_Query($text, array('420')))->mixed(), $text);
		}
	}

	public function test_without_its_last_word_a_filter_is_searched_alone()
	{
		$query = new Search_Query('@d 10.143.2. jan novak', array());

		$relaxed = $query->without_last_word();
		$this->assertTrue($relaxed->mixed());
		$this->assertSame(array('jan'), $relaxed->words);

		$alone = $relaxed->without_last_word();
		$this->assertFalse($alone->mixed());
		$this->assertSame('10.143.2', $alone->ip);
		$this->assertSame(array('device'), $alone->types);
		$this->assertNull($alone->without_last_word());
	}

	public function test_a_filter_with_words_read_as_words_only()
	{
		$words = (new Search_Query('@d RB 6.48.3', array()))->as_words();

		$this->assertFalse($words->mixed());
		$this->assertSame(array('rb', '6', '48', '3'), $words->words);
		$this->assertSame(array('device'), $words->types);
	}

	public function test_the_last_word_can_be_left_out()
	{
		$relaxed = (new Search_Query('jan novak slavicin'))->without_last_word();

		$this->assertSame(array('jan', 'novak'), $relaxed->words);
		$this->assertSame('jan novak', $relaxed->text);
		$this->assertNull($relaxed->without_last_word()->without_last_word());
		$this->assertNull((new Search_Query('10.143.1.1'))->without_last_word());
	}

	public function test_a_query_that_is_no_text_is_empty()
	{
		$this->assertTrue((new Search_Query(array('novak')))->is_empty());
		$this->assertTrue((new Search_Query(NULL))->is_empty());
	}

	public function test_a_query_that_is_no_valid_utf8_is_empty()
	{
		$this->assertTrue((new Search_Query("nov\xFFak"))->is_empty());
	}

	public function test_a_long_query_cut_at_a_space_has_no_empty_part()
	{
		$query = new Search_Query(str_repeat('a', Search_Query::MAX_LENGTH - 1) . ' b');

		$this->assertSame(str_repeat('a', Search_Query::MAX_LENGTH - 1), $query->text);
		$this->assertSame(array(str_repeat('a', Search_Query::MAX_LENGTH - 1)), $query->words);
	}

}
