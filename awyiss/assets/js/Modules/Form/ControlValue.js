// noinspection JSUnusedGlobalSymbols

/**
 * Set a form control value and notify listeners about the change.
 *
 * @param {HTMLInputElement|HTMLSelectElement|HTMLTextAreaElement} field
 * @param {*} value
 * @param {'input'|'change'|'both'|Array<'input'|'change'>|null} events
 * @returns {void}
 */
export default function setValue(field, value, events = 'both') {
	if (
		!(field instanceof HTMLInputElement) &&
		!(field instanceof HTMLSelectElement) &&
		!(field instanceof HTMLTextAreaElement)
	) {
		throw new TypeError('Expected an input, select, or textarea element.');
	}

	const eventNames = events === 'both'
		? ['input', 'change']
		: (events === null ? [] : (Array.isArray(events) ? events : [events]));
	if (eventNames.some(eventName => !(['input', 'change'].includes(eventName)))) {
		throw new TypeError('Events must be input, change, both, or null.');
	}

	if (field.type === 'checkbox' || field.type === 'radio') {
		field.checked = Boolean(value);
	}
	else {
		field.value = value;
	}

	eventNames.forEach(eventName => {
		field.dispatchEvent(new Event(eventName, {bubbles: true}));
	});
}


