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
 * Tiers of the global search (Search_Text).
 *
 * @author Jakub Juračka
 */
class Search_TextTest extends TestCase
{

	private static function tier($query, $primary, $others = array(), $comments = array())
	{
		return Search_Text::tier(Search_Text::words($query), $primary, $others, $comments);
	}

	public function test_normalize()
	{
		$this->assertSame('jan novak sanov hradek', Search_Text::normalize('Jan  NOVÁK, Šanov-Hrádek'));
		$this->assertSame('a b', Search_Text::normalize('a &amp; b'));
		$this->assertSame('', Search_Text::normalize(' -- '));
	}

	public function test_the_whole_name_is_exact()
	{
		$this->assertSame(array(Search_Text::TIER_EXACT, 'name'),
				self::tier('radim novak', array('name' => 'Radim Novák')));
	}

	public function test_words_starting_words_of_the_name_in_any_order()
	{
		$this->assertSame(array(Search_Text::TIER_PRIMARY, 'name'),
				self::tier('nov jan', array('name' => 'Jan Novák')));
		$this->assertSame(array(Search_Text::TIER_PRIMARY, 'name'),
				self::tier('jan novak', array('name' => 'Jana Nováková')));
	}

	public function test_words_spread_over_the_name_and_the_address()
	{
		$this->assertSame(array(Search_Text::TIER_WORDS, 'address'), self::tier(
				'novak sanov',
				array('name' => 'Jan Novák'),
				array('address' => 'Šanov 134')
		));
	}

	public function test_words_inside_words_are_a_partial_match()
	{
		$this->assertSame(array(Search_Text::TIER_PARTIAL, 'name'),
				self::tier('vak', array('name' => 'Jan Novák')));
	}

	public function test_a_match_only_in_a_comment()
	{
		$this->assertSame(array(Search_Text::TIER_COMMENT, 'comment'), self::tier(
				'novak router',
				array('name' => 'Jan Novák'),
				array(),
				array('comment' => 'vyměněn router')
		));
	}

	public function test_every_word_has_to_match()
	{
		$this->assertSame(array(0, NULL), self::tier(
				'novak brumov',
				array('name' => 'Jan Novák'),
				array('address' => 'Šanov 134'),
				array('comment' => 'nic')
		));
	}

	public function test_tiers_are_ordered()
	{
		$this->assertGreaterThan(Search_Text::TIER_EXACT, Search_Text::TIER_IDENTIFIER);
		$this->assertGreaterThan(Search_Text::TIER_PRIMARY, Search_Text::TIER_EXACT);
		$this->assertGreaterThan(Search_Text::TIER_WORDS, Search_Text::TIER_PRIMARY);
		$this->assertGreaterThan(Search_Text::TIER_PARTIAL, Search_Text::TIER_WORDS);
		$this->assertGreaterThan(Search_Text::TIER_COMMENT, Search_Text::TIER_PARTIAL);
	}

	public function test_a_demoted_record_stays_above_a_worse_tier()
	{
		$former_exact = Search_Engine::score(array('tier' => Search_Text::TIER_EXACT, 'demoted' => TRUE), 9);
		$active_exact = Search_Engine::score(array('tier' => Search_Text::TIER_EXACT, 'demoted' => FALSE), 9);
		$active_primary = Search_Engine::score(array('tier' => Search_Text::TIER_PRIMARY, 'demoted' => FALSE), 9);

		$this->assertLessThan($active_exact, $former_exact);
		$this->assertGreaterThan($active_primary, $former_exact);
	}

	public function test_national_phone()
	{
		$this->assertSame('776417154', Search_Text::national_phone('+420 776 417 154'));
		$this->assertSame('776417154', Search_Text::national_phone('00421776417154'));
		$this->assertSame('776417154', Search_Text::national_phone('776 417 154'));
	}

	public function test_national_phone_by_the_calling_codes()
	{
		$codes = array('420', '421', '49', '1', '1264');

		$this->assertSame('776417', Search_Text::national_phone('+420 776 417', $codes));
		$this->assertSame('7764', Search_Text::national_phone('00421 7764', $codes));
		$this->assertSame('301234', Search_Text::national_phone('+49 30 1234', $codes));
		$this->assertSame('4971234', Search_Text::national_phone('+1264 497 1234', $codes));
		$this->assertSame('999776417', Search_Text::national_phone('+999 776 417', $codes));
		$this->assertSame('420776417', Search_Text::national_phone('420 776 417', $codes));
		$this->assertSame('301234567', Search_Text::national_phone('+49 30 1234567', $codes));
	}

}
