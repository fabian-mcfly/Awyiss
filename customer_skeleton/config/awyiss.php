<?php declare(strict_types=1);

/*
 * Local configuration file to provide any overrides to our awyiss.php configuration
 * Note: It is not recommended committing files with credentials into version control.
 */


use Awyiss\Utility\Design\ScssVariableType;
use Cake\Mailer\Transport\DebugTransport;
use Cake\Mailer\Transport\MailTransport;
use Cake\Mailer\Transport\SmtpTransport;
use Psr\Http\Message\ServerRequestInterface;


return [
	'App' => [
		// In production environments, this should be set to the full base URL of your application, e.g. https://www.example.com
		// 'fullBaseUrl' => env('APP_FULL_BASE_URL', 'https://www.yourdomain.invalid'),
	],
	'Csp' => [
		'connectSrc' => [
			'allow' => [
				'https://tiles.versatiles.org',
			],
		],
		'fontSrc' => [
			'allow' => [
				'https://fonts.gstatic.com',
			],
		],
		'frameSrc' => [
			'allow' => [
				'https://www.instagram.com',
				'https://player.vimeo.com',
				'https://www.youtube-nocookie.com',
			],
		],
		'scriptSrc' => [
			'allow' => [
				'https://www.instagram.com',
			],
		],
		'styleSrcElem' => [
			'allow' => [
				'https://fonts.googleapis.com',
			],
		],
	],

	'debug' => false,

	'Design' => [
		/**
		 * Allow SCSS compilation only for explicitly trusted local clients.
		 */
		'allowCompile' => static function (ServerRequestInterface $request): bool {
			$ip = $request->getServerParams()['REMOTE_ADDR'] ?? null;
			$allowedIps = ['127.0.0.1', '::1'];

			return is_string($ip) && in_array($ip, $allowedIps, true);
		},
		/**
		 * Blocklisted variables that should not be shown in the designer.
		 * If a variable name contains a regex pattern but the exact variable name
		 * is set in the variableMapping, the variable will still be shown.
		 */
		'blocklistedVariables' => ['includeColumnSystem', 'includeNewsletterColumnSystem'],
		'fontStacks' => [
			'sans-serif' => [
				'Arial, Helvetica, sans-serif',
				'Verdana, Geneva, sans-serif',
				'Trebuchet MS, Helvetica, sans-serif',
				'Gill Sans, Arial, sans-serif',
				'Calibri, Arial, sans-serif',
				'Tahoma, Geneva, sans-serif',
			],
			'serif' => [
				'Georgia, Times, Times New Roman, serif',
				'Palatino, Palatino Linotype, Georgia, serif',
				'Times New Roman, Times, Georgia, serif',
				'MS Serif, New York, serif',
				'Book Antiqua, Palatino, serif',
			],
			'monospace' => [
				'Courier, Courier New, monospace',
				'Lucida Console, Monaco, monospace',
				'Consolas, Courier New, monospace',
			],
			'display' => [
				'Impact, Charcoal, sans-serif',
				'Arial Black, Gadget, sans-serif',
				'Comic Sans MS, cursive, sans-serif',
			],
			'handwriting' => [
				'Comic Sans MS, cursive',
				'Lucida Handwriting, cursive',
				'Brush Script MT, cursive',
			],
		],
		'previewScssFiles' => defined('CUSTOM_DIR') ? [implode(DS, [ROOT, CUSTOM_DIR, 'assets', 'scss', 'full.scss'])] : null,
		'scssFiles' => defined('CUSTOM_DIR') ? [implode(DS, [ROOT, CUSTOM_DIR, 'assets', 'scss', 'helper', '_variables.scss'])] : null,
		'units' => [
			'px' => [
				'range' => [
					'min' => 0,
					'max' => 100,
				],
				'step' => 1,
			],
			'rem' => [
				'range' => [
					'min' => 0,
					'max' => 10,
				],
				'step' => .001,
			],
			'vw' => [
				'range' => [
					'min' => 0,
					'max' => 100,
				],
				'step' => .01,
			],
			'%' => [
				'range' => [
					'min' => 0,
					'max' => 100,
				],
				'step' => .01,
			],
		],
		'variableMapping' => [
			'fontName([A-Z]\w+)' => [
				'associatedVariables' => [
					'fontStackFallback$1',
					'fontStack$1',
					'fontWeight$1',
					'fontStyle$1',
					'fontSize$1',
					'lineHeight$1',
					'fontSizeClamp$1',
				],
				'category' => 'fonts',
				'type' => ScssVariableType::FontName,
			],
			'fontStackFallback([A-Z]\w+)' => [
				'category' => 'fonts',
				'type' => ScssVariableType::FontStack,
			],
			'fontSize(?!Clamp)([A-Z]\w+)' => [
				'category' => 'fonts',
				'inputType' => 'range',
				'type' => ScssVariableType::Number,
				'units' => [
					'rem' => [
						'range' => [
							'max' => 20,
						],
					],
					'em' => [
						'range' => [
							'min' => 0,
							'max' => 20,
						],
						'step' => .001,
					],
				],
			],
			'fontStyle([A-Z]\w+)' => [
				'category' => 'fonts',
				'options' => [
					'normal',
					'italic',
				],
				'type' => ScssVariableType::String,
			],
			'fontWeight([A-Z]\w+)' => [
				'category' => 'fonts',
				'type' => ScssVariableType::FontWeight,
			],
			'lineHeight([A-Z]\w+)' => [
				'category' => 'fonts',
				'inputType' => 'range',
				'type' => ScssVariableType::Number,
				'units' => [
					'%' => [
						'range' => [
							'max' => 1000,
						],
						'step' => 1,
					],
					'' => [
						'range' => [
							'min' => 0,
							'max' => 10,
						],
						'step' => .01,
					],
				],
			],
			'color([A-Z]\w+)' => [
				'category' => 'colors',
				'type' => ScssVariableType::Color,
			],
			'([a-z]\w+)Width' => [
				'forcedUnit' => 'px',
				'inputType' => 'range',
				'stripUnit' => true,
				'type' => ScssVariableType::Number,
				'units' => [
					'px' => [
						'range' => [
							'min' => 320,
							'max' => 3840,
						],
					],
				],
			],
			'([a-z]\w+)Padding' => [
				'inputType' => 'range',
				'type' => ScssVariableType::Number,
				'units' => [
					'%' => false,
				],
			],
			'([a-z]\w+)Breakpoint' => [
				'forcedUnit' => 'px',
				'inputType' => 'range',
				'stripUnit' => true,
				'type' => ScssVariableType::Number,
				'units' => [
					'px' => [
						'range' => [
							'min' => 0,
							'max' => 3840,
						],
					],
				],
			],
			'([a-z]\w+)Margin' => [
				'inputType' => 'range',
				'type' => ScssVariableType::Number,
			],
			'newsletterColumnMargin' => [
				'forcedUnit' => '%',
				'inputType' => 'range',
				'type' => ScssVariableType::Number,
			],
		],
	],

	/**
	 * Email profiles
	 *
	 * @see https://book.cakephp.org/5/en/core-libraries/email.html#configuration-profiles
	 */
	'Email' => [],

	/**
	 * Email transport profiles.
	 *
	 * @see https://book.cakephp.org/5/en/core-libraries/email.html#email-transport
	 */
	'EmailTransport' => [
		'default' => [
			'className' => MailTransport::class,
		],
		'smtp' => [
			'className' => SmtpTransport::class, //To use a smtp server
			'host' => '',
			'password' => '',
			'port' => 25,
			'tls' => true,
			'username' => '',
		],
		'debug' => [
			'className' => DebugTransport::class, //To not send any mails
		],
	],

	'Instagram' => [
		'userName' => null,
		'password' => null,
		'mediaFolderId' => 1,
		'imapUserName' => null,
		'imapPassword' => null,
		'imapServer' => null,
	],

	'MimeTypes' => [
		//Example to add a valid file extension to a mimetype
		//'application/zip' => ['sh3d'],
	],

	/*'Log' => [
		'error' => [
			'className' => \Cake\Log\Engine\SyslogLog::class,
			'levels' => ['warning', 'error', 'critical', 'alert', 'emergency'],
			'scopes' => FALSE,
		],
	],*/

	/*
	 * Security and encryption configuration
	 *
	 * - salt - A random string used in security hashing methods.
	 *   The salt value is also used as the encryption key.
	 *   You should treat it as extremely sensitive data.
	 */
	'Security' => [
		'prehashPassword' => true, // Changing this after users or customers have been created, login for those will no longer work.
		'salt' => env('SECURITY_SALT', 'dummy_salt'),
	],

	/**
	 * @see https://book.cakephp.org/5.x/security/security-headers.html
	 */
	'SecurityHeaders' => [
		'referrerPolicy' => 'strict-origin-when-cross-origin',
		'xFrameOptions' => 'sameorigin',
		'permissionsPolicy' => 'camera=(), microphone=(), payment=()',
	],

	'Session' => [
		'cookie' => env('SESSION_COOKIE_NAME', 'awyiss_session'),
	],
];
