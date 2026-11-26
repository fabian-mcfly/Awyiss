<?php declare(strict_types=1);


namespace Awyiss\Controller\Backend;


use Awyiss\Annotation\NoDirectAccess;
use Awyiss\Controller\BackendController as Controller;
use Awyiss\Core\App;
use Awyiss\Model\Entity\NewsletterContentTemplate;
use Awyiss\Routing\Router;
use Awyiss\Utility\Content\ColumnSystem\ColumnInterface;
use Cake\Http\Exception\RedirectException;
use Cake\Http\Response;
use Cake\ORM\Query\SelectQuery;
use RuntimeException;


/**
 * Newsletter Content Templates controller.
 *
 * @property \Awyiss\Model\Table\NewsletterContentTemplatesTable $NewsletterContentTemplates
 */
class NewsletterContentTemplatesController extends Controller {
	/**
	 * @inheritDoc
	 */
	protected array $paginate = [
		'enabled' => true,
		'defaultSortableFields' => ['usedForNewsletterContents'],
	];


	/**
	 * @inheritDoc
	 */
	#[NoDirectAccess]
	public function getOverviewQuery(): ?SelectQuery {
		/** @uses \Awyiss\Model\Table\NewsletterContentTemplatesTable::findWithUsages() */
		$query = $this->NewsletterContentTemplates->find('withUsages')->where($this->getOverviewWhere());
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
		$this->Authorization->ensure('read');

		$query = $this->getOverviewQuery();

		$paginated = $this->paginate['enabled'];
		if ($paginated) {
			$newsletterContentTemplates = $this->paginate($query);
		}
		else {
			$newsletterContentTemplates = $query->all();
		}

		$this->set([
			'newsletterContentTemplates' => $newsletterContentTemplates,
			'attributes' => $this->NewsletterContentTemplates->getAttributes(),
			'paginated' => $paginated,
		]);
	}


	/**
	 * Add method.
	 *
	 * @return void
	 * @throws \Exception
	 */
	public function add(): void {
		$this->Authorization->ensure('create');

		$newsletterContentTemplate = $this->NewsletterContentTemplates->newDefaultEntity([
			'mediaElementAssignments' => [],
		]);

		if ($this->request->is('post')) {
			$this->save($newsletterContentTemplate);
		}

		$this->setViewVars($newsletterContentTemplate);
	}


	/**
	 * Edit method.
	 *
	 * @param int $id
	 * @return \Cake\Http\Response|void
	 * @throws \Exception
	 */
	public function edit(int $id) {
		$this->Authorization->ensure('update');

		/**
		 * @var \Awyiss\Model\Entity\NewsletterContentTemplate $newsletterContentTemplate
		 * @uses \Awyiss\Model\Behavior\MediaAssignmentBehavior::findMediaAssignments()
		 * @uses \Awyiss\Model\Behavior\MediaElementAssignmentBehavior::findMediaElementAssignments()
		 * @uses \Awyiss\Model\Table::findTranslations()
		 */
		$newsletterContentTemplate = $this->NewsletterContentTemplates
			->findById($id)
			->find('translations')
			->find('mediaAssignments')
			->find('mediaElementAssignments')
			->contain([
				'ContentAreas',
				'NewsletterContentTemplateElements' => [
					'queryBuilder' => function (SelectQuery $query) {
						/** @uses \Awyiss\Model\Table::findTranslations() */
						return $query->find('translations');
					},
				],
			])
			->first()
		;

		if (!$newsletterContentTemplate) {
			$this->Flash->error(__('record_not_found'));

			return $this->redirect(['action' => 'overview']);
		}

		if ($this->request->is(['patch', 'post', 'put'])) {
			$this->save($newsletterContentTemplate, 'edit');
		}

		$this->setViewVars($newsletterContentTemplate);
	}


