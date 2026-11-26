<?php declare(strict_types=1);


namespace Awyiss\Model\Table;


use Awyiss\Annotation\MediaElementAssignable;
use Awyiss\Model\Entity\Attribute;
use Awyiss\Model\Entity\NewsletterContentTemplate;
use Awyiss\Model\Table;
use Awyiss\ORM\RulesChecker;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker as BaseRulesChecker;
use Cake\Validation\Validator;


/**
 * Newsletter content templates model.
 *
 * @property \Awyiss\Model\Table\NewsletterContentsTable&\Awyiss\ORM\Association\HasMany $NewsletterContents
 * @property \Awyiss\Model\Table\ContentAreasTable&\Awyiss\ORM\Association\BelongsToMany $ContentAreas
 * @property \Awyiss\Model\Table\NewsletterContentTemplateElementsTable&\Awyiss\ORM\Association\HasMany $NewsletterContentTemplateElements
 * @property \Awyiss\Model\Table\PageTemplatesTable&\Awyiss\ORM\Association\BelongsToMany $PageTemplates
 * @property \Awyiss\Model\Table\NewsletterContentTemplateContentAreasTable&\Awyiss\ORM\Association\HasMany $NewsletterContentTemplateContentAreas
 * @method \Awyiss\Model\Entity\NewsletterContentTemplate newDefaultEntity(array $additionalData = [], array $options = [])
 * @noinspection PhpUnnecessaryFullyQualifiedNameInspection
 */
#[MediaElementAssignable(MediaElementAssignable::ENTITY_LEVEL)]
class NewsletterContentTemplatesTable extends Table {
	/**
	 * @inheritDoc
	 */
	public const string TABLE = 'newsletter_content_templates';


	/**
	 * Available newsletter content elements.
	 * The key is the identifier of the element,
	 * the value is a boolean, indicating whether the element is optional.
	 *
	 * @var array<string, bool>
	 */
	protected array $availableNewsletterContentElements = [
		'active' => false,
		'newsletterContentTemplateId' => false,
		'languageShortcode' => false,
		'pageId' => false,
		'contentAreaId' => false,
		'parentId' => true,
		'systemOrder' => false,
		'cssClass' => true,
		'columnWidth' => true,
		'columnIndent' => true,
		'columnLast' => true,
		'title' => true,
		'titleTag' => true,
		'subtitle' => true,
		'subtitleTag' => true,
		'text' => true,
		'link' => true,
	];
	/**
	 * @var array<int, string>
	 */
	protected array $availableFieldsets = [
		'presentation',
		'conditions',
		'general',
		'content',
		'media',
		'attributes',
	];
	/**
	 * @var array<string, array<int, array{title: string, label: string, identifier: string, active: bool, type: string,
	 *     inputType:string}>>
	 */
	protected array $availableNewsletterContentAttributes = [
		'withInactive' => null,
		'active' => null,
	];
	/**
	 * @inheritDoc
	 */
	protected array $translate = [
		'fields' => ['title'],
	];


	/**
	 * @inheritDoc
	 */
	public function initializeAssociations(): void {
		$this->hasMany('NewsletterContents', [
			'cascadeCallbacks' => true,
			'dependent' => true,
			'foreignKey' => 'newsletterContentTemplateId',
		]);

		$this->belongsToMany('ContentAreas', [
			'foreignKey' => 'newsletterContentTemplateId',
			'propertyName' => 'contentAreas',
			'targetForeignKey' => 'contentAreaId',
			'through' => 'NewsletterContentTemplateContentAreas',
		]);

		$this->hasMany('NewsletterContentTemplateElements', [
			'cascadeCallbacks' => true,
			'dependent' => true,
			'foreignKey' => 'newsletterContentTemplateId',
			'propertyName' => 'newsletterContentTemplateElements',
			'saveStrategy' => 'replace',
		]);

		$this->belongsToMany('PageTemplates', [
			'foreignKey' => 'newsletterContentTemplateId',
			'targetForeignKey' => 'pageTemplateId',
			'propertyName' => 'pageTemplates',
			'through' => 'NewsletterContentTemplateContentAreas',
		]);
	}


	/**
	 * Finds newsletter templates together with their current content usage count.
	 *
	 * @param \Cake\ORM\Query\SelectQuery $query
	 * @return \Cake\ORM\Query\SelectQuery
	 */
	public function findWithUsages(SelectQuery $query): SelectQuery {
		return $query
			->enableAutoFields()
			->select([
				'usedForNewsletterContents' => $query->func()->count('NewsletterContents.id'),
			])
			->leftJoinWith('NewsletterContents', function (SelectQuery $query) {
				return $query->applyOptions([
					'attributes' => [
						'skip' => true,
					],
				]);
			})
			->groupBy('NewsletterContentTemplates.id')
		;
	}


