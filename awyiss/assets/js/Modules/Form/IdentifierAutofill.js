//noinspection JSUnusedGlobalSymbols

import setValue from 'Form/ControlValue';

/**
 * Class to handle autofilling of an identifier input based on a title input
 */
export default class IdentifierAutofill {
	/**
	 * The map of accented characters to their non-accented equivalents
	 * @type {{}}
	 */
	accentsMap = {
		'À': 'A', 'Á': 'A', 'Â': 'A', 'Ã': 'A', 'Ä': 'Ae', 'Å': 'A',
		'à': 'a', 'á': 'a', 'â': 'a', 'ã': 'a', 'ä': 'ae', 'å': 'a',
		'Ò': 'O', 'Ó': 'O', 'Ô': 'O', 'Õ': 'O', 'Ö': 'Oe', 'Ø': 'O',
		'ò': 'o', 'ó': 'o', 'ô': 'o', 'õ': 'o', 'ö': 'oe', 'ø': 'o',
		'È': 'E', 'É': 'E', 'Ê': 'E', 'Ë': 'E',
		'è': 'e', 'é': 'e', 'ê': 'e', 'ë': 'e',
		'Ç': 'C', 'ç': 'c',
		'Ì': 'I', 'Í': 'I', 'Î': 'I', 'Ï': 'I',
		'ì': 'i', 'í': 'i', 'î': 'i', 'ï': 'i',
		'Ù': 'U', 'Ú': 'U', 'Û': 'U', 'Ü': 'Ue',
		'ù': 'u', 'ú': 'u', 'û': 'u', 'ü': 'ue',
		'Ñ': 'N', 'ñ': 'n',
		'ß': 'ss'
	};
	/**
	 * The bound handleBlur method.
	 */
	boundHandleBlur;
	/**
	 * The event handler instance.
	 * @type {EventHandler}
	 */
	eventHandler = window.eventHandler
	/**
	 * Whether the event handler is bound.
	 * @type {boolean}
	 */
	eventHandlerBound = false;
	/**
	 * The form elements to listen for input events on.
	 * @type {NodeListOf<HTMLElementTagNameMap[string]>}
	 */
	forms;
	/**
	 * Whether the input handler is bound.
	 * @type {boolean}
	 */
	inputHandlerBound = false;
	/**
	 * The input elements to listen for input events on.
	 * @type {{}}
	 */
	inputs = [];
	/**
	 * The observer instance.
	 * @type {Observer}
	 */
	observer = window.observer;

	constructor() {
		this.forms = document.querySelectorAll('form');

		this.observer.addObserver(this.observeMutations.bind(this));

		if (!this.forms.length) {
			return;
		}

		this.forms.forEach(form => {
			this.initInputs(form);
		});

		this.eventHandler.add('input', this.handleInputEvent.bind(this));
		this.eventHandlerBound = true;
	}

