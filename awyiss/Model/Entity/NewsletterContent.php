<?php declare(strict_types=1);


namespace Awyiss\Model\Entity;


use Awyiss\Model\Entity;
use Awyiss\Model\Trait\ForcedTitleTrait;
use Cake\Collection\CollectionInterface;
use Cake\Datasource\FactoryLocator;


/**
 * Newsletter content entity.
 *
 * @property int $id
 * @property int|null $pageId
 * @property int|null $contentAreaId
 * @property int|null $newsletterContentTemplateId
 * @property int|null $parentId
 * @property string|null $title
 * @property string|null $titleTag
 * @property string|null $subtitle
 * @property string|null $subtitleTag
 * @property string|null $text
 * @property string|null $link
 * @property string $columnWidth
 * @property string|null $columnIndent
 * @property bool $columnLast
 * @property string|null $css
 * @property string|null $cssClass
 * @property int $systemOrder
 * @property bool $active
 * @property bool $deleted
 * @property int|null $createdBy
 * @property \Cake\I18n\DateTime|null $createdOn
 * @property int|null $changedBy
 * @property \Cake\I18n\DateTime|null $changedOn
 * @property int|null $deletedBy
 * @property \Cake\I18n\DateTime|null $deletedOn
 * @property \Awyiss\Model\Entity\Page $page
 * @property \Awyiss\Model\Entity\ContentArea $contentArea
 * @property \Awyiss\Model\Entity\NewsletterContentTemplate $newsletterContentTemplate
 * @property \Awyiss\Model\Entity\NewsletterContent $parentNewsletterContent
 * @property \Awyiss\Model\Entity\NewsletterContent[] $childNewsletterContents
 * @property array{width: \Awyiss\Utility\Content\ColumnSystem\ColumnInterface, indent: ?\Awyiss\Utility\Content\ColumnSystem\ColumnInterface} $column
 * @property array|null $parentNewsletterContents
 * @property float|null $realColumnWidth
 * @property int $realSystemOrder
 */
class NewsletterContent extends Entity {
	use ForcedTitleTrait;


	/**
	 * @var array The column indents
	 */
	protected static array $columnIndents;
	/**
	 * @var array The column widths
	 */
	protected static array $columnWidths;


	/**
	 * @inheritDoc
	 */
	protected array $_accessible = [ // phpcs:ignore
		'pageId' => true,
		'parentId' => true,
		'title' => true,
		'titleTag' => true,
		'subtitle' => true,
		'subtitleTag' => true,
		'text' => true,
		'link' => true,
		'contentAreaId' => true,
		'newsletterContentTemplateId' => true,
		'columnWidth' => true,
		'columnIndent' => true,
		'columnLast' => true,
		'cssClass' => true,
		'css' => true,
		'systemOrder' => true,
		'active' => true,
	];
	/**
	 * @inheritDoc
	 */
	protected array $_virtual = ['column', 'label']; // phpcs:ignore


	/**
	 * Get all direct children of the current entity
	 *
	 * @param array $options
	 * @return \Cake\Collection\CollectionInterface|null
	 * @see \Awyiss\Model\Behavior\NestBehavior::getChildren()
	 */
	public function getChildren(array $options = []): ?CollectionInterface {
		/** @var \Awyiss\Model\Table\NewsletterContentsTable $table */
		$table = FactoryLocator::get('Table')->get('NewsletterContents');


		return $table->getChildren($this, $options);
	}


	/**
	 * Get all children, and their children, and their children, and their children of the current entity. And its children.
	 *
	 * @param array $options
	 * @param int $currentLevel
	 * @return \Cake\Collection\CollectionInterface|null
	 * @see \Awyiss\Model\Behavior\NestBehavior::getNestedChildren()
	 */
	public function getNestedChildren(array $options = [], int $currentLevel = 0): ?CollectionInterface {
		/** @var \Awyiss\Model\Table\NewsletterContentsTable $table */
		$table = FactoryLocator::get('Table')->get('NewsletterContents');


		return $table->getNestedChildren($this, $options, $currentLevel);
	}


	/**
	 * Get the parent entity of the current entity
	 *
	 * @param array $options
	 * @return \Awyiss\Model\Entity\NewsletterContent|null
	 * @see \Awyiss\Model\Behavior\NestBehavior::getParent()
	 */
	public function getParent(array $options = []): ?self {
		/** @var \Awyiss\Model\Table\NewsletterContentsTable $table */
		$table = FactoryLocator::get('Table')->get('NewsletterContents');


		return $table->getParent($this, $options);
	}


	/**
	 * Get all the parent entities and all of its parent entities of the current entity
	 *
	 * @param array $options
	 * @param int $currentLevel
	 * @return \Cake\Collection\CollectionInterface|null
	 * @see \Awyiss\Model\Behavior\NestBehavior::getParents()
	 */
	public function getParents(array $options = [], int $currentLevel = 0): ?CollectionInterface {
		/** @var \Awyiss\Model\Table\NewsletterContentsTable $table */
		$table = FactoryLocator::get('Table')->get('NewsletterContents');


		return $table->getParents($this, $options, $currentLevel);
	}


	/**
	 * @return array<string, ?\Awyiss\Utility\Content\ColumnSystem\ColumnInterface>
	 */
	protected function _getColumn(): array {
		if (!isset(static::$columnWidths)) {
			/** @var \Awyiss\Model\Table\NewsletterContentsTable $table */
			$table = FactoryLocator::get('Table')->get('NewsletterContents');
			static::$columnWidths = $table->getColumnWidths();
			static::$columnIndents = $table->getColumnIndents();
		}

		return [
			'width' => static::$columnWidths[ $this->columnWidth ] ?? reset(static::$columnWidths),
			'indent' => static::$columnIndents[ $this->columnIndent ] ?? null,
		];
	}


	/**
	 * Creates and returns a specific text, used for list items and so on
	 * It uses the first of following db columns identifier, filename, title if present and
	 * prepends a translatable text in case the entity is inactive (active = 0)
	 * The label can be translated as well
	 *
	 * @return string
	 */
	protected function _getLabel(): string {
		return $this->getForcedTitle(false);
	}


	/**
	 * @param bool|null $last
	 * @return bool
	 */
	protected function _setColumnLast(?bool $last = null): bool {
		return (bool)$last;
	}
}
