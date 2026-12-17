<?php declare(strict_types=1);


namespace Awyiss\View\Cell\Frontend;


use Awyiss\Model\Entity;
use Awyiss\Model\Entity\NewsletterContent;
use Awyiss\Model\Entity\Page;
use Awyiss\Utility\DebugTimer;
use Awyiss\Utility\Media\MediaRenderOptions;
use Awyiss\View\Cell\Frontend\Trait\ContentElementTrait;
use Awyiss\View\Cell\Frontend\Trait\PreviewTrait;
use Awyiss\View\Cell\Frontend\Trait\RedirectAwareTrait;
use Awyiss\View\Cell\Frontend\Trait\RenderTrimmedTrait;
use Cake\Collection\Collection;
use Cake\Collection\CollectionInterface;
use Cake\Core\Configure;
use Cake\Event\EventManagerInterface;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\ORM\Query\SelectQuery;
use Cake\View\Cell;
use LogicException;


/**
 * Newsletter contents cell.
 *
 * Outputs newsletter contents for a specific page and content area.
 */
class NewsletterContentsCell extends Cell {
	use ContentElementTrait;
	use PreviewTrait;
	use RedirectAwareTrait;
	use RenderTrimmedTrait;


	/**
	 * @var array The options passed to the cell constructor
	 */
	protected array $options = [];
	/**
	 * @var \Awyiss\Utility\Media\MediaRenderOptions|null
	 */
	protected ?MediaRenderOptions $mediaRenderOptions = null;
	/**
	 * @var \Cake\Collection\CollectionInterface
	 */
	protected CollectionInterface $threadedContents;


	/**
	 * @inheritDoc
	 */
	public function __construct(
		ServerRequest $request,
		Response $response,
		?EventManagerInterface $eventManager = null,
		array $cellOptions = []
	) {
		$this->options = $cellOptions['args'] ?? [];

		parent::__construct($request, $response, $eventManager, $cellOptions);
	}


	/**
	 * @inheritDoc
	 */
	public function initialize(): void {
		DebugTimer::start('NewsletterContentsCell::initialize', 'NewsletterContentsCell::initialize: Initializing NewsletterContentsCell');

		$contentArea = $this->args['contentArea'] ?? null;
		$page = $this->args['page'] ?? null;
		$this->options['options'] ??= [];
		$this->View = $this->args['view'];
		$options = $this->initCellOptions($this->options['options']);
		$mediaRenderOptions = $options['mediaRenderOptions'] ?? null;
		$this->mediaRenderOptions = $mediaRenderOptions instanceof MediaRenderOptions ? $mediaRenderOptions : null;
		unset($this->args['view']);

		if ($options['pageId'] ?? null) {
			/** @var \Awyiss\Model\Entity\Page $page */
			$page = $this
				->fetchTable('Pages')
				->find($this->isPreview() ? 'all' : 'active')
				->where(['id' => $options['pageId']])
				->firstOrFail()
			;
		}

		$this->threadedContents = $page && $contentArea
			? $this->fetchThreadedContents($page, $contentArea, $this->isPreview())
			: new Collection([]);

		$this->cacheAssignedMediaItems($this->threadedContents, 'newsletterContents');

		$this->prepareEntities($this->threadedContents, (float)$options['columnWidth']);

		$this->addDynamicCss($this->threadedContents);

		$this->setViewVars($options);

		$this->args['page'] = $page;
		$this->args['contents'] = $this->threadedContents;
		$this->args['options'] = $options;

		DebugTimer::stop('NewsletterContentsCell::initialize');
	}


