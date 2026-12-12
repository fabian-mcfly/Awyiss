<?php declare(strict_types=1);


namespace Awyiss\Utility\Content\ColumnSystem;


/**
 * Column system for table-based newsletter content.
 */
final class TableColumnSystem extends AbstractColumnSystem {
	/**
	 * @var string The class name of the column
	 */
	protected static string $columnClassName = TableColumn::class;
	/**
	 * @var array<int, array<string, \Awyiss\Utility\Content\ColumnSystem\ColumnInterface>>
	 */
	protected static array $columnWidths = [];
	/**
	 * @var int The default maximum denominator for newsletter columns.
	 */
	protected static int $maxDenominator = 4;


	/**
	 * @inheritDoc
	 */
	public static function getName(): string {
		return 'Table';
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
				$path . 'Table' . DS . '_content_elements.scss',
			],
		];
	}
}
