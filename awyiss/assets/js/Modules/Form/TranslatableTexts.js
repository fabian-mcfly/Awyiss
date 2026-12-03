//noinspection JSUnusedGlobalSymbols

/**
 * Class to add a translate-button to an input element.
 * The button shows a dialog with all translations when clicked.
 * Before the parent form is submitted, it checks if the required input is not empty.
 * If it is, it sets the value of the current language as its value.
 */
export default class TranslatableTexts {
	/**
	 * The class name for the translate-button.
	 * @type {string}
	 */
	buttonClass = 'ShowTranslationDialog';
	/**
	 * The selector for the elements with the translate-fields
	 * @type {string}
	 */
	elementSelector = '.TranslatableTexts';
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
	 * Constructor to initialize the Translator.
	 */
	constructor() {
		// Get all elements with the TranslatableTexts class
		this.elements = Array.from(document.querySelectorAll(this.elementSelector));

		this.observer.addObserver(this.observeMutations.bind(this));

		// Create a single dialog for all elements
		this.createDialog();

		this.elements.forEach(element => {
			// Add a translate-button to each element
			this.addTranslateButton(element);

			// Add a listener to the form submit event for each element
			this.addFormSubmitListener(element);
		});
	}

	/**
	 * Creates a dialog element with Apply and Cancel buttons.
	 * The dialog is used to display translations for an element.
	 * @returns {HTMLDialogElement} The created dialog element.
	 */
	createDialog() {
		// Check if a dialog with the specified ID already exists
		this.dialog = document.getElementById('TranslationDialog');

		if (!this.dialog) {
			// Create dialog and its child elements
			this.dialog = document.createElement('dialog');
			this.dialog.id = 'TranslationDialog';

			// Form wrapper
			this.dialog.form = document.createElement('div');
			this.dialog.form.classList.add('TranslationDialog-Form');
			this.dialog.appendChild(this.dialog.form);

			// Message
			this.dialog.message = document.createElement('p');
			this.dialog.message.id = 'TranslationDialog-Message';
			this.dialog.form.appendChild(this.dialog.message);

			// Confirm button
			this.dialog.confirmApply = document.createElement('button');
			this.dialog.confirmApply.id = 'TranslationDialog-Apply';
			this.dialog.confirmApply.classList.add('Button', 'Button-Save', 'Button-Success');
			this.dialog.confirmApply.textContent = 'Apply';
			this.dialog.form.appendChild(this.dialog.confirmApply);

			// Cancel button
			this.dialog.confirmCancel = document.createElement('button');
			this.dialog.confirmCancel.id = 'TranslationDialog-Cancel';
			this.dialog.confirmCancel.classList.add('Button', 'Button-Close', 'Button-Cancel');
			this.dialog.confirmCancel.textContent = 'Cancel';
			this.dialog.form.appendChild(this.dialog.confirmCancel);

			// Append dialog to body
			document.body.appendChild(this.dialog);
		}
		else {
			// If the dialog already exists, get its child elements
			this.dialog.form = document.getElementById('TranslationDialog-Form');
			this.dialog.message = document.getElementById('TranslationDialog-Message');
			this.dialog.confirmApply = document.getElementById('TranslationDialog-Apply');
			this.dialog.confirmCancel = document.getElementById('TranslationDialog-Cancel');
		}

		if (!this.dialog.buttonArea) {
			// Create button area
			this.dialog.buttonArea = document.createElement('div');
			this.dialog.buttonArea.classList.add('ButtonArea');

			// Add the button area as the first child of the dialog
			this.dialog.insertBefore(this.dialog.buttonArea, this.dialog.firstChild);
		}

		// Add event listeners
		window.eventHandler.add('click', this.applyChanges.bind(this), this.dialog.confirmApply);
		window.eventHandler.add('click', this.closeDialog.bind(this), this.dialog.confirmCancel);

		window.eventHandler.add('close', this.closeDialog.bind(this), this.dialog);
	}

