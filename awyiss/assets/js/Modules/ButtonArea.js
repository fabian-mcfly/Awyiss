//noinspection JSUnusedGlobalSymbols

import DraggableSidebarToggle from 'DraggableSidebarToggle';

/**
 * ButtonArea class
 *
 * Handles the button area toggle functionality.
 */
export default class ButtonArea {
	/**
	 * The button area element.
	 * @type {HTMLElement}
	 */
	buttonArea;
	/**
	 * The event handler instance.
	 * @type {EventHandler}
	 */
	eventHandler = window.eventHandler;

	/**
	 * @returns {void}
	 */
	constructor() {
		// The first .ButtonArea element
		this.buttonArea = document.querySelector('.ButtonArea');

		if (!this.buttonArea) {
			return;
		}

		this.eventHandler.add('click', this.handleClick.bind(this), document.body);

		const buttonAreaToggle = document.getElementById('ButtonArea-Toggle');
		if (buttonAreaToggle) {
			const draggable = new DraggableSidebarToggle(
				document.getElementById('ButtonArea-Toggle'),
				document.querySelector('.ButtonArea'),
				document.body.clientWidth <= 420
					? 240
					: (document.body.clientWidth <= 540 ? 290 : 300),
			);

			this.eventHandler.add('resize', requestAnimationFrame.bind(window, () => {
				// Set the max width in the draggable instance
				draggable.maxSize = document.body.clientWidth <= 420
					? 240
					: (document.body.clientWidth <= 540 ? 290 : 300);

				// If the button area is inert but the toggle is not visible, make the button area accessible
				if (!buttonAreaToggle.checkVisibility({visibilityProperty: true})) {
					clearTimeout(this.buttonArea.timeout);
					this.buttonArea.timeout = setTimeout(() => {
						// If the ButtonArea is in the url, go back
						if (window.location.hash === '#ButtonArea') {
							window.history.back();
						}
						else {
							this.buttonArea.classList.remove('Visible');
							this.buttonArea.inert = false;
						}
					}, 100);
				}
				else if (!this.buttonArea.classList.contains('Visible')) {
					clearTimeout(this.buttonArea.timeout);
					this.buttonArea.timeout = setTimeout(() => {
						this.buttonArea.inert = true;
					}, 100);
				}
			}), window);
		}

		// Listen for hash changes
		this.eventHandler.add('hashchange', this.handleHashChange.bind(this), window);
		// Check hash on initial page load
		this.handleHashChange();
	}


	/**
	 * Handle the click event.
	 * @param {Event} event
	 * @returns {void}
	 */
	handleClick(event) {
		if (!this.buttonArea) {
			return;
		}

		if (event.target.closest('.ButtonArea')) {
			return;
		}

		const wasVisible = this.buttonArea.classList.contains('Visible');

		if (!event.target.matches('#ButtonArea-Toggle')) {
			this.buttonArea.classList.remove('Visible');
			this.buttonArea.inert = !!document.getElementById('ButtonArea-Toggle')?.checkVisibility({visibilityProperty: true});

			if (wasVisible) {
				// Go back one step in the history
				window.history.back();
			}

			return;
		}

		// Toggle the button area
		this.buttonArea.classList.toggle('Visible');

		const isVisible = this.buttonArea.classList.contains('Visible');

		// Create a new history entry if the button area is visible
		if (isVisible) {
			window.history.pushState({}, '', `${currentUrl}#ButtonArea`);
		}
		// Otherwise go back one step in the history
		else if (wasVisible) {
			window.history.back();
		}

		// Set the inert attribute to true if the button area is not visible
		this.buttonArea.inert = !isVisible && document.getElementById('ButtonArea-Toggle')?.checkVisibility({visibilityProperty: true});
	}

	/**
	 * Handle URL hash changes
	 * @returns {void}
	 */
	handleHashChange() {
		const hasButtonAreaHash = window.location.hash === '#ButtonArea';

		this.buttonArea.classList.toggle('Visible', hasButtonAreaHash);
		this.buttonArea.inert = !hasButtonAreaHash && document.getElementById('ButtonArea-Toggle')?.checkVisibility({visibilityProperty: true});
	}
}


