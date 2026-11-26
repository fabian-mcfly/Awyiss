<?php declare(strict_types=1);


namespace Awyiss\Controller\Backend;


use Awyiss\Annotation\NoDirectAccess;
use Awyiss\Controller\BackendController as Controller;
use Awyiss\Core\App;
use Awyiss\Model\Entity\PageTemplate;
use Awyiss\Routing\Router;
use BackedEnum;
use Cake\Collection\CollectionInterface;
use Cake\Http\Exception\RedirectException;
use Cake\Http\Response;
use Cake\ORM\Query\SelectQuery;


/**
 * PageTemplates Controller
 *
 * @property \Awyiss\Model\Table\PageTemplatesTable $PageTemplates
 */
class PageTemplatesController extends Controller {
	/**
	 * @inheritDoc
	 */
	protected array $paginate = [
		'enabled' => true,
		'defaultSortableFields' => ['usedForPages'],
	];


	/**
	 * @inheritDoc
	 */
	#[NoDirectAccess]
	public function getOverviewQuery(): ?SelectQuery {
		/** @uses \Awyiss\Model\Table\PageTemplatesTable::findWithUsages() */
		$query = $this->PageTemplates
			->find('withUsages')
			->where($this->getOverviewWhere())
			->contain(['ContentAreas', 'PageRoles'])
		;
		$this->Categories->filterQuery($query, null, false);
		$this->Search->filterQuery($query);

		return $query;
	}


	/**
	 * Overview method
	 *
	 * @return void
	 * @throws \Exception
	 */
	public function overview(): void {
		$this->Authorization->ensure('read');

		$query = $this->getOverviewQuery();

		$paginated = $this->paginate['enabled'];
		$pageTemplatesGroupdByPageRole = [];
		if ($paginated) {
			$pageTemplates = $this->paginate($query);
		}
		else {
			$pageTemplates = $this->Categories->groupResult($query)->all();
			$pageTemplatesGroupdByPageRole = $pageTemplates->toArray();
		}

		$this->set([
			'pageTemplates' => $pageTemplates,
			'pageTemplatesGroupdByPageRole' => $pageTemplatesGroupdByPageRole,
			'attributes' => $this->PageTemplates->getAttributes(),
			'paginated' => $paginated,
		]);
	}


	/**
	 * Add method
	 *
	 * @return void
	 * @throws \Exception
	 */
	public function add(): void {
		$this->Authorization->ensure('create');

		$pageRoleId = $this->request->getParam('pageRoleId') ?? $this->Categories->getSelectedCategory();
		if (is_numeric($pageRoleId)) {
			$pageRoleId = (int)$pageRoleId;
		}
		else {
			$pageRoleId = key($this->Categories->getCategories());
		}

		$pageTemplate = $this->PageTemplates->newDefaultEntity([
			'mediaElementAssignments' => [],
			'pageRoleId' => $pageRoleId,
		]);

		if ($this->request->is('post')) {
			$this->save($pageTemplate);
		}

		$this->setViewVars($pageTemplate);
	}


	/**
	 * Edit method
	 *
	 * @param int $id Page template id.
	 * @return \Cake\Http\Response|void
	 * @throws \Exception
	 */
	public function edit(int $id) {
		$this->Authorization->ensure('update');

		/**
		 * @var \Awyiss\Model\Entity\PageTemplate $pageTemplate
		 * @uses \Awyiss\Model\Behavior\MediaAssignmentBehavior::findMediaAssignments()
		 * @uses \Awyiss\Model\Behavior\MediaElementAssignmentBehavior::findMediaElementAssignments()
		 * @uses \Awyiss\Model\Table::findTranslations()
		 */
		$pageTemplate = $this->PageTemplates
			->findById($id)
			->find('translations')
			->find('mediaAssignments')
			->find('mediaElementAssignments')
			->contain(['ContentAreas'])
			->first()
		;
		if (!$pageTemplate) {
			return $this->recordNotFoundResponse();
		}

		if ($this->request->is(['patch', 'post', 'put'])) {
			$this->save($pageTemplate, 'edit');
		}

		$this->setViewVars($pageTemplate);
	}


