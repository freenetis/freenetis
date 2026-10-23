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

use PHPUnit\Framework\TestCase;
 
/**
* Test class for test.
* 
* @author Michal Kliment
*/
class testTest extends TestCase
{
	/**
	 * @var stdClass
	 */
	private $object;
	
	/**
	 * Sets up the fixture, for example, opens a network connection.
	 * This method is called before a test is executed.
	 */
	protected function setUp(): void
	{
		$this->object = new stdClass();
		$this->object->foo = 'foo';
		$this->object->bar = 'bar';
	}
	
	/**
	 * Test for object_has_attribute method.
	 * 
	 * @covers test::object_has_attribute
	 */
	public function test_object_has_attribute()
	{	
		$this->assertTrue(test::object_has_attribute($this->object, 'foo'));
		$this->assertTrue(test::object_has_attribute($this->object, 'bar'));
		$this->assertFalse(test::object_has_attribute($this->object, ''));
		$this->assertFalse(test::object_has_attribute($this->object, null));
		$this->assertFalse(test::object_has_attribute('foo', 'foo'));
		$this->assertFalse(test::object_has_attribute('foo', 'bar'));
		$this->assertFalse(test::object_has_attribute('foo', ''));
		$this->assertFalse(test::object_has_attribute('foo', null));
		$this->assertFalse(test::object_has_attribute('bar', 'foo'));
		$this->assertFalse(test::object_has_attribute('bar', 'bar'));
		$this->assertFalse(test::object_has_attribute('bar', ''));
		$this->assertFalse(test::object_has_attribute('bar', null));
		$this->assertFalse(test::object_has_attribute(null, 'foo'));
		$this->assertFalse(test::object_has_attribute(null, 'bar'));
		$this->assertFalse(test::object_has_attribute(null, ''));
		$this->assertFalse(test::object_has_attribute(null, null));
	}
	
	/**
	 * Test for object_has_attributes method.
	 * 
	 * @covers test::object_has_attributes
	 */
	public function test_object_has_attributes()
	{
		$this->assertTrue(test::object_has_attributes($this->object, array('foo')));
		$this->assertTrue(test::object_has_attributes($this->object, array('bar')));
		$this->assertTrue(test::object_has_attributes($this->object, array('foo', 'bar')));
		$this->assertFalse(test::object_has_attributes($this->object, array('foo', '')));
		$this->assertFalse(test::object_has_attributes($this->object, array('foo', null)));
		$this->assertFalse(test::object_has_attributes($this->object, array('foo', 'bar', 'baz')));
		$this->assertFalse(test::object_has_attributes($this->object, 'foo'));
		$this->assertFalse(test::object_has_attributes($this->object, 'bar'));
		$this->assertFalse(test::object_has_attributes($this->object, ''));
		$this->assertFalse(test::object_has_attributes($this->object, null));
		$this->assertFalse(test::object_has_attributes('foo', array('foo')));
		$this->assertFalse(test::object_has_attributes('foo', array('bar')));
		$this->assertFalse(test::object_has_attributes('foo', array('foo', 'bar')));
		$this->assertFalse(test::object_has_attributes('foo', array('foo', '')));
		$this->assertFalse(test::object_has_attributes('foo', array('foo', null)));
		$this->assertFalse(test::object_has_attributes('foo', array('foo', 'bar', 'baz')));
		$this->assertFalse(test::object_has_attributes('foo', 'foo'));
		$this->assertFalse(test::object_has_attributes('foo', 'bar'));
		$this->assertFalse(test::object_has_attributes('foo', ''));
		$this->assertFalse(test::object_has_attributes('foo', null));
		$this->assertFalse(test::object_has_attributes('bar', array('foo')));
		$this->assertFalse(test::object_has_attributes('bar', array('bar')));
		$this->assertFalse(test::object_has_attributes('bar', array('foo', 'bar')));
		$this->assertFalse(test::object_has_attributes('bar', array('foo', '')));
		$this->assertFalse(test::object_has_attributes('bar', array('foo', null)));
		$this->assertFalse(test::object_has_attributes('bar', array('foo', 'bar', 'baz')));
		$this->assertFalse(test::object_has_attributes('bar', 'foo'));
		$this->assertFalse(test::object_has_attributes('bar', 'bar'));
		$this->assertFalse(test::object_has_attributes('bar', ''));
		$this->assertFalse(test::object_has_attributes('bar', null));
		$this->assertFalse(test::object_has_attributes(null, array('foo')));
		$this->assertFalse(test::object_has_attributes(null, array('bar')));
		$this->assertFalse(test::object_has_attributes(null, array('foo', 'bar')));
		$this->assertFalse(test::object_has_attributes(null, array('foo', '')));
		$this->assertFalse(test::object_has_attributes(null, array('foo', null)));
		$this->assertFalse(test::object_has_attributes(null, array('foo', 'bar', 'baz')));
		$this->assertFalse(test::object_has_attributes(null, 'foo'));
		$this->assertFalse(test::object_has_attributes(null, 'bar'));
		$this->assertFalse(test::object_has_attributes(null, ''));
		$this->assertFalse(test::object_has_attributes(null, null));
	}
}
