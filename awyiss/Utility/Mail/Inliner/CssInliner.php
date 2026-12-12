<?php declare(strict_types=1);


namespace Awyiss\Utility\Mail\Inliner;


use Dom\Element;
use Dom\HTMLDocument;
use InvalidArgumentException;


/**
 * Inlines CSS for e-mails: supports @layer, nesting, :is(), :where(), :not(), :has() and var().
 *
 * Everything which cannot be inlined (@media, :hover, ...) is kept in a <style> element, with !important to override inline styles.
 */
readonly class CssInliner {
	/**
	 * @param \Awyiss\Utility\Mail\Inliner\CssParser $parser
	 * @param \Awyiss\Utility\Mail\Inliner\SelectorMatcher $matcher
	 */
	public function __construct(
		protected CssParser $parser = new CssParser(),
		protected SelectorMatcher $matcher = new SelectorMatcher(),
	) {
	}


	/**
	 * @param string $html Complete HTML document, UTF-8
	 * @param string $css Additional CSS, applied before the <style> elements of the document
	 * @param string|null $nonce CSP nonce written onto the <style> element holding the non-inlinable CSS, if any
	 * @return string
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 */
	public function inline(string $html, string $css = '', ?string $nonce = null): string {
		$document = $this->load($html);
		$sheet = ['rules' => [], 'kept' => [], 'layers' => []];
		$this->collect($this->parser->stripComments($css), $sheet);

		foreach (iterator_to_array($document->querySelectorAll('style')) as $style) {
			// data-keep: leave this element completely untouched (client hacks)
			if ($style->hasAttribute('data-keep')) {
				continue;
			}

			$this->collect($this->parser->stripComments($style->textContent ?? ''), $sheet);
			$style->parentNode->removeChild($style);
		}

		$rootVariables = $this->apply($document->documentElement, $sheet, []);
		$this->writeStyleElement($document, $sheet, $rootVariables, $nonce);
		$urls = $this->maskUrls($document);
		$result = mb_decode_numericentity($document->saveHTML(), [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');

		return strtr($result, $urls);
	}


	/**
	 * saveHTML() percent-encodes URL attributes, which destroys placeholders like {{unsubscribeUrl}}. So they are masked while serializing.
	 *
	 * @param \Dom\HTMLDocument $document
	 * @return array<string, string> Mask => escaped original value
	 * @throws \Random\RandomException
	 * @throws \Random\RandomException
	 */
	protected function maskUrls(HTMLDocument $document): array {
		$urls = [];
		$prefix = 'mailurl' . bin2hex(random_bytes(6));

		foreach ($document->querySelectorAll('[href], [src], [action]') as $element) {
			foreach (['href', 'src', 'action'] as $attributeName) {
				if (!$element->hasAttribute($attributeName)) {
					continue;
				}

				// Use a random per-call prefix so a placeholder cannot collide with a real URL value.
				$mask = $prefix . count($urls) . 'x';
				// Store the escaped value because saveHTML() would otherwise encode template syntax in the URL.
				$urls[ $mask ] = htmlspecialchars($element->getAttribute($attributeName), ENT_COMPAT, 'UTF-8');
				$element->setAttribute($attributeName, $mask);
			}
		}

		return $urls;
	}


	/**
	 * @param string $html
	 * @return \Dom\HTMLDocument
	 */
	protected function load(string $html): HTMLDocument {
		return HTMLDocument::createFromString(
			mb_encode_numericentity($html, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8'),
			LIBXML_NOERROR | LIBXML_COMPACT,
			'UTF-8',
		);
	}


	/**
	 * Walks through a stylesheet and sorts everything into inlinable rules and CSS to keep.
	 *
	 * @param string $css
	 * @param array{rules: array[], kept: array[], layers: array<string, int>} $sheet
	 * @param array<int> $layer Order numbers of the surrounding layers
	 * @param string $layerName
	 * @param string $parent Surrounding selector list (nesting)
	 * @param array<string> $conditions Surrounding @media / @supports preludes
	 * @return void
	 */
	protected function collect(
		string $css,
		array &$sheet,
		array $layer = [],
		string $layerName = '',
		string $parent = '',
		array $conditions = [],
	): void {
		$declarations = [];

		foreach ($this->parser->parseTopLevelItems($css) as [$prelude, $body]) {
			if (!str_starts_with($prelude, '@')) {
				if ($body !== null) {
					// Flush declarations before descending so their source-order position is preserved.
					$this->addRule($sheet, $parent, $declarations, $layer, $conditions);
					$declarations = [];
					$this->collect($body, $sheet, $layer, $layerName, $this->nest($prelude, $parent), $conditions);
					continue;
				}

				$declaration = $this->parser->parseDeclaration($prelude);
				if ($declaration !== null) {
					$declarations[] = $declaration;
				}

				continue;
			}

			preg_match('~^@([\w-]+)\s*(.*)$~s', $prelude, $match);
			[, $atRule, $parameters] = $match + [1 => '', 2 => ''];

			if ($atRule === 'layer') {
				foreach ($body === null ? explode(',', $parameters) : [$parameters] as $name) {
					$path = $layer;
					$fullName = $layerName;

					// Assign one order number to each complete path so nested layers retain declared order.
					foreach (explode('.', trim($name) ?: '#' . count($sheet['layers'])) as $segment) {
						$fullName .= '.' . $segment;
						$sheet['layers'][ $fullName ] ??= count($sheet['layers']);
						$path[] = $sheet['layers'][ $fullName ];
					}

					if ($body !== null) {
						// The child inherits the parent path so sibling and nested layers remain comparable.
						$this->collect($body, $sheet, $path, $fullName, $parent, $conditions);
					}
				}
			}
			elseif (in_array($atRule, ['media', 'supports', 'container'], true) && $body !== null) {
				$this->collect($body, $sheet, $layer, $layerName, $parent, [...$conditions, $prelude]);
			}
			else {
				$css = $body === null ? $prelude . ';' : $prelude . ' {' . $body . '}';
				$sheet['kept'][] = ['layer' => $layer, 'conditions' => $conditions, 'css' => $css, 'selector' => null];
			}
		}

		$this->addRule($sheet, $parent, $declarations, $layer, $conditions);
	}


	/**
	 * Combines a nested selector with its parent.
	 *
	 * @param string $selector
	 * @param string $parent
	 * @return string
	 */
	protected function nest(string $selector, string $parent): string {
		if ($parent === '') {
			return $selector;
		}

		$reference = count($this->matcher->splitList($parent)) > 1 ? ':is(' . $parent . ')' : $parent;

		return implode(', ', array_map(static function (string $item) use ($parent, $reference): string {
			if (!str_contains($item, '&')) {
				return $reference . ' ' . $item;
			}

			// A leading "&" can be replaced textually, anywhere else only :is() keeps the meaning
			if (str_starts_with($item, '&')) {
				$item = $reference . substr($item, 1);
			}

			return str_replace('&', ':is(' . $parent . ')', $item);
		}, $this->matcher->splitList($selector)));
	}


	/**
	 * @param array{rules: array[], kept: array[], layers: array<string, int>} $sheet
	 * @param string $selectorList
	 * @param array<array{string, string, bool}> $declarations
	 * @param array<int> $layer
	 * @param array<string> $conditions
	 * @return void
	 */
	protected function addRule(array &$sheet, string $selectorList, array $declarations, array $layer, array $conditions): void {
		if ($selectorList === '' || $declarations === []) {
			return;
		}

		foreach ($this->matcher->splitList($selectorList) as $selector) {
			try {
				$compiled = $this->matcher->compile($selector);
			}
			catch (InvalidArgumentException) {
				$compiled = null;
			}

			if ($compiled !== null && $conditions === []) {
				$sheet['rules'][] = ['selector' => $compiled, 'declarations' => $declarations, 'layer' => $layer];
			}

			// Dynamic or conditional rules are also kept because they must apply at runtime when their state changes.
			if ($compiled === null || $compiled['dynamic'] || $conditions !== []) {
				$sheet['kept'][] = ['layer' => $layer, 'conditions' => $conditions, 'css' => $declarations, 'selector' => $selector];
			}
		}
	}


	/**
	 * Applies the cascade to an element and its descendants. Walks top down because custom properties are inherited.
	 *
	 * @param \Dom\Element $element
	 * @param array{rules: array[]} $sheet
	 * @param array<string, string> $variables Inherited custom properties
	 * @return array<string, string> Custom properties of this element
	 */
	protected function apply(Element $element, array $sheet, array $variables): array {
		$entries = [];
		$order = 0;

		foreach ($sheet['rules'] as $rule) {
			if (!$this->matcher->matches($element, $rule['selector'])) {
				continue;
			}

			foreach ($rule['declarations'] as [$name, $value, $important]) {
				$entries[] = [$important, false, $rule['layer'], $rule['selector']['specificity'], $order++, $name, $value];
			}
		}

		foreach ($this->parser->parseTopLevelItems($this->parser->stripComments($element->getAttribute('style') ?? '')) as [$statement]) {
			$declaration = $this->parser->parseDeclaration($statement);
			if ($declaration !== null) {
				[$name, $value, $important] = $declaration;
				$entries[] = [$important, true, [], 0, $order++, $name, $value];
			}
		}

		// Sort by ascending cascade priority so later declarations overwrite earlier ones.
		// Important declarations reverse layer order, while inline declarations outrank stylesheet declarations.
		usort($entries, function (array $a, array $b): int {
			return $a[0] <=> $b[0]
				?: $a[1] <=> $b[1]
					?: $this->compareLayers($a[2], $b[2]) * ($a[0] ? -1 : 1)
						?: $a[3] <=> $b[3]
							?: $a[4] <=> $b[4];
		});

		$styles = [];

		foreach ($entries as [5 => $name, 6 => $value]) {
			unset($styles[ $name ]);
			$styles[ $name ] = $value;
		}

		$own = array_filter($styles, static function (string $name): bool {
			return str_starts_with($name, '--');
		}, ARRAY_FILTER_USE_KEY);
		// Local custom properties override inherited values for this element and its descendants.
		$variables = array_merge($variables, $own);
		$attribute = [];

		// Emit custom properties too, so the matched rule is preserved on the element rather than only used internally.
		foreach ($styles as $name => $value) {
			$value = $this->resolve($value, $variables);
			if ($value !== null) {
				$attribute[] = $name . ': ' . $value;
			}
		}

		if ($attribute !== []) {
			$element->setAttribute('style', implode('; ', $attribute) . ';');
			$this->addOutlookAttributes($element, $styles, $variables);
		}

		// Only traverse renderable HTML content; metadata, scripts, and styles must not be modified as HTML content.
		foreach ($element->childNodes as $child) {
			if ($child instanceof Element && !in_array($child->nodeName, ['head', 'script', 'style'], true)) {
				$this->apply($child, $sheet, $variables);
			}
		}

		return $variables;
	}


	/**
	 * Unlayered styles win over layered ones, later layers over earlier ones (reversed for !important by the caller).
	 *
	 * @param array<int> $a
	 * @param array<int> $b
	 * @return int
	 */
	protected function compareLayers(array $a, array $b): int {
		$a[] = PHP_INT_MAX;
		$b[] = PHP_INT_MAX;

		foreach ($a as $index => $order) {
			$result = $order <=> ($b[ $index ] ?? PHP_INT_MAX);
			if ($result !== 0) {
				return $result;
			}
		}

		return 0;
	}


	/**
	 * Replaces var() references.
	 *
	 * @param string $value
	 * @param array<string, string> $variables
	 * @param int $depth Protects against cycles
	 * @return string|null Null if a variable is missing and has no fallback
	 */
	protected function resolve(string $value, array $variables, int $depth = 0): ?string {
		while (preg_match('~var(\(((?:[^()]++|(?1))*)\))~i', $value, $match, PREG_OFFSET_CAPTURE)) {
			$arguments = explode(',', $match[2][0], 2);
			$replacement = $variables[ trim($arguments[0]) ] ?? (isset($arguments[1]) ? trim($arguments[1]) : null);

			// Stop unresolved or recursive substitutions so cyclic variables cannot hang or expand without bounds.
			if ($replacement === null || $depth++ > 20 || strlen($value) > 10_000) {
				return null;
			}

			$value = substr_replace($value, $replacement, $match[0][1], strlen($match[0][0]));
		}

		return $value;
	}


	/**
	 * Outlook (Word engine) ignores CSS widths on images and tables, it needs HTML attributes.
	 *
	 * @param \Dom\Element $element
	 * @param array<string, string> $styles
	 * @param array<string, string> $variables
	 * @return void
	 */
	protected function addOutlookAttributes(Element $element, array $styles, array $variables): void {
		// localName is normalized by the HTML DOM, while nodeName may use uppercase HTML tag names.
		if (!in_array($element->localName, ['img', 'table', 'td', 'th'], true) || !isset($styles['width'])) {
			return;
		}

		if (preg_match('~^(\d+)(?:\.\d+)?(px|%)$~', $this->resolve($styles['width'], $variables) ?? '', $match)) {
			// <img width> only accepts pixels
			if ($match[2] === 'px' || $element->localName !== 'img') {
				$element->setAttribute('width', $match[1] . ($match[2] === '%' ? '%' : ''));
			}
		}
	}


	/**
	 * Writes all CSS which cannot be inlined back into the <head>.
	 *
	 * @param \Dom\HTMLDocument $document
	 * @param array{kept: array[]} $sheet
	 * @param array<string, string> $variables
	 * @param string|null $nonce CSP nonce written onto the generated <style> element, if any
	 * @return void
	 * @throws \DOMException
	 */
	protected function writeStyleElement(HTMLDocument $document, array $sheet, array $variables, ?string $nonce): void {
		$kept = $sheet['kept'];

		// Layers are removed from the output, so their priority has to be expressed by the order
		usort($kept, function (array $a, array $b): int {
			return $this->compareLayers($a['layer'], $b['layer']);
		});

		$css = '';

		foreach ($kept as ['conditions' => $conditions, 'css' => $content, 'selector' => $selector]) {
			if ($selector !== null) {
				$declarations = [];

				// Resolve with document-level variables because preserved CSS remains active for future runtime matches.
				foreach ($content as [$name, $value]) {
					$value = $this->resolve($value, $variables);
					if ($value !== null) {
						$declarations[] = $name . ': ' . $value . ' !important';
					}
				}

				if ($declarations === []) {
					continue;
				}

				// Preserved rules need !important so dynamic or conditional styles can override static inline declarations.
				$content = $selector . ' { ' . implode('; ', $declarations) . '; }';
			}

			// Conditions were collected from outermost to innermost and must be wrapped in reverse order.
			foreach (array_reverse($conditions) as $condition) {
				$content = $condition . ' { ' . $content . ' }';
			}

			$css .= $content . "\n";
		}

		if ($css === '') {
			return;
		}

		$head = $document->querySelector('head');
		if (!$head) {
			$head = $document->documentElement->insertBefore($document->createElement('head'), $document->documentElement->firstChild);
		}
		/** @var \Dom\HTMLElement $style */
		$style = $head->appendChild($document->createElement('style'));

		if ($nonce !== null && $nonce !== '') {
			$style->setAttribute('nonce', $nonce);
		}

		$style->appendChild($document->createTextNode("\n" . str_ireplace('</style', '<\/style', $css)));
	}
}
