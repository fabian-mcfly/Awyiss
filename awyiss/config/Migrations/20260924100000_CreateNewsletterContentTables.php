<?php

/** @noinspection PhpIllegalPsrClassPathInspection */


declare(strict_types=1); // phpcs:ignore


use Migrations\BaseMigration;


/**
 * Creates the newsletter content and template schema and inserts the standard template data.
 */
class CreateNewsletterContentTables extends BaseMigration {
	/**
	 * @var bool $autoId A flag to indicate whether to automatically generate an ID for the migration.
	 */
	public bool $autoId = false;


	/**
	 * Creates all newsletter content tables and inserts the standard template data.
	 *
	 * @return void
	 */
	public function up(): void {
		$this->insertNewsletterPageRole();
		$this->createNewsletterContentTemplates();
		$this->createNewsletterContentTemplateContentAreas();
		$this->createNewsletterContentTemplateElements();
		$this->createNewsletterContents();

		$this->insertNewsletterStandardContentTemplate();
		$this->insertNewsletterStandardContentTemplateElements();
	}


	/**
	 * Drops all newsletter content tables in reverse dependency order.
	 *
	 * @return void
	 */
	public function down(): void {
		$this->table('newsletter_contents')->drop()->save();
		$this->table('newsletter_content_template_elements')->drop()->save();
		$this->table('newsletter_content_template_content_areas')->drop()->save();
		$this->table('newsletter_content_templates')->drop()->save();
	}


	/**
	 * Inserts the newsletter page role when existing page roles require it.
	 *
	 * @return void
	 */
	protected function insertNewsletterPageRole(): void {
		/** @noinspection SqlDialectInspection */
		if ($this->fetchRow('SELECT id FROM page_roles WHERE identifier = \'newsletter\'') !== false) {
			return;
		}

		/** @noinspection SqlDialectInspection */
		$systemOrder = (int)$this->fetchRow(
			'SELECT COALESCE(MAX(systemOrder), 0) + 1 AS systemOrder FROM page_roles WHERE deleted = 0'
		)['systemOrder'];

		if ($systemOrder <= 1) {
			return;
		}

		$this
			->table('page_roles')
			->insert([
				'identifier' => 'newsletter',
				'title' => 'Newsletter',
				'includeInLinklist' => 0,
				'systemOrder' => $systemOrder,
				'active' => 1,
				'deleted' => 0,
				'createdBy' => 1,
				'createdOn' => new \Cake\I18n\DateTime('now')->format('Y-m-d H:i:s'),
			])
			->save()
		;
	}


	/**
	 * Creates newsletter content templates and their audit columns.
	 *
	 * @return void
	 */
	protected function createNewsletterContentTemplates(): void {
		$this
			->table('newsletter_content_templates')
			->addColumn('id', 'integer', [
				'autoIncrement' => true,
				'default' => null,
				'limit' => null,
				'signed' => true,
			])
			->addPrimaryKey(['id'])
			->addColumn('title', 'string', [
				'default' => null,
				'limit' => 100,
				'null' => false,
			])
			->addColumn('fileName', 'string', [
				'default' => null,
				'limit' => 100,
				'null' => false,
			])
			->addColumn('systemOrder', 'integer', [
				'default' => '0',
				'limit' => null,
				'null' => false,
				'signed' => true,
			])
			->addColumn('active', 'boolean', [
				'default' => true,
				'limit' => null,
				'null' => false,
			])
			->addColumn('deleted', 'boolean', [
				'default' => false,
				'limit' => null,
				'null' => false,
			])
			->addColumn('createdBy', 'integer', [
				'default' => null,
				'limit' => null,
				'null' => true,
				'signed' => true,
			])
			->addColumn('createdOn', 'datetime', [
				'default' => null,
				'limit' => null,
				'null' => true,
			])
			->addColumn('changedBy', 'integer', [
				'default' => null,
				'limit' => null,
				'null' => true,
				'signed' => true,
			])
			->addColumn('changedOn', 'datetime', [
				'default' => null,
				'limit' => null,
				'null' => true,
			])
			->addColumn('deletedBy', 'integer', [
				'default' => null,
				'limit' => null,
				'null' => true,
				'signed' => true,
			])
			->addColumn('deletedOn', 'datetime', [
				'default' => null,
				'limit' => null,
				'null' => true,
			])
			->addIndex(
				[
					'fileName',
				], [
					'name' => 'NEWSLETTER_CONTENT_TEMPLATES_FILE_NAME',
					'unique' => true,
				]
			)
			->addIndex(
				[
					'active',
				], [
					'name' => 'NEWSLETTER_CONTENT_TEMPLATES_ACTIVE',
				]
			)
			->addIndex(
				[
					'deleted',
				], [
					'name' => 'NEWSLETTER_CONTENT_TEMPLATES_DELETED',
				]
			)
			->addIndex(
				[
					'systemOrder',
				], [
					'name' => 'NEWSLETTER_CONTENT_TEMPLATES_SYSTEM_ORDER',
				]
			)
			->addIndex(
				[
					'deleted',
					'systemOrder',
				], [
					'name' => 'NEWSLETTER_CONTENT_TEMPLATES_DELETED_ORDER',
				]
			)
			->create()
		;
	}


