<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Model\Entity;


use Awyiss\Model\Entity\NewsletterContentTemplateContentArea;
use Awyiss\Test\TestSuite\TestCase;


/**
 * NewsletterContentTemplateContentArea Entity Test Case
 *
 * @see \Awyiss\Model\Entity\NewsletterContentTemplateContentArea
 */
class NewsletterContentTemplateContentAreaTest extends TestCase {
	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContentTemplateContentArea::$_accessible
	 */
	public function testAccessibleFields(): void {
		$entity = new NewsletterContentTemplateContentArea();

		$this->assertSame([
			'newsletterContentTemplateId' => true,
			'contentAreaId' => true,
			'pageTemplateId' => true,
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
	 * @see \Awyiss\Model\Entity\NewsletterContentTemplateContentArea::$_virtual
	 */
	public function testVirtualFields(): void {
		$entity = new NewsletterContentTemplateContentArea();

		$this->assertSame([], $entity->getVirtual());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Entity\NewsletterContentTemplateContentArea
	 */
	public function testEntityConstruction(): void {
		$properties = [
			'id' => 1,
			'newsletterContentTemplateId' => 123,
			'contentAreaId' => 456,
			'pageTemplateId' => 789,
		];

		$entity = new NewsletterContentTemplateContentArea($properties);

		$this->assertEquals(1, $entity->id);
		$this->assertEquals(123, $entity->newsletterContentTemplateId);
		$this->assertEquals(456, $entity->contentAreaId);
		$this->assertEquals(789, $entity->pageTemplateId);
	}
}
