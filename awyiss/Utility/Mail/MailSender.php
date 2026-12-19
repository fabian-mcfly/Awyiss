<?php declare(strict_types=1);


namespace Awyiss\Utility\Mail;


use Awyiss\Core\App;
use Awyiss\Utility\Mail\Exception\MailDeliveryException;
use Cake\Core\Configure;
use Cake\Mailer\AbstractTransport;
use Cake\Mailer\Mailer;
use Cake\Mailer\Transport\SmtpTransport;
use Cake\Mailer\TransportFactory;
use Cake\Network\Exception\SocketException;
use Cake\Utility\Text;
use Throwable;


/**
 * MailSender class
 * Handles sending mail by loading mail elements from the frontend view and rendering them with provided data and mail settings.
 * Unlike FormSender, this class does not require forms or mail templates from the database. Instead, it loads mail elements as Twig
 * templates or sends finished contents without a template.
 *
 * The email configuration profile (`Email`) passed to the constructor provides the transport and the default values of the mail.
 * If the profile sets `from`, this sender is used as it is. Otherwise, the mail is sent from `noreply@<domain>` and a different sender
 * address becomes the reply-to address.
 */
class MailSender {
	/**
	 * BCC recipients
	 *
	 * @var array
	 */
	protected array $bcc = [];
	/**
	 * CC recipients
	 *
	 * @var array
	 */
	protected array $cc = [];
	/**
	 * Finished contents per mail format ('html' or 'text'), which are sent without a template
	 *
	 * @var array<string, string>
	 */
	protected array $contents = [];
	/**
	 * The data to pass to the mail element
	 *
	 * @var array
	 */
	protected array $data = [];
	/**
	 * Additional headers of the mail
	 *
	 * @var array<string, string>
	 */
	protected array $headers = [];
	/**
	 * Whether an SMTP connection stays open after sending
	 *
	 * @var bool
	 */
	protected bool $keepAlive = false;
	/**
	 * The mail layout (without path, e.g. 'default')
	 *
	 * @var string
	 */
	protected string $layoutName = 'default';
	/**
	 * The mail format ('html', 'text' or 'both')
	 *
	 * @var string
	 */
	protected string $mailFormat = 'both';
	/**
	 * The email configuration profile
	 *
	 * @var string
	 */
	protected string $mailerProfile;
	/**
	 * The Message-ID to use for the next mail. If null, a new one is generated.
	 *
	 * @var string|null
	 */
	protected ?string $messageId = null;
	/**
	 * The recipient mail address
	 *
	 * @var string
	 */
	protected string $recipientEmail = '';
	/**
	 * The recipient name
	 *
	 * @var string|null
	 */
	protected ?string $recipientName = null;
	/**
	 * The real safe sender (from site's domain)
	 *
	 * @var string|null
	 */
	protected ?string $safeRealSender = null;
	/**
	 * The sender mail address (can be a user-provided address)
	 *
	 * @var string
	 */
	protected string $senderEmail = '';
	/**
	 * The sender name
	 *
	 * @var string|null
	 */
	protected ?string $senderName = null;
	/**
	 * The Message-ID of the last sent mail
	 *
	 * @var string|null
	 */
	protected ?string $sentMessageId = null;
	/**
	 * The mail subject
	 *
	 * @var string
	 */
	protected string $subject = '';
	/**
	 * The mail element name (without path, e.g. 'password-reset')
	 *
	 * @var string|null
	 */
	protected ?string $template = null;
	/**
	 * The mail element path (e.g. 'Users' . DS . 'Emails')
	 *
	 * @var string|null
	 */
	protected ?string $templatePath = null;
	/**
	 * The transport profile to use for sending the mail.
	 * If null, the transport of the email configuration profile is used.
	 *
	 * @var string|null
	 */
	protected ?string $transportProfile = null;


	/**
	 * Constructor
	 *
	 * @param string $mailerProfile Email configuration profile name
	 */
	public function __construct(string $mailerProfile = 'default') {
		$this->mailerProfile = $mailerProfile;

		$mailer = $this->createMailer();

		$domain = $mailer->getDomain();
		if (substr_count($domain, '.') > 1) {
			$domainParts = explode('.', $domain);
			$domain = implode('.', array_slice($domainParts, -2));
		}

		$this->safeRealSender = 'noreply@' . $domain;
	}


	/**
	 * Set the sender email address
	 *
	 * @param string $email Sender mail address
	 * @return $this
	 */
	public function setSenderEmail(string $email): self {
		$this->senderEmail = $email;

		return $this;
	}


	/**
	 * Set the sender name
	 *
	 * @param string|null $name Sender name
	 * @return $this
	 */
	public function setSenderName(?string $name): self {
		$this->senderName = $name;

		return $this;
	}


	/**
	 * Set the recipient email address
	 *
	 * @param string $email Recipient mail address
	 * @return $this
	 */
	public function setRecipientEmail(string $email): self {
		$this->recipientEmail = $email;

		return $this;
	}


