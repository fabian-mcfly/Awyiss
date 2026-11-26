<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Model\Entity;


use Awyiss\Model\Entity\Usergroup;
use Awyiss\Test\TestSuite\TestCase;
use Cake\Datasource\FactoryLocator;


/**
 * Usergroup Entity Test Case
 *
 * @see \Awyiss\Model\Entity\Usergroup
 */
class UsergroupTest extends TestCase {
	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\Usergroup::$_accessible
	 */
	public function testAccessibleFields(): void {
		$entity = new Usergroup();

		$this->assertSame([
			'title' => true,
			'active' => true,
			'usergroupPermissions' => false,
			'users' => false,
			'_translations' => true,
			'_publicationData' => true,
			'customerGroupAccessSettings' => true,
			'customerGroupAssignments' => true,
			'mediaAssignments' => true,
			'mediaElementAssignments' => true,
		], $entity->getAccessible());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\Usergroup
	 */
	public function testEntityConstruction(): void {
		$properties = [
			'id' => 1,
			'title' => 'Test Usergroup',
			'active' => true,
			'deleted' => false,
		];

		$entity = new Usergroup($properties);

		$this->assertEquals(1, $entity->id);
		$this->assertEquals('Test Usergroup', $entity->title);
		$this->assertTrue($entity->active);
		$this->assertFalse($entity->deleted);
	}
}