	/**
	 * Delete method.
	 *
	 * @param int $id
	 * @return \Cake\Http\Response
	 * @throws \Exception
	 */
	public function delete(int $id): Response {
		$this->Authorization->ensure('delete');

		$this->request->allowMethod(['post', 'delete']);

		/** @var \Awyiss\Model\Entity\NewsletterContentTemplate $newsletterContentTemplate */
		$newsletterContentTemplate = $this->NewsletterContentTemplates->findById($id)->first();
		if (!$newsletterContentTemplate) {
			$this->Flash->error(__('record_not_found'));

			return $this->redirect(['action' => 'overview']);
		}

		if ($this->NewsletterContentTemplates->delete($newsletterContentTemplate)) {
			if (!$this->request->is('ajax')) {
				$this->Flash->success(__('delete_succeeded'));
			}
		}
		else {
			if (!$this->request->is('ajax')) {
				$this->Flash->error(__('delete_failed'));
				foreach ($newsletterContentTemplate->getError('_general') as $error) {
					$this->Flash->error($error);
				}
			}
		}


		return $this->redirect(['action' => 'overview']);
	}


	/**
	 * @param \Awyiss\Model\Entity\NewsletterContentTemplate $newsletterContentTemplate
	 * @param string $method
	 * @return void
	 */
	protected function save(NewsletterContentTemplate $newsletterContentTemplate, string $method = 'add'): void {
		$associated = [];
		if ($this->NewsletterContentTemplates->hasAttributes()) {
			$associated[] = $this->NewsletterContentTemplates->getAttributesTableName(true);
			$newsletterContentTemplate->setAccess('attributes', true);
		}

		$requestData = $this->request->getData() + ['newsletterContentTemplateElements' => []];

		if (!empty($requestData['newsletterContentTemplateElements'])) {
			$requestData['newsletterContentTemplateElements'] = array_filter(
				$requestData['newsletterContentTemplateElements'],
				function ($element) {
					return !empty($element['identifier']);
				}
			);

			$requestData['newsletterContentTemplateElements'] = array_map(
				function ($element) {
					static $systemOrder = 1;

					$element['systemOrder'] = $systemOrder++;

					return $element;
				},
				$requestData['newsletterContentTemplateElements']
			);

			$request = $this->request->withData(
				'newsletterContentTemplateElements',
				$requestData['newsletterContentTemplateElements']
			);
			$this->setRequest($request);

			$associated[] = 'NewsletterContentTemplateElements';
		}

		$this->NewsletterContentTemplates->patchEntity($newsletterContentTemplate, $requestData, [
			'associated' => $associated,
			'validate' => !$this->request->getData('reloadForm'),
		]);

		$newsletterContentTemplate->set('contentAreas', []);
		if (!empty($requestData['contentAreas'])) {
			$contentAreas = collection(array_column($this->getNewsletterTemplates(), 'contentAreas'))->unfold();
			$contentAreas = $contentAreas->indexBy('id')->toArray();

			$throughTable = $this->NewsletterContentTemplates->ContentAreas->getThrough();
			$throughTable = $this->fetchTable($throughTable);
			foreach ($requestData['contentAreas'] as $contentAreaData) {
				if (empty($contentAreaData['contentAreaId'])) {
					continue;
				}

				$contentArea = clone $contentAreas[ $contentAreaData['contentAreaId'] ];
				unset($contentArea->_joinData);
				$contentArea->_joinData = $throughTable->newEntity([
					'pageTemplateId' => $contentAreaData['pageTemplateId'],
				]);

				$newsletterContentTemplate->contentAreas[] = $contentArea;
			}
		}

		if (!$this->request->getData('reloadForm')) {
			$saveAsCopy = (bool)$this->request->getData('saveAsCopy');

			if ($this->NewsletterContentTemplates->save($newsletterContentTemplate, ['asCopy' => $saveAsCopy])) {
				if (!$this->request->is('ajax')) {
					$this->Flash->success(__(($saveAsCopy ? 'add' : $method) . '_succeeded'));
				}

				if ($this->request->getData('submitType') === 'submitClose') {
					throw new RedirectException(Router::url([
						'action' => 'overview',
						'page' => $this->Paginate->calculateEntityPagePosition($newsletterContentTemplate),
					], true), 302);
				}

				throw new RedirectException(Router::url(['action' => 'edit', 'id' => $newsletterContentTemplate->id], true), 302);
			}

			if (!$this->request->is('ajax')) {
				$this->Flash->error(__(($saveAsCopy ? 'add' : $method) . '_failed'));
				foreach ($newsletterContentTemplate->getError('_general') as $error) {
					$this->Flash->error($error);
				}
			}
		}
	}


