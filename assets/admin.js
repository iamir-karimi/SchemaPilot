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

	function insertAtCursor(textarea, value) {
		var start = textarea.selectionStart || 0;
		var end = textarea.selectionEnd || 0;
		var current = textarea.value;

		textarea.value = current.substring(0, start) + value + current.substring(end);
		textarea.focus();
		textarea.selectionStart = textarea.selectionEnd = start + value.length;
	}

	function initVariableCopy() {
		var chips = document.querySelectorAll('.schemapilot-variable-chip');

		if (!chips.length) {
			return;
		}

		chips.forEach(function (chip) {
			chip.addEventListener('click', function () {
				var variable = chip.getAttribute('data-variable');
				var targetSelector = chip.getAttribute('data-target') || '#schemapilot-bulk-jsonld';
				var textarea = document.querySelector(targetSelector);

				if (!variable) {
					return;
				}

				if (textarea) {
					insertAtCursor(textarea, variable);
				}

				if (navigator.clipboard) {
					navigator.clipboard.writeText(variable);
				}
			});
		});
	}

	function initTemplateBuilder() {
		var addButton = document.getElementById('schemapilot-add-variable');
		var rows = document.getElementById('schemapilot-custom-variable-rows');
		var template = document.getElementById('schemapilot-variable-row-template');

		if (!addButton || !rows || !template) {
			return;
		}

		function bindRemoveButtons(scope) {
			scope.querySelectorAll('.schemapilot-remove-variable').forEach(function (button) {
				if (button.dataset.bound === '1') {
					return;
				}

				button.dataset.bound = '1';
				button.addEventListener('click', function () {
					var row = button.closest('.schemapilot-custom-variable-row');
					if (row) {
						row.remove();
					}
				});
			});
		}

		bindRemoveButtons(rows);

		addButton.addEventListener('click', function () {
			var index = Date.now().toString();
			var html = template.innerHTML.replace(/__INDEX__/g, index);
			var holder = document.createElement('div');

			holder.innerHTML = html.trim();

			if (holder.firstElementChild) {
				rows.appendChild(holder.firstElementChild);
				bindRemoveButtons(rows);
			}
		});
	}

	function initBulkTemplateSelector() {
		var select = document.getElementById('schemapilot-bulk-template-select');
		var textarea = document.getElementById('schemapilot-bulk-jsonld');

		if (!select || !textarea) {
			return;
		}

		select.addEventListener('change', function () {
			var option = select.options[select.selectedIndex];
			var raw = option ? option.getAttribute('data-jsonld') : '';

			if (!raw) {
				return;
			}

			try {
				textarea.value = JSON.stringify(JSON.parse(raw), null, 2);
			} catch (error) {
				textarea.value = raw;
			}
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


	function initBulkFilterForm() {
		var form = document.querySelector('.schemapilot-bulk-filter-form');
		var postType = document.getElementById('schemapilot-filter-post-type');
		var taxonomy = document.getElementById('schemapilot-filter-taxonomy');

		if (!form) {
			return;
		}

		if (postType) {
			postType.addEventListener('change', function () {
				if (taxonomy) {
					taxonomy.value = '';
				}
				form.submit();
			});
		}

		if (taxonomy) {
			taxonomy.addEventListener('change', function () {
				form.submit();
			});
		}
	}

	function initBulkMultiSchemaEditors() {
		var grid = document.getElementById('schemapilot-bulk-template-grid');
		var editors = document.getElementById('schemapilot-bulk-schema-editors');
		var emptyState = document.getElementById('schemapilot-bulk-editor-empty');
		var addManualButton = document.getElementById('schemapilot-add-manual-schema');

		if (!grid || !editors) {
			return;
		}

		function sanitizeKey(value) {
			return String(value || '').replace(/[^a-zA-Z0-9_-]/g, '_');
		}

		function updateEmptyState() {
			var blocks = editors.querySelectorAll('.schemapilot-bulk-schema-editor');

			if (emptyState) {
				emptyState.style.display = blocks.length ? 'none' : '';
			}
		}

		function setActiveTextarea(textarea) {
			editors.querySelectorAll('.schemapilot-bulk-schema-textarea').forEach(function (item) {
				item.classList.remove('is-active');
			});

			if (textarea) {
				textarea.classList.add('is-active');
			}
		}

		function buildVariableChips(raw) {
			var holder = document.createElement('div');
			holder.className = 'schemapilot-bulk-custom-variable-list';

			if (!raw) {
				return holder;
			}

			try {
				var variables = JSON.parse(raw);

				Object.keys(variables).forEach(function (token) {
					var button = document.createElement('button');
					button.type = 'button';
					button.className = 'schemapilot-variable-chip schemapilot-inline-variable-chip';
					button.setAttribute('data-variable', token);
					button.innerHTML = '<code>' + token + '</code><span>' + String(variables[token]) + '</span>';
					holder.appendChild(button);
				});
			} catch (error) {
				return holder;
			}

			return holder;
		}

		function bindEditor(block) {
			var textarea = block.querySelector('.schemapilot-bulk-schema-textarea');
			var removeButton = block.querySelector('.schemapilot-remove-schema-block');

			if (textarea) {
				textarea.addEventListener('focus', function () {
					setActiveTextarea(textarea);
				});

				textarea.addEventListener('click', function () {
					setActiveTextarea(textarea);
				});
			}

			block.querySelectorAll('.schemapilot-inline-variable-chip').forEach(function (chip) {
				chip.addEventListener('click', function () {
					if (!textarea) {
						return;
					}
					setActiveTextarea(textarea);
					insertAtCursor(textarea, chip.getAttribute('data-variable') || '');
				});
			});

			if (removeButton) {
				removeButton.addEventListener('click', function () {
					var key = block.getAttribute('data-schema-key');
					var checkbox = grid.querySelector('.schemapilot-bulk-template-checkbox[value="' + key + '"]');

					if (checkbox) {
						checkbox.checked = false;
					}

					block.remove();
					updateEmptyState();
				});
			}
		}

		function addEditor(key, label, rawJson, customVariables, manual) {
			key = sanitizeKey(key);

			if (!key || editors.querySelector('[data-schema-key="' + key + '"]')) {
				return;
			}

			var value = rawJson || '';

			if (value) {
				try {
					value = JSON.stringify(JSON.parse(value), null, 2);
				} catch (error) {
					value = rawJson;
				}
			}

			if (!value && manual) {
				value = JSON.stringify({
					'@context': 'https://schema.org',
					'@type': 'WebPage',
					'@id': '{post_url}#webpage',
					'name': '{post_title}',
					'url': '{post_url}'
				}, null, 2);
			}

			var block = document.createElement('div');
			block.className = 'schemapilot-bulk-schema-editor';
			block.setAttribute('data-schema-key', key);

			var header = document.createElement('div');
			header.className = 'schemapilot-bulk-schema-editor-header';
			header.innerHTML = '<div><strong>' + label + '</strong><small>' + (manual ? 'Manual schema' : 'Template schema') + '</small></div>';

			var removeButton = document.createElement('button');
			removeButton.type = 'button';
			removeButton.className = 'button-link-delete schemapilot-remove-schema-block';
			removeButton.textContent = 'Remove';
			header.appendChild(removeButton);
			block.appendChild(header);

			var textarea = document.createElement('textarea');
			textarea.className = 'schemapilot-json-textarea schemapilot-bulk-schema-textarea';
			textarea.name = 'schemapilot_schema_blocks[' + key + ']';
			textarea.value = value;
			block.appendChild(textarea);

			var chips = buildVariableChips(customVariables);
			if (chips.children.length) {
				var title = document.createElement('p');
				title.className = 'description schemapilot-bulk-custom-variable-title';
				title.textContent = 'Template custom variables:';
				block.appendChild(title);
				block.appendChild(chips);
			}

			editors.appendChild(block);
			bindEditor(block);
			setActiveTextarea(textarea);
			updateEmptyState();
		}

		grid.querySelectorAll('.schemapilot-bulk-template-checkbox').forEach(function (checkbox) {
			checkbox.addEventListener('change', function () {
				var key = checkbox.value;

				if (checkbox.checked) {
					addEditor(
						key,
						checkbox.getAttribute('data-label') || key,
						checkbox.getAttribute('data-jsonld') || '',
						checkbox.getAttribute('data-custom-variables') || '',
						false
					);
					return;
				}

				var block = editors.querySelector('[data-schema-key="' + sanitizeKey(key) + '"]');
				if (block) {
					block.remove();
					updateEmptyState();
				}
			});
		});

		if (addManualButton) {
			addManualButton.addEventListener('click', function () {
				var key = 'manual_' + Date.now().toString();
				addEditor(key, 'Manual Schema', '', '', true);
			});
		}

		updateEmptyState();
	}

	function init() {
		initEditorAIButton();
		initSuggestionsModal();
		initBulkControls();
		initVariableCopy();
		initTemplateCopy();
		initTemplateBuilder();
		initBulkTemplateSelector();
		initBulkFilterForm();
		initBulkMultiSchemaEditors();
		initAutoFixButton();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();