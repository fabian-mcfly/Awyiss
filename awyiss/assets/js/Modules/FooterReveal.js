//noinspection JSUnusedGlobalSymbols

/**
 * The FooterReveal class handles the visibility of a footer element based on the user's scroll position.
 * It reveals the footer after an additional downward scroll at the end of the page and hides it when the user scrolls up.
 */
export default class FooterReveal {
	/**
	 * The bound handleScroll method.
	 * @type {function}
	 */
	boundHandleScroll;
	/**
	 * The bound handleTouchStart method.
	 * @type {function}
	 */
	boundHandleTouchStart;
	/**
	 * The bound handleIntersection method.
	 * @type {function}
	 */
	boundHandleIntersection;
	/**
	 * The bound requestTick method.
	 * @type {function}
	 */
	boundRequestTick;
	/**
	 * The event handler instance.
	 * @type {EventHandler}
	 */
	eventHandler = window.eventHandler;
	/**
	 * @property {boolean} footerIsVisible - A flag indicating whether the footer is currently visible.
	 * It is initially set to false, meaning the footer is not visible at the start.
	 */
	footerIsVisible = false;
	/**
	 * The hidden footer element.
	 * @type {HTMLElement}
	 */
	footer;
	/**
	 * The sentinel used to detect when the page end enters the viewport.
	 * @type {HTMLElement}
	 */
	footerSentinel;
	/**
	 * The observer used to detect when the page end enters the viewport.
	 * @type {IntersectionObserver}
	 */
	footerObserver;
	/**
	 * Whether the page end sentinel is currently intersecting the viewport.
	 * @type {boolean}
	 */
	pageEndReached = false;
	/**
	 * @property {number} lastScrollPosition - Stores the last scroll position of the window.
	 * It is initially set to 0, representing the top of the page.
	 */
	lastScrollPosition = 0;
	/**
	 * Whether a wheel or touchmove event is waiting for the next animation frame.
	 * @type {boolean}
	 */
	ticking = false;
	/**
	 * The most recent wheel or touchmove event waiting to be processed.
	 * @type {WheelEvent|TouchEvent|null}
	 */
	pendingEvent = null;
	/**
	 * The current touch position used to determine the scroll direction.
	 * @type {number|null}
	 */
	lastTouchY = null;
	/**
	 * The timeout used to prevent immediate repeated footer transitions.
	 * @type {number|null}
	 */
	eventTimeout = null;
	/**
	 * The duration of the footer reveal transition in milliseconds.
	 * @type {number}
	 */
	footerRevealDuration = 300;
	constructor() {
		if (document.documentElement.classList.contains('👀')) {
			return;
		}

		this.footer = document.getElementById('HiddenFooter');
		if (!this.footer) {
			return;
		}

		this.footerSentinel = document.createElement('div');
		this.footerSentinel.setAttribute('aria-hidden', 'true');
		this.footerSentinel.style.height = '1px';
		this.footerSentinel.style.pointerEvents = 'none';
		this.footer.before(this.footerSentinel);

		this.boundHandleScroll = this.handleScroll.bind(this);
		this.boundHandleTouchStart = this.handleTouchStart.bind(this);
		this.boundHandleIntersection = this.handleIntersection.bind(this);
		this.boundRequestTick = this.requestTick.bind(this);

		this.footerObserver = new IntersectionObserver(this.boundHandleIntersection);
		this.footerObserver.observe(this.footerSentinel);

		this.eventHandler.add('scroll', this.boundHandleScroll);
		this.eventHandler.add('wheel', this.boundRequestTick);
		this.eventHandler.add('touchstart', this.boundHandleTouchStart);
		this.eventHandler.add('touchmove', this.boundRequestTick);
	}

	/**
	 * Handles the scroll event. It checks if the user has scrolled to the bottom of the page.
	 * If they have, it reveals the footer by adjusting a CSS variable and scrolls the page to the footer.
	 * If the user scrolls up and the footer is visible, it hides the footer.
	 * @param {Event} event - The event that triggered the scroll handling.
	 */
	handleScroll(event) {
		if (this.isDialogOpen()) {
			this.ticking = false;
			this.pendingEvent = null;

			return;
		}

		const body = document.body;
		const currentScrollPosition = window.scrollY || document.documentElement.scrollTop;
		const bodyHeight = document.body.offsetHeight + parseInt(document.body.style.marginBottom.replace('px', '') || 0);
		const touchY = event?.type === 'touchmove' ? this.getTouchY(event) : null;
		const touchDeltaY = touchY === null || this.lastTouchY === null ? 0 : this.lastTouchY - touchY;

		if (touchY !== null) {
			this.lastTouchY = touchY;
		}

		// Check if the event is a wheel or touchmove event and the user is scrolling up
		// or if there is a timeout set. If so, return early, but not before setting the last scroll position.
		if (
			(event?.type === 'wheel' && event.deltaY < 0) ||
			(event?.type === 'touchmove' && touchDeltaY < 0) ||
			(event?.type === 'wheel' && event.deltaX) ||
			this.eventTimeout ||
			window.isAdjustingScroll
		) {
			this.lastScrollPosition = currentScrollPosition;
			this.ticking = false;

			return;
		}

		// Check if the user has scrolled to the bottom of the page
		if (
			!this.footerIsVisible &&
			this.pageEndReached &&
			((event?.type === 'wheel' && event.deltaY > 0) || (event?.type === 'touchmove' && touchDeltaY > 0))
		) {
			body.style.marginBottom = `${this.footer.offsetHeight * 1.25}px`;
			body.style.setProperty('--bottomOffset', `${this.footer.offsetHeight}px`);
			this.footer.style.setProperty('--bottomOffset', `${this.footer.offsetHeight * -1.25}px`);

			this.footerIsVisible = true;
			this.footer.classList.add('Fixed');

			const footerSpace = this.footer.offsetHeight * 1.25;
			const maximumScrollPosition = body.offsetHeight + footerSpace - window.innerHeight;
			this.smoothScroll(Math.max(0, maximumScrollPosition), this.footerRevealDuration);

		}
		// Check if the user is scrolling back up past a certain point in the document, and the footer is visible
		else if (
			this.footerIsVisible &&
			currentScrollPosition < this.lastScrollPosition &&
			window.scrollY + window.innerHeight <= bodyHeight + this.footer.offsetHeight
		) {
			clearTimeout(this.eventTimeout);

			body.style.marginBottom = '0px';
			body.style.setProperty('--bottomOffset', '0px');
			this.footer.style.setProperty('--bottomOffset', '0px');

			setTimeout(() => {
				this.footer.classList.remove('Fixed');
			}, 500);

			this.eventTimeout = setTimeout(() => {
				this.eventTimeout = null;
			}, 500);

			this.footerIsVisible = false;
		}

		this.lastScrollPosition = currentScrollPosition;
		this.ticking = false;
	}

