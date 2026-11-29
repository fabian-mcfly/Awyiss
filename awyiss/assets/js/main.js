//noinspection NpmUsedModulesInstalled

import AccessHelperDialog from 'Form/AccessHelperDialog';
import AddressFinder from 'Form/AddressFinder';
import AssignableElements from 'Form/AssignableElements';
import Audit from 'Audit/Audit';
import ButtonArea from 'ButtonArea';
import ButtonHandler from 'ButtonHandler';
import CodeEditor from 'Form/CodeEditor';
import ColorPicker from 'Form/ColorPicker';
import CustomSelect from 'Form/CustomSelect';
import DatePicker from 'Form/DatePicker';
import DetailsHandler from 'DetailsHandler';
import EventHandler from 'EventHandler';
import FieldsetManager from 'FieldsetManager';
import FooterReveal from 'FooterReveal';
import FormLeaveConfirmation from 'Form/FormLeaveConfirmation';
import FormLock from 'Form/FormLock';
import FormUpdater from 'Form/FormUpdater';
import GenericDialog from 'GenericDialog';
import IdentifierAutofill from 'Form/IdentifierAutofill';
import InputListManager from 'Form/InputListManager';
import LinkHelperDialog from 'Form/LinkHelperDialog';
import MediaOverlay from 'Media/Overlay';
import MediaProgressChecker from 'Media/ProgressChecker';
import NestedListHandler from 'NestedListHandler';
import Observer from 'Observer';
import OverflowMenu from 'OverflowMenu';
import OverlayForm from 'Form/OverlayForm';
import PasswordReveal from 'Form/PasswordReveal';
import PlaceholderHelper from 'Form/PlaceholderHelper';
import Search from 'Search';
import TitleSetter from 'TitleSetter';
import TranslatableTexts from 'Form/TranslatableTexts';

const importMap = JSON.parse(document.querySelector('script[type="importmap"]')?.textContent || '{"imports":{}}');

/**
 * Resolve the controller configured for the current page.
 *
 * @returns {string|null} The available controller class name or null if none is configured.
 */
export function resolvePageController() {
	const imports = importMap.imports || {};
	const requested = [...document.body.classList].find(cls => cls.endsWith('Controller'));

	if (
		requested &&
		Object.prototype.hasOwnProperty.call(imports, requested) &&
		typeof imports[requested] === 'string' &&
		imports[requested].trim() !== ''
	) {
		return requested;
	}

	if (
		document.body.classList.contains('IsGenericPage') &&
		Object.prototype.hasOwnProperty.call(imports, 'PagesController') &&
		typeof imports.PagesController === 'string' &&
		imports.PagesController.trim() !== ''
	) {
		return 'PagesController';
	}

	return null;
}

/**
 * Initialize a list of modules in order, isolating errors between individual initializers.
 *
 * @param {Array<{name?: string, phase: string, initializer: Function, condition?: Function}>} initializers - The module initializers.
 * @param {string} phase - The initialization phase to run.
 * @returns {void}
 */
export function initializeGlobals(initializers, phase) {
	initializers.forEach(({name, initializer, condition, phase: initializerPhase}) => {
		if (initializerPhase !== phase) {
			return;
		}

		try {
			if (condition && !condition()) {
				return;
			}

			const result = initializer();
			if (name) {
				window[name] = result;
			}
		} catch (error) {
			console.error(`Failed to initialize${name ? ` ${name}` : ''}:`, error);
		}
	});
}