	/**
	 * Initialize the input elements
	 * @param {HTMLElement} form - The form element
	 */
	initInputs(form) {
		const elements = form.querySelectorAll('input[data-autofill-from], output[data-autofill-from]');

		elements.forEach(element => {
			// Extract the title from the attribute name
			const fieldName = element.dataset.autofillFrom;
			const escapedFieldName = CSS.escape(fieldName);

			let input = form.querySelector(`input[name="${escapedFieldName}"]`);

			// If no input was found, the name of the element ends with `]` and the input is inside a list item, try to find the input in the list item
			if (!input && element.name.endsWith(']')) {
				const listItem = element.closest('.FormInputType-ListItem');

				// Find the last opening bracket in the name
				const lastOpeningBracket = element.name.lastIndexOf('[');

				// Extract the name of the input
				const inputName = element.name.substring(0, lastOpeningBracket + 1) + fieldName + ']';
				const possibleInput = listItem.querySelector(`input[name^="${CSS.escape(inputName)}"]`);

				if (possibleInput) {
					input = possibleInput;
				}
			}

			if (!input) {
				let parent = form;

				const listItem = element.closest('.FormInputType-ListItem');
				if (listItem) {
					parent = listItem;
				}

				// Check if the input is inside a translatable text field.
				// In this case, we need to get the input for the current language as the source
				const translatableTexts = parent.querySelectorAll('.FormInputType-TranslatableText');

				translatableTexts.forEach(translatableText => {
					let possibleInput = translatableText.querySelector(
						`input[name^="_translations"][name$="[${escapedFieldName}]"]`
					);

					if (!possibleInput) {
						// Find the last opening bracket in the name
						const lastOpeningBracket = element.name.lastIndexOf('[');
						const inputName = element.name.substring(0, lastOpeningBracket + 1) + '_translations]';
						possibleInput = translatableText.querySelector(
							`input[name^="${CSS.escape(inputName)}"][name$="[${escapedFieldName}]"]`
						);
					}

					if (possibleInput) {
						input = translatableText.querySelector(`.FormInput.IsCurrentLanguage input`);
					}
				});
			}

			if (!input) {
				return;
			}

			this.inputs.push({
				allowedChars: element.dataset.allowedCharacters || '',
				boundHandleBlur: this.handleBlur.bind(this),
				identifierCase: [
					'underscore',
					'underscored',
					'CamelCase',
					'variableCase'
				].includes(element.dataset.case) ? element.dataset.case : 'underscore',
				identifierInput: element,
				input: input,
				isLocked: element.value !== '',
				replacementChar: element.dataset.replacementChar,
			});
		});
	}

	/**
	 * Handle input event on the title and identifier fields
	 *
	 * @param {Event} event - The input event
	 */
	handleInputEvent(event) {
		const inputDataObject = this.inputs.find(input => input.input === event.target || input.identifierInput === event.target);

		if (!inputDataObject) {
			return;
		}

		const target = event.target;

		// Check if the event target is the identifier input
		if (target === inputDataObject.identifierInput) {
			// Remember the cursor position
			let cursorPosition = {
				start: target.selectionStart,
				end: target.selectionEnd,
			}

			// Sanitize the identifier input
			setValue(
				target,
				this.sanitizeIdentifier(
					target.value,
					inputDataObject.replacementChar,
					inputDataObject.allowedChars,
					inputDataObject.identifierCase,
					false
				),
				null
			);

			// If the user input was an accented character, the cursor position will be moved forward by the length of the replacement
			// noinspection JSUnresolvedReference
			if (this.accentsMap[event.data]) {
				// noinspection JSUnresolvedReference
				cursorPosition.start = cursorPosition.start + this.accentsMap[event.data].length - 1;
				cursorPosition.end = cursorPosition.start;
			}

			target.setSelectionRange(cursorPosition.start, cursorPosition.end);

			// Update the locked state based on whether the identifier field is empty
			inputDataObject.isLocked = target.value !== '';

			if (!inputDataObject.blurListenerAdded) {
				this.eventHandler.add('blur', inputDataObject.boundHandleBlur, target);
				inputDataObject.blurListenerAdded = true;
			}

			return;
		}

		// Check if the input is locked and if the target is not in the same form
		if (inputDataObject.isLocked || target.closest('form') !== event.target.closest('form')) {
			return;
		}

		// Update the identifier field
		setValue(
			inputDataObject.identifierInput,
			this.sanitizeIdentifier(
				target.value,
				inputDataObject.replacementChar,
				inputDataObject.allowedChars,
				inputDataObject.identifierCase
			),
			null
		);
	}

	/**
	 * Handle blur event on the identifier field
	 * This is used to sanitize the identifier input when it loses focus,
	 * mainly to remove trailing underscores
	 *
	 * @param {Event} event - The blur event
	 */
	handleBlur(event) {
		const inputDataObject = this.inputs.find(input => input.identifierInput === event.target);

		// Sanitize the identifier input
		setValue(
			event.target,
			this.sanitizeIdentifier(
				event.target.value,
				inputDataObject.replacementChar,
				inputDataObject.allowedChars,
				inputDataObject.identifierCase
			),
			null
		);
		this.eventHandler.remove('blur', inputDataObject.boundHandleBlur, event.target);
		inputDataObject.blurListenerAdded = false;
	}

