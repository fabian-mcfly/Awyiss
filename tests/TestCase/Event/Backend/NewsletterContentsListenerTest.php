<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Event\Backend;


use ArrayObject;
use Awyiss\Awyiss;
use Awyiss\Event\Backend\NewsletterContentsListener;
use Awyiss\Event\EventListenersProvider;
use Awyiss\Middleware\DesignMiddleware;
use Awyiss\Model\Table\LocksTable;
use Awyiss\Routing\Router;
use Awyiss\Test\TestSuite\TestCase;
use Cake\Core\Configure;
use Cake\Datasource\FactoryLocator;
use Cake\Event\Event;
use Exception;
use Queue\Model\Table\QueuedJobsTable;


/**
 * NewsletterContentsListener Test Case
 *
 * @see \Awyiss\Event\Backend\NewsletterContentsListener
 */
class NewsletterContentsListenerTest extends TestCase {
	/**
	 * @var \Awyiss\Event\Backend\NewsletterContentsListener
	 */
	protected NewsletterContentsListener $listener;


	/**
	 * @inheritDoc
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->listener = new NewsletterContentsListener();
	}


	/**
	 * @inheritDoc
	 */
	protected function tearDown(): void {
		parent::tearDown();

		EventListenersProvider::reset();

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::implementedEvents()
	 */
	public function testImplementedEvents(): void {
		$result = $this->listener->implementedEvents();

		$this->assertSame([
			'Model.NewsletterContents.beforeSave' => 'beforeSave',
			'Model.NewsletterContents.afterSave' => 'afterSave',
			'Model.NewsletterContents.afterSaveCommit' => 'afterSaveCommit',
			'Model.Newsletters.afterSaveCommit' => 'afterNewsletterSaveCommit',
			'Configuration.NewsletterContents.Backend.columnSystem.className.afterSaveCommit' => 'recompileAfterClassNameSave',
			'Configuration.NewsletterContents.Backend.columnSystem.maxColumns.afterSaveCommit' => 'recompileAfterMaxColumnsSave',
			'Configuration.NewsletterContents.Backend.columnSystem.className.afterDeleteCommit' => 'recompileAfterClassNameDelete',
			'Configuration.NewsletterContents.Backend.columnSystem.maxColumns.afterDeleteCommit' => 'recompileAfterMaxColumnsDelete',
		], $result);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::beforeSave()
	 */
	public function testBeforeSaveEmptiesTitleTagWhenEmptyTitle(): void {
		$entity = $this->fetchTable('NewsletterContents')->newDefaultEntity([
			'title' => '',
			'titleTag' => 'h2',
		]);

		$event = new Event('Model.NewsletterContents.beforeSave', $this->fetchTable('NewsletterContents'));

		$this->listener->beforeSave($event, $entity);

		$this->assertNull($entity->titleTag);

		$entity = $this->fetchTable('NewsletterContents')->newDefaultEntity([
			'title' => 'Foobar',
			'titleTag' => 'h2',
		]);

		$event = new Event('Model.NewsletterContents.beforeSave', $this->fetchTable('NewsletterContents'));

		$this->listener->beforeSave($event, $entity);

		$this->assertSame('h2', $entity->titleTag);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::beforeSave()
	 */
	public function testBeforeSaveEmptiesSubtitleTagWhenEmptySubtitle(): void {
		$entity = $this->fetchTable('NewsletterContents')->newDefaultEntity([
			'subtitle' => '',
			'subtitleTag' => 'h3',
		]);

		$event = new Event('Model.NewsletterContents.beforeSave', $this->fetchTable('NewsletterContents'));

		$this->listener->beforeSave($event, $entity);

		$this->assertNull($entity->subtitleTag);

		$entity = $this->fetchTable('NewsletterContents')->newDefaultEntity([
			'subtitle' => 'Foobar',
			'subtitleTag' => 'h3',
		]);

		$event = new Event('Model.NewsletterContents.beforeSave', $this->fetchTable('NewsletterContents'));

		$this->listener->beforeSave($event, $entity);

		$this->assertSame('h3', $entity->subtitleTag);
	}


	/**
	 * @return void
	 * @throws \Exception
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::recompileAfterClassNameSave
	 */
	public function testRecompilesFrontendScssWhenColumnClassNameChanged(): void {
		$designMiddlewareMock = $this->createMock(DesignMiddleware::class);
		$designMiddlewareMock->expects($this->exactly(2))->method('resetDesignVariables');
		$callCount = 0;
		$designMiddlewareMock->expects($this->exactly(2))->method('compileScss')->with(
			true,
			$this->callback(function ($value) use (&$callCount) {
				$callCount++;

				if ($callCount === 1) {
					return $value === Awyiss::REALM_FRONTEND;
				}
				if ($callCount === 2) {
					return $value === Awyiss::REALM_BACKEND;
				}

				return false;
			})
		);

		$request = Router::getRequest();
		$request = $request->withAttribute('design', $designMiddlewareMock);
		Router::setRequest($request);

		$configTable = $this->fetchTable('Configuration');

		$entity = $configTable->newDefaultEntity([
			'scope' => 'NewsletterContents',
			'realm' => Awyiss::REALM_BACKEND,
			'identifier' => 'columnSystem.className',
			'value' => '\Awyiss\Utility\Content\ColumnSystem\BootstrapColumnSystem',
		]);

		$event = new Event('Model.Configuration.afterSaveCommit');

		$this->listener->recompileAfterClassNameSave($event, $entity);

		$this->assertSame(
			'\Awyiss\Utility\Content\ColumnSystem\BootstrapColumnSystem',
			Configure::read('Awyiss.NewsletterContents.Backend.columnSystem.className')
		);
	}


	/**
	 * @return void
	 * @throws \Exception
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::recompileAfterMaxColumnsSave()
	 */
	public function testRecompilesFrontendScssWhenColumnMaxColumnsChanged(): void {
		$designMiddlewareMock = $this->createMock(DesignMiddleware::class);
		$designMiddlewareMock->expects($this->exactly(2))->method('resetDesignVariables');
		$callCount = 0;
		$designMiddlewareMock->expects($this->exactly(2))->method('compileScss')->with(
			true,
			$this->callback(function ($value) use (&$callCount) {
				$callCount++;

				if ($callCount === 1) {
					return $value === Awyiss::REALM_FRONTEND;
				}
				if ($callCount === 2) {
					return $value === Awyiss::REALM_BACKEND;
				}

				return false;
			})
		);

		$request = Router::getRequest();
		$request = $request->withAttribute('design', $designMiddlewareMock);
		Router::setRequest($request);

		$configTable = $this->fetchTable('Configuration');

		$entity = $configTable->newDefaultEntity([
			'scope' => 'NewsletterContents',
			'realm' => Awyiss::REALM_BACKEND,
			'identifier' => 'columnSystem.maxColumns',
			'value' => 10,
		]);

		$event = new Event('Model.Configuration.afterSaveCommit');

		$this->listener->recompileAfterMaxColumnsSave($event, $entity);

		$this->assertSame(10, Configure::read('Awyiss.NewsletterContents.Backend.columnSystem.maxColumns'));
	}


	/**
	 * @return void
	 * @throws \Exception
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::recompileAfterClassNameDelete()
	 */
	public function testRecompilesFrontendScssWhenColumnClassNameDeleted(): void {
		$designMiddlewareMock = $this->createMock(DesignMiddleware::class);
		$designMiddlewareMock->expects($this->exactly(2))->method('resetDesignVariables');
		$callCount = 0;
		$designMiddlewareMock->expects($this->exactly(2))->method('compileScss')->with(
			true,
			$this->callback(function ($value) use (&$callCount) {
				$callCount++;

				if ($callCount === 1) {
					return $value === Awyiss::REALM_FRONTEND;
				}
				if ($callCount === 2) {
					return $value === Awyiss::REALM_BACKEND;
				}

				return false;
			})
		);

		$request = Router::getRequest();
		$request = $request->withAttribute('design', $designMiddlewareMock);
		Router::setRequest($request);

		$this->listener->recompileAfterClassNameDelete();

		$this->assertNull(Configure::read('Awyiss.NewsletterContents.Backend.columnSystem.className'));
	}


	/**
	 * @return void
	 * @throws \Exception
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::recompileAfterMaxColumnsDelete()
	 */
	public function testRecompilesFrontendScssWhenColumnMaxColumnsDeleted(): void {
		$designMiddlewareMock = $this->createMock(DesignMiddleware::class);
		$designMiddlewareMock->expects($this->exactly(2))->method('resetDesignVariables');
		$callCount = 0;
		$designMiddlewareMock->expects($this->exactly(2))->method('compileScss')->with(
			true,
			$this->callback(function ($value) use (&$callCount) {
				$callCount++;

				if ($callCount === 1) {
					return $value === Awyiss::REALM_FRONTEND;
				}
				if ($callCount === 2) {
					return $value === Awyiss::REALM_BACKEND;
				}

				return false;
			})
		);

		$request = Router::getRequest();
		$request = $request->withAttribute('design', $designMiddlewareMock);
		Router::setRequest($request);

		$this->listener->recompileAfterMaxColumnsDelete();

		$this->assertNull(Configure::read('Awyiss.NewsletterContents.Backend.columnSystem.maxColumns'));
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::afterSave()
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::afterSaveCommit()
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::detectLanguageChange()
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::createAutoTranslationJobs()
	 */
	public function testAfterSaveCommitCreatesAutoTranslationJobWhenLanguageChanges(): void {
		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'auto');

		$contentsTable = $this->fetchTable('NewsletterContents');
		/** @var \Awyiss\Model\Entity\NewsletterContent $entity */
		$entity = $contentsTable->get(1);

		// Move content from newsletter 60 (de) to newsletter 61 (en)
		$entity->pageId = 61;

		$options = new ArrayObject(['transactionId' => 'newsletter-transaction-1']);
		$event = new Event('Model.NewsletterContents.afterSave', $contentsTable);

		// Call afterSave to detect language change
		$this->listener->afterSave($event, $entity, $options);

		// Mock Queue and Locks tables
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->setConstructorArgs([
			['table' => 'queued_jobs'],
		])->onlyMethods(['createJob'])->getMock();

		$queueTable
			->expects($this->once())
			->method('createJob')
			->with(
				'AutoTranslate',
				$this->callback(function ($data) {
					return $data['sourceLanguage'] === 'de'
						&& $data['targetLanguage'] === 'en'
						&& $data['ids'] === [1]
						&& $data['type'] === 'newsletterContent';
				}),
				[
					'group' => 'general',
					'priority' => 1,
					'reference' => 'System::autoTranslation',
				]
			)
		;

		$locksTable = $this->getMockBuilder(LocksTable::class)->onlyMethods(['saveMany'])->getMock();

		$locksTable
			->expects($this->once())
			->method('saveMany')
			->with(
				$this->callback(function ($locks) {
					return count($locks) === 1
						&& $locks[0]->scope === 'NewsletterContents'
						&& $locks[0]->foreignKey === 1
						&& $locks[0]->uniqueId === 'autoTranslate'
						&& $locks[0]->createdBy === 0;
				}),
				['checkRules' => false]
			)
		;

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);
		$tableLocator->remove('Locks');
		$tableLocator->set('Locks', $locksTable);

		// Call afterSaveCommit to trigger job creation
		$event = new Event('Model.NewsletterContents.afterSaveCommit', $contentsTable);
		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::afterSaveCommit()
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::detectLanguageChange()
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::createAutoTranslationJobs()
	 */
	public function testAfterSaveCommitNotCreatesJobWhenAutoTranslateManual(): void {
		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'manual');

		$contentsTable = $this->fetchTable('NewsletterContents');
		/** @var \Awyiss\Model\Entity\NewsletterContent $entity */
		$entity = $contentsTable->get(1);

		$options = new ArrayObject(['transactionId' => 'newsletter-transaction-1']);

		// Mock Queue and Locks tables
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->setConstructorArgs([
			['table' => 'queued_jobs'],
		])->onlyMethods(['createJob'])->getMock();

		$queueTable->expects($this->never())->method('createJob');

		$locksTable = $this->getMockBuilder(LocksTable::class)->onlyMethods(['saveMany'])->getMock();

		$locksTable->expects($this->never())->method('saveMany');

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);
		$tableLocator->remove('Locks');
		$tableLocator->set('Locks', $locksTable);

		// Call afterSaveCommit
		$event = new Event('Model.NewsletterContents.afterSaveCommit', $contentsTable);
		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::afterSaveCommit()
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::detectLanguageChange()
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::createAutoTranslationJobs()
	 */
	public function testAfterSaveCommitNotCreatesJobWhenAutoTranslateDisabled(): void {
		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'disabled');

		$contentsTable = $this->fetchTable('NewsletterContents');
		/** @var \Awyiss\Model\Entity\NewsletterContent $entity */
		$entity = $contentsTable->get(1);

		$options = new ArrayObject(['transactionId' => 'newsletter-transaction-1']);

		// Mock Queue and Locks tables
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->setConstructorArgs([
			['table' => 'queued_jobs'],
		])->onlyMethods(['createJob'])->getMock();

		$queueTable->expects($this->never())->method('createJob');

		$locksTable = $this->getMockBuilder(LocksTable::class)->onlyMethods(['saveMany'])->getMock();

		$locksTable->expects($this->never())->method('saveMany');

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);
		$tableLocator->remove('Locks');
		$tableLocator->set('Locks', $locksTable);

		// Call afterSaveCommit
		$event = new Event('Model.NewsletterContents.afterSaveCommit', $contentsTable);
		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::afterSaveCommit()
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::detectLanguageChange()
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::createAutoTranslationJobs()
	 */
	public function testAfterSaveCommitDoesNotCreateJobWhenNoLanguageChange(): void {
		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'auto');

		$contentsTable = $this->fetchTable('NewsletterContents');
		/** @var \Awyiss\Model\Entity\NewsletterContent $entity */
		$entity = $contentsTable->get(1);

		// Move content from newsletter 60 (de) to newsletter 62 (de) - same language
		$entity->pageId = 62;

		$options = new ArrayObject(['transactionId' => 'newsletter-transaction-1']);
		$event = new Event('Model.NewsletterContents.afterSave', $contentsTable);

		$this->listener->afterSave($event, $entity, $options);

		// Mock Queue and Locks tables
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->disableOriginalConstructor()->onlyMethods(['createJob'])->getMock();

		$queueTable->expects($this->never())->method('createJob');

		$locksTable = $this->getMockBuilder(LocksTable::class)->disableOriginalConstructor()->onlyMethods(['saveMany'])->getMock();

		$locksTable->expects($this->never())->method('saveMany');

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);
		$tableLocator->remove('Locks');
		$tableLocator->set('Locks', $locksTable);

