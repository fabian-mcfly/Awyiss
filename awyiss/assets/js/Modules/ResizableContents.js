// noinspection JSUnusedGlobalSymbols

/**
 * ResizableContents class is responsible for handling resizable contents.
 * It accepts an array to determine the column widths. Each element of the array is a map with the keys "class", "numerator", "denominator", and "label".
 */
export default class ResizableContents {
	/**
	 * The bound resize method.
	 * @type {function|null}
	 */
	boundResize;
	/**
	 * The bound stop method.
	 * @type {function|null}
	 */
	boundStop;
	/**
	 * The bound mutation observer method.
	 * @type {function|null}
	 */
	boundObserveMutations;
	/**
	 * The definitions for the columns in the resizable content.
	 * Each object in the array should have "cssClass", "numerator", "denominator", "label" properties.
	 * @type {Array.<{cssClass: string, numerator: number, denominator: number, label: string, calculated: number}>}
	 */
	columnDefinitions = [];
	/**
	 * The controller name.
	 * @type {string}
	 */
	controller;
	/**
	 * The element currently being resized.
	 * @type {HTMLElement|undefined}
	 */
	element = undefined;
	/**
	 * The event handler instance.
	 * @type {EventHandler}
	 */
	eventHandler = window.eventHandler;
	/**
	 * The maximum width the element can be resized to.
	 * @type {number|null}
	 */
	maxWidth = null;
	/**
	 * The observer for the crop frame.
	 * @type {Observer}
	 */
	observer = window.observer;
	/**
	 * @property {string} selector - The selector for the nested list.
	 */
	selector = '.NestedList'
	/**
	 * The X-coordinate where the user started dragging.
	 * @type {number|null}
	 */
	startX = null;
	/**
	 * The original width of the element being resized.
	 * @type {number|null}
	 */
	startWidth = null;
	/**
	 * The column width before resizing started.
	 * @type {string|null}
	 */
	previousColumnWidth = null;
	/**
	 * The column width class before resizing started.
	 * @type {string|null}
	 */
	previousColumnWidthClass = null;
	/**
	 * The resize label before resizing started.
	 * @type {string|null}
	 */
	previousResizeInfo = null;

	/**
	 * Constructor for the ResizableContents class.
	 * @param {string} controller - The controller name.
	 * @param {Array.<{cssClass: string, numerator: number, denominator: number, label: string, calculated: number}>} columnDefinitions
	 *  - An array of objects, each containing "class", "numerator", "denominator", and "label" properties.
	 * @param {string} selector - The selector for the nested list. Defaults to '.NestedList'.
	 */
	constructor(controller, columnDefinitions = [], selector) {
		if (selector) {
			this.selector = selector;
		}

		// Assign the controller name
		this.controller = controller;

		// Assign the column definitions
		this.columnDefinitions = columnDefinitions;

		// Select all list items and initialize them
		this.listItems = document.querySelectorAll('.ListItem');

		// Bind the resize, stop, and mutation observer methods to this instance
		this.boundResize = this.onResize.bind(this);
		this.boundStop = this.onEnd.bind(this);
		this.boundObserveMutations = this.observeMutations.bind(this);

		this.listItems.forEach(item => {
			if (item.dataset.resizable === 'false') {
				return;
			}

			this.initListItem(item);
		});

		this.observer.addObserver(this.boundObserveMutations);
	}

	/**
	 * Initialize the list item by adding the necessary elements and event listeners.
	 * @param {HTMLElement} listItem - The list item to initialize.
	 */
	initListItem(listItem) {
		if (listItem.dataset.resizable === 'false') {
			return;
		}

		if (!listItem.resizeInfo) {
			// Cache the resize information element so repeated initialization reuses the existing overlay.
			const resizeInfo = document.createElement('div');
			resizeInfo.classList.add('ResizeInfo');
			listItem.resizeInfo = resizeInfo;
			listItem.querySelector('.ListItem-Inner').appendChild(resizeInfo);
		}

		let resizer = listItem.querySelector(':scope > .Resizer');
		if (!resizer) {
			resizer = document.createElement('div');
			resizer.classList.add('Resizer');
			listItem.appendChild(resizer);
		}

		listItem.resizer = resizer;
		if (!listItem.resizerHandler) {
			listItem.resizerHandler = event => {
				this.onStart(event, listItem);
			};
		}
		this.eventHandler.add('mousedown', listItem.resizerHandler, resizer);
	}

