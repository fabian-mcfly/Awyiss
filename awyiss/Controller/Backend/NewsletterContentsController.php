<?php declare(strict_types=1);


namespace Awyiss\Controller\Backend;


use Awyiss\Annotation\NoDirectAccess;
use Awyiss\Awyiss;
use Awyiss\Controller\BackendController as Controller;
use Awyiss\Middleware\LocaleMiddleware;
use Awyiss\Model\Entity\Newsletter;
use Awyiss\Model\Entity\NewsletterContent;
use Awyiss\Model\Entity\NewsletterContentTemplate;
use Awyiss\Model\Table;
use Awyiss\Routing\Router;
use Awyiss\Utility\Content\ColumnSystem\ColumnInterface;
use Awyiss\Utility\Inflector;
use Cake\Collection\Collection;
use Cake\Collection\CollectionInterface;
use Cake\Core\Configure;
use Cake\Database\Expression\QueryExpression;
use Cake\Datasource\Exception\InvalidPrimaryKeyException;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Exception\RedirectException;
use Cake\Http\Response;
use Cake\ORM\Query\SelectQuery;


/**
 * Newsletter contents controller.
 *
 * @property \Awyiss\Model\Table\NewsletterContentsTable $NewsletterContents
 */
class NewsletterContentsController extends Controller {
	/**
	 * @inheritDoc
	 */
	protected array $categories = [
		'startupMethods' => null,
		'uriParam' => 'page-id',
	];
	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $newsletterContentTemplates;
	/**
	 * @var array<int, \Awyiss\Model\Entity\Newsletter>
	 */
	protected array $newsletters;
	/**
	 * @var \Awyiss\Model\Entity\Newsletter
	 */
	protected Newsletter $newsletter;
	/**
	 * @var string|null Session identifier for the selected content area.
	 */
	protected ?string $selectedContentAreaIdSessionIdentifier = null;
	/**
	 * @var string|null Session identifier for the selected newsletter.
	 */
	protected ?string $selectedNewsletterIdSessionIdentifier = null;
	/**
	 * @var string|null Session identifier for the selected parent.
	 */
	protected ?string $selectedParentIdSessionIdentifier = null;
	/**
	 * @var CollectionInterface
	 */
	protected CollectionInterface $threadedNewsletterContents;


	/**
	 * @inheritDoc
	 */
	public function initialize(): void {
		parent::initialize();

		$this->selectedContentAreaIdSessionIdentifier = Inflector::variable($this->getName()) . '.'
			. ($this->request->getParam('lang') ?? 'global') . '.contentAreaId'
		;
		$this->selectedNewsletterIdSessionIdentifier = Inflector::variable($this->getName()) . '.'
			. ($this->request->getParam('lang') ?? 'global') . '.pageId'
		;
		$this->selectedParentIdSessionIdentifier = Inflector::variable($this->getName()) . '.'
			. ($this->request->getParam('lang') ?? 'global') . '.parentId'
		;
	}


	/**
	 * @inheritDoc
	 */
	#[NoDirectAccess]
	public function getOverviewQuery(): ?SelectQuery {
		$query = $this->NewsletterContents
			->find()
			->where($this->getOverviewWhere())
			->contain(['NewsletterContentTemplates'])
		;
		$this->Categories->filterQuery($query, null, !$this->paginate['enabled']);
		$this->Search->filterQuery($query);

		return $query;
	}


