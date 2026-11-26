<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Model\Table;


use Awyiss\Model\Entity\NewsletterContentTemplateElement;
use Awyiss\Model\Table\NewsletterContentTemplateElementsTable;
use Awyiss\ORM\Association\BelongsTo;
use Awyiss\ORM\Association\HasMany;
use Awyiss\ORM\Association\HasOne;
use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Utility\Content\ColumnSystem\BootstrapColumn;
use Awyiss\Validation\Validator;
use Cake\Datasource\FactoryLocator;


/**
 * NewsletterContentTemplateElementsTable Test Case
 *
 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable
 */
class NewsletterContentTemplateElementsTableTest extends TestCase {
	/**
	 * @var \Awyiss\Model\Table\NewsletterContentTemplateElementsTable
	 */
	protected NewsletterContentTemplateElementsTable $newsletterContentTemplateElementsTable;


	/**
	 * @inheritDoc
	 */
	protected function setUp(): void {
		parent::setUp();

		/** @noinspection PhpFieldAssignmentTypeMismatchInspection */
		$this->newsletterContentTemplateElementsTable = FactoryLocator::get('Table')->get('NewsletterContentTemplateElements');
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::ATTRIBUTABLE
	 */
	public function testAttributableConstant(): void {
		$this->assertFalse($this->newsletterContentTemplateElementsTable::ATTRIBUTABLE);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::TABLE
	 */
	public function testTableConstant(): void {
		$this->assertEquals('newsletter_content_template_elements', $this->newsletterContentTemplateElementsTable::TABLE);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::initializeAssociations()
	 */
	public function testInitializeAssociations(): void {
		$this->assertCount(4, $this->newsletterContentTemplateElementsTable->associations()->keys());

		$this->assertTrue($this->newsletterContentTemplateElementsTable->hasAssociation('NewsletterContentTemplates'));
		$newsletterContentTemplatesAssociation = $this->newsletterContentTemplateElementsTable->getAssociation(
			'NewsletterContentTemplates'
		);
		$this->assertInstanceOf(BelongsTo::class, $newsletterContentTemplatesAssociation);
		$this->assertEquals('INNER', $newsletterContentTemplatesAssociation->getJoinType());
		$this->assertFalse($newsletterContentTemplatesAssociation->getCascadeCallbacks());
		$this->assertFalse($newsletterContentTemplatesAssociation->getDependent());

		// Test MediaAssignments association (HasMany)
		$this->assertTrue($this->newsletterContentTemplateElementsTable->hasAssociation('MediaAssignments'));
		$mediaAssignmentsAssociation = $this->newsletterContentTemplateElementsTable->getAssociation('MediaAssignments');
		$this->assertInstanceOf(HasMany::class, $mediaAssignmentsAssociation);
		$this->assertTrue($mediaAssignmentsAssociation->getCascadeCallbacks());
		$this->assertTrue($mediaAssignmentsAssociation->getDependent());

		// 'NewsletterContentTemplateElements_title_translation' must also exist
		$this->assertTrue(
			$this->newsletterContentTemplateElementsTable->hasAssociation('NewsletterContentTemplateElements_title_translation')
		);
		$titleTranslationAssociation = $this->newsletterContentTemplateElementsTable->getAssociation(
			'NewsletterContentTemplateElements_title_translation'
		);
		$this->assertInstanceOf(HasOne::class, $titleTranslationAssociation);
		$this->assertFalse($titleTranslationAssociation->getCascadeCallbacks());
		$this->assertFalse($titleTranslationAssociation->getDependent());

		// 'I18n' must also exist
		$this->assertTrue($this->newsletterContentTemplateElementsTable->hasAssociation('I18n'));
		$i18nAssociation = $this->newsletterContentTemplateElementsTable->getAssociation('I18n');
		$this->assertInstanceOf(HasMany::class, $i18nAssociation);
		$this->assertFalse($i18nAssociation->getCascadeCallbacks());
		$this->assertTrue($i18nAssociation->getDependent());
		$this->assertEquals('append', $i18nAssociation->getSaveStrategy());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::getColumnSpans()
	 */
	public function testGetColumnSpans(): void {
		$columnSpans = $this->newsletterContentTemplateElementsTable->getColumnSpans();

		$this->assertIsArray($columnSpans);
		$this->assertCount(12, $columnSpans);
		$this->assertSame([
			'12/12',
			'1/12',
			'2/12',
			'3/12',
			'4/12',
			'5/12',
			'6/12',
			'7/12',
			'8/12',
			'9/12',
			'10/12',
			'11/12',
		], array_keys($columnSpans));

		foreach ($columnSpans as $key => $value) {
			$this->assertIsString($key);
			$this->assertInstanceOf(BootstrapColumn::class, $value);
		}
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::validationDefault()
	 */
	public function testValidationDefault(): void {
		$validator = new Validator();
		$result = $this->newsletterContentTemplateElementsTable->validationDefault($validator);

		// Test required fields
		$this->assertTrue($result->hasField('identifier'));
		$this->assertSame('create', $result->field('identifier')->isPresenceRequired());

		$this->assertTrue($result->hasField('fieldset'));
		$this->assertSame('create', $result->field('fieldset')->isPresenceRequired());

		// Test other fields
		$this->assertTrue($result->hasField('id'));
		$this->assertTrue($result->hasField('newsletterContentTemplateId'));
		$this->assertTrue($result->hasField('title'));
		$this->assertTrue($result->hasField('columnSpan'));
		$this->assertTrue($result->hasField('required'));
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::validationDefault()
	 */
	public function testEntityValidationSuccess(): void {
		$data = [
			'newsletterContentTemplateId' => 1,
			'identifier' => 'testElement',
			'title' => 'Test Element',
			'fieldset' => 'general',
			'columnSpan' => '5/12',
			'required' => true,
		];

		$entity = $this->newsletterContentTemplateElementsTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertEmpty($errors, 'Valid data should not produce validation errors');
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::validationDefault()
	 */
	public function testEntityValidationMissingRequired(): void {
		$data = [
			'newsletterContentTemplateId' => 1,
			'title' => 'Test Element',
		];

		$entity = $this->newsletterContentTemplateElementsTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('identifier', $errors);
		$this->assertArrayHasKey('fieldset', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::validationDefault()
	 */
	public function testEntityValidationInvalidTypes(): void {
		$data = [
			'id' => 'not_an_integer',
			'newsletterContentTemplateId' => 'not_an_integer',
			'identifier' => true,
			'title' => true,
			'fieldset' => true,
			'required' => 'not_a_boolean',
		];

		$entity = $this->newsletterContentTemplateElementsTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('id', $errors);
		$this->assertArrayHasKey('newsletterContentTemplateId', $errors);
		$this->assertArrayHasKey('identifier', $errors);
		$this->assertArrayHasKey('title', $errors);
		$this->assertArrayHasKey('fieldset', $errors);
		$this->assertArrayHasKey('required', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::validationDefault()
	 */
	public function testEntityValidationFieldLength(): void {
		$data = [
			'id' => 123456789123,
			'newsletterContentTemplateId' => 123456789123,
			'identifier' => str_repeat('a', 62),
			'title' => str_repeat('b', 101),
			'fieldset' => str_repeat('c', 51),
		];

		$entity = $this->newsletterContentTemplateElementsTable->newEntity($data, ['guard' => false]);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('id', $errors);
		$this->assertArrayHasKey('newsletterContentTemplateId', $errors);
		$this->assertArrayHasKey('identifier', $errors);
		$this->assertArrayHasKey('title', $errors);
		$this->assertArrayHasKey('fieldset', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::validationDefault()
	 */
	public function testEntityValidationColumnSpanInList(): void {
		$invalidData = [
			'newsletterContentTemplateId' => 1,
			'identifier' => 'testElement',
			'fieldset' => 'general',
			'columnSpan' => 'invalid_span',
		];

		$invalidEntity = $this->newsletterContentTemplateElementsTable->newEntity($invalidData);
		$invalidErrors = $invalidEntity->getErrors();

		$this->assertArrayHasKey('columnSpan', $invalidErrors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::validationDefault()
	 */
	public function testEntityValidationEmptyTitle(): void {
		$data = [
			'newsletterContentTemplateId' => 1,
			'identifier' => 'testElement',
			'fieldset' => 'general',
			'title' => '',
		];

		$entity = $this->newsletterContentTemplateElementsTable->newEntity($data);
		$errors = $entity->getErrors();

		// Title is allowed to be empty
		$this->assertArrayNotHasKey('title', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::buildRules()
	 */
	public function testBuildRulesNewsletterContentTemplateExists(): void {
		$validData = [
			'newsletterContentTemplateId' => 1,
			'identifier' => 'testElement',
			'fieldset' => 'general',
		];

		$validEntity = $this->newsletterContentTemplateElementsTable->newEntity($validData);
		$validResult = $this->newsletterContentTemplateElementsTable->checkRules($validEntity);
		$this->assertTrue($validResult);

		$invalidData = [
			'newsletterContentTemplateId' => 99999,
			'identifier' => 'testElement',
			'fieldset' => 'general',
		];

		$invalidEntity = $this->newsletterContentTemplateElementsTable->newEntity($invalidData);
		$invalidResult = $this->newsletterContentTemplateElementsTable->checkRules($invalidEntity);
		$this->assertFalse($invalidResult);

		$errors = $invalidEntity->getErrors();
		$this->assertArrayHasKey('newsletterContentTemplateId', $errors);
		$this->assertArrayHasKey('newsletterContentTemplateExists', $errors['newsletterContentTemplateId']);
		$this->assertEquals(
			'NewsletterContentTemplateElements::error_content_template_exists',
			$errors['newsletterContentTemplateId']['newsletterContentTemplateExists']
		);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::newDefaultEntity()
	 */
	public function testNewDefaultEntity(): void {
		$entity = $this->newsletterContentTemplateElementsTable->newDefaultEntity();

		$this->assertInstanceOf(NewsletterContentTemplateElement::class, $entity);
		$this->assertTrue($entity->isNew());

		$this->assertNull($entity->title);
		$this->assertSame('', $entity->fieldset);
		$this->assertSame('12/12', $entity->columnSpan);
		$this->assertFalse($entity->required);
		$this->assertSame(0, $entity->systemOrder);
		$this->assertNull($entity->newsletterContentTemplateId);
		$this->assertNull($entity->identifier);

		$this->assertIsArray($entity->column);
		$this->assertCount(1, $entity->column);
		$this->assertArrayHasKey('span', $entity->column);
		$this->assertInstanceOf(BootstrapColumn::class, $entity->column['span']);
		$this->assertSame('12/12', $entity->column['span']->getFraction());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::newDefaultEntity()
	 */
	public function testNewDefaultEntityWithData(): void {
		$additionalData = [
			'required' => true,
			'newsletterContentTemplateId' => 1,
			'identifier' => 'customElement',
			'title' => 'Custom Element',
			'fieldset' => 'content',
			'systemOrder' => 5,
			'columnSpan' => '2/12',
		];

		$entity = $this->newsletterContentTemplateElementsTable->newDefaultEntity($additionalData);

		$this->assertInstanceOf(NewsletterContentTemplateElement::class, $entity);
		$this->assertTrue($entity->isNew());
		$this->assertSame('Custom Element', $entity->title);
		$this->assertSame('content', $entity->fieldset);
		$this->assertSame('2/12', $entity->columnSpan);
		$this->assertTrue($entity->required);
		$this->assertSame(5, $entity->systemOrder);
		$this->assertSame(1, $entity->newsletterContentTemplateId);
		$this->assertSame('customElement', $entity->identifier);

		$this->assertIsArray($entity->column);
		$this->assertCount(1, $entity->column);
		$this->assertArrayHasKey('span', $entity->column);
		$this->assertInstanceOf(BootstrapColumn::class, $entity->column['span']);
		$this->assertSame('2/12', $entity->column['span']->getFraction());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::$audit
	 */
	public function testAuditBehavior(): void {
		$this->assertTrue($this->newsletterContentTemplateElementsTable->hasBehavior('Audit'));

		$enabled = $this->newsletterContentTemplateElementsTable->getBehavior('Audit')->getConfig('enabled');

		$this->assertFalse($enabled);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::$systemOrder
	 */
	public function testSystemOrderBehavior(): void {
		$this->assertTrue($this->newsletterContentTemplateElementsTable->hasBehavior('SystemOrder'));

		$config = $this->newsletterContentTemplateElementsTable->getBehavior('SystemOrder')->getConfig();

		$this->assertTrue($config['enabled']);
		$this->assertSame(['newsletterContentTemplateId', 'fieldset'], $config['relatedColumns']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplateElementsTable::$translate
	 */
	public function testTranslateBehavior(): void {
		$this->assertTrue($this->newsletterContentTemplateElementsTable->hasBehavior('Translate'));

		$config = $this->newsletterContentTemplateElementsTable->getBehavior('Translate')->getConfig();

		$this->assertNull($config['realm'] ?? null);

		$this->assertIsArray($config['fields']);
		$this->assertSame(['title'], $config['fields']);
	}
}


