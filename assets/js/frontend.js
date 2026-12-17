/**
 * AI Lead-Gen Chatbot front-end widget.
 *
 * Uses a persistent session_id in localStorage (server-side MySQL memory)
 * and Server-Sent Events (SSE) via fetch ReadableStream for real-time replies.
 *
 * All assistant output is rendered with textContent so model responses
 * cannot inject markup into the page.
 */
;(function () {
	'use strict';

	var config = window.ailgcChatConfig || {};
	var SESSION_KEY = 'ailgc_session_id';

	function start() {
		var roots = document.querySelectorAll('[data-ailgc-chat]');
		if (!roots.length) {
			return;
		}

		Array.prototype.forEach.call(roots, initWidget);
	}

	function message(key, fallback) {
		return config[key] || fallback;
	}

	function generateSessionId() {
		if (window.crypto && typeof window.crypto.randomUUID === 'function') {
			return window.crypto.randomUUID();
		}

		return 'ailgc-' + Date.now() + '-' + Math.random().toString(16).slice(2, 10);
	}

	function getSessionId() {
		try {
			var existing = window.localStorage.getItem(SESSION_KEY);
			if (existing) {
				return existing;
			}

			var created = generateSessionId();
			window.localStorage.setItem(SESSION_KEY, created);
			return created;
		} catch (error) {
			return generateSessionId();
		}
	}

	function saveSessionId(sessionId) {
		if (!sessionId) {
			return;
		}

		try {
			window.localStorage.setItem(SESSION_KEY, sessionId);
		} catch (error) {
			// Ignore storage errors in restricted browsing modes.
		}
	}

	function getStreamUrl() {
		if (config.streamUrl) {
			return config.streamUrl;
		}
		var base = config.restUrl || '/wp-json/ailgc/v1/chat';
		return base.replace(/\/chat\/?$/, '/chat-stream');
	}

	function initWidget(root) {
		var toggle = root.querySelector('[data-ailgc-toggle]');
		var close = root.querySelector('[data-ailgc-close]');
		var panel = root.querySelector('.ailgc-chat__panel');
		var log = root.querySelector('[data-ailgc-log]');
		var form = root.querySelector('[data-ailgc-form]');
		var input = root.querySelector('[data-ailgc-input]');
		var send = root.querySelector('[data-ailgc-send]');
		var status = root.querySelector('[data-ailgc-status]');
		var consent = root.querySelector('[data-ailgc-consent]');
		var visitorRow = root.querySelector('[data-ailgc-visitor-row]');
		var nameInput = root.querySelector('[data-ailgc-name]');

		if (!panel || !log || !form || !input) {
			return;
		}

		var sessionId = getSessionId();
		var busy = false;
		var greeted = false;
		var open = root.getAttribute('data-open') === 'true';

		function setStatus(text, isError) {
			if (!status) {
				return;
			}

			status.textContent = text || '';
			status.classList.toggle('ailgc-chat__status--error', !!isError);
		}

		function setBusy(isBusy) {
			busy = isBusy;
			form.setAttribute('aria-busy', isBusy ? 'true' : 'false');
			input.disabled = isBusy;

			if (send) {
				send.disabled = isBusy;
				send.textContent = isBusy ? message('sendingLabel', 'Sending...') : message('sendLabel', 'Send');
			}
		}

		function appendBubble(role, text) {
			var row = document.createElement('div');
			var bubble = document.createElement('p');

			row.className = 'ailgc-chat__message ailgc-chat__message--' + role;
			bubble.className = 'ailgc-chat__bubble';
			bubble.textContent = text;

			row.appendChild(bubble);
			log.appendChild(row);
			log.scrollTop = log.scrollHeight;

			return bubble;
		}

		function setOpen(next, focusInput) {
			open = !!next;
			panel.hidden = !open;
			root.classList.toggle('ailgc-chat--open', open);

			if (toggle) {
				toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			}

			if (open && !greeted) {
				greeted = true;
				if (config.greeting) {
					appendBubble('assistant', config.greeting);
				}
			}

			if (open && focusInput) {
				window.setTimeout(function () {
					input.focus();
				}, 50);
			}
		}

		function requestStream(payload, onEvent) {
			return fetch(getStreamUrl(), {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'Accept': 'text/event-stream'
				},
				body: JSON.stringify(payload)
			}).then(function (response) {
				if (!response.ok || !response.body) {
					return response.text().then(function (raw) {
						var body = {};
						try {
							body = raw ? JSON.parse(raw) : {};
						} catch (e) {}
						var failure = new Error(body.message || message('errorMessage', 'Sorry, something went wrong.'));
						failure.status = response.status;
						throw failure;
					});
				}

				var reader = response.body.getReader();
				var decoder = new TextDecoder('utf-8');
				var buffer = '';

				function readLoop() {
					return reader.read().then(function (result) {
						if (result.done) {
							return;
						}

						buffer += decoder.decode(result.value, { stream: true });
						var parts = buffer.split('\n\n');
						buffer = parts.pop() || '';

						parts.forEach(function (part) {
							var line = part.trim();
							if (line.indexOf('data:') !== 0) {
								return;
							}

							var jsonStr = line.slice(5).trim();
							if (!jsonStr) {
								return;
							}

							try {
								var evt = JSON.parse(jsonStr);
								onEvent(evt);
							} catch (e) {}
						});

						return readLoop();
					});
				}

				return readLoop();
			});
		}

		function onSubmit(event) {
			event.preventDefault();

			if (busy) {
				return;
			}

			var text = input.value.trim();
			var visitorName = nameInput ? nameInput.value.trim().slice(0, 100) : '';
			var sendingConsent = consent ? !!consent.checked : false;

			if (!text) {
				return;
			}

			if (nameInput && !visitorName) {
				setStatus(message('nameMessage', 'Please enter your name before sending a message.'), true);
				nameInput.focus();
				return;
			}

			if (consent && !consent.checked) {
				setStatus(message('consentMessage', 'Please accept the consent notice before sending a message.'), true);
				consent.focus();
				return;
			}

			text = text.slice(0, 2000);
			input.value = '';
			setStatus('', false);
			appendBubble('user', text);
			var assistantBubble = appendBubble('assistant', '...');
			var startedText = false;
			setBusy(true);

			requestStream(
				{
					session_id: sessionId,
					message: text,
					visitor_name: visitorName,
					page_url: window.location.href.split(/[?#]/)[0],
					consent: sendingConsent
				},
				function (evt) {
					if (!evt || !evt.type) {
						return;
					}

					if (evt.type === 'meta' && evt.session_id) {
						sessionId = evt.session_id;
						saveSessionId(sessionId);
						if (visitorRow) {
							visitorRow.hidden = true;
						}
					} else if (evt.type === 'token' && typeof evt.content === 'string') {
						if (!startedText) {
							startedText = true;
							assistantBubble.textContent = '';
						}
						assistantBubble.textContent += evt.content;
						log.scrollTop = log.scrollHeight;
					} else if (evt.type === 'error') {
						setStatus(evt.message || message('errorMessage', 'Sorry, something went wrong.'), true);
						if (!startedText && assistantBubble.parentNode) {
							log.removeChild(assistantBubble.parentNode);
						}
					} else if (evt.type === 'done') {
						if (evt.session_id) {
							sessionId = evt.session_id;
							saveSessionId(sessionId);
						}
						if (evt.lead_captured) {
							setStatus(message('leadSavedMessage', 'Your details have been saved.'), false);
						}
					}
				}
			).catch(function (error) {
				var textError = error && error.message ? error.message : message('errorMessage', 'Sorry, something went wrong.');
				if (error && error.status === 429) {
					textError = message('rateLimitMessage', 'You are sending messages too quickly.');
				}
				setStatus(textError, true);
				if (!startedText && assistantBubble.parentNode) {
					log.removeChild(assistantBubble.parentNode);
				}
			}).then(function () {
				setBusy(false);
			});
		}

		if (toggle) {
			toggle.addEventListener('click', function () {
				setOpen(!open, true);
			});
		}

		if (close) {
			close.addEventListener('click', function () {
				setOpen(false, false);
				if (toggle && typeof toggle.focus === 'function') {
					toggle.focus();
				}
			});
		}

		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && open && root.classList.contains('ailgc-chat--floating')) {
				setOpen(false, false);
				if (toggle) {
					toggle.focus();
				}
			}
		});

		form.addEventListener('submit', onSubmit);
		setOpen(open, false);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
