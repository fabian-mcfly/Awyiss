//noinspection JSUnusedGlobalSymbols

/**
 * TitleSetter class.
 * Lazily sets the title attribute of matching elements to their full, whitespace-normalized text content.
 * The title is only computed when the user hovers or focuses an element, so no work is done for elements nobody interacts with.
 * Titles set by this class are marked with a data attribute and recomputed on every interaction, so they never go stale
 * when the element's text changes. Titles that were set by other code are never overwritten.
 */
export default class TitleSetter {
	/**
	 * The selector of the elements that may receive a title attribute.
	 * @type {string}
	 */
	selector = '.DataItem, .Button';

	/**
	 * Marker attribute that identifies titles set by this class.
	 * @type {string}
	 */
	autoAttribute = 'data-auto-title';

	/**
	 * Bound event handler, kept as a property so it can be removed again in destroy().
	 * @type {function(Event): void}
	 */
	handler = (event) => this.update(event);

	/**
	 * @param {string} [selector] - The selector of the elements to set the title attribute for.
	 */
	constructor(selector) {
		if (selector) {
			this.selector = selector;
		}

		document.addEventListener('pointerover', this.handler);
		document.addEventListener('focusin', this.handler);
	}

	/**
	 * Removes the event listeners again.
	 */
	destroy() {
		document.removeEventListener('pointerover', this.handler);
		document.removeEventListener('focusin', this.handler);
	}

	/**
	 * Event handler: resolves the matching element for the event target and updates its title.
	 *
	 * @param {PointerEvent|FocusEvent} event - The pointerover or focusin event.
	 */
	update(event) {
		// Touch devices do not show tooltips, so there is nothing to do
		if (event.pointerType === 'touch') {
			return;
		}

		if (!(event.target instanceof Element)) {
			return;
		}

		const element = event.target.closest(this.selector);
		if (!element) {
			return;
		}

		const isAuto = element.hasAttribute(this.autoAttribute);

		// Never overwrite a title that was set by someone else
		if (element.hasAttribute('title') && !isAuto) {
			return;
		}

		const text = this.getText(element);

		if (text) {
			element.title = text;
			element.setAttribute(this.autoAttribute, '');
		}
		else if (isAuto) {
			// The text became empty, so remove the outdated title again
			element.removeAttribute('title');
			element.removeAttribute(this.autoAttribute);
		}
	}

	/**
	 * Returns the text content of the element with all line breaks, tabs and repeated spaces collapsed to a single space.
	 *
	 * @param {HTMLElement} element - The element to read the text from.
	 * @returns {string} The normalized text.
	 */
	getText(element) {
		return element.textContent.trim().replace(/\s+/g, ' ');
	}
}
