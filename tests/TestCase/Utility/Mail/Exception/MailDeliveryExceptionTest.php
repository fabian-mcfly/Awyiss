<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Utility\Mail\Exception;


use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Utility\Mail\Exception\MailDeliveryException;
use Cake\Network\Exception\SocketException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Throwable;


/**
 * Test case for MailDeliveryException
 *
 * @see \Awyiss\Utility\Mail\Exception\MailDeliveryException
 */
class MailDeliveryExceptionTest extends TestCase {
	/**
	 * @param \Throwable $exception
	 * @param int|null $expectedCode
	 * @param bool $expectedPermanent
	 * @return void
	 * @see \Awyiss\Utility\Mail\Exception\MailDeliveryException::fromException()
	 * @see \Awyiss\Utility\Mail\Exception\MailDeliveryException::isPermanent()
	 * @see \Awyiss\Utility\Mail\Exception\MailDeliveryException::isTemporary()
	 */
	#[DataProvider('provideExceptions')]
	public function testFromException(Throwable $exception, ?int $expectedCode, bool $expectedPermanent): void {
		$result = MailDeliveryException::fromException($exception);

		$this->assertInstanceOf(SocketException::class, $result);
		$this->assertSame($exception->getMessage(), $result->getMessage());
		$this->assertSame($exception, $result->getPrevious());
		$this->assertSame($expectedCode, $result->getSmtpCode());
		$this->assertSame($expectedPermanent, $result->isPermanent());
		$this->assertSame(!$expectedPermanent, $result->isTemporary());
	}


	/**
	 * @return array<string, array{\Throwable, int|null, bool}>
	 */
	public static function provideExceptions(): array {
		return [
			'5xx is permanent' => [new SocketException('SMTP Error: 550 5.1.1 User unknown'), 550, true],
			'4xx is temporary' => [new SocketException('SMTP Error: 421 4.4.2 Connection timed out'), 421, false],
			'timeout is temporary' => [new SocketException('SMTP timeout.'), null, false],
			'refused connection is temporary' => [new SocketException('Unable to connect to SMTP server.'), null, false],
			'code of a previous exception' => [
				new SocketException(
					'SMTP server did not accept the password.',
					null,
					new SocketException('SMTP Error: 535 5.7.8 Authentication failed')
				),
				535,
				true,
			],
			'other exception' => [new RuntimeException('Something else failed'), null, false],
		];
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\Exception\MailDeliveryException::__construct()
	 */
	public function testConstructor(): void {
		$exception = new MailDeliveryException('Mailbox full', 452);

		$this->assertSame('Mailbox full', $exception->getMessage());
		$this->assertSame(452, $exception->getSmtpCode());
		$this->assertTrue($exception->isTemporary());
		$this->assertNull($exception->getPrevious());
	}
}
