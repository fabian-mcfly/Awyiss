<?php declare(strict_types=1);


namespace Awyiss\Test\TestSuite\Mailer;


use Cake\Mailer\Message;
use Cake\Mailer\Transport\SmtpTransport;
use Throwable;


/**
 * SMTP transport for tests, which simulates the connection handling of `\Cake\Mailer\Transport\SmtpTransport` without a server.
 */
class TestSmtpTransport extends SmtpTransport {
	/**
	 * Number of opened connections
	 *
	 * @var int
	 */
	public int $connectCount = 0;
	/**
	 * Number of closed connections
	 *
	 * @var int
	 */
	public int $disconnectCount = 0;
	/**
	 * Exception to throw on the next send
	 *
	 * @var \Throwable|null
	 */
	public ?Throwable $failWith = null;
	/**
	 * Sent messages
	 *
	 * @var array<\Cake\Mailer\Message>
	 */
	public array $messages = [];
	/**
	 * Whether a simulated connection is open
	 *
	 * @var bool
	 */
	protected bool $isConnected = false;


	/**
	 * Simulates the connection handling of the SMTP transport: it opens a connection if none is open
	 * and closes it after sending, unless `keepAlive` is set.
	 *
	 * @inheritDoc
	 */
	public function send(Message $message): array {
		if (!$this->isConnected) {
			$this->isConnected = true;
			$this->connectCount++;
		}

		if ($this->failWith) {
			$exception = $this->failWith;
			$this->failWith = null;

			throw $exception;
		}

		$this->messages[] = $message;

		if (!$this->_config['keepAlive']) {
			$this->disconnect();
		}

		return ['headers' => '', 'message' => ''];
	}


	/**
	 * @inheritDoc
	 */
	public function connected(): bool {
		return $this->isConnected;
	}


	/**
	 * @inheritDoc
	 */
	public function disconnect(): void {
		if (!$this->isConnected) {
			return;
		}

		$this->isConnected = false;
		$this->disconnectCount++;
	}
}