	/**
	 * Creates the three-way newsletter template assignment table without audit columns.
	 *
	 * @return void
	 */
	protected function createNewsletterContentTemplateContentAreas(): void {
		$this
			->table('newsletter_content_template_content_areas')
			->addColumn('id', 'integer', [
				'autoIncrement' => true,
				'default' => null,
				'limit' => null,
				'null' => false,
				'signed' => true,
			])
			->addPrimaryKey(['id'])
			->addColumn('newsletterContentTemplateId', 'integer', [
				'default' => null,
				'limit' => null,
				'null' => false,
				'signed' => true,
			])
			->addColumn('contentAreaId', 'integer', [
				'default' => null,
				'limit' => null,
				'null' => false,
				'signed' => true,
			])
			->addColumn('pageTemplateId', 'integer', [
				'default' => null,
				'limit' => null,
				'null' => false,
				'signed' => true,
			])
			->addIndex(
				[
					'newsletterContentTemplateId',
				], [
					'name' => 'NEWSLETTER_TEMPLATE_AREAS_TEMPLATE_ID',
				]
			)
			->addIndex(
				[
					'contentAreaId',
				], [
					'name' => 'NEWSLETTER_TEMPLATE_AREAS_CONTENT_AREA_ID',
				]
			)
			->addIndex(
				[
					'pageTemplateId',
				], [
					'name' => 'NEWSLETTER_TEMPLATE_AREAS_PAGE_TEMPLATE_ID',
				]
			)
			->create()
		;
	}


	/**
	 * Creates newsletter template field definitions without audit columns.
	 *
	 * @return void
	 */
	protected function createNewsletterContentTemplateElements(): void {
		$this
			->table('newsletter_content_template_elements')
			->addColumn('id', 'integer', [
				'autoIncrement' => true,
				'default' => null,
				'limit' => null,
				'null' => false,
				'signed' => true,
			])
			->addPrimaryKey(['id'])
			->addColumn('newsletterContentTemplateId', 'integer', [
				'default' => null,
				'limit' => null,
				'null' => false,
				'signed' => true,
			])
			->addColumn('identifier', 'string', [
				'default' => null,
				'limit' => 61,
				'null' => false,
			])
			->addColumn('title', 'string', [
				'default' => null,
				'limit' => 100,
				'null' => true,
			])
			->addColumn('fieldset', 'string', [
				'default' => '',
				'limit' => 50,
				'null' => false,
			])
			->addColumn('columnSpan', 'string', [
				'default' => '12/12',
				'limit' => 5,
				'null' => false,
			])
			->addColumn('required', 'boolean', [
				'default' => false,
				'limit' => null,
				'null' => false,
			])
			->addColumn('systemOrder', 'integer', [
				'default' => '0',
				'limit' => null,
				'null' => false,
				'signed' => true,
			])
			->addIndex(
				[
					'newsletterContentTemplateId',
				], [
					'name' => 'NEWSLETTER_TEMPLATE_ELEMENTS_TEMPLATE_ID',
				]
			)
			->addIndex(
				[
					'identifier',
				], [
					'name' => 'NEWSLETTER_TEMPLATE_ELEMENTS_IDENTIFIER',
				]
			)
			->addIndex(
				[
					'fieldset',
				], [
					'name' => 'NEWSLETTER_TEMPLATE_ELEMENTS_FIELDSET',
				]
			)
			->addIndex(
				[
					'systemOrder',
				], [
					'name' => 'NEWSLETTER_TEMPLATE_ELEMENTS_SYSTEM_ORDER',
				]
			)
			->create()
		;
	}


