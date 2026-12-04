//noinspection JSUnusedGlobalSymbols

import setValue from 'Form/ControlValue';

/**
 * ButtonHandler class
 * This class is used to handle mouseenter and mouseleave events on a set of elements.
 * It also creates and manages a hover element for each of these elements.
 */
export default class ButtonHandler {
	/**
	 * The bound click event handler.
	 * @type {function}
	 */
	boundClick;
	/**
	 * The elements array containing all elements that have a hover element.
	 * @type {[]}
	 */
	elements = [];
	/**
	 * Registered providers for optional confirmation steps.
	 * @type {Array<{callback: function, priority: number}>}
	 */
	confirmationProviders = [];
	/**
	 * Elements whose next native click has already passed confirmation.
	 * @type {WeakSet<HTMLElement>}
	 */
	confirmedTargets = new WeakSet();
	/**
	 * The event handler instance.
	 * @type {EventHandler}
	 */
	eventHandler = window.eventHandler;
	/**
	 * The observer for the crop frame.
	 * @type {Observer}
	 */
	observer = window.observer;

	/**
	 * The constructor of the ButtonHandler class.
	 * It initializes the elements array and adds mouseenter and mouseleave event listeners to the document.
	 * It also creates a MutationObserver to watch for changes in the DOM.
	 * @param {Array} params - An array of parameters. Each parameter can be a string or an object with `elementSelector` and `hoverSelector` properties.
	 */
	constructor(params) {
		// Make params an instance variable
		this.params = params;

		if (!document.documentElement.classList.contains('👀') && !(window.matchMedia('(prefers-reduced-motion: reduce)')).matches) {
			// Iterate over each parameter
			params.forEach(param => {
				// Extract the elementSelector and hoverSelector from the parameter
				const [elementSelector, hoverSelector] = this.extractSelectors(param);

				// Get all elements that match the elementSelector
				const elements = document.querySelectorAll(elementSelector);
				elements.forEach(element => {
					// Add each element to the elements array and initialize its hover element
					this.addElement(element, hoverSelector);
				});
			});

			this.observer.addObserver(this.observeMutations.bind(this));
		}

		// Create the dialog elements
		this.createDialog();

		// Add click event listener to the document
		this.eventHandler.add('click', this.handleClick.bind(this), window, true);
		// Add dblclick event listener to the document
		this.eventHandler.add('dblclick', this.handleDoubleClick.bind(this), window, true);

	}

	/**
	 * This function is responsible for adding an element to the elements array and initializing its hover element.
	 *
	 * It first checks if a hoverSelector is provided.
	 * If so, it uses this selector to find the hoverParent within the element. If not, the element itself is used as the hoverParent.
	 *
	 * It then checks if the hoverParent already contains a hoverElement. If not, it creates a new hoverElement and appends it to the hoverParent.
	 *
	 * It also adds a mousemove event listener to the hoverParent.
	 * This listener schedules an update for the latest mouse position and updates the hoverElement's position accordingly.
	 *
	 * Finally, it sets the hoverElement as a property of the element and adds the element to the elements array.
	 *
	 * @param {HTMLElement} element - The element to add. This should be a DOM element.
	 * @param {string} hoverSelector - The selector for the hover element. This should be a string containing a valid CSS selector.
	 *  If not provided, the element itself will be used as the hoverParent.
	 */
	addElement(element, hoverSelector) {
		if (this.elements.includes(element)) {
			return;
		}

		if (element.closest('.tox-listboxfield')) {
			return;
		}

		/**
		 * Find the hoverParent within the element
		 *
		 * @type {HTMLElement}
		 */
		let hoverParent = hoverSelector ? element.querySelector(hoverSelector) : element;

		/**
		 * @type {HTMLElement}
		 */
		let hoverElement = hoverParent.querySelector('.Hover');

		// If hoverElement does not exist, create it
		if (!hoverElement) {
			hoverElement = document.createElement('span');
			hoverElement.classList.add('Hover');
			hoverParent.appendChild(hoverElement);
		}

		let frameRequested = false;
		let latestEvent;

		// Add a mousemove event listener to the hoverParent
		this.eventHandler.add('mousemove', event => {
			latestEvent = event;

			if (frameRequested) {
				return;
			}

			frameRequested = true;
			requestAnimationFrame(() => {
				frameRequested = false;

				const currentEvent = latestEvent;
				const rect = hoverParent.getBoundingClientRect();
				const parentWidth = hoverParent.offsetWidth;
				let x = currentEvent.clientX - rect.left - parentWidth / 2; // Center the x-coordinate

				// Initialize y at its maximum value (0, since we want to go from 0 to -15)
				let y = 0;

				// Calculate distance from the cursor to the left edge
				const distToLeftEdge = currentEvent.clientX - rect.left;
				// Calculate distance from the cursor to the right edge
				const distToRightEdge = rect.right - currentEvent.clientX;

				// If within 30px of the left edge, decrease y
				if (distToLeftEdge < 30) {
					y = -5 * (1 - (distToLeftEdge / 30));
				}
				// If within 30px of the right edge, decrease y
				else if (distToRightEdge < 30) {
					y = -5 * (1 - (distToRightEdge / 30));
				}

				// Round the x and y values
				x = Math.round(x);
				y = Math.round(y);

				hoverParent.style.setProperty('--x', `${x}px`);
				hoverParent.style.setProperty('--y', `${y}px`);
			});
		}, hoverParent);

		// Set hoverElement as a property of the element
		element.hoverElement = hoverElement;

		// Add mouseenter and mouseleave event listeners to the document
		this.eventHandler.add('mouseenter', this.onMouseEnter.bind(this), element);
		this.eventHandler.add('mouseleave', this.onMouseLeave.bind(this), element);

		// Add the element to the elements array
		this.elements.push(element);
	}