		// Call afterSaveCommit
		$event = new Event('Model.NewsletterContents.afterSaveCommit', $contentsTable);
		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::afterSaveCommit()
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::detectLanguageChange()
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::createAutoTranslationJobs()
	 */
	public function testAfterSaveCommitBundlesMultipleContentsIntoOneJob(): void {
		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'auto');

		$contentsTable = $this->fetchTable('NewsletterContents');

		// Move multiple contents from newsletter 60 (de) to newsletter 61 (en)
		$options = new ArrayObject(['transactionId' => 'newsletter-transaction-1']);
		$event = new Event('Model.NewsletterContents.afterSave', $contentsTable);

		foreach ([1, 2, 3] as $contentId) {
			/** @var \Awyiss\Model\Entity\NewsletterContent $entity */
			$entity = $contentsTable->get($contentId);
			$entity->pageId = 61;
			$options['transactionId'] = 'newsletter-transaction-' . $contentId;
			$this->listener->afterSave($event, $entity, $options);
		}

		// Mock Queue and Locks tables
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->setConstructorArgs([
			['table' => 'queued_jobs'],
		])->onlyMethods(['createJob'])->getMock();

		$queueTable
			->expects($this->once())
			->method('createJob')
			->with(
				'AutoTranslate',
				$this->callback(function ($data) {
					return $data['sourceLanguage'] === 'de'
						&& $data['targetLanguage'] === 'en'
						&& $data['ids'] === [1, 2, 3]
						&& $data['type'] === 'newsletterContent';
				}),
				[
					'group' => 'general',
					'priority' => 1,
					'reference' => 'System::autoTranslation',
				]
			)
		;

