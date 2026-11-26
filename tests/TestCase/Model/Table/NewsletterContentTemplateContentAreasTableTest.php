<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Model\Table;


use Awyiss\Model\Entity\NewsletterContentTemplateContentArea;
use Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable;
use Awyiss\ORM\Association\BelongsTo;
use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Validation\Validator;
use Cake\Datasource\FactoryLocator;


/**
 * NewsletterContentTemplateContentAreasTable Test Case
 *
 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable
 */
class NewsletterContentTemplateContentAreasTableTest extends TestCase {
	/**
	 * @var \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable
	 */
	protected NewsletterContentTemplateContentAreasTable $newsletterContentTemplateContentAreasTable;


	/**
	 * @inheritDoc
	 */
	protected function setUp(): void {
		parent::setUp();

		/** @noinspection PhpFieldAssignmentTypeMismatchInspection */
		$this->newsletterContentTemplateContentAreasTable = FactoryLocator::get('Table')->get('NewsletterContentTemplateContentAreas');
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::ATTRIBUTABLE
	 */
	public function testAttributableConstant(): void {
		$this->assertFalse($this->newsletterContentTemplateContentAreasTable::ATTRIBUTABLE);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::TABLE
	 */
	public function testTableConstant(): void {
		$this->assertEquals('newsletter_content_template_content_areas', $this->newsletterContentTemplateContentAreasTable::TABLE);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::initializeAssociations()
	 */
	public function testInitializeAssociations(): void {
		$this->assertCount(4, $this->newsletterContentTemplateContentAreasTable->associations()->keys());

		// Test ContentAreas association (BelongsTo)
		$this->assertTrue($this->newsletterContentTemplateContentAreasTable->hasAssociation('ContentAreas'));
		$contentAreasAssociation = $this->newsletterContentTemplateContentAreasTable->getAssociation('ContentAreas');
		$this->assertInstanceOf(BelongsTo::class, $contentAreasAssociation);
		$this->assertFalse($contentAreasAssociation->getCascadeCallbacks());
		$this->assertFalse($contentAreasAssociation->getDependent());

		// Test NewsletterContentTemplates association (BelongsTo)
		$this->assertTrue($this->newsletterContentTemplateContentAreasTable->hasAssociation('NewsletterContentTemplates'));
		$newsletterContentTemplatesAssociation = $this->newsletterContentTemplateContentAreasTable->getAssociation(
			'NewsletterContentTemplates'
		);
		$this->assertInstanceOf(BelongsTo::class, $newsletterContentTemplatesAssociation);
		$this->assertFalse($newsletterContentTemplatesAssociation->getCascadeCallbacks());
		$this->assertFalse($newsletterContentTemplatesAssociation->getDependent());

		// Test PageTemplates association (BelongsTo)
		$this->assertTrue($this->newsletterContentTemplateContentAreasTable->hasAssociation('PageTemplates'));
		$pageTemplatesAssociation = $this->newsletterContentTemplateContentAreasTable->getAssociation('PageTemplates');
		$this->assertInstanceOf(BelongsTo::class, $pageTemplatesAssociation);
		$this->assertFalse($pageTemplatesAssociation->getCascadeCallbacks());
		$this->assertFalse($pageTemplatesAssociation->getDependent());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::validationDefault()
	 */
	public function testValidationDefault(): void {
		$validator = new Validator();
		$result = $this->newsletterContentTemplateContentAreasTable->validationDefault($validator);

		$this->assertInstanceOf(Validator::class, $result);
		$this->assertSame('NewsletterContentTemplateContentAreas', $result->getI18nDomain());
		$this->assertTrue($result->hasField('id'));
		$this->assertTrue($result->hasField('newsletterContentTemplateId'));
		$this->assertTrue($result->hasField('contentAreaId'));
		$this->assertTrue($result->hasField('pageTemplateId'));
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::validationDefault()
	 */
	public function testEntityValidationSuccess(): void {
		$data = [
			'newsletterContentTemplateId' => 1,
			'contentAreaId' => 1,
			'pageTemplateId' => 5,
		];

		$entity = $this->newsletterContentTemplateContentAreasTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertEmpty($errors, 'Valid data should not produce validation errors');
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::validationDefault()
	 */
	public function testEntityValidationInvalidTypes(): void {
		$data = [
			'id' => 'not_an_integer',
			'newsletterContentTemplateId' => 'not_an_integer',
			'contentAreaId' => 'not_an_integer',
			'pageTemplateId' => 'not_an_integer',
		];

		$entity = $this->newsletterContentTemplateContentAreasTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('id', $errors);
		$this->assertArrayHasKey('newsletterContentTemplateId', $errors);
		$this->assertArrayHasKey('contentAreaId', $errors);
		$this->assertArrayHasKey('pageTemplateId', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::validationDefault()
	 */
	public function testEntityValidationFieldLength(): void {
		$data = [
			'id' => 123456789123, // exceeds 11 char limit
			'newsletterContentTemplateId' => 123456789123, // exceeds 11 char limit
			'contentAreaId' => 123456789123, // exceeds 11 char limit
			'pageTemplateId' => 123456789123, // exceeds 11 char limit
		];

		$entity = $this->newsletterContentTemplateContentAreasTable->newEntity($data, ['guard' => false]);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('id', $errors);
		$this->assertArrayHasKey('newsletterContentTemplateId', $errors);
		$this->assertArrayHasKey('contentAreaId', $errors);
		$this->assertArrayHasKey('pageTemplateId', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::validationDefault()
	 */
	public function testEntityValidationNewsletterContentTemplateRequiredWithoutPageTemplate(): void {
		// When page_template_id is empty, newsletter_content_template_id is required
		$data = [
			'contentAreaId' => 1,
		];

		$entity = $this->newsletterContentTemplateContentAreasTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('newsletterContentTemplateId', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::validationDefault()
	 */
	public function testEntityValidationPageTemplateRequiredWithoutNewsletterContentTemplate(): void {
		// When newsletter_content_template_id is empty, page_template_id is required
		$data = [
			'contentAreaId' => 1,
		];

		$entity = $this->newsletterContentTemplateContentAreasTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('pageTemplateId', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::validationDefault()
	 */
	public function testEntityValidationNewsletterContentTemplateNotRequiredWithPageTemplate(): void {
		// When page_template_id is present, newsletter_content_template_id is not required
		$data = [
			'pageTemplateId' => 5,
			'contentAreaId' => 1,
		];

		$entity = $this->newsletterContentTemplateContentAreasTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertArrayNotHasKey('newsletterContentTemplateId', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::validationDefault()
	 */
	public function testEntityValidationPageTemplateNotRequiredWithNewsletterContentTemplate(): void {
		// When newsletter_content_template_id is present, page_template_id is not required
		$data = [
			'newsletterContentTemplateId' => 1,
			'contentAreaId' => 1,
		];

		$entity = $this->newsletterContentTemplateContentAreasTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertArrayNotHasKey('pageTemplateId', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::buildRules()
	 */
	public function testBuildRulesNewsletterContentTemplateExistsValid(): void {
		// Test with existing newsletter content template
		$validData = [
			'newsletterContentTemplateId' => 1,
			'contentAreaId' => 1,
			'pageTemplateId' => 5,
		];

		$validEntity = $this->newsletterContentTemplateContentAreasTable->newEntity($validData);
		$validResult = $this->newsletterContentTemplateContentAreasTable->checkRules($validEntity);
		$this->assertTrue($validResult);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::buildRules()
	 */
	public function testBuildRulesNewsletterContentTemplateExistsInvalid(): void {
		// Test with non-existing newsletter content template
		$invalidData = [
			'newsletterContentTemplateId' => 99999,
			'contentAreaId' => 1,
			'pageTemplateId' => 5,
		];

		$invalidEntity = $this->newsletterContentTemplateContentAreasTable->newEntity($invalidData);
		$invalidResult = $this->newsletterContentTemplateContentAreasTable->checkRules($invalidEntity);
		$this->assertFalse($invalidResult);

		$errors = $invalidEntity->getErrors();
		$this->assertArrayHasKey('newsletterContentTemplateId', $errors);
		$this->assertArrayHasKey('newsletterContentTemplateExists', $errors['newsletterContentTemplateId']);
		$this->assertEquals(
			'NewsletterContentTemplateContentAreas::error_newsletter_content_template_exists',
			$errors['newsletterContentTemplateId']['newsletterContentTemplateExists']
		);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::buildRules()
	 */
	public function testBuildRulesContentAreaExistsValid(): void {
		// Test with existing content area
		$validData = [
			'newsletterContentTemplateId' => 1,
			'contentAreaId' => 1,
			'pageTemplateId' => 5,
		];

		$validEntity = $this->newsletterContentTemplateContentAreasTable->newEntity($validData);
		$validResult = $this->newsletterContentTemplateContentAreasTable->checkRules($validEntity);
		$this->assertTrue($validResult);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::buildRules()
	 */
	public function testBuildRulesContentAreaExistsInvalid(): void {
		// Test with non-existing content area
		$invalidData = [
			'newsletterContentTemplateId' => 1,
			'contentAreaId' => 99999,
			'pageTemplateId' => 5,
		];

		$invalidEntity = $this->newsletterContentTemplateContentAreasTable->newEntity($invalidData);
		$invalidResult = $this->newsletterContentTemplateContentAreasTable->checkRules($invalidEntity);
		$this->assertFalse($invalidResult);

		$errors = $invalidEntity->getErrors();
		$this->assertArrayHasKey('contentAreaId', $errors);
		$this->assertArrayHasKey('contentAreaExists', $errors['contentAreaId']);
		$this->assertEquals(
			'NewsletterContentTemplateContentAreas::error_content_area_exists',
			$errors['contentAreaId']['contentAreaExists']
		);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::buildRules()
	 */
	public function testBuildRulesPageTemplateExistsValid(): void {
		// Test with existing newsletter page template
		$validData = [
			'newsletterContentTemplateId' => 1,
			'contentAreaId' => 1,
			'pageTemplateId' => 5,
		];

		$validEntity = $this->newsletterContentTemplateContentAreasTable->newEntity($validData);
		$validResult = $this->newsletterContentTemplateContentAreasTable->checkRules($validEntity);
		$this->assertTrue($validResult);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::buildRules()
	 */
	public function testBuildRulesPageTemplateIsNewsletterTemplateInvalid(): void {
		// Newsletter content templates cannot be assigned to regular page templates
		$invalidData = [
			'newsletterContentTemplateId' => 1,
			'contentAreaId' => 1,
			'pageTemplateId' => 1,
		];

		$invalidEntity = $this->newsletterContentTemplateContentAreasTable->newEntity($invalidData);
		$invalidResult = $this->newsletterContentTemplateContentAreasTable->checkRules($invalidEntity);

		$this->assertFalse($invalidResult);

		$errors = $invalidEntity->getErrors();
		$this->assertArrayHasKey('_general', $errors);
		$this->assertArrayHasKey('pageTemplateIsNewsletterTemplate', $errors['_general']);
		$this->assertEquals(
			'NewsletterContentTemplateContentAreas::error_page_template_is_newsletter_template',
			$errors['_general']['pageTemplateIsNewsletterTemplate']
		);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::buildRules()
	 */
	public function testBuildRulesPageTemplateExistsInvalid(): void {
		// Test with non-existing page template
		$invalidData = [
			'newsletterContentTemplateId' => 1,
			'contentAreaId' => 1,
			'pageTemplateId' => 99999,
		];

		$invalidEntity = $this->newsletterContentTemplateContentAreasTable->newEntity($invalidData);
		$invalidResult = $this->newsletterContentTemplateContentAreasTable->checkRules($invalidEntity);
		$this->assertFalse($invalidResult);

		$errors = $invalidEntity->getErrors();
		$this->assertArrayHasKey('pageTemplateId', $errors);
		$this->assertArrayHasKey('pageTemplateExists', $errors['pageTemplateId']);
		$this->assertEquals(
			'NewsletterContentTemplateContentAreas::error_page_template_exists',
			$errors['pageTemplateId']['pageTemplateExists']
		);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::buildRules()
	 */
	public function testBuildRulesPageTemplateContentAreaExistsValid(): void {
		// Test with existing page template content area combination
		$validData = [
			'newsletterContentTemplateId' => 1,
			'contentAreaId' => 1,
			'pageTemplateId' => 5,
		];

		$validEntity = $this->newsletterContentTemplateContentAreasTable->newEntity($validData);
		$validResult = $this->newsletterContentTemplateContentAreasTable->checkRules($validEntity);
		$this->assertTrue($validResult);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::buildRules()
	 */
	public function testBuildRulesPageTemplateContentAreaExistsInvalid(): void {
		// Test with existing newsletter page template without the content area combination
		$invalidData = [
			'newsletterContentTemplateId' => 1,
			'contentAreaId' => 1,
			'pageTemplateId' => 6,
		];

		$invalidEntity = $this->newsletterContentTemplateContentAreasTable->newEntity($invalidData);
		$invalidResult = $this->newsletterContentTemplateContentAreasTable->checkRules($invalidEntity);
		$this->assertFalse($invalidResult);

		$errors = $invalidEntity->getErrors();
		$this->assertArrayHasKey('_general', $errors);
		$this->assertArrayHasKey('pageTemplateContentAreaExists', $errors['_general']);
		$this->assertEquals(
			'NewsletterContentTemplateContentAreas::error_page_template_content_area_exists',
			$errors['_general']['pageTemplateContentAreaExists']
		);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::newDefaultEntity()
	 */
	public function testNewDefaultEntity(): void {
		$entity = $this->newsletterContentTemplateContentAreasTable->newDefaultEntity();

		$this->assertInstanceOf(NewsletterContentTemplateContentArea::class, $entity);
		$this->assertTrue($entity->isNew());

		// Test default values
		$this->assertNull($entity->newsletterContentTemplateId);
		$this->assertNull($entity->contentAreaId);
		$this->assertNull($entity->pageTemplateId);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::newDefaultEntity()
	 */
	public function testNewDefaultEntityWithData(): void {
		$additionalData = [
			'newsletterContentTemplateId' => 1,
			'contentAreaId' => 1,
			'pageTemplateId' => 5,
		];

		$entity = $this->newsletterContentTemplateContentAreasTable->newDefaultEntity($additionalData);

		$this->assertInstanceOf(NewsletterContentTemplateContentArea::class, $entity);
		$this->assertTrue($entity->isNew());

		$this->assertSame(1, $entity->newsletterContentTemplateId);
		$this->assertSame(1, $entity->contentAreaId);
		$this->assertSame(5, $entity->pageTemplateId);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable::$audit
	 */
	public function testAuditBehavior(): void {
		$this->assertTrue($this->newsletterContentTemplateContentAreasTable->hasBehavior('Audit'));

		$config = $this->newsletterContentTemplateContentAreasTable->getBehavior('Audit')->getConfig();

		$this->assertFalse($config['enabled']);
	}
}
