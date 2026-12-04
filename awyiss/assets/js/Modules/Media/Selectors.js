// noinspection JSUnusedGlobalSymbols,NpmUsedModulesInstalled

import NestedListHandler from 'NestedListHandler';
import Sortable from 'SortableJS/sortable';
import setValue from 'Form/ControlValue';

export default class Selectors {
	/**
	 * The event handler instance.
	 * @type {EventHandler}
	 */
	eventHandler = window.eventHandler;
	/**
	 * The single media selector.
	 * @type {string}
	 */
	singleFileSelector = '.MediaSelector-SingleFile';
	/**
	 * The multi media selector.
	 * @type {string}
	 */
	multiFileSelector = '.MediaSelector-MultiFile';
	/**
	 * The observer for the crop frame.
	 * @type {Observer}
	 */
	observer = window.observer;
	/**
	 * The overlay instance.
	 * @type {Overlay}
	 */
	overlay = null;

	constructor(overlay) {
		this.overlay = overlay;

		// Initialize the selectors
		document.querySelectorAll(this.singleFileSelector).forEach(this.initSelector.bind(this));
		document.querySelectorAll(this.multiFileSelector).forEach(this.initSelector.bind(this));

		new MediaFolderSelect();

		this.observer.addObserver(this.observeSelectors.bind(this));
	}

	/**
	 * @param {HTMLElement} element
	 */
	initSelector(element) {
		const preview = element.querySelector('.MediaSelector-Preview');
		element.preview = preview;

		if (element.matches(this.singleFileSelector)) {
			this.eventHandler.add('click', event => this.openOverlay(event, element, preview.dataset.mediaFolderId), preview);

			// Bind the remove handler
			const removeButton = element.querySelector('.MediaSelector-Remove');
			if (removeButton) {
				this.eventHandler.add('click', this.removeMedia.bind(this, element), removeButton);
			}
			element.useMedia = this.useMedia.bind(this, element);
			element.mediaLimit = 1;

			if (element.dataset.mediaIdInputSelector) {
				element.mediaIdInput = element.querySelector(element.dataset.mediaIdInputSelector);
			}
			else {
				element.mediaIdInput = element.querySelector('input[name^="mediaAssignments"][name$="[mediaId]"]');
			}

			if (!element.mediaIdInput) {
				element.mediaIdInput = element.querySelector('.MediaSelector-MediaId') || element.querySelector('input[type="text"]');
			}

			return;
		}

		const selector = element.querySelector('.MediaSelector-MediaSelect');
		this.eventHandler.add('click', event => this.openOverlay(event, element), selector);
		this.eventHandler.add('click', this.removeMedia.bind(this, element), preview);

		element.sortable = Sortable.create(preview, {
			chosenClass: 'SortableChosen',
			filter: '.MediaSelector-MediaSelect',
			ghostClass: 'SortableGhost',
			swapThreshold: .6,
			onEnd: () => {
				if (typeof window.formLeaveConfirmation === 'object') {
					window.formLeaveConfirmation.formChanged();
				}
			},
			onMove: event => {
				if (event.related.matches('.MediaSelector-MediaSelect')) {
					return false;
				}
			},
		});

		element.useMedia = this.addMedia.bind(this, element);
		element.mediaLimit = false;
		element.selector = element.querySelector('.MediaSelector-MediaSelect');
	}

	/**
	 * @param {MouseEvent} event - The event that triggered the overlay.
	 * @param {HTMLElement} element - The media selector element.
	 * @param {string|null} mediaFolderId - The ID of the media folder.
	 */
	openOverlay(event, element, mediaFolderId = null) {
		if (event.target.closest('.MediaSelector-Remove')) {
			return;
		}

		const openEvent = new CustomEvent('overlay.open', {
			detail: {
				opener: element,
			},
		});

		this.overlay.openOverlay(openEvent, mediaFolderId ? parseInt(mediaFolderId) : null);
	}