	/**
	 * This function is responsible for removing an element from the elements array.
	 * @param {HTMLElement} element - The element to remove. This should be a DOM element.
	 */
	removeElement(element) {
		const index = this.elements.indexOf(element);
		if (index !== -1) {
			this.elements.splice(index, 1);
		}
	}

	/**
	 * This is responsible for creating a dialog box with two buttons.
	 * It creates the dialog and its child elements, sets their IDs and classes, and appends them to the dialog.
	 * It also adds click event listeners to the buttons.
	 */
	createDialog() {
		// Check if a dialog with the specified ID already exists
		this.dialog = document.getElementById('ConfirmDialog');

		if (!this.dialog) {
			// Create dialog and its child elements
			this.dialog = document.createElement('dialog');
			this.dialog.message = document.createElement('p');
			this.dialog.confirmYes = document.createElement('button');
			this.dialog.confirmNo = document.createElement('button');

			// Set IDs for later use
			this.dialog.id = 'ConfirmDialog';
			this.dialog.message.id = 'ConfirmDialog-Message';
			this.dialog.confirmYes.id = 'ConfirmDialog-Button-Yes';
			this.dialog.confirmYes.classList.add('Button');
			this.dialog.confirmNo.id = 'ConfirmDialog-Button-No';
			this.dialog.confirmNo.classList.add('Button', 'Button-Close');

			// Set button text
			this.dialog.confirmYes.textContent = 'Yes';
			this.dialog.confirmNo.textContent = 'No';

			// Append elements to dialog
			this.dialog.appendChild(this.dialog.message);
			this.dialog.appendChild(this.dialog.confirmYes);
			this.dialog.appendChild(this.dialog.confirmNo);

			// Append dialog to body
			document.body.appendChild(this.dialog);
		}
		else {
			// If the dialog already exists, get its child elements
			this.dialog.message = document.getElementById('ConfirmDialog-Message');
			this.dialog.confirmYes = document.getElementById('ConfirmDialog-Button-Yes');
			this.dialog.confirmNo = document.getElementById('ConfirmDialog-Button-No');
		}

		// Add event listeners
		this.eventHandler.add('click', () => {
			// Close the dialog
			this.dialog.close();
		}, this.dialog.confirmNo);

		// Add event listeners for close event to clean up the confirmation handler.
		// The Cancel event will, if not prevented, also close the dialog and trigger the close event, so no need to add a separate listener
		this.eventHandler.add('close', this.cleanupConfirmHandler.bind(this), this.dialog);
	}

	/**
	 * Removes the active confirmation handler and clears the confirmation state.
	 */
	cleanupConfirmHandler() {
		if (this.boundClick) {
			this.eventHandler.remove('click', this.boundClick, this.dialog.confirmYes);
			this.boundClick = undefined;
		}

		this.target = undefined;
	}

