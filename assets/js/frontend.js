/**
 * AI Lead-Gen Chatbot front-end widget.
 *
 * All assistant output is rendered with textContent so model responses
 * cannot inject markup into the page.
 */
;(function () {
	'use strict';

	var config = window.ailgcChatConfig || {};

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

		var history = [];
		var maxHistory = parseInt(config.maxHistory, 10) || 20;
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

		function append(role, text) {
			var row = document.createElement('div');
			var bubble = document.createElement('p');

			row.className = 'ailgc-chat__message ailgc-chat__message--' + role;
			bubble.className = 'ailgc-chat__bubble';
			bubble.textContent = text;

			row.appendChild(bubble);
			log.appendChild(row);
			log.scrollTop = log.scrollHeight;
		}

		function historySize() {
			var total = 0;

			history.forEach(function (entry) {
				total += entry.content.length;
			});

			return total;
		}

		function trimHistory() {
			while (history.length > 1 && (history.length > maxHistory || historySize() > 6000)) {
				history.shift();
			}

			while (history.length && history[0].role !== 'user') {
				history.shift();
			}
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
					append('assistant', config.greeting);
				}
			}

			if (open && focusInput) {
				window.setTimeout(function () {
					input.focus();
				}, 50);
			}
		}

		function requestChat(payload) {
			var headers = {
				'Content-Type': 'application/json',
				'Accept': 'application/json'
			};

			return fetch(config.restUrl || '/wp-json/ailgc/v1/chat', {
				method: 'POST',
				credentials: 'same-origin',
				headers: headers,
				body: JSON.stringify(payload)
			}).then(function (response) {
				return response.text().then(function (raw) {
					var body = {};

					try {
						body = raw ? JSON.parse(raw) : {};
					} catch (error) {
						body = {};
					}

					if (!response.ok) {
						var failure = new Error(body.message || message('errorMessage', 'Sorry, something went wrong.'));
						failure.status = response.status;
						throw failure;
					}

					return body;
				});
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
			append('user', text);
			history.push({ role: 'user', content: text });
			trimHistory();
			setBusy(true);

			requestChat({
				messages: history.slice(),
				visitor_name: visitorName,
				page_url: window.location.href.split(/[?#]/)[0],
				consent: sendingConsent
			}).then(function (body) {
				if (visitorRow) {
					visitorRow.hidden = true;
				}

				var reply = body && typeof body.reply === 'string' ? body.reply : '';

				if (!reply && body && body.lead_captured) {
					reply = message('leadSavedMessage', 'Your details have been saved.');
				}

				if (!reply) {
					setStatus(message('errorMessage', 'Sorry, something went wrong.'), true);

					if (history.length && history[history.length - 1].role === 'user') {
						history.pop();
					}

					if (log.lastElementChild && log.lastElementChild.classList.contains('ailgc-chat__message--user')) {
						log.removeChild(log.lastElementChild);
					}

					if (!input.value) {
						input.value = text;
					}

					return;
				}

				append('assistant', reply);
				history.push({ role: 'assistant', content: reply });
				trimHistory();

				if (body.lead_captured) {
					setStatus(message('leadSavedMessage', 'Your details have been saved.'), false);
				}
			}, function (error) {
				var textError = error && error.message ? error.message : message('errorMessage', 'Sorry, something went wrong.');

				if (error && error.status === 429) {
					textError = message('rateLimitMessage', 'You are sending messages too quickly.');
				}

				setStatus(textError, true);

				if (history.length && history[history.length - 1].role === 'user') {
					history.pop();
				}

				if (log.lastElementChild && log.lastElementChild.classList.contains('ailgc-chat__message--user')) {
					log.removeChild(log.lastElementChild);
				}

				if (!input.value) {
					input.value = text;
				}
			}).then(function () {
				setBusy(false);
			}, function () {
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