	/**
	 * @param string $contentArea
	 * @param \Awyiss\Model\Entity\Page $page
	 * @param \Cake\Collection\CollectionInterface $contents
	 * @param array $options
	 * @return void
	 * @throws \ReflectionException
	 */
	public function display(string $contentArea, Page $page, CollectionInterface $contents, array $options = []): void {
		DebugTimer::start(
			'NewsletterContentsCell::display',
			sprintf('NewsletterContentsCell::display: Rendering content area "%s" on page %d', $contentArea, $page->id)
		);

		$renderedContents = $this->buildContents($contents->toArray(), false, $options['autoSection'] ?? true);

		$currentRoute = $this->request->getRequestTarget();
		if ($renderedContents && $currentRoute !== '/') {
			// Replace all `href="#anchor"` with `href="<currentRoute>#anchor"`
			$renderedContents = preg_replace(
				'/href=[\'"](#[^\'"]+)[\'"]/',
				'href="' . trim($currentRoute, '/') . '/$1"',
				$renderedContents
			);
		}

		// Set the view variables
		$this->set([
			'threadedContents' => $contents,
			'renderedContents' => $renderedContents,
			'fullWidth' => $options['fullWidth'],
			'identifier' => $contentArea,
			'includeWrapper' => $options['includeWrapper'],
			'page' => $page,
			'singleColumnBreakpoint' => $options['singleColumnBreakpoint'],
			...$options['viewVars'],
		]);

		// Set the template for the view
		$this->viewBuilder()->setTemplatePath('Frontend/cell/NewsletterContents');

		DebugTimer::stop('NewsletterContentsCell::display');
	}


	/**
	 * @return \Cake\Collection\CollectionInterface
	 */
	public function getThreadedContents(): CollectionInterface {
		return $this->threadedContents;
	}


	/**
	 * @param \Awyiss\Model\Entity\NewsletterContent $content
	 * @return string
	 * @throws \ReflectionException
	 * @noinspection PhpUnused
	 */
	public function renderContent(NewsletterContent $content): string {
		return $this->renderElement($content);
	}


	/**
	 * @inheritDoc
	 * @param \Awyiss\Model\Entity|\Awyiss\Model\Entity\NewsletterContent $entity
	 * @param string $children
	 * @param bool $isFirst Whether the entity is the first element in the current row.
	 * @return string
	 * @throws \ReflectionException
	 * @throws \Exception
	 */
	protected function renderElement(Entity $entity, string $children = '', bool $isFirst = false): string {
		if (!$entity instanceof NewsletterContent) {
			throw new LogicException('NewsletterContentsCell expects a NewsletterContent entity.');
		}

		DebugTimer::start(
			'NewsletterContentsCell::renderElement' . $entity->id,
			sprintf(
				'NewsletterContentsCell::renderElement: Rendering newsletter content #%d with template "%s"',
				$entity->id,
				$entity->newsletterContentTemplate->fileName
			)
		);

		/** @var \Awyiss\Utility\Media\MediaRenderOptions $mediaRenderOptions */
		$mediaViewValues = $this->getNewsletterMediaViewValues();
		$mediaRenderOptionsOptions = [
			'baseWidth' => $mediaViewValues['baseWidth'],
			'breakpoints' => Configure::read('Awyiss.Media.Frontend.defaultBreakpoints', []),
			'columnWidth' => $entity->realColumnWidth,
			'lazyload' => false,
			'selector' => '#NewsletterContent' . $entity->id,
			'singleColumnBreakpoint' => $mediaViewValues['singleColumnBreakpoint'],
		];

		$mediaRenderOptions = $this->mediaRenderOptions instanceof MediaRenderOptions
			? $this->mediaRenderOptions->with($mediaRenderOptionsOptions)
			: $this
				->getView()
				->helpers()
				->get('Media')
				->mediaRenderOptions(...$mediaRenderOptionsOptions)
		;

		// Mail clients support neither `<picture>` nor modern image formats reliably. Inlined CSS marks the output that is
		// meant for them, so only this output gets a single image per element in a compatible format.
		// In the single column layout, an image of a narrow column fills the whole width. This is at most the breakpoint,
		// so the file has to be at least that wide.
		if ($this->getView()->get('inlineCss')) {
			$mediaRenderOptions = $mediaRenderOptions->with([
				'breakpoints' => [],
				'include2x' => false,
				'minFileWidth' => $mediaViewValues['singleColumnBreakpoint'] ?: null,
				'preferredFormat' => MediaRenderOptions::FORMAT_EMAIL,
				'responsive' => false,
			]);
		}

		// Parse the Awyiss image tags
		$this->parseAwyissImageTags($entity, $mediaRenderOptions);

		// Parse the widgets
		$this->parseWidgets($entity, $mediaRenderOptions);

		$fullWidthMissingWarning = '';
		if (!$mediaViewValues['configuredFullWidth']) {
			$widthOption = $mediaViewValues['isEmail'] ? '`newsletterFullWidth`- or `fullWidth`' : '`fullWidth`';
			$fullWidthMissingWarning = '<!-- Full width is missing. Please add the ' . $widthOption . '-option'
				. ' to the newsletter contents cell. -->'
			;
		}

		/** @var \Awyiss\View\FrontendView $view */
		$view = $this->getView();
		$columnSystemClass = $this->getColumnSystemClass($entity);
		$prefix = $columnSystemClass::renderElementPrefix($entity->column['indent'], $isFirst);

		$result = $fullWidthMissingWarning . $prefix . $view->newsletterContent($entity->newsletterContentTemplate->fileName, [
			'newsletterContent' => $entity,
			'children' => $children,
			'isFirst' => $isFirst,
			'mediaRenderOptions' => $mediaRenderOptions,
		]);

		DebugTimer::stop('NewsletterContentsCell::renderElement' . $entity->id);

		return $result;
	}


