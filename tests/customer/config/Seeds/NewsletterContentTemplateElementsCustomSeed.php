<?php declare(strict_types=1);


use Migrations\BaseSeed;


/**
 * Newsletter content template elements seed.
 */
class NewsletterContentTemplateElementsCustomSeed extends BaseSeed {
	/**
	 * @inheritDoc
	 */
	public function run(): void {
		$data = [
			[
				'id' => 12,
				'newsletterContentTemplateId' => 1,
				'identifier' => 'attributes.backgroundColor',
				'fieldset' => 'attributes',
				'required' => 0,
				'systemOrder' => 16,
			],
		];

		$table = $this->table('newsletter_content_template_elements');
		$table->insert($data)->save();
	}
}
