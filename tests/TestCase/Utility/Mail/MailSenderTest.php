<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Utility\Mail;


use Awyiss\Awyiss;
use Awyiss\Routing\Router;
use Awyiss\Test\TestSuite\Mailer\TestSmtpTransport;
use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Utility\Mail\Exception\MailDeliveryException;
use Awyiss\Utility\Mail\MailSender;
use Cake\Core\Configure;
use Cake\Http\ServerRequest;
use Cake\Mailer\Mailer;
use Cake\Mailer\Message;
use Cake\Mailer\TransportFactory;
use Cake\Network\Exception\SocketException;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\TestEmailTransport;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;


/**
 * Test case for MailSender
 *
 * @see \Awyiss\Utility\Mail\MailSender
 */
class MailSenderTest extends TestCase {
	use EmailTrait;


	/**
	 * @inheritDoc
	 */
	public function setUp(): void {
		parent::setUp();

		$request = new ServerRequest([
			'url' => '/',
			'params' => [
				'lang' => 'de',
				'slug' => 'dummy',
				'_name' => Awyiss::REALM_FRONTEND,
				'prefix' => Awyiss::REALM_FRONTEND,
				'parts' => [],
				'pass' => [],
				'plugin' => null,
			],
		]);
		Router::setRequest($request);
	}


	/**
	 * @inheritDoc
	 */
	public function tearDown(): void {
		parent::tearDown();

		$this->cleanupEmailTrait();

		Mailer::drop('testProfile');
		TransportFactory::drop('testSmtp');
	}


	/**
	 * Test setter methods return instance for chaining
	 *
	 * @return void
	 */
	public function testSettersReturnInstanceForChaining(): void {
		$sender = new MailSender('default');

		$result = $sender
			->setSenderEmail('sender@example.com')
			->setSenderName('Sender Name')
			->setRecipientEmail('recipient@example.com')
			->setRecipientName('Recipient Name')
			->setSubject('Test Subject')
			->setTransportProfile('default')
			->setLayout('default')
			->setFormat('both')
			->setData(['key' => 'value'])
			->addCc('cc@example.com', 'CC Name')
			->addBcc('bcc@example.com', 'BCC Name')
			->setTemplate('test-template')
			->setTemplatePath('Test')
		;

		$this->assertInstanceOf(MailSender::class, $result);
	}