	/**
	 * Selects media-related view values according to the active newsletter rendering mode.
	 *
	 * Newsletter-specific values are only meaningful for e-mail rendering; all other modes must use the regular values.
	 *
	 * @return array{baseWidth: mixed, configuredFullWidth: mixed, singleColumnBreakpoint: mixed, isEmail: bool}
	 */
	protected function getNewsletterMediaViewValues(): array {
		$view = $this->getView();
		$isEmail = $view->get('newsletterViewMode') === 'email';
		$widthKey = $isEmail ? 'newsletterFullWidth' : 'fullWidth';
		$breakpointKey = $isEmail ? 'newsletterSingleColumnBreakpoint' : 'singleColumnBreakpoint';

		return [
			'baseWidth' => $view->get($widthKey, $view->get('fullWidth', 1920)),
			'configuredFullWidth' => $view->get($widthKey, $view->get('fullWidth')),
			'singleColumnBreakpoint' => $view->get($breakpointKey, $view->get('singleColumnBreakpoint')),
			'isEmail' => $isEmail,
		];
	}


	/**
	 * @param \Awyiss\Model\Entity\Page $page
	 * @param string $contentArea
	 * @param bool $isPreview
	 * @return \Cake\Collection\CollectionInterface
	 */
	protected function fetchThreadedContents(Page $page, string $contentArea, bool $isPreview = false): CollectionInterface {
		DebugTimer::start(
			'NewsletterContentsCell::getThreadedContents',
			sprintf(
				'NewsletterContentsCell::getThreadedContents: Fetching threaded contents for content area "%s" on page %d',
				$contentArea,
				$page->id
			)
		);

		$query = $this->getContentsQuery($isPreview);

		/**
		 * @uses \Awyiss\Model\Behavior\CustomerGroupAccessSettingBehavior::findAccessible()
		 * @TODO: allow access control for newsletter contents in the future
		 */
		//$query = $query->find('accessible');

		$query->where([
			'NewsletterContents.pageId' => $page->duplicateOf ?? $page->id,
			'ContentAreas.identifier' => $contentArea,
		]);

		if (!$isPreview) {
			$query->where([
				'ContentAreas.active' => true,
			]);
		}

		$contents = $query
			->all()
			->filter(fn(NewsletterContent $content) => $content->parentId === null)
			->compile()
		;

		DebugTimer::stop('NewsletterContentsCell::getThreadedContents');

		return $contents;
	}


