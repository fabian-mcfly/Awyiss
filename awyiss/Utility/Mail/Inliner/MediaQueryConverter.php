<?php declare(strict_types=1);


namespace Awyiss\Utility\Mail\Inliner;


/**
 * Converts the range syntax of media queries, e.g. "(200px < width <= 640px)", into "min-" and "max-" features.
 *
 * Many mail clients do not know the range syntax and ignore all rules inside such a media query.
 */
readonly class MediaQueryConverter {
	/**
	 * "min-" and "max-" include the limit itself, so "<" and ">" need a slightly different value. The steps are smaller than any
	 * visible difference, but large enough for browsers which round the width of the viewport.
	 *
	 * @var array<string, float>
	 */
	protected const array STEPS = ['px' => 0.02, 'em' => 0.001, 'rem' => 0.001];
	/**
	 * Mirrored operators, to write the feature on the left side
	 *
	 * @var array<string, string>
	 */
	protected const array MIRRORED_OPERATORS = ['<' => '>', '<=' => '>=', '>' => '<', '>=' => '<=', '=' => '='];


	/**
	 * Creates the converter.
	 *
	 * @param \Awyiss\Utility\Mail\Inliner\CssParser $parser Splits the media query list at top-level commas
	 */
	public function __construct(
		protected CssParser $parser = new CssParser()
	) {
	}


	/**
	 * Converts all ranges of a media query list into "min-" and "max-" features.
	 *
	 * @param string $mediaQueries Comma-separated media queries, with or without the leading "@media"
	 * @return string Ranges which cannot be expressed with "min-" and "max-" remain unchanged
	 */
	public function convert(string $mediaQueries): string {
		return implode(', ', array_map(function (array $chunk): string {
			$query = trim($chunk[0]);
			/**
			 * Next to "or" and after "not (", two features only stay together with their own parentheses. All other queries do
			 * without them, because nested parentheses are as unknown to old clients as the range syntax.
			 *
			 * @see https://regex101.com/r/TwRvee/1
			 */
			$needsGroup = preg_match('~\bor\b|\bnot\s*\(~i', $query) === 1;

			return $this->convertGroups($query, $needsGroup);
		}, $this->parser->splitTopLevelChunks($mediaQueries, [','])));
	}


	/**
	 * Converts all parentheses of a media query, including nested ones.
	 *
	 * @param string $query Single media query or content of a group
	 * @param bool $needsGroup Whether a range with two limits needs its own parentheses
	 * @return string The query with converted ranges
	 */
	protected function convertGroups(string $query, bool $needsGroup): string {
		/**
		 * The recursion (?R) matches only balanced parentheses, so each match is one complete group of the outermost level.
		 *
		 * @see https://regex101.com/r/AbegPy/1
		 */
		return preg_replace_callback('~\((?<content>(?:[^()]++|(?R))*+)\)~', function (array $match) use ($needsGroup): string {
			// A group which is no range can contain ranges itself, e.g. "not ((width < 600px) and (orientation: portrait))".
			return $this->convertRange($match['content'], $needsGroup)
				?? '(' . $this->convertGroups($match['content'], $needsGroup) . ')';
		}, $query) ?? $query;
	}


	/**
	 * Converts one range with one or two limits into "min-" and "max-" features.
	 *
	 * @param string $content Content of the parentheses
	 * @param bool $needsGroup Whether a range with two limits needs its own parentheses
	 * @return string|null Null if the content is not a range or cannot be converted
	 */
	protected function convertRange(string $content, bool $needsGroup): ?string {
		/**
		 * Parentheses belong to functions like calc() here, so operators inside of them do not separate the range. The pattern
		 * accepts "left operator middle" and "left operator middle operator right"; which term is the feature is checked below.
		 *
		 * @see https://regex101.com/r/I0HR8U/1
		 */
		$pattern = '~(?(DEFINE)(?<group>\((?:[^()]++|(?&group))*+\))(?<term>(?:[^()<>=]++|(?&group))+)(?<operator>[<>]=?|=))'
			. '^(?<left>(?&term))(?<operator1>(?&operator))(?<middle>(?&term))(?:(?<operator2>(?&operator))(?<right>(?&term)))?$~'
		;

		if (!preg_match($pattern, $content, $match)) {
			return null;
		}

		$left = trim($match['left']);
		$middle = trim($match['middle']);

		if (isset($match['operator2'])) {
			// Both operators of a valid range have the same direction, and "=" is not allowed in a range with two limits. The
			// feature must be in the middle, otherwise the content is no valid range and remains unchanged.
			if (
				$match['operator1'] === '='
				|| $match['operator1'][0] !== $match['operator2'][0]
				|| !$this->isFeature($middle)
			) {
				return null;
			}

			// The left value comes before the feature, so its operator must be mirrored, e.g. "200px < width" is "width > 200px".
			$first = $this->buildFeature($middle, static::MIRRORED_OPERATORS[ $match['operator1'] ], $left);
			$second = $this->buildFeature($middle, $match['operator2'], trim($match['right']));
			// Converting only one limit would mix both syntaxes, and old clients would ignore the query all the same.
			if ($first === null || $second === null) {
				return null;
			}

			return $needsGroup ? '(' . $first . ' and ' . $second . ')' : $first . ' and ' . $second;
		}

		if ($this->isFeature($left)) {
			return $this->buildFeature($left, $match['operator1'], $middle);
		}

		// A single limit can also come first, e.g. "640px >= width".
		return $this->isFeature($middle) ? $this->buildFeature($middle, static::MIRRORED_OPERATORS[ $match['operator1'] ], $left) : null;
	}


	/**
	 * Checks whether a term of a range is the name of a media feature, e.g. "width", and not a value.
	 *
	 * @param string $term Trimmed term of a range
	 * @return bool
	 */
	protected function isFeature(string $term): bool {
		/**
		 * Values start with a digit, a sign, a dot or contain parentheses. Features are plain names, with an optional vendor prefix.
		 *
		 * @see https://regex101.com/r/ywoTWw/1
		 */
		return preg_match('~^-?[a-z][a-z-]*$~i', $term) === 1;
	}


	/**
	 * Builds one feature in the old syntax, e.g. "(max-width: 640px)" from "width", "<=" and "640px".
	 *
	 * @param string $feature Name of the media feature
	 * @param string $operator Operator between the feature on the left and the value on the right
	 * @param string $value Limit of the range
	 * @return string|null Null if the value cannot be adjusted for "<" or ">"
	 */
	protected function buildFeature(string $feature, string $operator, string $value): ?string {
		// An exact value is the plain feature without a prefix.
		if ($operator === '=') {
			return '(' . $feature . ': ' . $value . ')';
		}

		// The feature is on the left, so "width > 200px" sets the lower limit.
		$isMinimum = $operator[0] === '>';

		// Only "<" and ">" exclude the limit, "<=" and ">=" match "min-" and "max-" exactly.
		if (strlen($operator) === 1) {
			$value = $this->shiftValue($value, $isMinimum);
			if ($value === null) {
				return null;
			}
		}

		return '(' . ($isMinimum ? 'min-' : 'max-') . $feature . ': ' . $value . ')';
	}


	/**
	 * Shifts a length by one step of its unit, so that an inclusive limit can express an exclusive one.
	 *
	 * @param string $value Length, e.g. "640px"
	 * @param bool $isIncrease Whether to increase the value, for a lower limit, or to decrease it, for an upper limit
	 * @return string|null Null for values other than simple lengths, e.g. calc() or ratios
	 */
	protected function shiftValue(string $value, bool $isIncrease): ?string {
		/**
		 * Accepts only a number with an optional unit, because only such values can be shifted.
		 *
		 * @see https://regex101.com/r/mRyOEb/1
		 */
		if (!preg_match('~^(?<number>[+-]?(?:\d+(?:\.\d+)?|\.\d+))(?<unit>px|em|rem)?$~i', $value, $match)) {
			return null;
		}

		$number = (float)$match['number'];
		// Only zero is a valid length without a unit. Other unitless values are e.g. resolutions or ratios, which have no step.
		if (!isset($match['unit']) && $number !== 0.0) {
			return null;
		}

		// A shifted zero needs a unit to be a valid length.
		$unit = strtolower($match['unit'] ?? 'px');

		// Rounding removes the floating point noise, e.g. "640.0199999px".
		return round($number + ($isIncrease ? 1 : -1) * static::STEPS[ $unit ], 3) . $unit;
	}
}
