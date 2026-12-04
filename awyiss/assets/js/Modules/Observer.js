//noinspection JSUnusedGlobalSymbols

/**
 * Observer class
 * This class is used to observe mutations on target elements and notify all registered observers when a mutation occurs.
 * Each target element has its own MutationObserver instance for optimal performance.
 */
export default class Observer {
	// Map to hold callbacks organized by target element
	// Key: target element, Value: Array of callback functions
	observersByTarget = new Map();
	/**
	 * Native MutationObserver instances organized by target and configuration.
	 *
	 * @type {Map<Node, Map<string, MutationObserver>>}
	 */
	nativeObserversByTarget = new Map();

	// Default configuration for MutationObserver
	defaultConfig = {childList: true, subtree: true};

	/**
	 * Handles mutations detected by a specific MutationObserver.
	 * Calls all registered callbacks for the associated target element.
	 * @param {MutationRecord[]} mutationsList - List of mutations detected.
	 * @param {MutationObserver} observer - The MutationObserver instance.
	 * @param {Node} target - The target element to look up callbacks for.
	 * @param {string} configKey - The configuration key to identify the correct set of callbacks.
	 */
	handleMutations(mutationsList, observer, target, configKey) {
		// A mutation may be delivered after removal; ignore it when the callback group no longer exists.
		if (
			!this.observersByTarget.has(target) ||
			!this.observersByTarget.get(target).has(configKey)
		) {
			return;
		}

		const callbacks = this.observersByTarget.get(target).get(configKey);

		if (!callbacks) {
			return;
		}

		for (let mutation of mutationsList) {
			callbacks.forEach(callback => {
				callback(mutation, observer);
			});
		}
	}

	/**
	 * Adds a new observer callback for a specific target element.
	 * @param {function} callback - The observer callback to add.
	 * @param {Node} [target=document.body] - The target element to observe. Defaults to document.body.
	 * @param {MutationObserverInit} [config={}] - Additional configuration options that will be merged with defaults.
	 */
	addObserver(callback, target = document.body, config = {}) {
		// Merge provided config with defaults
		const mergedConfig = {...this.defaultConfig, ...config};

		const configKey = JSON.stringify(mergedConfig);

		// Keep callbacks with different effective configurations isolated from one another.
		if (
			!this.observersByTarget.has(target) ||
			!this.observersByTarget.get(target).has(configKey)
		) {
			let targetMap = this.observersByTarget.has(target) ? this.observersByTarget.get(target) : null;
			if (!targetMap) {
				targetMap = new Map();
				this.observersByTarget.set(target, targetMap);
			}

			targetMap.set(configKey, []);

			// Share one native observer per target/configuration pair to avoid duplicate DOM observation work.
			const mutationObserver = new MutationObserver((mutationsList, observer) => {
				this.handleMutations(mutationsList, observer, target, configKey);
			});
			mutationObserver.observe(target, mergedConfig);

			let nativeObserverMap = this.nativeObserversByTarget.get(target);
			if (!nativeObserverMap) {
				nativeObserverMap = new Map();
				this.nativeObserversByTarget.set(target, nativeObserverMap);
			}

			nativeObserverMap.set(configKey, mutationObserver);
		}

		// Add the callback to the target's callbacks array
		this.observersByTarget.get(target).get(configKey).push(callback);
	}

	/**
	 * Removes an observer callback and disconnects its native observer when unused.
	 *
	 * @param {function} callback - The observer callback to remove.
	 * @param {Node} [target=document.body] - The observed target element.
	 * @param {MutationObserverInit} [config={}] - The observer configuration.
	 */
	removeObserver(callback, target = document.body, config = {}) {
		const mergedConfig = {...this.defaultConfig, ...config};
		const configKey = JSON.stringify(mergedConfig);
		const targetMap = this.observersByTarget.get(target);
		const callbacks = targetMap?.get(configKey);

		if (!callbacks) {
			return;
		}

		const index = callbacks.indexOf(callback);
		if (index === -1) {
			return;
		}

		callbacks.splice(index, 1);
		if (callbacks.length > 0) {
			// Keep the native observer alive while other callbacks still use this target/configuration pair.
			return;
		}

		targetMap.delete(configKey);
		// Disconnect the native observer only after the last callback is gone.
		const nativeObserver = this.nativeObserversByTarget.get(target)?.get(configKey);
		nativeObserver?.disconnect();
		this.nativeObserversByTarget.get(target)?.delete(configKey);

		if (targetMap.size === 0) {
			this.observersByTarget.delete(target);
		}
		if (this.nativeObserversByTarget.get(target)?.size === 0) {
			// Remove empty entries so unused targets and observers are no longer retained.
			this.nativeObserversByTarget.delete(target);
		}
	}
}