	/**
	 * Start the resizing process.
	 * @param {Event} event - The mousedown event.
	 * @param {HTMLElement} listItem - The list item being resized.
	 */
	onStart(event, listItem) {
		// Add the 'Resizing' class to the list item
		listItem.classList.add('Resizing');

		// Get the parent list item
		const parentList = listItem.closest('ul');

		// Store the list item and its initial properties
		this.element = listItem;
		// noinspection JSUnresolvedReference
		this.startX = event.clientX;
		this.startWidth = listItem.offsetWidth;
		this.maxWidth = parentList.offsetWidth;
		this.previousColumnWidth = listItem.dataset.columnWidth ?? null;
		this.previousColumnWidthClass = listItem.dataset.columnWidthClass ?? null;
		this.previousResizeInfo = listItem.resizeInfo.innerHTML;

		const maxColumnWidth = listItem.dataset.maxColumnWidth;

		// Calculate the widths for each column
		this.columnDefinitions.forEach(function (col) {
			// noinspection JSUnresolvedReference
			if (maxColumnWidth && col.percentage > maxColumnWidth) {
				// Mark widths above the item's configured limit as unavailable for this resize operation.
				col.calculated = false;
			}
			else {
				// noinspection JSUnresolvedReference
				col.calculated = this.maxWidth / col.denominator * col.numerator;
			}
		}.bind(this));

		// Sort the column definitions by width, false at the end
		this.columnDefinitions.sort(function (a, b) {
			if (a.calculated === false) {
				return 1;
			}
			if (b.calculated === false) {
				return -1;
			}

			return a.calculated - b.calculated;
		});

		// Remove any existing column class
		if (this.element.dataset.columnWidthClass) {
			this.element.classList.remove(this.element.dataset.columnWidthClass);
		}

		// Trigger the resize event once to set the initial width
		this.onResize(event);

		// Add event listeners for mousemove and mouseup events
		window.eventHandler.add('mousemove', this.boundResize);
		window.eventHandler.add('mouseup', this.boundStop);

		// Add the 'NoTextSelect' class to the body
		document.body.classList.add('NoTextSelect');
	}

	/**
	 * Resize the element based on the mouse movement.
	 * @param {Event} event - The mousemove event.
	 */
	onResize(event) {
		// Calculate the new width
		// noinspection JSUnresolvedReference
		let width = event.clientX ? (this.startWidth + event.clientX - this.startX) : this.startWidth;
		if (width > this.maxWidth) {
			width = this.maxWidth;
		}

		let columnDefinitions = this.columnDefinitions;
		// Filter out all columns that have a calculated width of false
		columnDefinitions = columnDefinitions.filter(col => col.calculated !== false);

		// Find the closest column width
		// Keep available widths ordered so neighboring presets can be compared reliably.
		let previousWidth = columnDefinitions[0].calculated;
		const columnDefinitionsLength = columnDefinitions.length;
		for (let i = 0; i < columnDefinitionsLength; i++) {
			if (width > columnDefinitions[i].calculated) {
				previousWidth = columnDefinitions[i].calculated;
			}

			if (width <= columnDefinitions[i].calculated) {
				const diffPrev = width - previousWidth;
				const diffNext = columnDefinitions[i].calculated - width;

				let usedIndex = i;
				if (diffPrev > 0 && diffPrev < diffNext) {
					usedIndex--;
				}

				// Get the resize info element
				// noinspection JSUnresolvedReference
				const resizeInfo = this.element.resizeInfo;

				// Store the closest preset as pending state until the resize operation finishes.
				resizeInfo.innerHTML = columnDefinitions[usedIndex].label;
				this.element.dataset.columnWidthClass = columnDefinitions[usedIndex].cssClass;
				this.element.dataset.columnWidth = `${columnDefinitions[usedIndex].numerator}/${columnDefinitions[usedIndex].denominator}`;

				break;
			}
		}

		// Clamp the visual width to the smallest available preset when the drag is below the supported range.
		if (width < columnDefinitions[0].calculated) {
			width = columnDefinitions[0].calculated;
		}

		// Update the element's width
		this.element.style.width = `${width}px`;
	}

