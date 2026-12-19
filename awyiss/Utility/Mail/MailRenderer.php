<?php declare(strict_types=1);


namespace Awyiss\Utility\Mail;


use Awyiss\Core\App;
use Cake\Mailer\Renderer;


/**
 * Custom implementation of the CakePHP Mailer\Renderer class for mail.
 */
class MailRenderer extends Renderer {
	/**
	 * Finished contents per mail format ('html' or 'text'), which are used instead of a template
	 *
	 * @var array<string, string>
	 */
	protected array $contents = [];


	/**
	 * Sets finished contents per mail format ('html' or 'text').
	 * Without a template, each format gets its own content instead of the same content for all formats.
	 *
	 * @param array<string, string> $contents
	 * @return $this
	 */
	public function setContents(array $contents): static {
		$this->contents = $contents;

		return $this;
	}


	/**
	 * Re-implemented to also remove the finished contents.
	 *
	 * @inheritDoc
	 */
	public function reset(): static {
		$this->contents = [];

		return parent::reset();
	}


	/**
	 * Re-implemented to:
	 *
	 * - load the FrontendView class using the App::className finder.
	 * - render the content based on the provided types.
	 * - use the finished content of a type, if no template is set.
	 *
	 * @inheritDoc
	 * @noinspection DuplicatedCode
	 */
	public function render(string $content, array $types = []): array {
		$rendered = [];
		$template = $this->viewBuilder()->getTemplate();

		if (!$template) {
			foreach ($types as $type) {
				$rendered[ $type ] = $this->contents[ $type ] ?? $content;
			}

			return $rendered;
		}

		$className = App::className('Frontend', 'View', 'View');
		$view = $this->createView($className);

		if ($view->get('content') === null) {
			$view->set('content', $content);
		}

		$templatePath = rtrim($this->viewBuilder()->getTemplatePath(), DIRECTORY_SEPARATOR);
		foreach ($types as $type) {
			$view->setTemplatePath($templatePath . DIRECTORY_SEPARATOR . $type);

			if ($type === 'text') {
				$view->disableAutoLayout();
			}

			$rendered[ $type ] = $view->render();
		}

		return $rendered;
	}
}