	/**
	 * Test send method sends email with basic configuration
	 *
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendBasicEmail(): void {
		$sender = new MailSender('default');

		$result = $sender
			->setSenderEmail('sender@example.com')
			->setSenderName('Sender Name')
			->setRecipientEmail('recipient@example.com')
			->setRecipientName('Recipient Name')
			->setSubject('Test Subject')
			->setTemplate('dummy')
			->setTemplatePath('')
			->setData(['content' => 'Test content'])
			->send()
		;

		$this->assertTrue($result);
		$this->assertMailSentTo('recipient@example.com');
		$this->assertMailSubjectContains('Test Subject');
		$this->assertMailContains('Test content');
	}


	/**
	 * Test send method sends email with CC recipients
	 *
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendEmailWithCc(): void {
		$sender = new MailSender('default');

		$result = $sender
			->setSenderEmail('sender@example.com')
			->setSenderName('Sender Name')
			->setRecipientEmail('recipient@example.com')
			->setRecipientName('Recipient Name')
			->setSubject('Test Subject')
			->setTemplate('dummy')
			->setTemplatePath('')
			->setData(['content' => 'Test content'])
			->addCc('cc1@example.com', 'CC1 Name')
			->addCc('cc2@example.com', 'CC2 Name')
			->send()
		;

		$this->assertTrue($result);
		$this->assertMailSentTo('recipient@example.com');
		$this->assertMailSentWith('cc1@example.com', 'cc');
		$this->assertMailSentWith('cc2@example.com', 'cc');
	}


	/**
	 * Test send method sends email with BCC recipients
	 *
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendEmailWithBcc(): void {
		$sender = new MailSender('default');

		$result = $sender
			->setSenderEmail('sender@example.com')
			->setSenderName('Sender Name')
			->setRecipientEmail('recipient@example.com')
			->setRecipientName('Recipient Name')
			->setSubject('Test Subject')
			->setTemplate('dummy')
			->setTemplatePath('')
			->setData(['content' => 'Test content'])
			->addBcc('bcc1@example.com', 'BCC1 Name')
			->addBcc('bcc2@example.com')
			->send()
		;

		$this->assertTrue($result);
		$this->assertMailSentTo('recipient@example.com');
		$this->assertMailSentWith('bcc1@example.com', 'bcc');
		$this->assertMailSentWith('bcc2@example.com', 'bcc');
	}


	/**
	 * Test send method uses safe sender and reply-to when sender email is external
	 *
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendEmailWithSafeSenderAndReplyTo(): void {
		Configure::write('Awyiss.System.Frontend.meta.titleAppendix', 'Test Site');

		$sender = new MailSender('default');

		$result = $sender
			->setSenderEmail('user@external.com')
			->setSenderName('External User')
			->setRecipientEmail('recipient@example.com')
			->setRecipientName('Recipient Name')
			->setSubject('Test Subject')
			->setTemplate('dummy')
			->setTemplatePath('')
			->setData(['content' => 'Test content'])
			->send()
		;

		$this->assertTrue($result);
		$this->assertMailSentTo('recipient@example.com');
		$this->assertMailSentWith('user@external.com', 'replyTo');
	}


	/**
	 * Test send method uses default sender when no sender email provided
	 *
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendEmailWithoutSenderEmail(): void {
		Configure::write('Awyiss.System.Frontend.meta.titleAppendix', 'Test Site');

		$sender = new MailSender('default');

		$result = $sender
			->setRecipientEmail('recipient@example.com')
			->setRecipientName('Recipient Name')
			->setSubject('Test Subject')
			->setTemplate('dummy')
			->setTemplatePath('')
			->setData(['content' => 'Test content'])
			->send()
		;

		$this->assertTrue($result);
		$this->assertMailSentTo('recipient@example.com');
		$this->assertMailSubjectContains('Test Subject');
	}


	/**
	 * Test send method with HTML format only
	 *
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendEmailWithHtmlFormat(): void {
		$sender = new MailSender('default');

		$result = $sender
			->setSenderEmail('sender@example.com')
			->setRecipientEmail('recipient@example.com')
			->setSubject('Test Subject')
			->setTemplate('dummy')
			->setTemplatePath('')
			->setFormat('html')
			->setData(['content' => 'Test content'])
			->send()
		;

		$this->assertTrue($result);
		$this->assertMailSentTo('recipient@example.com');
		$this->assertMailContains('Test content');
	}


	/**
	 * Test send method with text format only
	 *
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendEmailWithTextFormat(): void {
		$sender = new MailSender('default');

		$result = $sender
			->setSenderEmail('sender@example.com')
			->setRecipientEmail('recipient@example.com')
			->setSubject('Test Subject')
			->setTemplate('dummy')
			->setTemplatePath('')
			->setFormat('text')
			->setData(['content' => 'Test content'])
			->send()
		;

		$this->assertTrue($result);
		$this->assertMailSentTo('recipient@example.com');
		$this->assertMailContains('Test content');
	}


	/**
	 * Test send method with both format (default)
	 *
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendEmailWithBothFormat(): void {
		$sender = new MailSender('default');

		$result = $sender
			->setSenderEmail('sender@example.com')
			->setRecipientEmail('recipient@example.com')
			->setSubject('Test Subject')
			->setTemplate('dummy')
			->setTemplatePath('')
			->setFormat('both')
			->setData(['content' => 'Test content'])
			->send()
		;

		$this->assertTrue($result);
		$this->assertMailSentTo('recipient@example.com');
		$this->assertMailContains('Test content');
	}


	/**
	 * Test send method with custom layout
	 *
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendEmailWithCustomLayout(): void {
		$sender = new MailSender('default');

		$result = $sender
			->setSenderEmail('sender@example.com')
			->setRecipientEmail('recipient@example.com')
			->setSubject('Test Subject')
			->setTemplate('dummy')
			->setTemplatePath('')
			->setLayout('default')
			->setData(['content' => 'Test content'])
			->send()
		;

		$this->assertTrue($result);
		$this->assertMailSentTo('recipient@example.com');
	}


	/**
	 * Test send method with custom template path
	 *
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendEmailWithCustomTemplatePath(): void {
		$sender = new MailSender('default');

		$result = $sender
			->setSenderEmail('sender@example.com')
			->setRecipientEmail('recipient@example.com')
			->setSubject('Test Subject')
			->setTemplate('dummy')
			->setTemplatePath(
				'CustomPath' . DIRECTORY_SEPARATOR,
				'Frontend' . DIRECTORY_SEPARATOR . 'email' . DIRECTORY_SEPARATOR
			)
			->setData(['content' => 'Test content'])
			->send()
		;

		$this->assertTrue($result);
		$this->assertMailSentTo('recipient@example.com');
	}


	/**
	 * Test send method with empty sender name uses default from config
	 *
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendEmailWithoutSenderNameUsesConfigDefault(): void {
		Configure::write('Awyiss.System.Frontend.meta.titleAppendix', 'Test Site');

		$sender = new MailSender('default');

		$result = $sender
			->setSenderEmail('sender@example.com')
			->setRecipientEmail('recipient@example.com')
			->setSubject('Test Subject')
			->setTemplate('dummy')
			->setTemplatePath('')
			->setData(['content' => 'Test content'])
			->send()
		;

		$this->assertTrue($result);
		$this->assertMailSentTo('recipient@example.com');
		$this->assertMailSentFrom([
			'noreply@localhost' => 'Test Site',
		]);
	}


	/**
	 * Test send method passes data to template
	 *
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendEmailPassesDataToTemplate(): void {
		$sender = new MailSender('default');

		$testData = [
			'content' => 'Custom test content',
			'userName' => 'John Doe',
			'message' => 'Test message',
			'items' => ['item1', 'item2', 'item3'],
		];

		$result = $sender
			->setSenderEmail('sender@example.com')
			->setRecipientEmail('recipient@example.com')
			->setSubject('Test Subject')
			->setTemplate('dummy')
			->setTemplatePath('')
			->setData($testData)
			->send()
		;

		$this->assertTrue($result);
		$this->assertMailContains('Custom test content');
		$this->assertMailContains('John Doe');
		$this->assertMailContains('Test message');
		$this->assertMailContains('item1');
		$this->assertMailContains('item2');
		$this->assertMailContains('item3');
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::getMessageId()
	 */
	public function testGetMessageIdIsNullBeforeSending(): void {
		$this->assertNull($this->createSender()->getMessageId());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 * @see \Awyiss\Utility\Mail\MailSender::getMessageId()
	 */
	public function testSendGeneratesAndReturnsTheMessageId(): void {
		$sender = $this->createSender();

		$this->assertTrue($sender->send());

		$messageId = $sender->getMessageId();
		$this->assertMatchesRegularExpression('/^<[0-9a-f]{32}@[^>]+>$/', (string)$messageId);
		$this->assertSame($messageId, $this->getSentMessage()->getHeaders()['Message-ID']);

		// Each mail gets its own Message-ID
		$sender->send();
		$this->assertNotSame($messageId, $sender->getMessageId());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::setMessageId()
	 */
	public function testSendUsesTheGivenMessageId(): void {
		$sender = $this->createSender()->setMessageId('<newsletter-1-contact-2@example.com>');

		$sender->send();

		$this->assertSame('<newsletter-1-contact-2@example.com>', $sender->getMessageId());
		$this->assertSame('<newsletter-1-contact-2@example.com>', $this->getSentMessage()->getHeaders()['Message-ID']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::addHeaders()
	 */
	public function testSendAddsHeaders(): void {
		$this
			->createSender()
			->addHeaders([
				'List-Unsubscribe' => '<https://example.com/old>',
				'X-Campaign' => 'Test',
			])
			->addHeaders([
				'List-Unsubscribe' => '<https://example.com/unsubscribe>',
				'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
			])
			->send()
		;

		$headers = $this->getSentMessage()->getHeaders();
		$this->assertSame('<https://example.com/unsubscribe>', $headers['List-Unsubscribe']);
		$this->assertSame('List-Unsubscribe=One-Click', $headers['List-Unsubscribe-Post']);
		$this->assertSame('Test', $headers['X-Campaign']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::setHtmlContent()
	 * @see \Awyiss\Utility\Mail\MailSender::setTextContent()
	 * @see \Awyiss\Utility\Mail\MailRenderer::render()
	 */
	public function testSendWithHtmlAndTextContent(): void {
		$sender = new MailSender('default');

		$result = $sender
			->setRecipientEmail('recipient@example.com')
			->setSubject('Test Subject')
			->setHtmlContent('<p>Finished HTML</p>')
			->setTextContent('Finished text')
			->send()
		;

		$this->assertTrue($result);

		$message = $this->getSentMessage();
		$this->assertSame('both', $message->getEmailFormat());
		$this->assertStringContainsString('<p>Finished HTML</p>', $message->getBodyHtml());
		$this->assertStringContainsString('Finished text', $message->getBodyText());
		$this->assertStringNotContainsString('<p>', $message->getBodyText());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::setHtmlContent()
	 */
	public function testSendWithHtmlContentOnly(): void {
		$sender = new MailSender('default');

		$sender
			->setRecipientEmail('recipient@example.com')
			->setSubject('Test Subject')
			->setTextContent('Removed text')
			->setTextContent(null)
			->setHtmlContent('<p>Finished HTML</p>')
			->send()
		;

		$message = $this->getSentMessage();
		$this->assertSame('html', $message->getEmailFormat());
		$this->assertStringContainsString('<p>Finished HTML</p>', $message->getBodyHtml());
		$this->assertSame('', $message->getBodyText());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendUsesTheFromOfTheEmailProfile(): void {
		$this->setProfile(['from' => ['news@example.org' => 'Newsletter Team']]);

		$this->createSender('testProfile')->send();

		$this->assertMailSentFrom(['news@example.org' => 'Newsletter Team']);
		$this->assertSame([], $this->getSentMessage()->getReplyTo());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendUsesTheSenderNameIfTheEmailProfileHasNoName(): void {
		Configure::write('Awyiss.System.Frontend.meta.titleAppendix', 'Test Site');
		$this->setProfile(['from' => 'news@example.org']);

		$this->createSender('testProfile')->send();
		$this->assertMailSentFrom(['news@example.org' => 'Test Site']);

		$this->cleanupEmailTrait();

		$this->createSender('testProfile')->setSenderName('Sender Name')->send();
		$this->assertMailSentFrom(['news@example.org' => 'Sender Name']);
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendUsesADifferentSenderEmailAsReplyToWithTheFromOfTheEmailProfile(): void {
		$this->setProfile(['from' => ['news@example.org' => 'Newsletter Team']]);

		$this
			->createSender('testProfile')
			->setSenderEmail('user@external.com')
			->setSenderName('External User')
			->send()
		;

		$this->assertMailSentFrom(['news@example.org' => 'Newsletter Team']);
		$this->assertSame(['user@external.com' => 'External User'], $this->getSentMessage()->getReplyTo());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendKeepsTheReplyToOfTheEmailProfile(): void {
		$this->setProfile([
			'from' => ['news@example.org' => 'Newsletter Team'],
			'replyTo' => ['office@example.org' => 'Office'],
		]);

		$this->createSender('testProfile')->setSenderEmail('news@example.org')->send();

		$this->assertMailSentFrom(['news@example.org' => 'Newsletter Team']);
		$this->assertSame(['office@example.org' => 'Office'], $this->getSentMessage()->getReplyTo());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendWithoutFromInTheEmailProfileUsesTheSafeSender(): void {
		Configure::write('Awyiss.System.Frontend.meta.titleAppendix', 'Test Site');
		$this->setProfile([]);

		$this->createSender('testProfile')->setSenderEmail('user@external.com')->send();

		$this->assertMailSentFrom(['noreply@localhost' => 'Test Site']);
		$this->assertSame(['user@external.com' => 'Test Site'], $this->getSentMessage()->getReplyTo());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::getTransport()
	 */
	public function testSendUsesTheTransportOfTheEmailProfile(): void {
		$transport = $this->createSmtpTransport();
		$this->setProfile(['transport' => 'testSmtp']);

		$this->createSender('testProfile')->send();

		$this->assertCount(1, $transport->messages);
		$this->assertSame([], TestEmailTransport::getMessages());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::setTransportProfile()
	 */
	public function testSetTransportProfileReplacesTheTransportOfTheEmailProfile(): void {
		$transport = $this->createSmtpTransport();

		$this->createSender()->setTransportProfile('testSmtp')->send();

		$this->assertCount(1, $transport->messages);
		$this->assertSame([], TestEmailTransport::getMessages());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::setKeepAlive()
	 * @see \Awyiss\Utility\Mail\MailSender::disconnect()
	 */
	public function testSendWithKeepAliveUsesOneConnection(): void {
		$transport = $this->createSmtpTransport();

		$sender = $this->createSender()->setTransportProfile('testSmtp')->setKeepAlive(true);
		$sender->send();
		$sender->send();

		$this->assertCount(2, $transport->messages);
		$this->assertSame(1, $transport->connectCount);
		$this->assertTrue($transport->connected());
		// The shared transport instance keeps its own setting
		$this->assertFalse($transport->getConfig('keepAlive'));

		$sender->disconnect();

		$this->assertFalse($transport->connected());
		$this->assertSame(1, $transport->disconnectCount);
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendWithoutKeepAliveClosesTheConnection(): void {
		$transport = $this->createSmtpTransport();

		$sender = $this->createSender()->setTransportProfile('testSmtp');
		$sender->send();
		$sender->send();

		$this->assertSame(2, $transport->connectCount);
		$this->assertSame(2, $transport->disconnectCount);
		$this->assertFalse($transport->connected());
	}


	/**
	 * @param string $error
	 * @param int|null $expectedCode
	 * @param bool $expectedPermanent
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	#[DataProvider('provideSmtpErrors')]
	public function testSendClosesTheConnectionAndClassifiesSmtpErrors(string $error, ?int $expectedCode, bool $expectedPermanent): void {
		$transport = $this->createSmtpTransport();

		$sender = $this->createSender()->setTransportProfile('testSmtp')->setKeepAlive(true);
		$sender->send();
		$messageId = $sender->getMessageId();

		$transport->failWith = new SocketException($error);

		try {
			$sender->send();
			$this->fail('The failed mail must throw an exception.');
		}
		catch (MailDeliveryException $exception) {
			$this->assertSame($error, $exception->getMessage());
			$this->assertSame($expectedCode, $exception->getSmtpCode());
			$this->assertSame($expectedPermanent, $exception->isPermanent());
			$this->assertSame(!$expectedPermanent, $exception->isTemporary());
			$this->assertInstanceOf(SocketException::class, $exception->getPrevious());
		}

		$this->assertFalse($transport->connected());
		$this->assertNotNull($messageId);
		// A failed mail has no Message-ID
		$this->assertNull($sender->getMessageId());
	}


	/**
	 * @return array<string, array{string, int|null, bool}>
	 */
	public static function provideSmtpErrors(): array {
		return [
			'permanent' => ['SMTP Error: 550 5.1.1 User unknown', 550, true],
			'temporary' => ['SMTP Error: 451 4.7.1 Try again later', 451, false],
			'without reply code' => ['SMTP timeout.', null, false],
		];
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Mail\MailSender::send()
	 */
	public function testSendClosesTheConnectionAfterOtherExceptions(): void {
		$transport = $this->createSmtpTransport();

		$sender = $this->createSender()->setTransportProfile('testSmtp')->setKeepAlive(true);
		$sender->send();

		$transport->failWith = new RuntimeException('Something else failed');

		try {
			$sender->send();
			$this->fail('The failed mail must throw an exception.');
		}
		catch (RuntimeException $exception) {
			$this->assertNotInstanceOf(MailDeliveryException::class, $exception);
			$this->assertSame('Something else failed', $exception->getMessage());
		}

		$this->assertFalse($transport->connected());
	}


	/**
	 * Creates a sender with a recipient, a subject and the dummy template
	 *
	 * @param string $profile
	 * @return \Awyiss\Utility\Mail\MailSender
	 */
	protected function createSender(string $profile = 'default'): MailSender {
		$sender = new MailSender($profile);

		return $sender
			->setRecipientEmail('recipient@example.com')
			->setSubject('Test Subject')
			->setTemplate('dummy')
			->setTemplatePath('')
			->setData(['content' => 'Test content'])
		;
	}


	/**
	 * Sets the email configuration profile `testProfile`, which uses the `default` transport unless the config sets another one
	 *
	 * @param array $config
	 * @return void
	 */
	protected function setProfile(array $config): void {
		Mailer::drop('testProfile');
		Mailer::setConfig('testProfile', $config + ['transport' => 'default']);
	}


	/**
	 * Sets the transport profile `testSmtp` and returns its instance
	 *
	 * @return \Awyiss\Test\TestSuite\Mailer\TestSmtpTransport
	 */
	protected function createSmtpTransport(): TestSmtpTransport {
		TransportFactory::drop('testSmtp');
		TransportFactory::setConfig('testSmtp', ['className' => TestSmtpTransport::class]);

		/** @var \Awyiss\Test\TestSuite\Mailer\TestSmtpTransport */
		return TransportFactory::get('testSmtp');
	}


	/**
	 * Returns the last mail, that the test transport received
	 *
	 * @return \Cake\Mailer\Message
	 */
	protected function getSentMessage(): Message {
		$messages = TestEmailTransport::getMessages();
		$this->assertNotEmpty($messages);

		return end($messages);
	}
}
