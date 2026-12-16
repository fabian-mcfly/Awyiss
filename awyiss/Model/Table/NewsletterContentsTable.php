<?php declare(strict_types=1);


namespace Awyiss\Model\Table;


use Awyiss\Core\App;
use Awyiss\Model\Entity\NewsletterContent;
use Awyiss\Model\Entity\NewsletterContentTemplate;
use Awyiss\Model\Table;
use Awyiss\ORM\RulesChecker;
use Awyiss\Routing\Router;
use Awyiss\Utility\Content\ColumnSystem\TableColumnSystem;
use Awyiss\Validation\Validator;
use Cake\Datasource\Exception\InvalidPrimaryKeyException;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker as BaseRulesChecker;
use Cake\Validation\Validator as BaseValidator;
use Exception;
use ScssPhp\ScssPhp\Exception\SassException;
use SplFileInfo;


/**
 * Newsletter contents model.
 *
 * @property \Awyiss\Model\Table\ContentAreasTable&\Awyiss\ORM\Association\BelongsTo $ContentAreas
 * @property \Awyiss\Model\Table\NewsletterContentTemplatesTable&\Awyiss\ORM\Association\BelongsTo $NewsletterContentTemplates
 * @property \Awyiss\Model\Table\NewslettersTable&\Awyiss\ORM\Association\BelongsTo $Newsletters
 * @property \Awyiss\Model\Table\NewsletterContentsTable&\Awyiss\ORM\Association\BelongsTo $ParentNewsletterContents
 * @property \Awyiss\Model\Table\NewsletterContentsTable&\Awyiss\ORM\Association\HasMany $ChildNewsletterContents
 * @method \Awyiss\Model\Entity\NewsletterContent newDefaultEntity(array $additionalData = [], array $options = [])
 * @method \Cake\Collection\CollectionInterface|null getNestedChildren(\Cake\Datasource\EntityInterface $entity, array $options = [], int $currentLevel = 0)
 * @method \Cake\Collection\CollectionInterface|null getChildren(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \Awyiss\Model\Entity\NewsletterContent getParent(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \Cake\Collection\CollectionInterface|null getParents(\Cake\Datasource\EntityInterface $entity, array $options = [], int $currentLevel = 0)
 * @method \Cake\Collection\CollectionInterface getPossibleParents(\Awyiss\Model\Entity $entity, \Cake\Collection\CollectionInterface $threadedEntities)
 * @noinspection PhpUnnecessaryFullyQualifiedNameInspection
 * @noinspection PhpFullyQualifiedNameUsageInspection
 */
class NewsletterContentsTable extends Table {
	/**
	 * @inheritDoc
	 */
	public const string TABLE = 'newsletter_contents';


	/**
	 * @inheritDoc
	 */
	protected array $categories = [
		'allowAggregation' => false,
		'associationName' => 'Newsletters',
		'enabled' => true,
		'field' => 'pageId',
		'identifier' => 'page',
	];
	/**
	 * @var array The column indents
	 */
	protected array $columnIndents;
	/**
	 * @var array ColumnSystem configuration.
	 */
	protected array $columnSystem = [
		'className' => TableColumnSystem::class,
		'maxColumns' => 4,
	];
	/**
	 * @var array The column widths
	 */
	protected array $columnWidths;
	/**
	 * @inheritDoc
	 */
	protected array $nest = [
		'enabled' => true,
		'relatedColumns' => ['pageId', 'contentAreaId'],
	];
	/**
	 * @inheritDoc
	 */
	protected array $search = [
		'blocklistedColumns' => ['pageId'],
	];
	/**
	 * @inheritDoc
	 */
	protected array $systemOrder = [
		'relatedColumns' => ['pageId', 'contentAreaId', 'parentId'],
	];


	/**
	 * @inheritDoc
	 */
	public function initialize(array $config): void {
		$this->customConfigProperties[] = 'columnSystem';

		parent::initialize($config);

		$this->initializeColumnSystem();
	}


