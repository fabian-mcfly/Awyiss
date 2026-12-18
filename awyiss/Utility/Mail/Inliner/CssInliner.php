<?php declare(strict_types=1);


namespace Awyiss\Utility\Mail\Inliner;


use Dom\Element;
use Dom\HTMLDocument;
use InvalidArgumentException;


/**
 * Inlines CSS for e-mails: supports @layer, @scope, nesting, :is(), :where(), :not(), :has() and var().
 *
 * Everything which cannot be inlined (@media, :hover, ...) is kept in a <style> element, with !important to override inline styles.
 * Because !important would also let rules win which lose in the original cascade, the cascade is evaluated for every condition, and only
 * the declarations taking effect are written. They are assigned to the elements with generated classes, so no @scope is necessary.
 */
readonly class CssInliner {
	/**
	 * Prefix of the generated classes for conditional styles
	 *
	 * @var string
	 */
	protected const string CLASS_PREFIX = 'MailRule-';
	/**
	 * Parent selector of all rules directly inside @scope. Selectors without a reference to the scope only match descendants of the
	 * scope root, without gaining specificity. That is the same as nesting them in this selector.
	 *
	 * @var string
	 */
	protected const string SCOPE_PARENT = ':where(:scope)';


	/**
	 * @param \Awyiss\Utility\Mail\Inliner\CssParser $parser
	 * @param \Awyiss\Utility\Mail\Inliner\SelectorMatcher $matcher
	 * @param \Awyiss\Utility\Mail\Inliner\ShorthandExpander $expander
	 * @param \Awyiss\Utility\Mail\Inliner\MediaQueryConverter $mediaQueryConverter
	 */
	public function __construct(
		protected CssParser $parser = new CssParser(),
		protected SelectorMatcher $matcher = new SelectorMatcher(),
		protected ShorthandExpander $expander = new ShorthandExpander(),
		protected MediaQueryConverter $mediaQueryConverter = new MediaQueryConverter(),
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

		$sheet = ['rules' => [], 'conditionalRules' => [], 'conditions' => [], 'kept' => [], 'layers' => []];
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

		$this->keepUnmatchedConditionalRules($document, $sheet);

		// Apply the collected CSS to the document
		$blocks = [];
		$rootVariables = $this->applyCascadeToElementTree($document->documentElement, $sheet, [], [], $blocks);

		// Write the remaining non-inlinable CSS into a <style> element
		$this->writeStyleElement($document, $sheet, $blocks, $rootVariables, $nonce);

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
	 * @param array{rules: array[], conditionalRules: array[], conditions: array[], kept: array[], layers: array<string, int>} $sheet
	 * @param array<int> $layer Order numbers of the surrounding layers
	 * @param string $layerName
	 * @param string $parent Surrounding selector list (nesting)
	 * @param array<string> $conditions Surrounding @media / @supports / @scope preludes
	 * @param array<array{prelude: string, roots: array[], limits: array[]}> $scopes Surrounding scopes which can be evaluated statically
	 * @return void
	 */
	protected function collectCss(
		string $css,
		array &$sheet,
		array $layer = [],
		string $layerName = '',
		string $parent = '',
		array $conditions = [],
		array $scopes = [],
	): void {
		$declarations = [];

		// Process top-level CSS items in source order so the cascade order survives recursive traversal.
		foreach ($this->parser->parseTopLevelItems($css) as [$prelude, $body]) {
			if (!str_starts_with($prelude, '@')) {
				if ($body !== null) {
					// Declarations collected before a nested block must be emitted first; otherwise the recursive call would
					// change source order.
					$this->addRule($sheet, $parent, $declarations, $layer, $conditions, $scopes);
					$declarations = [];
					// The nested selector becomes the parent context for all rules inside this block.
					$this->collectCss(
						$body,
						$sheet,
						$layer,
						$layerName,
						$this->combineNestedSelectors($prelude, $parent),
						$conditions,
						$scopes,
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
						$this->collectCss($body, $sheet, $path, $fullName, $parent, $conditions, $scopes);
					}
				}
			}
			elseif (in_array($atRule, ['media', 'supports', 'container'], true) && $body !== null) {
				// Conditional rules cannot be applied statically, so collect their contents and retain the condition for later output.
				$condition = $atRule === 'media' ? $this->mediaQueryConverter->convert($prelude) : $prelude;
				$this->collectCss($body, $sheet, $layer, $layerName, $parent, [...$conditions, $condition], $scopes);
			}
			elseif ($atRule === 'scope' && $body !== null) {
				[$scopePrelude, $scope] = $this->parseScope($parameters, $parent);
				// A scope which cannot be evaluated statically is only a condition, so its rules are kept for later output.
				$this->collectCss(
					$body,
					$sheet,
					$layer,
					$layerName,
					static::SCOPE_PARENT,
					[...$conditions, $scopePrelude],
					$scope === null ? $scopes : [...$scopes, $scope],
				);
			}
			else {
				// Unsupported or declaration-style at-rules must remain in the stylesheet instead of being applied inline.
				$css = $body === null ? $prelude . ';' : $prelude . ' {' . $body . '}';
				$sheet['kept'][] = ['layer' => $layer, 'conditions' => $conditions, 'css' => $css, 'selector' => null];
			}
		}

		// Emit declarations left at the end of this scope after all nested blocks have been processed.
		$this->addRule($sheet, $parent, $declarations, $layer, $conditions, $scopes);
	}


	/**
	 * Parses the parameters of @scope, e.g. "(.card) to (.content)".
	 *
	 * @param string $parameters
	 * @param string $parent Surrounding selector list
	 * @return array{string, array{prelude: string, roots: array[], limits: array[]}|null} Prelude for the output, and the compiled scope.
	 *   The scope is null if it cannot be evaluated statically.
	 */
	protected function parseScope(string $parameters, string $parent): array {
		// The recursive group keeps functional pseudo-classes like :is() inside the parentheses intact.
		$pattern = '~^(?<roots>\((?:[^()]++|(?&roots))*\))(?:\s*to\s*(?<limits>\((?:[^()]++|(?&roots))*\)))?$~s';
		if (!preg_match($pattern, trim($parameters), $match)) {
			// Without a root selector, the scope depends on the position of the <style> element.
			return [trim('@scope ' . $parameters), null];
		}

		$roots = substr($match['roots'], 1, -1);
		if ($parent === static::SCOPE_PARENT || str_contains($roots, '&')) {
			// Roots are only relative to an outer scope. Inside a style rule, they have to refer to it explicitly.
			$roots = $this->combineNestedSelectors($roots, $parent === '' ? ':scope' : $parent);
		}

		$prelude = '@scope (' . $roots . ')';
		$limits = '';
		if (isset($match['limits'])) {
			$limits = substr($match['limits'], 1, -1);
			$prelude .= ' to (' . $limits . ')';
			// Limits are relative to the root of their own scope.
			$limits = $this->combineNestedSelectors($limits, static::SCOPE_PARENT);
		}

		try {
			$scope = [
				'prelude' => $prelude,
				'roots' => array_map($this->matcher->compile(...), $this->matcher->splitList($roots)),
				'limits' => array_map($this->matcher->compile(...), $this->matcher->splitList($limits)),
			];
		}
		catch (InvalidArgumentException) {
			return [$prelude, null];
		}

		$isDynamic = array_any([...$scope['roots'], ...$scope['limits']], static function (array $selector): bool {
			return $selector['dynamic'];
		});

		return [$prelude, $isDynamic ? null : $scope];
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
				if ($parent === self::SCOPE_PARENT && preg_match('~:scope(?![\w-])~i', $item)) {
					// The selector already defines its relation to the scope root.
					return $item;
				}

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
	 * @param array{rules: array[], conditionalRules: array[], conditions: array[], kept: array[], layers: array<string, int>} $sheet
	 * @param string $selectorList
	 * @param array<array{string, string, bool}> $declarations
	 * @param array<int> $layer
	 * @param array<string> $conditions
	 * @param array<array{prelude: string, roots: array[], limits: array[]}> $scopes
	 * @return void
	 */
	protected function addRule(
		array &$sheet,
		string $selectorList,
		array $declarations,
		array $layer,
		array $conditions,
		array $scopes,
	): void {
		if ($selectorList === '' || $declarations === []) {
			return;
		}

		// Static scopes are evaluated while matching, so only the other conditions have to be evaluated at runtime.
		$runtimeConditions = array_values(array_diff($conditions, array_column($scopes, 'prelude')));
		$hasRuntimeScope = array_any($runtimeConditions, static function (string $condition): bool {
			return str_starts_with($condition, '@scope');
		});

		// Compile each selector separately so one unsupported selector does not discard valid selectors in the same list.
		foreach ($this->matcher->splitList($selectorList) as $selector) {
			try {
				$compiled = $this->matcher->compile($selector);
			}
			catch (InvalidArgumentException) {
				$compiled = null;
			}

			$rule = [
				'selector' => $compiled,
				'specificity' => $compiled['specificity'] ?? 0,
				'declarations' => $declarations,
				'layer' => $layer,
				'scopes' => $scopes,
				// Both lists share one counter, because static and conditional rules take part in the same cascade.
				'order' => count($sheet['rules']) + count($sheet['conditionalRules']),
			];

			if ($compiled !== null && $runtimeConditions === []) {
				// Selectors without runtime conditions can be applied during this pass over the document.
				$sheet['rules'][] = $rule;

				if (!$compiled['dynamic']) {
					continue;
				}
			}

			$suffix = '';
			if ($compiled !== null && $compiled['dynamic'] && $scopes !== []) {
				// Mail clients do not support @scope, so the static part of the selector is matched here.
				[$compiled, $suffix] = $this->splitDynamicSelector($selector) ?? [$compiled, ''];
			}

			if ($compiled === null || $compiled['dynamic'] || $hasRuntimeScope) {
				$sheet['kept'][] = ['layer' => $layer, 'conditions' => $conditions, 'css' => $declarations, 'selector' => $selector];
				continue;
			}

			$condition = ['preludes' => $runtimeConditions, 'suffix' => $suffix];
			$index = array_search($condition, $sheet['conditions'], true);
			if ($index === false) {
				$index = count($sheet['conditions']);
				$sheet['conditions'][] = $condition;
			}

			$sheet['conditionalRules'][] = ['selector' => $compiled, 'condition' => $index, 'source' => $selector] + $rule;
		}
	}


	/**
	 * Separates the dynamic pseudo-classes and pseudo-elements at the end of a selector, e.g. ".menu a:hover" into ".menu a" and ":hover".
	 *
	 * @param string $selector
	 * @return array{array, string}|null Compiled static selector and the dynamic suffix, null if the selector cannot be separated
	 */
	protected function splitDynamicSelector(string $selector): ?array {
		$suffix = '';
		// The lookbehind prevents splitting "::before" between its colons and splitting at escaped colons in class names.
		$pattern = '~^(?<base>.*)(?<![:\\\\])(?<pseudo>::?[\w-]+(?<argument>\((?:[^()]++|(?&argument))*\))?)$~s';

		while (preg_match($pattern, $selector, $match)) {
			$selector = $match['base'];
			$suffix = $match['pseudo'] . $suffix;

			// Outside of @scope, :scope would represent the root element.
			if (preg_match('~:scope(?![\w-])~i', $suffix)) {
				return null;
			}

			try {
				// Without another simple selector next to it, the pseudo-class belongs to an implicit universal selector.
				$compiled = $this->matcher->compile(preg_match('~(?:^|[\s>+\~])$~', $selector) ? $selector . '*' : $selector);
			}
			catch (InvalidArgumentException) {
				return null;
			}

			if (!$compiled['dynamic']) {
				return [$compiled, $suffix];
			}
		}

		return null;
	}


	/**
	 * Keeps conditional rules without a matching element unchanged, because they can target markup which is added by a mail client.
	 *
	 * @param \Dom\HTMLDocument $document
	 * @param array{rules: array[], conditionalRules: array[], conditions: array[], kept: array[], layers: array<string, int>} $sheet
	 * @return void
	 */
	protected function keepUnmatchedConditionalRules(HTMLDocument $document, array &$sheet): void {
		$elements = iterator_to_array($document->querySelectorAll('*'));

		foreach ($sheet['conditionalRules'] as $rule) {
			if (
				// Scoped rules depend on markup of the document itself.
				$rule['scopes'] === []
				&& !array_any($elements, function (Element $element) use ($rule): bool {
					return $this->matcher->matches($element, $rule['selector']);
				})
			) {
				$sheet['kept'][] = [
					'layer' => $rule['layer'],
					'conditions' => $sheet['conditions'][ $rule['condition'] ]['preludes'],
					'css' => $rule['declarations'],
					'selector' => $rule['source'],
				];
			}
		}
	}


	/**
	 * Applies the cascade to an element and its descendants. Walks top down because custom properties are inherited.
	 *
	 * @param \Dom\Element $element
	 * @param array{rules: array[], conditionalRules: array[], conditions: array[]} $sheet
	 * @param array<string, string> $inheritedVariables Inherited custom properties
	 * @param array<int, array<string, string>> $conditionalVariables Inherited custom properties per condition, if they differ
	 * @param array<string, array> $blocks Collected conditional styles, see collectConditionalStyles()
	 * @return array<string, string> Custom properties of this element
	 */
	protected function applyCascadeToElementTree(
		Element $element,
		array $sheet,
		array $inheritedVariables,
		array $conditionalVariables,
		array &$blocks,
	): array {
		$entries = [];

		// Convert every matching stylesheet declaration into a sortable cascade entry.
		foreach ($sheet['rules'] as $rule) {
			array_push($entries, ...$this->getCascadeEntries($element, $rule));
		}

		// Parse inline styles into the same entries so the sorter can apply their higher inline precedence consistently.
		foreach ($this->parser->parseTopLevelItems($this->parser->stripComments($element->getAttribute('style') ?? '')) as [$statement]) {
			$declaration = $this->parser->parseDeclaration($statement);
			if ($declaration !== null) {
				[$name, $value, $important] = $declaration;
				$entries[] = [$important, true, [], 0, PHP_INT_MAX, PHP_INT_MAX, $name, $value, false];
			}
		}

		// Sort by ascending cascade priority so later declarations overwrite earlier ones.
		usort($entries, $this->compareCascadeEntries(...));

		$styles = [];

		// Reinsert declarations in sorted order; removing an existing name preserves the winning declaration's position.
		foreach ($entries as [6 => $name, 7 => $value]) {
			unset($styles[ $name ]);
			$styles[ $name ] = $value;
		}

		// Local custom properties override inherited values for this element and its descendants.
		$variables = array_merge($inheritedVariables, $this->getCustomProperties($entries));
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

		$conditionalVariables = $this->collectConditionalStyles(
			$element,
			$sheet,
			$entries,
			$variables,
			$inheritedVariables,
			$conditionalVariables,
			$blocks,
		);

		// Only traverse renderable HTML content; metadata, scripts, and styles must not be modified as HTML content.
		foreach ($element->childNodes as $child) {
			if ($child instanceof Element && !in_array($child->localName, ['head', 'script', 'style'], true)) {
				$this->applyCascadeToElementTree($child, $sheet, $variables, $conditionalVariables, $blocks);
			}
		}

		return $variables;
	}


	/**
	 * Evaluates the cascade of an element once for every condition and collects the declarations which differ from the inlined styles.
	 *
	 * Each block holds the declarations of one rule for all elements with the same result.
	 *
	 * @param \Dom\Element $element
	 * @param array{conditionalRules: array[], conditions: array[]} $sheet
	 * @param array<array> $entries Sorted cascade entries of the static rules
	 * @param array<string, string> $variables Custom properties of the element without any condition
	 * @param array<string, string> $inheritedVariables Custom properties of the parent without any condition
	 * @param array<int, array<string, string>> $conditionalVariables Custom properties of the parent per condition, if they differ
	 * @param array<string, array{condition: int, entry: array, declarations: array[], elements: array<\Dom\Element>}> $blocks
	 * @return array<int, array<string, string>> Custom properties of the element per condition, if they differ
	 */
	protected function collectConditionalStyles(
		Element $element,
		array $sheet,
		array $entries,
		array $variables,
		array $inheritedVariables,
		array $conditionalVariables,
		array &$blocks,
	): array {
		$conditionalEntries = [];
		foreach ($sheet['conditionalRules'] as $rule) {
			foreach ($this->getCascadeEntries($element, $rule, true) as $entry) {
				$conditionalEntries[ $rule['condition'] ][] = $entry;
			}
		}

		$result = [];

		// A condition can also affect an element without own rules, because the element inherits changed custom properties.
		foreach (array_keys($conditionalEntries + $conditionalVariables) as $condition) {
			$suffix = $sheet['conditions'][ $condition ]['suffix'];
			// The styles of an element do not compete with those of its pseudo-elements.
			$isPseudoElement = preg_match('~::|:(?:before|after|first-line|first-letter)(?![\w-])~', $suffix) === 1;

			$candidates = [...($isPseudoElement ? [] : $entries), ...($conditionalEntries[ $condition ] ?? [])];
			usort($candidates, $this->compareCascadeEntries(...));

			$currentVariables = array_merge(
				$suffix === '' ? $conditionalVariables[ $condition ] ?? $inheritedVariables : $variables,
				$this->getCustomProperties($candidates),
			);

			// A dynamic suffix describes the state of this element only, so descendants cannot be selected with it.
			if ($suffix === '' && array_diff_assoc($currentVariables, $variables) !== []) {
				$result[ $condition ] = $currentVariables;
			}

			$declarations = [];
			$priorities = [];
			foreach ($this->findChangedEntries($candidates, $variables, $currentVariables) as $entry) {
				$key = serialize(array_slice($entry, 0, 6));
				$declarations[ $key ][] = [$entry[6], $entry[7]];
				$priorities[ $key ] = $entry;
			}

			foreach ($declarations as $key => $group) {
				$blockKey = serialize([$condition, $key, $group]);
				$blocks[ $blockKey ] ??= [
					'condition' => $condition,
					'entry' => $priorities[ $key ],
					'declarations' => $group,
					'elements' => [],
				];
				$blocks[ $blockKey ]['elements'][] = $element;
			}
		}

		return $result;
	}


	/**
	 * Reduces the sorted entries of a condition to those which are necessary to turn the inlined styles into the result of the cascade.
	 *
	 * @param array<array> $entries Sorted cascade entries
	 * @param array<string, string> $variables Custom properties without the condition
	 * @param array<string, string> $currentVariables Custom properties with the condition
	 * @return array<array> Entries with resolved values
	 */
	protected function findChangedEntries(array $entries, array $variables, array $currentVariables): array {
		$changed = [];

		foreach ($entries as $entry) {
			[6 => $name, 7 => $value, 8 => $isConditional] = $entry;

			// All references are resolved, so custom properties have no effect in the output.
			if (str_starts_with($name, '--')) {
				continue;
			}

			$entry[7] = $this->resolveCustomPropertyReferences($value, $currentVariables);
			if ($isConditional && $entry[7] === null) {
				continue;
			}

			$isNecessary = $isConditional || $entry[7] !== $this->resolveCustomPropertyReferences($value, $variables);

			foreach ($changed as $index => [6 => $changedName]) {
				if ($this->expander->covers($name, $changedName)) {
					// The earlier declaration loses completely.
					unset($changed[ $index ]);
				}
				elseif ($this->expander->overlaps($name, $changedName)) {
					// The earlier declaration loses partly, so the winning part has to be repeated after it.
					$isNecessary = true;
				}
			}

			if ($isNecessary && $entry[7] !== null) {
				$changed[] = $entry;
			}
		}

		return $changed;
	}


	/**
	 * Converts the declarations of a rule into cascade entries, if the rule matches the element.
	 *
	 * @param \Dom\Element $element
	 * @param array{selector: array, specificity: int, declarations: array[], layer: array<int>, scopes: array[], order: int} $rule
	 * @param bool $isConditional
	 * @return array<array{bool, bool, array<int>, int, int, int, string, string, bool}> Important, inline, layer, specificity,
	 *   proximity, order, property name, value, conditional
	 */
	protected function getCascadeEntries(Element $element, array $rule, bool $isConditional = false): array {
		$proximity = $this->getRuleProximity($element, $rule);
		if ($proximity === null) {
			return [];
		}

		return array_map(static function (array $declaration) use ($rule, $proximity, $isConditional): array {
			[$name, $value, $important] = $declaration;

			return [$important, false, $rule['layer'], $rule['specificity'], $proximity, $rule['order'], $name, $value, $isConditional];
		}, $rule['declarations']);
	}


	/**
	 * Compares the cascade priority of two entries. Entries of the same rule are equal, so a stable sort keeps their order.
	 *
	 * @param array $a
	 * @param array $b
	 * @return int
	 */
	protected function compareCascadeEntries(array $a, array $b): int {
		// Important declarations reverse layer order, while inline declarations outrank stylesheet declarations.
		return $a[0] <=> $b[0]
			?: $a[1] <=> $b[1]
				?: $this->compareLayers($a[2], $b[2]) * ($a[0] ? -1 : 1)
					?: $a[3] <=> $b[3]
						// The closer scope root wins, so the smaller distance has to be sorted last
						?: $b[4] <=> $a[4]
							?: $a[5] <=> $b[5];
	}


	/**
	 * @param array<array> $entries Sorted cascade entries
	 * @return array<string, string>
	 */
	protected function getCustomProperties(array $entries): array {
		return array_filter(array_column($entries, 7, 6), static function (string $name): bool {
			return str_starts_with($name, '--');
		}, ARRAY_FILTER_USE_KEY);
	}


	/**
	 * Matches a rule against an element and returns the distance to the closest scope root for which the selector matches.
	 *
	 * @param \Dom\Element $element
	 * @param array{selector: array, scopes: array[]} $rule
	 * @return int|null PHP_INT_MAX for rules outside of @scope, null if the rule does not match
	 */
	protected function getRuleProximity(Element $element, array $rule): ?int {
		if ($rule['scopes'] === []) {
			return $this->matcher->matches($element, $rule['selector']) ? PHP_INT_MAX : null;
		}

		foreach ($this->findScopeRoots($element, $rule['scopes']) as $distance => $root) {
			if ($this->matcher->matches($element, $rule['selector'], null, $root)) {
				return $distance;
			}
		}

		return null;
	}


	/**
	 * Finds all roots of the innermost scope which contain the element, beginning with the closest one.
	 *
	 * @param \Dom\Element $element
	 * @param array<array{prelude: string, roots: array[], limits: array[]}> $scopes From the outermost to the innermost scope
	 * @return iterable<int, \Dom\Element> Number of generations between element and root => root
	 */
	protected function findScopeRoots(Element $element, array $scopes): iterable {
		$scope = array_pop($scopes);
		$distance = 0;

		for ($root = $element; $root instanceof Element; $root = $root->parentNode, $distance++) {
			if ($this->isScopeRoot($root, $scope['roots'], $scopes) && !$this->isBeyondScopeLimit($element, $root, $scope['limits'])) {
				yield $distance => $root;
			}
		}
	}


	/**
	 * @param \Dom\Element $element
	 * @param array<array> $selectors
	 * @param array<array{prelude: string, roots: array[], limits: array[]}> $outerScopes
	 * @return bool
	 */
	protected function isScopeRoot(Element $element, array $selectors, array $outerScopes): bool {
		if ($outerScopes === []) {
			return $this->matcher->matchesAny($element, $selectors);
		}

		// The root of a nested scope has to be part of the outer scope, and :scope in its selector represents the outer root.
		foreach ($this->findScopeRoots($element, $outerScopes) as $outerRoot) {
			if ($this->matcher->matchesAny($element, $selectors, $outerRoot)) {
				return true;
			}
		}

		return false;
	}


	/**
	 * Checks whether the element or one of its ancestors up to the scope root is a limit. Limits are not part of the scope themselves.
	 *
	 * @param \Dom\Element $element
	 * @param \Dom\Element $root
	 * @param array<array> $limits
	 * @return bool
	 */
	protected function isBeyondScopeLimit(Element $element, Element $root, array $limits): bool {
		for ($node = $element; $node instanceof Element; $node = $node->parentNode) {
			if ($this->matcher->matchesAny($node, $limits, $root)) {
				return true;
			}

			if ($node->isSameNode($root)) {
				break;
			}
		}

		return false;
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

		$width = $this->resolveCustomPropertyReferences($styles['width'], $variables) ?? '';

		if (!preg_match('~^(\d+(?:\.\d+)?)(px|%)$~', $width, $match)) {
			return;
		}

		if ($match[2] === 'px') {
			// Pixel values have to be integers in HTML attributes, so use the closest one
			$element->setAttribute('width', (string)(int)round((float)$match[1]));
		}
		elseif ($element->localName !== 'img') {
			// <img width> only accepts pixels. Percentages keep their decimals, otherwise the columns of a row do not add up.
			$element->setAttribute('width', $match[1] . '%');
		}
	}


	/**
	 * Writes all CSS which cannot be inlined back into the <head>.
	 *
	 * @param \Dom\HTMLDocument $document
	 * @param array{conditions: array[], kept: array[]} $sheet
	 * @param array<string, array{condition: int, entry: array, declarations: array[], elements: array<\Dom\Element>}> $blocks
	 * @param array<string, string> $variables
	 * @param string|null $nonce CSP nonce written onto the generated <style> element, if any
	 * @return void
	 * @throws \DOMException
	 */
	protected function writeStyleElement(HTMLDocument $document, array $sheet, array $blocks, array $variables, ?string $nonce): void {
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

		$css .= $this->buildConditionalCss($sheet, $blocks);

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


	/**
	 * Builds the CSS of all conditional styles and assigns the generated classes to the elements.
	 *
	 * All selectors have the same specificity, so the order of the rules expresses their priority in the original cascade.
	 *
	 * @param array{conditions: array[]} $sheet
	 * @param array<string, array{condition: int, entry: array, declarations: array[], elements: array<\Dom\Element>}> $blocks
	 * @return string
	 */
	protected function buildConditionalCss(array $sheet, array $blocks): string {
		usort($blocks, function (array $a, array $b): int {
			return $this->compareCascadeEntries($a['entry'], $b['entry']) ?: $a['condition'] <=> $b['condition'];
		});

		$merged = [];

		foreach ($blocks as $block) {
			$last = array_key_last($merged);

			if (
				$last !== null
				&& $merged[ $last ]['condition'] === $block['condition']
				&& $merged[ $last ]['declarations'] === $block['declarations']
			) {
				// No other rule is between both blocks, so they can share one class without changing the cascade.
				array_push($merged[ $last ]['elements'], ...$block['elements']);
				continue;
			}

			$merged[] = $block;
		}

		$css = '';

		foreach ($merged as $index => ['condition' => $condition, 'declarations' => $declarations, 'elements' => $elements]) {
			$className = static::CLASS_PREFIX . ($index + 1);
			['preludes' => $preludes, 'suffix' => $suffix] = $sheet['conditions'][ $condition ];

			foreach ($elements as $element) {
				$element->setAttribute('class', trim($element->getAttribute('class') . ' ' . $className));
			}

			$content = implode(' ', array_map(static function (array $declaration): string {
				return $declaration[0] . ': ' . $declaration[1] . ' !important;';
			}, $declarations));
			$content = '.' . $className . $suffix . ' { ' . $content . ' }';

			// Conditions were collected from outermost to innermost and must be wrapped in reverse order.
			foreach (array_reverse($preludes) as $prelude) {
				$content = $prelude . ' { ' . $content . ' }';
			}

			$css .= $content . "\n";
		}

		return $css;
	}
}
