<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Utility\Mail\Inliner;


use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Utility\Mail\Inliner\CssParser;


/**
 * Test case for CssParser
 *
 * @covers \Awyiss\Utility\Mail\Inliner\CssParser
 */
class CssParserTest extends TestCase {
	/**
	 * @var \Awyiss\Utility\Mail\Inliner\CssParser
	 */
	protected CssParser $parser;


	/**
	 * @inheritDoc
	 */
	public function setUp(): void {
		parent::setUp();

		$this->parser = new CssParser();
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\CssParser::stripComments()
	 */
	public function testStripCommentsRemovesSimpleComment(): void {
		$this->assertSame('p { color: red; }', $this->parser->stripComments('p { /* a comment */color: red; }'));
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\CssParser::stripComments()
	 */
	public function testStripCommentsRemovesMultipleComments(): void {
		$css = '/* header */p { color: red; /* inline */ }/* footer */';

		$this->assertSame('p { color: red;  }', $this->parser->stripComments($css));
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\CssParser::stripComments()
	 * @noinspection CssUnusedSymbol
	 */
	public function testStripCommentsPreservesStringsAndRemovesOnlyCssComments(): void {
		$css = <<<'CSS'
/* This comment must be removed */

.selector {
	color: red; /* This inline comment must be removed */
	content: "/* This is text, not a comment */";
	background: url("data:image/svg+xml,<svg><!-- This is not a CSS comment --></svg>");
}

/* This multi-line
   comment must also be removed */

.other::before {
	content: '/* This is also text, not a comment */';
	--escaped-text: "Escaped quote: \" /* This text must remain */";
}

/* This comment is between two rules */
.first { color: blue; } /* This comment must be removed */ .second { color: green; }

.third {
	background-image: url(https://example.com/image.png);
	--value: "/* This custom property value must remain */";
}

/* This unterminated comment must remove everything until the end
CSS;

		$expected = <<<'CSS'


.selector {
	color: red; 
	content: "/* This is text, not a comment */";
	background: url("data:image/svg+xml,<svg><!-- This is not a CSS comment --></svg>");
}



.other::before {
	content: '/* This is also text, not a comment */';
	--escaped-text: "Escaped quote: \" /* This text must remain */";
}


.first { color: blue; }  .second { color: green; }

.third {
	background-image: url(https://example.com/image.png);
	--value: "/* This custom property value must remain */";
}


CSS;

		$this->assertSame($expected, $this->parser->stripComments($css));
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\CssParser::stripComments()
	 */
	public function testStripCommentsIgnoresCommentLikeSequencesInsideStrings(): void {
		$css = 'p::before { content: "/* not a comment */"; }';

		$this->assertSame($css, $this->parser->stripComments($css));
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\CssParser::stripComments()
	 */
	public function testStripCommentsHandlesUnterminatedCommentAtEndOfString(): void {
		$this->assertSame('p { color: red; }', $this->parser->stripComments('p { color: red; }/* unterminated'));
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\CssParser::splitTopLevelChunks()
	 */
	public function testSplitRespectsParenthesesDepthAtTopLevel(): void {
		$result = $this->parser->splitTopLevelChunks(':is(h1, h2, h3, h4, h5, h6)::before, p', [',']);

		$this->assertCount(2, $result);
		$this->assertSame(':is(h1, h2, h3, h4, h5, h6)::before', $result[0][0]);
		$this->assertSame(' p', $result[1][0]);
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\CssParser::splitTopLevelChunks()
	 */
	public function testSplitRespectsQuotedStringsAtTopLevel(): void {
		$result = $this->parser->splitTopLevelChunks('content: "a, b"; color: red', [';']);

		$this->assertCount(2, $result);
		$this->assertSame('content: "a, b"', $result[0][0]);
		$this->assertSame(' color: red', $result[1][0]);
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\CssParser::splitTopLevelChunks()
	 */
	public function testSplitConsumesWholeBlockForBraceDelimiter(): void {
		$result = $this->parser->splitTopLevelChunks('p { color: red; } a { color: blue; }', ['{', ';']);

		$this->assertCount(2, $result);
		$this->assertSame('p ', $result[0][0]);
		$this->assertSame('{', $result[0][1]);
		$this->assertSame(' color: red; ', $result[0][2]);
		$this->assertSame(' a ', $result[1][0]);
		$this->assertSame('{', $result[1][1]);
		$this->assertSame(' color: blue; ', $result[1][2]);
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\CssParser::splitTopLevelChunks()
	 */
	public function testSplitHandlesUnterminatedBlock(): void {
		$result = $this->parser->splitTopLevelChunks('p { color: red;', ['{', ';']);

		$this->assertCount(1, $result);
		$this->assertSame('{', $result[0][1]);
		$this->assertSame(' color: red;', $result[0][2]);
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\CssParser::parseTopLevelItems()
	 */
	public function testParseReturnsStatementsAndBlocks(): void {
		$items = $this->parser->parseTopLevelItems('@charset "utf-8"; p { color: red; }');

		$this->assertSame([
			['@charset "utf-8"', null],
			['p', ' color: red; '],
		], $items);
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\CssParser::parseDeclaration()
	 */
	public function testDeclarationParsesNameValueAndImportant(): void {
		$this->assertSame(['color', 'red', false], $this->parser->parseDeclaration('color: red'));
		$this->assertSame(['color', 'red', true], $this->parser->parseDeclaration('color: red !important'));
		$this->assertSame(['color', 'red', true], $this->parser->parseDeclaration('color:red!important'));
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\CssParser::parseDeclaration()
	 */
	public function testDeclarationLowercasesRegularPropertyNamesButPreservesCustomPropertyCase(): void {
		$this->assertSame(['color', 'red', false], $this->parser->parseDeclaration('COLOR: red'));
		$this->assertSame(['--Accent-Color', 'teal', false], $this->parser->parseDeclaration('--Accent-Color: teal'));
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\CssParser::parseDeclaration()
	 */
	public function testDeclarationReturnsNullForInvalidStatement(): void {
		$this->assertNull($this->parser->parseDeclaration('this is not a declaration'));
	}
}

