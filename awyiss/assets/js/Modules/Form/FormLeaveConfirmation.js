//noinspection JSUnusedGlobalSymbols

/**
 * The FormLeaveConfirmation class provides a way to prevent users from accidentally leaving a form with unsaved changes.
 * It listens for input changes on forms, clicks on links within the document, and form submit events.
 * When a user tries to leave the page with unsaved changes, a custom dialog is displayed to confirm their action.
 * The class also handles the beforeunload event to display a browser-native dialog when the user tries to leave the page.
 */
export default class FormLeaveConfirmation {
	/**
	 * The event handler instance.
	 * @type {EventHandler}
	 */
	eventHandler = window.eventHandler;
	/**
	 * Tracks the state of events bound to the document.
	 * @type {boolean}
	 */
	eventsBound = false;
	/**
	 * A flag indicating whether a form has been changed.
	 * @type {boolean}
	 */
	#isFormChanged = false;
	/**
	 * A flag indicating whether a form is currently being submitted.
	 * @type {boolean}
	 */
	#isFormSubmitting = false;

	constructor() {
		// Listen for input changes on forms
		this.eventHandler.add('input', this.handleInputEvent.bind(this));
		window.buttonHandler.registerConfirmationProvider(this.handleConfirmation.bind(this));

		// Create the custom dialog
		this.createDialog();
	}

	/**
	 * Bind events to the document.
	 */
	bindEvents() {
		if (this.eventsBound) {
			return;
		}

		// Custom handling for clicks on links within the document for a better user experience
		window.eventHandler.add('click', this.handleNavigationAttempt.bind(this), window, {}, 999);

		// Listen for the beforeunload event to display a browser-native dialog
		this.eventHandler.add('beforeunload', this.handleBeforeUnload.bind(this), window, {}, 999);

		this.eventsBound = true;
	}

	/**
	 * Set the status of the form and bind events to the document.
	 */
	formChanged() {
		// Mark the form as changed if any input changes
		this.#isFormChanged = true;

		this.bindEvents();
	}

	/**
	 * Get whether the form has unsaved changes.
	 *
	 * @returns {boolean}
	 */
	hasUnsavedChanges() {
		return this.#isFormChanged;
	}

	/**
	 * Set whether the form has unsaved changes.
	 *
	 * @param {boolean} value
	 * @returns {void}
	 */
	setUnsavedChanges(value) {
		this.#isFormChanged = Boolean(value);
	}

	/**
	 * Get whether a form submission is currently in progress.
	 *
	 * @returns {boolean}
	 */
	isSubmitting() {
		return this.#isFormSubmitting;
	}

	/**
	 * Set whether a form submission is currently in progress.
	 *
	 * @param {boolean} value
	 * @returns {void}
	 */
	setSubmitting(value) {
		this.#isFormSubmitting = Boolean(value);
	}

	/**
	 * Handle input events on form elements.
	 * @param event
	 */
	handleInputEvent(event) {
		// Check if the input event is triggered by a form element
		if (!event.target.form || this.#isFormChanged) {
			return;
		}

		if (!event.target.name || event.target.matches('select[data-options-for]')) {
			return;
		}

		this.formChanged();
	}

	/**
	 * Handle navigation attempts by intercepting clicks on links within the document.
	 * @param {Event} event - The click event.
	 * @returns {Promise<void>}
	 */
	async handleNavigationAttempt(event) {
		const target = event.target.closest?.('a');
		if (event.defaultPrevented || !target || this.#isFormSubmitting || !this.#isFormChanged) {
			return;
		}

		if (target.closest('.jodit')) {
			return;
		}

		event.preventDefault();

		if (await this.showCustomDialog()) {
			this.#isFormSubmitting = true;
			target.click();
		}
	}