export const initializers = [
	{name: 'observer', initializer: () => new Observer(), phase: 'ready'},
	{name: 'eventHandler', initializer: () => new EventHandler(), phase: 'ready'},
	{name: 'addressFinder', initializer: () => new AddressFinder(), phase: 'ready'},
	{name: 'audit', initializer: () => new Audit(), phase: 'ready'},
	{name: 'buttonArea', initializer: () => new ButtonArea(), phase: 'ready'},
	{
		name: 'buttonHandler',
		initializer: () => new ButtonHandler([
			{
				elementSelector: '#Menu-System li.Level1',
				hoverSelector: 'a.Level1, span.Level1'
			},
			'button',
			'.Button',
			'legend',
			'.Pagination-List .Number',
			'.Pagination-List .Arrow',
			'.LanguageSwitcherLabel',
		]),
		phase: 'ready',
	},
	{name: 'colorPicker', initializer: () => new ColorPicker(), phase: 'ready'},
	{name: 'customSelect', initializer: () => new CustomSelect(), phase: 'ready'},
	{name: 'datePicker', initializer: () => new DatePicker(), phase: 'ready'},
	{name: 'detailsHandler', initializer: () => new DetailsHandler(), phase: 'ready'},
	{name: 'fieldsetManager', initializer: () => new FieldsetManager(), phase: 'ready'},
	{name: 'formLeaveConfirmation', initializer: () => new FormLeaveConfirmation(), phase: 'ready'},
	{name: 'formLock', initializer: () => new FormLock(), phase: 'ready'},
	{name: 'genericDialog', initializer: () => new GenericDialog(), phase: 'ready'},
	{name: 'formUpdater', initializer: () => new FormUpdater(), phase: 'ready'},
	{name: 'identifierAutofill', initializer: () => new IdentifierAutofill(), phase: 'ready'},
	{name: 'inputListManager', initializer: () => new InputListManager(), phase: 'ready'},
	{name: 'assignableElements', initializer: () => new AssignableElements(), phase: 'ready'},
	{name: 'mediaOverlay', initializer: () => new MediaOverlay(), phase: 'ready'},
	{name: 'nestedListHandler', initializer: () => new NestedListHandler('.NestedList'), phase: 'ready'},
	{name: 'overlayForm', initializer: () => new OverlayForm(), phase: 'ready'},
	{name: 'passwordReveal', initializer: () => new PasswordReveal(), phase: 'ready'},
	{name: 'placeholderHelper', initializer: () => new PlaceholderHelper(), phase: 'ready'},
	{name: 'search', initializer: () => new Search(), phase: 'ready'},
	{name: 'titleSetter', initializer: () => new TitleSetter(), phase: 'ready'},
	{name: 'translatableTexts', initializer: () => new TranslatableTexts(), phase: 'ready'},
	{initializer: addDarkModeSwitcherEvent, phase: 'ready'},
	{initializer: addLanguageSwitcherEvent, phase: 'ready'},
	{initializer: addLinkSelectMouseEvent, phase: 'ready'},
	{initializer: handleLabelKeypress, phase: 'ready'},
	{initializer: handlePaginationForm, phase: 'ready'},
	{
		name: 'overflowMenu',
		initializer: () => new OverflowMenu('#Menu-System', 'li.Level1'),
		phase: 'load',
		condition: () => Boolean(document.querySelector('#Menu-System')),
	},
	{name: 'codeEditor', initializer: () => new CodeEditor(), phase: 'load'},
	{name: 'accessHelperDialog', initializer: () => new AccessHelperDialog(), phase: 'load'},
	{name: 'footerReveal', initializer: () => new FooterReveal(), phase: 'load'},
	{name: 'linkHelperDialog', initializer: () => new LinkHelperDialog(), phase: 'load'},
	{name: 'mediaProgressChecker', initializer: () => new MediaProgressChecker(), phase: 'load'},
];


/**
 * Dynamically load a controller class and create a new instance of it
 * @param {string} controllerClass - The name of the controller class to load
 * @returns {Promise<void>}
 */
export async function loadControllerClass(controllerClass) {
	try {
		// Dynamically import the controller class
		const module = await import(controllerClass);
		if (typeof module.default === 'function') {
			// Create a new instance of the controller class and save it to a global variable (camelCased)
			const controllerClassVariable = controllerClass.charAt(0).toLowerCase() + controllerClass.slice(1);
			window[controllerClassVariable] = new module.default();
		}
	} catch (error) {
		console.error('Error loading controller class:', error, typeof error);
	}
}


/**
 * Add a click event listener to the dark mode switcher
 * This event listener toggles the class "🌚" on the HTML tag and saves the user's preference in the database.
 * The current mode is emitted for interested modules.
 */
