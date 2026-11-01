<?php declare(strict_types=1);


use Awyiss\Awyiss;
use Awyiss\Middleware\LocaleMiddleware;
use Awyiss\Utility\Inflector;
use Cake\Core\Configure;
use Cake\Http\Middleware\RateLimitMiddleware;
use Cake\Http\ServerRequest;
use Cake\Utility\Text;


/**
 * @var \Cake\Routing\RouteBuilder $routeBuilder
 */

$customerCenterConfig = Configure::read('Route.CustomerCenter');

if (!$customerCenterConfig || !is_array($customerCenterConfig)) {
	return;
}

// Get default path and actions
$defaultPath = $customerCenterConfig['path'] ?? 'customer-center';
$defaultActions = $customerCenterConfig['actions'] ?? [];

if (empty($defaultActions)) {
	return;
}

// Get language configuration
$languageConfigs = $customerCenterConfig['languages'] ?? [];

/**
 * Rate limits
 *
 * The limits are matched by controller and action name and not by path, because the customer center paths are
 * localized and configurable. Every bucket has its own identifier prefix, so counters never share a key.
 *
 * Customers can override single values or disable a bucket (`false`) via `Route.CustomerCenter.rateLimit`:
 *
 * ```
 *   'rateLimit' => [
 *       'enabled' => true,
 *       'cache' => 'rate_limit',
 *       'limits' => ['login' => ['limit' => 20], 'codeIp' => false],
 *   ],
 * ```
 */
$rateLimitConfig = $customerCenterConfig['rateLimit'] ?? [];

if (($rateLimitConfig['enabled'] ?? true) === true) {
	// Profiles: limit per window in seconds
	$profiles = array_replace_recursive([
		'loginIp' => ['limit' => 5, 'window' => 60],
		'registerIp' => ['limit' => 5, 'window' => 600],
		'forgotPasswordIp' => ['limit' => 5, 'window' => 3600],
		'codeIp' => ['limit' => 10, 'window' => 600],
		'accountIp' => ['limit' => 10, 'window' => 600],
		'loginEmail' => ['limit' => 5, 'window' => 900],
		'forgotPasswordEmail' => ['limit' => 3, 'window' => 3600],
	], $rateLimitConfig['limits'] ?? []);

	// Action => profile and counted methods; the second map counts per submitted email address
	$perIp = [
		'login' => ['loginIp', ['POST']],
		'register' => ['registerIp', ['POST']],
		'forgotPassword' => ['forgotPasswordIp', ['POST']],
		'resetPassword' => ['codeIp', ['GET', 'POST']],
		'verifyAccount' => ['codeIp', ['GET', 'POST']],
		'changePassword' => ['accountIp', ['POST']],
		'editProfile' => ['accountIp', ['POST']],
	];

	$perEmail = [
		'login' => ['loginEmail', ['POST']],
		'forgotPassword' => ['forgotPasswordEmail', ['POST']],
	];

	$rateLimiter = function (array $map, ?string $field) use ($profiles, $rateLimitConfig): RateLimitMiddleware {
		return new RateLimitMiddleware([
			'cache' => $rateLimitConfig['cache'] ?? 'rate_limit',
			'identifierCallback' => function (ServerRequest $request) use ($field): string {
				$value = $field !== null ? strtolower(trim((string)$request->getData($field))) : '';

				return $value !== '' ? 'v:' . hash('sha256', $value) : 'ip:' . $request->clientIp();
			},
			// Separate counters per profile, otherwise all profiles of an identifier would share one key
			'keyGenerator' => function (string $identifier, ServerRequest $request) use ($map): string {
				return ($map[ $request->getParam('action') ][0] ?? 'default') . '_' . $identifier;
			},
			'limiters' => $profiles,
			'limiterResolver' => function (ServerRequest $request) use ($map): string {
				return $map[ $request->getParam('action') ][0] ?? 'default';
			},
			'skipCheck' => function (ServerRequest $request) use ($map): bool {
				return $request->getParam('controller') !== 'CustomerCenter'
					|| !isset($map[ $request->getParam('action') ])
					|| !$request->is($map[ $request->getParam('action') ][1]);
			},
		]);
	};

	$routeBuilder->registerMiddleware('customerCenterRateLimitIp', $rateLimiter($perIp, null));
	$routeBuilder->registerMiddleware('customerCenterRateLimitEmail', $rateLimiter($perEmail, 'email'));
	$routeBuilder->applyMiddleware('customerCenterRateLimitIp', 'customerCenterRateLimitEmail');
}

$languages = LocaleMiddleware::getLanguages(Awyiss::REALM_FRONTEND);
foreach ($languages as $language) {
	// Get language-specific config or use default
	$langConfig = $languageConfigs[ $language->shortcode ] ?? [];
	$path = $langConfig['path'] ?? $defaultPath;

	// Merge language-specific actions with defaults, so any non-localized actions still get registered
	$langActions = $langConfig['actions'] ?? [];
	$actions = array_merge($defaultActions, $langActions);

	// Always create a route for the dashboard action
	$routeBuilder->connect(
		'/' . $language->shortcode . '/' . Text::slug($path) . '/*',
		[
			'prefix' => 'Frontend',
			'controller' => 'CustomerCenter',
			'action' => 'dashboard',
			'lang' => $language->shortcode,
		],
		[
			'_name' => Awyiss::REALM_FRONTEND . 'CustomerCenter' . Inflector::camelize($language->shortcode),
		]
	);

	// Register each action individually with hardcoded language
	foreach ($actions as $actionName => $visibleName) {
		$routeBuilder->connect(
			'/' . $language->shortcode . '/' . Text::slug($path) . '/' . Text::slug($visibleName) . '/*',
			[
				'prefix' => 'Frontend',
				'controller' => 'CustomerCenter',
				'action' => $actionName,
				'lang' => $language->shortcode,
			],
			[
				'_name' => Awyiss::REALM_FRONTEND
					. 'CustomerCenter'
					. Inflector::camelize($actionName)
					. Inflector::camelize($language->shortcode),
			]
		);
	}
}
