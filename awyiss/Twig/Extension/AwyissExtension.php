<?php declare(strict_types=1);


namespace Awyiss\Twig\Extension;


use Awyiss\Awyiss;
use Awyiss\Core\App;
use Awyiss\Core\LocalConfig;
use Awyiss\Middleware\LocaleMiddleware;
use Awyiss\Model\Entity\Page;
use Awyiss\Routing\Router;
use Awyiss\Twig\NodeVisitor\ExtendsNodeVisitor;
use Awyiss\Utility\Arrays;
use Awyiss\Utility\Inflector;
use Awyiss\Utility\Mail\Inliner\CssInliner;
use Awyiss\View\Cell\Frontend\ContentsCell;
use Awyiss\View\Cell\Frontend\NewsletterContentsCell;
use Awyiss\Widget\WidgetsProvider;
use Cake\Collection\CollectionInterface;
use Cake\Core\Configure;
use Cake\Http\Exception\RedirectException;
use Cake\Utility\Hash;
use Dom\HTMLDocument;
use InvalidArgumentException;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\TwigTest;


/**
 * Awyiss-specific Twig Functions
 */
class AwyissExtension extends AbstractExtension {
	/**
	 * Returns a list of filters to add to the existing list.
	 *
	 * @return array<\Twig\TwigFilter>
	 */
	public function getFilters(): array {
		return [
			new TwigFilter('inlineCss', $this->inlineCss(...), ['is_safe' => ['all']]),

			new TwigFilter('dataAttr', $this->htmlDataAttributes(...)),

			new TwigFilter('jsonEncode', function (array|object $data): string {
				return json_encode($data);
			}),

			new TwigFilter('jsonDecode', function (string $json): ?array {
				$return = json_decode($json, true);

				// If the JSON is invalid, return null
				return !is_array($return) ? null : $return;
			}),

			new TwigFilter('prefixNumericClass', function (string $string): string {
				if (preg_match('/^\d/', $string)) {
					return 'Page' . $string;
				}

				return $string;
			}),

			new TwigFilter('repeat', function (string $string, int $times): string {
				return str_repeat($string, $times);
			}),

			new TwigFilter('ucparts', function (string $string, string|false $delimiter = '_'): string {
				return Inflector::ucparts($string, $delimiter);
			}),
		];
	}