	/**
	 * Register a provider for an optional confirmation step after the standard confirmation.
	 *
	 * @param {function} callback - The provider callback receiving the original event and target.
	 * @param {number} priority - The provider priority, with lower values running first.
	 * @returns {function} A callback that removes the provider.
	 */
	registerConfirmationProvider(callback, priority = 10) {
		const provider = {callback, priority};
		this.confirmationProviders.push(provider);
		this.confirmationProviders.sort((first, second) => first.priority - second.priority);

		return () => {
			const index = this.confirmationProviders.indexOf(provider);
			if (index !== -1) {
				this.confirmationProviders.splice(index, 1);
			}
		};
	}

	/**
	 * Resolve optional confirmation providers in priority order.
	 *
	 * @param {Event} event - The original click event.
	 * @param {HTMLElement} target - The clicked action element.
	 * @returns {Promise<boolean>} Whether the action may continue.
	 */
	async resolveConfirmationProviders(event, target) {
		for (const provider of this.confirmationProviders) {
			const result = await provider.callback(event, target);
			if (result !== undefined) {
				return result !== false;
			}
		}

		return true;
	}

	/**
	 * Show the existing confirmation dialog with a provider-supplied message.
	 *
	 * @param {string} message - The additional confirmation message.
	 * @returns {Promise<boolean>} Whether the additional confirmation was accepted.
	 */
	requestConfirmation(message) {
		this.cleanupConfirmHandler();

		// Use the form leave confirmation dialog if it exists, otherwise use default values
		const formLeaveDialog = window.formLeaveConfirmation?.dialog;

		this.dialog.dataset.title = formLeaveDialog?.dataset.title || 'Confirm';

		this.dialog.confirmYes.textContent = formLeaveDialog?.confirmLeave.textContent || 'Leave page';
		this.dialog.confirmYes.title = this.dialog.confirmYes.textContent;
		this.dialog.confirmYes.className = formLeaveDialog?.confirmLeave.className || 'Button Button-Error';

		this.dialog.confirmNo.textContent = formLeaveDialog?.confirmStay.textContent || 'Stay on page';
		this.dialog.confirmNo.title = this.dialog.confirmNo.textContent;
		this.dialog.confirmNo.className = formLeaveDialog?.confirmStay.className || 'Button';

		this.dialog.message.textContent = message;

		this.dialog.showModal();
		this.dialog.focus();

		return new Promise(resolve => {
			let settled = false;
			const finish = result => {
				if (settled) {
					return;
				}

				settled = true;
				this.eventHandler.remove('click', handleYes, this.dialog.confirmYes);
				this.eventHandler.remove('click', handleNo, this.dialog.confirmNo);
				this.dialog.removeEventListener('cancel', handleCancel);
				this.dialog.close();
				resolve(result);
			};
			const handleYes = () => finish(true);
			const handleNo = () => finish(false);
			const handleCancel = () => finish(false);

			this.eventHandler.add('click', handleYes, this.dialog.confirmYes);
			this.eventHandler.add('click', handleNo, this.dialog.confirmNo);
			this.dialog.addEventListener('cancel', handleCancel, {once: true});
		});
	}

	/**
	 * Handle clicks on elements that require confirmation.
	 * It prevents the default action while confirmation is pending and executes the action after all confirmations succeed.
	 *
	 * @param {Event} event - The click event.
	 */
	handleClick(event) {
		const target = event.target.closest?.('[data-confirm]');
		if (!target) {
			return;
		}

		if (this.confirmedTargets.has(target)) {
			this.confirmedTargets.delete(target);
			return;
		}

		event.preventDefault();
		event.stopPropagation();

		this.dialog.message.textContent = target.dataset.confirm;
		this.dialog.dataset.title = target.dataset.confirmTitle ?? 'Confirm';

		// Update the text content of the buttons if they have the data-confirm-yes and data-confirm-no attributes
		if (target.dataset.confirmYes) {
			// Update the first text node within the button
			this.dialog.confirmYes.firstChild.nodeValue = target.dataset.confirmYes;
			this.dialog.confirmYes.title = target.dataset.confirmYes;

			// Remove all classes except 'Button'
			this.dialog.confirmYes.className = 'Button';

			// Add the yes class to the button, if it exists
			if (target.dataset.confirmYesClass) {
				let classes = target.dataset.confirmYesClass;
				if (!Array.isArray(classes)) {
					classes = classes.includes(' ') ? classes.split(' ') : [classes];
				}
				this.dialog.confirmYes.classList.add(...classes);
			}
		}

		if (target.dataset.confirmNo) {
			this.dialog.confirmNo.firstChild.nodeValue = target.dataset.confirmNo;
			this.dialog.confirmNo.title = target.dataset.confirmNo;

			// Remove all classes except 'Button'
			this.dialog.confirmNo.className = 'Button Button-Close';

			// Add the no class to the button, if it exists
			if (target.dataset.confirmNoClass) {
				let classes = target.dataset.confirmNoClass;
				if (!Array.isArray(classes)) {
					classes = classes.includes(' ') ? classes.split(' ') : [classes];
				}
				this.dialog.confirmNo.classList.add(...classes);
			}
		}

		this.cleanupConfirmHandler();
		this.boundClick = this.handleConfirm.bind(this, event, target);
		this.eventHandler.add('click', this.boundClick, this.dialog.confirmYes);

		this.target = target;
		this.dialog.showModal();
		this.dialog.focus();
	}

