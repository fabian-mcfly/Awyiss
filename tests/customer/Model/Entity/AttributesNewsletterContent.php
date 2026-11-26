<?php declare(strict_types=1);


namespace Customer\Model\Entity;


use Awyiss\Model\Entity;


/**
 * AttributesNewsletterContent Entity
 *
 * @property int $id
 * @property int $newsletterContentId
 * @property string|null $backgroundColor
 * @property string|null $inactiveNewsletterAttribute
 */
class AttributesNewsletterContent extends Entity {
	/**
	 * @inheritDoc
	 */
	protected array $_accessible = [
		'newsletterContentId' => true,
		'backgroundColor' => true,
		'inactiveNewsletterAttribute' => true,
		'newsletterContent' => true,
	];
	/**
	 * Entity to be passed to the validation of attributes
	 */
	protected ?Entity $entity = null;


	/**
	 * @return \Awyiss\Model\Entity|null $entity Entity to be passed to the validation of attributes
	 */
	public function getEntity(): ?Entity {
		return $this->entity;
	}


	/**
	 * @param \Awyiss\Model\Entity|null $entity Entity to be passed to the validation of attributes
	 * @return $this
	 */
	public function setEntity(?Entity $entity = null): static {
		$this->entity = $entity;

		return $this;
	}
}