	/**
	 * @inheritDoc
	 */
	public function initializeAssociations(): void {
		$this->belongsTo('ContentAreas', [
			'foreignKey' => 'contentAreaId',
			'joinType' => 'INNER',
			'propertyName' => 'contentArea',
		]);

		$this->belongsTo('NewsletterContentTemplates', [
			'foreignKey' => 'newsletterContentTemplateId',
			'propertyName' => 'newsletterContentTemplate',
		]);

		$this->belongsTo('Newsletters', [
			'foreignKey' => 'pageId',
			'propertyName' => 'newsletter',
		]);
	}


	/**
	 * Returns the configured ColumnSystem class.
	 *
	 * @return class-string<\Awyiss\Utility\Content\ColumnSystem\ColumnSystemInterface>
	 */
	public function getColumnSystemClass(): string {
		return $this->columnSystem['className'];
	}


	/**
	 * Returns all configured newsletter column widths.
	 *
	 * @return array
	 */
	public function getColumnWidths(): array {
		return $this->columnWidths;
	}


	/**
	 * Returns all configured newsletter column indents.
	 *
	 * @return array
	 */
	public function getColumnIndents(): array {
		return $this->columnIndents;
	}


	/**
	 * Initializes the configured ColumnSystem and its cached column objects.
	 *
	 * @return void
	 */
	protected function initializeColumnSystem(): void {
		/** @var class-string<\Awyiss\Utility\Content\ColumnSystem\ColumnSystemInterface> $className */
		$className = $this->columnSystem['className'];
		$className::setMaxDenominator($this->columnSystem['maxColumns']);

		$this->columnWidths = $className::getColumnWidths();
		$this->columnIndents = $className::getColumnIndents();
	}


	/**
	 * @inheritDoc
	 * @noinspection DuplicatedCode
	 */
	public function validationDefault(BaseValidator $validator): BaseValidator {
		parent::validationDefault($validator);


		$validator->requirePresence([
			'pageId',
			'contentAreaId',
			'newsletterContentTemplateId',
		], 'create');


		$validator->add('id', [
			'isInteger' => ['rule' => 'isInteger'],
			'maxLength' => ['rule' => ['maxLength', 11]],
		]);


		$validator->notEmptyString('pageId');
		$validator->add('pageId', [
			'isInteger' => ['rule' => 'isInteger'],
			'maxLength' => ['rule' => ['maxLength', 11]],
		]);


		$validator->add('parentId', [
			'isInteger' => ['rule' => 'isInteger'],
			'maxLength' => ['rule' => ['maxLength', 11]],
		]);


		$validator->add('title', [
			'isScalar' => ['rule' => 'isScalar'],
			'notBoolean' => ['rule' => 'notBoolean'],
			'maxLength' => ['rule' => ['maxLength', 255]],
		]);


		$validator->add('titleTag', [
			'isScalar' => ['rule' => 'isScalar'],
			'notBoolean' => ['rule' => 'notBoolean'],
			'maxLength' => ['rule' => ['maxLength', 2]],
		]);


		$validator->add('subtitle', [
			'isScalar' => ['rule' => 'isScalar'],
			'notBoolean' => ['rule' => 'notBoolean'],
			'maxLength' => ['rule' => ['maxLength', 255]],
		]);


		$validator->add('subtitleTag', [
			'isScalar' => ['rule' => 'isScalar'],
			'notBoolean' => ['rule' => 'notBoolean'],
			'maxLength' => ['rule' => ['maxLength', 2]],
		]);


		$validator->add('text', [
			'isScalar' => ['rule' => 'isScalar'],
			'notBoolean' => ['rule' => 'notBoolean'],
			'maxLengthBytes' => ['rule' => ['maxLengthBytes', 65535]],
		]);


		$validator->add('link', [
			'isScalar' => ['rule' => 'isScalar'],
			'notBoolean' => ['rule' => 'notBoolean'],
			'maxLength' => ['rule' => ['maxLength', 255]],
		]);


		$validator->notEmptyString('contentAreaId');
		$validator->add('contentAreaId', [
			'isInteger' => ['rule' => 'isInteger'],
			'maxLength' => ['rule' => ['maxLength', 11]],
		]);


		$validator->notEmptyString('newsletterContentTemplateId');
		$validator->add('newsletterContentTemplateId', [
			'isInteger' => ['rule' => 'isInteger'],
			'maxLength' => ['rule' => ['maxLength', 11]],
		]);


		$validator->add('columnWidth', [
			'inList' => [
				'rule' => [
					'inList',
					array_keys($this->getColumnWidths()),
				],
			],
		]);


		$validator->add('columnIndent', [
			'inList' => [
				'rule' => [
					'inList',
					array_keys($this->getColumnIndents()),
				],
			],
		]);


		$validator->add('columnLast', [
			'boolean' => ['rule' => 'boolean'],
		]);


		$validator->add('cssClass', [
			'isScalar' => ['rule' => 'isScalar'],
			'notBoolean' => ['rule' => 'notBoolean'],
			'maxLength' => ['rule' => ['maxLength', 255]],
		]);


		$validator->add('css', [
			'isScalar' => ['rule' => 'isScalar'],
			'notBoolean' => ['rule' => 'notBoolean'],
			'maxLengthBytes' => ['rule' => ['maxLengthBytes', 65535]],
		]);


		$validator->add('systemOrder', [
			'isInteger' => ['rule' => 'isInteger'],
			'maxLength' => ['rule' => ['maxLength', 11]],
		]);


		$validator->add('active', [
			'boolean' => ['rule' => 'boolean'],
		]);


		$validator->add('deleted', [
			'boolean' => ['rule' => 'boolean'],
		]);


		return $validator;
	}


