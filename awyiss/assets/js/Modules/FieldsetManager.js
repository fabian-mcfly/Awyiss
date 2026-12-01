//noinspection JSUnusedGlobalSymbols

import DraggableSidebarToggle from 'DraggableSidebarToggle';

/**
 * FieldsetManager class to manage fieldsets in a form.
 */
export default class FieldsetManager {
	/**
	 * The controller class of the current page.
	 * @type {string}
	 */
	controllerClass = document.body.className.split(' ').find(name => name.endsWith('Controller'));
	/**
	 * The event handler instance.
	 * @type {EventHandler}
	 */
	eventHandler = window.eventHandler;
	/**
	 * The fieldsets in the form.
	 * @type {HTMLElement[]}
	 */
	fieldsets
	/**
	 * The number of fieldsets for each normalized class name.
	 * @type {Map<string, number>}
	 */
	fieldsetClassCounts = new Map();
	/**
	 * The number of fieldsets for each serialized dataset.
	 * @type {Map<string, number>}
	 */
	fieldsetDatasetCounts = new Map();
	/**
	 * Cached identifiers for fieldsets.
	 * @type {WeakMap<HTMLElement, string|number>}
	 */
	fieldsetIdentifiers = new WeakMap();
	/**
	 * The fieldset statuses object.
	 * @type {Object}
	 */
	fieldsetStatuses
	/**
	 * The observer for the crop frame.
	 * @type {Observer}
	 */
	observer = window.observer;
	/**
	 * The selector for the fieldsets.
	 * @type {string}
	 */
	selector = '.Overview > fieldset, .Form .Fieldsets > fieldset, .Form .Main-Fieldsets > fieldset, .Form .Sidebar-Fieldsets > fieldset, fieldset.Collapsible';

	/**
	 * Constructor for FieldsetManager class.
	 * Selects all fieldsets that are direct children of .Form > form.
	 * Retrieves the collapsed fieldsets from localStorage.
	 */
	constructor() {
		// Load all collapsed fieldsets from localStorage
		try {
			this.fieldsetStatuses = JSON.parse(localStorage.getItem('fieldsetStatuses')) || {};
		}
		catch {
			this.fieldsetStatuses = {};
		}

		// If this controller's fieldsets are not in the object, add them
		if (!this.fieldsetStatuses[this.controllerClass]) {
			this.fieldsetStatuses[this.controllerClass] = {};
		}

		this.fieldsets = Array.from(document.querySelectorAll(this.selector));
		this.rebuildFieldsetIdentifierCache();

		/** @var {HTMLFormElement} form */
		const form = document.querySelector('#Content .Form form');
		if (form) {
			this.fieldsets.forEach(fieldset => this.checkVisibleChildren(fieldset));

			// Check if the sidebar is visible
			this.checkSidebarVisibility();

			const sidebar = document.querySelector('.Sidebar-Fieldsets');
			const sidebarToggle = document.getElementById('Sidebar-Toggle');

			if (sidebar && sidebarToggle) {
				const draggable = new DraggableSidebarToggle(
					sidebarToggle,
					sidebar,
					window.innerHeight - 80,
					'bottom',
				);

				this.eventHandler.add('resize', requestAnimationFrame.bind(window, () => {
					draggable.maxSize = window.innerHeight - 80;

					// If the sidebar is inert but the toggle is not visible, make the sidebar accessible
					if (!sidebarToggle.checkVisibility({visibilityProperty: true})) {
						clearTimeout(sidebar.timeout);
						sidebar.timeout = setTimeout(() => {
							// If the Sidebar is in the url, go back
							if (window.location.hash === '#Sidebar') {
								window.history.back();
							}
							else {
								sidebar.classList.remove('Visible');
								sidebar.inert = false;
							}
						}, 100);
					}
					else if (!sidebar.classList.contains('Visible')) {
						clearTimeout(sidebar.timeout);
						sidebar.timeout = setTimeout(() => {
							sidebar.inert = true;
						}, 100);
					}
				}), window);

				setTimeout(() => {
					// If the sidebar is not visible, check if it contains errors
					if (sidebarToggle.checkVisibility({visibilityProperty: true}) && !sidebar.classList.contains('Visible')) {
						this.checkSidebarErrors(form, sidebar, sidebarToggle);
					}
				}, 100);
			}
		}

		// Set the initial collapse state of the fieldsets
		this.setInitialCollapseState();

		// Add observer for fieldsets
		this.observer.addObserver(this.observeFieldsets.bind(this));

		this.eventHandler.add('click', this.handleClick.bind(this), document.body);

		// Listen for hash changes
		this.eventHandler.add('hashchange', this.handleHashChange.bind(this), window);
		// Check hash on initial page load
		this.handleHashChange();
	}

