<?php declare(strict_types=1);


namespace Awyiss\Test\TestCase\Utility\Mail\Inliner;


use Awyiss\Test\TestSuite\TestCase;
use Awyiss\Utility\Mail\Inliner\CssInliner;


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
			'@media (prefers-color-scheme: dark) { body { background: #000000 !important; } }',
			$result,
		);
		$this->assertStringNotContainsString('<body style=', $result);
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
		$this->assertStringContainsString('.email .button { display: block !important; }', $result);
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