	/**
	 * Delete method
	 *
	 * @param int $id
	 * @return Response
	 * @throws \Exception
	 */
	public function delete(int $id): Response {
		$this->Authorization->ensure('delete');

		$this->request->allowMethod(['post', 'delete']);

		/** @var PageTemplate $pageTemplate */
		$pageTemplate = $this->PageTemplates->findById($id)->first();
		if (!$pageTemplate) {
			return $this->recordNotFoundResponse();
		}

		if ($this->PageTemplates->delete($pageTemplate)) {
			if (!$this->request->is('ajax')) {
				$this->Flash->success(__('delete_succeeded'));
			}
		}
		else {
			if (!$this->request->is('ajax')) {
				$this->Flash->error(__('delete_failed'));
				foreach ($pageTemplate->getError('_general') as $error) {
					$this->Flash->error($error);
				}
			}
		}


		return $this->redirect(['action' => 'overview']);
	}


	/**
	 * @param PageTemplate $pageTemplate
	 * @param string $method
	 * @return void
	 */
	protected function save(PageTemplate $pageTemplate, string $method = 'add'): void {
		$associated = [];
		if ($this->PageTemplates->hasAttributes()) {
			$associated[] = $this->PageTemplates->getAttributesTableName(true);
			$pageTemplate->setAccess('attributes', true);
		}

		$requestData = $this->request->getData();
		$isNewsletterPageTemplate = $this->isNewsletterPageTemplate($pageTemplate, $requestData);
		$templateAssignmentField = $isNewsletterPageTemplate ? 'newsletterContentTemplateContentAreas' : 'contentTemplateContentAreas';
		$otherTemplateAssignmentField = $isNewsletterPageTemplate ? 'contentTemplateContentAreas' : 'newsletterContentTemplateContentAreas';

		if (!empty($requestData['contentAreas'])) {
			$requestData['contentAreas'] = array_values(array_filter($requestData['contentAreas'], function (array $element) {
				return !empty($element['id']);
			}));

			$systemOrder = 1;
			array_walk($requestData['contentAreas'], function (array &$contentArea) use (&$systemOrder): void {
				$contentArea['_joinData']['systemOrder'] = $systemOrder;
				$systemOrder++;
			});
		}

		$templateAssignments = $requestData[ $templateAssignmentField ] ?? [];
		$contentAreaIds = array_column($requestData['contentAreas'] ?? [], 'id');
		if ($templateAssignments && $contentAreaIds) {
			$templateAssignments = array_merge(...$templateAssignments);
			$templateIdField = $isNewsletterPageTemplate ? 'newsletterContentTemplateId' : 'contentTemplateId';
			$templateAssignments = array_filter(
				$templateAssignments,
				fn(array $element) => !empty($element[ $templateIdField ]) && in_array($element['contentAreaId'], $contentAreaIds)
			);
		}
		else {
			$templateAssignments = [];
		}
		$requestData[ $templateAssignmentField ] = $templateAssignments;
		$requestData[ $otherTemplateAssignmentField ] = [];

		$this->PageTemplates->patchEntity($pageTemplate, $requestData, [
			'associated' => array_merge($associated, [
				'ContentAreas' => [
					'fields' => ['_joinData'],
					'associated' => [
						'_joinData',
					],
				],
				'ContentTemplateContentAreas' => [
					'fields' => ['contentTemplateId', 'contentAreaId'],
				],
				'NewsletterContentTemplateContentAreas' => [
					'fields' => ['newsletterContentTemplateId', 'contentAreaId'],
				],
			]),
			'validate' => !$this->request->getData('reloadForm'),
		]);


		if (!$this->request->getData('reloadForm')) { //reloadForm is set when we need to reload options based on current values
			$saveAsCopy = (bool)$this->request->getData('saveAsCopy');

			if ($this->PageTemplates->save($pageTemplate, ['asCopy' => $saveAsCopy])) {
				if (!$this->request->is('ajax')) {
					$this->Flash->success(__(($saveAsCopy ? 'add' : $method) . '_succeeded'));
				}

				if ($this->request->getData('submitType') == 'submitClose') {
					throw new RedirectException(Router::url([
						'action' => 'overview',
						'pageRoleId' => $pageTemplate->pageRoleId,
						'page' => $this->Paginate->calculateEntityPagePosition($pageTemplate),
					], true), 302);
				}

				throw new RedirectException(Router::url(['action' => 'edit', 'id' => $pageTemplate->id], true), 302);
			}

			if (!$this->request->is('ajax')) {
				$this->Flash->error(__(($saveAsCopy ? 'add' : $method) . '_failed'));
				foreach ($pageTemplate->getError('_general') as $error) {
					$this->Flash->error($error);
				}
			}
		}

		$this->Categories->ensurePossibleCategory($pageTemplate);
	}


