<?php declare(strict_types=1);


namespace Awyiss\Utility\Content\ColumnSystem;


use const DS;


/**
 * Class AwyissColumnSystem
 */
final class AwyissColumnSystem extends AbstractColumnSystem {
	/**
	 * @inheritDoc
	 */
	protected static int $maxDenominator = 5;


	/**
	 * @inheritDoc
	 */
	public static function getName(): string {
		return 'Awyiss';
	}


	/**
	 * @inheritDoc
	 */
	public static function getScssFilePaths(): array {
		$path = APP . implode(DS, ['assets', 'scss', 'Frontend', 'ColumnSystem']) . DS;

		return [
			'pre' => [
				$path . '_helpers.scss',
			],
			'post' => [
				$path . 'Awyiss' . DS . '_content_elements.scss',
			],
		];
	}
}