	/**
	 * Overview method.
	 *
	 * @return void
	 * @throws \Exception
	 */
	public function overview(): void {
		$this->forPage((int)$this->request->getParam('pageId'));
		$this->Authorization->ensure('read');

		$contents = $this
			->getOverviewQuery()
			->formatResults(function (Collection $result): Collection {
				/** @var NewsletterContent $content */
				foreach ($result as $content) {
					$content->class = $content->column['width']->getCssClass();

					if ($content->column['indent']) {
						$content->class .= ' ' . $content->column['indent']->getCssClass();
					}

					if ($content->columnLast) {
						$content->class .= ' Column-Last';
					}
				}

				return $result;
			})
			->find('threaded')
			->all()
		;
		$contents = $contents->groupBy('contentAreaId')->toArray();

		$contentAreas = array_column($this->newsletter->pageTemplate->contentAreas, 'label', 'id');
		$unknownContentAreas = array_diff_key($contents, $contentAreas);
		foreach ($unknownContentAreas as $contentAreaId => $unknownContents) {
			$contentAreas[ $contentAreaId ] = null;
		}

		/** @var class-string<\Awyiss\Utility\Content\ColumnSystem\ColumnSystemInterface> $columnSystemClass */
		$columnSystemClass = $this->NewsletterContents->getColumnSystemClass();
		$newsletterContentTemplates = $this
			->getNewsletterContentTemplates()
			->indexBy('id')
			->toArray()
		;

		$this->set([
			'newsletterContents' => $contents,
			'contentAreas' => $contentAreas,
			'unknownContentAreas' => $unknownContentAreas,
			'newsletter' => $this->newsletter,
			'currentPageRole' => 'Newsletters',
			'newsletterContentTemplates' => $newsletterContentTemplates,
			'columnWidths' => $this->NewsletterContents->getColumnWidths(),
			'columnIndents' => $this->NewsletterContents->getColumnIndents(),
			'newsletterColumnSystemName' => $columnSystemClass::getName(),
			'attributes' => $this->NewsletterContents->getAttributes(),
		]);
	}


	/**
	 * Add method.
	 *
	 * @return void
	 * @throws \Exception
	 */
	public function add(): void {
		$pageId = (int)$this->request->getParam('pageId');
		$this->forPage($pageId, true);

		if (!$pageId) {
			throw new RedirectException(Router::url(['action' => 'add', 'pageId' => $this->newsletter->id], true), 302);
		}

		$this->Authorization->ensure('create');
		$session = $this->request->getSession();
		$content = $this->NewsletterContents->newDefaultEntity([
			'pageId' => $this->newsletter->id,
			'contentAreaId' => $session->read($this->selectedContentAreaIdSessionIdentifier),
			'parentId' => $session->read($this->selectedParentIdSessionIdentifier),
		]);

		if ($this->request->is('post')) {
			$this->save($content);
		}

		$this->setViewVars($content);
	}


	/**
	 * Edit method.
	 *
	 * @param int $id
	 * @return \Cake\Http\Response|void
	 * @throws \Exception
	 */
	public function edit(int $id) {
		/** @var \Awyiss\Model\Entity\NewsletterContent|null $content */
		$content = $this->NewsletterContents
			->findById($id)
			->find('translations')
			->find('mediaAssignments')
			->find('mediaElementAssignments')
			->contain(['NewsletterContentTemplates'])
			->first()
		;
		if (!$content) {
			$this->Flash->error(__('record_not_found'));

			return $this->redirect(['action' => 'overview']);
		}

		$this->forPage($content->pageId);
		$this->Authorization->ensure('update');

		if ($this->request->is(['patch', 'post', 'put'])) {
			$this->save($content, 'edit');
		}

		$this->setViewVars($content);
	}


	/**
	 * Delete method.
	 *
	 * @param int $id
	 * @return \Cake\Http\Response
	 * @throws \Exception
	 */
	public function delete(int $id): Response {
		$this->request->allowMethod(['post', 'delete']);

		/** @var \Awyiss\Model\Entity\NewsletterContent|null $content */
		$content = $this->NewsletterContents->findById($id)->first();
		if (!$content) {
			$this->Flash->error(__('record_not_found'));

			return $this->redirect(['action' => 'overview']);
		}

		$this->forPage($content->pageId);
		$this->Authorization->ensure('delete');

		if ($this->NewsletterContents->delete($content)) {
			if (!$this->request->is('ajax')) {
				$this->Flash->success(__('delete_succeeded'));
			}
		}
		else {
			if (!$this->request->is('ajax')) {
				$this->Flash->error(__('delete_failed'));
				foreach ($content->getError('_general') as $error) {
					$this->Flash->error($error);
				}
			}
		}

		return $this->redirect(['action' => 'overview', 'pageId' => $content->pageId]);
	}


