<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Configuration\ConfigOptions;


use Awyiss\Configuration\ConfigOptions\NewslettersConfigOptions;
use Awyiss\Configuration\ConfigOptionType;
use Awyiss\Test\TestSuite\TestCase;


/**
 * NewslettersConfigOptions Test Case
 *
 * @see \Awyiss\Configuration\ConfigOptions\NewslettersConfigOptions
 */
class NewslettersConfigOptionsTest extends TestCase {
	use FlattenConfigOptionsTrait;


	/**
	 * @var \Awyiss\Configuration\ConfigOptions\NewslettersConfigOptions
	 */
	protected NewslettersConfigOptions $configOptions;


	/**
	 * @inheritDoc
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->configOptions = new NewslettersConfigOptions();
	}


	/**
	 * @return void
	 */
	public function testInitializeConfigOptions(): void {
		$configOptions = $this->flattenConfigOptions($this->configOptions->getConfigOptions());

		$this->assertCount(18, $configOptions);

		$this->assertArrayHasKey('Backend.newsletterContents.enabled', $configOptions);
		$this->assertFalse($configOptions['Backend.newsletterContents.enabled']->isLocalizable());
		$this->assertFalse($configOptions['Backend.newsletterContents.enabled']->isNullable());
		$this->assertFalse($configOptions['Backend.newsletterContents.enabled']->isPersonalizable());
		$this->assertTrue($configOptions['Backend.newsletterContents.enabled']->getDefaultValue());
		$this->assertSame('true', $configOptions['Backend.newsletterContents.enabled']->getPrintableValue());
		$this->assertSame(ConfigOptionType::Bool, $configOptions['Backend.newsletterContents.enabled']->getType());
		$this->assertNull($configOptions['Backend.newsletterContents.enabled']->getTypecast());
		$this->assertNull($configOptions['Backend.newsletterContents.enabled']->getValidate());
		$this->assertNull($configOptions['Backend.newsletterContents.enabled']->getValues());

		$this->assertArrayHasKey('Backend.overview.displayedFields', $configOptions);
		$this->assertFalse($configOptions['Backend.overview.displayedFields']->isLocalizable());
		$this->assertTrue($configOptions['Backend.overview.displayedFields']->isNullable());
		$this->assertTrue($configOptions['Backend.overview.displayedFields']->isPersonalizable());
		$this->assertSame(['pageTemplateId'], $configOptions['Backend.overview.displayedFields']->getDefaultValue());
		$this->assertSame(ConfigOptionType::ValueCollection, $configOptions['Backend.overview.displayedFields']->getType());
		$this->assertIsCallable($configOptions['Backend.overview.displayedFields']->getValues());
		$this->assertArrayHasKey('pageTemplateId', $configOptions['Backend.overview.displayedFields']->getValues(true));
		$this->assertArrayNotHasKey('id', $configOptions['Backend.overview.displayedFields']->getValues(true));

		$this->assertArrayHasKey('Backend.paginate.limit', $configOptions);
		$this->assertFalse($configOptions['Backend.paginate.limit']->isLocalizable());
		$this->assertFalse($configOptions['Backend.paginate.limit']->isNullable());
		$this->assertTrue($configOptions['Backend.paginate.limit']->isPersonalizable());
		$this->assertSame(20, $configOptions['Backend.paginate.limit']->getDefaultValue());
		$this->assertSame(ConfigOptionType::Integer, $configOptions['Backend.paginate.limit']->getType());
		$this->assertNull($configOptions['Backend.paginate.limit']->getValues());

		$this->assertArrayHasKey('Backend.paginate.enabled', $configOptions);
		$this->assertFalse($configOptions['Backend.paginate.enabled']->getDefaultValue());
		$this->assertSame(ConfigOptionType::Bool, $configOptions['Backend.paginate.enabled']->getType());

		$this->assertArrayHasKey('Backend.systemOrder.direction', $configOptions);
		$this->assertFalse($configOptions['Backend.systemOrder.direction']->isLocalizable());
		$this->assertFalse($configOptions['Backend.systemOrder.direction']->isNullable());
		$this->assertFalse($configOptions['Backend.systemOrder.direction']->isPersonalizable());
		$this->assertSame(SORT_ASC, $configOptions['Backend.systemOrder.direction']->getDefaultValue());
		$this->assertSame(ConfigOptionType::ListKey, $configOptions['Backend.systemOrder.direction']->getType());
		$this->assertSame([SORT_ASC, SORT_DESC], array_keys($configOptions['Backend.systemOrder.direction']->getValues(true)));
		$this->assertSame(SORT_ASC, $configOptions['Backend.systemOrder.direction']->typecastConfigValue('asc'));
		$this->assertSame(SORT_DESC, $configOptions['Backend.systemOrder.direction']->typecastConfigValue('desc'));
		$this->assertSame(SORT_ASC, $configOptions['Backend.systemOrder.direction']->typecastConfigValue(SORT_ASC));
		$this->assertSame(SORT_DESC, $configOptions['Backend.systemOrder.direction']->typecastConfigValue(SORT_DESC));
		$this->assertNull($configOptions['Backend.systemOrder.direction']->typecastConfigValue('invalid'));

		$this->assertArrayHasKey('Backend.systemOrder.field', $configOptions);
		$this->assertSame('title', $configOptions['Backend.systemOrder.field']->getDefaultValue());
		$this->assertSame(ConfigOptionType::ListKey, $configOptions['Backend.systemOrder.field']->getType());
		$this->assertIsCallable($configOptions['Backend.systemOrder.field']->getValues());

		$this->assertArrayHasKey('Backend.categories.allowAggregation', $configOptions);
		$this->assertFalse($configOptions['Backend.categories.allowAggregation']->getDefaultValue());
		$this->assertArrayHasKey('Backend.categories.categories', $configOptions);
		$this->assertSame(ConfigOptionType::Json, $configOptions['Backend.categories.categories']->getType());
		$this->assertArrayHasKey('Backend.mediaFolders.autoCreate', $configOptions);
		$this->assertFalse($configOptions['Backend.mediaFolders.autoCreate']->getDefaultValue());

		$this->assertArrayHasKey('Frontend.categories.forcedRootPageId', $configOptions);
		$this->assertTrue($configOptions['Frontend.categories.forcedRootPageId']->isLocalizable());
		$this->assertTrue($configOptions['Frontend.categories.forcedRootPageId']->isNullable());
		$this->assertIsCallable($configOptions['Frontend.categories.forcedRootPageId']->getValues());
		$this->assertArrayHasKey('Frontend.mediaFolders.parentFolderId', $configOptions);
		$this->assertTrue($configOptions['Frontend.mediaFolders.parentFolderId']->isLocalizable());
		$this->assertTrue($configOptions['Frontend.mediaFolders.parentFolderId']->isNullable());
		$this->assertIsCallable($configOptions['Frontend.mediaFolders.parentFolderId']->getValues());
	}
}
