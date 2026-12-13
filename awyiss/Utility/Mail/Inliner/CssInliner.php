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
		// Encode non-ASCII text before DOM parsing so saveHTML() cannot alter the original UTF-8 characters.
		$document = HTMLDocument::createFromString(
			mb_encode_numericentity($html, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8'),
			LIBXML_NOERROR | LIBXML_COMPACT,
			'UTF-8',
		);

		$sheet = ['rules' => [], 'kept' => [], 'layers' => []];
		// Process caller-provided CSS first so document styles can participate in the same source-order cascade afterward.
		$this->collectCss($this->parser->stripComments($css), $sheet);

		// Collect CSS from <style> elements in the document
		// Take a snapshot because each processed style element is removed from the document during this loop.
		foreach (iterator_to_array($document->querySelectorAll('style')) as $style) {
			// data-keep: leave this element completely untouched (client hacks)
			if ($style->hasAttribute('data-keep')) {
				continue;
			}

			$this->collectCss($this->parser->stripComments($style->textContent ?? ''), $sheet);

			// Remove the <style> element after collecting its CSS
			$style->parentNode->removeChild($style);
		}

		// Apply the collected CSS to the document and write any remaining non-inlinable CSS into a <style> element
		$rootVariables = $this->applyCascadeToElementTree($document->documentElement, $sheet, []);

		// Write the remaining non-inlinable CSS into a <style> element
		$this->writeStyleElement($document, $sheet, $rootVariables, $nonce);

		// Mask URLs to prevent saveHTML() from percent-encoding them
		$urls = $this->maskUrls($document);

		// Decode numeric entities for non-ASCII Unicode code points (U+0080–U+10FFFF).
		$result = mb_decode_numericentity($document->saveHTML(), [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');

		// Restore masked URLs after serializing the document
		return strtr($result, $urls);
	}


	/**
	 * saveHTML() percent-encodes URL attributes, which destroys placeholders like {{unsubscribeUrl}}. So they are masked while serializing.
	 * Values of href, src, and action attributes are replaced with masks containing `mailurl`, twelve random hexadecimal characters,
	 * a counter, and `x`.
	 * The escaped original values are stored under these masks and restored after saveHTML() has serialized the document.
	 *
	 * @param \Dom\HTMLDocument $document
	 * @return array<string, string> Mask => escaped original value
	 * @throws \Random\RandomException
	 * @throws \Random\RandomException
	 */
	protected function maskUrls(HTMLDocument $document): array {
		$urls = [];
		$prefix = 'mailurl' . bin2hex(random_bytes(6));

		// Inspect every supported URL attribute because one element may contain more than one target.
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
	 * Parses a stylesheet recursively and sorts everything into inlinable rules and CSS to keep.
	 *
	 * @param string $css
	 * @param array{rules: array[], kept: array[], layers: array<string, int>} $sheet
	 * @param array<int> $layer Order numbers of the surrounding layers
	 * @param string $layerName
	 * @param string $parent Surrounding selector list (nesting)
	 * @param array<string> $conditions Surrounding @media / @supports preludes
	 * @return void
	 */
	protected function collectCss(
		string $css,
		array &$sheet,
		array $layer = [],
		string $layerName = '',
		string $parent = '',
		array $conditions = [],
	): void {
		$declarations = [];

		// Process top-level CSS items in source order so the cascade order survives recursive traversal.
		foreach ($this->parser->parseTopLevelItems($css) as [$prelude, $body]) {
			if (!str_starts_with($prelude, '@')) {
				if ($body !== null) {
					// Declarations collected before a nested block must be emitted first; otherwise the recursive call would
					// change source order.
					$this->addRule($sheet, $parent, $declarations, $layer, $conditions);
					$declarations = [];
					// The nested selector becomes the parent context for all rules inside this block.
					$this->collectCss(
						$body,
						$sheet,
						$layer,
						$layerName,
						$this->combineNestedSelectors($prelude, $parent),
						$conditions,
					);
					continue;
				}

				// A declaration without a block is accumulated until the next boundary so it can be added as one rule.
				$declaration = $this->parser->parseDeclaration($prelude);
				if ($declaration !== null) {
					$declarations[] = $declaration;
				}

				continue;
			}

			// At-rules need their name and parameters separated before their handling can be selected.
			preg_match('~^@([\w-]+)\s*(.*)$~s', $prelude, $match);
			[, $atRule, $parameters] = $match + [1 => '', 2 => ''];

			if ($atRule === 'layer') {
				// A comma-separated layer statement declares sibling layers; a block declares one layer and its contents.
				foreach ($body === null ? explode(',', $parameters) : [$parameters] as $name) {
					$path = $layer;
					$fullName = $layerName;

					// Store one order number for every path segment so nested layers remain comparable with their siblings.
					foreach (explode('.', trim($name) ?: '#' . count($sheet['layers'])) as $segment) {
						$fullName .= '.' . $segment;
						$sheet['layers'][ $fullName ] ??= count($sheet['layers']);
						$path[] = $sheet['layers'][ $fullName ];
					}

					if ($body !== null) {
						// The child keeps the computed layer path while inheriting the surrounding selector and conditions.
						$this->collectCss($body, $sheet, $path, $fullName, $parent, $conditions);
					}
				}
			}
			elseif (in_array($atRule, ['media', 'supports', 'container'], true) && $body !== null) {
				// Conditional rules cannot be applied statically, so collect their contents and retain the condition for later output.
				$this->collectCss($body, $sheet, $layer, $layerName, $parent, [...$conditions, $prelude]);
			}
			else {
				// Unsupported or declaration-style at-rules must remain in the stylesheet instead of being applied inline.
				$css = $body === null ? $prelude . ';' : $prelude . ' {' . $body . '}';
				$sheet['kept'][] = ['layer' => $layer, 'conditions' => $conditions, 'css' => $css, 'selector' => null];
			}
		}

		// Emit declarations left at the end of this scope after all nested blocks have been processed.
		$this->addRule($sheet, $parent, $declarations, $layer, $conditions);
	}


	/**
	 * Combines a nested selector with its parent.
	 *
	 * @param string $selector
	 * @param string $parent
	 * @return string
	 */
	protected function combineNestedSelectors(string $selector, string $parent): string {
		if ($parent === '') {
			return $selector;
		}

		$reference = count($this->matcher->splitList($parent)) > 1 ? ':is(' . $parent . ')' : $parent;

		// Group parent selector lists before appending descendants so each parent alternative keeps its own scope.
		return implode(', ', array_map(static function (string $item) use ($parent, $reference): string {
			if (!str_contains($item, '&')) {
				// Without &, nesting means that the child selector is a descendant of the parent.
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

		// Compile each selector separately so one unsupported selector does not discard valid selectors in the same list.
		foreach ($this->matcher->splitList($selectorList) as $selector) {
			try {
				$compiled = $this->matcher->compile($selector);
			}
			catch (InvalidArgumentException) {
				$compiled = null;
			}

			if ($compiled !== null && $conditions === []) {
				// Static selectors without conditions can be applied during this pass over the document.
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
	protected function applyCascadeToElementTree(Element $element, array $sheet, array $variables): array {
		$entries = [];
		$order = 0;

		// Convert every matching stylesheet declaration into a sortable cascade entry.
		foreach ($sheet['rules'] as $rule) {
			if (!$this->matcher->matches($element, $rule['selector'])) {
				continue;
			}

			foreach ($rule['declarations'] as [$name, $value, $important]) {
				$entries[] = [$important, false, $rule['layer'], $rule['selector']['specificity'], $order++, $name, $value];
			}
		}

		// Parse inline styles into the same entries so the sorter can apply their higher inline precedence consistently.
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

		// Reinsert declarations in sorted order; removing an existing name preserves the winning declaration's position.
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
			$value = $this->resolveCustomPropertyReferences($value, $variables);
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
				$this->applyCascadeToElementTree($child, $sheet, $variables);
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
		// Add a sentinel so layer paths with different nesting depths can be compared consistently.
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
	 * Resolves var() references, including nested fallbacks and references inside custom properties.
	 *
	 * @param string $value
	 * @param array<string, string> $variables
	 * @param int $depth Current variable resolution depth
	 * @param array<string, true> $resolving Custom properties currently being expanded
	 * @return string|null Null if a variable is missing and has no fallback
	 */
	protected function resolveCustomPropertyReferences(string $value, array $variables, int $depth = 0, array $resolving = []): ?string {
		// Bound expansion so malformed or mutually recursive custom properties cannot consume unbounded resources.
		if ($depth > 100 || strlen($value) > 10_000) {
			return null;
		}

		$resolved = '';
		$length = strlen($value);
		$quote = '';

		for ($index = 0; $index < $length; $index++) {
			$character = $value[ $index ];

			if ($character === '\\') {
				// Preserve escaped characters literally; an escaped quote or parenthesis is not CSS structure.
				$resolved .= $character;
				if ($index + 1 < $length) {
					$resolved .= $value[ ++$index ];
				}

				continue;
			}

			if ($quote !== '') {
				// var() text inside a quoted value is content, not a custom-property reference.
				$resolved .= $character;
				$quote = $character === $quote ? '' : $quote;
				continue;
			}

			if ($character === '"' || $character === "'") {
				$quote = $character;
				$resolved .= $character;
				continue;
			}

			if (
				strncasecmp(substr($value, $index, 4), 'var(', 4) !== 0
				|| (
					$index > 0
					&& preg_match('~[-\\w]~', $value[ $index - 1 ])
				)
			) {
				// Only standalone var() functions are resolved; an identifier containing "var" must remain unchanged.
				$resolved .= $character;
				continue;
			}

			// Locate the matching parenthesis before splitting arguments so nested CSS functions remain intact.
			$end = $this->findFunctionEnd($value, $index + 3);
			if ($end === null) {
				return null;
			}

			// Split only at the outermost comma; fallback values may contain nested functions and their own commas.
			$arguments = $this->splitVarArguments(substr($value, $index + 4, $end - $index - 4));
			if ($arguments === null) {
				return null;
			}

			[$name, $fallback] = $arguments;
			$replacement = null;
			if (isset($variables[ $name ]) && !isset($resolving[ $name ])) {
				// Mark the property before recursion so a cycle can use its caller's fallback instead of looping forever.
				$replacement = $this->resolveCustomPropertyReferences(
					$variables[ $name ],
					$variables,
					$depth + 1,
					[...$resolving, $name => true],
				);
			}

			if ($replacement === null && $fallback !== null) {
				// A missing or cyclic property activates the fallback, which may itself contain another var() reference.
				$replacement = $this->resolveCustomPropertyReferences($fallback, $variables, $depth + 1, $resolving);
			}

			if ($replacement === null) {
				return null;
			}

			// Skip the complete expression because its resolved replacement has already been appended.
			$resolved .= $replacement;
			$index = $end;
		}

		return strlen($resolved) > 10_000 ? null : $resolved;
	}


	/**
	 * Finds the closing parenthesis of a CSS function.
	 *
	 * @param string $value
	 * @param int $openingPosition
	 * @return int|null
	 */
	protected function findFunctionEnd(string $value, int $openingPosition): ?int {
		$depth = 0;
		$length = strlen($value);
		$quote = '';

		for ($index = $openingPosition; $index < $length; $index++) {
			$character = $value[ $index ];

			if ($character === '\\') {
				// Ignore the escaped character so it cannot change the function or string nesting state.
				$index++;
				continue;
			}

			if ($quote !== '') {
				$quote = $character === $quote ? '' : $quote;
				continue;
			}

			if ($character === '"' || $character === "'") {
				$quote = $character;
			}
			elseif ($character === '(') {
				$depth++;
			}
			elseif ($character === ')' && --$depth === 0) {
				return $index;
			}
		}

		return null;
	}


	/**
	 * Separates the custom property name from an optional fallback at the outermost comma.
	 *
	 * @param string $arguments
	 * @return array{string, string|null}|null
	 */
	protected function splitVarArguments(string $arguments): ?array {
		$length = strlen($arguments);
		$depth = 0;
		$quote = '';

		for ($index = 0; $index < $length; $index++) {
			$character = $arguments[ $index ];

			if ($character === '\\') {
				// Keep escaped delimiters inside the argument instead of treating them as syntax.
				$index++;
				continue;
			}

			if ($quote !== '') {
				$quote = $character === $quote ? '' : $quote;
				continue;
			}

			if ($character === '"' || $character === "'") {
				$quote = $character;
			}
			elseif ($character === '(' || $character === '[') {
				$depth++;
			}
			elseif ($character === ')' || $character === ']') {
				if (--$depth < 0) {
					return null;
				}
			}
			elseif ($character === ',' && $depth === 0) {
				$name = trim(substr($arguments, 0, $index));
				return [$name, trim(substr($arguments, $index + 1))];
			}
		}

		if ($depth !== 0 || $quote !== '') {
			return null;
		}

		$name = trim($arguments);
		return [$name, null];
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

		if (preg_match('~^(\d+)(?:\.\d+)?(px|%)$~', $this->resolveCustomPropertyReferences($styles['width'], $variables) ?? '', $match)) {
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

		// Rebuild each retained rule in layer order, resolving variables before wrapping its conditions again.
		foreach ($kept as ['conditions' => $conditions, 'css' => $content, 'selector' => $selector]) {
			if ($selector !== null) {
				$declarations = [];

				// Resolve with document-level variables because preserved CSS remains active for future runtime matches.
				foreach ($content as [$name, $value]) {
					$value = $this->resolveCustomPropertyReferences($value, $variables);
					if ($value !== null) {
						$declarations[] = $name . ': ' . $value . ' !important';
					}
				}

				if ($declarations === []) {
					// A rule whose variables cannot be resolved must not produce an invalid empty rule.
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
			// Fragments without a head still need one so retained CSS has a valid destination.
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