	/**
	 * @param string $method
	 * @return void
	 * @throws \Exception
	 */
	#[NoDirectAccess]
	public function requestLock(string $method = 'update'): void {
		$contentId = (int)$this->request->getData('id');

		$this->Categories->disable();

		/** @var NewsletterContent|null $content */
		$content = $this->NewsletterContents->findById($contentId)->first();
		if (!$content) {
			$this
				->viewBuilder()
				->setClassName('Json')
				->setOption('serialize', ['data', 'status'])
			;

			$this->set([
				'data' => [],
				'status' => 'error',
			]);

			return;
		}

		$this->forPage($content->pageId);

		parent::requestLock($method);
	}


	/**
	 * @param string $method
	 * @return void
	 * @throws \Exception
	 */
	#[NoDirectAccess]
	public function releaseLock(string $method = 'update'): void {
		$contentId = (int)$this->request->getData('id');

		$this->Categories->disable();

		/** @var NewsletterContent|null $content */
		$content = $this->NewsletterContents->findById($contentId)->first();
		if (!$content) {
			$this
				->viewBuilder()
				->setClassName('Json')
				->setOption('serialize', ['data', 'status'])
			;

			$this->set([
				'data' => [],
				'status' => 'error',
			]);

			return;
		}

		$this->forPage($content->pageId);

		parent::releaseLock($method);
	}


	/**
	 * Save the column width of one newsletter content.
	 *
	 * @return void
	 * @throws \Exception
	 */
	#[NoDirectAccess]
	public function saveColumnWidth(): void {
		$request = Router::getRequest();
		$content = $this->NewsletterContents->findById($request->getData('id'))->first();
		if (!$content) {
			if ($this->request->accepts('application/json')) {
				$this
					->viewBuilder()
					->setClassName('Json')
					->setOption('serialize', ['success', 'message'])
				;
				$this->set(['success' => false, 'message' => __('record_not_found')]);
				$this->response = $this->response->withStatus(404, 'Record not found');

				return;
			}

			$this->Flash->error(__('record_not_found'));
			throw new RedirectException(Router::url(['action' => 'overview'], true), 302);
		}

		$this->forPage($content->pageId);
		$this->Authorization->ensure('read');
		$content->set('columnWidth', $request->getData('width'));
		$this->NewsletterContents->save($content);

		if ($this->request->accepts('application/json')) {
			$this
				->viewBuilder()
				->setClassName('Json')
				->setOption('serialize', ['success', 'message'])
			;
			$this->set([
				'success' => !$content->hasErrors(),
				'message' => !$content->hasErrors() ? __('edit_succeeded') : __('edit_failed'),
			]);

			return;
		}

		if (!$content->hasErrors()) {
			$this->Flash->success(__('edit_succeeded'));
		}
		else {
			$this->Flash->error(__('edit_failed'));
		}

		throw new RedirectException(Router::url(['action' => 'overview'], true), 302);
	}


	/**
	 * @inheritDoc
	 * @return void
	 * @throws \Exception
	 */
	#[NoDirectAccess]
	public function saveSystemOrder(): void {
		$request = Router::getRequest();
		$affectedRows = $this->_saveSystemOrder($request->getData('order'), $this->NewsletterContents);

		if ($this->request->accepts('application/json')) {
			$this
				->viewBuilder()
				->setClassName('Json')
				->setOption('serialize', ['success', 'message'])
			;
			$this->set([
				'success' => true,
				'message' => $affectedRows > 0 ? __d('System', 'system_order_saved') : __d('System', 'system_order_not_saved'),
			]);

			return;
		}

		if ($affectedRows) {
			$this->Flash->success(__d('System', 'system_order_saved'));
		}
		else {
			$this->Flash->error(__d('System', 'system_order_not_saved'));
		}

		throw new RedirectException(Router::url(['action' => 'overview'], true), 302);
	}