	/**
	 * Smoothly scrolls to the target position while the footer space transition is running.
	 * @param {number} target - The target position to scroll to.
	 * @param {number} duration - The duration of the scrolling animation in milliseconds.
	 */
	smoothScroll(target, duration) {
		const start = window.scrollY || document.documentElement.scrollTop;
		const distance = target - start;
		let startTime = null;

		const animation = (currentTime) => {
			if (this.isDialogOpen()) {
				return;
			}

			if (startTime === null) {
				startTime = currentTime;
			}

			const progress = Math.min((currentTime - startTime) / duration, 1);
			window.scrollTo(0, start + distance * this.easeInOut(progress));

			if (progress < 1) {
				requestAnimationFrame(animation);
			}
		};

		requestAnimationFrame(animation);
	}

	/**
	 * Applies the CSS `ease-in-out` cubic Bézier curve used by the footer transition.
	 * @param {number} progress - The linear animation progress between 0 and 1.
	 * @returns {number} The eased animation progress between 0 and 1.
	 */
	easeInOut(progress) {
		let lower = 0;
		let upper = 1;

		for (let iteration = 0; iteration < 10; iteration++) {
			const parameter = (lower + upper) / 2;
			const inverse = 1 - parameter;
			const x = 3 * inverse ** 2 * parameter * .42 + 3 * inverse * parameter ** 2 * .58 + parameter ** 3;

			if (x < progress) {
				lower = parameter;
			}
			else {
				upper = parameter;
			}
		}

		const parameter = (lower + upper) / 2;
		return 3 * (1 - parameter) * parameter ** 2 + parameter ** 3;
	}

	/**
	 * Stores the latest wheel or touchmove event and requests a frame if one has not been requested already.
	 * @param {WheelEvent|TouchEvent} event - The input event that triggered the request.
	 */
	requestTick(event) {
		this.pendingEvent = event;

		if (!this.ticking) {
			this.ticking = true;
			requestAnimationFrame(() => {
				const pendingEvent = this.pendingEvent;
				this.pendingEvent = null;
				this.ticking = false;
				this.handleScroll(pendingEvent);
			});
		}
	}

	/**
	 * Stores the initial Y position of a touch gesture.
	 * @param {TouchEvent} event - The touch event that started the gesture.
	 */
	handleTouchStart(event) {
		this.lastTouchY = this.getTouchY(event);
	}

	/**
	 * Returns the current Y position of the first touch point.
	 * @param {TouchEvent} event - The touch event to read.
	 * @returns {number|null} The touch point's client Y position.
	 */
	getTouchY(event) {
		return event.touches?.[0]?.clientY ?? event.changedTouches?.[0]?.clientY ?? null;
	}

	/**
	 * Returns whether a dialog or an open custom select currently prevents page scrolling.
	 *
	 * @returns {boolean}
	 */
	isDialogOpen() {
		if (document.querySelector('dialog[open], .jodit-dialog.active, .CustomSelect.Opened')) {
			return true;
		}

		return [...document.querySelectorAll('.tox-dialog[role="dialog"]')].some((dialog) => {
			return dialog.getAttribute('aria-hidden') !== 'true' &&
				!dialog.closest('[aria-hidden="true"]') &&
				dialog.checkVisibility?.({visibilityProperty: true});
		});
	}

	/**
	 * Updates the page-end state when the sentinel enters or leaves the viewport.
	 * @param {IntersectionObserverEntry[]} entries - The observer entries to process.
	 */
	handleIntersection(entries) {
		const pageEndReached = entries.some(entry => entry.isIntersecting);
		if (pageEndReached === this.pageEndReached) {
			return;
		}

		this.pageEndReached = pageEndReached;
		if (!pageEndReached) {
			return;
		}

		clearTimeout(this.eventTimeout);
		this.eventTimeout = setTimeout(() => {
			this.eventTimeout = null;
		}, 500);
	}
}