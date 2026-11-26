<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Configuration\ConfigOptions;


use Awyiss\Configuration\ConfigOptions\NewsletterContentsConfigOptions;
use Awyiss\Configuration\ConfigOptionType;
use Awyiss\Test\TestSuite\TestCase;


/**
 * NewsletterContentsConfigOptions Test Case
 *
 * @see \Awyiss\Configuration\ConfigOptions\NewsletterContentsConfigOptions
 */
class NewsletterContentsConfigOptionsTest extends TestCase {
	use FlattenConfigOptionsTrait;


	/**
	 * @var \Awyiss\Configuration\ConfigOptions\NewsletterContentsConfigOptions
	 */
	protected NewsletterContentsConfigOptions $configOptions;


	/**
	 * @inheritDoc
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->configOptions = new NewsletterContentsConfigOptions();
	}


	/**
	 * @return void
	 * @covers \Awyiss\Configuration\ConfigOptions\NewsletterContentsConfigOptions::initializeConfigOptions
	 */
	public function testInitializeConfigOptions(): void {
		$configOptions = $this->flattenConfigOptions($this->configOptions->getConfigOptions());

		$this->assertCount(4, $configOptions);

		$this->assertArrayHasKey('Backend.columnSystem.className', $configOptions);
		$this->assertFalse($configOptions['Backend.columnSystem.className']->isLocalizable());
		$this->assertFalse($configOptions['Backend.columnSystem.className']->isNullable());
		$this->assertFalse($configOptions['Backend.columnSystem.className']->isPersonalizable());
		$this->assertSame(
			'\Awyiss\Utility\Content\ColumnSystem\TableColumnSystem',
			$configOptions['Backend.columnSystem.className']->getDefaultValue()
		);
		$this->assertSame('Table', $configOptions['Backend.columnSystem.className']->getPrintableValue());
		$this->assertSame(ConfigOptionType::ListKey, $configOptions['Backend.columnSystem.className']->getType());
		$this->assertNull($configOptions['Backend.columnSystem.className']->getTypecast());
		$this->assertNull($configOptions['Backend.columnSystem.className']->getValidate());
		$this->assertIsCallable($configOptions['Backend.columnSystem.className']->getValues());
		$this->assertSame([
			'\Awyiss\Utility\Content\ColumnSystem\AwyissColumnSystem' => 'Awyiss',
			'\Awyiss\Utility\Content\ColumnSystem\BootstrapColumnSystem' => 'Bootstrap',
			'\Awyiss\Utility\Content\ColumnSystem\TableColumnSystem' => 'Table',
		], $configOptions['Backend.columnSystem.className']->getValues(true));

		$this->assertArrayHasKey('Backend.columnSystem.maxColumns', $configOptions);
		$this->assertFalse($configOptions['Backend.columnSystem.maxColumns']->isLocalizable());
		$this->assertFalse($configOptions['Backend.columnSystem.maxColumns']->isNullable());
		$this->assertFalse($configOptions['Backend.columnSystem.maxColumns']->isPersonalizable());
		$this->assertSame(4, $configOptions['Backend.columnSystem.maxColumns']->getDefaultValue());
		$this->assertSame(4, $configOptions['Backend.columnSystem.maxColumns']->getPrintableValue());
		$this->assertSame(ConfigOptionType::Integer, $configOptions['Backend.columnSystem.maxColumns']->getType());
		$this->assertNull($configOptions['Backend.columnSystem.maxColumns']->getTypecast());
		$this->assertNull($configOptions['Backend.columnSystem.maxColumns']->getValidate());
		$this->assertNull($configOptions['Backend.columnSystem.maxColumns']->getValues());

		$this->assertArrayHasKey('Backend.overview.columnView.enabled', $configOptions);
		$this->assertFalse($configOptions['Backend.overview.columnView.enabled']->isLocalizable());
		$this->assertFalse($configOptions['Backend.overview.columnView.enabled']->isNullable());
		$this->assertTrue($configOptions['Backend.overview.columnView.enabled']->isPersonalizable());
		$this->assertTrue($configOptions['Backend.overview.columnView.enabled']->getDefaultValue());
		$this->assertSame('true', $configOptions['Backend.overview.columnView.enabled']->getPrintableValue());
		$this->assertSame(ConfigOptionType::Bool, $configOptions['Backend.overview.columnView.enabled']->getType());

		$this->assertArrayHasKey('Backend.overview.displayedFields', $configOptions);
		$this->assertFalse($configOptions['Backend.overview.displayedFields']->isLocalizable());
		$this->assertTrue($configOptions['Backend.overview.displayedFields']->isNullable());
		$this->assertTrue($configOptions['Backend.overview.displayedFields']->isPersonalizable());
		$this->assertSame([
			'newsletterContentTemplateId',
			'columnWidth',
			'columnIndent',
		], $configOptions['Backend.overview.displayedFields']->getDefaultValue());
		$this->assertSame(ConfigOptionType::ValueCollection, $configOptions['Backend.overview.displayedFields']->getType());
		$this->assertIsCallable($configOptions['Backend.overview.displayedFields']->getValues());

		$displayedFields = $configOptions['Backend.overview.displayedFields']->getValues(true);
		$this->assertIsArray($displayedFields);
		$this->assertArrayNotHasKey('id', $displayedFields);
		$this->assertArrayHasKey('newsletterContentTemplateId', $displayedFields);
		$this->assertArrayHasKey('columnWidth', $displayedFields);
		$this->assertArrayHasKey('columnIndent', $displayedFields);
	}
}
