// noinspection JSUnusedGlobalSymbols

import AssignableTemplateElements from 'Form/AssignableTemplateElements';

export default class NewsletterContentTemplatesController {
	/**
	 * The observer instance.
	 * @type {Observer}
	 */
	observer = window.observer;

	constructor() {
		if (!document.body.classList.contains('NewsletterContentTemplatesController')) {
			return;
		}

		if (document.body.classList.contains('AddAction') || document.body.classList.contains('EditAction')) {
			this.initForm(document.querySelector('.NewsletterContentTemplates.Form'));
		}
	}

	/**
	 * Initialize the form
	 * @param {HTMLElement} form The form element
	 */
	initForm(form) {
		this.observer.addObserver(this.observeMutations.bind(this), form);

		new AssignableTemplateElements('.NewsletterContentElements-List', form);
	}

	/**
	 * Observe mutations in the DOM and initialize the form if necessary.
	 *
	 * @param {MutationRecord} mutation - The mutation to observe.
	 */
	observeMutations(mutation) {
		if (!mutation.addedNodes.length > 0) {
			return;
		}

		mutation.addedNodes.forEach((node) => {
			if (node.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			const selector = '.Fieldset-NewsletterContentElements';
			if (node.matches(selector)) {
				new AssignableTemplateElements('.NewsletterContentElements-List', node);
			}

			const children = node.querySelectorAll(selector);
			children.forEach((child) => {
				new AssignableTemplateElements('.NewsletterContentElements-List', child);
			});
		});
	}
}

/**
 * Expose the class globally
 * @global
 * @type {NewsletterContentTemplatesController}
 */
window.NewsletterContentTemplatesController = NewsletterContentTemplatesController;
