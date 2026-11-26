<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Event\Backend;


use ArrayObject;
use Awyiss\Event\Backend\NewsletterContentTemplatesListener;
use Awyiss\Event\EventListenersProvider;
use Awyiss\Test\TestSuite\TestCase;
use Cake\Core\Configure;
use Cake\Datasource\FactoryLocator;
use Cake\Event\Event;
use Queue\Model\Table\QueuedJobsTable;
use Symfony\Component\Process\Process;


/**
 * NewsletterContentTemplatesListener Test Case
 *
 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener
 */
class NewsletterContentTemplatesListenerTest extends TestCase {
	/**
	 * @var \Awyiss\Event\Backend\NewsletterContentTemplatesListener
	 */
	protected NewsletterContentTemplatesListener $listener;


	/**
	 * @inheritDoc
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->listener = new NewsletterContentTemplatesListener();
	}


	/**
	 * @inheritDoc
	 */
	protected function tearDown(): void {
		parent::tearDown();

		EventListenersProvider::reset();

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();

		new Process(['rm', '-rf', TMP . DS . 'test_templates'])->run();
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::implementedEvents()
	 */
	public function testImplementedEvents(): void {
		$result = $this->listener->implementedEvents();

		$this->assertSame([
			'Model.NewsletterContentTemplates.beforeMarshal' => 'beforeMarshal',
			'Model.NewsletterContentTemplates.beforeSave' => 'beforeSave',
			'Model.NewsletterContentTemplates.afterSaveCommit' => 'afterSaveCommit',
			'Model.NewsletterContentTemplates.afterSoftDelete' => 'afterSoftDelete',
		], $result);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::beforeMarshal()
	 */
	public function testBeforeMarshalWithTitleButNoSubtitle(): void {
		$elements = [
			['identifier' => 'title'],
			['identifier' => 'titleTag'],
			['identifier' => 'subtitleTag'],
			['identifier' => 'otherElement'],
		];

		$data = new ArrayObject([
			'newsletterContentTemplateElements' => $elements,
		]);
		$options = new ArrayObject();
		$event = new Event('Model.NewsletterContentTemplates.beforeMarshal');

		$this->listener->beforeMarshal($event, $data, $options);

		$this->assertCount(3, $data['newsletterContentTemplateElements']);
		$identifiers = array_column($data['newsletterContentTemplateElements'], 'identifier');
		$this->assertContains('title', $identifiers);
		$this->assertContains('titleTag', $identifiers);
		$this->assertNotContains('subtitleTag', $identifiers);
		$this->assertContains('otherElement', $identifiers);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::beforeMarshal()
	 */
	public function testBeforeMarshalWithEmptyElements(): void {
		$data = new ArrayObject([]);
		$options = new ArrayObject();
		$event = new Event('Model.NewsletterContentTemplates.beforeMarshal');

		$this->listener->beforeMarshal($event, $data, $options);

		$this->assertArrayNotHasKey('newsletterContentTemplateElements', $data);

		$data = new ArrayObject(['newsletterContentTemplateElements' => null]);
		$options = new ArrayObject();
		$event = new Event('Model.NewsletterContentTemplates.beforeMarshal');

		$this->listener->beforeMarshal($event, $data, $options);

		$this->assertNull($data['newsletterContentTemplateElements']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::beforeMarshal()
	 */
	public function testBeforeMarshalWithSubtitleButNoTitle(): void {
		$elements = [
			['identifier' => 'subtitle'],
			['identifier' => 'titleTag'],
			['identifier' => 'subtitleTag'],
			['identifier' => 'otherElement'],
		];

		$data = new ArrayObject([
			'newsletterContentTemplateElements' => $elements,
		]);
		$options = new ArrayObject();
		$event = new Event('Model.NewsletterContentTemplates.beforeMarshal');

		$this->listener->beforeMarshal($event, $data, $options);

		$this->assertCount(3, $data['newsletterContentTemplateElements']);
		$identifiers = array_column($data['newsletterContentTemplateElements'], 'identifier');
		$this->assertContains('subtitle', $identifiers);
		$this->assertContains('subtitleTag', $identifiers);
		$this->assertNotContains('titleTag', $identifiers);
		$this->assertContains('otherElement', $identifiers);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::beforeSave()
	 */
	public function testBeforeSaveWithFileNameChangeAndQueuedJob(): void {
		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity(['fileName' => 'test_template']);
		$entity->clean();
		$entity->fileName = 'new_template';

		$queueTable = $this
			->getMockBuilder(QueuedJobsTable::class)
			->disableOriginalConstructor()
			->onlyMethods(['isQueued'])
			->getMock()
		;
		$queueTable
			->expects($this->once())
			->method('isQueued')
			->with('NewsletterContentTemplates::fileChanges')
			->willReturn(true)
		;
		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		$event = new Event('Model.NewsletterContentTemplates.beforeSave');
		$this->listener->beforeSave($event, $entity);

		$this->assertTrue($event->isStopped());
		$this->assertSame(['NewsletterContentTemplates::file_changes_in_progress'], $entity->getErrors()['_general']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::beforeSave()
	 */
	public function testBeforeSaveWithFileNameChangeAndNoQueuedJob(): void {
		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity(['fileName' => 'test_template']);
		$entity->clean();
		$entity->fileName = 'new_template';

		$queueTable = $this
			->getMockBuilder(QueuedJobsTable::class)
			->disableOriginalConstructor()
			->onlyMethods(['isQueued'])
			->getMock()
		;
		$queueTable
			->expects($this->once())
			->method('isQueued')
			->with('NewsletterContentTemplates::fileChanges')
			->willReturn(false)
		;
		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		$event = new Event('Model.NewsletterContentTemplates.beforeSave');
		$this->listener->beforeSave($event, $entity);

		$this->assertFalse($event->isStopped());
		$this->assertFalse($entity->hasErrors());
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::afterSaveCommit()
	 */
	public function testAfterSaveCommitWithNewEntity(): void {
		Configure::write('App.paths.templates', ['customer' => TMP . 'test_templates/']);
		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity(['fileName' => 'test_template']);
		$queueTable = $this
			->getMockBuilder(QueuedJobsTable::class)
			->disableOriginalConstructor()
			->onlyMethods(['createJob'])
			->getMock()
		;
		$queueTable->expects($this->once())->method('createJob')->with(
			'ExecuteCommands',
			$this->callback(function (array $data): bool {
				return $data === [
						'commands' => [
							['command' => 'mkdir', 'params' => ['-m', '0755', '-p', TMP . 'test_templates/Frontend/newsletter_content/']],
							[
								'command' => 'bin' . DS . 'cake',
								'params' => [
									'bake',
									'template',
									'newsletter_content_templates',
									'newsletter_content_template',
									'test_template',
									'--prefix',
									'Frontend',
									'--controller',
									'newsletter_content',
								],
							],
							[
								'command' => 'chmod',
								'params' => ['0755', TMP . 'test_templates/Frontend/newsletter_content/test_template.twig'],
							],
						],
						'log' => true,
					];
			}),
			[
				'group' => 'general',
				'priority' => 1,
				'reference' => 'NewsletterContentTemplates::fileChanges',
			]
		);
		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		$this->listener->afterSaveCommit(
			new Event('Model.NewsletterContentTemplates.afterSaveCommit'),
			$entity,
			new ArrayObject(['isCopy' => false])
		);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::afterSaveCommit()
	 */
	public function testAfterSaveCommitWithNewEntityAndExistingFile(): void {
		Configure::write('App.paths.templates', ['customer' => TMP . 'test_templates/']);
		$filePath = TMP . 'test_templates/Frontend/newsletter_content/test_template.twig';
		mkdir(dirname($filePath), 0755, true);
		file_put_contents($filePath, 'Existing content');
		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity(['fileName' => 'test_template']);
		$queueTable = $this
			->getMockBuilder(QueuedJobsTable::class)
			->disableOriginalConstructor()
			->onlyMethods(['createJob'])
			->getMock()
		;
		$queueTable->expects($this->never())->method('createJob');
		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		$this->listener->afterSaveCommit(
			new Event('Model.NewsletterContentTemplates.afterSaveCommit'),
			$entity,
			new ArrayObject(['isCopy' => false])
		);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::beforeMarshal()
	 */
	public function testBeforeMarshalWithTitleAndSubtitlePresent(): void {
		$elements = [
			['identifier' => 'title'],
			['identifier' => 'subtitle'],
			['identifier' => 'titleTag'],
			['identifier' => 'subtitleTag'],
			['identifier' => 'otherElement'],
		];

		$data = new ArrayObject(['newsletterContentTemplateElements' => $elements]);
		$options = new ArrayObject();
		$event = new Event('Model.NewsletterContentTemplates.beforeMarshal');

		$this->listener->beforeMarshal($event, $data, $options);

		// All elements should remain since title and subtitle are present
		$this->assertCount(5, $data['newsletterContentTemplateElements']);
		$identifiers = array_column($data['newsletterContentTemplateElements'], 'identifier');
		$this->assertContains('title', $identifiers);
		$this->assertContains('subtitle', $identifiers);
		$this->assertContains('titleTag', $identifiers);
		$this->assertContains('subtitleTag', $identifiers);
		$this->assertContains('otherElement', $identifiers);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::beforeMarshal()
	 */
	public function testBeforeMarshalWithNeitherTitleNorSubtitle(): void {
		$elements = [
			['identifier' => 'titleTag'],
			['identifier' => 'subtitleTag'],
			['identifier' => 'otherElement'],
		];

		$data = new ArrayObject(['newsletterContentTemplateElements' => $elements]);
		$options = new ArrayObject();
		$event = new Event('Model.NewsletterContentTemplates.beforeMarshal');

		$this->listener->beforeMarshal($event, $data, $options);

		// Both titleTag and subtitleTag should be filtered out
		$this->assertCount(1, $data['newsletterContentTemplateElements']);
		$identifiers = array_column($data['newsletterContentTemplateElements'], 'identifier');
		$this->assertNotContains('titleTag', $identifiers);
		$this->assertNotContains('subtitleTag', $identifiers);
		$this->assertContains('otherElement', $identifiers);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::beforeSave()
	 */
	public function testBeforeSaveWithNoFileNameChange(): void {
		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity([
			'fileName' => 'test_template',
		]);
		$entity->clean();

		$event = new Event('Model.NewsletterContentTemplates.beforeSave');

		$this->listener->beforeSave($event, $entity);

		$this->assertFalse($event->isStopped());
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::beforeSave()
	 */
	public function testBeforeSaveWithSameFileName(): void {
		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity([
			'fileName' => 'test_template',
		]);
		$entity->clean();

		/** @noinspection PhpFieldImmediatelyRewrittenInspection */
		$entity->fileName = 'new_template';
		$entity->fileName = 'test_template';

		$this->assertTrue($entity->isDirty('fileName'));

		$event = new Event('Model.NewsletterContentTemplates.beforeSave');

		$this->listener->beforeSave($event, $entity);

		$this->assertFalse($event->isStopped());
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::afterSaveCommit()
	 */
	public function testAfterSaveCommitWithExistingEntity(): void {
		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity([
			'fileName' => 'test_template',
		]);
		$entity->clean();

		/** @noinspection PhpFieldImmediatelyRewrittenInspection */
		$entity->fileName = 'new_template';
		$entity->fileName = 'test_template';

		$this->assertTrue($entity->isDirty('fileName'));

		$options = new ArrayObject(['isCopy' => false]);
		$event = new Event('Model.NewsletterContentTemplates.afterSaveCommit');

		// Mock Configure to return template paths
		Configure::write('App.paths.templates', [
			'customer' => TMP . 'test_templates/',
		]);

		// Mock the queue table
		$queueTable = $this
			->getMockBuilder(QueuedJobsTable::class)
			->disableOriginalConstructor()
			->onlyMethods(['createJob'])
			->getMock()
		;
		$queueTable->expects($this->once())->method('createJob')->with(
			'ExecuteCommands',
			$this->callback(function (array $data): bool {
				return $data === [
						'commands' => [
							['command' => 'mkdir', 'params' => ['-m', '0755', '-p', TMP . 'test_templates/Frontend/newsletter_content/']],
							[
								'command' => 'bin' . DS . 'cake',
								'params' => [
									'bake',
									'template',
									'newsletter_content_templates',
									'newsletter_content_template',
									'test_template',
									'--prefix',
									'Frontend',
									'--controller',
									'newsletter_content',
								],
							],
							[
								'command' => 'chmod',
								'params' => ['0755', TMP . 'test_templates/Frontend/newsletter_content/test_template.twig'],
							],
						],
						'log' => true,
					];
			}),
			[
				'group' => 'general',
				'priority' => 1,
				'reference' => 'NewsletterContentTemplates::fileChanges',
			]
		);
		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::afterSaveCommit()
	 */
	public function testAfterSaveCommitWithExistingEntityAndExistingFile(): void {
		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity(['fileName' => 'test_template']);
		$entity->clean();

		/** @noinspection PhpFieldImmediatelyRewrittenInspection */
		$entity->fileName = 'new_template';
		$entity->fileName = 'test_template';
		$options = new ArrayObject(['isCopy' => false]);
		Configure::write('App.paths.templates', ['customer' => TMP . 'test_templates/']);
		$filePath = TMP . 'test_templates/Frontend/newsletter_content/test_template.twig';
		mkdir(dirname($filePath), 0755, true);
		file_put_contents($filePath, 'Existing content');
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->disableOriginalConstructor()->onlyMethods(['createJob'])->getMock();
		$queueTable->expects($this->never())->method('createJob');
		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		$this->listener->afterSaveCommit(new Event('Model.NewsletterContentTemplates.afterSaveCommit'), $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::afterSaveCommit()
	 */
	public function testAfterSaveCommitWithExistingEntityAndFileNameChange(): void {
		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity(['fileName' => 'test_template']);
		$entity->clean();

		/** @noinspection PhpFieldImmediatelyRewrittenInspection */
		$entity->fileName = 'new_template';

		$this->assertTrue($entity->isDirty('fileName'));

		$options = new ArrayObject(['isCopy' => false]);
		$event = new Event('Model.NewsletterContentTemplates.afterSaveCommit');

		// Mock Configure
		Configure::write('App.paths.templates', ['customer' => TMP . 'test_templates/']);

		// Mock the queue table
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->disableOriginalConstructor()->onlyMethods(['createJob'])->getMock();
		$queueTable->expects($this->once())->method('createJob')->with(
			'ExecuteCommands',
			$this->callback(function ($data) {
				return $data === [
						'commands' => [
							['command' => 'mkdir', 'params' => ['-m', '0755', '-p', TMP . 'test_templates/Frontend/newsletter_content/']],
							[
								'command' => 'bin' . DS . 'cake',
								'params' => [
									'bake',
									'template',
									'newsletter_content_templates',
									'newsletter_content_template',
									'new_template',
									'--prefix',
									'Frontend',
									'--controller',
									'newsletter_content',
								],
							],
							[
								'command' => 'chmod',
								'params' => ['0755', TMP . 'test_templates/Frontend/newsletter_content/new_template.twig'],
							],
						],
						'log' => true,
					];
			}),
			[
				'group' => 'general',
				'priority' => 1,
				'reference' => 'NewsletterContentTemplates::fileChanges',
			]
		);
		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::afterSaveCommit()
	 */
	public function testAfterSaveCommitWithExistingEntityAndFileNameChangeAndExistingOldFile(): void {
		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity(['fileName' => 'test_template']);
		$entity->clean();

		$entity->fileName = 'new_template';

		$this->assertTrue($entity->isDirty('fileName'));

		$options = new ArrayObject(['isCopy' => false]);
		$event = new Event('Model.NewsletterContentTemplates.afterSaveCommit');

		// Mock Configure
		Configure::write('App.paths.templates', ['customer' => TMP . 'test_templates/']);

		// Create the file to simulate existing file
		$filePath = TMP . 'test_templates/Frontend/newsletter_content/test_template.twig';
		if (!is_dir(dirname($filePath))) {
			mkdir(dirname($filePath), 0755, true);
		}
		file_put_contents($filePath, 'Existing content');

		// Mock the queue table
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->disableOriginalConstructor()->onlyMethods(['createJob'])->getMock();
		$queueTable->expects($this->once())->method('createJob')->with(
			'ExecuteCommands',
			$this->callback(function ($data) {
				return $data['commands'] === [
						[
							'command' => 'mv',
							'params' => [
								'-f',
								TMP . 'test_templates/Frontend/newsletter_content/test_template.twig',
								TMP . 'test_templates/Frontend/newsletter_content/new_template.twig',
							],
						],
					]
					&& $data['log'] === true;
			}),
			[
				'group' => 'general',
				'priority' => 1,
				'reference' => 'NewsletterContentTemplates::fileChanges',
			]
		);
		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::afterSaveCommit()
	 */
	public function testAfterSaveCommitWithExistingEntityAndFileNameChangeAndExistingNewFile(): void {
		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity(['fileName' => 'test_template']);
		$entity->clean();

		$entity->fileName = 'new_template';

		$this->assertTrue($entity->isDirty('fileName'));

		$options = new ArrayObject(['isCopy' => false]);
		$event = new Event('Model.NewsletterContentTemplates.afterSaveCommit');

		// Mock Configure
		Configure::write('App.paths.templates', ['customer' => TMP . 'test_templates/']);

		// Create the file to simulate existing file
		$filePath = TMP . 'test_templates/Frontend/newsletter_content/new_template.twig';
		if (!is_dir(dirname($filePath))) {
			mkdir(dirname($filePath), 0755, true);
		}
		file_put_contents($filePath, 'Existing content');

		// Mock the queue table
		$queueTable = $this
			->getMockBuilder(QueuedJobsTable::class)
			->disableOriginalConstructor()
			->onlyMethods(['createJob'])
			->getMock()
		;
		$queueTable->expects($this->once())->method('createJob')->with(
			'ExecuteCommands',
			$this->callback(function ($data) {
				return $data === [
						'commands' => [
							[
								'command' => 'bin' . DS . 'cake',
								'params' => [
									'bake',
									'template',
									'newsletter_content_templates',
									'newsletter_content_template',
									'new_template',
									'--prefix',
									'Frontend',
									'--controller',
									'newsletter_content',
								],
							],
							[
								'command' => 'chmod',
								'params' => ['0755', TMP . 'test_templates/Frontend/newsletter_content/new_template.twig'],
							],
						],
						'log' => true,
					];
			}),
			[
				'group' => 'general',
				'priority' => 1,
				'reference' => 'NewsletterContentTemplates::fileChanges',
			]
		);
		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		$this->listener->afterSaveCommit($event, $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::afterSaveCommit()
	 */
	public function testAfterSaveCommitWithExistingEntityAndFileNameChangeAndExistingOldFileAndExistingNewFile(): void {
		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity(['fileName' => 'test_template']);
		$entity->clean();

		$entity->fileName = 'new_template';

		$this->assertTrue($entity->isDirty('fileName'));

		$options = new ArrayObject(['isCopy' => false]);
		$event = new Event('Model.NewsletterContentTemplates.afterSaveCommit');

		// Mock Configure
		Configure::write('App.paths.templates', ['customer' => TMP . 'test_templates/']);

		// Create the file to simulate existing file
		$oldFilePath = TMP . 'test_templates/Frontend/newsletter_content/test_template.twig';
		$newFilePath = TMP . 'test_templates/Frontend/newsletter_content/new_template.twig';
		mkdir(dirname($oldFilePath), 0755, true);
		file_put_contents($oldFilePath, 'Existing old content');
		file_put_contents($newFilePath, 'Existing new content');

		// Mock the queue table
		$queueTable = $this
			->getMockBuilder(QueuedJobsTable::class)
			->disableOriginalConstructor()
			->onlyMethods(['createJob'])
			->getMock()
		;
		$queueTable->expects($this->once())->method('createJob')->with(
			'ExecuteCommands',
			$this->callback(function ($data) {
				return $data === [
						'commands' => [
							[
								'command' => 'mv',
								'params' => [
									'-f',
									TMP . 'test_templates/Frontend/newsletter_content/test_template.twig',
									TMP . 'test_templates/Frontend/newsletter_content/new_template.twig',
								],
							],
						],
						'log' => true,
					];
			}),
			[
				'group' => 'general',
				'priority' => 1,
				'reference' => 'NewsletterContentTemplates::fileChanges',
			]
		);
		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		$this->listener->afterSaveCommit(new Event('Model.NewsletterContentTemplates.afterSaveCommit'), $entity, $options);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::afterSaveCommit()
	 */
	public function testAfterSaveCommitWithCopyOption(): void {
		// Mock Configure to return template paths
		Configure::write('App.paths.templates', [
			'customer' => TMP . 'test_templates/',
		]);

		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity([
			'fileName' => 'test_template',
		]);

		// Mock the queue table
		$queueTable = $this
			->getMockBuilder(QueuedJobsTable::class)
			->disableOriginalConstructor()
			->onlyMethods(['createJob'])
			->getMock()
		;
		$queueTable->expects($this->once())->method('createJob')->with(
			'ExecuteCommands',
			$this->callback(function ($data) {
				return $data === [
						'commands' => [
							['command' => 'mkdir', 'params' => ['-m', '0755', '-p', TMP . 'test_templates/Frontend/newsletter_content/']],
							[
								'command' => 'bin' . DS . 'cake',
								'params' => [
									'bake',
									'template',
									'newsletter_content_templates',
									'newsletter_content_template',
									'test_template',
									'--prefix',
									'Frontend',
									'--controller',
									'newsletter_content',
								],
							],
							[
								'command' => 'chmod',
								'params' => ['0755', TMP . 'test_templates/Frontend/newsletter_content/test_template.twig'],
							],
						],
						'log' => true,
					];
			}),
			[
				'group' => 'general',
				'priority' => 1,
				'reference' => 'NewsletterContentTemplates::fileChanges',
			]
		);
		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		$this->listener->afterSaveCommit(
			new Event('Model.NewsletterContentTemplates.afterSaveCommit'),
			$entity,
			new ArrayObject(['isCopy' => true])
		);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::afterSaveCommit()
	 */
	public function testAfterSaveCommitWithCopyOptionAndExistingFile(): void {
		Configure::write('App.paths.templates', ['customer' => TMP . 'test_templates/']);
		$filePath = TMP . 'test_templates/Frontend/newsletter_content/test_template.twig';
		mkdir(dirname($filePath), 0755, true);
		file_put_contents($filePath, 'Existing content');
		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity(['fileName' => 'test_template']);
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->disableOriginalConstructor()->onlyMethods(['createJob'])->getMock();
		$queueTable->expects($this->never())->method('createJob');
		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		$this->listener->afterSaveCommit(
			new Event('Model.NewsletterContentTemplates.afterSaveCommit'),
			$entity,
			new ArrayObject(['isCopy' => true])
		);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::afterSoftDelete()
	 */
	public function testAfterSoftDeleteWithExistingFile(): void {
		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity([
			'fileName' => 'test_template',
		]);

		$event = new Event('Model.NewsletterContentTemplates.afterSoftDelete');

		// Mock Configure
		Configure::write('App.paths.templates', [
			'customer' => TMP . 'test_templates/',
		]);

		// Create the file to simulate existing file
		$existingFilePath = TMP . 'test_templates/Frontend/newsletter_content/test_template.twig';
		if (!is_dir(dirname($existingFilePath))) {
			mkdir(dirname($existingFilePath), 0755, true);
		}
		file_put_contents($existingFilePath, 'Existing content');

		// Mock the queue table
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->disableOriginalConstructor()->onlyMethods(['createJob'])->getMock();

		$queueTable->expects($this->once())->method('createJob')->with(
			'Queue.Execute',
			$this->callback(function ($data) {
				$targetFilePath = $data['params'][2];
				$this->assertMatchesRegularExpression(
					'/^' . preg_quote(TMP . 'test_templates/Frontend/newsletter_content/_deleted-test_template-', '/') . '\\d+\\.twig$/',
					$targetFilePath
				);
				$expectedData = [
					'command' => 'mv',
					'params' => ['-f', TMP . 'test_templates/Frontend/newsletter_content/test_template.twig', $targetFilePath],
					'log' => true,
				];

				return $data === $expectedData;
			}),
			[
				'group' => 'general',
				'priority' => 1,
				'reference' => 'NewsletterContentTemplates::fileChanges',
			]
		);

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		// Mock file_exists to return true
		$this->listener->afterSoftDelete($event, $entity);
	}


	/**
	 * @return void
	 * @see \Awyiss\Event\Backend\NewsletterContentTemplatesListener::afterSoftDelete()
	 */
	public function testAfterSoftDeleteWithoutExistingFile(): void {
		$entity = $this->fetchTable('NewsletterContentTemplates')->newDefaultEntity([
			'fileName' => 'test_template',
		]);

		$event = new Event('Model.NewsletterContentTemplates.afterSoftDelete');

		// Mock Configure
		Configure::write('App.paths.templates', [
			'customer' => TMP . 'test_templates/',
		]);

		// Mock the queue table
		$queueTable = $this->getMockBuilder(QueuedJobsTable::class)->disableOriginalConstructor()->onlyMethods(['createJob'])->getMock();

		$queueTable->expects($this->never())->method('createJob');

		$tableLocator = FactoryLocator::get('Table');
		$tableLocator->clear();
		$tableLocator->set('Queue.QueuedJobs', $queueTable);

		// Mock file_exists to return true
		$this->listener->afterSoftDelete($event, $entity);
	}
}