	/**
	 * Inserts the newsletter standard content template.
	 *
	 * @return void
	 */
	protected function insertNewsletterStandardContentTemplate(): void {
		$this
			->table('newsletter_content_templates')
			->insert([
				'id' => 1,
				'title' => 'Standard',
				'fileName' => 'standard',
				'systemOrder' => 1,
				'active' => 1,
				'deleted' => 0,
				'createdBy' => 1,
				'createdOn' => new \Cake\I18n\DateTime('now')->format('Y-m-d H:i:s'),
				'changedBy' => null,
				'changedOn' => null,
				'deletedBy' => null,
				'deletedOn' => null,
			])
			->save()
		;
	}


	/**
	 * Inserts the newsletter standard content template element definitions.
	 *
	 * @return void
	 */
	protected function insertNewsletterStandardContentTemplateElements(): void {
		$this
			->table('newsletter_content_template_elements')
			->insert([
				[
					'id' => 1,
					'newsletterContentTemplateId' => 1,
					'identifier' => 'active',
					'fieldset' => 'presentation',
					'required' => 0,
					'systemOrder' => 1,
				],
				[
					'id' => 2,
					'newsletterContentTemplateId' => 1,
					'identifier' => 'newsletterContentTemplateId',
					'fieldset' => 'presentation',
					'required' => 0,
					'systemOrder' => 2,
				],
				[
					'id' => 3,
					'newsletterContentTemplateId' => 1,
					'identifier' => 'languageShortcode',
					'fieldset' => 'conditions',
					'required' => 0,
					'systemOrder' => 3,
				],
				[
					'id' => 4,
					'newsletterContentTemplateId' => 1,
					'identifier' => 'pageId',
					'fieldset' => 'conditions',
					'required' => 0,
					'systemOrder' => 4,
				],
				[
					'id' => 5,
					'newsletterContentTemplateId' => 1,
					'identifier' => 'contentAreaId',
					'fieldset' => 'conditions',
					'required' => 0,
					'systemOrder' => 5,
				],
				[
					'id' => 6,
					'newsletterContentTemplateId' => 1,
					'identifier' => 'parentId',
					'fieldset' => 'conditions',
					'required' => 0,
					'systemOrder' => 6,
				],
				[
					'id' => 7,
					'newsletterContentTemplateId' => 1,
					'identifier' => 'systemOrder',
					'fieldset' => 'conditions',
					'required' => 1,
					'systemOrder' => 7,
				],
				[
					'id' => 8,
					'newsletterContentTemplateId' => 1,
					'identifier' => 'cssClass',
					'fieldset' => 'presentation',
					'required' => 0,
					'systemOrder' => 8,
				],
				[
					'id' => 9,
					'newsletterContentTemplateId' => 1,
					'identifier' => 'columnWidth',
					'fieldset' => 'presentation',
					'columnSpan' => '6/12',
					'required' => 0,
					'systemOrder' => 9,
				],
				[
					'id' => 10,
					'newsletterContentTemplateId' => 1,
					'identifier' => 'columnIndent',
					'fieldset' => 'presentation',
					'columnSpan' => '6/12',
					'required' => 0,
					'systemOrder' => 10,
				],
				[
					'id' => 11,
					'newsletterContentTemplateId' => 1,
					'identifier' => 'text',
					'fieldset' => 'content',
					'required' => 0,
					'systemOrder' => 15,
				],
			])
			->save()
		;
	}


