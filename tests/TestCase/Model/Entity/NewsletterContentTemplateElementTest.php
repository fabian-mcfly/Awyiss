<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Model\Entity;


use Awyiss\Model\Entity\NewsletterContentTemplateElement;
use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Utility\Content\ColumnSystem\ColumnInterface;


/**
 * NewsletterContentTemplateElement Entity Test Case
 *
 * @see \Awyiss\Model\Entity\NewsletterContentTemplateElement
 */
class NewsletterContentTemplateElementTest extends TestCase {
	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContentTemplateElement::$_accessible
	 */
	public function testAccessibleFields(): void {
		$entity = new NewsletterContentTemplateElement();

		$this->assertSame([
			'newsletterContentTemplateId' => true,
			'identifier' => true,
			'title' => true,
			'fieldset' => true,
			'columnSpan' => true,
			'required' => true,
			'systemOrder' => true,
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
	 * @see \Awyiss\Model\Entity\NewsletterContentTemplateElement::$_virtual
	 */
	public function testVirtualFields(): void {
		$entity = new NewsletterContentTemplateElement();

		$this->assertSame(['column', 'label'], $entity->getVirtual());
	}


	/**
	 * @return void
	 * @see          \Awyiss\Model\Entity\NewsletterContentTemplateElement::_setIdentifier()
	 * @noinspection PhpConditionAlreadyCheckedInspection
	 */
	public function testIdentifierCleaningViaPropertyAssignment(): void {
		$entity = new NewsletterContentTemplateElement();

		$entity->identifier = 'testIdentifier';
		$this->assertEquals('testIdentifier', $entity->identifier);

		$entity->identifier = 'TestIdentifier';
		$this->assertEquals('testIdentifier', $entity->identifier);

		$entity->identifier = 'testHTMLElement';
		$this->assertEquals('testHTMLElement', $entity->identifier);

		// Test already underscored string remains unchanged
		$entity->identifier = 'is_underscored';
		$this->assertEquals('isUnderscored', $entity->identifier);

		// Test null value
		$entity->identifier = null;
		$this->assertNull($entity->identifier);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContentTemplateElement::_setIdentifier()
	 */
	public function testIdentifierCleaningViaSetMethod(): void {
		$entity = new NewsletterContentTemplateElement();

		$entity->set('identifier', 'testIdentifier');
		$this->assertEquals('testIdentifier', $entity->identifier);

		$entity->set('identifier', 'TestIdentifier');
		$this->assertEquals('testIdentifier', $entity->identifier);

		$entity->set('identifier', 'testHTMLElement');
		$this->assertEquals('testHTMLElement', $entity->identifier);

		// Test already underscored string remains unchanged
		$entity->set('identifier', 'is_underscored');
		$this->assertEquals('isUnderscored', $entity->identifier);

		// Test null value
		/** @noinspection PhpRedundantOptionalArgumentInspection */
		$entity->set('identifier', null);
		$this->assertNull($entity->identifier);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContentTemplateElement::_getColumn()
	 */
	public function testColumnVirtualProperty(): void {
		$entity = new NewsletterContentTemplateElement(['columnSpan' => '4/12']);

		$column = $entity->column;

		$this->assertIsArray($column);
		$this->assertArrayHasKey('span', $column);
		$this->assertInstanceOf(ColumnInterface::class, $column['span']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContentTemplateElement::_getColumn()
	 */
	public function testColumnVirtualPropertyWithInvalidSpan(): void {
		$entity = new NewsletterContentTemplateElement(['columnSpan' => 'invalid-span']);

		$column = $entity->column;

		$this->assertIsArray($column);
		$this->assertArrayHasKey('span', $column);
		$this->assertInstanceOf(ColumnInterface::class, $column['span']);
		$this->assertSame('12/12', $column['span']->getFraction());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContentTemplateElement
	 */
	public function testEntityConstruction(): void {
		$properties = [
			'id' => 1,
			'newsletterContentTemplateId' => 456,
			'identifier' => 'testElement',
			'title' => 'Test Element',
			'fieldset' => 'Test Fieldset',
			'columnSpan' => '6/12',
			'required' => true,
			'systemOrder' => 15,
		];

		$entity = new NewsletterContentTemplateElement($properties);

		$this->assertEquals(1, $entity->id);
		$this->assertEquals(456, $entity->newsletterContentTemplateId);
		$this->assertEquals('testElement', $entity->identifier);
		$this->assertEquals('Test Element', $entity->title);
		$this->assertEquals('Test Fieldset', $entity->fieldset);
		$this->assertEquals('6/12', $entity->columnSpan);
		$this->assertTrue($entity->required);
		$this->assertEquals(15, $entity->systemOrder);
	}
}