	/**
	 * Returns a RulesChecker object after modifying the one that was supplied.
	 *
	 * @param \Awyiss\ORM\RulesChecker|\Cake\ORM\RulesChecker $rules The rules object to be modified.
	 * @return \Awyiss\ORM\RulesChecker
	 * @noinspection DuplicatedCode
	 */
	public function buildRules(RulesChecker|BaseRulesChecker $rules): BaseRulesChecker {
		$rules->add(function (NewsletterContent $entity): bool {
			// Retrieve the page and the assigned page template.
			try {
				/** @var \Awyiss\Model\Entity\Newsletter $newsletter */
				$newsletter = $this->Newsletters->get($entity->pageId, contain: [
					'PageTemplates',
				]);
			}
			catch (RecordNotFoundException | InvalidPrimaryKeyException) {
				$entity->setError('pageId', [
					'validPageId' => __df($this->getI18nDomain(), 'Validation', 'error_valid_page_id'),
				]);

				return false;
			}


			/*
			 * Retrieve the template of the current entity
			 * This works as an existsIn-like rule
			 */
			try {
				/** @var \Awyiss\Model\Entity\NewsletterContentTemplate $newsletterContentTemplate */
				$newsletterContentTemplate = $this->NewsletterContentTemplates->get(
					$entity->newsletterContentTemplateId,
					contain: [
						'ContentAreas' => [
							'queryBuilder' => function (SelectQuery $query) use ($newsletter) {
								return $query->where([
									'NewsletterContentTemplateContentAreas.pageTemplateId' => $newsletter->pageTemplateId,
								]);
							},
						],
						'NewsletterContentTemplateElements',
					],
				);
			}
			catch (RecordNotFoundException | InvalidPrimaryKeyException) {
				$entity->setError('newsletterContentTemplateId', [
					'validNewsletterContentTemplateId' => __df(
						$this->getI18nDomain(),
						'Validation',
						'error_valid_content_template_id'
					),
				]);

				return false;
			}


			// Content Area not found in the content template
			if (!in_array($entity->contentAreaId, array_column($newsletterContentTemplate->contentAreas, 'id'))) {
				$entity->setError('contentAreaId', [
					'validContentAreaId' => __df($this->getI18nDomain(), 'Validation', 'error_valid_content_area_id'),
				]);

				return false;
			}


			// Make sure that all children of the current entity can be moved to the target content area as well
			if (!$this->childrenCanBeMoved($entity, $newsletter->pageTemplateId)) {
				$entity->setError('contentAreaId', [
					'validContentAreaIdForChildren' => __df(
						$this->getI18nDomain(),
						'Validation',
						'error_valid_content_area_id_for_children'
					),
				]);

				return false;
			}


			/** @var \Awyiss\Validation\Validator $validator */
			$validator = new $this->_validatorClass();
			$validator->setI18nDomain($this->getI18nDomain());

			$data = $entity->extract();
			if (!empty($entity->attributes)) {
				/** @var \Awyiss\Validation\Validator $attributesValidator */
				$attributesValidator = new $this->_validatorClass();
				$attributesValidator->setI18nDomain($this->getI18nDomain());

				$data['attributes'] = $entity->attributes->extract();
			}

			$this->validateInputFields(
				$entity,
				$validator,
				$attributesValidator ?? null,
				$newsletterContentTemplate
			);

			//Validate the entity using the
			$errors = $validator->validate($data, $entity->isNew());

			if ($this->hasAttributes() && !empty($errors['attributes'])) {
				$entity->attributes->setErrors($errors['attributes']);
			}

			$entity->setErrors($errors);


			return empty($errors);
		}, 'validNewsletterContentArea');


		$rules->add(function (NewsletterContent $entity): bool {
			/** @var \Awyiss\Utility\Content\ColumnSystem\ColumnInterface $width */
			$width = $entity->column['width'];
			/** @var \Awyiss\Utility\Content\ColumnSystem\ColumnInterface $indent */
			$indent = $entity->column['indent'];

			$totalWidth = $width->getPercentage() + ($indent?->getPercentage() ?? 0);

			if ($totalWidth > 1) {
				return false;
			}

			return true;
		}, 'validWidthIndentCombination', [
			'errorField' => '_general',
			'message' => __df($this->getI18nDomain(), 'Validation', 'error_valid_width_indent_combination'),
		]);


		$rules->add(
			function (NewsletterContent $entity): bool {
				if (empty($entity->css) || !$entity->isDirty('css')) {
					return true;
				}

				// Replace any Windows line endings with Unix line endings
				$entity->css = str_replace("\r\n", "\n", $entity->css);

				if ($entity->hasOriginal('css') && $entity->getOriginal('css') === $entity->css) {
					return true;
				}

				// If there's an @import rule, the SCSS is invalid
				if (str_contains($entity->css, '@import')) {
					return false;
				}

				// compileScss requires a \SplFileInfo instance and the file needs to have the `.scss` extension
				$tempFileName = tempnam(sys_get_temp_dir(), 'awyiss_scss_');
				rename($tempFileName, $tempFileName . '.scss');
				$tempFileName .= '.scss';
				file_put_contents($tempFileName, '#NewsletterContent { ' . PHP_EOL . $entity->css . PHP_EOL . ' }');
				$tempFile = new SplFileInfo($tempFileName);

				ob_start();
				/** @var class-string<\Awyiss\Utility\Design\ScssCompiler> $compilerClass */
				$compilerClass = App::className('ScssCompiler', 'Utility/Design');
				try {
					/** @var \Awyiss\Middleware\DesignMiddleware $designMiddleware */
					$designMiddleware = Router::getRequest()->getAttribute('design');
					$css = $compilerClass::compileScss(
						$tempFile,
						ROOT . DS . CUSTOM_DIR . DS . 'asset' . DS,
						$designMiddleware?->getDesignVariables() ?? [],
						true
					);
				}
				catch (Exception | SassException) {
					$css = false;
				}
				ob_end_clean();

				unlink($tempFile->getRealPath());

				return $css !== false;
			},
			'validCss',
			[
				'errorField' => 'css',
			]
		);


		return $rules;
	}