	/**
	 * Returns a list of functions to add to the existing list.
	 *
	 * @return array<\Twig\TwigFunction>
	 */
	public function getFunctions(): array {
		return [
			new TwigFunction('combine', function (array $keys, array $values): array {
				return array_combine($keys, $values);
			}),

			new TwigFunction(
				'content',
				function (array $context, string $name, array $options = []): ?string {
					if (empty($context['page']) || !$context['page'] instanceof Page) {
						throw new InvalidArgumentException('The "content" function requires a Page entity in the context.');
					}

					$options = Hash::merge(['viewVars' => $context], $options);

					try {
						$cell = $this->isNewsletterPage($context['page']) ? 'Frontend/NewsletterContents' : 'Frontend/Contents';

						return $context['_view']
							->cell($cell, [
								'contentArea' => $name,
								'page' => $context['page'],
								'view' => $context['_view'],
								'options' => $options,
							])
							->render() ?: null;
					}
					catch (RedirectException $ex) {
						// Redirects are handled by the middleware
						header('Location: ' . $ex->getMessage(), true, $ex->getCode());
						exit;
					}
				},
				['needs_context' => true, 'is_safe' => ['all']]
			),

			new TwigFunction(
				'contentsCell',
				function (array $context, string $name, array $options = []): ContentsCell|NewsletterContentsCell {
					if (empty($context['page']) || !$context['page'] instanceof Page) {
						throw new InvalidArgumentException('The "content" function requires a Page entity in the context.');
					}

					$options = Hash::merge(['viewVars' => $context], $options);
					$cell = $this->isNewsletterPage($context['page']) ? 'Frontend/NewsletterContents' : 'Frontend/Contents';

					return $context['_view']->cell($cell, [
						'contentArea' => $name,
						'page' => $context['page'],
						'view' => $context['_view'],
						'options' => $options,
					]);
				},
				['needs_context' => true, 'is_safe' => ['all']]
			),


			new TwigFunction(
				'renderContentsCell',
				function (array $context, ContentsCell|NewsletterContentsCell $contentsCell): ?string {
					try {
						return $contentsCell->render() ?: null;
					}
					catch (RedirectException $ex) {
						// Redirects are handled by the middleware
						header('Location: ' . $ex->getMessage(), true, $ex->getCode());
						exit;
					}
				},
				['needs_context' => true, 'is_safe' => ['all']]
			),


			new TwigFunction(
				'customerCenterUrl',
				function (array $context, string $action, ?string $lang = null): ?string {
					// Use current language if none specified
					if ($lang === null) {
						$lang = $context['languageShortcode'] ?? LocaleMiddleware::getLanguage()->shortcode;
					}

					if (!$lang) {
						return null;
					}

					// Get customer center configuration
					$customerCenterConfig = Configure::read('Route.CustomerCenter');
					if (!$customerCenterConfig || !is_array($customerCenterConfig)) {
						return null;
					}

					// Get default and language-specific actions
					$defaultActions = $customerCenterConfig['actions'] ?? [];
					$languageConfigs = $customerCenterConfig['languages'] ?? [];
					$langConfig = $languageConfigs[ $lang ] ?? [];
					$langActions = $langConfig['actions'] ?? [];

					// Merge language-specific actions with defaults
					$actions = array_merge($defaultActions, $langActions);

					// Check if the action exists
					if (!isset($actions[ $action ])) {
						return null;
					}

					// Build route name: FrontendCustomerCenter{Action}{Lang}
					$routeName = Awyiss::REALM_FRONTEND . 'CustomerCenter' . Inflector::camelize($action) . Inflector::camelize($lang);

					// Use Router to generate URL
					/** @var class-string<\Awyiss\Routing\Router> $routerClass */
					$routerClass = App::className('Router', 'Routing');

					return $routerClass::url(['_name' => $routeName]);
				},
				['needs_context' => true]
			),

			new TwigFunction('dump', function (): Markup {
				ob_start();

				dump(...func_get_args());

				return new Markup(ob_get_clean(), 'UTF-8');
			}),

			new TwigFunction(
				'form',
				function (array $context, string|int $identifier, array $options = []): ?string {
					if (empty($context['page']) || !$context['page'] instanceof Page) {
						throw new InvalidArgumentException('The "form" function requires a Page entity in the context.');
					}

					$options = Hash::merge(['viewVars' => $context, 'includeWrapper' => true], $options);

					try {
						return $context['_view']
							->cell('Frontend/Form', [
								'identifier' => $identifier,
								'page' => $context['page'],
								'view' => $context['_view'],
								'options' => $options,
							])
							->render() ?: null;
					}
					catch (RedirectException $ex) {
						// Redirects are handled by the middleware
						header('Location: ' . $ex->getMessage(), true, $ex->getCode());
						exit;
					}
				},
				['needs_context' => true, 'is_safe' => ['all']]
			),

			new TwigFunction('getClass', function (object $class): string {
				return get_class($class);
			}),

			new TwigFunction(
				'globalContent',
				function (array $context, string $name, array $options = []): ?string {
					$options = Hash::merge(['viewVars' => $context], $options);

					try {
						return $context['_view']
							->cell('Frontend/GlobalContents', [
								'identifier' => $name,
								'view' => $context['_view'],
								'options' => $options,
							])
							->render() ?: null;
					}
					catch (RedirectException $ex) {
						// Redirects are handled by the middleware
						header('Location: ' . $ex->getMessage(), true, $ex->getCode());
						exit;
					}
				},
				['needs_context' => true, 'is_safe' => ['all']]
			),

			new TwigFunction('__', '__'),
			new TwigFunction('__f', '__f'),
			new TwigFunction('__n', '__n'),
			new TwigFunction('__d', '__d'),
			new TwigFunction('__dn', '__dn'),
			new TwigFunction('__x', '__x'),
			new TwigFunction('__xn', '__xn'),
			new TwigFunction('__dx', '__dx'),
			new TwigFunction('__dxn', '__dxn'),
			new TwigFunction('__df', '__df'),
			new TwigFunction('__dfx', '__dfx'),
			new TwigFunction('__l', '__l'),
			new TwigFunction('__ld', '__ld'),

			new TwigFunction(
				'hashPrinter',
				function (CollectionInterface|array $data, string $value, string $key, string $spacer = '- ', int $levelOffset = 0): array {
					$data = is_array($data) ? $data : $data->toList();

					$return = [];
					foreach ($data as $dataKey => $dataItem) {
						$return[ $key === 'key' ? $dataKey : $dataItem[ $key ] ] = str_repeat($spacer, $dataItem['level'] - $levelOffset)
							. $dataItem[ $value ]
						;
					}


					return $return;
				}
			),

			new TwigFunction('localConfig', LocalConfig::read(...)),

			new TwigFunction(
				'menu',
				function (array $context, string $name, array $options = []): ?string {
					if (empty($context['languageShortcode']) || strlen($context['languageShortcode']) !== 2) {
						throw new InvalidArgumentException('The "menu" function requires languageShortcode string in the context.');
					}

					$options = Hash::merge(['viewVars' => $context], $options);

					try {
						return $context['_view']
							->cell('Frontend/Menu', [
								'identifier' => $name,
								'languageShortcode' => $context['languageShortcode'],
								'view' => $context['_view'],
								'options' => $options,
							])
							->render() ?: null;
					}
					catch (RedirectException $ex) {
						// Redirects are handled by the middleware
						header('Location: ' . $ex->getMessage(), true, $ex->getCode());
						exit;
					}
				},
				['needs_context' => true, 'is_safe' => ['all']]
			),

			new TwigFunction('naturalSort', function (array $data, int|string|true|null $key = null): array {
				$sortByKey = $key === true;
				if ($sortByKey === true) {
					$key = null;
				}

				Arrays::naturalSort($data, $key, $sortByKey);

				return $data;
			}),

			new TwigFunction('staticCall', function (string|object $class, string $method, ...$args): mixed {
				if (
					(
						(is_string($class) && class_exists($class))
						|| (is_object($class))
					)
					&& method_exists($class, $method)
				) {
					return call_user_func_array([$class, $method], $args);
				}

				return null;
			}),

			new TwigFunction(
				'survey',
				function (array $context, string|int $identifier, array $options = []): ?string {
					if (!($context['page'] ?? null) instanceof Page) {
						throw new InvalidArgumentException('The "survey" function requires a Page entity in the context.');
					}

					$options = Hash::merge(['viewVars' => $context], $options);

					try {
						return $context['_view']
							->cell('Frontend/Survey', [
								'identifier' => $identifier,
								'page' => $context['page'],
								'view' => $context['_view'],
								'options' => $options,
							])
							->render() ?: null;
					}
					catch (RedirectException $ex) {
						// Redirects are handled by the middleware
						header('Location: ' . $ex->getMessage(), true, $ex->getCode());
						exit;
					}
				},
				['needs_context' => true, 'is_safe' => ['all']]
			),

			new TwigFunction('widget', $this->widgetFunction(...), ['needs_context' => true, 'is_safe' => ['all']]),

			new TwigFunction(
				'wordCount',
				function (array $context, string $contents): int {
					static $unwantedNodeNames = [
						'.Widget-Breadcrumbs',
						'footer',
						'header',
						'nav',
						'template',
						'style',
						'script',
						'nav',
						'form',
						'noscript',
						'link',
						'meta',
						'picture',
						'video',
						'audio',
						'img',
						'input',
						'select',
						'textarea',
						'button',
						'canvas',
						'iframe',
						'svg',
					];

					$dom = HTMLDocument::createFromString($contents, LIBXML_NOERROR, 'UTF-8');

					$html = '';

					$body = $dom->querySelector('body');

					foreach ($unwantedNodeNames as $unwantedNodeName) {
						$unwantedNodes = $body->querySelectorAll($unwantedNodeName);
						foreach ($unwantedNodes as $unwantedNode) {
							$unwantedNode->parentNode->removeChild($unwantedNode);
						}
					}

					while ($body->firstChild) {
						$html .= $dom->saveHTML($body->firstChild);
						$body->removeChild($body->firstChild);
					}

					$cleanText = str_replace(['<br>', '<br/>', '<br />'], ' ', $html);
					$cleanText = strip_tags($cleanText);
					$cleanText = str_replace('&nbsp;', ' ', $cleanText);
					$cleanText = preg_replace('/([\s\n\r\t]|\xC2\xA0|\xE2\x80\xAF)/', ' ', $cleanText);
					$cleanText = preg_replace('/[ ]+/', ' ', $cleanText);

					$words = array_filter(explode(' ', $cleanText));

					return count($words);
				},
				['needs_context' => true, 'is_safe' => ['all']]
			),
		];
	}


