<?php declare(strict_types=1);


use Migrations\BaseSeed;


/**
 * Newsletter contents seed.
 */
class NewsletterContentsCustomSeed extends BaseSeed {
	/**
	 * @inheritDoc
	 */
	public function run(): void {
		$data = [
			[
				'id' => 1,
				'pageId' => 60,
				'contentAreaId' => 1,
				'newsletterContentTemplateId' => 1,
				'parentId' => null,
				'title' => null,
				'titleTag' => null,
				'subtitle' => null,
				'subtitleTag' => null,
				'text' => '<p>Newsletter content with inline image</p>'
					. '<p><awyiss-responsive-image>{"role":"presentation","alt":"","mediaId":"4"}</awyiss-responsive-image></p>'
					. '<p>after the image</p>',
				'link' => null,
				'columnWidth' => '1/1',
				'columnIndent' => null,
				'columnLast' => 0,
				'cssClass' => null,
				'systemOrder' => 1,
				'active' => 1,
				'deleted' => 0,
				'createdBy' => 1,
				'createdOn' => new \Cake\I18n\DateTime('now')->format('Y-m-d H:i:s'),
				'changedBy' => null,
				'changedOn' => null,
				'deletedBy' => null,
				'deletedOn' => null,
			],
			[
				'id' => 2,
				'pageId' => 60,
				'contentAreaId' => 1,
				'newsletterContentTemplateId' => 1,
				'parentId' => null,
				'title' => 'Newsletter hierarchy parent',
				'titleTag' => null,
				'subtitle' => null,
				'subtitleTag' => null,
				'text' => null,
				'link' => null,
				'columnWidth' => '1/1',
				'columnIndent' => null,
				'columnLast' => 0,
				'cssClass' => null,
				'systemOrder' => 1,
				'active' => 1,
				'deleted' => 0,
				'createdBy' => 1,
				'createdOn' => new \Cake\I18n\DateTime('now')->format('Y-m-d H:i:s'),
				'changedBy' => null,
				'changedOn' => null,
				'deletedBy' => null,
				'deletedOn' => null,
			],
			[
				'id' => 3,
				'pageId' => 60,
				'contentAreaId' => 1,
				'newsletterContentTemplateId' => 1,
				'parentId' => 2,
				'title' => 'Newsletter hierarchy child',
				'titleTag' => null,
				'subtitle' => null,
				'subtitleTag' => null,
				'text' => null,
				'link' => null,
				'columnWidth' => '1/1',
				'columnIndent' => null,
				'columnLast' => 0,
				'cssClass' => null,
				'systemOrder' => 1,
				'active' => 1,
				'deleted' => 0,
				'createdBy' => 1,
				'createdOn' => new \Cake\I18n\DateTime('now')->format('Y-m-d H:i:s'),
				'changedBy' => null,
				'changedOn' => null,
				'deletedBy' => null,
				'deletedOn' => null,
			],
			[
				'id' => 4,
				'pageId' => 60,
				'contentAreaId' => 1,
				'newsletterContentTemplateId' => 1,
				'parentId' => 3,
				'title' => 'Newsletter hierarchy grandchild',
				'titleTag' => null,
				'subtitle' => null,
				'subtitleTag' => null,
				'text' => null,
				'link' => null,
				'columnWidth' => '1/1',
				'columnIndent' => null,
				'columnLast' => 0,
				'cssClass' => null,
				'systemOrder' => 1,
				'active' => 1,
				'deleted' => 0,
				'createdBy' => 1,
				'createdOn' => new \Cake\I18n\DateTime('now')->format('Y-m-d H:i:s'),
				'changedBy' => null,
				'changedOn' => null,
				'deletedBy' => null,
				'deletedOn' => null,
			],
		];

		$table = $this->table('newsletter_contents');
		$table->insert($data)->save();
	}
}