	/**
	 * @param \Awyiss\Model\Entity\PageTemplate $pageTemplate
	 * @return void
	 */
	protected function setViewVars(PageTemplate $pageTemplate): void {
		$isNewsletterPageTemplate = $this->isNewsletterPageTemplate($pageTemplate);
		$query = $this->PageTemplates->ContentAreas->find();
		$templateAssociation = $isNewsletterPageTemplate ? 'NewsletterContentTemplates' : 'ContentTemplates';
		$templateThroughTable = $isNewsletterPageTemplate ? 'NewsletterContentTemplateContentAreas' : 'ContentTemplateContentAreas';
		$templateProperty = lcfirst($templateAssociation);

		if ($pageTemplate->contentAreas && !$pageTemplate->isNew()) {
			$query
				->orderByAsc(
					$query
						->func()
						->coalesce([
							'ContentAreas_title_translation.content' => 'literal',
							'ContentAreas.title' => 'literal',
						])
				)
				->orderByAsc('ContentAreas_title_translation.content')
				->orderByAsc('ContentAreas.title')
			;

			$query
				->contain([
					$templateAssociation => function (SelectQuery $query) use ($pageTemplate, $templateThroughTable) {
						return $query->where([$templateThroughTable . '.pageTemplateId' => $pageTemplate->id]);
					},
				])
				->formatResults(function (CollectionInterface $collection) use ($templateProperty): CollectionInterface {
					return $collection->map(function ($row) use ($templateProperty) {
						/** @var \Awyiss\Model\Entity\ContentArea $row */
						if (!is_array($row->{$templateProperty})) {
							return $row;
						}

						$row->{$templateProperty} = collection($row->{$templateProperty})->indexBy('id')->toArray();

						return $row;
					});
				})
			;
		}

		$contentAreas = $query->all()->toArray();

		/** @uses \Awyiss\Model\Table::findTranslations() */
		$contentTemplates = $this->PageTemplates->ContentAreas->ContentTemplates
			->find('translations')
			->all()
			->toArray()
		;
		$newsletterContentTemplates = $this->PageTemplates->ContentAreas->NewsletterContentTemplates
			->find('translations')
			->all()
			->toArray()
		;

		$this->set([
			'pageTemplate' => $pageTemplate,
			'contentAreas' => $contentAreas,
			'contentTemplates' => $contentTemplates,
			'isNewsletterPageTemplate' => $isNewsletterPageTemplate,
			'newsletterContentTemplates' => $newsletterContentTemplates,
		]);
	}


	/**
	 * Returns whether the page template uses the newsletter page role.
	 *
	 * @param \Awyiss\Model\Entity\PageTemplate $pageTemplate
	 * @param array $requestData
	 * @return bool
	 */
	protected function isNewsletterPageTemplate(PageTemplate $pageTemplate, array $requestData = []): bool {
		$pageRoleId = $requestData['pageRoleId'] ?? $pageTemplate->pageRoleId;
		if ($pageRoleId instanceof BackedEnum) {
			$pageRoleId = $pageRoleId->value;
		}

		/** @var class-string<\Awyiss\Model\Enum\PageRoleEnumInterface> $pageRoleEnum */
		$pageRoleEnum = App::className('PageRole', 'Model/Enum');
		$newsletterPageRole = $pageRoleEnum::tryFromName('newsletter');

		return $newsletterPageRole !== null && (int)$pageRoleId === $newsletterPageRole->value;
	}
}