	/**
	 * Checks if a fieldset has visible children and, if not, adds the class 'Hidden' to them.
	 */
	checkVisibleChildren(fieldset) {
		// If the fieldset is not hideable, bail early
		if (fieldset.dataset.hideable === 'false') {
			return;
		}

		fieldset.classList.remove('Hidden');

		const visibleChildren = Array.from(fieldset.children).some(child => child.offsetParent !== null && child.tagName.toLowerCase() !== 'legend');
		if (!visibleChildren) {
			fieldset.classList.add('Hidden');
		}
	}


	/**
	 * Handles the click event on the legend element.
	 * @param event
	 */
	handleClick(event) {
		if (
			event.target.tagName.toLowerCase() === 'legend' &&
			event.target.parentElement.matches(this.selector)
		) {
			const fieldset = event.target.parentElement;
			const index = this.fieldsets.indexOf(fieldset);
			if (index !== -1) {
				this.toggleCollapse(index);
			}
		}


		const sidebar = document.querySelector('.Sidebar-Fieldsets');

		if (!sidebar) {
			return;
		}

		const wasVisible = sidebar.classList.contains('Visible');

		if (
			event.target.closest('.Sidebar-Fieldsets') ||
			event.target.closest('.air-datepicker-global-container') ||
			/**
			 * This is a workaround for the click event fired by implicit form submission
			 * when the user presses the enter key in a form input field,
			 * which causes the browser to simulate a click on the default submit button.
			 *
			 * @see https://html.spec.whatwg.org/multipage/form-control-infrastructure.html#implicit-submission
			 */
			event.pointerType === ''
		) {
			return;
		}

		if (!event.target.matches('#Sidebar-Toggle')) {
			sidebar.classList.remove('Visible');
			sidebar.inert = !!document.getElementById('Sidebar-Toggle')?.checkVisibility({visibilityProperty: true});

			if (wasVisible) {
				// Go back one step in the history
				window.history.back();
			}

			return;
		}

		sidebar.classList.toggle('Visible');

		const isVisible = sidebar.classList.contains('Visible');

		// Create a new history entry if the button area is visible
		if (isVisible) {
			if (window.location.hash === '#Sidebar') {
				window.history.replaceState({}, '', `${currentUrl}#Sidebar`);
			}
			else {
				window.history.pushState({}, '', `${currentUrl}#Sidebar`);
			}
			sidebar.focus();
		}
		// Otherwise go back one step in the history
		else if (wasVisible) {
			window.history.back();
		}

		sidebar.inert = !isVisible && document.getElementById('Sidebar-Toggle')?.checkVisibility({visibilityProperty: true});
	}