	/**
	 * Checks if all children of the current entity can be moved to the target content area.
	 *
	 * @param \Awyiss\Model\Entity\NewsletterContent $entity
	 * @param int $pageTemplateId
	 * @return bool
	 */
	protected function childrenCanBeMoved(NewsletterContent $entity, int $pageTemplateId): bool {
		if ($entity->isNew()) {
			return true;
		}

		// Get all children of the current entity
		$children = $entity->getNestedChildren([
			'contain' => [
				'NewsletterContentTemplates' => [
					'ContentAreas' => [
						'queryBuilder' => function (SelectQuery $query) use ($entity, $pageTemplateId) {
							return $query->where([
								'NewsletterContentTemplateContentAreas.contentAreaId' => $entity->contentAreaId,
								'NewsletterContentTemplateContentAreas.pageTemplateId' => $pageTemplateId,
							]);
						},
					],
				],
			],
		]);

		/** @var \Awyiss\Model\Entity\NewsletterContent $child */
		foreach ($children as $child) {
			if (!$child->newsletterContentTemplate?->contentAreas) {
				return false;
			}
		}

		return true;
	}


	/**
	 * Disables cascade callbacks for child newsletter contents.
	 *
	 * @return void
	 */
	public function disableCascadeCallbacks(): void {
		/** @noinspection PhpUndefinedMethodInspection */
		$this->ChildNewsletterContents->setDependent(false)->setCascadeCallbacks(false);
	}


