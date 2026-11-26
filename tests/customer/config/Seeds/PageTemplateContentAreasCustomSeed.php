<?php declare(strict_types=1);


use Migrations\BaseSeed;


/**
 * Page template content areas seed.
 */
class PageTemplateContentAreasCustomSeed extends BaseSeed {
	/**
	 * @inheritDoc
	 */
	public function run(): void {
		$this->table('content_areas')->insert([
			[
				'id' => 2,
				'identifier' => 'NewsletterContentAreaWithoutTemplate',
				'title' => 'Newsletter Content Area without template',
				'active' => 1,
				'deleted' => 0,
				'createdBy' => 1,
				'createdOn' => new \Cake\I18n\DateTime('now')->format('Y-m-d H:i:s'),
				'changedBy' => null,
				'changedOn' => null,
				'deletedBy' => null,
				'deletedOn' => null,
			],
		])->save();

		$data = [
			[
				'id' => 2,
				'pageTemplateId' => 5,
				'contentAreaId' => 1,
				'systemOrder' => 1,
			],
			[
				'id' => 3,
				'pageTemplateId' => 6,
				'contentAreaId' => 2,
				'systemOrder' => 1,
			],
		];

		$table = $this->table('page_template_content_areas');
		$table->insert($data)->save();
	}
}
