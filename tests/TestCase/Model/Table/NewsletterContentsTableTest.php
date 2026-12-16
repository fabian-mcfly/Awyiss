<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Model\Table;


use Awyiss\Middleware\DesignMiddleware;
use Awyiss\Model\Entity\NewsletterContent;
use Awyiss\Model\Table\NewsletterContentsTable;
use Awyiss\ORM\Association\BelongsTo;
use Awyiss\ORM\Association\HasMany;
use Awyiss\ORM\Association\HasOne;
use Awyiss\Routing\Router;
use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Utility\Content\ColumnSystem\TableColumn;
use Awyiss\Utility\Content\ColumnSystem\TableColumnSystem;
use Awyiss\Validation\Validator;
use Cake\Datasource\FactoryLocator;
use PHPUnit\Framework\Attributes\DataProvider;


/**
 * NewsletterContentsTable Test Case
 *
 * @see \Awyiss\Model\Table\NewsletterContentsTable
 */
class NewsletterContentsTableTest extends TestCase {
	/**
	 * @var \Awyiss\Model\Table\NewsletterContentsTable
	 */
	protected NewsletterContentsTable $newsletterContentsTable;


	/**
	 * @inheritDoc
	 */
	protected function setUp(): void {
		parent::setUp();

		/** @noinspection PhpFieldAssignmentTypeMismatchInspection */
		$this->newsletterContentsTable = FactoryLocator::get('Table')->get('NewsletterContents');
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::TABLE
	 */
	public function testTableConstant(): void {
		$this->assertEquals('newsletter_contents', $this->newsletterContentsTable::TABLE);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::initializeAssociations()
	 */
	public function testInitializeAssociations(): void {
		$this->assertCount(10, $this->newsletterContentsTable->associations()->keys());

		$this->assertTrue($this->newsletterContentsTable->hasAssociation('AttributesNewsletterContents'));
		$attributesAssociation = $this->newsletterContentsTable->getAssociation('AttributesNewsletterContents');
		$this->assertInstanceOf(HasOne::class, $attributesAssociation);
		$this->assertTrue($attributesAssociation->getCascadeCallbacks());
		$this->assertTrue($attributesAssociation->getDependent());

		$this->assertTrue($this->newsletterContentsTable->hasAssociation('ContentAreas'));
		$contentAreasAssociation = $this->newsletterContentsTable->getAssociation('ContentAreas');
		$this->assertInstanceOf(BelongsTo::class, $contentAreasAssociation);
		$this->assertSame('INNER', $contentAreasAssociation->getJoinType());
		$this->assertFalse($contentAreasAssociation->getCascadeCallbacks());
		$this->assertFalse($contentAreasAssociation->getDependent());

		$this->assertTrue($this->newsletterContentsTable->hasAssociation('NewsletterContentTemplates'));
		$templatesAssociation = $this->newsletterContentsTable->getAssociation('NewsletterContentTemplates');
		$this->assertInstanceOf(BelongsTo::class, $templatesAssociation);
		$this->assertFalse($templatesAssociation->getCascadeCallbacks());
		$this->assertFalse($templatesAssociation->getDependent());

		$this->assertTrue($this->newsletterContentsTable->hasAssociation('Newsletters'));
		$newslettersAssociation = $this->newsletterContentsTable->getAssociation('Newsletters');
		$this->assertInstanceOf(BelongsTo::class, $newslettersAssociation);
		$this->assertSame('pageId', $newslettersAssociation->getForeignKey());
		$this->assertFalse($newslettersAssociation->getCascadeCallbacks());
		$this->assertFalse($newslettersAssociation->getDependent());

		$this->assertTrue($this->newsletterContentsTable->hasAssociation('ParentNewsletterContents'));
		$parentAssociation = $this->newsletterContentsTable->getAssociation('ParentNewsletterContents');
		$this->assertInstanceOf(BelongsTo::class, $parentAssociation);
		$this->assertFalse($parentAssociation->getCascadeCallbacks());
		$this->assertFalse($parentAssociation->getDependent());

		$this->assertTrue($this->newsletterContentsTable->hasAssociation('ChildNewsletterContents'));
		$childAssociation = $this->newsletterContentsTable->getAssociation('ChildNewsletterContents');
		$this->assertInstanceOf(HasMany::class, $childAssociation);
		$this->assertTrue($childAssociation->getCascadeCallbacks());
		$this->assertTrue($childAssociation->getDependent());

		// 'MediaAssignments' must also exist
		$this->assertTrue($this->newsletterContentsTable->hasAssociation('MediaAssignments'));
		$mediaAssignmentsAssociation = $this->newsletterContentsTable->getAssociation('MediaAssignments');
		$this->assertInstanceOf(HasMany::class, $mediaAssignmentsAssociation);
		$this->assertTrue($mediaAssignmentsAssociation->getCascadeCallbacks());
		$this->assertTrue($mediaAssignmentsAssociation->getDependent());

		// 'CreatedByUser' must also exist
		$this->assertTrue($this->newsletterContentsTable->hasAssociation('CreatedByUser'));
		$createdByUserAssociation = $this->newsletterContentsTable->getAssociation('CreatedByUser');
		$this->assertInstanceOf(BelongsTo::class, $createdByUserAssociation);
		$this->assertFalse($createdByUserAssociation->getCascadeCallbacks());
		$this->assertFalse($createdByUserAssociation->getDependent());

		// 'ChangedByUser' must also exist
		$this->assertTrue($this->newsletterContentsTable->hasAssociation('ChangedByUser'));
		$changedByUserAssociation = $this->newsletterContentsTable->getAssociation('ChangedByUser');
		$this->assertInstanceOf(BelongsTo::class, $changedByUserAssociation);
		$this->assertFalse($changedByUserAssociation->getCascadeCallbacks());
		$this->assertFalse($changedByUserAssociation->getDependent());

		// 'DeletedByUser' must also exist
		$this->assertTrue($this->newsletterContentsTable->hasAssociation('DeletedByUser'));
		$deletedByUserAssociation = $this->newsletterContentsTable->getAssociation('DeletedByUser');
		$this->assertInstanceOf(BelongsTo::class, $deletedByUserAssociation);
		$this->assertFalse($deletedByUserAssociation->getCascadeCallbacks());
		$this->assertFalse($deletedByUserAssociation->getDependent());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::getColumnSystemClass()
	 */
	public function testGetColumnSystemClass(): void {
		$this->assertSame(TableColumnSystem::class, $this->newsletterContentsTable->getColumnSystemClass());
		$this->assertTrue(class_exists($this->newsletterContentsTable->getColumnSystemClass()));
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::getColumnWidths()
	 */
	public function testGetColumnWidths(): void {
		$columnWidths = $this->newsletterContentsTable->getColumnWidths();

		$this->assertIsArray($columnWidths);
		$this->assertSame(['1/1', '1/4', '1/3', '1/2', '2/3', '3/4'], array_keys($columnWidths));

		foreach ($columnWidths as $key => $value) {
			$this->assertIsString($key);
			$this->assertInstanceOf(TableColumn::class, $value);
		}
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::getColumnIndents()
	 */
	public function testGetColumnIndents(): void {
		$columnIndents = $this->newsletterContentsTable->getColumnIndents();

		$this->assertIsArray($columnIndents);
		$this->assertSame(['1/4', '1/3', '1/2', '2/3', '3/4'], array_keys($columnIndents));

		foreach ($columnIndents as $key => $value) {
			$this->assertIsString($key);
			$this->assertInstanceOf(TableColumn::class, $value);
		}
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::validationDefault()
	 */
	public function testValidationDefault(): void {
		$validator = new Validator();
		$result = $this->newsletterContentsTable->validationDefault($validator);

		$this->assertInstanceOf(Validator::class, $result);
		$this->assertSame('NewsletterContents', $result->getI18nDomain());

		foreach (['pageId', 'contentAreaId', 'newsletterContentTemplateId'] as $field) {
			$this->assertTrue($result->hasField($field));
			$this->assertSame('create', $result->field($field)->isPresenceRequired());
		}

		// Test other fields
		$this->assertTrue($result->hasField('id'));
		$this->assertTrue($result->hasField('parentId'));
		$this->assertTrue($result->hasField('title'));
		$this->assertTrue($result->hasField('subtitle'));
		$this->assertTrue($result->hasField('text'));
		$this->assertTrue($result->hasField('link'));
		$this->assertTrue($result->hasField('columnWidth'));
		$this->assertTrue($result->hasField('columnIndent'));
		$this->assertTrue($result->hasField('columnLast'));
		$this->assertTrue($result->hasField('cssClass'));
		$this->assertTrue($result->hasField('css'));
		$this->assertTrue($result->hasField('systemOrder'));
		$this->assertTrue($result->hasField('active'));
		$this->assertTrue($result->hasField('deleted'));
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::validationDefault()
	 */
	public function testEntityValidationSuccess(): void {
		$data = [
			'pageId' => 60,
			'contentAreaId' => 1,
			'newsletterContentTemplateId' => 1,
			'title' => 'Test Content',
			'subtitle' => 'Test Subtitle',
			'text' => 'Test text content',
			'link' => 'https://example.com',
			'columnWidth' => '1/1',
			'systemOrder' => 1,
			'active' => true,
			'deleted' => false,
		];

		$entity = $this->newsletterContentsTable->newEntity($data);
		$this->assertEmpty($entity->getErrors(), 'Valid data should not produce validation errors');
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::validationDefault()
	 */
	public function testEntityValidationMissingRequired(): void {
		$entity = $this->newsletterContentsTable->newEntity(['title' => 'Test Content']);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('pageId', $errors);
		$this->assertArrayHasKey('contentAreaId', $errors);
		$this->assertArrayHasKey('newsletterContentTemplateId', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::validationDefault()
	 */
	public function testEntityValidationInvalidTypes(): void {
		$data = [
			'id' => 'not_an_integer',
			'pageId' => 'not_an_integer',
			'parentId' => 'not_an_integer',
			'title' => true,
			'titleTag' => true,
			'subtitle' => true,
			'subtitleTag' => true,
			'text' => true,
			'link' => true,
			'contentAreaId' => 'not_an_integer',
			'newsletterContentTemplateId' => 'not_an_integer',
			'columnLast' => 'not_a_boolean',
			'cssClass' => true,
			'css' => true,
			'systemOrder' => 'not_an_integer',
			'active' => 'not_a_boolean',
			'deleted' => 'not_a_boolean',
		];

		$entity = $this->newsletterContentsTable->newEntity($data);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('id', $errors);
		$this->assertArrayHasKey('pageId', $errors);
		$this->assertArrayHasKey('parentId', $errors);
		$this->assertArrayHasKey('title', $errors);
		$this->assertArrayHasKey('subtitle', $errors);
		$this->assertArrayHasKey('text', $errors);
		$this->assertArrayHasKey('link', $errors);
		$this->assertArrayHasKey('contentAreaId', $errors);
		$this->assertArrayHasKey('newsletterContentTemplateId', $errors);
		$this->assertArrayHasKey('columnLast', $errors);
		$this->assertArrayHasKey('cssClass', $errors);
		$this->assertArrayHasKey('css', $errors);
		$this->assertArrayHasKey('systemOrder', $errors);
		$this->assertArrayHasKey('active', $errors);
		$this->assertArrayHasKey('deleted', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::validationDefault()
	 */
	public function testEntityValidationFieldLength(): void {
		$data = [
			'id' => 123456789123,
			'pageId' => 123456789123,
			'parentId' => 123456789123,
			'title' => str_repeat('a', 256),
			'titleTag' => 'abc',
			'subtitle' => str_repeat('b', 256),
			'subtitleTag' => 'abc',
			'text' => str_repeat('c', 65536),
			'link' => str_repeat('d', 256),
			'contentAreaId' => 123456789123,
			'newsletterContentTemplateId' => 123456789123,
			'cssClass' => str_repeat('e', 256),
			'css' => str_repeat('f', 65536),
			'systemOrder' => 123456789123,
		];

		$entity = $this->newsletterContentsTable->newEntity($data, ['guard' => false]);
		$errors = $entity->getErrors();

		$this->assertArrayHasKey('id', $errors);
		$this->assertArrayHasKey('pageId', $errors);
		$this->assertArrayHasKey('parentId', $errors);
		$this->assertArrayHasKey('title', $errors);
		$this->assertArrayHasKey('subtitle', $errors);
		$this->assertArrayHasKey('text', $errors);
		$this->assertArrayHasKey('link', $errors);
		$this->assertArrayHasKey('contentAreaId', $errors);
		$this->assertArrayHasKey('newsletterContentTemplateId', $errors);
		$this->assertArrayHasKey('cssClass', $errors);
		$this->assertArrayHasKey('css', $errors);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::validationDefault()
	 */
	public function testEntityValidationColumnWidthInList(): void {
		$entity = $this->newsletterContentsTable->newEntity([
			'pageId' => 60,
			'contentAreaId' => 1,
			'newsletterContentTemplateId' => 1,
			'columnWidth' => '1/2',
		]);

		$this->assertArrayNotHasKey('columnWidth', $entity->getErrors());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::validationDefault()
	 */
	public function testEntityValidationColumnWidthNotInList(): void {
		$entity = $this->newsletterContentsTable->newEntity([
			'pageId' => 60,
			'contentAreaId' => 1,
			'newsletterContentTemplateId' => 1,
			'columnWidth' => 'invalid_column_width',
		]);

		$this->assertArrayHasKey('columnWidth', $entity->getErrors());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::validationDefault()
	 */
	public function testEntityValidationColumnIndentInList(): void {
		$entity = $this->newsletterContentsTable->newEntity([
			'pageId' => 60,
			'contentAreaId' => 1,
			'newsletterContentTemplateId' => 1,
			'columnIndent' => '1/4',
		]);

		$this->assertArrayNotHasKey('columnIndent', $entity->getErrors());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::validationDefault()
	 */
	public function testEntityValidationColumnIndentNotInList(): void {
		$entity = $this->newsletterContentsTable->newEntity([
			'pageId' => 60,
			'contentAreaId' => 1,
			'newsletterContentTemplateId' => 1,
			'columnIndent' => 'invalid_column_indent',
		]);

		$this->assertArrayHasKey('columnIndent', $entity->getErrors());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::buildRules()
	 */
	public function testBuildRulesValidContentArea(): void {
		$entity = $this->newsletterContentsTable->newEntity([
			'pageId' => 60,
			'contentAreaId' => 1,
			'newsletterContentTemplateId' => 1,
			'systemOrder' => 1,
		]);

		$this->assertTrue($this->newsletterContentsTable->checkRules($entity));
	}


	/**
	 * @return array<string, array{css: string|null, variables: array<string, string>, isValid: bool}>
	 */
	public static function cssRuleProvider(): array {
		return [
			'null' => ['css' => null, 'variables' => [], 'isValid' => true],
			'empty' => ['css' => '', 'variables' => [], 'isValid' => true],
			'declarations' => ['css' => 'background-color: #ff0000; color: #ffffff;', 'variables' => [], 'isValid' => true],
			'nested rule' => ['css' => 'color: #ff0000; a { color: #00ff00; }', 'variables' => [], 'isValid' => true],
			'known variable' => ['css' => 'color: $primaryColor;', 'variables' => ['primaryColor' => '#ff0000'], 'isValid' => true],
			'unknown variable' => ['css' => 'color: $unknownVariable;', 'variables' => [], 'isValid' => false],
			'unclosed brace' => ['css' => 'color: #ff0000; a { color: #00ff00;', 'variables' => [], 'isValid' => false],
			'import' => ['css' => '@import "some-file.css"; color: #ff0000;', 'variables' => [], 'isValid' => false],
		];
	}


	/**
	 * @param string|null $css
	 * @param array<string, string> $variables
	 * @param bool $isValid
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::buildRules()
	 * @throws \PHPUnit\Framework\MockObject\Exception
	 */
	#[DataProvider('cssRuleProvider')]
	public function testBuildRulesCss(?string $css, array $variables, bool $isValid): void {
		$designMiddleware = $this->createStub(DesignMiddleware::class);
		$designMiddleware->method('getDesignVariables')->willReturn($variables);
		Router::setRequest(Router::getRequest()->withAttribute('design', $designMiddleware));

		$entity = $this->newsletterContentsTable->newEntity([
			'pageId' => 60,
			'contentAreaId' => 1,
			'newsletterContentTemplateId' => 1,
			'systemOrder' => 1,
			'css' => $css,
		]);

		$this->assertSame($isValid, $this->newsletterContentsTable->checkRules($entity));
		$this->assertSame(!$isValid, isset($entity->getErrors()['css']['validCss']));
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::buildRules()
	 */
	public function testBuildRulesInvalidPageId(): void {
		$entity = $this->newsletterContentsTable->newEntity([
			'pageId' => 99999,
			'contentAreaId' => 1,
			'newsletterContentTemplateId' => 1,
			'systemOrder' => 1,
		]);

		$this->assertFalse($this->newsletterContentsTable->checkRules($entity));
		$errors = $entity->getErrors();
		$this->assertArrayHasKey('validPageId', $errors['pageId']);
		$this->assertEquals('NewsletterContents::error_valid_page_id', $errors['pageId']['validPageId']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::buildRules()
	 */
	public function testBuildRulesInvalidNewsletterContentTemplateId(): void {
		$entity = $this->newsletterContentsTable->newEntity([
			'pageId' => 60,
			'contentAreaId' => 1,
			'newsletterContentTemplateId' => 99999,
			'systemOrder' => 1,
		]);

		$this->assertFalse($this->newsletterContentsTable->checkRules($entity));
		$errors = $entity->getErrors();
		$this->assertArrayHasKey('validNewsletterContentTemplateId', $errors['newsletterContentTemplateId']);
		$this->assertEquals(
			'NewsletterContents::error_valid_content_template_id',
			$errors['newsletterContentTemplateId']['validNewsletterContentTemplateId']
		);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::buildRules()
	 */
	public function testBuildRulesInvalidContentAreaId(): void {
		$entity = $this->newsletterContentsTable->newEntity([
			'pageId' => 60,
			'contentAreaId' => 2,
			'newsletterContentTemplateId' => 1,
			'systemOrder' => 1,
		]);

		$this->assertFalse($this->newsletterContentsTable->checkRules($entity));
		$errors = $entity->getErrors();
		$this->assertArrayHasKey('validContentAreaId', $errors['contentAreaId']);
		$this->assertEquals('NewsletterContents::error_valid_content_area_id', $errors['contentAreaId']['validContentAreaId']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::buildRules()
	 */
	public function testBuildRulesValidWidthIndentCombination(): void {
		$entity = $this->newsletterContentsTable->newEntity([
			'pageId' => 60,
			'contentAreaId' => 1,
			'newsletterContentTemplateId' => 1,
			'columnWidth' => '3/4',
			'columnIndent' => '1/4',
			'systemOrder' => 1,
		]);

		$this->assertTrue($this->newsletterContentsTable->checkRules($entity));
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::buildRules()
	 */
	public function testBuildRulesInvalidWidthIndentCombination(): void {
		$entity = $this->newsletterContentsTable->newEntity([
			'pageId' => 60,
			'contentAreaId' => 1,
			'newsletterContentTemplateId' => 1,
			'columnWidth' => '3/4',
			'columnIndent' => '1/2',
			'systemOrder' => 1,
		]);

		$this->assertFalse($this->newsletterContentsTable->checkRules($entity));
		$errors = $entity->getErrors();
		$this->assertArrayHasKey('validWidthIndentCombination', $errors['_general']);
		$this->assertEquals('NewsletterContents::error_valid_width_indent_combination', $errors['_general']['validWidthIndentCombination']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::newDefaultEntity()
	 */
	public function testNewDefaultEntity(): void {
		$entity = $this->newsletterContentsTable->newDefaultEntity();

		$this->assertInstanceOf(NewsletterContent::class, $entity);
		$this->assertTrue($entity->isNew());
		$this->assertNull($entity->pageId);
		$this->assertNull($entity->parentId);
		$this->assertNull($entity->title);
		$this->assertNull($entity->subtitle);
		$this->assertNull($entity->text);
		$this->assertNull($entity->link);
		$this->assertSame('1/1', $entity->columnWidth);
		$this->assertNull($entity->columnIndent);
		$this->assertFalse($entity->columnLast);
		$this->assertNull($entity->cssClass);
		$this->assertTrue($entity->active);
		$this->assertFalse($entity->deleted);
		$this->assertSame(0, $entity->systemOrder);
		$this->assertNull($entity->contentAreaId);
		$this->assertNull($entity->newsletterContentTemplateId);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::newDefaultEntity()
	 */
	public function testNewDefaultEntityWithData(): void {
		$entity = $this->newsletterContentsTable->newDefaultEntity([
			'active' => false,
			'pageId' => 60,
			'contentAreaId' => 1,
			'newsletterContentTemplateId' => 1,
			'title' => 'Custom Content',
			'subtitle' => 'Custom Subtitle',
			'text' => 'Custom text',
			'link' => 'https://custom.com',
			'systemOrder' => 5,
		]);

		$this->assertInstanceOf(NewsletterContent::class, $entity);
		$this->assertTrue($entity->isNew());
		$this->assertFalse($entity->active);
		$this->assertSame(5, $entity->systemOrder);
		$this->assertSame(60, $entity->pageId);
		$this->assertSame(1, $entity->contentAreaId);
		$this->assertSame(1, $entity->newsletterContentTemplateId);
		$this->assertSame('Custom Content', $entity->title);
		$this->assertSame('Custom Subtitle', $entity->subtitle);
		$this->assertSame('Custom text', $entity->text);
		$this->assertSame('https://custom.com', $entity->link);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::disableCascadeCallbacks()
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::enableCascadeCallbacks()
	 */
	public function testCascadeCallbacksToggle(): void {
		$this->newsletterContentsTable->disableCascadeCallbacks();
		$childAssociation = $this->newsletterContentsTable->getAssociation('ChildNewsletterContents');
		$this->assertFalse($childAssociation->getDependent());
		$this->assertFalse($childAssociation->getCascadeCallbacks());

		$this->newsletterContentsTable->enableCascadeCallbacks();
		$this->assertTrue($childAssociation->getDependent());
		$this->assertTrue($childAssociation->getCascadeCallbacks());
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::$categories
	 */
	public function testCategoriesBehavior(): void {
		$this->assertTrue($this->newsletterContentsTable->hasBehavior('Categories'));
		$config = $this->newsletterContentsTable->getBehavior('Categories')->getConfig();

		$this->assertFalse($config['allowAggregation']);
		$this->assertTrue($config['enabled']);
		$this->assertSame('pageId', $config['field']);
		$this->assertSame('page', $config['identifier']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::$nest
	 */
	public function testNestBehavior(): void {
		$this->assertTrue($this->newsletterContentsTable->hasBehavior('Nest'));
		$config = $this->newsletterContentsTable->getBehavior('Nest')->getConfig();

		$this->assertTrue($config['enabled']);
		$this->assertSame(['pageId', 'contentAreaId'], $config['relatedColumns']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::$search
	 */
	public function testSearchBehavior(): void {
		$this->assertTrue($this->newsletterContentsTable->hasBehavior('Search'));
		$config = $this->newsletterContentsTable->getBehavior('Search')->getConfig();

		$this->assertSame(['pageId'], $config['blocklistedColumns']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::$systemOrder
	 */
	public function testSystemOrderBehavior(): void {
		$this->assertTrue($this->newsletterContentsTable->hasBehavior('SystemOrder'));
		$config = $this->newsletterContentsTable->getBehavior('SystemOrder')->getConfig();

		$this->assertSame(['pageId', 'contentAreaId', 'parentId'], $config['relatedColumns']);
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\Model\Table\NewsletterContentsTable::getPossibleFieldValues()
	 */
	public function testGetPossibleFieldValuesNewsletterContentTemplateId(): void {
		$result = $this->newsletterContentsTable->getPossibleFieldValues('newsletterContentTemplateId');

		$this->assertSame([1 => 'Standard'], $result);
	}
}
