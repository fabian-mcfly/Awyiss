//noinspection JSUnusedGlobalSymbols

export default class PlaceholderHelper {
	/**
	 * The event handler instance.
	 * @type {EventHandler}
	 */
	eventHandler = window.eventHandler;
	/**
	 * The selector for the placeholder elements.
	 * @type {string}
	 */
	selector = 'input[placeholder], textarea[placeholder]';
	/**
	 * Elements that already have their event listeners registered.
	 * @type {WeakSet<HTMLElement>}
	 */
	initializedElements = new WeakSet();
	/**
	 * Apply buttons that already have their event listeners registered.
	 * @type {WeakSet<HTMLButtonElement>}
	 */
	initializedButtons = new WeakSet();
	/**
	 * The observer instance.
	 * @type {Observer}
	 */
	observer = window.observer;

	constructor() {
		document.querySelectorAll(this.selector).forEach((element) => {
			this.initElement(element);
		});

		this.observer.addObserver(this.observeMutations.bind(this));
	}

	/**
	 * Register listeners for a placeholder element once.
	 * @param {HTMLInputElement|HTMLTextAreaElement} element
	 */
	initElement(element) {
		if (this.initializedElements.has(element)) {
			return;
		}

		this.initializedElements.add(element);
		this.eventHandler.add('focus', this.handleElement.bind(this), element);
		this.eventHandler.add('blur', this.handleElement.bind(this), element);
		this.eventHandler.add('keyup', this.handleElement.bind(this), element);
		this.eventHandler.add('input', this.handleElement.bind(this), element);

		const applyButton = element.nextElementSibling?.classList.contains('Button-ApplyPlaceholder')
			? element.nextElementSibling
			: null;

		if (applyButton) {
			this.initButton(applyButton, element);
		}
	}

	/**
	 * Register listeners for an apply button once.
	 * @param {HTMLButtonElement} button
	 * @param {HTMLInputElement|HTMLTextAreaElement} input
	 */
	initButton(button, input) {
		button.input = input;
		if (this.initializedButtons.has(button)) {
			return;
		}

		this.initializedButtons.add(button);
		this.eventHandler.add('click', this.handleButton.bind(this), button);
		this.eventHandler.add('focus', this.handleButton.bind(this), button);
		this.eventHandler.add('blur', this.handleButton.bind(this), button);
	}

	/**
	 * Handle the events for the apply button.
	 * @param {Event} event
	 */
	handleButton(event) {
		const button = event.target instanceof Element ? event.target.closest('.Button-ApplyPlaceholder') : null;
		if (!button) {
			return;
		}

		const input = button.input ?? button.previousElementSibling;
		if (!(input instanceof HTMLInputElement) && !(input instanceof HTMLTextAreaElement)) {
			return;
		}

		if (event.type === 'blur') {
			button.hideTimeout = setTimeout(() => {
				// If the button is blurred, hide the button
				button.classList.remove('Visible');
				button.inert = true;
			}, 100);

			return;
		}

		if (event.type === 'focus') {
			clearTimeout(button.hideTimeout);

			button.classList.add('Visible');
			button.inert = false;
			return;
		}

		if (input.value.length > 0) {
			return;
		}

		// If the input is empty, set the value to the placeholder
		input.value = input.placeholder;
		input.dispatchEvent(new Event('input', {bubbles: true}));
		input.focus();

		button.classList.remove('Visible');
		button.inert = true;
	}

	/**
	 * Handle events for placeholder elements.
	 * @param {Event} event
	 */
	handleElement(event) {
		const input = event.target;
		if (
			(!(input instanceof HTMLInputElement) && !(input instanceof HTMLTextAreaElement))
			|| !input.matches(this.selector)
		) {
			return;
		}

		let applyButton = input.applyButton;

		if (
			!input.placeholder ||
			input.closest('.jodit-ui-input__wrapper') ||
			input.closest('.tox-dialog')
		) {
			return;
		}

		if (!applyButton) {
			applyButton = input.nextElementSibling?.classList.contains('Button-ApplyPlaceholder')
				? input.nextElementSibling
				: null;

			if (!applyButton) {
				applyButton = document.createElement('button');
				applyButton.type = 'button';
				applyButton.classList.add('Button', 'Button-Save', 'Button-ApplyPlaceholder');
				input.parentNode.insertBefore(applyButton, input.nextSibling);
			}

			this.initButton(applyButton, input);
			input.applyButton = applyButton;
		}

		const value = input.value;

		if (event.type === 'keyup' || event.type === 'input') {
			if (value.length > 0) {
				// Set a timeout to hide the button
				applyButton.hideTimeout = setTimeout(() => {
					applyButton.classList.remove('Visible');
					applyButton.inert = true;
				}, 100);
			}
			else {
				clearTimeout(applyButton.hideTimeout);

				// If the input is focused, show the button
				applyButton.classList.add('Visible');
				applyButton.inert = false;
			}
		}

		if (value.length > 0) {
			// If the input has a value, there is nothing to do
			return;
		}

		if (event.type === 'blur') {
			// Set a timeout to hide the button
			applyButton.hideTimeout = setTimeout(() => {
				applyButton.classList.remove('Visible');
				applyButton.inert = true;
			}, 100);
		}

		if (event.type === 'focus') {
			clearTimeout(applyButton.hideTimeout);

			// If the input is focused, show the button
			applyButton.classList.add('Visible');
			applyButton.inert = false;

			const dummy = document.createElement('span');
			document.body.appendChild(dummy);
			dummy.innerText = input.placeholder;

			// If the input is a textarea, use the first line width
			if (input.nodeName.toLowerCase() === 'textarea') {
				const lines = input.placeholder.split("\n");
				dummy.innerText = lines[0];
			}

			// Calculate the width of the placeholder text
			let placeholderWidth = dummy.getBoundingClientRect().width + 20;
			dummy.remove();

			if (placeholderWidth + 60 > input.getBoundingClientRect().width) {
				placeholderWidth = -50;
			}

			applyButton.style.setProperty('--offsetLeft', `${placeholderWidth}px`);
		}
	}

	/**
	 * Initialize placeholder elements in newly added DOM subtrees.
	 * @param {MutationRecord} mutation
	 */
	observeMutations(mutation) {
		mutation.addedNodes.forEach((node) => {
			if (node.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			if (node.matches(this.selector)) {
				this.initElement(node);
			}

			const elements = node.querySelectorAll(this.selector);
			elements.forEach((element) => {
				this.initElement(element);
			});
		});
	}
}
