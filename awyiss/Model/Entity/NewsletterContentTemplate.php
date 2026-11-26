<?php declare(strict_types=1);


namespace Awyiss\Model\Entity;


use Awyiss\Model\Entity;
use Cake\Utility\Text;


/**
 * NewsletterContentTemplate entity.
 *
 * @property int $id
 * @property string|null $title
 * @property string|null $fileName
 * @property int $systemOrder
 * @property bool $active
 * @property bool $deleted
 * @property int|null $createdBy
 * @property \Cake\I18n\DateTime|null $createdOn
 * @property int|null $changedBy
 * @property \Cake\I18n\DateTime|null $changedOn
 * @property int|null $deletedBy
 * @property \Cake\I18n\DateTime|null $deletedOn
 * @property \Awyiss\Model\Entity\NewsletterContent[] $newsletterContents
 * @property \Awyiss\Model\Entity\NewsletterContentTemplateElement[] $newsletterContentTemplateElements
 * @property \Awyiss\Model\Entity\ContentArea[] $contentAreas
 */
class NewsletterContentTemplate extends Entity {
	/**
	 * @inheritDoc
	 */
	protected array $_accessible = [ // phpcs:ignore
		'title' => true,
		'fileName' => true,
		'systemOrder' => true,
		'active' => true,
		'newsletterContentTemplateElements' => true,
		'contentAreas' => true,
	];


	/**
	 * Make sure the filename is always lowercase, underscored and free of special characters
	 *
	 * @param string|null $fileName
	 * @return string|null
	 * @see \Awyiss\Model\Entity\NewsletterContentTemplate::$fileName
	 */
	protected function _setFileName(?string $fileName): ?string {
		if ($fileName === null) {
			return null;
		}

		$fileName = Text::slug($fileName, ['replacement' => '_']);


		return mb_strtolower($fileName);
	}
}
