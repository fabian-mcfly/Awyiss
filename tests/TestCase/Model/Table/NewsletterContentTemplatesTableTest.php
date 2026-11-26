<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Model\Table;


use Awyiss\Annotation\MediaElementAssignable;
use Awyiss\Model\Entity\NewsletterContentTemplate;
use Awyiss\Model\Table\NewsletterContentTemplatesTable;
use Awyiss\ORM\Association\BelongsTo;
use Awyiss\ORM\Association\BelongsToMany;
use Awyiss\ORM\Association\HasMany;
use Awyiss\ORM\Association\HasOne;
use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Validation\Validator;
use Cake\Database\Expression\AggregateExpression;
use Cake\Datasource\FactoryLocator;
use Cake\Datasource\RulesChecker;
use Cake\ORM\Query\SelectQuery;
use ReflectionClass;


/**
 * NewsletterContentTemplatesTable Test Case
 *
 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable
 */
class NewsletterContentTemplatesTableTest extends TestCase {
	/**
	 * @var \Awyiss\Model\Table\NewsletterContentTemplatesTable
	 */
	protected NewsletterContentTemplatesTable $newsletterContentTemplatesTable;


	/**
	 * @inheritDoc
	 */
	protected function setUp(): void {
		parent::setUp();

		/** @noinspection PhpFieldAssignmentTypeMismatchInspection */
		$this->newsletterContentTemplatesTable = FactoryLocator::get('Table')->get('NewsletterContentTemplates');
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::ATTRIBUTABLE
	 */
	public function testAttributableConstant(): void {
		/** @noinspection PhpUnitAssertTrueWithIncompatibleTypeArgumentInspection */
		$this->assertTrue($this->newsletterContentTemplatesTable::ATTRIBUTABLE);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::TABLE
	 */
	public function testTableConstant(): void {
		$this->assertEquals('newsletter_content_templates', $this->newsletterContentTemplatesTable::TABLE);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable
	 */
	public function testMediaElementAssignableAttribute(): void {
		$reflection = new ReflectionClass(NewsletterContentTemplatesTable::class);
		$attributes = $reflection->getAttributes(MediaElementAssignable::class);

		$this->assertCount(1, $attributes);

		$attribute = $attributes[0];
		$this->assertSame(MediaElementAssignable::class, $attribute->getName());

		$instance = $attribute->newInstance();
		$this->assertInstanceOf(MediaElementAssignable::class, $instance);
		$this->assertSame(MediaElementAssignable::ENTITY_LEVEL, $instance->level);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::initializeAssociations()
	 */
	public function testInitializeAssociations(): void {
		$this->assertCount(11, $this->newsletterContentTemplatesTable->associations()->keys());

		// Test NewsletterContents association (HasMany)
		$this->assertTrue($this->newsletterContentTemplatesTable->hasAssociation('NewsletterContents'));
		$newsletterContentsAssociation = $this->newsletterContentTemplatesTable->getAssociation('NewsletterContents');
		$this->assertInstanceOf(HasMany::class, $newsletterContentsAssociation);
		$this->assertTrue($newsletterContentsAssociation->getCascadeCallbacks());
		$this->assertTrue($newsletterContentsAssociation->getDependent());

		// Test ContentAreas association (BelongsToMany)
		$this->assertTrue($this->newsletterContentTemplatesTable->hasAssociation('ContentAreas'));
		$contentAreasAssociation = $this->newsletterContentTemplatesTable->getAssociation('ContentAreas');
		$this->assertInstanceOf(BelongsToMany::class, $contentAreasAssociation);
		$this->assertSame('NewsletterContentTemplateContentAreas', $contentAreasAssociation->getThrough());

		// Test NewsletterContentTemplateElements association (HasMany)
		$this->assertTrue($this->newsletterContentTemplatesTable->hasAssociation('NewsletterContentTemplateElements'));
		$elementsAssociation = $this->newsletterContentTemplatesTable->getAssociation('NewsletterContentTemplateElements');
		$this->assertInstanceOf(HasMany::class, $elementsAssociation);
		$this->assertTrue($elementsAssociation->getCascadeCallbacks());
		$this->assertTrue($elementsAssociation->getDependent());
		$this->assertSame('replace', $elementsAssociation->getSaveStrategy());

		// Test PageTemplates association (BelongsToMany)
		$this->assertTrue($this->newsletterContentTemplatesTable->hasAssociation('PageTemplates'));
		$pageTemplatesAssociation = $this->newsletterContentTemplatesTable->getAssociation('PageTemplates');
		$this->assertInstanceOf(BelongsToMany::class, $pageTemplatesAssociation);
		$this->assertSame('NewsletterContentTemplateContentAreas', $pageTemplatesAssociation->getThrough());

		// Test MediaAssignments association (HasMany)
		$this->assertTrue($this->newsletterContentTemplatesTable->hasAssociation('MediaAssignments'));
		$mediaAssignmentsAssociation = $this->newsletterContentTemplatesTable->getAssociation('MediaAssignments');
		$this->assertInstanceOf(HasMany::class, $mediaAssignmentsAssociation);
		$this->assertTrue($mediaAssignmentsAssociation->getCascadeCallbacks());
		$this->assertTrue($mediaAssignmentsAssociation->getDependent());

		// Test MediaElementAssignments association (HasMany)
		$this->assertTrue($this->newsletterContentTemplatesTable->hasAssociation('MediaElementAssignments'));
		$mediaElementAssignmentsAssociation = $this->newsletterContentTemplatesTable->getAssociation('MediaElementAssignments');
		$this->assertInstanceOf(HasMany::class, $mediaElementAssignmentsAssociation);
		$this->assertTrue($mediaElementAssignmentsAssociation->getCascadeCallbacks());
		$this->assertTrue($mediaElementAssignmentsAssociation->getDependent());

		// Test user tracking associations
		$this->assertTrue($this->newsletterContentTemplatesTable->hasAssociation('CreatedByUser'));
		$createdByUserAssociation = $this->newsletterContentTemplatesTable->getAssociation('CreatedByUser');
		$this->assertInstanceOf(BelongsTo::class, $createdByUserAssociation);
		$this->assertFalse($createdByUserAssociation->getCascadeCallbacks());
		$this->assertFalse($createdByUserAssociation->getDependent());

		$this->assertTrue($this->newsletterContentTemplatesTable->hasAssociation('ChangedByUser'));
		$changedByUserAssociation = $this->newsletterContentTemplatesTable->getAssociation('ChangedByUser');
		$this->assertInstanceOf(BelongsTo::class, $changedByUserAssociation);
		$this->assertFalse($changedByUserAssociation->getCascadeCallbacks());
		$this->assertFalse($changedByUserAssociation->getDependent());

		$this->assertTrue($this->newsletterContentTemplatesTable->hasAssociation('DeletedByUser'));
		$deletedByUserAssociation = $this->newsletterContentTemplatesTable->getAssociation('DeletedByUser');
		$this->assertInstanceOf(BelongsTo::class, $deletedByUserAssociation);
		$this->assertFalse($deletedByUserAssociation->getCascadeCallbacks());
		$this->assertFalse($deletedByUserAssociation->getDependent());

		// Test NewsletterContentTemplates_title_translation association (HasOne)
		$this->assertTrue($this->newsletterContentTemplatesTable->hasAssociation('NewsletterContentTemplates_title_translation'));
		$titleTranslationAssociation = $this->newsletterContentTemplatesTable->getAssociation(
			'NewsletterContentTemplates_title_translation'
		);
		$this->assertInstanceOf(HasOne::class, $titleTranslationAssociation);
		$this->assertFalse($titleTranslationAssociation->getCascadeCallbacks());
		$this->assertFalse($titleTranslationAssociation->getDependent());

		// Test I18n association (HasMany)
		$this->assertTrue($this->newsletterContentTemplatesTable->hasAssociation('I18n'));
		$i18nAssociation = $this->newsletterContentTemplatesTable->getAssociation('I18n');
		$this->assertInstanceOf(HasMany::class, $i18nAssociation);
		$this->assertFalse($i18nAssociation->getCascadeCallbacks());
		$this->assertTrue($i18nAssociation->getDependent());
		$this->assertEquals('append', $i18nAssociation->getSaveStrategy());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::findWithUsages()
	 */
	public function testFindWithUsages(): void {
		$query = $this->newsletterContentTemplatesTable->find('withUsages');

		$this->assertInstanceOf(SelectQuery::class, $query);

		// Test that the query includes the expected fields
		$select = $query->clause('select');
		$this->assertContains('usedForNewsletterContents', array_keys($select));
		$this->assertInstanceOf(AggregateExpression::class, $select['usedForNewsletterContents']);

		// Test that the query includes group by
		$this->assertTrue($query->isAutoFieldsEnabled());
		$this->assertSame(['NewsletterContentTemplates.id'], $query->clause('group'));

		// Test that the query has a left join with NewsletterContents
		$matching = $query->getEagerLoader()->getMatching();
		$this->assertArrayHasKey('NewsletterContents', $matching);
		$this->assertArrayHasKey('queryBuilder', $matching['NewsletterContents']);
		/** @var \Cake\ORM\Query\SelectQuery $query */
		$query = $matching['NewsletterContents']['queryBuilder']($query);

		$this->assertSame(['attributes' => ['skip' => true]], $query->getOptions());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::getAvailableNewsletterContentElements()
	 */
	public function testGetAvailableNewsletterContentElements(): void {
		$elements = $this->newsletterContentTemplatesTable->getAvailableNewsletterContentElements();

		$this->assertIsArray($elements);
		$this->assertCount(17, $elements);

		// Test required elements
		$requiredElements = [
			'active',
			'newsletterContentTemplateId',
			'languageShortcode',
			'pageId',
			'contentAreaId',
			'systemOrder',
		];

		foreach ($requiredElements as $element) {
			$this->assertArrayHasKey($element, $elements);
			$this->assertFalse($elements[ $element ]);
		}

		// Test optional elements
		$optionalElements = [
			'parentId',
			'cssClass',
			'columnWidth',
			'columnIndent',
			'columnLast',
			'title',
			'titleTag',
			'subtitle',
			'subtitleTag',
			'text',
			'link',
		];

		foreach ($optionalElements as $element) {
			$this->assertArrayHasKey($element, $elements);
			$this->assertTrue($elements[ $element ]);
		}
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::getAvailableFieldsets()
	 */
	public function testGetAvailableFieldsets(): void {
		$fieldsets = $this->newsletterContentTemplatesTable->getAvailableFieldsets();

		$this->assertIsArray($fieldsets);
		$this->assertCount(6, $fieldsets);
		$this->assertContains('presentation', $fieldsets);
		$this->assertContains('conditions', $fieldsets);
		$this->assertContains('general', $fieldsets);
		$this->assertContains('content', $fieldsets);
		$this->assertContains('media', $fieldsets);
		$this->assertContains('attributes', $fieldsets);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::getAssignedNewsletterContentAttributes()
	 */
	public function testGetAssignedNewsletterContentAttributes(): void {
		/** @var \Awyiss\Model\Entity\NewsletterContentTemplate $newsletterContentTemplate */
		$newsletterContentTemplate = $this->newsletterContentTemplatesTable->get(1);
		$newsletterContentTemplate->newsletterContentTemplateElements = [
			['id' => 1, 'identifier' => 'attributes.backgroundColor'],
			['id' => 2, 'identifier' => 'title'],
		];

		$assignedAttributes = $this->newsletterContentTemplatesTable->getAssignedNewsletterContentAttributes($newsletterContentTemplate);

		$this->assertIsArray($assignedAttributes);
		$this->assertSame(['backgroundColor'], $assignedAttributes);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::getAssignedNewsletterContentAttributes()
	 */
	public function testGetAssignedNewsletterContentAttributesWithMissingElements(): void {
		/** @var \Awyiss\Model\Entity\NewsletterContentTemplate $newsletterContentTemplate */
		$newsletterContentTemplate = $this->newsletterContentTemplatesTable->get(1);
		$this->assertEmpty($newsletterContentTemplate->newsletterContentTemplateElements);

		$assignedAttributes = $this->newsletterContentTemplatesTable->getAssignedNewsletterContentAttributes($newsletterContentTemplate);

		$this->assertNotEmpty($newsletterContentTemplate->newsletterContentTemplateElements);
		$this->assertIsArray($assignedAttributes);
		$this->assertSame(['backgroundColor'], $assignedAttributes);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::getAvailableNewsletterContentAttributes()
	 */
	public function testGetAvailableNewsletterContentAttributes(): void {
		$attributes = $this->newsletterContentTemplatesTable->getAvailableNewsletterContentAttributes();

		$this->assertIsArray($attributes);
		// Test that each attribute has the expected structure
		foreach ($attributes as $attribute) {
			$this->assertSame([
				'title',
				'label',
				'identifier',
				'active',
				'type',
				'inputType',
			], array_keys($attribute));
		}
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::getAvailableNewsletterContentAttributes()
	 */
	public function testGetAvailableNewsletterContentAttributesIncludeInactive(): void {
		$activeOnly = $this->newsletterContentTemplatesTable->getAvailableNewsletterContentAttributes();
		$withInactive = $this->newsletterContentTemplatesTable->getAvailableNewsletterContentAttributes(true);

		$this->assertIsArray($activeOnly);
		$this->assertIsArray($withInactive);

		$this->assertCount(1, $activeOnly);
		$this->assertCount(2, $withInactive);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::validationDefault()
	 */
	public function testValidationDefault(): void {
		$validator = new Validator();
		$result = $this->newsletterContentTemplatesTable->validationDefault($validator);

		$this->assertInstanceOf(Validator::class, $result);
		$this->assertSame('NewsletterContentTemplates', $result->getI18nDomain());

		// Test required fields
		$this->assertTrue($result->hasField('title'));
		$this->assertSame('create', $result->field('title')->isPresenceRequired());

		$this->assertTrue($result->hasField('fileName'));
		$this->assertSame('create', $result->field('fileName')->isPresenceRequired());

		// Test other fields
		$this->assertTrue($result->hasField('id'));
		$this->assertTrue($result->hasField('systemOrder'));
		$this->assertTrue($result->hasField('active'));
		$this->assertTrue($result->hasField('deleted'));
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::validationDefault()
	 */
	public function testEntityValidationSuccess(): void {
		$data = [
			'title' => 'Test Content Template',
			'fileName' => 'test_template',
			'systemOrder' => 1,
			'active' => true,
			'deleted' => false,
		];

		$entity = $this->newsletterContentTemplatesTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertEmpty($errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::validationDefault()
	 */
	public function testEntityValidationMissingRequired(): void {
		$data = [
			'systemOrder' => 1,
		];

		$entity = $this->newsletterContentTemplatesTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('title', $errors);
		$this->assertArrayHasKey('fileName', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::validationDefault()
	 */
	public function testEntityValidationInvalidTypes(): void {
		$data = [
			'id' => 'not_an_integer',
			'title' => true,
			'fileName' => true,
			'systemOrder' => 'not_an_integer',
			'active' => 'not_a_boolean',
			'deleted' => 'not_a_boolean',
		];

		$entity = $this->newsletterContentTemplatesTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('id', $errors);
		$this->assertArrayHasKey('title', $errors);
		$this->assertArrayHasKey('fileName', $errors);
		$this->assertArrayHasKey('systemOrder', $errors);
		$this->assertArrayHasKey('active', $errors);
		$this->assertArrayHasKey('deleted', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::validationDefault()
	 */
	public function testEntityValidationFieldLength(): void {
		$data = [
			'id' => 123456789123, // exceeds 11 char limit
			'title' => str_repeat('a', 101), // exceeds 100 char limit
			'fileName' => str_repeat('b', 101), // exceeds 100 char limit
		];

		$entity = $this->newsletterContentTemplatesTable->newEntity($data, ['guard' => false]);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('id', $errors);
		$this->assertArrayHasKey('title', $errors);
		$this->assertArrayHasKey('fileName', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::validationDefault()
	 */
	public function testEntityValidationNotBlank(): void {
		$data = [
			'title' => '   ', // only whitespace
			'fileName' => '   ', // only whitespace
		];

		$entity = $this->newsletterContentTemplatesTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('title', $errors);
		$this->assertArrayHasKey('fileName', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::validationDefault()
	 */
	public function testEntityValidationNotEmptyString(): void {
		$data = [
			'title' => '',
			'fileName' => '',
		];

		$entity = $this->newsletterContentTemplatesTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('title', $errors);
		$this->assertArrayHasKey('fileName', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::validationDefault()
	 */
	public function testEntityValidationFileNameAscii(): void {
		$data = [
			'title' => 'Test Template',
			'fileName' => 'tëst_fîlé_nämé', // non-ASCII characters
		];

		$entity = $this->newsletterContentTemplatesTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('fileName', $errors);
		$this->assertArrayHasKey('ascii', $errors['fileName']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::buildRules()
	 */
	public function testBuildRulesFileNameUniqueValid(): void {
		$data = [
			'title' => 'Test Template',
			'fileName' => 'unique_newsletter_template',
			'newsletterContentTemplateElements' => [
				['identifier' => 'active'],
				['identifier' => 'newsletterContentTemplateId'],
				['identifier' => 'languageShortcode'],
				['identifier' => 'pageId'],
				['identifier' => 'contentAreaId'],
				['identifier' => 'systemOrder'],
			],
		];

		$entity = $this->newsletterContentTemplatesTable->newEntity($data);
		$result = $this->newsletterContentTemplatesTable->checkRules($entity);

		$this->assertTrue($result);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::buildRules()
	 */
	public function testBuildRulesFileNameUniqueInvalid(): void {
		$data = [
			'title' => 'Test Template',
			'fileName' => 'standard', // This fileName already exists in fixtures
		];

		$entity = $this->newsletterContentTemplatesTable->newEntity($data);
		$result = $this->newsletterContentTemplatesTable->checkRules($entity);

		$this->assertFalse($result);

		$errors = $entity->getErrors();
		$this->assertArrayHasKey('fileName', $errors);
		$this->assertArrayHasKey('fileNameUnique', $errors['fileName']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::buildRules()
	 */
	public function testBuildRulesValidNewsletterContentElementsValid(): void {
		$data = [
			'title' => 'Test Template',
			'fileName' => 'test_valid_newsletter_elements',
			'newsletterContentTemplateElements' => [
				[
					'identifier' => 'active',
				],
				[
					'identifier' => 'newsletterContentTemplateId',
				],
				[
					'identifier' => 'languageShortcode',
				],
				[
					'identifier' => 'pageId',
				],
				[
					'identifier' => 'contentAreaId',
				],
				[
					'identifier' => 'systemOrder',
				],
				[
					'identifier' => 'title',
				],
				[
					'identifier' => 'text',
				],
				[
					'identifier' => 'attributes.backgroundColor',
				],
			],
		];

		$entity = $this->newsletterContentTemplatesTable->newEntity($data);
		$result = $this->newsletterContentTemplatesTable->checkRules($entity);

		$this->assertTrue($result);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::buildRules()
	 */
	public function testBuildRulesValidNewsletterContentElementsInvalidElement(): void {
		$data = [
			'title' => 'Test Template',
			'fileName' => 'test_invalid_newsletter_elements',
			'newsletterContentTemplateElements' => [
				[
					'identifier' => 'title',
				],
				[
					'identifier' => 'nonExistingElement',
				],
			],
		];

		$entity = $this->newsletterContentTemplatesTable->newEntity($data);
		$result = $this->newsletterContentTemplatesTable->checkRules($entity);

		$this->assertFalse($result);

		$errors = $entity->getErrors();
		$this->assertArrayHasKey('newsletterContentTemplateElements', $errors);
		$this->assertArrayHasKey('validNewsletterContentElements', $errors['newsletterContentTemplateElements']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::buildRules()
	 */
	public function testBuildRulesValidNewsletterContentElementsInvalidAttribute(): void {
		$data = [
			'title' => 'Test Template',
			'fileName' => 'test_invalid_newsletter_attribute',
			'newsletterContentTemplateElements' => [
				[
					'identifier' => 'title',
				],
				[
					'identifier' => 'attributes.non_existing_attribute',
				],
			],
		];

		$entity = $this->newsletterContentTemplatesTable->newEntity($data);
		$result = $this->newsletterContentTemplatesTable->checkRules($entity);

		$this->assertFalse($result);

		$errors = $entity->getErrors();
		$this->assertArrayHasKey('newsletterContentTemplateElements', $errors);
		$this->assertArrayHasKey('validNewsletterContentElements', $errors['newsletterContentTemplateElements']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::buildRules()
	 */
	public function testBuildDeleteRulesNoLinkedNewsletterContentsValid(): void {
		$data = [
			'title' => 'Test Template',
			'fileName' => 'test_no_newsletter_contents',
		];

		$entity = $this->newsletterContentTemplatesTable->newEntity($data);
		$entity->set('id', 9999);
		$entity->setNew(false);

		$result = $this->newsletterContentTemplatesTable->checkRules($entity, RulesChecker::DELETE);
		$this->assertTrue($result);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::buildRules()
	 */
	public function testBuildDeleteRulesNoLinkedNewsletterContentsInvalid(): void {
		$newsletterContentTemplate = $this->newsletterContentTemplatesTable->get(1); // Newsletter template that has linked contents

		$result = $this->newsletterContentTemplatesTable->checkRules($newsletterContentTemplate, RulesChecker::DELETE);
		$this->assertFalse($result);

		$errors = $newsletterContentTemplate->getErrors();
		$this->assertArrayHasKey('_general', $errors);
		$this->assertArrayHasKey('noLinkedNewsletterContents', $errors['_general']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::newDefaultEntity()
	 */
	public function testNewDefaultEntity(): void {
		$entity = $this->newsletterContentTemplatesTable->newDefaultEntity();

		$this->assertInstanceOf(NewsletterContentTemplate::class, $entity);
		$this->assertTrue($entity->isNew());

		// Check default values
		$this->assertNull($entity->title);
		$this->assertNull($entity->fileName);
		$this->assertTrue($entity->active);
		$this->assertFalse($entity->deleted);
		$this->assertSame(0, $entity->systemOrder);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::newDefaultEntity()
	 */
	public function testNewDefaultEntityWithData(): void {
		$additionalData = [
			'title' => 'Custom Content Template',
			'fileName' => 'custom_template',
			'active' => false,
			'systemOrder' => 5,
		];

		$entity = $this->newsletterContentTemplatesTable->newDefaultEntity($additionalData);

		$this->assertInstanceOf(NewsletterContentTemplate::class, $entity);
		$this->assertTrue($entity->isNew());

		// Check custom values
		$this->assertSame('Custom Content Template', $entity->title);
		$this->assertSame('custom_template', $entity->fileName);
		$this->assertFalse($entity->active);
		$this->assertSame(5, $entity->systemOrder);

		// Check that defaults are preserved
		$this->assertFalse($entity->deleted);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::$systemOrder
	 */
	public function testSystemOrderBehavior(): void {
		$this->assertTrue($this->newsletterContentTemplatesTable->hasBehavior('SystemOrder'));

		$config = $this->newsletterContentTemplatesTable->getBehavior('SystemOrder')->getConfig();

		$this->assertTrue($config['enabled']);
		$this->assertSame([], $config['relatedColumns']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentTemplatesTable::$translate
	 */
	public function testTranslateBehavior(): void {
		$this->assertTrue($this->newsletterContentTemplatesTable->hasBehavior('Translate'));

		$config = $this->newsletterContentTemplatesTable->getBehavior('Translate')->getConfig();

		$this->assertNull($config['realm'] ?? null);

		$this->assertIsArray($config['fields']);
		$this->assertSame(['title'], $config['fields']);
	}
}