	/**
	 * Execute an action after all confirmation steps have succeeded.
	 * @param {Event} originalEvent - The original click event.
	 * @param {HTMLElement} target - The confirmed action element.
	 * @returns {Promise<void>}
	 */
	async handleConfirm(originalEvent, target) {
		this.cleanupConfirmHandler();
		this.dialog.close();

		const confirmed = await this.resolveConfirmationProviders(originalEvent, target);
		if (!confirmed) {
			return;
		}

		// If the target has a `data-form-action` attribute, submit a new form with the given
		// `data-form-method` (default to POST) to the given data-form-action URL
		if (target.dataset.formAction) {
			this.submitForm(target);
			return;
		}


		if (target instanceof HTMLAnchorElement) {
			this.confirmedTargets.add(target);
			target.click();
			return;
		}

		if (
			target.form &&
			target.matches('button:not([type]), button[type="submit"], input[type="submit"], input[type="image"]')
		) {
			target.form.requestSubmit(target);
			return;
		}

		// Preserve custom click handlers for uncommon actionable elements without exposing confirmation state on the event.
		this.confirmedTargets.add(target);
		target.click();
	}

	/**
	 * Submit a postLink action using a dynamically created form.
	 *
	 * @param {HTMLElement} target - The action element containing form metadata.
	 */
	submitForm(target) {
		const form = document.createElement('form');
		form.method = 'post';
		form.action = target.dataset.formAction;
		form.hidden = true;

		const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
		if (csrfToken) {
			this.appendFormInput(form, '_csrfToken', csrfToken);
		}

		const method = (target.dataset.formMethod || 'POST').toUpperCase();
		if (method !== 'POST') {
			this.appendFormInput(form, '_method', method);
		}

		document.body.appendChild(form);
		window.formLeaveConfirmation.setSubmitting(true);
		HTMLFormElement.prototype.submit.call(form);
	}

	/**
	 * Add a hidden input to a dynamically created action form.
	 *
	 * @param {HTMLFormElement} form - The target form.
	 * @param {string} name - The input name.
	 * @param {string} value - The input value.
	 */
	appendFormInput(form, name, value) {
		const input = document.createElement('input');
		input.type = 'hidden';
		input.name = name;
		setValue(input, value, null);
		form.appendChild(input);
	}

	/**
	 * On doubleclick, trigger the edit button if it exists.
	 * @param event
	 */
	handleDoubleClick(event) {
		const target = event.target;
		const listItem = target.closest('.ListItem, tr');
		if (!listItem || target.matches('.NestedListToggle')) {
			return;
		}

		const editButton = listItem.querySelector('.Button-Edit');
		if (editButton) {
			editButton.click();
		}
	};