	/**
	 * Enables cascade callbacks for child newsletter contents.
	 *
	 * @return void
	 */
	public function enableCascadeCallbacks(): void {
		/** @noinspection PhpUndefinedMethodInspection */
		$this->ChildNewsletterContents->setDependent(true)->setCascadeCallbacks(true);
	}


	/**
	 * Adds validation rules for assigned and unassigned newsletter template elements and attributes.
	 *
	 * @param \Awyiss\Model\Entity\NewsletterContent $entity
	 * @param \Awyiss\Validation\Validator $validator
	 * @param \Awyiss\Validation\Validator|null $attributesValidator
	 * @param \Awyiss\Model\Entity\NewsletterContentTemplate $newsletterContentTemplate
	 * @return void
	 */
	protected function validateInputFields(
		NewsletterContent $entity,
		Validator $validator,
		?Validator $attributesValidator,
		NewsletterContentTemplate $newsletterContentTemplate
	): void {
		$newsletterContentAttributes = $this->NewsletterContentTemplates->getAvailableNewsletterContentAttributes();
		$newsletterContentAttributes = array_column($newsletterContentAttributes, null, 'identifier');

		$this->validateAssignedElements(
			$newsletterContentTemplate,
			$entity,
			$validator,
			$newsletterContentAttributes,
			$attributesValidator
		);

		$this->validateUnassignedElements($newsletterContentTemplate, $entity, $validator);

		if (isset($attributesValidator)) {
			$this->validateUnassignedAttributes(
				$newsletterContentTemplate,
				$entity,
				$newsletterContentAttributes,
				$attributesValidator
			);

			if ($attributesValidator->count()) {
				$validator->addNested('attributes', $attributesValidator);
			}
		}
	}


	/**
	 * Adds validation rules for assigned newsletter template elements.
	 *
	 * @param \Awyiss\Model\Entity\NewsletterContentTemplate $newsletterContentTemplate
	 * @param \Awyiss\Model\Entity\NewsletterContent $entity
	 * @param \Awyiss\Validation\Validator $validator
	 * @param array $newsletterContentAttributes
	 * @param \Awyiss\Validation\Validator|null $attributesValidator
	 * @return void
	 */
	protected function validateAssignedElements(
		NewsletterContentTemplate $newsletterContentTemplate,
		NewsletterContent $entity,
		Validator $validator,
		array $newsletterContentAttributes,
		?Validator $attributesValidator
	): void {
		foreach ($newsletterContentTemplate->newsletterContentTemplateElements as $newsletterContentTemplateElement) {
			if (!str_starts_with($newsletterContentTemplateElement->identifier, 'attributes.')) {
				if ($newsletterContentTemplateElement->required === true) {
					$validator
						->requirePresence($newsletterContentTemplateElement->identifier)
						->notEmptyString($newsletterContentTemplateElement->identifier)
					;
				}

				continue;
			}

			if (!$attributesValidator) {
				continue;
			}

			$identifier = substr($newsletterContentTemplateElement->identifier, 11);
			if ($entity->attributes->getError($identifier)) {
				continue;
			}

			if ($newsletterContentTemplateElement->required === true) {
				$attributesValidator->requirePresence($identifier);

				switch ($newsletterContentAttributes[ $identifier ]['inputType']) {
					case 'checkbox':
						$attributesValidator->add($identifier, [
							'checkboxChecked' => [
								'rule' => ['equalTo', true],
							],
						]);
						break;
					default:
						$attributesValidator->notEmptyString($identifier);
				}
			}
		}
	}


