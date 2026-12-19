<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\View\Cell\Frontend;


use Awyiss\Awyiss;
use Awyiss\Middleware\LocaleMiddleware;
use Awyiss\Model\Entity\Content;
use Awyiss\Model\Entity\NewsletterContent;
use Awyiss\Model\Entity\Page;
use Awyiss\Routing\Router;
use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Utility\Media\ResizedImageManager;
use Awyiss\View\Cell\Frontend\NewsletterContentsCell;
use Awyiss\View\FrontendView;
use Cake\Collection\CollectionInterface;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\View\CellTrait;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;


/**
 * Test case for the newsletter contents cell
 *
 * Page 60 holds the newsletter contents 1 to 4: content 1 has an inline image and a media assignment,
 * content 2 is the parent of content 3, which is the parent of content 4. Content 4 uses its own template.
 *
 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell
 */
class NewsletterContentsCellTest extends TestCase {
	use CellTrait;
	use IntegrationTestTrait;


	/**
	 * @var \Awyiss\View\Cell\Frontend\NewsletterContentsCell
	 */
	protected NewsletterContentsCell $cell;
	/**
	 * @var \Cake\Http\Response
	 */
	protected Response $response;
	/**
	 * @var \Cake\Http\ServerRequest
	 */
	protected ServerRequest $request;
	/**
	 * @var \Awyiss\View\FrontendView
	 */
	protected FrontendView $view;


	/**
	 * @inheritDoc
	 * @throws \PHPUnit\Framework\MockObject\Exception
	 */
	public function setUp(): void {
		parent::setUp();

		$this->configApplication(Awyiss::class, []);

		Awyiss::setRealm(Awyiss::REALM_FRONTEND);
		LocaleMiddleware::setRealm(Awyiss::REALM_FRONTEND);
		Awyiss::loadConfiguration('xy', 'yx');

		$this->loadRoutes();

		$this->request = new ServerRequest([
			'url' => '/dummy',
			'params' => [
				'lang' => 'xy',
				'controller' => 'TheController',
				'action' => 'theAction',
				'_name' => 'Frontend',
				'prefix' => 'Frontend',
				'parts' => [],
				'pass' => [],
				'plugin' => null,
			],
		]);
		Router::setRequest($this->request);

		$this->response = $this->createStub(Response::class);

		$this->view = new FrontendView($this->request);
		$this->cell = $this->createCell();
		/** @noinspection PhpPossiblePolymorphicInvocationInspection */
		$this->view->helpers()->get('Asset')->clearAssets();

		ResizedImageManager::clear();
	}


	/**
	 * @inheritDoc
	 */
	public function tearDown(): void {
		ResizedImageManager::clear();

		parent::tearDown();
	}


	/**
	 * @return void
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::initCellOptions()
	 */
	public function testInitCellOptions(): void {
		$this->assertEquals([
			'columnWidth' => 100,
			'includeWrapper' => false,
			'viewVars' => [],
			'fullWidth' => null,
			'singleColumnBreakpoint' => null,
		], $this->cell->initCellOptions([]));
	}


	/**
	 * @return void
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::initCellOptions()
	 */
	public function testInitCellOptionsWithCustomOptions(): void {
		$this->assertEquals([
			'columnWidth' => 50,
			'includeWrapper' => true,
			'viewVars' => ['foo' => 'bar'],
			'fullWidth' => 600,
			'singleColumnBreakpoint' => 480,
		], $this->cell->initCellOptions([
			'columnWidth' => 50,
			'includeWrapper' => true,
			'viewVars' => ['foo' => 'bar'],
			'fullWidth' => 600,
			'singleColumnBreakpoint' => 480,
		]));
	}


	/**
	 * @return void
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::initCellOptions()
	 */
	public function testFindFullWidthIfNotSet(): void {
		$cell = $this
			->getMockBuilder(NewsletterContentsCell::class)
			->setConstructorArgs([$this->request, $this->response, null, ['action' => 'display', 'args' => ['view' => $this->view]]])
			->onlyMethods(['findFullWidth'])
			->getMock()
		;

		$cell->expects($this->once())->method('findFullWidth')->willReturn(600.00);

		$this->assertSame(600.00, $cell->initCellOptions([])['fullWidth']);
	}


