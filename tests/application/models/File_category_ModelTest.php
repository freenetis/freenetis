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
 * Integration test of file categories, their files and permissions.
 *
 * Fixture tree:
 *  A (file category)  - file of size 10
 *  +- B (file category)
 *  |  +- C (file category) - file of size 20
 *  +- D (other type)       - file of size 40
 *
 * @author Michal Kliment
 * @since 1.2
 */
class File_category_ModelTest extends AbstractModelItCase
{

	/**
	 * @var array of File_category_Model indexed by name (A, B, C, D)
	 */
	private $categories = array();

	/**
	 * @var Aro_group_Model
	 */
	private $aro_group;

	protected function setUp(): void
	{
		parent::setUp();

		$this->categories['A'] = $this->add_category('A', File_category_Model::FILE);
		$this->categories['B'] = $this->add_category('B', File_category_Model::FILE, 'A');
		$this->categories['C'] = $this->add_category('C', File_category_Model::FILE, 'B');
		$this->categories['D'] = $this->add_category('D', File_category_Model::FILE + 1, 'A');

		$this->add_file('a.txt', 10, 'A');
		$this->add_file('c.txt', 20, 'C');
		$this->add_file('d.txt', 40, 'D');

		$this->aro_group = new Aro_group_Model();
		$this->aro_group->name = 'Test group';
		$this->aro_group->value = 'test_group';
		$this->aro_group->save_throwable();

		$permission = new File_categories_permission_Model();
		$permission->file_category_id = $this->categories['A']->id;
		$permission->aro_group_id = $this->aro_group->id;
		$permission->edit = 1;
		$permission->save_throwable();
	}

	private function add_category($name, $type, $parent = NULL)
	{
		$category = new File_category_Model();
		$category->name = $name;
		$category->type = $type;
		$category->file_category_id = $parent ? $this->categories[$parent]->id : NULL;
		$category->save_throwable();
		return $category;
	}

	private function add_file($name, $size, $category)
	{
		$file = new File_Model();
		$file->name = $name;
		$file->mime = 'text/plain';
		$file->size = $size;
		$file->hash = sha1($name, TRUE);
		$file->path = 'phpunit_test/' . uniqid() . '/' . $name;
		$file->file_category_id = $this->categories[$category]->id;
		$file->save_throwable();
		return $file;
	}

	/**
	 * Used to call removed DB function get_subcategories.
	 *
	 * @covers File_category_Model::count_all_categories
	 */
	public function test_count_all_categories()
	{
		$model = new File_category_Model();

		$this->assertEquals(2, $model->count_all_categories($this->categories['A']->id));
		$this->assertEquals(1, $model->count_all_categories($this->categories['B']->id));
		$this->assertEquals(0, $model->count_all_categories($this->categories['C']->id));
	}

	/**
	 * Used to call removed DB function get_files_in_category and contained
	 * invalid table alias.
	 *
	 * @covers File_category_Model::get_all_files_in_category
	 */
	public function test_get_all_files_in_category()
	{
		$model = new File_category_Model();

		$files = $model->get_all_files_in_category($this->categories['A']->id);
		$names = array();
		foreach ($files as $file)
		{
			$names[] = $file->name;
		}
		sort($names);
		$this->assertEquals(array('a.txt', 'c.txt'), $names);

		$files = $model->get_all_files_in_category($this->categories['B']->id);
		$this->assertCount(1, $files);
		$this->assertEquals('c.txt', $files[0]->name);
	}

	/**
	 * Used to call removed DB function get_files_in_category.
	 *
	 * @covers File_category_Model::get_category_size
	 */
	public function test_get_category_size()
	{
		$model = new File_category_Model();

		$this->assertEquals(30, $model->get_category_size($this->categories['A']->id));
		$this->assertEquals(20, $model->get_category_size($this->categories['B']->id));
		$this->assertEquals(0, $model->get_category_size(99999999));
	}

	/**
	 * Used to query non existing table files_categories_permissions.
	 *
	 * @covers File_categories_permission_Model::get_permissions
	 */
	public function test_category_permission_model_get_permissions()
	{
		$model = new File_categories_permission_Model();

		$permissions = $model->get_permissions($this->categories['A']->id);
		$this->assertCount(1, $permissions);
		$this->assertEquals($this->aro_group->id, $permissions->current()->aro_group_id);

		$this->assertCount(0, $model->get_permissions($this->categories['B']->id));
	}

	/**
	 * Order by values come from URL, unknown values must not get to SQL.
	 *
	 * @covers File_category_Model::get_all_categories
	 * @covers File_category_Model::get_permissions
	 * @covers File_Model::get_permissions
	 */
	public function test_invalid_order_by()
	{
		$model = new File_category_Model();

		$this->assertGreaterThanOrEqual(4, count($model->get_all_categories("1'@#", 'x; DROP')));
		$this->assertGreaterThanOrEqual(4, count($model->get_all_categories('name', 'DESC')));
		$this->assertCount(1, $model->get_permissions(
				$this->categories['A']->id, "1'@#", 'x; DROP'
		));

		$file_model = new File_Model();
		$this->assertCount(0, $file_model->get_permissions(99999999, "1'@#", 'x; DROP'));
	}

}
