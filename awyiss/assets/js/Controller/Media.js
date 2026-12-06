//noinspection JSUnusedGlobalSymbols,NpmUsedModulesInstalled

import Crop from 'Media/Crop';
import Sortable from 'Media/Sortable';
import Upload from 'Media/Upload';
import setValue from 'Form/ControlValue';

export default class MediaController {
	/**
	 * The timeout for fetching media items after an upload
	 * @type {number}
	 */
	afterUploadFetchTimeout
	/**
	 * The event handler instance.
	 * @type {EventHandler}
	 */
	eventHandler = window.eventHandler;
	/**
	 * The button handler instance.
	 * @type {ButtonHandler}
	 */
	buttonHandler = window.buttonHandler;
	/**
	 * The sortable selector
	 * @type {string}
	 */
	selector = '#Media-List';
	/**
	 * The sortable instance
	 * @type {Sortable}
	 * @type {import('../modules/Media/Sortable').default}
	 */
	sortable;

	constructor() {
		if (!document.body.classList.contains('MediaController')) {
			return;
		}

		if (document.body.classList.contains('OverviewAction')) {
			this.buttonHandler.registerConfirmationProvider(this.handleConfirmation.bind(this), 0);

			this.initOverview();
		}

		if (document.body.classList.contains('AddAction') || document.body.classList.contains('EditAction')) {
			this.initForm(document.querySelector('.Media.Form'));
		}
	}

	/**
	 * Initialize the form
	 * @param {HTMLElement} form The form element
	 * @returns {void}
	 */
	initForm(form) {
		const cropArea = form.querySelector('.CropArea');
		if (!cropArea) {
			return;
		}

		form.crop = new Crop(cropArea);

		const fileInput = form.querySelector('input[type="file"]');
		fileInput.addEventListener('change', () => {
			const fieldset = cropArea.closest('fieldset');
			// Release listeners, queued resize work, and mutation observation before removing the DOM subtree.
			form.crop?.destroy();
			// Drop the reference so the detached crop instance cannot be reused accidentally.
			form.crop = null;

			// Remove the crop area if it exists
			if (fieldset) {
				fieldset.remove();
			}
		});
	}

	/**
	 * Initialize the overview
	 * @returns {void}
	 */
	initOverview() {
		const mediaList = document.querySelector(this.selector);

		if (mediaList) {
			this.sortable = new Sortable(mediaList, {
				deleteButtons: document.querySelectorAll('.ButtonArea .Button-Delete'),
				saveOrderButtons: document.querySelectorAll('.ButtonArea .Button-SaveSystemOrder')
			});

			// No add button? Most likely not authorized to add media items
			if (!document.querySelector('.Button-Add')) {
				return;
			}

			this.bindAutoOverwriteChangeLabel();

			this.upload = new Upload(mediaList, {
				dropZone: document.querySelector('#UploadQueue-DropZone'),
				maxFileSize: document.querySelector('#uploadQueueItemTemplate').dataset.maxFileSize,
				uploadData: {
					mediaFolderId: mediaList.dataset.mediaFolderId,
				},
				uploadPath: `${baseUrl}backend/${languageShortcode}/media/add/paginate:false/`
			});

			return;
		}

		// No add button? Most likely not authorized to add media items
		if (!document.querySelector('.Button-Add')) {
			return;
		}

		this.bindAutoOverwriteChangeLabel();

		const overviewTable = document.querySelector('.Overview-Table');
		const uploadQueue = document.querySelector('#UploadQueue');

		this.upload = new Upload(overviewTable.querySelector('tbody'), {
			dropZone: document.querySelector('#UploadQueue-DropZone'),
			maxFileSize: document.querySelector('#uploadQueueItemTemplate').dataset.maxFileSize,
			queueElement: uploadQueue.querySelector('tbody'),
			uploadData: {
				mediaFolderId: overviewTable.dataset.mediaFolderId,
			},
			uploadPath: `${baseUrl}backend/${languageShortcode}/media/add/paginate:true/`
		});

		window.eventHandler.add('uploadQueueProcessingStarted', () => {
			uploadQueue.classList.add('Visible');
			overviewTable.classList.add('FetchInProgress');
		});

		this.eventHandler.add('uploadQueueUploadComplete', () => {
			// Clear the fetch timeout to prevent multiple requests
			clearTimeout(this.afterUploadFetchTimeout);

			// Start a timer to fetch the media items after a file has been uploaded
			this.afterUploadFetchTimeout = setTimeout(() => {
				// noinspection JSIgnoredPromiseFromCall
				this.fetchPaginatedOverview();
			}, 1000);
		}, uploadQueue);

		this.eventHandler.add('uploadQueueProcessingFinished', () => {
			if (!uploadQueue.querySelector('.UploadQueue-Item-Error')) {
				uploadQueue.classList.remove('Visible');
			}

			const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

			// Initialize the rebuilding of the system order
			// Make a POST request to the '/save-order' URL with the current order and the controller name
			// noinspection JSIgnoredPromiseFromCall
			fetch(`${baseUrl}backend/${languageShortcode}/media/rebuild-system-order/media-folder-id:${overviewTable.dataset.mediaFolderId}/`, {
				method: 'POST',
				headers: {
					'Accept': 'application/json',
					'Content-Type': 'application/json',
					'X-Requested-With': 'XMLHttpRequest',
					'X-CSRF-Token': csrfToken,
				},
			});

			// Clear the fetch timeout to prevent multiple requests
			clearTimeout(this.afterUploadFetchTimeout);

			// noinspection JSIgnoredPromiseFromCall
			this.fetchPaginatedOverview();
		}, uploadQueue);
	}

