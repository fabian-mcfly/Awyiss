// noinspection JSUnusedGlobalSymbols,NpmUsedModulesInstalled

import AirDatepicker from 'AirDatepicker/AirDatepicker';

export default class DatePicker {
	/**
	 * The observer instance.
	 * @type {Observer}
	 */
	observer = window.observer;
	/**
	 * The selector for the date picker input
	 * @type {string}
	 */
	selector = 'input[type="date"], input[type="datetime-local"], input[type="time"]';

	/**
	 * Initialize the date pickers present on the page and observe for new ones.
	 */
	constructor() {
		const datePickers = document.querySelectorAll(this.selector);
		datePickers.forEach((datePicker) => {
			this.initDatePicker(datePicker);
		});

		this.observer.addObserver(this.observeMutations.bind(this));
	}


	/**
	 * Initialize a date picker.
	 *
	 * @param {HTMLElement} input
	 */
	initDatePicker(input) {
		const datePickerInput = input.cloneNode(true);
		datePickerInput.removeAttribute('id');
		datePickerInput.removeAttribute('name');
		datePickerInput.type = 'text';
		input.insertAdjacentElement('beforebegin', datePickerInput);

		const type = input.type;

		input.style.display = 'none';

		let altFieldDateFormat = 'yyyy-MM-dd';
		if (type === 'datetime-local') {
			altFieldDateFormat += ' HH:mm';
		}
		if (type === 'time') {
			altFieldDateFormat = 'HH:mm';
		}

		const settings = {
			altField: input,
			altFieldDateFormat: altFieldDateFormat,
			keyboardNav: true,
			locale: airDatepickerLocale,
			position: 'top center',
			onlyTimepicker: type === 'time',
			timepicker: type === 'time' || type === 'datetime-local',
		};

		datePickerInput.setAttribute('autocomplete', 'off');

		const datePicker = new AirDatepicker(datePickerInput, settings);
		if (datePickerInput.value) {
			datePicker.selectDate(datePickerInput.value);
		}

		// Remove the required attribute from the altField as it is hidden
		if (datePickerInput.required) {
			datePicker.$altField.required = false;
		}

		window.eventHandler.add('change', () => {
			if (!datePickerInput.value) {
				input.value = '';
			}
			else {
				input.value = datePicker.formatDate(datePickerInput.value, altFieldDateFormat);
				datePicker.selectDate(datePicker.formatDate(datePickerInput.value, datePicker.locale.dateFormat), {updateTime: true});
				datePicker.setViewDate(datePicker.formatDate(datePickerInput.value, datePicker.locale.dateFormat));
			}
		}, datePickerInput);
	}

	/*
	 * Mutation Observer
	 *
	 * @param {MutationRecord} mutation - The mutation to observe.
	 */
	observeMutations(mutation) {
		const addedNodes = mutation.addedNodes;
		addedNodes.forEach((node) => {
			if (node.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			if (node.matches(this.selector)) {
				this.initDatePicker(node);
			}

			const datePickers = node.querySelectorAll(this.selector);
			datePickers.forEach((datePicker) => {
				this.initDatePicker(datePicker);
			});
		});
	}
}
