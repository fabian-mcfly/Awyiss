<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Authorization\Policy\Backend;


use Awyiss\Authorization\PermissionOption\SimplePermissionOption;
use Awyiss\Authorization\Policy\Backend\NewslettersPolicy;
use Awyiss\Test\TestSuite\TestCase;


/**
 * NewslettersPolicy Test Case
 *
 * @see \Awyiss\Authorization\Policy\Backend\NewslettersPolicy
 */
class NewslettersPolicyTest extends TestCase {
	/**
	 * @return void
	 */
	public function testGetScope(): void {
		$this->assertSame('Newsletters', NewslettersPolicy::getScope());
	}


	/**
	 * @return void
	 * @throws \Exception
	 */
	public function testGetPermissionOptions(): void {
		$permissionOptions = NewslettersPolicy::getPermissionOptions();

		$this->assertCount(6, $permissionOptions);
		$this->assertInstanceOf(SimplePermissionOption::class, $permissionOptions->get('read'));
		$this->assertInstanceOf(SimplePermissionOption::class, $permissionOptions->get('create'));
		$this->assertInstanceOf(SimplePermissionOption::class, $permissionOptions->get('update'));
		$this->assertInstanceOf(SimplePermissionOption::class, $permissionOptions->get('delete'));
		$this->assertInstanceOf(SimplePermissionOption::class, $permissionOptions->get('configure'));
		$this->assertInstanceOf(SimplePermissionOption::class, $permissionOptions->get('newsletterContents'));
	}


	/**
	 * @return void
	 * @throws \Exception
	 */
	public function testGetPermissionOption(): void {
		$permissionOption = NewslettersPolicy::getPermissionOption('newsletter_contents');

		$this->assertNotNull($permissionOption);
		$this->assertSame('newsletterContents', $permissionOption->getConfig('identifier'));
		$this->assertInstanceOf(SimplePermissionOption::class, $permissionOption);
	}
}