	/**
	 * Binds a change event listener to the auto-overwrite option checkbox, enabling dynamic updates
	 * to the corresponding labels' titles based on the checkbox state. The method fetches data to update
	 * the server-side configuration for the auto-overwrite setting when the checkbox state is toggled.
	 *
	 * @return {void}
	 */
	bindAutoOverwriteChangeLabel() {
		const autoOverwrite = document.querySelector('input[name="uploadAutoOverwrite"]');
		const labels = document.querySelectorAll('label[for="UploadAutoOverwrite"]');

		if (!autoOverwrite || !labels.length) {
			return;
		}

		// If the autoOverwrite input is checked, set the label title to the active title
		autoOverwrite.addEventListener('change', event => {
			event.preventDefault();
			event.stopPropagation();

			const newValue = event.target.checked ? 'true' : 'false';

			// Revert the checkbox state to the opposite of the new value
			setValue(event.target, newValue !== 'true', null);

			const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

			// Send a fetch request to save the new value
			fetch(`${baseUrl}backend/${languageShortcode}/media/user-configuration/identifier:upload.auto-overwrite/value:${newValue}/`, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded',
					'X-Requested-With': 'XMLHttpRequest',
					'X-CSRF-Token': csrfToken,
				},
			})
			.then(response => {
				if (!response.ok) {
					throw new Error(`HTTP error! status: ${response.status}`);
				}

				return response.json();
			})
			.then(response => {
				if (response.success) {
					// Only now we can set the checkbox state to the new value
					setValue(event.target, newValue === 'true', null);

					// Set the label title to the active or inactive title
					labels.forEach(label => {
						// Set the label title to the active or inactive title
						label.title = event.target.checked ? label.dataset.titleActive : label.dataset.titleInactive;
					});
				}
			});
		});
	}

	/**
	 * Fetch the paginated overview table
	 * @returns {Promise<void>} - The fetch promise
	 */
	fetchPaginatedOverview() {
		let url = currentUrl;
		// Make sure the url ends with a slash
		if (!url.endsWith('/')) {
			url += '/';
		}

		const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

		return fetch(`${url}paginate:true`, {
			method: 'POST',
			headers: {
				'Accept': 'text/html',
				'Content-Type': 'text/html',
				'X-Requested-With': 'XMLHttpRequest',
				'X-CSRF-Token': csrfToken,
			}
		})
		.then(response => response.text())
		.then(html => {
			// Parse the HTML string into a Document object
			const parser = new DOMParser();
			const doc = parser.parseFromString(html, 'text/html');

			// Select the table
			const table = doc.querySelector('.Overview-Table');

			// Replace the table in the document with the new table
			document.querySelector('.Overview-Table').replaceWith(table);

			this.upload.mediaList = table.querySelector('tbody');
		})
		.catch(error => {
			console.error('There has been a problem with the fetch operation:', error);
		});
	}

	/**
	 * Handle the optional confirmation for media items that are in use.
	 *
	 * @param {Event} event - The original click event.
	 * @param {HTMLElement} target - The clicked action element.
	 * @returns {Promise<boolean>|undefined} The additional confirmation result when applicable.
	 */
	handleConfirmation(event, target) {
		if (
			!target.matches('.Button-Delete') ||
			!target.closest('#Media-List, .Overview-Table')
		) {
			return;
		}

		const usageCount = parseInt(target.dataset.usageCount || '0', 10);
		if (!usageCount || !target.dataset.confirmInUse) {
			return;
		}

		return this.buttonHandler.requestConfirmation(target.dataset.confirmInUse);
	}
}

/**
 * Expose the class globally
 * @global
 * @type {MediaController}
 */
window.MediaController = MediaController;
