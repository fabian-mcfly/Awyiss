<?php declare(strict_types=1);


namespace Awyiss\Utility\Mail\Exception;


use Cake\Network\Exception\SocketException;
use Throwable;


/**
 * Thrown when the transport fails to deliver a mail.
 *
 * It extends `\Cake\Network\Exception\SocketException`, so code that catches the exceptions of the SMTP transport also catches this one.
 * The SMTP reply code tells whether a retry makes sense: 4xx codes are temporary, 5xx codes are permanent.
 * Failures without a reply code, e.g. timeouts or a refused connection, count as temporary.
 */
class MailDeliveryException extends SocketException {
	/**
	 * The SMTP reply code, if the server sent one
	 *
	 * @var int|null
	 */
	protected ?int $smtpCode;


	/**
	 * Constructor
	 *
	 * @param string $message
	 * @param int|null $smtpCode
	 * @param \Throwable|null $previous
	 */
	public function __construct(string $message, ?int $smtpCode = null, ?Throwable $previous = null) {
		$this->smtpCode = $smtpCode;

		parent::__construct($message, null, $previous);
	}


	/**
	 * Creates the exception from any exception that the transport threw.
	 * The SMTP reply code is read from the message of the exception or of one of its previous exceptions,
	 * because the SMTP transport wraps some replies, e.g. a rejected password, into a more general exception.
	 *
	 * @param \Throwable $exception
	 * @return static
	 */
	public static function fromException(Throwable $exception): static {
		$smtpCode = null;

		for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
			if (preg_match('/SMTP Error: ([1-5]\d{2})\b/', $current->getMessage(), $matches)) {
				$smtpCode = (int)$matches[1];
				break;
			}
		}

		return new static($exception->getMessage(), $smtpCode, $exception);
	}


	/**
	 * Returns the SMTP reply code, if the server sent one
	 *
	 * @return int|null
	 */
	public function getSmtpCode(): ?int {
		return $this->smtpCode;
	}


	/**
	 * Returns whether the server rejected the mail permanently (5xx).
	 * Sending the same mail again gives the same result.
	 *
	 * @return bool
	 */
	public function isPermanent(): bool {
		return $this->smtpCode !== null && $this->smtpCode >= 500;
	}


	/**
	 * Returns whether the failure is temporary (4xx or no reply code).
	 * Sending the same mail again later can succeed.
	 *
	 * @return bool
	 */
	public function isTemporary(): bool {
		return !$this->isPermanent();
	}
}