	/**
	 * Set the recipient name
	 *
	 * @param string|null $name Recipient name
	 * @return $this
	 */
	public function setRecipientName(?string $name): self {
		$this->recipientName = $name;

		return $this;
	}


	/**
	 * Set the mail subject
	 *
	 * @param string $subject Mail subject
	 * @return $this
	 */
	public function setSubject(string $subject): self {
		$this->subject = $subject;

		return $this;
	}


	/**
	 * Set the transport profile, which replaces the transport of the email configuration profile
	 *
	 * @param string $profile Transport profile name
	 * @return $this
	 */
	public function setTransportProfile(string $profile): self {
		$this->transportProfile = $profile;

		return $this;
	}


	/**
	 * Set the mail layout
	 *
	 * @param string $layout Layout name (e.g. 'default')
	 * @return $this
	 */
	public function setLayout(string $layout): self {
		$this->layoutName = $layout;

		return $this;
	}


	/**
	 * Set the mail format.
	 * Finished contents set with `setHtmlContent()` or `setTextContent()` define the format themselves.
	 *
	 * @param string $format Format: 'both', 'html', or 'text'
	 * @return $this
	 */
	public function setFormat(string $format): self {
		$this->mailFormat = $format;

		return $this;
	}


	/**
	 * Set the data to pass to the mail element
	 *
	 * @param array $data The data array
	 * @return $this
	 */
	public function setData(array $data): self {
		$this->data = $data;

		return $this;
	}


	/**
	 * Add a CC recipient
	 *
	 * @param string $email Mail address
	 * @param string|null $name Recipient name
	 * @return $this
	 */
	public function addCc(string $email, ?string $name = null): self {
		$this->cc[] = ['email' => $email, 'name' => $name];

		return $this;
	}


	/**
	 * Add a BCC recipient
	 *
	 * @param string $email Mail address
	 * @param string|null $name Recipient name
	 * @return $this
	 */
	public function addBcc(string $email, ?string $name = null): self {
		$this->bcc[] = ['email' => $email, 'name' => $name];

		return $this;
	}


	/**
	 * Set finished HTML, which is sent without a template.
	 * Null removes the HTML content.
	 *
	 * @param string|null $html
	 * @return $this
	 */
	public function setHtmlContent(?string $html): self {
		return $this->setContent('html', $html);
	}


	/**
	 * Set finished text, which is sent without a template.
	 * Null removes the text content.
	 *
	 * @param string|null $text
	 * @return $this
	 */
	public function setTextContent(?string $text): self {
		return $this->setContent('text', $text);
	}


	/**
	 * Add headers to the mail, e.g. `List-Unsubscribe`.
	 * Headers with the same name replace the previous value.
	 *
	 * @param array<string, string> $headers
	 * @return $this
	 */
	public function addHeaders(array $headers): self {
		$this->headers = $headers + $this->headers;

		return $this;
	}


	/**
	 * Returns the Message-ID of the last sent mail.
	 * Returns null before the first successful send or if the email configuration profile disables the Message-ID.
	 *
	 * @return string|null
	 */
	public function getMessageId(): ?string {
		return $this->sentMessageId;
	}


	/**
	 * Set the Message-ID of the next mail, e.g. `<uuid@example.com>`.
	 * Null generates a new Message-ID for each mail.
	 *
	 * @param string|null $messageId
	 * @return $this
	 */
	public function setMessageId(?string $messageId): self {
		$this->messageId = $messageId;

		return $this;
	}


	/**
	 * Set whether an SMTP connection stays open after sending, so the next mails use the same connection.
	 * Call `disconnect()` after the last mail. After a failed mail, the connection is always closed.
	 *
	 * @param bool $keepAlive
	 * @return $this
	 */
	public function setKeepAlive(bool $keepAlive): self {
		$this->keepAlive = $keepAlive;

		return $this;
	}


	/**
	 * Closes an open SMTP connection of the transport
	 *
	 * @return void
	 */
	public function disconnect(): void {
		$this->disconnectTransport($this->getTransport());
	}


