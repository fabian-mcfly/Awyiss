// noinspection JSUnusedGlobalSymbols

export default class ProgressChecker {
	checkerUrls = {
		preview: `${baseUrl}backend/${languageShortcode}/media/check-preview-progress/`,
		resize: `${baseUrl}backend/${languageShortcode}/media/check-resize-progress/`,
		webp: `${baseUrl}backend/${languageShortcode}/media/check-webp-progress/`,
	};
	/**
	 * The observer for the crop frame.
	 * @type {Observer}
	 */
	observer = window.observer;
	/**
	 * The service worker registration object.
	 * @type {ServiceWorkerRegistration}
	 */
	registration;
	/**
	 * Whether the worker message listener is bound.
	 *
	 * @type {boolean}
	 */
	workerMessageListenerBound = false;
	/**
	 * Whether the worker message listener is bound
	 * @type {{preview: boolean, resize: boolean, webp: boolean}}
	 */
	workerStateListenerBound = {
		preview: false,
		resize: false,
		webp: false,
	};

	constructor() {
		const workerUrl = `${baseUrl}awyiss/assets/js/Modules/Media/ProgressCheckerWorker.js`;

		// Register the service worker for checking the progress of file creation
		navigator.serviceWorker?.register(workerUrl, {scope: `${baseUrl}`})
		.then((registration) => {
			this.registration = registration;

			// Check if there are elements that need to be checked
			let elements = document.querySelectorAll('.AwaitingPreview');
			if (elements.length > 0) {
				this.startChecking('preview');
			}

			// Check if there are elements that need to be checked
			elements = document.querySelectorAll('.AwaitingResize');
			if (elements.length > 0) {
				this.startChecking('resize');
			}
		})
		.catch((error) => {
			// The service worker registration failed
			console.error('Service Worker Registration Failed:', {
				url: workerUrl,
				error: error,
			});
		});

		this.observer.addObserver(this.observeMutations.bind(this));
	}

	/**
	 * Check if there are elements that need to be checked.
	 * If there are, start checking.
	 * If the worker is not active yet, wait for the worker to become active.
	 *
	 * @param {string} type - The type of progress to check.
	 */
	startChecking(type) {
		// Make sure the worker is active, or wait for it to become active
		if (this.registration?.active?.state === 'activated') {
			this.#_startChecking(type);
		}
		else if (!this.workerStateListenerBound[type]) {
			const serviceWorker = this.registration?.installing ?? this.registration?.waiting ?? this.registration?.active;

			if (!serviceWorker) {
				if (this.registration) {
					this.registration.addEventListener('updatefound', () => {
						this.workerStateListenerBound[type] = false;
						this.startChecking(type);
					}, {once: true});
					this.workerStateListenerBound[type] = true;
				}

				return;
			}

			serviceWorker.addEventListener('statechange', () => {
				if (serviceWorker.state === 'activated') {
					this.#_startChecking(type);
				}
			});

			this.workerStateListenerBound[type] = true;
		}
	}

	/**
	 * Start checking the progress of the image generation.
	 *
	 * @param {string} type - The type of progress to check.
	 */
	#_startChecking(type) {
		if (!this.workerMessageListenerBound) {
			navigator.serviceWorker.addEventListener('message', this.handleMessage.bind(this));
			this.workerMessageListenerBound = true;
		}

		let elements;

		if (type === 'preview') {
			elements = document.querySelectorAll('.AwaitingPreview');
		}
		else if (type === 'resize') {
			elements = document.querySelectorAll('.AwaitingResize')
		}

		elements = Array.from(elements).map(element => {
			if (type === 'preview') {
				const image = element.matches('img') ? element : element.querySelector('img');
				if (image?.dataset.awaitingPreview) {
					return parseInt(image.dataset.awaitingPreview);
				}
			}

			if (element.id) {
				return parseInt(element.id.replace(/^\D+/g, ''));
			}

			let img = element.querySelector('img');
			if (img && img.id) {
				return parseInt(img.id.replace(/^\D+/g, ''));
			}

			return null;
		});

		elements = elements.filter(element => element !== null);

		const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
		if (!csrfToken) {
			console.error('Cannot start media progress check because the CSRF token is missing.');

			return;
		}