	/**
	 * Stop the resizing process.
	 * @returns {void}
	 */
	onEnd() {
		const element = this.element;
		const previousColumnWidth = this.previousColumnWidth;
		const previousColumnWidthClass = this.previousColumnWidthClass;
		const previousResizeInfo = this.previousResizeInfo;
		const nextColumnWidth = element.dataset.columnWidth;
		const elements = Array.from(document.querySelectorAll(`${this.selector}.Level1`));

		// Remove the event listeners
		window.eventHandler.remove('mousemove', this.boundResize);
		window.eventHandler.remove('mouseup', this.boundStop);

		// Reset the element's width and update its class
		element.style.width = null;
		element.classList.remove('Resizing');
		if (element.dataset.columnWidthClass) {
			element.classList.add(element.dataset.columnWidthClass);
		}

		// Do not save an unchanged width
		if (nextColumnWidth === previousColumnWidth) {
			document.body.classList.remove('NoTextSelect');
			this.element = undefined;
			return;
		}

		// Add a class to the element(s) to show that a reload operation is in progress
		elements.forEach(element => {
			element.classList.add('FetchInProgress');
		});

		// Add a class to the body to show that a save operation is in progress
		document.body.classList.add('FetchInProgress');

		const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

		// Send a request to save the column width
		fetch(`${baseUrl}backend/${languageShortcode}/${this.controller}/save-column-width/`, {
			method: 'POST',
			headers: {
				'Accept': 'application/json',
				'Content-Type': 'application/json',
				'X-Requested-With': 'XMLHttpRequest',
				'X-CSRF-Token': csrfToken,
			},
			body: JSON.stringify({
				id: parseInt(element.id.replace(/^\D+/g, '')),
				width: element.dataset.columnWidth,
				method: 'ajax'
			})
		})
		.then(response => {
			if (!response.ok) {
				throw new Error(`Saving column width failed with status ${response.status}`);
			}

			return response.json();
		})
		.then(response => {
			if (response.success !== true) {
				throw new Error('Saving column width was not successful');
			}
		})
		.catch(error => {
			console.error('There has been a problem with the fetch operation:', error);
			// Restore the captured metadata and label when the server rejects or cannot process the save.
			if (previousColumnWidth === null) {
				delete element.dataset.columnWidth;
			}
			else {
				element.dataset.columnWidth = previousColumnWidth;
			}

			if (element.dataset.columnWidthClass) {
				element.classList.remove(element.dataset.columnWidthClass);
			}
			if (previousColumnWidthClass === null) {
				delete element.dataset.columnWidthClass;
			}
			else {
				element.dataset.columnWidthClass = previousColumnWidthClass;
				element.classList.add(previousColumnWidthClass);
			}

			element.resizeInfo.innerHTML = previousResizeInfo;
		})
		.finally(() => {
			// Remove the class from the element(s) to show that the save operation is complete
			elements.forEach(element => {
				element.classList.remove('FetchInProgress');
			});

			// Remove the class from the body to show that the save operation is complete
			document.body.classList.remove('FetchInProgress');
		});

		// Add the 'NoTextSelect' class to the body
		document.body.classList.remove('NoTextSelect');
		this.element = undefined;
	}

	/**
	 * Initialize list items in added nodes and bind their resize events.
	 *
	 * @param {MutationRecord} mutation - The mutation to observe.
	 */
	observeMutations(mutation) {
		// Iterate over each added node
		mutation.addedNodes.forEach(node => {
			if (node.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			const elements = node.matches('.ListItem') ? [node] : [];
			// Include the added node itself because querySelectorAll only returns descendants.
			elements.push(...node.querySelectorAll('.ListItem'));
			elements.forEach(listItem => this.initListItem(listItem));
		});
	}
}