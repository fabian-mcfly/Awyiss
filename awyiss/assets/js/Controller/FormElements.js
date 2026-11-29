// noinspection JSUnusedGlobalSymbols,NpmUsedModulesInstalled

import ResizableContents from 'ResizableContents';

export default class FormElementsController {
	/**
	 * The event handler instance.
	 * @type {EventHandler}
	 */
	eventHandler = window.eventHandler;
	/**
	 * The form element.
	 * @type {HTMLElement}
	 */
	form = null;

	constructor() {
		if (!document.body.classList.contains('FormElementsController')) {
			return;
		}

		if (document.body.classList.contains('OverviewAction')) {
			this.initOverview();
		}

		const frontendEditor = document.querySelector('.Form.EditFrontendEditor');
		if (frontendEditor) {
			// Find the close buttons and send an event to the parent window
			const closeButtons = frontendEditor.querySelectorAll('.Button-Close');
			closeButtons.forEach(closeButton => {
				if (closeButton.closest('dialog')) {
					return;
				}

				closeButton.addEventListener('click', () => {
					window.parent.postMessage('closeFrontendEditor', window.location.origin);
				});
			});

			document.getElementById('Content').dataset.title = frontendEditor.dataset.title;
			frontendEditor.focus();
		}
	}

	/**
	 * Initialize the logic for the overview.
	 *
	 * @returns {void}
	 */
	initOverview() {
		const nestedList = document.querySelector('.NestedList');
		if (typeof columnWidths !== 'undefined' && nestedList.classList.contains('NestedList-Compact')) {
			this.resizeableElements = new ResizableContents('form-elements', columnWidths);
		}
	}
}

/**
 * Expose the class globally
 * @global
 * @type {FormElementsController}
 */
window.FormElementsController = FormElementsController;