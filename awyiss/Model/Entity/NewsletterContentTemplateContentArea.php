<?php declare(strict_types=1);


namespace Awyiss\Model\Entity;


use Awyiss\Model\Entity;


/**
 * Newsletter content-template/content-area assignment entity.
 *
 * @property int $id
 * @property int|null $newsletterContentTemplateId
 * @property int|null $contentAreaId
 * @property int|null $pageTemplateId
 * @property \Awyiss\Model\Entity\NewsletterContentTemplate $newsletterContentTemplate
 * @property \Awyiss\Model\Entity\ContentArea $contentArea
 * @property \Awyiss\Model\Entity\PageTemplate $pageTemplate
 */
class NewsletterContentTemplateContentArea extends Entity {
	/**
	 * @inheritDoc
	 */
	protected array $_accessible = [ // phpcs:ignore
		'newsletterContentTemplateId' => true,
		'contentAreaId' => true,
		'pageTemplateId' => true,
	];
	/**
	 * @var array<string>
	 */
	protected array $_virtual = []; // phpcs:ignore
}