	/**
	 * Adds validation rules for attributes not assigned to the newsletter template.
	 *
	 * @param \Awyiss\Model\Entity\NewsletterContentTemplate $newsletterContentTemplate
	 * @param \Awyiss\Model\Entity\NewsletterContent $entity
	 * @param array $newsletterContentAttributes
	 * @param \Awyiss\Validation\Validator $attributesValidator
	 * @return void
	 */
	protected function validateUnassignedAttributes(
		NewsletterContentTemplate $newsletterContentTemplate,
		NewsletterContent $entity,
		array $newsletterContentAttributes,
		Validator $attributesValidator
	): void {
		$attributes = array_keys($newsletterContentAttributes);

		foreach (
			array_diff(
				$attributes,
				$this->NewsletterContentTemplates->getAssignedNewsletterContentAttributes($newsletterContentTemplate)
			) as $element
		) {
			if (!$entity->attributes->isDirty($element)) {
				continue;
			}

			$attributesValidator->add($element, 'isEmpty', [
				'rule' => function (mixed $value): bool {
					return empty($value) && !in_array($value, [false, '0', 0], true);
				},
			]);
		}
	}


	/**
	 * Adds validation rules for unassigned newsletter template elements.
	 *
	 * @param \Awyiss\Model\Entity\NewsletterContentTemplate $newsletterContentTemplate
	 * @param \Awyiss\Model\Entity\NewsletterContent $entity
	 * @param \Awyiss\Validation\Validator $validator
	 * @return void
	 */
	protected function validateUnassignedElements(
		NewsletterContentTemplate $newsletterContentTemplate,
		NewsletterContent $entity,
		Validator $validator
	): void {
		foreach (
			array_diff(
				array_keys($this->NewsletterContentTemplates->getAvailableNewsletterContentElements()),
				array_column($newsletterContentTemplate->newsletterContentTemplateElements, 'identifier')
			) as $element
		) {
			if ($entity->getError($element)) {
				continue;
			}

			if ($element === 'columnWidth') {
				$columnWidths = $this->getColumnWidths();

				$validator->add($element, [
					'equalTo' => [
						'rule' => ['equalTo', key($columnWidths)],
					],
				]);

				continue;
			}

			if ($element === 'columnLast') {
				$validator->add($element, [
					'equalTo' => [
						'rule' => ['equalTo', false],
					],
				]);

				continue;
			}

			$validator->add($element, 'isEmpty', [
				'rule' => function (mixed $value): bool {
					return empty($value) && !in_array($value, [false, '0', 0], true);
				},
			]);
		}
	}


	/**
	 * Get possible field values for the search form.
	 *
	 * @param string $column
	 * @param string|null $type
	 * @return array|null
	 * @throws \ReflectionException
	 */
	public function getPossibleFieldValues(string $column, ?string $type = null): ?array {
		if ($column === 'newsletterContentTemplateId') {
			return $this->NewsletterContentTemplates
				->find('list', valueField: 'label')
				->toArray()
			;
		}

		return $this->getBehavior('Search')->getPossibleFieldValues($column, $type);
	}
}
