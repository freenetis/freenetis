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
 * Integration test of ARO group model (nested set tree of groups).
 *
 * @author Michal Kliment
 * @since 1.2
 */
class Aro_group_ModelTest extends AbstractModelItCase
{

	/**
	 * @var Aro_group_Model
	 */
	private $model;

	protected function setUp(): void
	{
		parent::setUp();
		$this->model = new Aro_group_Model();
	}

	/**
	 * Returns tree as array of [id => lft/rgt].
	 *
	 * @return array
	 */
	private function tree()
	{
		$tree = array();
		foreach ($this->model->get_traverz_tree() as $group)
		{
			$tree[$group->id] = $group->lft . '/' . $group->rgt;
		}
		return $tree;
	}

	/**
	 * Adds a group placed after all existing groups.
	 *
	 * @return Aro_group_Model
	 */
	private function add_group()
	{
		$max_rgt = (int) self::$connection->query('
				SELECT IFNULL(MAX(rgt), 0) AS m FROM aro_groups
		')->current()->m;

		$group = new Aro_group_Model();
		$group->parent_id = 0;
		$group->lft = $max_rgt + 10;
		$group->rgt = $max_rgt + 11;
		$group->name = 'Test group';
		$group->value = 'test_group';
		$group->save_throwable();

		return $group;
	}

	/**
	 * Empty value used to fail in strict SQL mode (decimal comparison with '').
	 *
	 * @covers Aro_group_Model::decrease
	 * @covers Aro_group_Model::increase
	 */
	public function test_empty_value_does_not_change_tree()
	{
		$this->add_group();
		$before = $this->tree();

		$this->model->decrease('');
		$this->model->increase('');
		$this->model->decrease('aaa');

		$this->assertEquals($before, $this->tree());
	}

	/**
	 * @covers Aro_group_Model::decrease
	 * @covers Aro_group_Model::increase
	 */
	public function test_increase_and_decrease()
	{
		$group = $this->add_group();
		$lft = $group->lft;
		$rgt = $group->rgt;

		$this->model->increase($rgt);
		$group = new Aro_group_Model($group->id);
		$this->assertEquals($lft, $group->lft);
		$this->assertEquals($rgt + 2, $group->rgt);

		$this->model->decrease($rgt);
		$group = new Aro_group_Model($group->id);
		$this->assertEquals($lft, $group->lft);
		$this->assertEquals($rgt, $group->rgt);
	}

}
