//noinspection JSUnusedGlobalSymbols

import setValue from 'Form/ControlValue';

export default class CustomersController {
	/**
	 * The event handler instance.
	 * @type {EventHandler}
	 */
	eventHandler = window.eventHandler;
	/**
	 * The observer instance.
	 * @type {Observer}
	 */
	observer = window.observer;
	/**
	 * The selector for the password field.
	 * @type {string}
	 */
	passwordFieldSelector = '.FormInputName-Password';

	constructor() {
		if (!document.body.classList.contains('CustomersController')) {
			return;
		}

		if (document.body.classList.contains('AddAction') || document.body.classList.contains('EditAction')) {
			this.initForm(document.querySelector('.Customers.Form'));
		}
	}

	/**
	 * Set up the password field to contain
	 * a password generator field.
	 *
	 * @param {HTMLElement} form The form element
	 */
	initForm(form) {
		const elements = form.querySelectorAll(this.passwordFieldSelector);
		elements.forEach((element) => {
			this.setupPasswordGenerator(element);
		});

		this.observer.addObserver(this.observeMutations.bind(this), form);
	}

	/**
	 * Set up the password generator field.
	 *
	 * @param {HTMLElement} element - The element to set up the password
	 */
	setupPasswordGenerator(element) {
		const passwordGeneratorButton = document.createElement('span');
		passwordGeneratorButton.classList.add('Button', 'PasswordGenerator');
		passwordGeneratorButton.innerHTML = 'Generate Password';
		passwordGeneratorButton.addEventListener('click', this.generatePassword.bind(this));

		element.appendChild(passwordGeneratorButton);
	}

	/**
	 * Generate a password and set it to the password field.
	 *
	 * @param {Event} event - The event to
	 */
	generatePassword(event) {
		event.preventDefault();

		const password = this.generateRandomPassword();

		const form = event.target.closest('form');
		const passwordField = form.querySelector(this.passwordFieldSelector).querySelector('input[name="password"]');
		const passwordFieldConfirm = form.querySelector('input[name="passwordConfirm"]');

		passwordField.type = 'text';
		setValue(passwordField, password);
		setValue(passwordFieldConfirm, password);
	}

	/**
	 * Generate a random password.
	 */
	generateRandomPassword() {
		const length = 20;
		const charset = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ123456789!@#$%^&*()_+{}:"<>?';
		const maximum = Math.floor(0x100000000 / charset.length) * charset.length;
		const random = new Uint32Array(1);
		let password = '';

		for (let i = 0; i < length; i++) {
			do {
				crypto.getRandomValues(random);
			} while (random[0] >= maximum);

			password += charset.charAt(random[0] % charset.length);
		}

		return password;
	}

	/**
	 * Observe mutations in the DOM and set up the duplicate of configuration.
	 *
	 * @param {MutationRecord} mutation - The mutation to observe.
	 */
	observeMutations(mutation) {
		mutation.addedNodes.forEach((node) => {
			if (node.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			if (node.matches(this.passwordFieldSelector)) {
				this.setupPasswordGenerator(node);
			}

			const elements = node.querySelectorAll(this.passwordFieldSelector);
			elements.forEach((element) => {
				this.setupPasswordGenerator(element);
			});
		});
	}
}


/**
 * Expose the class globally
 * @global
 * @type {CustomersController}
 */
window.CustomersController = CustomersController;
