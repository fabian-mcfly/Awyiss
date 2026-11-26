<?php declare(strict_types=1);


namespace Awyiss\Controller\Backend;


use Awyiss\Core\App;
use RuntimeException;


/**
 * Newsletters Controller
 *
 * Uses the Pages controller implementation for newsletter pages while binding it to the newsletter page role.
 */
class NewslettersController extends PagesController {
	/**
	 * @inheritDoc
	 */
	public function initialize(): void {
		parent::initialize();

		/** @var class-string<\Awyiss\Model\Enum\PageRoleEnumInterface> $pageRoleEnum */
		$pageRoleEnum = App::className('PageRole', 'Model/Enum');
		$pageRole = $pageRoleEnum::tryFromName('newsletter');
		if (!$pageRole) {
			throw new RuntimeException('The newsletter page role is not configured.');
		}

		$this->asPageRole($pageRole, 'Newsletters');
	}
}