	/**
	 * Adds a translate-button to the given element.
	 * The button shows the dialog with translations when clicked.
	 * @param {HTMLElement} element - The element to add the translate-button to.
	 */
	addTranslateButton(element) {
		const oldButton = element.parentElement.querySelector('.ShowTranslationDialog');
		if (oldButton) {
			oldButton.remove();
		}

		// Create a new button element
		const button = document.createElement('button');
		button.classList.add('Button', 'Button-Medium', this.buttonClass);

		// Set the type of the button to "button" to prevent it from submitting the form
		button.type = 'button';

		// Set the text content of the button to the value of the 'data-translate-button' attribute
		button.textContent = element.dataset.buttonTitle || 'Translate';
		button.title = button.textContent;

		// Add an event listener to the button to show the dialog when clicked
		this.eventHandler.add('click', this.handleTranslateButtonClick.bind(this, element), button);

		// Insert the button next to the element
		element.parentNode.insertBefore(button, element.nextSibling);
	}

	/**
	 * Adds a listener to the form submit event.
	 * If the required input is empty, it sets its value to the value of the current language.
	 * @param {HTMLElement} element - The input element to add the-translate button to.
	 */
	addFormSubmitListener(element) {
		// Find the form that contains the element
		const form = element.closest('form');

		// If the element is not enclosed within a form, exit the function early
		if (!form || form.translatableTextsSubmitListenerAdded) {
			return;
		}

		form.noValidate = true;

		// Add an event listener to the submit event of the form
		this.eventHandler.add('submit', this.handleFormSubmit.bind(this, element), form);

		form.translatableTextsSubmitListenerAdded = true;
	}

	/**
	 * Handles form submission for a translatable text element.
	 * If the required input is empty, it sets its value to the value of the current language.
	 *
	 * @param {HTMLElement} element - The translatable text element within the form.
	 * @param {SubmitEvent} event - The form submit event.
	 */
	handleFormSubmit(element, event) {
		const form = element.closest('form');

		// Get the required input element
		const requiredInput = element.querySelector('input[name][required], textarea[name][required], select[name][required]');
		const requiredInputIsEmpty = requiredInput && (
			requiredInput.tagName === 'TEXTAREA' ? requiredInput.innerHTML === '' : requiredInput.value === ''
		);

		if (event.defaultPrevented && !requiredInputIsEmpty) {
			return;
		}

		// Prevent the form from being submitted
		event.preventDefault();

		// If the required input is empty, set its value to the value of the current language
		if (requiredInput) {
			const currentLanguageElement = element.querySelector('.IsCurrentLanguage input[name], .IsCurrentLanguage textarea[name], .IsCurrentLanguage select[name]');
			if (requiredInput.tagName === 'TEXTAREA') {
				if (requiredInput.innerHTML === '') {
					requiredInput.innerHTML = currentLanguageElement.innerHTML;
				}
			}
			else if (requiredInput.value === '') {
				if (requiredInput.tagName === 'SELECT') {
					requiredInput.selectedIndex = currentLanguageElement.selectedIndex;
				}
				else if (requiredInput.type === 'checkbox' || requiredInput.type === 'radio') {
					requiredInput.checked = currentLanguageElement.checked;
				}
				else {
					requiredInput.value = currentLanguageElement.value;
				}
			}
		}

		// Manually trigger validation
		if (form.checkValidity()) {
			// Get the button that triggered the submit event
			const submitButton = event.submitter;

			// If the button has a name and value, create a hidden input with the same name and value
			if (submitButton && submitButton.name && submitButton.value) {
				const hiddenInput = document.createElement('input');
				hiddenInput.type = 'hidden';
				hiddenInput.name = submitButton.name;
				hiddenInput.value = submitButton.value;
				form.appendChild(hiddenInput);
			}

			const submitFormFunction = Object.getPrototypeOf(form).submit;
			window.formLeaveConfirmation.setSubmitting(true);
			submitFormFunction.call(form);
		}
		else {
			// If the form is not valid, report the validation errors
			form.reportValidity();
		}
	}