	/**
	 * Sanitize the input string to form a valid identifier
	 *
	 * @param {string} input - The input string
	 * @param {string} replacementChar - The character to replace underscores with
	 * @param {string} allowedChars - String of allowed characters
	 * @param {string} identifierCase - The identifier case: underscored, CamelCase, or variableCase
	 * @param {boolean} removeTrailing - Whether to remove trailing underscores
	 * @return {string} - The sanitized identifier
	 */
	sanitizeIdentifier(input, replacementChar = '_', allowedChars = '', identifierCase = 'underscore', removeTrailing = true) {
		// Replace accented characters and remove any characters that are not letters, numbers, underscores, or allowed characters
		let identifier = this.replaceAccents(input).replace(new RegExp(`[^a-zA-Z0-9_${allowedChars}]`, 'g'), '_');

		// Remove consecutive underscores
		identifier = identifier.replace(/_{2,}/g, '_');

		if (removeTrailing) {
			// Remove underscores from the beginning and end of the string
			identifier = identifier.replace(/^_+|_+$/g, '');
		}
		else {
			// Remove underscores from the beginning of the string
			identifier = identifier.replace(/^_+/g, '');
		}

		// Replace underscores if replacementChar is not an underscore
		if (replacementChar !== '_') {
			identifier = identifier.replace(/_/g, replacementChar);
		}

		// Convert characters after separators to uppercase for the camel case modes
		if (identifierCase === 'CamelCase' || identifierCase === 'variableCase') {
			identifier = identifier.replace(/([a-z])([A-Z])/g, (match, p1, p2) => `${p1}${replacementChar}${p2}`);
			identifier = identifier.replace(new RegExp(`\\${replacementChar}(\\w)`, 'g'), (match, p1) => p1.toUpperCase());

			if (identifierCase === 'CamelCase') {
				identifier = identifier.charAt(0).toUpperCase() + identifier.slice(1);
			}
			else {
				identifier = identifier.charAt(0).toLowerCase() + identifier.slice(1);
			}
		}
		else {
			// Convert to lowercase for underscored identifiers
			identifier = identifier.toLowerCase();
		}

		return identifier;
	}

	/**
	 * Replace accented characters with non-accented equivalents

	 * @param {string} str - The string to replace characters in
	 * @return {string} - The string with replaced characters
	 */
	replaceAccents(str) {
		return str.split('').map(letter => this.accentsMap[letter] || letter).join('');
	}

	/**
	 * Handle a mutation
	 * @param {MutationRecord} mutation - The mutation record
	 */
	observeMutations(mutation) {
		if (mutation.removedNodes.length) {
			// Convert NodeList to Array
			const removedNodesArray = Array.from(mutation.removedNodes);

			// Remove any inputs that were in the removed nodes
			this.inputs = this.inputs.filter(input => !removedNodesArray.includes(input.identifierInput) && !removedNodesArray.includes(input.input));

			// Remove any inputs that were inside the removed nodes
			mutation.removedNodes.forEach(node => {
				this.inputs = this.inputs.filter(input => !node.contains(input.identifierInput) && !node.contains(input.input));

			});
		}

		mutation.addedNodes.forEach(node => {
			if (node.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			let formFound = false;

			// If the node itself is a form, initialize the inputs
			if (node.tagName === 'FORM') {
				this.initInputs(node);
				formFound = true;
			}
			// Check if the node is a child of a form
			else if (node.closest('form')) {
				this.initInputs(node);
				formFound = true;
			}
			else {
				// If any child of the node is a form, initialize the inputs
				node.querySelectorAll('form').forEach(form => {
					this.initInputs(form);
					formFound = true;
				});
			}

			if (formFound && !this.eventHandlerBound) {
				this.eventHandler.add('input', this.handleInputEvent.bind(this));
				this.eventHandlerBound = true;
			}
		});
	}
}