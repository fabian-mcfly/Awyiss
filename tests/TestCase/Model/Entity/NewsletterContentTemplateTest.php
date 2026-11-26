<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Model\Entity;


use Awyiss\Model\Entity\NewsletterContentTemplate;
use Awyiss\Test\TestSuite\TestCase;


/**
 * NewsletterContentTemplate Entity Test Case
 *
 * @see \Awyiss\Model\Entity\NewsletterContentTemplate
 */
class NewsletterContentTemplateTest extends TestCase {
	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContentTemplate::$_accessible
	 */
	public function testAccessibleFields(): void {
		$entity = new NewsletterContentTemplate();

		$this->assertSame([
			'title' => true,
			'fileName' => true,
			'systemOrder' => true,
			'active' => true,
			'newsletterContentTemplateElements' => true,
			'contentAreas' => true,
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
	 * @see          \Awyiss\Model\Entity\NewsletterContentTemplate::_setFileName()
	 * @noinspection PhpConditionAlreadyCheckedInspection
	 */
	public function testFileNameCleaningViaPropertyAssignment(): void {
		$entity = new NewsletterContentTemplate();

		$entity->fileName = 'Test Template';
		$this->assertEquals('test_template', $entity->fileName);

		$entity->fileName = 'TestTemplate';
		$this->assertEquals('testtemplate', $entity->fileName);

		$entity->fileName = 'Test-Template';
		$this->assertEquals('test_template', $entity->fileName);

		$entity->fileName = 'Test Template!@#$%';
		$this->assertEquals('test_template', $entity->fileName);

		$entity->fileName = 'UPPERCASE TEMPLATE';
		$this->assertEquals('uppercase_template', $entity->fileName);

		$entity->fileName = null;
		$this->assertNull($entity->fileName);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContentTemplate::_setFileName()
	 */
	public function testFileNameCleaningViaSetMethod(): void {
		$entity = new NewsletterContentTemplate();

		$entity->set('fileName', 'Test Template');
		$this->assertEquals('test_template', $entity->fileName);

		$entity->set('fileName', 'TestTemplate');
		$this->assertEquals('testtemplate', $entity->fileName);

		$entity->set('fileName', 'Test-Template');
		$this->assertEquals('test_template', $entity->fileName);

		$entity->set('fileName', 'Test Template!@#$%');
		$this->assertEquals('test_template', $entity->fileName);

		$entity->set('fileName', 'UPPERCASE TEMPLATE');
		$this->assertEquals('uppercase_template', $entity->fileName);

		/** @noinspection PhpRedundantOptionalArgumentInspection */
		$entity->set('fileName', null);
		$this->assertNull($entity->fileName);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContentTemplate
	 */
	public function testEntityConstruction(): void {
		$properties = [
			'id' => 1,
			'title' => 'Test Newsletter Content Template',
			'fileName' => 'TestTemplate',
			'systemOrder' => 10,
			'active' => false,
			'deleted' => false,
		];

		$entity = new NewsletterContentTemplate($properties);

		$this->assertEquals(1, $entity->id);
		$this->assertEquals('Test Newsletter Content Template', $entity->title);
		$this->assertEquals('testtemplate', $entity->fileName);
		$this->assertEquals(10, $entity->systemOrder);
		$this->assertFalse($entity->active);
		$this->assertFalse($entity->deleted);
	}
}