	/**
	 * Applies the changes made in the dialog to the corresponding input elements in the document.
	 * This method is called when the Apply button in the dialog is clicked.
	 */
	applyChanges() {
		// Get the current element from the dialog
		const element = this.dialog.currentElement;

		// Get all input, textarea, and select elements in the dialog
		const formElements = this.dialog.querySelectorAll('input[name], textarea[name], select[name]');
		formElements.forEach((inputField) => {
			// Get the corresponding form element in the document
			const name = inputField.name;
			const correspondingInputField = element.querySelector(
				`input[name="${CSS.escape(name)}"], textarea[name="${CSS.escape(name)}"], select[name="${CSS.escape(name)}"]`
			);

			// If the corresponding form element exists, set its value to the value of the form element in the dialog
			if (!correspondingInputField) {
				return;
			}

			if (inputField.type === 'checkbox' || inputField.type === 'radio') {
				correspondingInputField.checked = inputField.checked;
			}
			else if (inputField.tagName === 'SELECT') {
				correspondingInputField.selectedIndex = inputField.selectedIndex;
			}
			else if (inputField.tagName === 'TEXTAREA') {
				if (inputField.tinymce) {
					if (correspondingInputField.tinymce) {
						correspondingInputField.tinymce.setContent(inputField.tinymce.getContent());
					}
					else {
						correspondingInputField.innerHTML = inputField.tinymce.getContent();
					}
					correspondingInputField.value = inputField.tinymce.getContent();
				}
				else if (inputField.jodit) {
					if (correspondingInputField.jodit) {
						correspondingInputField.jodit.setEditorValue(inputField.jodit.getEditorValue());
					}
					else {
						correspondingInputField.innerHTML = inputField.jodit.getEditorValue();
					}
					correspondingInputField.value = inputField.jodit.getEditorValue();
				}
				else {
					correspondingInputField.innerHTML = inputField.innerHTML;
					correspondingInputField.value = inputField.value;
				}
			}
			else {
				correspondingInputField.value = inputField.value;
			}

			// Dispatch the input event on the corresponding form element
			const event = new Event('input', {bubbles: true});
			correspondingInputField.dispatchEvent(event);
		});

		// Close the dialog
		this.dialog.close();
	}

	/**
	 * Closes the dialog and removes all .FormInput elements from the dialog.
	 */
	closeDialog() {
		this.dialog.close();

		// Remove existing .FormInput elements from the dialog
		this.dialog.querySelectorAll('.FormInput').forEach(node => node.remove());
	}

	/**
	 * Handles the click event on the translate-button.
	 *
	 * @param {HTMLElement} element
	 */
	handleTranslateButtonClick(element) {
		// Get the .FormInput elements from the clicked element
		const formInputs = element.querySelectorAll('.FormInput');

		// Clone each .FormInput element and insert it into the dialog
		formInputs.forEach(input => {
			this.cloneFormInput(input);
		});

		// Set the dialog title
		this.dialog.setAttribute('data-title', element.dataset.dialogTitle);

		// Set the button text
		this.dialog.confirmApply.firstChild.nodeValue = element.dataset.dialogApply || 'Apply';
		this.dialog.confirmApply.title = this.dialog.confirmApply.firstChild.nodeValue;
		this.dialog.confirmCancel.firstChild.nodeValue = element.dataset.dialogCancel || 'Cancel';
		this.dialog.confirmCancel.title = this.dialog.confirmCancel.firstChild.nodeValue;

		this.copyButtons();

		// Store the current element as a property on the dialog
		this.dialog.currentElement = element;

		this.dialog.showModal();

		// Scroll the form to the top
		this.dialog.form.scrollTo(0, 0);

		const firstInputOrSelect = Array.from(this.dialog.querySelectorAll(
			'input:not([type="hidden"]):not([disabled]), select:not([disabled])'
		)).find(inputOrSelect => inputOrSelect.checkVisibility({visibilityProperty: true}));
		(firstInputOrSelect || this.dialog).focus();
	}