	/**
	 * @inheritDoc
	 */
	public function getNodeVisitors(): array {
		return [
			new ExtendsNodeVisitor(),
		];
	}


	/**
	 * Checks whether a page uses the newsletter page role.
	 *
	 * @param \Awyiss\Model\Entity\Page $page
	 * @return bool
	 */
	protected function isNewsletterPage(Page $page): bool {
		/** @var class-string<\Awyiss\Model\Enum\PageRoleEnumInterface> $pageRoleEnum */
		$pageRoleEnum = App::className('PageRole', 'Model/Enum');

		return $page->pageRoleId === $pageRoleEnum::tryFromName('newsletter');
	}


	/**
	 * Returns a list of tests to add to the existing list.
	 *
	 * @return array<\Twig\TwigTest>
	 */
	public function getTests(): array {
		return [
			new TwigTest('array', function ($value): bool {
				return is_array($value);
			}),

			new TwigTest('file', function (string $value): bool {
				if (str_contains($value, '..')) {
					return false;
				}

				return file_exists(WWW_ROOT . $value) && is_file(WWW_ROOT . $value);
			}),

			new TwigTest('instanceOf', function ($object, $class): bool {
				return $object instanceof $class;
			}),

			new TwigTest('numeric', function ($value): bool {
				return is_numeric($value);
			}),

			new TwigTest('pageRole', function ($value): bool {
				/** @var class-string<\Awyiss\Model\Enum\PageRoleEnumInterface> $pageRoleEnum */
				$pageRoleEnum = App::className('PageRole', 'Model/Enum');

				return $pageRoleEnum::tryFromName($value) !== null;
			}),

			new TwigTest('string', function ($value): bool {
				return is_string($value);
			}),
		];
	}


