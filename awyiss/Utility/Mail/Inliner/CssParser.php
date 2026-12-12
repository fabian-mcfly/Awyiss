<?php declare(strict_types=1);


namespace Awyiss\Utility\Mail\Inliner;


/**
 * Minimal CSS tokenizer: splits CSS into blocks and statements, respecting strings, comments, escapes and brackets.
 */
readonly class CssParser {
	/**
	 * Removes all comments without touching strings.
	 *
	 * @param string $css
	 * @return string
	 * @see https://regex101.com/r/PzqSKH/1
	 */
	public function stripComments(string $css): string {
		// Match quoted values first so comment markers inside strings are returned unchanged.
		return preg_replace('~("(?:\\\\.|[^"\\\\])*"|\'(?:\\\\.|[^\'\\\\])*\')|/\*.*?(?:\*/|$)~s', '$1', $css) ?? $css;
	}


	/**
	 * Splits the CSS at the current nesting level into blocks and individual statements.
	 * For example, "p { color: red; }" becomes ["p", " color: red; "].
	 * "color: red;" becomes ["color: red", null].
	 * Nested blocks are returned as their body and can be processed again by the caller.
	 *
	 * @param string $css
	 * @return array<array{string, string|null}> Each item contains a header or declaration and an optional block body.
	 */
	public function parseTopLevelItems(string $css): array {
		$items = [];

		foreach ($this->splitTopLevelChunks($css, ['{', ';']) as [$chunk, $delimiter, $body]) {
			// Separators are returned together with the text before them; trim that text before exposing it to callers.
			$buffer = trim($chunk);

			if ($delimiter === '{') {
				// A block keeps its header and body together so nested CSS can be processed separately.
				$items[] = [$buffer, $body];
			}
			elseif ($buffer !== '') {
				// A semicolon ends a standalone statement, which has no block body.
				$items[] = [$buffer, null];
			}
		}

		return $items;
	}


	/**
	 * Splits CSS at the specified separators, except when they are inside strings or brackets.
	 * For example, commas inside :is(h1, h2) stay part of the selector.
	 * For "{", the block content is returned as well.
	 *
	 * @param string $input
	 * @param array<string> $delimiters
	 * @return array<array{string, string, string}> Text before the separator, separator, and block body if applicable.
	 */
	public function splitTopLevelChunks(string $input, array $delimiters): array {
		$result = [];
		$length = strlen($input);
		$depth = 0;
		$braces = 0;
		$quote = '';
		$start = 0;
		$bodyStart = 0;
		$prelude = '';

		for ($i = 0; $i < $length; $i++) {
			$char = $input[ $i ];

			if ($char === '\\') {
				// Skip the escaped character so it cannot accidentally open or close a string or bracket.
				$i++;
			}
			elseif ($quote !== '') {
				// Delimiters inside quoted CSS values are part of the value, not structure.
				$quote = $char === $quote ? '' : $quote;
			}
			elseif ($char === '"' || $char === "'") {
				$quote = $char;
			}
			elseif ($braces > 0) {
				// Consume a complete block before looking for separators in the surrounding CSS level.
				$braces += match ($char) {
					'{' => 1,
					'}' => -1,
					default => 0,
				};

				if ($braces === 0) {
					$result[] = [$prelude, '{', substr($input, $bodyStart, $i - $bodyStart)];
					$start = $i + 1;
				}
			}
			elseif ($char === '(' || $char === '[') {
				// Commas and other separators inside functions or attribute selectors must stay together.
				$depth++;
			}
			elseif ($char === ')' || $char === ']') {
				$depth--;
			}
			elseif ($depth <= 0 && in_array($char, $delimiters, true)) {
				if ($char === '{') {
					// Remember the header and start position so the matching block can be returned as one item.
					$prelude = substr($input, $start, $i - $start);
					$bodyStart = $i + 1;
					$braces = 1;
				}
				else {
					$result[] = [substr($input, $start, $i - $start), $char, ''];
					$start = $i + 1;
				}
			}
		}

		if ($braces > 0) {
			// Keep incomplete input parseable; callers can decide how to handle the unfinished block.
			$result[] = [$prelude, '{', substr($input, $bodyStart)];
		}
		elseif ($start < $length) {
			$result[] = [substr($input, $start), '', ''];
		}

		return $result;
	}


	/**
	 * Reads one CSS declaration and separates its property name, value, and !important flag.
	 *
	 * @param string $statement
	 * @return array{string, string, bool}|null Property name, value, and whether !important was used.
	 */
	public function parseDeclaration(string $statement): ?array {
		// Ignore selectors, at-rules, and malformed statements because they do not contain a property declaration.
		if (!preg_match('~^\s*(-{0,2}[a-zA-Z_][\w-]*)\s*:(.*)$~s', $statement, $match)) {
			return null;
		}

		$value = trim($match[2]);
		// Store !important separately so the cascade can compare it without keeping it in the property value.
		$important = preg_match('~\s*!\s*important$~i', $value) === 1;
		$value = $important ? preg_replace('~\s*!\s*important$~i', '', $value) : $value;
		// Normal properties are case-insensitive; custom property names must preserve their original spelling.
		$name = str_starts_with($match[1], '--') ? $match[1] : strtolower($match[1]);

		return [$name, $value, $important];
	}
}
