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
 * Abstract integration test case for models. Each test runs inside of
 * a transaction that is rolled back after the test, so tests can create their
 * own fixtures and they do not depend on (or change) data in database.
 * Foreign key checks are disabled during test, so fixtures do not need
 * to create all referenced records.
 *
 * @author Michal Kliment
 * @since 1.2
 */
abstract class AbstractModelItCase extends AbstractItCase
{

	/**
	 * Starts transaction before each test.
	 */
	protected function setUp(): void
	{
		parent::setUp();
		self::$connection->query('SET FOREIGN_KEY_CHECKS = 0');
		self::$connection->query('START TRANSACTION');
	}

	/**
	 * Rolls back all changes made by test.
	 */
	protected function tearDown(): void
	{
		self::$connection->query('ROLLBACK');
		self::$connection->query('SET FOREIGN_KEY_CHECKS = 1');
		parent::tearDown();
	}

	/**
	 * Counts rows of given table.
	 *
	 * @param string $table
	 * @return integer
	 */
	protected static function count_rows($table)
	{
		return (int) self::$connection->query('
				SELECT COUNT(*) AS c FROM ' . self::$connection->escape_table($table)
		)->current()->c;
	}

}