	/**
	 * Creates newsletter content records and their audit columns.
	 *
	 * @return void
	 */
	protected function createNewsletterContents(): void {
		$this
			->table('newsletter_contents')
			->addColumn('id', 'integer', [
				'autoIncrement' => true,
				'default' => null,
				'limit' => null,
				'null' => false,
				'signed' => true,
			])
			->addPrimaryKey(['id'])
			->addColumn('pageId', 'integer', [
				'default' => null,
				'limit' => null,
				'null' => false,
				'signed' => true,
			])
			->addColumn('contentAreaId', 'integer', [
				'default' => null,
				'limit' => null,
				'null' => false,
				'signed' => true,
			])
			->addColumn('newsletterContentTemplateId', 'integer', [
				'default' => null,
				'limit' => null,
				'null' => false,
				'signed' => true,
			])
			->addColumn('parentId', 'integer', [
				'default' => null,
				'limit' => null,
				'null' => true,
				'signed' => true,
			])
			->addColumn('title', 'string', [
				'default' => null,
				'limit' => 255,
				'null' => true,
			])
			->addColumn('titleTag', 'string', [
				'default' => null,
				'limit' => 2,
				'null' => true,
			])
			->addColumn('subtitle', 'string', [
				'default' => null,
				'limit' => 255,
				'null' => true,
			])
			->addColumn('subtitleTag', 'string', [
				'default' => null,
				'limit' => 2,
				'null' => true,
			])
			->addColumn('text', 'text', [
				'default' => null,
				'limit' => null,
				'null' => true,
			])
			->addColumn('link', 'string', [
				'default' => null,
				'limit' => 255,
				'null' => true,
			])
			->addColumn('columnWidth', 'string', [
				'default' => '1/1',
				'limit' => 5,
				'null' => false,
			])
			->addColumn('columnIndent', 'string', [
				'default' => null,
				'limit' => 5,
				'null' => true,
			])
			->addColumn('columnLast', 'boolean', [
				'default' => false,
				'limit' => null,
				'null' => false,
			])
			->addColumn('cssClass', 'string', [
				'default' => null,
				'limit' => 255,
				'null' => true,
			])
			->addColumn('css', 'text', [
				'default' => null,
				'limit' => null,
				'null' => true,
			])
			->addColumn('systemOrder', 'integer', [
				'default' => '0',
				'limit' => null,
				'null' => false,
				'signed' => true,
			])
			->addColumn('active', 'boolean', [
				'default' => true,
				'limit' => null,
				'null' => false,
			])
			->addColumn('deleted', 'boolean', [
				'default' => false,
				'limit' => null,
				'null' => false,
			])
			->addColumn('createdBy', 'integer', [
				'default' => null,
				'limit' => null,
				'null' => true,
				'signed' => true,
			])
			->addColumn('createdOn', 'datetime', [
				'default' => null,
				'limit' => null,
				'null' => true,
			])
			->addColumn('changedBy', 'integer', [
				'default' => null,
				'limit' => null,
				'null' => true,
				'signed' => true,
			])
			->addColumn('changedOn', 'datetime', [
				'default' => null,
				'limit' => null,
				'null' => true,
			])
			->addColumn('deletedBy', 'integer', [
				'default' => null,
				'limit' => null,
				'null' => true,
				'signed' => true,
			])
			->addColumn('deletedOn', 'datetime', [
				'default' => null,
				'limit' => null,
				'null' => true,
			])
			->addIndex(
				[
					'pageId',
				], [
					'name' => 'NEWSLETTER_CONTENTS_PAGE_ID',
				]
			)
			->addIndex(
				[
					'contentAreaId',
				], [
					'name' => 'NEWSLETTER_CONTENTS_CONTENT_AREA_ID',
				]
			)
			->addIndex(
				[
					'newsletterContentTemplateId',
				], [
					'name' => 'NEWSLETTER_CONTENTS_TEMPLATE_ID',
				]
			)
			->addIndex(
				[
					'parentId',
				], [
					'name' => 'NEWSLETTER_CONTENTS_PARENT_ID',
				]
			)
			->addIndex(
				[
					'active',
				], [
					'name' => 'NEWSLETTER_CONTENTS_ACTIVE',
				]
			)
			->addIndex(
				[
					'deleted',
				], [
					'name' => 'NEWSLETTER_CONTENTS_DELETED',
				]
			)
			->addIndex(
				[
					'systemOrder',
				], [
					'name' => 'NEWSLETTER_CONTENTS_SYSTEM_ORDER',
				]
			)
			->addIndex(
				[
					'deleted',
					'systemOrder',
				], [
					'name' => 'NEWSLETTER_CONTENTS_DELETED_ORDER',
				]
			)
			->create()
		;
	}
}