	/**
	 * @param {HTMLElement} element - The multi-file media selector.
	 * @param {HTMLElement} media - The selected media element.
	 */
	addMedia(element, media) {
		const template = element.querySelector('.MediaSelector-Template');

		// Clone the media item
		// noinspection DuplicatedCode
		const mediaListItem = document.createElement('div');
		mediaListItem.classList.add('Media-ListItem');
		mediaListItem.title = media.title;

		// Remove any children that aren't .Preview or .Name
		media.childNodes.forEach(child => {
			if (child.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			if (child.classList.contains('Preview') || child.classList.contains('Name')) {
				const clonedChild = child.cloneNode(true);
				mediaListItem.appendChild(clonedChild);
			}
		});

		template.content.childNodes.forEach(child => {
			if (child.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			child = child.cloneNode(true);
			mediaListItem.appendChild(child);
		});

		const id = parseInt(media.getAttribute('id').replace(/\D/g, ''));
		const mediaIdInput = mediaListItem.querySelector('input[name^="mediaAssignments"][name$="[]"]');
		setValue(mediaIdInput, id);

		// Add the media item into the preview area but before the add button
		// noinspection JSUnresolvedReference
		element.preview.insertBefore(mediaListItem, element.selector);

		if (typeof window.formLeaveConfirmation === 'object') {
			window.formLeaveConfirmation.formChanged();
		}
	}


	/**
	 * @param {HTMLElement} element
	 * @param {HTMLElement} media
	 */
	useMedia(element, media) {
		// Remove any existing media items
		element.querySelectorAll('.Media-ListItem').forEach(media => media.remove());

		// Clone the media item
		// noinspection DuplicatedCode
		const mediaListItem = document.createElement('div');
		mediaListItem.classList.add('Media-ListItem');
		mediaListItem.title = media.title;

		// Remove any children that aren't .Preview or .Name
		media.childNodes.forEach(child => {
			if (child.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			if (child.classList.contains('Preview') || child.classList.contains('Name')) {
				const clonedChild = child.cloneNode(true);
				mediaListItem.appendChild(clonedChild);
			}
		});

		const data = media.dataset.mediaData ? JSON.parse(media.dataset.mediaData) : {};
		const id = data.id ?? parseInt(media.getAttribute('id').replace(/\D/g, ''));

		// Add the media item to the selector
		// noinspection JSUnresolvedReference
		element.preview.appendChild(mediaListItem);

		// noinspection JSUnresolvedReference
		setValue(element.mediaIdInput, id);

		if (typeof window.formLeaveConfirmation === 'object') {
			window.formLeaveConfirmation.formChanged();
		}
	}

	/**
	 * @param {HTMLElement} element
	 * @param {MouseEvent} event - The event that triggered the removal.
	 */
	removeMedia(element, event) {
		if (element.matches(this.singleFileSelector)) {
			if (typeof window.formLeaveConfirmation === 'object') {
				window.formLeaveConfirmation.formChanged();
			}

			// noinspection JSUnresolvedReference
			element.preview.querySelectorAll('.Media-ListItem').forEach(media => media.remove());
			// noinspection JSUnresolvedReference
			setValue(element.mediaIdInput, '');

			return;
		}

		if (event.target.matches('.MediaSelector-Remove')) {
			if (typeof window.formLeaveConfirmation === 'object') {
				window.formLeaveConfirmation.formChanged();
			}

			event.target.closest('.Media-ListItem').remove();
		}
	}

	/**
	 * @param {MutationRecord} mutation - The mutation to observe.
	 */
	observeSelectors(mutation) {
		mutation.addedNodes.forEach(node => {
			if (node.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			if (node.matches(this.singleFileSelector) || node.matches(this.multiFileSelector)) {
				this.initSelector(node);
			}

			// Also check the children of the node
			node.querySelectorAll(this.singleFileSelector).forEach(this.initSelector.bind(this));
			node.querySelectorAll(this.multiFileSelector).forEach(this.initSelector.bind(this));
		});
	}
}

/**
 * Class to handle the media folder selection
 */
export class MediaFolderSelect {
	/**
	 * The input element the selection was triggered from.
	 *
	 * @type {HTMLInputElement|null}
	 */
	activeInput = null;
	/**
	 * The overlay element.
	 *
	 * @type {HTMLDialogElement} overlay
	 */
	dialog;
	/**
	 * The folder selector.
	 * @type {string}
	 */
	folderSelector = '.MediaSelector-Folder';
	/**
	 * Whether the form has been changed when opening the overlay.
	 *
	 * @type {boolean} isFormChanged
	 */
	isFormChanged = false;
	/**
	 * The observer for the crop frame.
	 * @type {Observer}
	 */
	observer = window.observer;
	/**
	 * Whether a media folder selection request is currently running.
	 *
	 * @type {boolean}
	 */
	isFetching = false;
	/**
	 * The controller for the current media folder selection request.
	 *
	 * @type {AbortController|null}
	 */
	requestController = null;

	constructor() {
		document.querySelectorAll(this.folderSelector).forEach(this.initFolderSelector.bind(this));

		this.observer.addObserver(this.observeMutations.bind(this));
	}

	/**
	 * Create the dialog element.
	 *
	 * @returns {void}
	 */
	createDialog() {
		this.dialog = document.createElement('dialog');
		this.dialog.id = 'MediaFolderSelectOverlay';

		this.dialog.addEventListener('close', () => {
			// Prevent a response received after closing from repopulating the cleared dialog.
			this.requestController?.abort();
			this.requestController = null;
			this.isFetching = false;
			this.activeInput = null;

			// Remove all children from the dialog
			while (this.dialog.firstChild) {
				this.dialog.removeChild(this.dialog.firstChild);
			}

			// Reset the form changed status
			window.formLeaveConfirmation.setUnsavedChanges(this.isFormChanged);
		});

		this.dialog.addEventListener('click', event => this.handleDialogClick(event));

		this.dialog.addEventListener('dblclick', event => {
			// If the target is a checkbox, use
			if (event.target.matches('label')) {
				const checkbox = event.target.querySelector('input[type="checkbox"]');
				const title = checkbox.parentElement.querySelector('.Title').textContent;

				setValue(this.activeInput, checkbox.value || '', 'input');
				this.activeInput.parentElement.querySelector('output').textContent = title;
				this.isFormChanged = true;

				this.dialog.close();
			}
		});

		this.dialog.addEventListener('keypress', event => {
			// Prevent the dialog from closing when pressing the enter key
			if (event.key === 'Enter') {
				event.preventDefault();
			}
		});

		// Append dialog to body
		document.body.appendChild(this.dialog);
	}


	/**
	 * Initialize the folder selector.
	 */
	initFolderSelector(element) {
		element.addEventListener('click', event => this.openOverlay(event, element));
	}


	/**
	 * Fetch the media folder selection form.
	 *
	 * @param {Event} event
	 * @param {AbortSignal} signal
	 * @param {HTMLInputElement} activeInput
	 * @returns {Promise<Element>}
	 */
	async fetchMediaFolderSelect(event, signal, activeInput) {
		let includeHidden = '';
		if (event.ctrlKey || event.metaKey) {
			includeHidden = 'include-hidden:1/';
		}

		const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

		const response = await fetch(`${baseUrl}backend/${languageShortcode}/media/folder-select/${includeHidden}`, {
			method: 'POST',
			signal: signal,
			headers: {
				'Content-Type': 'application/json',
				'X-Requested-With': 'XMLHttpRequest',
				'X-CSRF-Token': csrfToken,
			},
			body: JSON.stringify({
				mediaFolderId: activeInput.value,
			}),
		});

		const html = await response.text();

		const parser = new DOMParser();
		const doc = parser.parseFromString(html, "text/html");

		return doc.querySelector('#Content')?.querySelector('.Form');
	}


	/**
	 * Open the overlay to configure the module.
	 *
	 * @param {Event} event
	 * @param {HTMLElement} element
	 * @returns {Promise<void>}
	 */
	async openOverlay(event, element) {
		if (this.isFetching) {
			return;
		}

		this.isFormChanged = window.formLeaveConfirmation.hasUnsavedChanges();
		const activeInput = element.querySelector('input[type="text"]');
		if (!activeInput) {
			return;
		}

		this.activeInput = activeInput;
		const requestController = new AbortController();
		// Keep the controller available so the close handler can cancel this request.
		this.requestController = requestController;
		this.isFetching = true;

		if (!this.dialog) {
			this.createDialog();
		}

		// Remove stale form content before a newer request repopulates the dialog.
		while (this.dialog.firstChild) {
			this.dialog.removeChild(this.dialog.firstChild);
		}

		// Keep the loading dialog visible so the user can cancel the request while it is pending.
		if (!this.dialog.open) {
			this.dialog.showModal();
		}

		try {
			const form = await this.fetchMediaFolderSelect(event, requestController.signal, activeInput);

			// The response may race with close; never add content to a closed or cancelled dialog.
			if (
				!form ||
				requestController.signal.aborted ||
				this.requestController !== requestController ||
				!this.dialog.open
			) {
				return;
			}

			form.classList.remove('Contents');
			this.dialog.appendChild(form);

			// Create a new instance of the nested list handler
			new NestedListHandler('#MediaFolderSelectOverlay ul#MediaFolders-List');
		}
		catch (error) {
			// Closing the dialog intentionally aborts the request and is not an application error.
			if (error.name !== 'AbortError') {
				throw error;
			}
		}
		finally {
			if (this.requestController === requestController) {
				this.requestController = null;
				this.isFetching = false;
			}
		}
	}


	/**
	 * Handle the click event on the dialog.
	 *
	 * @param {MouseEvent} event
	 */
	handleDialogClick(event) {
		if (event.target.matches('.Button-Success.Button-Save')) {
			event.preventDefault();

			// Get the ckecked checkbox and use its value
			const checkbox = this.dialog.querySelector('input[type="checkbox"]:checked');
			const title = checkbox?.parentElement.querySelector('.Title').textContent;

			setValue(this.activeInput, checkbox?.value || '', 'input');
			this.activeInput.parentElement.querySelector('output').textContent = title;
			this.isFormChanged = true;


			this.dialog.close();

			return;
		}

		// If the click event was on an input, uncheck all other checkboxes
		if (event.target.matches('input[name="mediaFolderId"]')) {
			const checkbox = event.target;
			const checked = this.dialog.querySelectorAll('input[type="checkbox"]:checked');

			for (const item of checked) {
				if (item !== checkbox) {
					setValue(item, false, null);
				}
			}
		}

		if (event.target.matches('.Button-Close')) {
			event.preventDefault();
			this.dialog.close();
		}
	}


	/**
	 * Observe mutations in the DOM and set up the duplicate of configuration.
	 *
	 * @param {MutationRecord} mutation - The mutation to observe.
	 */
	observeMutations(mutation) {
		mutation.addedNodes.forEach((node) => {
			if (node.nodeType === Node.ELEMENT_NODE) {
				if (node.matches(this.folderSelector)) {
					this.initFolderSelector(node);
				}

				const elements = node.querySelectorAll(this.folderSelector);
				elements.forEach((element) => {
					this.initFolderSelector(element);
				});
			}
		});
	}
}