	/**
	 * @param bool $isPreview
	 * @return \Cake\ORM\Query\SelectQuery
	 */
	protected function getContentsQuery(bool $isPreview = false): SelectQuery {
		/** @var \Awyiss\Model\Table\NewsletterContentsTable $contentsTable */
		$contentsTable = $this->fetchTable('NewsletterContents');

		if ($isPreview) {
			$query = $contentsTable->find('all');
		}
		else {
			/**
			 * @uses \Awyiss\Model\Table::findActive()
			 * @uses \Awyiss\Model\Behavior\PublicationDataBehavior::findPublished()
			 */
			$query = $contentsTable->find('active')->find('published');
		}

		$query->find('threaded')->find('mediaAssignments', includeElementSelector: true, useMediaEntity: true);

		// Contain ContentAreas and NewsletterContentTemplates
		$query->contain([
			'ContentAreas' => [
				'finder' => [
					'active' => [
						'translate' => ['skip' => true],
					],
				],
			],
			'NewsletterContentTemplates' => [
				'finder' => [
					'active' => [
						'translate' => ['skip' => true],
					],
				],
			],
		]);

		return $query;
	}


	/**
	 * Registers the (S)CSS of the given newsletter contents and all their children with the asset helper.
	 * The layout decides whether the compiled stylesheet is linked or inlined, so nothing is output here.
	 *
	 * @param \Cake\Collection\CollectionInterface $contents
	 * @return void
	 */
	protected function addDynamicCss(CollectionInterface $contents): void {
		DebugTimer::start(
			'NewsletterContentsCell::addDynamicCss',
			'NewsletterContentsCell::addDynamicCss: Adding dynamic CSS for newsletter contents'
		);
		/** @var \Awyiss\View\Helper\AssetHelper $assetHelper */
		$assetHelper = $this->View->helpers()->get('Asset');

		/** @var \Awyiss\Model\Entity\NewsletterContent $content */
		foreach ($contents->listNested() as $content) {
			if (empty($content->css)) {
				continue;
			}

			$assetHelper->addContentStyleBlock('#NewsletterContent' . $content->id, $content->css);
		}

		DebugTimer::stop('NewsletterContentsCell::addDynamicCss');
	}


	/**
	 * Attempt to find the single column breakpoint by
	 * - checking the view vars for a single column breakpoint setting
	 * - checking the design settings for the newsletter breakpoint when rendering e-mails,
	 *   since the column system of the e-mail stylesheet uses it as well
	 * - checking the design settings for the regular breakpoint
	 *
	 * @param array $options
	 * @return float|null
	 */
	protected function findSingleColumnBreakpoint(array $options): ?float {
		if (isset($options['viewVars']['singleColumnBreakpoint'])) {
			return (float)$options['viewVars']['singleColumnBreakpoint'];
		}

		if (
			!empty($options['viewVars']['designSettings']['newsletterSingleColumnBreakpoint'])
			&& ($options['viewVars']['newsletterViewMode'] ?? null) === 'email'
		) {
			return (float)$options['viewVars']['designSettings']['newsletterSingleColumnBreakpoint'];
		}

		if (isset($options['viewVars']['designSettings']['singleColumnBreakpoint'])) {
			return (float)$options['viewVars']['designSettings']['singleColumnBreakpoint'];
		}

		return null;
	}


	/**
	 * Attempt to find the width of the page by
	 * - checking the view vars for a page width
	 *
	 * @param array $options
	 * @return float|null
	 */
	protected function findFullWidth(array $options): ?float {
		if (!empty($options['viewVars']['fullWidth'])) {
			return (float)$options['viewVars']['fullWidth'];
		}

		if (
			!empty($options['viewVars']['designSettings']['newsletterPageWidth'])
			&& ($options['viewVars']['newsletterViewMode'] ?? null) === 'email'
		) {
			return (float)$options['viewVars']['designSettings']['newsletterPageWidth'];
		}

		if (!empty($options['viewVars']['designSettings']['pageWidth'])) {
			return (float)$options['viewVars']['designSettings']['pageWidth'];
		}

		return null;
	}
}