	/**
	 * Request confirmation before a confirmed action continues.
	 * @param {Event} event - The original click event.
	 * @param {HTMLElement} target - The clicked action element.
	 * @returns {Promise<boolean>|undefined} The confirmation result when navigation requires confirmation.
	 */
	handleConfirmation(event, target) {
		if (!this.#isFormChanged || !target.matches('a') || target.closest('.jodit')) {
			return;
		}

		return this.showCustomDialog().then(confirmed => {
			if (confirmed) {
				this.#isFormSubmitting = true;
			}

			return confirmed;
		});
	}

	/**
	 * Handle the beforeunload event to display a browser-native dialog.
	 * @param event
	 */
	handleBeforeUnload(event) {
		if (event.defaultPrevented) {
			return;
		}

		// Only trigger the beforeunload event if a form submit is not taking place
		if (this.#isFormChanged && !this.#isFormSubmitting) {
			event.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
		}
	}


	/**
	 * Create the custom dialog.
	 * If a dialog with the specified ID already exists, get its child elements.
	 */
	createDialog() {
		// Check if a dialog with the specified ID already exists
		this.dialog = document.getElementById('FormLeaveConfirmDialog');

		if (!this.dialog) {
			// Create dialog and its child elements
			this.dialog = document.createElement('dialog');
			this.dialog.message = document.createElement('p');
			this.dialog.confirmLeave = document.createElement('button');
			this.dialog.confirmStay = document.createElement('button');

			// Set IDs for later use
			this.dialog.id = 'FormLeaveConfirmDialog';
			this.dialog.message.id = 'FormLeaveConfirmDialog-Message';
			this.dialog.confirmLeave.id = 'FormLeaveConfirmDialog-Button-Leave';
			this.dialog.confirmLeave.classList.add('Button', 'Button-Error');
			this.dialog.confirmStay.id = 'FormLeaveConfirmDialog-Button-Stay';
			this.dialog.confirmStay.classList.add('Button');

			this.dialog.message.textContent = 'You have unsaved changes. Are you sure you want to leave?';

			// Set button text
			this.dialog.confirmLeave.textContent = 'Leave page';
			this.dialog.confirmStay.textContent = 'Stay on page';

			// Append elements to dialog
			this.dialog.appendChild(this.dialog.message);
			this.dialog.appendChild(this.dialog.confirmLeave);
			this.dialog.appendChild(this.dialog.confirmStay);

			// Append dialog to body
			document.body.appendChild(this.dialog);
		}
		else {
			// If the dialog already exists, get its child elements
			this.dialog.message = document.getElementById('FormLeaveConfirmDialog-Message');
			this.dialog.confirmLeave = document.getElementById('FormLeaveConfirmDialog-Button-Leave');
			this.dialog.confirmStay = document.getElementById('FormLeaveConfirmDialog-Button-Stay');
		}

	}

	/**
	 * Show the custom dialog and resolve with the user's decision.
	 * @returns {Promise<boolean>} Whether leaving the form was confirmed.
	 */
	showCustomDialog() {
		return new Promise(resolve => {
			let settled = false;
			const finish = result => {
				if (settled) {
					return;
				}

				settled = true;
				this.eventHandler.remove('click', handleLeave, this.dialog.confirmLeave);
				this.eventHandler.remove('click', handleStay, this.dialog.confirmStay);
				this.dialog.removeEventListener('cancel', handleCancel);
				this.dialog.close();
				resolve(result);
			};
			const handleLeave = () => finish(true);
			const handleStay = () => finish(false);
			const handleCancel = () => finish(false);

			this.eventHandler.add('click', handleLeave, this.dialog.confirmLeave);
			this.eventHandler.add('click', handleStay, this.dialog.confirmStay);
			this.dialog.addEventListener('cancel', handleCancel, {once: true});
			this.dialog.showModal();
			this.dialog.focus();
		});
	}


	/**
	 * Unlock the form.
	 */
	unlock() {
		// Method to programmatically allow navigation regardless of form changes
		this.#isFormChanged = false;
		this.#isFormSubmitting = false;
	}
}
