<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Utility\Content\ColumnSystem;


use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Utility\Content\ColumnSystem\TableColumn;
use Awyiss\Utility\Content\ColumnSystem\TableColumnSystem;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;


/**
 * Test case for TableColumnSystem
 *
 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem
 */
class TableColumnSystemTest extends TestCase {
	/**
	 * @inheritDoc
	 */
	protected function setUp(): void {
		parent::setUp();

		TableColumnSystem::setMaxDenominator(4);
	}


	/**
	 * @inheritDoc
	 */
	public static function tearDownAfterClass(): void {
		parent::tearDownAfterClass();

		TableColumnSystem::setMaxDenominator(4);
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::$maxDenominator
	 */
	public function testGetMaxDenominator(): void {
		$this->assertSame(4, TableColumnSystem::getMaxDenominator());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::getColumnWidths()
	 */
	public function testGetColumnWidthsReturnsCorrectNumberOfColumns(): void {
		$columnWidths = TableColumnSystem::getColumnWidths();

		$this->assertCount(6, $columnWidths);
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::getColumnWidths()
	 */
	public function testGetColumnWidthsReturnsAwyissColumnInstances(): void {
		$columnWidths = TableColumnSystem::getColumnWidths();

		foreach ($columnWidths as $column) {
			$this->assertInstanceOf(TableColumn::class, $column);
		}
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::getColumnWidths()
	 */
	public function testGetColumnWidthsContainsCorrectFractions(): void {
		$columnWidths = TableColumnSystem::getColumnWidths();

		$this->assertSame(['1/1', '1/4', '1/3', '1/2', '2/3', '3/4'], array_keys($columnWidths));
	}


	/**
	 * @param int $numerator
	 * @param int $denominator
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::getColumnWidths()
	 */
	#[TestWith([1, 1])]
	#[TestWith([1, 4])]
	#[TestWith([1, 3])]
	#[TestWith([1, 2])]
	#[TestWith([2, 3])]
	#[TestWith([3, 4])]
	public function testGetColumnWidthsColumnsHaveCorrectNumeratorAndDenominator(int $numerator, int $denominator): void {
		$columnWidths = TableColumnSystem::getColumnWidths();

		$column = $columnWidths["$numerator/$denominator"];
		$this->assertSame($numerator, $column->getNumerator());
		$this->assertSame($denominator, $column->getDenominator());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::getColumnIndents()
	 */
	public function testGetColumnIndentsExcludesFullWidthColumn(): void {
		$columnIndents = TableColumnSystem::getColumnIndents();

		$this->assertArrayNotHasKey('1/1', $columnIndents);
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::getColumnIndents()
	 */
	public function testGetColumnIndentsReturnsCorrectNumberOfIndents(): void {
		$columnIndents = TableColumnSystem::getColumnIndents();

		$this->assertCount(5, $columnIndents);
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::getColumnIndents()
	 */
	public function testGetColumnIndentsContainsCorrectFractions(): void {
		$columnIndents = TableColumnSystem::getColumnIndents();

		$this->assertSame(['1/4', '1/3', '1/2', '2/3', '3/4'], array_keys($columnIndents));
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::getColumnIndents()
	 */
	public function testGetColumnIndentsColumnsHaveOffsetCssClassPrefix(): void {
		$columnIndents = TableColumnSystem::getColumnIndents();

		/** @var \Awyiss\Utility\Content\ColumnSystem\TableColumn $column */
		foreach ($columnIndents as $column) {
			$this->assertStringStartsWith('TableColumnIndent-', $column->getCssClass());
		}
	}


	/**
	 * @param int $numerator
	 * @param int $denominator
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::getColumnIndents()
	 */
	#[TestWith([1, 4])]
	#[TestWith([1, 3])]
	#[TestWith([1, 2])]
	#[TestWith([2, 3])]
	#[TestWith([3, 4])]
	public function testGetColumnIndentsColumnsHaveCorrectNumeratorAndDenominator(int $numerator, int $denominator): void {
		$columnIndents = TableColumnSystem::getColumnIndents();

		$column = $columnIndents["$numerator/$denominator"];
		$this->assertSame($numerator, $column->getNumerator());
		$this->assertSame($denominator, $column->getDenominator());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::rendersStructuralIndents()
	 */
	public function testRendersStructuralIndentsReturnsTrue(): void {
		$this->assertTrue(TableColumnSystem::rendersStructuralIndents());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::renderElementPrefix()
	 */
	public function testRenderElementPrefixReturnsEmptyStringForFirstElementWithoutIndent(): void {
		$this->assertSame('', TableColumnSystem::renderElementPrefix(null, true));
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::renderElementPrefix()
	 */
	public function testRenderElementPrefixReturnsColumnSpacerForNonFirstElementWithoutIndent(): void {
		$this->assertSame(
			'<td class="ColumnSpacer"></td>',
			TableColumnSystem::renderElementPrefix(null, false)
		);
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::renderElementPrefix()
	 */
	public function testRenderElementPrefixReturnsIndentCellForFirstElementWithIndent(): void {
		$indent = TableColumnSystem::getColumnIndents()['1/2'];

		$this->assertSame(
			'<td class="TableColumnIndent-50"></td>',
			TableColumnSystem::renderElementPrefix($indent, true)
		);
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::renderElementPrefix()
	 */
	public function testRenderElementPrefixReturnsSpacerAndIndentCellForNonFirstElementWithIndent(): void {
		$indent = TableColumnSystem::getColumnIndents()['1/2'];

		$this->assertSame(
			'<td class="ColumnSpacer"></td><td class="TableColumnIndent-50"></td>',
			TableColumnSystem::renderElementPrefix($indent, false)
		);
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::getName()
	 */
	public function testGetNameReturnsTable(): void {
		$this->assertSame('Table', TableColumnSystem::getName());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::getScssFilePaths()
	 */
	public function testGetScssFilePaths(): void {
		$filePaths = TableColumnSystem::getScssFilePaths();

		$this->assertArrayHasKey('pre', $filePaths);
		$this->assertArrayHasKey(0, $filePaths['pre']);
		$this->assertArrayHasKey('post', $filePaths);
		$this->assertArrayHasKey(0, $filePaths['post']);

		$this->assertEquals(
			ROOT . DS . implode(DS, ['awyiss', 'assets', 'scss', 'Frontend', 'ColumnSystem', '_helpers.scss']),
			$filePaths['pre'][0]
		);

		$this->assertEquals(
			ROOT . DS . implode(DS, ['awyiss', 'assets', 'scss', 'Frontend', 'ColumnSystem', 'Table', '_content_elements.scss']),
			$filePaths['post'][0]
		);
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::setMaxDenominator()
	 */
	public function testSetMaxDenominatorChangesColumnCount(): void {
		TableColumnSystem::setMaxDenominator(3);

		$this->assertCount(4, TableColumnSystem::getColumnWidths());
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::setMaxDenominator()
	 */
	public function testSetMaxDenominatorChangesColumnFractions(): void {
		TableColumnSystem::setMaxDenominator(3);

		$this->assertSame(['1/1', '1/3', '1/2', '2/3'], array_keys(TableColumnSystem::getColumnWidths()));
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::setMaxDenominator()
	 */
	public function testSetMaxDenominatorAffectsColumnIndents(): void {
		TableColumnSystem::setMaxDenominator(3);

		$this->assertSame(['1/3', '1/2', '2/3'], array_keys(TableColumnSystem::getColumnIndents()));
	}


	/**
	 * @return void
	 * @see \Awyiss\Utility\Content\ColumnSystem\TableColumnSystem::setMaxDenominator()
	 */
	public function testSetMaxDenominatorRejectsZero(): void {
		$this->expectException(RuntimeException::class);

		TableColumnSystem::setMaxDenominator(0);
	}
}
