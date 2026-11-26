<?php declare(strict_types=1);


namespace Awyiss\Model\Table;


use Awyiss\Core\App;
use Awyiss\Model\Entity\NewsletterContentTemplateContentArea;
use Awyiss\Model\Table;
use Awyiss\ORM\RulesChecker;
use Cake\Datasource\FactoryLocator;
use Cake\ORM\RulesChecker as BaseRulesChecker;
use Cake\Validation\Validator;


/**
 * Newsletter content-template/content-area assignments model.
 *
 * @property \Awyiss\Model\Table\ContentAreasTable&\Awyiss\ORM\Association\BelongsTo $ContentAreas
 * @property \Awyiss\Model\Table\NewsletterContentTemplatesTable&\Awyiss\ORM\Association\BelongsTo $NewsletterContentTemplates
 * @property \Awyiss\Model\Table\PageTemplatesTable&\Awyiss\ORM\Association\BelongsTo $PageTemplates
 * @method \Awyiss\Model\Entity\NewsletterContentTemplateContentArea newDefaultEntity(array $additionalData = [], array $options = [])
 * @noinspection PhpUnnecessaryFullyQualifiedNameInspection
 */
class NewsletterContentTemplateContentAreasTable extends Table {
	/**
	 * @inheritDoc
	 */
	public const bool ATTRIBUTABLE = false;
	/**
	 * @inheritDoc
	 */
	public const string TABLE = 'newsletter_content_template_content_areas';


	/**
	 * @inheritDoc
	 */
	protected array $audit = [
		'enabled' => false,
	];


	/**
	 * @inheritDoc
	 */
	public function initializeAssociations(): void {
		$this->belongsTo('ContentAreas', [
			'foreignKey' => 'contentAreaId',
			'propertyName' => 'contentArea',
		]);

		$this->belongsTo('NewsletterContentTemplates', [
			'foreignKey' => 'newsletterContentTemplateId',
			'propertyName' => 'newsletterContentTemplate',
		]);

		$this->belongsTo('PageTemplates', [
			'foreignKey' => 'pageTemplateId',
			'propertyName' => 'pageTemplate',
		]);
	}


	/**
	 * @inheritDoc
	 * @noinspection DuplicatedCode
	 */
	public function validationDefault(Validator $validator): Validator {
		parent::validationDefault($validator);


		$validator->requirePresence([
			'newsletterContentTemplateId',
		], function (array $context): bool {
			return empty($context['data']['pageTemplateId']) && $context['newRecord'];
		});


		$validator->requirePresence([
			'pageTemplateId',
		], function (array $context): bool {
			return empty($context['data']['newsletterContentTemplateId']) && $context['newRecord'];
		});


		$validator->add('id', [
			'isInteger' => ['rule' => 'isInteger'],
			'maxLength' => ['rule' => ['maxLength', 11]],
		]);


		$validator->notEmptyString('newsletterContentTemplateId');
		$validator->add('newsletterContentTemplateId', [
			'isInteger' => ['rule' => 'isInteger'],
			'maxLength' => ['rule' => ['maxLength', 11]],
		]);


		$validator->notEmptyString('contentAreaId');
		$validator->add('contentAreaId', [
			'isInteger' => ['rule' => 'isInteger'],
			'maxLength' => ['rule' => ['maxLength', 11]],
		]);


		$validator->notEmptyString('pageTemplateId');
		$validator->add('pageTemplateId', [
			'isInteger' => ['rule' => 'isInteger'],
			'maxLength' => ['rule' => ['maxLength', 11]],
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
		$rules->add(
			$rules->existsIn('newsletterContentTemplateId', 'NewsletterContentTemplates'),
			'newsletterContentTemplateExists',
			[
				'errorField' => 'newsletterContentTemplateId',
				'message' => __df($this->getI18nDomain(), 'Validation', 'error_newsletter_content_template_exists'),
			]
		);


		$rules->add($rules->existsIn('contentAreaId', 'ContentAreas'), 'contentAreaExists', [
			'errorField' => 'contentAreaId',
			'message' => __df($this->getI18nDomain(), 'Validation', 'error_content_area_exists'),
		]);


		$rules->add(
			$rules->existsIn('pageTemplateId', 'PageTemplates'),
			'pageTemplateExists',
			[
				'errorField' => 'pageTemplateId',
				'message' => __df($this->getI18nDomain(), 'Validation', 'error_page_template_exists'),
			]
		);


		/**
		 * Validates that the page template is a newsletter template.
		 * Regular page templates cannot be assigned to newsletter content templates.
		 */
		$rules->add(function (NewsletterContentTemplateContentArea $entity/*, array $options*/): bool {
			$pageTemplatesTable = FactoryLocator::get('Table')->get('PageTemplates');
			/** @var \Awyiss\Model\Entity\PageTemplate $pageTemplate */
			$pageTemplate = $pageTemplatesTable->findById($entity->pageTemplateId)->first();

			// If no page template is found, we cannot validate the role, so we return true to avoid blocking the save operation.
			if (!$pageTemplate) {
				return true;
			}

			/** @var class-string<\Awyiss\Model\Enum\PageRoleEnumInterface> $pageRoleEnum */
			$pageRoleEnum = App::className('PageRole', 'Model/Enum');
			$newsletterPageRole = $pageRoleEnum::tryFromName('newsletter');

			if (!$newsletterPageRole) {
				return false;
			}

			return $pageTemplate->pageRoleId === $newsletterPageRole;
		}, 'pageTemplateIsNewsletterTemplate', [
			'errorField' => '_general',
			'message' => __df($this->getI18nDomain(), 'Validation', 'error_page_template_is_newsletter_template'),
		]);


		$rules->add(function (NewsletterContentTemplateContentArea $entity/*, array $options*/): bool {
			/** @var \Awyiss\Model\Table\PageTemplateContentAreasTable $pageTemplateContentAreasTable */
			$pageTemplateContentAreasTable = FactoryLocator::get('Table')->get('PageTemplateContentAreas');

			return (bool)$pageTemplateContentAreasTable
				->find()
				->where([
					'pageTemplateId' => $entity->pageTemplateId,
					'contentAreaId' => $entity->contentAreaId,
				])
				->first()
			;
		}, 'pageTemplateContentAreaExists', [
			'errorField' => '_general',
			'message' => __df($this->getI18nDomain(), 'Validation', 'error_page_template_content_area_exists'),
		]);


		return $rules;
	}
}
