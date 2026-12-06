//noinspection JSUnusedGlobalSymbols

/**
 * Coordinates MutationObserver registrations and shares native observers by target and configuration.
 *
 * Regular callbacks receive individual mutation records, while batch callbacks receive the complete native delivery.
 */
export default class Observer {
	/**
	 * Regular callbacks grouped by target and canonical configuration key.
	 * Arrays preserve registration order and the existing behavior for repeated callback registrations.
	 *
	 * @type {Map<Node, Map<string, function[]>>}
	 */
	observersByTarget = new Map();
	/**
	 * Batch callbacks grouped by target and canonical configuration key.
	 *
	 * @type {Map<Node, Map<string, function[]>>}
	 */
	batchObserversByTarget = new Map();
	/**
	 * Native observers grouped by target and canonical configuration key.
	 * A Map is intentional because active registrations are explicitly cleaned up when their callback groups become empty.
	 *
	 * @type {Map<Node, Map<string, MutationObserver>>}
	 */
	nativeObserversByTarget = new Map();

	/**
	 * Defaults shared by registrations that do not specify their own observation scope.
	 *
	 * @type {MutationObserverInit}
	 */
	defaultConfig = {childList: true, subtree: true};

	/**
	 * Handles mutations detected by a specific MutationObserver.
	 * Calls all registered callbacks for the associated target node.
	 * @param {MutationRecord[]} mutationsList - List of mutations detected.
	 * @param {MutationObserver} observer - The MutationObserver instance.
	 * @param {Node} target - The target node used to look up callbacks.
	 * @param {string} configKey - The canonical key identifying the callback groups.
	 */
	handleMutations(mutationsList, observer, target, configKey) {
		// A mutation may be delivered after removal; ignore it when the callback group no longer exists.
		if (
			!this.observersByTarget.get(target)?.has(configKey) &&
			!this.batchObserversByTarget.get(target)?.has(configKey)
		) {
			return;
		}

		const callbacks = this.observersByTarget.get(target)?.get(configKey);
		const batchCallbacks = this.batchObserversByTarget.get(target)?.get(configKey);

		if (callbacks) {
			mutationsList.forEach((mutation) => {
				// A callback may unregister itself while the current mutation delivery is in progress.
				[...callbacks].forEach((callback) => {
					try {
						callback(mutation, observer);
					}
					catch (error) {
						console.error('Observer callback failed:', error);
					}
				});
			});
		}

		if (batchCallbacks) {
			// Batch callbacks receive one stable snapshot of the complete native delivery.
			[...batchCallbacks].forEach((callback) => {
				try {
					callback(mutationsList, observer);
				}
				catch (error) {
					console.error('Batch observer callback failed:', error);
				}
			});
		}
	}

	/**
	 * Create the shared native observer for a target/configuration pair when needed.
	 *
	 * The observer is stored only after observe() succeeds so invalid registrations do not leave empty registry entries behind.
	 *
	 * @param {Node} target - The node to observe.
	 * @param {MutationObserverInit} config - The normalized observation configuration.
	 * @param {string} configKey - The canonical configuration key.
	 */
	ensureNativeObserver(target, config, configKey) {
		const existingNativeObserverMap = this.nativeObserversByTarget.get(target);
		const nativeObserverMap = existingNativeObserverMap || new Map();

		if (nativeObserverMap.has(configKey)) {
			return;
		}

		const mutationObserver = new MutationObserver((mutationsList, observer) => {
			this.handleMutations(mutationsList, observer, target, configKey);
		});
		mutationObserver.observe(target, config);
		nativeObserverMap.set(configKey, mutationObserver);

		if (!existingNativeObserverMap) {
			this.nativeObserversByTarget.set(target, nativeObserverMap);
		}
	}

	/**
	 * Normalize a configuration and define its properties in a fixed order.
	 *
	 * A canonical representation allows equivalent configurations to share one native observer regardless of input property order.
	 *
	 * @param {MutationObserverInit} [config={}] - Configuration options merged with the defaults.
	 * @returns {MutationObserverInit} The normalized configuration.
	 */
	normalizeConfig(config = {}) {
		const mergedConfig = {...this.defaultConfig, ...config};
		const normalizedConfig = {};
		const configProperties = [
			'childList',
			'attributes',
			'characterData',
			'subtree',
			'attributeOldValue',
			'characterDataOldValue',
		];

		configProperties.forEach(property => {
			if (mergedConfig[property] !== undefined) {
				normalizedConfig[property] = mergedConfig[property];
			}
		});

		if (mergedConfig.attributeFilter !== undefined) {
			normalizedConfig.attributeFilter = [...new Set(mergedConfig.attributeFilter)].sort();
		}

		return normalizedConfig;
	}