	/**
	 * Send the mail
	 *
	 * @return bool
	 * @throws \Awyiss\Utility\Mail\Exception\MailDeliveryException If the transport fails to deliver the mail.
	 */
	public function send(): bool {
		$this->sentMessageId = null;

		$mailer = $this->createMailer();
		$message = $mailer->getMessage();

		$transport = $this->getTransport();
		$mailer->setTransport($transport);

		$senderName = $this->senderName ?: Configure::read('Awyiss.System.Frontend.meta.titleAppendix');

		// A sender from the email configuration profile is used as it is, because the profile belongs to the site
		$profileFrom = $message->getFrom();
		if ($profileFrom) {
			$fromEmail = (string)array_key_first($profileFrom);
			// Without a name in the profile, CakePHP uses the address as the name
			$fromName = $profileFrom[ $fromEmail ] !== $fromEmail ? $profileFrom[ $fromEmail ] : $senderName;
		}
		else {
			$fromEmail = $this->safeRealSender;
			$fromName = $senderName;
		}

		$mailer
			->setFrom($fromEmail, $fromName)
			->setSubject($this->subject)
			->setTo($this->recipientEmail, $this->recipientName)
		;

		// A different sender address must not be the sender, because the mail would fail SPF and DMARC checks
		if (!empty($this->senderEmail) && $this->senderEmail !== $fromEmail) {
			$mailer->setReplyTo($this->senderEmail, $senderName);
		}

		foreach ($this->cc as $cc) {
			$mailer->addCc($cc['email'], $cc['name']);
		}

		foreach ($this->bcc as $bcc) {
			$mailer->addBcc($bcc['email'], $bcc['name']);
		}

		if ($this->headers) {
			$message->addHeaders($this->headers);
		}

		// The Message-ID is generated here, because CakePHP generates it only while it builds the headers and does not return it
		$messageId = null;
		if ($message->getMessageId() !== false) {
			$messageId = $this->messageId ?? '<' . str_replace('-', '', Text::uuid()) . '@' . $message->getDomain() . '>';
			$message->setMessageId($messageId);
		}

		$renderer = new MailRenderer();
		$mailer->setRenderer($renderer);

		if ($this->contents) {
			$renderer->setContents($this->contents);
			$mailer->setEmailFormat(count($this->contents) > 1 ? 'both' : (string)array_key_first($this->contents));
		}
		else {
			$mailer
				->viewBuilder()
				->setTemplate($this->template)
				->setTemplatePath($this->templatePath)
				->setLayout('email/' . $this->layoutName)
				->setVars($this->data)
			;

			if ($this->mailFormat !== 'both') {
				$mailer->setEmailFormat($this->mailFormat);
			}
		}

		$originalKeepAlive = null;
		if ($this->keepAlive && $transport instanceof SmtpTransport) {
			$originalKeepAlive = $transport->getConfig('keepAlive');
			$transport->setConfig('keepAlive', true);
		}

		try {
			$sendData = $mailer->deliver();
		}
		catch (SocketException $exception) {
			$this->disconnectTransport($transport);

			throw MailDeliveryException::fromException($exception);
		}
		catch (Throwable $exception) {
			$this->disconnectTransport($transport);

			throw $exception;
		}
		finally {
			// The transport instance is shared, so other senders must not inherit the setting
			if ($originalKeepAlive !== null) {
				$transport->setConfig('keepAlive', $originalKeepAlive);
			}
		}

		$this->sentMessageId = $messageId;

		return !!$sendData;
	}


	/**
	 * @param string $elementName
	 * @return $this
	 */
	public function setTemplate(string $elementName): static {
		$this->template = $elementName;

		return $this;
	}


	/**
	 * @param string $path
	 * @param string $prefix
	 * @return $this
	 */
	public function setTemplatePath(
		string $path,
		string $prefix = 'Frontend' . DIRECTORY_SEPARATOR . 'email' . DIRECTORY_SEPARATOR
	): static {
		$this->templatePath = $prefix . $path;

		return $this;
	}


	/**
	 * Creates a mailer with the email configuration profile
	 *
	 * @return \Cake\Mailer\Mailer
	 */
	protected function createMailer(): Mailer {
		/** @var class-string<\Cake\Mailer\Mailer> $className */
		$className = App::className('Mailer', 'Mailer');

		return new $className($this->mailerProfile);
	}


	/**
	 * Returns the transport: the transport profile set with `setTransportProfile()`,
	 * otherwise the transport of the email configuration profile or the `default` transport profile.
	 *
	 * @return \Cake\Mailer\AbstractTransport
	 */
	protected function getTransport(): AbstractTransport {
		/** @var class-string<\Cake\Mailer\Mailer> $className */
		$className = App::className('Mailer', 'Mailer');

		$transport = $this->transportProfile ?? $className::getConfig($this->mailerProfile)['transport'] ?? 'default';

		if ($transport instanceof AbstractTransport) {
			return $transport;
		}

		// The factory returns the same instance for each call, which allows reusing an open SMTP connection
		return TransportFactory::get($transport);
	}


	/**
	 * Closes an open SMTP connection of the given transport
	 *
	 * @param \Cake\Mailer\AbstractTransport $transport
	 * @return void
	 */
	protected function disconnectTransport(AbstractTransport $transport): void {
		if (!$transport instanceof SmtpTransport) {
			return;
		}

		try {
			$transport->disconnect();
		}
		catch (Throwable) {
			// A broken connection can fail to send QUIT, but it cannot be used for the next mail anyway
		}
	}


	/**
	 * Sets or removes the finished content of a mail format
	 *
	 * @param string $type Type 'html' or 'text'
	 * @param string|null $content
	 * @return $this
	 */
	protected function setContent(string $type, ?string $content): self {
		if ($content === null) {
			unset($this->contents[ $type ]);
		}
		else {
			$this->contents[ $type ] = $content;
		}

		return $this;
	}
}
