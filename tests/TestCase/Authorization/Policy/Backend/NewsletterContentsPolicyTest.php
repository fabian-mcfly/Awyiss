<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Authorization\Policy\Backend;


use Awyiss\Authorization\PermissionOption\SimplePermissionOption;
use Awyiss\Authorization\Policy\Backend\NewsletterContentsPolicy;
use Awyiss\Test\TestSuite\TestCase;


/**
 * NewsletterContentsPolicy Test Case
 *
 * @see \Awyiss\Authorization\Policy\Backend\NewsletterContentsPolicy
 */
class NewsletterContentsPolicyTest extends TestCase {
	/**
	 * @return void
	 */
	public function testGetScope(): void {
		$this->assertSame('NewsletterContents', NewsletterContentsPolicy::getScope());
	}


	/**
	 * @return void
	 * @throws \Exception
	 */
	public function testGetPermissionOptions(): void {
		$permissionOptions = NewsletterContentsPolicy::getPermissionOptions();

		$this->assertCount(1, $permissionOptions);
		$this->assertInstanceOf(SimplePermissionOption::class, $permissionOptions->get('configure'));
	}


	/**
	 * @return void
	 * @throws \Exception
	 */
	public function testGetPermissionOption(): void {
		$permissionOption = NewsletterContentsPolicy::getPermissionOption('configure');

		$this->assertNotNull($permissionOption);
		$this->assertSame('configure', $permissionOption->getConfig('identifier'));
		$this->assertInstanceOf(SimplePermissionOption::class, $permissionOption);
	}
}
