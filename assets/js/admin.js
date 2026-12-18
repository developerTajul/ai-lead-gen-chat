/**
 * AI Lead-Gen Chatbot admin settings behavior.
 */
;(function () {
	'use strict';

	var config = window.ailgcAdminConfig || {};
	var strings = config.strings || {};

	function ready(callback) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', callback);
		} else {
			callback();
		}
	}

	function setWebhookResult(element, text, state) {
		element.textContent = text;
		element.classList.remove('ailgc-success', 'ailgc-error', 'ailgc-pending');

		if (state === 'success') {
			element.classList.add('ailgc-success');
		} else if (state === 'error') {
			element.classList.add('ailgc-error');
		} else if (state === 'pending') {
			element.classList.add('ailgc-pending');
		}
	}

	function fallbackCopy(text) {
		return new Promise(function (resolve, reject) {
			var textarea = document.createElement('textarea');
			var copied = false;

			textarea.value = text;
			textarea.setAttribute('readonly', '');
			textarea.style.position = 'fixed';
			textarea.style.top = '-9999px';
			textarea.style.opacity = '0';
			document.body.appendChild(textarea);
			textarea.focus();
			textarea.select();

			try {
				copied = document.execCommand('copy');
			} catch (error) {
				copied = false;
			}

			document.body.removeChild(textarea);

			if (copied) {
				resolve();
			} else {
				reject(new Error('copy failed'));
			}
		});
	}

	function copyText(text) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			return navigator.clipboard.writeText(text).catch(function () {
				return fallbackCopy(text);
			});
		}

		return fallbackCopy(text);
	}

	var settingsTabStorageKey = 'ailgc_active_settings_tab';

	function getStoredSettingsTab() {
		try {
			return window.sessionStorage.getItem(settingsTabStorageKey) || '';
		} catch (error) {
			return '';
		}
	}

	function storeSettingsTab(key) {
		try {
			window.sessionStorage.setItem(settingsTabStorageKey, key);
		} catch (error) {
			// Storage can be unavailable in private browsing contexts.
		}
	}

	function findSettingsPanel(element) {
		while (element && element !== document) {
			if (element.hasAttribute && element.hasAttribute('data-ailgc-panel')) {
				return element;
			}

			element = element.parentNode;
		}

		return null;
	}

	function initSettingsTabs() {
		var tabButtons = document.querySelectorAll('[data-ailgc-tab]');
		var panels = document.querySelectorAll('[data-ailgc-panel]');

		if (!tabButtons.length || !panels.length) {
			return;
		}

		var tabKeys = [];
		var tabLookup = {};

		Array.prototype.forEach.call(tabButtons, function (tab) {
			var key = tab.getAttribute('data-ailgc-tab');

			if (key) {
				tabKeys.push(key);
				tabLookup[key] = tab;
			}
		});

		if (!tabKeys.length) {
			return;
		}

		function updateHash(key) {
			if (!window.history || !window.history.replaceState) {
				return;
			}

			try {
				window.history.replaceState(null, '', '#tab-' + key);
			} catch (error) {
				// Ignore URL update failures.
			}
		}

		function activateTab(key, shouldUpdateHash) {
			if (!tabLookup[key]) {
				return;
			}

			Array.prototype.forEach.call(tabButtons, function (tab) {
				var isActive = tab.getAttribute('data-ailgc-tab') === key;

				tab.classList.toggle('nav-tab-active', isActive);
				tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
				tab.setAttribute('tabindex', isActive ? '0' : '-1');
			});

			Array.prototype.forEach.call(panels, function (panel) {
				panel.hidden = panel.getAttribute('data-ailgc-panel') !== key;
			});

			storeSettingsTab(key);

			if (shouldUpdateHash) {
				updateHash(key);
			}
		}

		function focusSettingsTarget(target, key, focusTab) {
			var run = function () {
				var focusTarget = target;

				if (focusTab) {
					focusTarget = tabLookup[key];
				}

				if (focusTarget && typeof focusTarget.focus === 'function') {
					try {
						focusTarget.focus({ preventScroll: true });
					} catch (error) {
						focusTarget.focus();
					}
				}

				if (focusTarget && typeof focusTarget.scrollIntoView === 'function') {
					focusTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
				}
			};

			window.setTimeout(run, 0);
		}

		function parseHash() {
			var hash = window.location.hash ? window.location.hash.replace(/^#/, '') : '';

			if (!hash) {
				return { key: '', target: null, isTab: false };
			}

			if (hash.indexOf('tab-') === 0) {
				var tabKey = hash.slice(4);

				return {
					key: tabLookup[tabKey] ? tabKey : '',
					target: null,
					isTab: true
				};
			}

			var target = document.getElementById(hash);
			var panel = target ? findSettingsPanel(target) : null;

			return {
				key: panel ? panel.getAttribute('data-ailgc-panel') : '',
				target: target,
				isTab: false
			};
		}

		function handleHashNavigation() {
			var parsed = parseHash();

			if (!parsed.key) {
				return;
			}

			activateTab(parsed.key, false);
			focusSettingsTarget(parsed.target, parsed.key, parsed.isTab);
		}

		Array.prototype.forEach.call(tabButtons, function (tab, index) {
			var key = tab.getAttribute('data-ailgc-tab');

			tab.addEventListener('click', function () {
				activateTab(key, true);
			});

			tab.addEventListener('keydown', function (event) {
				var nextIndex = index;

				if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
					nextIndex = (index + 1) % tabKeys.length;
				} else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
					nextIndex = (index - 1 + tabKeys.length) % tabKeys.length;
				} else if (event.key === 'Home') {
					nextIndex = 0;
				} else if (event.key === 'End') {
					nextIndex = tabKeys.length - 1;
				} else {
					return;
				}

				event.preventDefault();
				activateTab(tabKeys[nextIndex], true);
				tabLookup[tabKeys[nextIndex]].focus();
			});
		});

		var initialHash = parseHash();
		var storedKey = getStoredSettingsTab();
		var initialKey = initialHash.key;

		if (!initialKey && storedKey && tabLookup[storedKey]) {
			initialKey = storedKey;
		}

		if (!initialKey || !tabLookup[initialKey]) {
			initialKey = tabKeys[0];
		}

		activateTab(initialKey, false);

		if (initialHash.key && (initialHash.target || initialHash.isTab)) {
			focusSettingsTarget(initialHash.target, initialHash.key, initialHash.isTab);
		}

		window.addEventListener('hashchange', handleHashNavigation);
	}

	ready(function () {
		initSettingsTabs();

		var button = document.getElementById('ailgc-test-webhook');
		var result = document.getElementById('ailgc-webhook-result');

		if (button && result) {
			button.addEventListener('click', function () {
				var ajaxUrl = config.ajaxUrl || window.ajaxurl;

				if (!ajaxUrl) {
					setWebhookResult(result, strings.error || 'The test lead could not be delivered.', 'error');
					return;
				}

				button.disabled = true;
				setWebhookResult(result, strings.testing || 'Sending a test lead...', 'pending');

				var body = new URLSearchParams();
				body.append('action', config.action || 'ailgc_test_webhook');
				body.append('nonce', config.nonce || '');

				fetch(ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
					},
					body: body.toString()
				}).then(function (response) {
					return response.json().then(function (payload) {
						if (!response.ok || !payload || !payload.success) {
							var errorMessage = payload && payload.data && payload.data.message
								? payload.data.message
								: (strings.error || 'The test lead could not be delivered.');

							throw new Error(errorMessage);
						}

						return payload;
					});
				}).then(function (payload) {
					var successMessage = payload && payload.data && payload.data.message
						? payload.data.message
						: (strings.success || 'The Lead CRM webhook accepted the request.');

					setWebhookResult(result, successMessage, 'success');
				}, function (error) {
					setWebhookResult(result, error && error.message ? error.message : (strings.error || 'The test lead could not be delivered.'), 'error');
				}).then(function () {
					button.disabled = false;
				}, function () {
					button.disabled = false;
				});
			});
		}

		var ragTypeBoxes = document.querySelectorAll('input[name$="[rag_post_types][]"]');
		var ragPostList = document.getElementById('ailgc-rag-posts-list');

		if (ragTypeBoxes.length && ragPostList) {
			var syncRagPostList = function () {
				var enabledTypes = {};
				Array.prototype.forEach.call(ragTypeBoxes, function (box) {
					if (box.checked) {
						enabledTypes[box.value] = true;
					}
				});

				var labels = ragPostList.querySelectorAll('[data-rag-post-type]');
				Array.prototype.forEach.call(labels, function (label) {
					var type = label.getAttribute('data-rag-post-type');
					var show = !!enabledTypes[type];
					label.style.display = show ? 'block' : 'none';
					var cb = label.querySelector('input[type="checkbox"]');
					if (cb) {
						cb.disabled = !show;
						if (!show) {
							cb.checked = false;
						}
					}
				});
			};

			// Run once on initial page load so hidden checkboxes are always disabled/unchecked.
			syncRagPostList();

			Array.prototype.forEach.call(ragTypeBoxes, function (box) {
				box.addEventListener('change', syncRagPostList);
			});
		}

		var syncBtn = document.getElementById('ailgc-sync-rag');
		var syncResult = document.getElementById('ailgc-sync-rag-result');

		if (syncBtn && syncResult) {
			syncBtn.addEventListener('click', function () {
				var ajaxUrl = config.ajaxUrl || window.ajaxurl;

				if (!ajaxUrl) {
					setWebhookResult(syncResult, 'AJAX URL is missing.', 'error');
					return;
				}

				syncBtn.disabled = true;
				setWebhookResult(syncResult, 'Syncing knowledge base...', 'pending');

				var body = new URLSearchParams();
				body.append('action', 'ailgc_sync_rag');
				body.append('nonce', syncBtn.getAttribute('data-nonce') || '');

				fetch(ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: {
						'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
					},
					body: body.toString()
				}).then(function (response) {
					return response.json().then(function (payload) {
						if (!response.ok || !payload || !payload.success) {
							var errorMessage = payload && payload.data && payload.data.message
								? payload.data.message
								: 'Sync failed.';

							throw new Error(errorMessage);
						}

						return payload;
					});
				}).then(function (payload) {
					var successMessage = payload && payload.data && payload.data.message
						? payload.data.message
						: 'Knowledge base synced.';

					setWebhookResult(syncResult, successMessage, 'success');
				}, function (error) {
					setWebhookResult(syncResult, error && error.message ? error.message : 'Sync failed.', 'error');
				}).then(function () {
					syncBtn.disabled = false;
				}, function () {
					syncBtn.disabled = false;
				});
			});
		}

		var toggles = document.querySelectorAll('.ailgc-toggle-secret');

		Array.prototype.forEach.call(toggles, function (toggle) {
			toggle.addEventListener('click', function () {
				var target = document.getElementById(toggle.getAttribute('data-target'));

				if (!target) {
					return;
				}

				var show = target.type === 'password';
				target.type = show ? 'text' : 'password';
				toggle.textContent = show ? (strings.hide || 'Hide') : (strings.show || 'Show');
			});
		});

		var copyButtons = document.querySelectorAll('[data-ailgc-copy]');

		Array.prototype.forEach.call(copyButtons, function (copyButton) {
			var defaultLabel = strings.copy || copyButton.textContent;
			var resetTimer = null;

			copyButton.addEventListener('click', function () {
				var value = copyButton.getAttribute('data-ailgc-copy') || '';

				if (!value) {
					return;
				}

				copyText(value).then(function () {
					copyButton.textContent = strings.copied || 'Copied!';
					copyButton.classList.add('is-copied');
					copyButton.classList.remove('is-error');
				}, function () {
					copyButton.textContent = strings.copyFailed || 'Copy failed';
					copyButton.classList.add('is-error');
					copyButton.classList.remove('is-copied');
				}).then(function () {
					if (resetTimer) {
						window.clearTimeout(resetTimer);
					}

					resetTimer = window.setTimeout(function () {
						copyButton.textContent = defaultLabel;
						copyButton.classList.remove('is-copied', 'is-error');
						resetTimer = null;
					}, 1500);
				});
			});
		});
	});
})();