	/**
	 * Observes fieldsets for added nodes and checks if they have visible children.
	 * @param mutation
	 */
	observeFieldsets(mutation) {
		// If the addedNodes property has no nodes, bail early
		if (!mutation.addedNodes.length && !mutation.removedNodes.length) {
			return;
		}

		let fieldsetsChanged = false;

		mutation.addedNodes?.forEach(node => {
			// Check if the node is an element node
			if (node.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			// Check if the node is a fieldset
			if (node.tagName.toLowerCase() === 'fieldset') {
				this.checkVisibleChildren(node);
				fieldsetsChanged = true;
			}

			// Select all fieldsets within the node
			node.querySelectorAll('fieldset').forEach(fieldset => {
				// Check if the new fieldset has visible children
				this.checkVisibleChildren(fieldset);
				fieldsetsChanged = true;
			});
		});

		mutation.removedNodes?.forEach(node => {
			// Check if the node is an element node
			if (node.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			// Check if the node is or contains a fieldset
			if (node.tagName.toLowerCase() === 'fieldset' || node.querySelector('fieldset')) {
				fieldsetsChanged = true;
			}
		});

		if (fieldsetsChanged) {
			// Reset the fieldsets array
			this.fieldsets = Array.from(document.querySelectorAll(this.selector));
			this.rebuildFieldsetIdentifierCache();

			// Set the initial collapse state of the fieldsets
			this.setInitialCollapseState();

			this.checkSidebarVisibility();
		}
	}

	/**
	 * Rebuild the fieldset identifier cache after the fieldset collection changes.
	 */
	rebuildFieldsetIdentifierCache() {
		this.fieldsetClassCounts.clear();
		this.fieldsetDatasetCounts.clear();
		this.fieldsetIdentifiers = new WeakMap();

		this.fieldsets.forEach(fieldset => {
			const fieldsetClassName = Array.from(fieldset.classList)
				.filter(className => className !== 'Collapsed')
				.join(' ');
			const serializedDataset = JSON.stringify(fieldset.dataset);

			this.fieldsetClassCounts.set(
				fieldsetClassName,
				(this.fieldsetClassCounts.get(fieldsetClassName) || 0) + 1
			);
			this.fieldsetDatasetCounts.set(
				serializedDataset,
				(this.fieldsetDatasetCounts.get(serializedDataset) || 0) + 1
			);
		});
	}

	/**
	 * Gets the identifier for a fieldset.
	 * @param {HTMLElement} fieldset - The fieldset to get the identifier for.
	 * @param {number} index - The index of the fieldset.
	 * @returns {string|number} - The identifier for the fieldset.
	 */
	getFieldsetIdentifier(fieldset, index) {
		if (this.fieldsetIdentifiers.has(fieldset)) {
			return this.fieldsetIdentifiers.get(fieldset);
		}

		let fieldsetIdentifier = null;

		// If the fieldset has an id, use it as the identifier as it should be unique
		if (fieldset.id) {
			return fieldset.id;
		}

		// Get the class name of the fieldset, excluding the "Collapsed" class
		let fieldsetClassName = Array.from(fieldset.classList).filter(className => className !== 'Collapsed').join(' ');

		// Use the class name as the identifier if there aren't multiple fieldsets with the same class name
		if (this.fieldsetClassCounts.get(fieldsetClassName) === 1) {
			fieldsetIdentifier = fieldsetClassName;
		}
		else {
			// Serialize the dataset once and store it in a variable
			let serializedDataset = JSON.stringify(fieldset.dataset);

			// Use the serialized version of the dataset as the identifier if it's not empty
			if (serializedDataset !== "{}") {
				// Check if there are multiple fieldsets with the same serialized dataset
				// if there aren't, use the serialized dataset as the identifier
				if (this.fieldsetDatasetCounts.get(serializedDataset) === 1) {
					fieldsetIdentifier = serializedDataset;
				}
			}
		}

		// If the fieldset identifier is still null, use the index as the identifier
		if (fieldsetIdentifier === null) {
			fieldsetIdentifier = index;
		}

		this.fieldsetIdentifiers.set(fieldset, fieldsetIdentifier);

		return fieldsetIdentifier;
	}


	/**
	 * Toggles the 'collapsed' class on the fieldset.
	 * Updates the localStorage.
	 * @param {number} index - The index of the fieldset to toggle collapse on.
	 */
	toggleCollapse(index) {
		const fieldset = this.fieldsets[index];
		fieldset.classList.toggle('Collapsed');

		const isCollapsed = fieldset.classList.contains('Collapsed');

		const fieldsetIdentifier = this.getFieldsetIdentifier(fieldset, index);

		let controllerIdentifier = this.controllerClass;

		// If the fieldset is inside the MediaFolders-List element, use the MediaFoldersController as the controller identifier
		if (fieldset.closest('#MediaFolders-List')) {
			controllerIdentifier = 'MediaFoldersController';
		}

		if (this.fieldsetStatuses[controllerIdentifier][fieldsetIdentifier] === undefined) {
			this.fieldsetStatuses[controllerIdentifier][fieldsetIdentifier] = {};
		}
		this.fieldsetStatuses[controllerIdentifier][fieldsetIdentifier] = isCollapsed;

		// Trigger an event to update the layout
		const event = new CustomEvent('fieldsetCollapse', {
			bubbles: true,
			detail: {
				fieldset: fieldset,
				isCollapsed: isCollapsed,
			}
		});
		fieldset.dispatchEvent(event);

		// Trigger a resize event to update the layout in case the fieldset contains elements that listen to resize events
		window.dispatchEvent(new Event('resize'));

		localStorage.setItem('fieldsetStatuses', JSON.stringify(this.fieldsetStatuses));

	}

	/**
	 * Sets the initial collapse state of the fieldsets based on localStorage.
	 */
	setInitialCollapseState() {
		this.fieldsets.forEach((fieldset, index) => {
			let fieldsetIdentifier = this.getFieldsetIdentifier(fieldset, index);

			let controllerIdentifier = this.controllerClass;

			// If the fieldset is inside the MediaFolders-List element, use the MediaFoldersController as the controller identifier
			if (fieldset.closest('#MediaFolders-List')) {
				controllerIdentifier = 'MediaFoldersController';
			}

			// Check if this.fieldsetStatuses[controllerIdentifier] is defined, if not, initialize it to an empty object
			if (!this.fieldsetStatuses[controllerIdentifier]) {
				this.fieldsetStatuses[controllerIdentifier] = {};
			}

			if (typeof this.fieldsetStatuses[controllerIdentifier][fieldsetIdentifier] !== 'undefined') {
				fieldset.classList.toggle('Collapsed', this.fieldsetStatuses[controllerIdentifier][fieldsetIdentifier]);
			}
			// If the fieldset has the data attribute 'collapsedInitial' (and it's set to true), collapse it
			else if (fieldset.dataset.collapsedInitial === 'true') {
				fieldset.classList.add('Collapsed');
			}
		});
	}

	/**
	 * Checks if the sidebar has any visible
	 * fieldsets and if not, hides the sidebar toggle button.
	 */
	checkSidebarVisibility() {
		const sidebar = document.querySelector('.Sidebar-Fieldsets');
		const sidebarToggle = document.getElementById('Sidebar-Toggle');

		if (!sidebarToggle) {
			return;
		}

		if (!sidebar) {
			sidebarToggle.classList.remove('Visible');

			return;
		}

		const wasVisible = window.location.hash === '#Sidebar';

		const fieldsets = sidebar.querySelectorAll('fieldset:not(.Hidden)');

		sidebarToggle.classList.toggle('Visible', fieldsets.length > 0);

		if (wasVisible) {
			if (fieldsets.length > 0) {
				sidebar.classList.add('Visible', 'NoTransition');
				setTimeout(() => {
					sidebar.classList.remove('NoTransition');
				}, 300);
			}
			else {
				window.history.back();
			}
		}

		const isVisible = sidebar.classList.contains('Visible');
		sidebar.inert = !isVisible && document.getElementById('Sidebar-Toggle')?.checkVisibility({visibilityProperty: true});
	}


	/**
	 * Handle URL hash changes
	 * @returns {void}
	 */
	handleHashChange() {
		const hasSidebarHash = window.location.hash === '#Sidebar';

		const sidebar = document.querySelector('.Sidebar-Fieldsets');

		if (!sidebar) {
			return;
		}

		sidebar.classList.toggle('Visible', hasSidebarHash);
		sidebar.inert = !hasSidebarHash && document.getElementById('Sidebar-Toggle')?.checkVisibility({visibilityProperty: true});
	}

	/**
	 * Check if the sidebar contains errors
	 * If there are no errors outside the sidebar, open the sidebar
	 *
	 * @param {HTMLElement} form
	 * @param {HTMLElement} sidebar
	 * @param {HTMLElement} sidebarToggle
	 */
	checkSidebarErrors(form, sidebar, sidebarToggle) {
		const errorElements = form.querySelectorAll('.FormInput.Error');

		if (!errorElements.length) {
			return;
		}

		let errorsNotInSidebar = 0;
		errorElements.forEach((element) => {
			if (!sidebar.contains(element)) {
				errorsNotInSidebar++;
			}
		});

		if (!errorsNotInSidebar) {
			// If there are no errors outside the sidebar, open the sidebar
			sidebarToggle.dispatchEvent(new MouseEvent('click', {bubbles: true, cancelable: true}));
		}
	}
}
