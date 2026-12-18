<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Event\Backend;


use ArrayObject;
use Awyiss\Authorization\AuthorizationService;
use Awyiss\Event\Backend\PagesListener;
use Awyiss\Event\EventListenersProvider;
use Awyiss\Model\Entity\Page;
use Awyiss\Model\Table\LocksTable;
use Awyiss\Routing\Router;
use Awyiss\Test\TestSuite\TestCase;
use Cake\Core\Configure;
use Cake\Datasource\FactoryLocator;
use Cake\Event\Event;
use Customer\Model\Enum\PageRole;
use Exception;
use Queue\Model\Table\QueuedJobsTable;


/**
 * PagesListener Test Case
 *
 * @see \Awyiss\Event\Backend\PagesListener
 */
class PagesListenerTest extends TestCase {
	/**
	 * @var \Awyiss\Event\Backend\PagesListener
	 */
	protected PagesListener $listener;


	/**
	 * @inheritDoc
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->listener = new PagesListener();
	}


	/**
	 * @inheritDoc
	 */
	protected function tearDown(): void {
		$this->fetchTable('AttributesNews')->deleteAll(['pageId >=' => 345]);
		$this->fetchTable('AttributesPages')->deleteAll(['id >' => 1]);

		parent::tearDown();

		EventListenersProvider::reset();

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::implementedEvents()
	 */
	public function testImplementedEvents(): void {
		$result = $this->listener->implementedEvents();

		$this->assertSame([
			'Model.Pages.beforeCopy' => 'beforeCopy',
			'Model.Pages.afterCopy' => 'afterCopy',
			'Model.Pages.beforeSave' => 'beforeSave',
			'Model.Pages.afterSave' => 'afterSave',
			'Model.Pages.afterSaveCommit' => 'afterSaveCommit',
			'Model.Pages.beforeSoftDelete' => 'beforeSoftDelete',
			'Model.Pages.beforeDelete' => 'beforeDelete',
			'Model.Pages.afterSoftDelete' => 'afterSoftDelete',
			'Model.Pages.afterDelete' => 'afterDelete',
			'Model.Newsletters.beforeCopy' => 'beforeCopy',
			'Model.Newsletters.afterCopy' => 'afterCopy',
			'Model.Newsletters.beforeSave' => 'beforeSave',
			'Model.Newsletters.afterSave' => 'afterSave',
			'Model.Newsletters.afterSaveCommit' => 'afterSaveCommit',
			'Model.Newsletters.beforeSoftDelete' => 'beforeSoftDelete',
			'Model.Newsletters.beforeDelete' => 'beforeDelete',
			'Model.Newsletters.afterSoftDelete' => 'afterSoftDelete',
			'Model.Newsletters.afterDelete' => 'afterDelete',
			'Model.Newscategories.beforeCopy' => 'beforeCopy',
			'Model.Newscategories.afterCopy' => 'afterCopy',
			'Model.Newscategories.beforeSave' => 'beforeSave',
			'Model.Newscategories.afterSave' => 'afterSave',
			'Model.Newscategories.afterSaveCommit' => 'afterSaveCommit',
			'Model.Newscategories.beforeSoftDelete' => 'beforeSoftDelete',
			'Model.Newscategories.beforeDelete' => 'beforeDelete',
			'Model.Newscategories.afterSoftDelete' => 'afterSoftDelete',
			'Model.Newscategories.afterDelete' => 'afterDelete',
			'Model.News.beforeCopy' => 'beforeCopy',
			'Model.News.afterCopy' => 'afterCopy',
			'Model.News.beforeSave' => 'beforeSave',
			'Model.News.afterSave' => 'afterSave',
			'Model.News.afterSaveCommit' => 'afterSaveCommit',
			'Model.News.beforeSoftDelete' => 'beforeSoftDelete',
			'Model.News.beforeDelete' => 'beforeDelete',
			'Model.News.afterSoftDelete' => 'afterSoftDelete',
			'Model.News.afterDelete' => 'afterDelete',
			'Model.Products.beforeCopy' => 'beforeCopy',
			'Model.Products.afterCopy' => 'afterCopy',
			'Model.Products.beforeSave' => 'beforeSave',
			'Model.Products.afterSave' => 'afterSave',
			'Model.Products.afterSaveCommit' => 'afterSaveCommit',
			'Model.Products.beforeSoftDelete' => 'beforeSoftDelete',
			'Model.Products.beforeDelete' => 'beforeDelete',
			'Model.Products.afterSoftDelete' => 'afterSoftDelete',
			'Model.Products.afterDelete' => 'afterDelete',
		], $result);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeCopy()
	 */
	public function testBeforeCopyLoadsChildren(): void {
		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(2);
		/** @noinspection PhpUndefinedFieldInspection */
		$page->originalEntity = $page;

		$options = new ArrayObject(['_primary' => true]);
		$event = new Event('Model.Pages.beforeCopy', $pagesTable);

		$this->listener->beforeCopy($event, $page, $options);

		$this->assertNotNull($page->get('childPages'));
		$this->assertCount(5, $page->get('childPages'));

		$children = collection($page->get('childPages'))->listNested('desc', 'childPages')->toList();
		$this->assertSame([
			'Unternehmensgeschichte',
			'Mission und Vision',
			'Teamvorstellung',
			'Zertifikate und Auszeichnungen',
			'Aktuelles',
		], array_column($children, 'title'));
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeCopy()
	 */
	public function testBeforeCopyLoadsChildrenOfDifferentPageRoleWhenCopyDescendantsWithDifferentPageRole(): void {
		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(2);
		/** @noinspection PhpUndefinedFieldInspection */
		$page->originalEntity = $page;

		$options = new ArrayObject(['_primary' => true, 'copyDescendantsWithDifferentPageRole' => true]);
		$event = new Event('Model.Pages.beforeCopy', $pagesTable);

		$this->listener->beforeCopy($event, $page, $options);

		$this->assertNotNull($page->get('childPages'));
		$this->assertCount(5, $page->get('childPages'));

		$children = collection($page->get('childPages'))->listNested('desc', 'childPages')->toList();
		$this->assertSame([
			'Unternehmensgeschichte',
			'Mission und Vision',
			'Teamvorstellung',
			'Zertifikate und Auszeichnungen',
			'Aktuelles',
			'Branchennews',
			'Nicht noch ne Katze',
			'Neues CMS auf CakePHP-Basis revolutioniert Webentwicklung',
			'asdf',
			'Dummynews #2',
			'Dummynews #1',
			'Fachartikel',
			'Unternehmensnews',
		], array_column($children, 'title'));

		/** @var \Awyiss\Model\Entity\Page $child */
		foreach ($children as $child) {
			if ($child->title === 'Dummynews #1') {
				$this->assertNotEmpty($child->mediaAssignments);
			}
		}
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeCopy()
	 */
	public function testBeforeCopyPropagatesRelatedColumnChangesToNestedChildren(): void {
		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(2);
		$page->languageShortcode = 'it';
		/** @noinspection PhpUndefinedFieldInspection */
		$page->originalEntity = $page;

		$options = new ArrayObject(['_primary' => true, 'copyDescendantsWithDifferentPageRole' => true]);
		$event = new Event('Model.Pages.beforeCopy', $pagesTable);

		$this->listener->beforeCopy($event, $page, $options);

		$children = collection($page->get('childPages'))->listNested('desc', 'childPages')->toList();

		/** @var \Awyiss\Model\Entity\Page $child */
		foreach ($children as $child) {
			$this->assertSame('it', $child->languageShortcode);
		}
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeCopy()
	 */
	public function testBeforeCopyRemovesAttributesOfNestedChildrenOfNotSamePageRole(): void {
		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(2);
		/** @noinspection PhpUndefinedFieldInspection */
		$page->originalEntity = $page;

		$options = new ArrayObject(['_primary' => true, 'copyDescendantsWithDifferentPageRole' => true]);
		$event = new Event('Model.Pages.beforeCopy', $pagesTable);

		$this->listener->beforeCopy($event, $page, $options);

		$children = collection($page->get('childPages'))->listNested('desc', 'childPages')->toList();

		/** @var \Awyiss\Model\Entity\Page $child */
		foreach ($children as $child) {
			if ($child->pageRoleId !== PageRole::Page) {
				$this->assertFalse($child->has('attributes'));
			}
			else {
				$this->assertTrue($child->has('attributes'));
			}
		}
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeCopy()
	 */
	public function testBeforeCopyDisablesBuildRulesOnChildAssociation(): void {
		$newsTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $newsTable->get(2);
		/** @noinspection PhpUndefinedFieldInspection */
		$page->originalEntity = $page;

		$options = new ArrayObject(['_primary' => true, 'copyDescendantsWithDifferentPageRole' => true]);
		$event = new Event('Model.Pages.beforeCopy', $newsTable);

		$association = $newsTable->ChildPages;

		$this->assertTrue($association->getBehavior('Nest')->getConfig('buildRules'));
		$this->assertTrue($association->getBehavior('Categories')->getConfig('buildRules'));

		$this->listener->beforeCopy($event, $page, $options);

		$this->assertFalse($association->getBehavior('Nest')->getConfig('buildRules'));
		$this->assertFalse($association->getBehavior('Categories')->getConfig('buildRules'));
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeCopy()
	 */
	public function testBeforeCopySkipsWhenNotPrimary(): void {
		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(2);
		/** @noinspection PhpUndefinedFieldInspection */
		$page->originalEntity = $page;

		$options = new ArrayObject(['_primary' => false]);
		$event = new Event('Model.Pages.beforeCopy', $pagesTable);

		$this->listener->beforeCopy($event, $page, $options);

		$this->assertNull($page->get('childPages'));
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeCopy()
	 */
	public function testBeforeCopyWithNoChildren(): void {
		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(1);
		/** @noinspection PhpUndefinedFieldInspection */
		$page->originalEntity = $page;

		$options = new ArrayObject(['_primary' => true]);
		$event = new Event('Model.Pages.beforeCopy', $pagesTable);

		$this->listener->beforeCopy($event, $page, $options);

		$this->assertNull($page->get('childPages'));
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeCopy()
	 */
	public function testBeforeCopyWithoutOriginalEntity(): void {
		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(2);

		$options = new ArrayObject(['_primary' => true]);
		$event = new Event('Model.Pages.beforeCopy', $pagesTable);

		$this->listener->beforeCopy($event, $page, $options);

		$this->assertNull($page->get('childPages'));
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeSave()
	 */
	public function testBeforeSaveSetsSlugFromTitleWhenEmpty(): void {
		$pagesTable = $this->fetchTable('Pages');
		$entity = $pagesTable->newDefaultEntity([
			'title' => 'Test Page Title',
			'slug' => '',
			'languageShortcode' => 'de',
		]);

		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$this->listener->beforeSave($event, $entity, new ArrayObject());

		$this->assertSame('test-page-title', $entity->slug);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeSave()
	 */
	public function testBeforeSaveSetsParentsActiveDependingOnParent(): void {
		$pagesTable = $this->fetchTable('Pages');
		$entity = $pagesTable->newDefaultEntity([
			'title' => 'Test Page',
			'slug' => 'test-page',
			'languageShortcode' => 'de',
			'parentId' => 36,
			'parentsActive' => true,
		]);

		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$pagesTable->updateAll(['active' => false], ['id' => 36]);

		$this->listener->beforeSave($event, $entity, new ArrayObject());

		$pagesTable->updateAll(['active' => true], ['id' => 36]);

		$this->assertFalse($entity->parentsActive);

		$this->listener->beforeSave($event, $entity, new ArrayObject());

		$this->assertTrue($entity->parentsActive);

		$pagesTable->updateAll(['parentsActive' => false], ['id' => 36]);

		$this->listener->beforeSave($event, $entity, new ArrayObject());

		$this->assertFalse($entity->parentsActive);

		$pagesTable->updateAll(['parentsActive' => true], ['id' => 36]);

		$this->listener->beforeSave($event, $entity, new ArrayObject());

		$this->assertTrue($entity->parentsActive);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeSave()
	 */
	public function testBeforeSaveSetsParentsActiveTrueWhenNoParent(): void {
		$pagesTable = $this->fetchTable('Pages');
		$entity = $pagesTable->newDefaultEntity([
			'title' => 'Test Page',
			'slug' => 'test-page',
			'languageShortcode' => 'de',
			'parentId' => null,
			'parentsActive' => false,
		]);

		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$this->listener->beforeSave($event, $entity, new ArrayObject());

		$this->assertTrue($entity->parentsActive);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeSave()
	 */
	public function testBeforeSaveEnsuresUniqueSlugForNewEntity(): void {
		$pagesTable = $this->fetchTable('Pages');
		$entity = $pagesTable->newDefaultEntity([
			'title' => 'Test Page',
			'slug' => 'dummynews-1',
			'languageShortcode' => 'de',
			'parentId' => 36,
		]);

		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$this->listener->beforeSave($event, $entity, new ArrayObject());

		$this->assertSame('ueber-uns/aktuelles/branchennews/dummynews-1-2', $entity->slug);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeSave()
	 */
	public function testBeforeSaveNotEnsuresUniqueSlugForExistingEntityWhenPathChanged(): void {
		$pagesTable = $this->fetchTable('News');
		/** @var \Awyiss\Model\Entity\Page $entity */
		$entity = $pagesTable->get(38);

		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$entity->slug = 'ueber-uns/aktuelles/branchennews/dummynews-2';

		$this->listener->beforeSave($event, $entity, new ArrayObject());

		$this->assertSame('ueber-uns/aktuelles/branchennews/dummynews-2-2', $entity->slug);

		$entity->languageShortcode = 'it';
		$entity->slug = 'ueber-uns/aktuelles/branchennews/dummynews-2';

		$this->listener->beforeSave($event, $entity, new ArrayObject());

		$this->assertSame('ueber-uns/aktuelles/branchennews/dummynews-2', $entity->slug);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeSave()
	 */
	public function testBeforeSaveNotEnsuresUniqueSlugForExistingEntityWhenPathUnchanged(): void {
		$pagesTable = $this->fetchTable('News');
		/** @var \Awyiss\Model\Entity\Page $entity */
		$entity = $pagesTable->get(38);

		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$this->listener->beforeSave($event, $entity, new ArrayObject());

		$this->assertSame('ueber-uns/aktuelles/branchennews/dummynews-1', $entity->slug);

		/** @noinspection PhpFieldImmediatelyRewrittenInspection */
		$entity->slug = 'ueber-uns/aktuelles/branchennews/dummynews-2';
		$entity->slug = 'ueber-uns/aktuelles/branchennews/dummynews-1';

		$this->listener->beforeSave($event, $entity, new ArrayObject());

		$this->assertSame('ueber-uns/aktuelles/branchennews/dummynews-1', $entity->slug);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeSave()
	 */
	public function testBeforeSaveEnsuresUniqueSlugForExistingEntityWhenPathUnchangedAndLanguageChanged(): void {
		$pagesTable = $this->fetchTable('News');
		/** @var \Awyiss\Model\Entity\Page $entity */
		$entity = $pagesTable->get(38);

		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$entity->slug = 'inicio';
		$entity->parentId = null;
		$entity->clean();
		$entity->languageShortcode = 'es';

		$this->listener->beforeSave($event, $entity, new ArrayObject());

		$this->assertSame('inicio-2', $entity->slug);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeSave()
	 */
	public function testBeforeSaveEnsuringUniqueSlugNeverExceedsMaxLength(): void {
		$longSlug = 'ueber-uns/aktuelles/branchennews/' . str_repeat('dummynews', 111);
		$longSlug = substr($longSlug, 0, 1024);

		$pagesTable = $this->fetchTable('Pages');
		$entity = $pagesTable->newDefaultEntity([
			'title' => 'Test Page',
			'slug' => $longSlug,
			'languageShortcode' => 'de',
			'parentId' => 36,
		]);

		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$pagesTable->updateAll(['slug' => $longSlug], ['id' => 38]);

		$this->listener->beforeSave($event, $entity, new ArrayObject());

		$pagesTable->updateAll(['slug' => 'ueber-uns/aktuelles/branchennews/dummynews-1'], ['id' => 38]);

		$this->assertEquals(1024, strlen($entity->slug));
		$this->assertStringStartsWith('ueber-uns/aktuelles/branchennews/', $entity->slug);
		$this->assertStringEndsWith('dummynew-2', $entity->slug);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeSave()
	 */
	public function testBeforeSaveMarksSlugAsNotDirtyWhenUnchanged(): void {
		$pagesTable = $this->fetchTable('Pages');

		$entity = $pagesTable->newDefaultEntity([
			'id' => 123,
			'title' => 'Test Page',
			'slug' => 'test-page',
			'languageShortcode' => 'de',
		]);
		$entity->setNew(false);
		$entity->clean();

		/** @noinspection PhpFieldImmediatelyRewrittenInspection */
		$entity->slug = 'new-page';
		$entity->slug = 'test-page';

		$this->assertTrue($entity->isDirty('slug'));

		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$this->listener->beforeSave($event, $entity, new ArrayObject());

		$this->assertFalse($entity->isDirty('slug'));
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterCopy()
	 * @throws \Exception
	 */
	public function testAfterCopyTransfersAttributesOfDifferentPageRoles(): void {
		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(2);

		$this->callProtectedMethod($pagesTable, 'prepareForCopy', $page);

		$attributesPagesTable = $this->fetchTable('AttributesPages');
		$attributesNewsTable = $this->fetchTable('AttributesNews');

		$this->assertCount(1, $attributesPagesTable->find()->all());
		$this->assertCount(1, $attributesNewsTable->find()->all());

		$options = new ArrayObject(['_primary' => true, 'copyDescendantsWithDifferentPageRole' => true]);
		$event = new Event('Model.Pages.beforeCopy', $pagesTable);

		$this->listener->beforeCopy($event, $page, $options);

		$children = collection($page->get('childPages'))->listNested('desc', 'childPages')->toList();

		$this->assertCount(13, $children);

		$id = 345;
		foreach ($children as $child) {
			$this->callProtectedMethod($pagesTable, 'prepareForCopy', $child);

			// Make sure an id is set
			$child->id = $id++;
		}

		$event = new Event('Model.Pages.afterCopy', $pagesTable);

		$this->listener->afterCopy($event, $page, $options);

		$this->assertCount(1, $attributesPagesTable->find()->all());
		$this->assertCount(2, $attributesNewsTable->find()->all());

		$attributesPagesTable->deleteAll(['pageId >=' => 345]);
		$attributesNewsTable->deleteAll(['pageId >=' => 345]);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterCopy()
	 * @throws \Exception
	 */
	public function testAfterCopyNotTransfersAttributesOfDifferentPageRolesWhenNotPrimary(): void {
		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(2);

		$this->callProtectedMethod($pagesTable, 'prepareForCopy', $page);

		$attributesPagesTable = $this->fetchTable('AttributesPages');
		$attributesNewsTable = $this->fetchTable('AttributesNews');

		$this->assertCount(1, $attributesPagesTable->find()->all());
		$this->assertCount(1, $attributesNewsTable->find()->all());

		$options = new ArrayObject(['_primary' => true, 'copyDescendantsWithDifferentPageRole' => true]);
		$event = new Event('Model.Pages.beforeCopy', $pagesTable);

		$this->listener->beforeCopy($event, $page, $options);

		$children = collection($page->get('childPages'))->listNested('desc', 'childPages')->toList();

		$this->assertCount(13, $children);

		$id = 345;
		foreach ($children as $child) {
			$this->callProtectedMethod($pagesTable, 'prepareForCopy', $child);

			// Make sure an id is set
			$child->id = $id++;
		}

		$options = new ArrayObject(['_primary' => false, 'copyDescendantsWithDifferentPageRole' => true]);
		$event = new Event('Model.Pages.afterCopy', $pagesTable);

		$this->listener->afterCopy($event, $page, $options);

		$this->assertCount(1, $attributesPagesTable->find()->all());
		$this->assertCount(1, $attributesNewsTable->find()->all());
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterCopy()
	 * @throws \Exception
	 */
	public function testAfterCopyNotTransfersAttributesOfDifferentPageRolesWhenNotCopyDescendantsWithDifferentPageRole(): void {
		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(2);

		$this->callProtectedMethod($pagesTable, 'prepareForCopy', $page);

		$attributesPagesTable = $this->fetchTable('AttributesPages');
		$attributesNewsTable = $this->fetchTable('AttributesNews');

		$this->assertCount(1, $attributesPagesTable->find()->all());
		$this->assertCount(1, $attributesNewsTable->find()->all());

		$options = new ArrayObject(['_primary' => true, 'copyDescendantsWithDifferentPageRole' => true]);
		$event = new Event('Model.Pages.beforeCopy', $pagesTable);

		$this->listener->beforeCopy($event, $page, $options);

		$children = collection($page->get('childPages'))->listNested('desc', 'childPages')->toList();

		$this->assertCount(13, $children);

		$id = 345;
		foreach ($children as $child) {
			$this->callProtectedMethod($pagesTable, 'prepareForCopy', $child);

			// Make sure an id is set
			$child->id = $id++;
		}

		$options = new ArrayObject(['_primary' => true, 'copyDescendantsWithDifferentPageRole' => false]);
		$event = new Event('Model.Pages.afterCopy', $pagesTable);

		$this->listener->afterCopy($event, $page, $options);

		$this->assertCount(1, $attributesPagesTable->find()->all());
		$this->assertCount(1, $attributesNewsTable->find()->all());
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterCopy()
	 * @throws \Exception
	 */
	public function testAfterCopyCopiesContents(): void {
		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(1);
		$this->callProtectedMethod($pagesTable, 'prepareForCopy', $page);
		$this->callProtectedMethod($pagesTable, 'prepareAssociationsForCopy', $page);

		$options = new ArrayObject(['_primary' => true]);
		$event = new Event('Model.Pages.beforeCopy', $pagesTable);

		$this->listener->beforeCopy($event, $page, $options);

		$page->id = 369;

		$contentsTable = $this->fetchTable('Contents');
		$this->assertCount(24, $contentsTable->find()->where(['pageId' => 1])->all());
		$this->assertCount(0, $contentsTable->find()->where(['pageId' => 369])->all());

		$event = new Event('Model.Pages.afterCopy', $pagesTable);

		$this->listener->afterCopy($event, $page, $options);

		$this->assertCount(24, $contentsTable->find()->where(['pageId' => 1])->all());
		$this->assertCount(24, $contentsTable->find()->where(['pageId' => 369])->all());

		$contentIds = $contentsTable->find()->select(['id'])->where(['pageId' => 369])->all()->extract('id')->toList();
		$this->fetchTable('MediaAssignments')->deleteAll([
			'scope' => 'Contents',
			'foreignKey IN' => $contentIds,
		]);
		$contentsTable->deleteAll(['pageId' => 369]);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterCopy()
	 */
	public function testAfterCopyCopiesMediaAssignmentsOfContents(): void {
		$request = Router::getRequest();
		$request = $request->withAttribute('authorization', new AuthorizationService('Backend'));
		Router::setRequest($request);

		$this->login();

		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(1);

		$mediaAssignmentsTable = $this->fetchTable('MediaAssignments');
		$this->assertGreaterThanOrEqual(17, count($mediaAssignmentsTable->find()->where(['scope' => 'Contents'])->all()));

		$page = $pagesTable->save($page, ['asCopy' => true, 'audit' => ['skip' => true], 'systemOrder' => ['skip' => true]]);
		$this->assertNotFalse($page);

		$this->assertGreaterThanOrEqual(21, count($mediaAssignmentsTable->find()->where(['scope' => 'Contents'])->all()));

		$contentsTable = $this->fetchTable('Contents');
		$contentIds = $contentsTable->find()->select(['id'])->where(['pageId' => $page->id])->all()->extract('id')->toList();
		$mediaAssignmentsTable->deleteAll([
			'scope' => 'Contents',
			'foreignKey IN' => $contentIds,
		]);
		$pagesTable->deleteAll(['id' => $page->id]);
		$contentsTable->deleteAll(['pageId' => $page->id]);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterCopy()
	 * @throws \Exception
	 */
	public function testAfterCopyNotCreatesAuditForCopiedContents(): void {
		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(1);

		$this->callProtectedMethod($pagesTable, 'prepareForCopy', $page);

		$options = new ArrayObject(['_primary' => true]);
		$event = new Event('Model.Pages.beforeCopy', $pagesTable);

		$this->listener->beforeCopy($event, $page, $options);

		$page->id = 369;

		$auditTable = $this->fetchTable('Audit');
		$auditCount = $auditTable->find()->count();

		$event = new Event('Model.Pages.afterCopy', $pagesTable);

		$this->listener->afterCopy($event, $page, $options);

		$this->assertSame($auditCount, $auditTable->find()->count());

		$contentsTable = $this->fetchTable('Contents');
		$contentIds = $contentsTable->find()->select(['id'])->where(['pageId' => 369])->all()->extract('id')->toList();
		$this->fetchTable('MediaAssignments')->deleteAll([
			'scope' => 'Contents',
			'foreignKey IN' => $contentIds,
		]);
		$contentsTable->deleteAll(['pageId' => 369]);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveAddsMenuEntriesWhenSet(): void {
		$pagesTable = $this->fetchTable('Pages');
		$entity = $pagesTable->newDefaultEntity([
			'id' => 123,
			'title' => 'Test Page',
			'slug' => 'new-test-page',
			'languageShortcode' => 'de',
			'addMenuEntry' => [1, 2],
		]);

		$menuEntriesTable = $this->fetchTable('MenuEntries');
		$this->assertCount(35, $menuEntriesTable->find()->where(['menuId' => 1])->all());
		$this->assertCount(12, $menuEntriesTable->find()->where(['menuId' => 2])->all());
		$this->assertCount(3, $menuEntriesTable->find()->where(['menuId' => 3])->all());
		$this->assertCount(0, $menuEntriesTable->find()->where(['link' => 'de/new-test-page'])->all());

		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $entity, new ArrayObject());

		$this->assertCount(36, $menuEntriesTable->find()->where(['menuId' => 1])->all());
		$this->assertCount(13, $menuEntriesTable->find()->where(['menuId' => 2])->all());
		$this->assertCount(3, $menuEntriesTable->find()->where(['menuId' => 3])->all());
		$this->assertCount(2, $menuEntriesTable->find()->where(['link' => 'de/new-test-page'])->all());

		$menuEntriesTable->deleteAll(['link' => 'de/new-test-page']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveNotAddsMenuEntriesWhenNotSet(): void {
		$pagesTable = $this->fetchTable('Pages');
		$entity = $pagesTable->newDefaultEntity([
			'id' => 123,
			'title' => 'Test Page',
			'slug' => 'new-test-page',
			'languageShortcode' => 'de',
			'addMenuEntry' => [],
		]);

		$menuEntriesTable = $this->fetchTable('MenuEntries');
		$this->assertCount(35, $menuEntriesTable->find()->where(['menuId' => 1])->all());
		$this->assertCount(12, $menuEntriesTable->find()->where(['menuId' => 2])->all());
		$this->assertCount(0, $menuEntriesTable->find()->where(['link' => 'de/new-test-page'])->all());

		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $entity, new ArrayObject());

		$this->assertCount(35, $menuEntriesTable->find()->where(['menuId' => 1])->all());
		$this->assertCount(12, $menuEntriesTable->find()->where(['menuId' => 2])->all());
		$this->assertCount(0, $menuEntriesTable->find()->where(['link' => 'de/new-test-page'])->all());

		$menuEntriesTable->deleteAll(['link' => 'de/new-test-page']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveCreatesHistoricalSlugsWhenSlugChanged(): void {
		$pagesTable = $this->fetchTable('Pages');
		$urlHistoryTable = $this->fetchTable('UrlHistory');

		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(1);
		$originalSlug = $page->slug;
		$page->slug = 'new-slug';

		$options = new ArrayObject();
		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$urlHistoryTable->deleteAll([
			'url' => $page->languageShortcode . '/' . $originalSlug,
			'scope' => 'Pages',
			'foreignKey' => $page->id,
			'status' => 308,
		]);

		$initialCount = $urlHistoryTable->find()->count();

		$this->listener->afterSave($event, $page, $options);

		$this->assertSame($initialCount + 1, $urlHistoryTable->find()->count());

		$historicalSlug = $urlHistoryTable->find()->where([
			'url' => $page->languageShortcode . '/' . $originalSlug,
			'scope' => 'Pages',
			'foreignKey' => $page->id,
			'status' => 308,
		]);

		$this->assertCount(1, $historicalSlug);

		$urlHistoryTable->deleteAll(['url' => $page->languageShortcode . '/' . $originalSlug]);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveNotCreatesHistoricalSlugsWhenSlugUnchanged(): void {
		$pagesTable = $this->fetchTable('Pages');
		$urlHistoryTable = $this->fetchTable('UrlHistory');

		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(1);
		$originalSlug = $page->slug;

		/** @noinspection PhpFieldImmediatelyRewrittenInspection */
		$page->slug = 'new-slug';
		$page->slug = 'startseite';

		$options = new ArrayObject();
		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$urlHistoryTable->deleteAll([
			'url' => $page->languageShortcode . '/' . $originalSlug,
			'scope' => 'Pages',
			'foreignKey' => $page->id,
			'status' => 308,
		]);

		$initialCount = $urlHistoryTable->find()->count();

		$this->listener->afterSave($event, $page, $options);

		$this->assertSame($initialCount, $urlHistoryTable->find()->count());

		$historicalSlug = $urlHistoryTable->find()->where([
			'url' => $page->languageShortcode . '/' . $originalSlug,
			'scope' => 'Pages',
			'foreignKey' => $page->id,
			'status' => 308,
		]);

		$this->assertCount(0, $historicalSlug);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveCreatesHistoricalSlugsWhenLanguageShortcodeChanged(): void {
		$pagesTable = $this->fetchTable('Pages');
		$urlHistoryTable = $this->fetchTable('UrlHistory');

		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(1);
		$originalShortcode = $page->languageShortcode;
		$page->languageShortcode = 'en';

		$options = new ArrayObject();
		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$urlHistoryTable->deleteAll([
			'url' => $originalShortcode . '/' . $page->slug,
			'scope' => 'Pages',
			'foreignKey' => $page->id,
			'status' => 308,
		]);

		$initialCount = $urlHistoryTable->find()->count();

		$this->listener->afterSave($event, $page, $options);

		$this->assertSame($initialCount + 1, $urlHistoryTable->find()->count());

		$historicalSlug = $urlHistoryTable->find()->where([
			'url' => $originalShortcode . '/' . $page->slug,
			'scope' => 'Pages',
			'foreignKey' => $page->id,
			'status' => 308,
		]);

		$this->assertCount(1, $historicalSlug);

		$urlHistoryTable->deleteAll([
			'url' => $originalShortcode . '/' . $page->slug,
			'scope' => 'Pages',
			'foreignKey' => $page->id,
			'status' => 308,
		]);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveNotCreatesHistoricalSlugsWhenLanguageShortcodeUnchanged(): void {
		$pagesTable = $this->fetchTable('Pages');
		$urlHistoryTable = $this->fetchTable('UrlHistory');

		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(1);
		$originalShortcode = $page->languageShortcode;

		/** @noinspection PhpFieldImmediatelyRewrittenInspection */
		$page->languageShortcode = 'en';
		$page->languageShortcode = $originalShortcode;

		$options = new ArrayObject();
		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$urlHistoryTable->deleteAll([
			'url' => $originalShortcode . '/' . $page->slug,
			'scope' => 'Pages',
			'foreignKey' => $page->id,
			'status' => 308,
		]);

		$initialCount = $urlHistoryTable->find()->count();

		$this->listener->afterSave($event, $page, $options);

		$this->assertSame($initialCount, $urlHistoryTable->find()->count());

		$historicalSlug = $urlHistoryTable->find()->where([
			'url' => $originalShortcode . '/' . $page->slug,
			'scope' => 'Pages',
			'foreignKey' => $page->id,
			'status' => 308,
		]);

		$this->assertCount(0, $historicalSlug);

		$urlHistoryTable->deleteAll([
			'url' => $originalShortcode . '/' . $page->slug,
			'scope' => 'Pages',
			'foreignKey' => $page->id,
			'status' => 308,
		]);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 * @throws \Exception
	 */
	public function testAfterSaveUpdatesMenuEntriesWhenSlugChanged(): void {
		$menuEntriesTable = $this->fetchTable('MenuEntries');

		$menuEntries = [
			$menuEntry1 = $menuEntriesTable->newDefaultEntity([
				'menuId' => 1,
				'link' => 'de/startseite',
				'title' => 'Dummy Entry',
				'languageShortcode' => 'de',
				'systemOrder' => 999,
			]),
			$menuEntry2 = $menuEntriesTable->newDefaultEntity([
				'menuId' => 2,
				'link' => 'de/startseite',
				'title' => 'Dummy Entry',
				'languageShortcode' => 'de',
				'systemOrder' => 999,
			]),
		];

		$result = $menuEntriesTable->saveMany($menuEntries);
		$this->assertNotFalse($result);

		$this->assertCount(2, $menuEntriesTable->find()->where(['link' => 'de/startseite'])->all());
		$this->assertCount(0, $menuEntriesTable->find()->where(['link' => 'de/new-slug'])->all());

		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(1);

		$page->slug = 'new-slug';

		$options = new ArrayObject();
		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $page, $options);

		$this->assertCount(0, $menuEntriesTable->find()->where(['link' => 'de/startseite'])->all());

		$newMenuEntries = $menuEntriesTable->find()->where(['link' => 'de/new-slug'])->orderByAsc('id')->all();
		$this->assertCount(2, $newMenuEntries);

		$menuEntryIds = $newMenuEntries->extract('id')->toList();

		$this->assertSame([
			$menuEntry1->id,
			$menuEntry2->id,
		], $menuEntryIds);

		$menuEntriesTable->deleteAll(['id IN' => $menuEntryIds]);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 * @throws \Exception
	 */
	public function testAfterSaveNotUpdatesMenuEntriesWhenSlugUnchanged(): void {
		$menuEntriesTable = $this->fetchTable('MenuEntries');

		$menuEntries = [
			$menuEntry1 = $menuEntriesTable->newDefaultEntity([
				'menuId' => 1,
				'link' => 'de/startseite',
				'title' => 'Dummy Entry',
				'languageShortcode' => 'de',
				'systemOrder' => 999,
			]),
			$menuEntry2 = $menuEntriesTable->newDefaultEntity([
				'menuId' => 2,
				'link' => 'de/startseite',
				'title' => 'Dummy Entry',
				'languageShortcode' => 'de',
				'systemOrder' => 999,
			]),
		];

		$result = $menuEntriesTable->saveMany($menuEntries);
		$this->assertNotFalse($result);

		$this->assertCount(2, $menuEntriesTable->find()->where(['link' => 'de/startseite'])->all());
		$this->assertCount(0, $menuEntriesTable->find()->where(['link' => 'de/new-slug'])->all());

		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(1);

		/** @noinspection PhpFieldImmediatelyRewrittenInspection */
		$page->slug = 'new-slug';
		$page->slug = 'startseite';

		$options = new ArrayObject();
		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $page, $options);

		$this->assertCount(2, $menuEntriesTable->find()->where(['link' => 'de/startseite'])->all());
		$this->assertCount(0, $menuEntriesTable->find()->where(['link' => 'de/new-slug'])->all());

		$menuEntryIds = [$menuEntry1->id, $menuEntry2->id];

		$menuEntriesTable->deleteAll(['id IN' => $menuEntryIds]);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 * @throws \Exception
	 */
	public function testAfterSaveUpdatesMenuEntriesWhenLanguageShortcodeChanged(): void {
		$menuEntriesTable = $this->fetchTable('MenuEntries');

		$menuEntries = [
			$menuEntry1 = $menuEntriesTable->newDefaultEntity([
				'menuId' => 1,
				'link' => 'de/startseite',
				'title' => 'Dummy Entry',
				'languageShortcode' => 'de',
				'systemOrder' => 999,
			]),
			$menuEntry2 = $menuEntriesTable->newDefaultEntity([
				'menuId' => 2,
				'link' => 'de/startseite',
				'title' => 'Dummy Entry',
				'languageShortcode' => 'de',
				'systemOrder' => 999,
			]),
		];

		$result = $menuEntriesTable->saveMany($menuEntries);
		$this->assertNotFalse($result);

		$this->assertCount(2, $menuEntriesTable->find()->where(['link' => 'de/startseite'])->all());
		$this->assertCount(0, $menuEntriesTable->find()->where(['link' => 'en/startseite'])->all());

		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(1);

		$page->languageShortcode = 'en';

		$options = new ArrayObject();
		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $page, $options);

		$this->assertCount(0, $menuEntriesTable->find()->where(['link' => 'de/startseite'])->all());

		$newMenuEntries = $menuEntriesTable->find()->where(['link' => 'en/startseite'])->orderByAsc('id')->all();
		$this->assertCount(2, $newMenuEntries);

		$menuEntryIds = $newMenuEntries->extract('id')->toList();

		$this->assertSame([
			$menuEntry1->id,
			$menuEntry2->id,
		], $menuEntryIds);

		$menuEntriesTable->deleteAll(['id IN' => $menuEntryIds]);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 * @throws \Exception
	 */
	public function testAfterSaveNotUpdatesMenuEntriesWhenLanguageShortcodeUnchanged(): void {
		$menuEntriesTable = $this->fetchTable('MenuEntries');

		$menuEntries = [
			$menuEntry1 = $menuEntriesTable->newDefaultEntity([
				'menuId' => 1,
				'link' => 'de/startseite',
				'title' => 'Dummy Entry',
				'languageShortcode' => 'de',
				'systemOrder' => 999,
			]),
			$menuEntry2 = $menuEntriesTable->newDefaultEntity([
				'menuId' => 2,
				'link' => 'de/startseite',
				'title' => 'Dummy Entry',
				'languageShortcode' => 'de',
				'systemOrder' => 999,
			]),
		];

		$result = $menuEntriesTable->saveMany($menuEntries);
		$this->assertNotFalse($result);

		$this->assertCount(2, $menuEntriesTable->find()->where(['link' => 'de/startseite'])->all());
		$this->assertCount(0, $menuEntriesTable->find()->where(['link' => 'en/startseite'])->all());

		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(1);

		/** @noinspection PhpFieldImmediatelyRewrittenInspection */
		$page->languageShortcode = 'en';
		$page->languageShortcode = 'de';

		$options = new ArrayObject();
		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $page, $options);

		$this->assertCount(2, $menuEntriesTable->find()->where(['link' => 'de/startseite'])->all());
		$this->assertCount(0, $menuEntriesTable->find()->where(['link' => 'en/startseite'])->all());

		$menuEntryIds = [$menuEntry1->id, $menuEntry2->id];

		$menuEntriesTable->deleteAll(['id IN' => $menuEntryIds]);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveUpdatesDescendantSlugsWhenSlugChanged(): void {
		$pagesTable = $this->fetchTable('Pages');

		$this->createDummyPages();

		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->find('all', skipPageRoleCheck: true)->where([
			'title' => 'Root Employer',
			'languageShortcode' => 'xy',
		])->first();

		$page->slug = 'new-root-slug';

		$options = new ArrayObject();
		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $page, $options);

		$pages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'xy'])->orderByAsc('Pages.id')->all();
		$slugs = $pages->extract('slug')->toList();

		$this->assertSame([
			'root-employer',
			'new-root-slug/child-employer-1',
			'new-root-slug/child-employer-1/grandchild-employer-1',
			'new-root-slug/child-employer-1/grandchild-employer-2',
			'new-root-slug/child-employer-2',
			'new-root-slug/child-employer-3',
			'new-root-slug/child-employer-4',
			'new-root-slug/child-employer-5',
			'new-root-slug/child-employer-5/grandchild-employer-3',
		], $slugs);

		$otherLanguagePages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'yx'])->orderByAsc('Pages.id')->all();
		$slugs = $otherLanguagePages->extract('slug')->toList();

		$this->assertSame([
			'root-employer',
			'root-employer/child-employer-1',
			'root-employer/child-employer-1/grandchild-employer-1',
		], $slugs);

		$this->deleteDummyPages();
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveNotUpdatesParentsSlugsWhenSlugChanged(): void {
		$pagesTable = $this->fetchTable('Pages');

		$this->createDummyPages();

		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->find('all', skipPageRoleCheck: true)->where([
			'title' => 'Child Employer 1',
			'languageShortcode' => 'xy',
		])->first();

		$page->slug = 'new-child-slug';

		$options = new ArrayObject();
		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$this->listener->beforeSave($event, $page, $options);

		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $page, $options);

		$pages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'xy'])->orderByAsc('Pages.id')->all();
		$slugs = $pages->extract('slug')->toList();

		$this->assertSame([
			'root-employer',
			'root-employer/child-employer-1',
			'root-employer/new-child-slug/grandchild-employer-1',
			'root-employer/new-child-slug/grandchild-employer-2',
			'root-employer/child-employer-2',
			'root-employer/child-employer-3',
			'root-employer/child-employer-4',
			'root-employer/child-employer-5',
			'root-employer/child-employer-5/grandchild-employer-3',
		], $slugs);

		$otherLanguagePages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'yx'])->orderByAsc('Pages.id')->all();
		$slugs = $otherLanguagePages->extract('slug')->toList();

		$this->assertSame([
			'root-employer',
			'root-employer/child-employer-1',
			'root-employer/child-employer-1/grandchild-employer-1',
		], $slugs);

		$this->deleteDummyPages();
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveNotUpdatesDescendantSlugsWhenSlugUnchanged(): void {
		$pagesTable = $this->fetchTable('Pages');

		$this->createDummyPages();

		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->find('all', skipPageRoleCheck: true)->where([
			'title' => 'Root Employer',
			'languageShortcode' => 'xy',
		])->first();

		/** @noinspection PhpFieldImmediatelyRewrittenInspection */
		$page->slug = 'new-root-slug';
		$page->slug = 'root-employer';

		$options = new ArrayObject();
		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$this->listener->beforeSave($event, $page, $options);

		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $page, $options);

		$pages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'xy'])->orderByAsc('Pages.id')->all();
		$slugs = $pages->extract('slug')->toList();

		$this->assertSame([
			'root-employer',
			'root-employer/child-employer-1',
			'root-employer/child-employer-1/grandchild-employer-1',
			'root-employer/child-employer-1/grandchild-employer-2',
			'root-employer/child-employer-2',
			'root-employer/child-employer-3',
			'root-employer/child-employer-4',
			'root-employer/child-employer-5',
			'root-employer/child-employer-5/grandchild-employer-3',
		], $slugs);

		$this->deleteDummyPages();
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveUpdatesDescendantParentsActiveWhenActiveChanged(): void {
		$pagesTable = $this->fetchTable('Pages');

		$this->createDummyPages();

		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->find('all', skipPageRoleCheck: true)->where([
			'title' => 'Root Employer',
			'languageShortcode' => 'xy',
		])->first();

		$page->active = false;

		$options = new ArrayObject();
		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$this->listener->beforeSave($event, $page, $options);

		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $page, $options);

		$pages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'xy'])->orderByAsc('Pages.id')->all();
		$actives = $pages->extract(function (Page $page): array {
			return [$page->active, $page->parentsActive];
		})->toList();

		$this->assertSame([
			[true, true],
			[true, false],
			[true, false],
			[true, false],
			[true, false],
			[true, false],
			[true, false],
			[true, false],
			[true, false],
		], $actives);

		$otherLanguagePages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'yx'])->orderByAsc('Pages.id')->all();
		$actives = $otherLanguagePages->extract(function (Page $page): array {
			return [$page->active, $page->parentsActive];
		})->toList();

		$this->assertSame([
			[true, true],
			[true, true],
			[true, true],
		], $actives);

		$page->clean();
		$page->active = true;

		$this->listener->beforeSave($event, $page, $options);

		$this->listener->afterSave($event, $page, $options);

		$pages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'xy'])->orderByAsc('Pages.id')->all();
		$actives = $pages->extract(function (Page $page): array {
			return [$page->active, $page->parentsActive];
		})->toList();

		$this->assertSame([
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
		], $actives);

		$this->deleteDummyPages();
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveNotUpdatesParentsParentsActiveWhenActiveChanged(): void {
		$pagesTable = $this->fetchTable('Pages');

		$this->createDummyPages();

		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->find('all', skipPageRoleCheck: true)->where([
			'title' => 'Child Employer 1',
			'languageShortcode' => 'xy',
		])->first();

		$page->active = false;

		$options = new ArrayObject();
		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$this->listener->beforeSave($event, $page, $options);

		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $page, $options);

		$pages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'xy'])->orderByAsc('Pages.id')->all();
		$actives = $pages->extract(function (Page $page): array {
			return [$page->active, $page->parentsActive];
		})->toList();

		$this->assertSame([
			[true, true],
			[true, true],
			[true, false],
			[true, false],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
		], $actives);

		$otherLanguagePages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'yx'])->orderByAsc('Pages.id')->all();
		$actives = $otherLanguagePages->extract(function (Page $page): array {
			return [$page->active, $page->parentsActive];
		})->toList();

		$this->assertSame([
			[true, true],
			[true, true],
			[true, true],
		], $actives);

		$this->deleteDummyPages();
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveNotUpdatesDescendantParentsActiveWhenActiveUnchanged(): void {
		$pagesTable = $this->fetchTable('Pages');

		$this->createDummyPages();

		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->find()->where([
			'title' => 'Root Employer',
			'languageShortcode' => 'xy',
		])->first();

		/** @noinspection PhpFieldImmediatelyRewrittenInspection */
		$page->active = false;
		$page->active = true;

		$options = new ArrayObject();
		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$this->listener->beforeSave($event, $page, $options);

		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $page, $options);

		$pages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'xy'])->orderByAsc('Pages.id')->all();
		$actives = $pages->extract(function (Page $page): array {
			return [$page->active, $page->parentsActive];
		})->toList();

		$this->assertSame([
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
		], $actives);

		$this->deleteDummyPages();
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveUpdatesDescendantParentsActiveWhenParentsActiveChanged(): void {
		$pagesTable = $this->fetchTable('Pages');

		$this->createDummyPages();

		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->find('all', skipPageRoleCheck: true)->where([
			'title' => 'Root Employer',
			'languageShortcode' => 'xy',
		])->first();

		$page->parentsActive = false;

		$options = new ArrayObject();
		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$this->listener->beforeSave($event, $page, $options);

		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $page, $options);

		$pages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'xy'])->orderByAsc('Pages.id')->all();
		$actives = $pages->extract(function (Page $page): array {
			return [$page->active, $page->parentsActive];
		})->toList();

		$this->assertSame([
			[true, true],
			[true, false],
			[true, false],
			[true, false],
			[true, false],
			[true, false],
			[true, false],
			[true, false],
			[true, false],
		], $actives);

		$otherLanguagePages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'yx'])->orderByAsc('Pages.id')->all();
		$actives = $otherLanguagePages->extract(function (Page $page): array {
			return [$page->active, $page->parentsActive];
		})->toList();

		$this->assertSame([
			[true, true],
			[true, true],
			[true, true],
		], $actives);

		$page->clean();
		$page->parentsActive = true;

		$this->listener->beforeSave($event, $page, $options);

		$this->listener->afterSave($event, $page, $options);

		$pages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'xy'])->orderByAsc('Pages.id')->all();
		$actives = $pages->extract(function (Page $page): array {
			return [$page->active, $page->parentsActive];
		})->toList();

		$this->assertSame([
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
		], $actives);

		$this->deleteDummyPages();
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveNotUpdatesParentsParentsActiveWhenParentsActiveChanged(): void {
		$pagesTable = $this->fetchTable('Pages');

		$this->createDummyPages();

		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->find('all', skipPageRoleCheck: true)->where([
			'title' => 'Child Employer 1',
			'languageShortcode' => 'xy',
		])->first();

		$page->parentsActive = false;

		$options = new ArrayObject();
		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$this->listener->beforeSave($event, $page, $options);

		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $page, $options);

		$pages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'xy'])->orderByAsc('Pages.id')->all();
		$actives = $pages->extract(function (Page $page): array {
			return [$page->active, $page->parentsActive];
		})->toList();

		$this->assertSame([
			[true, true],
			[true, true],
			[true, false],
			[true, false],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
		], $actives);

		$otherLanguagePages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'yx'])->orderByAsc('Pages.id')->all();
		$actives = $otherLanguagePages->extract(function (Page $page): array {
			return [$page->active, $page->parentsActive];
		})->toList();

		$this->assertSame([
			[true, true],
			[true, true],
			[true, true],
		], $actives);

		$this->deleteDummyPages();
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveNotUpdatesDescendantParentsActiveWhenParentsActiveUnchanged(): void {
		$pagesTable = $this->fetchTable('Pages');

		$this->createDummyPages();

		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->find()->where([
			'title' => 'Root Employer',
			'languageShortcode' => 'xy',
		])->first();

		/** @noinspection PhpFieldImmediatelyRewrittenInspection */
		$page->parentsActive = false;
		$page->parentsActive = true;

		$options = new ArrayObject();
		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$this->listener->beforeSave($event, $page, $options);

		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $page, $options);

		$pages = $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'xy'])->orderByAsc('Pages.id')->all();
		$actives = $pages->extract(function (Page $page): array {
			return [$page->active, $page->parentsActive];
		})->toList();

		$this->assertSame([
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
			[true, true],
		], $actives);

		$this->deleteDummyPages();
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveNotUpdatesDescendantParentsActiveWhenParentsActiveForDescendantsWithInactiveParents(): void {
		$pagesTable = $this->fetchTable('Pages');

		$this->createDummyPages();

		/** @var \Awyiss\Model\Entity\Page $root */
		$root = $pagesTable->get(890);
		$root->active = false;
		$pagesTable->save($root, [
			'audit' => ['skip' => true],
			'checkRules' => false,
			'systemOrder' => ['skip' => true],
		]);

		/** @var \Awyiss\Model\Entity\Page $child1 */
		$child1 = $pagesTable->get(891, skipPageRoleCheck: true);

		$this->assertFalse($child1->parentsActive);

		$child1->active = false;
		$pagesTable->save($child1, [
			'audit' => ['skip' => true],
			'checkRules' => false,
			'systemOrder' => ['skip' => true],
		]);

		/** @var \Awyiss\Model\Entity\Page $grandchild */
		$grandchild = $pagesTable->get(892);
		$this->assertFalse($grandchild->parentsActive);

		$root->active = true;

		$options = new ArrayObject();
		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$this->listener->beforeSave($event, $root, $options);

		$event = new Event('Model.Pages.afterSave', $pagesTable);
		$this->listener->afterSave($event, $root, $options);

		/** @var \Awyiss\Model\Entity\Page $child1 */
		$child1 = $pagesTable->get(891, skipPageRoleCheck: true);
		$this->assertTrue($child1->parentsActive);
		$this->assertFalse($child1->active);

		/** @var \Awyiss\Model\Entity\Page $grandchild */
		$grandchild = $pagesTable->get(892, skipPageRoleCheck: true);
		$this->assertFalse($grandchild->parentsActive);
		$this->assertTrue($grandchild->active);

		$this->deleteDummyPages();
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSave()
	 */
	public function testAfterSaveNotUpdatesDescendantParentsActiveWhenParentsActiveForDescendantsWithInactiveParentsAndUpdatesSlugOfAllDescendantsWhenSlugChanged(): void {
		$pagesTable = $this->fetchTable('Pages');

		$this->createDummyPages();

		/** @var \Awyiss\Model\Entity\Page $root */
		$root = $pagesTable->get(890);
		$root->active = false;
		$pagesTable->save($root, [
			'audit' => ['skip' => true],
			'checkRules' => false,
			'systemOrder' => ['skip' => true],
		]);

		/** @var \Awyiss\Model\Entity\Page $child1 */
		$child1 = $pagesTable->get(891, skipPageRoleCheck: true);

		$this->assertFalse($child1->parentsActive);

		$child1->active = false;
		$pagesTable->save($child1, [
			'audit' => ['skip' => true],
			'checkRules' => false,
			'systemOrder' => ['skip' => true],
		]);

		/** @var \Awyiss\Model\Entity\Page $grandchild */
		$grandchild = $pagesTable->get(892);
		$this->assertFalse($grandchild->parentsActive);

		$root->active = true;
		$root->slug = 'new-root-slug';

		$options = new ArrayObject();
		$event = new Event('Model.Pages.beforeSave', $pagesTable);

		$this->listener->beforeSave($event, $root, $options);

		$event = new Event('Model.Pages.afterSave', $pagesTable);
		$this->listener->afterSave($event, $root, $options);

		/** @var \Awyiss\Model\Entity\Page $child1 */
		$child1 = $pagesTable->get(891, skipPageRoleCheck: true);
		$this->assertTrue($child1->parentsActive);
		$this->assertFalse($child1->active);
		$this->assertSame('new-root-slug/child-employer-1', $child1->slug);

		/** @var \Awyiss\Model\Entity\Page $grandchild */
		$grandchild = $pagesTable->get(892, skipPageRoleCheck: true);
		$this->assertFalse($grandchild->parentsActive);
		$this->assertTrue($grandchild->active);
		$this->assertSame('new-root-slug/child-employer-1/grandchild-employer-1', $grandchild->slug);

		$this->deleteDummyPages();
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeSoftDelete()
	 * @throws \Exception
	 */
	public function testBeforeSoftDeleteDisabledCascadingOnChildContents(): void {
		$pagesTable = $this->fetchTable('Pages');

		$this->assertTrue($pagesTable->Contents->ChildContents->getCascadeCallbacks());
		$this->assertTrue($pagesTable->Contents->ChildContents->getDependent());

		$event = new Event('Model.Pages.beforeSoftDelete', $pagesTable);

		$this->listener->beforeSoftDelete($event);

		$this->assertFalse($pagesTable->Contents->ChildContents->getCascadeCallbacks());
		$this->assertFalse($pagesTable->Contents->ChildContents->getDependent());
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeDelete()
	 * @throws \Exception
	 */
	public function testBeforeDeleteDisabledCascadingOnChildContents(): void {
		$pagesTable = $this->fetchTable('Pages');

		$this->assertTrue($pagesTable->Contents->ChildContents->getCascadeCallbacks());
		$this->assertTrue($pagesTable->Contents->ChildContents->getDependent());

		$event = new Event('Model.Pages.beforeDelete', $pagesTable);

		$this->listener->beforeDelete($event);

		$this->assertFalse($pagesTable->Contents->ChildContents->getCascadeCallbacks());
		$this->assertFalse($pagesTable->Contents->ChildContents->getDependent());
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterSoftDelete()
	 * @throws \Exception
	 */
	public function testAfterSoftDeleteEnabledCascadingOnChildContents(): void {
		$pagesTable = $this->fetchTable('Pages');

		$event = new Event('Model.Pages.beforeSoftDelete', $pagesTable);

		$this->listener->beforeSoftDelete($event);

		$this->assertFalse($pagesTable->Contents->ChildContents->getCascadeCallbacks());
		$this->assertFalse($pagesTable->Contents->ChildContents->getDependent());

		$event = new Event('Model.Pages.afterSoftDelete', $pagesTable);
		$this->listener->afterSoftDelete($event);

		$this->assertTrue($pagesTable->Contents->ChildContents->getCascadeCallbacks());
		$this->assertTrue($pagesTable->Contents->ChildContents->getDependent());
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterDelete()
	 * @throws \Exception
	 */
	public function testAfterDeleteEnabledCascadingOnChildContents(): void {
		$pagesTable = $this->fetchTable('Pages');

		$event = new Event('Model.Pages.beforeDelete', $pagesTable);

		$this->listener->beforeDelete($event);

		$this->assertFalse($pagesTable->Contents->ChildContents->getCascadeCallbacks());
		$this->assertFalse($pagesTable->Contents->ChildContents->getDependent());

		$event = new Event('Model.Pages.afterDelete', $pagesTable);
		$this->listener->afterDelete($event);

		$this->assertTrue($pagesTable->Contents->ChildContents->getCascadeCallbacks());
		$this->assertTrue($pagesTable->Contents->ChildContents->getDependent());
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeDelete()
	 * @see \Awyiss\Event\Backend\PagesListener::afterDelete()
	 * @throws \Exception
	 */
	public function testDeleteEventsToggleCascadingOnChildNewsletterContents(): void {
		/** @var \Awyiss\Model\Table\PagesTable $newslettersTable */
		$newslettersTable = $this->fetchTable('Newsletters');
		$childNewsletterContents = $newslettersTable->NewsletterContents->ChildNewsletterContents;

		$this->assertTrue($childNewsletterContents->getCascadeCallbacks());
		$this->assertTrue($childNewsletterContents->getDependent());

		$this->listener->beforeDelete(new Event('Model.Newsletters.beforeDelete', $newslettersTable));

		$this->assertFalse($childNewsletterContents->getCascadeCallbacks());
		$this->assertFalse($childNewsletterContents->getDependent());

		$this->listener->afterDelete(new Event('Model.Newsletters.afterDelete', $newslettersTable));

		$this->assertTrue($childNewsletterContents->getCascadeCallbacks());
		$this->assertTrue($childNewsletterContents->getDependent());
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeSoftDelete()
	 * @see \Awyiss\Event\Backend\PagesListener::afterSoftDelete()
	 * @throws \Exception
	 */
	public function testSoftDeleteEventsToggleCascadingOnChildNewsletterContents(): void {
		/** @var \Awyiss\Model\Table\PagesTable $newslettersTable */
		$newslettersTable = $this->fetchTable('Newsletters');
		$childNewsletterContents = $newslettersTable->NewsletterContents->ChildNewsletterContents;

		$this->listener->beforeSoftDelete(new Event('Model.Newsletters.beforeSoftDelete', $newslettersTable));

		$this->assertFalse($childNewsletterContents->getCascadeCallbacks());
		$this->assertFalse($childNewsletterContents->getDependent());

		$this->listener->afterSoftDelete(new Event('Model.Newsletters.afterSoftDelete', $newslettersTable));

		$this->assertTrue($childNewsletterContents->getCascadeCallbacks());
		$this->assertTrue($childNewsletterContents->getDependent());
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::afterCopy()
	 */
	public function testAfterCopyCopiesNewsletterContents(): void {
		$this->loginWithAuthorization();

		$newslettersTable = $this->fetchTable('Newsletters');
		$newsletterContentsTable = $this->fetchTable('NewsletterContents');

		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $newslettersTable->get(60);
		$copy = $newslettersTable->save($page, ['asCopy' => true, 'audit' => ['skip' => true], 'systemOrder' => ['skip' => true]]);
		$this->assertNotFalse($copy);

		try {
			$this->assertCount(4, $newsletterContentsTable->find()->where(['pageId' => 60])->all());

			/** @var array<string, \Awyiss\Model\Entity\NewsletterContent> $copiedContents */
			$copiedContents = $newsletterContentsTable
				->find()
				->where(['pageId' => $copy->id, 'title IS NOT' => null])
				->all()
				->indexBy('title')
				->toArray()
			;
			$this->assertCount(4, $newsletterContentsTable->find()->where(['pageId' => $copy->id])->all());

			// The hierarchy must point to the copied contents, not to the original ones
			$parent = $copiedContents['Newsletter hierarchy parent'];
			$child = $copiedContents['Newsletter hierarchy child'];
			$grandchild = $copiedContents['Newsletter hierarchy grandchild'];

			$this->assertNotSame(2, $parent->id);
			$this->assertNull($parent->parentId);
			$this->assertSame($parent->id, $child->parentId);
			$this->assertSame($child->id, $grandchild->parentId);
		}
		finally {
			$this->deleteNewsletterCopy($copy->id);
		}
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::beforeDelete()
	 * @see \Awyiss\Event\Backend\PagesListener::beforeSoftDelete()
	 */
	public function testDeleteNewsletterDeletesNewsletterContents(): void {
		$this->loginWithAuthorization();

		$newslettersTable = $this->fetchTable('Newsletters');
		$newsletterContentsTable = $this->fetchTable('NewsletterContents');

		// Delete a copy, because the seeded newsletter is needed by other tests
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $newslettersTable->get(60);
		$copy = $newslettersTable->save($page, ['asCopy' => true, 'audit' => ['skip' => true], 'systemOrder' => ['skip' => true]]);
		$this->assertNotFalse($copy);

		try {
			$this->assertCount(4, $newsletterContentsTable->find()->where(['pageId' => $copy->id])->all());

			$this->assertTrue($newslettersTable->delete($copy));

			$this->assertCount(0, $newsletterContentsTable->find()->where(['pageId' => $copy->id])->all());
			$this->assertCount(4, $newsletterContentsTable->find()->where(['pageId' => 60])->all());
		}
		finally {
			$this->deleteNewsletterCopy($copy->id);
		}
	}


	/**
	 * Logs in and adds the authorization service, which the copy and the deletion of pages need.
	 *
	 * @return void
	 */
	protected function loginWithAuthorization(): void {
		$request = Router::getRequest();
		$request = $request->withAttribute('authorization', new AuthorizationService('Backend'));
		Router::setRequest($request);

		$this->login();
	}


	/**
	 * Removes a copied newsletter and its contents from the database, including soft deleted rows.
	 *
	 * @param int $pageId
	 * @return void
	 */
	protected function deleteNewsletterCopy(int $pageId): void {
		$newsletterContentsTable = $this->fetchTable('NewsletterContents');

		$contentIds = $newsletterContentsTable
			->find('withDeleted')
			->select(['id'])
			->where(['pageId' => $pageId])
			->all()
			->extract('id')
			->toList()
		;
		if ($contentIds) {
			$this->fetchTable('MediaAssignments')->deleteAll([
				'scope' => 'NewsletterContents',
				'foreignKey IN' => $contentIds,
			]);
		}

		$newsletterContentsTable->deleteAll(['pageId' => $pageId]);
		$this->fetchTable('Newsletters')->deleteAll(['id' => $pageId]);
	}


	/**
	 * @return void
	 */
	protected function createDummyPages(): void {
		$pagesTable = $this->fetchTable('Pages');
		$attributesPagesTable = $this->fetchTable('AttributesPages');
		$attributesNewsTable = $this->fetchTable('AttributesNews');

		$pagesTable->deleteAll(['languageShortcode' => 'xy']);
		$pagesTable->deleteAll(['languageShortcode' => 'yx']);
		$attributesPagesTable->deleteAll(['pageId >=' => 890, 'pageId <=' => 901]);
		$attributesNewsTable->deleteAll(['pageId >=' => 890, 'pageId <=' => 901]);

		$insertQuery = $pagesTable->insertQuery();
		$insertQuery->insert([
			'id',
			'title',
			'slug',
			'pageRoleId',
			'pageTemplateId',
			'active',
			'languageShortcode',
			'parentId',
			'systemOrder',
		]);

		$insertQuery->values([
			'id' => 890,
			'title' => 'Root Employer',
			'slug' => 'root-employer',
			'pageRoleId' => 1,
			'pageTemplateId' => 1,
			'active' => true,
			'languageShortcode' => 'xy',
			'parentId' => null,
			'systemOrder' => 1,
		]);

		$insertQuery->values([
			'id' => 891,
			'title' => 'Child Employer 1',
			'slug' => 'root-employer/child-employer-1',
			'pageRoleId' => 3,
			'pageTemplateId' => 1,
			'active' => true,
			'languageShortcode' => 'xy',
			'parentId' => 890,
			'systemOrder' => 1,
		]);

		$insertQuery->values([
			'id' => 892,
			'title' => 'Grandchild Employer 1',
			'slug' => 'root-employer/child-employer-1/grandchild-employer-1',
			'pageRoleId' => 1,
			'pageTemplateId' => 1,
			'active' => true,
			'languageShortcode' => 'xy',
			'parentId' => 891,
			'systemOrder' => 1,
		]);

		$insertQuery->values([
			'id' => 893,
			'title' => 'Grandchild Employer 2',
			'slug' => 'root-employer/child-employer-1/grandchild-employer-2',
			'pageRoleId' => 3,
			'pageTemplateId' => 1,
			'active' => true,
			'languageShortcode' => 'xy',
			'parentId' => 891,
			'systemOrder' => 2,
		]);

		$insertQuery->values([
			'id' => 894,
			'title' => 'Child Employer 2',
			'slug' => 'root-employer/child-employer-2',
			'pageRoleId' => 1,
			'pageTemplateId' => 1,
			'active' => true,
			'languageShortcode' => 'xy',
			'parentId' => 890,
			'systemOrder' => 2,
		]);

		$insertQuery->values([
			'id' => 895,
			'title' => 'Child Employer 3',
			'slug' => 'root-employer/child-employer-3',
			'pageRoleId' => 1,
			'pageTemplateId' => 1,
			'active' => true,
			'languageShortcode' => 'xy',
			'parentId' => 890,
			'systemOrder' => 3,
		]);

		$insertQuery->values([
			'id' => 896,
			'title' => 'Child Employer 4',
			'slug' => 'root-employer/child-employer-4',
			'pageRoleId' => 1,
			'pageTemplateId' => 1,
			'active' => true,
			'languageShortcode' => 'xy',
			'parentId' => 890,
			'systemOrder' => 4,
		]);

		$insertQuery->values([
			'id' => 897,
			'title' => 'Child Employer 5',
			'slug' => 'root-employer/child-employer-5',
			'pageRoleId' => 1,
			'pageTemplateId' => 1,
			'active' => true,
			'languageShortcode' => 'xy',
			'parentId' => 890,
			'systemOrder' => 5,
		]);

		$insertQuery->values([
			'id' => 898,
			'title' => 'Grandchild Employer 3',
			'slug' => 'root-employer/child-employer-5/grandchild-employer-3',
			'pageRoleId' => 1,
			'pageTemplateId' => 1,
			'active' => true,
			'languageShortcode' => 'xy',
			'parentId' => 897,
			'systemOrder' => 3,
		]);

		$insertQuery->values([
			'id' => 899,
			'title' => 'Root in Different Language',
			'slug' => 'root-employer',
			'pageRoleId' => 1,
			'pageTemplateId' => 1,
			'active' => true,
			'languageShortcode' => 'yx',
			'parentId' => null,
			'systemOrder' => 1,
		]);

		$insertQuery->values([
			'id' => 900,
			'title' => 'Child Employer 1',
			'slug' => 'root-employer/child-employer-1',
			'pageRoleId' => 1,
			'pageTemplateId' => 1,
			'active' => true,
			'languageShortcode' => 'yx',
			'parentId' => 899,
			'systemOrder' => 1,
		]);

		$insertQuery->values([
			'id' => 901,
			'title' => 'Grandchild Employer 1',
			'slug' => 'root-employer/child-employer-1/grandchild-employer-1',
			'pageRoleId' => 1,
			'pageTemplateId' => 1,
			'active' => true,
			'languageShortcode' => 'yx',
			'parentId' => 900,
			'systemOrder' => 1,
		]);

		$this->assertNotFalse($insertQuery->execute());

		$this->assertCount(9, $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'xy'])->all());
		$this->assertCount(3, $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'yx'])->all());
	}


	/**
	 * @return void
	 */
	protected function deleteDummyPages(): void {
		$pagesTable = $this->fetchTable('Pages');
		$attributesPagesTable = $this->fetchTable('AttributesPages');
		$attributesNewsTable = $this->fetchTable('AttributesNews');

		$pagesTable->deleteAll(['languageShortcode' => 'xy']);
		$pagesTable->deleteAll(['languageShortcode' => 'yx']);
		$attributesPagesTable->deleteAll(['pageId >=' => 890, 'pageId <=' => 901]);
		$attributesNewsTable->deleteAll(['pageId >=' => 890, 'pageId <=' => 901]);

		$this->assertCount(0, $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'xy'])->all());
		$this->assertCount(0, $pagesTable->find('all', skipPageRoleCheck: true)->where(['languageShortcode' => 'yx'])->all());
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::detectLanguageChange()
	 * @see \Awyiss\Event\Backend\PagesListener::createAutoTranslationJobs()
	 */
	public function testAfterSaveCommitCreatesAutoTranslationJobWhenLanguageChanges(): void {
		/** @noinspection PhpFieldAssignmentTypeMismatchInspection */
		$this->listener = $this->getStubBuilder(PagesListener::class)
			->onlyMethods(['updateMenuEntries'])
			->getStub();

		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'auto');

		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $entity */
		$entity = $pagesTable->get(1);
		// Change language from 'de' to 'es'
		$entity->languageShortcode = 'es';

		$options = new ArrayObject(['transactionId' => 'test-transaction-1']);
		$event = new Event('Model.Pages.afterSave', $pagesTable);

		// Call afterSave to detect language change
		$this->listener->afterSave($event, $entity, $options);

		// Mock Queue and Locks tables
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->setConstructorArgs([
				['table' => 'queued_jobs'],
			])
			->onlyMethods(['createJob'])
			->getMock();

		$queueTable->expects($this->once())
			->method('createJob')
			->with(
				'AutoTranslate',
				$this->callback(function ($data) {
					return $data['sourceLanguage'] === 'de'
						&& $data['targetLanguage'] === 'es'
						&& $data['ids'] === [1]
						&& $data['type'] === 'page';
				}),
				[
					'group' => 'general',
					'priority' => 1,
					'reference' => 'System::autoTranslation',
				]
			);

		$locksTable = $this->getMockBuilder(LocksTable::class)
			->onlyMethods(['saveMany'])
			->getMock();

		$locksTable->expects($this->once())
			->method('saveMany')
			->with(
				$this->callback(function ($locks) {
					return count($locks) === 1
						&& $locks[0]->scope === 'Pages'
						&& $locks[0]->foreignKey === 1
						&& $locks[0]->uniqueId === 'autoTranslate';
				}),
				['checkRules' => false]
			);

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);
		$tableLocator->remove('Locks');
		$tableLocator->set('Locks', $locksTable);

		// Call afterSaveCommit to trigger job creation
		$event = new Event('Model.Pages.afterSaveCommit', $pagesTable);
		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::detectLanguageChange()
	 * @see \Awyiss\Event\Backend\PagesListener::createAutoTranslationJobs()
	 */
	public function testAfterSaveCommitBundlesMultiplePagesIntoOneJob(): void {
		/** @noinspection PhpFieldAssignmentTypeMismatchInspection */
		$this->listener = $this->getStubBuilder(PagesListener::class)
			->onlyMethods(['updateMenuEntries'])
			->getStub();

		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'auto');

		$pagesTable = $this->fetchTable('Pages');

		// Change language for multiple pages from 'de' to 'es'
		$options = new ArrayObject(['transactionId' => 'test-transaction-1']);
		$event = new Event('Model.Pages.afterSave', $pagesTable);

		foreach ([1, 2, 3] as $pageId) {
			/** @var \Awyiss\Model\Entity\Page $entity */
			$entity = $pagesTable->get($pageId);
			$entity->setNew(false);
			$entity->clean();
			$entity->languageShortcode = 'es';

			$this->listener->afterSave($event, $entity, $options);
		}

		// Mock Queue and Locks tables
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->setConstructorArgs([
				['table' => 'queued_jobs'],
			])
			->onlyMethods(['createJob'])
			->getMock();

		$queueTable->expects($this->once())
			->method('createJob')
			->with(
				'AutoTranslate',
				$this->callback(function ($data) {
					return $data['sourceLanguage'] === 'de'
						&& $data['targetLanguage'] === 'es'
						&& $data['ids'] === [1, 2, 3]
						&& $data['type'] === 'page';
				}),
				[
					'group' => 'general',
					'priority' => 1,
					'reference' => 'System::autoTranslation',
				]
			);

		$locksTable = $this->getMockBuilder(LocksTable::class)
			->onlyMethods(['saveMany'])
			->getMock();

		$locksTable->expects($this->once())
			->method('saveMany')
			->with(
				$this->callback(function ($locks) {
					return count($locks) === 3;
				}),
				['checkRules' => false]
			);

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);
		$tableLocator->remove('Locks');
		$tableLocator->set('Locks', $locksTable);

		// Call afterSaveCommit to trigger job creation
		/** @var \Awyiss\Model\Entity\Page $entity */
		$entity = $pagesTable->get(1, skipPageRoleCheck: true);
		$event = new Event('Model.Pages.afterSaveCommit', $pagesTable);
		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::detectLanguageChange()
	 * @see \Awyiss\Event\Backend\PagesListener::createAutoTranslationJobs()
	 */
	public function testAfterSaveCommitGroupsPagesbyPageRole(): void {
		/** @noinspection PhpFieldAssignmentTypeMismatchInspection */
		$this->listener = $this->getStubBuilder(PagesListener::class)
			->onlyMethods(['updateMenuEntries'])
			->getStub();

		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'auto');

		$pagesTable = $this->fetchTable('Pages');
		$newsTable = $this->fetchTable('News');

		$options = new ArrayObject(['transactionId' => 'test-transaction-1']);

		// Change language for a page
		/** @var \Awyiss\Model\Entity\Page $page */
		$page = $pagesTable->get(1);
		$page->languageShortcode = 'es';

		$event = new Event('Model.Pages.afterSave', $pagesTable);
		$this->listener->afterSave($event, $page, $options);

		// Change language for a news page (page role 3)
		/** @var \Awyiss\Model\Entity\Page $news */
		$news = $newsTable->get(40);
		$news->languageShortcode = 'es';

		$event = new Event('Model.News.afterSave', $newsTable);
		$this->listener->afterSave($event, $news, $options);

		// Mock Queue and Locks tables
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->setConstructorArgs([
				['table' => 'queued_jobs'],
			])
			->onlyMethods(['createJob'])
			->getMock();

		// Expect two separate jobs - one for 'page' and one for 'news'
		$queueTable->expects($this->exactly(2))
			->method('createJob')
			->with(
				'AutoTranslate',
				$this->callback(function ($data) {
					// Either it's the news job or the page job
					$isNewsJob = $data['sourceLanguage'] === 'de'
						&& $data['targetLanguage'] === 'es'
						&& $data['type'] === 'news'
						&& $data['ids'] === [40];

					$isPageJob = $data['sourceLanguage'] === 'de'
						&& $data['targetLanguage'] === 'es'
						&& $data['type'] === 'page'
						&& $data['ids'] === [1];

					return $isNewsJob || $isPageJob;
				}),
				[
					'group' => 'general',
					'priority' => 1,
					'reference' => 'System::autoTranslation',
				]
			);

		$locksTable = $this->getMockBuilder(LocksTable::class)
			->onlyMethods(['saveMany'])
			->getMock();

		$locksTable->expects($this->exactly(2))
			->method('saveMany')
			->with(
				$this->callback(function ($locks) {
					// Either it's the news lock or the page lock
					$isNewsLock = count($locks) === 1
						&& $locks[0]->scope === 'News'
						&& $locks[0]->foreignKey === 40;

					$isPageLock = count($locks) === 1
						&& $locks[0]->scope === 'Pages'
						&& $locks[0]->foreignKey === 1;

					return $isNewsLock || $isPageLock;
				}),
				['checkRules' => false]
			);

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);
		$tableLocator->remove('Locks');
		$tableLocator->set('Locks', $locksTable);

		// Call afterSaveCommit to trigger job creation
		$event = new Event('Model.Pages.afterSaveCommit', $pagesTable);
		$this->listener->afterSaveCommit($event, $page, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::detectLanguageChange()
	 * @see \Awyiss\Event\Backend\PagesListener::createAutoTranslationJobs()
	 */
	public function testAfterSaveCommitNotCreatesJobWhenAutoTranslateDisabled(): void {
		/** @noinspection PhpFieldAssignmentTypeMismatchInspection */
		$this->listener = $this->getStubBuilder(PagesListener::class)
			->onlyMethods(['updateMenuEntries'])
			->getStub();

		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'disabled');

		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $entity */
		$entity = $pagesTable->get(1);
		$entity->languageShortcode = 'es';

		$options = new ArrayObject(['transactionId' => 'test-transaction-1']);

		// Mock Queue and Locks tables
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->setConstructorArgs([
				['table' => 'queued_jobs'],
			])
			->onlyMethods(['createJob'])
			->getMock();

		$queueTable->expects($this->never())->method('createJob');

		$locksTable = $this->getMockBuilder(LocksTable::class)
			->onlyMethods(['saveMany'])
			->getMock();

		$locksTable->expects($this->never())->method('saveMany');

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);
		$tableLocator->remove('Locks');
		$tableLocator->set('Locks', $locksTable);

		// Call afterSaveCommit
		$event = new Event('Model.Pages.afterSaveCommit', $pagesTable);
		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::detectLanguageChange()
	 * @see \Awyiss\Event\Backend\PagesListener::createAutoTranslationJobs()
	 */
	public function testAfterSaveCommitNotCreatesJobWhenAutoTranslateManual(): void {
		/** @noinspection PhpFieldAssignmentTypeMismatchInspection */
		$this->listener = $this->getStubBuilder(PagesListener::class)
			->onlyMethods(['updateMenuEntries'])
			->getStub();

		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'manual');

		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $entity */
		$entity = $pagesTable->get(1);
		$entity->languageShortcode = 'es';

		$options = new ArrayObject(['transactionId' => 'test-transaction-1']);

		// Mock Queue and Locks tables
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->setConstructorArgs([
				['table' => 'queued_jobs'],
			])
			->onlyMethods(['createJob'])
			->getMock();

		$queueTable->expects($this->never())->method('createJob');

		$locksTable = $this->getMockBuilder(LocksTable::class)
			->onlyMethods(['saveMany'])
			->getMock();

		$locksTable->expects($this->never())->method('saveMany');

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);
		$tableLocator->remove('Locks');
		$tableLocator->set('Locks', $locksTable);

		// Call afterSaveCommit
		$event = new Event('Model.Pages.afterSaveCommit', $pagesTable);
		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::detectLanguageChange()
	 */
	public function testAfterSaveNotDetectsLanguageChangeWhenNoTransactionId(): void {
		/** @noinspection PhpFieldAssignmentTypeMismatchInspection */
		$this->listener = $this->getStubBuilder(PagesListener::class)
			->onlyMethods(['updateMenuEntries'])
			->getStub();

		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'auto');

		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $entity */
		$entity = $pagesTable->get(1);
		$entity->languageShortcode = 'es';

		$options = new ArrayObject([]);
		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $entity, $options);

		// Mock Queue and Locks tables
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->setConstructorArgs([
				['table' => 'queued_jobs'],
			])
			->onlyMethods(['createJob'])
			->getMock();

		$queueTable->expects($this->never())->method('createJob');

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		// Call afterSaveCommit
		$event = new Event('Model.Pages.afterSaveCommit', $pagesTable);
		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::detectLanguageChange()
	 */
	public function testAfterSaveNotDetectsLanguageChangeWhenLanguageNotChanged(): void {
		/** @noinspection PhpFieldAssignmentTypeMismatchInspection */
		$this->listener = $this->getStubBuilder(PagesListener::class)
			->onlyMethods(['updateMenuEntries'])
			->getStub();

		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'auto');

		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $entity */
		$entity = $pagesTable->get(1);
		// Change only title, not language
		$entity->title = 'New Title';
		$entity->languageShortcode = 'de';

		$options = new ArrayObject(['transactionId' => 'test-transaction-1']);
		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $entity, $options);

		// Mock Queue and Locks tables
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->setConstructorArgs([
				['table' => 'queued_jobs'],
			])
			->onlyMethods(['createJob'])
			->getMock();

		$queueTable->expects($this->never())->method('createJob');

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		// Call afterSaveCommit
		$event = new Event('Model.Pages.afterSaveCommit', $pagesTable);
		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\PagesListener::createAutoTranslationJobs()
	 */
	public function testAfterSaveCommitIgnoresExceptionWhenLockSaveFails(): void {
		/** @noinspection PhpFieldAssignmentTypeMismatchInspection */
		$this->listener = $this->getStubBuilder(PagesListener::class)
			->onlyMethods(['updateMenuEntries'])
			->getStub();

		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'auto');

		$pagesTable = $this->fetchTable('Pages');
		/** @var \Awyiss\Model\Entity\Page $entity */
		$entity = $pagesTable->get(1);
		$entity->languageShortcode = 'es';

		$options = new ArrayObject(['transactionId' => 'test-transaction-1']);
		$event = new Event('Model.Pages.afterSave', $pagesTable);

		$this->listener->afterSave($event, $entity, $options);

		// Mock Queue and Locks tables
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->setConstructorArgs([
				['table' => 'queued_jobs'],
			])
			->onlyMethods(['createJob'])
			->getMock();

		$queueTable->expects($this->once())->method('createJob');

		$locksTable = $this->getMockBuilder(LocksTable::class)->onlyMethods(['saveMany'])->getMock();

		// Simulate saveMany throwing an exception
		$locksTable->expects($this->once())->method('saveMany')->willThrowException(new Exception('Lock save failed'));

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);
		$tableLocator->remove('Locks');
		$tableLocator->set('Locks', $locksTable);

		// Call afterSaveCommit - should not throw exception
		$event = new Event('Model.Pages.afterSaveCommit', $pagesTable);
		$this->listener->afterSaveCommit($event, $entity, $options);
	}
}
