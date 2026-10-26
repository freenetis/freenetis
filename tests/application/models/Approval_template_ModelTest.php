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
 * Integration test of approval template model.
 *
 * @author Michal Kliment
 * @since 1.2
 */
class Approval_template_ModelTest extends AbstractModelItCase
{

	/**
	 * Unknown ID used to create a new empty approval template.
	 *
	 * @covers Approval_template_Model::update_state
	 */
	public function test_update_state_of_unknown_template()
	{
		$count = self::count_rows('approval_templates');

		Approval_template_Model::update_state(99999999);

		$this->assertEquals($count, self::count_rows('approval_templates'));
	}

	/**
	 * @covers Approval_template_Model::update_state
	 */
	public function test_update_state()
	{
		$template = new Approval_template_Model();
		$template->name = 'Test template';
		$template->comment = '';
		$template->state = 5;
		$template->save_throwable();

		Approval_template_Model::update_state($template->id);

		// no works in this template => state 0
		$template = new Approval_template_Model($template->id);
		$this->assertEquals(0, $template->state);
	}

}
