<?php declare(strict_types=1);


namespace Awyiss\Event\Backend;


use ArrayObject;
use Awyiss\Model\Entity\NewsletterContentTemplate;
use Cake\Core\Configure;
use Cake\Datasource\FactoryLocator;
use Cake\Event\Event;
use Cake\Event\EventListenerInterface;
use Cake\I18n\DateTime;
use Cake\Utility\Hash;
use Cake\Utility\Text;


/**
 * Event listeners for the NewsletterContentTemplates scope of the backend
 */
class NewsletterContentTemplatesListener implements EventListenerInterface {
	/**
	 * @inheritDoc
	 */
	public function implementedEvents(): array {
		return [
			'Model.NewsletterContentTemplates.beforeMarshal' => 'beforeMarshal',
			'Model.NewsletterContentTemplates.beforeSave' => 'beforeSave',
			'Model.NewsletterContentTemplates.afterSaveCommit' => 'afterSaveCommit',
			'Model.NewsletterContentTemplates.afterSoftDelete' => 'afterSoftDelete',
		];
	}


	/**
	 * @param \Cake\Event\Event $event
	 * @param \ArrayObject $data
	 * @param \ArrayObject $options
	 * @return void
	 * @noinspection DuplicatedCode, PhpUnusedParameterInspection
	 */
	public function beforeMarshal(Event $event, ArrayObject $data, ArrayObject $options): void {
		if (empty($data['newsletterContentTemplateElements'])) {
			return;
		}

		$elements = $data['newsletterContentTemplateElements'];
		$hasTitle = Hash::check($elements, '{n}[identifier=title]');
		$hasSubtitle = Hash::check($elements, '{n}[identifier=subtitle]');

		// Filter out the titleTag and subtitleTag elements when the title and subtitle are not present
		$data['newsletterContentTemplateElements'] = array_filter($elements, function ($element) use ($hasTitle, $hasSubtitle) {
			if ($element['identifier'] == 'titleTag' && !$hasTitle) {
				return false;
			}

			if ($element['identifier'] == 'subtitleTag' && !$hasSubtitle) {
				return false;
			}

			return true;
		});
	}


	/**
	 * If the filename of a newsletter content template has changed, prevent concurrent file changes.
	 *
	 * @param Event $event
	 * @param NewsletterContentTemplate $entity
	 * @return void
	 */
	public function beforeSave(Event $event, NewsletterContentTemplate $entity): void {
		if ($entity->hasOriginal('fileName') && $entity->get('fileName') != $entity->getOriginal('fileName')) {
			/** @var \Queue\Model\Table\QueuedJobsTable $queuedJobsTable */
			$queuedJobsTable = FactoryLocator::get('Table')->get('Queue.QueuedJobs');

			// If a job is already queued for file changes, stop the save operation and set an error on the entity
			// This prevents concurrent file changes that could interfere with each other
			if ($queuedJobsTable->isQueued('NewsletterContentTemplates::fileChanges')) {
				$event->stopPropagation();
				$entity->setError('_general', __d('NewsletterContentTemplates', 'file_changes_in_progress'));
			}
		}
	}


	/**
	 * After saving a newsletter content template entity, create or rename its frontend template.
	 *
	 * @param \Cake\Event\Event $event
	 * @param \Awyiss\Model\Entity\NewsletterContentTemplate $entity
	 * @param \ArrayObject $options
	 * @return void
	 * @noinspection DuplicatedCode, PhpUnusedParameterInspection
	 */
	public function afterSaveCommit(Event $event, NewsletterContentTemplate $entity, ArrayObject $options): void {
		$fileName = Text::slug($entity->get('fileName'), ['replacement' => '_']);
		$fileName = trim($fileName, '_');
		$extension = '.twig';

		$templatePaths = Configure::read('App.paths.templates');
		$folderPath = $templatePaths['customer'] . 'Frontend' . DS . 'newsletter_content' . DS;

		$commands = [];

		if (!file_exists($folderPath)) {
			$commands[] = [
				'command' => 'mkdir',
				'params' => ['-m', '0755', '-p', $folderPath],
			];
		}

		$filePath = $folderPath . $fileName . $extension;

		if (
			!($options['isCopy'] ?? false)
			&& $entity->hasOriginal('fileName')
			&& $entity->get('fileName') !== $entity->getOriginal('fileName')
		) {
			// After changing the filename in the database, we also need to move (read: rename) the existing file
			$currentFileName = Text::slug($entity->getOriginal('fileName'), ['replacement' => '_']);
			$currentFilePath = $folderPath . $currentFileName . $extension;
			$fileExists = file_exists($currentFilePath);
			if ($fileExists) {
				$commands[] = [
					'command' => 'mv',
					'params' => ['-f', $currentFilePath, $filePath],
				];
			}
		}
		else {
			$fileExists = file_exists($filePath);
		}

		// If the file does not exist, we create one based on a twig-template for frontend content templates
		if (!$fileExists) {
			$commands[] = [
				'command' => 'bin' . DS . 'cake',
				'params' => [
					'bake',
					'template',
					'newsletter_content_templates',
					'newsletter_content_template',
					$fileName,
					'--prefix',
					'Frontend',
					'--controller',
					'newsletter_content',
				],
			];
			$commands[] = [
				'command' => 'chmod',
				'params' => ['0755', $filePath],
			];
		}

		if (!empty($commands)) {
			/** @var \Queue\Model\Table\QueuedJobsTable $queuedJobsTable */
			$queuedJobsTable = FactoryLocator::get('Table')->get('Queue.QueuedJobs');
			$queuedJobsTable->createJob('ExecuteCommands', [
				'commands' => $commands,
				'log' => true,
			], [
				'group' => 'general',
				'priority' => 1,
				'reference' => 'NewsletterContentTemplates::fileChanges',
			]);
		}
	}


	/**
	 * After deleting a newsletter content template entity, rename its existing frontend template.
	 *
	 * @param \Cake\Event\Event $event
	 * @param \Awyiss\Model\Entity\NewsletterContentTemplate $entity
	 * @return void
	 * @noinspection PhpUnused, PhpUnusedParameterInspection
	 */
	public function afterSoftDelete(Event $event, NewsletterContentTemplate $entity): void {
		$fileName = Text::slug($entity->get('fileName'), ['replacement' => '_']);
		$fileName = trim($fileName, '_');
		$extension = '.twig';

		$templatePaths = Configure::read('App.paths.templates');
		$folderPath = $templatePaths['customer'] . 'Frontend' . DS . 'newsletter_content' . DS;

		$filePath = $folderPath . $fileName . $extension;

		if (file_exists($filePath)) {
			$newFilePath = $filePath;
			while (file_exists($newFilePath)) {
				$newFilePath = $folderPath . '_deleted-' . $fileName . '-' . new DateTime()->getTimestamp() . $extension;
			}

			/** @var \Queue\Model\Table\QueuedJobsTable $queuedJobsTable */
			$queuedJobsTable = FactoryLocator::get('Table')->get('Queue.QueuedJobs');
			$queuedJobsTable->createJob('Queue.Execute', [
				'command' => 'mv',
				'params' => ['-f', $filePath, $newFilePath],
				'log' => true,
			], [
				'group' => 'general',
				'priority' => 1,
				'reference' => 'NewsletterContentTemplates::fileChanges',
			]);
		}
	}
}
