<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Attribute;


use Awyiss\Attribute\AttributeOptionsCollectionInterface;
use Awyiss\Attribute\AttributeOptionsProvider;
use Awyiss\Test\TestSuite\TestCase;
use Cake\Cache\Cache;


/**
 * Test class for Awyiss\Attribute\AttributeOptionsProvider
 */
class AttributeOptionsProviderTest extends TestCase {
	/**
	 * @inheritDoc
	 */
	protected function setUp(): void {
		parent::setUp();

		// Clear the static properties of AttributeOptionsProvider to ensure a clean state for each test
		AttributeOptionsProvider::clear();
	}


	/**
	 * Test the getAttributeOptionsFiles method
	 *
	 * @return void
	 * @throws \ReflectionException
	 * @see AttributeOptionsProvider::getAttributeOptionsFiles()
	 */
	public function testGetAttributeOptionsFiles(): void {
		$files = AttributeOptionsProvider::getAttributeOptionsFiles();

		$this->assertEquals([
			'Contents' => '\Customer\Attribute\AttributeOptions\ContentsAttributeOptions',
			'Empty' => '\Customer\Attribute\AttributeOptions\EmptyAttributeOptions',
			'GlobalContents' => '\Customer\Attribute\AttributeOptions\GlobalContentsAttributeOptions',
			'Cars' => '\Customer\Attribute\AttributeOptions\CarsAttributeOptions',
		], $files);
	}


	/**
	 * Test the getAttributeOptionsFiles method
	 * with the `$returnLoaded`-argument set to true
	 *
	 * @return void
	 * @throws \ReflectionException
	 * @see AttributeOptionsProvider::getAttributeOptionsFiles()
	 */
	public function testGetAttributeOptionsFilesReturnLoaded(): void {
		$files = AttributeOptionsProvider::getAttributeOptionsFiles(true);

		foreach ($files as $file) {
			$this->assertInstanceOf(AttributeOptionsCollectionInterface::class, $file);
		}
	}


	/**
	 * Test loading an AttributeOptions class by scope
	 *
	 * @return void
	 * @throws \ReflectionException
	 * @see AttributeOptionsProvider::loadAttributeOptions()
	 */
	public function testLoadAttributeOptions(): void {
		$attributeOptions = AttributeOptionsProvider::loadAttributeOptions('Empty');

		$this->assertInstanceOf(AttributeOptionsCollectionInterface::class, $attributeOptions);

		$attributeOptions = AttributeOptionsProvider::loadAttributeOptions('Abstract');

		$this->assertNull($attributeOptions);
	}


	/**
	 * Test getAttributeOptionsFile method
	 *
	 * @return void
	 * @throws \ReflectionException
	 * @see AttributeOptionsProvider::getAttributeOptionsFile()
	 */
	public function testGetAttributeOptionsFile(): void {
		$file = AttributeOptionsProvider::getAttributeOptionsFile('Empty');

		$this->assertEquals('\Customer\Attribute\AttributeOptions\EmptyAttributeOptions', $file);

		$file = AttributeOptionsProvider::getAttributeOptionsFile('Abstract');

		$this->assertNull($file);

		$file = AttributeOptionsProvider::getAttributeOptionsFile('Contents', true);

		$this->assertInstanceOf(AttributeOptionsCollectionInterface::class, $file);
	}


	/**
	 * Test the sanitizeScope method
	 *
	 * @return void
	 * @see AttributeOptionsProvider::sanitizeScope()
	 */
	public function testSanitizeScope(): void {
		$scope = AttributeOptionsProvider::sanitizeScope('Empty');

		$this->assertEquals('Empty', $scope);

		$scope = AttributeOptionsProvider::sanitizeScope('_abstract');

		$this->assertEquals('Abstracts', $scope);

		$scope = AttributeOptionsProvider::sanitizeScope('content');

		$this->assertEquals('Contents', $scope);

		$scope = AttributeOptionsProvider::sanitizeScope('new_scope');

		$this->assertEquals('NewScopes', $scope);
	}


	/**
	 * Test the sanitizeIdentifier method
	 *
	 * @return void
	 * @see AttributeOptionsProvider::getAttributeOptions()
	 */
	public function testSanitizeIdentifier(): void {
		$identifier = AttributeOptionsProvider::sanitizeIdentifier('Empty');

		$this->assertEquals('empty', $identifier);

		$identifier = AttributeOptionsProvider::sanitizeIdentifier('_abstract');

		$this->assertEquals('abstract', $identifier);

		$identifier = AttributeOptionsProvider::sanitizeIdentifier('content');

		$this->assertEquals('content', $identifier);

		$identifier = AttributeOptionsProvider::sanitizeIdentifier('new_scope');

		$this->assertEquals('newScope', $identifier);
	}
}