	/**
	 * Copies the buttons from the element to the dialog.
	 */
	copyButtons() {
		// Empty the button area
		this.dialog.buttonArea.innerHTML = '';
		// Copy the buttons from the element to the dialog
		const confirmApply = this.dialog.confirmApply.cloneNode();
		confirmApply.removeAttribute('id');

		// Apply the text manually
		confirmApply.textContent = this.dialog.confirmApply.textContent;

		this.dialog.buttonArea.appendChild(confirmApply);
		window.eventHandler.add('click', this.applyChanges.bind(this), confirmApply);

		const confirmCancel = this.dialog.confirmCancel.cloneNode();
		confirmCancel.removeAttribute('id');

		// Apply the text manually
		confirmCancel.textContent = this.dialog.confirmCancel.textContent;

		this.dialog.buttonArea.appendChild(confirmCancel);
		window.eventHandler.add('click', this.closeDialog.bind(this), confirmCancel);
	}

	/**
	 * Clones the given input element and appends it to the dialog.
	 *
	 * @param {HTMLElement} formInput
	 */
	cloneFormInput(formInput) {
		const clonedInput = formInput.cloneNode(true);

		const originalInputField = formInput.querySelector('input[name], textarea[name], select[name]');
		const clonedInputField = clonedInput.querySelector('input[name], textarea[name], select[name]');

		// Set the value of the cloned input field to the value of the original input field
		if (originalInputField.type === 'checkbox' || originalInputField.type === 'radio') {
			clonedInputField.checked = originalInputField.checked;
		}
		else if (originalInputField.tagName === 'SELECT') {
			clonedInputField.selectedIndex = originalInputField.selectedIndex;
		}
		else if (originalInputField.tagName === 'TEXTAREA') {
			clonedInputField.innerHTML = originalInputField.innerHTML;
			if (originalInputField.dataset.editor) {
				clonedInputField.placeholder = '';
			}
		}
		else {
			clonedInputField.value = originalInputField.value;
		}

		const editor = clonedInput.querySelector('.tox-tinymce, .jodit-container');
		if (editor) {
			const textarea = editor.parentElement.querySelector('textarea[name]');
			textarea.style.display = '';

			if (originalInputField.jodit) {
				textarea.innerHTML = originalInputField.jodit.getEditorValue();
			}
			else if (originalInputField.tinymce) {
				textarea.innerHTML = originalInputField.tinymce.getContent();
			}

			// Append a unique ID to the textarea
			const randomString = Math.random().toString(36).substring(2, 15);
			textarea.id = `Editor-${randomString}`;

			// Find the label for the editor and set the "for" attribute to the new textarea ID
			const label = editor.parentElement.querySelector('label')
			label.setAttribute('for', textarea.id);

			editor.remove();
		}

		// Insert each clone before the first button in the dialog
		this.dialog.form.insertBefore(clonedInput, this.dialog.form.querySelector(':scope > button'));
	}

	/**
	 * Observes mutations in the document and adds the translation functionality to new elements with the TranslatableTexts class.
	 * This method is called whenever a mutation occurs in the document.
	 *
	 * @param {MutationRecord} mutation - The mutation record.
	 */
	observeMutations(mutation) {
		// For each added node
		mutation.addedNodes.forEach(node => {
			// Check if the node is an element node
			if (node.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			// If the node has the TranslatableTexts class
			if (node.matches('.TranslatableTexts')) {
				// Add a translate-button to the node
				this.addTranslateButton(node);

				// Add a listener to the form submit event for the node
				this.addFormSubmitListener(node);
			}

			// Also check the children of the node
			node.querySelectorAll(this.elementSelector).forEach(childElement => {
				// Add a translate-button to the child element
				this.addTranslateButton(childElement);

				// Add a listener to the form submit event for the child element
				this.addFormSubmitListener(childElement);
			});

			// Get all elements with the TranslatableTexts class
			this.elements = Array.from(document.querySelectorAll(this.elementSelector));
		});
	}
}