		// Send a message to the worker to start checking
		this.registration.active.postMessage({
			command: 'startChecking',
			elements: elements,
			type: type,
			url: this.checkerUrls[type],
			csrfToken: csrfToken,
		});
	}

	/**
	 * Handle the message from the service worker.
	 * @param event
	 */
	handleMessage(event) {
		if (event.data?.workerId !== 'mediaProgressChecker') {
			return;
		}

		if (event.data.command === 'serverError') {
			console.error(`Media progress worker error (${event.data.type}):`, event.data.data);

			return;
		}

		if (event.data.type === 'preview') {
			this.handlePreviewMessage(event.data.data);
		}

		if (event.data.type === 'resize') {
			this.handleResizeMessage(event.data.data);
		}
	}

	/**
	 * Handle the message from the service worker for preview progress.
	 * @param {Object} data
	 */
	handlePreviewMessage(data) {
		const completed = data.completed || [];
		completed.forEach(elementId => {
			const images = document.querySelectorAll(`img[data-awaiting-preview="${elementId}"]`);
			images.forEach(image => {
				const wrapper = image.closest('.AwaitingPreview');
				(wrapper || image).classList.remove('AwaitingPreview');
				image.src = image.dataset.src;
				image.removeAttribute('data-awaiting-preview');

				if (wrapper) {
					// Replace the preview wrapper with the completed image.
					wrapper.replaceWith(image);
				}
			});
		});

		// For all the elements that have been checked but failed, remove the AwaitingPreview class and the image
		// noinspection JSUnresolvedReference
		const failed = data.failed || [];
		failed.forEach(elementId => {
			const images = document.querySelectorAll(`img[data-awaiting-preview="${elementId}"]`);
			images.forEach(image => {
				image.closest('.AwaitingPreview')?.classList.remove('AwaitingPreview');
				image.remove();
			});
		});

		if (data.message === 'done') {
			const elements = document.querySelectorAll('.AwaitingPreview');
			elements.forEach(element => {
				element.classList.remove('AwaitingPreview');

				// Remove the image from the element since there is no preview available
				const img = element.querySelector('img');
				if (img) {
					img.remove();
				}
			});
		}
	}

	/**
	 * Handle the message from the service worker for resize progress.
	 * @param {Object} data
	 */
	handleResizeMessage(data) {
		const completed = data.completed || [];
		completed.forEach(elementId => {
			const element = document.getElementById(`AwaitingResize${elementId}`);
			if (element) {
				element.classList.remove('AwaitingResize');

				let image;
				// If the element is an image, use it for the image
				if (element.tagName === 'IMG') {
					image = element;
				}
				else if (element.querySelector('img')) {
					image = element.querySelector('img');
				}

				// If there is an image, set the src attribute
				if (image) {
					image.src = image.dataset.src;

					if (element.parentElement.classList.contains('AwaitingResize')) {
						// Replace the parent element with the image
						element.parentElement.replaceWith(image);
					}
				}
			}
		});

		// For all the elements that have been checked but failed, remove the AwaitingResize class and the image
		// noinspection JSUnresolvedReference
		const failed = data.failed || [];
		failed.forEach(elementId => {
			const element = document.getElementById(`AwaitingResize${elementId}`);
			if (element) {
				// Check if the element or its parent has the AwaitingResize class and remove it
				element.parentElement.classList.remove('AwaitingResize');

				// If the element is an image, remove it
				if (element.tagName === 'IMG') {
					element.remove();
				}
			}
		});

		if (data.message === 'done') {
			const elements = document.querySelectorAll('.AwaitingResize');
			elements.forEach(element => {
				element.classList.remove('AwaitingResize');

				// Remove the image from the element since there is no resize available
				const img = element.querySelector('img');
				if (img) {
					img.remove();
				}
			});
		}
	}

	/**
	 * Unregister the service worker.
	 * Normally this is not needed, but it can be useful for debugging.
	 */
	unregisterWorker() {
		// Check if the worker is defined
		if (this.registration) {
			// Unregister the service worker
			this.registration.unregister()
			.then((success) => {
				if (!success) {
					console.error('Unregistration of the Service Worker failed.');
				}
			})
			.catch((error) => {
				// The service worker unregistration failed
				console.error('Unregistration of the Service Worker failed: ', error);
			});
		}
	}

	/**
	 * @param {MutationRecord} mutation - The mutation to observe.
	 */
	observeMutations(mutation) {
		// If nodes were added
		if (!mutation.addedNodes.length) {
			return;
		}

		const nodes = Array.from(mutation.addedNodes);

		// Check if the added nodes contain any elements that need to be checked, either directly or as descendants of the added nodes
		let previewCheckRequired = nodes.some(node => {
			if (node.nodeType !== Node.ELEMENT_NODE) {
				return false;
			}

			return node.matches('.AwaitingPreview') || node.querySelectorAll('.AwaitingPreview').length > 0;
		});

		if (previewCheckRequired) {
			this.startChecking('preview');
		}

		// Check if the added nodes contain any elements that need to be checked, either directly or as descendants of the added nodes
		let resizeCheckRequired = nodes.some(node => {
			if (node.nodeType !== Node.ELEMENT_NODE) {
				return false;
			}

			return node.matches('.AwaitingResize') || node.querySelectorAll('.AwaitingResize').length > 0;
		});

		if (resizeCheckRequired) {
			this.startChecking('resize');
		}
	}
}