	/**
	 * Returns page templates assigned to the configured newsletter page role.
	 *
	 * @return array
	 */
	protected function getNewsletterTemplates(): array {
		static $newsletterTemplates;

		if (!isset($newsletterTemplates)) {
			/** @var class-string<\Awyiss\Model\Enum\PageRoleEnumInterface> $pageRoleEnum */
			$pageRoleEnum = App::className('PageRole', 'Model/Enum');
			$pageRole = $pageRoleEnum::tryFromName('newsletter');
			if (!$pageRole) {
				throw new RuntimeException('The newsletter page role is not configured.');
			}

			$newsletterTemplates = $this
				->fetchTable('PageTemplates')
				->find()
				->where(['pageRoleId' => $pageRole])
				->contain(['ContentAreas', 'PageRoles'])
				->all()
				->sortBy('pageRole.systemOrder', SORT_ASC)
			;
		}

		return $newsletterTemplates->toArray();
	}


	/**
	 * @param \Awyiss\Model\Entity\NewsletterContentTemplate $newsletterContentTemplate
	 * @return void
	 */
	protected function setViewVars(NewsletterContentTemplate $newsletterContentTemplate): void {
		$availableNewsletterContentElements = $this->NewsletterContentTemplates->getAvailableNewsletterContentElements();
		uksort($availableNewsletterContentElements, function ($a, $b) use ($newsletterContentTemplate) {
			$keys = array_keys($newsletterContentTemplate->newsletterContentTemplateElements ?? []);
			$aPos = array_search($a, $keys);
			$bPos = array_search($b, $keys);

			if ($aPos === false) {
				$aPos = PHP_INT_MAX;
			}

			if ($bPos === false) {
				$bPos = PHP_INT_MAX;
			}

			return $aPos <=> $bPos;
		});

		$availableNewsletterContentAttributes = $this->NewsletterContentTemplates->getAvailableNewsletterContentAttributes();
		uasort($availableNewsletterContentAttributes, function ($a, $b) use ($newsletterContentTemplate) {
			$keys = array_keys($newsletterContentTemplate->newsletterContentTemplateElements ?? []);
			$aIdentifier = 'attributes.' . $a['identifier'];
			$bIdentifier = 'attributes.' . $b['identifier'];

			$aPos = array_search($aIdentifier, $keys);
			$bPos = array_search($bIdentifier, $keys);

			// If $a is not found in the keys, set its position to a high value to sort it at the end
			if ($aPos === false) {
				$aPos = PHP_INT_MAX;
			}

			// Do the same for $b
			if ($bPos === false) {
				$bPos = PHP_INT_MAX;
			}

			// Compare the positions
			return $aPos <=> $bPos;
		});
		$availableNewsletterContentAttributes = array_column($availableNewsletterContentAttributes, null, 'identifier');

		$columnSpans = $this->NewsletterContentTemplates->NewsletterContentTemplateElements->getColumnSpans();
		$columnSpans = array_map(function (ColumnInterface $column): string {
			return $column->getLabel();
		}, $columnSpans);

		$this->set([
			'newsletterContentTemplate' => $newsletterContentTemplate,
			'availableNewsletterContentElements' => $availableNewsletterContentElements,
			'availableNewsletterContentAttributes' => $availableNewsletterContentAttributes,
			'availableFieldsets' => $this->NewsletterContentTemplates->getAvailableFieldsets(),
			'columnSpans' => $columnSpans,
			'newsletterTemplates' => $this->getNewsletterTemplates(),
		]);
	}
}