	/**
	 * @param string $body
	 * @param string ...$cssFiles Additional CSS, applied before the <style>-tags already present in $body
	 * @return string
	 */
	public static function inlineCss(string $body, string ...$cssFiles): string {
		static $inliner;

		$inliner ??= new CssInliner();
		$nonce = Router::getRequest()?->getAttribute('cspStyleNonce');

		return $inliner->inline($body, implode("\n", $cssFiles), $nonce);
	}


	/**
	 * @param array|null $attributes
	 * @return string
	 */
	public function htmlDataAttributes(?array $attributes): string {
		if (!$attributes) {
			return '';
		}

		$htmlParts = [];
		foreach ($attributes as $key => $value) {
			$htmlParts[] = sprintf('data-%s="%s"', $key, htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
		}

		return implode(' ', $htmlParts);
	}


	/**
	 * @param array $context
	 * @param string $name
	 * @param array $options
	 * @return string
	 * @throws \Exception
	 */
	public function widgetFunction(array $context, string $name, array $options = []): string {
		static $widgets;

		if (empty($context['_view'])) {
			throw new InvalidArgumentException('The "widget" function requires a View object in the context.');
		}

		if (!isset($widgets)) {
			$widgets = WidgetsProvider::getWidgetFiles();
		}

		// Get the value of the data-identifier attribute
		$identifier = Inflector::variable($name);

		if (!isset($widgets[ $identifier ])) {
			return '';
		}

		/** @var class-string<\Awyiss\Widget\WidgetInterface> $widgetClass */
		$widgetClass = $widgets[ $identifier ];

		$mediaRenderOptions = $context['mediaRenderOptions'] ?? null;
		if (!$mediaRenderOptions && !empty($context['designSettings'])) {
			$designVariables = $context['designSettings'];

			/** @var class-string<\Awyiss\Utility\Media\MediaRenderOptions> $className */
			$className = App::className('MediaRenderOptions', 'Utility/Media');

			$mediaRenderOptions = new $className(
				baseWidth: intval($designVariables['pageWidth'] ?? 1920),
				breakpoints: Configure::read('Awyiss.Media.Frontend.defaultBreakpoints'),
				singleColumnBreakpoint: intval($designVariables['singleColumnBreakpoint'] ?? 768),
			);
		}

		$entity = $options['entity'] ?? null;

		$language = $context['language'] ?? $context['currentLanguage'] ?? LocaleMiddleware::getLanguage();

		return WidgetsProvider::render($widgetClass, $options, $context['_view'], $mediaRenderOptions, $entity, $language);
	}
}
