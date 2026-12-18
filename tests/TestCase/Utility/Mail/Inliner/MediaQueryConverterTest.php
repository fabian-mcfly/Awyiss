<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Utility\Mail\Inliner;


use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Utility\Mail\Inliner\MediaQueryConverter;
use PHPUnit\Framework\Attributes\DataProvider;


/**
 * Test case for MediaQueryConverter
 *
 * @covers \Awyiss\Utility\Mail\Inliner\MediaQueryConverter
 */
class MediaQueryConverterTest extends TestCase {
	/**
	 * @return array<string, array{string, string}> Media query and the expected result
	 */
	public static function mediaQueryProvider(): array {
		return [
			'maximum' => ['@media (width <= 640px)', '@media (max-width: 640px)'],
			'minimum' => ['@media (width >= 640px)', '@media (min-width: 640px)'],
			'without spaces' => ['@media (width<=640px)', '@media (max-width: 640px)'],
			'less than' => ['@media (width < 640px)', '@media (max-width: 639.98px)'],
			'greater than' => ['@media (width > 640px)', '@media (min-width: 640.02px)'],
			'greater than in em' => ['@media (width > 40em)', '@media (min-width: 40.001em)'],
			'greater than zero' => ['@media (width > 0)', '@media (min-width: 0.02px)'],
			'equal' => ['@media (width = 640px)', '@media (width: 640px)'],
			'value first' => ['@media (640px >= width)', '@media (max-width: 640px)'],
			'range' => ['@media (200px < width <= 640px)', '@media (min-width: 200.02px) and (max-width: 640px)'],
			'descending range' => ['@media (640px >= width > 200px)', '@media (max-width: 640px) and (min-width: 200.02px)'],
			'media type' => [
				'@media screen and (200px <= width <= 640px)',
				'@media screen and (min-width: 200px) and (max-width: 640px)',
			],
			'negated media type applies to the whole query' => [
				'@media not screen and (200px <= width <= 640px)',
				'@media not screen and (min-width: 200px) and (max-width: 640px)',
			],
			'negated range needs a group' => [
				'@media not (200px <= width <= 640px)',
				'@media not ((min-width: 200px) and (max-width: 640px))',
			],
			'range next to "or" needs a group' => [
				'@media (200px <= width <= 640px) or (hover)',
				'@media ((min-width: 200px) and (max-width: 640px)) or (hover)',
			],
			'nested parentheses' => [
				'@media ((width <= 640px) and (hover)) or (height >= 400px)',
				'@media ((max-width: 640px) and (hover)) or (min-height: 400px)',
			],
			'list' => ['@media print, (width <= 640px)', '@media print, (max-width: 640px)'],
			'ratio' => ['@media (aspect-ratio >= 16/9)', '@media (min-aspect-ratio: 16/9)'],
			'function as value' => ['@media (width <= calc(600px + 40px))', '@media (max-width: calc(600px + 40px))'],
			'strict limit with a ratio' => ['@media (aspect-ratio > 16/9)', '@media (aspect-ratio > 16/9)'],
			'strict limit with a function' => ['@media (width < calc(1em + 1px))', '@media (width < calc(1em + 1px))'],
			'contradicting directions' => ['@media (200px < width > 640px)', '@media (200px < width > 640px)'],
			'classic syntax' => ['@media screen and (max-width: 640px)', '@media screen and (max-width: 640px)'],
			'other features' => ['@media (prefers-color-scheme: dark)', '@media (prefers-color-scheme: dark)'],
		];
	}


	/**
	 * @param string $mediaQuery
	 * @param string $expected
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\MediaQueryConverter::convert()
	 */
	#[DataProvider('mediaQueryProvider')]
	public function testConvert(string $mediaQuery, string $expected): void {
		$this->assertSame($expected, new MediaQueryConverter()->convert($mediaQuery));
	}
}