	/**
	 * This method is responsible for handling mouse events.
	 * It first finds the target element from the elements array.
	 * If no target element or hoverElement is found, it returns and does nothing.
	 * It then calculates the relative mouse position within the target element.
	 * It updates the hoverElement's position based on the calculated mouse position.
	 * Finally, it adjusts the hoverElement's size based on the event type and target element's size.
	 *
	 * @param {MouseEvent} event - The mouse event.
	 * @param {string} eventType - The type of the event ("enter" or "leave").
	 */
	handleMouseEvent(event, eventType) {
		// Find the target element
		let target = this.elements.find(element => element === event.target);

		// If no target element or hoverElement is found, return
		if (!target || !target.hoverElement) {
			return;
		}

		// If the target is disabled, return
		if (target.disabled) {
			return;
		}

		// Calculate the relative mouse position
		let parentOffset = target.getBoundingClientRect(),
			relX = event.clientX - parentOffset.left,
			relY = event.clientY - parentOffset.top;

		// Update the hoverElement's position
		target.hoverElement.style.top = relY + 'px';
		target.hoverElement.style.left = relX + 'px';

		// Adjust the hoverElement's size based on the event type
		if (eventType === 'enter') {
			target.hoverElement.style.width = target.offsetWidth * 2.75 + 'px';
			target.hoverElement.style.height = target.offsetHeight * 3.5 + 'px';
		}
		else if (eventType === 'leave') {
			target.hoverElement.style.width = '0';
			target.hoverElement.style.height = '0';

			target.hoverElement.parentElement?.style.removeProperty('--x');
			target.hoverElement.parentElement?.style.removeProperty('--y');
		}
	}

	/**
	 * This method is responsible for observing mutations in the DOM.
	 * It iterates over each mutation and, if nodes were added, iterates over each added node.
	 * If the node is an element, it checks if it matches the elementSelector and, if so, adds it to the elements array and initializes its hover element.
	 * It also checks the children of the node.
	 * @param {MutationRecord} mutation - The mutation to observe.
	 */
	observeMutations(mutation) {
		// Iterate over each added node
		mutation.addedNodes.forEach(node => {
			if (node.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			// Iterate over each parameter
			this.params.map(this.extractSelectors).forEach(([elementSelector, hoverSelector]) => {
				// If the node matches the elementSelector, add it to the elements array and initialize its hover element
				if (node.matches(elementSelector)) {
					this.addElement(node, hoverSelector);
				}

				// Check the children of the node that match the elementSelector
				node.querySelectorAll(elementSelector).forEach(childElement => {
					// Add the child element to the elements array and initialize its hover element
					this.addElement(childElement, hoverSelector);
				});
			});
		});

		// Iterate over each removed node
		mutation.removedNodes.forEach(node => {
			if (node.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			// Iterate over each parameter
			this.params.map(this.extractSelectors).forEach(([elementSelector]) => {
				// If the node matches the elementSelector, remove it from the elements array
				if (node.matches(elementSelector)) {
					this.removeElement(node);
				}

				// Check the children of the node that match the elementSelector
				node.querySelectorAll(elementSelector).forEach(childElement => {
					// Remove the child element from the elements array
					this.removeElement(childElement);
				});
			});
		});
	}

	/**
	 * This method is responsible for handling the mouseenter event.
	 * It first finds the target element from the elements array.
	 * If no target element or hoverElement is found, it returns and does nothing.
	 * It then calculates the relative mouse position within the target element.
	 * It updates the hoverElement's position based on the calculated mouse position.
	 * Finally, it increases the hoverElement's size based on the target element's size.
	 *
	 * @param {MouseEvent} event - The mouseenter event.
	 */
	onMouseEnter(event) {
		this.handleMouseEvent(event, 'enter');
	}

	/**
	 * This method is responsible for handling the mouseleave event.
	 * It first finds the target element from the elements array.
	 * If no target element or hoverElement is found, it returns and does nothing.
	 * It then calculates the relative mouse position within the target element.
	 * It updates the hoverElement's position based on the calculated mouse position.
	 * Finally, it resets the hoverElement's size to 0.
	 *
	 * @param {MouseEvent} event - The mouseleave event.
	 */
	onMouseLeave(event) {
		this.handleMouseEvent(event, 'leave');
	}

	/**
	 * This function extracts the elementSelector and hoverSelector from a parameter.
	 * @param {string|object} param - The parameter to extract from.
	 *   It can be a string or an object with `elementSelector` and `hoverSelector` properties.
	 * @returns {Array} An array containing the elementSelector and hoverSelector.
	 */
	extractSelectors(param) {
		let elementSelector, hoverSelector;

		// If the parameter is a string, treat it as the elementSelector
		if (typeof param === 'string') {
			elementSelector = param;
			hoverSelector = null;
		}
		// If the parameter is an object, extract the elementSelector and hoverSelector properties
		else if (typeof param === 'object') {
			elementSelector = param.elementSelector;
			hoverSelector = param.hoverSelector;
		}

		return [elementSelector, hoverSelector];
	}
}