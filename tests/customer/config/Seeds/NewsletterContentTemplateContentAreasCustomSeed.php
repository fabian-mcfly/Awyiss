<?php declare(strict_types=1);


use Migrations\BaseSeed;


/**
 * Newsletter content template content areas seed.
 */
class NewsletterContentTemplateContentAreasCustomSeed extends BaseSeed {
	/**
	 * @inheritDoc
	 */
	public function run(): void {
		$data = [
			[
				'id' => 1,
				'newsletterContentTemplateId' => 1,
				'contentAreaId' => 1,
				'pageTemplateId' => 5,
			],
		];

		$table = $this->table('newsletter_content_template_content_areas');
		$table->insert($data)->save();
	}
}