export function addDarkModeSwitcherEvent() {
	// Get all .DarkModeSwitch-Link elements
	const darkModeSwitchLinks = Array.from(document.querySelectorAll('.DarkModeSwitch-Link'));

	// Add a click event listener to each .DarkModeSwitch-Link element
	window.eventHandler.add('click', function (event) {
		const target = event.target;

		// Check if the target is one of the .DarkModeSwitch-Link elements
		if (!darkModeSwitchLinks.includes(target)) {
			return;
		}

		event.preventDefault();

		const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

		// Send a fetch request to the URL of the item itself
		fetch(target.href, {
			method: 'POST',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded',
				'X-Requested-With': 'XMLHttpRequest',
				'X-CSRF-Token': csrfToken,
			},
		})
		.then(response => response.json())
		.then(response => {
			if (!response.success) {
				throw new Error('Network response was not ok');
			}

			target.closest('#DarkModeSwitch').querySelector('.Active')?.classList.remove('Active');

			target.parentElement.classList.add('Active');

			// If the fetch request is successful, toggle the class "🌚" on the HTML tag
			const darkMode = target.classList.contains('DarkModeSwitch-Link-On');
			document.documentElement.classList.toggle('🌚', darkMode);

			document.dispatchEvent(new CustomEvent('awyiss:dark-mode-changed', {detail: {darkMode}}));
		})
		.catch(error => {
			console.error('There has been a problem with your fetch operation:', error);
		});
	}, window, true);
}


/**
 * Add a click event listener to the language switcher
 * This event listener toggles the visibility of the language switcher
 */
export function addLanguageSwitcherEvent() {
	const languageSwitcher = document.querySelector('.LanguageSwitcher');
	if (!languageSwitcher) {
		return;
	}

	// Toggle the visible class on .Languages when clicking .LanguageSwitcherLabel;
	// Remove it when clicking outside .Languages
	window.eventHandler.add('click', function (event) {
		const languageSwitcherLabel = languageSwitcher.querySelector('.LanguageSwitcherLabel');
		const languages = languageSwitcher.querySelector('.Languages');

		// Toggle the visible class on .Languages when clicking .LanguageSwitcherLabel or its children
		if (event.target === languageSwitcherLabel || languageSwitcherLabel.contains(event.target)) {
			languageSwitcherLabel.classList.toggle('Visible');
			languages.classList.toggle('Visible');
		}
		else if (!event.target.closest('.Languages')) {
			languageSwitcherLabel.classList.remove('Visible');
			languages.classList.remove('Visible');
		}
	});

	// Find all images and create a duplicate of them as background images
	const images = languageSwitcher.querySelectorAll('img');
	images.forEach((image) => {
		const clone = image.cloneNode();
		clone.classList.add('BackgroundImage');

		// Add the background image to the parent element
		image.parentElement.appendChild(clone);
	});
}


/**
 * Add a mouseenter event listener to the link select elements
 * This event listener scrolls to the active item in the link select
 * @returns {void}
 */
export function addLinkSelectMouseEvent() {
	// Scroll to the active item in the link select
	window.eventHandler.add('mouseenter', function (event) {
		// Bail early if event.target does not match '.LinkSelect'
		if (!(event.target instanceof Element && event.target.matches('.LinkSelect'))) {
			return;
		}

		let linkSelect = event.target;
		let activeItem = linkSelect.querySelector('.List .Item.Active');
		if (activeItem && !activeItem.dataset.scrolledIntoView) {
			activeItem.scrollIntoView({behavior: 'smooth', block: 'nearest'});
			activeItem.dataset.scrolledIntoView = 'true';
		}
	}, window, true);
}


/**
 * Handle keypresses on labels
 * @returns {void}
 */
export function handleLabelKeypress() {
	const event = function (event) {
		if (event.code === 'Enter' || event.code === 'Space') {
			const input = document.getElementById(event.target.htmlFor);
			input.checked = !input.checked;
			event.preventDefault();
		}
	};

	/**
	 * Register the keydown listener for a label with a "for" attribute and a "tabindex" attribute.
	 *
	 * @param {HTMLLabelElement} label - The label to register.
	 * @returns {void}
	 */
	const registerLabelKeydownListener = label => {
		if (label.dataset.keydownListenerBound === 'true') {
			return;
		}

		label.dataset.keydownListenerBound = 'true';
		window.eventHandler.add('keydown', event, label);
	};

	const labels = document.querySelectorAll('label[for][tabindex]');
	labels.forEach(label => {
		registerLabelKeydownListener(label);
	});

	window.observer.addObserver(function (mutation) {
		mutation.addedNodes.forEach(node => {
			if (node.nodeType !== Node.ELEMENT_NODE) {
				return;
			}

			if (node.matches('label[for][tabindex]')) {
				registerLabelKeydownListener(node);
			}

			const labels = node.querySelectorAll('label[for][tabindex]');
			labels.forEach(label => {
				registerLabelKeydownListener(label);
			});
		});
	});
}


