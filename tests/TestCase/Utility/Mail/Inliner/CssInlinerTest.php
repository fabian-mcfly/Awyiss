<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Utility\Mail\Inliner;


use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Utility\Mail\Inliner\CssInliner;
use PHPUnit\Framework\Attributes\DataProvider;


/**
 * Test case for CssInliner
 *
 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner
 */
class CssInlinerTest extends TestCase {
	/**
	 * @var \Awyiss\Utility\Mail\Inliner\CssInliner
	 */
	protected CssInliner $inliner;


	/**
	 * @inheritDoc
	 */
	public function setUp(): void {
		parent::setUp();

		$this->inliner = new CssInliner();
	}


	/**
	 * @param string $head Content placed inside <head>
	 * @param string $body Content placed inside <body>
	 * @return string
	 * @noinspection HtmlRequiredLangAttribute
	 */
	protected function document(string $head, string $body): string {
		return '<html><head>' . $head . '</head><body>' . $body . '</body></html>';
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testMatchedDeclarationsAreMovedOntoTheElementAndTheStyleTagIsRemoved(): void {
		$html = $this->document('<style>p { color: red; }</style>', '<p>Text</p>');

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('style="color: red;"', $result);
		$this->assertStringNotContainsString('<style', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testHigherSpecificitySelectorWinsOverLowerSpecificitySelector(): void {
		$html = $this->document(
			'<style>#id { color: blue; } .cls { color: red; }</style>',
			'<p id="id" class="cls">Text</p>',
		);

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('color: blue', $result);
		$this->assertStringNotContainsString('color: red', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testLaterDeclarationWinsWhenSpecificityIsEqual(): void {
		$html = $this->document(
			'<style>.a { color: red; } .b { color: blue; }</style>',
			'<p class="a b">Text</p>',
		);

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('color: blue', $result);
		$this->assertStringNotContainsString('color: red', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testImportantOverridesHigherSpecificityOfANonImportantDeclaration(): void {
		$html = $this->document(
			'<style>.a { color: red !important; } #id { color: blue; }</style>',
			'<p id="id" class="a">Text</p>',
		);

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('color: red', $result);
		$this->assertStringNotContainsString('color: blue', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testExistingInlineStyleAttributeWinsOverStylesheetDeclarationsOfEqualImportance(): void {
		$html = $this->document(
			'<style>#id { color: blue; }</style>',
			'<p id="id" style="color: green;">Text</p>',
		);

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('color: green', $result);
		$this->assertStringNotContainsString('color: blue', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testImportantStylesheetDeclarationOverridesExistingInlineStyleAttribute(): void {
		$html = $this->document(
			'<style>#id { color: blue !important; }</style>',
			'<p id="id" style="color: green;">Text</p>',
		);

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('color: blue', $result);
		$this->assertStringNotContainsString('color: green', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testLaterLayerWinsOverEarlierLayerRegardlessOfSourceOrder(): void {
		$css = '@layer base, override; @layer override { p { color: blue; } } @layer base { p { color: red; } }';

		$result = $this->inliner->inline($this->document('', '<p>Text</p>'), $css);

		$this->assertStringContainsString('color: blue', $result);
		$this->assertStringNotContainsString('color: red', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testUnlayeredDeclarationAlwaysWinsOverALayeredDeclaration(): void {
		$css = 'p { color: blue; } @layer a { p { color: red; } }';

		$result = $this->inliner->inline($this->document('', '<p>Text</p>'), $css);

		$this->assertStringContainsString('color: blue', $result);
		$this->assertStringNotContainsString('color: red', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testNestedSelectorsAreCombinedWithTheirParent(): void {
		$css = '.parent { color: red; .child { color: blue; } &.active { color: green; } }';

		$result = $this->inliner->inline(
			$this->document('<style>' . $css . '</style>',
			'<div class="parent"><p class="child">Child</p></div><div class="parent active">Active</div>')
		);

		$this->assertStringContainsString('<p class="child" style="color: blue;">', $result);
		$this->assertStringContainsString('class="parent active" style="color: green;"', $result);
	}


	/**
	 * Reproduces the bug of tijsverkoyen/css-to-inline-styles, which split selectors with functional pseudo-classes
	 * (e.g. :is(), :where(), :not(), :has()) at every comma inside the parentheses instead of only at the top level.
	 *
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testSelectorWithCommaSeparatedFunctionalPseudoClassArgumentIsKeptIntactWhenNotInlinable(): void {
		$css = '.Env-Development :is(h1, h2, h3, h4, h5, h6)::before { content: "warn"; }';
		$html = $this->document('<style>' . $css . '</style>', '<div class="Env-Development"><h1>Title</h1><h3>Sub</h3></div>');

		$result = $this->inliner->inline($html);

		// The selector must survive as a single, unsplit rule in the kept <style> output
		$this->assertStringContainsString(
			'.Env-Development :is(h1, h2, h3, h4, h5, h6)::before { content: "warn" !important; }',
			$result,
		);

		// Pseudo-elements cannot be inlined, so the heading elements themselves must not receive a style attribute
		$this->assertStringContainsString('<h1>Title</h1>', $result);
		$this->assertStringContainsString('<h3>Sub</h3>', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testMediaQueryDeclarationsAreKeptAndMarkedImportant(): void {
		$css = '@media (prefers-color-scheme: dark) { body { background: #000000; } }';
		$html = $this->document('<style>' . $css . '</style>', '<p>Text</p>');

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString(
			'@media (prefers-color-scheme: dark) { .MailRule-1 { background: #000000 !important; } }',
			$result,
		);
		$this->assertStringContainsString('<body class="MailRule-1">', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testHoverPseudoClassDeclarationsAreKeptInsteadOfInlined(): void {
		$css = 'a:hover { color: red; }';
		$html = $this->document('<style>' . $css . '</style>', '<a href="/">Link</a>');

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('a:hover { color: red !important; }', $result);
		$this->assertStringNotContainsString('style="color: red;"', $result);
	}


	/**
	 * Custom properties matched via a selector must be inlined onto the element itself, not just kept internally
	 * for resolving var() references on other elements.
	 *
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testCustomPropertyIsInlinedOntoTheMatchedElementAndResolvedViaVarOnDescendants(): void {
		$css = ':root { --accent: teal; } p { color: var(--accent); }';
		$html = $this->document('<style>' . $css . '</style>', '<p>Text</p>');

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('--accent: teal', $result);
		$this->assertStringContainsString('color: teal', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testVarFallbackValueIsUsedWhenTheCustomPropertyIsMissing(): void {
		/** @noinspection CssUnresolvedCustomProperty */
		$html = $this->document('<style>p { color: var(--missing, orange); }</style>', '<p>Text</p>');

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('color: orange', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 * @noinspection CssUnusedSymbol
	 */
	public function testNestedVarFallbacksAreResolvedRecursively(): void {
		/** @noinspection CssUnresolvedCustomProperty */
		$css = <<<'CSS'
			:root {
				--primary-color: #336699;
				--button-color: var(--missing-button, var(--primary-color, #333));
			}
			.button {
				color: var(--button-color, var(--primary-color, #333));
				border-color: var(--missing-border, var(--missing-secondary, rgb(1, 2, 3)));
			}
			.fallback {
				color: var(--missing-color, var(--missing-secondary, #333));
			}
			CSS;
		$html = $this->document('<style>' . $css . '</style>', '<p class="button">Button</p><p class="fallback">Fallback</p>');

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('--button-color: #336699', $result);
		$this->assertStringContainsString('color: #336699', $result);
		$this->assertStringContainsString('border-color: rgb(1, 2, 3)', $result);
		$this->assertStringContainsString('color: #333', $result);
	}


	/**
	 * Exercises variable inheritance and fallback resolution across a larger e-mail-like document.
	 *
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 * @noinspection CssUnusedSymbol
	 * @noinspection CssNoGenericFontName
	 * @noinspection HtmlUnknownTarget
	 */
	public function testComplexEmailMarkupAndStylesAreInlined(): void {
		/** @noinspection CssUnresolvedCustomProperty */
		$css = <<<'CSS'
			:root {
				--primary-color: #2563eb;
				--surface-color: var(--missing-surface, #f8fafc);
				--button-color: var(--missing-button, var(--primary-color, #333));
				--body-font: Arial, sans-serif;
			}
			.email {
				background-color: var(--surface-color);
				color: var(--text-color, #334155);
				font-family: var(--body-font);
				margin: 0 auto;
				max-width: 640px;
				width: 100%;
			}
			.email .header {
				background-color: var(--button-color, var(--primary-color, #333));
				padding: var(--header-padding, 24px);
			}
			.email .header h1 {
				color: #ffffff;
				font-size: 28px;
				margin: 0;
			}
			.email .content {
				background: #ffffff;
				padding: var(--content-padding, 32px 24px);
			}
			.email .content p {
				line-height: 1.5;
				margin: 0 0 16px;
			}
			.email .notice {
				border: 1px solid var(--border-color, var(--missing-border, rgb(226, 232, 240)));
				padding: 16px;
			}
			.email .button {
				background-color: var(--button-color, #333);
				color: #ffffff;
				display: inline-block;
				padding: 12px 20px;
				text-decoration: none;
			}
			.email table {
				border-collapse: collapse;
				width: 100%;
			}
			.email td {
				vertical-align: top;
			}
			.email .footer {
				color: var(--muted-color, #64748b);
				font-size: 12px;
				padding: 20px 24px;
				text-align: center;
			}
			@media (max-width: 600px) {
				.email .content {
					padding: 20px 16px;
				}
				.email .button {
					display: block;
				}
			}
			CSS;
		$html = $this->document(
			'<style>' . $css . '</style>',
			<<<'HTML'
				<table class="email" role="presentation">
					<tr>
						<td class="header">
							<h1>Monthly update</h1>
							<p>Important news for our subscribers.</p>
						</td>
					</tr>
					<tr>
						<td class="content">
							<p>Hello, and thank you for reading this update.</p>
							<div class="notice">
								<strong>New this month</strong>
								<p>Several improvements are now available in your account.</p>
								<a class="button" href="{{accountUrl}}">Open your account</a>
							</div>
							<p>We will keep you informed about future changes and announcements.</p>
						</td>
					</tr>
					<tr>
						<td class="footer">
							<p>You are receiving this message because you subscribed to our newsletter.</p>
							<a href="{{unsubscribeUrl}}">Unsubscribe</a>
						</td>
					</tr>
				</table>
				HTML,
		);

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('background-color: #f8fafc', $result);
		$this->assertStringContainsString('font-family: Arial, sans-serif', $result);
		$this->assertStringContainsString('background-color: #2563eb', $result);
		$this->assertStringContainsString('border: 1px solid rgb(226, 232, 240)', $result);
		$this->assertStringContainsString('width="100%"', $result);
		$this->assertStringContainsString('@media (max-width: 600px)', $result);
		$this->assertStringContainsString('{ display: block !important; }', $result);
		$this->assertStringContainsString('<a class="button MailRule-', $result);
		$this->assertStringContainsString('href="{{accountUrl}}"', $result);
		$this->assertStringContainsString('href="{{unsubscribeUrl}}"', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testDeclarationIsDroppedWhenItsVarReferenceHasNoFallbackAndTheVariableIsMissing(): void {
		/** @noinspection CssUnresolvedCustomProperty */
		$html = $this->document('<style>p { color: var(--missing); font-size: 14px; }</style>', '<p>Text</p>');

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('style="font-size: 14px;"', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testStyleElementWithDataKeepAttributeIsLeftCompletelyUntouched(): void {
		$html = $this->document('<style data-keep>.foo{color:red}</style>', '<p class="foo">Text</p>');

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('data-keep', $result);
		$this->assertStringContainsString('.foo{color:red}', $result);
		$this->assertStringNotContainsString('<p class="foo" style=', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testUrlAttributesWithTemplatePlaceholdersSurviveSerialization(): void {
		/** @noinspection HtmlUnknownTarget */
		$html = $this->document('', '<a href="{{unsubscribeUrl}}">Unsubscribe</a>');

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('href="{{unsubscribeUrl}}"', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testNonceIsWrittenOntoTheGeneratedStyleElementWhenProvided(): void {
		$html = $this->document('<style>a:hover { color: red; }</style>', '<a href="/">Link</a>');

		$result = $this->inliner->inline($html, '', 'abc123');

		$this->assertStringContainsString('<style nonce="abc123">', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testNoNonceAttributeIsWrittenWhenNoneIsProvided(): void {
		$html = $this->document('<style>a:hover { color: red; }</style>', '<a href="/">Link</a>');

		$result = $this->inliner->inline($html);

		$this->assertStringNotContainsString('nonce', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testPixelWidthIsCopiedAsAnAttributeForOutlookOnImagesAndTables(): void {
		$css = 'img { width: 200px; } table { width: 100%; }';
		/** @noinspection HtmlRequiredAltAttribute, HtmlUnknownTarget */
		$html = $this->document('<style>' . $css . '</style>', '<img src="test.jpg"><table><tr><td>Cell</td></tr></table>');

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('width="200"', $result);
		$this->assertStringContainsString('width="100%"', $result);
	}


	/**
	 * The markup is the same for all cases: an outer and a nested `.row`, each with a paragraph.
	 *
	 * @return array<string, array{string, string|null, string|null, string|null}> CSS and the expected color of the outer row, the outer
	 *   paragraph and the inner paragraph
	 */
	public static function scopeProvider(): array {
		return [
			'descendants of the root' => ['@scope (.row) { p { color: red; } }', null, 'red', 'red'],
			'root does not match without :scope' => ['@scope (.row) { .outer { color: red; } }', null, null, null],
			'root matches with :scope' => ['@scope (.outer) { :scope { color: red; } }', 'red', null, null],
			'root matches with &' => ['@scope (.outer) { & { color: red; } }', 'red', null, null],
			'declarations without a selector' => ['@scope (.outer) { color: red; }', 'red', null, null],
			'relative selector' => ['@scope (.outer) { > p { color: red; } }', null, 'red', null],
			':scope inside of :where()' => ['@scope (.outer) { :where(:scope) > p { color: red; } }', null, 'red', null],
			':scope inside of :is() with a list' => ['@scope (.outer) { :is(h1, :scope > p) { color: red; } }', null, 'red', null],
			'limit' => ['@scope (.outer) to (.inner) { p { color: red; } }', null, 'red', null],
			'limit equal to the root' => ['@scope (.outer) to (.row) { p { color: red; } }', null, 'red', null],
			'limit relative to the root' => ['@scope (.outer) to (:scope > p) { p { color: red; } }', null, null, 'red'],
			'list of roots' => ['@scope (.missing, .inner) { p { color: red; } }', null, null, 'red'],
			'implicit :scope adds no specificity' => ['p { color: blue; } @scope (.outer) { p { color: red; } }', null, 'red', 'red'],
			'higher specificity wins over the scope' => [
				'p.text { color: blue; } @scope (.outer) { p { color: red; } }', null, 'blue', 'blue',
			],
			':scope has the specificity of a class' => [
				'@scope (.outer) { :scope p { color: red; } } div p { color: blue; }', null, 'red', 'red',
			],
			'closer root wins over source order' => [
				'@scope (.inner) { p { color: red; } } @scope (.outer) { p { color: blue; } }', null, 'blue', 'red',
			],
			'scoped rule wins over a later unscoped rule' => [
				'@scope (.outer) { p { color: red; } } p { color: blue; }', null, 'red', 'red',
			],
			'layer wins over proximity' => [
				'@layer a, b; @layer a { @scope (.inner) { p { color: red; } } } @layer b { p { color: blue; } }', null, 'blue', 'blue',
			],
			'nested scopes' => ['@scope (.outer) { @scope (.inner) { p { color: red; } } }', null, null, 'red'],
			'nested scope outside of the outer scope' => ['@scope (.inner) { @scope (.outer) { p { color: red; } } }', null, null, null],
			'inside of a style rule' => ['.outer { @scope (& > .inner) { p { color: red; } } }', null, null, 'red'],
			'nested rules' => ['@scope (.outer) { .inner { p { color: red; } } }', null, null, 'red'],
		];
	}


	/**
	 * @param string $css
	 * @param string|null $outerRow
	 * @param string|null $outerText
	 * @param string|null $innerText
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	#[DataProvider('scopeProvider')]
	public function testScopedRulesAreInlined(string $css, ?string $outerRow, ?string $outerText, ?string $innerText): void {
		$html = $this->document(
			'<style>' . $css . '</style>',
			'<div class="row outer"><p class="text">Outer</p><div class="row inner"><p class="text">Inner</p></div></div>',
		);

		$result = $this->inliner->inline($html);

		$style = static fn (?string $color): string => $color === null ? '' : ' style="color: ' . $color . ';"';
		$this->assertStringContainsString('<div class="row outer"' . $style($outerRow) . '>', $result);
		$this->assertStringContainsString('<p class="text"' . $style($outerText) . '>Outer</p>', $result);
		$this->assertStringContainsString('<p class="text"' . $style($innerText) . '>Inner</p>', $result);
		$this->assertStringNotContainsString('<style', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testCustomPropertyIsResolvedInScopedRules(): void {
		$css = '.column { --width: 31.33%; } @scope (table) { td { width: var(--width, 100%); } }';
		$html = $this->document('<style>' . $css . '</style>', '<table><tr><td class="column">Cell</td></tr></table>');

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('<td class="column" style="width: 31.33%; --width: 31.33%;" width="31.33%">', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testScopedRulesWithRuntimeConditionsAreWrittenWithoutScope(): void {
		$css = '@scope (.row) to (.end) { @media (width <= 640px) { p { color: red; } } a:hover { color: blue; } }';
		$html = $this->document(
			'<style>' . $css . '</style>',
			'<div class="row"><p>Text</p><a href="/">Link</a><div class="end"><p>End</p></div></div>'
		);

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('@media (max-width: 640px) { .MailRule-1 { color: red !important; } }', $result);
		$this->assertStringContainsString("\n" . '.MailRule-2:hover { color: blue !important; }', $result);
		$this->assertStringContainsString('<p class="MailRule-1">Text</p><a href="/" class="MailRule-2">Link</a>', $result);
		$this->assertStringContainsString('<p>End</p>', $result);
		$this->assertStringNotContainsString('@scope', $result);
	}


	/**
	 * The markup is the same for all cases: `<div id="area" class="box"><p>Text</p></div>`
	 *
	 * @return array<string, array{string, array<string>}> CSS and the expected rules in the style element
	 */
	public static function conditionalCascadeProvider(): array {
		$media = static fn (int $number, string $declarations): string =>
			'@media (max-width: 600px) { .MailRule-' . $number . ' { ' . $declarations . ' } }';

		return [
			'winning rule' => [
				'.box { color: red; } @media (width <= 600px) { .box { color: blue; } }',
				[$media(1, 'color: blue !important;')],
			],
			'higher specificity wins over the condition' => [
				'#area { color: red; } @media (width <= 600px) { .box { color: blue; } }',
				[],
			],
			'later rule wins over the condition' => [
				'@media (width <= 600px) { .box { color: blue; } } .box { color: red; }',
				[],
			],
			'shorthand wins over a longhand' => [
				'#area { padding: 0; } @media (width <= 600px) { .box { padding-inline: 15px; } }',
				[],
			],
			'only the losing declaration is removed' => [
				'#area { color: red; } @media (width <= 600px) { .box { color: blue; margin: 0; } }',
				[$media(1, 'margin: 0 !important;')],
			],
			'winning longhand is repeated after a shorthand' => [
				'#area { padding-left: 5px; } @media (width <= 600px) { .box { padding: 10px; } }',
				[$media(1, 'padding: 10px !important;'), $media(2, 'padding-left: 5px !important;')],
			],
			'conditional rules keep their priority' => [
				'@media (width <= 600px) { #area { color: blue; } } @media (width <= 400px) { .box { color: red; } }',
				[
					'@media (max-width: 400px) { .MailRule-1 { color: red !important; } }' . "\n"
						. $media(2, 'color: blue !important;'),
				],
			],
			'important declaration wins' => [
				'#area { color: red; } @media (width <= 600px) { .box { color: blue !important; } }',
				[$media(1, 'color: blue !important;')],
			],
			'custom property changes a static declaration' => [
				'.box { --size: 50%; } .box { width: var(--size); } @media (width <= 600px) { .box { --size: 100%; } }',
				[$media(1, 'width: 100% !important;')],
			],
			'custom property is inherited' => [
				':root { --space: 20px; } p { margin: var(--space); } @media (width <= 600px) { :root { --space: 10px; } }',
				[$media(1, 'margin: 10px !important;')],
			],
			'custom property loses' => [
				'html:root { --space: 20px; } p { margin: var(--space); } @media (width <= 600px) { :root { --space: 10px; } }',
				[],
			],
			'rule without a matching element is kept' => [
				'@media (width <= 600px) { .client { color: blue; } }',
				['@media (max-width: 600px) { .client { color: blue !important; } }'],
			],
		];
	}


	/**
	 * @param string $css
	 * @param array<string> $expected
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	#[DataProvider('conditionalCascadeProvider')]
	public function testConditionalRulesKeepTheResultOfTheCascade(string $css, array $expected): void {
		$html = $this->document('<style>' . $css . '</style>', '<div id="area" class="box"><p>Text</p></div>');

		$result = $this->inliner->inline($html);

		if ($expected === []) {
			$this->assertStringNotContainsString('<style', $result);
			$this->assertStringNotContainsString('MailRule-', $result);
		}

		foreach ($expected as $rule) {
			$this->assertStringContainsString($rule, $result);
		}
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testScopeWithDynamicRootIsKept(): void {
		$html = $this->document('<style>@scope (.row:hover) { p { color: red; } }</style>', '<div class="row"><p>Text</p></div>');

		$result = $this->inliner->inline($html);

		$this->assertStringContainsString('@scope (.row:hover) { :where(:scope) p { color: red !important; } }', $result);
		$this->assertStringContainsString('<p>Text</p>', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testDecimalWidthIsNotTruncatedInTheAttributeForOutlook(): void {
		$css = ':root { --columnWidth: 22.75%; } td { width: var(--columnWidth); } table { width: 99.5px; } img { width: 33.33%; }';
		/** @noinspection HtmlRequiredAltAttribute, HtmlUnknownTarget */
		$html = $this->document('<style>' . $css . '</style>', '<table><tr><td><img src="test.jpg"></td></tr></table>');

		$result = $this->inliner->inline($html);

		// Percentages keep their decimals, pixels are rounded to the closest integer
		$this->assertStringContainsString('<td style="width: 22.75%;" width="22.75%">', $result);
		$this->assertStringContainsString('<table style="width: 99.5px;" width="100">', $result);
		// Percentages are not valid for images
		$this->assertStringContainsString('<img src="test.jpg" style="width: 33.33%;">', $result);
	}


	/**
	 * @return void
	 * @throws \DOMException
	 * @throws \Random\RandomException
	 * @covers \Awyiss\Utility\Mail\Inliner\CssInliner::inline()
	 */
	public function testAdditionalCssParameterIsAppliedBeforeTheDocumentsOwnStyleTags(): void {
		$result = $this->inliner->inline($this->document('', '<p>Text</p>'), 'p { color: red; }');

		$this->assertStringContainsString('style="color: red;"', $result);
	}
}

