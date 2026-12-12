<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Utility\Mail\Inliner;


use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Utility\Mail\Inliner\SelectorMatcher;
use Dom\Element;
use Dom\HTMLDocument;
use InvalidArgumentException;


/**
 * Test case for SelectorMatcher
 *
 * @covers \Awyiss\Utility\Mail\Inliner\SelectorMatcher
 */
class SelectorMatcherTest extends TestCase {
	/**
	 * @var \Awyiss\Utility\Mail\Inliner\SelectorMatcher
	 */
	protected SelectorMatcher $matcher;


	/**
	 * @inheritDoc
	 */
	public function setUp(): void {
		parent::setUp();

		$this->matcher = new SelectorMatcher();
	}


	/**
	 * Loads an HTML fragment and returns its <body> element.
	 *
	 * @param string $html
	 * @return \Dom\Element
	 * @throws \DOMException
	 */
	protected function loadBody(string $html): Element {
		/** @noinspection HtmlRequiredLangAttribute */
		$document = HTMLDocument::createFromString('<!DOCTYPE html><html><body>' . $html . '</body></html>');

		return $document->querySelector('body');
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\SelectorMatcher::compile()
	 */
	public function testCompileCalculatesSpecificityForTypeClassAndIdSelectors(): void {
		$this->assertSame(1, $this->matcher->compile('p')['specificity']);
		$this->assertSame(1_000, $this->matcher->compile('.foo')['specificity']);
		$this->assertSame(1_000_000, $this->matcher->compile('#foo')['specificity']);
		$this->assertSame(1_001_001, $this->matcher->compile('#foo.bar p')['specificity']);
		$this->assertSame(0, $this->matcher->compile('*')['specificity']);
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\SelectorMatcher::compile()
	 */
	public function testCompileMarksUnsupportedPseudoClassesAsDynamic(): void {
		$this->assertFalse($this->matcher->compile('p:first-child')['dynamic']);
		$this->assertTrue($this->matcher->compile('a:hover')['dynamic']);
		$this->assertTrue($this->matcher->compile('p::before')['dynamic']);
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\SelectorMatcher::compile()
	 */
	public function testCompileThrowsForUnsupportedSelectorSyntax(): void {
		$this->expectException(InvalidArgumentException::class);

		$this->matcher->compile('p ,');
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\SelectorMatcher::splitList()
	 */
	public function testSplitListKeepsFunctionalPseudoClassArgumentsTogether(): void {
		// This reproduces the bug of tijsverkoyen/css-to-inline-styles, which split this selector at every inner comma
		$result = $this->matcher->splitList('.Env-Development :is(h1, h2, h3, h4, h5, h6)::before, p');

		$this->assertSame([
			'.Env-Development :is(h1, h2, h3, h4, h5, h6)::before',
			'p',
		], $result);
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\SelectorMatcher::matches()
	 * @throws \DOMException
	 * @throws \DOMException
	 */
	public function testMatchesDescendantAndChildCombinators(): void {
		$body = $this->loadBody('<div id="wrap"><p class="target">Text</p></div>');
		$paragraph = $body->querySelector('p');

		$this->assertTrue($this->matcher->matches($paragraph, $this->matcher->compile('#wrap p')));
		$this->assertTrue($this->matcher->matches($paragraph, $this->matcher->compile('#wrap > p')));
		$this->assertFalse($this->matcher->matches($paragraph, $this->matcher->compile('#wrap > span')));
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\SelectorMatcher::matches()
	 * @throws \DOMException
	 * @throws \DOMException
	 */
	public function testMatchesAdjacentAndGeneralSiblingCombinators(): void {
		$body = $this->loadBody('<p>First</p><span>Second</span><em>Third</em>');
		$span = $body->querySelector('span');
		$em = $body->querySelector('em');

		$this->assertTrue($this->matcher->matches($span, $this->matcher->compile('p + span')));
		$this->assertFalse($this->matcher->matches($em, $this->matcher->compile('p + em')));
		$this->assertTrue($this->matcher->matches($em, $this->matcher->compile('p ~ em')));
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\SelectorMatcher::matches()
	 * @throws \DOMException
	 * @throws \DOMException
	 */
	public function testMatchesAttributeSelectorOperators(): void {
		$body = $this->loadBody('<p data-foo="bar baz">Text</p>');
		$paragraph = $body->querySelector('p');

		$this->assertTrue($this->matcher->matches($paragraph, $this->matcher->compile('[data-foo]')));
		$this->assertTrue($this->matcher->matches($paragraph, $this->matcher->compile('[data-foo="bar baz"]')));
		$this->assertTrue($this->matcher->matches($paragraph, $this->matcher->compile('[data-foo~="bar"]')));
		$this->assertTrue($this->matcher->matches($paragraph, $this->matcher->compile('[data-foo^="bar"]')));
		$this->assertTrue($this->matcher->matches($paragraph, $this->matcher->compile('[data-foo$="baz"]')));
		$this->assertTrue($this->matcher->matches($paragraph, $this->matcher->compile('[data-foo*="r b"]')));
		$this->assertTrue($this->matcher->matches($paragraph, $this->matcher->compile('[data-foo="BAR BAZ" i]')));
		$this->assertFalse($this->matcher->matches($paragraph, $this->matcher->compile('[data-foo="BAR BAZ"]')));
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\SelectorMatcher::matches()
	 * @throws \DOMException
	 * @throws \DOMException
	 */
	public function testMatchesNthChildFormulas(): void {
		$body = $this->loadBody('<p>1</p><p>2</p><p>3</p><p>4</p>');
		$paragraphs = $body->querySelectorAll('p');

		$this->assertTrue($this->matcher->matches($paragraphs->item(0), $this->matcher->compile('p:first-child')));
		$this->assertTrue($this->matcher->matches($paragraphs->item(3), $this->matcher->compile('p:last-child')));
		$this->assertTrue($this->matcher->matches($paragraphs->item(0), $this->matcher->compile('p:nth-child(odd)')));
		$this->assertTrue($this->matcher->matches($paragraphs->item(2), $this->matcher->compile('p:nth-child(odd)')));
		$this->assertFalse($this->matcher->matches($paragraphs->item(1), $this->matcher->compile('p:nth-child(odd)')));
		$this->assertTrue($this->matcher->matches($paragraphs->item(1), $this->matcher->compile('p:nth-child(2n)')));
		$this->assertFalse($this->matcher->matches($paragraphs->item(0), $this->matcher->compile('p:only-child')));
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\SelectorMatcher::matches()
	 * @throws \DOMException
	 * @throws \DOMException
	 */
	public function testMatchesIsWhereNotAndHasPseudoClasses(): void {
		$body = $this->loadBody('<div class="wrap"><h1>Title</h1><p class="highlight">Text</p><span>End</span></div>');
		$heading = $body->querySelector('h1');
		$paragraph = $body->querySelector('p');
		$span = $body->querySelector('span');
		$wrap = $body->querySelector('div');

		$this->assertTrue($this->matcher->matches($heading, $this->matcher->compile(':is(h1, h2, h3)')));
		$this->assertTrue($this->matcher->matches($paragraph, $this->matcher->compile(':is(h1, h2, h3, p)')));
		$this->assertFalse($this->matcher->matches($span, $this->matcher->compile(':is(h1, h2, h3, p)')));
		$this->assertTrue($this->matcher->matches($paragraph, $this->matcher->compile(':not(span)')));
		$this->assertFalse($this->matcher->matches($span, $this->matcher->compile(':not(span)')));
		$this->assertTrue($this->matcher->matches($wrap, $this->matcher->compile('div:has(.highlight)')));
		$this->assertFalse($this->matcher->matches($wrap, $this->matcher->compile('div:has(.missing)')));

		// :where() behaves like :is() but has zero specificity weight
		$this->assertSame(0, $this->matcher->compile(':where(h1, h2, h3)')['specificity']);
		$this->assertTrue($this->matcher->matches($heading, $this->matcher->compile(':where(h1, h2, h3)')));
	}


	/**
	 * @return void
	 * @covers \Awyiss\Utility\Mail\Inliner\SelectorMatcher::matches()
	 * @throws \DOMException
	 * @throws \DOMException
	 */
	public function testUnescapesEscapedCharactersInClassSelectors(): void {
		$body = $this->loadBody('<p class="md:flex">Text</p>');
		$paragraph = $body->querySelector('p');

		$this->assertTrue($this->matcher->matches($paragraph, $this->matcher->compile('.md\\:flex')));
	}
}



