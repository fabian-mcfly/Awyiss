<?php declare(strict_types=1);


namespace Awyiss\Utility\Mail\Inliner;


use Dom\Element;
use InvalidArgumentException;


/**
 * Matches CSS selectors against DOM elements and calculates their specificity (Selectors Level 4, static subset).
 */
readonly class SelectorMatcher {
	/**
	 * @param \Awyiss\Utility\Mail\Inliner\CssParser $parser
	 */
	public function __construct(protected CssParser $parser = new CssParser()) {
	}


	/**
	 * Converts one CSS selector into the internal representation used by the matcher.
	 *
	 * The selector must not contain a comma at its outermost level; use splitList() before calling this method for selector lists.
	 * The result contains selector parts from left to right. Each part stores its leading combinator and the simple selectors it contains.
	 * "specificity" is represented as one integer using the weights ID = 1,000,000, class/attribute/pseudo-class = 1,000, and type = 1.
	 * "dynamic" is true when the selector depends on runtime state or cannot be represented by an element style, such as :hover or ::before
	 *
	 * @param string $selector
	 * @return array{parts: array<array{string, array[]}>, specificity: int, dynamic: bool}
	 * @throws \InvalidArgumentException If the selector cannot be parsed.
	 * @see https://regex101.com/r/lIv9nM/1
	 */
	public function compile(string $selector): array {
		// The identifier accepts normal names, escaped characters, hexadecimal escapes, and non-ASCII characters.
		$ident = '(?:\\\\[0-9a-fA-F]{1,6}\s?|\\\\.|[\w-]|[^\x00-\x7F])+';
		/**
		 * Match exactly one selector token. The recursive argument group allows nested functional pseudo-classes.
		 * \G forces every match to start where the previous one ended, so unsupported selector text cannot be skipped.
		 *
		 * @noinspection RegExpRedundantEscape
		 */
		$pattern = '~\G(?:(?<combinator>\s*[>+\~]\s*|\s+)|(?<id>#' . $ident . ')|(?<class>\.' . $ident . ')'
			. '|(?<attribute>\[\s*(?<attrName>' . $ident . ')\s*(?:(?<operator>[\~|^$*]?=)\s*'
			. '(?<attrValue>"(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\'|' . $ident . ')\s*(?<flag>[iIsS])?)?\s*\])'
			. '|(?<pseudo>::?' . $ident . ')(?<argument>\((?:[^()]++|(?&argument))*\))?'
			. '|(?<type>\*|' . $ident . '))~u'
		;

		$selector = trim($selector);
		$parts = [];
		// The combinator belongs to the part on its right, but is collected while scanning the part on its left.
		$combinator = '';
		$compound = [];
		// Keep specificity as a sortable integer because the three selector weights cannot overlap.
		$specificity = 0;
		// Dynamic selectors must remain in a style block instead of being copied to an element's style attribute.
		$dynamic = false;
		$offset = 0;

		$length = strlen($selector);
		while ($offset < $length) {
			if (!preg_match($pattern, $selector, $match, PREG_UNMATCHED_AS_NULL, $offset)) {
				throw new InvalidArgumentException('Unsupported selector: ' . $selector);
			}

			// Advance the cursor by the complete token, including whitespace used as a descendant combinator.
			$offset += strlen($match[0]);

			if ($match['combinator'] !== null) {
				if ($compound !== []) {
					// A combinator ends the compound selector collected on its left and starts a new one on its right.
					$parts[] = [$combinator, $compound];
					$compound = [];
				}

				$combinator = trim($match['combinator']) ?: ' ';
			}
			elseif ($match['id'] !== null) {
				// IDs have the highest specificity and are stored without the leading hash.
				$compound[] = ['id', $this->unescape(substr($match['id'], 1))];
				$specificity += 1_000_000;
			}
			elseif ($match['class'] !== null) {
				// Classes are stored without the leading dot so matching can compare them directly with class tokens.
				$compound[] = ['class', $this->unescape(substr($match['class'], 1))];
				$specificity += 1_000;
			}
			elseif ($match['attribute'] !== null) {
				// Attribute values may be quoted; remove the CSS quotes before matching DOM attributes.
				$value = $match['attrValue'] === null ? '' : $this->unescape(trim($match['attrValue'], '"\''));
				$flag = strtolower($match['flag'] ?? '');
				// Keep the operator and comparison flag with the attribute test because they affect matching semantics.
				$compound[] = ['attribute', $this->unescape($match['attrName']), $match['operator'], $value, $flag];
				$specificity += 1_000;
			}
			elseif ($match['pseudo'] !== null) {
				// Pseudo-class arguments are compiled recursively because they contain complete selectors of their own.
				$argument = $match['argument'] === null ? null : substr($match['argument'], 1, -1);
				[$test, $weight, $isDynamic] = $this->compilePseudo(strtolower($match['pseudo']), $argument);
				$compound[] = $test;
				$specificity += $weight;
				// A dynamic nested selector makes the complete selector unsuitable for direct inlining.
				$dynamic = $dynamic || $isDynamic;
			}
			else {
				// Universal selectors have no type specificity; every other element name contributes one type unit.
				$compound[] = ['type', strtolower($this->unescape($match['type']))];
				$specificity += $match['type'] === '*' ? 0 : 1;
			}
		}

		if ($compound === []) {
			throw new InvalidArgumentException('Unsupported selector: ' . $selector);
		}

		$parts[] = [$combinator, $compound];

		return ['parts' => $parts, 'specificity' => $specificity, 'dynamic' => $dynamic];
	}


	/**
	 * Splits a selector list at its top level commas.
	 *
	 * @param string $list
	 * @return array<string>
	 */
	public function splitList(string $list): array {
		return array_map(static function (array $chunk): string {
			return trim($chunk[0]);
		}, $this->parser->splitTopLevelChunks($list, [',']));
	}


	/**
	 * @param \Dom\Element $element
	 * @param array{parts: array<array{string, array[]}>} $selector
	 * @param \Dom\Element|null $anchor Reference element of a relative selector inside :has()
	 * @param \Dom\Element|null $scope Element represented by :scope, the root element if null
	 * @return bool
	 */
	public function matches(Element $element, array $selector, ?Element $anchor = null, ?Element $scope = null): bool {
		return $this->matchesFrom($element, $selector['parts'], count($selector['parts']) - 1, $anchor, $scope);
	}


	/**
	 * Matches right to left with backtracking while traversing related elements lazily.
	 *
	 * @param \Dom\Element $element
	 * @param array<array{string, array[]}> $parts
	 * @param int $index
	 * @param \Dom\Element|null $anchor
	 * @param \Dom\Element|null $scope
	 * @return bool
	 */
	protected function matchesFrom(Element $element, array $parts, int $index, ?Element $anchor, ?Element $scope): bool {
		[$combinator, $compound] = $parts[ $index ];

		// Matching from right to left lets the final selector part identify candidates before checking their ancestors.
		if (
			array_any($compound, function ($test) use ($element, $scope) {
				return !$this->test($element, $test, $scope);
			})
		) {
			return false;
		}

		if ($index === 0 && $anchor === null) {
			return true;
		}

		/** @noinspection PhpLoopCanBeConvertedToArrayAnyInspection */
		foreach ($this->related($element, $combinator ?: ' ') as $candidate) {
			if ($index === 0 ? $candidate->isSameNode($anchor) : $this->matchesFrom($candidate, $parts, $index - 1, $anchor, $scope)) {
				return true;
			}
		}

		return false;
	}


	/**
	 * Returns the elements which can stand left of the given combinator.
	 *
	 * @param \Dom\Element $element
	 * @param string $combinator
	 * @return iterable<\Dom\Element>
	 */
	protected function related(Element $element, string $combinator): iterable {
		$sibling = $combinator === '+' || $combinator === '~';
		$node = $sibling ? $element->previousSibling : $element->parentNode;

		while ($node !== null) {
			if ($node instanceof Element) {
				yield $node;

				// Child and adjacent-sibling combinators accept only the first related element.
				if ($combinator === '+' || $combinator === '>') {
					return;
				}
			}

			$node = $sibling ? $node->previousSibling : $node->parentNode;
		}
	}


	/**
	 * @param \Dom\Element $element
	 * @param array $test
	 * @param \Dom\Element|null $scope
	 * @return bool
	 */
	protected function test(Element $element, array $test, ?Element $scope): bool {
		// Compiled tests use a shared first value so each selector feature can dispatch to its matching implementation.
		return match ($test[0]) {
			'type' => $test[1] === '*' || strtolower($element->nodeName) === $test[1],
			'id' => $element->getAttribute('id') === $test[1],
			'class' => in_array($test[1], preg_split('~\s+~', $element->getAttribute('class') ?? '', -1, PREG_SPLIT_NO_EMPTY), true),
			'attribute' => $this->testAttribute($element, $test[1], $test[2], $test[3], $test[4]),
			'root' => !$element->parentNode instanceof Element,
			// Outside of @scope, :scope represents the root element
			'scope' => $scope === null ? !$element->parentNode instanceof Element : $element->isSameNode($scope),
			'empty' => $element->childElementCount === 0 && trim($element->textContent) === '',
			'link' => in_array($element->nodeName, ['a', 'area'], true) && $element->hasAttribute('href'),
			'nth' => $this->testNth($element, $test[1], $test[2], $test[3], $test[4]),
			'is' => $this->matchesAny($element, $test[1], $scope),
			'not' => !$this->matchesAny($element, $test[1], $scope),
			'has' => $this->has($element, $test[1], $scope),
			default => false,
		};
	}


	/**
	 * @param \Dom\Element $element
	 * @param array<array> $selectors
	 * @param \Dom\Element|null $scope Element represented by :scope, the root element if null
	 * @return bool
	 */
	public function matchesAny(Element $element, array $selectors, ?Element $scope = null): bool {
		return array_any($selectors, function ($selector) use ($element, $scope) {
			return $this->matches($element, $selector, null, $scope);
		});
	}


	/**
	 * @param \Dom\Element $element
	 * @param array<array> $selectors Relative selectors
	 * @param \Dom\Element|null $scope
	 * @return bool
	 */
	protected function has(Element $element, array $selectors, ?Element $scope): bool {
		foreach ($selectors as $selector) {
			// Relative sibling selectors must search the parent's subtree, not only the element's descendants.
			$sibling = in_array($selector['parts'][0][0], ['+', '~'], true);
			$container = $sibling && $element->parentNode instanceof Element ? $element->parentNode : $element;

			foreach ($container->querySelectorAll('*') as $candidate) {
				if ($this->matches($candidate, $selector, $element, $scope)) {
					return true;
				}
			}
		}

		return false;
	}


	/**
	 * @param \Dom\Element $element
	 * @param string $name
	 * @param string|null $operator
	 * @param string $value
	 * @param string $flag
	 * @return bool
	 */
	protected function testAttribute(Element $element, string $name, ?string $operator, string $value, string $flag): bool {
		// HTML attribute names are case-insensitive, while the optional `i` flag also applies to their values.
		if (!$element->hasAttribute(strtolower($name))) {
			return false;
		}

		$actual = $element->getAttribute(strtolower($name));

		if ($flag === 'i') {
			$actual = mb_strtolower($actual);
			$value = mb_strtolower($value);
		}

		return match ($operator) {
			null => true,
			'=' => $actual === $value,
			'~=' => in_array($value, preg_split('~\s+~', $actual), true),
			'|=' => $actual === $value || str_starts_with($actual, $value . '-'),
			'^=' => $value !== '' && str_starts_with($actual, $value),
			'$=' => $value !== '' && str_ends_with($actual, $value),
			'*=' => $value !== '' && str_contains($actual, $value),
		};
	}


	/**
	 * Tests :nth-child() and friends (an+b).
	 *
	 * @param \Dom\Element $element
	 * @param int $a
	 * @param int $b
	 * @param bool $fromEnd
	 * @param bool $ofType
	 * @return bool
	 */
	protected function testNth(Element $element, int $a, int $b, bool $fromEnd, bool $ofType): bool {
		$position = 1;
		$node = $fromEnd ? $element->nextSibling : $element->previousSibling;

		// Count element siblings only; text and comment nodes do not affect CSS child positions.
		while ($node !== null) {
			if ($node instanceof Element && (!$ofType || $node->nodeName === $element->nodeName)) {
				$position++;
			}

			$node = $fromEnd ? $node->nextSibling : $node->previousSibling;
		}

		$difference = $position - $b;

		return $a === 0 ? $difference === 0 : $difference % $a === 0 && intdiv($difference, $a) >= 0;
	}


	/**
	 * @param string $name Including the leading colon(s)
	 * @param string|null $argument
	 * @return array{array, int, bool} Test, specificity, dynamic
	 */
	protected function compilePseudo(string $name, ?string $argument): array {
		$name = substr($name, 1);

		if ($argument !== null && in_array($name, ['is', 'where', 'not', 'has'], true)) {
			$selectors = [];

			foreach ($this->splitList($argument) as $item) {
				// Relative selectors (:has(> p)) start with a combinator
				$combinator = $name === 'has' && preg_match('~^[>+\~]~', $item) ? $item[0] : '';
				$selector = $this->compile(substr($item, strlen($combinator)));
				$selector['parts'][0][0] = $combinator ?: ($name === 'has' ? ' ' : '');
				$selectors[] = $selector;
			}

			$weight = $name === 'where' ? 0 : max(array_column($selectors, 'specificity'));

			// :where() deliberately contributes no specificity; the other functional selectors use their strongest argument.
			return [[$name === 'where' ? 'is' : $name, $selectors], $weight, in_array(true, array_column($selectors, 'dynamic'), true)];
		}

		$nth = [
			'first-child' => [0, 1, false, false],
			'last-child' => [0, 1, true, false],
			'first-of-type' => [0, 1, false, true],
			'last-of-type' => [0, 1, true, true],
		];

		if (isset($nth[ $name ])) {
			return [['nth', ...$nth[ $name ]], 1_000, false];
		}

		if ($argument !== null && preg_match('~^nth-(last-)?(child|of-type)$~', $name, $match)) {
			// Normalize named formulas before converting an+b into integer coefficients.
			$formula = str_replace(' ', '', strtolower($argument));
			$formula = ['odd' => '2n+1', 'even' => '2n'][ $formula ] ?? $formula;

			if (preg_match('~^(?:([+-]?\d*)n)?([+-]?\d+)?$~', $formula, $parts) && $formula !== '') {
				$a = str_contains($formula, 'n') ? (int)(['' => 1, '+' => 1, '-' => -1][ $parts[1] ] ?? $parts[1]) : 0;

				return [['nth', $a, (int)($parts[2] ?? 0), $match[1] !== '', $match[2] === 'of-type'], 1_000, false];
			}

			throw new InvalidArgumentException('Unsupported formula: ' . $argument);
		}

		return match ($name) {
			'only-child' => [['is', [$this->compile(':first-child:last-child')]], 1_000, false],
			'only-of-type' => [['is', [$this->compile(':first-of-type:last-of-type')]], 1_000, false],
			'root' => [['root'], 1_000, false],
			'scope' => [['scope'], 1_000, false],
			'empty' => [['empty'], 1_000, false],
			'link', 'any-link' => [['link'], 1_000, false],
			default => [['never'], 1_000, true],
		};
	}


	/**
	 * Resolves CSS escapes, e.g. ".md\:flex".
	 *
	 * @param string $value
	 * @return string
	 */
	protected function unescape(string $value): string {
		// CSS escapes may encode either one character or a Unicode code point followed by optional whitespace.
		return preg_replace_callback(
			'~\\\\(?:([0-9a-fA-F]{1,6})\s?|(.))~su',
			static function (array $match): string {
				return $match[2] ?? mb_chr((int)hexdec($match[1]), 'UTF-8');
			},
			$value,
		);
	}
}
