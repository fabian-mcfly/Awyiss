<?php declare(strict_types=1);


namespace Awyiss\Utility\Mail\Inliner;


/**
 * Splits shorthand properties into their longhands to find out which declarations affect each other.
 *
 * Logical sides are treated as physical sides of a horizontal left-to-right layout.
 */
readonly class ShorthandExpander {
	/**
	 * Shorthands with a fixed list of longhands. Margin, padding and border have many variants per side and are built in expand().
	 *
	 * @var array<string, array<string>>
	 */
	protected const array LONGHANDS = [
		'background' => [
			'background-attachment',
			'background-clip',
			'background-color',
			'background-image',
			'background-origin',
			'background-position',
			'background-repeat',
			'background-size',
		],
		'border-radius' => [
			'border-top-left-radius',
			'border-top-right-radius',
			'border-bottom-right-radius',
			'border-bottom-left-radius',
		],
		'flex' => ['flex-basis', 'flex-grow', 'flex-shrink'],
		'font' => ['font-family', 'font-size', 'font-stretch', 'font-style', 'font-variant', 'font-weight', 'line-height'],
		'gap' => ['column-gap', 'row-gap'],
		'list-style' => ['list-style-image', 'list-style-position', 'list-style-type'],
		'overflow' => ['overflow-x', 'overflow-y'],
		'text-decoration' => [
			'text-decoration-color',
			'text-decoration-line',
			'text-decoration-style',
			'text-decoration-thickness',
		],
	];
	/**
	 * Physical sides per side keyword. The empty key stands for the shorthand without a side, e.g. "margin".
	 *
	 * @var array<string, array<string>>
	 */
	protected const array SIDES = [
		'' => ['top', 'right', 'bottom', 'left'],
		'block' => ['top', 'bottom'],
		'block-end' => ['bottom'],
		'block-start' => ['top'],
		'inline' => ['left', 'right'],
		'inline-end' => ['right'],
		'inline-start' => ['left'],
	];


	/**
	 * Checks whether the first property sets everything that the second one sets.
	 *
	 * @param string $property
	 * @param string $other
	 * @return bool
	 */
	public function covers(string $property, string $other): bool {
		// The comparison of the names is a shortcut, because the cascade calls this method for every pair of declarations.
		return $property === $other || array_diff($this->expand($other), $this->expand($property)) === [];
	}


	/**
	 * Checks whether both properties set at least one common longhand.
	 *
	 * @param string $property
	 * @param string $other
	 * @return bool
	 */
	public function overlaps(string $property, string $other): bool {
		return $property === $other || array_intersect($this->expand($property), $this->expand($other)) !== [];
	}


	/**
	 * @param string $property
	 * @return array<string> The property itself if it is not a known shorthand
	 */
	public function expand(string $property): array {
		if (isset(static::LONGHANDS[ $property ])) {
			return static::LONGHANDS[ $property ];
		}

		// The side is optional, so the same pattern matches e.g. "margin", "margin-top" and "margin-inline-start".
		$side = '(?:-(?<side>(?:inline|block)(?:-(?:start|end))?|top|right|bottom|left))?';

		if (preg_match('~^(?<name>margin|padding)' . $side . '$~', $property, $match)) {
			return array_map(static function (string $side) use ($match): string {
				return $match['name'] . '-' . $side;
			}, $this->getSides($match['side'] ?? ''));
		}

		/**
		 * Border shorthands combine sides and aspects, e.g. "border-top" sets three longhands and "border-color" sets four.
		 * "border-radius" never gets here, because it is in the list of fixed longhands.
		 *
		 * @see https://regex101.com/r/NPxtv7/1
		 * @see https://regex101.com/r/JfAQTi/1
		 */
		if (preg_match('~^border' . $side . '(?:-(?<aspect>color|style|width))?$~', $property, $match)) {
			$longhands = [];

			foreach ($this->getSides($match['side'] ?? '') as $side) {
				foreach (isset($match['aspect']) ? [$match['aspect']] : ['color', 'style', 'width'] as $aspect) {
					$longhands[] = 'border-' . $side . '-' . $aspect;
				}
			}

			return $longhands;
		}

		return [$property];
	}


	/**
	 * @param string $side Physical or logical side, empty for all sides
	 * @return array<string> Physical sides
	 */
	protected function getSides(string $side): array {
		// Physical sides are not in the list, because each one only stands for itself.
		return static::SIDES[ $side ] ?? [$side];
	}
}
