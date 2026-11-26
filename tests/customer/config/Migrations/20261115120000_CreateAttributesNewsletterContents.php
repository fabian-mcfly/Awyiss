<?php declare(strict_types=1);


use Migrations\BaseMigration;


/**
 * Class CreateAttributesNewsletterContents
 */
class CreateAttributesNewsletterContents extends BaseMigration {
	/**
	 * Migrate Up.
	 *
	 * @return void
	 * @noinspection PhpMethodNamingConventionInspection
	 */
	public function up(): void {
		$this->table('attributes_newsletter_contents')
			->addColumn('newsletterContentId', 'integer', [
				'default' => null,
				'limit' => 11,
				'null' => false,
			])
			->addColumn('backgroundColor', 'string', [
				'default' => null,
				'limit' => 50,
				'null' => true,
			])
			->addColumn('inactiveNewsletterAttribute', 'string', [
				'default' => null,
				'limit' => 50,
				'null' => true,
			])
			->create()
		;
	}
}
