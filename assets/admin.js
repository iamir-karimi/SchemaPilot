(function () {
	'use strict';

	function apiRequest(path, options) {
		options = options || {};
		options.headers = options.headers || {};
		options.headers['Content-Type'] = 'application/json';
		options.headers['X-WP-Nonce'] = SchemaPilotAdmin.nonce;

		return fetch(SchemaPilotAdmin.restUrl + path, options).then(function (response) {
			return response.text().then(function (text) {
				var json = null;

				try {
					json = JSON.parse(text);
				} catch (error) {
					throw new Error('Invalid server response: ' + text.substring(0, 300));
				}

				if (!response.ok) {
					throw new Error(json.message || json.error || 'Request failed.');
				}

				return json;
			});
		});
	}

	function initEditorAIButton() {
		var button = document.getElementById('schemapilot-ai-analyze');
		var status = document.getElementById('schemapilot-ai-status');
		var textarea = document.querySelector('textarea[name="schemapilot_jsonld"]');

		if (!button || !status || !textarea || typeof SchemaPilotAdmin === 'undefined') {
			return;
		}

		button.addEventListener('click', function () {
			var postId = button.getAttribute('data-post-id');

			button.disabled = true;
			status.textContent = 'Analyzing...';

			apiRequest('/ai/analyze/' + postId, {
				method: 'POST'
			})
				.then(function (result) {
					if (!result.success) {
						status.textContent = result.error || result.message || 'AI request failed.';
						return;
					}

					if (!result.data || !result.data.jsonld) {
						status.textContent = 'AI response did not include jsonld.';
						return;
					}

					textarea.value = JSON.stringify(result.data.jsonld, null, 2);
					status.textContent = 'AI schema generated. Save the post to apply.';
				})
				.catch(function (error) {
					status.textContent = error.message;
				})
				.finally(function () {
					button.disabled = false;
				});
		});
	}

	function initSuggestionsModal() {
		var modal = document.getElementById('schemapilot-schema-modal');
		var textarea = document.getElementById('schemapilot-modal-jsonld');
		var status = document.getElementById('schemapilot-modal-status');
		var description = document.getElementById('schemapilot-modal-description');
		var saveButton = document.getElementById('schemapilot-save-generated-schema');
		var currentPostId = null;

		if (!modal || !textarea || !status || !saveButton || typeof SchemaPilotAdmin === 'undefined') {
			return;
		}

		function setStatus(message, type) {
			status.className = '';

			if (type) {
				status.classList.add('is-' + type);
			}

			status.textContent = message;
		}

		function openModal() {
			modal.classList.add('is-open');
			modal.setAttribute('aria-hidden', 'false');
		}

		function closeModal() {
			modal.classList.remove('is-open');
			modal.setAttribute('aria-hidden', 'true');
			currentPostId = null;
			textarea.value = '';
			setStatus('', '');
		}

		document.querySelectorAll('[data-schemapilot-close-modal]').forEach(function (element) {
			element.addEventListener('click', closeModal);
		});

		document.querySelectorAll('.schemapilot-open-schema-modal').forEach(function (button) {
			button.addEventListener('click', function () {
				currentPostId = button.getAttribute('data-post-id');

				openModal();

				textarea.value = '';
				saveButton.disabled = true;
				setStatus('Generating schema...', '');

				if (description) {
					description.textContent = 'Content: ' + (button.getAttribute('data-title') || '');
				}

				apiRequest('/schema/generate/' + currentPostId, {
					method: 'POST'
				})
					.then(function (result) {
						if (!result.success || !result.jsonld) {
							throw new Error(result.message || 'Schema could not be generated.');
						}

						textarea.value = result.jsonld;
						saveButton.disabled = false;
						setStatus('Schema generated. Review it before saving.', 'success');
					})
					.catch(function (error) {
						setStatus(error.message, 'error');
					});
			});
		});

		saveButton.addEventListener('click', function () {
			if (!currentPostId) {
				setStatus('Missing post ID.', 'error');
				return;
			}

			saveButton.disabled = true;
			setStatus('Saving schema...', '');

			apiRequest('/schema/save/' + currentPostId, {
				method: 'POST',
				body: JSON.stringify({
					jsonld: textarea.value
				})
			})
				.then(function (result) {
					if (!result.success) {
						throw new Error(result.message || 'Schema could not be saved.');
					}

					var row = document.querySelector('tr[data-post-id="' + currentPostId + '"]');

					if (row) {
						row.remove();
					}

					setStatus('Schema saved successfully.', 'success');

					window.setTimeout(function () {
						closeModal();
					}, 700);
				})
				.catch(function (error) {
					saveButton.disabled = false;
					setStatus(error.message, 'error');
				});
		});
	}

	function initBulkControls() {
		var selectAll = document.getElementById('schemapilot-select-all-items');
		var clearAll = document.getElementById('schemapilot-clear-all-items');
		var checkboxes = document.querySelectorAll('input[name="schemapilot_post_ids[]"]');

		if (selectAll) {
			selectAll.addEventListener('click', function () {
				checkboxes.forEach(function (checkbox) {
					checkbox.checked = true;
				});
			});
		}

		if (clearAll) {
			clearAll.addEventListener('click', function () {
				checkboxes.forEach(function (checkbox) {
					checkbox.checked = false;
				});
			});
		}
	}

	function initVariableCopy() {
		var textarea = document.getElementById('schemapilot-bulk-jsonld');
		var chips = document.querySelectorAll('.schemapilot-variable-chip');

		if (!textarea || !chips.length) {
			return;
		}

		chips.forEach(function (chip) {
			chip.addEventListener('click', function () {
				var variable = chip.getAttribute('data-variable');

				if (!variable) {
					return;
				}

				if (navigator.clipboard) {
					navigator.clipboard.writeText(variable);
				}

				textarea.focus();
			});
		});
	}
    function initTemplateCopy() {
	var buttons = document.querySelectorAll('.schemapilot-copy-template');

	if (!buttons.length) {
		return;
	}

	buttons.forEach(function (button) {
		button.addEventListener('click', function () {
			var card = button.closest('.schemapilot-template-card');
			var textarea = card ? card.querySelector('.schemapilot-template-code') : null;

			if (!textarea) {
				return;
			}

			textarea.select();
			document.execCommand('copy');

			button.textContent = 'Copied';

			window.setTimeout(function () {
				button.textContent = 'Copy Template';
			}, 1200);
		});
	});
}
function initAutoFixButton() {
	var button = document.getElementById('schemapilot-auto-fix');
	var status = document.getElementById('schemapilot-ai-status');
	var textarea = document.querySelector('textarea[name="schemapilot_jsonld"]');

	if (!button || !status || !textarea || typeof SchemaPilotAdmin === 'undefined') {
		return;
	}

	button.addEventListener('click', function () {
		var postId = button.getAttribute('data-post-id');

		button.disabled = true;
		status.textContent = 'Fixing schema...';

		apiRequest('/schema/fix/' + postId, {
			method: 'POST',
			body: JSON.stringify({
				jsonld: textarea.value
			})
		})
			.then(function (result) {
				if (!result.success || !result.jsonld) {
					throw new Error(result.message || 'Schema could not be fixed.');
				}

				textarea.value = result.jsonld;
				status.textContent = 'Schema fixed. Save the post to apply changes.';
			})
			.catch(function (error) {
				status.textContent = error.message;
			})
			.finally(function () {
				button.disabled = false;
			});
	});
}

	function init() {
		initEditorAIButton();
		initSuggestionsModal();
		initBulkControls();
		initVariableCopy();
        initAutoFixButton();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();