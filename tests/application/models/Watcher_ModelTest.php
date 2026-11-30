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
 * Integration test of watcher model.
 *
 * @author Michal Kliment
 * @since 1.2
 */
class Watcher_ModelTest extends AbstractModelItCase
{

	/**
	 * Empty values used to fail in strict SQL mode (incorrect integer value).
	 *
	 * @covers Watcher_Model::add_group_to_object
	 */
	public function test_add_group_to_object()
	{
		$model = new Watcher_Model();
		$count = self::count_rows('watchers');

		$model->add_group_to_object('', '', '');
		$this->assertEquals($count, self::count_rows('watchers'));

		$model->add_group_to_object(32, Watcher_Model::TICKET, 99999);
		$this->assertEquals($count + 1, self::count_rows('watchers'));
		$this->assertTrue($model->is_set_watcher(
				32, Watcher_Model::ARO_GROUP, Watcher_Model::TICKET, 99999
		));
	}

}
