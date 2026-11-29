// noinspection JSUnusedGlobalSymbols,NpmUsedModulesInstalled

import ResizableContents from 'ResizableContents';

export default class GlobalContentsController {
	/**
	 * The event handler instance.
	 * @type {EventHandler}
	 */
	eventHandler = window.eventHandler;
	/**
	 * The resizable handler instance.
	 * @type {ResizableContents}
	 */
	resizeableContent;

	constructor() {
		if (!document.body.classList.contains('GlobalContentsController')) {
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

	initOverview() {
		const nestedListHandler = window.nestedListHandler;

		nestedListHandler.setGroupIdentifierAttribute((list, items) => {
			const identifier =list.closest('fieldset').dataset.identifier;

			items.forEach((item, index) => {
				items[index] = {
					id: item,
					identifier: identifier,
					systemOrder: index + 1,
				}
			});

			return identifier;
		});

		const nestedList = document.querySelector('.NestedList');
		if (typeof columnWidths !== 'undefined' && nestedList.classList.contains('NestedList-Compact')) {
			this.resizeableContent = new ResizableContents('global-contents', columnWidths);
		}
	}
}

/**
 * Expose the class globally
 * @global
 * @type {GlobalContentsController}
 */
window.GlobalContentsController = GlobalContentsController;
