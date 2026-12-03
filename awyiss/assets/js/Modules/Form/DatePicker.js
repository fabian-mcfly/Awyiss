// noinspection JSUnusedGlobalSymbols,NpmUsedModulesInstalled

import AirDatepicker from 'AirDatepicker/AirDatepicker';
import setValue from 'Form/ControlValue';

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
			/**
			 * Dispatch an input event because AirDatepicker updates the field programmatically.
			 *
			 * @param {Object} data
			 */
			onSelect: function (data) {
				const inputEvent = new Event('input', {
					bubbles: true,
					cancelable: true,
				});
				data.datepicker.$el.dispatchEvent(inputEvent);
			},
		};

		datePickerInput.setAttribute('autocomplete', 'off');

		const datePicker = new AirDatepicker(datePickerInput, settings);
		const initialDate = this.parseDateValue(datePickerInput.value, datePicker.locale);
		if (initialDate) {
			datePicker.selectDate(initialDate, {silent: true});
		}

		// Remove the required attribute from the altField as it is hidden
		if (datePickerInput.required) {
			datePicker.$altField.required = false;
		}

		window.eventHandler.add('change', () => {
			if (!datePickerInput.value) {
				setValue(input, '', null);
			}
			else {
				const selectedDate = this.parseDateValue(datePickerInput.value, datePicker.locale);
				if (!selectedDate) {
					setValue(input, '', null);
					return;
				}

				setValue(input, datePicker.formatDate(selectedDate, altFieldDateFormat), null);
				datePicker.selectDate(selectedDate, {updateTime: true});
				datePicker.setViewDate(selectedDate);
			}
		}, datePickerInput);
	}

	/**
	 * Parse a date picker value according to the active locale format.
	 *
	 * @param {string} value
	 * @param {Object} locale
	 * @returns {Date|null}
	 */
	parseDateValue(value, locale) {
		if (!value) {
			return null;
		}

		const isoMatch = value.trim().match(/^(\d{4})-(\d{2})-(\d{2})(?:T(\d{2}):(\d{2}))?$/);
		if (isoMatch) {
			const isoDate = new Date(
				Number(isoMatch[1]),
				Number(isoMatch[2]) - 1,
				Number(isoMatch[3]),
				Number(isoMatch[4] ?? 0),
				Number(isoMatch[5] ?? 0),
			);

			if (
				isoDate.getFullYear() === Number(isoMatch[1]) &&
				isoDate.getMonth() === Number(isoMatch[2]) - 1 &&
				isoDate.getDate() === Number(isoMatch[3]) &&
				isoDate.getHours() === Number(isoMatch[4] ?? 0) &&
				isoDate.getMinutes() === Number(isoMatch[5] ?? 0)
			) {
				return isoDate;
			}

			return null;
		}

		const tokens = [];
		const tokenPattern = /yyyy|yy|MMMM|MMM|MM|M|dd|d|HH|H|hh|h|mm|m|aa|AA/g;
		const pattern = new RegExp(`^${this.createDatePattern(locale.dateFormat, tokenPattern, tokens)}$`);
		const match = pattern.exec(value.trim());

		if (!match) {
			return null;
		}

		let year = new Date().getFullYear();
		let month = 1;
		let day = 1;
		let hours = 0;
		let minutes = 0;
		let isPm = false;

		tokens.forEach((token, index) => {
			const tokenValue = match[index + 1];
			if (['yyyy', 'yy'].includes(token)) {
				year = tokenValue.length === 2 ? 2000 + Number(tokenValue) : Number(tokenValue);
			}
			else if (['M', 'MM'].includes(token)) {
				month = Number(tokenValue);
			}
			else if (['MMM', 'MMMM'].includes(token)) {
				const monthNames = token === 'MMM' ? locale.monthsShort : locale.months;
				month = monthNames.findIndex(name => name.toLowerCase() === tokenValue.toLowerCase()) + 1;
			}
			else if (['d', 'dd'].includes(token)) {
				day = Number(tokenValue);
			}
			else if (['H', 'HH', 'h', 'hh'].includes(token)) {
				hours = Number(tokenValue);
			}
			else if (['m', 'mm'].includes(token)) {
				minutes = Number(tokenValue);
			}
			else if (['aa', 'AA'].includes(token)) {
				isPm = tokenValue.toLowerCase() === 'pm';
			}
		});

		if (isPm && hours < 12) {
			hours += 12;
		}
		if (!isPm && hours === 12 && tokens.some(token => ['h', 'hh'].includes(token))) {
			hours = 0;
		}

		const date = new Date(year, month - 1, day, hours, minutes);
		if (
			date.getFullYear() !== year ||
			date.getMonth() !== month - 1 ||
			date.getDate() !== day ||
			date.getHours() !== hours ||
			date.getMinutes() !== minutes
		) {
			return null;
		}

		return date;
	}

	/**
	 * Create a regular expression for a date picker format and collect its value tokens.
	 *
	 * @param {string} format
	 * @param {RegExp} tokenPattern
	 * @param {string[]} tokens
	 * @returns {string}
	 */
	createDatePattern(format, tokenPattern, tokens) {
		let pattern = '';
		let lastIndex = 0;
		format.replace(tokenPattern, (token, offset) => {
			pattern += format.slice(lastIndex, offset).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
			tokens.push(token);
			pattern += ['MMMM', 'MMM', 'aa', 'AA'].includes(token) ? '(.+?)' : '(\\d{1,4})';
			lastIndex = offset + token.length;
			return token;
		});

		return pattern + format.slice(lastIndex).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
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
