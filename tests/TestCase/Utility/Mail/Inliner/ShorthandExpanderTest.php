<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Utility\Mail\Inliner;


use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Utility\Mail\Inliner\ShorthandExpander;
use PHPUnit\Framework\Attributes\DataProvider;


/**
 * Test case for ShorthandExpander
 *
 * @covers \Awyiss\Utility\Mail\Inliner\ShorthandExpander
 */
class ShorthandExpanderTest extends TestCase {
	/**
	 * @return array<string, array{string, string, bool, bool}> Property, other property, covers, overlaps
	 */
	public static function propertyProvider(): array {
		return [
			'same property' => ['color', 'color', true, true],
			'different properties' => ['color', 'width', false, false],
			'shorthand and longhand' => ['padding', 'padding-left', true, true],
			'longhand and shorthand' => ['padding-left', 'padding', false, true],
			'shorthand and logical sides' => ['padding', 'padding-inline', true, true],
			'logical and physical side' => ['margin-inline-start', 'margin-left', true, true],
			'different axes' => ['padding-block', 'padding-inline', false, false],
			'border and border color' => ['border', 'border-color', true, true],
			'border side and border color' => ['border-top', 'border-color', false, true],
			'border and border radius' => ['border', 'border-radius', false, false],
			'border and border collapse' => ['border', 'border-collapse', false, false],
			'font and line height' => ['font', 'line-height', true, true],
			'background and background color' => ['background', 'background-color', true, true],
		];
	}


	/**
	 * @param string $property
	 * @param string $other
	 * @param bool $covers
	 * @param bool $overlaps
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\ShorthandExpander::covers()
	 * @covers \Awyiss\Utility\Mail\Inliner\ShorthandExpander::overlaps()
	 */
	#[DataProvider('propertyProvider')]
	public function testCoversAndOverlaps(string $property, string $other, bool $covers, bool $overlaps): void {
		$expander = new ShorthandExpander();

		$this->assertSame($covers, $expander->covers($property, $other));
		$this->assertSame($overlaps, $expander->overlaps($property, $other));
	}
}
