<?php declare(strict_types=1);


namespace Awyiss\Model\Table;


use Awyiss\Annotation\MediaElementAssignable;
use Awyiss\Model\Entity\Attribute;
use Awyiss\Model\Entity\ContentTemplate;
use Awyiss\Model\Table;
use Awyiss\ORM\RulesChecker;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker as BaseRulesChecker;
use Cake\Validation\Validator;


/**
 * ContentTemplates Model
 *
 * @property \Awyiss\Model\Table\ContentsTable&\Awyiss\ORM\Association\HasMany $Contents
 * @property \Awyiss\Model\Table\ContentAreasTable&\Awyiss\ORM\Association\BelongsToMany $ContentAreas
 * @property \Awyiss\Model\Table\ContentTemplateElementsTable&\Awyiss\ORM\Association\HasMany $ContentTemplateElements
 * @method \Awyiss\Model\Entity\ContentTemplate newDefaultEntity(array $additionalData = [], array $options = [])
 * @noinspection PhpUnnecessaryFullyQualifiedNameInspection
 */
#[MediaElementAssignable(MediaElementAssignable::ENTITY_LEVEL)]
class ContentTemplatesTable extends Table {
	/**
	 * @inheritDoc
	 */
	public const string TABLE = 'content_templates';


	/**
	 * Available content elements.
	 * The key is the identifier of the element,
	 * the value is a boolean, indicating whether the element is optional.
	 *
	 * @var array<string, bool>
	 */
	protected array $availableContentElements = [
		'active' => false,
		'contentTemplateId' => false,
		'pageId' => false,
		'contentAreaId' => false,
		'parentId' => true,
		'systemOrder' => false,
		'cssClass' => true,
		'columnWidth' => true,
		'columnIndent' => true,
		'columnLast' => true,
		'columnRtl' => true,
		'title' => true,
		'titleTag' => true,
		'subtitle' => true,
		'subtitleTag' => true,
		'text' => true,
		'link' => true,
		'duplicateOf' => true,
		'formId' => true,
		'surveyId' => true,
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
		'data',
		'publication',
	];
	/**
	 * @var array<string, array<int, array{title: string, label: string, identifier: string, active: bool, type: string,
	 *     inputType:string}>>
	 */
	protected array $availableContentAttributes = [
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
		$this->hasMany('Contents', [
			'cascadeCallbacks' => true,
			'dependent' => true,
			'foreignKey' => 'contentTemplateId',
		]);

		$this->belongsToMany('ContentAreas', [
			'foreignKey' => 'contentTemplateId',
			'propertyName' => 'contentAreas',
			'targetForeignKey' => 'contentAreaId',
			'through' => 'ContentTemplateContentAreas',
		]);

		$this->hasMany('ContentTemplateElements', [
			'cascadeCallbacks' => true,
			'dependent' => true,
			'foreignKey' => 'contentTemplateId',
			'propertyName' => 'contentTemplateElements',
			'saveStrategy' => 'replace',
		]);

		$this->belongsToMany('PageTemplates', [
			'foreignKey' => 'contentTemplateId',
			'targetForeignKey' => 'pageTemplateId',
			'propertyName' => 'pageTemplates',
			'through' => 'ContentTemplateContentAreas',
		]);
	}


	/**
	 * @param \Cake\ORM\Query\SelectQuery $query
	 * @return \Cake\ORM\Query\SelectQuery
	 */
	public function findWithUsages(SelectQuery $query): SelectQuery {
		return $query
			->enableAutoFields()
			->select([
				'usedForContents' => $query->func()->count('Contents.id'),
			])
			->leftJoinWith('Contents', function (SelectQuery $query) {
				return $query->applyOptions([
					'attributes' => [
						'skip' => true,
					],
				]);
			})
			->groupBy('ContentTemplates.id')
		;
	}


	/**
	 * @param ContentTemplate $contentTemplate
	 * @return array
	 */
	public function getAssignedContentAttributes(ContentTemplate $contentTemplate): array {
		$availableContentAttributes = $this->getAvailableContentAttributes();

		if (!isset($contentTemplate->contentTemplateElements)) {
			//Load ContentTemplateAreas in case the entity is missing that key
			$this->loadInto($contentTemplate, [
				'ContentTemplateElements',
			]);
		}

		$availableContentElementIdentifiers = array_column($contentTemplate->contentTemplateElements, 'identifier');
		$assignedContentAttributes = [];
		foreach ($availableContentAttributes as $attribute) {
			if (in_array('attributes.' . $attribute['identifier'], $availableContentElementIdentifiers)) {
				$assignedContentAttributes[] = $attribute['identifier'];
			}
		}


		return $assignedContentAttributes;
	}


	/**
	 * @param bool $includeInactive
	 * @return array<int, array>
	 */
	public function getAvailableContentAttributes(bool $includeInactive = false): array {
		$includeInactiveKey = $includeInactive ? 'withInactive' : 'active';

		if (isset($this->availableContentAttributes [ $includeInactiveKey ])) {
			return $this->availableContentAttributes [ $includeInactiveKey ];
		}

		/** @var \Awyiss\Model\Table\AttributesTable $attributesTable */
		$attributesTable = FactoryLocator::get('Table')->get('Attributes');
		$this->availableContentAttributes[ $includeInactiveKey ] = $attributesTable
			->find($includeInactive ? 'all' : 'active')
			->where(['scope' => 'Contents'])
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


		return $this->availableContentAttributes [ $includeInactiveKey ];
	}


	/**
	 * @return array<string>
	 */
	public function getAvailableContentElements(): array {
		return $this->availableContentElements;
	}


	/**
	 * @return array<string>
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
	 * @param \Awyiss\ORM\RulesChecker|\Cake\ORM\RulesChecker $rules The rules object to be modified.
	 * @return \Awyiss\ORM\RulesChecker
	 */
	public function buildRules(RulesChecker|BaseRulesChecker $rules): RulesChecker {
		$rules->add($rules->isUnique(['fileName']), 'fileNameUnique', [
			'errorField' => 'fileName',
			'message' => __df($this->getI18nDomain(), 'Validation', 'error_file_name_unique'),
		]);


		$rules->add(function (ContentTemplate $entity): bool {
			$valid = true;
			$assignedElementIdentifiers = [];

			$availableAttributes = array_column($this->getAvailableContentAttributes(), 'identifier');
			foreach (($entity->contentTemplateElements ?? []) as $assignedContentElement) {
				$assignedElementIdentifiers[] = $assignedContentElement->identifier;

				if (str_starts_with($assignedContentElement->identifier, 'attributes.')) {
					$identifier = substr($assignedContentElement->identifier, 11);

					if (!in_array($identifier, $availableAttributes)) {
						$valid = false;
						break;
					}

					continue;
				}

				if (!in_array($assignedContentElement->identifier, array_keys($this->availableContentElements))) {
					$valid = false;
					break;
				}
			}

			foreach ($this->availableContentElements as $identifier => $optional) {
				if (!$optional && !in_array($identifier, $assignedElementIdentifiers, true)) {
					$valid = false;
					break;
				}
			}


			return $valid;
		}, 'validContentElements', [
			'errorField' => 'contentTemplateElements',
			//No domain fallback, since this is a message, specific to content templates.
			'message' => __df($this->getI18nDomain(), 'Validation', 'error_valid_content_elements'),
		]);


		$rules->addDelete(
			$rules->isNotLinkedTo('Contents', 'contents'),
			'noLinkedContents',
			[
				'errorField' => '_general',
				'message' => __df($this->getI18nDomain(), 'Validation', 'error_linked_contents'),
			]
		);

		return $rules;
	}
}