	/**
	 * @param array $requestData
	 * @param \Awyiss\Model\Table\NewsletterContentsTable $table
	 * @return int
	 * @throws \Exception
	 */
	protected function _saveSystemOrder(array $requestData, Table $table): int {
		$orderData = [];
		foreach ($requestData as $itemsByContentAreaId) {
			foreach ($itemsByContentAreaId as $parentId => $items) {
				foreach ($items as $item) {
					$orderData[] = $item + ['parentId' => $parentId ?: null];
				}
			}
		}

		if (!$orderData) {
			return 0;
		}

		/** @var NewsletterContent $newsletterContent */
		$newsletterContent = $table->findById($orderData[0]['id'])->first();
		if (!$newsletterContent) {
			return 0;
		}

		$this->forPage($newsletterContent->pageId);
		$this->Authorization->ensure('read');
		$contents = $table
			->find()
			->where(['pageId' => $newsletterContent->pageId])
			->all()
		;
		$filteredOrderData = array_filter($orderData, fn(array $item) => $contents->firstMatch(['id' => $item['id']]));
		if ($filteredOrderData !== $orderData) {
			return 0;
		}

		return $table->updateAll(function (QueryExpression $expression) use ($orderData) {
			$contentAreaCase = $expression->case();
			$parentCase = $expression->case();
			$systemOrderCase = $expression->case();
			foreach ($orderData as $data) {
				$contentAreaCase->when(['id' => $data['id']])->then($data['contentAreaId'], 'integer');
				$parentCase->when(['id' => $data['id']])->then($data['parentId'], 'integer');
				$systemOrderCase->when(['id' => $data['id']])->then($data['systemOrder'], 'integer');
			}

			return [
				'contentAreaId' => $contentAreaCase,
				'parentId' => $parentCase,
				'systemOrder' => $systemOrderCase,
			];
		}, ['id IN' => array_column($orderData, 'id')]);
	}


	/**
	 * @param NewsletterContent $content
	 * @param string $method
	 * @return void
	 * @throws \Exception
	 */
	protected function save(NewsletterContent $content, string $method = 'add'): void {
		$associated = [];
		if ($this->NewsletterContents->hasAttributes()) {
			$associated[] = $this->NewsletterContents->getAttributesTableName(true);
			$content->setAccess('attributes', true);
		}

		$requestData = $this->request->getData();
		$this->NewsletterContents->patchEntity($content, $requestData, [
			'associated' => $associated,
			'validate' => !$this->request->getData('reloadForm'),
		]);

		if (!$this->request->getData('reloadForm')) {
			if ($content->isDirty('pageId')) {
				$this->forPage($content->pageId);
				$this->Authorization->ensure($method === 'add' ? 'create' : 'update');
			}

			$this->unsetUnassignedElements($content);
			$saveAsCopy = (bool)$this->request->getData('saveAsCopy');

			if ($this->NewsletterContents->save($content, ['asCopy' => $saveAsCopy])) {
				if (!$this->request->is('ajax')) {
					$this->Flash->success(__(($saveAsCopy ? 'add' : $method) . '_succeeded'));
				}

				$session = $this->request->getSession();
				$session->write($this->selectedContentAreaIdSessionIdentifier, $content->contentAreaId);
				$session->write($this->selectedNewsletterIdSessionIdentifier, $content->pageId);
				$session->write($this->selectedParentIdSessionIdentifier, $content->parentId);

				if ($this->request->getData('submitType') === 'submitClose') {
					throw new RedirectException(Router::url(['action' => 'overview', 'pageId' => $content->pageId], true), 302);
				}

				throw new RedirectException(Router::url(['action' => 'edit', 'id' => $content->id], true), 302);
			}

			if (!$this->request->is('ajax')) {
				$this->Flash->error(__(($saveAsCopy ? 'add' : $method) . '_failed'));
				foreach ($content->getError('_general') as $error) {
					$this->Flash->error($error);
				}
			}
		}
		else {
			$this->Categories->ensurePossibleCategory($content);

			if ($content->isDirty('pageId')) {
				$this->forPage($content->pageId);
				$this->Authorization->ensure($method === 'add' ? 'create' : 'update');
			}
		}
	}


