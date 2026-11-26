// noinspection JSUnusedGlobalSymbols,NpmUsedModulesInstalled

import SeoSnippet from 'SeoSnippet';

/**
 * Controller for the newsletter pages
 */
export default class NewslettersController {
	/**
	 * The batch text area instance.
	 * @type {BatchTextArea}
	 */
	batchTextArea;
	/**
	 * The event handler instance.
	 * @type {EventHandler}
	 */
	eventHandler = window.eventHandler;
	/**
	 * The SEO snippet instance.
	 * @type {SeoSnippet}
	 */
	seoSnippet;

	constructor() {
		if (
			document.body.classList.contains('AddAction') ||
			document.body.classList.contains('AddBatchAction') ||
			document.body.classList.contains('EditAction')
		) {
			const form = document.querySelector('.Newsletters.Form')

			this.initMeta(form);

			// Initialize the SEO snippet
			this.seoSnippet = new SeoSnippet('.SeoSnippet');
		}
	}

	/**
	 * Initialize the meta title input field
	 *
	 * @param {HTMLElement} form The form element
	 */
	initMeta(form) {
		// Find the title input field
		const titleInput = form.querySelector('input[name="title"]');
		const metaTitleInput = form.querySelector('input[name="metaTitle"]');

		if (!titleInput || !metaTitleInput) {
			return;
		}

		// Add an event listener to the title input field
		this.eventHandler.add('input', () => {
			// Set the placeholder of the meta title input field to the value of the title input field
			// plus the separator and the appendix
			metaTitleInput.placeholder = titleInput.value + metaTitleInput.dataset.separator + metaTitleInput.dataset.appendix;

			// Trigger the input event on the metaTitleInput input field
			metaTitleInput.dispatchEvent(new Event('input', {bubbles: true}));
		}, titleInput);
	}
}

/**
 * Expose the class globally
 * @global
 * @type {NewslettersController}
 */
window.NewslettersController = NewslettersController;