		$locksTable = $this->getMockBuilder(LocksTable::class)->onlyMethods(['saveMany'])->getMock();

		$locksTable
			->expects($this->once())
			->method('saveMany')
			->with(
				$this->callback(function ($locks) {
					$foreignKeys = array_map(static fn($lock): int => $lock->foreignKey, $locks);

					return count($locks) === 3
						&& $foreignKeys === [1, 2, 3]
						&& array_reduce($locks, static function (bool $result, $lock): bool {
							return $result
								&& $lock->scope === 'NewsletterContents'
								&& $lock->uniqueId === 'autoTranslate'
								&& $lock->createdBy === 0;
						}, true);
				}),
				['checkRules' => false]
			)
		;

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);
		$tableLocator->remove('Locks');
		$tableLocator->set('Locks', $locksTable);

		$event = new Event('Model.NewsletterContents.afterSaveCommit', $contentsTable);
		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::afterSaveCommit()
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::detectLanguageChange()
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::createAutoTranslationJobs()
	 */
	public function testAfterSaveCommitRemovesContentsWithNoLanguageChange(): void {
		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'auto');

		$contentsTable = $this->fetchTable('NewsletterContents');

		// Move multiple contents from newsletter 60 (de) to newsletters with different language settings
		$options = new ArrayObject(['transactionId' => 'newsletter-transaction-1']);
		$event = new Event('Model.NewsletterContents.afterSave', $contentsTable);

		foreach ([1, 2, 3] as $contentId) {
			/** @var \Awyiss\Model\Entity\NewsletterContent $entity */
			$entity = $contentsTable->get($contentId);
			$entity->pageId = $contentId === 2 ? 62 : 61;
			$options['transactionId'] = 'newsletter-transaction-' . $contentId;
			$this->listener->afterSave($event, $entity, $options);
		}

		// Mock Queue and Locks tables
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->setConstructorArgs([
			['table' => 'queued_jobs'],
		])->onlyMethods(['createJob'])->getMock();

		$queueTable
			->expects($this->once())
			->method('createJob')
			->with(
				'AutoTranslate',
				$this->callback(function ($data) {
					return $data['sourceLanguage'] === 'de'
						&& $data['targetLanguage'] === 'en'
						&& $data['ids'] === [1, 3]
						&& $data['type'] === 'newsletterContent';
				}),
				[
					'group' => 'general',
					'priority' => 1,
					'reference' => 'System::autoTranslation',
				]
			)
		;

		$locksTable = $this->getMockBuilder(LocksTable::class)->onlyMethods(['saveMany'])->getMock();

		$locksTable
			->expects($this->once())
			->method('saveMany')
			->with(
				$this->callback(function ($locks) {
					$foreignKeys = array_map(static fn($lock): int => $lock->foreignKey, $locks);

					return count($locks) === 2
						&& $foreignKeys === [1, 3]
						&& array_reduce($locks, static function (bool $result, $lock): bool {
							return $result
								&& $lock->scope === 'NewsletterContents'
								&& $lock->uniqueId === 'autoTranslate'
								&& $lock->createdBy === 0;
						}, true);
				}),
				['checkRules' => false]
			)
		;

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);
		$tableLocator->remove('Locks');
		$tableLocator->set('Locks', $locksTable);

		$event = new Event('Model.NewsletterContents.afterSaveCommit', $contentsTable);
		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::afterSaveCommit()
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::detectLanguageChange()
	 */
	public function testAfterSaveCommitSkipsContentsWhenPageIdNotChanged(): void {
		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'auto');

		$contentsTable = $this->fetchTable('NewsletterContents');
		/** @var \Awyiss\Model\Entity\NewsletterContent $entity */
		$entity = $contentsTable->get(1);

		$entity->clean();
		$entity->pageId = 60;

		// Don't change pageId, just change something else
		$entity->title = 'New Title';

		$options = new ArrayObject(['transactionId' => 'newsletter-transaction-1']);
		$event = new Event('Model.NewsletterContents.afterSave', $contentsTable);

		$this->listener->afterSave($event, $entity, $options);

		// Mock Queue and Locks tables
		$queueTable = $this
			->getMockBuilder(QueuedJobsTable::class)
			->disableOriginalConstructor()
			->onlyMethods(['createJob'])
			->getMock()
		;

		$queueTable->expects($this->never())->method('createJob');

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		// Call afterSaveCommit
		$event = new Event('Model.NewsletterContents.afterSaveCommit', $contentsTable);
		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::afterSaveCommit()
	 * @see \Awyiss\Event\Backend\NewsletterContentsListener::createAutoTranslationJobs()
	 */
	public function testAfterSaveCommitIgnoresExceptionWhenLockSaveFails(): void {
		Configure::write('Awyiss.System.Backend.autoTranslate.mode', 'auto');

		$contentsTable = $this->fetchTable('NewsletterContents');
		/** @var \Awyiss\Model\Entity\NewsletterContent $entity */
		$entity = $contentsTable->get(1);
		$entity->setNew(false);
		$entity->clean();

		// Move content from newsletter 60 (de) to newsletter 61 (en)
		$entity->pageId = 61;

		$options = new ArrayObject(['transactionId' => 'newsletter-transaction-1']);
		$event = new Event('Model.NewsletterContents.afterSave', $contentsTable);

		$this->listener->afterSave($event, $entity, $options);

		// Mock Queue and Locks tables
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->setConstructorArgs([
			['table' => 'queued_jobs'],
		])->onlyMethods(['createJob'])->getMock();

		$queueTable->expects($this->once())->method('createJob')->with(
			'AutoTranslate',
			[
				'sourceLanguage' => 'de',
				'targetLanguage' => 'en',
				'ids' => [1],
				'type' => 'newsletterContent',
			],
			[
				'group' => 'general',
				'priority' => 1,
				'reference' => 'System::autoTranslation',
			]
		);

		$locksTable = $this->getMockBuilder(LocksTable::class)->onlyMethods(['saveMany'])->getMock();

		// Simulate saveMany throwing an exception
		$locksTable->expects($this->once())->method('saveMany')->willThrowException(new Exception('Lock save failed'));

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->remove('Queue.QueuedJobs');
		$tableLocator->set('Queue.QueuedJobs', $queueTable);
		$tableLocator->remove('Locks');
		$tableLocator->set('Locks', $locksTable);

		// Call afterSaveCommit - should not throw exception
		$event = new Event('Model.NewsletterContents.afterSaveCommit', $contentsTable);
		$this->listener->afterSaveCommit($event, $entity, $options);
	}
}
