<?php declare(strict_types=1);


namespace Customer\Model\Table;


use Awyiss\Model\Table;
use Awyiss\ORM\RulesChecker;
use Cake\ORM\RulesChecker as BaseRulesChecker;
use Cake\Validation\Validator;


/**
 * AttributesNewsletterContents Model
 *
 * @method \Customer\Model\Entity\AttributesNewsletterContent newDefaultEntity(array $additionalData = [], array $options = [])
 */
class AttributesNewsletterContentsTable extends Table {
	/**
	 * @inheritDoc
	 */
	public const bool ATTRIBUTABLE = false;
	/**
	 * @inheritDoc
	 */
	public const string TABLE = 'attributes_newsletter_contents';


	/**
	 * @inheritDoc
	 */
	public function initialize(array $config): void {
		parent::initialize($config);

		$this->belongsTo('NewsletterContents', [
			'foreignKey' => 'newsletterContentId',
			'joinType' => 'INNER',
			'propertyName' => 'newsletterContent',
		]);
	}


	/**
	 * @inheritDoc
	 * @noinspection DuplicatedCode
	 */
	public function validationDefault(Validator $validator): Validator {
		parent::validationDefault($validator);

		$validator
			->integer('newsletterContentId')
			->notEmptyString('newsletterContentId');

		$validator
			->scalar('backgroundColor')
			->maxLength('backgroundColor', 50)
			->allowEmptyString('backgroundColor');

		$validator
			->scalar('inactiveNewsletterAttribute')
			->maxLength('inactiveNewsletterAttribute', 50)
			->allowEmptyString('inactiveNewsletterAttribute');

		return $validator;
	}


	/**
	 * Returns a RulesChecker object after modifying the one that was supplied.
	 *
	 * @param \Awyiss\ORM\RulesChecker|\Cake\ORM\RulesChecker $rules The rules object to be modified.
	 * @return \Awyiss\ORM\RulesChecker
	 */
	public function buildRules(RulesChecker|BaseRulesChecker $rules): RulesChecker {
		$rules->add($rules->existsIn(['newsletterContentId'], 'NewsletterContents'), 'validNewsletterContentId', [
			'errorField' => 'newsletterContentId',
		]);

		return $rules;
	}
}