	/**
	 * @param int $pageId
	 * @param bool $allowFallback
	 * @return Newsletter
	 * @throws \Exception
	 */
	protected function forPage(int $pageId, bool $allowFallback = false): Newsletter {
		if (!$pageId && $allowFallback) {
			$pageId = (int)$this->request->getSession()->read($this->selectedNewsletterIdSessionIdentifier);
		}

		if (!$pageId) {
			$this->Flash->error(__d('Pages', 'record_not_found'));
			throw new RedirectException(Router::url(['controller' => 'dashboard', 'action' => 'overview'], true), 404);
		}

		try {
			/** @var Newsletter $newsletter */
			$newsletter = $this->NewsletterContents->Newsletters->get($pageId, contain: [
				'PageTemplates' => [
					'ContentAreas',
				],
			]);
		}
		catch (RecordNotFoundException | InvalidPrimaryKeyException) {
			$this->Flash->error(__d('newsletters', 'record_not_found'));
			throw new RedirectException(Router::url(['controller' => 'dashboard', 'action' => 'overview'], true), 404);
		}

		$this->newsletter = $newsletter;
		unset($this->newsletterContentTemplates, $this->threadedNewsletterContents);
		$this->Authorization->setScope('Newsletters');

		$languageShortcode = null;
		if ($this->request->is(['patch', 'post', 'put']) && in_array($this->request->getParam('action'), ['add', 'edit'])) {
			$languageShortcode = $this->request->getData('languageShortcode');
		}

		$this->Categories->setConfig([
			'finder' => [
				'forCurrentLanguage' => [
					'languageShortcode' => $languageShortcode,
				],
			],
			'selectedCategory' => $newsletter->id,
		]);

		if (!$this->request->is(['patch', 'post', 'put']) || $this->request->getParam('action') !== 'edit') {
			if ($newsletter->languageShortcode != LocaleMiddleware::getLanguage()->shortcode) {
				throw new RedirectException(Router::url([
					'lang' => $newsletter->languageShortcode,
					'pageId' => $newsletter->id,
				], true), 302);
			}
		}

		if (!Configure::read('Awyiss.Newsletters.Backend.newsletterContents.enabled')) {
			$this->Flash->error(__d('newsletters', 'contents_disabled'));
			throw new RedirectException(Router::url(['controller' => 'newsletters', 'action' => 'overview'], true), 404);
		}

		return $newsletter;
	}


	/**
	 * @return CollectionInterface
	 */
	protected function getNewsletterContentTemplates(): CollectionInterface {
		if (!isset($this->newsletterContentTemplates)) {
			$this->newsletterContentTemplates = $this->NewsletterContents->NewsletterContentTemplates
				->find('active')
				->select(['id', 'title', 'active'])
				->matching('ContentAreas', fn(SelectQuery $query) => $query->where([
					'NewsletterContentTemplateContentAreas.pageTemplateId' => $this->newsletter->pageTemplateId,
				]))
				->contain(['ContentAreas', 'NewsletterContentTemplateElements'])
				->all()
			;
		}

		return $this->newsletterContentTemplates;
	}


	/**
	 * @param NewsletterContent $content
	 * @return CollectionInterface
	 */
	protected function getPossibleParentContents(NewsletterContent $content): CollectionInterface {
		if (!isset($this->threadedNewsletterContents)) {
			if (empty($content->contentAreaId)) {
				return new Collection([]);
			}

			$query = $this->NewsletterContents
				->find()
				->where([
					'pageId' => $content->pageId,
					'contentAreaId' => $content->contentAreaId,
				])
			;
			$this->threadedNewsletterContents = $this->NewsletterContents->listNested($query);
		}

		return $this->NewsletterContents->getPossibleParents($content, $this->threadedNewsletterContents);
	}


	/**
	 * @param NewsletterContent $content
	 * @param CollectionInterface $contentTemplates
	 * @return void
	 */
	protected function ensurePossibleTemplate(NewsletterContent $content, CollectionInterface $contentTemplates): void {
		if (!$content->newsletterContentTemplateId || !$contentTemplates->firstMatch(['id' => $content->newsletterContentTemplateId])) {
			$errors = $content->getError('newsletterContentTemplateId');

			$content->newsletterContentTemplate = $contentTemplates->first();
			$content->newsletterContentTemplateId = $content->newsletterContentTemplate?->id;

			if ($errors) {
				$content->setError('newsletterContentTemplateId', $errors);
			}
		}
		elseif (!$content->newsletterContentTemplate) {
			$content->newsletterContentTemplate = $contentTemplates->firstMatch(['id' => $content->newsletterContentTemplateId]);
		}

		$request = $this->getRequest();
		if ($request->getData('newsletterContentTemplateId') !== null) {
			$this->setRequest($request->withData('newsletterContentTemplateId', $content->newsletterContentTemplateId));
		}
	}


