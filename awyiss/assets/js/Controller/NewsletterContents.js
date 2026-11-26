// noinspection JSUnusedGlobalSymbols,NpmUsedModulesInstalled

import ResizableContents from 'ResizableContents';
import SeoAnalyzeDialog from 'SeoAnalyzeDialog';

/**
 * Class to handle the newsletter contents overview and form.
 */
export default class NewsletterContentsController {
	/**
	 * The event handler instance.
	 *
	 * @type {EventHandler}
	 */
	eventHandler = window.eventHandler;
	/**
	 * The context menu instance.
	 *
	 * @type {HTMLElement}
	 */
	contextMenu;
	/**
	 * The resizable handler instance.
	 *
	 * @type {ResizableContents}
	 */
	resizeableContent;
	/**
	 * The SEO analyze dialog instance.
	 *
	 * @type {SeoAnalyzeDialog}
	 */
	seoAnalyzeDialog;

	constructor() {
		if (!document.body.classList.contains('NewsletterContentsController')) {
			return;
		}

		if (document.body.classList.contains('OverviewAction')) {
			this.initOverview();
		}
	}

	/**
	 * Initialize the logic for the overview.
	 *
	 * Enable resizing of the contents,
	 * disallow moving contents into areas they are not allowed to be in
	 * and add a context menu to the list items when they are narrow.
	 *
	 * @returns {void}
	 */
	initOverview() {
		this.seoAnalyzeDialog = new SeoAnalyzeDialog();

		this.eventHandler.add('afterSaveSystemOrder', function () {
			this.seoAnalyzeDialog.reset();
		}.bind(this));

		const nestedListHandler = window.nestedListHandler;

		nestedListHandler.setGroupIdentifierAttribute((list, items) => {
			const contentAreaId = parseInt(list.closest('fieldset').dataset.contentAreaId);

			items.forEach((item, index) => {
				items[index] = {
					id: item,
					contentAreaId: contentAreaId,
					systemOrder: index + 1,
				}
			});

			return contentAreaId;
		});

		nestedListHandler.onStartDefault = nestedListHandler.onStart;
		nestedListHandler.onStart = event => {
			nestedListHandler.onStartDefault(event);

			// Find the list items, including the dragged item
			// noinspection JSUnresolvedReference
			const items = [event.item, ...event.item.querySelectorAll('.ListItem')];

			const contentAreas = document.querySelectorAll('.Overview-Fieldset');
			contentAreas.forEach(contentArea => {
				const contentAreaId = parseInt(contentArea.dataset.contentAreaId);

				for (const item of items) {
					if (!JSON.parse(item.dataset.contentAreaIds).includes(contentAreaId)) {
						contentArea.classList.add('UnassignedContentArea');
						return;
					}
				}
			});
		}

		nestedListHandler.onMoveDefault = nestedListHandler.onMove;
		nestedListHandler.onMove = event => {
			// noinspection JSUnresolvedReference
			const defaultReturn = nestedListHandler.onMoveDefault(event);

			if (defaultReturn === false) {
				return false;
			}

			// Find the content area ID
			// noinspection JSUnresolvedReference
			const contentAreaId = parseInt(event.to.closest('fieldset').dataset.contentAreaId);

			// Find the list items, including the dragged item
			// noinspection JSUnresolvedReference
			const items = [event.dragged, ...event.dragged.querySelectorAll('.ListItem')];

			// Traverse the list items and check if the content area ID is part of the data-content-area-ids attribute
			// If it isn't, moving the item is not allowed
			for (const item of items) {
				if (!JSON.parse(item.dataset.contentAreaIds).includes(contentAreaId)) {
					return false;
				}
			}
		}

		const nestedList = document.querySelector('.NestedList');
		if (typeof columnWidths !== 'undefined' && nestedList.classList.contains('NestedList-Compact')) {
			this.resizeableContent = new ResizableContents('newsletter-contents', columnWidths);
		}

		this.eventHandler.add('click', event => {
			const listItem = event.target.closest('.ListItem');
			if (!listItem || listItem.getBoundingClientRect().width > 310) {
				if (this.contextMenu) {
					this.contextMenu.remove();
					this.contextMenu = null;
				}

				return;
			}

			// Check if the click event happened in the right area of the list item
			if (
				event.clientX > listItem.getBoundingClientRect().left + listItem.offsetWidth - 6 ||
				event.clientX < listItem.getBoundingClientRect().left + listItem.offsetWidth - 36
			) {
				return;
			}

			if (listItem.querySelector(':scope > .ListItem-ContextMenu')) {
				this.contextMenu.remove();
				this.contextMenu = null;
				return;
			}

			if (this.contextMenu) {
				this.contextMenu.remove();
				this.contextMenu = null;
			}

			// Prevent the default context menu from showing up
			event.preventDefault();

			// Create a custom context menu
			const contextMenu = this.contextMenu = document.createElement('ul');
			contextMenu.classList.add('ListItem-ContextMenu');

			const auditInfo = listItem.querySelector('.AuditInfo').cloneNode(true);
			contextMenu.appendChild(auditInfo);

			window.audit.auditInfo.bindEvents(auditInfo);

			const actions = listItem.querySelector('.Actions').cloneNode(true);
			contextMenu.appendChild(actions);

			// Append the context menu to the body
			listItem.appendChild(contextMenu);
		});

		nestedListHandler.onEndDefault = nestedListHandler.onEnd;
		nestedListHandler.onEnd = event => {
			nestedListHandler.onEndDefault(event);

			const contentAreas = document.querySelectorAll('.Overview-Fieldset.UnassignedContentArea');
			contentAreas.forEach(contentArea => {
				contentArea.classList.remove('UnassignedContentArea');
			});
		}
	}
}

/**
 * Expose the class globally.
 *
 * @global
 * @type {NewsletterContentsController}
 */
window.NewsletterContentsController = NewsletterContentsController;