/**
 * Add a change event listener to the pagination form
 * This event listener submits the form when the value of the select element for items per page changes
 */
export function handlePaginationForm() {
	const paginateForm = document.querySelector('.ListControl-Item-ListLimit form');
	if (!paginateForm) {
		return;
	}

	window.eventHandler.add('change', function (event) {
		event.preventDefault();
		const target = event.target;
		if (target instanceof HTMLSelectElement) {
			const formLeaveConfirmation = window.formLeaveConfirmation;
			formLeaveConfirmation.isFormSubmitting = true;

			target.form.submit();
		}
	}, paginateForm);
}


/**
 * Load the configured rich text editor
 * @param {string} editor - The identifier of the rich text editor to load
 * @returns {Promise<void>}
 */
export async function loadTextEditor(editor) {
	if (editor === 'jodit') {
		// Load the Loader class
		const {default: JoditLoader} = await import('Jodit/Loader');
		window.Jodit = window.exports.Jodit;

		// Create a new instance of the Loader class
		new JoditLoader();
	}
	else if (editor === 'tinymce') {
		// Load the Loader class
		const {default: TinyMCELoader} = await import('TinyMCE/Loader');

		// Create a new instance of the Loader class
		new TinyMCELoader();
	}
}


/**
 * Initialize the main functionality when the DOM is ready.
 * This function creates instances of the main classes and attaches them to the window object.
 * It also loads the controller class if it exists.
 *
 * @returns {Promise<void>}
 */
export async function initMainOnReady() {
	document.removeEventListener('DOMContentLoaded', initMainOnReady);

	if (window.bodyRemoved) {
		return;
	}

	initializeGlobals(initializers, 'ready');

	// Load the configured rich text editor
	// noinspection ES6MissingAwait
	loadTextEditor(editor);

	// Check if the controller class exists
	const controllerClass = resolvePageController();
	if (controllerClass) {
		await loadControllerClass(controllerClass);
	}
}

/**
 * Initialize the main functionality when the window is loaded
 * This function creates instances of the main classes and attaches them to the window object
 * It also calls the initOnLoad method of the controller class if it exists
 * @returns {void}
 */
export function initMainOnLoad() {
	window.removeEventListener('load', initMainOnLoad);

	if (window.bodyRemoved) {
		return;
	}

	initializeGlobals(initializers, 'load');

	// Call the initOnLoad method of the controller class, if it exists
	const controllerClass = resolvePageController();
	if (controllerClass) {
		const controllerClassVariable = controllerClass.charAt(0).toLowerCase() + controllerClass.slice(1);
		// noinspection JSUnresolvedReference
		if (window[controllerClassVariable] && typeof window[controllerClassVariable].initOnLoad === 'function') {
			// noinspection JSUnresolvedReference
			window[controllerClassVariable].initOnLoad();
		}
	}
}

// Check if the main.js is imported in the custom main.js
//noinspection JSUnresolvedReference
if (!window.mainJsIsImported) {
	// If document is still loading, add the "ready" event listener
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initMainOnReady);
	}
	else {
		// DOMContentLoaded has already fired
		// noinspection JSIgnoredPromiseFromCall
		initMainOnReady();
	}

	window.addEventListener('load', initMainOnLoad);
}

// noinspection JSUnresolvedReference
console.log(
	'%cAW%cYISS%cVersion %s "%s"',
	'padding-left:20px; border-radius:5px 0 0 5px; background-color:#131a21; color:#FFFFFF; font-family:\'2f media\', Bebas Neue, Impact, Arial Display, Tahoma, Helvetica, sans-serif; font-size:30px; line-height:45px; text-transform:uppercase;',
	'padding-right:20px; border-radius:0 5px 5px 0;  background-color:#131a21; color:#63d1a5; font-family:\'2f media\', Bebas Neue, Impact, Arial Display, Tahoma, Helvetica, sans-serif; font-size:30px; line-height:45px; text-transform:uppercase;',
	'padding-left:20px; color:#202C39; line-height:45px;',
	Awyiss.VERSION,
	Awyiss.VERSION_NAME,
);