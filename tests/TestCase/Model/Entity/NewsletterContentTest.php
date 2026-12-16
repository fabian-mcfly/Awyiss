<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Model\Entity;


use Awyiss\Model\Entity\NewsletterContent;
use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Utility\Content\ColumnSystem\ColumnInterface;
use Cake\Datasource\FactoryLocator;


/**
 * NewsletterContent Entity Test Case
 *
 * @see \Awyiss\Model\Entity\NewsletterContent
 */
class NewsletterContentTest extends TestCase {
	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent::$_accessible
	 */
	public function testAccessibleFields(): void {
		$entity = new NewsletterContent();

		$this->assertSame([
			'pageId' => true,
			'parentId' => true,
			'title' => true,
			'titleTag' => true,
			'subtitle' => true,
			'subtitleTag' => true,
			'text' => true,
			'link' => true,
			'contentAreaId' => true,
			'newsletterContentTemplateId' => true,
			'columnWidth' => true,
			'columnIndent' => true,
			'columnLast' => true,
			'cssClass' => true,
			'css' => true,
			'systemOrder' => true,
			'active' => true,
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
	 * @see \Awyiss\Model\Entity\NewsletterContent::$_virtual
	 */
	public function testVirtualFields(): void {
		$entity = new NewsletterContent();

		$this->assertSame(['column', 'label'], $entity->getVirtual());
	}


	/**
	 * @return void
	 * @see          \Awyiss\Model\Entity\NewsletterContent::_setColumnLast()
	 * @noinspection PhpConditionAlreadyCheckedInspection
	 */
	public function testColumnLastCleaningViaPropertyAssignment(): void {
		$entity = new NewsletterContent();

		$entity->columnLast = true;
		$this->assertTrue($entity->columnLast);

		$entity->columnLast = false;
		$this->assertFalse($entity->columnLast);

		$entity->columnLast = null;
		$this->assertFalse($entity->columnLast);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent::_setColumnLast()
	 */
	public function testColumnLastCleaningViaSetMethod(): void {
		$entity = new NewsletterContent();

		$entity->set('columnLast', true);
		$this->assertTrue($entity->columnLast);

		$entity->set('columnLast', false);
		$this->assertFalse($entity->columnLast);

		/** @noinspection PhpRedundantOptionalArgumentInspection */
		$entity->set('columnLast', null);
		$this->assertFalse($entity->columnLast);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent::_getColumn()
	 */
	public function testColumnVirtualProperty(): void {
		$table = FactoryLocator::get('Table')->get('NewsletterContents');
		$entity = $table->newDefaultEntity(['columnWidth' => '1/2', 'columnIndent' => '1/3']);

		$column = $entity->column;

		$this->assertIsArray($column);
		$this->assertArrayHasKey('width', $column);
		$this->assertArrayHasKey('indent', $column);
		$this->assertInstanceOf(ColumnInterface::class, $column['width']);
		$this->assertSame('1/2', $column['width']->getFraction());
		$this->assertInstanceOf(ColumnInterface::class, $column['indent']);
		$this->assertSame('1/3', $column['indent']->getFraction());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent::_getColumn()
	 */
	public function testColumnVirtualPropertyWithInvalidWidthAndIndent(): void {
		$table = FactoryLocator::get('Table')->get('NewsletterContents');
		$entity = $table->newDefaultEntity([
			'columnWidth' => 'invalid-width',
			'columnIndent' => 'invalid-indent',
		]);

		$column = $entity->column;

		$this->assertIsArray($column);
		$this->assertArrayHasKey('width', $column);
		$this->assertArrayHasKey('indent', $column);
		$this->assertInstanceOf(ColumnInterface::class, $column['width']);
		$this->assertSame('1/1', $column['width']->getFraction());
		$this->assertNull($column['indent']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent::_getLabel()
	 */
	public function testLabelVirtualPropertyWithTitle(): void {
		$entity = new NewsletterContent(['title' => 'Test NewsletterContent Title']);

		$label = $entity->label;

		$this->assertEquals('Test NewsletterContent Title', $label);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent::_getLabel()
	 */
	public function testLabelVirtualPropertyWithSubtitle(): void {
		$entity = new NewsletterContent(['subtitle' => 'Test NewsletterContent Subtitle']);

		$label = $entity->label;

		$this->assertEquals('Test NewsletterContent Subtitle', $label);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent::_getLabel()
	 */
	public function testLabelVirtualPropertyWithText(): void {
		$entity = new NewsletterContent(['text' => '<p>Test NewsletterContent Text</p>']);

		$label = $entity->label;

		$this->assertEquals('Test NewsletterContent Text', $label);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent::_getLabel()
	 */
	public function testLabelVirtualPropertyWithCssClass(): void {
		$entity = new NewsletterContent(['cssClass' => 'test-class']);

		$label = $entity->label;

		$this->assertEquals('test-class', $label);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent::_getLabel()
	 */
	public function testLabelVirtualPropertyFallbackToDefault(): void {
		$entity = new NewsletterContent();
		$entity->setSource('NewsletterContents');

		$label = $entity->label;

		$this->assertEquals('NewsletterContent', $label);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent::_getLabel()
	 */
	public function testLabelVirtualPropertyWithInactiveNewsletterContent(): void {
		$entity = new NewsletterContent(['title' => 'Test NewsletterContent', 'active' => false]);
		$entity->setSource('NewsletterContents');

		$label = $entity->label;

		$this->assertSame('NewsletterContents::inactive Test NewsletterContent', $label);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent::_getLabel()
	 */
	public function testLabelVirtualPropertyPriorityOrder(): void {
		$entity = new NewsletterContent([
			'title' => 'NewsletterContent Title',
			'subtitle' => 'NewsletterContent Subtitle',
			'text' => 'NewsletterContent Text',
			'cssClass' => 'newsletterContent-class',
		]);

		$label = $entity->label;

		$this->assertEquals('NewsletterContent Title', $label);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent::getChildren()
	 */
	public function testGetChildren(): void {
		/** @var \Awyiss\Model\Table\NewsletterContentsTable $table */
		$table = FactoryLocator::get('Table')->get('NewsletterContents');
		/** @var \Awyiss\Model\Entity\NewsletterContent $parent */
		$parent = $table->get(2);

		$children = $parent->getChildren();

		$this->assertNotNull($children);
		$this->assertCount(1, $children);
		$this->assertSame(3, $children->first()->id);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent::getNestedChildren()
	 */
	public function testGetNestedChildren(): void {
		/** @var \Awyiss\Model\Table\NewsletterContentsTable $table */
		$table = FactoryLocator::get('Table')->get('NewsletterContents');
		/** @var \Awyiss\Model\Entity\NewsletterContent $parent */
		$parent = $table->get(2);

		$nestedChildren = $parent->getNestedChildren();

		$this->assertNotNull($nestedChildren);
		$this->assertCount(2, $nestedChildren);
		$this->assertSame(3, $nestedChildren->first()->id);
		$this->assertSame(4, $nestedChildren->last()->id);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent::getParent()
	 */
	public function testGetParent(): void {
		/** @var \Awyiss\Model\Table\NewsletterContentsTable $table */
		$table = FactoryLocator::get('Table')->get('NewsletterContents');
		/** @var \Awyiss\Model\Entity\NewsletterContent $child */
		$child = $table->get(3);

		$parent = $child->getParent();

		$this->assertNotNull($parent);
		$this->assertSame(2, $parent->id);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent::getParents()
	 */
	public function testGetParents(): void {
		/** @var \Awyiss\Model\Table\NewsletterContentsTable $table */
		$table = FactoryLocator::get('Table')->get('NewsletterContents');
		/** @var \Awyiss\Model\Entity\NewsletterContent $deepChild */
		$deepChild = $table->get(4);

		$parents = $deepChild->getParents();

		$this->assertNotNull($parents);
		$this->assertCount(2, $parents);
		$this->assertSame(3, $parents->first()->id);
		$this->assertSame(2, $parents->last()->id);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContent
	 */
	public function testEntityConstruction(): void {
		$properties = [
			'id' => 1,
			'pageId' => 123,
			'contentAreaId' => 456,
			'newsletterContentTemplateId' => 789,
			'parentId' => 101,
			'title' => 'Test NewsletterContent',
			'titleTag' => 'h2',
			'subtitle' => 'Test Subtitle',
			'subtitleTag' => 'h3',
			'text' => 'Test content text',
			'link' => '/test-link',
			'columnWidth' => '1/2',
			'columnIndent' => '1/3',
			'columnLast' => true,
			'cssClass' => 'test-class',
			'systemOrder' => 10,
			'active' => true,
			'deleted' => false,
		];

		$entity = new NewsletterContent($properties);

		$this->assertEquals(1, $entity->id);
		$this->assertEquals(123, $entity->pageId);
		$this->assertEquals(456, $entity->contentAreaId);
		$this->assertEquals(789, $entity->newsletterContentTemplateId);
		$this->assertEquals(101, $entity->parentId);
		$this->assertEquals('Test NewsletterContent', $entity->title);
		$this->assertEquals('h2', $entity->titleTag);
		$this->assertEquals('Test Subtitle', $entity->subtitle);
		$this->assertEquals('h3', $entity->subtitleTag);
		$this->assertEquals('Test content text', $entity->text);
		$this->assertEquals('/test-link', $entity->link);
		$this->assertEquals('1/2', $entity->columnWidth);
		$this->assertEquals('1/3', $entity->columnIndent);
		$this->assertTrue($entity->columnLast);
		$this->assertEquals('test-class', $entity->cssClass);
		$this->assertEquals(10, $entity->systemOrder);
		$this->assertTrue($entity->active);
		$this->assertFalse($entity->deleted);
	}
}