	/**
	 * @return void
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::initCellOptions()
	 */
	public function testNotFindFullWidthIfSet(): void {
		$cell = $this
			->getMockBuilder(NewsletterContentsCell::class)
			->setConstructorArgs([$this->request, $this->response, null, ['action' => 'display', 'args' => ['view' => $this->view]]])
			->onlyMethods(['findFullWidth'])
			->getMock()
		;

		$cell->expects($this->never())->method('findFullWidth');

		$this->assertSame(640.00, $cell->initCellOptions(['fullWidth' => 640])['fullWidth']);
	}


	/**
	 * @return array<string, array{array, float|null}>
	 */
	public static function findFullWidthProvider(): array {
		$designSettings = ['pageWidth' => 1440, 'newsletterPageWidth' => 600];

		return [
			'nothing set' => [[], null],
			'view var wins' => [['fullWidth' => 1280, 'designSettings' => $designSettings, 'newsletterViewMode' => 'email'], 1280.00],
			'web view uses the page width' => [['designSettings' => $designSettings], 1440.00],
			'email view uses the newsletter page width' => [['designSettings' => $designSettings, 'newsletterViewMode' => 'email'], 600.00],
			'email view without newsletter page width' => [
				['designSettings' => ['pageWidth' => 1440], 'newsletterViewMode' => 'email'],
				1440.00,
			],
		];
	}


	/**
	 * @param array $viewVars
	 * @param float|null $expected
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::findFullWidth()
	 */
	#[DataProvider('findFullWidthProvider')]
	public function testFindFullWidth(array $viewVars, ?float $expected): void {
		$this->assertSame($expected, $this->callProtectedMethod($this->cell, 'findFullWidth', ['viewVars' => $viewVars]));
	}


	/**
	 * @return array<string, array{array, float|null}>
	 */
	public static function findSingleColumnBreakpointProvider(): array {
		$designSettings = ['singleColumnBreakpoint' => 768, 'newsletterSingleColumnBreakpoint' => 480];

		return [
			'nothing set' => [[], null],
			'view var wins' => [
				['singleColumnBreakpoint' => 1024, 'designSettings' => $designSettings, 'newsletterViewMode' => 'email'],
				1024.00,
			],
			'web view uses the breakpoint' => [['designSettings' => $designSettings], 768.00],
			'email view uses the newsletter breakpoint' => [['designSettings' => $designSettings, 'newsletterViewMode' => 'email'], 480.00],
			'email view without newsletter breakpoint' => [
				['designSettings' => ['singleColumnBreakpoint' => 768], 'newsletterViewMode' => 'email'],
				768.00,
			],
		];
	}