	/**
	 * @param NewsletterContent $content
	 * @param array $availableContentAreas
	 * @return void
	 */
	protected function ensurePossibleContentArea(NewsletterContent $content, array $availableContentAreas = []): void {
		if (empty($content->contentAreaId) || !in_array($content->contentAreaId, array_column($availableContentAreas['all'] ?? [], 'id'))) {
			$errors = $content->getError('contentAreaId');

			if (empty($availableContentAreas['available'])) {
				return;
			}

			$content->contentArea = reset($availableContentAreas['available']);
			$content->contentAreaId = $content->contentArea->id;

			if ($errors) {
				$content->setError('contentAreaId', $errors);
			}

			$request = $this->getRequest();
			if ($request->getData('contentAreaId') !== null) {
				$this->setRequest($request->withData('contentAreaId', $content->contentAreaId));
			}
		}
	}


	/**
	 * @param NewsletterContent $content
	 * @param CollectionInterface $possibleParentContents
	 * @param NewsletterContentTemplate|null $selectedTemplate
	 * @return void
	 */
	protected function ensurePossibleParentId(
		NewsletterContent $content,
		CollectionInterface $possibleParentContents,
		?NewsletterContentTemplate $selectedTemplate
	): void {
		$possibleParentIds = $possibleParentContents->extract('id')->toList();
		$assignedContentElements = $selectedTemplate
			? collection($selectedTemplate->newsletterContentTemplateElements)->indexBy('identifier')->toArray()
			: [];

		if (
			$content->parentId
			&& (
				!in_array($content->parentId, $possibleParentIds)
				|| !isset($assignedContentElements['parentId'])
			)
		) {
			$errors = $content->getError('parentId');

			if (($assignedContentElements['parentId'] ?? null)?->required === true && $possibleParentIds) {
				$content->parentId = reset($possibleParentIds);
			}
			else {
				$content->parentId = null;
			}

			if ($errors) {
				$content->setError('parentId', $errors);
			}

			$request = $this->getRequest();
			if ($request->getData('parentId') !== null) {
				$this->setRequest($request->withData('parentId', $content->parentId));
			}
		}
	}


	/**
	 * @param NewsletterContent $content
	 * @return void
	 */
	protected function unsetUnassignedElements(NewsletterContent $content): void {
		$contentTemplates = $this->getNewsletterContentTemplates();
		$contentTemplate = $contentTemplates->firstMatch(['id' => $content->newsletterContentTemplateId]);

		foreach (
			array_diff(
				array_keys($this->NewsletterContents->NewsletterContentTemplates->getAvailableNewsletterContentElements()),
				array_column($contentTemplate?->newsletterContentTemplateElements ?? [], 'identifier')
			) as $element
		) {
			if ($element === 'columnWidth') {
				$columnWidths = $this->NewsletterContents->getColumnWidths();
				$content->set($element, key($columnWidths));

				continue;
			}

			$content->set($element);
		}

		$availableAttributes = array_column(
			$this->NewsletterContents->NewsletterContentTemplates->getAvailableNewsletterContentAttributes(true),
			'identifier'
		);
		$assignedAttributes = $contentTemplate
			? $this->NewsletterContents->NewsletterContentTemplates->getAssignedNewsletterContentAttributes($contentTemplate)
			: [];

		foreach (array_diff($availableAttributes, $assignedAttributes) as $element) {
			$content->set($element);
		}
	}


