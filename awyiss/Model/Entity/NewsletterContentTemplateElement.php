<?php declare(strict_types=1);


namespace Awyiss\Model\Entity;


use Awyiss\Model\Entity;
use Awyiss\Utility\Inflector;
use Cake\Datasource\FactoryLocator;


/**
 * Newsletter content-template element entity.
 *
 * @property int $id
 * @property int|null $newsletterContentTemplateId
 * @property string|null $identifier
 * @property string|null $title
 * @property string|null $fieldset
 * @property string|null $columnSpan
 * @property bool $required
 * @property int $systemOrder
 * @property \Awyiss\Model\Entity\NewsletterContentTemplate $newsletterContentTemplate
 * @property array{span: ?\Awyiss\Utility\Content\ColumnSystem\ColumnInterface} $column
 */
class NewsletterContentTemplateElement extends Entity {
	/**
	 * @var array The column spans
	 */
	protected static array $columnSpans;


	/**
	 * @inheritDoc
	 */
	protected array $_accessible = [ // phpcs:ignore
		'newsletterContentTemplateId' => true,
		'identifier' => true,
		'title' => true,
		'fieldset' => true,
		'columnSpan' => true,
		'required' => true,
		'systemOrder' => true,
	];
	/**
	 * @inheritDoc
	 */
	protected array $_virtual = ['column', 'label']; // phpcs:ignore


	/**
	 * In the database, the identifier exists as an underscored string
	 *
	 * @param string|null $identifier
	 * @return string|null
	 * @see \Awyiss\Model\Entity\NewsletterContentTemplateElement::$identifier
	 */
	protected function _setIdentifier(?string $identifier): ?string {
		if ($identifier === null) {
			return null;
		}

		return Inflector::variable($identifier);
	}


	/**
	 * @return array<string, ?\Awyiss\Utility\Content\ColumnSystem\ColumnInterface>
	 */
	protected function _getColumn(): array {
		if (!isset(static::$columnSpans)) {
			/** @var \Awyiss\Model\Table\NewsletterContentTemplateElementsTable $table */
			$table = FactoryLocator::get('Table')->get('NewsletterContentTemplateElements');
			static::$columnSpans = $table->getColumnSpans();
		}

		return [
			'span' => static::$columnSpans[ $this->columnSpan ] ?? reset(static::$columnSpans),
		];
	}
}