	/**
	 * @param array $viewVars
	 * @param float|null $expected
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::findSingleColumnBreakpoint()
	 */
	#[DataProvider('findSingleColumnBreakpointProvider')]
	public function testFindSingleColumnBreakpoint(array $viewVars, ?float $expected): void {
		$this->assertSame($expected, $this->callProtectedMethod($this->cell, 'findSingleColumnBreakpoint', ['viewVars' => $viewVars]));
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::fetchThreadedContents()
	 */
	public function testFetchThreadedContents(): void {
		$contents = $this->fetchContents();

		$this->assertInstanceOf(CollectionInterface::class, $contents);
		$this->assertSame([1, 2], $this->sortedIds($contents));

		$contents->each(function (NewsletterContent $content): void {
			$this->assertNull($content->parentId);
		});

		$nestedContents = $contents->listNested()->compile(false);
		$this->assertSame([1, 2, 3, 4], $this->sortedIds($nestedContents));

		$nestedContents->each(function (NewsletterContent $content): void {
			$this->assertSame('ContentArea', $content->contentArea->identifier);
			$this->assertSame(60, $content->pageId);
		});
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::fetchThreadedContents()
	 */
	public function testFetchThreadedContentsForUnknownContentArea(): void {
		$contents = $this->callProtectedMethod($this->cell, 'fetchThreadedContents', $this->getNewsletterPage(), 'UnknownArea');

		$this->assertCount(0, $contents);
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::fetchThreadedContents()
	 */
	public function testFetchThreadedContentsForNewsletterWithoutContents(): void {
		$contents = $this->callProtectedMethod($this->cell, 'fetchThreadedContents', $this->getNewsletterPage(62), 'ContentArea');

		$this->assertCount(0, $contents);
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::fetchThreadedContents()
	 */
	public function testFetchThreadedContentsWithInactiveContent(): void {
		$newsletterContentsTable = $this->fetchTable('NewsletterContents');
		$newsletterContentsTable->updateAll(['active' => false], ['id' => 3]);

		try {
			// Without the preview, the inactive content and its child are missing
			$contents = $this->fetchContents();
			$this->assertSame([1, 2], $this->sortedIds($contents->listNested()->compile(false)));

			$contents = $this->fetchContents(true);
			$this->assertSame([1, 2, 3, 4], $this->sortedIds($contents->listNested()->compile(false)));
		}
		finally {
			$newsletterContentsTable->updateAll(['active' => true], ['id' => 3]);
		}
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::getContentsQuery()
	 */
	public function testFetchThreadedContentsContainsMediaAssignments(): void {
		/** @var \Awyiss\Model\Entity\NewsletterContent $content */
		$content = $this->fetchContents()->firstMatch(['id' => 1]);

		$this->assertNotEmpty($content->mediaAssignments);
		$this->assertSame('standard', $content->newsletterContentTemplate->fileName);
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::cacheAssignedMediaItems()
	 */
	public function testCacheAssignedMediaItems(): void {
		$media = $this->callProtectedMethod($this->cell, 'cacheAssignedMediaItems', $this->fetchContents(), 'newsletterContents');

		$this->assertSame([4], array_column($media, 'id'));
		$this->assertArrayHasKey(4, ResizedImageManager::getMediaItems());
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::prepareEntities()
	 * @noinspection PhpUndefinedFieldInspection
	 */
	public function testPrepareEntitiesSetsLevelAndParents(): void {
		$contents = $this->fetchPreparedContents();

		$expected = [
			1 => [0, []],
			2 => [0, []],
			3 => [1, [2]],
			4 => [2, [2, 3]],
		];

		/** @var \Awyiss\Model\Entity\NewsletterContent $content */
		foreach ($contents->listNested() as $content) {
			$this->assertSame($expected[ $content->id ][0], $content->level, 'Level of content ' . $content->id);
			$this->assertSame(
				$expected[ $content->id ][1],
				array_column($content->parentNewsletterContents, 'id'),
				'Parents of content ' . $content->id
			);
		}
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::prepareEntities()
	 */
	public function testPrepareEntitiesSetsCssClasses(): void {
		$contents = $this->fetchPreparedContents();

		foreach ($contents->listNested() as $content) {
			$this->assertSame('NewsletterContentElement NewsletterTemplate-Standard TableColumn-100', $content->cssClass);
		}
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::prepareEntities()
	 */
	public function testPrepareEntitiesSetsCssClassesForInactiveAndIndentedContents(): void {
		$contents = $this->fetchContents();

		/** @var \Awyiss\Model\Entity\NewsletterContent $content */
		$content = $contents->firstMatch(['id' => 1]);
		$content->active = false;
		$content->columnWidth = '1/2';
		$content->columnIndent = '1/4';
		$content->cssClass = 'Custom';

		$this->callProtectedMethod($this->cell, 'prepareEntities', $contents);

		// The table column system renders indents as own cells, so the element has no indent class
		$this->assertSame(
			'NewsletterContentElement NewsletterTemplate-Standard TableColumn-50 Custom ' . FrontendView::getPreviewModeElementClass(),
			$content->cssClass
		);
	}


	/**
	 * @return array<string, array{float, array<int, float>}>
	 */
	public static function realColumnWidthProvider(): array {
		return [
			'full width' => [100.0, [1 => 100.0, 2 => 50.0, 3 => 25.0, 4 => 25.0]],
			'reduced width' => [80.0, [1 => 80.0, 2 => 40.0, 3 => 20.0, 4 => 20.0]],
		];
	}


	/**
	 * @param float $columnWidth
	 * @param array<int, float> $expected
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::prepareEntities()
	 */
	#[DataProvider('realColumnWidthProvider')]
	public function testPrepareEntitiesSetsRealColumnWidth(float $columnWidth, array $expected): void {
		$contents = $this->fetchContents();
		$this->setColumnWidths($contents, [2 => '1/2', 3 => '1/2']);

		$this->callProtectedMethod($this->cell, 'prepareEntities', $contents, $columnWidth);

		foreach ($contents->listNested() as $content) {
			$this->assertSame($expected[ $content->id ], $content->realColumnWidth, 'Real column width of content ' . $content->id);
		}
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::prepareEntities()
	 */
	public function testPrepareEntitiesSetsTemplate(): void {
		$contents = $this->fetchPreparedContents();

		foreach ($contents->listNested() as $content) {
			$expected = $content->id === 4 ? 'NewsletterContent4' : 'standard';

			$this->assertSame($expected, $content->newsletterContentTemplate->fileName, 'Template of content ' . $content->id);
		}
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::setViewVars()
	 */
	public function testSetViewVars(): void {
		$this->callProtectedMethod($this->cell, 'setViewVars', [
			'columnWidth' => 50,
			'includeWrapper' => false,
			'viewVars' => ['foo' => 'bar'],
			'fullWidth' => 600.00,
			'singleColumnBreakpoint' => 480.00,
		]);

		$vars = $this->view->getVars();

		$this->assertArrayNotHasKey('columnWidth', $vars);
		$this->assertArrayNotHasKey('includeWrapper', $vars);
		$this->assertArrayNotHasKey('viewVars', $vars);
		$this->assertSame('bar', $this->view->get('foo'));
		$this->assertEquals(600.00, $this->view->get('fullWidth'));
		$this->assertEquals(480.00, $this->view->get('singleColumnBreakpoint'));
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::buildContents()
	 */
	public function testBuildContents(): void {
		$output = $this->buildContents();

		$this->assertStringContainsString('<table role="presentation" class="ContentRow">', $output);
		$this->assertStringContainsString('id="NewsletterContent1"', $output);
		$this->assertStringContainsString('id="NewsletterContent2"', $output);
		$this->assertStringContainsString('id="NewsletterContent3"', $output);
		$this->assertStringContainsString('<p>Newsletter content with inline image</p>', $output);
		// Every content fills its row
		$this->assertStringNotContainsString('RowFiller', $output);
		$this->assertStringNotContainsString('ColumnSpacer', $output);
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::buildContents()
	 */
	public function testBuildContentsRendersChildrenInsideTheirParent(): void {
		$output = $this->buildContents();

		$parentPosition = strpos($output, 'id="NewsletterContent2"');
		$childPosition = strpos($output, 'id="NewsletterContent3"');
		$grandchildPosition = strpos($output, 'id="NewsletterContent4"');

		$this->assertNotFalse($parentPosition);
		$this->assertGreaterThan($parentPosition, $childPosition);
		$this->assertGreaterThan($childPosition, $grandchildPosition);
		$this->assertSame(2, substr_count($output, '<tr class="Children">'));
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::buildContents()
	 */
	public function testBuildContentsUsesContentSpecificTemplate(): void {
		$output = $this->buildContents();

		$this->assertStringContainsString(
			'<td class="NewsletterContentElement NewsletterTemplate-Standard TableColumn-100" id="NewsletterContent4">'
				. 'CustomNewsletterTemplate</td>',
			$output
		);
		// The content specific template sets a row class
		$this->assertStringContainsString('<table role="presentation" class="ContentRow FlexRow">', $output);
		$this->assertSame(1, substr_count($output, 'FlexRow'));
	}


	/**
	 * Column widths of the first level contents 1 and 2 with the expected number of rows, spacers and fillers.
	 * The order of both contents does not change the expectations.
	 *
	 * @return array<string, array{array<int, string>, array<int, string|null>, array<int, bool>, int, int}>
	 */
	public static function rowProvider(): array {
		return [
			'complete row' => [[1 => '1/2', 2 => '1/2'], [], [], 1, 0],
			'incomplete row' => [[1 => '1/4', 2 => '1/4'], [], [], 1, 1],
			'overflowing row' => [[1 => '3/4', 2 => '1/2'], [], [], 0, 2],
			'indented content completes the row' => [[1 => '1/2', 2 => '1/4'], [1 => '1/4'], [], 1, 0],
			'last column ends the row' => [[1 => '1/4', 2 => '1/4'], [], [1 => true, 2 => true], 0, 2],
		];
	}


	/**
	 * @param array<int, string> $widths
	 * @param array<int, string|null> $indents
	 * @param array<int, bool> $columnLast
	 * @param int $expectedSpacers
	 * @param int $expectedFillers
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::buildContents()
	 */
	#[DataProvider('rowProvider')]
	public function testBuildContentsRows(
		array $widths,
		array $indents,
		array $columnLast,
		int $expectedSpacers,
		int $expectedFillers
	): void {
		$output = $this->buildContents(function (CollectionInterface $contents) use ($widths, $indents, $columnLast): void {
			$this->setColumnWidths($contents, $widths);

			foreach ($contents as $content) {
				$content->columnIndent = $indents[ $content->id ] ?? null;
				$content->columnLast = $columnLast[ $content->id ] ?? false;
			}
		});

		$this->assertSame($expectedSpacers, substr_count($output, '<td class="ColumnSpacer"></td>'));
		$this->assertSame($expectedFillers, substr_count($output, 'class="RowFiller"'));
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::renderElement()
	 */
	public function testBuildContentsRendersIndentAsCell(): void {
		$output = $this->buildContents(function (CollectionInterface $contents): void {
			$this->setColumnWidths($contents, [1 => '1/2', 2 => '1/4']);
			$contents->firstMatch(['id' => 1])->columnIndent = '1/4';
		});

		$this->assertSame(1, substr_count($output, '<td class="TableColumnIndent-25"></td>'));
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::renderElement()
	 */
	public function testRenderElement(): void {
		$output = $this->renderElement(2);

		$this->assertStringContainsString('class="NewsletterContentElement NewsletterTemplate-Standard TableColumn-100"', $output);
		$this->assertStringContainsString('id="NewsletterContent2"', $output);
		// The first element of a row has no spacer
		$this->assertStringNotContainsString('ColumnSpacer', $output);
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::renderElement()
	 */
	public function testRenderElementAddsSpacerForFollowingElements(): void {
		$this->setViewVars();
		$contents = $this->fetchPreparedContents();

		$output = $this->callProtectedMethod($this->cell, 'renderElement', $contents->firstMatch(['id' => 2]), '', false);

		$this->assertStringStartsWith('<td class="ColumnSpacer"></td>', $output);
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::renderElement()
	 */
	public function testRenderElementAddsFullWidthMissingInfo(): void {
		$output = $this->renderElement(2, false);

		$this->assertStringContainsString(
			'<!-- Full width is missing. Please add the `fullWidth`-option to the newsletter contents cell. -->',
			$output
		);
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::renderElement()
	 */
	public function testRenderElementAddsFullWidthMissingInfoForEmailView(): void {
		$this->view->set('newsletterViewMode', 'email');

		$output = $this->renderElement(2, false);

		$this->assertStringContainsString(
			'<!-- Full width is missing. Please add the `newsletterFullWidth`- or `fullWidth`-option to the newsletter contents cell. -->',
			$output
		);
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::renderElement()
	 */
	public function testRenderElementNotAddsFullWidthMissingInfoWhenSet(): void {
		$this->assertStringNotContainsString('Full width is missing.', $this->renderElement(2));
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::renderElement()
	 */
	public function testRenderElementRejectsOtherEntities(): void {
		$this->expectException(LogicException::class);
		$this->expectExceptionMessage('NewsletterContentsCell expects a NewsletterContent entity.');

		$this->callProtectedMethod($this->cell, 'renderElement', new Content());
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::renderElement()
	 */
	public function testRenderElementParsesWidgets(): void {
		$output = $this->renderElement(2, true, function (NewsletterContent $content): void {
			$content->text = '<div>Some content</div><widget data-identifier="test">{"key":"value"}</widget><div>Some other content</div>';
		});

		$this->assertStringContainsString(
			'<div>Some content</div>Rendered Output (and key is `value`)<div>Some other content</div>',
			$output
		);
	}


	/**
	 * @return array<string, array{string|null, bool, string|null}>
	 */
	public static function widgetWithoutEmailSupportProvider(): array {
		return [
			'web view' => [null, false, null],
			'email view' => ['email', false, 'email_not_supported'],
			'finished mail' => ['email', true, null],
		];
	}


	/**
	 * @param string|null $newsletterViewMode
	 * @param bool $inlineCss
	 * @param string|null $expected
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::renderElement()
	 */
	#[DataProvider('widgetWithoutEmailSupportProvider')]
	public function testRenderElementWithWidgetWithoutEmailSupport(?string $newsletterViewMode, bool $inlineCss, ?string $expected): void {
		$this->view->set(['newsletterViewMode' => $newsletterViewMode, 'inlineCss' => $inlineCss]);

		$output = $this->renderElement(2, true, function (NewsletterContent $content): void {
			$content->text = '<div>Before</div><widget data-identifier="empty">{}</widget><div>After</div>';
		});

		$this->assertStringNotContainsString('<widget', $output);

		if ($expected === null) {
			$this->assertStringContainsString('<div>Before</div><div>After</div>', $output);

			return;
		}

		$this->assertStringContainsString($expected, $output);
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::renderElement()
	 */
	public function testRenderElementRendersImagesForTheWeb(): void {
		$output = $this->renderElement(1);

		$this->assertMatchesRegularExpression(
			'~<p>Newsletter content with inline image</p><p><(picture|img)[^>]*>.*logo-awyiss~s',
			$output
		);
		$this->assertStringContainsString('<p>after the image</p>', $output);
		$this->assertStringContainsString('<tr class="Image">', $output);
		$this->assertStringNotContainsString('awyiss-responsive-image', $output);
		// The images of a newsletter are never loaded lazily
		$this->assertStringNotContainsString('data-src=', $output);
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::renderElement()
	 */
	public function testRenderElementRendersImagesForTheMail(): void {
		$this->view->set(['newsletterViewMode' => 'email', 'inlineCss' => true]);

		$output = $this->renderElement(1);

		$this->assertStringContainsString('<tr class="Image">', $output);
		$this->assertStringContainsString('<img ', $output);
		$this->assertStringNotContainsString('<picture', $output);
		$this->assertStringNotContainsString('srcset', $output);
		$this->assertStringNotContainsString('.avif', $output);
		$this->assertStringNotContainsString('.webp', $output);
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::renderContent()
	 */
	public function testRenderContent(): void {
		$this->setViewVars();
		$contents = $this->fetchPreparedContents();

		$output = $this->cell->renderContent($contents->firstMatch(['id' => 2]));

		$this->assertStringContainsString('id="NewsletterContent2"', $output);
	}


	/**
	 * @return array<string, array{bool, int}>
	 */
	public static function renderContentRowProvider(): array {
		return [
			'complete row' => [true, 0],
			'incomplete row' => [false, 1],
		];
	}


	/**
	 * @param bool $isComplete
	 * @param int $expectedFillers
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::renderContentRow()
	 */
	#[DataProvider('renderContentRowProvider')]
	public function testRenderContentRow(bool $isComplete, int $expectedFillers): void {
		$output = $this->callProtectedMethod(
			$this->cell,
			'renderContentRow',
			'<td>Lorem ipsum</td>',
			'newsletter_content',
			['Foo', 'Foo', 'Bar'],
			false,
			$isComplete
		);

		$this->assertStringContainsString('<table role="presentation" class="ContentRow Foo Bar">', $output);
		$this->assertStringContainsString('<td>Lorem ipsum</td>', $output);
		$this->assertSame($expectedFillers, substr_count($output, 'class="RowFiller"'));
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::addDynamicCss()
	 */
	public function testAddDynamicCss(): void {
		$contents = $this->fetchContents();
		$contents->listNested()->compile(false)->firstMatch(['id' => 3])->css = 'background-color:red;';

		$this->callProtectedMethod($this->cell, 'addDynamicCss', $contents);

		/** @var \Awyiss\View\Helper\AssetHelper $assetHelper */
		$assetHelper = $this->view->helpers()->get('Asset');
		$styleBlocks = $assetHelper->getContentStyleBlocks();

		$this->assertSame(['#NewsletterContent3'], array_keys($styleBlocks));
		$this->assertSame('background-color:red;', $styleBlocks['#NewsletterContent3']['content']);
	}


	/**
	 * @return void
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::getThreadedContents()
	 */
	public function testGetThreadedContents(): void {
		$cell = $this->createCell([
			'contentArea' => 'ContentArea',
			'page' => $this->getNewsletterPage(),
		]);

		$this->assertSame([1, 2], $this->sortedIds($cell->getThreadedContents()));
	}


	/**
	 * @return void
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::display()
	 */
	public function testDisplay(): void {
		$output = $this->renderCell(['includeWrapper' => true]);

		$this->assertStringContainsString(
			'<table id="ContentArea" role="presentation" width="100%" cellpadding="0" cellspacing="0">',
			$output
		);
		$this->assertStringContainsString('id="NewsletterContent1"', $output);
		$this->assertStringContainsString('CustomNewsletterTemplate', $output);
	}


	/**
	 * @return void
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::display()
	 */
	public function testDisplayNotContainsWrapperWhenNotSet(): void {
		$output = $this->renderCell(['includeWrapper' => false]);

		$this->assertStringNotContainsString('<table id="ContentArea"', $output);
		$this->assertStringContainsString('id="NewsletterContent1"', $output);
	}


	/**
	 * @return void
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::display()
	 */
	public function testDisplayForNewsletterWithoutContents(): void {
		$output = $this->renderCell(['includeWrapper' => true], 62);

		$this->assertSame('', trim($output));
	}


	/**
	 * @return void
	 * @throws \ReflectionException
	 * @see \Awyiss\View\Cell\Frontend\NewsletterContentsCell::display()
	 */
	public function testDisplayPrefixesAnchorLinksWithTheCurrentRoute(): void {
		$this->setViewVars();
		$contents = $this->fetchContents();
		$this->callProtectedMethod($this->cell, 'prepareEntities', $contents);
		$contents->firstMatch(['id' => 2])->text = '<a href="#top">Top</a>';

		$this->cell->display('ContentArea', $this->getNewsletterPage(), $contents, $this->cell->initCellOptions([
			'fullWidth' => 600.00,
			'singleColumnBreakpoint' => 480.00,
		]));

		$renderedContents = $this->cell->viewBuilder()->getVar('renderedContents');

		$this->assertStringContainsString('<a href="dummy/#top">Top</a>', $renderedContents);
	}


	/**
	 * Creates a newsletter contents cell with the test view
	 *
	 * @param array $args
	 * @return \Awyiss\View\Cell\Frontend\NewsletterContentsCell
	 */
	protected function createCell(array $args = []): NewsletterContentsCell {
		return new NewsletterContentsCell($this->request, $this->response, null, [
			'action' => 'display',
			'args' => ['view' => $this->view] + $args,
		]);
	}


	/**
	 * Renders the cell for the content area of a newsletter page
	 *
	 * @param array $options
	 * @param int $pageId
	 * @return string
	 */
	protected function renderCell(array $options = [], int $pageId = 60): string {
		return (string)$this->cell('Frontend/NewsletterContents', [
			'contentArea' => 'ContentArea',
			'page' => $this->getNewsletterPage($pageId),
			'view' => $this->view,
			'options' => $options + [
				'fullWidth' => 600.00,
				'singleColumnBreakpoint' => 480.00,
			],
		]);
	}


	/**
	 * @param int $id
	 * @return \Awyiss\Model\Entity\Page
	 */
	protected function getNewsletterPage(int $id = 60): Page {
		/** @noinspection PhpIncompatibleReturnTypeInspection */
		return $this->fetchTable('Pages')->get($id, skipPageRoleCheck: true);
	}


	/**
	 * Fetches the first level contents of the content area on page 60
	 *
	 * @param bool $isPreview
	 * @return \Cake\Collection\CollectionInterface
	 * @throws \ReflectionException
	 */
	protected function fetchContents(bool $isPreview = false): CollectionInterface {
		return $this->callProtectedMethod($this->cell, 'fetchThreadedContents', $this->getNewsletterPage(), 'ContentArea', $isPreview);
	}


	/**
	 * Fetches and prepares the contents of page 60 and returns them as a flat list
	 *
	 * @return \Cake\Collection\CollectionInterface
	 * @throws \ReflectionException
	 */
	protected function fetchPreparedContents(): CollectionInterface {
		$contents = $this->fetchContents();

		$this->callProtectedMethod($this->cell, 'prepareEntities', $contents);

		return $contents->listNested()->compile(false);
	}


	/**
	 * Sets the column widths of the contents with the given ids, including nested contents
	 *
	 * @param \Cake\Collection\CollectionInterface $contents
	 * @param array<int, string> $widths
	 * @return void
	 */
	protected function setColumnWidths(CollectionInterface $contents, array $widths): void {
		foreach ($contents->listNested() as $content) {
			if (isset($widths[ $content->id ])) {
				$content->columnWidth = $widths[ $content->id ];
			}
		}
	}


	/**
	 * Sets the view vars for a configured full width and breakpoint
	 *
	 * @return void
	 * @throws \ReflectionException
	 */
	protected function setViewVars(): void {
		$this->callProtectedMethod($this->cell, 'setViewVars', $this->cell->initCellOptions([
			'fullWidth' => 600.00,
			'singleColumnBreakpoint' => 480.00,
		]));
	}


	/**
	 * Builds the contents of page 60. The callback can change the first level contents before they are prepared.
	 *
	 * @param callable|null $callback
	 * @return string
	 * @throws \ReflectionException
	 */
	protected function buildContents(?callable $callback = null): string {
		$this->setViewVars();

		$contents = $this->fetchContents();

		if ($callback) {
			$callback($contents);
		}

		$this->callProtectedMethod($this->cell, 'prepareEntities', $contents);

		return $this->callProtectedMethod($this->cell, 'buildContents', $contents->toArray());
	}


	/**
	 * Renders a single content of page 60 as the first element of a row
	 *
	 * @param int $id
	 * @param bool $withViewVars
	 * @param callable|null $callback Changes the content before it is rendered
	 * @return string
	 * @throws \ReflectionException
	 */
	protected function renderElement(int $id, bool $withViewVars = true, ?callable $callback = null): string {
		if ($withViewVars) {
			$this->setViewVars();
		}

		$this->callProtectedMethod($this->cell, 'cacheAssignedMediaItems', $this->fetchContents(), 'newsletterContents');

		$content = $this->fetchPreparedContents()->firstMatch(['id' => $id]);

		if ($callback) {
			$callback($content);
		}

		return $this->callProtectedMethod($this->cell, 'renderElement', $content, '', true);
	}


	/**
	 * @param iterable $contents
	 * @return array<int>
	 */
	protected function sortedIds(iterable $contents): array {
		$ids = [];
		foreach ($contents as $content) {
			$ids[] = $content->id;
		}

		sort($ids);

		return $ids;
	}
}
