// noinspection JSUnusedGlobalSymbols

export default class CustomSettings {
	/**
	 * The frontend language selected by the user
	 * @type {String}
	 */
	language;
	/**
	 * The options for the TinyMCE editor
	 * @type {object}
	 */
	settings = {
		content_css: [
			// Use a random timestamp to prevent caching in the frontend editor iframe
			'assets/css/tinymce.' + this.generateRandomTimestamp() + '.css',
		],
		font_css: [],
	};
	/**
	 * The style formats for the TinyMCE editor
	 * @type {Array}
	 */
	styleFormats = [
		{
			internalId: 'text',
			title: 'Text',
			items: [
				{internalId: 'textMainColor', title: 'Hauptfarbe', inline: 'span', classes: 'Textcolor-Main'},
				{internalId: 'textContrastColor', title: 'Kontrastfarbe', inline: 'span', classes: 'Textcolor-Contrast'},
				{
					internalId: 'textAlternativeFont',
					title: 'Schmuckschrift',
					selector: 'p, h1, h2, h3, h4, h5, h6, li',
					classes: 'FontAlternative'
				},
				{internalId: 'textUppercase', title: 'Großbuchstaben', inline: 'span', classes: 'Uppercase'},
				{
					internalId: 'textSize',
					title: 'Größe',
					items: [
						{internalId: 'textSizeLikeH1', title: 'Wie H1', selector: 'p', classes: 'Textsize-LikeH1'},
						{internalId: 'textSizeLikeH2', title: 'Wie H2', selector: 'p', classes: 'Textsize-LikeH2'},
						{internalId: 'textSizeLikeH3', title: 'Wie H3', selector: 'p', classes: 'Textsize-LikeH3'},
						{internalId: 'textSizeLikeH4', title: 'Wie H4', selector: 'p', classes: 'Textsize-LikeH4'}
					]
				}
			]
		},
		{
			internalId: 'images',
			title: 'Bilder',
			items: [
				{internalId: 'imageAlignLeft', title: 'Links vom Text', selector: 'img', classes: 'ImageAlign-Left'},
				{internalId: 'imageAlignRight', title: 'Rechts vom Text', selector: 'img', classes: 'ImageAlign-Right'},
			]
		},
		{
			internalId: 'links',
			title: 'Links',
			items: [
				{
					internalId: 'externalLinkWithoutIcon',
					title: 'Externer Link ohne Icon',
					selector: 'a[target]',
					classes: 'NoExternalLinkIcon'
				},
				{internalId: 'linkButton', title: 'Button', selector: 'a, button', classes: 'Button'}
			]
		}
	];
	/**
	 * The user language of the backend
	 * @type {String}
	 */
	userLanguage;

	/**
	 * Applies style restrictions for newsletter content and the optional alternative font.
	 *
	 * @param {HTMLElement} element
	 * @param {string} language
	 * @param {string} userLanguage
	 * @param {Object} designVariables
	 */
	constructor(element, language, userLanguage, designVariables) {
		const internalIdsToRemove = [];

		if (!designVariables.fontNameAlternative) {
			internalIdsToRemove.push('textAlternativeFont');
		}

		if (element.closest('#NewsletterContentForm')) {
			internalIdsToRemove.push('images', 'linkButton');
		}

		this.styleFormats = this.removeStyleFormatsByInternalId(this.styleFormats, internalIdsToRemove);
	}

	/**
	 * Removes style formats with matching internal IDs at any nesting level.
	 *
	 * @param {Array} styleFormats
	 * @param {Array} internalIds
	 * @returns {Array}
	 */
	removeStyleFormatsByInternalId(styleFormats, internalIds) {
		return styleFormats.reduce((filteredStyleFormats, styleFormat) => {
			if (internalIds.includes(styleFormat.internalId)) {
				return filteredStyleFormats;
			}

			if (styleFormat.items) {
				const items = this.removeStyleFormatsByInternalId(styleFormat.items, internalIds);

				if (!items.length) {
					return filteredStyleFormats;
				}

				styleFormat = {...styleFormat, items};
			}

			filteredStyleFormats.push(styleFormat);

			return filteredStyleFormats;
		}, []);
	}

	/**
	 * Returns the custom settings, merged with the default settings
	 *
	 * @param {Object} defaultSettings
	 * @param {Object} designVariables
	 * @returns {*}
	 */
	getSettings(defaultSettings, designVariables) {
		return {...defaultSettings, ...this.settings};
	}

	/**
	 * Returns the custom style formats, merged with the default style formats
	 *
	 * @param {Object} defaultStyleFormats
	 * @param {Object} designVariables
	 * @returns {Array}
	 */
	getStyleFormats(defaultStyleFormats, designVariables) {
		return [...defaultStyleFormats, ...this.styleFormats];
	}

	/**
	 * Generates a random timestamp
	 * @returns {number}
	 */
	generateRandomTimestamp() {
		const now = new Date();
		const randomOffset = Math.floor(Math.random() * 1000000000); // Generate a random number of milliseconds
		const randomDate = new Date(now.getTime() + randomOffset);
		return Math.floor(randomDate.getTime() / 1000); // Return the Unix timestamp
	}
}
