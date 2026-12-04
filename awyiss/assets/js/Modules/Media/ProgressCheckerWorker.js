/*
 * This worker is used to check the progress of resize/preview/webp generation
 * and send the progress to the main JavaScript context
 */

/**
 * Active progress requests, isolated by client and progress type.
 *
 * @type {Map<string, AbortController>}
 */
const activeRequests = new Map();

const requestTimeout = 180000;

/**
 * Reads the progress response directly and processes newline-delimited JSON messages.
 *
 * @param {ReadableStream<Uint8Array>} body - The response body stream.
 * @param {string} type - The progress type associated with the response.
 * @param {Client} client - The client that started the request.
 * @returns {Promise<void>} A promise that resolves after the stream has ended.
 */
async function readProgressResponse(body, type, client) {
	const reader = body.getReader();
	const decoder = new TextDecoder();
	let buffer = '';

	/**
	 * Parses and forwards one complete JSON line.
	 *
	 * @param {string} line - A complete line from the response body.
	 * @returns {Promise<boolean>} Whether the response indicates that polling is done.
	 */
	const processLine = async line => {
		const message = line.trim();
		if (!message) {
			return false;
		}

		let data;
		try {
			data = JSON.parse(message);
		}
		catch (error) {
			console.error('Error parsing JSON:', error);

			return false;
		}

		client?.postMessage({
			command: 'serverMessage',
			data: data,
			type: type,
			workerId: 'mediaProgressChecker',
		});

		return data.message === 'done';
	};

	try {
		while (true) {
			const result = await reader.read();
			const {done, value} = result;

			if (done) {
				buffer += decoder.decode();
				if (buffer.trim()) {
					await processLine(buffer);
				}

				return;
			}

			const chunk = decoder.decode(value, {stream: true});
			buffer += chunk;
			let newlineIndex;
			while ((newlineIndex = buffer.indexOf('\n')) !== -1) {
				const line = buffer.slice(0, newlineIndex);
				buffer = buffer.slice(newlineIndex + 1);
				if (await processLine(line)) {
					await reader.cancel();
					return;
				}
			}
		}
	}
	catch (error) {
		console.error('Media progress response stream failed:', error);

		throw error;
	}
}

self.addEventListener('message', function (event) {
	if (event.data.command !== 'startChecking') {
		return;
	}

	const client = event.source;
	const requestKey = `${client?.id ?? 'unknown'}:${event.data.type}`;
	if (activeRequests.has(requestKey)) {
		return;
	}

	const requestController = new AbortController();
	activeRequests.set(requestKey, requestController);
	const timeoutId = setTimeout(() => requestController.abort(), requestTimeout);

	event.waitUntil(
		fetch(event.data.url, {
			signal: requestController.signal,
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-CSRF-Token': event.data.csrfToken,
			},
			body: JSON.stringify({
				elements: event.data.elements,
				type: event.data.type,
			}),
		})
		.then(response => {
			if (!response.ok) {
				throw new Error(`Media progress request failed with HTTP ${response.status}.`);
			}

			if (!response.body) {
				throw new Error('Media progress request returned no response body.');
			}

			return readProgressResponse(response.body, event.data.type, client);
		})
		.catch(error => {
			console.error('Fetch error: ', error);
			const errorMessage = error instanceof Error ? error.message : String(error);

			client?.postMessage({
				command: 'serverError',
				data: errorMessage,
				type: event.data.type,
				workerId: 'mediaProgressChecker',
			});
		})
		.finally(() => {
			clearTimeout(timeoutId);
			activeRequests.delete(requestKey);
		})
	);
});


self.addEventListener('unload', function () {
	self.clients.matchAll().then(function (clients) {
		clients.forEach(function (client) {
			client.postMessage({
				workerId: 'mediaProgressChecker',
				command: 'workerShutdown',
				data: 'Service worker is shutting down.'
			});
		});
	});
});