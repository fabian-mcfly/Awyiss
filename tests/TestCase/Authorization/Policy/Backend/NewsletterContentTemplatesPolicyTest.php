<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Authorization\Policy\Backend;


use Awyiss\Authorization\PermissionOption\SimplePermissionOption;
use Awyiss\Authorization\Policy\Backend\NewsletterContentTemplatesPolicy;
use Awyiss\Test\TestSuite\TestCase;


/**
 * NewsletterContentTemplatesPolicy Test Case
 *
 * @see \Awyiss\Authorization\Policy\Backend\NewsletterContentTemplatesPolicy
 */
class NewsletterContentTemplatesPolicyTest extends TestCase {
	/**
	 * @return void
	 */
	public function testGetScope(): void {
		$this->assertSame('NewsletterContentTemplates', NewsletterContentTemplatesPolicy::getScope());
	}


	/**
	 * @return void
	 * @throws \Exception
	 */
	public function testGetPermissionOptions(): void {
		$permissionOptions = NewsletterContentTemplatesPolicy::getPermissionOptions();

		$this->assertCount(5, $permissionOptions);
		$this->assertInstanceOf(SimplePermissionOption::class, $permissionOptions->get('read'));
		$this->assertInstanceOf(SimplePermissionOption::class, $permissionOptions->get('create'));
		$this->assertInstanceOf(SimplePermissionOption::class, $permissionOptions->get('update'));
		$this->assertInstanceOf(SimplePermissionOption::class, $permissionOptions->get('delete'));
		$this->assertInstanceOf(SimplePermissionOption::class, $permissionOptions->get('configure'));
	}


	/**
	 * @return void
	 * @throws \Exception
	 */
	public function testGetPermissionOption(): void {
		$permissionOption = NewsletterContentTemplatesPolicy::getPermissionOption('configure');

		$this->assertNotNull($permissionOption);
		$this->assertSame('configure', $permissionOption->getConfig('identifier'));
		$this->assertInstanceOf(SimplePermissionOption::class, $permissionOption);
	}
}