	/**
	 * Returns the custom newsletter content attributes assigned to a newsletter template.
	 *
	 * @param \Awyiss\Model\Entity\NewsletterContentTemplate $newsletterContentTemplate
	 * @return array
	 */
	public function getAssignedNewsletterContentAttributes(NewsletterContentTemplate $newsletterContentTemplate): array {
		$availableNewsletterContentAttributes = $this->getAvailableNewsletterContentAttributes();

		if (!isset($newsletterContentTemplate->newsletterContentTemplateElements)) {
			//Load NewsletterContentTemplateAreas in case the entity is missing that key
			$this->loadInto($newsletterContentTemplate, [
				'NewsletterContentTemplateElements',
			]);
		}

		$newsletterContentElementIdentifiers = array_column($newsletterContentTemplate->newsletterContentTemplateElements, 'identifier');
		$assignedNewsletterContentAttributes = [];
		foreach ($availableNewsletterContentAttributes as $attribute) {
			if (in_array('attributes.' . $attribute['identifier'], $newsletterContentElementIdentifiers)) {
				$assignedNewsletterContentAttributes[] = $attribute['identifier'];
			}
		}


		return $assignedNewsletterContentAttributes;
	}


	/**
	 * Returns newsletter content attributes available to newsletter contents.
	 *
	 * @param bool $includeInactive
	 * @return array<int, array>
	 */
	public function getAvailableNewsletterContentAttributes(bool $includeInactive = false): array {
		$includeInactiveKey = $includeInactive ? 'withInactive' : 'active';

		if (isset($this->availableNewsletterContentAttributes [ $includeInactiveKey ])) {
			return $this->availableNewsletterContentAttributes [ $includeInactiveKey ];
		}

		/** @var \Awyiss\Model\Table\AttributesTable $attributesTable */
		$attributesTable = FactoryLocator::get('Table')->get('Attributes');
		$this->availableNewsletterContentAttributes[ $includeInactiveKey ] = $attributesTable
			->find($includeInactive ? 'all' : 'active')
			->where(['scope' => 'NewsletterContents'])
			->all()
			->indexBy('id')
			->map(
				function (Attribute $attribute): array {
					return [
						'title' => $attribute->title,
						'label' => $attribute->label,
						'identifier' => $attribute->identifier,
						'active' => $attribute->active,
						'type' => $attribute->type,
						'inputType' => $attribute->inputType,
					];
				}
			)
			->toArray()
		;


		return $this->availableNewsletterContentAttributes[ $includeInactiveKey ];
	}


	/**
	 * Returns the configured newsletter content element identifiers.
	 *
	 * @return array<string, bool>
	 */
	public function getAvailableNewsletterContentElements(): array {
		return $this->availableNewsletterContentElements;
	}


	/**
	 * Returns the configured newsletter template fieldsets.
	 *
	 * @return array<int, string>
	 */
	public function getAvailableFieldsets(): array {
		return $this->availableFieldsets;
	}


	/**
	 * @inheritDoc
	 * @noinspection DuplicatedCode
	 */
	public function validationDefault(Validator $validator): Validator {
		parent::validationDefault($validator);


		$validator->requirePresence([
			'title',
			'fileName',
		], 'create');


		$validator->add('id', [
			'isInteger' => ['rule' => 'isInteger'],
			'maxLength' => ['rule' => ['maxLength', 11]],
		]);


		$validator->notEmptyString('title');
		$validator->add('title', [
			'isScalar' => ['rule' => 'isScalar'],
			'notBoolean' => ['rule' => 'notBoolean'],
			'maxLength' => ['rule' => ['maxLength', 100]],
			'notBlank' => ['rule' => 'notBlank'],
		]);


		$validator->notEmptyString('fileName');
		$validator->add('fileName', [
			'ascii' => ['rule' => 'ascii'],
			'maxLength' => ['rule' => ['maxLength', 100]],
			'notBlank' => ['rule' => 'notBlank'],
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
	 * @param \Awyiss\ORM\RulesChecker|BaseRulesChecker $rules The rules object to be modified.
	 * @return \Awyiss\ORM\RulesChecker
	 * @noinspection DuplicatedCode
	 */
	public function buildRules(RulesChecker|BaseRulesChecker $rules): RulesChecker {
		$rules->add($rules->isUnique(['fileName']), 'fileNameUnique', [
			'errorField' => 'fileName',
			'message' => __df($this->getI18nDomain(), 'Validation', 'error_file_name_unique'),
		]);


		$rules->add(function (NewsletterContentTemplate $entity): bool {
			$valid = true;
			$assignedElementIdentifiers = [];

			$availableAttributes = array_column($this->getAvailableNewsletterContentAttributes(), 'identifier');
			foreach (($entity->newsletterContentTemplateElements ?? []) as $element) {
				$assignedElementIdentifiers[] = $element->identifier;

				if (str_starts_with($element->identifier, 'attributes.')) {
					$attribute = substr($element->identifier, 11);
					if (!in_array($attribute, $availableAttributes)) {
						$valid = false;
						break;
					}

					continue;
				}

				if (!in_array($element->identifier, array_keys($this->availableNewsletterContentElements))) {
					$valid = false;
					break;
				}
			}

			foreach ($this->availableNewsletterContentElements as $identifier => $optional) {
				if (!$optional && !in_array($identifier, $assignedElementIdentifiers, true)) {
					$valid = false;
					break;
				}
			}


			return $valid;
		}, 'validNewsletterContentElements', [
			'errorField' => 'newsletterContentTemplateElements',
			'message' => __df($this->getI18nDomain(), 'Validation', 'error_valid_newsletter_content_elements'),
		]);


		$rules->addDelete(
			$rules->isNotLinkedTo('NewsletterContents', 'newsletter_contents'),
			'noLinkedNewsletterContents',
			[
				'errorField' => '_general',
				'message' => __df($this->getI18nDomain(), 'Validation', 'error_linked_contents'),
			]
		);


		return $rules;
	}
}