	/**
	 * Create the stable identity used to share native observers for equivalent configurations.
	 *
	 * @param {MutationObserverInit} config - The normalized configuration.
	 * @returns {string} The canonical configuration key.
	 */
	getConfigKey(config) {
		return JSON.stringify(config);
	}

	/**
	 * Register a callback in one of the callback registries.
	 *
	 * @param {function} callback - The callback to register.
	 * @param {Node} target - The node to observe.
	 * @param {MutationObserverInit} config - The observation configuration.
	 * @param {Map<Node, Map<string, function[]>>} registry - The callback registry to update.
	 */
	register(callback, target, config, registry) {
		if (typeof callback !== 'function') {
			throw new TypeError('Observer callbacks must be functions.');
		}

		const normalizedConfig = this.normalizeConfig(config);
		const configKey = this.getConfigKey(normalizedConfig);
		let targetMap = registry.get(target);

		if (!targetMap) {
			targetMap = new Map();
			registry.set(target, targetMap);
		}

		try {
			this.ensureNativeObserver(target, normalizedConfig, configKey);
		}
		catch (error) {
			if (targetMap.size === 0) {
				registry.delete(target);
			}

			throw error;
		}

		if (!targetMap.has(configKey)) {
			targetMap.set(configKey, []);
		}

		// Arrays retain callback order and the existing duplicate-registration behavior.
		targetMap.get(configKey).push(callback);
	}

	/**
	 * Add a callback that receives each mutation record for a target.
	 *
	 * @param {function} callback - The observer callback to add.
	 * @param {Node} [target=document.body] - The node to observe.
	 * @param {MutationObserverInit} [config={}] - Additional configuration options.
	 */
	addObserver(callback, target = document.body, config = {}) {
		this.register(callback, target, config, this.observersByTarget);
	}

	/**
	 * Add a callback that receives the complete mutation delivery for a target.
	 *
	 * @param {function} callback - The batch observer callback to add.
	 * @param {Node} [target=document.body] - The node to observe.
	 * @param {MutationObserverInit} [config={}] - Additional configuration options.
	 */
	addBatchObserver(callback, target = document.body, config = {}) {
		this.register(callback, target, config, this.batchObserversByTarget);
	}

	/**
	 * Remove empty callback registrations and disconnect their native observer.
	 *
	 * The native observer remains connected while either callback registry still has callbacks for the target/configuration pair.
	 *
	 * @param {Node} target - The observed node.
	 * @param {string} configKey - The canonical configuration key.
	 */
	cleanupObserver(target, configKey) {
		const callbacks = this.observersByTarget.get(target)?.get(configKey);
		const batchCallbacks = this.batchObserversByTarget.get(target)?.get(configKey);
		if (callbacks?.length || batchCallbacks?.length) {
			return;
		}

		this.observersByTarget.get(target)?.delete(configKey);
		this.batchObserversByTarget.get(target)?.delete(configKey);
		this.nativeObserversByTarget.get(target)?.get(configKey)?.disconnect();
		this.nativeObserversByTarget.get(target)?.delete(configKey);

		if (this.observersByTarget.get(target)?.size === 0) {
			this.observersByTarget.delete(target);
		}
		if (this.batchObserversByTarget.get(target)?.size === 0) {
			this.batchObserversByTarget.delete(target);
		}
		if (this.nativeObserversByTarget.get(target)?.size === 0) {
			this.nativeObserversByTarget.delete(target);
		}
	}

	/**
	 * Remove a callback from one of the callback registries.
	 *
	 * @param {Map<Node, Map<string, function[]>>} registry - The callback registry to update.
	 * @param {function} callback - The callback to remove.
	 * @param {Node} target - The observed node.
	 * @param {MutationObserverInit} config - The observation configuration.
	 */
	unregister(registry, callback, target, config) {
		const configKey = this.getConfigKey(this.normalizeConfig(config));
		const targetMap = registry.get(target);
		const callbacks = targetMap?.get(configKey);

		if (!callbacks) {
			return;
		}

		const index = callbacks.indexOf(callback);
		if (index === -1) {
			return;
		}

		callbacks.splice(index, 1);
		this.cleanupObserver(target, configKey);
	}

	/**
	 * Remove a callback that receives individual mutation records.
	 *
	 * @param {function} callback - The observer callback to remove.
	 * @param {Node} [target=document.body] - The observed node.
	 * @param {MutationObserverInit} [config={}] - The observation configuration.
	 */
	removeObserver(callback, target = document.body, config = {}) {
		this.unregister(this.observersByTarget, callback, target, config);
	}

	/**
	 * Remove a callback that receives complete mutation deliveries.
	 *
	 * @param {function} callback - The batch observer callback to remove.
	 * @param {Node} [target=document.body] - The observed node.
	 * @param {MutationObserverInit} [config={}] - The observation configuration.
	 */
	removeBatchObserver(callback, target = document.body, config = {}) {
		this.unregister(this.batchObserversByTarget, callback, target, config);
	}
}
