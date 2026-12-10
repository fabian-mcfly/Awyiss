<?php declare(strict_types=1);


namespace Awyiss\Controller\Backend;


use Awyiss\Annotation\NoDirectAccess;
use Awyiss\Awyiss;
use Awyiss\Controller\BackendController as Controller;
use Awyiss\Middleware\LocaleMiddleware;
use Awyiss\Model\Entity\ContentArea;
use Awyiss\Model\Entity\Newsletter;
use Awyiss\Model\Entity\NewsletterContent;
use Awyiss\Model\Entity\NewsletterContentTemplate;
use Awyiss\Model\Table;
use Awyiss\Routing\Router;
use Awyiss\Utility\Content\ColumnSystem\ColumnInterface;
use Awyiss\Utility\Content\Typography\TypographyFixer;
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
use Exception;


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
			. ($this->request->getParam('lang') ?? 'global')
			. '.contentAreaId'
		;

		$this->selectedNewsletterIdSessionIdentifier = Inflector::variable($this->getName()) . '.'
			. ($this->request->getParam('lang') ?? 'global')
			. '.pageId'
		;

		$this->selectedParentIdSessionIdentifier = Inflector::variable($this->getName()) . '.'
			. ($this->request->getParam('lang') ?? 'global')
			. '.parentId'
		;
	}


	/**
	 * @inheritDoc
	 */
	#[NoDirectAccess]
	public function getOverviewQuery(): ?SelectQuery {
		$query = $this->NewsletterContents
			->find('mediaAssignments', useMediaEntity: true)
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
		$page = $this->forPage((int)$this->request->getParam('pageId'));
		if (!$page) {
			return;
		}

		$this->Authorization->ensure('newsletterContents');

		$newsletterContents = $this
			->getOverviewQuery()
			->formatResults(function (Collection $result): Collection {
				/** @var \Awyiss\Model\Entity\NewsletterContent $newsletterContent */
				foreach ($result as $newsletterContent) {
					$newsletterContent->class = $newsletterContent->column['width']->getCssClass();

					if ($newsletterContent->column['indent']) {
						$newsletterContent->class .= ' ' . $newsletterContent->column['indent']->getCssClass();
					}

					if ($newsletterContent->columnLast) {
						$newsletterContent->class .= ' Column-Last';
					}
				}

				return $result;
			})
			->find('threaded')
			->all()
			->groupBy('contentAreaId')
			->toArray()
		;

		$newsletterContentAreas = array_column($this->newsletter->pageTemplate->contentAreas, 'label', 'id');
		$unknownContentAreas = array_diff_key($newsletterContents, $newsletterContentAreas);
		foreach ($unknownContentAreas as $newsletterContentAreaId => $unknownContents) {
			$newsletterContentAreas[ $newsletterContentAreaId ] = null;
		}

		/** @var class-string<\Awyiss\Utility\Content\ColumnSystem\ColumnSystemInterface> $columnSystemClass */
		$columnSystemClass = $this->NewsletterContents->getColumnSystemClass();

		$newsletterContentTemplates = $this
			->getNewsletterContentTemplates()
			->indexBy('id')
			->toArray()
		;

		array_map(function (NewsletterContentTemplate $contentTemplate) {
			// Build an array of assigned content elements, indexed by their identifier
			$contentTemplate->newsletterContentTemplateElements = collection($contentTemplate->newsletterContentTemplateElements)
				->indexBy('identifier')
				->toArray()
			;

			// Build an array of assigned content areas, indexed by their id
			$contentTemplate->contentAreaIds = collection($contentTemplate->contentAreas)
				->filter(function (ContentArea $contentArea) {
					return $contentArea->_joinData->pageTemplateId === $this->newsletter->pageTemplateId;
				})
				->extract('id')
				->unique()
				->toList()
			;
		}, $newsletterContentTemplates);

		$this->set([
			'newsletterContents' => $newsletterContents,
			'contentAreas' => $newsletterContentAreas,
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
	 * @return \Cake\Http\Response|void
	 * @throws \Exception
	 */
	public function add() {
		$pageId = (int)$this->request->getParam('pageId');
		$page = $this->forPage($pageId, true);
		if (!$page) {
			return;
		}

		if (!$pageId) {
			// If a pageId is not provided but the page is found via fallback, we redirect to the add action with the correct pageId
			return $this->recordNotFoundResponse(false, ['action' => 'add', 'pageId' => $this->newsletter->id]);
		}

		$this->Authorization->ensure('newsletterContents');

		$session = $this->request->getSession();
		$newsletterContent = $this->NewsletterContents->newDefaultEntity([
			'pageId' => $this->newsletter->id,
			'contentAreaId' => $session->read($this->selectedContentAreaIdSessionIdentifier),
			'parentId' => $session->read($this->selectedParentIdSessionIdentifier),
		]);

		if ($this->request->is('post')) {
			$this->save($newsletterContent);
			if ($this->response->getStatusCode() === 404) {
				return $this->response;
			}
		}

		$this->setViewVars($newsletterContent);
	}


	/**
	 * Edit method.
	 *
	 * @param int $id
	 * @return \Cake\Http\Response|void
	 * @throws \Exception
	 */
	public function edit(int $id) {
		/**
		 * @var \Awyiss\Model\Entity\NewsletterContent|null $newsletterContent
		 * @uses \Awyiss\Model\Behavior\MediaAssignmentBehavior::findMediaAssignments()
		 * @uses \Awyiss\Model\Behavior\MediaElementAssignmentBehavior::findMediaElementAssignments()
		 * @uses \Awyiss\Model\Table::findTranslations()
		 */
		$newsletterContent = $this->NewsletterContents
			->findById($id)
			->find('translations')
			->find('mediaAssignments')
			->find('mediaElementAssignments')
			->first()
		;
		if (!$newsletterContent) {
			return $this->recordNotFoundResponse();
		}

		$page = $this->forPage($newsletterContent->pageId);
		if (!$page) {
			return;
		}

		$this->Authorization->ensure('newsletterContents');

		if ($this->request->is(['patch', 'post', 'put'])) {
			$this->save($newsletterContent, 'edit');
			if ($this->response->getStatusCode() === 404) {
				return $this->response;
			}
		}

		if ($this->request->getParam('mode') === 'frontendEditor') {
			$this
				->viewBuilder()
				->setTemplate('edit_frontend_editor')
				->setLayout('frontend_editor')
			;
		}

		$this->setViewVars($newsletterContent);

		$this->set([
			'auditDataCount' => $this->NewsletterContents->countAuditData($newsletterContent),
		]);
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

		/** @var \Awyiss\Model\Entity\NewsletterContent|null $newsletterContent */
		$newsletterContent = $this->NewsletterContents->findById($id)->first();
		if (!$newsletterContent) {
			return $this->recordNotFoundResponse();
		}

		// Calling this ensures access to the pageId/it's scope resp. the page role.
		$page = $this->forPage($newsletterContent->pageId);
		if (!$page) {
			return $this->response;
		}

		$this->Authorization->ensure('newsletterContents');

		if ($this->NewsletterContents->delete($newsletterContent)) {
			if (!$this->request->is('ajax')) {
				$this->Flash->success(__('delete_succeeded'));
			}
		}
		else {
			if (!$this->request->is('ajax')) {
				$this->Flash->error(__('delete_failed'));

				foreach ($newsletterContent->getError('_general') as $error) {
					$this->Flash->error($error);
				}
			}
		}

		return $this->redirect(['action' => 'overview', 'pageId' => $newsletterContent->pageId]);
	}


	/**
	 * Save the column width of one content.
	 *
	 * @return void
	 * @throws \Exception
	 * @noinspection DuplicatedCode
	 * @noinspection PhpUnused
	 */
	#[NoDirectAccess]
	public function saveColumnWidth(): void {
		$request = Router::getRequest();

		if ($this->request->is('ajax')) {
			$this
				->viewBuilder()
				->setClassName('Json')
				->setOption('serialize', ['success', 'message'])
			;
		}

		/** @var \Awyiss\Model\Entity\NewsletterContent $newsletterContent */
		$newsletterContent = $this->NewsletterContents->findById($request->getData('id'))->first();
		if (!$newsletterContent) {
			if (!$this->request->is('ajax')) {
				$this->Flash->error(__('record_not_found'));

				throw new RedirectException(Router::url(['action' => 'overview'], true), 302);
			}

			$this->set([
				'success' => false,
				'message' => __('record_not_found'),
			]);

			// Setting the response status to 404 Not Found
			$this->response = $this->response->withStatus(404, 'Record not found');

			return;
		}

		// Calling this ensures access to the pageId/it's scope resp. the page role.
		$page = $this->forPage($newsletterContent->pageId);
		if (!$page) {
			return;
		}

		$this->Authorization->ensure('newsletterContents');

		$newsletterContent->patch(['columnWidth' => $request->getData('width')]);

		$this->NewsletterContents->save($newsletterContent);

		if (!$this->request->is('ajax')) {
			if (!$newsletterContent->hasErrors()) {
				$this->Flash->success(__('edit_succeeded'));
			}
			else {
				$this->Flash->error(__('edit_failed'));
			}

			throw new RedirectException(Router::url(['action' => 'overview'], true), 302);
		}

		$this->set([
			'success' => !$newsletterContent->hasErrors(),
			'message' => !$newsletterContent->hasErrors() ? __('edit_succeeded') : __('edit_failed'),
		]);

		if ($newsletterContent->hasErrors()) {
			// Setting the response status to 422 Unprocessable Entity
			$this->response = $this->response->withStatus(422, 'Unable to process entity');
		}
	}


	/**
	 * @inheritDoc
	 * @noinspection DuplicatedCode
	 */
	#[NoDirectAccess]
	public function saveSystemOrder(): void {
		$request = Router::getRequest();
		$table = $this->NewsletterContents;

		$affectedRows = $this->_saveSystemOrder($request->getData('order'), $table);
		if ($this->response->getStatusCode() === 404) {
			return;
		}

		if (!$this->request->is('ajax')) {
			if ($affectedRows) {
				$this->Flash->success(__d('System', 'system_order_saved'));
			}
			else {
				$this->Flash->error(__d('System', 'system_order_not_saved'));
			}

			throw new RedirectException(Router::url(['action' => 'overview'], true), 302);
		}

		$this
			->viewBuilder()
			->setClassName('Json')
			->setOption('serialize', ['success', 'message'])
		;

		$this->set([
			'success' => true,
			'message' => __d('System', $affectedRows > 0 ? 'system_order_saved' : 'system_order_not_saved'),
		]);
	}


	/**
	 * Fix typography in HTML content based on language
	 *
	 * @return void
	 * @noinspection PhpUnused
	 */
	#[NoDirectAccess]
	public function fixTypography(): void {
		$this->request->allowMethod(['post']);

		$this->Categories->disable();

		$newsletterContent = $this->request->getData('content');
		$language = $this->request->getData('language');

		$this
			->viewBuilder()
			->setClassName('Json')
			->setOption('serialize', ['success', 'data', 'message'])
		;

		if (!$newsletterContent || !$language) {
			$this->set([
				'success' => false,
				'message' => __('Invalid request data'),
			]);

			$this->response = $this->response->withStatus(400, 'Bad Request');

			return;
		}

		try {
			$fixedContent = TypographyFixer::formatHtml($newsletterContent, $language);

			$this->set([
				'success' => true,
				'data' => [
					'content' => $fixedContent,
				],
			]);
		}
		catch (Exception) {
			$this->set([
				'success' => false,
				'message' => __('Failed to fix typography'),
			]);

			$this->response = $this->response->withStatus(500, 'Internal Server Error');
		}
	}


	/**
	 * @param \Awyiss\Model\Entity\NewsletterContent $newsletterContent
	 * @param string $method
	 * @return void
	 * @throws \Exception
	 */
	protected function save(NewsletterContent $newsletterContent, string $method = 'add'): void {
		$associated = [];
		if ($this->NewsletterContents->hasAttributes()) {
			$associated[] = $this->NewsletterContents->getAttributesTableName(true);
			$newsletterContent->setAccess('attributes', true);
		}

		$requestData = $this->request->getData();
		$this->NewsletterContents->patchEntity($newsletterContent, $requestData, [
			'associated' => $associated,
			'validate' => !$this->request->getData('reloadForm'),
		]);

		if (!$this->request->getData('reloadForm')) { //reloadForm is set when we need to reload options based on current values
			if ($newsletterContent->isDirty('pageId')) {
				//Make sure the new page role of the new page id is accessible (could have changed)
				$page = $this->forPage($newsletterContent->pageId);
				if (!$page) {
					return;
				}

				$this->newsletter = $page;
				$this->Authorization->ensure('newsletterContents');
			}

			$this->unsetUnassignedElements($newsletterContent);

			$saveAsCopy = (bool)$this->request->getData('saveAsCopy');

			if ($this->NewsletterContents->save($newsletterContent, ['asCopy' => $saveAsCopy])) {
				if (!$this->request->is('ajax')) {
					$this->Flash->success(__(($saveAsCopy ? 'add' : $method) . '_succeeded'));
				}

				// Remember the parent id for the next entry
				$session = $this->request->getSession();
				$session->write($this->selectedContentAreaIdSessionIdentifier, $newsletterContent->contentAreaId);
				$session->write($this->selectedNewsletterIdSessionIdentifier, $newsletterContent->pageId);
				$session->write($this->selectedParentIdSessionIdentifier, $newsletterContent->parentId);

				if ($this->request->getData('submitType') == 'submitClose') {
					throw new RedirectException(
						Router::url(
							[
								'action' => 'overview',
								'lang' => $this->newsletter->languageShortcode,
								'pageId' => $newsletterContent->pageId,
							],
							true
						),
						302
					);
				}

				throw new RedirectException(
					Router::url(['action' => 'edit', 'lang' => $this->newsletter->languageShortcode, 'id' => $newsletterContent->id], true),
					302
				);
			}

			if (!$this->request->is('ajax')) {
				$this->Flash->error(__(($saveAsCopy ? 'add' : $method) . '_failed'));
				foreach ($newsletterContent->getError('_general') as $error) {
					$this->Flash->error($error);
				}
			}
		}
		else {
			$this->Categories->ensurePossibleCategory($newsletterContent);

			if ($newsletterContent->isDirty('pageId')) {
				//Make sure the new page role of the new page id is accessible (could have changed)
				$page = $this->forPage($newsletterContent->pageId);
				if (!$page) {
					return;
				}

				$this->newsletter = $page;

				$this->Authorization->ensure('newsletterContents');
			}
		}
	}


	/**
	 * @param string $method
	 * @return void
	 * @throws \Exception
	 */
	#[NoDirectAccess]
	public function requestLock(string $method = 'update'): void {
		if (!$this->_prepareLock()) {
			return;
		}

		parent::requestLock($method);
	}


	/**
	 * @param string $method
	 * @return void
	 * @throws \Exception
	 */
	#[NoDirectAccess]
	public function releaseLock(string $method = 'update'): void {
		if (!$this->_prepareLock()) {
			return;
		}

		parent::releaseLock($method);
	}


	/**
	 * Prepares the newsletter content and page context for a lock operation.
	 *
	 * @return bool Whether the lock operation may continue.
	 * @throws \Exception
	 */
	protected function _prepareLock(): bool {
		$newsletterContentId = (int)$this->request->getData('id');

		$this->Categories->disable();

		/** @var \Awyiss\Model\Entity\NewsletterContent $newsletterContent */
		$newsletterContent = $this->NewsletterContents->findById($newsletterContentId)->first();
		if (!$newsletterContent) {
			$this
				->viewBuilder()
				->setClassName('Json')
				->setOption('serialize', ['data', 'status'])
			;

			$this->response = $this->response->withStatus(404, 'Record not found');

			// Set the response data
			$this->set([
				'data' => [],
				'status' => 'error',
			]);

			return false;
		}

		$page = $this->forPage($newsletterContent->pageId);
		if (!$page) {
			return false;
		}

		return true;
	}


	/**
	 * @param array $requestData
	 * @param \Awyiss\Model\Table $table
	 * @return int
	 * @throws \Exception
	 */
	protected function _saveSystemOrder(array $requestData, Table $table): int {
		// Create a flat array of all order data
		$orderData = [];
		foreach ($requestData as $itemsByContentAreaId) {
			foreach ($itemsByContentAreaId as $parentId => $items) {
				array_map(function (array $item) use (&$orderData, $parentId) {
					$orderData[] = $item + ['parentId' => $parentId ?: null];
				}, $items);
			}
		}

		if (!$orderData || !array_column($orderData, 'id')) {
			return 0;
		}

		$orderContentIds = array_column($orderData, 'id');

		/** @var \Awyiss\Model\Entity\NewsletterContent $newsletterContent */
		$newsletterContent = $table->findById($orderData[0]['id'])->first();
		if (!$newsletterContent) {
			return 0;
		}

		// Calling this ensures access to the pageId/it's scope resp. the page role.
		$page = $this->forPage($newsletterContent->pageId);
		if (!$page) {
			return 0;
		}

		$this->Authorization->ensure('newsletterContents');

		// Reject the request unless it contains exactly all contents of the selected page
		$newsletterContents = $table
			->find()
			->where([
				'pageId' => $newsletterContent->pageId,
			])
			->all()
		;
		$currentContentIds = $newsletterContents->extract('id')->toList();
		sort($currentContentIds);
		sort($orderContentIds);
		if ($currentContentIds !== $orderContentIds) {
			return 0;
		}

		return $table->updateAll(function (QueryExpression $expression) use ($orderData) {
			$newsletterContentAreaCase = $expression->case();
			$parentCase = $expression->case();
			$systemOrderCase = $expression->case();

			foreach ($orderData as $data) {
				$newsletterContentAreaCase->when(['id' => $data['id']])->then($data['contentAreaId'], 'integer');
				$parentCase->when(['id' => $data['id']])->then($data['parentId'], 'integer');
				$systemOrderCase->when(['id' => $data['id']])->then($data['systemOrder'], 'integer');
			}

			return [
				'contentAreaId' => $newsletterContentAreaCase,
				'parentId' => $parentCase,
				'systemOrder' => $systemOrderCase,
			];
		}, [
			'id IN' => array_column($orderData, 'id'),
		]);
	}


	/**
	 * Returns a collection of all available NewsletterContentTemplates
	 *
	 * @return \Cake\Collection\CollectionInterface
	 */
	protected function getNewsletterContentTemplates(): CollectionInterface {
		if (!isset($this->newsletterContentTemplates)) {
			$this->newsletterContentTemplates = $this->NewsletterContents->NewsletterContentTemplates
				->find('active')
				->select(['id', 'title', 'active'])
				->matching('ContentAreas', fn(SelectQuery $query) => $query->where([
					'NewsletterContentTemplateContentAreas.pageTemplateId' => $this->newsletter->pageTemplateId,
				]))
				->contain([
					'ContentAreas',
					'NewsletterContentTemplateElements',
				])
				->all()
				->indexBy('id')
			;
		}


		return $this->newsletterContentTemplates;
	}


	/**
	 * Returns a collection of all possible parent contents for the given content
	 * to prevent circular references.
	 *
	 * @param \Awyiss\Model\Entity\NewsletterContent $newsletterContent
	 * @return CollectionInterface
	 */
	protected function getPossibleParentContents(NewsletterContent $newsletterContent): CollectionInterface {
		if (!isset($this->threadedNewsletterContents)) {
			if (empty($newsletterContent->contentAreaId)) {
				return new Collection([]);
			}

			$query = $this->NewsletterContents
				->find()
				->find('mediaAssignments', useMediaEntity: true)
				->where([
					'pageId' => $newsletterContent->pageId,
					'contentAreaId' => $newsletterContent->contentAreaId,
				])
			;

			$this->threadedNewsletterContents = $this->NewsletterContents->listNested($query);
		}


		return $this->NewsletterContents->getPossibleParents($newsletterContent, $this->threadedNewsletterContents);
	}


	/**
	 * Sets the Contents table to use the page role of a page with the given id
	 * Requesting a page that does not exist - or without having read access to the scope of the page (page role) -
	 * returns a JSON error response for AJAX requests and throws a redirect exception otherwise.
	 *
	 * @param int $pageId
	 * @param bool $allowFallback
	 * @return \Awyiss\Model\Entity\Newsletter|null
	 * @throws \Exception
	 */
	protected function forPage(int $pageId, bool $allowFallback = false): ?Newsletter {
		if (!$pageId && $allowFallback) {
			$pageId = (int)$this->request->getSession()->read($this->selectedNewsletterIdSessionIdentifier);
		}

		if (!$pageId) {
			if ($this->request->is('ajax')) {
				$this->response = $this->recordNotFoundResponse(__d('Newsletters', 'record_not_found'));

				return null;
			}

			$this->Flash->error(__d('Newsletters', 'record_not_found'));
			throw new RedirectException(Router::url(['controller' => 'dashboard', 'action' => 'overview'], true), 404);
		}

		try {
			/** @var \Awyiss\Model\Entity\Newsletter $newsletter */
			$newsletter = $this->NewsletterContents->Newsletters->get($pageId, contain: [
				'PageTemplates' => [
					'ContentAreas',
				],
			]);
		}
		catch (RecordNotFoundException | InvalidPrimaryKeyException) {
			if ($this->request->is('ajax')) {
				$this->response = $this->recordNotFoundResponse(__d('Newsletters', 'record_not_found'));

				return null;
			}

			$this->Flash->error(__d('Newsletters', 'record_not_found'));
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
				/** @uses \Awyiss\Model\Table::findForCurrentLanguage() */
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
			if ($this->request->is('ajax')) {
				$this->response = $this->recordNotFoundResponse(__d('Newsletters', 'newsletter_contents_disabled'));

				return null;
			}

			$this->Flash->error(__d('Newsletters', 'newsletter_contents_disabled'));
			throw new RedirectException(
				Router::url(['controller' => 'newsletters', 'action' => 'overview'], true),
				404
			);
		}


		return $newsletter;
	}


	/**
	 * @param \Awyiss\Model\Entity\NewsletterContent $newsletterContent
	 * @param CollectionInterface $possibleParentContents
	 * @param \Awyiss\Model\Entity\NewsletterContentTemplate|null $selectedTemplate
	 * @return void
	 * @noinspection DuplicatedCode
	 */
	protected function ensurePossibleParentId(
		NewsletterContent $newsletterContent,
		CollectionInterface $possibleParentContents,
		?NewsletterContentTemplate $selectedTemplate
	): void {
		// Extract all possible parent ids
		$possibleParentIds = $possibleParentContents->extract('id')->toList();

		// Build an array of assigned content elements, indexed by their identifier
		$assignedContentElements = $selectedTemplate
			? collection($selectedTemplate->newsletterContentTemplateElements)->indexBy('identifier')->toArray()
			: [];

		// If the parent_id is not in the list of possible parent ids or the parent_id is not assigned to the selected content template
		if (
			$newsletterContent->parentId
			&& (
				!in_array($newsletterContent->parentId, $possibleParentIds)
				|| !isset($assignedContentElements['parentId'])
			)
		) {
			// Remember the errors
			$errors = $newsletterContent->getError('parentId');

			// If the parent_id is required and there are possible parent ids, set the parent_id to the first possible parent id
			if (($assignedContentElements['parentId'] ?? null)?->required === true && $possibleParentIds) {
				$newsletterContent->parentId = reset($possibleParentIds);
			}
			// Otherwise, set the parent_id to null
			else {
				$newsletterContent->parentId = null;
			}

			// If there were errors, set them again
			if ($errors) {
				$newsletterContent->setError('parentId', $errors);
			}

			$request = $this->getRequest();
			//When parent_id is part of the request data, overwrite it since it might be outdated
			if ($request->getData('parentId') !== null) {
				$request = $request->withData('parentId', $newsletterContent->parentId);
				$this->setRequest($request);
			}
		}
	}


	/**
	 * @param \Awyiss\Model\Entity\NewsletterContent $newsletterContent
	 * @param \Cake\Collection\CollectionInterface $newsletterContentTemplates
	 * @return void
	 */
	protected function ensurePossibleTemplate(NewsletterContent $newsletterContent, CollectionInterface $newsletterContentTemplates): void {
		if (
			!$newsletterContent->newsletterContentTemplateId
			|| !$newsletterContentTemplates->firstMatch(['id' => $newsletterContent->newsletterContentTemplateId])
		) {
			$errors = $newsletterContent->getError('newsletterContentTemplateId');

			$newsletterContent->newsletterContentTemplate = $newsletterContentTemplates->first();
			$newsletterContent->newsletterContentTemplateId = $newsletterContent->newsletterContentTemplate?->id;

			if ($errors) {
				$newsletterContent->setError('newsletterContentTemplateId', $errors);
			}
		}
		elseif (!$newsletterContent->newsletterContentTemplate) {
			$newsletterContent->newsletterContentTemplate = $newsletterContentTemplates->firstMatch([
				'id' => $newsletterContent->newsletterContentTemplateId,
			]);
		}

		$request = $this->getRequest();
		// When newsletterContentTemplateId is part of the request data, overwrite it since it might be outdated
		if ($request->getData('newsletterContentTemplateId') !== null) {
			$request = $request->withData('newsletterContentTemplateId', $newsletterContent->newsletterContentTemplateId);
			$this->setRequest($request);
		}
	}


	/**
	 * @param \Awyiss\Model\Entity\NewsletterContent $newsletterContent
	 * @param array $availableContentAreas
	 * @return void
	 */
	protected function ensurePossibleContentArea(NewsletterContent $newsletterContent, array $availableContentAreas = []): void {
		if (
			empty($newsletterContent->contentAreaId)
			|| !in_array(
				$newsletterContent->contentAreaId,
				array_column($availableContentAreas['all'] ?? [], 'id')
			)
		) {
			$errors = $newsletterContent->getError('contentAreaId');

			if (empty($availableContentAreas['available'])) {
				return;
			}

			$newsletterContent->contentArea = reset($availableContentAreas['available']);
			$newsletterContent->contentAreaId = $newsletterContent->contentArea->id;

			if ($errors) {
				$newsletterContent->setError('contentAreaId', $errors);
			}

			$request = $this->getRequest();
			// When contentAreaId is part of the request data, overwrite it since it might be outdated
			if ($request->getData('contentAreaId') !== null) {
				$request = $request->withData('contentAreaId', $newsletterContent->contentAreaId);
				$this->setRequest($request);
			}
		}
	}


	/**
	 * @param \Awyiss\Model\Entity\NewsletterContent $newsletterContent
	 * @return array
	 * @throws \Exception
	 * @throws \RuntimeException
	 */
	protected function getContentAreas(NewsletterContent $newsletterContent): array {
		$allContentAreas = collection($this->newsletter->pageTemplate->contentAreas)->indexBy('id')->toArray();
		$template = $this->getNewsletterContentTemplates()->firstMatch(['id' => $newsletterContent->newsletterContentTemplateId]);
		$availableContentAreas = [];
		if ($template) {
			foreach ($template->contentAreas ?? [] as $newsletterContentArea) {
				if ($newsletterContentArea->_joinData->pageTemplateId !== $this->newsletter->pageTemplateId) {
					continue;
				}
				if (isset($allContentAreas[ $newsletterContentArea->id ])) {
					$availableContentAreas[ $newsletterContentArea->id ] = $allContentAreas[ $newsletterContentArea->id ];
				}
			}
		}

		return [
			'available' => $availableContentAreas,
			'unavailable' => array_diff_key($allContentAreas, $availableContentAreas),
			'all' => $allContentAreas,
		];
	}


	/**
	 * @param \Awyiss\Model\Entity\NewsletterContent $newsletterContent
	 * @return void
	 */
	protected function unsetUnassignedElements(NewsletterContent $newsletterContent): void {
		$newsletterContentTemplates = $this->getNewsletterContentTemplates();
		$newsletterContentTemplate = $newsletterContentTemplates->firstMatch(['id' => $newsletterContent->newsletterContentTemplateId]);

		foreach (
			array_diff(
				array_keys($this->NewsletterContents->NewsletterContentTemplates->getAvailableNewsletterContentElements()),
				array_column($newsletterContentTemplate?->newsletterContentTemplateElements ?? [], 'identifier')
			) as $element
		) {
			if ($element === 'columnWidth') {
				$columnWidths = $this->NewsletterContents->getColumnWidths();
				$newsletterContent->set($element, key($columnWidths));

				continue;
			}

			$newsletterContent->set($element);
		}

		$availableAttributes = array_column(
			$this->NewsletterContents->NewsletterContentTemplates->getAvailableNewsletterContentAttributes(true),
			'identifier'
		);
		$assignedAttributes = $newsletterContentTemplate
			? $this->NewsletterContents->NewsletterContentTemplates->getAssignedNewsletterContentAttributes($newsletterContentTemplate)
			: [];

		foreach (array_diff($availableAttributes, $assignedAttributes) as $element) {
			$newsletterContent->set($element);
		}
	}


	/**
	 * @param \Awyiss\Model\Entity\NewsletterContent $newsletterContent
	 * @return void
	 * @throws \Exception
	 */
	protected function setViewVars(NewsletterContent $newsletterContent): void {
		$newsletterContentTemplates = $this->getNewsletterContentTemplates();
		$this->ensurePossibleTemplate($newsletterContent, $newsletterContentTemplates);

		/** @var \Awyiss\Model\Entity\NewsletterContentTemplate|null $selectedTemplate */
		$selectedTemplate = $newsletterContentTemplates->firstMatch(['id' => $newsletterContent->newsletterContentTemplateId]);

		$newsletterContentAreas = $this->getContentAreas($newsletterContent);
		$this->ensurePossibleContentArea($newsletterContent, $newsletterContentAreas);
		$possibleParentContents = $this->getPossibleParentContents($newsletterContent);

		$this->ensurePossibleParentId($newsletterContent, $possibleParentContents, $selectedTemplate);

		$assignedAttributes = $selectedTemplate
			? $this->NewsletterContents->NewsletterContentTemplates->getAssignedNewsletterContentAttributes($selectedTemplate)
			: [];

		$languageShortcode = $this->request->getData('languageShortcode') ?: $this->newsletter->languageShortcode;

		$newsletterContentElementsByFieldset = [];
		if (!empty($selectedTemplate?->newsletterContentTemplateElements)) {
			$newsletterContentElementsByFieldset = collection($selectedTemplate->newsletterContentTemplateElements)
				->groupBy('fieldset')
				->toArray()
			;
		}

		$newsletterContent->page = $this->newsletter;

		$columnWidths = array_map(fn(ColumnInterface $column): string => $column->getLabel(), $this->NewsletterContents->getColumnWidths());
		$columnIndents = array_map(
			fn(ColumnInterface $column): string => $column->getLabel(),
			$this->NewsletterContents->getColumnIndents()
		);

		$this->set([
			'newsletterContent' => $newsletterContent,
			'newsletterContentTemplates' => $newsletterContentTemplates,
			'possibleParentContents' => $possibleParentContents,
			'newsletter' => $this->newsletter,
			'assignedAttributes' => $assignedAttributes,
			'contentAreas' => $newsletterContentAreas,
			'contentElementsByFieldset' => $newsletterContentElementsByFieldset,
			'currentPageRole' => 'Newsletters',
			'languageRealm' => Awyiss::REALM_FRONTEND,
			'languageShortcode' => $languageShortcode,
			'columnWidths' => $columnWidths,
			'columnIndents' => $columnIndents,
			'linkTargets' => $this->findLinkablePages(),
		]);
	}


	/**
	 * @return \Cake\Collection\CollectionInterface
	 */
	protected function findLinkablePages(): CollectionInterface {
		// Get all page roles that can be included in the link list
		/** @uses \Awyiss\Model\Table::findActive() */
		$pageRoles = $this
			->fetchTable('PageRoles')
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
}