	/**
	 * @param NewsletterContent $content
	 * @return void
	 */
	protected function setViewVars(NewsletterContent $content): void {
		$newsletterContentTemplates = $this->getNewsletterContentTemplates();
		$this->ensurePossibleTemplate($content, $newsletterContentTemplates);

		/** @var NewsletterContentTemplate|null $selectedTemplate */
		$selectedTemplate = $newsletterContentTemplates->firstMatch(['id' => $content->newsletterContentTemplateId]);
		$contentAreas = $this->getContentAreas($content);
		$this->ensurePossibleContentArea($content, $contentAreas);
		$possibleParentContents = $this->getPossibleParentContents($content);
		$this->ensurePossibleParentId($content, $possibleParentContents, $selectedTemplate);
		$assignedAttributes = $selectedTemplate
			? $this->NewsletterContents->NewsletterContentTemplates->getAssignedNewsletterContentAttributes($selectedTemplate)
			: [];
		$languageShortcode = $this->request->getData('languageShortcode') ?: $this->newsletter->languageShortcode;
		$contentElementsByFieldset = [];
		if (!empty($selectedTemplate?->newsletterContentTemplateElements)) {
			$contentElementsByFieldset = collection($selectedTemplate->newsletterContentTemplateElements)
				->groupBy('fieldset')
				->toArray()
			;
		}
		$content->page = $this->newsletter;

		$columnWidths = array_map(fn(ColumnInterface $column): string => $column->getLabel(), $this->NewsletterContents->getColumnWidths());
		$columnIndents = array_map(
			fn(ColumnInterface $column): string => $column->getLabel(),
			$this->NewsletterContents->getColumnIndents()
		);

		$this->set([
			'newsletterContent' => $content,
			'newsletterContentTemplates' => $newsletterContentTemplates,
			'possibleParentContents' => $possibleParentContents,
			'newsletter' => $this->newsletter,
			'assignedAttributes' => $assignedAttributes,
			'contentAreas' => $contentAreas,
			'contentElementsByFieldset' => $contentElementsByFieldset,
			'currentPageRole' => 'Newsletters',
			'languageRealm' => Awyiss::REALM_FRONTEND,
			'languageShortcode' => $languageShortcode,
			'columnWidths' => $columnWidths,
			'columnIndents' => $columnIndents,
			'linkTargets' => $this->findLinkablePages(),
		]);
	}


	/**
	 * Returns pages that can be selected as link targets.
	 *
	 * @return \Cake\Collection\CollectionInterface
	 */
	protected function findLinkablePages(): CollectionInterface {
		// Get all page roles that can be included in the link list
		/** @var \Awyiss\Model\Table\PageRolesTable $pageRolesTable */
		$pageRolesTable = $this->fetchTable('PageRoles');
		$pageRoles = $pageRolesTable
			->find('active')
			->where(['includeInLinklist' => true])
			->all()
			->indexBy('id')
			->toArray()
		;

		/**
		 * @uses \Awyiss\Model\Table::findForCurrentLanguage()
		 * @uses \Awyiss\Model\Table::findActive()
		 */
		$pagesTable = $this->fetchTable('Pages');
		$query = $pagesTable
			->find('active')
			->find('forCurrentLanguage', skipPageRoleCheck: true)
			->where([
				'pageRoleId IN' => array_keys($pageRoles),
			])
		;

		return $pagesTable->listNested($query);
	}


	/**
	 * @param NewsletterContent $content
	 * @return array
	 */
	protected function getContentAreas(NewsletterContent $content): array {
		$allContentAreas = collection($this->newsletter->pageTemplate->contentAreas)->indexBy('id')->toArray();
		$template = $this->getNewsletterContentTemplates()->firstMatch(['id' => $content->newsletterContentTemplateId]);
		$availableContentAreas = [];
		if ($template) {
			foreach ($template->contentAreas ?? [] as $contentArea) {
				if ($contentArea->_joinData->pageTemplateId !== $this->newsletter->pageTemplateId) {
					continue;
				}
				if (isset($allContentAreas[ $contentArea->id ])) {
					$availableContentAreas[ $contentArea->id ] = $allContentAreas[ $contentArea->id ];
				}
			}
		}

		return [
			'available' => $availableContentAreas,
			'unavailable' => array_diff_key($allContentAreas, $availableContentAreas),
			'all' => $allContentAreas,
		];
	}
}
